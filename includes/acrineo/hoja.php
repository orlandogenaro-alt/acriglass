<?php
// ACRINEO · Hoja del presupuesto: partidas / subpartidas, conceptos de cada partida y el catálogo de conceptos
// del presupuesto (migraciones/025). Cada cambio recalcula y guarda el costo directo y el precio de venta del
// presupuesto (los que muestra el Catálogo de presupuestos) y deja constancia en su historial.
require_once __DIR__ . '/presupuestos.php';
require_once __DIR__ . '/hoja-calculo.php';
require_once __DIR__ . '/tipos-insumo.php';

const ACRINEO_CAMPO_CODIGO   = ['tipo' => 'texto', 'max' => 30, 'requerido' => true];
const ACRINEO_CAMPO_DESC     = ['tipo' => 'largo', 'max' => 4000, 'requerido' => true];
const ACRINEO_CAMPO_UNIDAD   = ['tipo' => 'texto', 'max' => 20];
const ACRINEO_CAMPO_CANTIDAD = ['tipo' => 'decimal', 'min' => 0, 'max' => 999999999999, 'decimales' => 6, 'requerido' => true];
const ACRINEO_CAMPO_COSTO    = ['tipo' => 'decimal', 'min' => 0, 'max' => 999999999999, 'decimales' => 6, 'requerido' => true];
const ACRINEO_CAMPO_SOBRECOSTO = ['tipo' => 'decimal', 'min' => -99.9999, 'max' => 1000, 'decimales' => 4, 'requerido' => true];
const ACRINEO_CAMPO_PCT      = ['tipo' => 'decimal', 'min' => 0, 'max' => 99.9999, 'decimales' => 4, 'requerido' => true];

// Cambio de un concepto desde la cuadrícula. Si su costo sale de la matriz, el costo capturado no se toma.
// Parámetros: descripcion, unidad, costo, precio_alzado, precio_fijo, url, tipo (+ lo que se agregue después del set)
const ACRINEO_SQL_CONCEPTO_CAMBIO = "update acrineo_conceptos set descripcion = ?, unidad = ?,
        costo = case when costo_origen = 'matriz' then costo else ? end,
        precio_alzado = cast(? as boolean), precio_fijo = ?, url = ?, tipo = ?, updated_at = now()";
const ACRINEO_CAMPO_TIPO_CONCEPTO = ['tipo' => 'entero', 'min' => 0, 'max' => 99, 'requerido' => true];

// P.A. = «Pendiente de analizar» (migración 031)
function acrineoPendienteDisponible(): bool
{
    static $si = null;
    return $si ??= bd_tiene_columna('AW', 'acrineo_conceptos', 'pendiente_analizar');
}
function acrineoColPendiente(): string
{
    return (acrineoPendienteDisponible() ? 'c.pendiente_analizar' : 'false as pendiente_analizar')
        . (acrineoMatrizOperadorDisponible() ? ', c.observacion_pa' : ', null as observacion_pa');
}
// Migración 048: operador «/» en la matriz y observación de «Pendiente de analizar» del concepto
function acrineoMatrizOperadorDisponible(): bool
{
    static $si = null;
    return $si ??= bd_tiene_columna('AW', 'acrineo_matriz', 'operador') && bd_tiene_columna('AW', 'acrineo_conceptos', 'observacion_pa');
}
// Observación de «Pendiente de analizar» del concepto (como Neodata): se ve en la matriz y en Presupuesto completo
function acrineoConceptoObservacion(array $ctx, int $conceptoId, string $texto, string $usuario): void
{
    if (!acrineoMatrizOperadorDisponible()) throw new AcrineoError('Falta aplicar la migración 048 (observación de pendiente de analizar).', 503);
    $c = acrineoConceptoFila($ctx, $conceptoId);
    $texto = mb_substr(trim(str_replace("\r", '', $texto)), 0, 1000);
    if ($texto === (string) ($c['observacion_pa'] ?? '')) return;
    bd_ejecutar('AW', 'update acrineo_conceptos set observacion_pa = ? where concepto_id = ?', [$texto === '' ? null : $texto, $conceptoId]);
    acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [["Observación P.A. del concepto {$c['codigo']}", $c['observacion_pa'] ?? null, $texto === '' ? null : $texto]]);
}
function acrineoMarcarPendiente(int $conceptoId, bool $si): void
{
    if (acrineoPendienteDisponible()) bd_ejecutar('AW', 'update acrineo_conceptos set pendiente_analizar = ? where concepto_id = ?', [$si ? 'true' : 'false', $conceptoId]);
}

// Indirecto especial del concepto (migración 039): su propio % de sobrecosto en vez del general
function acrineoIndEspDisponible(): bool
{
    static $si = null;
    return $si ??= bd_tiene_columna('AW', 'acrineo_conceptos', 'indirecto_especial');
}
function acrineoColIndEsp(): string
{
    return acrineoIndEspDisponible() ? ', c.indirecto_especial, c.indirecto_especial_pct' : ', false as indirecto_especial, null as indirecto_especial_pct';
}
// $pct null = sin indirecto especial (usa el % general)
function acrineoMarcarIndEsp(int $conceptoId, ?float $pct): void
{
    if (!acrineoIndEspDisponible()) return;
    bd_ejecutar('AW', 'update acrineo_conceptos set indirecto_especial = ?, indirecto_especial_pct = ? where concepto_id = ?',
        [$pct === null ? 'false' : 'true', $pct, $conceptoId]);
}

// La hoja necesita las migraciones 025 (partidas), 026 (matriz) y 027 (URL y tipo del concepto)
function acrineoHojaDisponible(): bool
{
    return acrineoDisponible() && bd_tiene_tabla('AW', 'acrineo_partidas') && bd_tiene_tabla('AW', 'acrineo_matriz')
        && bd_tiene_columna('AW', 'acrineo_conceptos', 'url');
}

// Metros cuadrados de la partida (migración 036): Costo x M2 y Precio x M2 en el árbol
function acrineoPartidaM2Disponible(): bool
{
    static $si = null;
    return $si ??= bd_tiene_columna('AW', 'acrineo_partidas', 'metros_cuadrados');
}

// WBS, partida auxiliar, descripción corta y renglón de la partida (migración 038)
function acrineoPartidaWbsDisponible(): bool
{
    static $si = null;
    return $si ??= bd_tiene_columna('AW', 'acrineo_partidas', 'wbs');
}
function acrineoColsPartidaExtra(): string
{
    return acrineoPartidaWbsDisponible() ? ', wbs, codigo_auxiliar, descripcion_corta, renglon'
        : ', null as wbs, null as codigo_auxiliar, null as descripcion_corta, null as renglon';
}

// Partida auxiliar, descripción corta y renglón que manda la pantalla (solo los que vienen)
function acrineoValidarPartidaExtra(array $in): array
{
    $d = [];
    $errores = [];
    foreach (['codigo_auxiliar' => 30, 'descripcion_corta' => 40] as $k => $max) {
        if (!array_key_exists($k, $in)) continue;
        $v = trim(preg_replace('/\s+/', ' ', (string) ($in[$k] ?? '')));
        if (mb_strlen($v) > $max) $errores[$k] = "Máximo $max caracteres.";
        $d[$k] = $v === '' ? null : $v;
    }
    if (array_key_exists('renglon', $in)) {
        $v = trim((string) ($in['renglon'] ?? ''));
        if ($v !== '' && (!ctype_digit($v) || (int) $v > 999999999)) $errores['renglon'] = 'El renglón es un número entero positivo.';
        $d['renglon'] = $v === '' ? null : (int) $v;
    }
    if ($errores) throw new AcrineoError('Revisa la partida.', 422, $errores);
    return $d;
}

// Metros cuadrados que manda la pantalla: número mayor que cero (vacío = 1)
function acrineoValidarM2($v): float
{
    $v = trim(str_replace(',', '', (string) ($v ?? '')));
    if ($v === '') return 1.0;
    if (!is_numeric($v) || (float) $v <= 0 || (float) $v > 99999999) {
        throw new AcrineoError('Revisa la partida.', 422, ['metros_cuadrados' => 'Los metros cuadrados deben ser un número mayor que cero.']);
    }
    return round((float) $v, 4);
}

