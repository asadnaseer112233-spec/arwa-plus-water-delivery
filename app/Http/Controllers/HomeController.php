<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;

class HomeController extends Controller
{
    public function index()
    {
        $products = Product::active()->ordered()->get();
        $business = Setting::business();

        return view('pages.home', compact('products', 'business'));
    }
}
