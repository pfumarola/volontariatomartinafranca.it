/*
| Piccoli comportamenti del sito pubblico, senza dipendenze.
| Tutto funziona anche senza JavaScript: qui si aggiungono solo comodità.
*/

document.documentElement.classList.replace('no-js', 'js');

/* -------------------------------------------------------------------------
 | Menu mobile
 * ---------------------------------------------------------------------- */

function initMenu(header) {
    const button = header.querySelector('[data-menu-pulsante]');
    const panel = header.querySelector('[data-menu-pannello]');
    if (!button || !panel) return;

    const label = button.querySelector('[data-menu-etichetta]');
    const desktop = window.matchMedia('(min-width: 80rem)');

    const isOpen = () => header.classList.contains('menu-aperto');

    function open() {
        // Il pannello parte dal bordo inferiore dell'intestazione, ovunque sia.
        const bottom = Math.max(0, Math.round(header.getBoundingClientRect().bottom));
        header.style.setProperty('--menu-top', `${bottom}px`);
        header.classList.add('menu-aperto');
        document.documentElement.classList.add('menu-bloccato');
        button.setAttribute('aria-expanded', 'true');
        if (label) label.textContent = 'Chiudi';
        panel.querySelector('a, button')?.focus({ preventScroll: true });
    }

    function close({ focus = false } = {}) {
        if (!isOpen()) return;
        header.classList.remove('menu-aperto');
        document.documentElement.classList.remove('menu-bloccato');
        button.setAttribute('aria-expanded', 'false');
        if (label) label.textContent = 'Menu';
        if (focus) button.focus();
    }

    button.addEventListener('click', () => (isOpen() ? close() : open()));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen()) close({ focus: true });
    });

    // Un clic su una voce chiude il menu (anche per le ancore nella stessa pagina).
    panel.addEventListener('click', (event) => {
        if (event.target.closest('a')) close();
    });

    // Tab dall'ultima voce torna al pulsante: il focus resta nel menu.
    panel.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab' || !isOpen()) return;
        const items = panel.querySelectorAll('a, button');
        const last = items[items.length - 1];
        if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            button.focus();
        }
    });

    desktop.addEventListener('change', (event) => {
        if (event.matches) close();
    });

    // Tornando indietro dalla cronologia (bfcache) il menu deve essere chiuso.
    window.addEventListener('pageshow', () => close());
}

document.querySelectorAll('[data-menu]').forEach(initMenu);

/* -------------------------------------------------------------------------
 | Galleria: le foto si aprono a schermo intero, con avanti e indietro.
 | Senza JavaScript il link apre direttamente l'immagine.
 * ---------------------------------------------------------------------- */

const dialog = document.querySelector('[data-lightbox-dialog]');

if (dialog && typeof dialog.showModal === 'function') {
    const image = dialog.querySelector('img');
    const caption = dialog.querySelector('[data-lightbox-didascalia]');
    const counter = dialog.querySelector('[data-lightbox-contatore]');
    let group = [];
    let index = 0;

    function show(i) {
        index = (i + group.length) % group.length;
        const link = group[index];
        image.src = link.href;
        image.alt = link.querySelector('img')?.alt ?? '';
        if (caption) caption.textContent = link.dataset.didascalia ?? '';
        if (counter) counter.textContent = group.length > 1 ? `${index + 1} di ${group.length}` : '';
        dialog.querySelectorAll('[data-lightbox-prec], [data-lightbox-succ]').forEach((el) => {
            el.hidden = group.length < 2;
        });
    }

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-lightbox]');
        if (!link || event.metaKey || event.ctrlKey || event.shiftKey) return;
        event.preventDefault();
        group = [...document.querySelectorAll(`a[data-lightbox="${link.dataset.lightbox}"]`)];
        show(group.indexOf(link));
        dialog.showModal();
        document.documentElement.classList.add('menu-bloccato');
    });

    dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('menu-bloccato');
        image.removeAttribute('src');
    });

    dialog.querySelector('[data-lightbox-prec]')?.addEventListener('click', () => show(index - 1));
    dialog.querySelector('[data-lightbox-succ]')?.addEventListener('click', () => show(index + 1));
    dialog.querySelector('[data-lightbox-chiudi]')?.addEventListener('click', () => dialog.close());

    // Clic sullo sfondo scuro: chiude.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });

    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') show(index - 1);
        if (event.key === 'ArrowRight') show(index + 1);
    });

    // Scorrimento col dito.
    let startX = null;
    dialog.addEventListener('touchstart', (event) => { startX = event.touches[0].clientX; }, { passive: true });
    dialog.addEventListener('touchend', (event) => {
        if (startX === null) return;
        const delta = event.changedTouches[0].clientX - startX;
        if (Math.abs(delta) > 50 && group.length > 1) show(index + (delta < 0 ? 1 : -1));
        startX = null;
    });
}

/* -------------------------------------------------------------------------
 | Condivisione: il pulsante "Condividi" usa il menu del telefono, se c'è.
 * ---------------------------------------------------------------------- */

document.querySelectorAll('[data-condividi]').forEach((button) => {
    if (!navigator.share) return;
    button.hidden = false;
    button.addEventListener('click', () => {
        navigator.share({ title: document.title, url: button.dataset.condividi }).catch(() => {});
    });
});

/* -------------------------------------------------------------------------
 | Documenti: filtro per nome mentre si scrive.
 * ---------------------------------------------------------------------- */

document.querySelectorAll('[data-filtro]').forEach((input) => {
    const list = document.getElementById(input.dataset.filtro);
    const empty = document.getElementById(`${input.dataset.filtro}-vuoto`);
    if (!list) return;
    input.closest('[hidden]')?.removeAttribute('hidden');

    input.addEventListener('input', () => {
        const query = input.value.trim().toLowerCase();
        let visible = 0;
        list.querySelectorAll('[data-testo]').forEach((item) => {
            const match = item.dataset.testo.includes(query);
            item.hidden = !match;
            if (match) visible++;
        });
        if (empty) empty.hidden = visible > 0;
    });
});
