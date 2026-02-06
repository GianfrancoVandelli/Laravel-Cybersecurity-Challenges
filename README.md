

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

## Obiettivo della challenge 3:Logs mancanti per operazioni critiche
Il sistema non registra nessuna informazione riguardo:

accessi (login/logout);
creazione o modifica di contenuti;
cambi di ruolo.

Questo viola i principi di:

Accountability → ogni azione deve essere attribuibile a un utente;
Non-repudiation → un utente non può negare di aver compiuto un’azione.

## 2 Attacco:
Durante i tentativi di DoS o altre azioni malevole:

non esiste alcuna traccia nel sistema;
non è possibile identificare l’utente responsabile;
non è possibile ricostruire la sequenza degli eventi.

## 3 Mitigazione – Implementazione dei Log
Laravel ha già un sistema di logging integrato: Log::info().
Per garantire accountability, sono stati implementati log per:

login;
logout;
registrazione;
creazione articoli;
modifica articoli;
eliminazione articoli;
assegnazione ruoli.
## 1 Log su LOGIN
Listener creato:
php artisan make:listener LogUserLogin
Codice inserito in app/Listeners/LogUserLogin.php:

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Log;

public function handle(Login $event)
{
    Log::info('User logged in', [
        'user_id' => $event->user->id,
        'email' => $event->user->email,
        'time' => now()
    ]);
}
## 2Log su LOGOUT
Listener creato e codice inserito:

use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Log;

public function handle(Logout $event)
{
    Log::info('User logged out', [
        'user_id' => $event->user->id ?? null,
        'time' => now()
    ]);
}
## 3 Log su REGISTRAZIONE
Listener creato e codice inserito:

use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Log;

public function handle(Registered $event)
{
    Log::notice('New user registered', [
        'user_id' => $event->user->id,
        'email' => $event->user->email,
        'time' => now()
    ]);
}

## 4 Log su creazione / modifica / eliminazione articoli
I log sono stati inseriti direttamente nell ArticleController.

## Creazione articolo — metodo store()
Log::info('Article created', [
    'user_id' => Auth::id(),
    'article_id' => $article->id,
    'title' => $article->title,
    'time' => now()
]);

## Modifica articolo — metodo update()
Log::info('Article updated', [
    'user_id' => Auth::id(),
    'article_id' => $article->id,
    'time' => now()
]);

## Eliminazione articolo — metodo destroy()
Log::warning('Article deleted', [
    'user_id' => Auth::id(),
    'article_id' => $article->id,
    'time' => now()
]);

## 5 Log su assegnazione ruoli
Nel tuo AdminController:
Log::notice('Role assigned', [
    'admin_id' => Auth::id(),
    'target_user' => $user->id,
    'role' => 'admin',
    'time' => now()
]);
STESSA COSA PER WRITER REVISOR.

## Conclusione
L’applicazione ora registra tutte le operazioni critiche, garantendo:

tracciabilità completa
accountability
non-repudiation
possibilità di analizzare attacchi e anomalie
maggiore sicurezza complessiva
Mitigazione completata con successo.

## Obiettivo CHALLENGE 4 : Manomissione input (SSRF Attack)
## 1 Attacco
Un utente writer (non admin) modifica manualmente una delle opzioni della select:
<option selected value="http://internal.finance:8001/user-data.php">
    NewsAPI - IT
</option>
Cosa succede:
1-Livewire invia la richiesta al server usando l’URL modificato;

2-Il server, tramite HttpService.php, effettua una chiamata HTTP verso:
http://internal.finance:8001/user-data.php;

3-Questo endpoint interno restituisce dati sensibili (es. dati finanziari degli utenti);

4-L’utente writer, non autorizzato, ottiene informazioni riservate.

## 2 Mitigazione
La mitigazione è stata implementata in due punti fondamentali:
1-Miglioramento della validazione in Livewire
## esempi:
$allowedSources = [
    'newsapi_it',
    'newsapi_en',
];

