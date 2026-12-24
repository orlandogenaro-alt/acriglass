<?php
// ACRINEO · API de la hoja del presupuesto (partidas y conceptos).
//   GET  ?id=P                                  presupuesto (totales) y partidas en árbol
//   GET  ?id=P&partida=X                         además, los conceptos de la partida
//   GET  ?id=P&recurso=conceptos&q=&pagina=      catálogo de conceptos del presupuesto
//   GET  ?id=P&recurso=sobrecosto                 factores del sobrecosto · POST sobrecosto_factores {indirecto_campo, indirecto_oficina, financiamiento, utilidad, cargos_adicionales}
//   GET  ?id=P&recurso=completo                   Presupuesto completo (F4) · POST renglon_cambiar {renglon_id, cantidad?, costo?}
//   GET  ?id=P&recurso=explosion_acoplada&q=&modo=&ver=todos|conceptos|insumos[&compras=1]   panel de abajo (insumos de las matrices y conceptos;
//        con compras: lo surtido a la obra de Control de obra por insumo, Comprado / Falta)
//   GET  ?id=P&recurso=explosion&concepto=C       explosión de insumos de un concepto (con su cantidad en el presupuesto)
//   GET  ?id=P&recurso=calculo                    opciones de la ventana «Cálculo» · POST calcular {opciones…, marcados} (includes/acrineo/calculo.php)
//   GET  ?id=P&recurso=filtrar&q=                partidas con conceptos que coinciden (filtro de todo el presupuesto)
//   GET  ?id=P&recurso=codigo&padre=X           código sugerido para una partida nueva
//   GET  ?id=P&recurso=renglon_codigo&codigo=X   renglón de matriz ya capturado con ese código (o insumo del catálogo), para llenarlo solo
//   GET  ?id=P&recurso=intercambio               hojas del archivo de intercambio de Neodata (includes/acrineo/intercambio.php)
//   POST ?id=P  { accion, … }                    cambios (regresa el estado de la hoja):
//        partida_crear {padre_id, codigo, descripcion} · partida_guardar {partida_id, codigo, descripcion}
//        partida_eliminar {partida_id} · partida_restablecer {historial_id} · partida_duplicar {partida_id, veces?} · partida_mover {partida_id, direccion: arriba|abajo|izquierda|derecha}
//        partidas_agregar {padre_id?, n} · wbs_regenerar · renglon_renumerar {inicio, paso}
//        expresion {alcance: partida|todo, partida_id, operacion: multiplicar|dividir|sumar|restar|igualar, valor}
//        ajustar_total {total} · ajustar_partida {partida_id, total}  precio de venta (sin IVA) de todo / de una partida
//        (partida_crear y partida_guardar aceptan también codigo_auxiliar, descripcion_corta y renglon)
//        renglones_guardar {partida_id, filas, quitar} · copiar {partida_id, conceptos: [{concepto_id, cantidad}]}
//        pegado_especial {partidas, conceptos, partida_id?} (includes/acrineo/pegado.php) ·
//        concepto_eliminar {concepto_id} · concepto_pendiente {concepto_id, pendiente} · sobrecosto {sobrecosto_pct} · matriz_guardar {concepto_id, padre_id?, filas}
//   GET  ?id=P&recurso=matriz&concepto=C[&padre=M][&actualizar=1]  matriz de P.U. del concepto o la del renglón M de ella
//   GET  ?id=P&recurso=concepto_imagen&concepto=C          imagen del concepto (migración 052) · POST multipart imagen + concepto_id la sube
//        POST concepto_imagen_quitar {concepto_id} · concepto_plano {concepto_id, plano_url, plano_ubicacion}  (responden {extra})
//   GET  ?id=P&recurso=insumos&q=                         catálogo de insumos del sistema, para la matriz
//   GET  ?id=P&recurso=insumos_tabla&q=&pagina=           catálogo de insumos de la pestaña Matriz (familia, proveedor…)
//   Opciones del presupuesto (includes/acrineo/opciones.php):
//   GET  ?id=P&recurso=catalogo_ppto&tipo=general|MAT|MO|EQ&q=   insumos de las matrices del presupuesto (y conceptos en el general)
//   GET  ?id=P&recurso=depurar · recurso=actualizar · recurso=fasar   lo que muestra cada ventana
//   POST insumo_guardar {clave, costo?, datos?} · insumos_factor {claves, factor, operacion: multiplicar|dividir}
//        depurar · renumerar · actualizar {importar, costos} · fasar_guardar {dias_calendario, dias_pagados, dias_no_laborados, obligaciones, aplicar, base_desde_costo}
define('ACRI_API', true);
require __DIR__ . '/../../includes/sesion.php';
require __DIR__ . '/../../includes/respuesta.php';
require_once __DIR__ . '/../../includes/bd.php';
require __DIR__ . '/../../includes/acrineo/permisos.php';
require __DIR__ . '/../../includes/acrineo/hoja.php';
require __DIR__ . '/../../includes/acrineo/calculo.php';
require __DIR__ . '/../../includes/acrineo/pegado.php';
require __DIR__ . '/../../includes/acrineo/completo.php';
require __DIR__ . '/../../includes/acrineo/sobrecosto.php';
require __DIR__ . '/../../includes/acrineo/opciones.php';
require __DIR__ . '/../../includes/acrineo/compartir.php';
require __DIR__ . '/../../includes/acrineo/concepto-extra.php';

