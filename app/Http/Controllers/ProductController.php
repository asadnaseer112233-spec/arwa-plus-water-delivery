<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::active()->ordered()->get();
        $business = Setting::business();

        return view('pages.products', compact('products', 'business'));
    }
}