// Datos del presupuesto que usa la hoja; 404 si no existe
function acrineoHojaContexto(int $id): array
{
    $f = bd_fila('AW', 'select p.presupuesto_id, p.codigo, p.nombre, p.sobrecosto_pct, p.costo_directo, p.precio_venta,
                               coalesce(k.decimales_costos, 2) as dc, coalesce(k.decimales_cantidades, 4) as dq, coalesce(k.iva, 16) as iva
                          from acrineo_presupuestos p left join acrineo_presupuesto_calculo k on k.presupuesto_id = p.presupuesto_id
                         where p.presupuesto_id = ? and p.deleted_at is null', [$id]);
    if (!$f) throw new AcrineoError('El presupuesto no existe o fue eliminado.', 404);
    return ['id' => (int) $f['presupuesto_id'], 'codigo' => $f['codigo'], 'nombre' => $f['nombre'],
            'sobrecosto_pct' => (float) $f['sobrecosto_pct'], 'costo_directo' => (float) $f['costo_directo'],
            'precio_venta' => (float) $f['precio_venta'], 'dec_costos' => (int) $f['dc'], 'dec_cantidades' => (int) $f['dq'],
            'iva' => (float) $f['iva']];
}

// Monedas del presupuesto (las del sistema con el tipo de cambio que tenga el presupuesto): [{numero, descripcion, tipo_cambio}]
function acrineoHojaMonedas(int $id): array
{
    $m = [];
    foreach (ACRINEO_MONEDAS as $n => [$desc, , $tc]) $m[$n] = ['numero' => $n, 'descripcion' => $desc, 'tipo_cambio' => (float) $tc];
    if (bd_tiene_tabla('AW', 'acrineo_presupuesto_monedas')) {
        foreach (bd_filas('AW', 'select numero, descripcion, tipo_cambio from acrineo_presupuesto_monedas where presupuesto_id = ?', [$id]) as $r) {
            $n = (int) $r['numero'];
            if (isset($m[$n]) && (float) $r['tipo_cambio'] > 0) $m[$n] = ['numero' => $n, 'descripcion' => $r['descripcion'] ?: $m[$n]['descripcion'], 'tipo_cambio' => (float) $r['tipo_cambio']];
        }
    }
    return array_values($m);
}

// ---------- Lectura ----------

// Partidas en orden de árbol, con nivel y totales (los suyos más los de sus subpartidas)
function acrineoPartidas(array $ctx): array
{
    $m2 = acrineoPartidaM2Disponible() ? 'metros_cuadrados' : '1 as metros_cuadrados';
    $filas = bd_filas('AW', "select partida_id as id, padre_id, codigo, descripcion, orden, $m2" . acrineoColsPartidaExtra() . " from acrineo_partidas where presupuesto_id = ?", [$ctx['id']]);
    $padres = [];
    foreach ($filas as &$f) {
        $f['id'] = (int) $f['id'];
        $f['padre_id'] = $f['padre_id'] === null ? null : (int) $f['padre_id'];
        $f['orden'] = (int) $f['orden'];
        $f['metros_cuadrados'] = (float) $f['metros_cuadrados'] ?: 1.0;
        $f['renglon'] = $f['renglon'] === null ? null : (int) $f['renglon'];
        $padres[$f['id']] = $f['padre_id'];
    }
    unset($f);
    $propios = [];
    foreach (acrineoRenglonesDe($ctx, 'p.presupuesto_id = ?', [$ctx['id']]) as $r) {
        $propios[$r['partida_id']]['costo'] = ($propios[$r['partida_id']]['costo'] ?? 0) + $r['importe_costo'];
        $propios[$r['partida_id']]['venta'] = ($propios[$r['partida_id']]['venta'] ?? 0) + $r['importe'];
    }
    $tot = acrineoTotalesPartidas($padres, $propios, $ctx['dec_costos']);
    foreach ($filas as &$f) {
        $f['costo'] = $tot[$f['id']]['costo'];
        $f['venta'] = $tot[$f['id']]['venta'];
        $f['costo_m2'] = round($f['costo'] / $f['metros_cuadrados'], $ctx['dec_costos']);
        $f['venta_m2'] = round($f['venta'] / $f['metros_cuadrados'], $ctx['dec_costos']);
    }
    unset($f);
    return acrineoOrdenArbol($filas);
}

// Renglones con sus importes. $where sobre acrineo_partidas p
function acrineoRenglonesDe(array $ctx, string $where, array $params): array
{
    $filas = bd_filas('AW', "select r.renglon_id, r.partida_id, r.concepto_id, r.cantidad, r.orden, c.codigo, c.descripcion, c.unidad, c.costo,
                                    c.costo_origen, c.precio_alzado, c.precio_fijo, c.url, c.tipo, " . acrineoColPendiente() . acrineoColIndEsp() . "
                               from acrineo_partida_conceptos r
                               join acrineo_partidas p on p.partida_id = r.partida_id
                               join acrineo_conceptos c on c.concepto_id = r.concepto_id
                              where $where order by r.orden, r.renglon_id", $params);
    foreach ($filas as &$r) {
        foreach (['renglon_id', 'partida_id', 'concepto_id', 'orden'] as $k) $r[$k] = (int) $r[$k];
        $r['cantidad'] = (float) $r['cantidad'];
        acrineoTiparConcepto($r, $ctx);
        $r['importe_costo'] = acrineoImporte($r['cantidad'], $r['costo'], $ctx['dec_costos']);
        $r['importe'] = acrineoImporte($r['cantidad'], $r['precio'], $ctx['dec_costos']);
    }
    return $filas;
}

// Costo, P.A. y precio unitario de un concepto tal como los muestra la hoja
function acrineoTiparConcepto(array &$c, array $ctx): void
{
    $c['costo'] = round((float) $c['costo'], $ctx['dec_costos']);
    $c['precio_alzado'] = in_array($c['precio_alzado'], [true, 't', 1, '1'], true);
    $c['precio_fijo'] = $c['precio_fijo'] === null ? null : round((float) $c['precio_fijo'], $ctx['dec_costos']);
    $c['matriz'] = $c['costo_origen'] === 'matriz';
    unset($c['costo_origen']);
    $c['tipo'] = (int) ($c['tipo'] ?? 4);
    $c['url'] = ($c['url'] ?? '') === '' ? null : $c['url'];
    $c['pendiente_analizar'] = in_array($c['pendiente_analizar'] ?? false, [true, 't', 1, '1'], true);
    $c['observacion_pa'] = ($c['observacion_pa'] ?? '') === '' ? null : $c['observacion_pa'];
    $c['indirecto_especial'] = in_array($c['indirecto_especial'] ?? false, [true, 't', 1, '1'], true) && ($c['indirecto_especial_pct'] ?? null) !== null;
    $c['indirecto_especial_pct'] = $c['indirecto_especial'] ? round((float) $c['indirecto_especial_pct'], 4) : null;
    $c['sobrecosto_pct'] = $c['indirecto_especial'] ? $c['indirecto_especial_pct'] : $ctx['sobrecosto_pct'];
    $c['precio'] = acrineoPrecioConcepto($c['costo'], $c['sobrecosto_pct'], $ctx['dec_costos'], $c['precio_alzado'], $c['precio_fijo']);
}

function acrineoRenglones(array $ctx, int $partidaId): array
{
    acrineoPartidaFila($ctx, $partidaId);
    return acrineoRenglonesDe($ctx, 'p.presupuesto_id = ? and r.partida_id = ?', [$ctx['id'], $partidaId]);
}

// Catálogo de conceptos del presupuesto (abajo): con cuántas partidas lo usan y la cantidad total
function acrineoConceptosCatalogo(array $ctx, string $q, int $pagina = 1, int $porPagina = 100, string $modo = 'contiene'): array
{
    $where = 'c.presupuesto_id = ?';
    $params = [$ctx['id']];
    if (trim($q) !== '') {
        $where .= ' and (c.codigo ilike ? or c.descripcion ilike ? or c.unidad ilike ?)';
        array_push($params, acrineoPatron($q, $modo), acrineoPatron($q, $modo), acrineoPatron($q, $modo));
    }
    $porPagina = max(10, min(500, $porPagina));
    $total = (int) bd_valor('AW', "select count(*) from acrineo_conceptos c where $where", $params);
    $filas = bd_filas('AW', "select c.concepto_id as id, c.codigo, c.descripcion, c.unidad, c.costo, c.costo_origen, c.precio_alzado, c.precio_fijo, c.url, c.tipo, " . acrineoColPendiente() . acrineoColIndEsp() . ",
                                    count(r.renglon_id) as usos, coalesce(sum(r.cantidad), 0) as cantidad_total
                               from acrineo_conceptos c left join acrineo_partida_conceptos r on r.concepto_id = c.concepto_id
                              where $where group by c.concepto_id order by c.codigo limit ? offset ?",
        array_merge($params, [$porPagina, (max(1, $pagina) - 1) * $porPagina]));
    foreach ($filas as &$f) {
        $f['id'] = (int) $f['id'];
        $f['usos'] = (int) $f['usos'];
        $f['cantidad_total'] = (float) $f['cantidad_total'];
        acrineoTiparConcepto($f, $ctx);
    }
    return ['items' => $filas, 'total' => $total];
}

// Todo lo que la hoja vuelve a pintar después de un cambio
function acrineoHojaEstado(int $id, ?int $partidaId = null): array
{
    $ctx = acrineoHojaContexto($id);
    $r = ['presupuesto' => $ctx, 'partidas' => acrineoPartidas($ctx)];
    if ($partidaId) {
        $ids = array_column($r['partidas'], 'id');
        $r['renglones'] = in_array($partidaId, $ids, true) ? acrineoRenglones($ctx, $partidaId) : [];
    }
    return $r;
}

// ---------- Partidas ----------

function acrineoPartidaFila(array $ctx, int $partidaId): array
{
    $m2 = acrineoPartidaM2Disponible() ? 'metros_cuadrados' : '1 as metros_cuadrados';
    $f = bd_fila('AW', "select partida_id, padre_id, codigo, descripcion, orden, $m2" . acrineoColsPartidaExtra() . " from acrineo_partidas where partida_id = ? and presupuesto_id = ?",
        [$partidaId, $ctx['id']]);
    if (!$f) throw new AcrineoError('La partida ya no existe.', 404);
    return $f;
}

function acrineoValidarPartida(array $in, array $ctx, ?int $excluir = null): array
{
    [$codigo, $e1] = acrineoValor($in['codigo'] ?? null, ACRINEO_CAMPO_CODIGO);
    [$desc, $e2] = acrineoValor($in['descripcion'] ?? null, ACRINEO_CAMPO_DESC);
    $errores = array_filter(['codigo' => $e1, 'descripcion' => $e2]);
    if (!$e1 && bd_valor('AW', 'select 1 from acrineo_partidas where presupuesto_id = ? and upper(codigo) = ? and partida_id <> ?',
            [$ctx['id'], mb_strtoupper($codigo), $excluir ?? 0])) {
        $errores['codigo'] = 'Ya existe otra partida con ese código.';
    }
    if ($errores) throw new AcrineoError('Revisa la partida.', 422, $errores);
    return [$codigo, $desc];
}

// Código sugerido para la siguiente partida (raíz o hija de $padreId)
function acrineoCodigoSugerido(array $ctx, ?int $padreId): string
{
    $usados = array_column(bd_filas('AW', 'select codigo from acrineo_partidas where presupuesto_id = ?', [$ctx['id']]), 'codigo');
    $padre = $padreId ? acrineoPartidaFila($ctx, $padreId)['codigo'] : null;
    return acrineoSiguienteCodigoPartida($padre, $usados);
}

function acrineoPartidaCrear(array $ctx, ?int $padreId, array $in, string $usuario): int
{
    if ($padreId) acrineoPartidaFila($ctx, $padreId);
    [$codigo, $desc] = acrineoValidarPartida($in, $ctx);
    $m2 = acrineoValidarM2($in['metros_cuadrados'] ?? null);
    $extra = acrineoPartidaWbsDisponible() ? acrineoValidarPartidaExtra($in) : [];
    return acrineoTransaccion(function () use ($ctx, $padreId, $codigo, $desc, $m2, $extra, $usuario) {
        $orden = (int) bd_valor('AW', 'select coalesce(max(orden), -1) + 1 from acrineo_partidas where presupuesto_id = ? and '
            . ($padreId ? 'padre_id = ?' : 'padre_id is null'), $padreId ? [$ctx['id'], $padreId] : [$ctx['id']]);
        $datos = ['presupuesto_id' => $ctx['id'], 'padre_id' => $padreId, 'codigo' => $codigo, 'descripcion' => $desc, 'orden' => $orden];
        if (acrineoPartidaM2Disponible()) $datos['metros_cuadrados'] = $m2;
        if (acrineoPartidaWbsDisponible()) $datos += $extra + acrineoPartidaNuevaWbs($ctx, $padreId, $orden);
        $id = bd_insertar('AW', 'acrineo_partidas', 'partida_id', $datos);
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [[$padreId ? 'Agregó subpartida' : 'Agregó partida', null, "$codigo · $desc"]]);
        return $id;
    });
}

function acrineoPartidaGuardar(array $ctx, int $partidaId, array $in, string $usuario): void
{
    $antes = acrineoPartidaFila($ctx, $partidaId);
    [$codigo, $desc] = acrineoValidarPartida($in, $ctx, $partidaId);
    $m2Antes = (float) $antes['metros_cuadrados'];
    $m2 = acrineoPartidaM2Disponible() && array_key_exists('metros_cuadrados', $in) ? acrineoValidarM2($in['metros_cuadrados']) : $m2Antes;
    $cambioM2 = abs($m2 - $m2Antes) > 0.00001;
    $extra = acrineoPartidaWbsDisponible() ? acrineoValidarPartidaExtra($in) : [];
    $nombres = ['codigo_auxiliar' => 'Partida auxiliar', 'descripcion_corta' => 'Descripción', 'renglon' => 'Renglón'];
    $cambiosExtra = [];
    foreach ($extra as $k => $v) {
        if ((string) ($antes[$k] ?? '') !== (string) ($v ?? '')) $cambiosExtra[] = [$nombres[$k] . " de la partida $codigo", $antes[$k], $v === null ? null : (string) $v];
    }
    if ($codigo === $antes['codigo'] && $desc === $antes['descripcion'] && !$cambioM2 && !$cambiosExtra) return;
    acrineoTransaccion(function () use ($ctx, $partidaId, $codigo, $desc, $m2, $m2Antes, $cambioM2, $antes, $extra, $cambiosExtra, $usuario) {
        if ($extra) bd_ejecutar('AW', 'update acrineo_partidas set ' . implode(', ', array_map(fn($k) => "$k = ?", array_keys($extra)))
            . ' where partida_id = ?', array_merge(array_values($extra), [$partidaId]));
        if (acrineoPartidaM2Disponible()) {
            bd_ejecutar('AW', 'update acrineo_partidas set codigo = ?, descripcion = ?, metros_cuadrados = ?, updated_at = now() where partida_id = ?', [$codigo, $desc, $m2, $partidaId]);
        } else {
            bd_ejecutar('AW', 'update acrineo_partidas set codigo = ?, descripcion = ?, updated_at = now() where partida_id = ?', [$codigo, $desc, $partidaId]);
        }
        $cambios = [];
        if ($codigo !== $antes['codigo'] || $desc !== $antes['descripcion']) $cambios[] = ['Modificó partida', "{$antes['codigo']} · {$antes['descripcion']}", "$codigo · $desc"];
        if ($cambioM2) $cambios[] = ["Metros cuadrados de la partida $codigo", (string) $m2Antes, (string) $m2];
        $cambios = array_merge($cambios, $cambiosExtra);
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', $cambios);
    });
}

function acrineoPartidaEliminar(array $ctx, int $partidaId, string $usuario): void
{
    $p = acrineoPartidaFila($ctx, $partidaId);
    acrineoTransaccion(function () use ($ctx, $partidaId, $p, $usuario) {
        // Copia de la partida, sus subpartidas (padres antes que hijas) y sus renglones, para «Restablecer» desde la bitácora
        $respaldo = acrineoHistorialRespaldoDisponible() ? bd_valor('AW', "with recursive t as (
                select p.*, 0 as nivel from acrineo_partidas p where p.partida_id = ? and p.presupuesto_id = ?
                union all
                select p.*, t.nivel + 1 from acrineo_partidas p join t on p.padre_id = t.partida_id)
            select jsonb_build_object(
                'partidas', (select jsonb_agg(to_jsonb(t) - 'nivel' order by t.nivel, t.orden, t.partida_id) from t),
                'renglones', coalesce((select jsonb_agg(to_jsonb(r) order by r.renglon_id) from acrineo_partida_conceptos r
                                        where r.partida_id in (select partida_id from t)), '[]'::jsonb))::text", [$partidaId, $ctx['id']]) : null;
        bd_ejecutar('AW', 'delete from acrineo_partidas where partida_id = ?', [$partidaId]);   // subpartidas y renglones en cascada
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [['Eliminó partida', "{$p['codigo']} · {$p['descripcion']}", null]], $respaldo);
    });
}

