@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="max-w-md mx-auto w-full px-4 py-14">
        <div class="card p-8 space-y-5">
            <div class="text-center">
                <h1 class="text-2xl font-serif font-bold text-pine-900">Masuk ke Akun</h1>
                <p class="text-sm text-ink-500 mt-1">Belum punya akun? <a href="{{ route('register') }}" class="text-gold-700 font-semibold underline">Daftar</a></p>
            </div>
            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4" novalidate>
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" class="field @error('email') field-error @enderror" required autofocus>
                    @error('email')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="label">Kata sandi</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" class="field @error('password') field-error @enderror" required>
                    @error('password')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2 text-sm text-ink-700"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
                <button type="submit" class="w-full py-3 btn-gold text-sm">Masuk</button>
            </form>
        </div>
    </div>
@endsection
