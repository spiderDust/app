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
