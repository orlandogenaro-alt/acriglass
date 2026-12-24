<?php
// ACRINEO · API de presupuestos (JSON). También responde en rutas limpias (api/index.php):
//   GET    api/acrineo/presupuestos                      catálogo: q, f_<columna>, estatus, ciudad_id, orden, dir, agrupar, pagina, por_pagina
//   POST   api/acrineo/presupuestos                      crear (cuerpo: el detalle de todas las pestañas)
//   GET    api/acrineo/presupuestos/{id}                 detalle
//   PUT    api/acrineo/presupuestos/{id}                 guardar cambios (cuerpo con "version")
//   DELETE api/acrineo/presupuestos/{id}                 eliminar  ·  DELETE api/acrineo/presupuestos?ids=1,2,3
//   GET    api/acrineo/presupuestos/{id}/historial
//   GET    api/acrineo/presupuestos/{id}/documentos      lista  ·  &doc={n}&modo=ver|descargar  el archivo
//   POST   api/acrineo/presupuestos/{id}/documentos      subir (multipart: tipo, moneda, archivo)
//   DELETE api/acrineo/presupuestos/{id}/documentos?doc={n}
//   GET    api/acrineo/presupuestos/respaldo?ids=1,2     descarga el respaldo JSON (completo, includes/acrineo/respaldo.php)
//   POST   api/acrineo/presupuestos.php?recurso=restaurar  restaura un presupuesto del respaldo (nuevo o encima del actual)
//   GET    api/acrineo/presupuestos/{id}/ligados         facturas y folios de Easy-Glass ligados  ·  &q=texto  busca para ligar
//   POST   api/acrineo/presupuestos/{id}/ligados         liga un folio de la búsqueda  ·  DELETE …/ligados?ligado={n}
//          {manual: 1, …} agrega una nota a mano  ·  {manual: 1, editar: n, …} la corrige
//          {manual: 1, categoria, folio, fecha, proveedor, detalle, total}  nota capturada a mano
//   GET    …/obra  la obra ligada (Control de obra)  ·  &q=texto busca obras sin presupuesto  ·  POST {obra_id} liga  ·  DELETE desliga
//          multipart archivo (+ ligado)  sube un archivo  ·  GET …/ligados?archivo={n}[&modo=ver]  ·  DELETE …?archivo={n}
//   GET    …/resumen  material, mano de obra, visitas y ganancia (presupuestado y real)  ·  PUT {visitas}  visitas planeadas
//   POST   api/acrineo/presupuestos/{id}/copiar         Duplicar: copia completa como otro ACN-… (includes/acrineo/copiar.php)
//   GET    api/acrineo/presupuestos.php?id={id}&recurso=explosion_facturas&codigo=&descripcion=[&q=]  facturas de un insumo
//          de la explosión (o búsqueda para ligar)  ·  POST liga  ·  DELETE …&factura={n} quita
//   GET    api/acrineo/presupuestos.php?recurso=tablero&anio=AAAA&estatus=ACTIVOS&ini=&fin=   tablero de Bienvenido
// Equivalente sin rutas limpias: api/acrineo/presupuestos.php?id={id}&recurso=historial|documentos|respaldo
define('ACRI_API', true);
require __DIR__ . '/../../includes/sesion.php';
require __DIR__ . '/../../includes/respuesta.php';
require_once __DIR__ . '/../../includes/bd.php';
require __DIR__ . '/../../includes/acrineo/permisos.php';
require __DIR__ . '/../../includes/acrineo/presupuestos.php';
require __DIR__ . '/../../includes/acrineo/compartir.php';

acrineoExigir('presupuestos.ver');
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($metodo !== 'GET') exigirCsrf();
// Lo que se usa de la sesión se lee aquí; se libera para no frenar otras peticiones del mismo usuario
$usuario = (string) $usuarioSesion;
$puede = acrineoPermisosCliente();
session_write_close();

$id = max(0, (int) ($_GET['id'] ?? 0));
$recurso = (string) ($_GET['recurso'] ?? '');

function idsParametro(): array
{
    return array_map('intval', array_filter(explode(',', (string) ($_GET['ids'] ?? '')), 'strlen'));
}

function necesita(array $puede, string $accion): void
{
    if (empty($puede[$accion])) error('No tienes permiso para esta acción (' . ACRINEO_ACCIONES[$accion] . ').', 403);
}

