<?php
// ACRINEO › reporte impreso de un presupuesto (?id=N&tipo=presupuesto|analisis|explosion|insumos|resumen_insumos|basicos|
// costos_horarios[&marcados=1,2][&concepto=N (explosión de un concepto)][&imprimir=1|&excel=1|&word=1|&pptx=1]). «Diseñar» (barra de arriba) cambia el título, la
// letra, la orientación, el encabezado y las columnas que salen; se recuerda por reporte en el navegador.
// &formato=cotizacion[&partida=N] = el presupuesto con el formato de cotización (includes/acrineo/reporte-cotizacion.php).
// Hoja carta con la Hoja Membretada del sistema; «Imprimir» la manda a la impresora o a PDF y «Excel» la baja como .xlsx.
require __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/bd.php';
require __DIR__ . '/includes/acrineo/permisos.php';
acrineoExigir('presupuestos.ver');
require __DIR__ . '/includes/acrineo/reportes.php';
require __DIR__ . '/includes/acrineo/compartir.php';
require __DIR__ . '/includes/membrete.php';

$id = max(0, (int) ($_GET['id'] ?? 0));
$tipo = (string) ($_GET['tipo'] ?? 'presupuesto');
$marcados = array_values(array_filter(array_map('intval', explode(',', (string) ($_GET['marcados'] ?? ''))), fn($x) => $x > 0));
$r = null;
$aviso = '';
try {
    acrineoExigirAcceso($id, (string) $usuarioSesion, 'lectura');
    $calculo = ($_GET['calculo'] ?? '') === '1' ? ['alcance' => (string) ($_GET['explosion'] ?? 'todo'), 'moneda' => (int) ($_GET['moneda'] ?? 1)] : null;
    $r = acrineoReporte(acrineoHojaContexto($id), $tipo, $marcados, max(0, (int) ($_GET['concepto'] ?? 0)), $calculo);
} catch (AcrineoError $e) {
    $aviso = $e->getMessage();
} catch (Throwable $e) {
    error_log('ACRINEO reporte: ' . $e->getMessage());
    $aviso = 'No hay conexión con la base de datos. Intenta de nuevo en un momento.';
}
$m = membreteImpresion();
// Condiciones comerciales de la Hoja Membretada, un renglón por viñeta (*texto* = negritas)
$lineasCond = array_values(array_filter(array_map(fn($l) => trim(preg_replace('/^\s*[•\-]\s*/u', '', $l)), preg_split('/\r?\n/', (string) $m['cc_condiciones']))));
// Con una sola partida, el presupuesto sale como el formato PRESUPUESTO DE OBRA: solo los conceptos, sin el renglón ni el total de la partida
if ($r && $tipo === 'presupuesto') $r['sin_partidas'] = count($r['partidas']) === 1;
$din = fn($v) => $v === null ? '' : '$' . number_format((float) $v, 2);
$cant = fn($v, $d = 4) => $v === null ? '' : number_format((float) $v, $d);
$pct = fn($v) => rtrim(rtrim(number_format((float) $v, 4), '0'), '.') . ' %';
$fecha = fn($f) => preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $f, $x) ? "$x[3]/$x[2]/$x[1]" : '';
$enc = $r['encabezado'] ?? [];
// Formato de cotización (Exportar PDF de los conceptos de una partida): otra plantilla con el mismo reporte
if ($r && $tipo === 'presupuesto' && ($_GET['formato'] ?? '') === 'cotizacion') {
    require __DIR__ . '/includes/acrineo/reporte-cotizacion.php';
    exit;
}
$titulo = $r ? $r['titulo'] . ' · ' . $enc['codigo'] : 'Reporte';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> · ACRINEO</title>
    <link rel="icon" href="<?= e(imagenSistema('favicon')) ?>">
    <link rel="stylesheet" href="<?= recurso('css/acrineo-reporte.css') ?>">
