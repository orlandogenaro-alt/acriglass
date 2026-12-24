<?php
// ACRINEO · Pestaña Matriz: imagen del concepto (dibujo o foto del cancel, a la izquierda de los insumos) y su
// ubicación en el plano de obra (enlace al plano + texto de dónde va, abajo de los insumos). Migración 052.
// La imagen se guarda en Supabase Storage (o en la carpeta local sin Supabase), como los documentos del presupuesto.
// js/acrineo/hoja-matriz.js · includes/acrineo/vistas/matriz.php · api/acrineo/hoja.php
require_once __DIR__ . '/historial.php';
require_once __DIR__ . '/documentos.php';

// Extensión => tipo con el que se entrega (y el que debe detectar finfo)
const ACRINEO_IMAGEN_EXT = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];

function acrineoExtraDisponible(): bool
{
    static $si = null;
    return $si ??= bd_tiene_tabla('AW', 'acrineo_concepto_extra');
}

function acrineoExtraExigir(): void
{
    if (!acrineoExtraDisponible()) throw new AcrineoError('Falta aplicar la migración 052 (imagen y ubicación en el plano de los conceptos).', 503);
}

// Lo del concepto: ['disponible', 'imagen' => {nombre, tamano, version}|null, 'plano_url', 'plano_ubicacion']
function acrineoExtraDe(int $conceptoId): array
{
    if (!acrineoExtraDisponible()) return ['disponible' => false, 'imagen' => null, 'plano_url' => null, 'plano_ubicacion' => null];
    $f = bd_fila('AW', 'select imagen_ruta, imagen_nombre, imagen_tamano, plano_url, plano_ubicacion, extract(epoch from updated_at)::bigint as v
                          from acrineo_concepto_extra where concepto_id = ?', [$conceptoId]);
    return [
        'disponible' => true,
        'imagen' => $f && $f['imagen_ruta'] ? ['nombre' => $f['imagen_nombre'], 'tamano' => (int) $f['imagen_tamano'], 'version' => (int) $f['v']] : null,
        'plano_url' => $f['plano_url'] ?? null,
        'plano_ubicacion' => $f['plano_ubicacion'] ?? null,
    ];
}

function acrineoExtraFila(array $ctx, int $conceptoId): ?array
{
    acrineoConceptoFila($ctx, $conceptoId);   // que sea del presupuesto
    return bd_fila('AW', 'select * from acrineo_concepto_extra where concepto_id = ?', [$conceptoId]) ?: null;
}

function acrineoExtraGuardarFila(array $ctx, int $conceptoId, array $campos, string $usuario): void
{
    $campos += ['updated_by' => mb_substr($usuario, 0, 50)];
    $existe = bd_valor('AW', 'select 1 from acrineo_concepto_extra where concepto_id = ?', [$conceptoId]);
    if ($existe) {
        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($campos)));
        bd_ejecutar('AW', "update acrineo_concepto_extra set $set, updated_at = now() where concepto_id = ?", array_merge(array_values($campos), [$conceptoId]));
    } else {
        bd_insertar('AW', 'acrineo_concepto_extra', 'concepto_id', $campos + ['concepto_id' => $conceptoId, 'presupuesto_id' => (int) $ctx['id']]);
    }
}

// Revisa la imagen recibida; regresa el mensaje de error o null si se acepta
function acrineoImagenRechazo(string $nombre, int $tamano, string $mimeDetectado): ?string
{
    $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
    if (!isset(ACRINEO_IMAGEN_EXT[$ext])) return 'Solo se aceptan imágenes: ' . implode(', ', array_keys(ACRINEO_IMAGEN_EXT)) . '.';
    if ($tamano <= 0) return 'La imagen está vacía.';
    if ($tamano > ACRINEO_DOC_MAX) return 'La imagen pesa más de ' . (ACRINEO_DOC_MAX / 1024 / 1024) . ' MB.';
    if (strtolower($mimeDetectado) !== ACRINEO_IMAGEN_EXT[$ext]) return "El contenido del archivo ($mimeDetectado) no corresponde a una imagen .$ext.";
    return null;
}

// Sube (o cambia) la imagen del concepto desde $_FILES
function acrineoImagenSubir(array $ctx, int $conceptoId, array $archivo, string $usuario): array
{
    acrineoExtraExigir();
    $antes = acrineoExtraFila($ctx, $conceptoId);
    $err = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) throw new AcrineoError('La imagen es demasiado grande para el servidor.', 413);
    if ($err !== UPLOAD_ERR_OK) throw new AcrineoError("No se recibió la imagen (código $err).", 422);
    $tmp = (string) $archivo['tmp_name'];
    if (!is_uploaded_file($tmp) && !(PHP_SAPI === 'cli' && is_file($tmp))) throw new AcrineoError('Archivo no válido.', 422);
    $nombre = acrineoDocNombre((string) ($archivo['name'] ?? 'imagen.png'));
    $tamano = (int) filesize($tmp);
    $mime = (string) ((new finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: 'application/octet-stream');
    if ($msg = acrineoImagenRechazo($nombre, $tamano, $mime)) throw new AcrineoError($msg, 422);

    $ruta = "acrineo/P{$ctx['id']}/conceptos/" . bin2hex(random_bytes(16)) . '.dat';
    $nube = acrineoDocEnNube();
    if ($nube) {
        sb_subir(ACRINEO_DOC_BUCKET, $ruta, $tmp, $mime);
    } else {
        $destino = acrineoDocCarpetaLocal() . '/' . substr($ruta, strlen('acrineo/'));
        if (!is_dir(dirname($destino))) mkdir(dirname($destino), 0775, true);
        if (!(is_uploaded_file($tmp) ? move_uploaded_file($tmp, $destino) : copy($tmp, $destino))) throw new RuntimeException('No se pudo guardar la imagen.');
    }
    try {
        acrineoExtraGuardarFila($ctx, $conceptoId, ['imagen_ruta' => $ruta, 'imagen_almacen' => $nube ? 'storage' : 'local', 'imagen_mime' => $mime,
            'imagen_nombre' => mb_substr($nombre, 0, 200), 'imagen_tamano' => $tamano], $usuario);
        $c = acrineoConceptoFila($ctx, $conceptoId);
        acrineoRegistrar((int) $ctx['id'], $usuario, 'ARCHIVO', [["Imagen del concepto {$c['codigo']}", $antes['imagen_nombre'] ?? null, $nombre]]);
    } catch (Throwable $e) {
        acrineoDocBorrarArchivo($ruta, $nube ? 'storage' : 'local');
        throw $e;
    }
    if ($antes && $antes['imagen_ruta']) acrineoDocBorrarArchivo($antes['imagen_ruta'], (string) $antes['imagen_almacen']);
    return acrineoExtraDe($conceptoId);
}

