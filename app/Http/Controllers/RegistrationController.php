<?php

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => mb_strtolower($email)]);
        }

        $details = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => [
                'bail', 'required', 'string', 'min:8', 'confirmed',
                function (string $attribute, string $password, Closure $fail): void {
                    if (strlen($password) > 72 || str_contains($password, "\0")) {
                        $fail('Parola en fazla 72 bayt olabilir ve geçerli karakterler içermelidir.');
                    }
                },
            ],
        ], [
            'name.required' => 'Adınızı ve soyadınızı girin.',
            'name.max' => 'Ad ve soyad en fazla 100 karakter olabilir.',
            'email.required' => 'E-posta adresinizi girin.',
            'email.email' => 'Geçerli bir e-posta adresi girin.',
            'email.max' => 'E-posta adresi en fazla 254 karakter olabilir.',
            'email.unique' => 'Bu e-posta adresi zaten kullanılıyor.',
            'password.required' => 'Parolanızı girin.',
            'password.min' => 'Parola en az 8 karakter olmalıdır.',
            'password.confirmed' => 'Parolalar eşleşmiyor.',
        ]);

        try {
            $user = User::create($details);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Bu e-posta adresi zaten kullanılıyor.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('reports.index')->with('notice', 'Hesabınız oluşturuldu.');
    }
}
