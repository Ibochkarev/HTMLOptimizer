(function () {
    'use strict';

    const lazySelector = '.content img, .article-body img, .gallery img';

    function applyLazy(root) {
        if (!root || !root.querySelectorAll) return;
        root.querySelectorAll(lazySelector).forEach((img) => {
            if (img.hasAttribute('loading') || img.hasAttribute('data-no-optimize')) return;
            const w = img.getAttribute('width');
            const h = img.getAttribute('height');
            if (!w || !h) return;
            img.setAttribute('loading', 'lazy');
        });
        root.querySelectorAll('iframe').forEach((frame) => {
            if (!frame.hasAttribute('loading') && !frame.hasAttribute('data-no-optimize')) {
                frame.setAttribute('loading', 'lazy');
            }
        });
    }

    applyLazy(document);

    if (!('MutationObserver' in window)) return;

    let scheduled = false;
    const observer = new MutationObserver((mutations) => {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(() => {
            scheduled = false;
            mutations.forEach((m) => {
                m.addedNodes.forEach((node) => {
                    if (node.nodeType === 1) applyLazy(node);
                });
            });
        });
    });

    observer.observe(document.documentElement, { childList: true, subtree: true });
})();
