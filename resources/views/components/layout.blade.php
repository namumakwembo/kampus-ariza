@props(['title'])

<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101d37">
    <title>{{ $title }} · {{ config('app.display_name') }}</title>
    @vite('resources/css/app.css')
    @livewireStyles
</head>
<body>
@auth
    @php
        $user = auth()->user();
        $staff = $user->isStaff();
    @endphp
    <div @class(['app-shell' => $staff, 'student-shell' => !$staff])>
        @if($staff)
            <aside class="sidebar">
                <a href="{{ route('reports.index') }}" class="brand">
                    <span class="brand-mark" aria-hidden="true">A</span>
                    <span>{{ config('app.display_name') }}</span>
                </a>

                <nav class="navigation" aria-label="Ana menü">
                    <a href="{{ route('reports.index') }}" @if(request()->routeIs('reports.*')) aria-current="{{ request()->routeIs('reports.index') ? 'page' : 'location' }}" @endif>
                        <span aria-hidden="true" class="nav-symbol">▤</span>Görevli paneli
                    </a>
                </nav>

                <div class="profile">
                    <span class="avatar" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                    <a href="{{ route('account.edit') }}" aria-label="Hesap ayarları" @if(request()->routeIs('account.edit')) aria-current="page" @endif
                       class="min-w-0 rounded text-sm font-semibold text-slate-300 hover:text-white hover:underline lg:flex-1">
                        <span class="lg:hidden">Ayarlar</span>
                        <span class="hidden truncate text-white lg:block">{{ $user->name }}</span>
                        <span class="hidden text-xs font-normal lg:block">Görevli</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="logout" type="submit">Çıkış</button>
                    </form>
                </div>
            </aside>
        @endif

        <div class="main-shell">
            @if($staff)
                <header class="topbar">
                    <div class="flex items-center gap-2.5">
                        <span class="context-dot" aria-hidden="true"></span>
                        <span>Görevli çalışma alanı</span>
                    </div>
                    <span class="text-xs font-medium text-slate-500">Grup 24</span>
                </header>
            @else
                <header class="student-header">
                    <div class="student-header-inner">
                        <a href="{{ route('reports.index') }}" class="brand student-brand">
                            <span class="brand-mark" aria-hidden="true">A</span>
                            <span>{{ config('app.display_name') }}</span>
                        </a>
                        <div class="flex shrink-0 items-center gap-2 sm:gap-4">
                            <a href="{{ route('account.edit') }}" aria-label="Hesap ayarları" @if(request()->routeIs('account.edit')) aria-current="page" @endif
                               class="inline-flex min-h-10 items-center rounded px-1 text-sm font-semibold text-[#294781] hover:underline">
                                <span class="md:hidden">Ayarlar</span>
                                <span class="hidden max-w-36 truncate md:block lg:max-w-52">{{ $user->name }}</span>
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="button button-secondary !px-2.5 sm:!px-4" type="submit">Çıkış</button>
                            </form>
                        </div>
                    </div>
                </header>
            @endif
            <main id="content" class="workspace">
                @if(session('notice'))
                    <p role="status" class="notice">{{ session('notice') }}</p>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>
@else
    {{ $slot }}
@endauth
@livewireScripts
</body>
</html>
