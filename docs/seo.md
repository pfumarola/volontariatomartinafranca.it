# SEO

Cosa fa il sito da solo e cosa si può gestire dai pannelli.

## Automatico

- **Meta tag** su ogni pagina: titolo, descrizione, parole chiave, `robots`,
  link canonico, `hreflang="it"`, Open Graph (WhatsApp, Facebook) e schede X/Twitter.
- **Dati strutturati JSON-LD** (schema.org): `WebSite` e `NGO` (il CAV) nella home,
  `NGO` per ogni associazione nella home del mini sito, `Event` per gli eventi,
  `NewsArticle` per le notizie, `BreadcrumbList` su tutte le pagine interne.
- **`/sitemap.xml`**: portale, mini siti in elenco, articoli e pagine pubblicate,
  con data dell'ultima modifica e immagine principale. Esclude bozze, contenuti
  con "Nascondi dai motori di ricerca" e mini siti senza contenuti.
- **`/robots.txt`**: blocca pannelli (`/admin`, `/gestione`) e ricerche interne,
  indica la sitemap. È generato da Laravel: non serve il file in `public/`.
- **`noindex` automatico** per le ricerche interne (`?q=`) e per i mini siti
  che non compaiono nell'elenco perché non hanno ancora contenuti.
- Le pagine 2, 3… degli archivi hanno un canonico proprio (`?page=2`); i filtri
  (ambito, anno, associazione) puntano alla pagina senza filtri.

## Dai pannelli

- **Admin → Testi del portale → SEO e social**: titolo della home, descrizione e
  parole chiave di base, immagine per le condivisioni, profilo X, codici di verifica
  di Google Search Console e Bing, interruttore "Fai trovare il sito ai motori di
  ricerca" (da spegnere solo su una copia di prova).
- **Sezione "SEO e condivisione"** in ogni articolo, pagina libera, scheda
  associazione e pagina del portale: titolo per Google, descrizione, parole chiave,
  immagine social, "Nascondi dai motori di ricerca". Tutto facoltativo.

Ordine dei valori: campo SEO del contenuto → valori del contenuto (titolo,
riassunto, immagine in evidenza) → scheda associazione (nei mini siti) →
valori globali. Le parole chiave si sommano.

## Dopo la messa in linea

1. Aggiungere il sito a Google Search Console (verifica con il codice nel pannello)
   e inviare `https://<dominio>/sitemap.xml`.
2. Controllare che `APP_URL` sia il dominio definitivo in `https`: canonici,
   sitemap e immagini social lo usano.
3. Gli indirizzi del vecchio WordPress restano coperti dai redirect 301 della
   tabella `redirects`, così il posizionamento attuale non si perde.
