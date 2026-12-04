<?php
// ACRINEO · Respaldo completo de presupuestos (Catálogo › Respaldar) y «Restaurar respaldo».
// Formato 2: además del Detalle (como el formato 1) trae «datos»: los renglones tal cual de cada tabla del presupuesto
// (encabezado, generales, licitación, cálculo, configuración, FASAR, monedas, insumos, C.H., partidas, conceptos,
// conceptos de cada partida y matrices con submatrices). Los números van como texto para no perder decimales.
// No trae historial, documentos (solo su lista), Facturas y Easy-Glass, compartidos ni la obra.
// Restaurar: (A) como presupuesto nuevo, otro ACN-… en BORRADOR; (B) encima del presupuesto con el mismo código.
// Las columnas se leen de la base (acrineoCopiaColumnas), así un respaldo viejo entra aunque luego haya columnas nuevas.
require_once __DIR__ . '/presupuestos.php';
require_once __DIR__ . '/copiar.php';

const ACRINEO_RESPALDO_FORMATO = 2;

// Renglones de $tabla que cumplen $where, como arreglos (los números como texto)
function acrineoRespFilas(string $tabla, string $where, array $params): array
{
    if (!bd_tiene_tabla('AW', $tabla)) return [];
    $json = bd_valor('AW', "select coalesce(jsonb_agg(x.j), '[]'::jsonb)::text
                              from $tabla t
                              cross join lateral (select jsonb_object_agg(e.key, case when jsonb_typeof(e.value) = 'number'
                                                         then to_jsonb(e.value #>> '{}') else e.value end) as j
                                                    from jsonb_each(to_jsonb(t)) e) x
                             where $where", $params);
    return json_decode((string) $json, true) ?: [];
}

// Todo lo del presupuesto $id para el respaldo
function acrineoRespDatos(int $id): array
{
    $d = ['acrineo_presupuestos' => acrineoRespFilas('acrineo_presupuestos', 't.presupuesto_id = ?', [$id])];
    foreach (ACRINEO_COPIA_TABLAS as $t) $d[$t] = acrineoRespFilas($t, 't.presupuesto_id = ?', [$id]);
    $d['acrineo_partidas'] = acrineoRespFilas('acrineo_partidas', 't.presupuesto_id = ?', [$id]);
    $d['acrineo_conceptos'] = acrineoRespFilas('acrineo_conceptos', 't.presupuesto_id = ?', [$id]);
    $d['acrineo_partida_conceptos'] = acrineoRespFilas('acrineo_partida_conceptos',
        't.partida_id in (select partida_id from acrineo_partidas where presupuesto_id = ?)', [$id]);
    $d['acrineo_matriz'] = acrineoRespFilas('acrineo_matriz',
        't.concepto_id in (select concepto_id from acrineo_conceptos where presupuesto_id = ?)', [$id]);
    return $d;
}

// Lo que se descarga (y lo que manda el correo de Cálculo)
function acrineoRespaldo(array $ids, string $usuario): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($i) => $i > 0)));
    if (!$ids) throw new AcrineoError('Selecciona al menos un presupuesto.');
    if (count($ids) > 100) throw new AcrineoError('Se pueden respaldar hasta 100 presupuestos a la vez.');
    @set_time_limit(120);
    $lista = [];
    foreach ($ids as $id) {
        $p = acrineoObtener($id);
        if ($p === null) continue;
        $p['documentos'] = acrineoDocListar($id);
        $p['datos'] = acrineoRespDatos($id);
        $lista[] = $p;
    }
    if (!$lista) throw new AcrineoError('Los presupuestos seleccionados ya no existen.', 404);
    return ['sistema' => 'ACRINEO · ACRI GLASS', 'formato' => ACRINEO_RESPALDO_FORMATO, 'generado' => date('c'), 'usuario' => $usuario, 'presupuestos' => $lista];
}

// ---------------------------------------------------------------------------------------------- Restaurar

// insert into $tabla (…) select … from los renglones del respaldo. Solo las columnas que existen en la tabla Y vienen en
// el respaldo (las demás toman su valor por omisión); $poner como en acrineoCopiaTabla; $juntas con sus parámetros al final.
function acrineoRestTabla(string $tabla, array $filas, array $poner, string $juntas = '', array $params = []): int
{
    if (!$filas || !bd_tiene_tabla('AW', $tabla)) return 0;
    $claves = [];
    foreach ($filas as $f) if (is_array($f)) $claves += array_flip(array_keys($f));
    $destino = $origen = $valores = [];
    foreach (acrineoCopiaColumnas($tabla) as $c => $identidad) {
        if (array_key_exists($c, $poner)) {
            $x = (array) $poner[$c];
            $destino[] = $c;
            $origen[] = array_shift($x);
            array_push($valores, ...$x);
        } elseif (!$identidad && isset($claves[$c])) {
            $destino[] = $c;
            $origen[] = "t.$c";
        }
    }
    return bd_ejecutar('AW', "insert into $tabla (" . implode(', ', $destino) . ') select ' . implode(', ', $origen)
        . " from jsonb_populate_recordset(null::$tabla, cast(? as jsonb)) t $juntas",
        array_merge($valores, [json_encode(array_values($filas), JSON_UNESCAPED_UNICODE)], $params));
}

