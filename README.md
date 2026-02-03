

# Obiettivo Challenge 1:Assenza di Rate Limiting su Rotta Pubblica  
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


## Obiettivo della challenge 2:Operazioni critiche in get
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

## Obiettivo della challenge 2:Logs mancanti per operazioni critiche





