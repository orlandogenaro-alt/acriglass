<?php
// ACRINEO · Búsqueda general (F8), como en Neodata PU Nube+: busca un texto en los conceptos de TODOS los presupuestos
// (y, si se pide, en los insumos de sus matrices) y dice en qué presupuesto está cada uno, con su costo.
// Desde el resultado se abre el presupuesto o la matriz del concepto.
require_once __DIR__ . '/presupuestos.php';

const ACRINEO_BUSQUEDA_LIMITE = 300;

// $q: texto · $modo: contiene | comienza · $insumos: también los insumos de las matrices
function acrineoBusquedaGeneral(string $q, string $modo = 'contiene', bool $insumos = false, ?string $usuario = null): array
{
    // Presupuestos compartidos solo con algunos (migración 041): no salen para los demás
    [$wa, $pa] = $usuario !== null && function_exists('acrineoWhereAcceso') ? acrineoWhereAcceso($usuario) : ['', []];
    $acc = $wa !== '' ? " and $wa" : '';
    $q = trim($q);
    if (mb_strlen($q) < 2) throw new AcrineoError('Escribe al menos 2 letras para buscar.', 422, ['q' => 'Mínimo 2 caracteres.']);
    $patron = acrineoPatron($q, $modo === 'comienza' ? 'comienza' : 'contiene');
    $limite = ACRINEO_BUSQUEDA_LIMITE + 1;

    $filas = bd_filas('AW', "select p.presupuesto_id, p.codigo as presupuesto, p.nombre as presupuesto_nombre, p.propietario,
                                    'concepto' as nivel, c.concepto_id, c.codigo, c.descripcion, c.unidad, c.costo, c.tipo::text as tipo,
                                    (c.costo_origen = 'matriz') as matriz,
                                    to_char(c.updated_at at time zone ?, 'YYYY-MM-DD') as fecha
                               from acrineo_conceptos c join acrineo_presupuestos p on p.presupuesto_id = c.presupuesto_id
                              where p.deleted_at is null and (c.codigo ilike ? or c.descripcion ilike ? or c.unidad ilike ?)$acc
                              order by p.codigo, c.codigo limit ?", array_merge([nube_zona(), $patron, $patron, $patron], $pa, [$limite]));
    if ($insumos && bd_tiene_tabla('AW', 'acrineo_matriz')) {
        $mas = bd_filas('AW', "select p.presupuesto_id, p.codigo as presupuesto, p.nombre as presupuesto_nombre, p.propietario,
                                      'insumo' as nivel, c.concepto_id, m.codigo, m.descripcion, m.unidad, m.costo, m.tipo,
                                      false as matriz, c.codigo as en_concepto, null as fecha, m.insumo_id
                                 from acrineo_matriz m join acrineo_conceptos c on c.concepto_id = m.concepto_id
                                 join acrineo_presupuestos p on p.presupuesto_id = c.presupuesto_id
                                where p.deleted_at is null and (m.codigo ilike ? or m.descripcion ilike ?)$acc
                                order by p.codigo, m.codigo limit ?", array_merge([$patron, $patron], $pa, [$limite]));
        $filas = array_merge($filas, $mas);
    }
    $mas = count($filas) > ACRINEO_BUSQUEDA_LIMITE;
    $filas = array_slice($filas, 0, ACRINEO_BUSQUEDA_LIMITE);
    // Fecha 1 / Fecha 2 (Neodata): en los insumos, la del último costo en pesos y en dólares del catálogo; en los
    // conceptos, Fecha 1 es su última modificación
    $fechas = acrineoFechasPrecios(array_map(fn($f) => $f['nivel'] === 'insumo' ? (int) ($f['insumo_id'] ?? 0) : 0, $filas));
    foreach ($filas as &$f) {
        $fc = $f['nivel'] === 'insumo' ? ($fechas[(int) ($f['insumo_id'] ?? 0)] ?? ['mxn' => null, 'usd' => null]) : ['mxn' => $f['fecha'], 'usd' => null];
        $f['fecha1'] = $fc['mxn'];
        $f['fecha2'] = $fc['usd'];
        unset($f['insumo_id']);
        $f['presupuesto_id'] = (int) $f['presupuesto_id'];
        $f['concepto_id'] = (int) $f['concepto_id'];
        $f['costo'] = (float) $f['costo'];
        $f['matriz'] = in_array($f['matriz'], [true, 't', 1, '1'], true);
        $f['en_concepto'] = $f['en_concepto'] ?? null;
    }
    unset($f);
    return ['items' => $filas, 'mas' => $mas, 'limite' => ACRINEO_BUSQUEDA_LIMITE];
}
