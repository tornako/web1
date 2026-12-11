<?php
declare(strict_types=1);

require __DIR__ . '/lib.php';

app_session();

if (!is_authenticated()) {
    json_error('Cal iniciar sessió.', 401);
}

$action = (string) ($_GET['action'] ?? '');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
    check_csrf();
}

$myJobs = $_SESSION['jobs'] ?? [];
// Alliberem la sessió perquè les peticions llargues no bloquegin les altres.
if ($action !== 'start' && $action !== 'cancel') {
    session_write_close();
}

cleanup_jobs();

/** Comprova que el treball existeix i és d'aquesta sessió. */
function own_job(string $id, array $myJobs): array
{
    if (!valid_job_id($id) || !in_array($id, $myJobs, true) || !($job = read_job($id))) {
        json_error('Aquesta descàrrega ja no existeix.', 404);
    }
    return $job;
}

switch ($action) {

    /* ---- Analitza l'enllaç i retorna les dades del vídeo ---- */
    case 'info':
        if ($method !== 'POST') {
            json_error('Mètode no permès.', 405);
        }
        $url = validate_url((string) ($_POST['url'] ?? ''));
        [$code, $out, $err] = run_cmd(array_merge(base_ytdlp_args(), ['-J', '--no-warnings', '--', $url]));
        $info = $code === 0 ? json_decode($out, true) : null;
        if (!is_array($info)) {
            json_error(ytdlp_error($err ?: $out));
        }

        $maxDur = (int) app_config()['max_duration'];
        if ($maxDur > 0 && (int) ($info['duration'] ?? 0) > $maxDur) {
            json_error('El vídeo supera la durada màxima permesa (' . gmdate('H:i:s', $maxDur) . ').');
        }
        if (!empty($info['is_live'])) {
            json_error('No es poden descarregar emissions en directe.');
        }

        // Fem servir el costat curt perquè els vídeos verticals (Shorts) també quadrin.
        $maxHeight = 0;
        foreach ($info['formats'] ?? [] as $f) {
            if (($f['vcodec'] ?? 'none') !== 'none' && !empty($f['height'])) {
                $maxHeight = max($maxHeight, (int) min($f['height'], $f['width'] ?? $f['height']));
            }
        }

        // Una resolució és disponible si el vídeo arriba a aquella alçada
        // (amb marge: un vídeo de 1072p compta com a 1080p).
        $options = [];
        foreach (presets() as $key => $p) {
            $available = $p['height'] === null || $p['height'] <= $maxHeight + 40;
            $options[] = ['key' => $key, 'label' => $p['label'], 'kind' => $p['kind'], 'available' => $available];
        }

        json_out([
            'ok'        => true,
            'url'       => $info['webpage_url'] ?? $url,
            'title'     => (string) ($info['title'] ?? 'Sense títol'),
            'uploader'  => (string) ($info['uploader'] ?? $info['channel'] ?? ''),
            'duration'  => (int) ($info['duration'] ?? 0),
            'thumbnail' => (string) ($info['thumbnail'] ?? ''),
            'maxHeight' => $maxHeight,
            'options'   => $options,
        ]);

    /* ---- Comença una descàrrega en segon pla ---- */
    case 'start':
        if ($method !== 'POST') {
            json_error('Mètode no permès.', 405);
        }
        $url    = validate_url((string) ($_POST['url'] ?? ''));
        $preset = (string) ($_POST['preset'] ?? '');
        $title  = mb_substr((string) ($_POST['title'] ?? ''), 0, 200);
        if (!isset(presets()[$preset])) {
            json_error('Format no vàlid.');
        }
        if (running_jobs_count() >= (int) app_config()['max_concurrent_jobs']) {
            json_error('El servidor està ocupat amb altres descàrregues. Torna-ho a provar d\'aquí a una estona.', 429);
        }
        $id = start_job($url, $preset, $title);
        $_SESSION['jobs'] = array_slice(array_merge($myJobs, [$id]), -50);
        session_write_close();
        json_out(['ok' => true, 'id' => $id]);

    /* ---- Estat d'una descàrrega ---- */
    case 'status':
        $id  = (string) ($_GET['id'] ?? '');
        $job = own_job($id, $myJobs);
        json_out(job_status($id, $job));

    /* ---- Cancel·la una descàrrega ---- */
    case 'cancel':
        if ($method !== 'POST') {
            json_error('Mètode no permès.', 405);
        }
        $id  = (string) ($_POST['id'] ?? '');
        $job = own_job($id, $myJobs);
        kill_job($job);
        $_SESSION['jobs'] = array_values(array_diff($myJobs, [$id]));
        session_write_close();
        usleep(300000);
        rrmdir(job_dir($id));
        json_out(['ok' => true]);

    /* ---- Envia el fitxer al navegador ---- */
    case 'file':
        $id   = (string) ($_GET['id'] ?? '');
        own_job($id, $myJobs);
        $file = is_file(job_dir($id) . '/exit') ? job_output_file($id) : null;
        if ($file === null) {
            http_response_code(404);
            exit('Fitxer no disponible.');
        }

        $name     = basename($file);
        $fallback = preg_replace('/[^A-Za-z0-9._ -]+/', '_', $name);
        $types    = ['mp4' => 'video/mp4', 'webm' => 'video/webm', 'mkv' => 'video/x-matroska', 'mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4'];
        $ext      = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        @set_time_limit(0);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
        header('Content-Length: ' . filesize($file));
        header("Content-Disposition: attachment; filename=\"{$fallback}\"; filename*=UTF-8''" . rawurlencode($name));
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        $fh = fopen($file, 'rb');
        while (!feof($fh) && !connection_aborted()) {
            echo fread($fh, 1024 * 1024);
            flush();
        }
        fclose($fh);
        exit;

    default:
        json_error('Acció desconeguda.', 404);
}
