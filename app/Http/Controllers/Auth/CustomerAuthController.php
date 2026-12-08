<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function showRegisterForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:255', 'unique:users,name'],
                'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^\+?[0-9][0-9\s\-]{6,18}[0-9]$/'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
                'password_confirmation' => ['required', 'string'],
            ],
            [
                'name.required' => 'Username wajib diisi.',
                'name.unique' => 'Username sudah digunakan.',
                'phone.required' => 'Nomor telepon wajib diisi.',
                'phone.min' => 'Nomor telepon minimal 8 karakter.',
                'phone.max' => 'Nomor telepon maksimal 20 karakter.',
                'phone.regex' => 'Format nomor telepon tidak valid.',
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal 8 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
                'password_confirmation.required' => 'Konfirmasi password wajib diisi.',
            ]
        );

        $user = new User([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
        ]);

        // Role selalu ditetapkan sebagai 'customer' di server dan tidak bisa ditentukan via form.
        $user->role = User::ROLE_CUSTOMER;
        $user->save();

        return redirect()
            ->route('login')
            ->with('success', 'Registrasi berhasil! Silakan login menggunakan username dan password Anda.');
    }

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(
            [
                'name' => ['required', 'string'],
                'password' => ['required', 'string'],
            ],
            [
                'name.required' => 'Username wajib diisi.',
                'password.required' => 'Password wajib diisi.',
            ]
        );

        if (Auth::attempt($credentials)) {
            if (! $request->user()?->isCustomer()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()
                    ->route('login')
                    ->withErrors([
                        'name' => 'Username atau password yang Anda masukkan salah.',
                    ])
                    ->onlyInput('name');
            }

            $request->session()->regenerate();

            $intended = $request->session()->pull('url.intended');
            if (is_string($intended)) {
                $parsed = parse_url($intended);
                $path = is_array($parsed) ? ($parsed['path'] ?? '') : '';
                $sameHost = is_array($parsed)
                    && (! isset($parsed['host']) || strcasecmp($parsed['host'], $request->getHost()) === 0);

                if ($sameHost && $path !== '/staff' && ! str_starts_with($path, '/staff/')) {
                    return redirect()->to($intended);
                }
            }

            return redirect()->route('customer.dashboard');
        }

        return back()
            ->withErrors([
                'name' => 'Username atau password yang Anda masukkan salah.',
            ])
            ->onlyInput('name');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah berhasil logout.');
    }
}
