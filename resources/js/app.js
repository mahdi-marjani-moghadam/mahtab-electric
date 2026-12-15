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