</head>
<body>
<div class="rp-barra" role="toolbar" aria-label="Acciones del reporte">
    <b><?= e($titulo) ?></b>
    <span class="rp-flex"></span>
    <?php if ($r): ?>
    <button type="button" id="rpDisenar" aria-expanded="false" aria-controls="rpDisenador">Diseñar ▾</button>
    <button type="button" id="rpImprimir" class="rp-primario">Imprimir / PDF</button>
    <button type="button" id="rpExcel">Excel</button>
    <button type="button" id="rpWord">Word</button>
    <button type="button" id="rpPptx">PowerPoint</button>
    <button type="button" id="rpHtml" title="Guardar como página HTML (se abre en cualquier navegador)">HTML</button>
    <?php endif; ?>
    <button type="button" onclick="window.close()">Cerrar</button>
</div>
<?php if ($r): ?>
<form class="rp-disenador" id="rpDisenador" hidden>
    <label>Título <input type="text" id="rpDTitulo" maxlength="120"></label>
    <label>Letra <select id="rpDLetra"><option value="9">Chica</option><option value="10" selected>Normal</option><option value="11.5">Grande</option></select></label>
    <label>Hoja <select id="rpDHoja"><option value="vertical">Vertical</option><option value="horizontal">Horizontal</option></select></label>
    <label class="rp-check"><input type="checkbox" id="rpDEncabezado" checked> Encabezado de la empresa</label>
    <label class="rp-check"><input type="checkbox" id="rpDDatos" checked> Datos del presupuesto</label>
    <?php if (isset($r['tabla'])): ?>
    <fieldset><legend>Columnas</legend><span id="rpDColumnas"></span></fieldset>
    <?php endif; ?>
    <button type="button" id="rpDRestablecer">Restablecer</button>
</form>
<?php endif; ?>
<?php if (!$r): ?>
<p class="rp-aviso"><?= e($aviso) ?></p>
<?php else: ?>
<main class="rp" style="--rp-color:<?= e($m['cc_color'] ?: '#000000') ?>">
    <table class="rp-hoja">
        <thead><tr><td>
            <header class="rp-enc">
                <div class="rp-enc-izq">
                    <?php if ($m['cc_empresa']): ?><div class="rp-empresa"><?= e($m['cc_empresa']) ?></div><?php endif; ?>
                    <?php if ($m['cc_subtitulo']): ?><div class="rp-sub"><?= e($m['cc_subtitulo']) ?></div><?php endif; ?>
                    <table class="rp-mini">
                        <tr><td>Fecha:</td><td><?= e($fecha($enc['fecha'])) ?></td></tr>
                        <tr><td>Cotización:</td><td><?= e($enc['codigo']) ?></td></tr>
                    </table>
                </div>
                <div class="rp-logo"><?php if ($m['logo']): ?><img src="<?= e($m['logo']) ?>" alt=""><?php endif; ?></div>
            </header>
            <table class="rp-datos">
                <tr><th>Empresa:</th><td><?= e($enc['cliente']) ?></td><th>Obra:</th><td><?= e($enc['nombre']) ?></td></tr>
                <tr><th>En atención a:</th><td><?= e($enc['contacto']) ?></td><th>Lugar:</th><td><?= e($tipo === 'presupuesto' ? $enc['ciudad'] : $enc['lugar']) ?></td></tr>
            </table>
            <h1 class="rp-titulo"><?= e($tipo === 'presupuesto' ? ($m['cc_titulo'] ?: 'PRESUPUESTO DE OBRA') : mb_strtoupper($r['titulo'])) ?><?= $r['marcados'] ? ' <small>(' . $r['marcados'] . ' concepto(s) marcados)</small>' : '' ?></h1>
            <?php if (!empty($r['subtitulo'])): ?><p class="rp-concepto-x"><?= e($r['subtitulo']) ?></p><?php endif; ?>
            <?php if (!empty($r['concepto'])): ?><p class="rp-concepto-x"><b><?= e($r['concepto']['codigo']) ?></b> <?= e($r['concepto']['descripcion']) ?><?= $r['moneda'] ? ' <small>· ' . e($r['moneda']) . '</small>' : '' ?></p><?php endif; ?>
        </td></tr></thead>
        <tbody><tr><td>
