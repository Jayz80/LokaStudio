@extends('layouts.app')

@section('title', 'Profil')

@section('content')
<div class="wrap">
    <div class="page-head">
        <h1 style="font-size:clamp(2rem,1.5rem + 2vw,3rem)">Profil</h1>
        <p>Data ini dipakai penyedia studio untuk menghubungi kamu soal pesanan.</p>
    </div>
    <form class="form-stack" method="POST" action="{{ route('profil.update') }}" novalidate>
        @csrf @method('PUT')
        <section class="form-card">
            <h2>Data akun</h2>
            <div class="row-2">
                <div class="field {{ $errors->has('name') ? 'has-error' : '' }}">
                    <label class="label" for="name">Nama</label>
                    <input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name">
                    @error('name')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label class="label" for="email">Email</label>
                    <input class="input" id="email" value="{{ $user->email }}" disabled>
                    <p class="help">Email tidak bisa diubah.</p>
                </div>
            </div>
            <div class="row-2">
                <div class="field {{ $errors->has('phone') ? 'has-error' : '' }}">
                    <label class="label" for="phone">No. HP <span class="opt">(opsional)</span></label>
                    <input class="input" id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel">
                    @error('phone')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="field {{ $errors->has('city') ? 'has-error' : '' }}">
                    <label class="label" for="city">Kota <span class="opt">(opsional)</span></label>
                    <input class="input" id="city" name="city" value="{{ old('city', $user->city) }}">
                    @error('city')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="form-card">
            <h2>Ganti password</h2>
            <p class="help" style="margin-top:-.6rem">Kosongkan kalau tidak ingin mengganti.</p>
            <div class="field {{ $errors->has('password_lama') ? 'has-error' : '' }}">
                <label class="label" for="password_lama">Password lama</label>
                <input class="input" id="password_lama" name="password_lama" type="password" autocomplete="current-password">
                @error('password_lama')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="row-2">
                <div class="field {{ $errors->has('password') ? 'has-error' : '' }}">
                    <label class="label" for="password">Password baru</label>
                    <input class="input" id="password" name="password" type="password" autocomplete="new-password">
                    @error('password')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label class="label" for="password_confirmation">Ulangi password baru</label>
                    <input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
                </div>
            </div>
        </section>
        <div class="form-actions"><button class="btn btn-primary btn-lg" type="submit">Simpan profil</button></div>
    </form>
</div>
@endsection
