<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** MODUL V — Autentikasi berbasis session (guard "web"). */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password') + ['is_active' => true];

        // Kurir yang baru mendaftar belum aktif: beri pesan status verifikasi yang jelas (hanya bila password benar).
        $pending = User::query()->where('email', $request->input('email'))->where('role', Role::Courier->value)->where('is_active', false)->with('courierProfile')->first();
        if ($pending && $pending->courierProfile && Hash::check((string) $request->input('password'), $pending->password)) {
            $profile = $pending->courierProfile;
            throw ValidationException::withMessages([
                'email' => $profile->status === \App\Models\CourierProfile::REJECTED
                    ? 'Pendaftaran kurir Anda ditolak: '.$profile->rejection_note.'. Hubungi admin untuk informasi lebih lanjut.'
                    : 'Akun kurir Anda masih menunggu verifikasi admin. Anda bisa login setelah disetujui.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah, atau akun Anda dinonaktifkan.',
            ]);
        }

        // Cegah session fixation.
        $request->session()->regenerate();

        // Flash "welcome" memicu animasi sambutan di halaman tujuan.
        return redirect()->intended(route($request->user()->role->homeRoute()))->with('welcome', true);
    }

    public function chooseRegister()
    {
        return view('auth.register-choice');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = new User($request->validated());
        $user->role = Role::Customer;      // registrasi mandiri SELALU pelanggan
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('customer.dashboard')->with('success', 'Akun berhasil dibuat. Selamat datang di WashGo!')->with('welcome', true);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
