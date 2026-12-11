<?php
declare(strict_types=1);

/* ------------------------------------------------------------------ */
/* Configuració i sessió                                               */
/* ------------------------------------------------------------------ */

function app_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/config.php';
        $local = __DIR__ . '/config.local.php';
        if (is_file($local)) {
            $cfg = array_replace($cfg, require $local);
        }
    }
    return $cfg;
}

function app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Strict',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_name('ytdl');
    session_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
}

function is_authenticated(): bool
{
    return app_config()['password'] === '' || !empty($_SESSION['auth']);
}

function try_login(string $password): bool
{
    $expected = (string) app_config()['password'];
    if ($expected !== '' && hash_equals($expected, $password)) {
        session_regenerate_id(true);
        $_SESSION['auth'] = true;
        return true;
    }
    return false;
}

function check_csrf(): void
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        json_error('Sessió caducada. Torna a carregar la pàgina.', 403);
    }
}

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/* ------------------------------------------------------------------ */
/* Respostes JSON                                                      */
/* ------------------------------------------------------------------ */

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $msg, int $status = 400): never
{
    json_out(['ok' => false, 'error' => $msg], $status);
}

/* ------------------------------------------------------------------ */
/* Validació                                                           */
/* ------------------------------------------------------------------ */

function validate_url(string $url): string
{
    $url = trim($url);
    if ($url === '' || strlen($url) > 500) {
        json_error('Enganxa un enllaç de YouTube.');
    }
    if (!preg_match('~^https?://~i', $url)) {
        $url = 'https://' . $url;
    }
    $parts = parse_url($url);
    $host  = strtolower($parts['host'] ?? '');
    if (!in_array($parts['scheme'] ?? '', ['http', 'https'], true)
        || !in_array($host, app_config()['allowed_hosts'], true)) {
        json_error('Només s\'accepten enllaços de YouTube.');
    }
    return $url;
}

function valid_job_id(string $id): bool
{
    return (bool) preg_match('/^[a-f0-9]{16}$/', $id);
}

/* ------------------------------------------------------------------ */
/* Formats disponibles                                                 */
/* ------------------------------------------------------------------ */

function presets(): array
{
    return [
        'best' => ['label' => 'Màxima qualitat', 'kind' => 'video', 'height' => null],
        '2160' => ['label' => '4K',    'kind' => 'video', 'height' => 2160],
        '1440' => ['label' => '1440p', 'kind' => 'video', 'height' => 1440],
        '1080' => ['label' => '1080p', 'kind' => 'video', 'height' => 1080],
        '720'  => ['label' => '720p',  'kind' => 'video', 'height' => 720],
        '480'  => ['label' => '480p',  'kind' => 'video', 'height' => 480],
        '360'  => ['label' => '360p',  'kind' => 'video', 'height' => 360],
        'mp3'  => ['label' => 'MP3',   'kind' => 'audio', 'height' => null],
        'm4a'  => ['label' => 'M4A',   'kind' => 'audio', 'height' => null],
    ];
}

function preset_args(string $key): array
{
    $p = presets()[$key] ?? null;
    if ($p === null) {
        json_error('Format no vàlid.');
    }
    if ($key === 'mp3') {
        return ['-f', 'ba/b', '-x', '--audio-format', 'mp3', '--audio-quality', '0', '--embed-metadata'];
    }
    if ($key === 'm4a') {
        return ['-f', 'ba[ext=m4a]/ba/b', '-x', '--audio-format', 'm4a', '--embed-metadata'];
    }
    // Vídeo: el millor vídeo + àudio fins a l'alçada demanada, preferint MP4.
    $sort = $p['height'] ? 'res:' . $p['height'] . ',ext:mp4:m4a' : 'res,ext:mp4:m4a';
    return ['-f', 'bv*+ba/b', '-S', $sort, '--merge-output-format', 'mp4', '--remux-video', 'mp4'];
}

/* ------------------------------------------------------------------ */
/* Sistema operatiu i processos (Linux, macOS i Windows/XAMPP)         */
/* ------------------------------------------------------------------ */

function is_windows(): bool
{
    return PHP_OS_FAMILY === 'Windows';
}

function null_device(): string
{
    return is_windows() ? 'NUL' : '/dev/null';
}

/** Talla un text sense trencar caràcters UTF-8 (no depèn de mbstring). */
function str_cut(string $s, int $max): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($s, 0, $max);
    }
    return preg_match('/^.{0,' . $max . '}/su', $s, $m) ? $m[0] : substr($s, 0, $max);
}

/** Busca un executable a la carpeta bin/ del projecte (així a Windows no cal tocar el PATH). */
function local_bin(string $name): ?string
{
    foreach ([$name . '.exe', $name] as $file) {
        $path = __DIR__ . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . $file;
        if (is_file($path)) {
            return $path;
        }
    }
    return null;
}

