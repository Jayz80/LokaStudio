@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="wrap auth">
    <div class="auth-side">
        <h1>Masuk dan lanjutkan pesananmu</h1>
        <p>Satu akun untuk menyewa studio dan, kalau kamu punya ruangan atau alat, untuk menyewakannya juga.</p>
    </div>
    <div class="auth-card">
        <h2>Masuk ke LokaStudio</h2>
        <form method="POST" action="{{ route('login') }}" style="display:grid;gap:1.1rem" novalidate>
            @csrf
            <input type="hidden" name="next" value="{{ old('next', $next) }}">
            <div class="field {{ $errors->has('email') ? 'has-error' : '' }}">
                <label class="label" for="email">Email</label>
                <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                @error('email')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field {{ $errors->has('password') ? 'has-error' : '' }}">
                <label class="label" for="password">Password</label>
                <input class="input" id="password" name="password" type="password" required autocomplete="current-password">
                @error('password')<p class="error">{{ $message }}</p>@enderror
            </div>
            <label class="check"><input type="checkbox" name="remember"> Ingat saya di perangkat ini</label>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Masuk</button>
        </form>
        <p class="small muted">Belum punya akun? <a href="{{ route('register', array_filter(['next' => $next])) }}">Daftar gratis</a></p>
    </div>
</div>
@endsection
