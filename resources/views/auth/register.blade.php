@extends('layouts.app')

@section('title', 'Daftar')

@section('content')
    <div class="max-w-md mx-auto w-full px-4 py-14">
        <div class="card p-8 space-y-5">
            <div class="text-center">
                <h1 class="text-2xl font-serif font-bold text-pine-900">Buat Akun Baru</h1>
                <p class="text-sm text-ink-500 mt-1">Sudah punya akun? <a href="{{ route('login') }}" class="text-gold-700 font-semibold underline">Masuk</a></p>
            </div>
            <form method="POST" action="{{ route('register.submit') }}" class="space-y-4" novalidate>
                @csrf
                <div>
                    <label for="name" class="label">Nama lengkap</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" autocomplete="name" class="field @error('name') field-error @enderror" required autofocus>
                    @error('name')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" class="field @error('email') field-error @enderror" required>
                    @error('email')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="label">Nomor HP / WhatsApp</label>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" inputmode="tel" autocomplete="tel" placeholder="08123456789" class="field @error('phone') field-error @enderror" required>
                    @error('phone')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="label">Kata sandi (min. 8 karakter)</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" class="field @error('password') field-error @enderror" required>
                    @error('password')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="label">Ulangi kata sandi</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="field" required>
                </div>
                <button type="submit" class="w-full py-3 btn-gold text-sm">Daftar</button>
            </form>
        </div>
    </div>
@endsection
