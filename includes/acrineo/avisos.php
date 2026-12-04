<?php
// ACRINEO · Avisos por correo (como Neodata): al compartir un presupuesto se avisa a los usuarios nuevos, al eliminarlo
// se avisa al propietario y a con quienes estaba compartido, y el «Cálculo» puede mandar el respaldo (JSON) por correo.
// Se envía con Resend (https://resend.com). En Vercel › Environment Variables:
//   RESEND_API_KEY    la clave de la API (re_…)
//   CORREO_REMITENTE  quien envía, de un dominio verificado en Resend: «ACRINEO <avisos@tudominio.com>»
//   ACRI_URL          (opcional) dirección pública del sistema, para el enlace del aviso: https://…vercel.app
// Sin esas variables no se manda nada y todo lo demás funciona igual. Los avisos nunca detienen la operación: si el
// correo falla, se anota en el log del servidor. El correo de cada usuario es el de Administración › Usuarios.
require_once __DIR__ . '/../nube.php';

function acriCorreoConfigurado(): bool
{
    return acri_env('RESEND_API_KEY') !== '' && acri_env('CORREO_REMITENTE') !== '';
}

// Envía un correo. $adjuntos: [[nombre, contenido]]. Devuelve null si se envió o el texto del error.
function acriCorreoEnviar(array $para, string $asunto, string $html, array $adjuntos = []): ?string
{
    if (!acriCorreoConfigurado()) return 'El envío de correo no está configurado (RESEND_API_KEY y CORREO_REMITENTE).';
    $para = array_values(array_unique(array_filter(array_map('trim', $para), fn($c) => filter_var($c, FILTER_VALIDATE_EMAIL))));
    if (!$para) return 'No hay una dirección de correo válida.';
    $datos = ['from' => acri_env('CORREO_REMITENTE'), 'to' => array_slice($para, 0, 50), 'subject' => $asunto, 'html' => $html];
    if ($adjuntos) $datos['attachments'] = array_map(fn($a) => ['filename' => $a[0], 'content' => base64_encode($a[1])], $adjuntos);
    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . acri_env('RESEND_API_KEY'), 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($datos, JSON_UNESCAPED_UNICODE),
    ]);
    $resp = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($resp === false) { error_log("ACRINEO correo: $err"); return 'No se pudo conectar con el servicio de correo.'; }
    if ($http >= 300) {
        $m = json_decode((string) $resp, true)['message'] ?? "HTTP $http";
        error_log("ACRINEO correo ($http): $m");
        return "El servicio de correo respondió: $m";
    }
    return null;
}

