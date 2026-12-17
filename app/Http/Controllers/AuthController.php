<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if ($user = Auth::user()) {
            return redirect(Portal::home($user->role));
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email')));
        $password = (string) $request->input('password');
        $lock = (int) $request->session()->get('login_lock_until', 0);
        if ($lock > time()) {
            $mins = (int) ceil(($lock - time()) / 60);
            return back()->withInput()->with('error', "Too many attempts. Try again in {$mins} minute(s).");
        }
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        $ok = false;
        if ($user) {
            $stored = (string) $user->password_hash;
            if (str_starts_with($stored, 'SEED_PLAIN:')) {
                $ok = hash_equals(substr($stored, 11), $password);
            } elseif ($stored !== '' && $stored !== '!') {
                $ok = Hash::check($password, $stored);
            }
        }
        if (!$user || !$ok) {
            $fails = (int) $request->session()->get('login_fails', 0) + 1;
            $request->session()->put('login_fails', $fails);
            if ($fails >= 5) {
                $request->session()->put('login_lock_until', time() + 600);
                $request->session()->forget('login_fails');
            }
            Portal::audit('Unknown', 'Guest', 'Failed Sign In', null, "Failed login for $email.", 'auth');
            return back()->withInput()->with('error', 'Invalid email or password.');
        }
        if ($user->account_status === 'blocked') {
            return back()->with('error', 'This account has been blocked by an Administrator.'.($user->blocked_reason ? ' Reason: '.$user->blocked_reason : ''));
        }
        if (str_starts_with((string) $user->password_hash, 'SEED_PLAIN:') || $user->password_hash === '!') {
            $user->password_hash = Hash::make($password);
            $user->save();
        }
        $request->session()->forget(['login_fails', 'login_lock_until']);
        Auth::login($user);
        $request->session()->regenerate();
        Portal::audit($user->name, $user->role, 'Signed In', $user->id, 'Authenticated via Laravel.', 'auth');
        return redirect(Portal::home($user->role));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:40'],
            'street_address' => ['nullable', 'string', 'max:200'],
        ]);
        if (User::query()->whereRaw('LOWER(email) = ?', [strtolower($data['email'])])->exists()) {
            return back()->withInput()->with('error', 'That email is already registered.');
        }
        $id = 'usr-'.bin2hex(random_bytes(4));
        User::query()->create([
            'id' => $id,
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password_hash' => Hash::make($data['password']),
            'phone' => $data['phone'] ?? '',
            'role' => 'Community Member',
            'division' => 'Kansanga (Makindye)',
            'street_address' => $data['street_address'] ?? '',
            'account_status' => 'active',
        ]);
        $user = User::query()->find($id);
        Auth::login($user);
        Portal::audit($user->name, $user->role, 'Registered Citizen Account', $user->id, 'New Kansanga resident account.', 'auth');
        return redirect('/dashboard')->with('status', 'Account created. You can now report faults in Kansanga.');
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email')));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        $url = null;
        if ($user && $user->account_status !== 'blocked') {
            $token = bin2hex(random_bytes(16));
            DB::table('password_resets')->insert([
                'email' => $user->email,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(30),
            ]);
            $url = url('/reset?token='.$token);
            Portal::audit('System', 'Guest', 'Requested Password Reset', $user->id, 'Reset token issued.', 'auth');
        }
        return back()->with('status', 'If that email is registered, a reset link has been created.')->with('reset_url', $url);
    }

    public function showReset(Request $request)
    {
        return view('auth.reset', ['token' => (string) $request->query('token', '')]);
    }

    public function reset(Request $request)
    {
        $token = trim((string) $request->input('token'));
        $password = (string) $request->input('password');
        $row = DB::table('password_resets')
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('used_at')
            ->where('expires_at', '>=', now())
            ->orderByDesc('id')
            ->first();
        if (!$row) {
            return back()->with('error', 'This reset link is invalid or expired.');
        }
        if (strlen($password) < 6) {
            return back()->with('error', 'Password must be at least 6 characters.');
        }
        DB::table('users')->whereRaw('LOWER(email) = ?', [strtolower($row->email)])->update([
            'password_hash' => Hash::make($password),
        ]);
        DB::table('password_resets')->where('id', $row->id)->update(['used_at' => now()]);
        return redirect('/login')->with('status', 'Password updated. You can sign in now.');
    }
}
