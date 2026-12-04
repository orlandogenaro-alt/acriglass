<?php
// ACRINEO · Ventana «Resumen» de la hoja del presupuesto (para dirección): cuánto cuesta el material, la mano de obra,
// cuántas visitas a la obra y cuánto se gana, lo presupuestado y lo real.
//   Presupuestado: explosión de insumos (material, mano de obra, equipo; la misma que ve la obra en 4-Explosion),
//                  factores del sobrecosto (indirectos, financiamiento, utilidad, cargos) y las visitas planeadas
//                  (migración 046, se capturan aquí mismo).
//   Real:          lo gastado en la obra ligada (salidas de material, mano de obra y gastos reales: obraGastoReal)
//                  más las compras y notas a mano de «Facturas y Easy-Glass»; lo facturado (Microsip, sin IVA) y
//                  las visitas anotadas en la Bitácora de la obra (notas de tipo «Visita»).
// js/acrineo/hoja-resumen.js · includes/acrineo/vistas/resumen.php · api/acrineo/presupuestos.php?recurso=resumen
require_once __DIR__ . '/obra.php';
require_once __DIR__ . '/sobrecosto.php';
require_once __DIR__ . '/../obra-gasto-real.php';

const ACRINEO_CAMPO_VISITAS = ['tipo' => 'entero', 'min' => 0, 'max' => 9999];

function acrineoVisitasDisponible(): bool
{
    return bd_tiene_columna('AW', 'acrineo_presupuestos', 'visitas_planeadas');
}

