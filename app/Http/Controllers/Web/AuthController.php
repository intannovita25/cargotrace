<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function showLogin(): View
    {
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
                ->withErrors(['email' => 'Email atau kata sandi yang Anda masukkan salah.']);
        }

        $user = Auth::user();
        if (! $user?->is_active) {
            Auth::logout();

            return back()->withErrors(['email' => 'Akun ini sedang dinonaktifkan oleh Administrator.']);
        }

        $request->session()->regenerate();
        $this->auditService->log('USER_LOGIN_WEB', User::class, $user->id, null, ['role' => $user->role], $user);

        return redirect()->intended(route('dashboard'));
    }

    public function demoLogin(Request $request): RedirectResponse
    {
        $request->validate([
            'role' => ['required', 'in:admin,operator,customer'],
        ]);

        $emailMap = [
            'admin' => 'admin@cargotrace.local',
            'operator' => 'operator@cargotrace.local',
            'customer' => 'customer@cargotrace.local',
        ];

        $user = User::where('email', $emailMap[$request->input('role')])->where('is_active', true)->first();

        if (! $user) {
            return back()->withErrors(['email' => 'Akun demo belum tersedia. Jalankan php artisan db:seed.']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $this->auditService->log('USER_DEMO_LOGIN', User::class, $user->id, null, ['role' => $user->role], $user);

        return redirect()->route('dashboard');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'company' => ['nullable', 'string', 'max:150'],
            'country' => ['nullable', 'string', 'max:80'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'company' => $validated['company'] ?? null,
            'country' => $validated['country'] ?? null,
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $this->auditService->log('USER_REGISTERED', User::class, $user->id, null, ['email' => $user->email], $user);

        return redirect()->route('dashboard')->with('success', 'Pendaftaran berhasil! Selamat datang di CargoTrace.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
