<?php
// ACRINEO · «Generar archivo de intercambio» (Opciones del presupuesto). Arma, con el presupuesto, las hojas del
// Xn_Presupuesto.xlsx de Neodata que lee «Recibir archivo de intercambio» (js/acrineo/importar-neodata.js):
//   N_Campos Generales · CatalogoGeneral · Partidas · Presupuesto · Matrices
// El navegador (js/acrineo/hoja-procesos.js) escribe el Excel y lo comprime como OBRA_d-m-aaaa_HrHMnM.zip.
// Como en Neodata, cada insumo y concepto es UN código del catálogo general:
//   - dos renglones con el mismo código pero distinta descripción, unidad, tipo, costo o submatriz salen como
//     CÓDIGO, CÓDIGO-2, CÓDIGO-3… (para que ninguno pierda sus datos); un renglón sin código toma «INS-n»
//   - el % de desperdicio se suma a la cantidad (Neodata no lo tiene aparte): cantidad × (1 + % desp.)
//   - «÷» sale con el operador «/» de Neodata; % de M.O. / % de materiales, como insumo de porcentaje (Tipo % 2 / 1)
//   - las submatrices (básicos, cuadrillas) salen en Matrices con el código de su renglón
require_once __DIR__ . '/hoja.php';

const ACRINEO_INTERCAMBIO_TIPOS = ['MAT' => 1, 'MO' => 2, 'EQ' => 3, 'HER' => 3, 'BAS' => 4, 'OTR' => 5];

