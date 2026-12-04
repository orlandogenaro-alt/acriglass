<?php
// Lo gastado real de una obra de Registro de Obras, sin los cancelados (los costos van sin IVA):
//   compras     = 5-Salidas Material
//   indirectos  = 8-Gastos Adicion. (importe real)
//   mano        = 6-Mano de Obra (importe real)
// Cada lista trae sus documentos [doc, fecha, importe(, capturado)] para explicar el número.
// sin_real = lo capturado que aún no tiene importe real (no cuenta en lo gastado).
// Lo usan el resumen de 2-Facturacion (api/obras.php) y el Resumen del presupuesto de ACRINEO.
function obraGastoReal(int $obraId): array
{
    $avisos = [];
    $leer = function (string $sql) use ($obraId, &$avisos) {
        try {
            return bd_filas('AW', $sql, [$obraId]);
        } catch (Throwable $e) {
            $avisos[] = bd_mensaje_error($e);
            return [];
        }
    };
    $compras = array_map(function ($s) {
        $folio = trim((string) $s['folio_microsip']);
        return ['doc' => 'Salida ' . ($folio !== '' && $folio !== '0' ? $folio : 'sin folio') . ' · OT ' . $s['ot'], 'fecha' => $s['fecha'], 'importe' => (float) $s['importe']];
    }, $leer(
        "select s.folio_microsip, o.folio as ot, s.fecha,
                (select coalesce(sum(d.costo_total), 0) from doctos_solicitudes_det d where d.docto_solicitud_id = s.docto_solicitud_id) as importe
           from dvd_solicitudes_material s
           join doctos_orden_obra o on o.docto_orden_obra_id = s.docto_orden_obra_id
          where o.obra_id = ? and trim(coalesce(s.estatus, '')) not in ('C', 'Cancelado')
          order by s.fecha, s.docto_solicitud_id"));
    $sinReal = 0.0;
    $indirectos = array_map(function ($g) use (&$sinReal) {
        $sinReal += max(0, (float) $g['importe'] - (float) $g['imp_real']);
        return ['doc' => ($g['concepto'] ?: 'Gasto') . ($g['ot'] ? ' · OT ' . $g['ot'] : ''), 'fecha' => $g['fecha'], 'importe' => (float) $g['imp_real'], 'capturado' => (float) $g['importe']];
    }, $leer(
        "select cg.nombre as concepto, o.folio as ot, g.fecha_creacion as fecha, g.importe,
                (select coalesce(sum(d.imp_real), 0) from gastos_adicionales_obra_det d where d.gasto_adicional_id = g.gasto_adicional_id) as imp_real
           from gastos_adicionales_obra g
           left join conceptos_gastos_obra cg on cg.concepto_gasto_id = g.concepto_gasto_id
           left join doctos_orden_obra o on o.docto_orden_obra_id = g.docto_orden_obra_id
          where g.obra_id = ? and trim(coalesce(g.estatus, '')) <> 'C'
          order by g.fecha_creacion, g.gasto_adicional_id"));
    $mano = array_map(function ($e) use (&$sinReal) {
        $sinReal += max(0, (float) $e['importe'] - (float) $e['imp_real']);
        return ['doc' => 'Mano de obra' . ($e['ot'] ? ' · OT ' . $e['ot'] : '') . ($e['nom_unidad'] ? ' · ' . $e['nom_unidad'] : ''), 'fecha' => $e['fecha'], 'importe' => (float) $e['imp_real'], 'capturado' => (float) $e['importe']];
    }, $leer(
        "select e.fecha, o.folio as ot, e.nom_unidad, e.importe_mo as importe, coalesce(e.imp_mo_real, 0) as imp_real
           from empleados_asignados_a_obra e
           left join doctos_orden_obra o on o.docto_orden_obra_id = e.docto_orden_obra_id
          where e.obra_id = ? and trim(coalesce(e.estatus, '')) <> 'C'
          order by e.fecha, e.empleado_asignado_obra_id"));
    return ['compras' => $compras, 'indirectos' => $indirectos, 'mano' => $mano, 'sin_real' => round($sinReal, 2), 'avisos' => $avisos];
}
