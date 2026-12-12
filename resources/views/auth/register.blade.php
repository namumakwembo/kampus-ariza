<x-auth-card title="Kayıt ol">
    <p class="mt-2 text-sm leading-6 text-slate-600">Bildirim göndermek ve durumunu takip etmek için öğrenci hesabı oluşturun.</p>
    <form action="{{ route('register.store') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <label class="field">
            <span>Ad ve soyad</span>
            <input class="control" type="text" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="100" required>
            @error('name') <span class="field-error" role="alert">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>E-posta</span>
            <input class="control" type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required>
            @error('email') <span class="field-error" role="alert">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Parola</span>
            <input class="control" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
            @error('password')
                <span class="field-error" role="alert">{{ $message }}</span>
            @else
                <span class="text-xs font-normal text-slate-500">En az 8 karakter.</span>
            @enderror
        </label>
        <label class="field">
            <span>Parola tekrar</span>
            <input class="control" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" maxlength="72" required>
        </label>
        <button type="submit" class="button button-primary w-full">Hesap oluştur</button>
    </form>
    <p class="mt-5 text-sm text-slate-600">
        Zaten hesabınız var mı?
        <a href="{{ route('login') }}" class="rounded font-semibold text-[#294f9e] hover:underline">Giriş yap</a>
    </p>
</x-auth-card>
