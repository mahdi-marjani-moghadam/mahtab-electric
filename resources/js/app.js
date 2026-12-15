const legacyBase = document.querySelector('meta[name="legacy-media-url"]')?.content?.replace(/\/$/, '') ?? '';

// Images migrated from WordPress keep their /wp-content/uploads/... path. If a file
// has not been copied locally yet, fall back to the live legacy host once.
document.addEventListener('error', (event) => {
    const image = event.target;

    if (!(image instanceof HTMLImageElement) || image.dataset.legacyFallback || !legacyBase) {
        return;
    }

    let url;

    try {
        url = new URL(image.src, window.location.href);
    } catch {
        return;
    }

    const prefix = '/wp-content/uploads/';

    if (url.origin !== window.location.origin || !url.pathname.startsWith(prefix)) {
        return;
    }

    image.dataset.legacyFallback = '1';
    image.src = `${legacyBase}/${url.pathname.slice(prefix.length)}${url.search}`;
}, true);

document.querySelectorAll('[data-slider]').forEach((slider) => {
    const slides = [...slider.querySelectorAll('[data-slide]')];
    const dots = [...slider.querySelectorAll('[data-slide-dot]')];

    if (slides.length < 2) {
        return;
    }

    let current = 0;
    let timer;

    const show = (index) => {
        current = (index + slides.length) % slides.length;

        slides.forEach((slide, i) => {
            slide.classList.toggle('is-active', i === current);
            slide.setAttribute('aria-hidden', i === current ? 'false' : 'true');
        });

        dots.forEach((dot, i) => {
            dot.classList.toggle('is-active', i === current);
            if (i === current) {
                dot.setAttribute('aria-current', 'true');
            } else {
                dot.removeAttribute('aria-current');
            }
        });
    };

    const stop = () => clearInterval(timer);
    const start = () => {
        stop();
        timer = setInterval(() => show(current + 1), 5000);
    };

    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            show(index);
            start();
        });
    });

    slider.addEventListener('mouseenter', stop);
    slider.addEventListener('mouseleave', start);
    show(0);
    start();
});

document.querySelectorAll('[data-mobile-menu-toggle]').forEach((toggle) => {
    const menu = document.getElementById(toggle.getAttribute('aria-controls') ?? '');

    if (!menu) {
        return;
    }

    const setOpen = (open) => {
        menu.classList.toggle('hidden', !open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'بستن منو' : 'باز کردن منو');
    };

    toggle.addEventListener('click', () => setOpen(menu.classList.contains('hidden')));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !menu.classList.contains('hidden')) {
            setOpen(false);
            toggle.focus();
        }
    });
});

document.querySelectorAll('[data-collapsible]').forEach((container) => {
    const body = container.querySelector('[data-collapsible-body]');
    const toggle = container.querySelector('[data-collapsible-toggle]');

    if (!body || !toggle) {
        return;
    }

    const mobile = window.matchMedia('(max-width: 1023px)');

    // Collapsed height matches 4 lines of the rich-content line-height (2) at text-sm (7rem).
    const update = () => {
        const expanded = body.classList.contains('is-expanded');

        body.classList.toggle('is-collapsed', mobile.matches && !expanded);
        toggle.classList.toggle('hidden', !mobile.matches || body.scrollHeight <= 112);
        toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        toggle.textContent = expanded ? 'نمایش کمتر' : 'نمایش بیشتر';
    };

    toggle.addEventListener('click', () => {
        body.classList.toggle('is-expanded');
        update();
    });

    mobile.addEventListener('change', update);
    update();
});

document.querySelectorAll('[data-product-gallery]').forEach((gallery) => {
    const mainImage = gallery.querySelector('[data-gallery-main]');
    const thumbs = [...gallery.querySelectorAll('[data-gallery-thumb]')];

    if (!mainImage || thumbs.length === 0) {
        return;
    }

    thumbs.forEach((thumb) => {
        thumb.addEventListener('click', () => {
            mainImage.src = thumb.dataset.src ?? mainImage.src;
            mainImage.alt = thumb.dataset.alt ?? '';

            thumbs.forEach((item) => {
                const active = item === thumb;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        });
    });
});