// «Restablecer» de la Bitácora de cambios: vuelve a poner una partida eliminada (con sus subpartidas y conceptos)
// en su lugar, con sus mismos ids. Si su código ya lo tomó otra partida, le agrega «-2», «-3»…; los conceptos que ya
// no existen en el catálogo del presupuesto se omiten. Regresa [partida_id, renglones omitidos].
function acrineoPartidaRestablecer(array $ctx, int $historialId, string $usuario): array
{
    if (!acrineoHistorialRespaldoDisponible()) throw new AcrineoError('Falta la migración 047 para restablecer partidas.', 503);
    return acrineoTransaccion(function () use ($ctx, $historialId, $usuario) {
        $h = bd_fila('AW', 'select respaldo::text as respaldo, restablecido_por, restablecido_en from acrineo_presupuesto_historial
                             where historial_id = ? and presupuesto_id = ? for update', [$historialId, $ctx['id']]);
        if (!$h || $h['respaldo'] === null || $h['respaldo'] === '') throw new AcrineoError('Ese movimiento de la bitácora no se puede restablecer.', 400);
        if ($h['restablecido_en'] !== null) throw new AcrineoError("Esa partida ya la restableció {$h['restablecido_por']}.", 409);
        $r = json_decode($h['respaldo'], true);
        $partidas = $r['partidas'] ?? [];
        $renglones = $r['renglones'] ?? [];
        if (!$partidas) throw new AcrineoError('El respaldo de la partida está vacío.', 400);
        $raiz = $partidas[0];
        $ids = array_map(fn($x) => (int) $x['partida_id'], $partidas);
        if (bd_valor('AW', 'select count(*) from acrineo_partidas where partida_id in (' . implode(',', $ids) . ')'))
            throw new AcrineoError('La partida ya está en el presupuesto.', 409);
        if ($raiz['padre_id'] !== null && !bd_valor('AW', 'select 1 from acrineo_partidas where partida_id = ? and presupuesto_id = ?', [$raiz['padre_id'], $ctx['id']]))
            throw new AcrineoError('La partida de arriba (padre) de esta subpartida ya no existe: restablécela primero.', 409);

        // Códigos libres (el de cada partida, o con «-2», «-3»… si ya lo usa otra)
        $usados = array_map('mb_strtoupper', array_column(bd_filas('AW', 'select codigo from acrineo_partidas where presupuesto_id = ?', [$ctx['id']]), 'codigo'));
        foreach ($partidas as &$x) {
            $x['presupuesto_id'] = $ctx['id'];
            for ($n = 2, $base = $c = (string) $x['codigo']; in_array(mb_strtoupper($c), $usados, true); $n++) $c = mb_substr($base, 0, 30 - strlen("-$n")) . "-$n";
            $usados[] = mb_strtoupper($x['codigo'] = $c);
        }
        unset($x);

        // Vuelve a su lugar entre sus hermanas
        bd_ejecutar('AW', 'update acrineo_partidas set orden = orden + 1 where presupuesto_id = ? and orden >= ? and '
            . ($raiz['padre_id'] === null ? 'padre_id is null' : 'padre_id = ?'),
            $raiz['padre_id'] === null ? [$ctx['id'], (int) $raiz['orden']] : [$ctx['id'], (int) $raiz['orden'], (int) $raiz['padre_id']]);
        bd_ejecutar('AW', 'insert into acrineo_partidas select * from jsonb_populate_recordset(null::acrineo_partidas, cast(? as jsonb))',
            [json_encode($partidas, JSON_UNESCAPED_UNICODE)]);
        $puestos = $renglones ? bd_ejecutar('AW', 'insert into acrineo_partida_conceptos
                select r.* from jsonb_populate_recordset(null::acrineo_partida_conceptos, cast(? as jsonb)) r
                 where exists (select 1 from acrineo_conceptos c where c.concepto_id = r.concepto_id and c.presupuesto_id = ?)',
            [json_encode($renglones, JSON_UNESCAPED_UNICODE), $ctx['id']]) : 0;
        $omitidos = count($renglones) - $puestos;

        bd_ejecutar('AW', 'update acrineo_presupuesto_historial set restablecido_en = now(), restablecido_por = ? where historial_id = ?',
            [mb_substr($usuario, 0, 50), $historialId]);
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [['Restableció partida', null, "{$raiz['codigo']} · {$raiz['descripcion']}"
            . ($partidas[0]['codigo'] !== $raiz['codigo'] ? " (como {$partidas[0]['codigo']})" : '')
            . ($omitidos ? " · $omitidos concepto(s) ya no existían" : '')]]);
        return [(int) $raiz['partida_id'], $omitidos];
    });
}

// Copia una partida (con sus subpartidas y sus conceptos, que son los mismos del catálogo) justo debajo de ella.
// La copia toma el siguiente código libre de su nivel; sus subpartidas cambian el prefijo del código por el nuevo.
function acrineoPartidaDuplicar(array $ctx, int $partidaId, string $usuario): int
{
    $p = acrineoPartidaFila($ctx, $partidaId);
    return acrineoTransaccion(function () use ($ctx, $partidaId, $p, $usuario) {
        $conM2 = acrineoPartidaM2Disponible();
        $conWbs = acrineoPartidaWbsDisponible();
        $todas = bd_filas('AW', 'select partida_id, padre_id, codigo, descripcion, orden' . ($conM2 ? ', metros_cuadrados' : '') . ($conWbs ? ', codigo_auxiliar, descripcion_corta' : '')
            . ' from acrineo_partidas where presupuesto_id = ? order by orden, partida_id', [$ctx['id']]);
        $m2De = fn(array $t): array => ($conM2 ? ['metros_cuadrados' => (float) $t['metros_cuadrados']] : [])
            + ($conWbs ? ['codigo_auxiliar' => $t['codigo_auxiliar'], 'descripcion_corta' => $t['descripcion_corta']] : []);
        $usados = array_column($todas, 'codigo');
        $padre = $p['padre_id'] === null ? null : (int) $p['padre_id'];
        $padreCodigo = null;
        foreach ($todas as $t) if ($padre !== null && (int) $t['partida_id'] === $padre) $padreCodigo = $t['codigo'];
        $raiz = acrineoSiguienteCodigoPartida($padreCodigo, $usados);
        $usados[] = $raiz;
        $libre = function (string $c) use (&$usados): string {
            $c = mb_substr($c, 0, 30);
            $mayus = array_map('mb_strtoupper', $usados);
            for ($n = 2, $base = $c; in_array(mb_strtoupper($c), $mayus, true); $n++) $c = mb_substr($base, 0, 30 - strlen("-$n")) . "-$n";
            $usados[] = $c;
            return $c;
        };

        bd_ejecutar('AW', 'update acrineo_partidas set orden = orden + 1 where presupuesto_id = ? and orden > ? and '
            . ($padre === null ? 'padre_id is null' : 'padre_id = ?'), $padre === null ? [$ctx['id'], $p['orden']] : [$ctx['id'], $p['orden'], $padre]);
        $mapa = [$partidaId => bd_insertar('AW', 'acrineo_partidas', 'partida_id',
            ['presupuesto_id' => $ctx['id'], 'padre_id' => $padre, 'codigo' => $raiz, 'descripcion' => $p['descripcion'], 'orden' => (int) $p['orden'] + 1] + $m2De($p))];
        // Subpartidas, de arriba hacia abajo (el padre se copia antes que sus hijas)
        for ($cambio = true; $cambio;) {
            $cambio = false;
            foreach ($todas as $t) {
                $id = (int) $t['partida_id'];
                if (isset($mapa[$id]) || $t['padre_id'] === null || !isset($mapa[(int) $t['padre_id']])) continue;
                $codigo = str_starts_with(mb_strtoupper($t['codigo']), mb_strtoupper($p['codigo']))
                    ? $raiz . mb_substr($t['codigo'], mb_strlen($p['codigo'])) : $t['codigo'] . '-C';
                $mapa[$id] = bd_insertar('AW', 'acrineo_partidas', 'partida_id',
                    ['presupuesto_id' => $ctx['id'], 'padre_id' => $mapa[(int) $t['padre_id']], 'codigo' => $libre($codigo), 'descripcion' => $t['descripcion'], 'orden' => (int) $t['orden']] + $m2De($t));
                $cambio = true;
            }
        }
        foreach ($mapa as $vieja => $nueva) {
            bd_ejecutar('AW', 'insert into acrineo_partida_conceptos (partida_id, concepto_id, cantidad, orden)
                               select ?, concepto_id, cantidad, orden from acrineo_partida_conceptos where partida_id = ?', [$nueva, $vieja]);
        }
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [['Copió partida', "{$p['codigo']} · {$p['descripcion']}", "$raiz · {$p['descripcion']}"]]);
        acrineoActualizarTotales($ctx['id']);
        return $mapa[$partidaId];
    });
}

// Filtro de conceptos en todo el presupuesto: partidas que tienen algún concepto que coincide (código, descripción o unidad)
function acrineoPartidasConConceptos(array $ctx, string $q, string $modo = 'contiene'): array
{
    $pat = acrineoPatron($q, $modo);
    $filas = bd_filas('AW', 'select r.partida_id, count(*) as n
                               from acrineo_partida_conceptos r
                               join acrineo_partidas p on p.partida_id = r.partida_id
                               join acrineo_conceptos c on c.concepto_id = r.concepto_id
                              where p.presupuesto_id = ? and (c.codigo ilike ? or c.descripcion ilike ? or c.unidad ilike ?)
                              group by r.partida_id', [$ctx['id'], $pat, $pat, $pat]);
    return ['partidas' => array_map(fn($f) => (int) $f['partida_id'], $filas), 'renglones' => array_sum(array_map(fn($f) => (int) $f['n'], $filas))];
}

// Mover: arriba / abajo entre sus hermanas; izquierda = sube de nivel (queda después de su padre);
// derecha = baja de nivel (pasa a ser la última subpartida de la hermana de arriba)
function acrineoPartidaMover(array $ctx, int $partidaId, string $direccion): void
{
    $p = acrineoPartidaFila($ctx, $partidaId);
    $padre = $p['padre_id'] === null ? null : (int) $p['padre_id'];
    acrineoTransaccion(function () use ($ctx, $partidaId, $padre, $direccion) {
        $hermanas = acrineoNormalizarOrden($ctx['id'], $padre);
        $i = array_search($partidaId, $hermanas, true);
        switch ($direccion) {
            case 'arriba':
            case 'abajo':
                $j = $direccion === 'arriba' ? $i - 1 : $i + 1;
                if (!isset($hermanas[$j])) return;
                bd_ejecutar('AW', 'update acrineo_partidas set orden = ? where partida_id = ?', [$j, $partidaId]);
                bd_ejecutar('AW', 'update acrineo_partidas set orden = ? where partida_id = ?', [$i, $hermanas[$j]]);
                return;
            case 'izquierda':
                if ($padre === null) throw new AcrineoError('La partida ya está en el primer nivel.', 422);
                $abuelo = bd_valor('AW', 'select padre_id from acrineo_partidas where partida_id = ?', [$padre]);
                $abuelo = $abuelo === null ? null : (int) $abuelo;
                $tias = acrineoNormalizarOrden($ctx['id'], $abuelo);
                $pos = array_search($padre, $tias, true) + 1;
                bd_ejecutar('AW', 'update acrineo_partidas set orden = orden + 1 where presupuesto_id = ? and '
                    . ($abuelo === null ? 'padre_id is null' : 'padre_id = ?') . ' and orden >= ?',
                    $abuelo === null ? [$ctx['id'], $pos] : [$ctx['id'], $abuelo, $pos]);
                bd_ejecutar('AW', 'update acrineo_partidas set padre_id = ?, orden = ?, updated_at = now() where partida_id = ?', [$abuelo, $pos, $partidaId]);
                acrineoNormalizarOrden($ctx['id'], $padre);
                return;
            case 'derecha':
                if ($i === 0) throw new AcrineoError('Para bajarla de nivel debe haber una partida arriba de ella, en el mismo nivel.', 422);
                $nuevoPadre = $hermanas[$i - 1];
                $orden = (int) bd_valor('AW', 'select coalesce(max(orden), -1) + 1 from acrineo_partidas where padre_id = ?', [$nuevoPadre]);
                bd_ejecutar('AW', 'update acrineo_partidas set padre_id = ?, orden = ?, updated_at = now() where partida_id = ?', [$nuevoPadre, $orden, $partidaId]);
                acrineoNormalizarOrden($ctx['id'], $padre);
                return;
        }
        throw new AcrineoError('Movimiento no válido.', 400);
    });
}

// Deja el orden de las hermanas en 0, 1, 2… y regresa sus ids en ese orden
function acrineoNormalizarOrden(int $presupuestoId, ?int $padre): array
{
    $ids = array_map('intval', array_column(bd_filas('AW', 'select partida_id from acrineo_partidas where presupuesto_id = ? and '
        . ($padre === null ? 'padre_id is null' : 'padre_id = ?') . ' order by orden, partida_id',
        $padre === null ? [$presupuestoId] : [$presupuestoId, $padre]), 'partida_id'));
    foreach ($ids as $n => $pid) bd_ejecutar('AW', 'update acrineo_partidas set orden = ? where partida_id = ? and orden <> ?', [$n, $pid, $n]);
    return $ids;
}

// WBS y renglón de una partida nueva: el WBS de su padre + su número entre las hermanas (si el padre tiene WBS; en la
// raíz, su número) y el renglón siguiente al más alto del presupuesto, de 10 en 10 (si ya se numeraron)
function acrineoPartidaNuevaWbs(array $ctx, ?int $padreId, int $orden): array
{
    $base = $padreId ? (string) bd_valor('AW', 'select wbs from acrineo_partidas where partida_id = ?', [$padreId]) : '';
    $conWbs = $padreId ? $base !== '' : (bool) bd_valor('AW', 'select 1 from acrineo_partidas where presupuesto_id = ? and wbs is not null limit 1', [$ctx['id']]);
    $wbs = !$conWbs ? null : ($padreId ? $base . '.' : '') . ($orden + 1);
    $max = bd_valor('AW', 'select max(renglon) from acrineo_partidas where presupuesto_id = ?', [$ctx['id']]);
    return ['wbs' => $wbs, 'renglon' => $max === null ? null : (int) $max + 10];
}

function acrineoPartidaWbsExigir(): void
{
    if (!acrineoPartidaWbsDisponible()) throw new AcrineoError('Falta aplicar la migración 038 (WBS, partida auxiliar y renglón de las partidas).', 503);
}

// Agregar 'n' partidas (en la raíz o dentro de $padreId) con los códigos sugeridos; su descripción es el código
function acrineoPartidasAgregar(array $ctx, ?int $padreId, int $n, string $usuario): array
{
    if ($n < 1 || $n > 200) throw new AcrineoError('Indica de 1 a 200 partidas.', 422);
    $padre = $padreId ? acrineoPartidaFila($ctx, $padreId) : null;
    return acrineoTransaccion(function () use ($ctx, $padreId, $padre, $n, $usuario) {
        $ids = [];
        for ($i = 0; $i < $n; $i++) {
            $codigo = acrineoCodigoSugerido($ctx, $padreId);
            $ids[] = acrineoPartidaCrear($ctx, $padreId, ['codigo' => $codigo, 'descripcion' => $codigo], $usuario);
        }
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [["Agregó $n partida(s)" . ($padre ? " en {$padre['codigo']}" : ' en la raíz'), null, (string) $n]]);
        return $ids;
    });
}

