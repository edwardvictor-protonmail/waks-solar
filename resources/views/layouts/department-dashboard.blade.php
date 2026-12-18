<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#11110F">
    <x-theme-initializer />
    <title>@yield('title', $department->name.' dashboard | WAKS SOLAR')</title>
    <meta name="description" content="Private department financial workspace for WAKS SOLAR.">
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:500,600|manrope:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="private-app private-app--department pb-20 lg:pb-0">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:px-4 focus:py-3">Skip to main content</a>
    <div class="min-h-screen private-shell">
        <header class="private-topbar border-b border-white/10 bg-obsidian text-ivory">
            <div class="container-wide flex min-h-[76px] items-center justify-between gap-5">
                <a href="{{ route('departments.dashboard', $department->slug) }}" class="font-display text-3xl font-semibold tracking-wide text-ivory no-underline">WAKS SOLAR</a>
                <div class="flex items-center gap-4 text-sm">
                    <span class="hidden text-champagne sm:inline">{{ $department->name }} · {{ auth()->user()->name }}</span>
                    <x-theme-toggle />
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="border border-white/20 px-4 py-2 font-semibold text-ivory hover:border-gold" type="submit">Sign out</button>
                    </form>
                </div>
            </div>
        </header>

        <div class="container-wide private-workbench grid gap-8 py-8 lg:grid-cols-[245px_minmax(0,1fr)] lg:py-10">
            <aside class="private-sidebar hidden lg:block">
                <div class="sticky top-8">
                    <a class="text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('departments.dashboard.index') }}">All assigned departments</a>
                    <p class="mt-5 text-xs font-bold uppercase tracking-[0.18em] text-stone">Department workspace</p>
                    <p class="mt-2 font-display text-xl">{{ $department->name }}</p>
                    <nav class="private-nav mt-4 space-y-1" aria-label="Department financial workspace">
                        @foreach([
                            ['route' => 'departments.dashboard', 'label' => 'Overview', 'pattern' => 'departments.dashboard'],
                            ['route' => 'departments.dashboard.shareholders', 'label' => 'Shareholders', 'pattern' => 'departments.dashboard.shareholders'],
                            ['route' => 'departments.dashboard.financial-entries', 'label' => 'Financial records', 'pattern' => 'departments.dashboard.financial-entries'],
                            ['route' => 'departments.dashboard.reports', 'label' => 'Financial reports', 'pattern' => 'departments.dashboard.reports*'],
                            ['route' => 'departments.dashboard.distribution-policies', 'label' => 'Distribution policies', 'pattern' => 'departments.dashboard.distribution-policies'],
                        ] as $item)
                            <a href="{{ route($item['route'], $department) }}"
                                @if(request()->routeIs($item['pattern'])) aria-current="page" @endif
                                class="{{ request()->routeIs($item['pattern']) ? 'border-gold bg-white/70 text-ink' : 'border-transparent text-stone hover:border-warm-border hover:bg-white/40 hover:text-ink' }} flex min-h-11 items-center border-l-2 px-4 text-sm font-semibold no-underline">
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>
                    @can('manage-departments')
                        <a class="mt-8 inline-flex text-sm font-semibold text-stone underline decoration-warm-border underline-offset-4 hover:text-ink" href="{{ route('admin.departments.managers.index', $department) }}">Manage department access</a>
                    @endcan
                </div>
            </aside>

            <main id="main-content" class="private-main min-w-0">@yield('content')</main>
        </div>

        <nav class="private-bottom-nav fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-warm-border bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_rgba(32,32,29,0.06)] backdrop-blur lg:hidden" aria-label="Mobile department navigation">
            @foreach([
                ['route' => 'departments.dashboard', 'label' => 'Overview', 'pattern' => 'departments.dashboard'],
                ['route' => 'departments.dashboard.shareholders', 'label' => 'Shareholders', 'pattern' => 'departments.dashboard.shareholders'],
                ['route' => 'departments.dashboard.financial-entries', 'label' => 'Records', 'pattern' => 'departments.dashboard.financial-entries'],
                ['route' => 'departments.dashboard.reports', 'label' => 'Reports', 'pattern' => 'departments.dashboard.reports*'],
                ['route' => 'departments.dashboard.distribution-policies', 'label' => 'Policies', 'pattern' => 'departments.dashboard.distribution-policies'],
            ] as $item)
                <a href="{{ route($item['route'], $department) }}"
                    @if(request()->routeIs($item['pattern'])) aria-current="page" @endif
                    class="{{ request()->routeIs($item['pattern']) ? 'text-[#806840]' : 'text-stone' }} flex min-h-16 flex-col items-center justify-center px-1 text-[10px] font-bold no-underline">
                    <span class="mb-1 h-1 w-5 {{ request()->routeIs($item['pattern']) ? 'bg-gold' : 'bg-transparent' }}" aria-hidden="true"></span>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </div>
</body>
</html>
