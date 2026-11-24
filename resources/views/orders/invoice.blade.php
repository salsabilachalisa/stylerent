<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $order->code }} — {{ $store['name'] }}</title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="stylesheet" href="{{ asset('css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="bg-mist-100 print:bg-white">
    <div class="max-w-2xl mx-auto my-8 print:my-0 bg-white rounded-2xl print:rounded-none shadow-lg print:shadow-none border border-gold-200 print:border-0 p-8 space-y-6">
        <div class="border-b border-mist-200 pb-4 flex justify-between items-start gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <img src="{{ asset('images/logo-stylerent.png') }}" alt="{{ $store['name'] }}" class="w-8 h-8 object-contain mix-blend-multiply">
                    <span class="text-xl font-bold font-serif text-ink-900">{{ $store['name'] }}</span>
                </div>
                <p class="text-xs text-ink-500 mt-1">{{ $store['address'] }}</p>
                @if($store['phone'] || $store['email'])
                    <p class="text-xs text-ink-500">{{ $store['phone'] }} {{ $store['phone'] && $store['email'] ? '·' : '' }} {{ $store['email'] }}</p>
                @endif
            </div>
            <div class="text-right">
                <div class="text-xs font-bold uppercase tracking-wider text-gold-700">Invoice</div>
                <div class="font-mono font-bold text-ink-900">{{ $order->code }}</div>
                <div class="text-xs text-ink-500">{{ \App\Support\Fmt::date($order->created_at) }}</div>
                <div class="mt-1">@include('partials.status', ['status' => $order->status])</div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 text-sm bg-mist-50 p-4 rounded-xl border border-mist-200">
            <div>
                <span class="text-xs text-ink-500 font-bold uppercase block">Penyewa</span>
                <div class="font-bold text-ink-900">{{ $order->customer_name }}</div>
                <div class="text-ink-700">{{ $order->phone }}</div>
                <div class="text-ink-700 mt-1 whitespace-pre-line">{{ $order->address }}</div>
            </div>
            <div>
                <span class="text-xs text-ink-500 font-bold uppercase block">Pembayaran</span>
                <div class="font-bold text-ink-900">{{ $order->methodLabel() }}</div>
                <div class="text-ink-700">Diverifikasi: {{ \App\Support\Fmt::datetime($order->paid_at) }}</div>
            </div>
        </div>

        <div>
            <h2 class="text-xs font-bold text-ink-700 uppercase tracking-wider mb-2">Rincian Barang Sewa</h2>
            <table class="w-full text-sm">
                <thead class="text-left text-ink-500 border-b border-mist-200">
                    <tr><th scope="col" class="py-2">Barang</th><th scope="col" class="py-2">Periode</th><th scope="col" class="py-2 text-right">Biaya</th></tr>
                </thead>
                <tbody class="divide-y divide-mist-100">
                    @foreach($order->items as $i)
                        <tr>
                            <td class="py-2 font-semibold text-ink-900">{{ $i->product_name }} <span class="font-normal text-ink-500">({{ $i->size }})</span></td>
                            <td class="py-2 text-ink-700">{{ $i->days }} hari<br><span class="text-xs text-ink-500">{{ \App\Support\Fmt::date($i->start_date) }} – {{ \App\Support\Fmt::date($i->end_date) }}</span></td>
                            <td class="py-2 text-right font-bold text-ink-700">{{ \App\Support\Fmt::rupiah($i->price * $i->days) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-1.5 text-sm">
            <div class="flex justify-between text-ink-700"><span>Subtotal sewa</span><span>{{ \App\Support\Fmt::rupiah($order->subtotal) }}</span></div>
            <div class="flex justify-between text-ink-700"><span>Deposit garansi (refundable)</span><span>{{ \App\Support\Fmt::rupiah($order->deposit_total) }}</span></div>
            @if($order->discount > 0)
                <div class="flex justify-between text-emerald-700 font-semibold"><span>Diskon voucher {{ $order->voucher_code }}</span><span>-{{ \App\Support\Fmt::rupiah($order->discount) }}</span></div>
            @endif
            @if($order->late_fee > 0)
                <div class="flex justify-between text-rose-700"><span>Denda keterlambatan (dipotong dari deposit)</span><span>{{ \App\Support\Fmt::rupiah($order->late_fee) }}</span></div>
            @endif
            <div class="flex justify-between font-bold text-ink-900 text-base pt-2 border-t border-mist-300"><span>Total bayar</span><span class="text-gold-800">{{ \App\Support\Fmt::rupiah($order->total) }}</span></div>
        </div>

        <div class="p-3 bg-gold-50 rounded-xl border border-gold-200 text-sm text-gold-800 space-y-1">
            <div class="font-bold">Petunjuk pengembalian</div>
            <div>1. Simpan invoice ini sebagai bukti sewa.</div>
            <div>2. Busana &amp; sepatu tidak perlu dicuci sendiri.</div>
            <div>3. Kurir menjemput barang di alamat pengiriman pada tanggal selesai sewa. Deposit dikembalikan setelah barang diperiksa.</div>
        </div>

        <div class="no-print flex gap-3 pt-2">
            <button type="button" data-print class="flex-1 py-3 btn-gold text-sm"><i class="fa-solid fa-print mr-2" aria-hidden="true"></i> Cetak / Simpan PDF</button>
            <a href="{{ $backUrl ?? route('orders.show', $order) }}" class="flex-1 py-3 btn-soft text-sm text-center">Kembali</a>
        </div>
    </div>
    <script src="{{ asset('js/site.js') }}"></script>
</body>
</html>
