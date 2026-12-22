<?php
// ACRINEO · «Control de obra» de la hoja del presupuesto (migración 045): la obra de Registro de Obras (reg_obras) que
// viene de este presupuesto. Un presupuesto, una obra. La obra se crea en su formulario de siempre (obra.php?acrineo=N,
// que la liga al guardarla) o se liga una que ya existe. js/acrineo/hoja-obra.js · includes/acrineo/vistas/obra.php
require_once __DIR__ . '/historial.php';

function acrineoObraDisponible(): bool
{
    return bd_tiene_columna('AW', 'reg_obras', 'acrineo_presupuesto_id');
}

function acrineoObraExigir(): void
{
    if (!acrineoObraDisponible()) throw new AcrineoError('Falta aplicar la migración 045 (Control de obra desde ACRINEO).', 503);
}

// Puede abrir el formulario de obras (mismos permisos que obra.php)
function acrineoObraPuedeVer(): bool
{
    return tienePermiso('MODULO_SUGERIDOS_OBRA', 'NUEVO_OBRA', 'MODIFICAR_OBRA', 'CERRAR_OBRA', 'ADMIN_USER');
}

// La obra del presupuesto (o null) con lo que se muestra en la ventana
function acrineoObraDe(int $presupuestoId): array
{
    if (!acrineoObraDisponible()) return ['disponible' => false, 'obra' => null];
    $o = bd_fila('AW',
        "select o.obra_id, o.nom_obra, o.direccion, o.contacto, o.estatus, o.fecha_ini, o.fecha_fin, o.avance_obra, o.usuario_creacion,
                (select string_agg(v.nombre, ', ' order by r.fecha_hora_asig)
                   from responsables_de_obra r left join vendedores_obras v on v.vendedor_obra_id = r.vendedor_obra_id
                  where r.obra_id = o.obra_id) as responsables
           from reg_obras o where o.acrineo_presupuesto_id = ?", [$presupuestoId]);
    if ($o) {
        $o['obra_id'] = (int) $o['obra_id'];
        $o['avance_obra'] = (int) $o['avance_obra'];
    }
    return ['disponible' => true, 'obra' => $o ?: null];
}

// Lo surtido a la obra del presupuesto (5-Salidas Material, sin las canceladas), sumado por clave de artículo de Microsip,
// para «Comprado / Falta» de la explosión del panel de abajo de la hoja.
// ['obra' => {obra_id, nom_obra} | null, 'salidas' => n, 'por_clave' => [CLAVE => {clave, nombre, unidad, unidades, importe, docs: [texto…]}]]
function acrineoObraSalidasPorClave(int $presupuestoId): array
{
    $r = ['obra' => null, 'salidas' => 0, 'por_clave' => []];
    if (!acrineoObraDisponible()) return $r;
    $o = bd_fila('AW', 'select obra_id, nom_obra from reg_obras where acrineo_presupuesto_id = ?', [$presupuestoId]);
    if (!$o) return $r;
    $r['obra'] = ['obra_id' => (int) $o['obra_id'], 'nom_obra' => $o['nom_obra']];
    $docs = [];
    foreach (bd_filas('AW', "select upper(trim(coalesce(d.clave_art, ''))) as clave, d.nom_art, d.unid_med, d.unidades, d.costo_total,
                                    s.docto_solicitud_id, s.folio_microsip, o.folio as ot, s.fecha
                               from doctos_solicitudes_det d
                               join dvd_solicitudes_material s on s.docto_solicitud_id = d.docto_solicitud_id
                               join doctos_orden_obra o on o.docto_orden_obra_id = s.docto_orden_obra_id
                              where o.obra_id = ? and trim(coalesce(s.estatus, '')) not in ('C', 'Cancelado')
                              order by s.fecha, s.docto_solicitud_id", [$r['obra']['obra_id']]) as $d) {
        $docs[(int) $d['docto_solicitud_id']] = true;
        $k = $d['clave'] !== '' ? $d['clave'] : 'SIN CLAVE · ' . mb_strtoupper(trim((string) $d['nom_art']));
        $x = &$r['por_clave'][$k];
        $x ??= ['clave' => $d['clave'], 'nombre' => trim((string) $d['nom_art']), 'unidad' => trim((string) $d['unid_med']), 'unidades' => 0.0, 'importe' => 0.0, 'docs' => []];
        $x['unidades'] += (float) $d['unidades'];
        $x['importe'] += (float) $d['costo_total'];
        $folio = trim((string) $d['folio_microsip']);
        $doc = 'Salida ' . ($folio !== '' && $folio !== '0' ? $folio : 'sin folio') . ' · OT ' . $d['ot'] . ' · ' . substr((string) $d['fecha'], 0, 10) . ' · ' . (float) $d['unidades'];
        if (count($x['docs']) < 20) $x['docs'][] = $doc;
        unset($x);
    }
    $r['salidas'] = count($docs);
    return $r;
}

// Obras sin presupuesto de ACRINEO para ligar (por nombre, número o dirección)
function acrineoObrasBuscar(string $q): array
{
    acrineoObraExigir();
    $q = trim($q);
    $params = [];
    $donde = "o.acrineo_presupuesto_id is null and coalesce(o.estatus, '') <> 'Cancelado'";
    if ($q !== '') {
        $donde .= ' and (o.nom_obra ilike ? or o.direccion ilike ?' . (ctype_digit($q) ? ' or o.obra_id = ?' : '') . ')';
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q) . '%';
        $params = [$like, $like];
        if (ctype_digit($q)) $params[] = (int) $q;
    }
    return array_map(fn($f) => ['obra_id' => (int) $f['obra_id'], 'avance_obra' => (int) $f['avance_obra']] + $f, bd_filas('AW',
        "select o.obra_id, o.nom_obra, o.direccion, o.estatus, o.fecha_ini, o.avance_obra
           from reg_obras o where $donde
          order by o.obra_id desc limit 40", $params));
}

function acrineoObraLigar(int $presupuestoId, int $obraId, string $usuario): array
{
    acrineoObraExigir();
    if (acrineoObraDe($presupuestoId)['obra']) throw new AcrineoError('Este presupuesto ya tiene su obra. Quítala primero para ligar otra.', 409);
    $o = bd_fila('AW', 'select obra_id, nom_obra, estatus, acrineo_presupuesto_id from reg_obras where obra_id = ?', [$obraId]);
    if (!$o) throw new AcrineoError('La obra ya no existe.', 404);
    if (trim((string) $o['estatus']) === 'Cancelado') throw new AcrineoError("La obra #$obraId está cancelada: no se puede ligar.", 409);
    if ($o['acrineo_presupuesto_id']) {
        $cod = bd_valor('AW', 'select codigo from acrineo_presupuestos where presupuesto_id = ?', [$o['acrineo_presupuesto_id']]);
        throw new AcrineoError("La obra #$obraId ya es del presupuesto $cod.", 409);
    }
    bd_ejecutar('AW', 'update reg_obras set acrineo_presupuesto_id = ? where obra_id = ?', [$presupuestoId, $obraId]);
    acrineoRegistrar($presupuestoId, $usuario, 'OBRA', [['Obra', null, "#$obraId " . $o['nom_obra']]]);
    return acrineoObraDe($presupuestoId);
}

function acrineoObraDesligar(int $presupuestoId, string $usuario): array
{
    acrineoObraExigir();
    $o = acrineoObraDe($presupuestoId)['obra'];
    if (!$o) throw new AcrineoError('Este presupuesto no tiene obra ligada.', 404);
    bd_ejecutar('AW', 'update reg_obras set acrineo_presupuesto_id = null where obra_id = ?', [$o['obra_id']]);
    acrineoRegistrar($presupuestoId, $usuario, 'OBRA', [['Obra', "#{$o['obra_id']} {$o['nom_obra']}", null]]);
    return acrineoObraDe($presupuestoId);
}

// Al cancelar la obra (api/registro-obra.php): el presupuesto queda libre para crear o ligar otra; la obra cancelada
// conserva su historia. Devuelve el código del presupuesto liberado o null si la obra no tenía.
function acrineoObraLiberarCancelada(int $obraId, string $usuario): ?string
{
    if (!acrineoObraDisponible()) return null;
    $o = bd_fila('AW', 'select o.nom_obra, o.acrineo_presupuesto_id, p.codigo from reg_obras o
                          join acrineo_presupuestos p on p.presupuesto_id = o.acrineo_presupuesto_id where o.obra_id = ?', [$obraId]);
    if (!$o) return null;
    bd_ejecutar('AW', 'update reg_obras set acrineo_presupuesto_id = null where obra_id = ?', [$obraId]);
    acrineoRegistrar((int) $o['acrineo_presupuesto_id'], $usuario, 'OBRA', [['Obra (cancelada)', "#$obraId " . $o['nom_obra'], null]]);
    return $o['codigo'];
}

// Datos del presupuesto para prellenar la obra nueva (obra.php?acrineo=N)
function acrineoObraPrellenado(int $presupuestoId): ?array
{
    $p = bd_fila('AW',
        "select p.presupuesto_id, p.codigo, p.nombre, p.descripcion, p.direccion, p.colonia, p.codigo_postal, p.estado, p.telefono,
                p.created_by, g.contacto_cliente, g.vendedor_id
           from acrineo_presupuestos p
           left join acrineo_presupuesto_generales g on g.presupuesto_id = p.presupuesto_id
          where p.presupuesto_id = ? and p.deleted_at is null", [$presupuestoId]);
    if (!$p) return null;
    $dir = implode(', ', array_filter([$p['direccion'], $p['colonia'], $p['codigo_postal'] ? 'C.P. ' . $p['codigo_postal'] : null, $p['estado']]));
    return [
        'id' => (int) $p['presupuesto_id'], 'codigo' => $p['codigo'],
        'nom_obra' => mb_substr($p['codigo'] . ' · ' . $p['nombre'], 0, 200),
        'direccion' => mb_substr($dir, 0, 200),
        'contacto' => mb_substr(trim(($p['contacto_cliente'] ?? '') . ($p['telefono'] ? ' · ' . $p['telefono'] : ''), ' ·'), 0, 150),
        'notas' => 'Presupuesto ACRINEO ' . $p['codigo'] . ': ' . $p['descripcion'],
        // Responsable de obra: quien creó el presupuesto (si está en Vendedores de Obra); si no, el vendedor del presupuesto
        'responsable' => acrineoObraVendedorDeUsuario((string) $p['created_by']) ?? ($p['vendedor_id'] ? (int) $p['vendedor_id'] : null),
        'creador' => acrineoObraNombreUsuario((string) $p['created_by']),
    ];
}

function acrineoObraNombreUsuario(string $login): string
{
    if (trim($login) === '') return '';
    $n = bd_valor('AW', 'select nombre from usuarios where upper(btrim(login)) = upper(btrim(?))', [$login]);
    return trim((string) ($n ?: $login));
}

// Vendedor de obra (activo) que corresponde a un usuario del sistema: por su Id de HubSpot, por su nombre o por su login
function acrineoObraVendedorDeUsuario(string $login): ?int
{
    if (trim($login) === '') return null;
    $u = bd_fila('AW', 'select * from usuarios where upper(btrim(login)) = upper(btrim(?))', [$login]);
    $norm = function ($t) {
        $t = mb_strtoupper(trim((string) $t));
        $t = strtr($t, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N']);
        return preg_replace('/[^A-Z0-9]+/', ' ', $t);
    };
    $hs = trim((string) ($u['id_hubspot'] ?? ''));
    $nombres = array_filter([$norm($u['nombre'] ?? ''), $norm($login)], fn($x) => trim($x) !== '');
    $conHs = bd_tiene_columna('AW', 'vendedores_obras', 'id_hubspot');
    $porNombre = null;
    foreach (bd_filas('AW', 'select vendedor_obra_id, nombre' . ($conHs ? ', id_hubspot' : '') . " from vendedores_obras where coalesce(estatus, 'A') = 'A' order by vendedor_obra_id") as $v) {
        if ($hs !== '' && $conHs && trim((string) $v['id_hubspot']) === $hs) return (int) $v['vendedor_obra_id'];
        if ($porNombre === null && in_array($norm($v['nombre']), $nombres, true)) $porNombre = (int) $v['vendedor_obra_id'];
    }
    return $porNombre;
}

// ----- Lo del presupuesto de ACRINEO que se ve dentro de la obra (2-Facturacion, 4-Explosion, 6-Mano de obra) -----

// Presupuesto de ACRINEO de la obra (o null): código, precio sin IVA y % de IVA
function acrineoObraPresupuesto(int $obraId): ?array
{
    if (!acrineoObraDisponible()) return null;
    $p = bd_fila('AW',
        'select p.presupuesto_id, p.codigo, p.nombre, p.precio_venta, coalesce(k.iva, 16) as iva
           from reg_obras o
           join acrineo_presupuestos p on p.presupuesto_id = o.acrineo_presupuesto_id and p.deleted_at is null
           left join acrineo_presupuesto_calculo k on k.presupuesto_id = p.presupuesto_id
          where o.obra_id = ?', [$obraId]);
    if (!$p) return null;
    return ['id' => (int) $p['presupuesto_id'], 'codigo' => $p['codigo'], 'nombre' => $p['nombre'],
            'precio_venta' => (float) $p['precio_venta'], 'iva' => (float) $p['iva']];
}

// Renglones de «Facturas y Easy-Glass» del presupuesto de la obra: [presupuesto, renglones]
function acrineoObraLigados(int $obraId): array
{
    $p = acrineoObraPresupuesto($obraId);
    if (!$p || !bd_tiene_tabla('AW', 'acrineo_presupuesto_ligados')) return [$p, []];
    return [$p, bd_filas('AW',
        'select ligado_id, origen, folio, cliente, detalle, fecha, total, moneda, estatus
           from acrineo_presupuesto_ligados where presupuesto_id = ? order by fecha nulls last, folio', [$p['id']])];
}

// Renglones para 2-Facturacion (mismas columnas que los de Microsip). Facturas de Microsip: se ligan sin IVA y aquí van
// con el IVA del presupuesto; pedidos y Easy-Glass: por facturar; compras y notas a mano: son gasto, se ven como
// referencia y no suman (no_suma); cuentan en «Gastado» del resumen (gasto = compras | mano | indirectos).
function acrineoObraFacturacion(int $obraId): array
{
    [$p, $ligados] = acrineoObraLigados($obraId);
    $filas = [];
    foreach ($ligados as $l) {
        $total = round((float) $l['total'], 2);
        $base = ['id' => 'acn-' . $l['ligado_id'], 'tipo' => 20, 'folio' => $l['folio'], 'estatus' => $l['estatus'], 'cliente' => $l['cliente'],
                 'fecha' => $l['fecha'], 'detalle' => [], 'acrineo' => true, 'notas' => $l['detalle']];
        switch ($l['origen']) {
            case 'Factura Microsip':
                $conIva = round($total * (1 + $p['iva'] / 100), 2);
                $filas[] = $base + ['tipo_docto' => 'Factura Microsip · ' . $p['codigo'], 'importe' => $conIva, 'factura' => $l['folio'],
                                    'imp_factura' => $conIva, 'cargos' => $conIva, 'creditos' => 0, 'saldo' => $conIva];
                break;
            case 'Pedido Microsip':
            case 'Easy-Glass':
                $filas[] = $base + ['tipo_docto' => $l['origen'] . ' · ' . $p['codigo'], 'importe' => $total, 'factura' => 'NO FACTUR',
                                    'imp_factura' => 0, 'cargos' => $total, 'creditos' => 0, 'saldo' => $total];
                break;
            default:   // Compra Microsip y Nota manual (Material, Mano de obra, Otro gasto)
                $nota = $l['origen'] === 'Nota manual';
                $filas[] = $base + ['tipo_docto' => ($nota ? 'Nota · ' . $l['estatus'] : 'Compra Microsip') . ' (gasto) · ' . $p['codigo'],
                                    'importe' => $total, 'factura' => '', 'imp_factura' => 0, 'cargos' => 0, 'creditos' => 0, 'saldo' => 0,
                                    'no_suma' => true,
                                    'gasto' => $nota && $l['estatus'] === 'Mano de obra' ? 'mano'
                                             : (!$nota || $l['estatus'] === 'Material' ? 'compras' : 'indirectos')];
        }
    }
    return [$p, $filas];
}

// Renglones para 6-Mano de obra: las notas a mano de tipo «Mano de obra» del presupuesto (solo lectura)
function acrineoObraManoObra(int $obraId): array
{
    [$p, $ligados] = acrineoObraLigados($obraId);
    $filas = [];
    foreach ($ligados as $l) {
        if ($l['origen'] !== 'Nota manual' || $l['estatus'] !== 'Mano de obra') continue;
        $filas[] = ['id' => 'acn-' . $l['ligado_id'], 'fecha' => $l['fecha'], 'estatus' => 'ACRINEO ' . $p['codigo'], 'folio' => $l['folio'],
                    'nom_unidad' => $l['cliente'], 'importe_mo' => (float) $l['total'], 'importe_mo_real' => (float) $l['total'],
                    'notas' => $l['detalle'], 'acrineo' => true];
    }
    return $filas;
}

// Explosión de material del presupuesto de ACRINEO, con la forma de puExplosion():
//   insumos simples de las matrices (N = 0; los básicos ya vienen desarmados) y los conceptos SIN matriz como un
//   renglón cada uno (cantidad de todo el presupuesto × costo directo), como en ACN-000146.
function acrineoObraExplosion(int $presupuestoId): array
{
    require_once __DIR__ . '/calculo.php';
    $ctx = acrineoHojaContexto($presupuestoId);
    $insumos = [];
    $tot = ['MAT' => 0.0, 'MO' => 0.0, 'EQ' => 0.0, 'hm' => 0.0, 'total' => 0.0];
    $agregar = function (string $tipo, ?string $codigo, string $desc, ?string $unidad, float $cant, float $importe) use (&$insumos, &$tot) {
        $tipo = $tipo === 'MO' ? 'MO' : (in_array($tipo, ['EQ', 'HER'], true) ? 'EQ' : 'MAT');
        if ($cant <= 0 && $importe <= 0) return;
        $insumos[] = ['tipo' => $tipo, 'codigo' => $codigo, 'descripcion' => $desc, 'unidad' => (string) $unidad,
                      'cantidad' => round($cant, 4), 'importe' => round($importe, 2), 'costo' => $cant > 0 ? round($importe / $cant, 6) : 0.0];
        $tot[$tipo] += $importe;
        $tot['total'] += $importe;
    };
    foreach (acrineoExplosionAcoplada($ctx, '', 'contiene', 'insumos')['insumos'] as $i) {
        if ((int) $i['n'] > 0) continue;   // básicos y submatrices: ya vienen sus insumos
        $agregar((string) $i['tipo'], $i['codigo'], (string) $i['descripcion'], $i['unidad'], $i['pct'] ? 1.0 : (float) $i['cantidad'], (float) $i['importe']);
    }
    foreach (bd_filas('AW',
        'select c.codigo, c.descripcion, c.unidad, c.costo, sum(r.cantidad) as cantidad
           from acrineo_partida_conceptos r
           join acrineo_partidas p on p.partida_id = r.partida_id
           join acrineo_conceptos c on c.concepto_id = r.concepto_id
          where p.presupuesto_id = ? and not exists (select 1 from acrineo_matriz m where m.concepto_id = c.concepto_id)
          group by c.concepto_id, c.codigo, c.descripcion, c.unidad, c.costo
          order by c.codigo', [$presupuestoId]) as $c) {
        $desc = trim((string) strtok((string) $c['descripcion'], "\n")) ?: (string) $c['descripcion'];
        $agregar('MAT', $c['codigo'], $desc, $c['unidad'] ?: 'PZA', (float) $c['cantidad'], (float) $c['cantidad'] * (float) $c['costo']);
    }
    return ['insumos' => $insumos, 'totales' => array_map(fn($v) => round($v, 2), $tot), 'origen' => 'ACRINEO', 'folio' => $ctx['codigo']];
}
