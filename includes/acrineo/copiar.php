<?php
// ACRINEO · Copiar un presupuesto completo (Catálogo de presupuestos › clic derecho › Duplicar): crea otro ACN-… con los
// mismos datos generales, opciones, partidas, conceptos y matrices (con sus submatrices), en BORRADOR y a nombre de
// quien copia. NO copia lo que es del original: historial, documentos, Facturas y Easy-Glass (ligados y archivos),
// compartidos, anclados ni su obra.
// Se copia por tabla con insert … select (sin traer los renglones a PHP) y las columnas se leen de la base, así las
// columnas que agreguen migraciones futuras se copian solas.
require_once __DIR__ . '/historial.php';

// Tablas de uno o varios renglones por presupuesto que se copian tal cual (si existen)
const ACRINEO_COPIA_TABLAS = ['acrineo_presupuesto_generales', 'acrineo_presupuesto_licitacion', 'acrineo_presupuesto_calculo',
    'acrineo_presupuesto_configuracion', 'acrineo_presupuesto_fasar', 'acrineo_presupuesto_monedas', 'acrineo_presupuesto_insumos',
    'acrineo_ch_parametros', 'acrineo_ch_factores'];

// [columna => es identidad] de la tabla, sin las columnas calculadas
function acrineoCopiaColumnas(string $tabla): array
{
    $cols = [];
    foreach (bd_filas('AW', "select column_name, is_identity from information_schema.columns
                              where table_schema = current_schema() and table_name = ? and is_generated = 'NEVER'
                              order by ordinal_position", [$tabla]) as $c) {
        $cols[$c['column_name']] = $c['is_identity'] === 'YES';
    }
    return $cols;
}

// insert into $tabla (…) select … from $tabla t $desde. $poner: columna => [expresión SQL, parámetros…] en lugar de
// t.columna (sus parámetros se acomodan solos en el orden de las columnas); las columnas de identidad que no estén en
// $poner se omiten (toman su id nuevo). $params son los de $desde.
function acrineoCopiaTabla(string $tabla, array $poner, string $desde, array $params): int
{
    $destino = $origen = $valores = [];
    foreach (acrineoCopiaColumnas($tabla) as $c => $identidad) {
        if (array_key_exists($c, $poner)) {
            $x = (array) $poner[$c];
            $destino[] = $c;
            $origen[] = array_shift($x);
            array_push($valores, ...$x);
        } elseif (!$identidad) {
            $destino[] = $c;
            $origen[] = "t.$c";
        }
    }
    return bd_ejecutar('AW', "insert into $tabla (" . implode(', ', $destino) . ') select ' . implode(', ', $origen) . " from $tabla t $desde",
        array_merge($valores, $params));
}

// Ids nuevos para los renglones de $tabla que cumplen $where: JSON [{viejo, nuevo}, …] para jsonb_to_recordset
function acrineoCopiaMapa(string $tabla, string $col, string $where, array $params): string
{
    return (string) bd_valor('AW', "select coalesce(json_agg(json_build_object('viejo', $col, 'nuevo', nextval(pg_get_serial_sequence('$tabla', '$col')))), '[]')
                                      from (select $col from $tabla where $where order by $col) x", $params);
}

function acrineoCopiarPresupuesto(int $origenId, string $usuario): array
{
    $usuario = mb_substr($usuario, 0, 50);
    $o = bd_fila('AW', 'select presupuesto_id, codigo, nombre from acrineo_presupuestos where presupuesto_id = ? and deleted_at is null', [$origenId]);
    if (!$o) throw new AcrineoError('El presupuesto ya no existe.', 404);
    @set_time_limit(120);

    $pdo = bd_pdo('AW');
    $pdo->beginTransaction();
    try {
        $id = (int) bd_valor('AW', "select nextval(pg_get_serial_sequence('acrineo_presupuestos', 'presupuesto_id'))");
        $cols = acrineoCopiaColumnas('acrineo_presupuestos');
        $poner = ['presupuesto_id' => ['?', $id], 'codigo' => ["'ACN-' || lpad(?::text, 6, '0')", $id],
                  'nombre' => ['?', mb_substr($o['nombre'] . ' (copia)', 0, 150)], 'estatus' => "'BORRADOR'",
                  'propietario' => ['?', $usuario], 'created_by' => ['?', $usuario], 'updated_by' => ['?', $usuario],
                  'created_at' => 'now()', 'updated_at' => 'now()', 'version' => '1', 'deleted_at' => 'null'];
        foreach (['neodata_obra', 'neodata_fecha', 'neodata_archivo'] as $c) if (isset($cols[$c])) $poner[$c] = 'null';   // no es la obra de Neodata
        acrineoCopiaTabla('acrineo_presupuestos', $poner, 'where t.presupuesto_id = ?', [$origenId]);

        foreach (ACRINEO_COPIA_TABLAS as $t) {
            if (bd_tiene_tabla('AW', $t)) acrineoCopiaTabla($t, ['presupuesto_id' => ['?', $id]], 'where t.presupuesto_id = ?', [$origenId]);
        }

        // Partidas (árbol), conceptos, conceptos de cada partida y matrices (las submatrices apuntan a su renglón padre)
        $junta = fn(string $a, string $col) => "join jsonb_to_recordset(?::jsonb) $a(viejo bigint, nuevo bigint) on $a.viejo = t.$col";
        $padre = fn(string $json) => ['(select x.nuevo from jsonb_to_recordset(?::jsonb) x(viejo bigint, nuevo bigint) where x.viejo = t.padre_id)', $json];
        $partidas = acrineoCopiaMapa('acrineo_partidas', 'partida_id', 'presupuesto_id = ?', [$origenId]);
        acrineoCopiaTabla('acrineo_partidas', ['partida_id' => 'm.nuevo', 'presupuesto_id' => ['?', $id], 'padre_id' => $padre($partidas)],
            $junta('m', 'partida_id'), [$partidas]);
        $conceptos = acrineoCopiaMapa('acrineo_conceptos', 'concepto_id', 'presupuesto_id = ?', [$origenId]);
        acrineoCopiaTabla('acrineo_conceptos', ['concepto_id' => 'm.nuevo', 'presupuesto_id' => ['?', $id]], $junta('m', 'concepto_id'), [$conceptos]);
        acrineoCopiaTabla('acrineo_partida_conceptos', ['partida_id' => 'p.nuevo', 'concepto_id' => 'c.nuevo'],
            $junta('p', 'partida_id') . ' ' . $junta('c', 'concepto_id'), [$partidas, $conceptos]);
        if (bd_tiene_tabla('AW', 'acrineo_matriz')) {
            $matriz = acrineoCopiaMapa('acrineo_matriz', 'matriz_id',
                'concepto_id in (select concepto_id from acrineo_conceptos where presupuesto_id = ?)', [$origenId]);
            $poner = ['matriz_id' => 'm.nuevo', 'concepto_id' => 'c.nuevo'];
            if (isset(acrineoCopiaColumnas('acrineo_matriz')['padre_id'])) $poner['padre_id'] = $padre($matriz);
            acrineoCopiaTabla('acrineo_matriz', $poner, $junta('m', 'matriz_id') . ' ' . $junta('c', 'concepto_id'), [$matriz, $conceptos]);
        }

        $codigo = 'ACN-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
        acrineoRegistrar($id, $usuario, 'CREAR', [['Presupuesto', null, "$codigo · duplicado de {$o['codigo']} · {$o['nombre']}"]]);
        acrineoRegistrar($origenId, $usuario, 'COPIAR', [['Se duplicó como', null, $codigo]]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    return ['id' => $id, 'codigo' => $codigo, 'origen' => $o['codigo']];
}
