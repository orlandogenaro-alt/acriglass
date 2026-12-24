<?php
// ACRINEO · Facturas y folios de Easy-Glass ligados a un presupuesto (migración 034).
// Se buscan con la misma búsqueda de «Asignar Cotización» de Obras (includes/folios-easyglass.php) y al ligarlos
// se guarda una copia de sus datos. Ventana: includes/acrineo/vistas/ligados.php · js/acrineo/hoja-ligados.js
require_once __DIR__ . '/historial.php';
require_once __DIR__ . '/documentos.php';

// Las compras de Microsip (migración 043) cuentan como «Comprado» (costo real), no como facturado.
// Las «Nota manual» (migración 044) se capturan a mano: notas de remisión de negocios que no facturan, mano de obra
// u otros gastos; también son costo real. Su categoría va en la columna estatus.
const ACRINEO_LIGADOS_ORIGENES = ['Factura Microsip', 'Pedido Microsip', 'Easy-Glass', 'Compra Microsip'];
const ACRINEO_NOTA_MANUAL = 'Nota manual';
const ACRINEO_NOTA_CATEGORIAS = ['Material', 'Mano de obra', 'Otro gasto'];
const ACRINEO_IVA = 16.0;

// Archivos de la ventana (facturas, notas escaneadas, fotos, Excel, XML del CFDI…), migración 044.
// Extensión => [tipos de contenido que acepta (lo que detecta finfo), tipo con el que se entrega]
const ACRINEO_LG_ARCH_EXT = [
    'pdf'  => [['application/pdf'], 'application/pdf'],
    'jpg'  => [['image/jpeg'], 'image/jpeg'],
    'jpeg' => [['image/jpeg'], 'image/jpeg'],
    'png'  => [['image/png'], 'image/png'],
    'webp' => [['image/webp'], 'image/webp'],
    'gif'  => [['image/gif'], 'image/gif'],
    'heic' => [['image/heic', 'image/heif', 'application/octet-stream'], 'image/heic'],
    'xlsx' => [['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'], 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
    'xls'  => [['application/vnd.ms-excel', 'application/cdfv2', 'application/x-ole-storage', 'application/octet-stream'], 'application/vnd.ms-excel'],
    'csv'  => [['text/csv', 'text/plain', 'application/csv'], 'text/csv; charset=utf-8'],
    'docx' => [['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'], 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    'doc'  => [['application/msword', 'application/cdfv2', 'application/x-ole-storage', 'application/octet-stream'], 'application/msword'],
    'xml'  => [['text/xml', 'application/xml', 'text/plain'], 'application/xml'],
    'zip'  => [['application/zip'], 'application/zip'],
];
// Se abren en el navegador; los demás se descargan
const ACRINEO_LG_ARCH_EN_LINEA = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif'];

function acrineoLigadosDisponible(): bool
{
    return bd_tiene_tabla('AW', 'acrineo_presupuesto_ligados');
}

function acrineoLigadosExigirTabla(): void
{
    if (!acrineoLigadosDisponible()) throw new AcrineoError('Falta aplicar la migración 034 (facturas y folios de Easy-Glass ligados).', 503);
}

function acrineoLigadosArchivosDisponible(): bool
{
    return bd_tiene_tabla('AW', 'acrineo_presupuesto_ligados_archivos');
}

function acrineoLigadosArchivosExigir(): void
{
    if (!acrineoLigadosArchivosDisponible()) throw new AcrineoError('Falta aplicar la migración 044 (notas a mano y archivos de Facturas y Easy-Glass).', 503);
}

// Lo ligado al presupuesto, con lo que ya tienen otros presupuestos de los mismos folios y el resumen contra el precio
function acrineoLigadosListar(int $presupuestoId): array
{
    $p = bd_fila('AW', 'select presupuesto_id, codigo, nombre, costo_directo, precio_venta from acrineo_presupuestos
                         where presupuesto_id = ? and deleted_at is null', [$presupuestoId]);
    if (!$p) throw new AcrineoError('El presupuesto no existe o fue eliminado.', 404);
    $filas = [];
    if (acrineoLigadosDisponible()) {
        $filas = bd_filas('AW',
            "select l.ligado_id as id, l.origen, l.folio, l.folio_easy, l.cliente, l.detalle, l.fecha, l.total, l.moneda, l.estatus,
                    l.created_by as ligo, l.created_at as ligado_el,
                    (select string_agg(o.codigo, ', ' order by o.codigo)
                       from acrineo_presupuesto_ligados x
                       join acrineo_presupuestos o on o.presupuesto_id = x.presupuesto_id and o.deleted_at is null
                      where x.presupuesto_id <> l.presupuesto_id and x.origen = l.origen and upper(x.folio) = upper(l.folio)) as tambien_en
               from acrineo_presupuesto_ligados l
              where l.presupuesto_id = ?
              order by case l.origen when 'Factura Microsip' then 0 when 'Pedido Microsip' then 1 when 'Compra Microsip' then 2
                                     when 'Nota manual' then 3 else 4 end, l.fecha desc nulls last, l.folio", [$presupuestoId]);
    }
    $archivos = acrineoLigadosArchivos($presupuestoId);
    $porLigado = [];
    foreach ($archivos as $a) if ($a['ligado_id']) $porLigado[$a['ligado_id']] = ($porLigado[$a['ligado_id']] ?? 0) + 1;
    $suma = fn(string $origen) => round(array_sum(array_map(fn($f) => $f['origen'] === $origen ? (float) $f['total'] : 0, $filas)), 2);
    $precio = (float) $p['precio_venta'];
    $k = bd_valor('AW', 'select iva from acrineo_presupuesto_calculo where presupuesto_id = ?', [$presupuestoId]);
    $iva = $k === null || $k === false ? ACRINEO_IVA : (float) $k;
    $conIva = round($precio * (1 + $iva / 100), 2);
    $facturado = $suma('Factura Microsip');
    // Las facturas de Microsip se ligan sin IVA: se les suma el IVA del presupuesto para compararlas con el precio con IVA
    $facturadoIva = round($facturado * (1 + $iva / 100), 2);
    return [
        'disponible' => acrineoLigadosDisponible(),
        'archivos_disponible' => acrineoLigadosArchivosDisponible(),
        'filas' => array_map(fn($f) => ['total' => (float) $f['total'], 'archivos' => $porLigado[(int) $f['id']] ?? 0] + $f, $filas),
        'archivos' => $archivos,
        'categorias' => ACRINEO_NOTA_CATEGORIAS,
        'resumen' => [
            'precio_venta' => $precio, 'iva_pct' => $iva, 'precio_con_iva' => $conIva,
            'facturado' => $facturadoIva, 'facturado_sin_iva' => $facturado, 'pedidos' => $suma('Pedido Microsip'), 'easyglass' => $suma('Easy-Glass'),
            'comprado' => $suma('Compra Microsip'), 'manual' => $suma(ACRINEO_NOTA_MANUAL), 'costo_directo' => (float) $p['costo_directo'],
            'por_facturar' => round($conIva - $facturadoIva, 2),   // con IVA
            'avance_pct' => $precio > 0 ? round($facturado / $precio * 100, 2) : 0,
        ],
    ];
}

// Liga un folio que salió en la búsqueda (se guarda su copia; si ya estaba ligado no se repite)
function acrineoLigar(int $presupuestoId, array $in, string $usuario): array
{
    acrineoLigadosExigirTabla();
    $origen = (string) ($in['origen'] ?? '');
    $folio = mb_strtoupper(trim((string) ($in['folio'] ?? '')));
    if (!in_array($origen, ACRINEO_LIGADOS_ORIGENES, true)) throw new AcrineoError('Origen del folio no válido.', 422);
    if ($folio === '' || mb_strlen($folio) > 30) throw new AcrineoError('Falta el folio.', 422);
    $fecha = substr(trim((string) ($in['fecha'] ?? '')), 0, 10);
    $texto = fn($k, $n) => ($v = trim(preg_replace('/\s+/', ' ', (string) ($in[$k] ?? '')))) === '' ? null : mb_substr($v, 0, $n);
    $existe = bd_valor('AW', 'select 1 from acrineo_presupuesto_ligados where presupuesto_id = ? and origen = ? and upper(folio) = ?', [$presupuestoId, $origen, $folio]);
    if (!$existe) {
        $easy = ($in['clave'] ?? '') !== '' && ($in['clave'] ?? '') !== ($in['folio'] ?? '') ? $texto('clave', 30) : null;
        bd_ejecutar('AW',
            'insert into acrineo_presupuesto_ligados (presupuesto_id, origen, folio, folio_easy, cliente, detalle, fecha, total, moneda, estatus, created_by)
             values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$presupuestoId, $origen, $folio, $easy, $texto('cliente', 200), $texto('detalle', 250),
             preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : null, round((float) ($in['total'] ?? 0), 2),
             $texto('moneda', 10), $texto('estatus', 30), mb_substr($usuario, 0, 50)]);
        acrineoRegistrar($presupuestoId, $usuario, 'LIGAR', [["$origen $folio", null, number_format((float) ($in['total'] ?? 0), 2)]]);
    }
    return acrineoLigadosListar($presupuestoId);
}

function acrineoDesligar(int $presupuestoId, int $ligadoId, string $usuario): array
{
    acrineoLigadosExigirTabla();
    $f = bd_fila('AW', 'select origen, folio, total from acrineo_presupuesto_ligados where ligado_id = ? and presupuesto_id = ?', [$ligadoId, $presupuestoId]);
    if (!$f) throw new AcrineoError('Ese folio ya no está ligado al presupuesto.', 404);
    bd_ejecutar('AW', 'delete from acrineo_presupuesto_ligados where ligado_id = ?', [$ligadoId]);
    acrineoRegistrar($presupuestoId, $usuario, 'DESLIGAR', [["{$f['origen']} {$f['folio']}", number_format((float) $f['total'], 2), null]]);
    return acrineoLigadosListar($presupuestoId);
}

// Búsqueda para ligar: marca lo que ya está en este presupuesto y en qué otros presupuestos está cada folio
function acrineoLigadosBuscar(int $presupuestoId, string $q): array
{
    require_once __DIR__ . '/../folios-easyglass.php';
    try {
        $filas = easyglassBuscarFolios($q, true);
    } catch (RuntimeException $e) {
        throw new AcrineoError($e->getMessage(), 502);
    }
    if (!$filas || !acrineoLigadosDisponible()) return array_map(fn($f) => $f + ['ligado' => false, 'tambien_en' => null], $filas);
    $folios = array_values(array_unique(array_map(fn($f) => mb_strtoupper($f['folio']), $filas)));
    $hay = bd_filas('AW',
        'select l.origen, upper(l.folio) as folio, l.presupuesto_id, p.codigo
           from acrineo_presupuesto_ligados l
           join acrineo_presupuestos p on p.presupuesto_id = l.presupuesto_id and p.deleted_at is null
          where upper(l.folio) in (' . implode(',', array_fill(0, count($folios), '?')) . ')', $folios);
    return array_map(function ($f) use ($hay, $presupuestoId) {
        $ligado = false;
        $otros = [];
        foreach ($hay as $h) {
            if ($h['origen'] !== $f['origen'] || $h['folio'] !== mb_strtoupper($f['folio'])) continue;
            if ((int) $h['presupuesto_id'] === $presupuestoId) $ligado = true; else $otros[] = $h['codigo'];
        }
        return $f + ['ligado' => $ligado, 'tambien_en' => $otros ? implode(', ', $otros) : null];
    }, $filas);
}

// ----- Notas capturadas a mano (origen 'Nota manual', migración 044) -----

// Lo capturado de una nota a mano, validado: [categoria, folio ('' = automático), proveedor, detalle, fecha, total]
function acrineoNotaManualDatos(array $in): array
{
    $texto = fn($k, $n) => ($v = trim(preg_replace('/\s+/', ' ', (string) ($in[$k] ?? '')))) === '' ? null : mb_substr($v, 0, $n);
    $categoria = (string) ($in['categoria'] ?? '');
    if (!in_array($categoria, ACRINEO_NOTA_CATEGORIAS, true)) throw new AcrineoError('Elige el tipo: ' . implode(', ', ACRINEO_NOTA_CATEGORIAS) . '.', 422);
    $detalle = $texto('detalle', 250);
    if ($detalle === null) throw new AcrineoError('Escribe la descripción (qué se compró o qué trabajo se pagó).', 422);
    $total = round((float) str_replace([',', '$', ' '], '', (string) ($in['total'] ?? '0')), 2);
    if ($total <= 0 || $total > 999999999) throw new AcrineoError('Escribe el total de la nota (mayor que cero).', 422);
    $fecha = substr(trim((string) ($in['fecha'] ?? '')), 0, 10);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        throw new AcrineoError('La fecha no es válida.', 422);
    }
    return ['categoria' => $categoria, 'folio' => mb_strtoupper((string) $texto('folio', 30)), 'proveedor' => $texto('proveedor', 200),
            'detalle' => $detalle, 'fecha' => $fecha, 'total' => $total];
}

// Agrega una nota de remisión, mano de obra u otro gasto escrito a mano. Sin folio se numera NOTA-1, NOTA-2…
// Regresa la lista con 'nuevo' = id del renglón (para subirle su archivo).
function acrineoLigarManual(int $presupuestoId, array $in, string $usuario): array
{
    acrineoLigadosExigirTabla();
    acrineoLigadosArchivosExigir();
    $d = acrineoNotaManualDatos($in);
    $folio = $d['folio'];
    $existe = fn($f) => bd_valor('AW', 'select 1 from acrineo_presupuesto_ligados where presupuesto_id = ? and origen = ? and upper(folio) = ?',
        [$presupuestoId, ACRINEO_NOTA_MANUAL, $f]);
    if ($folio !== '') {
        if ($existe($folio)) throw new AcrineoError("La nota $folio ya está capturada en este presupuesto.", 409);
    } else {
        $n = (int) bd_valor('AW', 'select count(*) from acrineo_presupuesto_ligados where presupuesto_id = ? and origen = ?', [$presupuestoId, ACRINEO_NOTA_MANUAL]);
        do { $folio = 'NOTA-' . ++$n; } while ($existe($folio));
    }
    $id = bd_insertar('AW', 'acrineo_presupuesto_ligados', 'ligado_id', [
        'presupuesto_id' => $presupuestoId, 'origen' => ACRINEO_NOTA_MANUAL, 'folio' => $folio,
        'cliente' => $d['proveedor'], 'detalle' => $d['detalle'], 'fecha' => $d['fecha'], 'total' => $d['total'],
        'moneda' => 'MXN', 'estatus' => $d['categoria'], 'created_by' => mb_substr($usuario, 0, 50),
    ]);
    acrineoRegistrar($presupuestoId, $usuario, 'LIGAR', [["Nota manual $folio ({$d['categoria']})", null, number_format($d['total'], 2)]]);
    return ['nuevo' => $id] + acrineoLigadosListar($presupuestoId);
}

// Corrige una nota capturada a mano (triple clic en su renglón). Sin folio se queda el que tenía.
// Regresa la lista con 'nuevo' = id del renglón (para subirle su archivo).
function acrineoEditarManual(int $presupuestoId, int $ligadoId, array $in, string $usuario): array
{
    acrineoLigadosExigirTabla();
    acrineoLigadosArchivosExigir();
    $f = bd_fila('AW', 'select folio, cliente, detalle, fecha, total, estatus from acrineo_presupuesto_ligados where ligado_id = ? and presupuesto_id = ? and origen = ?',
        [$ligadoId, $presupuestoId, ACRINEO_NOTA_MANUAL]);
    if (!$f) throw new AcrineoError('Esa nota ya no está en el presupuesto.', 404);
    $d = acrineoNotaManualDatos($in);
    $folio = $d['folio'] !== '' ? $d['folio'] : $f['folio'];
    if (mb_strtoupper($folio) !== mb_strtoupper($f['folio']) && bd_valor('AW',
            'select 1 from acrineo_presupuesto_ligados where presupuesto_id = ? and origen = ? and upper(folio) = ? and ligado_id <> ?',
            [$presupuestoId, ACRINEO_NOTA_MANUAL, $folio, $ligadoId])) {
        throw new AcrineoError("La nota $folio ya está capturada en este presupuesto.", 409);
    }
    bd_ejecutar('AW', 'update acrineo_presupuesto_ligados set folio = ?, cliente = ?, detalle = ?, fecha = ?, total = ?, estatus = ? where ligado_id = ?',
        [$folio, $d['proveedor'], $d['detalle'], $d['fecha'], $d['total'], $d['categoria'], $ligadoId]);
    $cambios = [];
    foreach ([['Folio', $f['folio'], $folio], ['Tipo', $f['estatus'], $d['categoria']], ['Proveedor', $f['cliente'], $d['proveedor']],
              ['Descripción', $f['detalle'], $d['detalle']], ['Fecha', substr((string) $f['fecha'], 0, 10), $d['fecha']],
              ['Total', number_format((float) $f['total'], 2), number_format($d['total'], 2)]] as [$campo, $antes, $despues]) {
        if ((string) $antes !== (string) $despues) $cambios[] = ["Nota manual $folio · $campo", $antes, $despues];
    }
    if ($cambios) acrineoRegistrar($presupuestoId, $usuario, 'MODIFICAR', $cambios);
    return ['nuevo' => $ligadoId] + acrineoLigadosListar($presupuestoId);
}

// ----- Archivos de la ventana (migración 044) -----

function acrineoLigadosArchivos(int $presupuestoId): array
{
    if (!acrineoLigadosArchivosDisponible()) return [];
    $filas = bd_filas('AW',
        "select a.archivo_id as id, a.ligado_id, a.nombre_original, a.tamano, a.uploaded_by,
                to_char(a.created_at at time zone ?, 'YYYY-MM-DD HH24:MI') as created_at,
                l.origen as ligado_origen, l.folio as ligado_folio
           from acrineo_presupuesto_ligados_archivos a
           left join acrineo_presupuesto_ligados l on l.ligado_id = a.ligado_id
          where a.presupuesto_id = ? order by a.created_at desc, a.archivo_id desc", [nube_zona(), $presupuestoId]);
    foreach ($filas as &$f) {
        $f['id'] = (int) $f['id'];
        $f['ligado_id'] = $f['ligado_id'] === null ? null : (int) $f['ligado_id'];
        $f['tamano'] = (int) $f['tamano'];
        $f['en_linea'] = in_array(strtolower(pathinfo($f['nombre_original'], PATHINFO_EXTENSION)), ACRINEO_LG_ARCH_EN_LINEA, true);
    }
    return $filas;
}

// Revisa un archivo recibido; regresa el mensaje de error o null si se acepta (función pura: pruebas/acrineo.php)
function acrineoLgArchivoRechazo(string $nombre, int $tamano, string $mimeDetectado): ?string
{
    $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
    if (!isset(ACRINEO_LG_ARCH_EXT[$ext])) return 'Tipo de archivo no permitido. Se aceptan: ' . implode(', ', array_keys(ACRINEO_LG_ARCH_EXT)) . '.';
    if (preg_match('/\.(php\d?|phtml|phar|html?|svg|js|exe|bat|cmd|sh|ps1|vbs)\./i', $nombre)) return 'Nombre de archivo no permitido.';
    if ($tamano <= 0) return 'El archivo está vacío.';
    if ($tamano > ACRINEO_DOC_MAX) return 'El archivo pesa más de ' . (ACRINEO_DOC_MAX / 1024 / 1024) . ' MB.';
    if (!in_array(strtolower($mimeDetectado), ACRINEO_LG_ARCH_EXT[$ext][0], true)) return "El contenido del archivo ($mimeDetectado) no corresponde a un .$ext.";
    return null;
}

// Guarda el archivo de $_FILES; $ligadoId (opcional) lo une a un renglón de lo ligado. Regresa la lista completa.
function acrineoLgArchivoSubir(int $presupuestoId, ?int $ligadoId, array $archivo, string $usuario): array
{
    acrineoLigadosArchivosExigir();
    $l = null;
    if ($ligadoId) {
        $l = bd_fila('AW', 'select origen, folio from acrineo_presupuesto_ligados where ligado_id = ? and presupuesto_id = ?', [$ligadoId, $presupuestoId]);
        if (!$l) throw new AcrineoError('Ese renglón ya no está ligado al presupuesto.', 404);
    }
    $err = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) throw new AcrineoError('El archivo es demasiado grande para el servidor.', 413);
    if ($err !== UPLOAD_ERR_OK) throw new AcrineoError("No se recibió el archivo (código $err).", 422);
    $tmp = (string) $archivo['tmp_name'];
    if (!is_uploaded_file($tmp) && !(PHP_SAPI === 'cli' && is_file($tmp))) throw new AcrineoError('Archivo no válido.', 422);

    $nombre = acrineoDocNombre((string) ($archivo['name'] ?? ''));
    $tamano = (int) filesize($tmp);
    $mime = (string) ((new finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: 'application/octet-stream');
    if ($msg = acrineoLgArchivoRechazo($nombre, $tamano, $mime)) throw new AcrineoError($msg, 422);

    $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
    $sha = hash_file('sha256', $tmp);
    $ruta = "acrineo/P$presupuestoId/ligados/" . bin2hex(random_bytes(16)) . '.dat';
    $nube = acrineoDocEnNube();
    if ($nube) {
        sb_subir(ACRINEO_DOC_BUCKET, $ruta, $tmp, ACRINEO_LG_ARCH_EXT[$ext][1]);
    } else {
        $destino = acrineoDocCarpetaLocal() . '/' . substr($ruta, strlen('acrineo/'));
        if (!is_dir(dirname($destino))) mkdir(dirname($destino), 0775, true);
        if (!(is_uploaded_file($tmp) ? move_uploaded_file($tmp, $destino) : copy($tmp, $destino))) throw new RuntimeException('No se pudo guardar el archivo.');
    }
    try {
        bd_insertar('AW', 'acrineo_presupuesto_ligados_archivos', 'archivo_id', [
            'presupuesto_id' => $presupuestoId, 'ligado_id' => $ligadoId ?: null, 'nombre_original' => $nombre,
            'ruta_archivo' => $ruta, 'almacen' => $nube ? 'storage' : 'local', 'mime_type' => mb_substr($mime, 0, 120),
            'tamano' => $tamano, 'sha256' => $sha, 'uploaded_by' => mb_substr($usuario, 0, 50),
        ]);
        acrineoRegistrar($presupuestoId, $usuario, 'ARCHIVO', [[$l ? "Archivo de {$l['origen']} {$l['folio']}" : 'Archivo', null, $nombre]]);
    } catch (Throwable $e) {
        acrineoDocBorrarArchivo($ruta, $nube ? 'storage' : 'local');   // no dejar archivos huérfanos
        throw $e;
    }
    return acrineoLigadosListar($presupuestoId);
}

function acrineoLgArchivoFila(int $presupuestoId, int $archivoId): array
{
    acrineoLigadosArchivosExigir();
    $f = bd_fila('AW', 'select * from acrineo_presupuesto_ligados_archivos where presupuesto_id = ? and archivo_id = ?', [$presupuestoId, $archivoId]);
    if (!$f) throw new AcrineoError('El archivo ya no existe.', 404);
    return $f;
}

function acrineoLgArchivoEliminar(int $presupuestoId, int $archivoId, string $usuario): array
{
    $f = acrineoLgArchivoFila($presupuestoId, $archivoId);
    bd_ejecutar('AW', 'delete from acrineo_presupuesto_ligados_archivos where archivo_id = ?', [$archivoId]);
    acrineoRegistrar($presupuestoId, $usuario, 'ARCHIVO', [['Archivo', $f['nombre_original'], null]]);
    acrineoDocBorrarArchivo($f['ruta_archivo'], $f['almacen']);
    return acrineoLigadosListar($presupuestoId);
}

// Entrega el archivo: con $ver, PDF e imágenes se abren en el navegador; lo demás siempre se descarga
function acrineoLgArchivoEntregar(int $presupuestoId, int $archivoId, bool $ver): void
{
    $f = acrineoLgArchivoFila($presupuestoId, $archivoId);
    if ($f['almacen'] === 'storage') {
        $contenido = acrineoSbDescargar(ACRINEO_DOC_BUCKET, $f['ruta_archivo']);
    } else {
        $archivo = acrineoDocCarpetaLocal() . '/' . substr($f['ruta_archivo'], strlen('acrineo/'));
        if (!is_file($archivo)) throw new AcrineoError('El archivo ya no está en el servidor.', 404);
        $contenido = (string) file_get_contents($archivo);
    }
    $ext = strtolower(pathinfo($f['nombre_original'], PATHINFO_EXTENSION));
    $enLinea = $ver && in_array($ext, ACRINEO_LG_ARCH_EN_LINEA, true);
    header_remove('Content-Type');
    header('Content-Type: ' . (ACRINEO_LG_ARCH_EXT[$ext][1] ?? 'application/octet-stream'));
    header('Content-Length: ' . strlen($contenido));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    header('Content-Disposition: ' . ($enLinea ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($f['nombre_original']));
    echo $contenido;
    exit;
}
