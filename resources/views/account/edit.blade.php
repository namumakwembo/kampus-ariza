<x-layout title="Hesap ayarları">
    <a class="back-link" href="{{ route('reports.index') }}">
        <span aria-hidden="true">←</span> {{ $user->isStaff() ? 'Görevli paneli' : 'Bildirimlerim' }}
    </a>
    <div class="page-heading form-heading">
        <h1>Hesap ayarları</h1>
    </div>

    <div class="grid max-w-4xl items-start gap-5 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        <section class="panel form-panel" aria-labelledby="account-details">
            <h2 id="account-details" class="section-title">Hesap bilgileri</h2>
            <form action="{{ route('account.update') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')
                <label class="field">
                    <span>Ad ve soyad</span>
                    <input class="control" type="text" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="100" required>
                    @error('name') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label class="field">
                    <span>E-posta</span>
                    <input class="control" type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" maxlength="254" required>
                    @error('email') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label class="field">
                    <span>Mevcut parola</span>
                    <input class="control" type="password" name="current_password" autocomplete="current-password">
                    @error('current_password')
                        <span class="field-error" role="alert">{{ $message }}</span>
                    @else
                        <span class="text-xs font-normal text-slate-500">Sadece e-posta adresinizi değiştirirken girin.</span>
                    @enderror
                </label>
                <button type="submit" class="button button-primary">Bilgileri kaydet</button>
            </form>
        </section>

        <section class="panel form-panel" aria-labelledby="email-verification">
            <h2 id="email-verification" class="section-title">E-posta doğrulama</h2>
            @if($user->hasVerifiedEmail())
                <p class="mt-3 text-sm font-semibold text-emerald-800">E-posta adresiniz doğrulandı.</p>
            @else
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Doğrulama isteğe bağlıdır. Bağlantı <span class="wrap-break-word font-medium text-slate-800">{{ $user->email }}</span> adresine gönderilir.
                </p>
                <form action="{{ route('verification.send') }}" method="POST" class="mt-4">
                    @csrf
                    <button type="submit" class="button button-secondary">Doğrulama bağlantısı gönder</button>
                </form>
            @endif
        </section>
    </div>
</x-layout>