function acrineoImagenQuitar(array $ctx, int $conceptoId, string $usuario): array
{
    acrineoExtraExigir();
    $f = acrineoExtraFila($ctx, $conceptoId);
    if ($f && $f['imagen_ruta']) {
        acrineoExtraGuardarFila($ctx, $conceptoId, ['imagen_ruta' => null, 'imagen_almacen' => null, 'imagen_mime' => null, 'imagen_nombre' => null, 'imagen_tamano' => null], $usuario);
        $c = acrineoConceptoFila($ctx, $conceptoId);
        acrineoRegistrar((int) $ctx['id'], $usuario, 'ARCHIVO', [["Imagen del concepto {$c['codigo']}", $f['imagen_nombre'], null]]);
        acrineoDocBorrarArchivo($f['imagen_ruta'], (string) $f['imagen_almacen']);
    }
    return acrineoExtraDe($conceptoId);
}

// Entrega la imagen (se ve en la matriz y, con clic, en grande en otra pestaña)
function acrineoImagenEntregar(array $ctx, int $conceptoId): void
{
    acrineoExtraExigir();
    $f = acrineoExtraFila($ctx, $conceptoId);
    if (!$f || !$f['imagen_ruta']) throw new AcrineoError('El concepto no tiene imagen.', 404);
    if ($f['imagen_almacen'] === 'storage') {
        $contenido = acrineoSbDescargar(ACRINEO_DOC_BUCKET, $f['imagen_ruta']);
    } else {
        $archivo = acrineoDocCarpetaLocal() . '/' . substr($f['imagen_ruta'], strlen('acrineo/'));
        if (!is_file($archivo)) throw new AcrineoError('La imagen ya no está en el servidor.', 404);
        $contenido = (string) file_get_contents($archivo);
    }
    $mime = in_array($f['imagen_mime'], ACRINEO_IMAGEN_EXT, true) ? $f['imagen_mime'] : 'application/octet-stream';
    header_remove('Content-Type');
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . strlen($contenido));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=86400');   // la URL lleva &v=<versión>: al cambiar la imagen cambia la URL
    header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode((string) $f['imagen_nombre']));
    echo $contenido;
    exit;
}

// Ubicación en el plano: enlace (http/https) y texto de dónde va. Vacíos = sin ubicación.
function acrineoPlanoGuardar(array $ctx, int $conceptoId, $url, $ubicacion, string $usuario): array
{
    acrineoExtraExigir();
    $antes = acrineoExtraFila($ctx, $conceptoId);
    $url = trim((string) ($url ?? ''));
    $ubicacion = trim(preg_replace('/\s+/', ' ', (string) ($ubicacion ?? '')));
    if ($url !== '') {
        if (mb_strlen($url) > 1000) throw new AcrineoError('El enlace del plano es muy largo (máximo 1000 caracteres).', 422, ['plano_url' => 'Máximo 1000 caracteres.']);
        if (!preg_match('~^https?://\S+$~i', $url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new AcrineoError('El enlace del plano debe empezar con http:// o https://', 422, ['plano_url' => 'Debe empezar con http:// o https://']);
        }
    }
    if (mb_strlen($ubicacion) > 300) throw new AcrineoError('La ubicación es muy larga (máximo 300 caracteres).', 422, ['plano_ubicacion' => 'Máximo 300 caracteres.']);
    // Se permite solo el texto (por ejemplo «Planta baja, eje 3-B») aunque no haya enlace
    acrineoExtraGuardarFila($ctx, $conceptoId, ['plano_url' => $url === '' ? null : $url, 'plano_ubicacion' => $ubicacion === '' ? null : $ubicacion], $usuario);
    $c = acrineoConceptoFila($ctx, $conceptoId);
    $cambios = [];
    if ((string) ($antes['plano_ubicacion'] ?? '') !== $ubicacion) $cambios[] = ["Concepto {$c['codigo']} · Ubicación en el plano", $antes['plano_ubicacion'] ?? null, $ubicacion ?: null];
    if ((string) ($antes['plano_url'] ?? '') !== $url) $cambios[] = ["Concepto {$c['codigo']} · Enlace del plano", $antes['plano_url'] ?? null, $url ?: null];
    if ($cambios) acrineoRegistrar((int) $ctx['id'], $usuario, 'MODIFICAR', $cambios);
    return acrineoExtraDe($conceptoId);
}