// Duplicar 'n' veces: cada copia (con sus subpartidas y conceptos) queda debajo de la anterior. Regresa la primera copia
function acrineoPartidaDuplicarVeces(array $ctx, int $partidaId, int $n, string $usuario): int
{
    if ($n < 1 || $n > 50) throw new AcrineoError('Indica de 1 a 50 copias.', 422);
    return acrineoTransaccion(function () use ($ctx, $partidaId, $n, $usuario) {
        $ultima = $partidaId;
        $primera = 0;
        for ($i = 0; $i < $n; $i++) {
            $ultima = acrineoPartidaDuplicar($ctx, $ultima, $usuario);
            $primera = $primera ?: $ultima;
        }
        return $primera;
    });
}

// Árbol de partidas del presupuesto (solo id, padre y orden), en el orden en que se ve
function acrineoArbolSimple(array $ctx): array
{
    return acrineoOrdenArbol(array_map(fn($f) => ['id' => (int) $f['id'], 'padre_id' => $f['padre_id'] === null ? null : (int) $f['padre_id'], 'orden' => (int) $f['orden']],
        bd_filas('AW', 'select partida_id as id, padre_id, orden from acrineo_partidas where presupuesto_id = ?', [$ctx['id']])));
}

// Regenerar WBS: 1, 1.1, 1.2… según el árbol actual. Regresa cuántas cambiaron
function acrineoRegenerarWbs(array $ctx, string $usuario): int
{
    acrineoPartidaWbsExigir();
    $arbol = acrineoArbolSimple($ctx);
    return acrineoTransaccion(function () use ($ctx, $arbol, $usuario) {
        $n = 0;
        foreach (acrineoWbsArbol($arbol) as $id => $wbs) {
            $n += bd_ejecutar('AW', 'update acrineo_partidas set wbs = ? where partida_id = ? and wbs is distinct from ?', [$wbs, $id, $wbs]);
        }
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [['Regeneró el WBS de las partidas', null, "$n partida(s)"]]);
        return $n;
    });
}

// Renumerar renglón: las partidas en el orden del árbol, de $paso en $paso desde $inicio
function acrineoRenumerarRenglon(array $ctx, int $inicio, int $paso, string $usuario): int
{
    acrineoPartidaWbsExigir();
    if ($inicio < 0 || $inicio > 1000000 || $paso < 1 || $paso > 1000) throw new AcrineoError('Revisa el renglón inicial (0 a 1,000,000) y el incremento (1 a 1,000).', 422);
    $arbol = acrineoArbolSimple($ctx);
    return acrineoTransaccion(function () use ($ctx, $arbol, $inicio, $paso, $usuario) {
        foreach ($arbol as $i => $p) {
            $r = $inicio + $i * $paso;
            bd_ejecutar('AW', 'update acrineo_partidas set renglon = ? where partida_id = ? and renglon is distinct from ?', [$r, $p['id'], $r]);
        }
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [['Renumeró el renglón de las partidas', null, "desde $inicio, de $paso en $paso"]]);
        return count($arbol);
    });
}

// Aplicar expresión: cambia las cantidades de los conceptos de la partida (con sus subpartidas) o de todo el presupuesto
//   operacion: multiplicar | dividir | sumar | restar | igualar
function acrineoAplicarExpresion(array $ctx, ?int $partidaId, string $operacion, $valor, string $usuario): array
{
    if (!in_array($operacion, ['multiplicar', 'dividir', 'sumar', 'restar', 'igualar'], true)) throw new AcrineoError('Operación no válida.', 422);
    $v = trim(str_replace(',', '', (string) ($valor ?? '')));
    if (!is_numeric($v) || abs((float) $v) > 999999999) throw new AcrineoError('Revisa el valor.', 422, ['valor' => 'Escribe un número.']);
    $v = (float) $v;
    if ($operacion === 'dividir' && $v == 0.0) throw new AcrineoError('No se puede dividir entre cero.', 422, ['valor' => 'No se puede dividir entre cero.']);
    if (in_array($operacion, ['igualar'], true) && $v < 0) throw new AcrineoError('La cantidad no puede ser negativa.', 422, ['valor' => 'La cantidad no puede ser negativa.']);
    $partida = $partidaId ? acrineoPartidaFila($ctx, $partidaId) : null;
    $ids = null;
    if ($partida) {
        $hijos = [];
        foreach (bd_filas('AW', 'select partida_id, padre_id from acrineo_partidas where presupuesto_id = ?', [$ctx['id']]) as $f) {
            if ($f['padre_id'] !== null) $hijos[(int) $f['padre_id']][] = (int) $f['partida_id'];
        }
        $ids = [$partidaId];
        for ($i = 0; $i < count($ids); $i++) foreach ($hijos[$ids[$i]] ?? [] as $h) $ids[] = $h;
    }
    $where = 'p.presupuesto_id = ?' . ($ids ? ' and r.partida_id in (' . implode(',', array_fill(0, count($ids), '?')) . ')' : '');
    $filas = bd_filas('AW', "select r.renglon_id, r.cantidad from acrineo_partida_conceptos r join acrineo_partidas p on p.partida_id = r.partida_id where $where",
        array_merge([$ctx['id']], $ids ?? []));
    return acrineoTransaccion(function () use ($ctx, $filas, $operacion, $v, $partida, $usuario) {
        $n = 0;
        foreach ($filas as $f) {
            $nueva = acrineoExpresionCantidad((float) $f['cantidad'], $operacion, $v, $ctx['dec_cantidades']);
            if (abs($nueva - (float) $f['cantidad']) < 1e-9) continue;
            bd_ejecutar('AW', 'update acrineo_partida_conceptos set cantidad = ? where renglon_id = ?', [$nueva, (int) $f['renglon_id']]);
            $n++;
        }
        $signo = ['multiplicar' => '×', 'dividir' => '÷', 'sumar' => '+', 'restar' => '−', 'igualar' => '='][$operacion];
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [['Aplicó expresión a las cantidades' . ($partida ? " de la partida {$partida['codigo']} y sus subpartidas" : ' de todo el presupuesto'),
            null, "cantidad $signo $v ($n concepto(s))"]]);
        acrineoActualizarTotales($ctx['id']);
        return ['cambiados' => $n, 'revisados' => count($filas)];
    });
}

// IVA del presupuesto (Datos de cálculo); 16 si no se ha capturado
function acrineoIvaPresupuesto(int $id): float
{
    $v = bd_valor('AW', 'select iva from acrineo_presupuesto_calculo where presupuesto_id = ?', [$id]);
    return $v === null || $v === false ? 16.0 : (float) $v;
}

// Quitar IVA incluido: para presupuestos capturados (o importados) con precios que YA traían el IVA. Divide entre
// (1 + IVA/100) el costo directo de cada concepto sin matriz y el precio fijo (P.A.) de todo el catálogo del presupuesto;
// el IVA se vuelve a sumar una sola vez en el renglón «IVA» de los reportes. Los conceptos con matriz no se tocan (su
// costo sale de sus insumos) y se regresan como omitidos. Si el % IVA de Datos de cálculo es 0, se deja el usado.
function acrineoQuitarIva(array $ctx, $pct, string $usuario): array
{
    $v = trim(str_replace([',', '%'], '', (string) ($pct ?? '')));
    if (!is_numeric($v) || (float) $v <= 0 || (float) $v > 100) throw new AcrineoError('Revisa el % de IVA.', 422, ['iva' => 'Un número mayor que 0 y hasta 100.']);
    $iva = round((float) $v, 2);
    $factor = 1 + $iva / 100;
    $filas = bd_filas('AW', 'select concepto_id, codigo, costo, costo_origen, precio_fijo from acrineo_conceptos where presupuesto_id = ?', [$ctx['id']]);
    return acrineoTransaccion(function () use ($ctx, $filas, $iva, $factor, $usuario) {
        $n = 0;
        $omitidos = [];
        foreach ($filas as $f) {
            $matriz = $f['costo_origen'] === 'matriz';
            $costo = $matriz ? (float) $f['costo'] : round((float) $f['costo'] / $factor, $ctx['dec_costos']);
            $fijo = $f['precio_fijo'] === null ? null : round((float) $f['precio_fijo'] / $factor, $ctx['dec_costos']);
            if ($matriz && $fijo === null) { $omitidos[] = $f['codigo']; continue; }
            bd_ejecutar('AW', 'update acrineo_conceptos set costo = ?, precio_fijo = ?, updated_at = now() where concepto_id = ?', [$costo, $fijo, (int) $f['concepto_id']]);
            $n++;
        }
        $k = bd_valor('AW', 'select iva from acrineo_presupuesto_calculo where presupuesto_id = ?', [$ctx['id']]);
        if ($k !== null && $k !== false && (float) $k == 0.0) bd_ejecutar('AW', 'update acrineo_presupuesto_calculo set iva = ? where presupuesto_id = ?', [$iva, $ctx['id']]);
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [['Quitó el IVA incluido en los costos de todo el presupuesto', null,
            "costo ÷ $factor ($n concepto(s)" . ($omitidos ? '; sin cambiar los de matriz: ' . implode(', ', array_slice($omitidos, 0, 20)) : '') . ')']]);
        acrineoActualizarTotales($ctx['id']);
        return ['cambiados' => $n, 'omitidos' => $omitidos, 'iva' => $iva];
    });
}

// Ajustar al total: el precio de venta del presupuesto (sin IVA) queda exactamente en $total. Sirve, por ejemplo, para
// meter un descuento o un total pactado. Todos los conceptos cambian en la misma proporción (acrineoAjustarConceptos):
//   Sin matriz: costo × factor · P.A.: precio fijo × factor
//   Con matriz: su costo (la matriz) no se toca; se le pone indirecto especial (su propio % de sobrecosto) para que su
//   precio cambie en la misma proporción (migración 039; sin ella, los de matriz no cambian).
// Los centavos que deja el redondeo se ajustan en un concepto (de preferencia uno con cantidad 1) para que dé exacto.
function acrineoAjustarTotal(array $ctx, $total, string $usuario): array
{
    $T = acrineoTotalAjuste($total);
    $id = (int) $ctx['id'];
    return acrineoTransaccion(function () use ($ctx, $T, $id, $usuario) {
        $renglones = function () use ($ctx, $id) { return acrineoRenglonesDe($ctx, 'p.presupuesto_id = ?', [$id]); };
        // Sin la migración 039 (indirecto especial) los conceptos con matriz se ajustan con el % de sobrecosto general
        if (!acrineoIndEspDisponible()) {
            $g = acrineoAjustarTotalGeneral($ctx, $T, $usuario);
            if ($g !== null) return $g;
        }
        $a = acrineoAjustarConceptos($ctx, $T, $renglones, [], 'del presupuesto');
        acrineoRegistrar($id, $usuario, 'HOJA', [['Ajustó el precio de venta del presupuesto al total', acrineoTextoValor($a['antes']), acrineoTextoValor($a['total'])
            . ' (factor ' . $a['factor'] . ", {$a['cambiados']} concepto(s)" . ($a['omitidos'] ? '; sin cambiar (matriz): ' . implode(', ', array_slice($a['omitidos'], 0, 20)) : '') . ')']]);
        acrineoActualizarTotales($id);
        unset($a['compartidos']);
        return $a;
    });
}

