<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    public function index()
    {
        $products = Auth::user()->wishlist()->where('is_active', true)
            ->with('sizes')->withAvg('reviews', 'rating')->withCount('reviews')->get();

        return view('wishlist.index', [
            'products' => $products,
            'wishIds' => $products->pluck('id')->all(),
        ]);
    }

    public function toggle(Product $product)
    {
        $result = Auth::user()->wishlist()->toggle($product->id);
        $added = count($result['attached']) > 0;
        return back()->with('success', $added ? $product->name . ' ditambahkan ke wishlist.' : $product->name . ' dihapus dari wishlist.');
    }
}
