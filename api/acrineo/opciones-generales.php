<?php
// ACRINEO · Opciones generales (F11) y Configuración (Shift+H).
//   GET  api/acrineo/opciones-generales.php                       opciones + logotipo de la Hoja Membretada
//   GET  api/acrineo/opciones-generales.php?recurso=codigo&id=N   siguiente código consecutivo de concepto del presupuesto N
//   POST api/acrineo/opciones-generales.php  {opción: valor, …}   guarda (permiso «Configuración de ACRINEO»)
define('ACRI_API', true);
require __DIR__ . '/../../includes/sesion.php';
require __DIR__ . '/../../includes/respuesta.php';
require_once __DIR__ . '/../../includes/bd.php';
require __DIR__ . '/../../includes/acrineo/permisos.php';
require __DIR__ . '/../../includes/acrineo/opciones-generales.php';
require_once __DIR__ . '/../../includes/membrete.php';

acrineoExigir('presupuestos.ver');
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($metodo !== 'GET') exigirCsrf();
$usuario = (string) $usuarioSesion;
$puedeConfigurar = acrineoPuede('configuracion');
session_write_close();

try {
    if ($metodo === 'GET') {
        if (($_GET['recurso'] ?? '') === 'codigo') {
            responder(['ok' => true, 'codigo' => acrineoCodigoConsecutivo(max(0, (int) ($_GET['id'] ?? 0)))]);
        }
        $m = membreteImpresion();
        responder(['ok' => true, 'opciones' => acrineoOpcGenerales(), 'disponible' => acrineoOpcGeneralesDisponible(),
                   'puede' => $puedeConfigurar, 'logo' => $m['logo'] ?? null, 'logo_propio' => !empty($m['logo_propio'])]);
    }
    if ($metodo === 'POST') {
        if (!$puedeConfigurar) error('No tienes permiso para cambiar las Opciones generales (Configuración de ACRINEO).', 403);
        responder(['ok' => true, 'opciones' => acrineoOpcGeneralesGuardar(entrada(), $usuario)]);
    }
    error('Método no permitido.', 405);
} catch (AcrineoError $e) {
    responder(['ok' => false, 'error' => $e->getMessage(), 'errores' => (object) $e->errores], $e->http);
} catch (Throwable $e) {
    error_log('ACRINEO api/opciones-generales: ' . $e->getMessage());
    error('No se pudieron leer las opciones generales.', 500);
}
