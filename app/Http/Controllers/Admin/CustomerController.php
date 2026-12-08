<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\MonthlyInvoice;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    // Show customer list with search and account filters.
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'account' => ['nullable', Rule::in(['regular', 'monthly', 'pending'])],
        ]);

        // Load customers with order count and total purchases.
        $query = Customer::query()
            ->withCount('orders')
            ->withSum(['orders as purchases_total' => fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED)], 'total')
            ->latest();

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $digits = normalise_phone($search);

            $query->where(function ($q) use ($search, $digits) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('area', 'like', "%{$search}%");

                if ($digits !== '') {
                    $q->orWhere('phone', 'like', "%{$digits}%");
                }
            });
        }

        if (($filters['account'] ?? null) === 'monthly') {
            $query->monthlyApproved();
        } elseif (($filters['account'] ?? null) === 'pending') {
            $query->where('monthly_status', 'pending');
        } elseif (($filters['account'] ?? null) === 'regular') {
            $query->where('account_type', 'regular');
        }

        $customers = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => Customer::count(),
            'monthly' => Customer::monthlyApproved()->count(),
            'pending' => Customer::where('monthly_status', 'pending')->count(),
        ];

        return view('admin.customers.index', compact('customers', 'filters', 'stats'));
    }

    public function create()
    {
        return view('admin.customers.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validatedData($request);
        $phone = normalise_phone($validated['phone']);

        if (Customer::where('phone', $phone)->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'A customer with this mobile number already exists.',
            ]);
        }

        Customer::create([
            'name' => $validated['name'],
            'phone' => $phone,
            'alternate_phone' => $validated['alternate_phone'] ? normalise_phone($validated['alternate_phone']) : null,
            'address' => $validated['address'],
            'area' => $validated['area'],
            'account_type' => in_array($validated['monthly_status'], ['approved', 'pending'], true) ? 'monthly' : 'regular',
            'monthly_status' => $validated['monthly_status'],
            'notes' => $validated['notes'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.customers.index')->with('success', 'Customer added successfully.');
    }

    public function show(Customer $customer)
    {
        $orders = $customer->orders()->with('items')->withSum('payments', 'amount')->latest()->paginate(10);
        $invoices = $customer->invoices()->latest('billing_month')->take(6)->get();
        $payments = $customer->payments()->with(['order', 'invoice'])->latest('paid_at')->take(10)->get();

        $stats = [
            'orders' => $customer->orders()->count(),
            'delivered' => $customer->orders()->where('status', Order::STATUS_DELIVERED)->count(),
            'purchases' => $customer->totalPurchases(),
            'outstanding' => $customer->outstandingBalance(),
            'monthly_outstanding' => $customer->monthlyOutstanding(),
            'current_month' => (float) $customer->orders()
                ->where('status', Order::STATUS_DELIVERED)
                ->whereBetween('delivered_at', [now()->startOfMonth(), now()])
                ->sum('total'),
        ];

        return view('admin.customers.show', compact('customer', 'orders', 'invoices', 'payments', 'stats'));
    }

    public function edit(Customer $customer)
    {
        return view('admin.customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $this->validatedData($request);
        $phone = normalise_phone($validated['phone']);

        if (Customer::where('phone', $phone)->whereKeyNot($customer->id)->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'Another customer already uses this mobile number.',
            ]);
        }

        $customer->update([
            'name' => $validated['name'],
            'phone' => $phone,
            'alternate_phone' => $validated['alternate_phone'] ? normalise_phone($validated['alternate_phone']) : null,
            'address' => $validated['address'],
            'area' => $validated['area'],
            'account_type' => in_array($validated['monthly_status'], ['approved', 'pending'], true) ? 'monthly' : 'regular',
            'monthly_status' => $validated['monthly_status'],
            'notes' => $validated['notes'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        // Keep the customer's name on their existing orders in sync.
        $customer->orders()->update([
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
        ]);

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer updated successfully.');
    }

    public function monthlyStatus(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['action'] === 'approve') {
            $customer->update([
                'account_type' => 'monthly',
                'monthly_status' => 'approved',
                'is_active' => true,
            ]);
            $message = 'Monthly account approved for '.$customer->name.'.';
        } else {
            $customer->update([
                'account_type' => 'regular',
                'monthly_status' => 'rejected',
            ]);
            $message = 'Monthly account request rejected.';
        }

        if (! empty($validated['notes'])) {
            $customer->update(['notes' => trim(($customer->notes ? $customer->notes."\n" : '').$validated['notes'])]);
        }

        return back()->with('success', $message);
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'max:20', function ($attribute, $value, $fail) {
                if (! is_valid_pakistani_mobile($value)) {
                    $fail('Please enter a valid Pakistani mobile number, for example 0300 1234567.');
                }
            }],
            'alternate_phone' => ['nullable', 'string', 'max:20', function ($attribute, $value, $fail) {
                if ($value && ! is_valid_pakistani_mobile($value)) {
                    $fail('Please enter a valid alternate mobile number.');
                }
            }],
            'address' => ['nullable', 'string', 'max:500'],
            'area' => ['nullable', 'string', 'max:120'],
            'monthly_status' => ['required', Rule::in(['none', 'pending', 'approved', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
