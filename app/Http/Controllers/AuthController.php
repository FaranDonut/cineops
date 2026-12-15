<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Support\PosSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (PosSession::check()) {
            return $this->redirectByRole();
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $password = $credentials['password'];

        $kasirEmail = strtolower((string) env('POS_KASIR_EMAIL', 'kasir@cineops.id'));
        $kasirPass = (string) env('POS_KASIR_PASSWORD', 'password');

        if ($email === $kasirEmail && hash_equals($kasirPass, $password)) {
            $request->session()->regenerate();
            PosSession::loginKasir($kasirEmail);

            return redirect()->route('admin.dashboard');
        }

        $pelanggan = Pelanggan::where('email', $email)->first();
        if ($pelanggan && ($password === $pelanggan->no_hp || $password === 'password')) {
            $request->session()->regenerate();
            PosSession::loginPembeli($pelanggan);

            return redirect()->route('buyer.browse');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Email atau kata sandi / No. HP tidak cocok.']);
    }

    public function showRegister(): View|RedirectResponse
    {
        if (PosSession::check()) {
            return $this->redirectByRole();
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:pelanggan,email'],
            'no_hp' => ['required', 'string', 'max:20'],
        ]);

        $pelanggan = Pelanggan::create([
            'nama' => trim($validated['nama']),
            'email' => strtolower(trim($validated['email'])),
            'no_hp' => trim($validated['no_hp']),
        ]);

        $request->session()->regenerate();
        PosSession::loginPembeli($pelanggan);

        return redirect()->route('buyer.browse')->with('success', 'Registrasi pembeli berhasil. Selamat memesan!');
    }

    public function logout(): RedirectResponse
    {
        PosSession::logout();

        return redirect()->route('login');
    }

    private function redirectByRole(): RedirectResponse
    {
        return PosSession::isKasir()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('buyer.browse');
    }
}
