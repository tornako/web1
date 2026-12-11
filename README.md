# Descarregador de YouTube

Eina web senzilla (PHP + JavaScript, sense dependències ni compilació) per
descarregar vídeos de YouTube en MP4 o només l'àudio en MP3/M4A. Per sota fa
servir [yt-dlp](https://github.com/yt-dlp/yt-dlp) i `ffmpeg`.

> ⚖️ **Ús responsable.** Fes-la servir només amb vídeos teus, amb llicència
> lliure (p. ex. Creative Commons) o amb permís de l'autor. Descarregar
> contingut amb drets d'autor sense permís pot vulnerar la llei i les
> condicions de YouTube.

## Funcionalitats

- Enganxes l'enllaç, veus la miniatura, el títol, el canal i la durada.
- Tries format: màxima qualitat, 4K, 1440p, 1080p, 720p, 480p, 360p (MP4)
  o només àudio (MP3 / M4A). Les resolucions que el vídeo no té surten desactivades.
- Barra de progrés amb velocitat i temps restant, i botó per cancel·lar.
- La descàrrega es fa en segon pla al servidor; quan acaba, el navegador
  baixa el fitxer automàticament (amb el títol com a nom).
- Contrasenya opcional, límit de descàrregues simultànies, durada i mida màximes.
- Els fitxers s'esborren sols passada una hora (configurable).
- Disseny responsive amb mode clar/fosc automàtic.

## Requisits

- PHP **8.1** o superior, amb les funcions `proc_open` i `shell_exec` habilitades
  (en molts allotjaments compartits estan desactivades: cal un VPS o un hosting que les permeti).
- [`yt-dlp`](https://github.com/yt-dlp/yt-dlp#installation) actualitzat.
- `ffmpeg` (per unir vídeo i àudio i per convertir a MP3).
- Linux / macOS (fa servir `sh` per llançar les descàrregues en segon pla).

### Instal·lar yt-dlp i ffmpeg (Debian/Ubuntu)

```bash
sudo apt install ffmpeg
```

```bash
sudo curl -L https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp -o /usr/local/bin/yt-dlp
```

```bash
sudo chmod a+rx /usr/local/bin/yt-dlp
```

**Important:** YouTube canvia sovint i les versions velles de yt-dlp deixen de
funcionar. Actualitza-lo de tant en tant (o amb un cron):

```bash
sudo yt-dlp -U
```

## Posada en marxa

### En local (per provar)

```bash
php -S localhost:8000
```

i obre <http://localhost:8000>.

### En un servidor (Apache)

1. Puja els fitxers a una carpeta del web.
2. Assegura't que la carpeta `tmp/` és escrivible per l'usuari del servidor web:
   ```bash
   chown www-data:www-data tmp && chmod 775 tmp
   ```
3. Crea un `config.local.php` amb, com a mínim, una contrasenya:
   ```php
   <?php
   return [
       'password'   => 'posa-aqui-una-contrasenya-llarga',
       'ytdlp_path' => '/usr/local/bin/yt-dlp',
   ];
   ```

Els `.htaccess` inclosos ja bloquegen l'accés a `config*.php`, `lib.php` i `tmp/`.

### Nginx

Afegeix-ho al bloc `server` per protegir els fitxers interns:

```nginx
location ~ ^/(tmp|\.git)/ { deny all; }
location ~ ^/(config(\.local)?|lib)\.php$ { deny all; }
```

Si les descàrregues són grans, puja `fastcgi_read_timeout` i, a PHP,
`max_execution_time` no afecta l'enviament (es desactiva per a aquesta petició).

## Configuració

Totes les opcions són a [`config.php`](config.php). No l'editis directament:
posa els canvis a `config.local.php` (que no es puja al repositori).

| Opció | Per defecte | Què fa |
|---|---|---|
| `ytdlp_path` | `yt-dlp` | Ruta a l'executable |
| `ffmpeg_path` | *(PATH)* | Ruta a ffmpeg |
| `tmp_dir` | `./tmp` | On es guarden les descàrregues |
| `job_ttl` | `3600` | Segons abans d'esborrar un fitxer |
| `max_concurrent_jobs` | `3` | Descàrregues simultànies màximes |
| `max_duration` | `0` | Durada màxima en segons (0 = sense límit) |
| `max_filesize` | *(cap)* | Mida màxima, p. ex. `'2G'` |
| `password` | *(cap)* | Contrasenya d'accés |
| `allowed_hosts` | dominis de YouTube | Dominis acceptats |
| `extra_args` | `[]` | Arguments extra per a yt-dlp |

### "Sign in to confirm you're not a bot"

Des d'alguns servidors (sobretot centres de dades) YouTube demana iniciar
sessió. La solució habitual és exportar les cookies del teu navegador en
format Netscape (p. ex. amb l'extensió *Get cookies.txt LOCALLY*), pujar el
fitxer fora de la carpeta pública i afegir:

```php
'extra_args' => ['--cookies', '/ruta/privada/cookies.txt'],
```

## Estructura

```
index.php        Interfície (i formulari d'accés si hi ha contrasenya)
api.php          API JSON: info, start, status, cancel, file
lib.php          Funcions: validació, yt-dlp, gestió de descàrregues
config.php       Configuració per defecte
assets/app.js    Lògica del navegador
assets/style.css Estils
tmp/             Descàrregues temporals (no accessible des del web)
```

## Seguretat

- Només s'accepten URL de YouTube i els arguments es passen escapats
  (amb `--` abans de l'URL), així no es pot injectar cap opció ni ordre.
- Protecció CSRF a totes les peticions POST i cookie de sessió `SameSite=Strict`.
- Cada sessió només pot veure i baixar les seves pròpies descàrregues.
- Capçaleres CSP, `nosniff` i `noindex`.
- Si la poses en un servidor públic, **activa la contrasenya**: si no,
  qualsevol podria fer servir el teu servidor i el teu ample de banda.