function ytdlp_path(): string
{
    $cfg = (string) app_config()['ytdlp_path'];
    return $cfg !== '' ? $cfg : (local_bin('yt-dlp') ?? 'yt-dlp');
}

function ffmpeg_path(): string
{
    $cfg = (string) app_config()['ffmpeg_path'];
    return $cfg !== '' ? $cfg : (local_bin('ffmpeg') ?? '');
}

/**
 * Ruta del PHP de línia d'ordres, que executa worker.php.
 * Amb XAMPP, PHP_BINARY apunta a httpd.exe, així que el busquem al costat del php.ini.
 */
function php_cli_path(): string
{
    $cfg = (string) (app_config()['php_path'] ?? '');
    if ($cfg !== '') {
        return $cfg;
    }
    $exe = is_windows() ? 'php.exe' : 'php';
    $candidates = [];
    if (PHP_BINARY !== '' && preg_match('/^php[\d.]*(\.exe)?$/i', basename(PHP_BINARY))) {
        $candidates[] = PHP_BINARY;
    }
    if ($ini = php_ini_loaded_file()) {
        $candidates[] = dirname($ini) . DIRECTORY_SEPARATOR . $exe;
    }
    $candidates[] = PHP_BINDIR . DIRECTORY_SEPARATOR . $exe;
    foreach ($candidates as $c) {
        if (is_file($c)) {
            return $c;
        }
    }
    return 'php';
}

/** Variables d'entorn per a yt-dlp: forcem UTF-8 (a Windows, si no, els accents fallen). */
function child_env(): array
{
    $env = getenv();
    $env['PYTHONUTF8'] = '1';
    $env['PYTHONIOENCODING'] = 'utf-8';
    return $env;
}

function pid_alive(int $pid): bool
{
    if ($pid <= 0) {
        return false;
    }
    if (is_windows()) {
        $out = (string) shell_exec('tasklist /FI "PID eq ' . $pid . '" /FO CSV /NH 2>NUL');
        return str_contains($out, '"' . $pid . '"');
    }
    if (function_exists('posix_kill')) {
        return posix_kill($pid, 0);
    }
    return is_dir("/proc/$pid");
}

/** Mata un procés i els seus fills. $group: el pid és el líder d'un grup (setsid). */
function kill_tree(int $pid, bool $group = false): void
{
    if ($pid <= 0) {
        return;
    }
    if (is_windows()) {
        exec('taskkill /F /T /PID ' . $pid . ' >NUL 2>&1');
        return;
    }
    if (function_exists('posix_kill')) {
        posix_kill($group ? -$pid : $pid, 15);
    } else {
        exec('kill -TERM ' . ($group ? '-- -' . $pid : $pid) . ' 2>/dev/null');
    }
}

function has_setsid(): bool
{
    return !is_windows() && trim((string) shell_exec('command -v setsid 2>/dev/null')) !== '';
}

/* ------------------------------------------------------------------ */
/* yt-dlp                                                              */
/* ------------------------------------------------------------------ */

function base_ytdlp_args(): array
{
    $cfg  = app_config();
    $args = [ytdlp_path(), '--no-playlist', '--color', 'never'];
    if (($ff = ffmpeg_path()) !== '') {
        array_push($args, '--ffmpeg-location', $ff);
    }
    return array_merge($args, $cfg['extra_args']);
}

/**
 * Executa una ordre sense passar per la shell i amb límit de temps.
 * La sortida va a fitxers temporals (a Windows no es pot fer stream_select sobre pipes).
 * @return array{0:int,1:string,2:string} [codi, stdout, stderr]
 */
function run_cmd(array $args, int $timeout = 90): array
{
    $outFile = tempnam(tmp_dir(), 'run');
    $errFile = tempnam(tmp_dir(), 'run');
    $proc = @proc_open(
        $args,
        [0 => ['file', null_device(), 'r'], 1 => ['file', $outFile, 'w'], 2 => ['file', $errFile, 'w']],
        $pipes,
        null,
        child_env(),
        ['bypass_shell' => true]
    );
    if (!is_resource($proc)) {
        @unlink($outFile);
        @unlink($errFile);
        json_error('No s\'ha pogut executar yt-dlp. ' . (is_windows()
            ? 'Executa windows\\preparar.bat per instal·lar-lo.'
            : 'Revisa \'ytdlp_path\' a la configuració.'), 500);
    }

    $deadline = microtime(true) + $timeout;
    while (true) {
        $st = proc_get_status($proc);
        if (!$st['running']) {
            $code = (int) $st['exitcode'];
            break;
        }
        if (microtime(true) > $deadline) {
            kill_tree((int) $st['pid']);
            $code = 124;
            break;
        }
        usleep(100000);
    }
    proc_close($proc);

    $out = (string) @file_get_contents($outFile);
    $err = (string) @file_get_contents($errFile);
    @unlink($outFile);
    @unlink($errFile);
    if ($code === 124) {
        $err .= "\nERROR: Temps d'espera esgotat.";
    }
    return [$code, $out, $err];
}

