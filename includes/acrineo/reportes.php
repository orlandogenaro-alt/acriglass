<?php
// ACRINEO · «Imprimir reportes» (Opciones del Presupuesto › Reporte), como los reportes de Neodata:
//   presupuesto  · partidas con sus conceptos (código, concepto, unidad, cantidad, P.U., importe), subtotal, IVA y total con letra
//   analisis     · análisis de precios unitarios: la matriz de cada concepto por tipo de insumo, costo directo, sobrecosto y P.U.
//   explosion    · explosión de insumos de todo el presupuesto (con submatrices) por tipo de insumo
//   insumos, resumen_insumos, basicos, costos_horarios · reportes en «tabla» (columnas + grupos de renglones), que la
//   página pinta, imprime y exporta a Excel, Word y PowerPoint con el mismo código (y el diseñador oculta columnas)
// Los datos salen igual que en la hoja; la página acrineo-reporte.php los imprime (PDF) o los baja a Excel.
require_once __DIR__ . '/hoja.php';
require_once __DIR__ . '/calculo.php';
require_once __DIR__ . '/sobrecosto.php';
require_once __DIR__ . '/presupuestos.php';
require_once __DIR__ . '/tipos-insumo.php';
require_once __DIR__ . '/opciones.php';

const ACRINEO_REPORTES = [
    'presupuesto'     => 'Presupuesto',
    'analisis'        => 'Análisis de precios unitarios',
    'explosion'       => 'Explosión de insumos',
    'insumos'         => 'Insumos',
    'resumen_insumos' => 'Resumen de insumos',
    'basicos'         => 'Matrices de básicos',
    'costos_horarios' => 'Costos horarios',
];
// Reportes que son de todo el presupuesto (no se filtran por los conceptos marcados)
const ACRINEO_REPORTES_TODO = ['explosion', 'insumos', 'resumen_insumos', 'basicos', 'costos_horarios'];

// Orden de los tipos de insumo (el del catálogo de tipos; los desconocidos al final)
function acrineoReporteOrdenTipos(array &$grupos): void
{
    $orden = array_keys(acrineoTiposInsumo());
    $pos = fn($t) => array_search($t, $orden, true) === false ? 99 : array_search($t, $orden, true);
    uksort($grupos, fn($a, $b) => [$pos($a), $a] <=> [$pos($b), $b]);
}

// Insumos del presupuesto por tipo: código, descripción, unidad, costo, familia y proveedor (sin cantidades)
function acrineoReporteInsumos(array $ctx): array
{
    $tipos = acrineoTiposInsumo();
    $grupos = [];
    foreach (acrineoCatalogoPresupuesto($ctx, 'general')['insumos'] as $i) {
        $t = $i['tipo'];
        $d = (array) $i['datos'];
        $grupos[$t] = $grupos[$t] ?? ['nombre' => $tipos[$t] ?? $t, 'filas' => []];
        $grupos[$t]['filas'][] = [$i['codigo'], $i['descripcion'], $i['pct'] ? '%' : $i['unidad'], $i['pct'] ? null : (float) $i['costo'],
                                  $d['familia'] ?? '', $d['proveedor'] ?? '', $i['fecha'] ? substr((string) $i['fecha'], 0, 10) : ''];
    }
    acrineoReporteOrdenTipos($grupos);
    foreach ($grupos as &$g) usort($g['filas'], fn($a, $b) => strnatcasecmp((string) $a[0], (string) $b[0]));
    unset($g);
    return ['tabla' => [
        'columnas' => [['Código', 'texto', 12], ['Descripción', 'largo', 40], ['Unidad', 'texto', 7], ['Costo', 'dinero', 12],
                       ['Familia', 'texto', 10], ['Proveedor', 'texto', 12], ['Fecha', 'fecha', 7]],
        'grupos' => array_values($grupos),
    ]];
}

