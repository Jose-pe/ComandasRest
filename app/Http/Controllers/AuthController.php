<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        $users = User::all();

        return view('auth.login', compact('users'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return $this->redirectBasedOnRole(Auth::user());
        }

        return back()->withErrors([
            'email' => 'Las credenciales proporcionadas no son válidas.',
        ])->onlyInput('email');
    }

    /**
     * 1-Click quick login for demo/testing convenience.
     */
    public function quickLogin(Request $request, string $role)
    {
        $userId = $request->query('user_id');

        if ($userId) {
            $user = User::findOrFail($userId);
        } else {
            if ($role === 'bartender') {
                $user = User::firstOrCreate(
                    ['email' => 'bar@restaurante.com'],
                    [
                        'name' => 'Lucas Morales (Bar)',
                        'password' => bcrypt('bar123'),
                        'role' => 'bartender',
                    ]
                );
            } else {
                $user = User::where('role', $role)->firstOrFail();
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectBasedOnRole($user);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Sesión cerrada correctamente.');
    }

    protected function redirectBasedOnRole(User $user)
    {
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        } elseif ($user->isWaiter()) {
            return redirect()->route('waiter.dashboard');
        } elseif ($user->isCook()) {
            return redirect()->route('kitchen.index');
        } elseif ($user->isBartender()) {
            return redirect()->route('bar.index');
        }

        return redirect('/');
    }
}
