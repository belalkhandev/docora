async function loadMore(button) {
    if (button.getAttribute('aria-disabled') === 'true') {
        return false;
    }

    button.setAttribute('aria-disabled', 'true');

    const grid = document.querySelector('[data-doctor-grid]');
    const template = button.closest('[data-view-more-wrap]').querySelector('[data-skeleton-template]');
    const skeletons = template
        ? Array.from({ length: 2 }, () => grid.appendChild(template.content.firstElementChild.cloneNode(true)))
        : [];

    try {
        const response = await fetch(button.href, { headers: { Accept: 'text/html' } });
        const document_ = new DOMParser().parseFromString(await response.text(), 'text/html');

        skeletons.forEach((node) => node.remove());

        document_.querySelectorAll('[data-doctor-grid] > *').forEach((node) => {
            const item = document.importNode(node, true);
            item.classList.add('is-visible');
            grid.appendChild(item);
        });

        const next = document_.querySelector('[data-view-more]');
        const wrap = button.closest('[data-view-more-wrap]');

        if (next) {
            button.href = next.href;
            button.querySelector('[data-remaining]').textContent = next.querySelector('[data-remaining]').textContent;
            button.removeAttribute('aria-disabled');

            return true;
        }

        wrap.replaceWith(document.importNode(document_.querySelector('[data-showing-all]'), true));
    } catch {
        skeletons.forEach((node) => node.remove());
        window.location.href = button.href;
    }

    return false;
}

export function initViewMore() {
    document.querySelectorAll('[data-view-more]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            loadMore(button);
        });

        if (!('IntersectionObserver' in window)) {
            return;
        }

        const observer = new IntersectionObserver(
            async (entries) => {
                if (!entries.some((entry) => entry.isIntersecting)) {
                    return;
                }

                observer.unobserve(button);

                if (await loadMore(button)) {
                    observer.observe(button);
                }
            },
            { rootMargin: '400px 0px' },
        );

        observer.observe(button);
    });
}
