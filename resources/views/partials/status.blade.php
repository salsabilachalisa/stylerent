@php
    $statusClass = [
        'menunggu_pembayaran' => 'bg-gold-100 text-gold-800 border-gold-300',
        'menunggu_verifikasi' => 'bg-sky-50 text-sky-800 border-sky-300',
        'dibayar' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
        'dikirim' => 'bg-sky-50 text-sky-800 border-sky-300',
        'disewa' => 'bg-sky-50 text-sky-800 border-sky-300',
        'dikembalikan' => 'bg-mist-100 text-ink-700 border-mist-300',
        'selesai' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
        'dibatalkan' => 'bg-rose-50 text-rose-700 border-rose-300',
        'kedaluwarsa' => 'bg-rose-50 text-rose-700 border-rose-300',
    ][$status] ?? 'bg-mist-100 text-ink-700 border-mist-300';
@endphp
<span class="inline-block px-3 py-1 rounded-full border text-xs font-bold whitespace-nowrap {{ $statusClass }}">{{ \App\Models\Order::LABELS[$status] ?? $status }}</span>
