<?php
/**
 * Configuració del descarregador.
 *
 * No editis aquest fitxer al servidor: crea un `config.local.php` que retorni
 * només les claus que vols canviar (està al .gitignore). Exemple:
 *
 *   <?php return ['password' => 'una-contrasenya-llarga', 'ytdlp_path' => '/usr/local/bin/yt-dlp'];
 */
return [
    // Ruta a l'executable de yt-dlp. Buit = automàtic: primer bin/yt-dlp(.exe)
    // dins d'aquesta carpeta (és on el posa windows\preparar.bat) i si no, el PATH.
    'ytdlp_path' => '',

    // Ruta a ffmpeg (binari o carpeta). Buit = automàtic: bin/ffmpeg(.exe) o el PATH.
    // Cal per unir vídeo+àudio i per convertir a MP3.
    'ffmpeg_path' => '',

    // Ruta al PHP de línia d'ordres (php.exe), que fa córrer les descàrregues
    // en segon pla. Buit = automàtic (amb XAMPP troba C:\xampp\php\php.exe).
    'php_path' => '',

    // Carpeta temporal on es guarden les descàrregues. Ha de ser escrivible
    // pel servidor web i NO accessible des del navegador (hi ha un .htaccess).
    'tmp_dir' => __DIR__ . '/tmp',

    // Segons que es guarda un fitxer descarregat abans d'esborrar-lo.
    'job_ttl' => 3600,

    // Nombre màxim de descàrregues simultànies al servidor.
    'max_concurrent_jobs' => 3,

    // Durada màxima del vídeo en segons (0 = sense límit).
    'max_duration' => 0,

    // Mida màxima del fitxer, en format de yt-dlp (p. ex. '2G', '500M'). Buit = sense límit.
    'max_filesize' => '',

    // Contrasenya d'accés. MOLT recomanable si l'eina és en un servidor públic.
    // Buit = sense contrasenya.
    'password' => '',

    // Dominis acceptats.
    'allowed_hosts' => [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
        'music.youtube.com',
        'youtu.be',
        'www.youtube-nocookie.com',
    ],

    // Arguments extra per a yt-dlp, p. ex. ['--cookies', '/ruta/cookies.txt']
    // si YouTube demana verificar que no ets un bot.
    'extra_args' => [],
];
