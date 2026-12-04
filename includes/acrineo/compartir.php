<?php
// ACRINEO · Compartir presupuesto con permisos (migración 041), como en Neodata PU Nube+: Lectura (solo consulta) o
// Escritura, con fecha de vigencia. Regla: un presupuesto sin compartidos sigue abierto como siempre (lo ven todos los
// que tienen permiso de ACRINEO); en cuanto se comparte con alguien, solo lo ven su propietario, los administradores
// (ADMIN_USER) y los compartidos vigentes, y solo el propietario, los administradores y «Escritura» lo modifican.
// Requiere includes/sesion.php (tienePermiso) cargado antes.
require_once __DIR__ . '/presupuestos.php';
require_once __DIR__ . '/avisos.php';

const ACRINEO_NIVELES_COMPARTIR = ['lectura' => 'Lectura', 'escritura' => 'Escritura'];

function acrineoCompartirDisponible(): bool
{
    static $si = null;
    return $si ??= bd_tiene_tabla('AW', 'acrineo_presupuesto_compartidos');
}

function acrineoEsAdminAcrineo(): bool
{
    return function_exists('tienePermiso') && tienePermiso('ADMIN_USER');
}

// 'escritura' | 'lectura' | null (sin acceso) del usuario sobre el presupuesto
function acrineoAcceso(int $id, string $usuario): ?string
{
    if (!acrineoCompartirDisponible() || acrineoEsAdminAcrineo()) return 'escritura';
    $hay = bd_valor('AW', 'select count(*) from acrineo_presupuesto_compartidos where presupuesto_id = ?', [$id]);
    if (!(int) $hay) return 'escritura';
    $prop = bd_valor('AW', 'select propietario from acrineo_presupuestos where presupuesto_id = ?', [$id]);
    if ($prop !== null && $prop !== false && mb_strtolower(trim((string) $prop)) === mb_strtolower(trim($usuario))) return 'escritura';
    $nivel = bd_valor('AW', 'select nivel from acrineo_presupuesto_compartidos
                              where presupuesto_id = ? and lower(usuario) = lower(?) and (vigencia is null or vigencia >= current_date)', [$id, $usuario]);
    return $nivel ?: null;
}

function acrineoExigirAcceso(int $id, string $usuario, string $nivel): void
{
    if ($id <= 0) return;
    $a = acrineoAcceso($id, $usuario);
    if ($a === null) throw new AcrineoError('Este presupuesto está compartido solo con algunos usuarios y tú no estás en la lista (o tu acceso venció).', 403);
    if ($nivel === 'escritura' && $a !== 'escritura') throw new AcrineoError('Este presupuesto se compartió contigo como solo Lectura: no lo puedes modificar.', 403);
}

// Condición SQL para el catálogo (sobre acrineo_presupuestos p): [sql, params]; '' si todo se ve
function acrineoWhereAcceso(string $usuario): array
{
    if (!acrineoCompartirDisponible() || acrineoEsAdminAcrineo()) return ['', []];
    return ["(not exists (select 1 from acrineo_presupuesto_compartidos x where x.presupuesto_id = p.presupuesto_id)
              or lower(p.propietario) = lower(?)
              or exists (select 1 from acrineo_presupuesto_compartidos x where x.presupuesto_id = p.presupuesto_id
                          and lower(x.usuario) = lower(?) and (x.vigencia is null or x.vigencia >= current_date)))", [$usuario, $usuario]];
}

function acrineoCompartidos(int $id): array
{
    if (!acrineoCompartirDisponible()) return [];
    return bd_filas('AW', "select x.usuario, x.nivel, to_char(x.vigencia, 'YYYY-MM-DD') as vigencia, coalesce(nullif(btrim(u.nombre), ''), x.usuario) as nombre
                             from acrineo_presupuesto_compartidos x left join usuarios u on lower(u.login) = lower(x.usuario)
                            where x.presupuesto_id = ? order by x.usuario", [$id]);
}

// Reemplaza la lista de compartidos: [{usuario, nivel, vigencia?}]. Solo el propietario o un administrador.
function acrineoCompartirGuardar(int $id, array $filas, string $usuario): array
{
    if (!acrineoCompartirDisponible()) throw new AcrineoError('Falta aplicar la migración 041 (php herramientas/migrar.php --aplicar).', 503);
    $p = bd_fila('AW', 'select codigo, propietario from acrineo_presupuestos where presupuesto_id = ? and deleted_at is null', [$id]);
    if (!$p) throw new AcrineoError('El presupuesto no existe o fue eliminado.', 404);
    $esProp = mb_strtolower(trim((string) $p['propietario'])) === mb_strtolower(trim($usuario));
    if (!$esProp && !acrineoEsAdminAcrineo()) throw new AcrineoError('Solo el propietario del presupuesto (' . $p['propietario'] . ') o un administrador puede cambiar con quién se comparte.', 403);
    if (count($filas) > 200) throw new AcrineoError('Máximo 200 usuarios.', 422);
    $limpias = [];
    $errores = [];
    foreach (array_values($filas) as $n => $f) {
        $u = trim((string) ($f['usuario'] ?? ''));
        $nivel = (string) ($f['nivel'] ?? '');
        $vig = trim((string) ($f['vigencia'] ?? ''));
        if ($u === '' || mb_strlen($u) > 50) { $errores["filas.$n.usuario"] = 'Usuario no válido.'; continue; }
        if (!bd_valor('AW', 'select 1 from usuarios where lower(login) = lower(?)', [$u])) { $errores["filas.$n.usuario"] = "«{$u}» no es usuario del sistema."; continue; }
        if (!isset(ACRINEO_NIVELES_COMPARTIR[$nivel])) { $errores["filas.$n.nivel"] = 'Lectura o Escritura.'; continue; }
        if ($vig !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $vig)) { $errores["filas.$n.vigencia"] = 'Fecha no válida.'; continue; }
        $limpias[mb_strtolower($u)] = [$u, $nivel, $vig === '' ? null : $vig];
    }
    if ($errores) throw new AcrineoError('Revisa los usuarios marcados.', 422, $errores);
    $previos = array_map(fn($c) => mb_strtolower($c['usuario']), acrineoCompartidos($id));
    acrineoTransaccionPpto(function () use ($id, $limpias, $usuario, $p) {
        $antes = count(acrineoCompartidos($id));
        bd_ejecutar('AW', 'delete from acrineo_presupuesto_compartidos where presupuesto_id = ?', [$id]);
        foreach ($limpias as [$u, $nivel, $vig]) {
            bd_ejecutar('AW', 'insert into acrineo_presupuesto_compartidos (presupuesto_id, usuario, nivel, vigencia, created_by) values (?, ?, ?, cast(? as date), ?)',
                [$id, $u, $nivel, $vig, mb_substr($usuario, 0, 50)]);
        }
        acrineoRegistrar($id, $usuario, 'MODIFICAR', [['Compartido con', "$antes usuario(s)", implode(', ', array_map(fn($l) => "{$l[0]} ({$l[1]}" . ($l[2] ? " hasta {$l[2]}" : '') . ')', $limpias)) ?: 'nadie (abierto a todos)']]);
    });
    acrineoAvisarCompartido($id, array_values(array_diff_key($limpias, array_flip($previos))), $usuario);
    return acrineoCompartidos($id);
}

function acrineoTransaccionPpto(callable $fn)
{
    $pdo = bd_pdo('AW');
    $pdo->beginTransaction();
    try { $r = $fn(); $pdo->commit(); return $r; }
    catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}
