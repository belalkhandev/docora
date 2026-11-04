export function initViewMore() {
    document.querySelectorAll('[data-view-more]').forEach((button) => {
        button.addEventListener('click', async (event) => {
            event.preventDefault();

            if (button.getAttribute('aria-disabled') === 'true') {
                return;
            }

            button.setAttribute('aria-disabled', 'true');

            try {
                const response = await fetch(button.href, { headers: { Accept: 'text/html' } });
                const document_ = new DOMParser().parseFromString(await response.text(), 'text/html');
                const grid = document.querySelector('[data-doctor-grid]');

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
                } else {
                    wrap.replaceWith(document.importNode(document_.querySelector('[data-showing-all]'), true));
                }
            } catch {
                window.location.href = button.href;
            }
        });
    });
}
