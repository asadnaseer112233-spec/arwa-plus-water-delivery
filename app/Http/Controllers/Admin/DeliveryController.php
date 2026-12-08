<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPersonnel;
use App\Models\Order;
use App\Services\OrderWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeliveryController extends Controller
{
    public function __construct(private readonly OrderWorkflowService $workflow)
    {
    }

    // Show delivery board: confirmed/out-for-delivery and delivered today.
    public function index()
    {
        $awaiting = Order::with(['items', 'assignment.personnel'])
            ->whereIn('status', [Order::STATUS_CONFIRMED, Order::STATUS_OUT_FOR_DELIVERY])
            ->orderByRaw("CASE status WHEN 'confirmed' THEN 1 WHEN 'out_for_delivery' THEN 2 ELSE 3 END")
            ->latest()
            ->get();

        $deliveredToday = Order::with(['items', 'assignment.personnel'])
            ->where('status', Order::STATUS_DELIVERED)
            ->whereDate('delivered_at', today())
            ->latest('delivered_at')
            ->take(30)
            ->get();

        $personnel = DeliveryPersonnel::active()->orderBy('name')->get();

        $stats = [
            'confirmed' => Order::where('status', Order::STATUS_CONFIRMED)->count(),
            'out_for_delivery' => Order::where('status', Order::STATUS_OUT_FOR_DELIVERY)->count(),
            'delivered_today' => $deliveredToday->count(),
            'unassigned' => $awaiting->whereNull('assignment')->count(),
        ];

        return view('admin.deliveries.index', compact('awaiting', 'deliveredToday', 'personnel', 'stats'));
    }

    public function personnel()
    {
        $personnel = DeliveryPersonnel::withCount([
            'assignments as active_assignments' => fn ($q) => $q->whereHas('order', fn ($oq) => $oq->whereIn('status', [Order::STATUS_CONFIRMED, Order::STATUS_OUT_FOR_DELIVERY])),
        ])->orderBy('name')->get();

        return view('admin.deliveries.personnel', compact('personnel'));
    }

    public function storePersonnel(Request $request)
    {
        $validated = $this->validatePersonnel($request);

        DeliveryPersonnel::create([
            'name' => $validated['name'],
            'phone' => normalise_phone($validated['phone']),
            'area' => $validated['area'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Delivery rider added.');
    }

    public function updatePersonnel(Request $request, DeliveryPersonnel $personnel)
    {
        $validated = $this->validatePersonnel($request);

        $personnel->update([
            'name' => $validated['name'],
            'phone' => normalise_phone($validated['phone']),
            'area' => $validated['area'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Delivery rider updated.');
    }

    public function assign(Request $request)
    {
        $validated = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'delivery_personnel_id' => ['required', 'exists:delivery_personnel,id'],
        ]);

        $order = Order::findOrFail($validated['order_id']);

        if (! in_array($order->status, [Order::STATUS_CONFIRMED, Order::STATUS_OUT_FOR_DELIVERY], true)) {
            return back()->with('error', 'Only confirmed or out-for-delivery orders can be assigned.');
        }

        $personnel = DeliveryPersonnel::findOrFail($validated['delivery_personnel_id']);
        $this->workflow->assign($order, $personnel, $request->user('admin')?->name);

        return back()->with('success', 'Order '.$order->order_number.' assigned to '.$personnel->name.'.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([Order::STATUS_OUT_FOR_DELIVERY, Order::STATUS_DELIVERED])],
            'mark_paid' => ['nullable', 'boolean'],
        ]);

        if (! in_array($order->status, [Order::STATUS_CONFIRMED, Order::STATUS_OUT_FOR_DELIVERY], true)) {
            return back()->with('error', 'Only confirmed or out-for-delivery orders can be updated here.');
        }

        $this->workflow->updateStatus(
            $order,
            $validated['status'],
            $request->boolean('mark_paid'),
            $request->user('admin')?->name
        );

        return back()->with('success', 'Delivery status for '.$order->order_number.' updated to '.$order->fresh()->statusLabel().'.');
    }

    private function validatePersonnel(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'max:20', function ($attribute, $value, $fail) {
                if (! is_valid_pakistani_mobile($value)) {
                    $fail('Please enter a valid Pakistani mobile number for the rider.');
                }
            }],
            'area' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