/** Treu el missatge d'error rellevant de la sortida de yt-dlp. */
function ytdlp_error(string $text): string
{
    $msg = '';
    foreach (preg_split('/\R/', $text) as $line) {
        if (str_contains($line, 'ERROR:')) {
            $msg = trim(substr($line, strpos($line, 'ERROR:') + 6));
        }
    }
    $msg = preg_replace('/\e\[[0-9;]*m/', '', $msg);
    if ($msg === '') {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $text))));
        $msg   = end($lines) ?: 'Error desconegut.';
    }
    if (stripos($msg, 'Sign in to confirm') !== false) {
        $msg .= ' (Consell: configura unes cookies a extra_args. Mira el README.)';
    }
    return str_cut($msg, 400);
}

/* ------------------------------------------------------------------ */
/* Treballs (descàrregues en segon pla)                               */
/* ------------------------------------------------------------------ */

function tmp_dir(): string
{
    $dir = app_config()['tmp_dir'];
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        json_error('La carpeta temporal no es pot crear.', 500);
    }
    return rtrim($dir, '/\\');
}

function job_dir(string $id): string
{
    return tmp_dir() . '/' . $id;
}

function read_job(string $id): ?array
{
    $f = job_dir($id) . '/job.json';
    if (!is_file($f)) {
        return null;
    }
    $data = json_decode((string) file_get_contents($f), true);
    return is_array($data) ? $data : null;
}

/** Pid que ha deixat escrit worker.php ('worker' o 'child' = yt-dlp). */
function job_pid(string $id, string $which): int
{
    $f = job_dir($id) . "/$which.pid";
    return is_file($f) ? (int) file_get_contents($f) : 0;
}

function job_finished(string $id): bool
{
    clearstatcache();
    return is_file(job_dir($id) . '/exit');
}

/** El worker continua viu (o s'està engegant)? */
function job_alive(string $id, array $job): bool
{
    $pid = job_pid($id, 'worker');
    if ($pid === 0) {
        return time() - (int) ($job['created'] ?? 0) < 20;
    }
    return pid_alive($pid);
}

function job_is_running(string $id, array $job): bool
{
    return !job_finished($id) && job_alive($id, $job);
}

function kill_job(string $id, array $job): void
{
    if (job_finished($id)) {
        return; // ja ha acabat: el pid podria ser d'un altre procés
    }
    $worker = job_pid($id, 'worker');
    $child  = job_pid($id, 'child');
    if (is_windows()) {
        kill_tree($worker ?: $child); // taskkill /T s'emporta yt-dlp i ffmpeg
    } elseif (!empty($job['pgroup']) && $worker) {
        kill_tree($worker, true);
    } else {
        if ($child && pid_alive($child)) {
            kill_tree($child);
        }
        if ($worker && pid_alive($worker)) {
            kill_tree($worker);
        }
    }
}

function rrmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $f) {
        $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    }
    @rmdir($dir);
}

/** A Windows els fitxers poden quedar bloquejats uns instants després de matar el procés. */
function rrmdir_retry(string $dir, int $tries = 10): void
{
    for ($i = 0; $i < $tries && is_dir($dir); $i++) {
        rrmdir($dir);
        clearstatcache();
        if (is_dir($dir)) {
            usleep(200000);
        }
    }
}

