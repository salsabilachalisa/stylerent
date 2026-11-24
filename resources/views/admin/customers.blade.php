@extends('layouts.admin')

@section('title', 'Pelanggan')

@section('content')
    <h1 class="text-2xl font-serif font-bold text-pine-900 mb-6">Pelanggan</h1>
    <div class="card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-mist-100 text-ink-700">
                <tr><th scope="col" class="p-3">Nama</th><th scope="col" class="p-3">Email</th><th scope="col" class="p-3">HP</th><th scope="col" class="p-3">Pesanan</th><th scope="col" class="p-3">Terdaftar</th></tr>
            </thead>
            <tbody class="divide-y divide-mist-200">
                @forelse($customers as $c)
                    <tr>
                        <td class="p-3 font-semibold text-ink-900">{{ $c->name }}</td>
                        <td class="p-3 text-ink-700">{{ $c->email }}</td>
                        <td class="p-3 text-ink-700">{{ $c->phone ?: '-' }}</td>
                        <td class="p-3 text-ink-700">{{ $c->orders_count }}</td>
                        <td class="p-3 text-ink-500">{{ \App\Support\Fmt::date($c->created_at) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-8 text-center text-ink-500">Belum ada pelanggan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['paginator' => $customers])
@endsection
