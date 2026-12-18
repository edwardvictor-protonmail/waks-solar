import './bootstrap';
import Chart from 'chart.js/auto';

const themeButtons = document.querySelectorAll('[data-theme-toggle]');

const updateThemeButtons = (theme) => {
    themeButtons.forEach((button) => {
        const nextTheme = theme === 'dark' ? 'light' : 'dark';
        const label = `${nextTheme === 'dark' ? 'Dark' : 'Light'} mode`;
        button.setAttribute('aria-label', `Switch to ${nextTheme} mode`);
        button.setAttribute('title', `Switch to ${nextTheme} mode`);

        const visibleLabel = button.querySelector('[data-theme-label]');
        if (visibleLabel) visibleLabel.textContent = label;

        button.querySelectorAll('[data-theme-icon]').forEach((icon) => {
            icon.hidden = icon.dataset.themeIcon !== nextTheme;
        });
    });
};

const applyTheme = (theme, persist = false) => {
    document.documentElement.dataset.theme = theme;
    updateThemeButtons(theme);

    if (persist) {
        try {
            localStorage.setItem('waks-theme', theme);
        } catch {
            // The chosen theme remains active for this page when storage is unavailable.
        }
    }
};

const currentTheme = document.documentElement.dataset.theme === 'light' ? 'light' : 'dark';
applyTheme(currentTheme);
themeButtons.forEach((button) => {
    button.addEventListener('click', () => {
        const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        applyTheme(nextTheme, true);
    });
});

document.querySelectorAll('[data-financial-chart]').forEach((canvas) => {
    const trend = JSON.parse(canvas.dataset.financialChart);
    const naira = (value) => value / 100;
    const currency = new Intl.NumberFormat('en-NG', {
        style: 'currency',
        currency: 'NGN',
        maximumFractionDigits: 0,
    });

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: trend.labels,
            datasets: [
                {
                    label: 'Income',
                    data: trend.income.map(naira),
                    borderColor: '#806840',
                    backgroundColor: '#806840',
                    tension: 0.25,
                },
                {
                    label: 'Expenses',
                    data: trend.expenses.map(naira),
                    borderColor: '#8f4e3a',
                    backgroundColor: '#8f4e3a',
                    tension: 0.25,
                },
                {
                    label: 'Operating costs',
                    data: trend.operating_costs.map(naira),
                    borderColor: '#53716a',
                    backgroundColor: '#53716a',
                    tension: 0.25,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: {
                y: {
                    ticks: {
                        callback: (value) => currency.format(value),
                    },
                },
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: (context) => `${context.dataset.label}: ${currency.format(context.parsed.y)}`,
                    },
                },
            },
        },
    });
});

const menuButton = document.querySelector('[data-mobile-menu-button]');
const mobileMenu = document.querySelector('[data-mobile-menu]');

if (menuButton && mobileMenu) {
    const menuLabel = menuButton.querySelector('.sr-only');
    const closeMenu = () => {
        menuButton.setAttribute('aria-expanded', 'false');
        if (menuLabel) menuLabel.textContent = 'Open navigation';
        mobileMenu.classList.remove('is-open');
        document.body.classList.remove('nav-open');
    };

    menuButton.addEventListener('click', () => {
        const isOpen = menuButton.getAttribute('aria-expanded') === 'true';
        menuButton.setAttribute('aria-expanded', String(!isOpen));
        if (menuLabel) menuLabel.textContent = isOpen ? 'Open navigation' : 'Close navigation';
        mobileMenu.classList.toggle('is-open', !isOpen);
        document.body.classList.toggle('nav-open', !isOpen);
    });

    mobileMenu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeMenu();
    });
}

const revealTargets = document.querySelectorAll(
    '[data-reveal], .private-main > section, .admin-main > section, .auth-panel'
);

const publicHeader = document.querySelector('.public-site .site-header');

if (publicHeader) {
    const updatePublicHeader = () => {
        publicHeader.classList.toggle('is-scrolled', window.scrollY > 24);
    };

    updatePublicHeader();
    window.addEventListener('scroll', updatePublicHeader, { passive: true });
}