// Resumen de insumos: importe de la explosión por tipo de insumo y su % del total
function acrineoReporteResumenInsumos(array $ctx): array
{
    $exp = acrineoReporteExplosion($ctx);
    $filas = [];
    foreach ($exp['grupos'] as $g) {
        $filas[] = [$g['tipo'], $g['nombre'], count($g['insumos']), (float) $g['total'], $exp['total'] ? round($g['total'] / $exp['total'] * 100, 2) : 0.0];
    }
    return ['tabla' => [
        'columnas' => [['Tipo', 'texto', 10], ['Tipo de insumo', 'texto', 40], ['Insumos', 'entero', 12], ['Importe', 'dinero', 20], ['% del total', 'pct', 18]],
        'grupos' => [['nombre' => '', 'filas' => $filas]],
        'total' => $exp['total'], 'total_texto' => 'TOTAL DE INSUMOS', 'total_col' => 3,
    ]];
}

// Matrices de básicos: cada insumo que tiene su propia matriz (básicos, cuadrillas…) con sus componentes, una vez por código
function acrineoReporteBasicos(array $ctx): array
{
    $tipos = acrineoTiposInsumo();
    $grupos = [];
    $vistos = [];
    foreach (acrineoCalculoMatrices($ctx) as $niveles) {
        foreach ($niveles as $filas) {
            foreach ($filas as $f) {
                if (empty($niveles[$f['matriz_id']])) continue;
                $k = mb_strtoupper(trim((string) $f['codigo'])) ?: '#' . $f['matriz_id'];
                if (isset($vistos[$k])) continue;
                $vistos[$k] = true;
                $calc = acrineoCalcularMatriz($niveles[$f['matriz_id']], $ctx['dec_costos']);
                $comp = [];
                foreach ($calc['filas'] as $c) {
                    $comp[] = [$c['codigo'], $c['descripcion'], $c['base'] ? '%' : $c['unidad'], $tipos[$c['tipo']] ?? $c['tipo'],
                               $c['base'] ? null : (float) $c['costo'], (float) $c['cantidad'], (float) $c['importe']];
                }
                $grupos[] = ['nombre' => trim(($f['codigo'] ? $f['codigo'] . ' · ' : '') . $f['descripcion']), 'subtitulo' => 'Unidad: ' . ($f['unidad'] ?: '—'),
                             'filas' => $comp, 'total' => $calc['total'], 'total_texto' => 'Costo de ' . ($f['codigo'] ?: 'la matriz')];
            }
        }
    }
    usort($grupos, fn($a, $b) => strnatcasecmp($a['nombre'], $b['nombre']));
    return ['tabla' => [
        'columnas' => [['Código', 'texto', 12], ['Descripción', 'largo', 38], ['Unidad', 'texto', 7], ['Tipo', 'texto', 11],
                       ['Costo', 'dinero', 11], ['Cantidad', 'cantidad', 9], ['Importe', 'dinero', 12]],
        'grupos' => $grupos, 'total_col' => 6,
        'vacio' => 'Ningún insumo de las matrices tiene su propia matriz (básicos o cuadrillas).',
    ]];
}

// Costos horarios: cada máquina con datos de costo horario, sus elementos (activo, espera y reserva con los % de C.H.)
function acrineoReporteCostosHorarios(array $ctx): array
{
    $ch = acrineoChPresupuesto($ctx['id']);
    $grupos = [];
    foreach (acrineoCatalogoPresupuesto($ctx, 'EQ')['insumos'] as $i) {
        $d = (array) $i['datos'];
        $c = acrineoCostoHorario($d, $ch);
        if (!$c) continue;
        $filas = [];
        foreach ($c['elementos'] as $k => $v) {
            $p = $ch['parametros'][$k] ?? ['espera' => 0, 'reserva' => 0];
            $filas[] = [ACRINEO_CH_ELEMENTOS[$k][0] ?? $k, $v, (float) $p['espera'], round($v * $p['espera'] / 100, 6), (float) $p['reserva'], round($v * $p['reserva'] / 100, 6)];
        }
        $filas[] = ['TOTAL', $c['activo'], null, $c['espera'], null, $c['reserva']];
        $datos = array_filter(['Marca' => $d['marca'] ?? '', 'Modelo' => $d['modelo'] ?? '', 'Serie' => $d['serie'] ?? '', 'Potencia' => $d['potencia'] ?? '',
                               'Valor de adquisición' => isset($d['valor_adquisicion']) ? '$' . number_format((float) $d['valor_adquisicion'], 2) : '',
                               'Vida económica' => isset($d['vida_economica']) ? number_format((float) $d['vida_economica']) . ' h' : '']);
        $grupos[] = ['nombre' => trim(($i['codigo'] ? $i['codigo'] . ' · ' : '') . $i['descripcion']),
                     'subtitulo' => implode(' · ', array_map(fn($k, $v) => "$k: $v", array_keys($datos), $datos)), 'filas' => $filas];
    }
    return ['tabla' => [
        'columnas' => [['Elemento', 'texto', 30], ['Activo', 'dinero', 14], ['% Espera', 'pct', 10], ['Espera', 'dinero', 14], ['% Reserva', 'pct', 10], ['Reserva', 'dinero', 14]],
        'grupos' => $grupos,
        'vacio' => 'Ninguna máquina tiene datos de costo horario: captura su valor de adquisición y vida económica en Opciones › Maquinaria.',
    ]];
}

