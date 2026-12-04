<?php
// ACRINEO › Presupuestos: «Catálogo de presupuestos» y la ventana «Detalle del presupuesto».
// ?id=N abre directo ese presupuesto (enlace de COMPARTIR).
require __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/bd.php';
require __DIR__ . '/includes/acrineo/permisos.php';
acrineoExigir('presupuestos.ver');
require __DIR__ . '/includes/acrineo/presupuestos.php';
require __DIR__ . '/includes/acrineo/vistas/campos.php';

$aviso = '';
try {
    if (!acrineoDisponible()) $aviso = 'ACRINEO todavía no está instalado en la base de datos: falta aplicar la migración 024_acrineo_presupuestos.sql (php herramientas/migrar.php --aplicar).';
} catch (Throwable $e) {
    error_log('ACRINEO presupuestos: ' . $e->getMessage());
    $aviso = 'No hay conexión con la base de datos. Intenta de nuevo en un momento.';
}
$puede = acrineoPermisosCliente();

$cfgCliente = [
    'permisos' => $puede,
    'esquema'  => acrineoEsquemaCliente(),
    'abrir'    => max(0, (int) ($_GET['id'] ?? 0)),
    'importar' => ($_GET['importar'] ?? '') === 'neodata',
    'docMaxMb' => ACRINEO_DOC_MAX / 1024 / 1024,
    'docExt'   => array_keys(ACRINEO_DOC_EXTENSIONES),
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="acri-token" content="<?= e($_SESSION['csrf']) ?>">
    <title>ACRINEO · Presupuestos</title>
    <link rel="icon" href="<?= e(imagenSistema('favicon')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@700;800&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= recurso('css/acrineo.css') ?>">
    <script src="<?= recurso('js/tema.js') ?>"></script>
</head>
<body>
<div class="an-app">
    <header class="an-cabecera">
        <div class="an-marca">
            <span class="an-marca-icono"><?= anIcono('calc') ?></span>
            <div><b>ACRINEO</b><small>Sistema de presupuestos y control de costos</small></div>
        </div>
        <nav class="an-modulos" aria-label="Módulos de ACRINEO">
            <a href="acrineo-presupuestos.php" class="activo" aria-current="page">Presupuestos</a>
        </nav>
    </header>

    <main class="an-ventana">
        <div class="an-titulo-barra"><h1>Catálogo de presupuestos</h1></div>
        <?php if ($aviso !== ''): ?>
        <div class="an-aviso" role="alert"><?= e($aviso) ?></div>
        <?php else: ?>
        <div class="an-barra">
            <label class="an-buscar">
                <?= anIcono('buscar') ?>
                <input type="search" id="anBuscar" placeholder="Filtrar por organización, propietario, presupuesto, descripción, ciudad…" aria-label="Buscar presupuestos">
            </label>
            <select id="anCiudad" class="an-select" aria-label="Filtrar por ciudad"><option value="">Ciudad: todas</option></select>
            <select id="anEstatus" class="an-select" aria-label="Filtrar por estatus">
                <option value="">Estatus: todos</option>
                <?php foreach (ACRINEO_ESTATUS as $k => $t): ?><option value="<?= e($k) ?>"><?= e($t) ?></option><?php endforeach; ?>
            </select>
            <span class="an-flex"></span>
            <?php if ($puede['presupuestos.crear']): ?>
            <button type="button" class="an-btn an-primario" id="anNuevo"><?= anIcono('nuevo') ?>Nuevo</button>
            <button type="button" class="an-btn" id="anImportarNeodata" title="Trae tus obras de Neodata PU Win+ desde sus archivos de intercambio"><?= anIcono('subir') ?>Importar de Neodata</button>
            <?php endif; ?>
            <button type="button" class="an-btn" id="anOpcGeneralesBoton" title="Opciones generales (F11): tipos y unidades por omisión, logotipo y código consecutivo"><?= anIcono('config') ?>Opciones generales</button>
            <button type="button" class="an-btn" id="anConfiguracionBoton" title="Configuración (Shift+H): tema y acoplador de insumos">Configuración</button>
            <button type="button" class="an-btn" id="anBusquedaGeneralBoton" title="Busca un concepto o insumo en todos los presupuestos (F8)"><?= anIcono('buscar') ?>Búsqueda general</button>
            <?php if ($puede['presupuestos.compartir']): ?>
            <button type="button" class="an-btn" id="anCompartir" disabled title="Selecciona un presupuesto"><?= anIcono('compartir') ?>Compartir</button>
            <?php endif; ?>
            <?php if ($puede['presupuestos.respaldar']): ?>
            <button type="button" class="an-btn" id="anRespaldar" disabled title="Selecciona uno o varios presupuestos"><?= anIcono('respaldar') ?>Respaldar</button>
            <?php endif; ?>
            <div class="an-menu-cont">
                <button type="button" class="an-btn an-icono" id="anMas" aria-haspopup="menu" aria-expanded="false" title="Más opciones"><?= anIcono('mas') ?></button>
                <div class="an-menu" id="anMenuMas" role="menu" hidden>
                    <button type="button" role="menuitem" data-menu="abrir"><?= anIcono('editar') ?>Abrir detalle</button>
                    <button type="button" role="menuitem" data-menu="historial"><?= anIcono('historial') ?>Ver historial</button>
                    <?php if ($puede['presupuestos.crear'] || $puede['presupuestos.editar']): ?>
                    <button type="button" role="menuitem" data-menu="restaurar" title="Sube un archivo de «Respaldar» y restaura sus presupuestos"><?= anIcono('subir') ?>Restaurar respaldo…</button>
                    <?php endif; ?>
                    <?php if ($puede['presupuestos.eliminar']): ?>
                    <button type="button" role="menuitem" data-menu="eliminar"><?= anIcono('borrar') ?>Eliminar seleccionados</button>
                    <?php endif; ?>
                    <div class="an-sep"></div>
                    <button type="button" role="menuitem" data-menu="limpiar"><?= anIcono('limpiar') ?>Quitar filtros</button>
                    <button type="button" role="menuitem" data-menu="refrescar"><?= anIcono('refrescar') ?>Refrescar</button>
                </div>
            </div>
        </div>
        <div class="an-chips-barra"><div class="an-chips" id="anChips" aria-label="Agrupación y filtros activos"></div>
            <span class="an-rejilla-btns" data-rejilla="presupuestos" data-tabla="anTabla">
                <button type="button" class="an-btn an-mini an-btn-cuenta" data-cols title="Columnas ocultas" aria-label="Columnas ocultas" aria-haspopup="true"><?= anIcono('ojo_no') ?><span>0</span></button>
                <button type="button" class="an-btn an-mini an-btn-cuenta" data-fijas title="Columnas fijas" aria-label="Columnas fijas" aria-haspopup="true"><?= anIcono('fijar') ?><span>0</span></button>
                <span class="an-menu-cont"><button type="button" class="an-btn an-primario an-icono an-redondo" data-menu title="Más opciones de la cuadrícula" aria-label="Más opciones de la cuadrícula" aria-haspopup="true" aria-expanded="false"><?= anIcono('mas') ?></button><div class="an-menu an-menu-izq" role="menu" hidden></div></span>
            </span></div>
        <div class="an-tabla-cont" id="anTablaCont">
            <table class="an-tabla" id="anTabla" aria-label="Catálogo de presupuestos">
                <thead><tr id="anEncabezado"></tr></thead>
                <tbody id="anFilas"><tr class="an-vacio"><td colspan="20">Cargando…</td></tr></tbody>
            </table>
        </div>
        <footer class="an-pie">
            <span id="anConteo"></span>
            <span id="anSeleccion"></span>
            <span class="an-flex"></span>
            <label>Por página
                <select id="anPorPagina"><?php foreach ([25, 50, 100, 200] as $n): ?><option<?= $n === 50 ? ' selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select>
            </label>
            <nav class="an-paginas" id="anPaginas" aria-label="Páginas"></nav>
        </footer>
        <?php endif; ?>
    </main>
</div>
<div class="an-toasts" id="anToasts" aria-live="polite"></div>

<?php if ($aviso === ''): ?>
<?php require __DIR__ . '/includes/acrineo/vistas/detalle.php'; ?>
<?php require __DIR__ . '/includes/acrineo/vistas/dialogos.php'; ?>
<?php if ($puede['presupuestos.crear']) require __DIR__ . '/includes/acrineo/vistas/neodata.php'; ?>
<?php if ($puede['presupuestos.crear'] || $puede['presupuestos.editar']) require __DIR__ . '/includes/acrineo/vistas/restaurar.php'; ?>
<script>
    window.ACRINEO = <?= json_encode($cfgCliente, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PRESERVE_ZERO_FRACTION) ?>;
</script>
<script src="<?= recurso('js/xlsx-simple.js') ?>"></script>
<script src="<?= recurso('js/acrineo/api.js') ?>"></script>
<script src="<?= recurso('js/acrineo/ui.js') ?>"></script>
<script src="<?= recurso('js/acrineo/buscador.js') ?>"></script>
<script src="<?= recurso('js/acrineo/documentos.js') ?>"></script>
<script src="<?= recurso('js/acrineo/detalle-presupuesto.js') ?>"></script>
<script src="<?= recurso('js/acrineo/catalogo-presupuestos.js') ?>"></script>
<script src="<?= recurso('js/acrineo/rejilla.js') ?>"></script>
<script src="<?= recurso('js/acrineo/busqueda-general.js') ?>"></script>
<script src="<?= recurso('js/acrineo/teclas.js') ?>"></script>
<script src="<?= recurso('js/acrineo/idioma.js') ?>"></script>
<script src="<?= recurso('js/acrineo/opciones-generales.js') ?>"></script>
<script src="<?= recurso('js/acrineo/compartir.js') ?>"></script>
<?php if ($puede['presupuestos.crear']): ?><script src="<?= recurso('js/acrineo/importar-neodata.js') ?>"></script><?php endif; ?>
<?php if ($puede['presupuestos.crear'] || $puede['presupuestos.editar']): ?><script src="<?= recurso('js/acrineo/restaurar-respaldo.js') ?>"></script><?php endif; ?>
<?php endif; ?>
</body>
</html>