// Ajustar PARTIDA al total: el precio de venta de una partida (con sus subpartidas, sin IVA) queda exactamente en $total;
// las demás partidas no cambian. Los conceptos son del catálogo del presupuesto, así que solo se ajustan los que están
// ÚNICAMENTE en esta partida (o sus subpartidas); los que también usa otra partida se quedan igual y se avisan.
// Se ajustan igual que en Ajustar al total (acrineoAjustarConceptos).
function acrineoAjustarPartida(array $ctx, int $partidaId, $total, string $usuario): array
{
    $partida = acrineoPartidaFila($ctx, $partidaId);
    $T = acrineoTotalAjuste($total);
    $id = (int) $ctx['id'];
    // La partida y sus subpartidas
    $hijos = [];
    foreach (bd_filas('AW', 'select partida_id, padre_id from acrineo_partidas where presupuesto_id = ?', [$id]) as $f) {
        if ($f['padre_id'] !== null) $hijos[(int) $f['padre_id']][] = (int) $f['partida_id'];
    }
    $ids = [$partidaId];
    for ($i = 0; $i < count($ids); $i++) foreach ($hijos[$ids[$i]] ?? [] as $h) $ids[] = $h;
    $en = implode(',', array_map('intval', $ids));

    return acrineoTransaccion(function () use ($ctx, $partida, $T, $id, $en, $usuario) {
        $renglones = function () use ($ctx, $id, $en) { return acrineoRenglonesDe($ctx, "p.presupuesto_id = ? and r.partida_id in ($en)", [$id]); };
        // Conceptos que también están en otra partida: no se tocan
        $fuera = [];
        foreach (bd_filas('AW', "select distinct r.concepto_id from acrineo_partida_conceptos r join acrineo_partidas p on p.partida_id = r.partida_id
                                  where p.presupuesto_id = ? and r.partida_id not in ($en)", [$id]) as $f) $fuera[(int) $f['concepto_id']] = true;
        $a = acrineoAjustarConceptos($ctx, $T, $renglones, $fuera, "de la partida {$partida['codigo']}");
        acrineoRegistrar($id, $usuario, 'HOJA', [["Ajustó la partida {$partida['codigo']} al total", acrineoTextoValor($a['antes']), acrineoTextoValor($a['total'])
            . ' (factor ' . $a['factor'] . ", {$a['cambiados']} concepto(s)"
            . ($a['compartidos'] ? '; sin cambiar por estar en otras partidas: ' . implode(', ', array_slice($a['compartidos'], 0, 20)) : '')
            . ($a['omitidos'] ? '; sin cambiar (matriz): ' . implode(', ', array_slice($a['omitidos'], 0, 20)) : '') . ')']]);
        acrineoActualizarTotales($id);
        return ['partida' => $partida['codigo']] + $a;
    });
}

// Ajustar al total sin indirecto especial (falta la migración 039) cuando hay conceptos con matriz: todos los precios
// que usan el % de sobrecosto general cambian en la misma proporción si se cambia ese %: (1 + s') = (1 + s) × factor.
// Los de P.A. multiplican su precio fijo. Los centavos del redondeo se acomodan en un concepto sin matriz si hay.
// Regresa null si no hay conceptos con matriz que ajustar (entonces se ajusta como siempre). Va dentro de la transacción.
function acrineoAjustarTotalGeneral(array $ctx, float $T, string $usuario): ?array
{
    $id = (int) $ctx['id'];
    $dec = (int) $ctx['dec_costos'];
    $rs = acrineoRenglonesDe($ctx, 'p.presupuesto_id = ?', [$id]);
    if (!$rs) throw new AcrineoError('El presupuesto no tiene conceptos.', 422);
    $conMatriz = false;
    $antes = $pa = $costoGeneral = 0.0;
    foreach ($rs as $r) {
        $antes += $r['importe'];
        if ($r['precio_alzado']) { $pa += $r['importe']; continue; }
        $costoGeneral += $r['importe_costo'];
        if ($r['matriz'] && $r['costo'] > 0) $conMatriz = true;
    }
    $antes = round($antes, 2);
    if (!$conMatriz || $costoGeneral <= 0 || $antes <= 0) return null;
    $f = $T / $antes;
    // P.A.: precio fijo × factor
    $vistos = [];
    foreach ($rs as $r) {
        if (!$r['precio_alzado'] || isset($vistos[$r['concepto_id']])) continue;
        $vistos[$r['concepto_id']] = true;
        bd_ejecutar('AW', 'update acrineo_conceptos set precio_fijo = ?, updated_at = now() where concepto_id = ?', [round((float) $r['precio_fijo'] * $f, $dec), $r['concepto_id']]);
    }
    $nuevo = round((($T - $pa * $f) / $costoGeneral - 1) * 100, 4);
    if ($nuevo <= 0) throw new AcrineoError('Con ese total el % de sobrecosto quedaría en ' . number_format($nuevo, 2) . ' % (debe ser mayor que 0): el total es menor que el costo directo.', 422, ['total' => 'Muy bajo.']);
    if ($nuevo > 1000) throw new AcrineoError('Con ese total el % de sobrecosto quedaría arriba de 1000 %.', 422, ['total' => 'Muy alto.']);
    $anterior = (float) $ctx['sobrecosto_pct'];
    bd_ejecutar('AW', 'update acrineo_presupuestos set sobrecosto_pct = ?, updated_at = now(), updated_by = ?, version = version + 1 where presupuesto_id = ?',
        [$nuevo, mb_substr($usuario, 0, 50), $id]);
    $ctx2 = acrineoHojaContexto($id);
    $renglones = function () use ($ctx2, $id) { return acrineoRenglonesDe($ctx2, 'p.presupuesto_id = ?', [$id]); };
    $suma = function (array $rs) { $s = 0.0; foreach ($rs as $r) $s += $r['importe']; return round($s, 2); };
    // Centavos: en un concepto sin matriz (o P.A.), si hay
    $hayLibre = false;
    foreach ($renglones() as $r) if (!$r['matriz'] || $r['precio_alzado']) { $hayLibre = true; break; }
    if ($hayLibre && abs($T - $suma($renglones())) >= 0.005) {
        try { acrineoAjustarConceptos($ctx2, $T, $renglones, [], 'del presupuesto'); } catch (AcrineoError $e) { /* se queda la diferencia */ }
    }
    $despues = $suma($renglones());
    acrineoRegistrar($id, $usuario, 'HOJA', [['Ajustó el precio de venta del presupuesto al total', acrineoTextoValor($antes), acrineoTextoValor($despues)
        . ' (% de sobrecosto ' . acrineoTextoValor($anterior) . ' → ' . acrineoTextoValor($nuevo) . '; factor ' . round($f, 6) . ')']]);
    acrineoActualizarTotales($id);
    return ['antes' => $antes, 'total' => $despues, 'diferencia' => round($T - $despues, 2), 'factor' => round($f, 6),
            'cambiados' => count(array_unique(array_column($rs, 'concepto_id'))), 'omitidos' => [],
            'sobrecosto' => ['antes' => $anterior, 'despues' => $nuevo]];
}

function acrineoTotalAjuste($total): float
{
    $v = trim(str_replace([',', '$', ' '], '', (string) ($total ?? '')));
    if (!is_numeric($v) || (float) $v <= 0 || (float) $v > 1e12) throw new AcrineoError('Revisa el total.', 422, ['total' => 'Un importe mayor que 0.']);
    return round((float) $v, 2);
}

// Lleva a $T la suma de los renglones que da $renglones(), multiplicando por el mismo factor los conceptos ajustables
// (los de $fuera no se tocan). Va dentro de una transacción. $quien: «del presupuesto», «de la partida A»…
function acrineoAjustarConceptos(array $ctx, float $T, callable $renglones, array $fuera, string $quien): array
{
    $dec = (int) $ctx['dec_costos'];
    $indEsp = acrineoIndEspDisponible();
    $suma = function (array $rs) { $s = 0.0; foreach ($rs as $r) $s += $r['importe']; return round($s, 2); };
    $ajustable = function (array $r) use ($fuera, $indEsp) {
        return !isset($fuera[$r['concepto_id']]) && (!$r['matriz'] || $r['precio_alzado'] || ($indEsp && $r['costo'] > 0));
    };
    // Precio unitario con matriz → su % de indirecto especial
    $pctPara = function (float $precio, float $costo) use ($quien) {
        $pct = round(($precio / $costo - 1) * 100, 4);
        if ($pct <= -100 || $pct > 1000) throw new AcrineoError("Con ese total, el % de sobrecosto de algún concepto $quien quedaría fuera de rango (de −99.9999 % a 1000 %).", 422, ['total' => 'Fuera de rango.']);
        return $pct;
    };

    $rs = $renglones();
    if (!$rs) throw new AcrineoError('No hay conceptos ' . $quien . '.', 422);
    $antes = $suma($rs);
    $fijo = 0.0;
    foreach ($rs as $r) if (!$ajustable($r)) $fijo += $r['importe'];
    $base = $antes - $fijo;
    if ($base <= 0) {
        $porque = $fuera ? ': todos se usan también en otras partidas' . ($indEsp ? '' : ' o tienen matriz') . '.'
            : ($indEsp ? ' (no tienen costo).' : ': todos tienen su costo de la matriz y falta aplicar la migración 039 (indirecto especial).');
        throw new AcrineoError("Ningún concepto $quien se puede ajustar$porque", 422);
    }
    $f = ($T - $fijo) / $base;
    if ($f <= 0) throw new AcrineoError('El total es menor que lo que suman los conceptos que no se pueden ajustar.', 422, ['total' => 'Muy bajo.']);

    $n = 0;
    $vistos = $compartidos = $sinCambio = [];
    foreach ($rs as $r) {
        $cid = $r['concepto_id'];
        if (isset($vistos[$cid])) continue;
        $vistos[$cid] = true;
        if (isset($fuera[$cid])) { $compartidos[] = $r['codigo']; continue; }
        if (!$ajustable($r)) { $sinCambio[] = $r['codigo']; continue; }
        if ($r['precio_alzado']) {
            bd_ejecutar('AW', 'update acrineo_conceptos set precio_fijo = ?, updated_at = now() where concepto_id = ?', [round((float) $r['precio_fijo'] * $f, $dec), $cid]);
        } elseif ($r['matriz']) {
            acrineoMarcarIndEsp($cid, $pctPara($r['precio'] * $f, $r['costo']));
        } else {
            $pf = $r['precio_fijo'] === null ? null : round($r['precio_fijo'] * $f, $dec);
            bd_ejecutar('AW', 'update acrineo_conceptos set costo = ?, precio_fijo = ?, updated_at = now() where concepto_id = ?', [round($r['costo'] * $f, $dec), $pf, $cid]);
        }
        $n++;
    }

    // Centavos del redondeo: en un concepto ajustable (cantidad total 1 si hay; si no, el de mayor importe)
    $descartados = [];
    for ($i = 0; $i < 8; $i++) {
        $rs = $renglones();
        $dif = round($T - $suma($rs), 2);
        if (abs($dif) < 0.005) break;
        $grupos = [];
        foreach ($rs as $r) {
            if (!$ajustable($r) || isset($descartados[$r['concepto_id']])) continue;
            $g = &$grupos[$r['concepto_id']];
            $g = $g ?? ['q' => 0.0, 'imp' => 0.0, 'r' => $r];
            $g['q'] += $r['cantidad'];
            $g['imp'] += $r['importe'];
            unset($g);
        }
        $grupos = array_filter($grupos, function ($g) { return $g['q'] > 0; });
        if (!$grupos) break;
        uasort($grupos, function ($a, $b) {
            $ua = abs($a['q'] - 1) < 1e-9; $ub = abs($b['q'] - 1) < 1e-9;
            return $ua !== $ub ? ($ua ? -1 : 1) : ($b['imp'] <=> $a['imp']);
        });
        $cid = array_key_first($grupos);
        $g = $grupos[$cid];
        $r = $g['r'];
        if ($r['precio_alzado']) {
            $delta = round($dif / $g['q'], $dec);
            if ($delta == 0.0) { $descartados[$cid] = true; continue; }
            bd_ejecutar('AW', 'update acrineo_conceptos set precio_fijo = ?, updated_at = now() where concepto_id = ?', [round($r['precio_fijo'] + $delta, $dec), $cid]);
        } elseif ($r['matriz']) {
            $pct = $pctPara($r['precio'] + $dif / $g['q'], $r['costo']);
            if (abs($pct - (float) $r['sobrecosto_pct']) < 0.00005) { $descartados[$cid] = true; continue; }
            acrineoMarcarIndEsp($cid, $pct);
        } else {
            $delta = round($dif / $g['q'] / (1 + $r['sobrecosto_pct'] / 100), $dec);
            if ($delta == 0.0) { $descartados[$cid] = true; continue; }
            bd_ejecutar('AW', 'update acrineo_conceptos set costo = ?, updated_at = now() where concepto_id = ?', [round($r['costo'] + $delta, $dec), $cid]);
        }
    }
    $despues = $suma($renglones());
    return ['antes' => $antes, 'total' => $despues, 'diferencia' => round($T - $despues, 2), 'factor' => round($f, 6),
            'cambiados' => $n, 'compartidos' => $compartidos, 'omitidos' => $sinCambio];
}

// ---------- Conceptos de una partida ----------

// Guarda de una vez lo capturado en la cuadrícula de conceptos (modo edición):
//   filas: [{renglon_id?, codigo, descripcion, unidad, cantidad, costo}]  ·  quitar: [renglon_id…]
// Un código que ya está en el catálogo del presupuesto usa ese concepto (y actualiza su descripción, unidad y costo,
// que son los mismos en todas las partidas); uno nuevo se agrega al catálogo. Todo o nada.
function acrineoRenglonesGuardar(array $ctx, int $partidaId, array $filas, array $quitar, string $usuario): array
{
    $partida = acrineoPartidaFila($ctx, $partidaId);
    if (count($filas) > 500) throw new AcrineoError('Se pueden guardar hasta 500 renglones a la vez.', 422);
    $errores = [];
    $limpias = [];
    $codigos = [];
    foreach (array_values($filas) as $n => $f) {
        if (!is_array($f)) { $errores["filas.$n.codigo"] = 'Renglón no válido.'; continue; }
        $l = ['renglon_id' => isset($f['renglon_id']) && (int) $f['renglon_id'] > 0 ? (int) $f['renglon_id'] : null];
        foreach (['codigo' => ACRINEO_CAMPO_CODIGO, 'descripcion' => ACRINEO_CAMPO_DESC, 'unidad' => ACRINEO_CAMPO_UNIDAD,
                  'cantidad' => ACRINEO_CAMPO_CANTIDAD, 'costo' => ACRINEO_CAMPO_COSTO] as $k => $def) {
            [$v, $e] = acrineoValor($f[$k] ?? null, $def);
            if ($e) $errores["filas.$n.$k"] = $e;
            $l[$k] = $v;
        }
        if ($l['cantidad'] !== null) $l['cantidad'] = round($l['cantidad'], $ctx['dec_cantidades']);
        // P.A. = pendiente de analizar (si no viene, no se cambia)
        $l['pendiente'] = array_key_exists('pendiente_analizar', $f) ? in_array($f['pendiente_analizar'], [true, 1, '1', 'true'], true) : null;
        // P.A. (precio alzado): el precio unitario se captura fijo
        $l['precio_alzado'] = in_array($f['precio_alzado'] ?? false, [true, 1, '1', 'true'], true);
        $l['precio_fijo'] = null;
        if ($l['precio_alzado']) {
            [$pf, $e] = acrineoValor($f['precio_fijo'] ?? null, ACRINEO_CAMPO_COSTO);
            if ($e) $errores["filas.$n.precio_fijo"] = $e;
            $l['precio_fijo'] = $pf;
        }
        // Indirecto especial: % de sobrecosto propio del concepto (vacío = el general; si no viene, no se cambia)
        $l['ind_esp'] = array_key_exists('indirecto_especial_pct', $f);
        $l['ind_esp_pct'] = null;
        if ($l['ind_esp'] && trim((string) ($f['indirecto_especial_pct'] ?? '')) !== '') {
            [$pe, $e] = acrineoValor($f['indirecto_especial_pct'], ACRINEO_CAMPO_SOBRECOSTO);
            if ($e) $errores["filas.$n.indirecto_especial_pct"] = $e;
            $l['ind_esp_pct'] = $pe;
        }
        // URL (solo http/https) y Tipo del concepto (4 si no viene, como Neodata)
        [$l['url'], $e] = acrineoUrlConcepto($f['url'] ?? null);
        if ($e) $errores["filas.$n.url"] = $e;
        [$l['tipo'], $e] = acrineoValor(($f['tipo'] ?? '') === '' || ($f['tipo'] ?? null) === null ? 4 : $f['tipo'], ACRINEO_CAMPO_TIPO_CONCEPTO);
        if ($e) $errores["filas.$n.tipo"] = $e;
        if ($l['codigo'] !== null) {
            $k = mb_strtoupper($l['codigo']);
            if (isset($codigos[$k])) $errores["filas.$n.codigo"] = 'El código está repetido en la partida.';
            $codigos[$k] = true;
        }
        $limpias[$n] = $l;
    }
    if ($errores) throw new AcrineoError('Revisa los renglones marcados.', 422, $errores);
    $quitar = array_values(array_unique(array_filter(array_map('intval', $quitar), fn($x) => $x > 0)));

    acrineoTransaccion(function () use ($ctx, $partidaId, $partida, $limpias, $quitar, $usuario) {
        $actuales = [];
        foreach (bd_filas('AW', 'select renglon_id, concepto_id from acrineo_partida_conceptos where partida_id = ?', [$partidaId]) as $r) {
            $actuales[(int) $r['renglon_id']] = (int) $r['concepto_id'];
        }
        $errores = [];
        $resumen = ['agregados' => 0, 'modificados' => 0, 'quitados' => 0];
        foreach ($quitar as $rid) {
            if (!isset($actuales[$rid])) continue;
            bd_ejecutar('AW', 'delete from acrineo_partida_conceptos where renglon_id = ?', [$rid]);
            unset($actuales[$rid]);
            $resumen['quitados']++;
        }
        $orden = (int) bd_valor('AW', 'select coalesce(max(orden), -1) + 1 from acrineo_partida_conceptos where partida_id = ?', [$partidaId]);
        foreach ($limpias as $n => $l) {
            $existente = bd_fila('AW', 'select concepto_id from acrineo_conceptos where presupuesto_id = ? and upper(codigo) = ?', [$ctx['id'], mb_strtoupper($l['codigo'])]);
            if ($l['renglon_id'] !== null) {
                if (!isset($actuales[$l['renglon_id']])) { $errores["filas.$n.codigo"] = 'El renglón ya no existe; vuelve a cargar la partida.'; continue; }
                $cid = $actuales[$l['renglon_id']];
                if ($existente && (int) $existente['concepto_id'] !== $cid) { $errores["filas.$n.codigo"] = 'Ese código ya es de otro concepto del presupuesto.'; continue; }
                bd_ejecutar('AW', ACRINEO_SQL_CONCEPTO_CAMBIO . ', codigo = ? where concepto_id = ?',
                    [$l['descripcion'], $l['unidad'], $l['costo'], $l['precio_alzado'] ? 'true' : 'false', $l['precio_fijo'], $l['url'], $l['tipo'], $l['codigo'], $cid]);
                bd_ejecutar('AW', 'update acrineo_partida_conceptos set cantidad = ? where renglon_id = ?', [$l['cantidad'], $l['renglon_id']]);
                if ($l['pendiente'] !== null) acrineoMarcarPendiente($cid, $l['pendiente']);
                if ($l['ind_esp']) acrineoMarcarIndEsp($cid, $l['ind_esp_pct']);
                $resumen['modificados']++;
                continue;
            }
            if ($existente) {
                $cid = (int) $existente['concepto_id'];
                if (in_array($cid, $actuales, true)) { $errores["filas.$n.codigo"] = 'Ese concepto ya está en esta partida.'; continue; }
                bd_ejecutar('AW', ACRINEO_SQL_CONCEPTO_CAMBIO . ' where concepto_id = ?',
                    [$l['descripcion'], $l['unidad'], $l['costo'], $l['precio_alzado'] ? 'true' : 'false', $l['precio_fijo'], $l['url'], $l['tipo'], $cid]);
            } else {
                $cid = bd_insertar('AW', 'acrineo_conceptos', 'concepto_id', ['presupuesto_id' => $ctx['id'], 'codigo' => $l['codigo'],
                    'descripcion' => $l['descripcion'], 'unidad' => $l['unidad'], 'costo' => $l['costo'],
                    'precio_alzado' => $l['precio_alzado'] ? 'true' : 'false', 'precio_fijo' => $l['precio_fijo'], 'url' => $l['url'], 'tipo' => $l['tipo']]);
            }
            if ($l['pendiente'] !== null) acrineoMarcarPendiente($cid, $l['pendiente']);
            if ($l['ind_esp']) acrineoMarcarIndEsp($cid, $l['ind_esp_pct']);
            $rid = bd_insertar('AW', 'acrineo_partida_conceptos', 'renglon_id', ['partida_id' => $partidaId, 'concepto_id' => $cid,
                'cantidad' => $l['cantidad'], 'orden' => $orden++]);
            $actuales[$rid] = $cid;
            $resumen['agregados']++;
        }
        if ($errores) throw new AcrineoError('Revisa los renglones marcados.', 422, $errores);
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [["Conceptos de la partida {$partida['codigo']}", null,
            "{$resumen['agregados']} agregados, {$resumen['modificados']} modificados, {$resumen['quitados']} quitados"]]);
        acrineoActualizarTotales($ctx['id']);
    });
    return acrineoRenglones($ctx, $partidaId);
}

// «Pendiente de analizar» de un concepto (encabezado de la matriz)
function acrineoConceptoPendiente(array $ctx, int $conceptoId, bool $si, string $usuario): void
{
    if (!acrineoPendienteDisponible()) throw new AcrineoError('Falta aplicar la migración 031 (pendiente de analizar).', 503);
    $c = acrineoConceptoFila($ctx, $conceptoId);
    acrineoMarcarPendiente($conceptoId, $si);
    acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [["Concepto {$c['codigo']}", $c['pendiente_analizar'] ? 'Pendiente de analizar' : 'Analizado', $si ? 'Pendiente de analizar' : 'Analizado']]);
}

