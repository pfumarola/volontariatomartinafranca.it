# Migrazione dal vecchio WordPress

Il comando `php artisan migrazione:wordpress` copia nel nuovo sito i contenuti del
WordPress multisito attuale. Va lanciato **in locale** (o sul server nuovo prima
dell'apertura), mai contro il sito WordPress in produzione: legge solo un dump.

## Cosa importa

| WordPress | Nuovo sito |
|---|---|
| Ogni sito del multisito (`/aida/`, `/cittadinanza-attiva/`...) | Associazione con lo stesso slug, pubblicata |
| Nome del sito, logo del tema XTRA | Nome e logo dell'associazione |
| Pagina "Chi siamo" | Testo "Chi siamo" e descrizione breve |
| Pagina "Contatti" | Indirizzo, telefono, email, sito, Facebook, coordinate dalla mappa |
| Articoli pubblicati (categoria "eventi" ⇒ evento) | Articoli; la data dell'evento si ricava dal titolo quando c'è ("21 novembre 2021") |
| Immagine in evidenza e gallerie `[vc_gallery]` | Copertina e galleria dell'articolo |
| Portfolio "Galleria" del tema | Gallerie |
| Allegati di "Download Attachments" | Documenti |
| Altre pagine pubblicate | Pagine libere (nel menu se erano nel menu WordPress) |
| "Il progetto" e "Privacy" del portale | Tabella `portal_pages`, mostrate su /il-progetto e /privacy |
| Super admin del network | Super admin |
| Editor/amministratori di un mini sito | Editor di quell'associazione |
| File usati da tutto quanto sopra | `storage/app/public/associazioni/{id}/wp/...` |

**Non importa**: bozze, invii dei moduli (`wpcf7_uploads`), account collegati solo al sito modello,
i siti `minisitoclone` e `ser-avetrana` (solo redirect), file di uploads non usati.

Gli shortcode di WPBakery, Divi e XTRA vengono tolti lasciando testo, titoli,
immagini e pulsanti come HTML semplice (vedi `App\Support\Wordpress\Convertitore`).

## Account e password

Gli account mantengono la password di WordPress: l'hash (phpass `$P$` o bcrypt
`$wp$` di WordPress 6.8) è salvato in `users.legacy_password`. Al primo accesso
riuscito `App\Auth\UtentiProvider` lo verifica, salva la password con l'hash di
Laravel e svuota `legacy_password`. Si entra con l'**email** (non con il nome
utente di WordPress). Rilanciando il comando, chi è già entrato non perde la
nuova password. `--senza-utenti` salta gli account.

## Come si lancia

1. Carica il dump in un database MariaDB/MySQL locale, per esempio `wp_vecchio`.
2. Nel `.env` del Laravel:
   ```
   WP_DB_HOST=127.0.0.1
   WP_DB_DATABASE=wp_vecchio
   WP_DB_USERNAME=root
   WP_DB_PASSWORD=
   WP_UPLOADS_PATH=/percorso/della/cartella/uploads
   ```
3. `php artisan migrate`
4. Prova veloce senza file: `php artisan migrazione:wordpress --senza-file`
5. Importazione completa: `php artisan migrazione:wordpress`
   (o `--uploads=/percorso/uploads`, `--solo=aida --solo=ato` per alcuni siti).
6. `php artisan storage:link` se non è già stato fatto.

Il comando si può rilanciare: ogni record è collegato al contenuto d'origine
(tabella `wordpress_imports`) e i file finiscono sempre nello stesso percorso.
Rilanciandolo, i campi importati vengono **riscritti** con i dati di WordPress:
dopo l'apertura del nuovo sito non va più usato, per non perdere le modifiche
fatte dal pannello. L'ambito dell'associazione invece si imposta solo se è vuoto
(proposte in `config/migrazione.php`).

Alla fine scrive in `storage/app/private/migrazione/`:

- `rapporto.md`: conteggi per sito e cose da controllare a mano;
- `redirect.csv`: mappa dei vecchi indirizzi;
- `file-necessari.txt`: i file di uploads usati (utile per copiare sul server solo quelli).

## Redirect

I vecchi indirizzi che cambiano sono nella tabella `redirects` e vengono gestiti
dall'applicazione: quando una pagina non esiste, prima del 404 si cerca un
redirect 301 (`bootstrap/app.php`). Comprende:

- file: `/aida/wp-content/uploads/sites/2/2020/01/x.pdf` ⇒ `/storage/associazioni/1/wp/2020/01/x.pdf`
  (le miniature `x-300x200.jpg` vanno all'originale);
- `/{associazione}/homepage` o `/home` ⇒ `/{associazione}`;
- gallerie `/{associazione}/galleria/{nome}` ⇒ `/{associazione}/galleria`;
- download cifrati `/{associazione}/download/*` ⇒ `/{associazione}/documenti`;
- sottopagine e slug cambiati;
- `/minisitoclone/*` ⇒ `/`, `/ser-avetrana/*` ⇒ `/le-associazioni`.

Gli articoli e le pagine mantengono lo stesso indirizzo di prima (`/{associazione}/{slug}`).
