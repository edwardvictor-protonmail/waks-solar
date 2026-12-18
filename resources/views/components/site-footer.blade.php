<footer class="site-footer bg-obsidian text-ivory">
    <div class="container-wide grid gap-12 py-14 md:grid-cols-[1fr_auto] md:py-16">
        <div class="footer-brand">
            <x-wordmark />
            <p class="mt-5 max-w-md text-sm leading-7 text-[#AAA69C]">
                A considered platform for shareholder applications and independently governed business departments.
            </p>
            <p class="mt-5 text-xs uppercase tracking-[0.16em] text-champagne">Clarity · accountability · care</p>
        </div>
        <div>
            <p class="mb-5 text-[11px] font-bold uppercase tracking-[0.2em] text-champagne">Explore WAKS SOLAR</p>
            <nav class="footer-navigation grid grid-cols-2 gap-x-10 gap-y-4 text-sm sm:grid-cols-3" aria-label="Footer navigation">
                <a class="footer-link text-[#CBC7BE] no-underline" href="{{ route('departments.index') }}">Departments</a>
                <a class="footer-link text-[#CBC7BE] no-underline" href="{{ route('how.shareholding') }}">How it works</a>
                <a class="footer-link text-[#CBC7BE] no-underline" href="{{ route('announcements') }}">Announcements</a>
                <a class="footer-link text-[#CBC7BE] no-underline" href="{{ route('about') }}">About</a>
                <a class="footer-link text-[#CBC7BE] no-underline" href="{{ route('contact') }}">Contact</a>
                <a class="footer-link text-[#CBC7BE] no-underline" href="{{ route('privacy') }}">Privacy</a>
                <a class="footer-link text-[#CBC7BE] no-underline" href="{{ route('terms') }}">Terms</a>
            </nav>
        </div>
    </div>
    <div class="footer-legal">
        <div class="container-wide flex flex-col gap-2 py-5 text-xs text-[#AAA69C] sm:flex-row sm:justify-between">
            <p>&copy; {{ date('Y') }} WAKS SOLAR. All rights reserved.</p>
            <p>Official company information is subject to formal approval.</p>
        </div>
    </div>
</footer>