// Ids nuevos para los ids viejos del respaldo: JSON [{viejo, nuevo}, …]
function acrineoRestMapa(string $tabla, string $col, array $filas): string
{
    $viejos = array_values(array_unique(array_map('intval', array_column($filas, $col))));
    return (string) bd_valor('AW', "select coalesce(json_agg(json_build_object('viejo', v::bigint, 'nuevo', nextval(pg_get_serial_sequence(?, ?)))), '[]')
                                      from jsonb_array_elements_text(cast(? as jsonb)) v", [$tabla, $col, json_encode($viejos)]);
}

// Revisa que lo subido sea un presupuesto de un respaldo completo; regresa sus «datos»
function acrineoRestValidar(array $p): array
{
    $d = $p['datos'] ?? null;
    if (!is_array($d) || !is_array($d['acrineo_presupuestos'] ?? null) || count($d['acrineo_presupuestos']) !== 1 || !is_array($d['acrineo_presupuestos'][0]))
        throw new AcrineoError('Este respaldo es del formato anterior: solo trae el Detalle, sin partidas, conceptos ni matrices, y no se puede restaurar. '
            . 'Descarga un respaldo nuevo con «Respaldar».', 422);
    foreach ($d as $t => $filas) {
        if (!is_array($filas)) throw new AcrineoError("El respaldo está dañado ($t).", 422);
        foreach ($filas as $f) if (!is_array($f)) throw new AcrineoError("El respaldo está dañado ($t).", 422);
    }
    return $d;
}

// Pone en el presupuesto $id todo lo del respaldo (salvo el encabezado), con ids nuevos
function acrineoRestContenido(int $id, array $d): array
{
    foreach (ACRINEO_COPIA_TABLAS as $t) acrineoRestTabla($t, $d[$t] ?? [], ['presupuesto_id' => ['?', $id]]);

    $junta = fn(string $a, string $col) => "join jsonb_to_recordset(cast(? as jsonb)) $a(viejo bigint, nuevo bigint) on $a.viejo = t.$col";
    $padre = fn(string $json) => ['(select x.nuevo from jsonb_to_recordset(cast(? as jsonb)) x(viejo bigint, nuevo bigint) where x.viejo = t.padre_id)', $json];
    $partidas = $d['acrineo_partidas'] ?? [];
    $conceptos = $d['acrineo_conceptos'] ?? [];
    $mapaP = acrineoRestMapa('acrineo_partidas', 'partida_id', $partidas);
    $n = ['partidas' => acrineoRestTabla('acrineo_partidas', $partidas,
        ['partida_id' => 'm.nuevo', 'presupuesto_id' => ['?', $id], 'padre_id' => $padre($mapaP)], $junta('m', 'partida_id'), [$mapaP])];
    $mapaC = acrineoRestMapa('acrineo_conceptos', 'concepto_id', $conceptos);
    $n['conceptos'] = acrineoRestTabla('acrineo_conceptos', $conceptos, ['concepto_id' => 'm.nuevo', 'presupuesto_id' => ['?', $id]],
        $junta('m', 'concepto_id'), [$mapaC]);
    acrineoRestTabla('acrineo_partida_conceptos', $d['acrineo_partida_conceptos'] ?? [], ['partida_id' => 'p.nuevo', 'concepto_id' => 'c.nuevo'],
        $junta('p', 'partida_id') . ' ' . $junta('c', 'concepto_id'), [$mapaP, $mapaC]);
    $matriz = $d['acrineo_matriz'] ?? [];
    if ($matriz && bd_tiene_tabla('AW', 'acrineo_matriz')) {
        $mapaM = acrineoRestMapa('acrineo_matriz', 'matriz_id', $matriz);
        $poner = ['matriz_id' => 'm.nuevo', 'concepto_id' => 'c.nuevo'];
        if (isset(acrineoCopiaColumnas('acrineo_matriz')['padre_id'])) $poner['padre_id'] = $padre($mapaM);
        acrineoRestTabla('acrineo_matriz', $matriz, $poner, $junta('m', 'matriz_id') . ' ' . $junta('c', 'concepto_id'), [$mapaM, $mapaC]);
    }
    return $n;
}

// Código del presupuesto en la base con ese código (también si está eliminado), o null
function acrineoRestDestino(string $codigo): ?array
{
    return bd_fila('AW', 'select presupuesto_id, codigo, nombre, deleted_at is not null as eliminado from acrineo_presupuestos where upper(codigo) = upper(?)', [$codigo]);
}

// Restaura un presupuesto del respaldo. $modo: 'nuevo' (A) o 'reemplazar' (B, encima del que tiene su mismo código).
// $exigirEscritura(int $id) revisa el acceso al presupuesto que se reemplaza.
function acrineoRestaurar(array $p, string $modo, string $usuario, ?callable $exigirEscritura = null): array
{
    $d = acrineoRestValidar($p);
    $enc = $d['acrineo_presupuestos'][0];
    $usuario = mb_substr($usuario, 0, 50);
    $codigoResp = (string) ($enc['codigo'] ?? $p['codigo'] ?? '');
    $nombre = (string) ($enc['nombre'] ?? $p['nombre'] ?? '');
    @set_time_limit(180);

    $pdo = bd_pdo('AW');
    $pdo->beginTransaction();
    try {
        if ($modo === 'nuevo') {
            $id = (int) bd_valor('AW', "select nextval(pg_get_serial_sequence('acrineo_presupuestos', 'presupuesto_id'))");
            $cols = acrineoCopiaColumnas('acrineo_presupuestos');
            $poner = ['presupuesto_id' => ['?', $id], 'codigo' => ["'ACN-' || lpad(?::text, 6, '0')", $id],
                      'nombre' => ['?', mb_substr($nombre . ' (restaurado)', 0, 150)], 'estatus' => "'BORRADOR'",
                      'propietario' => ['?', $usuario], 'created_by' => ['?', $usuario], 'updated_by' => ['?', $usuario],
                      'created_at' => 'now()', 'updated_at' => 'now()', 'version' => '1', 'deleted_at' => 'null'];
            foreach (['neodata_obra', 'neodata_fecha', 'neodata_archivo'] as $c) if (isset($cols[$c])) $poner[$c] = 'null';
            acrineoRestTabla('acrineo_presupuestos', [$enc], $poner);
            $codigo = 'ACN-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
            $n = acrineoRestContenido($id, $d);
            acrineoRegistrar($id, $usuario, 'CREAR', [['Presupuesto', null, "$codigo · restaurado del respaldo de $codigoResp · $nombre"]]);
        } elseif ($modo === 'reemplazar') {
            $dest = acrineoRestDestino($codigoResp);
            if (!$dest) throw new AcrineoError("No existe el presupuesto $codigoResp para reemplazarlo: restáuralo como presupuesto nuevo.", 404);
            $id = (int) $dest['presupuesto_id'];
            $codigo = $dest['codigo'];
            if ($exigirEscritura) $exigirEscritura($id);
            bd_fila('AW', 'select 1 from acrineo_presupuestos where presupuesto_id = ? for update', [$id]);

            // Quita la hoja y las opciones actuales (los renglones de partida y las matrices se van en cascada)
            bd_ejecutar('AW', 'delete from acrineo_partidas where presupuesto_id = ?', [$id]);
            bd_ejecutar('AW', 'delete from acrineo_conceptos where presupuesto_id = ?', [$id]);
            foreach (ACRINEO_COPIA_TABLAS as $t) if (bd_tiene_tabla('AW', $t)) bd_ejecutar('AW', "delete from $t where presupuesto_id = ?", [$id]);

            // Encabezado: lo del respaldo, salvo id, código, propietario y fechas de alta
            $fijas = ['presupuesto_id', 'codigo', 'propietario', 'created_at', 'created_by', 'updated_at', 'updated_by', 'version', 'deleted_at'];
            $sets = [];
            foreach (acrineoCopiaColumnas('acrineo_presupuestos') as $c => $identidad) {
                if (!$identidad && !in_array($c, $fijas, true) && array_key_exists($c, $enc)) $sets[] = "$c = r.$c";
            }
            $cols = acrineoCopiaColumnas('acrineo_presupuestos');
            $sets[] = 'updated_by = ?';
            $sets[] = 'updated_at = now()';
            if (isset($cols['version'])) $sets[] = 'version = p.version + 1';
            if (isset($cols['deleted_at'])) $sets[] = 'deleted_at = null';
            bd_ejecutar('AW', 'update acrineo_presupuestos p set ' . implode(', ', $sets)
                . ' from jsonb_populate_record(null::acrineo_presupuestos, cast(? as jsonb)) r where p.presupuesto_id = ?',
                [$usuario, json_encode($enc, JSON_UNESCAPED_UNICODE), $id]);
            $n = acrineoRestContenido($id, $d);
            acrineoRegistrar($id, $usuario, 'MODIFICAR', [['Restauró el respaldo', null,
                "Respaldo del " . str_replace('T', ' ', substr((string) ($p['respaldo_generado'] ?? ''), 0, 16)) . " · {$n['partidas']} partida(s), {$n['conceptos']} concepto(s)"
                . ($dest['eliminado'] === true || $dest['eliminado'] === 't' ? ' · estaba eliminado' : '')]]);
        } else {
            throw new AcrineoError('Elige cómo restaurar: como presupuesto nuevo o encima del actual.');
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    return ['id' => $id, 'codigo' => $codigo, 'origen' => $codigoResp, 'partidas' => $n['partidas'], 'conceptos' => $n['conceptos']];
}