// Número entero con letra, en mayúsculas («MIL DOSCIENTOS»)
function acrineoNumeroConLetra(int $n): string
{
    $u = ['', 'UN', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE', 'DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE',
          'DIECISEIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE', 'VEINTE', 'VEINTIUN', 'VEINTIDOS', 'VEINTITRES', 'VEINTICUATRO', 'VEINTICINCO',
          'VEINTISEIS', 'VEINTISIETE', 'VEINTIOCHO', 'VEINTINUEVE'];
    $d = ['', '', '', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
    $c = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];
    $menorMil = function (int $x) use ($u, $d, $c): string {
        if ($x === 100) return 'CIEN';
        $t = $c[intdiv($x, 100)];
        $r = $x % 100;
        if ($r) $t .= ($t ? ' ' : '') . ($r < 30 ? $u[$r] : $d[intdiv($r, 10)] . ($r % 10 ? ' Y ' . $u[$r % 10] : ''));
        return $t;
    };
    if ($n <= 0) return 'CERO';
    $partes = [];
    $mill = intdiv($n, 1000000);
    $miles = intdiv($n, 1000) % 1000;
    $resto = $n % 1000;
    if ($mill) $partes[] = $mill === 1 ? 'UN MILLON' : acrineoNumeroConLetra($mill) . ' MILLONES';
    if ($miles) $partes[] = $miles === 1 ? 'MIL' : $menorMil($miles) . ' MIL';
    if ($resto) $partes[] = $menorMil($resto);
    return implode(' ', $partes);
}

// Importe con letra: «(MIL DOSCIENTOS PESOS 50/100 M.N.)»
function acrineoImporteConLetra(float $n): string
{
    $centavos = (int) round(max(0, $n) * 100);
    $entero = intdiv($centavos, 100);
    return '(' . acrineoNumeroConLetra($entero) . ($entero && $entero % 1000000 === 0 ? ' DE' : '') . ($entero === 1 ? ' PESO ' : ' PESOS ')
        . str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT) . '/100 M.N.)';
}

// Datos generales que van en el encabezado de los reportes
function acrineoReporteEncabezado(array $ctx): array
{
    $p = acrineoObtener($ctx['id']) ?? [];
    $pr = $p['presupuesto'] ?? [];
    $g = $p['generales'] ?? [];
    $lugar = implode(', ', array_filter([trim((string) ($pr['direccion'] ?? '')), trim((string) ($pr['colonia'] ?? '')),
                                         trim((string) ($pr['ciudad_nombre'] ?? '')), trim((string) ($pr['estado'] ?? ''))]));
    return [
        'codigo' => $ctx['codigo'], 'nombre' => $ctx['nombre'], 'descripcion' => (string) ($pr['descripcion'] ?? ''),
        'cliente' => (string) ($g['cliente_nombre'] ?? ''), 'contacto' => (string) ($g['contacto_cliente'] ?? ''),
        'empresa' => (string) ($g['empresa_nombre'] ?? ''), 'lugar' => $lugar,
        // «Lugar» del formato PRESUPUESTO DE OBRA: la ciudad (o el domicilio si no tiene ciudad)
        'ciudad' => trim((string) ($pr['ciudad_nombre'] ?? '')) !== '' ? trim((string) $pr['ciudad_nombre']) : $lugar,
        'iva_pct' => (float) ($p['calculo']['iva'] ?? 16), 'fecha' => date('Y-m-d'),
        'sobrecosto_pct' => $ctx['sobrecosto_pct'],
    ] + acrineoReporteCliente((int) ($g['cliente_id'] ?? 0));
}

