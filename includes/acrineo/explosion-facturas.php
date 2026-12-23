<?php
// ACRINEO · Facturas ligadas a cada insumo de la explosión de insumos (migración 051): ventana «Resultado del
// cálculo» y explosión por concepto, columna «Facturas». Se buscan con la misma búsqueda de «Facturas y Easy-Glass»
// (includes/folios-easyglass.php) y al ligarlas se guarda una copia de sus datos.
// El insumo se identifica por su código en mayúsculas (o «D:» + descripción si no tiene código), así sigue ligado
// aunque el presupuesto se vuelva a calcular. js/acrineo/hoja-calculo.js · api/acrineo/presupuestos.php
require_once __DIR__ . '/historial.php';
require_once __DIR__ . '/ligados.php';

function acrineoExpFacDisponible(): bool
{
    return bd_tiene_tabla('AW', 'acrineo_explosion_facturas');
}

function acrineoExpFacExigir(): void
{
    if (!acrineoExpFacDisponible()) throw new AcrineoError('Falta aplicar la migración 051 (facturas de los insumos de la explosión).', 503);
}

// Clave del insumo: código en mayúsculas o «D:» + descripción
function acrineoExpFacClave(?string $codigo, ?string $descripcion): string
{
    $c = mb_strtoupper(trim((string) $codigo));
    if ($c !== '') return mb_substr($c, 0, 260);
    $d = mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string) $descripcion)));
    return $d === '' ? '' : mb_substr('D:' . $d, 0, 260);
}