const portfolioScene = document.querySelector('[data-portfolio-scene]');
const reducedMotionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
const compactViewport = window.matchMedia('(max-width: 767px)');

if (
    portfolioScene
    && 'IntersectionObserver' in window
    && 'requestAnimationFrame' in window
) {
    let sceneIsVisible = false;
    let scheduledFrame = null;
    const motionIsAllowed = () => !reducedMotionPreference.matches && !compactViewport.matches;

    const renderPortfolioProgress = () => {
        scheduledFrame = null;
        if (!sceneIsVisible || !motionIsAllowed()) return;

        const bounds = portfolioScene.getBoundingClientRect();
        const scrollRange = window.innerHeight + bounds.height;
        const progress = Math.max(0, Math.min(1, (window.innerHeight - bounds.top) / scrollRange));
        const rotation = progress * 26;

        portfolioScene.style.setProperty('--portfolio-rotation', `${rotation}deg`);
        portfolioScene.style.setProperty('--portfolio-y', `${progress * 12}deg`);
        portfolioScene.style.setProperty('--portfolio-depth', `${progress * 8}px`);
    };

    const schedulePortfolioUpdate = () => {
        if (sceneIsVisible && motionIsAllowed() && scheduledFrame === null) {
            scheduledFrame = window.requestAnimationFrame(renderPortfolioProgress);
        }
    };

    const updateStaticMode = () => {
        if (!motionIsAllowed()) {
            if (scheduledFrame !== null) window.cancelAnimationFrame(scheduledFrame);
            scheduledFrame = null;
            portfolioScene.style.removeProperty('--portfolio-rotation');
            portfolioScene.style.removeProperty('--portfolio-orbit');
            portfolioScene.style.removeProperty('--portfolio-counter-orbit');
            portfolioScene.style.removeProperty('--portfolio-y');
            portfolioScene.style.removeProperty('--portfolio-depth');
            return;
        }

        const sceneBounds = portfolioScene.getBoundingClientRect();
        sceneIsVisible = sceneBounds.bottom >= -120 && sceneBounds.top <= window.innerHeight + 120;
        portfolioScene.classList.toggle('is-in-view', sceneIsVisible && !reducedMotionPreference.matches);
        schedulePortfolioUpdate();
    };

    const portfolioObserver = new IntersectionObserver(([entry]) => {
        sceneIsVisible = entry.isIntersecting;
        portfolioScene.classList.toggle('is-in-view', sceneIsVisible && !reducedMotionPreference.matches);
        if (sceneIsVisible) schedulePortfolioUpdate();
    }, { rootMargin: '120px 0px' });

    portfolioObserver.observe(portfolioScene);
    window.addEventListener('scroll', schedulePortfolioUpdate, { passive: true });
    window.addEventListener('resize', updateStaticMode, { passive: true });
    reducedMotionPreference.addEventListener('change', updateStaticMode);
    compactViewport.addEventListener('change', updateStaticMode);
    updateStaticMode();
}

const glassSurfaces = document.querySelectorAll(
    '.glass-panel, .liquid-glass-card, .liquid-glass-alert, .premium-stat'
);

if ('PointerEvent' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    glassSurfaces.forEach((surface) => {
        surface.addEventListener('pointermove', (event) => {
            const rect = surface.getBoundingClientRect();
            surface.style.setProperty('--glass-x', `${event.clientX - rect.left}px`);
            surface.style.setProperty('--glass-y', `${event.clientY - rect.top}px`);
        });

        surface.addEventListener('pointerleave', () => {
            surface.style.setProperty('--glass-x', '50%');
            surface.style.setProperty('--glass-y', '20%');
        });
    });
}

if (
    revealTargets.length > 0
    && 'IntersectionObserver' in window
    && !window.matchMedia('(prefers-reduced-motion: reduce)').matches
) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            }
        });
    }, {
        rootMargin: '0px 0px -36px 0px',
        threshold: 0.08,
    });

    revealTargets.forEach((element, index) => {
        element.style.setProperty('--reveal-delay', `${(index % 4) * 70}ms`);
        element.classList.add('reveal-pending');
        revealObserver.observe(element);
    });
}