// Correos de los usuarios (por login), sin repetir
function acrineoCorreosDe(array $logins): array
{
    $logins = array_values(array_unique(array_filter(array_map(fn($l) => mb_strtolower(trim((string) $l)), $logins))));
    if (!$logins) return [];
    $filas = bd_filas('AW', 'select correo from usuarios where lower(login) in (' . implode(',', array_fill(0, count($logins), '?')) . ")
                              and correo is not null and btrim(correo) <> ''", $logins);
    return array_values(array_unique(array_column($filas, 'correo')));
}

function acrineoCorreoUrl(int $id): string
{
    $base = rtrim(acri_env('ACRI_URL'), '/');
    if ($base === '' && !empty($_SERVER['HTTP_HOST'])) $base = (($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
    return $base === '' ? '' : "$base/acrineo-hoja.php?id=$id";
}

function acrineoCorreoHtml(string $titulo, string $cuerpo, string $url = ''): string
{
    $h = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    return '<div style="font-family:Segoe UI,Arial,sans-serif;font-size:14px;color:#222;max-width:560px">'
        . '<div style="background:#1f5fae;color:#fff;padding:10px 16px;font-weight:700">ACRINEO · ACRI GLASS</div>'
        . '<div style="padding:16px;border:1px solid #dde"><h2 style="margin:0 0 10px;font-size:17px">' . $h($titulo) . '</h2>'
        . '<p style="margin:0 0 14px;line-height:1.5">' . nl2br($h($cuerpo)) . '</p>'
        . ($url !== '' ? '<p><a href="' . $h($url) . '" style="background:#1f5fae;color:#fff;padding:8px 16px;border-radius:16px;text-decoration:none">Abrir el presupuesto</a></p>' : '')
        . '<p style="margin:14px 0 0;color:#888;font-size:12px">Aviso automático; no respondas a este correo.</p></div></div>';
}

// Aviso a los usuarios con quienes se acaba de compartir (los que no estaban antes)
function acrineoAvisarCompartido(int $id, array $nuevos, string $usuario): void
{
    if (!$nuevos || !acriCorreoConfigurado()) return;
    try {
        $p = bd_fila('AW', 'select codigo, nombre from acrineo_presupuestos where presupuesto_id = ?', [$id]);
        foreach ($nuevos as [$login, $nivel, $vig]) {
            $correos = acrineoCorreosDe([$login]);
            if (!$correos) continue;
            $txt = "$usuario compartió contigo el presupuesto {$p['codigo']} · {$p['nombre']} con permiso de "
                 . ($nivel === 'escritura' ? 'escritura (puedes modificarlo)' : 'lectura (solo consulta)') . ($vig ? " hasta el $vig" : '') . '.';
            acriCorreoEnviar($correos, "ACRINEO: te compartieron el presupuesto {$p['codigo']}", acrineoCorreoHtml('Presupuesto compartido contigo', $txt, acrineoCorreoUrl($id)));
        }
    } catch (Throwable $e) { error_log('ACRINEO aviso compartir: ' . $e->getMessage()); }
}

// Aviso al propietario y a los compartidos de los presupuestos eliminados (menos a quien los eliminó)
function acrineoAvisarEliminados(array $filas, string $usuario): void
{
    if (!$filas || !acriCorreoConfigurado()) return;
    try {
        foreach ($filas as $f) {
            $logins = [$f['propietario'] ?? ''];
            if (function_exists('acrineoCompartirDisponible') && acrineoCompartirDisponible()) {
                $logins = array_merge($logins, array_column(bd_filas('AW', 'select usuario from acrineo_presupuesto_compartidos where presupuesto_id = ?', [$f['presupuesto_id']]), 'usuario'));
            }
            $logins = array_filter($logins, fn($l) => mb_strtolower(trim((string) $l)) !== mb_strtolower(trim($usuario)));
            $correos = acrineoCorreosDe($logins);
            if (!$correos) continue;
            $txt = "$usuario eliminó el presupuesto {$f['codigo']} · {$f['nombre']} el " . date('Y-m-d H:i') . ".\nUn administrador puede restablecerlo si fue un error.";
            acriCorreoEnviar($correos, "ACRINEO: se eliminó el presupuesto {$f['codigo']}", acrineoCorreoHtml('Presupuesto eliminado', $txt));
        }
    } catch (Throwable $e) { error_log('ACRINEO aviso eliminar: ' . $e->getMessage()); }
}

// Respaldo por correo (ventana Cálculo): el JSON del presupuesto como adjunto, al correo del usuario. Devuelve el mensaje.
function acrineoRespaldoCorreo(int $id, string $usuario): string
{
    if (!acriCorreoConfigurado()) return 'No se envió el respaldo: el correo no está configurado en el servidor.';
    $correos = acrineoCorreosDe([$usuario]);
    if (!$correos) return 'No se envió el respaldo: tu usuario no tiene correo (Administración › Usuarios).';
    try {
        require_once __DIR__ . '/respaldo.php';
        $r = acrineoRespaldo([$id], $usuario);
        $p = $r['presupuestos'][0];
        $nombre = 'respaldo-' . preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $p['codigo']) . '-' . date('Ymd-His') . '.json';
        $err = acriCorreoEnviar($correos, "ACRINEO: respaldo del presupuesto {$p['codigo']}",
            acrineoCorreoHtml('Respaldo del presupuesto', "Adjunto va el respaldo de {$p['codigo']} · {$p['nombre']} después del cálculo (el mismo archivo que baja «Respaldo» del catálogo de presupuestos).",acrineoCorreoUrl($id)),
            [[$nombre, json_encode($r, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)]]);
        return $err === null ? 'Respaldo enviado a ' . implode(', ', $correos) . '.' : "No se envió el respaldo. $err";
    } catch (Throwable $e) {
        error_log('ACRINEO respaldo por correo: ' . $e->getMessage());
        return 'No se envió el respaldo: ' . $e->getMessage();
    }
}
