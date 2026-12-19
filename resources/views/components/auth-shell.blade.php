<section class="auth-stage">
    <div class="container-wide">
        <div class="auth-layout">
            <aside class="auth-visual" aria-label="Shareholder access information">
                <img
                    class="auth-visual__image"
                    src="{{ asset('images/hero/shareholder-meeting.webp') }}"
                    alt="Business professionals meeting around a table"
                    fetchpriority="high">
                <div class="auth-visual__scrim" aria-hidden="true"></div>
                <div class="auth-visual__copy">
                    <p class="eyebrow eyebrow--light">WAKS SOLAR · Private access</p>
                    <h2 class="font-display">Clear records.<br>Considered access.</h2>
                    <p>Verification, applications and approved ownership remain distinct steps.</p>
                </div>
            </aside>
            <div class="auth-panel glass-panel glass-panel--light">
                {{ $slot }}
            </div>
        </div>
    </div>
</section>
