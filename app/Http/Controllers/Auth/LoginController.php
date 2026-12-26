<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\AuditLog;
use App\Models\Profile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak cocok.']);
        }

        $request->session()->regenerate();
        $this->log('login', $request);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->log('logout', $request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /** Catat masuk/keluar untuk profil milik user (sebelum sesi dihapus). Akun tanpa profil dilewati. */
    private function log(string $event, Request $request): void
    {
        $profileId = Profile::where('user_id', Auth::id())->value('id');

        if ($profileId) {
            AuditLog::record($event, null, $event === 'login' ? 'Masuk ke aplikasi' : 'Keluar dari aplikasi', ['IP' => $request->ip()], $profileId);
        }
    }
}
