<?php
declare(strict_types=1);

require __DIR__ . '/lib.php';

app_session();

$loginError = false;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['password'])) {
    if (hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? '')) && try_login((string) $_POST['password'])) {
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
        exit;
    }
    $loginError = true;
    usleep(500000); // frena els intents de força bruta
}
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}
$authed = is_authenticated();
$csrf   = $_SESSION['csrf'];
session_write_close();

header("Content-Security-Policy: default-src 'self'; img-src 'self' https://i.ytimg.com https://*.ytimg.com https://*.ggpht.com data:; style-src 'self'; script-src 'self'; frame-ancestors 'none'");
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= h($csrf) ?>">
    <meta name="robots" content="noindex, nofollow">
    <title>Descarregador de YouTube</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>⬇️</text></svg>">
</head>
<body>
<main class="wrap">
    <header class="top">
        <h1><span class="logo" aria-hidden="true">▶</span> Descarregador de YouTube</h1>
        <?php if ($authed && app_config()['password'] !== ''): ?>
            <a class="logout" href="?logout=1">Tancar sessió</a>
        <?php endif; ?>
    </header>

<?php if (!$authed): ?>
    <form class="card login" method="post">
        <label for="password">Contrasenya</label>
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <div class="row">
            <input id="password" name="password" type="password" autocomplete="current-password" required autofocus>
            <button type="submit" class="btn primary">Entrar</button>
        </div>
        <?php if ($loginError): ?><p class="error">Contrasenya incorrecta.</p><?php endif; ?>
    </form>
<?php else: ?>
    <form id="search" class="card search" autocomplete="off">
        <label for="url">Enllaç del vídeo</label>
        <div class="row">
            <input id="url" name="url" type="url" inputmode="url" placeholder="https://www.youtube.com/watch?v=…" required autofocus>
            <button type="button" id="paste" class="btn ghost" title="Enganxar del porta-retalls">Enganxar</button>
            <button type="submit" id="analyze" class="btn primary">Analitzar</button>
        </div>
        <p id="search-error" class="error" hidden></p>
    </form>

    <section id="video" class="card video" hidden>
        <div class="thumb"><img id="v-thumb" alt=""><span id="v-duration" class="badge"></span></div>
        <div class="meta">
            <h2 id="v-title"></h2>
            <p id="v-uploader" class="muted"></p>

            <div id="formats">
                <h3>Vídeo (MP4)</h3>
                <div id="f-video" class="chips"></div>
                <h3>Només àudio</h3>
                <div id="f-audio" class="chips"></div>
            </div>

            <div id="progress" hidden>
                <div class="bar"><div id="p-fill"></div></div>
                <div class="p-info">
                    <span id="p-text">Preparant…</span>
                    <button type="button" id="cancel" class="btn link">Cancel·lar</button>
                </div>
            </div>

            <div id="done" hidden>
                <p class="ok">✔ <span id="d-name"></span> <span id="d-size" class="muted"></span></p>
                <div class="row">
                    <a id="d-link" class="btn primary" href="#">Descarregar de nou</a>
                    <button type="button" id="again" class="btn ghost">Un altre format</button>
                </div>
            </div>

            <p id="job-error" class="error" hidden></p>
        </div>
    </section>
<?php endif; ?>

    <footer class="foot">
        Fes-la servir només amb vídeos propis, amb llicència lliure o amb permís de l'autor.
        Respecta els drets d'autor i les condicions de YouTube.
    </footer>
</main>
<?php if ($authed): ?>
<script src="assets/app.js" defer></script>
<?php endif; ?>
</body>
</html>
