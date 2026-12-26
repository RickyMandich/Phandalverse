# generale
- [X] aggiungere il nome della nota come titolo
- [X] migliorare la vista della profondità nella vista ad albero
- [X] creare vista a grafo
- [X] aggiungere orario al footer (niente js, solo generato con php nel server)
- [X] modificare la navigazione del vault per ottenere un pannello laterale con la vista ad albero e la vista a grafo nell'home page del vault (per cui rimuovere la scelta tra vista ad albero e vista a grafo per admin e master)
- [X] ricontrollare la generazione del grafo per fare in modo che la configurazione estetica non sia statica ma venga fatta prendendo i dati della directory vault/.obsidian
- [X] creare un sistema di notifiche (preferibilmente mail, alternativamente bot telegram, nel mio server non posso mettere SMTP)
- [X] sistemare visualizzazione foto
- [X] sistemare l'elaborazione del css delle sezioni master
- [X] creare un sistema di ricerca note
- [X] aggiungere la renderizzazione dei numeri romani (regex: `\bM{0,3}(CM|CD|D?C{0,3})(XC|XL|L?X{0,3})(IX|IV|V?I{0,3})\b`)
- [X] sistemare generazione wikilink
- [X] pagina di fallback in caso la nota non esista
- [X] aggiungere il topic `contenuto` alle segnalazioni
- [X] sistemare autore segnalazione
- [X] attiva redirect login
- [X] link senza alias => nome originale
- [X] modificare il grafo per usare le informazioni nella cartella .obsidian (è presente un esempio di cartella .obsidian nella cartella example, ricorda che come i file del vault anche la cartella obsidian è presente sul server di produzione ma non qui, nel server si trova in /vault/.obsidian)
- [X] fixare pagina di changelog
- [X] creare bot telegram per ricerca e gestione notifiche (prompt per antigravity già pronto su WA ma da rileggere)
- [X] aggiungere una route `/api/vault` che si comporti allo stesso modo di `/vault` ma che faccia scaricare il file markdown originale invece di renderizzarlo (pubblica)
- [X] rimuovere cronologia modifiche dalla view `vault._sidebar.blade.php`
- [X] aggiungere pulsante download MD per master nella view delle note
- [X] sistemare l'avanzamento dei turni nello schermo del master (premendo prossimo turno vengono considerati anche i morti)
- [X] aggiunta pulsante rimuovi morti dallo schermo master
- [X] sistemare la visualizzazione delle immagini nelle segnalazioni
- [X] aggiungere filtro per player specifici oltre che a quello per i master
- [X] aggiungere visualizzazione PDF
- [X] capire un modo per inserire il filtro master/gruppi di accesso per i pdf
- [X] sistemare il sistema di ricerca per mostrare i risultati da tutte le campagna a cui si ha accesso e ben divisi tra esse (prima tutti quelli di una campagna, poi tutti quelli dell'altra, usando ordine di priorità dalla tabella campagne e dando priorità alla campagna di default dell'utente corrente)
- [] aggiungere gestione calendario delle sessioni relative a una specifica campagna tramite server ics
- [X] materiale condiviso tra campagne: pseudo-campagna pubblica `/vault/materiale` (nessuna riga in `campaigns`), fallback wikilink/embed campagna→materiale, pulsante header "Materiali", import batch stat-block da `materiale/stat-block/*.md` verso il Fight Manager (`dm.manage`)
- [X] fix schermata nera in `/dm/manage` dovuta a modale e `modal-backdrop` fuori dal context Alpine `x-data`
- [X] sostituzione link ed endpoint interni hardcoded con helper route()
- [X] parsing stat-block: estrarre solo il valore numerico delle caratteristiche ignorando il bonus tra parentesi
- [X] fix notifica telegram push su branch materiale: ricadeva sugli iscritti della prima campagna per ordine invece di notificare solo gli admin collegati via /link (`TelegramBotController::notifyMaterialeUpdate`)
- [X] pulsante Vault dell'header con dropdown (freccetta) per scegliere la campagna di cui aprire il Vault tra quelle accessibili all'utente loggato (campagna di default in cima con una stellina, poi per `order`); il click sul pulsante mantiene il comportamento attuale (`vault.index`)
- [X] pulsante "Copia" nei gruppi di accesso (`/admin/access-groups`) per copiare un gruppo in un'altra campagna (copia nome/slug/descrizione/colore; padre ricollegato per slug se presente nella destinazione; membri e figli non copiati; errore se lo slug esiste già nella destinazione)
- [X] elenco gruppi di accesso (`/admin/access-groups`) ordinato prima per nome visualizzato della campagna e poi per nome del gruppo
- [X] fix stili non caricati su `phandalverse.mandich.dev` (CSS servito come `text/html`): asset Vite condivisi tra `app` e `nginx` tramite volume `build_assets` e 404 reale su `/build/`
- [X] ridotto il build context Docker (`.dockerignore`: Vault, storage/logs, cache framework, .github) perche' sulla VM il trasferimento superava il timeout dell'healthcheck di BuildKit
# inabion
## dadi
- [X] manca la possibilità di ritirare i singoli dadi
- [X] far vedere tutti i dadi divisi in "generazioni"

## Logo Hexmire

- [x] Simbolo ridisegnato in vettoriale (senza immagine incorporata)
- [x] Simbolo SVG, cornice + simbolo composti nella build, icone e logo nella barra (`implementationPlan-V-logoHexmire.md`)
- [ ] Verificare con una build Docker; dopo il deploy riavviare nginx se non rilegge la nuova configurazione
- [x] Icona della scheda con il logo completo (cornice Hexmire + simbolo)

## Deploy
- [x] Immagine costruita su GitHub (ghcr.io) e scaricata dalla VM; push di soli `.md` senza deploy
- [x] Email spedite dal servizio `worker`; rimossi `JobController`, middleware e rotta della coda
- [ ] Sul server: controllare la tabella `jobs` e `APP_URL`, poi verificare il primo deploy e l'invio di un'email

## Test e notifiche
- [x] Test prima della build e notifiche Telegram di test e build
- [x] Test riallineati al codice; corretto: gli errori di validazione per gli admin mostravano la pagina di debug 503
- [x] `/admin/statistics` corretta: tabella, grafico del mese e pulsante «Dettagli»
- [ ] Dopo il deploy controllare la pagina Statistiche nel browser (grafici e «Dettagli»)
- [ ] Aggiungere i secret `TELEGRAM_BOT_TOKEN` e `TELEGRAM_CHAT_ID` e aggiornare `deploy-image.sh` sul server
- [x] `bash/all.sh` segue il workflow dopo il push e ne mostra i log (`bash/watch-run.sh`)
- [x] Modifiche a soli script, workflow o versione: test senza deploy (`.github/needs-deploy.sh`)
