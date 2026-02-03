## Rate limiter mancante

### Scenario:
Creare ed eseguire uno script (es. in bash con curl) che lancia moltissime richieste sulla stessa rotta con il pericolo di un denial of service

### Mitigazione:
- Rate limiter su /careers/submit
- Rate limiter su /article/search
- Rate limiter globale

# Challenge 1 — Assenza di Rate Limiting su Rotta Pubblica 
## Obiettivo 
Dimostrare che la mancanza di un meccanismo di rate limiting sulla rotta pubblica `/article/search` permette un attacco DoS (Denial of Service) tramite un numero elevato di richieste consecutive.
## Contesto 
La rotta `/article/search` è accessibile pubblicamente e non presenta alcuna protezione contro richieste ripetute. Un attaccante può sfruttare questa mancanza per saturare il server inviando migliaia di richieste al secondo.
# 1. ATTACCO 
## Implementazione dell’attacco
 È stato creato uno script bash che utilizza `curl` per inviare migliaia di richieste alla rotta vulnerabile.
## Script `dos.sh`:
su bash inseriamo URL="http://cyber.blog:8000/article/search?query=test" for i in {1..10000} do curl -s $URL > /dev/null & done wait echo "Attacco DoS completato"
## Screenshot dell’attacco

## Verifica dell’attacco riuscito
Durante l’esecuzione dello script si osservano:
-rallentamenti significativi del sito;
-aumento del tempo di risposta;
-possibili errori o timeout.
L’attacco è quindi andato a buon fine.

## 2. MITIGAZIONE
## Implementazione del Rate Limiter
Laravel permette di definire rate limiter personalizzati tramite RateLimiter.
Modifica in app/Providers/AppServiceProvider.php:

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
public function boot()
{
    RateLimiter::for('search', function ($request) {
        return [
            Limit::perMinute(30)->by($request->ip()),
            Limit::perMinute(10)->by($request->userAgent()),
        ];
    });
}
## Applicazione del middleware alla rotta:
Nel tuo routes/web.php, ho modificato la rotta così:
Route::get('/articles/search', [ArticleController::class, 'articleSearch'])
    ->name('articles.search')
    ->middleware('throttle:search-limit');
## Verifica:
Dopo il rilancio dello script DoS, il server risponde con 500 Internal Server Error e non subisce rallentamenti.

### Screenshot dell’attacco:
![Esecuzione DoS](screenshots/challenge1/dos-execution.png)

### Screenshot del rilancio dell’attacco:
![HTTP/1.1 500 Internal Server Error](screenshots/challenge1/500-response.png)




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

## Obiettivo della challenge
Dimostrare una vulnerabilità CSRF (Cross-Site Request Forgery) presente nel pannello admin del progetto, che permette a un attaccante di eseguire azioni privilegiate sfruttando la sessione dell’admin già autenticato.

## 1 Stato iniziale – Utente NON admin
Prima dell’attacco, l’utente con ID = 2 non possiede privilegi amministrativi.

Verifica effettuata tramite Tinker.
## Screenshot utente prima dell attacco:
(screenshots/challenge2/prima dell'attacco.png)

## 2 Pagina malevola (CSRF exploit)
L’attaccante crea una pagina HTML esterna, ospitata su un server non appartenente al dominio dell’applicazione:
http://localhost:9000/index.html
## Screenshot pagina malevola :
(screenshots/challenge2/scheda malevola.png)

## 3 Esecuzione dell’attacco:
L’admin, già autenticato su:

http://internal.admin:8000
visita la pagina malevola.
Dopo 5 secondi, il browser invia automaticamente la richiesta GET:

/admin/2/set-admin
Poiché la rotta è vulnerabile (usa GET e non richiede token CSRF), l’azione viene eseguita senza conferma.

## 4 Stato finale – Utente diventato admin
Dopo l’attacco, l’utente con ID 2 risulta promosso ad admin.

Verifica tramite Tinker:

php
User::find(2);

Risultato atteso:
is_admin: 1
## Screenshot :
(screenshots/challenge2/prima dell'attacco.png)

## 6 Mitigazione
Per correggere la vulnerabilità:

Cambiare le rotte da GET a PATCH/POST:
Route::patch('/admin/{user}/set-admin', [AdminController::class, 'setAdmin']);
Usare form con token CSRF:
<form method="POST" action="{{ route('admin.setAdmin', $user) }}">
    @csrf
    @method('PATCH')
    <button type="submit">Enable admin</button>
</form>;

Rimuovere link GET dalla vista;
Verificare che l’attacco fallisca (errore 419);


### Scenario
Esiste la funzionalità di suggerimento news recenti in fase di scrittura dell'articolo per prendere ispirazione. E' presente un menu a scelta facilmente alterabile da ispeziona elemento. L'utente malintenzionato con un minimo di conoscenza del sistema cambia l'url e prova a far lanciare al server una richiesta che lui non sarebbe autorizzato.
Per esempio il server recupera dei dati sugli utenti da un altro server in esecuzione sulla porta 8001. 


### Mitigazione
Rimodellare la funzionalità in modo tale da non poter lasciare spazio di modifica dell'url da parte di utenti malevoli. Implementare o migliorare la validazione delgli input.

https://newsapi.org/docs/endpoints/top-headlines
NewsAPI - api key 5fbe92849d5648eabcbe072a1cf91473

## Stored XSS Attack

### Scenario
Durante la creazione di un articlo si può manomettere il body della richiesta con un tool tipo burpsuite in modalità proxy in modo da evitare l'auto escape eseguito dall'editor stesso e far arrivare alla funzionalità di creazione articolo uno script malevelo nel testo.
Questo script verra memorizzato ed eseguito quando un utente visualizza l'articolo infettato.
Supponiamo che ci sia una misconfiguration a livello di CORS (config/cors.php) che quindi permetta richieste da domini esterni, utile quando frontend e backend sono separati ma se non opportunamente configurato risulta essere un grave problema.

### Mitigazione
Creare un meccanismo che filtri il testo prima di salvarlo e per essere sicuri anche in fase di visualizzazione dell'articolo.

