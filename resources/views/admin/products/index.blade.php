@extends('layouts.admin')

@section('title', 'Produk & Stok')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-serif font-bold text-pine-900">Produk &amp; Stok</h1>
        <a href="{{ route('admin.products.create') }}" class="px-5 py-2.5 btn-gold text-sm"><i class="fa-solid fa-plus mr-1" aria-hidden="true"></i> Tambah Produk</a>
    </div>

    <form method="GET" class="mb-4 flex gap-2" role="search">
        <label for="q" class="sr-only">Cari produk</label>
        <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Cari nama atau kategori..." class="field max-w-sm">
        <button type="submit" class="px-4 py-2.5 btn-soft text-sm">Cari</button>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-mist-100 text-ink-700">
                <tr>
                    <th scope="col" class="p-3">Produk</th><th scope="col" class="p-3">Kategori</th><th scope="col" class="p-3">Harga/hari</th>
                    <th scope="col" class="p-3">Deposit</th><th scope="col" class="p-3">Stok per ukuran</th><th scope="col" class="p-3">Status</th><th scope="col" class="p-3"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-mist-200">
                @forelse($products as $p)
                    <tr class="align-middle">
                        <td class="p-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $p->image_url }}" alt="" width="48" height="48" class="w-12 h-12 rounded-lg object-cover border border-mist-200">
                                <span class="font-semibold text-ink-900">{{ $p->name }}</span>
                            </div>
                        </td>
                        <td class="p-3 text-ink-700">{{ $p->category }}<div class="text-xs text-ink-500">{{ $p->gender }}</div></td>
                        <td class="p-3 font-bold text-gold-800 whitespace-nowrap">{{ \App\Support\Fmt::rupiah($p->price) }}</td>
                        <td class="p-3 text-ink-700 whitespace-nowrap">{{ \App\Support\Fmt::rupiah($p->deposit) }}</td>
                        <td class="p-3 text-ink-700">{{ $p->sizes->map(fn ($s) => $s->size . ': ' . $s->stock)->implode(' · ') ?: '-' }}</td>
                        <td class="p-3">
                            @if($p->is_active)<span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-300 text-xs font-bold">Aktif</span>
                            @else<span class="px-2.5 py-1 rounded-full bg-mist-100 text-ink-500 border border-mist-300 text-xs font-bold">Nonaktif</span>@endif
                        </td>
                        <td class="p-3 whitespace-nowrap text-right">
                            <a href="{{ route('admin.products.edit', $p) }}" class="px-3 py-1.5 btn-soft text-xs">Ubah</a>
                            <form method="POST" action="{{ route('admin.products.destroy', $p) }}" class="inline" onsubmit="return confirm('Hapus produk {{ addslashes($p->name) }}? Riwayat pesanan tetap tersimpan.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 text-xs rounded-xl border border-rose-300 text-rose-700 hover:bg-rose-50 font-semibold">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-8 text-center text-ink-500">Belum ada produk. Klik "Tambah Produk".</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['paginator' => $products])
@endsection