try {
    if (!acrineoDisponible()) error('ACRINEO todavía no está instalado en la base: falta aplicar la migración 024_acrineo_presupuestos.sql.', 503);

    // ----- Compartidos (migración 041): quién y cómo (solo el propietario o un administrador los cambia) -----
    if ($recurso === 'compartidos' && $id) {
        acrineoExigirAcceso($id, $usuario, 'lectura');
        if ($metodo === 'POST') {
            necesita($puede, 'presupuestos.compartir');
            $in = entrada();
            responder(['ok' => true, 'compartidos' => acrineoCompartirGuardar($id, is_array($in['filas'] ?? null) ? $in['filas'] : [], $usuario), 'mensaje' => 'Guardado.']);
        }
        responder(['ok' => true, 'compartidos' => acrineoCompartidos($id), 'disponible' => acrineoCompartirDisponible(),
                   'niveles' => ACRINEO_NIVELES_COMPARTIR]);
    }
    // ----- Fijar / desfijar (pin del catálogo, migración 042): hasta 3 por usuario -----
    //   POST ?id=N&recurso=fijar {fijar: true|false}
    if ($recurso === 'fijar' && $id && $metodo === 'POST') {
        acrineoExigirAcceso($id, $usuario, 'lectura');
        acrineoFijar($id, $usuario, !empty(entrada()['fijar']));
        responder(['ok' => true]);
    }
    // ----- Duplicar el presupuesto completo (Catálogo › clic derecho › Duplicar): otro ACN-… a nombre de quien copia -----
    //   POST ?id=N&recurso=copiar
    if ($recurso === 'copiar' && $id && $metodo === 'POST') {
        necesita($puede, 'presupuestos.crear');
        acrineoExigirAcceso($id, $usuario, 'lectura');
        require_once __DIR__ . '/../../includes/acrineo/copiar.php';
        $r = acrineoCopiarPresupuesto($id, $usuario);
        responder(['ok' => true, 'copia' => $r, 'mensaje' => "Se duplicó {$r['origen']}: el nuevo es {$r['codigo']}."], 201);
    }
    // Acceso por presupuesto (compartidos): consultar pide Lectura; cambiar, Escritura
    if ($id) acrineoExigirAcceso($id, $usuario, $metodo === 'GET' ? 'lectura' : 'escritura');
    foreach ($metodo === 'DELETE' || $recurso === 'respaldo' ? idsParametro() : [] as $x) acrineoExigirAcceso($x, $usuario, $metodo === 'GET' ? 'lectura' : 'escritura');

    // ----- Restaurar respaldo (Catálogo › ⋮ › Restaurar respaldo): un presupuesto del archivo por petición -----
    //   POST ?recurso=restaurar {modo: nuevo|reemplazar, generado, presupuesto: {… datos: {tabla: [renglones]}}}
    //   nuevo = otro ACN-… en BORRADOR (pide crear) · reemplazar = encima del que tiene su mismo código (pide editar y Escritura)
    if ($recurso === 'restaurar' && !$id && $metodo === 'POST') {
        require_once __DIR__ . '/../../includes/acrineo/respaldo.php';
        $in = entrada();
        $modo = (string) ($in['modo'] ?? '');
        necesita($puede, $modo === 'reemplazar' ? 'presupuestos.editar' : 'presupuestos.crear');
        $p = is_array($in['presupuesto'] ?? null) ? $in['presupuesto'] : [];
        $p['respaldo_generado'] = (string) ($in['generado'] ?? '');
        $r = acrineoRestaurar($p, $modo, $usuario, fn(int $x) => acrineoExigirAcceso($x, $usuario, 'escritura'));
        responder(['ok' => true, 'restaurado' => $r, 'mensaje' => $modo === 'nuevo'
            ? "Se restauró {$r['origen']} como {$r['codigo']}." : "Se restauró {$r['codigo']} con el respaldo."]);
    }
    // ----- Restaurar: qué presupuestos del archivo ya existen (para ofrecer «encima del actual») -----
    //   POST ?recurso=restaurar_existen {codigos: [...]}  → {codigo: {id, nombre, eliminado}}
    if ($recurso === 'restaurar_existen' && !$id && $metodo === 'POST') {
        require_once __DIR__ . '/../../includes/acrineo/respaldo.php';
        $out = [];
        foreach (array_slice((array) (entrada()['codigos'] ?? []), 0, 100) as $c) {
            $f = acrineoRestDestino((string) $c);
            if ($f) $out[(string) $c] = ['id' => (int) $f['presupuesto_id'], 'nombre' => $f['nombre'], 'eliminado' => in_array($f['eliminado'], [true, 't', 1, '1'], true)];
        }
        responder(['ok' => true, 'existen' => (object) $out]);
    }

    // ----- Respaldo (descarga) -----
    if ($recurso === 'respaldo' && $metodo === 'GET') {
        necesita($puede, 'presupuestos.respaldar');
        require_once __DIR__ . '/../../includes/acrineo/respaldo.php';
        $ids = $id ? [$id] : idsParametro();
        $json = json_encode(acrineoRespaldo($ids, $usuario), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="acrineo-respaldo-' . date('Ymd-His') . '.json"');
        echo $json;
        exit;
    }

    // ----- Importar de Neodata (archivo de intercambio leído en el navegador) -----
    //   POST ?recurso=neodata  {accion: 'existen', nombres: [...]}  → los que ya tiene el usuario
    //   POST ?recurso=neodata  {nombre, descripcion, generales, catalogo, partidas, conceptos, matrices, …} → crea el presupuesto
    if ($recurso === 'neodata' && !$id) {
        if ($metodo !== 'POST') error('Método no permitido.', 405);
        necesita($puede, 'presupuestos.crear');
        require_once __DIR__ . '/../../includes/acrineo/neodata.php';
        $in = entrada();
        if (($in['accion'] ?? '') === 'existen') {
            responder(['ok' => true, 'existen' => (object) acrineoNeodataExistentes(is_array($in['nombres'] ?? null) ? $in['nombres'] : [], $usuario)]);
        }
        @set_time_limit(120);
        $r = acrineoImportarNeodata($in, $usuario);
        responder(['ok' => true, 'importado' => $r, 'mensaje' => "Presupuesto {$r['codigo']} importado de Neodata."], 201);
    }

    // ----- Búsqueda general (F8): conceptos (e insumos de matrices) de todos los presupuestos -----
    //   GET ?recurso=busqueda&q=texto&modo=contiene|comienza&insumos=1
    if ($recurso === 'busqueda' && !$id && $metodo === 'GET') {
        require_once __DIR__ . '/../../includes/acrineo/busqueda.php';
        responder(['ok' => true] + acrineoBusquedaGeneral((string) ($_GET['q'] ?? ''), (string) ($_GET['modo'] ?? 'contiene'), ($_GET['insumos'] ?? '') === '1', $usuario));
    }

    // ----- Tablero de Bienvenido (tarjetas de General y Proyectos) -----
    if ($recurso === 'tablero' && !$id && $metodo === 'GET') {
        require_once __DIR__ . '/../../includes/acrineo/tablero.php';
        $fecha = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET[$k] ?? '')) ? $_GET[$k] : null;
        $anio = (int) ($_GET['anio'] ?? 0);
        responder(['ok' => true] + acrineoTablero($anio >= 2000 && $anio <= 2100 ? $anio : (int) date('Y'),
            (string) ($_GET['estatus'] ?? 'ACTIVOS'), $fecha('ini') ?? date('Y-m-01'), $fecha('fin') ?? date('Y-m-t')));
    }

    // ----- Catálogo / alta / eliminar varios -----
    if (!$id) {
        if ($recurso !== '') error('Falta el presupuesto.', 400);
        switch ($metodo) {
            case 'GET':
                responder(['ok' => true] + acrineoListar($_GET, $usuario));
            case 'POST':
                necesita($puede, 'presupuestos.crear');
                $p = acrineoGuardar(null, entrada(), $usuario);
                responder(['ok' => true, 'presupuesto' => $p + ['documentos' => []], 'mensaje' => 'Presupuesto creado.'], 201);
            case 'DELETE':
                necesita($puede, 'presupuestos.eliminar');
                $n = acrineoEliminar(idsParametro(), $usuario, true);
                responder(['ok' => true, 'eliminados' => $n]);
        }
        error('Método no permitido.', 405);
    }

    switch ($recurso) {
        case '':
            switch ($metodo) {
                case 'GET':
                    $p = acrineoObtener($id);
                    if (!$p) error('El presupuesto no existe o fue eliminado.', 404);
                    responder(['ok' => true, 'presupuesto' => $p + ['documentos' => acrineoDocListar($id)]]);
                case 'PUT':
                    necesita($puede, 'presupuestos.editar');
                    $in = entrada();
                    $version = isset($in['version']) && is_numeric($in['version']) ? (int) $in['version'] : null;
                    $p = acrineoGuardar($id, $in, $usuario, $version);
                    responder(['ok' => true, 'presupuesto' => $p + ['documentos' => acrineoDocListar($id)], 'mensaje' => 'Guardado correctamente.']);
                case 'DELETE':
                    necesita($puede, 'presupuestos.eliminar');
                    acrineoEliminar([$id], $usuario, true);
                    responder(['ok' => true, 'eliminados' => 1]);
            }
            break;

        case 'historial':
            if ($metodo !== 'GET') break;
            if (!acrineoObtener($id)) error('El presupuesto no existe o fue eliminado.', 404);
            responder(['ok' => true, 'historial' => acrineoHistorial($id)]);

        case 'documentos':
            if (!acrineoObtener($id)) error('El presupuesto no existe o fue eliminado.', 404);
            $doc = max(0, (int) ($_GET['doc'] ?? 0));
            if ($metodo === 'GET') {
                if (!$doc) responder(['ok' => true, 'documentos' => acrineoDocListar($id)]);
                [$fila, $contenido] = acrineoDocContenido($id, $doc);
                acrineoDocEntregar($fila, $contenido, ($_GET['modo'] ?? '') === 'ver');
            }
            necesita($puede, 'presupuestos.documentos');
            if ($metodo === 'POST') {
                $docs = acrineoDocSubir($id, (string) ($_POST['tipo'] ?? ''), $_POST['moneda'] ?? null, $_FILES['archivo'] ?? [], $usuario);
                responder(['ok' => true, 'documentos' => $docs, 'mensaje' => 'Documento guardado.']);
            }
            if ($metodo === 'DELETE') {
                if (!$doc) error('Falta el documento.', 400);
                responder(['ok' => true, 'documentos' => acrineoDocEliminar($id, $doc, $usuario), 'mensaje' => 'Documento eliminado.']);
            }
            break;

        case 'ligados':   // Facturas y folios de Easy-Glass ligados (includes/acrineo/ligados.php)
            require_once __DIR__ . '/../../includes/acrineo/ligados.php';
            if (!acrineoObtener($id)) error('El presupuesto no existe o fue eliminado.', 404);
            if ($metodo === 'GET') {
                if (!empty($_GET['archivo'])) acrineoLgArchivoEntregar($id, (int) $_GET['archivo'], ($_GET['modo'] ?? '') === 'ver');
                if (isset($_GET['q'])) {
                    @set_time_limit(60);
                    $filasLg = acrineoLigadosBuscar($id, (string) $_GET['q']);
                    responder(['ok' => true, 'filas' => $filasLg, 'aviso' => $GLOBALS['easyglassAvisoCompras'] ?? null]);
                }
                if (!empty($_GET['precargar'])) {   // al abrir la ventana: deja listo el índice de facturas de Microsip
                    require_once __DIR__ . '/../../includes/folios-easyglass.php';
                    try { facturasMicrosipIndice(); } catch (Throwable $e) {}
                    responder(['ok' => true]);
                }
                responder(['ok' => true] + acrineoLigadosListar($id));
            }
            necesita($puede, 'presupuestos.documentos');
            if ($metodo === 'POST') {
                if (isset($_FILES['archivo'])) {   // archivo de la ventana (opcional: ligado = renglón al que pertenece)
                    $lgId = (int) ($_POST['ligado'] ?? 0);
                    responder(['ok' => true, 'mensaje' => 'Archivo guardado.'] + acrineoLgArchivoSubir($id, $lgId ?: null, $_FILES['archivo'], $usuario));
                }
                $in = entrada();
                if (!empty($in['manual']) && !empty($in['editar'])) responder(['ok' => true, 'mensaje' => 'Nota guardada.'] + acrineoEditarManual($id, (int) $in['editar'], $in, $usuario));
                if (!empty($in['manual'])) responder(['ok' => true, 'mensaje' => 'Nota agregada.'] + acrineoLigarManual($id, $in, $usuario));
                responder(['ok' => true, 'mensaje' => 'Folio ligado.'] + acrineoLigar($id, $in, $usuario));
            }
            if ($metodo === 'DELETE') {
                if (!empty($_GET['archivo'])) responder(['ok' => true, 'mensaje' => 'Archivo eliminado.'] + acrineoLgArchivoEliminar($id, (int) $_GET['archivo'], $usuario));
                responder(['ok' => true, 'mensaje' => 'Folio quitado.'] + acrineoDesligar($id, (int) ($_GET['ligado'] ?? 0), $usuario));
            }
            break;

        case 'explosion_facturas':   // Facturas ligadas a un insumo de la explosión (includes/acrineo/explosion-facturas.php)
            require_once __DIR__ . '/../../includes/acrineo/explosion-facturas.php';
            if (!acrineoObtener($id)) error('El presupuesto no existe o fue eliminado.', 404);
            if ($metodo === 'GET') {
                $clave = acrineoExpFacClave((string) ($_GET['codigo'] ?? ''), (string) ($_GET['descripcion'] ?? ''));
                if ($clave === '') error('Falta el insumo.', 400);
                if (isset($_GET['q'])) {
                    @set_time_limit(60);
                    $filasEf = acrineoExpFacBuscar($id, $clave, (string) $_GET['q']);
                    responder(['ok' => true, 'filas' => $filasEf, 'aviso' => $GLOBALS['easyglassAvisoCompras'] ?? null]);
                }
                responder(['ok' => true, 'clave' => $clave] + acrineoExpFacListar($id, $clave));
            }
            necesita($puede, 'presupuestos.documentos');
            if ($metodo === 'POST') responder(['ok' => true, 'mensaje' => 'Factura ligada al insumo.'] + acrineoExpFacLigar($id, entrada(), $usuario));
            if ($metodo === 'DELETE') responder(['ok' => true, 'mensaje' => 'Factura quitada del insumo.'] + acrineoExpFacDesligar($id, (int) ($_GET['factura'] ?? 0), $usuario));
            break;

        case 'obra':   // Control de obra: la obra de Registro de Obras ligada al presupuesto (includes/acrineo/obra.php)
            require_once __DIR__ . '/../../includes/acrineo/obra.php';
            if (!acrineoObtener($id)) error('El presupuesto no existe o fue eliminado.', 404);
            if (!acrineoObraPuedeVer()) error('No tienes permiso para ver Obras.', 403);
            if ($metodo === 'GET') {
                // buscar=1 marca la búsqueda: con el texto vacío «q» no viaja (AN.api.url omite los vacíos) y se esperan las recientes
                if (isset($_GET['q']) || isset($_GET['buscar'])) responder(['ok' => true, 'obras' => acrineoObrasBuscar((string) ($_GET['q'] ?? ''))]);
                responder(['ok' => true] + acrineoObraDe($id));
            }
            necesita($puede, 'presupuestos.editar');
            if ($metodo === 'POST') responder(['ok' => true, 'mensaje' => 'Obra ligada.'] + acrineoObraLigar($id, (int) (entrada()['obra_id'] ?? 0), $usuario));
            if ($metodo === 'DELETE') responder(['ok' => true, 'mensaje' => 'Obra desligada.'] + acrineoObraDesligar($id, $usuario));
            break;

        case 'resumen':   // Resumen para dirección: material, mano de obra, visitas y ganancia (includes/acrineo/resumen.php)
            require_once __DIR__ . '/../../includes/acrineo/resumen.php';
            if (!acrineoObtener($id)) error('El presupuesto no existe o fue eliminado.', 404);
            if ($metodo === 'GET') responder(['ok' => true] + acrineoResumen($id));
            necesita($puede, 'presupuestos.editar');
            if ($metodo === 'PUT') responder(['ok' => true, 'mensaje' => 'Visitas planeadas guardadas.'] + acrineoResumenVisitas($id, entrada()['visitas'] ?? null, $usuario));
            break;

        default:
            error('Recurso no válido.', 404);
    }
    error('Método no permitido.', 405);
} catch (AcrineoError $e) {
    responder(['ok' => false, 'error' => $e->getMessage(), 'errores' => (object) $e->errores], $e->http);
} catch (Throwable $e) {
    error_log('ACRINEO api/presupuestos: ' . $e->getMessage());
    error('No se pudo completar la operación. Intenta de nuevo; si sigue fallando avisa al administrador.', 500);
}
