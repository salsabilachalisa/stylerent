@extends('layouts.admin')

@section('title', 'Pesanan ' . $order->code)

@section('content')
    <a href="{{ route('admin.orders.index') }}" class="text-sm text-gold-700 underline">&larr; Semua pesanan</a>
    <div class="flex flex-wrap items-start justify-between gap-3 mt-1 mb-6">
        <div>
            <h1 class="text-2xl font-serif font-bold text-pine-900">Pesanan <span class="font-mono text-xl">{{ $order->code }}</span></h1>
            <p class="text-sm text-ink-500">Dibuat {{ \App\Support\Fmt::datetime($order->created_at) }} · {{ $order->methodLabel() }}</p>
        </div>
        @include('partials.status', ['status' => $order->status])
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <section class="card p-5" aria-labelledby="item-title">
                <h2 id="item-title" class="font-serif font-bold text-lg text-pine-900 mb-3">Barang Sewa</h2>
                <ul class="divide-y divide-mist-200">
                    @foreach($order->items as $i)
                        <li class="py-3 flex gap-3 text-sm">
                            <img src="{{ $i->image_url }}" alt="" width="56" height="56" class="w-14 h-14 rounded-lg object-cover">
                            <div class="flex-grow">
                                <div class="font-semibold text-ink-900">{{ $i->product_name }} <span class="font-normal text-ink-500">(ukuran {{ $i->size }})</span></div>
                                <div class="text-xs text-ink-500">{{ $i->days }} hari · {{ \App\Support\Fmt::date($i->start_date) }} – {{ \App\Support\Fmt::date($i->end_date) }}</div>
                            </div>
                            <div class="font-bold text-ink-700 whitespace-nowrap">{{ \App\Support\Fmt::rupiah($i->price * $i->days) }}</div>
                        </li>
                    @endforeach
                </ul>
                <div class="space-y-1.5 text-sm mt-3">
                    <div class="flex justify-between text-ink-700"><span>Subtotal sewa</span><span>{{ \App\Support\Fmt::rupiah($order->subtotal) }}</span></div>
                    <div class="flex justify-between text-ink-700"><span>Deposit</span><span>{{ \App\Support\Fmt::rupiah($order->deposit_total) }}</span></div>
                    @if($order->discount > 0)<div class="flex justify-between text-emerald-700"><span>Diskon {{ $order->voucher_code }}</span><span>-{{ \App\Support\Fmt::rupiah($order->discount) }}</span></div>@endif
                    <div class="flex justify-between font-bold text-ink-900 pt-2 border-t border-mist-300"><span>Total</span><span class="text-gold-800">{{ \App\Support\Fmt::rupiah($order->total) }}</span></div>
                    @if($order->late_fee > 0)<div class="flex justify-between text-rose-700"><span>Denda keterlambatan (dipotong dari deposit)</span><span>{{ \App\Support\Fmt::rupiah($order->late_fee) }}</span></div>@endif
                    @if($order->deposit_refund !== null)<div class="flex justify-between text-emerald-700"><span>Deposit dikembalikan</span><span>{{ \App\Support\Fmt::rupiah($order->deposit_refund) }}</span></div>@endif
                </div>
            </section>

            <section class="card p-5 text-sm space-y-1" aria-labelledby="penyewa-title">
                <h2 id="penyewa-title" class="font-serif font-bold text-lg text-pine-900 mb-2">Penyewa</h2>
                <div><b>{{ $order->customer_name }}</b> · {{ $order->phone }}</div>
                <div class="text-ink-500">Akun: {{ $order->user ? $order->user->email : '-' }}</div>
                <div class="whitespace-pre-line text-ink-700">{{ $order->address }}</div>
                <div class="pt-3 flex flex-wrap gap-2">
                    @if($order->ktp_path)
                        <a href="{{ route('admin.orders.ktp', $order) }}" target="_blank" rel="noopener" class="px-4 py-2 btn-soft text-sm"><i class="fa-solid fa-id-card mr-1" aria-hidden="true"></i> Lihat KTP/SIM</a>
                    @endif
                    @if($order->proof_path)
                        <a href="{{ route('admin.orders.proof', $order) }}" target="_blank" rel="noopener" class="px-4 py-2 btn-soft text-sm"><i class="fa-solid fa-receipt mr-1" aria-hidden="true"></i> Lihat bukti pembayaran</a>
                    @endif
                </div>
                @if($order->proof_uploaded_at)
                    <p class="text-xs text-ink-500 pt-1">Bukti diunggah {{ \App\Support\Fmt::datetime($order->proof_uploaded_at) }}{{ $order->sender_name ? ' · pengirim: ' . $order->sender_name : '' }}</p>
                @endif
                @if($order->shipped_at || $order->returned_at)
                    <p class="text-xs text-ink-500 pt-1">
                        @if($order->shipped_at)Dikirim {{ \App\Support\Fmt::datetime($order->shipped_at) }}@endif
                        @if($order->shipped_at && $order->returned_at) · @endif
                        @if($order->returned_at)Dikembalikan {{ \App\Support\Fmt::datetime($order->returned_at) }}@endif
                    </p>
                @endif
                @if($order->payment_note)<p class="text-xs text-rose-700 pt-1">Catatan ke pelanggan: {{ $order->payment_note }}</p>@endif
            </section>
        </div>

        <aside class="space-y-4" aria-label="Tindakan">
            @if(empty($next))
                <div class="card p-5 text-sm text-ink-500">Tidak ada tindakan lanjutan untuk status ini.</div>
            @else
                <div class="card p-5 space-y-4">
                    <h2 class="font-serif font-bold text-lg text-pine-900">Tindakan</h2>

                    @if(in_array('dibayar', $next, true))
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                            @csrf
                            <input type="hidden" name="status" value="dibayar">
                            <button type="submit" class="w-full py-3 btn-gold text-sm"><i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i> Verifikasi pembayaran</button>
                        </form>
                    @endif

                    @if(in_array('menunggu_pembayaran', $next, true))
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-2">
                            @csrf
                            <input type="hidden" name="status" value="menunggu_pembayaran">
                            <label for="payment_note" class="label">Alasan menolak bukti</label>
                            <input type="text" id="payment_note" name="payment_note" maxlength="300" class="field" placeholder="mis. Nominal tidak sesuai">
                            <button type="submit" class="w-full py-2.5 btn-soft text-sm">Tolak bukti &amp; minta unggah ulang</button>
                        </form>
                    @endif

                    @foreach(['dikirim' => 'Tandai dikirim', 'disewa' => 'Tandai sedang disewa (diterima pelanggan)'] as $key => $label)
                        @if(in_array($key, $next, true))
                            <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                                @csrf
                                <input type="hidden" name="status" value="{{ $key }}">
                                <button type="submit" class="w-full py-3 btn-gold text-sm">{{ $label }}</button>
                            </form>
                        @endif
                    @endforeach

                    @if(in_array('dikembalikan', $next, true))
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-2">
                            @csrf
                            <input type="hidden" name="status" value="dikembalikan">
                            @if($late['max_late_days'] > 0)
                                <p class="text-xs p-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-700">Terlambat <b>{{ $late['max_late_days'] }} hari</b> dari tanggal selesai sewa. Denda dihitung {{ $store['late_fee_percent'] }}% dari harga sewa harian per hari.</p>
                            @else
                                <p class="text-xs text-emerald-700">Tepat waktu, tidak ada denda.</p>
                            @endif
                            <label for="late_fee" class="label">Denda keterlambatan (Rp)</label>
                            <input type="number" id="late_fee" name="late_fee" min="0" value="{{ $late['fee'] }}" class="field">
                            <p class="text-xs text-ink-500">Bisa diubah manual, mis. untuk kerusakan. Dipotong dari deposit.</p>
                            <button type="submit" class="w-full py-3 btn-gold text-sm">Tandai barang dikembalikan</button>
                        </form>
                    @endif

                    @if(in_array('selesai', $next, true))
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-2">
                            @csrf
                            <input type="hidden" name="status" value="selesai">
                            <label for="deposit_refund" class="label">Deposit dikembalikan (Rp)</label>
                            <input type="number" id="deposit_refund" name="deposit_refund" min="0" max="{{ $order->deposit_total }}" value="{{ max(0, $order->deposit_total - $order->late_fee) }}" class="field">
                            @if($order->late_fee > 0)<p class="text-xs text-rose-700">Sudah dipotong denda {{ \App\Support\Fmt::rupiah($order->late_fee) }}.</p>@endif
                            <label for="admin_note" class="label">Catatan (mis. alasan potongan)</label>
                            <input type="text" id="admin_note" name="admin_note" maxlength="500" class="field" value="{{ $order->admin_note }}">
                            <button type="submit" class="w-full py-3 btn-gold text-sm">Selesaikan &amp; kembalikan deposit</button>
                        </form>
                    @endif

                    @if(in_array('dibatalkan', $next, true))
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" onsubmit="return confirm('Batalkan pesanan ini? Stok akan dilepas.');">
                            @csrf
                            <input type="hidden" name="status" value="dibatalkan">
                            <button type="submit" class="w-full py-2.5 text-sm rounded-xl border border-rose-300 text-rose-700 hover:bg-rose-50 font-semibold">Batalkan pesanan</button>
                        </form>
                    @endif
                </div>
            @endif
            @if($order->admin_note)
                <div class="card p-5 text-sm"><b>Catatan admin:</b> {{ $order->admin_note }}</div>
            @endif
            @if($waLink)
                <a href="{{ $waLink }}" target="_blank" rel="noopener" class="block text-center px-4 py-2.5 btn-soft text-sm"><i class="fa-brands fa-whatsapp text-emerald-600 mr-1" aria-hidden="true"></i> Kirim WhatsApp ke pelanggan</a>
                <p class="text-xs text-ink-500 -mt-2">Pesan otomatis sesuai status "{{ $order->statusLabel() }}"; bisa diedit sebelum dikirim.</p>
            @endif
            @if($order->isPaid())
                <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" rel="noopener" class="block text-center px-4 py-2.5 btn-soft text-sm">Lihat invoice</a>
            @endif
        </aside>
    </div>
@endsection
