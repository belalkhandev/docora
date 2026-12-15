import Lenis from 'lenis';

const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function observe(elements, options) {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, options);

    elements.forEach((element) => observer.observe(element));
}

export function initMotion() {
    if (reduced) {
        return;
    }

    document.querySelectorAll('[data-reveal]').forEach((element) => {
        if (element.dataset.delay) {
            element.style.setProperty('--reveal-delay', `${element.dataset.delay}s`);
        }

        if (element.dataset.y) {
            element.style.setProperty('--reveal-y', `${element.dataset.y}px`);
        }
    });

    document.querySelectorAll('[data-stagger]').forEach((container) => {
        container.querySelectorAll('[data-stagger-item]').forEach((item, index) => {
            item.style.setProperty('--reveal-delay', `${index * 0.08}s`);
        });
    });

    const immediate = [...document.querySelectorAll('[data-reveal][data-immediate]')];
    requestAnimationFrame(() => immediate.forEach((element) => element.classList.add('is-visible')));

    observe(document.querySelectorAll('[data-reveal]:not([data-immediate])'), { threshold: 0.2, rootMargin: '0px 0px -60px 0px' });
    observe(document.querySelectorAll('[data-stagger-item]'), { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

    const lenis = new Lenis({ duration: 1.1, anchors: { offset: -112 } });
    window.docoraLenis = lenis;
    const frame = (time) => {
        lenis.raf(time);
        requestAnimationFrame(frame);
    };
    requestAnimationFrame(frame);
}

export function initScrollEffects() {
    const bar = document.querySelector('[data-scroll-progress]');

    if (bar) {
        const update = () => {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            bar.style.transform = `scaleX(${max > 0 ? Math.min(1, window.scrollY / max) : 0})`;
        };
        update();
        window.addEventListener('scroll', update, { passive: true });
    }

    if (reduced) {
        return;
    }

    const targets = [...document.querySelectorAll('[data-parallax]')];

    if (targets.length === 0) {
        return;
    }

    const apply = () => {
        targets.forEach((container) => {
            const distance = Number(container.dataset.parallax);
            const rect = container.getBoundingClientRect();
            const progress = Math.min(1, Math.max(0, (window.innerHeight - rect.top) / (window.innerHeight + rect.height)));
            container.firstElementChild.style.transform = `translateY(${distance - progress * distance * 2}px)`;
        });
    };
    apply();
    window.addEventListener('scroll', apply, { passive: true });
}
