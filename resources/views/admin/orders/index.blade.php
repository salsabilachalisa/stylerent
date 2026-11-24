@extends('layouts.admin')

@section('title', 'Pesanan')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-serif font-bold text-pine-900">Pesanan</h1>
        <a href="{{ route('admin.orders.export') }}" class="px-4 py-2.5 btn-soft text-sm"><i class="fa-solid fa-file-csv mr-1" aria-hidden="true"></i> Ekspor CSV</a>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2" role="search" data-autosubmit>
        <label for="q" class="sr-only">Cari pesanan</label>
        <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Kode, nama, atau HP..." class="field max-w-xs">
        <label for="status" class="sr-only">Filter status</label>
        <select id="status" name="status" class="field !w-auto">
            <option value="all">Semua status</option>
            @foreach(\App\Models\Order::LABELS as $key => $label)
                <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2.5 btn-soft text-sm">Terapkan</button>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-mist-100 text-ink-700">
                <tr><th scope="col" class="p-3">Kode</th><th scope="col" class="p-3">Penyewa</th><th scope="col" class="p-3">Item</th><th scope="col" class="p-3">Total</th><th scope="col" class="p-3">Status</th><th scope="col" class="p-3"><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody class="divide-y divide-mist-200">
                @forelse($orders as $o)
                    <tr class="align-top">
                        <td class="p-3 font-mono font-bold text-ink-900 whitespace-nowrap">{{ $o->code }}<div class="text-xs font-sans font-normal text-ink-500">{{ \App\Support\Fmt::datetime($o->created_at) }}</div></td>
                        <td class="p-3"><div class="font-semibold text-ink-900">{{ $o->customer_name }}</div><div class="text-xs text-ink-500">{{ $o->phone }}</div></td>
                        <td class="p-3 text-ink-700">
                            @foreach($o->items as $i)
                                <div>{{ $i->product_name }} ({{ $i->size }}) <span class="text-xs text-ink-500">{{ \App\Support\Fmt::date($i->start_date) }} – {{ \App\Support\Fmt::date($i->end_date) }}</span></div>
                            @endforeach
                        </td>
                        <td class="p-3 font-bold text-gold-800 whitespace-nowrap">{{ \App\Support\Fmt::rupiah($o->total) }}</td>
                        <td class="p-3">@include('partials.status', ['status' => $o->status])</td>
                        <td class="p-3 text-right whitespace-nowrap">
                            @if($o->isPaid())<a href="{{ route('admin.orders.invoice', $o) }}" target="_blank" rel="noopener" class="px-3 py-1.5 btn-soft text-xs mr-1"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i> Invoice</a>@endif
                            <a href="{{ route('admin.orders.show', $o) }}" class="px-3 py-1.5 btn-gold text-xs">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-8 text-center text-ink-500">Tidak ada pesanan yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['paginator' => $orders])
@endsection