acrineoExigir('presupuestos.ver');
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($metodo !== 'GET') exigirCsrf();
$usuario = (string) $usuarioSesion;
$puedeEditar = acrineoPuede('presupuestos.editar');
session_write_close();

$id = max(0, (int) ($_GET['id'] ?? 0));

try {
    if (!acrineoHojaDisponible()) error('Faltan las migraciones de la hoja (025, 026 y 027).', 503);
    if (!$id) error('Falta el presupuesto.', 400);
    $ctx = acrineoHojaContexto($id);
    // Compartido solo con algunos (migración 041): consultar pide Lectura; cambiar, Escritura
    acrineoExigirAcceso($id, $usuario, $metodo === 'GET' ? 'lectura' : 'escritura');

    if ($metodo === 'GET') {
        switch ($_GET['recurso'] ?? '') {
            case 'conceptos':
                responder(['ok' => true] + acrineoConceptosCatalogo($ctx, (string) ($_GET['q'] ?? ''), (int) ($_GET['pagina'] ?? 1), (int) ($_GET['por_pagina'] ?? 100), acrineoModoBusqueda()));
            case 'matriz':
                responder(['ok' => true] + acrineoMatriz($ctx, (int) ($_GET['concepto'] ?? 0), ($_GET['actualizar'] ?? '') === '1', (int) ($_GET['padre'] ?? 0) ?: null));
            case 'concepto_imagen':   // imagen del concepto (pestaña Matriz, migración 052)
                acrineoImagenEntregar($ctx, (int) ($_GET['concepto'] ?? 0));
            case 'insumos':
                responder(['ok' => true] + acrineoInsumosBuscar((string) ($_GET['q'] ?? ''), (int) ($_GET['pagina'] ?? 1)));
            case 'insumos_tabla':
                responder(['ok' => true] + acrineoInsumosTabla((string) ($_GET['q'] ?? ''), (int) ($_GET['pagina'] ?? 1), (int) ($_GET['por_pagina'] ?? 100), acrineoModoBusqueda()));
            case 'sobrecosto':
                responder(['ok' => true] + acrineoSobrecostoFactores($ctx));
            case 'completo':
                responder(['ok' => true] + acrineoPresupuestoCompleto($ctx));
            case 'explosion_acoplada':
                $ver = in_array($_GET['ver'] ?? '', ['todos', 'conceptos', 'insumos'], true) ? $_GET['ver'] : 'todos';
                responder(['ok' => true] + acrineoExplosionAcoplada($ctx, (string) ($_GET['q'] ?? ''), acrineoModoBusqueda(), $ver, !empty($_GET['compras'])));
            case 'renglon_codigo':
                responder(['ok' => true] + acrineoRenglonPorCodigo($ctx, (string) ($_GET['codigo'] ?? '')));
            case 'intercambio':
                require_once __DIR__ . '/../../includes/acrineo/intercambio.php';
                responder(['ok' => true] + acrineoIntercambio($ctx));
            case 'catalogo_ppto':
                responder(['ok' => true] + acrineoCatalogoPresupuesto($ctx, (string) ($_GET['tipo'] ?? 'general'), (string) ($_GET['q'] ?? '')));
            case 'depurar':
                responder(['ok' => true] + acrineoDepurarVista($ctx));
            case 'actualizar':
                responder(['ok' => true] + acrineoActualizarVista($ctx));
            case 'fasar':
                responder(['ok' => true] + acrineoFasarDatos($ctx));
            case 'participa':
                responder(['ok' => true] + acrineoParticipa($ctx, (string) ($_GET['clave'] ?? '')));
            case 'explosion':
                responder(['ok' => true] + acrineoExplosionConcepto($ctx, (int) ($_GET['concepto'] ?? 0)));
            case 'calculo':
                require_once __DIR__ . '/../../includes/acrineo/avisos.php';
                responder(['ok' => true, 'opciones' => acrineoCalculoOpciones($ctx), 'monedas' => acrineoHojaMonedas($id), 'correo' => acriCorreoConfigurado()]);
            case 'iva':
                responder(['ok' => true, 'iva' => acrineoIvaPresupuesto($id)]);
            case 'filtrar':
                responder(['ok' => true] + acrineoPartidasConConceptos($ctx, (string) ($_GET['q'] ?? ''), acrineoModoBusqueda()));
            case 'codigo':
                $padre = (int) ($_GET['padre'] ?? 0);
                responder(['ok' => true, 'codigo' => acrineoCodigoSugerido($ctx, $padre ?: null)]);
            case '':
                responder(['ok' => true] + acrineoHojaEstado($id, (int) ($_GET['partida'] ?? 0) ?: null));
        }
        error('Recurso no válido.', 404);
    }
    if ($metodo !== 'POST') error('Método no permitido.', 405);
    if (!$puedeEditar) error('No tienes permiso para modificar presupuestos (ACRINEO_PRESUPUESTOS_EDITAR).', 403);

    // Imagen del concepto (multipart: imagen + concepto_id); la de la matriz, migración 052
    if (isset($_FILES['imagen'])) {
        responder(['ok' => true, 'extra' => acrineoImagenSubir($ctx, (int) ($_POST['concepto_id'] ?? 0), $_FILES['imagen'], $usuario), 'mensaje' => 'Imagen guardada.']);
    }
    $in = entrada();
    if (($in['accion'] ?? '') === 'concepto_imagen_quitar') {
        responder(['ok' => true, 'extra' => acrineoImagenQuitar($ctx, (int) ($in['concepto_id'] ?? 0), $usuario), 'mensaje' => 'Imagen quitada.']);
    }
    if (($in['accion'] ?? '') === 'concepto_plano') {
        responder(['ok' => true, 'extra' => acrineoPlanoGuardar($ctx, (int) ($in['concepto_id'] ?? 0), $in['plano_url'] ?? '', $in['plano_ubicacion'] ?? '', $usuario), 'mensaje' => 'Ubicación guardada.']);
    }
    $partida = (int) ($in['partida_id'] ?? 0);
    $extra = [];
    switch ($in['accion'] ?? '') {
        case 'partida_crear':
            $padre = (int) ($in['padre_id'] ?? 0) ?: null;
            $partida = acrineoPartidaCrear($ctx, $padre, $in, $usuario);
            $extra['partida_id'] = $partida;
            break;
        case 'partida_guardar':
            acrineoPartidaGuardar($ctx, $partida, $in, $usuario);
            break;
        case 'partida_eliminar':
            acrineoPartidaEliminar($ctx, $partida, $usuario);
            $partida = 0;
            break;
        case 'partida_restablecer':   // desde la Bitácora de cambios
            [$partida, $extra['omitidos']] = acrineoPartidaRestablecer($ctx, (int) ($in['historial_id'] ?? 0), $usuario);
            $extra['partida_id'] = $partida;
            break;
        case 'partida_duplicar':
            $veces = (int) ($in['veces'] ?? 1);
            $partida = $veces > 1 ? acrineoPartidaDuplicarVeces($ctx, $partida, $veces, $usuario) : acrineoPartidaDuplicar($ctx, $partida, $usuario);
            $extra['partida_id'] = $partida;
            break;
        case 'partidas_agregar':
            $ids = acrineoPartidasAgregar($ctx, (int) ($in['padre_id'] ?? 0) ?: null, (int) ($in['n'] ?? 0), $usuario);
            $partida = $ids[0] ?? 0;
            $extra['partida_id'] = $partida;
            $extra['agregadas'] = count($ids);
            break;
        case 'wbs_regenerar':
            $extra['cambiadas'] = acrineoRegenerarWbs($ctx, $usuario);
            break;
        case 'renglon_renumerar':
            $extra['renumeradas'] = acrineoRenumerarRenglon($ctx, (int) ($in['inicio'] ?? 10), (int) ($in['paso'] ?? 10), $usuario);
            break;
        case 'expresion':
            $extra['expresion'] = acrineoAplicarExpresion($ctx, ($in['alcance'] ?? '') === 'partida' ? ($partida ?: null) : null,
                (string) ($in['operacion'] ?? ''), $in['valor'] ?? null, $usuario);
            break;
        case 'quitar_iva':
            $extra['quitar_iva'] = acrineoQuitarIva($ctx, $in['iva'] ?? null, $usuario);
            break;
        case 'ajustar_total':
            $extra['ajustar_total'] = acrineoAjustarTotal($ctx, $in['total'] ?? null, $usuario);
            break;
        case 'ajustar_partida':
            $extra['ajustar_partida'] = acrineoAjustarPartida($ctx, $partida, $in['total'] ?? null, $usuario);
            break;
        case 'partida_mover':
            acrineoPartidaMover($ctx, $partida, (string) ($in['direccion'] ?? ''));
            break;
        case 'renglones_guardar':
            acrineoRenglonesGuardar($ctx, $partida, is_array($in['filas'] ?? null) ? $in['filas'] : [], is_array($in['quitar'] ?? null) ? $in['quitar'] : [], $usuario);
            break;
        case 'copiar':
            $extra['copiados'] = acrineoCopiarConceptos($ctx, $partida, is_array($in['conceptos'] ?? null) ? $in['conceptos'] : [], $usuario);
            break;
        case 'copiar_maestro':
            acrineoExigirAcceso((int) ($in['origen_id'] ?? 0), $usuario, 'lectura');
            $extra['copiados'] = acrineoCopiarDeMaestro($ctx, $partida, (int) ($in['origen_id'] ?? 0), is_array($in['conceptos'] ?? null) ? $in['conceptos'] : [], $usuario);
            break;
        case 'concepto_eliminar':
            acrineoConceptoEliminar($ctx, (int) ($in['concepto_id'] ?? 0), $usuario);
            break;
        case 'matriz_guardar':
            $extra['matriz'] = acrineoMatrizGuardar($ctx, (int) ($in['concepto_id'] ?? 0), is_array($in['filas'] ?? null) ? $in['filas'] : [], $usuario,
                (int) ($in['padre_id'] ?? 0) ?: null);
            break;
        case 'calcular':
            $extra['calculo'] = acrineoCalculoEjecutar($ctx, $in, $usuario);
            break;
        case 'sobrecosto_factores':
            $extra['desglose'] = acrineoSobrecostoAplicar($ctx, $in, $usuario);
            break;
        case 'renglon_cambiar':
            acrineoRenglonCambiar($ctx, (int) ($in['renglon_id'] ?? 0), $in, $usuario);
            break;
        case 'pegado_especial':
            $extra['pegado'] = acrineoPegadoEspecial($ctx, is_array($in['partidas'] ?? null) ? $in['partidas'] : [], is_array($in['conceptos'] ?? null) ? $in['conceptos'] : [], $partida ?: null, $usuario);
            if (!$partida && $extra['pegado']['primera']) $partida = $extra['pegado']['primera'];
            break;
        case 'concepto_pendiente':
            acrineoConceptoPendiente($ctx, (int) ($in['concepto_id'] ?? 0), in_array($in['pendiente'] ?? false, [true, 1, '1', 'true'], true), $usuario);
            break;
        case 'concepto_observacion':
            acrineoConceptoObservacion($ctx, (int) ($in['concepto_id'] ?? 0), (string) ($in['observacion'] ?? ''), $usuario);
            break;
        case 'insumo_guardar':
            $extra['insumo'] = acrineoInsumoGuardar($ctx, $in, $usuario);
            break;
        case 'insumos_asignar':
            $extra['asignados'] = acrineoInsumosAsignar($ctx, is_array($in['claves'] ?? null) ? $in['claves'] : [], (string) ($in['campo'] ?? ''),
                isset($in['valor']) ? (string) $in['valor'] : null, $usuario);
            break;
        case 'insumos_base':
            $extra['base'] = acrineoInsumosCambiarBase($ctx, is_array($in['claves'] ?? null) ? $in['claves'] : [], (string) ($in['base'] ?? ''), $usuario);
            break;
        case 'insumos_factor':
            $extra['factor'] = acrineoInsumosFactor($ctx, is_array($in['claves'] ?? null) ? $in['claves'] : [], $in['factor'] ?? null, (string) ($in['operacion'] ?? ''), $usuario);
            break;
        case 'depurar':
            $extra['depurado'] = acrineoDepurar($ctx, $usuario);
            break;
        case 'renumerar':
            $extra['renumerado'] = acrineoRenumerar($ctx, $usuario);
            break;
        case 'actualizar':
            $extra['actualizado'] = acrineoActualizarEjecutar($ctx, $in, $usuario);
            break;
        case 'fasar_guardar':
            $extra['fasar'] = acrineoFasarGuardar($ctx, $in, $usuario);
            break;
        case 'sobrecosto':
            acrineoSobrecostoGuardar($ctx, $in['sobrecosto_pct'] ?? null, $usuario);
            break;
        default:
            error('Acción no válida.', 400);
    }
    responder(['ok' => true] + $extra + acrineoHojaEstado($id, $partida ?: null));
} catch (AcrineoError $e) {
    responder(['ok' => false, 'error' => $e->getMessage(), 'errores' => (object) $e->errores], $e->http);
} catch (Throwable $e) {
    error_log('ACRINEO api/hoja: ' . $e->getMessage());
    error('No se pudo completar la operación. Intenta de nuevo; si sigue fallando avisa al administrador.', 500);
}
