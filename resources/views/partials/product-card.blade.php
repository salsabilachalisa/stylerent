@php
    $isWish = in_array($p->id, $wishIds ?? [], true);
    $avg = $p->reviews_avg_rating;
@endphp
<article class="card overflow-hidden group flex flex-col">
    <div class="relative aspect-[4/5] bg-mist-100 overflow-hidden">
        <a href="{{ route('product.show', $p) }}" aria-label="Lihat {{ $p->name }}">
            <img src="{{ $p->image_url }}" alt="{{ $p->name }} — {{ $p->category }}" width="600" height="750" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
        </a>
        <form method="POST" action="{{ route('wishlist.toggle', $p) }}" class="absolute top-3 right-3">
            @csrf
            <button type="submit" aria-pressed="{{ $isWish ? 'true' : 'false' }}" aria-label="{{ $isWish ? 'Hapus' : 'Tambah' }} {{ $p->name }} {{ $isWish ? 'dari' : 'ke' }} wishlist"
                class="w-10 h-10 rounded-full {{ $isWish ? 'bg-rose-500 text-white' : 'bg-white/95 text-ink-700' }} flex items-center justify-center hover:scale-110 transition shadow-sm">
                <i class="{{ $isWish ? 'fa-solid' : 'fa-regular' }} fa-heart" aria-hidden="true"></i>
            </button>
        </form>
        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-white/95 text-gold-800 text-xs font-semibold border border-gold-200">{{ $p->category }}</span>
    </div>
    <div class="p-4 flex flex-col flex-grow">
        <div class="flex items-center justify-between text-xs text-ink-500 mb-1">
            <span>{{ $p->gender }}</span>
            @if($p->reviews_count > 0)
                <span class="flex items-center gap-1 text-ink-700 font-semibold"><i class="fa-solid fa-star text-gold-500" aria-hidden="true"></i>{{ number_format($avg, 1) }} <span class="font-normal text-ink-500">({{ $p->reviews_count }})</span></span>
            @else
                <span>Belum ada ulasan</span>
            @endif
        </div>
        <h3 class="font-serif font-bold text-ink-900 text-lg leading-snug mb-3">
            <a href="{{ route('product.show', $p) }}" class="hover:text-gold-700">{{ $p->name }}</a>
        </h3>
        <div class="mt-auto flex items-end justify-between gap-2">
            <div>
                <div class="text-gold-800 font-bold">{{ \App\Support\Fmt::rupiah($p->price) }}<span class="text-xs font-normal text-ink-500"> /hari</span></div>
                <div class="text-xs text-ink-500">Deposit {{ \App\Support\Fmt::rupiah($p->deposit) }}</div>
            </div>
            <a href="{{ route('product.show', $p) }}" class="px-4 py-2.5 btn-gold text-sm whitespace-nowrap">Sewa</a>
        </div>
    </div>
</article>