// Copia conceptos del catálogo (abajo) a la partida: [{concepto_id, cantidad}]. Si ya estaba, se suma la cantidad.
function acrineoCopiarConceptos(array $ctx, int $partidaId, array $lista, string $usuario): int
{
    $partida = acrineoPartidaFila($ctx, $partidaId);
    $limpias = [];
    foreach ($lista as $n => $c) {
        $cid = (int) ($c['concepto_id'] ?? 0);
        [$cant, $e] = acrineoValor($c['cantidad'] ?? null, ACRINEO_CAMPO_CANTIDAD);
        if ($e || $cid <= 0) throw new AcrineoError('Revisa la cantidad a copiar.', 422, ["copiar.$cid" => $e ?: 'Concepto no válido.']);
        $limpias[$cid] = ($limpias[$cid] ?? 0) + round($cant, $ctx['dec_cantidades']);
    }
    if (!$limpias) throw new AcrineoError('Marca los conceptos que quieres copiar.', 422);
    return acrineoTransaccion(function () use ($ctx, $partidaId, $partida, $limpias, $usuario) {
        $validos = bd_filas('AW', 'select concepto_id from acrineo_conceptos where presupuesto_id = ? and concepto_id in ('
            . implode(',', array_fill(0, count($limpias), '?')) . ')', array_merge([$ctx['id']], array_keys($limpias)));
        if (count($validos) !== count($limpias)) throw new AcrineoError('Algún concepto ya no existe en el catálogo; vuelve a cargarlo.', 409);
        $orden = (int) bd_valor('AW', 'select coalesce(max(orden), -1) + 1 from acrineo_partida_conceptos where partida_id = ?', [$partidaId]);
        foreach ($limpias as $cid => $cant) {
            $n = bd_ejecutar('AW', 'update acrineo_partida_conceptos set cantidad = cantidad + ? where partida_id = ? and concepto_id = ?', [$cant, $partidaId, $cid]);
            if (!$n) bd_insertar('AW', 'acrineo_partida_conceptos', 'renglon_id', ['partida_id' => $partidaId, 'concepto_id' => $cid, 'cantidad' => $cant, 'orden' => $orden++]);
        }
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [["Copió conceptos a la partida {$partida['codigo']}", null, count($limpias) . ' concepto(s)']]);
        acrineoActualizarTotales($ctx['id']);
        return count($limpias);
    });
}

// «Enviar a presupuesto activo» desde otro presupuesto usado como MAESTRO (como Consultar maestro de Neodata):
// copia los conceptos marcados del maestro con TODA su matriz (y submatrices) a la partida. Si el presupuesto ya
// tiene un concepto con ese código, no se toca su matriz: solo se suma la cantidad en la partida.
// $lista: [{concepto_id (del maestro), cantidad}] · regresa ['nuevos' => n, 'existentes' => n]
function acrineoCopiarDeMaestro(array $ctx, int $partidaId, int $origenId, array $lista, string $usuario): array
{
    $partida = acrineoPartidaFila($ctx, $partidaId);
    if ($origenId <= 0 || $origenId === $ctx['id']) throw new AcrineoError('Elige otro presupuesto como maestro.', 422);
    $origen = bd_fila('AW', 'select codigo from acrineo_presupuestos where presupuesto_id = ? and deleted_at is null', [$origenId]);
    if (!$origen) throw new AcrineoError('El presupuesto maestro ya no existe.', 404);
    $limpias = [];
    foreach ($lista as $c) {
        $cid = (int) ($c['concepto_id'] ?? 0);
        [$cant, $e] = acrineoValor($c['cantidad'] ?? null, ACRINEO_CAMPO_CANTIDAD);
        if ($e || $cid <= 0) throw new AcrineoError('Revisa la cantidad a copiar.', 422, ["copiar.$cid" => $e ?: 'Concepto no válido.']);
        $limpias[$cid] = ($limpias[$cid] ?? 0) + round($cant, $ctx['dec_cantidades']);
    }
    if (!$limpias) throw new AcrineoError('Marca los conceptos del maestro que quieres copiar.', 422);
    $bool = fn($v) => is_bool($v) ? ($v ? 'true' : 'false') : $v;

    return acrineoTransaccion(function () use ($ctx, $partidaId, $partida, $origenId, $origen, $limpias, $usuario, $bool) {
        $conceptos = bd_filas('AW', 'select * from acrineo_conceptos where presupuesto_id = ? and concepto_id in ('
            . implode(',', array_fill(0, count($limpias), '?')) . ')', array_merge([$origenId], array_keys($limpias)));
        if (count($conceptos) !== count($limpias)) throw new AcrineoError('Algún concepto ya no existe en el maestro; vuelve a cargarlo.', 409);
        $orden = (int) bd_valor('AW', 'select coalesce(max(orden), -1) + 1 from acrineo_partida_conceptos where partida_id = ?', [$partidaId]);
        $r = ['nuevos' => 0, 'existentes' => 0];
        foreach ($conceptos as $c) {
            $cant = $limpias[(int) $c['concepto_id']];
            $ya = bd_valor('AW', 'select concepto_id from acrineo_conceptos where presupuesto_id = ? and upper(codigo) = ?', [$ctx['id'], mb_strtoupper($c['codigo'])]);
            if ($ya) {
                $cid = (int) $ya;
                $r['existentes']++;
            } else {
                $nuevo = $c;
                foreach (['concepto_id', 'created_at', 'updated_at'] as $k) unset($nuevo[$k]);
                $nuevo['presupuesto_id'] = $ctx['id'];
                $cid = bd_insertar('AW', 'acrineo_conceptos', 'concepto_id', array_map($bool, $nuevo));
                // Matriz completa: los renglones padre se insertan antes que sus submatrices (matriz_id ascendente)
                $mapa = [];
                foreach (bd_filas('AW', 'select * from acrineo_matriz where concepto_id = ? order by matriz_id', [(int) $c['concepto_id']]) as $m) {
                    $viejo = (int) $m['matriz_id'];
                    unset($m['matriz_id']);
                    $m['concepto_id'] = $cid;
                    if (array_key_exists('padre_id', $m) && $m['padre_id'] !== null) $m['padre_id'] = $mapa[(int) $m['padre_id']] ?? null;
                    $mapa[$viejo] = bd_insertar('AW', 'acrineo_matriz', 'matriz_id', array_map($bool, $m));
                }
                $r['nuevos']++;
            }
            $n = bd_ejecutar('AW', 'update acrineo_partida_conceptos set cantidad = cantidad + ? where partida_id = ? and concepto_id = ?', [$cant, $partidaId, $cid]);
            if (!$n) bd_insertar('AW', 'acrineo_partida_conceptos', 'renglon_id', ['partida_id' => $partidaId, 'concepto_id' => $cid, 'cantidad' => $cant, 'orden' => $orden++]);
        }
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [["Copió conceptos del maestro {$origen['codigo']} a la partida {$partida['codigo']}", null,
            "{$r['nuevos']} nuevo(s) con su matriz, {$r['existentes']} ya existían"]]);
        acrineoActualizarTotales($ctx['id']);
        return $r;
    });
}