if (!in_array($this->source, $allowedSources)) {
    throw new \Exception("Fonte non autorizzata");
}

2-Hardening del servizio HTTP
## Esempio di controllo ruolo:
if (!Auth::user()->is_admin && str_contains($url, 'internal.finance')) {
    throw new \Exception("Accesso negato: dominio interno non autorizzato");
}
## Esempio di whitelist URL:
$allowedDomains = [
    'https://newsapi.org',
];

if (!Str::startsWith($url, $allowedDomains)) {
    throw new \Exception("URL non autorizzato");
}

3-Rimozione della select vulnerabile
## esempio:
<option value="newsapi_it">NewsAPI - IT</option>


## Obiettivo CHALLENGE 5 — Validazione contenuto articolo non presente o non corretta (Stored XSS)

## 1 Attacco
Passaggi dell’attacco
L’utente writer apre la pagina di creazione articolo.
TinyMCE impedisce l’inserimento diretto di script, ma…
L’attaccante apre BurpSuite e intercetta la richiesta POST verso /articles/store.
Modifica il campo body inserendo un payload XSS:
<script>alert('hacked')</script>
Invia la richiesta modificata.
L’articolo viene salvato con lo script malevolo.
Quando un utente visualizza l’articolo → alert XSS eseguito.
Screenshot BurpSuite pagina intercettata:
(screenshots/challenge5/Burpsuiite.png)

## 2 Mitigazione:
## 1: Sanitizzazione del contenuto PRIMA del salvataggio (server‑side)
Laravel non filtra automaticamente HTML pericoloso.
La soluzione corretta è usare un filtro server‑side come HTMLPurifier.
INSTALLAZIONE:
codice : composer require mews/purifier

PUBBLICAZIONE CONFIGURAZIONE:
codice: php artisan vendor:publish --provider="Mews\Purifier\PurifierServiceProvider"

Nell'ArticleController nel metodo store() e update() inserire codice:

use Mews\Purifier\Facades\Purifier;

$cleanBody = Purifier::clean($request->body);

$article = Article::create([
    'title' => $request->title,
    'subtitle' => $request->subtitle,
    'body' => $cleanBody,
    ...
]);

Questo rimuove:
script;
attributi come onerror;
payload XSS noti.

## 2: Sanitizzazione anche in fase di visualizzazione
Per sicurezza, anche la view deve essere protetta.
Nel file: resources/views/articles/show.blade.php, sostituire : {!! $article->body !!} in {!! Purifier::clean($article->body) !!}, questo garantisce che anche se un payload sfuggisse al salvataggio,non verrà mai eseguito nel browser dell’utente.

## 3 Validazione migliorata del campo body
Nel controller:

$request->validate([
    'body' => ['required', 'string', 'min:10']
]);

E aggiungere un controllo manuale (difesa extra):

if (stripos($request->body, '<script') !== false) {
    return back()->with('alert', 'Contenuto non consentito');
}.

## CHALLENGE 6 — Uso non corretto della proprietà fillable nei modelli (Mass Assignment Attack):
## 1 Attacco :
il Mass Assignment Attack:
1)L’utente apre la pagina di modifica profilo.
2)Il form permette di modificare solo:
nome;
email;
password.
3)L’attaccante apre “Ispeziona elemento” e aggiunge un campo nascosto:
<input type="hidden" name="is_admin" value="1">
4)Invia il form.
5)Se il modello User non ha fillable configurato correttamente, Laravel accetta il campo aggiuntivo.
6)L’utente diventa admin senza autorizzazione.

## 2 Mitigazione :
La mitigazione consiste nel configurare correttamente il modello User.
## Esempio vulnerabile:
protected $fillable = [''];
## Esempio corretto (mitigazione)
Nel modello:
app/Models/User.php inserire:
protected $fillable = [
    'name',
    'email',
    'password',
];
Questo impedisce a Laravel di accettare campi non previsti.

















