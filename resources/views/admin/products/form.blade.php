@extends('layouts.admin')

@php $editing = $product->exists; @endphp

@section('title', $editing ? 'Ubah Produk' : 'Tambah Produk')

@section('content')
    <a href="{{ route('admin.products.index') }}" class="text-sm text-gold-700 underline">&larr; Semua produk</a>
    <h1 class="text-2xl font-serif font-bold text-pine-900 mt-1 mb-6">{{ $editing ? 'Ubah Produk' : 'Tambah Produk' }}</h1>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}" class="card p-6 space-y-5 max-w-3xl" novalidate>
        @csrf
        @if($editing) @method('PUT') @endif

        <div>
            <label for="name" class="label">Nama produk *</label>
            <input type="text" id="name" name="name" value="{{ old('name', $product->name) }}" class="field @error('name') field-error @enderror" required>
            @error('name')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="category" class="label">Kategori *</label>
                <input type="text" id="category" name="category" list="category-list" value="{{ old('category', $product->category) }}" class="field @error('category') field-error @enderror" placeholder="mis. Gaun Malam" required>
                <datalist id="category-list">@foreach($categories as $c)<option value="{{ $c }}">@endforeach</datalist>
                @error('category')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="gender" class="label">Gender *</label>
                <select id="gender" name="gender" class="field">
                    @foreach(['Pria', 'Wanita', 'Unisex'] as $g)
                        <option value="{{ $g }}" {{ old('gender', $product->gender) === $g ? 'selected' : '' }}>{{ $g }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="price" class="label">Harga sewa per hari (Rp) *</label>
                <input type="number" id="price" name="price" min="1000" step="1000" value="{{ old('price', $product->price) }}" class="field @error('price') field-error @enderror" required>
                @error('price')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="deposit" class="label">Deposit refundable (Rp) *</label>
                <input type="number" id="deposit" name="deposit" min="0" step="1000" value="{{ old('deposit', $product->deposit ?? 0) }}" class="field @error('deposit') field-error @enderror" required>
                @error('deposit')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="description" class="label">Deskripsi</label>
            <textarea id="description" name="description" rows="3" maxlength="2000" class="field">{{ old('description', $product->description) }}</textarea>
        </div>

        <div>
            <label for="image" class="label">Foto produk {{ $editing ? '(kosongkan jika tidak diganti)' : '' }}</label>
            @if($editing && $product->image)
                <img src="{{ $product->image_url }}" alt="Foto saat ini" class="w-28 h-36 object-cover rounded-lg border border-mist-200 mb-2">
            @endif
            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" class="w-full text-sm text-ink-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-gold-100 file:text-gold-800 hover:file:bg-gold-200">
            <p class="text-xs text-ink-500 mt-1">JPG/PNG/WebP, maks. 3 MB. Disarankan rasio 4:5 (potret).</p>
            @error('image')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <fieldset>
            <legend class="label">Ukuran &amp; stok unit *</legend>
            <div id="size-rows" class="space-y-2">
                @foreach(old('sizes', $sizes) as $i => $row)
                    <div class="size-row flex items-center gap-2">
                        <label class="sr-only" for="size-{{ $i }}">Ukuran</label>
                        <input type="text" id="size-{{ $i }}" name="sizes[{{ $i }}][size]" value="{{ $row['size'] }}" placeholder="Ukuran (S/M/L/40)" maxlength="10" class="field !w-40" required>
                        <label class="sr-only" for="stock-{{ $i }}">Stok</label>
                        <input type="number" id="stock-{{ $i }}" name="sizes[{{ $i }}][stock]" value="{{ $row['stock'] }}" min="0" max="1000" class="field !w-28" required>
                        <span class="text-xs text-ink-500">unit</span>
                        <button type="button" data-remove-size class="ml-1 w-9 h-9 text-ink-500 hover:text-rose-600" aria-label="Hapus baris ukuran"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                    </div>
                @endforeach
            </div>
            <button type="button" id="add-size" class="mt-3 px-4 py-2 btn-soft text-sm"><i class="fa-solid fa-plus mr-1" aria-hidden="true"></i> Tambah ukuran</button>
            @error('sizes')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
            @error('sizes.*.size')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
            @error('sizes.*.stock')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
        </fieldset>

        <label class="flex items-center gap-2 text-sm text-ink-700">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }}>
            Tampilkan di katalog (aktif)
        </label>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="px-6 py-3 btn-gold text-sm">Simpan</button>
            <a href="{{ route('admin.products.index') }}" class="px-6 py-3 btn-soft text-sm">Batal</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin.js') }}"></script>
@endpush
