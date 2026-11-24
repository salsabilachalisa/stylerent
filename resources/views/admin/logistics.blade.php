@extends('layouts.admin')

@section('title', 'Pengiriman & Pengembalian')

@section('content')
    <h1 class="text-2xl font-serif font-bold text-pine-900 mb-1">Pengiriman &amp; Pengembalian</h1>
    <p class="text-sm text-ink-500 mb-6">Antrian kerja hari ini ({{ \App\Support\Fmt::date($today) }}). Denda keterlambatan: {{ $store['late_fee_percent'] }}% dari harga sewa harian per hari terlambat.</p>

    @php
        $wa = fn ($o) => \App\Support\Notify::waLink($o, $store);
    @endphp

    <div class="space-y-8">
        {{-- 1. Perlu dikirim --}}
        <section aria-labelledby="kirim-title">
            <h2 id="kirim-title" class="font-serif font-bold text-lg text-pine-900 mb-3"><i class="fa-solid fa-truck-fast text-gold-600 mr-1" aria-hidden="true"></i> Perlu dikirim ({{ $ship->count() }})</h2>
            <div class="card overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-mist-100 text-ink-700">
                        <tr><th scope="col" class="p-3">Pesanan</th><th scope="col" class="p-3">Penyewa &amp; alamat</th><th scope="col" class="p-3">Mulai sewa</th><th scope="col" class="p-3"><span class="sr-only">Aksi</span></th></tr>
                    </thead>
                    <tbody class="divide-y divide-mist-200">
                        @forelse($ship as $o)
                            @php $start = $o->items->min('start_date')->format('Y-m-d'); @endphp
                            <tr class="align-top">
                                <td class="p-3"><a href="{{ route('admin.orders.show', $o) }}" class="font-mono font-bold text-gold-800 underline">{{ $o->code }}</a><div class="text-xs text-ink-500">{{ $o->items->count() }} barang</div></td>
                                <td class="p-3 text-ink-700"><b>{{ $o->customer_name }}</b> · {{ $o->phone }}<div class="text-xs text-ink-500 whitespace-pre-line">{{ \Illuminate\Support\Str::limit($o->address, 90) }}</div></td>
                                <td class="p-3 {{ $start <= $today ? 'text-rose-700 font-bold' : 'text-ink-700' }}">{{ \App\Support\Fmt::date($start) }}{{ $start <= $today ? ' (segera!)' : '' }}</td>
                                <td class="p-3 whitespace-nowrap text-right">
                                    <form method="POST" action="{{ route('admin.orders.status', $o) }}" class="inline">@csrf<input type="hidden" name="status" value="dikirim"><button type="submit" class="px-3 py-1.5 btn-gold text-xs">Tandai dikirim</button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-6 text-center text-ink-500">Tidak ada pesanan yang menunggu dikirim.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 2. Sedang dikirim / disewa --}}
        <section aria-labelledby="sewa-title">
            <h2 id="sewa-title" class="font-serif font-bold text-lg text-pine-900 mb-3"><i class="fa-solid fa-hourglass-half text-gold-600 mr-1" aria-hidden="true"></i> Dalam pengiriman / sedang disewa ({{ $active->count() }})</h2>
            <div class="card overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-mist-100 text-ink-700">
                        <tr><th scope="col" class="p-3">Pesanan</th><th scope="col" class="p-3">Penyewa</th><th scope="col" class="p-3">Status</th><th scope="col" class="p-3">Jatuh tempo kembali</th><th scope="col" class="p-3"><span class="sr-only">Aksi</span></th></tr>
                    </thead>
                    <tbody class="divide-y divide-mist-200">
                        @forelse($active as $o)
                            <tr class="align-top {{ $o->late_days > 0 ? 'bg-rose-50' : '' }}">
                                <td class="p-3"><a href="{{ route('admin.orders.show', $o) }}" class="font-mono font-bold text-gold-800 underline">{{ $o->code }}</a></td>
                                <td class="p-3 text-ink-700"><b>{{ $o->customer_name }}</b> · {{ $o->phone }}</td>
                                <td class="p-3">@include('partials.status', ['status' => $o->status])</td>
                                <td class="p-3">
                                    {{ \App\Support\Fmt::date($o->due) }}
                                    @if($o->late_days > 0)
                                        <div class="text-xs font-bold text-rose-700">Terlambat {{ $o->late_days }} hari · denda sementara {{ \App\Support\Fmt::rupiah($o->late_estimate) }}</div>
                                    @elseif($o->due === $today)
                                        <div class="text-xs font-bold text-gold-800">Jatuh tempo hari ini</div>
                                    @endif
                                </td>
                                <td class="p-3 whitespace-nowrap text-right space-x-1">
                                    @if($o->status === 'dikirim')
                                        <form method="POST" action="{{ route('admin.orders.status', $o) }}" class="inline">@csrf<input type="hidden" name="status" value="disewa"><button type="submit" class="px-3 py-1.5 btn-soft text-xs">Diterima pelanggan</button></form>
                                    @else
                                        <form method="POST" action="{{ route('admin.orders.status', $o) }}" class="inline" onsubmit="return confirm('Tandai barang sudah kembali? Denda dihitung otomatis dari hari ini.');">@csrf<input type="hidden" name="status" value="dikembalikan"><button type="submit" class="px-3 py-1.5 btn-gold text-xs">Barang kembali</button></form>
                                    @endif
                                    @if($o->late_days > 0 && $wa($o))
                                        <a href="https://wa.me/{{ \App\Support\Notify::waNumber($o->phone) }}?text={{ rawurlencode('Halo ' . $o->customer_name . ', pesanan ' . $o->code . ' sudah melewati tanggal pengembalian (' . \App\Support\Fmt::date($o->due) . '). Mohon segera dikembalikan. Denda keterlambatan berlaku ' . $store['late_fee_percent'] . '% dari harga sewa harian per hari. Terima kasih. — ' . $store['name']) }}" target="_blank" rel="noopener" class="px-3 py-1.5 text-xs rounded-xl border border-rose-300 text-rose-700 hover:bg-rose-50 font-semibold inline-block"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Ingatkan</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-6 text-center text-ink-500">Tidak ada barang yang sedang disewa.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 3. Menunggu pemeriksaan --}}
        <section aria-labelledby="cek-title">
            <h2 id="cek-title" class="font-serif font-bold text-lg text-pine-900 mb-3"><i class="fa-solid fa-magnifying-glass text-gold-600 mr-1" aria-hidden="true"></i> Menunggu pemeriksaan &amp; pengembalian deposit ({{ $checking->count() }})</h2>
            <div class="card overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-mist-100 text-ink-700">
                        <tr><th scope="col" class="p-3">Pesanan</th><th scope="col" class="p-3">Penyewa</th><th scope="col" class="p-3">Kembali</th><th scope="col" class="p-3">Denda</th><th scope="col" class="p-3">Deposit</th><th scope="col" class="p-3"><span class="sr-only">Aksi</span></th></tr>
                    </thead>
                    <tbody class="divide-y divide-mist-200">
                        @forelse($checking as $o)
                            <tr>
                                <td class="p-3"><a href="{{ route('admin.orders.show', $o) }}" class="font-mono font-bold text-gold-800 underline">{{ $o->code }}</a></td>
                                <td class="p-3 text-ink-700">{{ $o->customer_name }}</td>
                                <td class="p-3 text-ink-700">{{ \App\Support\Fmt::date($o->returned_at) }}</td>
                                <td class="p-3 {{ $o->late_fee > 0 ? 'text-rose-700 font-bold' : 'text-ink-500' }}">{{ $o->late_fee > 0 ? \App\Support\Fmt::rupiah($o->late_fee) : '-' }}</td>
                                <td class="p-3 text-ink-700">{{ \App\Support\Fmt::rupiah($o->deposit_total) }}</td>
                                <td class="p-3 text-right"><a href="{{ route('admin.orders.show', $o) }}" class="px-3 py-1.5 btn-gold text-xs inline-block">Periksa &amp; selesaikan</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-ink-500">Tidak ada pengembalian yang menunggu pemeriksaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
