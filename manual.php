<?php
// Ayuda › Manual de usuario: paso a paso de las funciones (contenido en includes/manual.php)
require __DIR__ . '/includes/sesion.php';

$manual = require __DIR__ . '/includes/manual.php';

// **negritas** y `tecla`, sobre texto ya escapado
function manualTexto(string $t): string
{
    $t = e($t);
    $t = preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', $t);
    return preg_replace('/`(.+?)`/u', '<kbd>$1</kbd>', $t);
}

// Imágenes del tema: el esquema de includes/manual.php y, si existe, la captura real img/manual/<id>.png|jpg|webp
function manualImagenes(array $t): array
{
    $imgs = [];
    foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
        if (is_file(__DIR__ . '/img/manual/' . $t['id'] . '.' . $ext)) {
            $imgs[] = ['img/manual/' . $t['id'] . '.' . $ext, 'Captura de pantalla de ACRINEO.'];
            break;
        }
    }
    if (!empty($t['imagen']) && is_file(__DIR__ . '/' . $t['imagen'][0])) $imgs[] = $t['imagen'];
    return $imgs;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manual de usuario · AcriGlass</title>
    <link rel="icon" href="<?= e(imagenSistema('favicon', sistemaConfig())) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@700;800&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= recurso('css/manual.css') ?>">
</head>
<body>

<header class="cabecera">
    <h1><span class="m-acri">ACRI</span> <span class="m-glass">GLASS</span> <span class="h-texto">Manual de usuario</span></h1>
    <p>Paso a paso de cómo se hace cada cosa. Busca por lo que quieres hacer o elige un tema del índice.</p>
    <input type="search" id="buscar" placeholder="¿Qué quieres hacer? (ej. quitar IVA, compartir, imprimir)" aria-label="Buscar en el manual">
</header>

<div class="cuerpo">
    <nav class="indice" aria-label="Índice">
        <?php foreach ($manual as $cap): ?>
            <div class="i-cap"><?= e($cap['capitulo']) ?></div>
            <?php foreach ($cap['temas'] as $t): ?>
                <a href="#<?= e($t['id']) ?>" data-tema="<?= e($t['id']) ?>"><?= e($t['titulo']) ?></a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <main class="temas">
        <?php $n = 0; foreach ($manual as $cap): ?>
            <h2 class="capitulo"><?= e($cap['capitulo']) ?></h2>
            <?php foreach ($cap['temas'] as $t): $n++; ?>
                <article class="tema" id="<?= e($t['id']) ?>">
                    <h3><span class="num"><?= $n ?></span> <?= e($t['titulo']) ?></h3>
                    <?php if (!empty($t['para'])): ?><p class="para"><b>Para qué:</b> <?= manualTexto($t['para']) ?></p><?php endif; ?>
                    <?php foreach (manualImagenes($t) as [$src, $pie]): ?>
                        <figure class="figura">
                            <a href="<?= recurso($src) ?>" target="_blank" rel="noopener" title="Ver en grande"><img src="<?= recurso($src) ?>" alt="<?= e($t['titulo']) ?>" loading="lazy"></a>
                            <figcaption><?= manualTexto($pie) ?></figcaption>
                        </figure>
                    <?php endforeach; ?>
                    <ol class="pasos">
                        <?php foreach ($t['pasos'] as $p): ?><li><?= manualTexto($p) ?></li><?php endforeach; ?>
                    </ol>
                    <?php if (!empty($t['notas'])): ?>
                        <div class="notas"><div class="n-tit">⚠ Cuidados</div>
                            <ul><?php foreach ($t['notas'] as $x): ?><li><?= manualTexto($x) ?></li><?php endforeach; ?></ul></div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <p class="sin" id="sinResultados" hidden>No hay temas con ese texto.</p>
    </main>
</div>

<script>
(function () {
    var q = document.getElementById('buscar');
    var norm = function (s) { return String(s).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase(); };
    q.addEventListener('input', function () {
        var t = norm(q.value.trim()), hay = 0;
        document.querySelectorAll('.tema').forEach(function (a) {
            var ver = !t || norm(a.textContent).indexOf(t) >= 0;
            a.hidden = !ver;
            document.querySelector('.indice [data-tema="' + a.id + '"]').hidden = !ver;
            if (ver) hay++;
        });
        document.querySelectorAll('.capitulo').forEach(function (h) {
            var s = h.nextElementSibling, alguno = false;
            while (s && s.classList.contains('tema')) { if (!s.hidden) alguno = true; s = s.nextElementSibling; }
            h.hidden = !alguno;
        });
        document.getElementById('sinResultados').hidden = hay > 0;
    });
    function marcar() {
        document.querySelectorAll('.tema.resalta').forEach(function (a) { a.classList.remove('resalta'); });
        var a = location.hash && document.getElementById(location.hash.slice(1));
        if (a) a.classList.add('resalta');
    }
    window.addEventListener('hashchange', marcar);
    marcar();
})();
</script>
</body>
</html>
