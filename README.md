## Rate limiter mancante

### Scenario:
Creare ed eseguire uno script (es. in bash con curl) che lancia moltissime richieste sulla stessa rotta con il pericolo di un denial of service

### Mitigazione:
- Rate limiter su /careers/submit
- Rate limiter su /article/search
- Rate limiter globale

## Logging mancante per operazioni critiche

### Scenario:
Sui tentativi precedenti di DoS non si può risalire al colpevole violando il principiio di accountability e no repudiation

### Mitigazione:
Log di:
- login/registrazione/logout
- creazione/modifica/eliminazione articolo
- assegnazione/cambi di ruolo

## Operazioni critiche in post e non in get

### Scenario: 
Ci si espone a possibili attacchi CSRF portando in questo caso ad una vertical escalation of privileges.
Provare un attacco csrf creando un piccolo server php che visualizzi una pagina html in cui in background scatta una chiamata ajax ad una rotta potenzialmente critica e non protetta (es. /admin/{user}/set-admin). Partendo dal browser dell'utente è possibile che l'azione vada in porto in quanto l'utente ha i privilegi adeguati.

### Mitigazione
Cambiare da get a post, facendo i dovuti controlli

## Uso non corretto di fillable nei modelli

### Scenario 
Un utente malevolo può provare a indovinare campi tipici di ruoli utente tipo isAdmin, is_admin etc.. alterando il form dal browser 

### Mitigazione
Nella proprietà fillable del modello in questione inserire tutti solo i campi gestiti nel form

## ssrf attack per api delle news

### Scenario
Esiste la funzionalità di suggerimento news recenti in fase di scrittura dell'articolo per prendere ispirazione. E' presente un menu a scelta facilmente alterabile da ispeziona elemento. L'utente malintenzionato con un minimo di conoscenza del sistema cambia l'url e prova a far lanciare al server una richiesta che lui non sarebbe autorizzato.
Per esempio il server recupera dei dati sugli utenti da un altro server in esecuzione sulla porta 8001. 


### Mitigazione
Rimodellare la funzionalità in modo tale da non poter lasciare spazio di modifica dell'url da parte di utenti malevoli. Implementare o migliorare la validazione delgli input.

https://newsapi.org/docs/endpoints/top-headlines

## Stored XSS Attack

### Scenario
Durante la creazione di un articlo si può manomettere il body della richiesta con un tool tipo burpsuite in modalità proxy in modo da evitare l'auto escape eseguito dall'editor stesso e far arrivare alla funzionalità di creazione articolo uno script malevelo nel testo.
Questo script verra memorizzato ed eseguito quando un utente visualizza l'articolo infettato.
Supponiamo che ci sia una misconfiguration a livello di CORS (config/cors.php) che quindi permetta richieste da domini esterni, utile quando frontend e backend sono separati ma se non opportunamente configurato risulta essere un grave problema.

### Mitigazione
Creare un meccanismo che filtri il testo prima di salvarlo e per essere sicuri anche in fase di visualizzazione dell'articolo.

### Assestamento del progetto
Laravel aggiornato a 13.44.1
PHP minimo impostato a ^8.3
Tinker aggiornato a ^3.0
PHPUnit aggiornato a ^12.0
Driver TNTSearch aggiornato a ^16.0
composer.lock aggiornato
Sostituite le costanti PDO deprecate in config/database.php
Generata una nuova APP_KEY locale in .env

### Simulazione architettura `/etc/hosts`

```text
# Internal Network
127.0.0.1 internal.admin
127.0.0.1 internal.finance

# DMZ Network
127.0.0.1 cyber.blog
```

### Prime modifiche
- Creato ArticleSeeder.php
- Modificato AdminController.php in modo da non restituire errore null



Comandi da lanciare
terminale 1
php artisan serve --host=cyber.blog --port=8000
terminale 2
npm run dev
terminale 3
cd YYY-FinancialApp
php -S internal.finance:8001

### CHALLENGE 1: Rate limiter
- Dimostrazione della vulnerabilità:
  È stato lanciato un piccolo programma in bash che effettua 20 richieste che vengono completate correttamente
  Il bash si trova in: XXX-AttackTools\Rate-limiter\rate-limiter-search.sh

- Modifiche per il login:
    Rate limiter per email e IP address, con un massimo di 5 tentativi al minuto per account e 20 tentativi al minuto per IP.
    In `app\Providers\FortifyServiceProvider.php`

- Modifiche per il search
  Limitate 15 ricerche per utente al minuto
  Limitate 100 richieste in 15 minuti
  In `app\Providers\AppServiceProvider.php`
*Verifica della mitigazione*
Ripetuta l'esecuzione dello script Bash dopo la mitigazione:

| Richieste | Prima    | Dopo     |
| --------- | -------- | -------- |
| 1-15      | HTTP 200 | HTTP 200 |
| 16-20     | HTTP 200 | HTTP 429 |

- Modifiche globali 120 richieste al minuto complessive per IP
  in `bootstrap\app.php`

### CHALLENGE 2: Operazioni critiche in get
*Dimostrazione della vulnerabilità:*
  È bastato lasciare un attacco csrf che punta all id user che ha fatto richiesta per essere approvato ad admin.
  Pagina trappola in XXX-AttackTools\csrf\index.html, dopo 5 secondi lanciare il click su approvazione della richiesta admin.

*Mitigazione*
- in `routes\web.php` le tre rotte sono state cambiate da get a patch.
- nella pagina html `resources\views\components\requests-table.blade.php` cambiati i link da approvazione da semplici link a form con token csrf.

*Verifica mitigazione*
Provando la stessa pagina trappola ora restituisce "405 Method Not Allowed"

### CHALLENGE 3: Logs mancanti per operazioni critiche
- Aggiunto evento di logging nella creazionee di un un nuovo utente in `app\Actions\Fortify\CreateNewUser.php`
- Aggiunto evento di logging per login e logout dell utente `app\Providers\FortifyServiceProvider.php`
- Aggiunto logging durante la creazione modifica e distruzione di un articolo in `app\Http\Controllers\ArticleController.php`
- Aggiunto logging durante il cambio di ruoli del user base accettati da un admin tramite la sua dashboard in `app\Http\Controllers\AdminController.php`
  
### CHALLENGE 4: Manomissione input

La select non accetta più URL arbitrari, ma soltanto i codici paese *it* *, * *gb* * e * *us* *.

Modificata la paggina `resources\views\livewire\latest-news.blade.php` per nascondere l'api,
sono state introdotte validazioni nelle:
 - `app\Services\HttpService.php`
 - `app\Livewire\LatestNews.php`

In `app\Models\User.php` è stato rimosso il mass assignable, su admin, revisor e writer, per evitare che vengano forzati i valori durante la richiesta

in `app\Services\HttpService.php` l'unico dominio accettato è newsapi.org

La configurazione CORS in `config/cors.php` accetta soltanto l'origine
del frontend configurata tramite `FRONTEND_URL`.

La API key è memorizzata nella variabile d'ambiente
`NEWSAPI_API_KEY`.