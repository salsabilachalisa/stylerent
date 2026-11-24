@extends('layouts.admin')

@section('title', 'Laporan Keuangan')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-serif font-bold text-pine-900">Laporan Keuangan</h1>
            <p class="text-sm text-ink-500">{{ $monthLabel }} · pesanan dihitung pada bulan pembayaran diverifikasi</p>
        </div>
        <form method="GET" action="{{ route('admin.reports.index') }}" class="flex items-end gap-2" data-autosubmit>
            <div>
                <label for="bulan" class="label">Bulan</label>
                <select id="bulan" name="bulan" class="field !w-auto">
                    @foreach($months as $val => $label)
                        <option value="{{ $val }}" {{ $val === $month ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button type="submit" class="px-4 py-2.5 btn-soft text-sm">Tampilkan</button></noscript>
            <a href="{{ route('admin.reports.export', ['bulan' => $month]) }}" class="px-4 py-2.5 btn-gold text-sm no-print"><i class="fa-solid fa-file-csv mr-1" aria-hidden="true"></i> Ekspor CSV</a>
            <button type="button" data-print class="px-4 py-2.5 btn-soft text-sm no-print"><i class="fa-solid fa-print mr-1" aria-hidden="true"></i> Cetak</button>
        </form>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="card p-5 lg:col-span-2 border-gold-300">
            <div class="text-xs font-bold text-ink-500 uppercase">Pendapatan bersih</div>
            <div class="text-3xl font-serif font-bold text-gold-800 mt-1">{{ \App\Support\Fmt::rupiah($summary['Pendapatan bersih']) }}</div>
            <div class="text-xs text-ink-500 mt-1">sewa − diskon + denda · {{ $summary['Jumlah pesanan dibayar'] }} pesanan</div>
        </div>
        <div class="card p-5"><div class="text-xs font-bold text-ink-500 uppercase">Denda keterlambatan</div><div class="text-xl font-bold text-rose-700 mt-1">{{ \App\Support\Fmt::rupiah($summary['Denda keterlambatan']) }}</div></div>
        <div class="card p-5"><div class="text-xs font-bold text-ink-500 uppercase">Diskon voucher</div><div class="text-xl font-bold text-ink-900 mt-1">{{ \App\Support\Fmt::rupiah($summary['Diskon voucher']) }}</div></div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <section class="card p-5" aria-labelledby="rincian-title">
            <h2 id="rincian-title" class="font-serif font-bold text-lg text-pine-900 mb-3">Rincian</h2>
            <dl class="text-sm space-y-2">
                @foreach($summary as $label => $value)
                    <div class="flex justify-between {{ $label === 'Pendapatan bersih' ? 'font-bold text-ink-900 pt-2 border-t border-mist-300' : 'text-ink-700' }}">
                        <dt>{{ $label }}</dt>
                        <dd>{{ $label === 'Jumlah pesanan dibayar' ? $value : \App\Support\Fmt::rupiah($value) }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="text-xs text-ink-500 mt-3">Deposit bukan pendapatan: itu uang jaminan milik pelanggan, kecuali bagian yang dipotong sebagai denda.</p>
        </section>

        <section class="card p-5" aria-labelledby="top-title">
            <h2 id="top-title" class="font-serif font-bold text-lg text-pine-900 mb-3">Produk Terlaris</h2>
            @if(count($top))
                <ol class="space-y-2 text-sm">
                    @foreach($top as $n => $t)
                        <li class="flex items-center gap-3">
                            <span class="w-6 h-6 rounded-full gold-gradient text-gold-800 text-xs font-bold flex items-center justify-center">{{ $n + 1 }}</span>
                            <span class="flex-grow text-ink-900 font-semibold">{{ $t['name'] }}</span>
                            <span class="text-ink-500">{{ $t['qty'] }}×</span>
                            <span class="font-bold text-ink-700">{{ \App\Support\Fmt::rupiah($t['revenue']) }}</span>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="text-sm text-ink-500">Belum ada penyewaan yang dibayar pada bulan ini.</p>
            @endif
        </section>
    </div>

    @if(count($daily))
        @php $maxDay = max($daily); @endphp
        <section class="card p-5 mb-6" aria-labelledby="harian-title">
            <h2 id="harian-title" class="font-serif font-bold text-lg text-pine-900 mb-3">Pendapatan Harian</h2>
            <ul class="space-y-1.5 text-sm">
                @foreach($daily as $date => $amount)
                    <li class="flex items-center gap-3">
                        <span class="w-28 text-ink-500 shrink-0">{{ \App\Support\Fmt::date($date) }}</span>
                        <span class="flex-grow h-3 rounded-full bg-mist-100 overflow-hidden" aria-hidden="true"><span class="block h-full gold-gradient" style="width: {{ $maxDay > 0 ? max(2, round($amount / $maxDay * 100)) : 0 }}%"></span></span>
                        <span class="w-28 text-right font-semibold text-ink-700 shrink-0">{{ \App\Support\Fmt::rupiah($amount) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="card overflow-x-auto" aria-labelledby="pesanan-title">
        <h2 id="pesanan-title" class="font-serif font-bold text-lg text-pine-900 p-5 pb-3">Pesanan pada Bulan Ini</h2>
        <table class="w-full text-sm text-left">
            <thead class="bg-mist-100 text-ink-700">
                <tr><th scope="col" class="p-3">Kode</th><th scope="col" class="p-3">Dibayar</th><th scope="col" class="p-3">Pelanggan</th><th scope="col" class="p-3">Status</th><th scope="col" class="p-3 text-right">Pendapatan</th></tr>
            </thead>
            <tbody class="divide-y divide-mist-200">
                @forelse($orders as $o)
                    <tr>
                        <td class="p-3"><a href="{{ route('admin.orders.show', $o) }}" class="font-mono font-bold text-gold-800 underline">{{ $o->code }}</a></td>
                        <td class="p-3 text-ink-700">{{ \App\Support\Fmt::date($o->paid_at) }}</td>
                        <td class="p-3 text-ink-700">{{ $o->customer_name }}</td>
                        <td class="p-3">@include('partials.status', ['status' => $o->status])</td>
                        <td class="p-3 text-right font-semibold text-ink-900">{{ \App\Support\Fmt::rupiah($o->subtotal - $o->discount + $o->late_fee) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-8 text-center text-ink-500">Tidak ada pesanan dibayar pada bulan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
