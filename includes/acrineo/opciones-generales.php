<?php
// ACRINEO · Opciones generales (F11) y Configuración (Shift+H), como en Neodata PU Nube+. Valen para toda la organización
// (migración 040, tabla acrineo_opciones_generales). Sin la migración se usan los valores por omisión.
//   Parámetros:     tipo predeterminado de conceptos y de insumos de matriz, unidades por omisión del costo horario
//   Parámetros (2): logotipo (el de la Hoja Membretada) y caracteres del código consecutivo de conceptos nuevos
//   Configuración:  mostrar el acoplador de explosión de insumos por omisión
require_once __DIR__ . '/presupuestos.php';

const ACRINEO_OPC_DEFAULT = [
    'tipo_concepto'       => 4,       // 4 = destajo, como Neodata
    'tipo_matriz'         => 'MAT',   // insumo nuevo de la matriz
    'unidad_espera'       => 'HOR',
    'unidad_llantas'      => 'JGO',
    'unidad_piezas'       => 'JGO',
    'unidad_combustible'  => 'LT',
    'unidad_lubricante'   => 'LT',
    'unidad_adquisicion'  => 'PZA',
    'unidad_potencia'     => 'HP',
    'digitos_codigo'      => 6,       // código consecutivo de conceptos nuevos (2 a 20)
    'acoplador_default'   => true,    // mostrar la explosión de insumos acoplada al abrir la hoja
];
const ACRINEO_OPC_TIPOS_MATRIZ = ['MAT', 'MO', 'EQ', 'HER', 'BAS', 'OTR'];

function acrineoOpcGeneralesDisponible(): bool
{
    static $si = null;
    return $si ??= bd_tiene_tabla('AW', 'acrineo_opciones_generales');
}

function acrineoOpcGenerales(): array
{
    $o = ACRINEO_OPC_DEFAULT;
    if (acrineoOpcGeneralesDisponible()) {
        foreach (bd_filas('AW', 'select clave, valor from acrineo_opciones_generales') as $f) {
            if (array_key_exists($f['clave'], $o)) $o[$f['clave']] = json_decode((string) $f['valor'], true);
        }
    }
    return $o;
}

// Guarda lo que venga (solo claves conocidas, validadas). Regresa las opciones completas.
function acrineoOpcGeneralesGuardar(array $in, string $usuario): array
{
    if (!acrineoOpcGeneralesDisponible()) throw new AcrineoError('Falta aplicar la migración 040 (php herramientas/migrar.php --aplicar).', 503);
    $nuevo = [];
    $errores = [];
    foreach (ACRINEO_OPC_DEFAULT as $k => $def) {
        if (!array_key_exists($k, $in)) continue;
        $v = $in[$k];
        if ($k === 'tipo_concepto') {
            if (!is_numeric($v) || (int) $v < 0 || (int) $v > 99) $errores[$k] = 'Un número de 0 a 99.'; else $nuevo[$k] = (int) $v;
        } elseif ($k === 'tipo_matriz') {
            if (!in_array($v, ACRINEO_OPC_TIPOS_MATRIZ, true)) $errores[$k] = 'Tipo no válido.'; else $nuevo[$k] = $v;
        } elseif ($k === 'digitos_codigo') {
            if (!is_numeric($v) || (int) $v < 2 || (int) $v > 20) $errores[$k] = 'Mínimo 2, máximo 20.'; else $nuevo[$k] = (int) $v;
        } elseif ($k === 'acoplador_default') {
            $nuevo[$k] = in_array($v, [true, 1, '1', 'true'], true);
        } else {
            $v = mb_strtoupper(trim((string) $v));
            if ($v === '' || mb_strlen($v) > 20) $errores[$k] = 'De 1 a 20 caracteres.'; else $nuevo[$k] = $v;
        }
    }
    if ($errores) throw new AcrineoError('Revisa las opciones marcadas.', 422, $errores);
    foreach ($nuevo as $k => $v) {
        bd_ejecutar('AW', 'insert into acrineo_opciones_generales (clave, valor, updated_by) values (?, cast(? as jsonb), ?)
                           on conflict (clave) do update set valor = excluded.valor, updated_at = now(), updated_by = excluded.updated_by',
            [$k, json_encode($v), mb_substr($usuario, 0, 50)]);
    }
    return acrineoOpcGenerales();
}

// Siguiente código consecutivo de concepto del presupuesto: el número más alto de los códigos que son solo dígitos, + 1,
// con ceros a la izquierda hasta los caracteres de las Opciones generales
function acrineoCodigoConsecutivo(int $presupuestoId): string
{
    $n = max(2, min(20, (int) acrineoOpcGenerales()['digitos_codigo']));
    $max = bd_valor('AW', "select max(cast(codigo as numeric)) from acrineo_conceptos where presupuesto_id = ? and codigo ~ '^[0-9]{1,20}$'", [$presupuestoId]);
    return str_pad((string) ((int) $max + 1), $n, '0', STR_PAD_LEFT);
}