function acrineoResumen(int $id): array
{
    $ctx = acrineoHojaContexto($id);
    $avisos = [];
    $r2 = fn($v) => round((float) $v, 2);

    // ----- Presupuestado: costo directo por tipo de insumo -----
    $exp = acrineoObraExplosion($id);
    $t = $exp['totales'];
    $cd = (float) $ctx['costo_directo'];
    $venta = (float) $ctx['precio_venta'];
    // Lo que no cuadra entre la explosión y el costo directo guardado (redondeos, conceptos sin cantidad…)
    $otros = $cd - (float) $t['total'];
    if (abs($otros) < 1) $otros = 0.0;
    elseif (abs($otros) > max(1.0, $cd * 0.01)) $avisos[] = 'La explosión de insumos no cuadra con el costo directo del presupuesto: corre el Cálculo (Ctrl+F9) para actualizarlo.';

    // Sobrecosto: con los factores (si son los que dan el % vigente) se separa la utilidad; si no, va todo junto
    $f = acrineoSobrecostoFactores($ctx);
    $fac = $f['factores'];
    $d = $f['desglose'];
    $desglosado = array_sum($fac) > 0 && abs($d['sobrecosto_pct'] - $ctx['sobrecosto_pct']) < 0.00005;
    if ($desglosado) {
        $indirectos = $cd * $d['indirectos'] / 100;
        $financiamiento = $cd * $d['financiamiento'] / 100;
        $cargos = $cd * $d['cargos'] / 100;
        $utilidad = $venta - $cd - $indirectos - $financiamiento - $cargos;   // lo que queda del precio de venta guardado
    } else {
        $indirectos = $financiamiento = $cargos = 0.0;
        $utilidad = $venta - $cd;
        if ($ctx['sobrecosto_pct'] != 0) $avisos[] = 'El % de sobrecosto se capturó directo, sin factores: la ganancia incluye los indirectos. Para separarlos captura los factores en Opciones › Sobrecosto (Ctrl+Shift+S).';
    }

    $visitas = acrineoVisitasDisponible()
        ? bd_valor('AW', 'select visitas_planeadas from acrineo_presupuestos where presupuesto_id = ?', [$id]) : null;
    if (!acrineoVisitasDisponible()) $avisos[] = 'Falta aplicar la migración 046 para capturar las visitas planeadas.';

    $presupuestado = [
        'material' => $r2($t['MAT']), 'mano_obra' => $r2($t['MO']), 'equipo' => $r2($t['EQ']), 'otros' => $r2($otros),
        'costo_directo' => $r2($cd), 'indirectos' => $r2($indirectos), 'financiamiento' => $r2($financiamiento), 'cargos' => $r2($cargos),
        'costo_total' => $r2($cd + $indirectos + $financiamiento + $cargos),
        'venta' => $r2($venta), 'iva_pct' => $ctx['iva'], 'venta_con_iva' => $r2($venta * (1 + $ctx['iva'] / 100)),
        'utilidad' => $r2($utilidad), 'margen' => $venta > 0 ? round($utilidad / $venta * 100, 1) : null,
        'desglosado' => $desglosado, 'factores' => $fac, 'sobrecosto_pct' => $ctx['sobrecosto_pct'],
        'visitas' => $visitas === null ? null : (int) $visitas,
    ];

    // ----- Real: lo ligado en «Facturas y Easy-Glass» y la obra -----
    $material = $mano = $otrosGastos = [];
    $facturado = 0.0;
    if (bd_tiene_tabla('AW', 'acrineo_presupuesto_ligados')) {
        foreach (bd_filas('AW', 'select origen, folio, fecha, total, estatus from acrineo_presupuesto_ligados where presupuesto_id = ? order by fecha nulls last, folio', [$id]) as $l) {
            $g = ['doc' => ($l['origen'] === 'Nota manual' ? 'Nota' : $l['origen']) . ' ' . $l['folio'], 'fecha' => $l['fecha'], 'importe' => (float) $l['total']];
            if ($l['origen'] === 'Factura Microsip') $facturado += (float) $l['total'];
            elseif ($l['origen'] === 'Compra Microsip' || ($l['origen'] === 'Nota manual' && $l['estatus'] === 'Material')) $material[] = $g;
            elseif ($l['origen'] === 'Nota manual' && $l['estatus'] === 'Mano de obra') $mano[] = $g;
            elseif ($l['origen'] === 'Nota manual') $otrosGastos[] = $g;
        }
    }
    $obra = acrineoObraDe($id)['obra'];
    $verObra = acrineoObraPuedeVer();
    $visitasReales = null;
    $listaVisitas = [];
    $sinReal = 0.0;
    if ($obra && $verObra) {
        $g = obraGastoReal($obra['obra_id']);
        $material = array_merge($g['compras'], $material);
        $mano = array_merge($g['mano'], $mano);
        $otrosGastos = array_merge($g['indirectos'], $otrosGastos);
        $sinReal = $g['sin_real'];
        foreach ($g['avisos'] as $a) $avisos[] = 'Obra: ' . $a;
        try {
            $listaVisitas = bd_filas('AW', "select fecha, concepto, responsable from servicios_obra
                                             where modulo = 'bitacora' and obra_id = ? and tipo = 'Visita'
                                               and coalesce(estatus, '') not in ('Cancelada', 'Cancelado')
                                             order by fecha, servicio_obra_id", [$obra['obra_id']]);
            $visitasReales = count($listaVisitas);
        } catch (Throwable $e) {
            $avisos[] = 'Bitácora de la obra: ' . bd_mensaje_error($e);
        }
    }
    $suma = fn(array $l) => round(array_sum(array_column($l, 'importe')), 2);
    $gastado = $suma($material) + $suma($mano) + $suma($otrosGastos);
    $real = [
        'material' => $suma($material), 'material_det' => $material,
        'mano_obra' => $suma($mano), 'mano_obra_det' => $mano,
        'otros' => $suma($otrosGastos), 'otros_det' => $otrosGastos,
        'gastado' => $r2($gastado), 'sin_real' => $sinReal,
        'facturado' => $r2($facturado),
        // Si se cobra todo lo presupuestado y no se gasta más: venta − gastado
        'utilidad' => $r2($venta - $gastado), 'margen' => $venta > 0 ? round(($venta - $gastado) / $venta * 100, 1) : null,
        'visitas' => $visitasReales,
        'visitas_det' => array_map(fn($v) => ['fecha' => $v['fecha'], 'asunto' => $v['concepto'], 'responsable' => $v['responsable']], $listaVisitas),
    ];

    return [
        'codigo' => $ctx['codigo'], 'nombre' => $ctx['nombre'],
        'presupuestado' => $presupuestado, 'real' => $real,
        'obra' => $obra && $verObra ? ['obra_id' => $obra['obra_id'], 'nom_obra' => $obra['nom_obra'], 'estatus' => $obra['estatus'], 'avance_obra' => $obra['avance_obra']] : null,
        'obra_oculta' => $obra && !$verObra,
        'visitas_disponible' => acrineoVisitasDisponible(),
        'avisos' => $avisos,
    ];
}

function acrineoResumenVisitas(int $id, $valor, string $usuario): array
{
    if (!acrineoVisitasDisponible()) throw new AcrineoError('Falta aplicar la migración 046 (visitas planeadas).', 503);
    $nuevo = null;
    if ($valor !== null && trim((string) $valor) !== '') {
        [$nuevo, $e] = acrineoValor($valor, ACRINEO_CAMPO_VISITAS);
        if ($e) throw new AcrineoError('Revisa las visitas planeadas.', 422, ['visitas' => $e]);
        $nuevo = (int) $nuevo;
    }
    $antes = bd_valor('AW', 'select visitas_planeadas from acrineo_presupuestos where presupuesto_id = ? and deleted_at is null', [$id]);
    if ($antes !== null) $antes = (int) $antes;
    if ($antes !== $nuevo) {
        bd_ejecutar('AW', 'update acrineo_presupuestos set visitas_planeadas = ? where presupuesto_id = ?', [$nuevo, $id]);
        acrineoRegistrar($id, $usuario, 'MODIFICAR', [['Visitas planeadas a la obra', $antes, $nuevo]]);
    }
    return acrineoResumen($id);
}