// Quita un concepto del catálogo del presupuesto (solo si ninguna partida lo usa)
function acrineoConceptoEliminar(array $ctx, int $conceptoId, string $usuario): void
{
    $c = bd_fila('AW', 'select codigo, descripcion from acrineo_conceptos where concepto_id = ? and presupuesto_id = ?', [$conceptoId, $ctx['id']]);
    if (!$c) throw new AcrineoError('El concepto ya no existe.', 404);
    $usos = (int) bd_valor('AW', 'select count(*) from acrineo_partida_conceptos where concepto_id = ?', [$conceptoId]);
    if ($usos) throw new AcrineoError("El concepto {$c['codigo']} está en $usos partida(s); quítalo primero de ellas.", 409);
    acrineoTransaccion(function () use ($ctx, $conceptoId, $c, $usuario) {
        bd_ejecutar('AW', 'delete from acrineo_conceptos where concepto_id = ?', [$conceptoId]);
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [['Eliminó concepto del catálogo', "{$c['codigo']} · {$c['descripcion']}", null]]);
    });
}

function acrineoSobrecostoGuardar(array $ctx, $valor, string $usuario): void
{
    [$v, $e] = acrineoValor($valor, ACRINEO_CAMPO_SOBRECOSTO);
    if ($e) throw new AcrineoError('Revisa el % de sobrecosto.', 422, ['sobrecosto_pct' => $e]);
    // Obligatorio: el presupuesto siempre lleva sobrecosto (indirectos, financiamiento y utilidad)
    if ($v <= 0) throw new AcrineoError('El % de sobrecosto es obligatorio: debe ser mayor que 0.', 422, ['sobrecosto_pct' => 'El % de sobrecosto es obligatorio: debe ser mayor que 0.']);
    if (abs($v - $ctx['sobrecosto_pct']) < 0.00005) return;
    acrineoTransaccion(function () use ($ctx, $v, $usuario) {
        bd_ejecutar('AW', 'update acrineo_presupuestos set sobrecosto_pct = ?, updated_at = now(), updated_by = ?, version = version + 1 where presupuesto_id = ?',
            [$v, mb_substr($usuario, 0, 50), $ctx['id']]);
        acrineoRegistrar($ctx['id'], $usuario, 'MODIFICAR', [['% Sobrecosto', acrineoTextoValor($ctx['sobrecosto_pct']), acrineoTextoValor($v)]]);
        acrineoActualizarTotales($ctx['id']);
    });
}

// Recalcula y guarda el costo directo y el precio de venta del presupuesto (columnas del catálogo)
function acrineoActualizarTotales(int $id): void
{
    $ctx = acrineoHojaContexto($id);
    $costo = $venta = 0.0;
    foreach (acrineoRenglonesDe($ctx, 'p.presupuesto_id = ?', [$id]) as $r) { $costo += $r['importe_costo']; $venta += $r['importe']; }
    bd_ejecutar('AW', 'update acrineo_presupuestos set costo_directo = ?, precio_venta = ?, updated_at = now() where presupuesto_id = ?',
        [round($costo, 2), round($venta, 2), $id]);
}

