<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use App\Services\CartService;
use App\Services\RentalRules;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CatalogController extends Controller
{
    private function wishIds(): array
    {
        return Auth::check() ? Auth::user()->wishlist()->pluck('products.id')->all() : [];
    }

    public function home()
    {
        $featured = Product::active()->with('sizes')->withAvg('reviews', 'rating')->withCount('reviews')
            ->latest()->take(8)->get();
        $reviews = Review::with(['user', 'product'])->whereNotNull('comment')->latest()->take(3)->get();

        return view('home', [
            'featured' => $featured,
            'reviews' => $reviews,
            'wishIds' => $this->wishIds(),
        ]);
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $gender = (string) $request->query('gender', 'all');
        $category = (string) $request->query('category', 'all');
        $sort = (string) $request->query('sort', 'popular');

        $query = Product::active()->with('sizes')->withAvg('reviews', 'rating')->withCount('reviews');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', '%' . $q . '%')->orWhere('category', 'like', '%' . $q . '%');
            });
        }
        if (in_array($gender, ['Pria', 'Wanita'], true)) {
            $query->whereIn('gender', [$gender, 'Unisex']);
        } elseif ($gender === 'Unisex') {
            $query->where('gender', 'Unisex');
        }
        if ($category !== 'all' && $category !== '') {
            $query->where('category', $category);
        }

        switch ($sort) {
            case 'price-low':
                $query->orderBy('price');
                break;
            case 'price-high':
                $query->orderByDesc('price');
                break;
            case 'rating':
                $query->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count');
                break;
            case 'newest':
                $query->latest();
                break;
            default:
                $query->orderByDesc('reviews_count')->latest();
        }

        $products = $query->paginate(12)->withQueryString();

        return view('catalog.index', [
            'products' => $products,
            'categories' => Product::active()->distinct()->orderBy('category')->pluck('category'),
            'filters' => compact('q', 'gender', 'category', 'sort'),
            'wishIds' => $this->wishIds(),
        ]);
    }

    public function show(Product $product)
    {
        if (!$product->is_active && !(Auth::check() && Auth::user()->isAdmin())) {
            abort(404);
        }
        $product->load('sizes');
        $product->loadAvg('reviews', 'rating');
        $product->loadCount('reviews');
        $reviews = $product->reviews()->with('user')->latest()->take(10)->get();
        $related = Product::active()->with('sizes')->withAvg('reviews', 'rating')->withCount('reviews')
            ->where('id', '!=', $product->id)->where('category', $product->category)->take(4)->get();

        $start = RentalRules::minStart();

        return view('catalog.show', [
            'product' => $product,
            'reviews' => $reviews,
            'related' => $related,
            'wishIds' => $this->wishIds(),
            'minStart' => $start,
            'maxStart' => RentalRules::maxStart(),
            'defaultStart' => $start,
            'defaultEnd' => RentalRules::addDays($start, 2),
            'maxDays' => RentalRules::MAX_DAYS,
        ]);
    }

    /** JSON ketersediaan per ukuran untuk rentang tanggal (dipanggil dari halaman produk). */
    public function availability(Request $request, Product $product)
    {
        $start = (string) $request->query('start');
        $end = (string) $request->query('end');
        $size = (string) $request->query('size', '');

        $error = RentalRules::validate($start, $end);
        if ($error) {
            return response()->json(['valid' => false, 'error' => $error]);
        }

        $product->load('sizes');
        $days = RentalRules::days($start, $end);

        $sizes = [];
        foreach ($product->sizes as $s) {
            $free = StockService::free($product, $s->size, $start, $end, CartService::holdsFor($product->id, $s->size));
            $sizes[] = ['size' => $s->size, 'free' => $free];
        }

        $next = null;
        if ($size !== '') {
            $current = collect($sizes)->firstWhere('size', $size);
            if ($current && $current['free'] < 1) {
                $next = StockService::nextStart($product, $size, $days, CartService::holdsFor($product->id, $size));
            }
        }

        return response()->json([
            'valid' => true,
            'days' => $days,
            'sizes' => $sizes,
            'next_start' => $next,
            'subtotal' => $product->price * $days,
            'deposit' => (int) $product->deposit,
            'total' => $product->price * $days + (int) $product->deposit,
        ]);
    }
}
