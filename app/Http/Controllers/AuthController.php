<?php

namespace App\Http\Controllers;

use App\Models\Cinema;
use App\Models\Pelanggan;
use App\Models\SeatTier;
use App\Models\Studio;
use App\Models\Tenant;
use App\Models\User;
use App\Services\StudioSeatBuilderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak valid.']);
        }

        $request->session()->regenerate();

        return $this->redirectByRole(Auth::user());
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        $tenants = Tenant::where('status', 'active')->orderBy('name')->get();

        return view('auth.register', compact('tenants'));
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'tenant_id' => ['required', 'exists:tenants,id'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'tenant_id' => (int) $validated['tenant_id'],
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role' => User::ROLE_PEMBELI,
            ]);

            Pelanggan::create([
                'tenant_id' => (int) $validated['tenant_id'],
                'user_id' => $user->id,
                'nama' => $user->name,
                'no_hp' => $user->phone,
                'email' => $user->email,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('buyer.browse')->with('success', 'Akun pembeli berhasil dibuat.');
    }

    public function showTenantRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.register-tenant');
    }

    public function registerTenant(Request $request, StudioSeatBuilderService $seatBuilder): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_name' => ['required', 'string', 'max:120'],
            'cinema_name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $kasir = DB::transaction(function () use ($validated, $seatBuilder) {
            $slugBase = Str::slug($validated['tenant_name']) ?: 'bioskop';
            $slug = $slugBase;
            $i = 1;
            while (Tenant::where('slug', $slug)->exists()) {
                $slug = "{$slugBase}-{$i}";
                $i++;
            }

            $tenant = Tenant::create([
                'name' => $validated['tenant_name'],
                'slug' => $slug,
                'status' => 'active',
            ]);

            $cinema = Cinema::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['cinema_name'],
                'city' => $validated['city'],
                'address' => $validated['city'],
            ]);

            $regular = SeatTier::create([
                'tenant_id' => $tenant->id,
                'name' => 'Regular',
                'price_modifier' => 0,
                'color_hex' => '#1E40AF',
            ]);

            SeatTier::create([
                'tenant_id' => $tenant->id,
                'name' => 'VIP',
                'price_modifier' => 25000,
                'color_hex' => '#D97706',
            ]);

            $studio = Studio::create([
                'tenant_id' => $tenant->id,
                'cinema_id' => $cinema->id,
                'name' => 'Studio 1',
                'rows_count' => 6,
                'cols_count' => 8,
            ]);
            $seatBuilder->generateGrid($studio, 6, 8, $regular->id);

            return User::create([
                'tenant_id' => $tenant->id,
                'cinema_id' => $cinema->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role' => User::ROLE_KASIR,
            ]);
        });

        Auth::login($kasir);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard', ['context' => 'crud'])
            ->with('success', 'Tenant bioskop baru berhasil dibuat beserta Studio 1 default. Silakan tambah film dan jadwal tayang.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectByRole(User $user): RedirectResponse
    {
        return $user->isKasir()
            ? redirect()->intended(route('admin.dashboard'))
            : redirect()->intended(route('buyer.browse'));
    }
}
