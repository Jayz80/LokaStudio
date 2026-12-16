<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function edit(Request $r)
    {
        return view('profile.edit', ['user' => $r->user()]);
    }

    public function update(Request $r)
    {
        $user = $r->user();

        $data = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:100'],
            'password_lama' => ['nullable', 'required_with:password'],
            'password' => ['nullable', 'confirmed', 'min:8'],
        ], [
            'required' => ':attribute wajib diisi.',
            'required_with' => 'Isi password lama untuk mengganti password.',
            'confirmed' => 'Konfirmasi password tidak cocok.',
            'min' => ':attribute minimal :min karakter.',
            'max' => ':attribute terlalu panjang.',
        ], ['name' => 'Nama', 'password' => 'Password baru', 'phone' => 'No. HP', 'city' => 'Kota']);

        if (! empty($data['password'])) {
            if (! Hash::check($data['password_lama'], $user->password)) {
                return back()->withInput()->withErrors(['password_lama' => 'Password lama salah.']);
            }
            $user->password = $data['password'];
        }

        $user->name = $data['name'];
        $user->phone = $data['phone'] ?? null;
        $user->city = $data['city'] ?? null;
        $user->save();

        return back()->with('status', 'Profil diperbarui.');
    }
}
