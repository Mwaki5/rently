

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

const pageLoadingOverlay = document.getElementById('page-loading-overlay');
const appShell = document.getElementById('app-shell');

const hidePageLoading = () => {
    if (pageLoadingOverlay) {
        pageLoadingOverlay.hidden = true;
        pageLoadingOverlay.classList.remove('flex');
        pageLoadingOverlay.setAttribute('aria-hidden', 'true');
    }

    if (appShell) {
        appShell.inert = false;
        appShell.removeAttribute('aria-busy');
    }

    document.documentElement.classList.remove('page-loading-active');
};

const showPageLoading = () => {
    if (!pageLoadingOverlay) {
        return;
    }

    pageLoadingOverlay.hidden = false;
    pageLoadingOverlay.classList.add('flex');
    pageLoadingOverlay.setAttribute('aria-hidden', 'false');
    pageLoadingOverlay.focus();
    appShell?.setAttribute('aria-busy', 'true');

    document.documentElement.classList.add('page-loading-active');

    window.setTimeout(() => {
        if (!pageLoadingOverlay.hidden && appShell) {
            appShell.inert = true;
        }
    }, 0);
};

document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    const link = event.target instanceof Element ? event.target.closest('a[href]') : null;

    if (!link || link.hasAttribute('download') || link.closest('[data-no-page-loading]')) {
        return;
    }

    const target = link.getAttribute('target');

    if (target && target !== '_self') {
        return;
    }

    const destination = new URL(link.href, window.location.href);

    if (destination.origin !== window.location.origin || destination.href === window.location.href) {
        return;
    }

    // PDF and receipt endpoints answer with Content-Disposition: attachment, so
    // the browser never navigates and pageshow would never hide this overlay.
    if (/\/(pdf|receipt)$/i.test(destination.pathname)) {
        return;
    }

    if (destination.pathname === window.location.pathname && destination.search === window.location.search && destination.hash !== '') {
        return;
    }

    showPageLoading();
    queueMicrotask(() => {
        if (event.defaultPrevented) {
            hidePageLoading();
        }
    });
}, true);

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || form.closest('[data-no-page-loading]')) {
        return;
    }

    form.querySelectorAll('button:not([type]), button[type="submit"], input[type="submit"], input[type="image"]').forEach((button) => {
        button.disabled = true;
        button.setAttribute('aria-disabled', 'true');
    });
}, true);

window.addEventListener('pageshow', hidePageLoading);
