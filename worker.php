<?php
/**
 * Procés en segon pla que executa yt-dlp per a una descàrrega.
 * El llança lib.php (start_job) amb el PHP de línia d'ordres; no s'obre des del web.
 *
 * Escriu a la carpeta del treball:
 *   worker.pid  pid d'aquest procés
 *   child.pid   pid de yt-dlp
 *   log         sortida de yt-dlp (progrés i errors)
 *   exit        codi de sortida quan acaba
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/lib.php';

$id  = (string) ($argv[1] ?? '');
$job = valid_job_id($id) ? read_job($id) : null;
if ($job === null || empty($job['args']) || !is_array($job['args'])) {
    exit(1); // el treball s'ha cancel·lat abans d'arrencar
}

$dir = job_dir($id);
file_put_contents($dir . '/worker.pid', (string) getmypid());

$code = 1;
$log  = fopen($dir . '/log', 'ab');
$proc = @proc_open(
    $job['args'],
    [0 => ['file', null_device(), 'r'], 1 => $log, 2 => $log],
    $pipes,
    null,
    child_env(),
    ['bypass_shell' => true]
);

if (is_resource($proc)) {
    $st = proc_get_status($proc);
    @file_put_contents($dir . '/child.pid', (string) $st['pid']);
    $code = $st['running'] ? proc_close($proc) : (int) $st['exitcode'];
    if (!$st['running']) {
        proc_close($proc);
    }
    if ($code === 127 && filesize($dir . '/log') === 0) {
        fwrite($log, "ERROR: No s'ha trobat yt-dlp. Revisa 'ytdlp_path' a la configuració.\n");
    }
} else {
    fwrite($log, 'ERROR: No s\'ha pogut executar yt-dlp. '
        . (is_windows() ? "Executa windows\\preparar.bat per instal·lar-lo.\n" : "Revisa 'ytdlp_path' a la configuració.\n"));
}

fclose($log);
@file_put_contents($dir . '/exit', (string) $code);
