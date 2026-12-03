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

// Obras sin presupuesto de ACRINEO para ligar (por nombre, número o dirección)
function acrineoObrasBuscar(string $q): array
{
    acrineoObraExigir();
    $q = trim($q);
    $params = [];
    $donde = 'o.acrineo_presupuesto_id is null';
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
    $o = bd_fila('AW', 'select obra_id, nom_obra, acrineo_presupuesto_id from reg_obras where obra_id = ?', [$obraId]);
    if (!$o) throw new AcrineoError('La obra ya no existe.', 404);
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

// Datos del presupuesto para prellenar la obra nueva (obra.php?acrineo=N)
function acrineoObraPrellenado(int $presupuestoId): ?array
{
    $p = bd_fila('AW',
        "select p.presupuesto_id, p.codigo, p.nombre, p.descripcion, p.direccion, p.colonia, p.codigo_postal, p.estado, p.telefono,
                g.contacto_cliente, g.vendedor_id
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
        'responsable' => $p['vendedor_id'] ? (int) $p['vendedor_id'] : null,
    ];
}
