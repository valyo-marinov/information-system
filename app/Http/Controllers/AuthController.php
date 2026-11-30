<?php

namespace App\Http\Controllers;

use App\Models\UserAccount;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // 1. Показва страницата за вход
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->intended('/calendar');
        }

        return view('auth.login');
    }

    // 2. Обработва натискането на бутона за вход
    public function login(Request $request)
    {
        // Проверка че полетата login и password са попълнени
        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginInput = trim($request->input('login'));
        $password = $request->input('password');
        $isEmail = str_contains($loginInput, '@');

        // Търсене в user_accounts: с @ -> служител по email; без @ -> ръководство по username
        if ($isEmail) {
            $account = UserAccount::whereRaw('LOWER(email) = ?', [mb_strtolower($loginInput)])
                ->whereRaw('UPPER(role) = ?', ['EMPLOYEE'])
                ->first();
        } else {
            $account = UserAccount::whereRaw('LOWER(username) = ?', [mb_strtolower($loginInput)])
                ->whereIn(DB::raw('UPPER(role)'), ['ADMIN', 'MANAGER'])
                ->first();
        }

        if (!$account) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Невалидни данни за вход или неподходящ формат за ролята.']);
        }

        // Проверка дали акаунтът е активен (ако има колона is_active)
        if (isset($account->is_active) && (int) $account->is_active === 0) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Този акаунт е деактивиран.']);
        }

        // Проверка на паролата срещу хеша в базата (смени на $account->password, ако колоната е password)
        if (!Hash::check($password, $account->password_hash)) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Грешна парола.']);
        }

        // Свързваме сесията на Laravel с таблицата users по email
        $user = User::where('email', $account->email)->first();

        if (!$user) {
            $user = new User();
            $user->email = $account->email;
            $user->password = $account->password_hash;
            $user->save();
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // Записваме ролята и данните от user_accounts в сесията
        session([
            'hrms_account_id' => $account->id,
            'hrms_employee_id' => $account->employee_id ?? null,
            'hrms_username' => $account->username ?? null,
            'hrms_email' => $account->email,
            'hrms_role' => strtoupper($account->role),
        ]);

        return redirect()->intended('/calendar');
    }

    // 3. Изход от системата
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->forget([
            'hrms_account_id',
            'hrms_employee_id',
            'hrms_username',
            'hrms_email',
            'hrms_role',
        ]);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}