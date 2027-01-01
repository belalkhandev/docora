export function initLazyFrames() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(({ isIntersecting, target }) => {
            if (isIntersecting) {
                target.src = target.dataset.src;
                observer.unobserve(target);
            }
        });
    }, { rootMargin: '200px 0px' });

    document.querySelectorAll('iframe[data-src]').forEach((frame) => observer.observe(frame));
}