<?php if ($tipo === 'presupuesto'): ?>
            <table class="rp-tabla rp-presupuesto">
                <colgroup><col style="width:12%"><col style="width:46%"><col style="width:7%"><col style="width:10%"><col style="width:12%"><col style="width:13%"></colgroup>
                <thead><tr class="rp-cols"><th>Código</th><th>Concepto</th><th>Unidad</th><th>Cantidad</th><th>P. Unitario</th><th>Importe</th></tr></thead>
                <tbody>
                <?php foreach ($r['partidas'] as $p): ?>
                    <?php if ($r['sin_partidas']): foreach ($p['conceptos'] as $c): ?>
                    <tr class="rp-concepto"><td><?= e($c['codigo']) ?></td><td class="rp-texto"><?= nl2br(e($c['descripcion'])) ?></td><td><?= e($c['unidad']) ?></td>
                        <td class="num"><?= $cant($c['cantidad']) ?></td><td class="num"><?= $din($c['precio']) ?></td><td class="num"><?= $din($c['importe']) ?></td></tr>
                    <?php endforeach; continue; endif; ?>
                    <tr class="rp-partida rp-nivel-<?= min(3, $p['nivel']) ?>"><td><?= e($p['codigo']) ?></td><td colspan="4" style="padding-left:<?= 4 + $p['nivel'] * 12 ?>px"><?= e($p['descripcion']) ?></td><td class="num"><?= $din($p['importe']) ?></td></tr>
                    <?php foreach ($p['conceptos'] as $c): ?>
                    <tr class="rp-concepto"><td><?= e($c['codigo']) ?></td><td class="rp-texto"><?= nl2br(e($c['descripcion'])) ?></td><td><?= e($c['unidad']) ?></td>
                        <td class="num"><?= $cant($c['cantidad']) ?></td><td class="num"><?= $din($c['precio']) ?></td><td class="num"><?= $din($c['importe']) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if ($p['conceptos']): ?><tr class="rp-subtotal"><td></td><td colspan="4">Total <?= e($p['codigo']) ?> · <?= e($p['descripcion']) ?></td><td class="num"><?= $din($p['importe']) ?></td></tr><?php endif; ?>
                <?php endforeach; ?>
                <?php if (!$r['partidas']): ?><tr><td colspan="6" class="rp-vacio">Sin conceptos</td></tr><?php endif; ?>
                </tbody>
            </table>
            <table class="rp-totales">
                <tr><td>TOTAL DEL PRESUPUESTO MOSTRADO SIN IVA:</td><td class="num"><?= $din($r['subtotal']) ?></td></tr>
                <tr><td>IVA <?= number_format($r['iva_pct'], 2) ?>%</td><td class="num"><?= $din($r['iva']) ?></td></tr>
                <tr><td>TOTAL DEL PRESUPUESTO MOSTRADO:</td><td class="num"><?= $din($r['total']) ?></td></tr>
                <tr><td colspan="2" class="rp-letra">(* <?= e(trim($r['letra'], '()')) ?> *)</td></tr>
            </table>
            <?php
            $lineas = $lineasCond;
            if ($lineas): ?>
            <div class="rp-cond"><b><?= e($m['cc_condiciones_titulo'] ?: 'CONDICIONES COMERCIALES') ?></b>
                <?php foreach ($lineas as $l): ?><div>• <?= preg_replace('/\*([^*]+)\*/', '<b>$1</b>', e($l)) ?></div><?php endforeach; ?>
            </div>
            <?php endif; ?>
