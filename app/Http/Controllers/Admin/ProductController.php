<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $products = Product::with('sizes')
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%' . $q . '%')->orWhere('category', 'like', '%' . $q . '%'))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.products.index', ['products' => $products, 'q' => $q]);
    }

    public function create()
    {
        return view('admin.products.form', [
            'product' => new Product(['gender' => 'Unisex', 'is_active' => true]),
            'sizes' => [['size' => '', 'stock' => 1]],
            'categories' => Product::distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $product = Product::create($data['product'] + ['slug' => $this->uniqueSlug($data['product']['name'])]);
        $this->syncSizes($product, $data['sizes']);
        if ($request->hasFile('image')) {
            $product->update(['image' => $this->storeImage($request)]);
        }
        return redirect()->route('admin.products.index')->with('success', 'Produk "' . $product->name . '" ditambahkan.');
    }

    public function edit(Product $product)
    {
        $product->load('sizes');
        return view('admin.products.form', [
            'product' => $product,
            'sizes' => $product->sizes->map(fn ($s) => ['size' => $s->size, 'stock' => $s->stock])->all(),
            'categories' => Product::distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request);
        $product->update($data['product']);
        $this->syncSizes($product, $data['sizes']);
        if ($request->hasFile('image')) {
            $this->deleteImage($product->image);
            $product->update(['image' => $this->storeImage($request)]);
        }
        return redirect()->route('admin.products.index')->with('success', 'Produk "' . $product->name . '" diperbarui.');
    }

    public function destroy(Product $product)
    {
        $name = $product->name;
        $this->deleteImage($product->image);
        $product->delete();   // riwayat pesanan tetap ada (nama produk disalin ke order_items)
        return redirect()->route('admin.products.index')->with('success', 'Produk "' . $name . '" dihapus.');
    }

    /* ---------- helper ---------- */

    private function validated(Request $request): array
    {
        $v = $this->validateId($request, [
            'name' => 'required|string|max:120',
            'category' => 'required|string|max:60',
            'gender' => 'required|in:Pria,Wanita,Unisex',
            'price' => 'required|integer|min:1000|max:100000000',
            'deposit' => 'required|integer|min:0|max:100000000',
            'description' => 'nullable|string|max:2000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'sizes' => 'required|array|min:1',
            'sizes.*.size' => 'required|string|max:10',
            'sizes.*.stock' => 'required|integer|min:0|max:1000',
        ], [
            'name' => 'Nama produk', 'category' => 'Kategori', 'gender' => 'Gender', 'price' => 'Harga sewa per hari',
            'deposit' => 'Deposit', 'description' => 'Deskripsi', 'image' => 'Foto produk', 'sizes' => 'Ukuran',
            'sizes.*.size' => 'Nama ukuran', 'sizes.*.stock' => 'Stok',
        ]);

        $sizes = [];
        foreach ($v['sizes'] as $row) {
            $label = trim($row['size']);
            if (isset($sizes[$label])) {
                abort(back()->withInput()->withErrors(['sizes' => 'Ukuran "' . $label . '" diisi dua kali.']));
            }
            $sizes[$label] = (int) $row['stock'];
        }

        return [
            'product' => [
                'name' => $v['name'],
                'category' => $v['category'],
                'gender' => $v['gender'],
                'price' => $v['price'],
                'deposit' => $v['deposit'],
                'description' => $v['description'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ],
            'sizes' => $sizes,
        ];
    }

    private function syncSizes(Product $product, array $sizes): void
    {
        foreach ($sizes as $label => $stock) {
            $product->sizes()->updateOrCreate(['size' => (string) $label], ['stock' => $stock]);
        }
        $product->sizes()->whereNotIn('size', array_map('strval', array_keys($sizes)))->delete();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;
        $i = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    private function storeImage(Request $request): string
    {
        $file = $request->file('image');
        $name = Str::random(24) . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/products'), $name);
        return 'uploads/products/' . $name;
    }

    private function deleteImage(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/products/') && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }
}
