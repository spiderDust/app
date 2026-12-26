import './styles/app.scss';
import * as bootstrap from 'bootstrap';

const posterDialog = document.getElementById('title-poster-dialog');
const openPoster = document.querySelector('[data-open-poster]');

if (posterDialog && openPoster) {
    openPoster.addEventListener('click', () => posterDialog.showModal());
    posterDialog.querySelector('[data-close-poster]')?.addEventListener('click', () => posterDialog.close());
    posterDialog.addEventListener('click', (event) => {
        if (event.target === posterDialog) {
            posterDialog.close();
        }
    });
}

const searchInput = document.getElementById('filter-q');
const suggestions = document.getElementById('filter-q-suggestions');

if (searchInput && suggestions) {
    let timer;
    let controller;

    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        controller?.abort();

        const term = searchInput.value.trim();
        if (term.length < 2) {
            suggestions.replaceChildren();
            return;
        }

        timer = setTimeout(async () => {
            controller = new AbortController();
            try {
                const response = await fetch(`/search/suggest?q=${encodeURIComponent(term)}`, {
                    signal: controller.signal,
                });
                if (!response.ok) {
                    return;
                }

                const items = await response.json();
                suggestions.replaceChildren(...items.map((item) => {
                    const option = document.createElement('option');
                    option.value = item.name;
                    option.label = item.year ? `${item.name} (${item.year})` : item.name;
                    return option;
                }));
            } catch (error) {
                if (error.name !== 'AbortError') {
                    suggestions.replaceChildren();
                }
            }
        }, 200);
    });
}
