(function () {
    'use strict';

    const selector = 'img[data-src][data-ho-placeholder]';
    const images = document.querySelectorAll(selector);
    if (!images.length) {
        return;
    }

    if (!('IntersectionObserver' in window)) {
        images.forEach((img) => {
            const src = img.getAttribute('data-src');
            if (src) {
                img.src = src;
                img.removeAttribute('data-src');
                img.removeAttribute('data-ho-placeholder');
            }
        });
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }
            const img = entry.target;
            const src = img.getAttribute('data-src');
            if (!src) {
                observer.unobserve(img);
                return;
            }

            const cleanup = () => {
                img.removeEventListener('load', onLoad);
                img.removeEventListener('error', onError);
            };
            const onLoad = () => {
                cleanup();
                img.removeAttribute('data-src');
                img.removeAttribute('data-ho-placeholder');
            };
            const onError = () => {
                cleanup();
                img.setAttribute('data-ho-placeholder-error', '1');
            };

            img.addEventListener('load', onLoad);
            img.addEventListener('error', onError);
            img.src = src;
            observer.unobserve(img);
        });
    }, { rootMargin: '200px 0px', threshold: 0.01 });

    images.forEach((img) => {
        observer.observe(img);
    });
})();
