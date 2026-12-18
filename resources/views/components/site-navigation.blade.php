<header class="site-header bg-obsidian text-ivory">
    <div class="container-wide flex h-[73px] items-center justify-between">
        <x-wordmark />
        <nav class="desktop-nav items-center gap-7 text-sm font-semibold" aria-label="Primary navigation">
            <a class="nav-link" href="{{ route('departments.index') }}">Departments</a>
            <a class="nav-link" href="{{ route('how.shareholding') }}">How it works</a>
            <a class="nav-link" href="{{ route('transparency') }}">Transparency</a>
            <a class="nav-link" href="{{ route('announcements') }}">Announcements</a>
            @auth
                @if(!config('auth.email_verification_required') || auth()->user()->hasVerifiedEmail())
                    @can('access-company-admin')
                        <a class="nav-link" href="{{ route('admin.dashboard') }}">Administration</a>
                    @endcan
                    <a class="nav-link" href="{{ route('shareholder.dashboard') }}">Dashboard</a>
                    <a class="nav-link" href="{{ route('applications.index') }}">My applications</a>
                    <a class="nav-link" href="{{ route('departments.dashboard.index') }}">Department finance</a>
                    <a class="button border-white/20 px-4 text-ivory" href="{{ route('profile.show') }}">My account</a>
                    @can('manage-departments')
                        <a class="nav-link" href="{{ route('admin.departments.index') }}">Manage departments</a>
                    @endcan
                    @can('review-payments')
                        <a class="nav-link" href="{{ route('admin.payment-reviews.index') }}">Payment reviews</a>
                    @endcan
                    @can('review-ownership')
                        <a class="nav-link" href="{{ route('admin.ownership-reviews.index') }}">Ownership reviews</a>
                    @endcan
                    @can('manage-certificates')
                        <a class="nav-link" href="{{ route('admin.certificates.index') }}">Certificates</a>
                    @endcan
                    @can('manage-distribution-policies')
                        <a class="nav-link" href="{{ route('admin.distribution-policies.index') }}">Distribution policies</a>
                    @endcan
                @else
                    <a class="button border-white/20 px-4 text-ivory" href="{{ route('verification.notice') }}">Verify email</a>
                @endif
            @else
                <a class="button border-white/20 px-4 text-ivory" href="{{ route('login') }}">Sign in</a>
                <a class="nav-link" href="{{ route('register') }}">Register</a>
            @endauth
        </nav>
        <x-theme-toggle />
        <button type="button" class="mobile-menu-button" aria-expanded="false" aria-controls="mobile-navigation" data-mobile-menu-button>
            <span class="sr-only">Open navigation</span>
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path d="M4 7h16M4 12h16M4 17h16"/>
            </svg>
        </button>
    </div>
    <nav id="mobile-navigation" class="mobile-nav" aria-label="Mobile navigation" data-mobile-menu>
        <a href="{{ route('departments.index') }}">Departments</a>
        <a href="{{ route('how.shareholding') }}">How it works</a>
        <a href="{{ route('transparency') }}">Transparency</a>
        <a href="{{ route('announcements') }}">Announcements</a>
        @auth
            @if(!config('auth.email_verification_required') || auth()->user()->hasVerifiedEmail())
                @can('access-company-admin')
                    <a href="{{ route('admin.dashboard') }}">Administration</a>
                @endcan
                <a href="{{ route('shareholder.dashboard') }}">Dashboard</a>
                <a href="{{ route('applications.index') }}">My applications</a>
                <a href="{{ route('departments.dashboard.index') }}">Department finance</a>
                <a href="{{ route('profile.show') }}">My account</a>
                @can('manage-departments')
                    <a href="{{ route('admin.departments.index') }}">Manage departments</a>
                @endcan
                @can('review-payments')
                    <a href="{{ route('admin.payment-reviews.index') }}">Payment reviews</a>
                @endcan
                @can('review-ownership')
                    <a href="{{ route('admin.ownership-reviews.index') }}">Ownership reviews</a>
                @endcan
                @can('manage-certificates')
                    <a href="{{ route('admin.certificates.index') }}">Certificates</a>
                @endcan
                @can('manage-distribution-policies')
                    <a href="{{ route('admin.distribution-policies.index') }}">Distribution policies</a>
                @endcan
            @else
                <a href="{{ route('verification.notice') }}">Verify email</a>
            @endif
            <form method="POST" action="{{ route('logout') }}" class="border-b border-white/10">
                @csrf
                <button type="submit" class="w-full px-1 py-4 text-left text-ivory">Sign out</button>
            </form>
        @else
            <a href="{{ route('login') }}">Sign in</a>
            <a href="{{ route('register') }}">Register</a>
        @endauth
    </nav>
</header>
