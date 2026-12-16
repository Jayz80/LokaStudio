<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showRegister(Request $request)
    {
        return view('auth.register', ['next' => $this->next($request)]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'confirmed', 'min:8'],
        ], [
            'required' => ':attribute wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
            'max' => ':attribute terlalu panjang.',
        ], [
            'name' => 'Nama',
            'email' => 'Email',
            'phone' => 'No. HP',
            'city' => 'Kota',
            'password' => 'Password',
        ]);

        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;
        $user->city = $data['city'] ?? null;
        $user->password = $data['password'];
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect($this->next($request) ?: route('home'))
            ->with('status', 'Akun berhasil dibuat. Selamat datang di LokaStudio!');
    }

    public function showLogin(Request $request)
    {
        return view('auth.login', ['next' => $this->next($request)]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'required' => ':attribute wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ], [
            'email' => 'Email',
            'password' => 'Password',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email', 'next');
        }

        if (Auth::user()->is_blocked) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'Akun ini diblokir. Hubungi admin.'])
                ->onlyInput('email', 'next');
        }

        $request->session()->regenerate();

        return redirect()->to($this->next($request) ?: route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Kamu sudah keluar.');
    }

    /** Tujuan setelah masuk. Hanya path di situs ini yang diterima. */
    private function next(Request $request): ?string
    {
        $next = $request->input('next', $request->query('next'));

        if (is_string($next) && str_starts_with($next, '/') && ! str_starts_with($next, '//') && ! str_contains($next, '\\')) {
            return $next;
        }

        return null;
    }
}
