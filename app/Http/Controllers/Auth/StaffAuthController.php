<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffAuthController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validateWithBag(
            'staff',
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
            $user = $request->user();

            if (! $user || ! $user->isStaff()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()
                    ->route('login')
                    ->withErrors([
                        'name' => 'Username atau password yang Anda masukkan salah.',
                    ], 'staff')
                    ->withInput($request->only('name'))
                    ->with('auth_tab', 'staff');
            }

            $request->session()->regenerate();

            $intended = $request->session()->pull('url.intended');
            if (is_string($intended) && $this->isAllowedStaffIntendedUrl($intended, $request)) {
                return redirect()->to($intended);
            }

            return redirect()->route('staff.dashboard');
        }

        return redirect()
            ->route('login')
            ->withErrors([
                'name' => 'Username atau password yang Anda masukkan salah.',
            ], 'staff')
            ->withInput($request->only('name'))
            ->with('auth_tab', 'staff');
    }

    private function isAllowedStaffIntendedUrl(string $url, Request $request): bool
    {
        $parsed = parse_url($url);
        if (! is_array($parsed)) {
            return false;
        }

        if (isset($parsed['host']) && strcasecmp($parsed['host'], $request->getHost()) !== 0) {
            return false;
        }

        $path = $parsed['path'] ?? '';

        return $path === '/staff' || str_starts_with($path, '/staff/');
    }
}