/** Esborra treballs caducats. */
function cleanup_jobs(): void
{
    $ttl = (int) app_config()['job_ttl'];
    foreach (glob(tmp_dir() . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
        $id = basename($dir);
        if (!valid_job_id($id)) {
            continue;
        }
        $job = read_job($id);
        $created = $job['created'] ?? @filemtime($dir);
        if (time() - (int) $created > $ttl) {
            if ($job) {
                kill_job($id, $job);
            }
            rrmdir($dir);
        }
    }
}

function running_jobs_count(): int
{
    $n = 0;
    foreach (glob(tmp_dir() . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
        $id = basename($dir);
        if (valid_job_id($id) && ($job = read_job($id)) && job_is_running($id, $job)) {
            $n++;
        }
    }
    return $n;
}

function start_job(string $url, string $preset, string $title): string
{
    $cfg = app_config();
    $id  = bin2hex(random_bytes(8));
    $dir = job_dir($id);
    if (!mkdir($dir . '/out', 0775, true)) {
        json_error('No es pot escriure a la carpeta temporal.', 500);
    }

    $args = base_ytdlp_args();
    array_push(
        $args,
        '--newline',
        '--no-mtime',
        '--windows-filenames',
        '--progress-template', 'download:[P]%(progress._percent_str)s|%(progress._speed_str)s|%(progress._eta_str)s',
        '-o', $dir . '/out/%(title).150B.%(ext)s'
    );
    if ((int) $cfg['max_duration'] > 0) {
        array_push($args, '--match-filters', 'duration <=? ' . (int) $cfg['max_duration']);
    }
    if ($cfg['max_filesize'] !== '') {
        array_push($args, '--max-filesize', $cfg['max_filesize']);
    }
    $args = array_merge($args, preset_args($preset), ['--', $url]);

    $setsid = has_setsid();
    file_put_contents($dir . '/job.json', json_encode([
        'url'     => $url,
        'preset'  => $preset,
        'title'   => $title,
        'created' => time(),
        'pgroup'  => $setsid,
        'args'    => $args,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    // worker.php s'executa en segon pla amb el PHP de línia d'ordres i
    // controla yt-dlp; així la petició web acaba de seguida.
    $cmd = escapeshellarg(php_cli_path()) . ' ' . escapeshellarg(__DIR__ . DIRECTORY_SEPARATOR . 'worker.php') . ' ' . $id;
    if (is_windows()) {
        $h = popen('start "" /B ' . $cmd . ' >NUL 2>&1', 'r');
        if ($h !== false) {
            pclose($h);
        }
    } else {
        // setsid crea un grup de processos propi, així podem cancel·lar-ho tot.
        exec(($setsid ? 'setsid ' : '') . $cmd . ' > /dev/null 2>&1 < /dev/null &');
    }

    return $id;
}

/** Nom del fitxer d'una ruta, segur amb UTF-8 a Windows (basename() depèn del locale). */
function file_basename(string $path): string
{
    return (string) preg_replace('~^.*[/\\\\]~s', '', $path);
}

/** Retorna el fitxer final d'un treball (el més gran, ignorant temporals). */
function job_output_file(string $id): ?string
{
    $best = null;
    $size = -1;
    foreach (glob(job_dir($id) . '/out/*') ?: [] as $f) {
        if (!is_file($f) || preg_match('/\.(part|ytdl|temp)$|\.part-Frag\d+/i', $f)) {
            continue;
        }
        $s = filesize($f);
        if ($s > $size) {
            $best = $f;
            $size = $s;
        }
    }
    return $best;
}

function job_status(string $id, array $job): array
{
    $dir = job_dir($id);
    $log = is_file($dir . '/log') ? (string) file_get_contents($dir . '/log') : '';
    $lines = preg_split('/\R/', $log);

    $percent = 0.0;
    $speed = $eta = '';
    $part = 0;
    $stage = 'starting';
    foreach ($lines as $line) {
        if (str_starts_with($line, '[download] Destination:')) {
            $part++;
            $stage = 'downloading';
        } elseif (str_starts_with($line, '[P]')) {
            [$p, $s, $e] = array_pad(explode('|', substr($line, 3)), 3, '');
            $percent = (float) str_replace('%', '', trim($p));
            $speed   = trim($s);
            $eta     = trim($e);
            $stage   = 'downloading';
        } elseif (preg_match('/^\[(Merger|ExtractAudio|VideoRemuxer|VideoConvertor|FixupM3u8|FixupM4a|Metadata)\]/', $line)) {
            $stage = 'processing';
        }
    }

    $res = [
        'ok'      => true,
        'stage'   => $stage,
        'percent' => $percent,
        'speed'   => $speed === 'Unknown B/s' || $speed === 'NA' ? '' : $speed,
        'eta'     => $eta === 'Unknown' || $eta === 'NA' ? '' : $eta,
        'part'    => max($part, 1),
    ];

    // Primer mirem si el procés és viu i després si hi ha codi de sortida:
    // així no confonem "acaba d'acabar" amb "ha mort sense acabar".
    $exitFile = $dir . '/exit';
    $alive    = job_alive($id, $job);
    clearstatcache();
    if (is_file($exitFile)) {
        $code = (int) trim((string) file_get_contents($exitFile));
        $file = job_output_file($id);
        if ($code === 0 && $file !== null) {
            $res['stage']    = 'done';
            $res['percent']  = 100;
            $res['filename'] = file_basename($file);
            $res['size']     = filesize($file);
        } elseif ($code === 0 && str_contains($log, 'does not pass filter')) {
            $res['stage'] = 'error';
            $res['error'] = 'El vídeo supera la durada màxima permesa.';
        } elseif ($code === 0 && str_contains($log, 'File is larger than max-filesize')) {
            $res['stage'] = 'error';
            $res['error'] = 'El fitxer supera la mida màxima permesa.';
        } else {
            $res['stage'] = 'error';
            $res['error'] = ytdlp_error($log);
        }
    } elseif (!$alive) {
        $res['stage'] = 'error';
        $res['error'] = 'El procés s\'ha aturat inesperadament.';
    }
    return $res;
}
