@extends('layouts.app')

@section('title', 'Pesanan ' . $order->code)

@section('content')
    <div class="max-w-3xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('orders.index') }}" class="text-sm text-gold-700 underline">&larr; Semua pesanan</a>
                <h1 class="text-3xl font-serif font-bold text-pine-900 mt-1">Pesanan <span class="font-mono text-2xl">{{ $order->code }}</span></h1>
                <p class="text-sm text-ink-500">Dibuat {{ \App\Support\Fmt::datetime($order->created_at) }}</p>
            </div>
            @include('partials.status', ['status' => $order->status])
        </div>

        {{-- PEMBAYARAN --}}
        @if($order->status === 'menunggu_pembayaran')
            <section class="card p-6 space-y-4" aria-labelledby="bayar-title">
                <h2 id="bayar-title" class="font-serif font-bold text-xl text-pine-900">Selesaikan Pembayaran</h2>

                @if($order->payment_note)
                    <p class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-700"><b>Catatan admin:</b> {{ $order->payment_note }}</p>
                @endif

                <div class="text-center space-y-1">
                    <p class="text-sm text-ink-500">Bayar sebelum</p>
                    <p class="font-semibold text-ink-900">{{ \App\Support\Fmt::datetime($order->expires_at) }}</p>
                    <p class="text-sm text-ink-500">Sisa waktu: <b id="countdown" class="font-mono text-gold-800" data-expires="{{ $order->expires_at->toIso8601String() }}">--:--:--</b></p>
                </div>

                <div class="text-center">
                    <p class="text-sm text-ink-500">Total yang harus ditransfer</p>
                    <p class="text-3xl font-bold text-gold-800">{{ \App\Support\Fmt::rupiah($order->total) }}</p>
                </div>

                @if($order->payment_method === 'qris' && $store['qris_image'])
                    <div class="flex flex-col items-center gap-2">
                        <img src="{{ asset($store['qris_image']) }}" alt="Kode QRIS {{ $store['name'] }}" class="w-56 h-56 object-contain bg-white rounded-xl border border-mist-300 p-2">
                        <p class="text-xs text-ink-500">Scan dengan aplikasi mobile banking / e-wallet, lalu unggah bukti pembayaran.</p>
                    </div>
                @else
                    <dl class="p-4 rounded-xl bg-mist-50 border border-mist-200 text-sm space-y-1.5">
                        <div class="flex justify-between"><dt class="text-ink-500">Bank</dt><dd class="font-semibold">{{ $store['bank_name'] }}</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-500">Nomor rekening</dt><dd class="font-mono font-bold">{{ $store['bank_account_number'] }}</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-500">Atas nama</dt><dd class="font-semibold">{{ $store['bank_account_name'] }}</dd></div>
                    </dl>
                @endif

                <form method="POST" action="{{ route('orders.proof', $order) }}" enctype="multipart/form-data" class="space-y-3 pt-2 border-t border-mist-200">
                    @csrf
                    <h3 class="font-semibold text-ink-900">Unggah Bukti Pembayaran</h3>
                    <div>
                        <label for="proof" class="label">Foto/screenshot bukti transfer (JPG, PNG, WebP, atau PDF; maks. 3 MB) *</label>
                        <input type="file" id="proof" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" class="w-full text-sm text-ink-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-gold-100 file:text-gold-800 hover:file:bg-gold-200" required>
                    </div>
                    <div>
                        <label for="sender_name" class="label">Nama pengirim (opsional)</label>
                        <input type="text" id="sender_name" name="sender_name" class="field" value="{{ old('sender_name', $order->customer_name) }}">
                    </div>
                    <button type="submit" class="w-full py-3 btn-gold text-sm">Kirim Bukti Pembayaran</button>
                </form>

                <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Batalkan pesanan ini?');">
                    @csrf
                    <button type="submit" class="text-sm text-ink-500 underline hover:text-rose-600">Batalkan pesanan</button>
                </form>
            </section>
        @elseif($order->status === 'menunggu_verifikasi')
            <section class="card p-6 text-center space-y-2">
                <i class="fa-solid fa-hourglass-half text-3xl text-gold-500" aria-hidden="true"></i>
                <h2 class="font-serif font-bold text-xl text-pine-900">Menunggu Verifikasi Admin</h2>
                <p class="text-sm text-ink-700">Bukti pembayaran Anda sudah kami terima ({{ \App\Support\Fmt::datetime($order->proof_uploaded_at) }}). Admin akan memverifikasi, dan status pesanan akan berubah otomatis.</p>
                <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Batalkan pesanan ini?');" class="pt-2">
                    @csrf
                    <button type="submit" class="text-sm text-ink-500 underline hover:text-rose-600">Batalkan pesanan</button>
                </form>
            </section>
        @elseif(in_array($order->status, ['dibatalkan', 'kedaluwarsa'], true))
            <p class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-700">
                Pesanan ini {{ $order->status === 'dibatalkan' ? 'dibatalkan' : 'kedaluwarsa karena tidak dibayar tepat waktu' }} dan tidak berlaku. Anda dapat membuat pesanan baru dari katalog.
            </p>
        @else
            @php
                $steps = ['dibayar' => 'Dibayar', 'dikirim' => 'Dikirim', 'disewa' => 'Disewa', 'dikembalikan' => 'Dikembalikan', 'selesai' => 'Selesai'];
                $reached = array_search($order->status, array_keys($steps), true);
            @endphp
            <ol class="flex flex-wrap gap-2 text-xs" aria-label="Progres pesanan">
                @foreach(array_values($steps) as $i => $label)
                    <li class="px-2.5 py-1 rounded-full border {{ $i <= $reached ? 'bg-gold-100 border-gold-300 text-gold-800 font-semibold' : 'bg-white border-mist-300 text-ink-400' }}">
                        @if($i <= $reached)<i class="fa-solid fa-check" aria-hidden="true"></i>@endif {{ $label }}
                    </li>
                @endforeach
            </ol>
        @endif

        {{-- RINCIAN --}}
        <section class="card p-6 space-y-4" aria-labelledby="rincian-title">
            <h2 id="rincian-title" class="font-serif font-bold text-xl text-pine-900">Rincian Pesanan</h2>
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
            <div class="space-y-1.5 text-sm">
                <div class="flex justify-between text-ink-700"><span>Subtotal sewa</span><span>{{ \App\Support\Fmt::rupiah($order->subtotal) }}</span></div>
                <div class="flex justify-between text-ink-700"><span>Deposit (refundable)</span><span>{{ \App\Support\Fmt::rupiah($order->deposit_total) }}</span></div>
                @if($order->discount > 0)
                    <div class="flex justify-between text-emerald-700 font-medium"><span>Diskon voucher {{ $order->voucher_code }}</span><span>-{{ \App\Support\Fmt::rupiah($order->discount) }}</span></div>
                @endif
                <div class="flex justify-between font-bold text-ink-900 text-base pt-2 border-t border-mist-300"><span>Total</span><span class="text-gold-800">{{ \App\Support\Fmt::rupiah($order->total) }}</span></div>
                @if(in_array($order->status, ['dikembalikan', 'selesai'], true) && $order->late_fee > 0)
                    <div class="flex justify-between text-rose-700 font-medium"><span>Denda keterlambatan (dipotong dari deposit)</span><span>{{ \App\Support\Fmt::rupiah($order->late_fee) }}</span></div>
                @endif
                @if($order->status === 'selesai' && $order->deposit_refund !== null)
                    <div class="flex justify-between text-emerald-700 font-medium"><span>Deposit dikembalikan</span><span>{{ \App\Support\Fmt::rupiah($order->deposit_refund) }}</span></div>
                @endif
            </div>
            <div class="text-sm text-ink-700 pt-3 border-t border-mist-200">
                <b>Pengiriman ke:</b> {{ $order->customer_name }} · {{ $order->phone }}<br>
                <span class="whitespace-pre-line">{{ $order->address }}</span>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($order->isPaid())
                    <a href="{{ route('orders.invoice', $order) }}" target="_blank" rel="noopener" class="inline-flex px-5 py-2.5 btn-soft text-sm"><i class="fa-solid fa-print mr-2" aria-hidden="true"></i> Lihat / Cetak Invoice</a>
                @endif
                @php $wa = \App\Support\Notify::storeWaLink($order, $store); @endphp
                @if($wa)
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="inline-flex px-5 py-2.5 btn-soft text-sm"><i class="fa-brands fa-whatsapp text-emerald-600 mr-2" aria-hidden="true"></i> Tanya toko via WhatsApp</a>
                @endif
            </div>
        </section>

        {{-- ULASAN --}}
        @if($order->status === 'selesai')
            <section class="card p-6 space-y-4" aria-labelledby="ulasan-title">
                <h2 id="ulasan-title" class="font-serif font-bold text-xl text-pine-900">Beri Ulasan</h2>
                @foreach($order->items->unique('product_id') as $i)
                    @if($i->product_id)
                        @if(in_array($i->product_id, $reviewed, true))
                            <p class="text-sm text-emerald-700"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Ulasan untuk {{ $i->product_name }} sudah terkirim. Terima kasih!</p>
                        @else
                            <form method="POST" action="{{ route('orders.review', $order) }}" class="space-y-2 pb-4 border-b border-mist-200 last:border-0">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $i->product_id }}">
                                <div class="font-semibold text-ink-900 text-sm">{{ $i->product_name }}</div>
                                <fieldset>
                                    <legend class="label">Rating</legend>
                                    <div class="flex items-center gap-3">
                                        <div class="star-rating">
                                            @for($r = 5; $r >= 1; $r--)
                                                <input type="radio" id="rating-{{ $i->product_id }}-{{ $r }}" name="rating" value="{{ $r }}" {{ $r === 5 ? 'required' : '' }} data-text="{{ ['', 'Buruk', 'Kurang', 'Cukup', 'Bagus', 'Sangat bagus'][$r] }}">
                                                <label for="rating-{{ $i->product_id }}-{{ $r }}" title="{{ $r }} — {{ ['', 'Buruk', 'Kurang', 'Cukup', 'Bagus', 'Sangat bagus'][$r] }}">
                                                    <span class="sr-only">{{ $r }} bintang</span>
                                                    <i class="fa-regular fa-star star-off" aria-hidden="true"></i><i class="fa-solid fa-star star-on" aria-hidden="true"></i>
                                                </label>
                                            @endfor
                                        </div>
                                        <span class="star-text text-sm font-semibold text-gold-800" aria-live="polite"></span>
                                    </div>
                                </fieldset>
                                <div>
                                    <label for="comment-{{ $i->product_id }}" class="label">Ulasan (opsional)</label>
                                    <textarea id="comment-{{ $i->product_id }}" name="comment" rows="2" maxlength="500" class="field"></textarea>
                                </div>
                                <button type="submit" class="px-5 py-2.5 btn-gold text-sm">Kirim Ulasan</button>
                            </form>
                        @endif
                    @endif
                @endforeach
            </section>
        @endif
    </div>
@endsection