// Agrega a cada insumo de una explosión su clave y lo ligado: facturas (n), folios y total ligado.
// $x['facturas_disponible'] dice si ya está la migración 051.
function acrineoExpFacPoner(int $presupuestoId, array &$x): void
{
    $x['facturas_disponible'] = acrineoExpFacDisponible();
    $por = [];
    if ($x['facturas_disponible']) {
        foreach (bd_filas('AW', "select insumo_clave, count(*) as n, coalesce(sum(total), 0) as total,
                                        string_agg(folio, ', ' order by fecha nulls last, folio) as folios
                                   from acrineo_explosion_facturas where presupuesto_id = ? group by insumo_clave", [$presupuestoId]) as $f) {
            $por[$f['insumo_clave']] = $f;
        }
    }
    $poner = function (array &$items) use ($por) {
        foreach ($items as &$i) {
            $i['clave'] = empty($i['pct']) ? acrineoExpFacClave($i['codigo'] ?? '', $i['descripcion'] ?? '') : '';
            $f = $i['clave'] !== '' ? ($por[$i['clave']] ?? null) : null;
            $i['facturas'] = $f ? (int) $f['n'] : 0;
            $i['facturas_folios'] = $f ? (string) $f['folios'] : '';
            $i['facturas_total'] = $f ? (float) $f['total'] : 0.0;
        }
        unset($i);
    };
    $poner($x['items']);
    foreach ($x['por_concepto'] ?? [] as $n => $pc) $poner($x['por_concepto'][$n]['items']);
}

// Lo ligado a un insumo, con en qué otros insumos o presupuestos está cada folio
function acrineoExpFacListar(int $presupuestoId, string $clave): array
{
    if (!acrineoExpFacDisponible()) return ['disponible' => false, 'filas' => [], 'total' => 0.0];
    $filas = bd_filas('AW',
        "select f.factura_id as id, f.origen, f.folio, f.folio_easy, f.cliente, f.detalle, f.fecha, f.total, f.moneda, f.estatus,
                f.created_by as ligo, f.created_at as ligado_el,
                (select string_agg(distinct coalesce(nullif(x.insumo_codigo, ''), x.insumo_descripcion)
                                   || case when x.presupuesto_id <> f.presupuesto_id then ' (' || p.codigo || ')' else '' end, ', ')
                   from acrineo_explosion_facturas x
                   join acrineo_presupuestos p on p.presupuesto_id = x.presupuesto_id and p.deleted_at is null
                  where x.factura_id <> f.factura_id and x.origen = f.origen and upper(x.folio) = upper(f.folio)) as tambien_en
           from acrineo_explosion_facturas f
          where f.presupuesto_id = ? and f.insumo_clave = ?
          order by f.fecha desc nulls last, f.folio", [$presupuestoId, $clave]);
    $filas = array_map(fn($f) => ['total' => (float) $f['total']] + $f, $filas);
    return ['disponible' => true, 'filas' => $filas, 'total' => round(array_sum(array_column($filas, 'total')), 2)];
}

// Búsqueda para ligar al insumo: marca lo que ya tiene el insumo y en qué otros insumos está cada folio
function acrineoExpFacBuscar(int $presupuestoId, string $clave, string $q): array
{
    require_once __DIR__ . '/../folios-easyglass.php';
    try {
        $filas = easyglassBuscarFolios($q, true);
    } catch (RuntimeException $e) {
        throw new AcrineoError($e->getMessage(), 502);
    }
    if (!$filas || !acrineoExpFacDisponible()) return array_map(fn($f) => $f + ['ligado' => false, 'tambien_en' => null], $filas);
    $folios = array_values(array_unique(array_map(fn($f) => mb_strtoupper($f['folio']), $filas)));
    $hay = bd_filas('AW',
        'select x.origen, upper(x.folio) as folio, x.presupuesto_id, x.insumo_clave, coalesce(nullif(x.insumo_codigo, \'\'), x.insumo_descripcion) as insumo, p.codigo
           from acrineo_explosion_facturas x
           join acrineo_presupuestos p on p.presupuesto_id = x.presupuesto_id and p.deleted_at is null
          where upper(x.folio) in (' . implode(',', array_fill(0, count($folios), '?')) . ')', $folios);
    return array_map(function ($f) use ($hay, $presupuestoId, $clave) {
        $ligado = false;
        $otros = [];
        foreach ($hay as $h) {
            if ($h['origen'] !== $f['origen'] || $h['folio'] !== mb_strtoupper($f['folio'])) continue;
            $mismo = (int) $h['presupuesto_id'] === $presupuestoId;
            if ($mismo && $h['insumo_clave'] === $clave) $ligado = true;
            else $otros[] = $h['insumo'] . ($mismo ? '' : ' (' . $h['codigo'] . ')');
        }
        return $f + ['ligado' => $ligado, 'tambien_en' => $otros ? implode(', ', array_unique($otros)) : null];
    }, $filas);
}

// Liga un folio de la búsqueda al insumo (si ya estaba, no se repite)
function acrineoExpFacLigar(int $presupuestoId, array $in, string $usuario): array
{
    acrineoExpFacExigir();
    $codigo = trim((string) ($in['codigo'] ?? ''));
    $desc = trim(preg_replace('/\s+/', ' ', (string) ($in['descripcion'] ?? '')));
    $clave = acrineoExpFacClave($codigo, $desc);
    if ($clave === '') throw new AcrineoError('Falta el insumo.', 422);
    $origen = (string) ($in['origen'] ?? '');
    $folio = mb_strtoupper(trim((string) ($in['folio'] ?? '')));
    if (!in_array($origen, ACRINEO_LIGADOS_ORIGENES, true)) throw new AcrineoError('Origen del folio no válido.', 422);
    if ($folio === '' || mb_strlen($folio) > 30) throw new AcrineoError('Falta el folio.', 422);
    $fecha = substr(trim((string) ($in['fecha'] ?? '')), 0, 10);
    $texto = fn($k, $n) => ($v = trim(preg_replace('/\s+/', ' ', (string) ($in[$k] ?? '')))) === '' ? null : mb_substr($v, 0, $n);
    $existe = bd_valor('AW', 'select 1 from acrineo_explosion_facturas where presupuesto_id = ? and insumo_clave = ? and origen = ? and upper(folio) = ?',
        [$presupuestoId, $clave, $origen, $folio]);
    if (!$existe) {
        $easy = ($in['clave'] ?? '') !== '' && ($in['clave'] ?? '') !== ($in['folio'] ?? '') ? $texto('clave', 30) : null;
        bd_insertar('AW', 'acrineo_explosion_facturas', 'factura_id', [
            'presupuesto_id' => $presupuestoId, 'insumo_clave' => $clave, 'insumo_codigo' => $codigo === '' ? null : mb_substr($codigo, 0, 60),
            'insumo_descripcion' => $desc === '' ? null : mb_substr($desc, 0, 250), 'origen' => $origen, 'folio' => $folio, 'folio_easy' => $easy,
            'cliente' => $texto('cliente', 200), 'detalle' => $texto('detalle', 250),
            'fecha' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : null, 'total' => round((float) ($in['total'] ?? 0), 2),
            'moneda' => $texto('moneda', 10), 'estatus' => $texto('estatus', 30), 'created_by' => mb_substr($usuario, 0, 50),
        ]);
        acrineoRegistrar($presupuestoId, $usuario, 'LIGAR', [['Insumo ' . ($codigo !== '' ? $codigo : $desc) . " · $origen $folio", null, number_format((float) ($in['total'] ?? 0), 2)]]);
    }
    return acrineoExpFacListar($presupuestoId, $clave) + ['clave' => $clave];
}

function acrineoExpFacDesligar(int $presupuestoId, int $facturaId, string $usuario): array
{
    acrineoExpFacExigir();
    $f = bd_fila('AW', 'select insumo_clave, insumo_codigo, insumo_descripcion, origen, folio, total from acrineo_explosion_facturas where factura_id = ? and presupuesto_id = ?',
        [$facturaId, $presupuestoId]);
    if (!$f) throw new AcrineoError('Ese folio ya no está ligado al insumo.', 404);
    bd_ejecutar('AW', 'delete from acrineo_explosion_facturas where factura_id = ?', [$facturaId]);
    acrineoRegistrar($presupuestoId, $usuario, 'DESLIGAR', [['Insumo ' . ($f['insumo_codigo'] ?: $f['insumo_descripcion']) . " · {$f['origen']} {$f['folio']}", number_format((float) $f['total'], 2), null]]);
    return acrineoExpFacListar($presupuestoId, $f['insumo_clave']) + ['clave' => $f['insumo_clave']];
}
