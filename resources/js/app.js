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
    const desktop = window.matchMedia(header.hasAttribute('data-menu-largo') ? '(min-width: 96rem)' : '(min-width: 80rem)');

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

/* -------------------------------------------------------------------------
 | Movimento (regole della Taste Skill): l'apertura entra una volta al
 | caricamento, ogni pagina ha al massimo un "momento", il resto si muove
 | solo al passaggio del puntatore (in app.css). Con "riduci movimento"
 | o senza JavaScript tutto è già al suo posto.
 * ---------------------------------------------------------------------- */

const riduci = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Entrata: il titolo sale riga per riga da sotto una maschera (80 ms tra
 | una riga e l'altra, al massimo 240 ms), poi testo e pulsanti. */
function entrata(hero) {
    const root = document.documentElement;
    const h1 = hero.querySelector('h1');
    // Troppo tardi (script lento) o movimento ridotto: il titolo è già visibile, niente entrata.
    if (!h1 || riduci || !root.classList.contains('entrata') || root.classList.contains('entrata-scaduta')) return;

    const originale = h1.innerHTML;
    const parole = h1.textContent.trim().split(/\s+/);
    h1.textContent = '';
    const spans = parole.map((parola, i) => {
        const esterna = document.createElement('span');
        esterna.className = 'parola';
        const interna = document.createElement('span');
        interna.textContent = parola;
        esterna.append(interna);
        h1.append(esterna);
        if (i < parole.length - 1) h1.append(' ');
        return esterna;
    });

    // Righe dalla posizione verticale di ogni parola.
    const tops = [...new Set(spans.map((s) => s.offsetTop))];
    const passo = tops.length > 1 ? Math.min(80, 240 / (tops.length - 1)) : 0;
    spans.forEach((s) => s.firstChild.style.setProperty('--ritardo', `${tops.indexOf(s.offsetTop) * passo}ms`));

    const fineTitolo = (tops.length - 1) * passo + 350;
    hero.querySelectorAll('[data-segue]').forEach((el, i) => el.style.setProperty('--ritardo', `${fineTitolo + i * 60}ms`));

    root.classList.add('entrata-pronta');

    // Finita l'entrata il titolo torna com'era (lettori di schermo, selezione, ridimensionamento).
    setTimeout(() => { h1.innerHTML = originale; }, fineTitolo + 900);
}

const apertura = document.querySelector('[data-entrata]');
if (apertura) entrata(apertura);

/* Momento "la frase si accende": le parole passano all'inchiostro pieno
 | mentre attraversano il centro dello schermo, e tornano risalendo. */
document.querySelectorAll('[data-frase]').forEach((frase) => {
    if (riduci) return;

    const forte = frase.querySelector('[data-forte]')?.textContent.trim();
    const parole = frase.textContent.trim().split(/\s+/);
    frase.textContent = '';
    const spans = parole.map((parola, i) => {
        const span = document.createElement('span');
        span.className = 'parola-frase';
        span.textContent = parola;
        if (forte && parola.replace(/[^\p{L}]/gu, '') === forte) span.dataset.forte = '';
        frase.append(span);
        if (i < parole.length - 1) frase.append(' ');
        return span;
    });
    frase.classList.add('frase-attiva');

    let richiesta = null;
    function aggiorna() {
        richiesta = null;
        const linea = window.innerHeight * 0.55;
        spans.forEach((span) => {
            span.classList.toggle('accesa', span.getBoundingClientRect().top + span.offsetHeight / 2 < linea);
        });
    }

    const osservatore = new IntersectionObserver(([voce]) => {
        if (voce.isIntersecting) window.addEventListener('scroll', pianifica, { passive: true });
        else window.removeEventListener('scroll', pianifica);
        aggiorna();
    });
    function pianifica() {
        if (!richiesta) richiesta = requestAnimationFrame(aggiorna);
    }
    osservatore.observe(frase);
});

/* Momento "la foto si sviluppa": una volta sola, quando entra nello schermo. */
const daSviluppare = document.querySelectorAll('[data-sviluppa]');
if (daSviluppare.length && !riduci && 'IntersectionObserver' in window) {
    document.documentElement.classList.add('sviluppo-attivo');
    const osservatore = new IntersectionObserver((voci) => {
        voci.forEach((voce) => {
            if (!voce.isIntersecting) return;
            voce.target.classList.add('sviluppata');
            osservatore.unobserve(voce.target);
        });
    }, { threshold: 0.45 });
    daSviluppare.forEach((el) => osservatore.observe(el));
}