<?php elseif ($tipo === 'analisis'): ?>
            <?php foreach ($r['conceptos'] as $c): ?>
            <section class="rp-analisis">
                <table class="rp-tabla">
                    <colgroup><col style="width:11%"><col style="width:39%"><col style="width:7%"><col style="width:12%"><col style="width:11%"><col style="width:7%"><col style="width:13%"></colgroup>
                    <thead>
                        <tr class="rp-ap-concepto"><td colspan="7"><b>Análisis:</b> <?= e($c['codigo']) ?> <span class="rp-ap-unidad">Unidad: <?= e($c['unidad']) ?></span>
                            <div class="rp-texto"><?= nl2br(e($c['descripcion'])) ?></div></td></tr>
                        <tr class="rp-cols"><th>Código</th><th>Concepto</th><th>Unidad</th><th>Costo</th><th>Cantidad</th><th>% Desp.</th><th>Importe</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($c['grupos'] as $g): ?>
                        <tr class="rp-grupo"><td colspan="7"><?= e($g['nombre']) ?></td></tr>
                        <?php foreach ($g['filas'] as $f): ?>
                        <tr><td><?= e($f['codigo']) ?><?= $f['analisis'] ? ' <small title="Tiene su propio análisis">(M)</small>' : '' ?></td><td class="rp-texto"><?= e($f['descripcion']) ?></td><td><?= e($f['unidad']) ?></td>
                            <td class="num"><?= $f['costo'] === null ? '' : $din($f['costo']) ?></td><td class="num"><?= $cant($f['cantidad'], 6) ?></td>
                            <td class="num"><?= $f['desperdicio'] ? $cant($f['desperdicio'], 2) : '' ?></td><td class="num"><?= $din($f['importe']) ?></td></tr>
                        <?php endforeach; ?>
                        <tr class="rp-subtotal"><td></td><td colspan="5">Total <?= e(mb_strtolower($g['nombre'])) ?></td><td class="num"><?= $din($g['total']) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$c['grupos']): ?><tr><td colspan="7" class="rp-vacio">Sin matriz: el costo directo es el que se capturó en el presupuesto.</td></tr><?php endif; ?>
                    </tbody>
                </table>
                <table class="rp-resumen">
                    <tr class="rp-fuerte"><td>Costo directo</td><td></td><td class="num"><?= $din($c['costo_directo']) ?></td></tr>
                    <?php foreach ($c['sobrecosto'] as [$t, $pc, $v]): ?>
                    <tr<?= $pc === null ? ' class="rp-fuerte"' : '' ?>><td><?= e($t) ?></td><td class="num"><?= $pc === null ? '' : $pct($pc) ?></td><td class="num"><?= $din($v) ?></td></tr>
                    <?php endforeach; ?>
                    <tr class="rp-pu"><td>Precio unitario<?= $c['precio_alzado'] ? ' (precio fijo)' : '' ?></td><td></td><td class="num"><?= $din($c['precio']) ?></td></tr>
                    <tr><td colspan="3" class="rp-letra">(* <?= e(trim($c['letra'], '()')) ?> *)</td></tr>
                </table>
            </section>
            <?php endforeach; ?>
            <?php if (!$r['conceptos']): ?><p class="rp-vacio">Sin conceptos</p><?php endif; ?>
<?php elseif (isset($r['tabla'])): ?>
<?php
    $t = $r['tabla'];
    $fmt = function ($v, string $f) use ($din, $cant, $fecha) {
        if ($v === null || $v === '') return '';
        return match ($f) {
            'dinero' => $din($v), 'cantidad' => $cant($v, 4), 'entero' => number_format((float) $v),
            'pct' => number_format((float) $v, 2) . ' %', 'fecha' => $fecha($v), default => e((string) $v),
        };
    };
    $nCols = count($t['columnas']);
    $totCol = $t['total_col'] ?? ($nCols - 1);