// Domicilio, teléfono y correo del cliente (para el formato de cotización); vacíos si no hay cliente o no se pueden leer
function acrineoReporteCliente(int $clienteId): array
{
    $c = ['cliente_direccion' => '', 'cliente_telefono' => '', 'cliente_email' => ''];
    if (!$clienteId) return $c;
    try {
        $f = bd_fila('AW', 'select cl.direccion, cl.codigo_postal, ci.nombre as ciudad, cl.telefono, cl.email
                              from clientes cl left join ciudades ci on ci.ciudad_id = cl.ciudad_id where cl.cliente_id = ?', [$clienteId]);
    } catch (Throwable $e) {
        error_log('ACRINEO reporte cliente: ' . $e->getMessage());
        return $c;
    }
    if (!$f) return $c;
    $cp = trim((string) $f['codigo_postal']);
    $c['cliente_direccion'] = implode(' ', array_filter([trim((string) $f['direccion']), trim(($cp !== '' ? $cp . ' - ' : '') . trim((string) $f['ciudad']), ' -')]));
    $c['cliente_telefono'] = trim((string) $f['telefono']);
    $c['cliente_email'] = trim((string) $f['email']);
    return $c;
}

// $marcados: ids de concepto (vacío = todos)
function acrineoReporteFiltro(array $marcados): callable
{
    $ids = array_flip(array_map('intval', $marcados));
    return fn(int $conceptoId) => !$ids || isset($ids[$conceptoId]);
}

// Presupuesto: partidas (con nivel) y sus conceptos, importe de cada partida (con sus subpartidas) y totales
function acrineoReportePresupuesto(array $ctx, array $marcados = []): array
{
    $usa = acrineoReporteFiltro($marcados);
    $porPartida = [];
    foreach (acrineoRenglonesDe($ctx, 'p.presupuesto_id = ?', [$ctx['id']]) as $r) {
        if ($usa($r['concepto_id'])) $porPartida[$r['partida_id']][] = $r;
    }
    $partidas = acrineoPartidas($ctx);
    // Importe por partida con lo filtrado (los suyos más los de sus subpartidas)
    $propio = [];
    foreach ($porPartida as $pid => $rs) $propio[$pid] = array_sum(array_column($rs, 'importe'));
    $padre = array_column($partidas, 'padre_id', 'id');
    $total = [];
    foreach ($propio as $pid => $v) {
        for ($x = $pid; $x !== null; $x = $padre[$x] ?? null) $total[$x] = ($total[$x] ?? 0) + $v;
    }
    $salida = [];
    foreach ($partidas as $p) {
        if (!isset($total[$p['id']])) continue;   // sin conceptos (ni en sus subpartidas)
        $salida[] = [
            'id' => $p['id'], 'codigo' => $p['codigo'], 'descripcion' => $p['descripcion'], 'nivel' => $p['nivel'],
            'importe' => round($total[$p['id']] ?? 0, $ctx['dec_costos']),
            'conceptos' => array_map(fn($r) => ['codigo' => $r['codigo'], 'descripcion' => $r['descripcion'], 'unidad' => $r['unidad'],
                                                'cantidad' => $r['cantidad'], 'precio' => $r['precio'], 'importe' => $r['importe'], 'url' => $r['url']], $porPartida[$p['id']] ?? []),
        ];
    }
    $enc = acrineoReporteEncabezado($ctx);
    $subtotal = round(array_sum($propio), $ctx['dec_costos']);
    $iva = round($subtotal * $enc['iva_pct'] / 100, 2);
    return ['partidas' => $salida, 'subtotal' => $subtotal, 'iva_pct' => $enc['iva_pct'], 'iva' => $iva,
            'total' => round($subtotal + $iva, 2), 'letra' => acrineoImporteConLetra($subtotal + $iva)];
}

// Renglones del sobrecosto de un concepto: la cascada de factores (si son los que dan el % vigente) o un solo renglón
function acrineoReporteSobrecosto(float $cd, array $ctx, array $factores): array
{
    $dec = $ctx['dec_costos'];
    $d = acrineoSobrecostoDesglose($factores);
    if (array_sum($factores) > 0 && abs($d['sobrecosto_pct'] - $ctx['sobrecosto_pct']) < 0.00005) {
        $ind = $cd * $d['indirecto_total'] / 100;
        $s1 = $cd + $ind;
        $fin = $s1 * $factores['financiamiento'] / 100;
        $s2 = $s1 + $fin;
        $uti = $s2 * $factores['utilidad'] / 100;
        $s3 = $s2 + $uti;
        $car = $s3 * $factores['cargos_adicionales'] / 100;
        return [
            ['Indirectos', $d['indirecto_total'], round($ind, $dec)],
            ['Subtotal', null, round($s1, $dec)],
            ['Financiamiento', $factores['financiamiento'], round($fin, $dec)],
            ['Subtotal', null, round($s2, $dec)],
            ['Utilidad', $factores['utilidad'], round($uti, $dec)],
            ['Subtotal', null, round($s3, $dec)],
            ['Cargos adicionales', $factores['cargos_adicionales'], round($car, $dec)],
        ];
    }
    return $ctx['sobrecosto_pct'] ? [['Sobrecosto', $ctx['sobrecosto_pct'], round($cd * $ctx['sobrecosto_pct'] / 100, $dec)]] : [];
}

// Análisis de precios unitarios: un bloque por concepto (en el orden del presupuesto, sin repetir)
function acrineoReporteAnalisis(array $ctx, array $marcados = []): array
{
    $usa = acrineoReporteFiltro($marcados);
    $matrices = acrineoCalculoMatrices($ctx);
    $tipos = acrineoTiposInsumo();
    $factores = acrineoSobrecostoFactores($ctx)['factores'];
    $conceptos = [];
    foreach (acrineoPresupuestoCompletoRenglones($ctx) as $r) {
        $cid = $r['concepto_id'];
        if (!$usa($cid)) continue;
        if (isset($conceptos[$cid])) { $conceptos[$cid]['cantidad'] += $r['cantidad']; continue; }
        $grupos = [];
        if (isset($matrices[$cid][0])) {
            foreach (acrineoCalcularMatriz($matrices[$cid][0], $ctx['dec_costos'])['filas'] as $f) {
                $t = $f['tipo'];
                $grupos[$t] = $grupos[$t] ?? ['tipo' => $t, 'nombre' => $tipos[$t] ?? $t, 'filas' => [], 'total' => 0.0];
                $grupos[$t]['filas'][] = ['codigo' => $f['codigo'], 'descripcion' => $f['descripcion'], 'unidad' => $f['base'] ? '%' : $f['unidad'],
                                          'costo' => $f['base'] ? null : (float) $f['costo'], 'cantidad' => (float) $f['cantidad'],
                                          'desperdicio' => (float) $f['desperdicio_pct'], 'importe' => (float) $f['importe'],
                                          'analisis' => isset($matrices[$cid][$f['matriz_id']])];
                $grupos[$t]['total'] += (float) $f['importe'];
            }
        }
        $orden = array_keys($tipos);
        uksort($grupos, fn($a, $b) => [array_search($a, $orden, true) === false ? 99 : array_search($a, $orden, true), $a]
                                      <=> [array_search($b, $orden, true) === false ? 99 : array_search($b, $orden, true), $b]);
        foreach ($grupos as &$g) $g['total'] = round($g['total'], $ctx['dec_costos']);
        unset($g);
        $cd = (float) $r['costo'];
        $conceptos[$cid] = [
            'codigo' => $r['codigo'], 'descripcion' => $r['descripcion'], 'unidad' => $r['unidad'], 'cantidad' => $r['cantidad'],
            'partida' => $r['partida_codigo'], 'grupos' => array_values($grupos), 'costo_directo' => $cd,
            'sobrecosto' => $r['precio_alzado'] ? [] : (!empty($r['indirecto_especial'])
                ? [['Sobrecosto (indirecto especial)', $r['sobrecosto_pct'], round($cd * $r['sobrecosto_pct'] / 100, $ctx['dec_costos'])]]
                : acrineoReporteSobrecosto($cd, $ctx, $factores)),
            'precio_alzado' => $r['precio_alzado'], 'precio' => (float) $r['precio'], 'letra' => acrineoImporteConLetra((float) $r['precio']),
        ];
    }
    return ['conceptos' => array_values($conceptos)];
}

// Los renglones de todo el presupuesto en orden de partidas (con el código de su partida)
function acrineoPresupuestoCompletoRenglones(array $ctx): array
{
    $porPartida = [];
    foreach (acrineoRenglonesDe($ctx, 'p.presupuesto_id = ?', [$ctx['id']]) as $r) $porPartida[$r['partida_id']][] = $r;
    $filas = [];
    foreach (acrineoPartidas($ctx) as $p) {
        foreach ($porPartida[$p['id']] ?? [] as $r) { $r['partida_codigo'] = $p['codigo']; $filas[] = $r; }
    }
    return $filas;
}

// Explosión de insumos de todo el presupuesto, por tipo de insumo, con su total
function acrineoReporteExplosion(array $ctx): array
{
    $tipos = acrineoTiposInsumo();
    $grupos = [];
    foreach (acrineoExplosionAcoplada($ctx, '', 'contiene', 'insumos')['insumos'] as $i) {
        $t = $i['tipo'];
        $grupos[$t] = $grupos[$t] ?? ['tipo' => $t, 'nombre' => $tipos[$t] ?? $t, 'insumos' => [], 'total' => 0.0];
        $grupos[$t]['insumos'][] = ['codigo' => $i['codigo'], 'descripcion' => $i['descripcion'], 'unidad' => $i['unidad'], 'n' => $i['n'],
                                    'costo' => $i['pct'] ? null : $i['costo'], 'cantidad' => $i['pct'] ? null : $i['cantidad'], 'importe' => $i['importe']];
        $grupos[$t]['total'] += $i['importe'];
    }
    $orden = array_keys($tipos);
    uksort($grupos, fn($a, $b) => [array_search($a, $orden, true) === false ? 99 : array_search($a, $orden, true), $a]
                                  <=> [array_search($b, $orden, true) === false ? 99 : array_search($b, $orden, true), $b]);
    $total = 0.0;
    foreach ($grupos as &$g) { $g['total'] = round($g['total'], $ctx['dec_costos']); $total += $g['total']; }
    unset($g);
    return ['grupos' => array_values($grupos), 'total' => round($total, $ctx['dec_costos'])];
}

// Explosión de insumos de un solo concepto (menú de los conceptos › Explosión de insumos por concepto › PDF): lo mismo que
// muestra la ventana (opciones guardadas del Cálculo, cantidad del concepto en el presupuesto), por tipo de insumo
function acrineoReporteExplosionConcepto(array $ctx, int $conceptoId): array
{
    $x = acrineoExplosionConcepto($ctx, $conceptoId);
    $tipos = acrineoTiposInsumo();
    $grupos = [];
    foreach ($x['explosion']['items'] as $i) {
        $t = $i['tipo'];
        $grupos[$t] = $grupos[$t] ?? ['tipo' => $t, 'nombre' => $tipos[$t] ?? $t, 'insumos' => [], 'total' => 0.0];
        $grupos[$t]['insumos'][] = ['codigo' => $i['codigo'], 'descripcion' => $i['descripcion'], 'unidad' => $i['unidad'], 'n' => 0,
                                    'costo' => $i['pct'] ? null : $i['costo'], 'cantidad' => $i['pct'] ? null : $i['cantidad'], 'importe' => $i['importe']];
        $grupos[$t]['total'] += $i['importe'];
    }
    foreach ($grupos as &$g) $g['total'] = round($g['total'], $ctx['dec_costos']);
    unset($g);
    $c = $x['concepto'];
    return ['grupos' => array_values($grupos), 'total' => round((float) $x['explosion']['total'], $ctx['dec_costos']),
            'concepto' => ['codigo' => $c['codigo'], 'descripcion' => $c['descripcion'], 'unidad' => $c['unidad'] ?? ''],
            'moneda' => $x['moneda']['descripcion'] ?? ''];
}

// Explosión de insumos de la ventana «Resultado del cálculo» (botón PDF): todo el presupuesto o los conceptos marcados,
// en la moneda elegida, con las opciones guardadas del Cálculo. Lo mismo que muestra la ventana, por tipo de insumo.
function acrineoReporteExplosionCalculo(array $ctx, string $alcance, array $marcados, int $numMoneda): array
{
    $o = acrineoCalculoOpciones($ctx);
    $o['tipo_explosion'] = $alcance === 'marcados' && $marcados ? 'marcados' : 'todo';
    $o['explosion_x_concepto'] = false;
    $o['moneda'] = $numMoneda === 2 ? 2 : 1;
    $monedas = acrineoHojaMonedas($ctx['id']);
    $moneda = $monedas[$o['moneda'] - 1] ?? $monedas[0];
    $tc = $o['moneda'] === 2 ? max(0.000001, (float) $moneda['tipo_cambio']) : 1.0;
    $x = acrineoExplosion($ctx, acrineoCalculoMatrices($ctx), $o, $o['tipo_explosion'] === 'marcados' ? $marcados : [], $tc);
    $tipos = acrineoTiposInsumo();
    $grupos = [];
    foreach ($x['items'] as $i) {
        $t = $i['tipo'];
        $grupos[$t] = $grupos[$t] ?? ['tipo' => $t, 'nombre' => $tipos[$t] ?? $t, 'insumos' => [], 'total' => 0.0];
        $grupos[$t]['insumos'][] = ['codigo' => $i['codigo'], 'descripcion' => $i['descripcion'], 'unidad' => $i['unidad'], 'n' => 0,
                                    'costo' => $i['pct'] ? null : $i['costo'], 'cantidad' => $i['pct'] ? null : $i['cantidad'], 'importe' => $i['importe']];
        $grupos[$t]['total'] += $i['importe'];
    }
    foreach ($grupos as &$g) $g['total'] = round($g['total'], $ctx['dec_costos']);
    unset($g);
    $n = $o['tipo_explosion'] === 'marcados' ? count($marcados) : 0;
    return ['grupos' => array_values($grupos), 'total' => round((float) $x['total'], $ctx['dec_costos']),
            'subtitulo' => ($n ? $n . ' concepto' . ($n === 1 ? '' : 's') . ' marcado' . ($n === 1 ? '' : 's') : 'Todo el presupuesto') . ' · ' . ($moneda['descripcion'] ?? '')];
}

function acrineoReporte(array $ctx, string $tipo, array $marcados = [], int $concepto = 0, ?array $calculo = null): array
{
    if (!isset(ACRINEO_REPORTES[$tipo])) throw new AcrineoError('Ese reporte no existe.', 404);
    // Sin sobrecosto no sale el presupuesto ni los análisis de precios (el precio sería igual al costo)
    if (in_array($tipo, ['presupuesto', 'analisis'], true) && (float) $ctx['sobrecosto_pct'] <= 0) {
        throw new AcrineoError('Falta el % de sobrecosto del presupuesto: captúralo en la hoja (arriba a la derecha) o en Opciones › Sobrecosto (Ctrl+Shift+S) antes de imprimir.', 422);
    }
    if ($tipo === 'explosion' && $calculo !== null) {
        return ['tipo' => $tipo, 'titulo' => ACRINEO_REPORTES[$tipo], 'encabezado' => acrineoReporteEncabezado($ctx), 'marcados' => 0]
               + acrineoReporteExplosionCalculo($ctx, (string) ($calculo['alcance'] ?? 'todo'), $marcados, (int) ($calculo['moneda'] ?? 1));
    }
    if ($tipo === 'explosion' && $concepto > 0) {
        return ['tipo' => $tipo, 'titulo' => 'Explosión de insumos por concepto', 'encabezado' => acrineoReporteEncabezado($ctx), 'marcados' => 0]
               + acrineoReporteExplosionConcepto($ctx, $concepto);
    }
    $datos = match ($tipo) {
        'presupuesto' => acrineoReportePresupuesto($ctx, $marcados),
        'analisis'    => acrineoReporteAnalisis($ctx, $marcados),
        'explosion'   => acrineoReporteExplosion($ctx),
        'insumos'         => acrineoReporteInsumos($ctx),
        'resumen_insumos' => acrineoReporteResumenInsumos($ctx),
        'basicos'         => acrineoReporteBasicos($ctx),
        'costos_horarios' => acrineoReporteCostosHorarios($ctx),
    };
    if (in_array($tipo, ACRINEO_REPORTES_TODO, true)) $marcados = [];
    return ['tipo' => $tipo, 'titulo' => ACRINEO_REPORTES[$tipo], 'encabezado' => acrineoReporteEncabezado($ctx), 'marcados' => count($marcados)] + $datos;
}
