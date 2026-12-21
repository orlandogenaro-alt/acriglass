<?php
// Obras › 4-Explosion Material: facturas ligadas y observaciones de cada partida (migración 050).
// Las facturas se buscan con easyglassBuscarFolios() (la misma búsqueda de «Facturas y Easy-Glass» de ACRINEO, con
// las compras de Microsip) y se guarda una copia de sus datos. Ventana: #efDialogo de obra.php · js/obra.js
require_once __DIR__ . '/folios-easyglass.php';

const OEF_ORIGENES = ['Compra Microsip', 'Factura Microsip', 'Pedido Microsip', 'Easy-Glass'];

function oefDisponible(): bool
{
    return bd_tiene_tabla('AW', 'obra_explosion_facturas') && bd_tiene_tabla('AW', 'obra_explosion_notas');
}

function oefExigir(): void
{
    if (!oefDisponible()) throw new RuntimeException('Falta aplicar la migración 050 (facturas y observaciones de la explosión de material).');
}

// Por partida de la obra: ['facturas' => n, 'facturado' => suma, 'folios' => 'A1, A2', 'observaciones' => texto]
function oefResumen(int $obraId): array
{
    if (!oefDisponible()) return [];
    $r = [];
    foreach (bd_filas('AW', 'select explocion_mat_obra_id as id, count(*) as n, sum(total) as total, string_agg(folio, \', \' order by fecha nulls last, folio) as folios
                               from obra_explosion_facturas where obra_id = ? group by explocion_mat_obra_id', [$obraId]) as $f) {
        $r[(int) $f['id']] = ['facturas' => (int) $f['n'], 'facturado' => round((float) $f['total'], 2), 'folios' => (string) $f['folios'], 'observaciones' => ''];
    }
    foreach (bd_filas('AW', "select explocion_mat_obra_id as id, observaciones from obra_explosion_notas where obra_id = ? and coalesce(observaciones, '') <> ''", [$obraId]) as $f) {
        $r[(int) $f['id']] = ($r[(int) $f['id']] ?? ['facturas' => 0, 'facturado' => 0.0, 'folios' => '']) + ['observaciones' => ''];
        $r[(int) $f['id']]['observaciones'] = (string) $f['observaciones'];
    }
    return $r;
}

function oefPartida(int $obraId, int $partidaId): array
{
    $p = bd_fila('AW', 'select * from explocion_material_de_obra where explocion_mat_obra_id = ? and obra_id = ?', [$partidaId, $obraId]);
    if (!$p) throw new RuntimeException('La partida ya no existe en la explosión de la obra. Vuelve a consultar.');
    return ['id' => (int) $p['explocion_mat_obra_id'], 'clave' => trim((string) ($p['clave'] ?? '')), 'nombre' => trim((string) ($p['nombre'] ?? '')),
            'um' => trim((string) ($p['um'] ?? '')), 'uds' => (float) ($p['uds'] ?? 0), 'costo_tot' => (float) ($p['costo_tot'] ?? 0)];
}

// Ventana de una partida: sus datos, las facturas ligadas y sus observaciones
function oefDetalle(int $obraId, int $partidaId): array
{
    $p = oefPartida($obraId, $partidaId);
    if (!oefDisponible()) return ['disponible' => false, 'partida' => $p, 'filas' => [], 'observaciones' => '', 'total' => 0];
    $filas = bd_filas('AW',
        "select f.factura_id as id, f.origen, f.folio, f.folio_easy, f.proveedor, f.detalle, f.fecha, f.total, f.moneda, f.estatus,
                f.created_by as ligo, f.created_at as ligado_el,
                (select string_agg(distinct coalesce(nullif(x.partida_clave, ''), x.partida_nombre), ', ')
                   from obra_explosion_facturas x
                  where x.obra_id = f.obra_id and x.explocion_mat_obra_id <> f.explocion_mat_obra_id
                    and x.origen = f.origen and upper(x.folio) = upper(f.folio)) as tambien_en
           from obra_explosion_facturas f
          where f.obra_id = ? and f.explocion_mat_obra_id = ?
          order by f.fecha desc nulls last, f.folio", [$obraId, $partidaId]);
    $filas = array_map(fn($f) => ['total' => (float) $f['total']] + $f, $filas);
    $n = bd_fila('AW', 'select observaciones, updated_by, updated_at from obra_explosion_notas where explocion_mat_obra_id = ? and obra_id = ?', [$partidaId, $obraId]);
    return [
        'disponible' => true, 'partida' => $p, 'filas' => $filas,
        'total' => round(array_sum(array_column($filas, 'total')), 2),
        'observaciones' => (string) ($n['observaciones'] ?? ''),
        'obs_por' => $n['updated_by'] ?? null, 'obs_el' => $n['updated_at'] ?? null,
    ];
}

// Búsqueda para ligar: marca lo ya ligado a esta partida y en qué otras partidas de la obra está cada folio
function oefBuscar(int $obraId, int $partidaId, string $q): array
{
    $filas = easyglassBuscarFolios($q, true);
    if (!$filas || !oefDisponible()) return array_map(fn($f) => $f + ['ligado' => false, 'tambien_en' => null], $filas);
    $folios = array_values(array_unique(array_map(fn($f) => mb_strtoupper((string) $f['folio']), $filas)));
    $hay = bd_filas('AW',
        'select origen, upper(folio) as folio, explocion_mat_obra_id as partida, coalesce(nullif(partida_clave, \'\'), partida_nombre) as nombre
           from obra_explosion_facturas
          where obra_id = ? and upper(folio) in (' . implode(',', array_fill(0, count($folios), '?')) . ')', array_merge([$obraId], $folios));
    return array_map(function ($f) use ($hay, $partidaId) {
        $ligado = false;
        $otros = [];
        foreach ($hay as $h) {
            if ($h['origen'] !== $f['origen'] || $h['folio'] !== mb_strtoupper((string) $f['folio'])) continue;
            if ((int) $h['partida'] === $partidaId) $ligado = true; else $otros[] = $h['nombre'];
        }
        return $f + ['ligado' => $ligado, 'tambien_en' => $otros ? implode(', ', array_unique($otros)) : null];
    }, $filas);
}

function oefTexto(array $in, string $k, int $n): ?string
{
    $v = trim(preg_replace('/\s+/', ' ', (string) ($in[$k] ?? '')));
    return $v === '' ? null : mb_substr($v, 0, $n);
}

// Liga un folio que salió en la búsqueda (si ya estaba ligado a la partida no se repite)
function oefLigar(int $obraId, int $partidaId, array $in, string $usuario): array
{
    oefExigir();
    $p = oefPartida($obraId, $partidaId);
    $origen = (string) ($in['origen'] ?? '');
    $folio = mb_strtoupper(trim((string) ($in['folio'] ?? '')));
    if (!in_array($origen, OEF_ORIGENES, true)) throw new RuntimeException('Origen del folio no válido.');
    if ($folio === '' || mb_strlen($folio) > 30) throw new RuntimeException('Falta el folio.');
    $existe = bd_valor('AW', 'select 1 from obra_explosion_facturas where explocion_mat_obra_id = ? and origen = ? and upper(folio) = ?', [$partidaId, $origen, $folio]);
    if (!$existe) {
        $fecha = substr(trim((string) ($in['fecha'] ?? '')), 0, 10);
        $easy = ($in['clave'] ?? '') !== '' && ($in['clave'] ?? '') !== ($in['folio'] ?? '') ? oefTexto($in, 'clave', 30) : null;
        bd_insertar('AW', 'obra_explosion_facturas', 'factura_id', [
            'obra_id' => $obraId, 'explocion_mat_obra_id' => $partidaId,
            'partida_clave' => mb_substr($p['clave'], 0, 30) ?: null, 'partida_nombre' => mb_substr($p['nombre'], 0, 200) ?: null,
            'origen' => $origen, 'folio' => $folio, 'folio_easy' => $easy,
            'proveedor' => oefTexto($in, 'cliente', 200), 'detalle' => oefTexto($in, 'detalle', 250),
            'fecha' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : null,
            'total' => round((float) ($in['total'] ?? 0), 2), 'moneda' => oefTexto($in, 'moneda', 10), 'estatus' => oefTexto($in, 'estatus', 30),
            'created_by' => mb_substr($usuario, 0, 50),
        ]);
    }
    return oefDetalle($obraId, $partidaId);
}

function oefDesligar(int $obraId, int $partidaId, int $facturaId): array
{
    oefExigir();
    if (!bd_ejecutar('AW', 'delete from obra_explosion_facturas where factura_id = ? and obra_id = ? and explocion_mat_obra_id = ?', [$facturaId, $obraId, $partidaId])) {
        throw new RuntimeException('Esa factura ya no está ligada a la partida.');
    }
    return oefDetalle($obraId, $partidaId);
}

function oefObservaciones(int $obraId, int $partidaId, string $texto, string $usuario): array
{
    oefExigir();
    $p = oefPartida($obraId, $partidaId);
    $texto = trim(str_replace("\r\n", "\n", $texto));
    if (mb_strlen($texto) > 4000) throw new RuntimeException('Las observaciones pueden tener hasta 4,000 caracteres.');
    bd_ejecutar('AW',
        'insert into obra_explosion_notas (explocion_mat_obra_id, obra_id, partida_clave, partida_nombre, observaciones, updated_by, updated_at)
         values (?, ?, ?, ?, ?, ?, now())
         on conflict (explocion_mat_obra_id) do update set observaciones = excluded.observaciones, updated_by = excluded.updated_by, updated_at = now()',
        [$partidaId, $obraId, mb_substr($p['clave'], 0, 30) ?: null, mb_substr($p['nombre'], 0, 200) ?: null, $texto === '' ? null : $texto, mb_substr($usuario, 0, 50)]);
    return oefDetalle($obraId, $partidaId);
}

// Partidas que se borraron: sus facturas y observaciones se quitan
function oefQuitarPartidas(int $obraId, array $partidas): void
{
    if (!$partidas || !oefDisponible()) return;
    $in = implode(',', array_fill(0, count($partidas), '?'));
    bd_ejecutar('AW', "delete from obra_explosion_facturas where obra_id = ? and explocion_mat_obra_id in ($in)", array_merge([$obraId], $partidas));
    bd_ejecutar('AW', "delete from obra_explosion_notas where obra_id = ? and explocion_mat_obra_id in ($in)", array_merge([$obraId], $partidas));
}

// «Desde el presupuesto» borra y vuelve a crear las partidas: lo ligado a una partida que ya no existe pasa a la nueva
// con la misma clave (o, sin clave, el mismo nombre). Lo que no encuentra partida se borra.
function oefReligar(int $obraId): void
{
    if (!oefDisponible()) return;
    $porClave = $porNombre = [];
    foreach (bd_filas('AW', 'select * from explocion_material_de_obra where obra_id = ? order by explocion_mat_obra_id', [$obraId]) as $e) {
        $c = mb_strtoupper(trim((string) ($e['clave'] ?? '')));
        $n = mb_strtoupper(trim((string) ($e['nombre'] ?? '')));
        if ($c !== '' && !isset($porClave[$c])) $porClave[$c] = (int) $e['explocion_mat_obra_id'];
        if ($n !== '' && !isset($porNombre[$n])) $porNombre[$n] = (int) $e['explocion_mat_obra_id'];
    }
    $nueva = function (array $r) use ($porClave, $porNombre): ?int {
        $c = mb_strtoupper(trim((string) $r['partida_clave']));
        $n = mb_strtoupper(trim((string) $r['partida_nombre']));
        return $c !== '' ? ($porClave[$c] ?? null) : ($porNombre[$n] ?? null);
    };
    $huerfana = 'not exists (select 1 from explocion_material_de_obra e where e.explocion_mat_obra_id = %s.explocion_mat_obra_id)';
    foreach (bd_filas('AW', 'select factura_id, origen, folio, partida_clave, partida_nombre from obra_explosion_facturas f where obra_id = ? and ' . sprintf($huerfana, 'f'), [$obraId]) as $r) {
        $id = $nueva($r);
        $ya = $id ? bd_valor('AW', 'select 1 from obra_explosion_facturas where explocion_mat_obra_id = ? and origen = ? and upper(folio) = upper(?)', [$id, $r['origen'], $r['folio']]) : true;
        if ($ya) bd_ejecutar('AW', 'delete from obra_explosion_facturas where factura_id = ?', [(int) $r['factura_id']]);
        else bd_ejecutar('AW', 'update obra_explosion_facturas set explocion_mat_obra_id = ? where factura_id = ?', [$id, (int) $r['factura_id']]);
    }
    foreach (bd_filas('AW', 'select explocion_mat_obra_id as id, observaciones, partida_clave, partida_nombre from obra_explosion_notas n where obra_id = ? and ' . sprintf($huerfana, 'n'), [$obraId]) as $r) {
        $id = $nueva($r);
        if ($id && !bd_valor('AW', 'select 1 from obra_explosion_notas where explocion_mat_obra_id = ?', [$id])) {
            bd_ejecutar('AW', 'update obra_explosion_notas set explocion_mat_obra_id = ? where explocion_mat_obra_id = ?', [$id, (int) $r['id']]);
        } else {
            bd_ejecutar('AW', 'delete from obra_explosion_notas where explocion_mat_obra_id = ?', [(int) $r['id']]);
        }
    }
}
