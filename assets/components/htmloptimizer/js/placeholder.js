(function () {
    'use strict';

    var selector = 'img[data-src][data-ho-placeholder]';
    var images = document.querySelectorAll(selector);
    if (!images.length || !('IntersectionObserver' in window)) {
        return;
    }

    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) {
                return;
            }
            var img = entry.target;
            var src = img.getAttribute('data-src');
            if (!src) {
                observer.unobserve(img);
                return;
            }

            function cleanup() {
                img.removeEventListener('load', onLoad);
                img.removeEventListener('error', onError);
            }
            function onLoad() {
                cleanup();
                img.removeAttribute('data-src');
                img.removeAttribute('data-ho-placeholder');
            }
            function onError() {
                cleanup();
                img.setAttribute('data-ho-placeholder-error', '1');
            }

            img.addEventListener('load', onLoad);
            img.addEventListener('error', onError);
            img.src = src;
            observer.unobserve(img);
        });
    }, { rootMargin: '200px 0px', threshold: 0.01 });

    images.forEach(function (img) {
        observer.observe(img);
    });
})();