?>
            <table class="rp-tabla rp-generica">
                <colgroup><?php foreach ($t['columnas'] as [, , $a]): ?><col style="width:<?= (float) $a ?>%"><?php endforeach; ?></colgroup>
                <thead><tr class="rp-cols"><?php foreach ($t['columnas'] as $i => [$tt]): ?><th data-col="<?= $i ?>"><?= e($tt) ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                <?php foreach ($t['grupos'] as $g): ?>
                    <?php if (($g['nombre'] ?? '') !== ''): ?><tr class="rp-grupo"><td colspan="<?= $nCols ?>"><?= e($g['nombre']) ?><?php if (!empty($g['subtitulo'])): ?> <small class="rp-subtitulo"><?= e($g['subtitulo']) ?></small><?php endif; ?></td></tr><?php endif; ?>
                    <?php foreach ($g['filas'] as $f): ?>
                    <tr<?= ($f[0] ?? '') === 'TOTAL' ? ' class="rp-fuerte"' : '' ?>><?php foreach ($t['columnas'] as $i => [, $tipoCol]): ?><td data-col="<?= $i ?>" class="<?= in_array($tipoCol, ['dinero', 'cantidad', 'entero', 'pct'], true) ? 'num' : ($tipoCol === 'largo' ? 'rp-texto' : '') ?>"><?= $fmt($f[$i] ?? null, $tipoCol) ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                    <?php if (isset($g['total'])): ?><tr class="rp-subtotal"><?php for ($i = 0; $i < $nCols; $i++): ?><td data-col="<?= $i ?>" class="<?= $i === $totCol ? 'num' : '' ?>"><?= $i === 1 ? e($g['total_texto'] ?? 'Total') : ($i === $totCol ? $din($g['total']) : '') ?></td><?php endfor; ?></tr><?php endif; ?>
                <?php endforeach; ?>
                <?php if (!$t['grupos']): ?><tr><td colspan="<?= $nCols ?>" class="rp-vacio"><?= e($t['vacio'] ?? 'Sin datos') ?></td></tr><?php endif; ?>
                </tbody>
            </table>
            <?php if (isset($t['total'])): ?><table class="rp-totales"><tr><td><?= e($t['total_texto'] ?? 'TOTAL') ?>:</td><td class="num"><?= $din($t['total']) ?></td></tr></table><?php endif; ?>
<?php else: ?>
            <table class="rp-tabla">
                <colgroup><col style="width:12%"><col style="width:42%"><col style="width:8%"><col style="width:12%"><col style="width:12%"><col style="width:14%"></colgroup>
                <thead><tr class="rp-cols"><th>Código</th><th>Descripción</th><th>Unidad</th><th>Costo</th><th>Cantidad</th><th>Importe</th></tr></thead>
                <tbody>
                <?php foreach ($r['grupos'] as $g): ?>
                    <tr class="rp-grupo"><td colspan="6"><?= e($g['nombre']) ?></td></tr>
                    <?php foreach ($g['insumos'] as $i): ?>
                    <tr><td><?= e($i['codigo']) ?></td><td class="rp-texto"><?= e($i['descripcion']) ?></td><td><?= e($i['unidad']) ?></td>
                        <td class="num"><?= $din($i['costo']) ?></td><td class="num"><?= $cant($i['cantidad']) ?></td><td class="num"><?= $din($i['importe']) ?></td></tr>
                    <?php endforeach; ?>
                    <tr class="rp-subtotal"><td></td><td colspan="4">Total <?= e(mb_strtolower($g['nombre'])) ?></td><td class="num"><?= $din($g['total']) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$r['grupos']): ?><tr><td colspan="6" class="rp-vacio">Las matrices del presupuesto todavía no tienen insumos.</td></tr><?php endif; ?>
                </tbody>
            </table>
            <table class="rp-totales"><tr><td>TOTAL DE LA EXPLOSIÓN DE INSUMOS:</td><td class="num"><?= $din($r['total']) ?></td></tr></table>
<?php endif; ?>
        </td></tr></tbody>
    </table>
    <?php if ($m['cc_pie']): ?><div class="rp-pie"><?= e($m['cc_pie']) ?></div><?php endif; ?>
</main>
<script>
    window.ACRINEO_REPORTE = <?= json_encode($r, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    // Hoja Membretada para el Excel del presupuesto (mismo formato que la impresión)
    window.ACRINEO_MEMBRETE = <?= json_encode(['empresa' => $m['cc_empresa'], 'subtitulo' => $m['cc_subtitulo'], 'titulo' => $m['cc_titulo'] ?: 'PRESUPUESTO DE OBRA',
        'condiciones_titulo' => $m['cc_condiciones_titulo'] ?: 'CONDICIONES COMERCIALES', 'condiciones' => $lineasCond, 'pie' => $m['cc_pie'],
        'color' => $m['cc_color'] ?: '#000000', 'logo' => $m['logo']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="<?= recurso('js/xlsx-simple.js') ?>"></script>
<script src="<?= recurso('js/acrineo/reporte-disenar.js') ?>"></script>
<script src="<?= recurso('js/acrineo/reporte.js') ?>"></script>
<?php endif; ?>
</body>
</html>