function acrineoIntercambio(array $ctx): array
{
    $id = $ctx['id'];
    $dc = $ctx['dec_costos'];
    $p = bd_fila('AW', "select p.codigo, p.nombre, p.descripcion, p.direccion, p.colonia, p.codigo_postal, p.estado, p.observaciones,
                               l.numero_licitacion, l.lugar_celebracion, l.numero_convocatoria,
                               to_char(l.fecha_licitacion, 'YYYY-MM-DD') as fecha_licitacion, to_char(l.fecha_publicacion, 'YYYY-MM-DD') as fecha_publicacion,
                               to_char(l.fecha_inicio, 'YYYY-MM-DD') as fecha_inicio, l.dias,
                               k.iva, k.decimales_costos, k.decimales_cantidades, k.decimales_explosion
                          from acrineo_presupuestos p
                          left join acrineo_presupuesto_licitacion l on l.presupuesto_id = p.presupuesto_id
                          left join acrineo_presupuesto_calculo k on k.presupuesto_id = p.presupuesto_id
                         where p.presupuesto_id = ?", [$id]);
    $txt = fn($v) => trim((string) ($v ?? ''));
    $generales = [
        ['CodigoDeLaObra', 'Código de la obra', $txt($p['nombre']) ?: $p['codigo']],
        ['NombreDeLaObra', 'Nombre de la obra', $txt($p['descripcion']) ?: $txt($p['nombre'])],
        ['DireccionDeLaObra', 'Dirección de la obra', $txt($p['direccion'])],
        ['ColoniaDeLaObra', 'Colonia de la obra', $txt($p['colonia'])],
        ['CodigoPostalDeLaObra', 'Código postal de la obra', $txt($p['codigo_postal'])],
        ['EstadoDeLaObra', 'Estado de la obra', $txt($p['estado'])],
        ['ObservacionesObra', 'Observaciones', $txt($p['observaciones'])],
        ['NumeroDeConcurso', 'Número de concurso', $txt($p['numero_licitacion'])],
        ['DireccionDeConcurso', 'Lugar de celebración', $txt($p['lugar_celebracion'])],
        ['NumConvocatoria', 'Número de convocatoria', $txt($p['numero_convocatoria'])],
        ['FechaDeConcurso', 'Fecha de concurso', $txt($p['fecha_licitacion'])],
        ['FechaConvocatoria', 'Fecha de convocatoria', $txt($p['fecha_publicacion'])],
        ['FechaInicio', 'Fecha de inicio', $txt($p['fecha_inicio'])],
        ['PlazoCalculado', 'Plazo (días)', $p['dias'] === null ? '' : (int) $p['dias']],
        ['PorcentajeIvaPresupuesto', '% de IVA (fracción)', round((float) ($p['iva'] ?? $ctx['iva']) / 100, 6)],
        ['DecimalesRedondeo', 'Decimales de costos', (int) ($p['decimales_costos'] ?? $dc)],
        ['DecimalesRedondeoConceptos', 'Decimales de cantidades', (int) ($p['decimales_cantidades'] ?? $ctx['dec_cantidades'])],
        ['DecimalesRedondeoExplosion', 'Decimales de la explosión', (int) ($p['decimales_explosion'] ?? 8)],
    ];

    // ---- Catálogo general: un código por insumo/concepto distinto ----
    $catalogo = [];   // CÓDIGO (mayúsculas) => fila
    $firmas = [];     // CÓDIGO (mayúsculas) => firma de lo que representa
    $sinCodigo = 0;
    $registrar = function (string $codigo, string $firma, array $fila) use (&$catalogo, &$firmas, &$sinCodigo): array {
        $base = mb_substr(trim($codigo), 0, 30);
        if ($base === '') $base = 'INS-' . (++$sinCodigo);
        for ($n = 1; ; $n++) {
            $cod = $n === 1 ? $base : mb_substr($base, 0, 30 - strlen("-$n")) . "-$n";
            $K = mb_strtoupper($cod);
            if (!isset($firmas[$K])) { $firmas[$K] = $firma; $catalogo[$K] = ['codigo' => $cod] + $fila; return [$cod, true]; }
            if ($firmas[$K] === $firma) return [$cod, false];
        }
    };

    $conceptos = bd_filas('AW', 'select c.concepto_id, c.codigo, c.descripcion, c.unidad, c.costo, c.costo_origen, c.precio_alzado, c.precio_fijo, c.tipo'
        . acrineoColIndEsp() . ' from acrineo_conceptos c where c.presupuesto_id = ? order by c.codigo, c.concepto_id', [$id]);
    $codConcepto = [];   // concepto_id => código en el archivo
    $precio = [];        // concepto_id => precio unitario
    foreach ($conceptos as $c) {
        $cid = (int) $c['concepto_id'];
        $desc = $txt($c['descripcion']);
        [$codConcepto[$cid]] = $registrar($txt($c['codigo']), "C$cid", ['descripcion_completa' => $desc, 'descripcion' => mb_substr($desc, 0, 80),
            'unidad' => $txt($c['unidad']), 'tipo' => (int) $c['tipo'] ?: 4, 'pct' => 0, 'tipo_pct' => 0, 'costo' => round((float) $c['costo'], 6)]);
        $esp = in_array($c['indirecto_especial'] ?? false, [true, 't', 1, '1'], true) && $c['indirecto_especial_pct'] !== null;
        $precio[$cid] = acrineoPrecioConcepto((float) $c['costo'], $esp ? (float) $c['indirecto_especial_pct'] : $ctx['sobrecosto_pct'], $dc,
            in_array($c['precio_alzado'], [true, 't', 1, '1'], true), $c['precio_fijo'] === null ? null : (float) $c['precio_fijo']);
    }

    // ---- Matrices (con submatrices) ----
    $conOp = acrineoMatrizOperadorDisponible();
    $conPadre = acrineoSubmatrizDisponible();
    $porNivel = [];   // "concepto|padre" => [renglones en orden]
    foreach (bd_filas('AW', 'select m.matriz_id, m.concepto_id, ' . ($conPadre ? 'm.padre_id' : 'null as padre_id') . ', m.tipo, m.codigo, m.descripcion, m.unidad,
                              m.base, m.cantidad, m.desperdicio_pct, m.costo' . ($conOp ? ', m.operador, m.divisor' : ", '*' as operador, null as divisor") . '
                         from acrineo_matriz m join acrineo_conceptos c on c.concepto_id = m.concepto_id
                        where c.presupuesto_id = ? order by m.orden, m.matriz_id', [$id]) as $m) {
        $porNivel[$m['concepto_id'] . '|' . ($m['padre_id'] ?? '')][] = $m;
    }
    $matrices = [];
    $hechas = [];     // CÓDIGO M ya escrito
    // Firma de un nivel: lo que tiene cada renglón (con su submatriz), para saber si dos submatrices son la misma
    $firmaNivel = function (string $llave, int $prof) use (&$firmaNivel, $porNivel): string {
        if ($prof > 12) return '';
        $partes = [];
        foreach ($porNivel[$llave] ?? [] as $m) {
            $sub = isset($porNivel[$m['concepto_id'] . '|' . $m['matriz_id']]) ? $firmaNivel($m['concepto_id'] . '|' . $m['matriz_id'], $prof + 1) : '';
            $partes[] = implode('¦', [mb_strtoupper(trim((string) $m['codigo'])), trim((string) $m['tipo']), trim((string) $m['descripcion']), trim((string) $m['unidad']),
                $m['base'], (float) $m['cantidad'], (float) $m['desperdicio_pct'], $sub === '' ? round((float) $m['costo'], 6) : '', $m['operador'], $sub]);
        }
        return md5(implode("\n", $partes));
    };
    $escribirNivel = function (string $codigoM, string $llave, int $prof) use (&$escribirNivel, &$matrices, &$hechas, $porNivel, $registrar, $firmaNivel, $txt): void {
        if ($prof > 12) return;
        $hechas[mb_strtoupper($codigoM)] = true;
        $n = 0;
        foreach ($porNivel[$llave] ?? [] as $m) {
            $subLlave = $m['concepto_id'] . '|' . $m['matriz_id'];
            $tieneSub = isset($porNivel[$subLlave]);
            $tipo = trim((string) $m['tipo']);
            $tipoNeo = ACRINEO_INTERCAMBIO_TIPOS[$tipo] ?? 5;
            $desc = $txt($m['descripcion']);
            $base = $m['base'];
            $fila = ['descripcion_completa' => $desc, 'descripcion' => mb_substr($desc, 0, 80), 'unidad' => $txt($m['unidad']) ?: ($base ? '%' : ''), 'tipo' => $tipoNeo,
                     'pct' => $base ? 1 : 0, 'tipo_pct' => $base === 'pct_mo' ? 2 : ($base === 'pct_mat' ? 1 : 0), 'costo' => $base ? 0 : round((float) $m['costo'], 6)];
            $firma = $tieneSub ? 'M' . $firmaNivel($subLlave, $prof + 1)
                : implode('¦', [$tipo, $desc, mb_strtoupper($fila['unidad']), $base, $fila['costo']]);
            [$cod] = $registrar($txt($m['codigo']), $firma, $fila);
            // Cantidad como la entiende Neodata (el % de desperdicio va dentro)
            $factor = 1 + (float) $m['desperdicio_pct'] / 100;
            if ($base) { $op = '*'; $cant = (float) $m['cantidad'] / 100; }
            elseif ($m['operador'] === '/' && (float) $m['divisor'] > 0) { $op = '/'; $cant = (float) $m['divisor'] / $factor; }
            else { $op = '*'; $cant = (float) $m['cantidad'] * $factor; }
            $matrices[] = ['m' => $codigoM, 'i' => $cod, 'renglon' => ++$n, 'op' => $op, 'cantidad' => round($cant, 10)];
            if ($tieneSub && !isset($hechas[mb_strtoupper($cod)])) $escribirNivel($cod, $subLlave, $prof + 1);
        }
    };
    foreach ($conceptos as $c) {
        $cid = (int) $c['concepto_id'];
        if ($c['costo_origen'] === 'matriz' && isset($porNivel["$cid|"])) $escribirNivel($codConcepto[$cid], "$cid|", 0);
    }

    // ---- Partidas (WBS 1, 1.1, 1.2… en el orden del árbol) y Presupuesto (conceptos con su cantidad) ----
    $conWbs = acrineoPartidaWbsDisponible();
    $hijos = [];
    foreach (bd_filas('AW', 'select partida_id, padre_id, codigo, descripcion' . ($conWbs ? ', descripcion_corta' : ', null as descripcion_corta')
                          . ' from acrineo_partidas where presupuesto_id = ? order by orden, partida_id', [$id]) as $r) {
        $hijos[$r['padre_id'] ?? 0][] = $r;
    }
    $renglones = [];
    foreach (bd_filas('AW', 'select pc.partida_id, pc.concepto_id, pc.cantidad from acrineo_partida_conceptos pc
                               join acrineo_partidas p on p.partida_id = pc.partida_id
                              where p.presupuesto_id = ? order by pc.orden, pc.renglon_id', [$id]) as $r) {
        $renglones[(int) $r['partida_id']][] = $r;
    }
    $partidas = [];
    $presupuesto = [];
    $nPartida = $nConcepto = 0;
    $costoTotal = $precioTotal = 0.0;
    $costos = [];
    foreach ($conceptos as $c) $costos[(int) $c['concepto_id']] = (float) $c['costo'];
    $recorrer = function (int $padre, string $padreWbs, int $prof) use (&$recorrer, &$partidas, &$presupuesto, &$nPartida, &$nConcepto, &$costoTotal, &$precioTotal,
                                                                       $hijos, $renglones, $codConcepto, $costos, $precio, $txt): void {
        if ($prof > 30) return;
        foreach ($hijos[$padre] ?? [] as $k => $r) {
            $pid = (int) $r['partida_id'];
            $wbs = ($padreWbs === '' ? '' : "$padreWbs.") . ($k + 1);
            $desc = $txt($r['descripcion']);
            $partidas[] = ['padre_wbs' => $padreWbs, 'wbs' => $wbs, 'codigo' => $txt($r['codigo']), 'renglon' => ++$nPartida,
                           'descripcion' => $txt($r['descripcion_corta']) ?: mb_substr($desc, 0, 40), 'descripcion_larga' => $desc];
            foreach ($renglones[$pid] ?? [] as $rc) {
                $cid = (int) $rc['concepto_id'];
                if (!isset($codConcepto[$cid])) continue;
                $q = (float) $rc['cantidad'];
                $presupuesto[] = ['wbs' => $wbs, 'partida' => $txt($r['codigo']), 'codigo' => $codConcepto[$cid], 'renglon' => ++$nConcepto,
                                  'cantidad' => $q, 'costo' => $costos[$cid], 'precio' => $precio[$cid]];
                $costoTotal += $q * $costos[$cid];
                $precioTotal += $q * $precio[$cid];
            }
            $recorrer($pid, $wbs, $prof + 1);
        }
    };
    $recorrer(0, '', 0);

    return ['obra' => $txt($p['nombre']) ?: $p['codigo'], 'codigo' => $p['codigo'], 'generales' => $generales,
            'catalogo' => array_values($catalogo), 'partidas' => $partidas, 'presupuesto' => $presupuesto, 'matrices' => $matrices,
            'totales' => ['costo' => round($costoTotal, $dc), 'precio' => round($precioTotal, $dc)]];
}
