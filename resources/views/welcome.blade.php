@extends('layouts.public')

@section('title', 'WAKS SOLAR | Shareholding Platform')
@section('description', 'A considered shareholder platform for independent WAKS SOLAR business departments, applications and approved ownership records.')

@section('content')
    <section class="home-hero">
        <img
            class="home-hero__image"
            src="{{ asset('images/hero/shareholder-meeting.webp') }}"
            alt="A diverse group of business professionals meeting around a table"
            fetchpriority="high"
            decoding="async"
        >
        <div class="home-hero__scrim" aria-hidden="true"></div>
        <div class="container-wide home-hero__content">
            <div class="home-hero__copy" data-reveal>
                <p class="eyebrow eyebrow--light">WAKS SOLAR · Shareholder platform</p>
                <h1 class="home-hero__title font-display">
                    Ownership deserves<br>
                    <span>clarity.</span>
                </h1>
                <p class="home-hero__intro">
                    A thoughtful way to explore independent business departments, submit an application and follow formally approved ownership records.
                </p>
                <div class="home-hero__actions">
                    <a class="button button-primary" href="{{ route('register') }}">Create an account <span aria-hidden="true">→</span></a>
                    <a class="button button-glass" href="{{ route('login') }}">Sign in</a>
                </div>
                <div class="home-hero__metrics" aria-label="Public platform information">
                    <div>
                        <strong>{{ number_format($activeDepartmentCount) }}</strong>
                        <span>Active {{ \Illuminate\Support\Str::plural('department', $activeDepartmentCount) }}</span>
                    </div>
                    <div>
                        <strong>Private</strong>
                        <span>Shareholder records</span>
                    </div>
                </div>
                <p class="home-hero__note">An application or payment alone does not establish legal ownership.</p>
            </div>

            <aside class="glass-panel home-hero__panel" data-reveal>
                <div class="home-hero__panel-heading">
                    <p class="eyebrow eyebrow--light">A considered process</p>
                    <h2 class="mt-4 font-display text-3xl leading-tight text-ivory sm:text-4xl">Trust is built into the sequence.</h2>
                </div>
                <dl class="home-hero__principles">
                    <div>
                        <dt>01 · Apply</dt>
                        <dd>Every application is tied to one department and its approved terms.</dd>
                    </div>
                    <div>
                        <dt>02 · Review</dt>
                        <dd>Payment reconciliation and ownership approval remain separate decisions.</dd>
                    </div>
                    <div>
                        <dt>03 · Record</dt>
                        <dd>Only verified, authorized information is presented as official.</dd>
                    </div>
                </dl>
                <p class="home-hero__caption">Illustrative stock photography · not a WAKS SOLAR company asset</p>
            </aside>
        </div>
        <div class="portfolio-visual portfolio-visual--hero" data-portfolio-scene role="img" aria-label="Shared portfolio emblem representing connected business departments">
            <div class="portfolio-visual__stage">
                <div class="portfolio-visual__assembly">
                    <span class="portfolio-ring portfolio-ring--outer"></span>
                    <span class="portfolio-ring portfolio-ring--inner"></span>
                    <div class="portfolio-node-orbit">
                        <span class="portfolio-node portfolio-node--one"></span>
                        <span class="portfolio-node portfolio-node--two"></span>
                        <span class="portfolio-node portfolio-node--three"></span>
                    </div>
                    <div class="portfolio-core">
                        <span class="portfolio-core__bars"><i></i><i></i><i></i></span>
                    </div>
                </div>
            </div>
            <span class="portfolio-visual__caption">Shared portfolio</span>
        </div>
        <a class="home-hero__scroll" href="#about-waks" aria-label="Scroll to About WAKS SOLAR">
            <span aria-hidden="true"></span>
            <span>Discover the platform</span>
        </a>
    </section>

    <section class="platform-ledger" aria-label="WAKS SOLAR platform overview">
        <div class="container-wide platform-ledger__grid">
            <x-premium-stat
                :value="number_format($activeDepartmentCount)"
                label="Active departments"
                detail="Currently available for approved public information"
            />
            <x-premium-stat
                :value="number_format($departmentCategoryCount)"
                label="Department categories"
                detail="Independent database-backed ownership categories"
            />
            <x-premium-stat
                :value="number_format($announcements->count())"
                label="Published notices"
                detail="Latest official announcements shown below"
            />
        </div>
    </section>

    <section id="about-waks" class="about-section section-space">
        <div class="container-wide about-grid">
            <div data-reveal>
                <x-luxury-section-heading
                    eyebrow="About WAKS SOLAR"
                    title="Independent departments."
                    emphasis="One clear process."
                />
            </div>
            <div class="about-copy" data-reveal>
                <p class="text-lg leading-8 text-ink">
                    WAKS SOLAR is a shareholder management platform for independently governed business departments.
                </p>
                <p class="mt-5 leading-7 text-stone">
                    The platform helps people review department information, complete account verification and follow application decisions through a documented approval process.
                </p>
                <a class="text-link mt-7" href="{{ route('about') }}">Company information <span aria-hidden="true">↗</span></a>
                <p class="mt-6 border-l border-gold pl-4 text-sm leading-6 text-stone">
                    Official company history, registration details and other corporate information are shown only when formally supplied and approved.
                </p>
            </div>
        </div>
    </section>

    <section class="department-preview section-space">
        <div class="container-wide">
            <div class="section-heading-row" data-reveal>
                <x-section-heading
                    eyebrow="Business departments"
                    title="Distinct ventures, distinct records."
                    description="Each department is an independent shareholder ownership category. Explore approved information, not product catalogues or inventory."
                />
                <a class="button button-secondary section-heading-row__action" href="{{ route('departments.index') }}">
                    Browse all departments <span aria-hidden="true">→</span>
                </a>
            </div>

            <div class="department-grid department-grid--preview">
                @forelse($departments as $department)
                    <article class="department-card" data-reveal>
                        <a class="department-card__link" href="{{ route('departments.show', $department->slug) }}">
                            <x-department-placeholder :department="$department" />
                            <div class="department-card__body">
                                <span class="department-card__number">Department {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <h3 class="mt-3 font-display text-[27px] leading-8 text-ink">{{ $department->name }}</h3>
                                <p class="mt-3 text-sm leading-6 text-stone">
                                    {{ $department->is_published
                                        ? \Illuminate\Support\Str::limit($department->description, 112)
                                        : 'Official department information is awaiting publication.' }}
                                </p>
                                <span class="department-card__action">View department <span aria-hidden="true">→</span></span>
                            </div>
                        </a>
                    </article>
                @empty
                    <x-empty-state
                        title="Departments are being prepared"
                        text="Approved department information will appear here when available."
                        class="col-span-full"
                    />
                @endforelse
            </div>
        </div>
    </section>

    <section class="process-section section-space">
        <div class="container-wide process-grid">
            <div data-reveal>
                <p class="eyebrow eyebrow--light">How shareholding works</p>
                <h2 class="section-title section-title--light font-display">A clear sequence,<br><em>never an assumption.</em></h2>
                <p class="mt-6 max-w-md leading-7 text-white/65">
                    A careful application journey keeps verification, payment review and ownership approval distinct.
                </p>
                <a class="text-link text-link--light mt-7" href="{{ route('how.shareholding') }}">Explore the process <span aria-hidden="true">↗</span></a>
            </div>
            <ol class="process-list">
                @foreach([
                    'Register and verify',
                    'Select a department',
                    'Review approved terms',
                    'Submit an application',
                    'Payment is reconciled',
                    'Ownership is formally approved',
                    'A department certificate is issued',
                ] as $step)
                    <li data-reveal>
                        <span>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <strong>{{ $step }}</strong>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="trust-section section-space">
        <div class="container-wide">
            <div class="trust-heading" data-reveal>
                <p class="eyebrow">Ownership & transparency</p>
                <h2 class="section-title font-display">Clear records. No invented promises.</h2>
                <p class="mt-5 max-w-2xl leading-7 text-stone">
                    Published figures and ownership information belong to their department and appear only after formal review.
                </p>
            </div>
            <div class="trust-grid">
                <article class="glass-panel glass-panel--light" data-reveal>
                    <span class="trust-card__index">01</span>
                    <h3 class="mt-7 font-display text-3xl text-ink">Separate by department</h3>
                    <p class="mt-3 text-sm leading-6 text-stone">Applications and approved ownership records stay connected to the department they concern.</p>
                </article>
                <article class="glass-panel glass-panel--light" data-reveal>
                    <span class="trust-card__index">02</span>
                    <h3 class="mt-7 font-display text-3xl text-ink">Reviewed before publication</h3>
                    <p class="mt-3 text-sm leading-6 text-stone">Financial reports and announcements are presented as official only after approval.</p>
                </article>
                <article class="glass-panel glass-panel--light" data-reveal>
                    <span class="trust-card__index">03</span>
                    <h3 class="mt-7 font-display text-3xl text-ink">No promised returns</h3>
                    <p class="mt-3 text-sm leading-6 text-stone">The platform does not present estimates, future profits or unapproved ownership claims.</p>
                </article>
            </div>
            <a class="text-link mt-8" href="{{ route('transparency') }}">Read the transparency information <span aria-hidden="true">↗</span></a>
        </div>
    </section>

    <section class="announcements-section section-space">
        <div class="container-wide">
            <div class="announcements-panel glass-panel" data-reveal>
                <div>
                    <p class="eyebrow eyebrow--light">Official notices</p>
                    <h2 class="mt-4 max-w-2xl font-display text-4xl leading-tight text-ivory sm:text-5xl">Company updates, published as approved.</h2>
                    @if($announcements->isNotEmpty())
                        <div class="home-announcement-preview mt-6">
                            @foreach($announcements as $announcement)
                                <article>
                                    <p>{{ $announcement->department?->name ?? 'WAKS SOLAR' }} · {{ $announcement->published_at->format('j M Y') }}</p>
                                    <h3>{{ $announcement->title }}</h3>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-5 max-w-2xl leading-7 text-white/70">
                            No official announcements are currently published.
                        </p>
                    @endif
                </div>
                <a class="button button-glass" href="{{ route('announcements') }}">View announcements <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </section>
@endsection
