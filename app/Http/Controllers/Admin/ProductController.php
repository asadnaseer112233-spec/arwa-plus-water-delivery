<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::ordered()->get();

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        return view('admin.products.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validatedData($request);

        $slugBase = Str::slug($validated['name']);
        $slug = $slugBase;
        $counter = 2;

        while (Product::where('slug', $slug)->exists()) {
            $slug = $slugBase.'-'.$counter++;
        }

        $imagePath = $this->storeImage($request);

        Product::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'size_litres' => $validated['size_litres'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'image_path' => $imagePath,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('admin.products.index')->with('success', 'Product added successfully.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.edit', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $this->validatedData($request);
        $imagePath = $this->storeImage($request) ?? $product->image_path;

        $product->update([
            'name' => $validated['name'],
            'size_litres' => $validated['size_litres'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'image_path' => $imagePath,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product updated. The new price is already live on the website.');
    }

    public function toggleAvailability(Product $product)
    {
        if ($product->is_active && Product::where('is_active', true)->count() <= 1) {
            return back()->with('error', 'At least one product must remain available for customers to order.');
        }

        $product->update(['is_active' => ! $product->is_active]);

        $status = $product->is_active ? 'available' : 'unavailable';
        $message = $product->name.' is now '.$status.' on the website.';

        if (! $product->is_active) {
            $message .= ' Customers with this product in an unfinished order will see a validation message.';
        }

        return back()->with('success', $message);
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'size_litres' => ['required', 'integer', 'min:1', 'max:100'],
            'price' => ['required', 'numeric', 'min:1', 'max:100000'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', Rule::in(['0', '1', 0, 1, 'on'])],
        ]);
    }

    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $file = $request->file('image');
        $filename = 'product-'.now()->format('YmdHis').'-'.Str::lower(Str::random(6)).'.'.$file->getClientOriginalExtension();
        $file->move(public_path('assets/images/products'), $filename);

        return 'assets/images/products/'.$filename;
    }
}