function acrineoTransaccion(callable $fn)
{
    $pdo = bd_pdo('AW');
    if ($pdo->inTransaction()) return $fn();
    $pdo->beginTransaction();
    try {
        $r = $fn();
        $pdo->commit();
        return $r;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

// ---------- Matriz de precio unitario ----------

function acrineoConceptoFila(array $ctx, int $conceptoId): array
{
    $c = bd_fila('AW', 'select concepto_id, codigo, descripcion, unidad, costo, costo_origen, precio_alzado, precio_fijo, url, tipo, ' . acrineoColPendiente() . acrineoColIndEsp() . '
                          from acrineo_conceptos c where concepto_id = ? and presupuesto_id = ?', [$conceptoId, $ctx['id']]);
    if (!$c) throw new AcrineoError('El concepto ya no existe.', 404);
    $c['concepto_id'] = (int) $c['concepto_id'];
    acrineoTiparConcepto($c, $ctx);
    return $c;
}

// ¿Ya está la migración 029 (matriz de un insumo de la matriz)?
function acrineoSubmatrizDisponible(): bool
{
    static $si = null;
    if ($si === null) $si = bd_tiene_columna('AW', 'acrineo_matriz', 'padre_id');
    return $si;
}

// Renglones de un nivel de la matriz: el del concepto ($padreId null) o la submatriz del renglón $padreId.
// Cada uno trae «hijos»: cuántos renglones tiene su propia submatriz (su costo sale de ella).
function acrineoMatrizNivel(int $conceptoId, ?int $padreId): array
{
    if (!acrineoSubmatrizDisponible()) {
        return bd_filas('AW', 'select matriz_id, insumo_id, tipo, codigo, descripcion, unidad, base, cantidad, desperdicio_pct, costo, 0 as hijos
                                 from acrineo_matriz where concepto_id = ? order by orden, matriz_id', [$conceptoId]);
    }
    $op = acrineoMatrizOperadorDisponible() ? 'm.operador, m.divisor' : "'*' as operador, null as divisor";
    return bd_filas('AW', "select m.matriz_id, m.insumo_id, m.tipo, m.codigo, m.descripcion, m.unidad, m.base, m.cantidad, m.desperdicio_pct, m.costo, $op,
                                  (select count(*) from acrineo_matriz h where h.padre_id = m.matriz_id) as hijos
                             from acrineo_matriz m where m.concepto_id = ? and m.padre_id is not distinct from cast(? as bigint)
                            order by m.orden, m.matriz_id", [$conceptoId, $padreId]);
}

// Renglones desde el concepto hasta $padreId (para «Código: 50450 -> B12»): [{matriz_id, codigo, descripcion, unidad}]
function acrineoMatrizRuta(int $conceptoId, ?int $padreId): array
{
    $ruta = [];
    while ($padreId) {
        $r = bd_fila('AW', 'select matriz_id, padre_id, codigo, descripcion, unidad from acrineo_matriz where matriz_id = ? and concepto_id = ?', [$padreId, $conceptoId]);
        if (!$r) throw new AcrineoError('El insumo de la matriz ya no existe.', 404);
        array_unshift($ruta, ['matriz_id' => (int) $r['matriz_id'], 'codigo' => $r['codigo'], 'descripcion' => $r['descripcion'], 'unidad' => $r['unidad']]);
        $padreId = $r['padre_id'] === null ? null : (int) $r['padre_id'];
        if (count($ruta) > 20) throw new AcrineoError('La matriz tiene demasiados niveles.', 422);
    }
    return $ruta;
}

// Matriz del concepto ya calculada (o la submatriz del renglón $padreId). Con $actualizar, el costo de los insumos
// del catálogo se toma del catálogo (precio vigente; la mano de obra con su FSR; los básicos con sus componentes)
// sin guardar: la ventana lo muestra y el usuario decide si lo guarda. Los renglones con submatriz no se actualizan.
function acrineoMatriz(array $ctx, int $conceptoId, bool $actualizar = false, ?int $padreId = null): array
{
    $concepto = acrineoConceptoFila($ctx, $conceptoId);
    if ($padreId && !acrineoSubmatrizDisponible()) throw new AcrineoError('Falta la migración 029 para abrir la matriz de un insumo.', 503);
    $ruta = acrineoMatrizRuta($conceptoId, $padreId);
    $filas = acrineoMatrizNivel($conceptoId, $padreId);
    foreach ($filas as &$f) {
        $f['hijos'] = (int) $f['hijos'];
        $f['matriz_id'] = (int) $f['matriz_id'];
        $f['insumo_id'] = $f['insumo_id'] === null ? null : (int) $f['insumo_id'];
        $f['tipo'] = trim($f['tipo']);
        foreach (['cantidad', 'desperdicio_pct', 'costo'] as $k) $f[$k] = (float) $f[$k];
        $f['base'] = $f['base'] ?: null;
        $f['operador'] = trim((string) ($f['operador'] ?? '*')) === '/' && ($f['divisor'] ?? null) !== null ? '/' : '*';
        $f['divisor'] = $f['operador'] === '/' ? (float) $f['divisor'] : null;
    }
    unset($f);
    $avisos = [];
    if ($actualizar) {
        $costos = acrineoCostosCatalogo(array_filter(array_column($filas, 'insumo_id')));
        foreach ($filas as &$f) {
            if (!$f['insumo_id'] || $f['base'] || $f['hijos']) continue;
            $c = $costos[$f['insumo_id']] ?? null;
            if ($c === null || $c['costo'] === null) {
                $avisos[] = ($f['codigo'] ?: $f['descripcion']) . ': ' . ($c ? 'sin precio (' . implode(', ', $c['faltan']) . ')' : 'ya no está en el catálogo');
                continue;
            }
            $f['costo'] = $c['costo'];
        }
        unset($f);
    }
    $calc = acrineoCalcularMatriz($filas, $ctx['dec_costos']);
    return ['concepto' => $concepto, 'filas' => $calc['filas'], 'totales' => $calc['totales'], 'total' => $calc['total'],
            'avisos' => $avisos, 'tipos' => acrineoTiposInsumo(), 'padre_id' => $padreId, 'ruta' => $ruta,
            'submatriz' => acrineoSubmatrizDisponible(),
            'extra' => function_exists('acrineoExtraDe') ? acrineoExtraDe($conceptoId) : null];   // imagen y plano (migración 052)
}

// Costo de catálogo de varios insumos con el motor del sistema (includes/pu.php): [insumo_id => ['costo', 'faltan']]
function acrineoCostosCatalogo(array $ids): array
{
    if (!$ids) return [];
    require_once ACRI_RAIZ . '/includes/pu.php';
    if (!puDisponible()) return [];
    [$insumos, $componentes] = puCargarCatalogo();
    $tc = puTiposCambio();
    $memo = [];
    $r = [];
    foreach (array_unique($ids) as $id) {
        if (!isset($insumos[$id])) continue;
        try {
            $r[$id] = puCostoInsumo((int) $id, $insumos, $componentes, $tc, $memo);
        } catch (Throwable $e) {
            $r[$id] = ['costo' => null, 'faltan' => [$e->getMessage()]];
        }
    }
    return $r;
}

// Búsqueda en el catálogo de insumos del sistema para la matriz (con el formato de la ventana de búsqueda)
function acrineoInsumosBuscar(string $q, int $pagina = 1, int $porPagina = 50): array
{
    require_once ACRI_RAIZ . '/includes/pu.php';
    if (!puDisponible()) throw new AcrineoError('El catálogo de insumos no está instalado (migración 004).', 503);
    $where = "i.estatus = 'A'";
    $params = [];
    if (trim($q) !== '') {
        $where .= ' and (i.clave ilike ? or i.descripcion ilike ? or i.familia ilike ?)';
        array_push($params, acrineoPatron($q), acrineoPatron($q), acrineoPatron($q));
    }
    $porPagina = max(1, min(100, $porPagina));
    $total = (int) bd_valor('AW', "select count(*) from insumos i where $where", $params);
    $filas = bd_filas('AW', "select i.insumo_id, i.clave, i.descripcion, i.tipo, u.clave as unidad from insumos i
                               join unidades u on u.unidad_id = i.unidad_id where $where order by i.descripcion, i.clave limit ? offset ?",
        array_merge($params, [$porPagina, (max(1, $pagina) - 1) * $porPagina]));
    $costos = acrineoCostosCatalogo(array_map(fn($f) => (int) $f['insumo_id'], $filas));
    $items = [];
    foreach ($filas as $f) {
        $id = (int) $f['insumo_id'];
        $tipo = trim($f['tipo']);
        $costo = $costos[$id]['costo'] ?? null;
        $items[] = ['id' => $id, 'nombre' => $f['clave'] . ' · ' . $f['descripcion'],
                    'extra' => (acrineoTiposInsumo()[$tipo] ?? $tipo) . ' · ' . $f['unidad'] . ' · ' . ($costo === null ? 'sin precio' : '$ ' . number_format($costo, 2)),
                    'datos' => ['insumo_id' => $id, 'tipo' => $tipo, 'codigo' => $f['clave'], 'descripcion' => $f['descripcion'],
                                'unidad' => $f['unidad'], 'costo' => $costo]];
    }
    return ['titulo' => 'Catálogo de insumos', 'extra_titulo' => 'Tipo · unidad · costo', 'items' => $items, 'total' => $total, 'alta' => false];
}

// Catálogo de insumos de la pestaña Matriz (abajo): código, descripción, unidad, tipo, costo vigente (con el motor
// del sistema), familia y el proveedor, fecha y moneda de su último precio vigente.
function acrineoInsumosTabla(string $q, int $pagina = 1, int $porPagina = 100, string $modo = 'contiene'): array
{
    require_once ACRI_RAIZ . '/includes/pu.php';
    if (!puDisponible()) throw new AcrineoError('El catálogo de insumos no está instalado (migración 004).', 503);
    $where = "i.estatus = 'A'";
    $params = [];
    if (trim($q) !== '') {
        $where .= ' and (i.clave ilike ? or i.descripcion ilike ? or i.familia ilike ? or u.clave ilike ?)';
        array_push($params, acrineoPatron($q, $modo), acrineoPatron($q, $modo), acrineoPatron($q, $modo), acrineoPatron($q, $modo));
    }
    $porPagina = max(1, min(200, $porPagina));
    $pagina = max(1, $pagina);
    $total = (int) bd_valor('AW', "select count(*) from insumos i join unidades u on u.unidad_id = i.unidad_id where $where", $params);
    $filas = bd_filas('AW', "select i.insumo_id, i.clave, i.descripcion, i.tipo, i.familia, i.clave_microsip, u.clave as unidad,
                                    p.proveedor, p.vigente_desde, p.moneda
                               from insumos i
                               join unidades u on u.unidad_id = i.unidad_id
                               left join lateral (select proveedor, vigente_desde, moneda from insumo_precios
                                                   where insumo_id = i.insumo_id and vigente_desde <= current_date
                                                   order by vigente_desde desc, precio_id desc limit 1) p on true
                              where $where order by i.clave, i.descripcion limit ? offset ?",
        array_merge($params, [$porPagina, ($pagina - 1) * $porPagina]));
    $costos = acrineoCostosCatalogo(array_map(fn($f) => (int) $f['insumo_id'], $filas));
    $items = [];
    foreach ($filas as $f) {
        $id = (int) $f['insumo_id'];
        $items[] = ['insumo_id' => $id, 'codigo' => $f['clave'], 'descripcion' => $f['descripcion'], 'tipo' => trim($f['tipo']),
                    'unidad' => $f['unidad'], 'costo' => $costos[$id]['costo'] ?? null, 'familia' => $f['familia'],
                    'proveedor' => $f['proveedor'], 'fecha' => $f['vigente_desde'], 'moneda' => $f['moneda'],
                    'clave_microsip' => $f['clave_microsip']];
    }
    return ['items' => $items, 'total' => $total, 'pagina' => $pagina, 'por_pagina' => $porPagina];
}

// Renglón de matriz con ese código, para llenar solo el renglón que se captura en otra matriz: primero el más
// reciente de este presupuesto, luego el de cualquier otro presupuesto vigente y al final el insumo del catálogo.
// Regresa { renglon: {tipo, codigo, descripcion, unidad, base, cantidad, desperdicio_pct, costo, insumo_id} | null, origen }
function acrineoRenglonPorCodigo(array $ctx, string $codigo): array
{
    $codigo = trim($codigo);
    if ($codigo === '' || mb_strlen($codigo) > 30) return ['renglon' => null, 'origen' => null];
    $f = bd_fila('AW', "select m.insumo_id, m.tipo, m.codigo, m.descripcion, m.unidad, m.base, m.cantidad, m.desperdicio_pct, m.costo,
                               c.codigo as concepto, p.presupuesto_id, p.codigo as presupuesto
                          from acrineo_matriz m
                          join acrineo_conceptos c on c.concepto_id = m.concepto_id
                          join acrineo_presupuestos p on p.presupuesto_id = c.presupuesto_id and p.deleted_at is null
                         where upper(btrim(m.codigo)) = upper(?)
                         order by (p.presupuesto_id = ?) desc, m.matriz_id desc limit 1", [$codigo, $ctx['id']]);
    if ($f) {
        $mismo = (int) $f['presupuesto_id'] === (int) $ctx['id'];
        return ['renglon' => [
            'insumo_id' => $f['insumo_id'] === null ? null : (int) $f['insumo_id'], 'tipo' => trim($f['tipo']), 'codigo' => trim((string) $f['codigo']),
            'descripcion' => $f['descripcion'], 'unidad' => (string) $f['unidad'], 'base' => (string) ($f['base'] ?? ''),
            'cantidad' => (float) $f['cantidad'], 'desperdicio_pct' => (float) $f['desperdicio_pct'], 'costo' => (float) $f['costo'],
        ], 'origen' => 'la matriz de ' . $f['concepto'] . ($mismo ? '' : ' (presupuesto ' . $f['presupuesto'] . ')')];
    }
    foreach (acrineoInsumosTabla($codigo, 1, 20, 'comienza')['items'] as $i) {
        if (mb_strtoupper(trim($i['codigo'])) !== mb_strtoupper($codigo)) continue;
        return ['renglon' => ['insumo_id' => $i['insumo_id'], 'tipo' => $i['tipo'], 'codigo' => $i['codigo'], 'descripcion' => $i['descripcion'],
                              'unidad' => $i['unidad'], 'base' => '', 'cantidad' => 1, 'desperdicio_pct' => 0, 'costo' => $i['costo'] ?? 0],
                'origen' => 'el catálogo de insumos'];
    }
    return ['renglon' => null, 'origen' => null];
}

// Guarda un nivel completo de la matriz: la del concepto ($padreId null) o la submatriz del renglón $padreId.
// Los renglones que traen su matriz_id se actualizan (y conservan su submatriz); los que faltan se borran (con la
// suya) y los nuevos se agregan. El costo de un renglón con submatriz es el total de ella, y el total sube nivel por
// nivel hasta el costo directo del concepto. Sin renglones en la del concepto, vuelve a costo capturado.
function acrineoMatrizGuardar(array $ctx, int $conceptoId, array $filas, string $usuario, ?int $padreId = null): array
{
    $antes = acrineoConceptoFila($ctx, $conceptoId);
    if ($padreId && !acrineoSubmatrizDisponible()) throw new AcrineoError('Falta la migración 029 para guardar la matriz de un insumo.', 503);
    $ruta = acrineoMatrizRuta($conceptoId, $padreId);
    $actuales = [];
    foreach (acrineoMatrizNivel($conceptoId, $padreId) as $r) $actuales[(int) $r['matriz_id']] = ['costo' => (float) $r['costo'], 'hijos' => (int) $r['hijos']];
    if (count($filas) > 300) throw new AcrineoError('Una matriz puede tener hasta 300 insumos.', 422);
    $errores = [];
    $limpias = [];
    foreach (array_values($filas) as $n => $f) {
        if (!is_array($f)) { $errores["filas.$n.descripcion"] = 'Renglón no válido.'; continue; }
        $tipo = strtoupper(trim((string) ($f['tipo'] ?? '')));
        if (!isset(acrineoTiposInsumo()[$tipo])) $errores["filas.$n.tipo"] = 'Tipo no válido.';
        $base = in_array($f['base'] ?? null, ['pct_mo', 'pct_mat'], true) ? $f['base'] : null;
        $l = ['tipo' => $tipo, 'base' => $base, 'insumo_id' => (int) ($f['insumo_id'] ?? 0) ?: null];
        $mid = (int) ($f['matriz_id'] ?? 0);
        $l['_id'] = isset($actuales[$mid]) ? $mid : null;   // un matriz_id de otro nivel o ya borrado se agrega como nuevo
        $reglas = [
            'codigo'          => ['tipo' => 'texto', 'max' => 30],
            'descripcion'     => ['tipo' => 'texto', 'max' => 250, 'requerido' => true],
            'unidad'          => ACRINEO_CAMPO_UNIDAD,
            'cantidad'        => $base ? ACRINEO_CAMPO_PCT : ACRINEO_CAMPO_CANTIDAD,
            'desperdicio_pct' => ['tipo' => 'decimal', 'min' => 0, 'max' => 99.9999, 'decimales' => 4],
            'costo'           => ACRINEO_CAMPO_COSTO,
        ];
        foreach ($reglas as $k => $def) {
            if ($base && ($k === 'costo' || $k === 'desperdicio_pct')) { $l[$k] = 0.0; continue; }
            [$v, $e] = acrineoValor($f[$k] ?? null, $def);
            if ($e) $errores["filas.$n.$k"] = $e;
            $l[$k] = $v;
        }
        $l['desperdicio_pct'] = (float) ($l['desperdicio_pct'] ?? 0);
        // Operador «/» (migración 048): la cantidad capturada divide al costo; se guarda la efectiva (1 ÷ divisor)
        if (acrineoMatrizOperadorDisponible()) {
            $l['operador'] = !$base && trim((string) ($f['operador'] ?? '*')) === '/' ? '/' : '*';
            $l['divisor'] = null;
            if ($l['operador'] === '/') {
                if (!isset($errores["filas.$n.cantidad"]) && (float) $l['cantidad'] <= 0) $errores["filas.$n.cantidad"] = 'Con el operador «/» la cantidad debe ser mayor que cero.';
                elseif ((float) $l['cantidad'] > 0) { $l['divisor'] = (float) $l['cantidad']; $l['cantidad'] = round(1 / $l['divisor'], 10); }
            }
        } elseif (trim((string) ($f['operador'] ?? '*')) === '/') {
            $errores["filas.$n.cantidad"] = 'Falta aplicar la migración 048 para usar el operador «/».';
        }
        // Con submatriz, el costo es el total de ella (no el que venga capturado)
        if ($l['_id'] && $actuales[$l['_id']]['hijos'] && !$base) $l['costo'] = $actuales[$l['_id']]['costo'];
        $limpias[] = $l;
    }
    if ($errores) throw new AcrineoError('Revisa los insumos marcados.', 422, $errores);
    // Un insumo del catálogo que ya no existe queda como renglón libre
    $ids = array_values(array_unique(array_filter(array_column($limpias, 'insumo_id'))));
    if ($ids) {
        $existen = array_map('intval', array_column(bd_filas('AW', 'select insumo_id from insumos where insumo_id in ('
            . implode(',', array_fill(0, count($ids), '?')) . ')', $ids), 'insumo_id'));
        foreach ($limpias as &$l) if ($l['insumo_id'] && !in_array($l['insumo_id'], $existen, true)) $l['insumo_id'] = null;
        unset($l);
    }
    $calc = acrineoCalcularMatriz($limpias, $ctx['dec_costos']);

    acrineoTransaccion(function () use ($ctx, $conceptoId, $padreId, $ruta, $limpias, $calc, $antes, $actuales, $usuario) {
        $quedan = array_filter(array_column($limpias, '_id'));
        foreach (array_keys($actuales) as $id) {
            if (!in_array($id, $quedan, true)) bd_ejecutar('AW', 'delete from acrineo_matriz where matriz_id = ?', [$id]);
        }
        foreach ($limpias as $n => $l) {
            $id = $l['_id'];
            unset($l['_id']);
            if ($id) {
                bd_ejecutar('AW', 'update acrineo_matriz set insumo_id = ?, tipo = ?, codigo = ?, descripcion = ?, unidad = ?, base = ?, cantidad = ?,
                                   desperdicio_pct = ?, costo = ?, orden = ? where matriz_id = ?',
                    [$l['insumo_id'], $l['tipo'], $l['codigo'], $l['descripcion'], $l['unidad'], $l['base'], $l['cantidad'], $l['desperdicio_pct'], $l['costo'], $n, $id]);
                if (array_key_exists('operador', $l)) bd_ejecutar('AW', 'update acrineo_matriz set operador = ?, divisor = ? where matriz_id = ?', [$l['operador'], $l['divisor'], $id]);
            } else {
                bd_insertar('AW', 'acrineo_matriz', 'matriz_id', ['concepto_id' => $conceptoId, 'orden' => $n] + ($padreId ? ['padre_id' => $padreId] : []) + $l);
            }
        }
        if ($padreId) {
            // Submatriz con renglones: el renglón padre toma su total y el total sube nivel por nivel hasta el concepto.
            // Si quedó vacía, el renglón padre conserva su costo (vuelve a capturarse a mano).
            if ($limpias) {
                $total = $calc['total'];
                $nivel = $padreId;
                while ($nivel) {
                    bd_ejecutar('AW', 'update acrineo_matriz set costo = ? where matriz_id = ?', [$total, $nivel]);
                    $arriba = bd_valor('AW', 'select padre_id from acrineo_matriz where matriz_id = ?', [$nivel]);
                    $nivel = $arriba === null || $arriba === false ? null : (int) $arriba;
                    $total = acrineoCalcularMatriz(acrineoMatrizNivel($conceptoId, $nivel), $ctx['dec_costos'])['total'];
                }
                bd_ejecutar('AW', "update acrineo_conceptos set costo = ?, costo_origen = 'matriz', updated_at = now() where concepto_id = ?", [$total, $conceptoId]);
            }
        } elseif ($limpias) {
            bd_ejecutar('AW', "update acrineo_conceptos set costo = ?, costo_origen = 'matriz', updated_at = now() where concepto_id = ?", [$calc['total'], $conceptoId]);
        } else {
            bd_ejecutar('AW', "update acrineo_conceptos set costo_origen = 'directo', updated_at = now() where concepto_id = ?", [$conceptoId]);
        }
        $donde = $ruta ? ' -> ' . implode(' -> ', array_map(fn($r) => $r['codigo'] ?: $r['descripcion'], $ruta)) : '';
        $nuevo = (float) bd_valor('AW', 'select costo from acrineo_conceptos where concepto_id = ?', [$conceptoId]);
        acrineoRegistrar($ctx['id'], $usuario, 'HOJA', [["Matriz del concepto {$antes['codigo']}$donde (" . count($limpias) . ' insumos) · costo directo',
            acrineoTextoValor($antes['costo']), acrineoTextoValor($nuevo)]]);
        acrineoActualizarTotales($ctx['id']);
    });
    return acrineoMatriz(acrineoHojaContexto($ctx['id']), $conceptoId, false, $padreId);
}
