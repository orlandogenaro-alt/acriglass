<?php
// ACRINEO · Historial (auditoría) de cada presupuesto: quién, cuándo, desde qué IP y qué cambió.
require_once __DIR__ . '/esquema.php';

const ACRINEO_ACCIONES_HISTORIAL = [
    'CREAR'     => 'Creó el presupuesto',
    'MODIFICAR' => 'Modificó',
    'ELIMINAR'  => 'Eliminó el presupuesto',
    'DOCUMENTO' => 'Documento',
    'HOJA'      => 'Hoja del presupuesto',
    'LIGAR'     => 'Ligó (Facturas y Easy-Glass)',
    'DESLIGAR'  => 'Quitó lo ligado',
    'ARCHIVO'   => 'Archivo (Facturas y Easy-Glass)',
    'OBRA'      => 'Control de obra',
    'COPIAR'    => 'Duplicó el presupuesto',
];

// IP de quien hace la petición (en Vercel llega en X-Forwarded-For)
function acrineoIp(): ?string
{
    $candidatos = [];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) $candidatos[] = trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    $candidatos[] = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    foreach ($candidatos as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
    }
    return null;
}

// Respaldo de lo eliminado en la bitácora, para «Restablecer» (migración 047)
function acrineoHistorialRespaldoDisponible(): bool
{
    static $si = null;
    return $si ??= bd_tiene_columna('AW', 'acrineo_presupuesto_historial', 'respaldo');
}

// Registra uno o varios renglones: [[campo, valor_anterior, valor_nuevo], …] (una sola consulta).
// $respaldo (JSON) se guarda con los renglones si la migración 047 está aplicada.
function acrineoRegistrar(int $presupuestoId, string $usuario, string $accion, array $renglones, ?string $respaldo = null): void
{
    if (!$renglones) return;
    $ip = acrineoIp();
    $conRespaldo = $respaldo !== null && acrineoHistorialRespaldoDisponible();
    $valores = [];
    $params = [];
    foreach ($renglones as [$campo, $antes, $despues]) {
        $valores[] = $conRespaldo ? '(?, ?, ?, ?, ?, ?, ?, cast(? as jsonb))' : '(?, ?, ?, ?, ?, ?, ?)';
        array_push($params, $presupuestoId, mb_substr($usuario, 0, 50), $accion,
            $campo === null ? null : mb_substr((string) $campo, 0, 120),
            $antes === null ? null : mb_substr((string) $antes, 0, 4000),
            $despues === null ? null : mb_substr((string) $despues, 0, 4000), $ip);
        if ($conRespaldo) $params[] = $respaldo;
    }
    bd_ejecutar('AW', 'insert into acrineo_presupuesto_historial (presupuesto_id, usuario, accion, campo, valor_anterior, valor_nuevo, ip'
        . ($conRespaldo ? ', respaldo' : '') . ') values ' . implode(', ', $valores), $params);
}

function acrineoHistorial(int $presupuestoId, int $limite = 300): array
{
    $resp = acrineoHistorialRespaldoDisponible()
        ? "respaldo is not null as con_respaldo, restablecido_por, to_char(restablecido_en at time zone ?, 'YYYY-MM-DD HH24:MI') as restablecido_en"
        : 'false as con_respaldo, null as restablecido_por, null as restablecido_en';
    $params = acrineoHistorialRespaldoDisponible() ? [nube_zona(), nube_zona(), $presupuestoId] : [nube_zona(), $presupuestoId];
    $params[] = max(1, min(1000, $limite));
    $filas = bd_filas('AW', "select historial_id as id, to_char(fecha at time zone ?, 'YYYY-MM-DD HH24:MI:SS') as fecha, usuario, accion,
                                    campo, valor_anterior, valor_nuevo, ip, $resp
                               from acrineo_presupuesto_historial where presupuesto_id = ?
                              order by fecha desc, historial_id desc limit ?", $params);
    foreach ($filas as &$f) {
        $f['id'] = (int) $f['id'];
        $f['accion_texto'] = ACRINEO_ACCIONES_HISTORIAL[$f['accion']] ?? $f['accion'];
        $f['con_respaldo'] = in_array($f['con_respaldo'], [true, 't', 'true', 1, '1'], true);
    }
    return $filas;
}
