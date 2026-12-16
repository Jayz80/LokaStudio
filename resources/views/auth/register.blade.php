@extends('layouts.app')

@section('title', 'Daftar')

@section('content')
<div class="wrap auth">
    <div class="auth-side">
        <h1>Satu akun untuk menyewa dan membuka studio</h1>
        <p>Daftar gratis. Cari studio, pesan jam kosong, dan bayar lewat QR. Punya ruangan atau alat? Daftarkan dari menu Studio tanpa bikin akun baru.</p>
    </div>
    <div class="auth-card">
        <h2>Buat akun LokaStudio</h2>
        <form method="POST" action="{{ route('register') }}" style="display:grid;gap:1.1rem" novalidate>
            @csrf
            <input type="hidden" name="next" value="{{ old('next', $next) }}">
            <div class="field {{ $errors->has('name') ? 'has-error' : '' }}">
                <label class="label" for="name">Nama</label>
                <input class="input" id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
                @error('name')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field {{ $errors->has('email') ? 'has-error' : '' }}">
                <label class="label" for="email">Email</label>
                <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
                @error('email')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="row-2">
                <div class="field {{ $errors->has('phone') ? 'has-error' : '' }}">
                    <label class="label" for="phone">No. HP <span class="opt">(opsional)</span></label>
                    <input class="input" id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel">
                    @error('phone')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="field {{ $errors->has('city') ? 'has-error' : '' }}">
                    <label class="label" for="city">Kota <span class="opt">(opsional)</span></label>
                    <input class="input" id="city" name="city" value="{{ old('city') }}">
                    @error('city')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="field {{ $errors->has('password') ? 'has-error' : '' }}">
                <label class="label" for="password">Password</label>
                <input class="input" id="password" name="password" type="password" required autocomplete="new-password">
                <p class="help">Minimal 8 karakter.</p>
                @error('password')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label class="label" for="password_confirmation">Ulangi password</label>
                <input class="input" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Daftar</button>
        </form>
        <p class="small muted">Sudah punya akun? <a href="{{ route('login', array_filter(['next' => $next])) }}">Masuk</a></p>
    </div>
</div>
@endsection
