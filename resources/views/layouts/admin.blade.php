<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#11110F">
    <x-theme-initializer />
    <title>@yield('title', 'Administration | WAKS SOLAR')</title>
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:500,600|manrope:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-app min-h-screen bg-ivory text-ink">
    <a href="#admin-main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:px-4 focus:py-3">Skip to administration content</a>
    <header class="admin-topbar flex items-center justify-between bg-obsidian px-5 py-4 text-ivory lg:px-8">
        <a href="{{ route('admin.dashboard') }}" class="font-display text-3xl font-semibold tracking-wide text-ivory no-underline">WAKS SOLAR <span class="ml-2 text-sm font-medium tracking-normal text-[#D4BC8C]">Administration</span></a>
        <div class="flex items-center gap-4 text-sm">
            <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
            <x-theme-toggle />
            <a class="text-ivory underline underline-offset-4" href="{{ route('home') }}">Public site</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-ivory underline underline-offset-4" type="submit">Sign out</button></form>
        </div>
    </header>
    <div class="admin-workspace mx-auto grid min-h-[calc(100vh-72px)] max-w-[1600px] lg:grid-cols-[250px_1fr]">
        <aside class="admin-sidebar border-b border-warm-border bg-white px-4 py-5 lg:border-b-0 lg:border-r lg:px-5">
            <nav aria-label="Company administration" class="admin-nav grid grid-cols-2 gap-2 text-sm font-semibold sm:grid-cols-3 lg:grid-cols-1">
                <a @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.dashboard') }}">Overview</a>
                @can('manage-departments')<a @if(request()->routeIs('admin.departments.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.departments.index') }}">Departments & managers</a>@endcan
                @can('manage-shareholders')<a @if(request()->routeIs('admin.shareholders.*') || request()->routeIs('admin.identity-reviews.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.shareholders.index') }}">Shareholders</a>@endcan
                @can('manage-share-levels')<a @if(request()->routeIs('admin.share-levels.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.share-levels.index') }}">Share levels</a>@endcan
                @can('manage-department-offerings')<a @if(request()->routeIs('admin.department-offerings.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.department-offerings.index') }}">Department offerings</a>@endcan
                @can('review-identity')<a @if(request()->routeIs('admin.identity-reviews.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.identity-reviews.index') }}">Identity reviews</a>@endcan
                @can('review-payments')<a @if(request()->routeIs('admin.payment-reviews.*') || request()->routeIs('admin.payments.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.payment-reviews.index') }}">Payment reviews</a>@endcan
                @can('review-ownership')<a @if(request()->routeIs('admin.ownership-reviews.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.ownership-reviews.index') }}">Ownership reviews</a>@endcan
                @can('manage-certificates')<a @if(request()->routeIs('admin.certificates.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.certificates.index') }}">Certificates</a>@endcan
                @can('manage-financial-reports')<a @if(request()->routeIs('admin.financial-reports.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.financial-reports.index') }}">Financial reports</a>@endcan
                @can('manage-distribution-policies')<a @if(request()->routeIs('admin.distribution-policies.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.distribution-policies.index') }}">Distribution policies</a>@endcan
                @can('manage-support-tickets')<a @if(request()->routeIs('admin.support-tickets.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.support-tickets.index') }}">Complaints & support</a>@endcan
                @can('manage-announcements')<a @if(request()->routeIs('admin.announcements.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.announcements.index') }}">Announcements</a>@endcan
                @can('view-audit-logs')<a @if(request()->routeIs('admin.audit-logs.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('admin.audit-logs.index') }}">Audit logs</a>@endcan
                <a @if(request()->routeIs('departments.dashboard.*')) aria-current="page" @endif class="rounded-lg px-3 py-2 hover:bg-ivory" href="{{ route('departments.dashboard.index') }}">Department finance</a>
            </nav>
        </aside>
        <main id="admin-main" class="admin-main min-w-0 px-4 py-7 sm:px-7 lg:px-10 lg:py-10">
            @if(session('status'))
                <div role="status" class="mb-6 border border-[#d6c49d] bg-white px-4 py-3 text-sm font-semibold">{{ str_replace('-', ' ', session('status')) }}</div>
            @endif
            @if($errors->any())
                <div role="alert" class="mb-6 border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900">
                    <p class="font-bold">Please review the following:</p>
                    <ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
