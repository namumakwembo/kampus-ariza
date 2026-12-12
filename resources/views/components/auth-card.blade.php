@props(['title'])

<x-layout :title="$title">
    <main class="login-screen">
        <div class="login-card">
            <div class="login-intro">
                <span class="brand-mark" aria-hidden="true">A</span>
                <div>
                    <h1 class="login-heading">{{ config('app.display_name') }}</h1>
                    <p class="mt-4 max-w-sm text-sm leading-6 text-slate-300">Kampüste karşılaştığınız bir sorunu bildirin, taleplerinizi iletin ve güncellemeleri takip edin.</p>
                </div>
            </div>

            <section class="login-form" aria-labelledby="auth-title">
                <h2 id="auth-title" class="text-2xl font-bold tracking-tight">{{ $title }}</h2>
                {{ $slot }}
            </section>
        </div>
    </main>
</x-layout>
