<x-auth-card title="Giriş yap">
    <p class="mt-2 text-sm leading-6 text-slate-600">Öğrenci veya görevli hesabınızı kullanın.</p>
    <form action="{{ route('login.store') }}" method="POST" class="mt-6 space-y-5">
        @csrf
        <label class="field">
            <span>E-posta</span>
            <input class="control" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            @error('email') <span class="field-error" role="alert">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Parola</span>
            <input class="control" type="password" name="password" autocomplete="current-password" required>
            @error('password') <span class="field-error" role="alert">{{ $message }}</span> @enderror
        </label>
        <button type="submit" class="button button-primary w-full">Giriş yap</button>
    </form>
    <p class="mt-5 text-sm text-slate-600">
        Hesabınız yok mu?
        <a href="{{ route('register') }}" class="rounded font-semibold text-[#294f9e] hover:underline">Kayıt ol</a>
    </p>
</x-auth-card>
