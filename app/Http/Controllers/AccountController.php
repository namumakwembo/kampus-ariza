<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => mb_strtolower($email)]);
        }

        $details = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users')->ignore($user)],
            'current_password' => [
                Rule::excludeIf($request->input('email') === $user->email),
                'bail', 'required', 'string', 'current_password',
            ],
        ], [
            'name.required' => 'Adınızı ve soyadınızı girin.',
            'name.max' => 'Ad ve soyad en fazla 100 karakter olabilir.',
            'email.required' => 'E-posta adresinizi girin.',
            'email.email' => 'Geçerli bir e-posta adresi girin.',
            'email.max' => 'E-posta adresi en fazla 254 karakter olabilir.',
            'email.unique' => 'Bu e-posta adresi zaten kullanılıyor.',
            'current_password.required' => 'E-posta adresinizi değiştirmek için mevcut parolanızı girin.',
            'current_password.current_password' => 'Mevcut parolanız doğru değil.',
        ]);

        try {
            if ($details['email'] === $user->email) {
                $user->update(['name' => $details['name']]);
            } else {
                $updated = $user->newQuery()->whereKey($user->getKey())->where('email', $user->email)->update([
                    'name' => $details['name'],
                    'email' => $details['email'],
                    'email_verified_at' => null,
                ]);

                if ($updated !== 1) {
                    throw ValidationException::withMessages(['email' => 'E-posta adresi değişti. Sayfayı yenileyip tekrar deneyin.']);
                }
            }
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Bu e-posta adresi zaten kullanılıyor.']);
        }

        return redirect()->route('account.edit')->with('notice', 'Hesap bilgileriniz güncellendi.');
    }

    public function sendVerification(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('account.edit');
        }

        $user->sendEmailVerificationNotification();

        $notice = config('mail.default') === 'log'
            ? 'Doğrulama bağlantısı yerel uygulama günlüğüne yazıldı.'
            : 'Doğrulama bağlantısı e-posta adresinize gönderildi.';

        return redirect()->route('account.edit')->with('notice', $notice);
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        } else {
            $user->refresh();
            abort_unless(
                $user->hasVerifiedEmail() && hash_equals(sha1($user->getEmailForVerification()), (string) $request->route('hash')),
                403,
            );
        }

        return redirect()->route('account.edit')->with('notice', 'E-posta adresiniz doğrulandı.');
    }
}
