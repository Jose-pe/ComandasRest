<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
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
            $user = Auth::user();

            ActivityLog::record(
                'iniciar_sesion',
                'Autenticación',
                "El usuario {$user->name} ({$user->email}) inició sesión en el sistema.",
                'User',
                $user->email,
                $user
            );

            return $this->redirectBasedOnRole($user);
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
            } elseif ($role === 'cashier') {
                $user = User::firstOrCreate(
                    ['email' => 'caja@restaurante.com'],
                    [
                        'name' => 'Valeria Torres (Cajera)',
                        'password' => bcrypt('caja123'),
                        'role' => 'cashier',
                    ]
                );
            } else {
                $user = User::where('role', $role)->firstOrFail();
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        ActivityLog::record(
            'iniciar_sesion',
            'Autenticación',
            "El usuario {$user->name} ({$user->email}) ingresó al sistema.",
            'User',
            $user->email,
            $user
        );

        return $this->redirectBasedOnRole($user);
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            ActivityLog::record(
                'cerrar_sesion',
                'Autenticación',
                "El usuario {$user->name} ({$user->email}) cerró su sesión en el sistema.",
                'User',
                $user->email,
                $user
            );
        }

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
        } elseif ($user->isCashier()) {
            return redirect()->route('cashier.index');
        }

        return redirect('/');
    }
}
