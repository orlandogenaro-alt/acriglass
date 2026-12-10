<?php
// ACRINEO · «Generar archivo de intercambio» (Opciones del presupuesto). Arma, con el presupuesto, el Xn_Presupuesto.xlsx
// tal como lo deja Neodata PU Win+ (mismas 12 hojas, mismas columnas y los nombres definidos de «N_Campos Generales» y
// «PorcentajesCh», que Neodata usa para leer los datos generales), para que lo reciban Neodata y «Recibir archivo de
// intercambio» (js/acrineo/importar-neodata.js). El navegador (js/acrineo/hoja-procesos.js) escribe el Excel y lo comprime
// como OBRA_d-m-aaaa_HrHMnM.zip.
// Como en Neodata, cada insumo y concepto es UN código del catálogo general:
//   - dos renglones con el mismo código pero distinta descripción, unidad, tipo, costo o submatriz salen como
//     CÓDIGO, CÓDIGO-2, CÓDIGO-3… (para que ninguno pierda sus datos); un renglón sin código toma «INS-n»
//   - el % de desperdicio se suma a la cantidad (Neodata no lo tiene aparte): cantidad × (1 + % desp.)
//   - «÷» sale con el operador «/» de Neodata; % de M.O. / % de materiales, como insumo de porcentaje (Tipo % 2 / 1)
//   - las submatrices (básicos, cuadrillas) salen en Matrices con el código de su renglón
require_once __DIR__ . '/hoja.php';

const ACRINEO_INTERCAMBIO_TIPOS = ['MAT' => 1, 'MO' => 2, 'EQ' => 3, 'HER' => 3, 'BAS' => 4, 'OTR' => 5];

function acrineoIntercambio(array $ctx): array
{
    $id = $ctx['id'];
    $dc = $ctx['dec_costos'];
    $p = bd_fila('AW', "select p.codigo, p.nombre, p.descripcion, p.direccion, p.colonia, p.codigo_postal, p.estado, p.observaciones,
                               l.numero_licitacion, l.lugar_celebracion, l.numero_convocatoria,
                               to_char(l.fecha_licitacion, 'YYYY-MM-DD') as fecha_licitacion, to_char(l.fecha_publicacion, 'YYYY-MM-DD') as fecha_publicacion,
                               to_char(l.fecha_inicio, 'YYYY-MM-DD') as fecha_inicio, l.dias,
                               k.iva, k.decimales_costos, k.decimales_cantidades, k.decimales_explosion
                          from acrineo_presupuestos p
                          left join acrineo_presupuesto_licitacion l on l.presupuesto_id = p.presupuesto_id
                          left join acrineo_presupuesto_calculo k on k.presupuesto_id = p.presupuesto_id
                         where p.presupuesto_id = ?", [$id]);
    $txt = fn($v) => trim((string) ($v ?? ''));
    // ---- Catálogo general: un código por insumo/concepto distinto ----
    $catalogo = [];   // CÓDIGO (mayúsculas) => fila
    $firmas = [];     // CÓDIGO (mayúsculas) => firma de lo que representa
    $sinCodigo = 0;
    $registrar = function (string $codigo, string $firma, array $fila) use (&$catalogo, &$firmas, &$sinCodigo): array {
        $base = mb_substr(trim($codigo), 0, 30);
        if ($base === '') $base = 'INS-' . (++$sinCodigo);
        for ($n = 1; ; $n++) {
            $cod = $n === 1 ? $base : mb_substr($base, 0, 30 - strlen("-$n")) . "-$n";
            $K = mb_strtoupper($cod);
            if (!isset($firmas[$K])) { $firmas[$K] = $firma; $catalogo[$K] = ['codigo' => $cod] + $fila; return [$cod, true]; }
            if ($firmas[$K] === $firma) return [$cod, false];
        }
    };

    $conceptos = bd_filas('AW', 'select c.concepto_id, c.codigo, c.descripcion, c.unidad, c.costo, c.costo_origen, c.precio_alzado, c.precio_fijo, c.tipo'
        . acrineoColIndEsp() . ' from acrineo_conceptos c where c.presupuesto_id = ? order by c.codigo, c.concepto_id', [$id]);
    $codConcepto = [];   // concepto_id => código en el archivo
    $precio = [];        // concepto_id => precio unitario
    $indEsp = [];        // concepto_id => % de indirecto especial (solo los que lo tienen)
    foreach ($conceptos as $c) {
        $cid = (int) $c['concepto_id'];
        $desc = $txt($c['descripcion']);
        [$codConcepto[$cid]] = $registrar($txt($c['codigo']), "C$cid", ['descripcion_completa' => $desc, 'descripcion' => mb_substr($desc, 0, 40),
            'unidad' => $txt($c['unidad']), 'tipo' => (int) $c['tipo'] ?: 4, 'pct' => 0, 'tipo_pct' => 0, 'costo' => round((float) $c['costo'], 6)]);
        $esp = in_array($c['indirecto_especial'] ?? false, [true, 't', 1, '1'], true) && $c['indirecto_especial_pct'] !== null;
        if ($esp) $indEsp[$cid] = (float) $c['indirecto_especial_pct'];
        $precio[$cid] = acrineoPrecioConcepto((float) $c['costo'], $esp ? (float) $c['indirecto_especial_pct'] : $ctx['sobrecosto_pct'], $dc,
            in_array($c['precio_alzado'], [true, 't', 1, '1'], true), $c['precio_fijo'] === null ? null : (float) $c['precio_fijo']);
    }

    // ---- Matrices (con submatrices) ----
    $conOp = acrineoMatrizOperadorDisponible();
    $conPadre = acrineoSubmatrizDisponible();
    $porNivel = [];   // "concepto|padre" => [renglones en orden]
    foreach (bd_filas('AW', 'select m.matriz_id, m.concepto_id, ' . ($conPadre ? 'm.padre_id' : 'null as padre_id') . ', m.tipo, m.codigo, m.descripcion, m.unidad,
                              m.base, m.cantidad, m.desperdicio_pct, m.costo' . ($conOp ? ', m.operador, m.divisor' : ", '*' as operador, null as divisor") . '
                         from acrineo_matriz m join acrineo_conceptos c on c.concepto_id = m.concepto_id
                        where c.presupuesto_id = ? order by m.orden, m.matriz_id', [$id]) as $m) {
        $porNivel[$m['concepto_id'] . '|' . ($m['padre_id'] ?? '')][] = $m;
    }
    $matrices = [];
    $hechas = [];     // CÓDIGO M ya escrito
    // Firma de un nivel: lo que tiene cada renglón (con su submatriz), para saber si dos submatrices son la misma
    $firmaNivel = function (string $llave, int $prof) use (&$firmaNivel, $porNivel): string {
        if ($prof > 12) return '';
        $partes = [];
        foreach ($porNivel[$llave] ?? [] as $m) {
            $sub = isset($porNivel[$m['concepto_id'] . '|' . $m['matriz_id']]) ? $firmaNivel($m['concepto_id'] . '|' . $m['matriz_id'], $prof + 1) : '';
            $partes[] = implode('¦', [mb_strtoupper(trim((string) $m['codigo'])), trim((string) $m['tipo']), trim((string) $m['descripcion']), trim((string) $m['unidad']),
                $m['base'], (float) $m['cantidad'], (float) $m['desperdicio_pct'], $sub === '' ? round((float) $m['costo'], 6) : '', $m['operador'], $sub]);
        }
        return md5(implode("\n", $partes));
    };
    $escribirNivel = function (string $codigoM, string $llave, int $prof) use (&$escribirNivel, &$matrices, &$hechas, $porNivel, $registrar, $firmaNivel, $txt): void {
        if ($prof > 12) return;
        $hechas[mb_strtoupper($codigoM)] = true;
        $n = 0;
        foreach ($porNivel[$llave] ?? [] as $m) {
            $subLlave = $m['concepto_id'] . '|' . $m['matriz_id'];
            $tieneSub = isset($porNivel[$subLlave]);
            $tipo = trim((string) $m['tipo']);
            $tipoNeo = ACRINEO_INTERCAMBIO_TIPOS[$tipo] ?? 5;
            $desc = $txt($m['descripcion']);
            $base = $m['base'];
            $fila = ['descripcion_completa' => $desc, 'descripcion' => mb_substr($desc, 0, 40), 'unidad' => $txt($m['unidad']) ?: ($base ? '%' : ''), 'tipo' => $tipoNeo,
                     'pct' => $base ? 1 : 0, 'tipo_pct' => $base === 'pct_mo' ? 2 : ($base === 'pct_mat' ? 1 : 0), 'costo' => $base ? 0 : round((float) $m['costo'], 6)];
            $firma = $tieneSub ? 'M' . $firmaNivel($subLlave, $prof + 1)
                : implode('¦', [$tipo, $desc, mb_strtoupper($fila['unidad']), $base, $fila['costo']]);
            [$cod] = $registrar($txt($m['codigo']), $firma, $fila);
            // Cantidad como la entiende Neodata (el % de desperdicio va dentro)
            $factor = 1 + (float) $m['desperdicio_pct'] / 100;
            if ($base) { $op = '*'; $cant = (float) $m['cantidad'] / 100; }
            elseif ($m['operador'] === '/' && (float) $m['divisor'] > 0) { $op = '/'; $cant = (float) $m['divisor'] / $factor; }
            else { $op = '*'; $cant = (float) $m['cantidad'] * $factor; }
            $matrices[] = ['m' => $codigoM, 'i' => $cod, 'renglon' => ++$n, 'op' => $op, 'cantidad' => round($cant, 10)];
            if ($tieneSub && !isset($hechas[mb_strtoupper($cod)])) $escribirNivel($cod, $subLlave, $prof + 1);
        }
    };
    foreach ($conceptos as $c) {
        $cid = (int) $c['concepto_id'];
        if ($c['costo_origen'] === 'matriz' && isset($porNivel["$cid|"])) $escribirNivel($codConcepto[$cid], "$cid|", 0);
    }

    // ---- Partidas (WBS 1, 1.1, 1.2… en el orden del árbol) y Presupuesto (conceptos con su cantidad) ----
    $conWbs = acrineoPartidaWbsDisponible();
    $hijos = [];
    foreach (bd_filas('AW', 'select partida_id, padre_id, codigo, descripcion' . ($conWbs ? ', descripcion_corta' : ', null as descripcion_corta')
                          . ' from acrineo_partidas where presupuesto_id = ? order by orden, partida_id', [$id]) as $r) {
        $hijos[$r['padre_id'] ?? 0][] = $r;
    }
    $renglones = [];
    foreach (bd_filas('AW', 'select pc.partida_id, pc.concepto_id, pc.cantidad from acrineo_partida_conceptos pc
                               join acrineo_partidas p on p.partida_id = pc.partida_id
                              where p.presupuesto_id = ? order by pc.orden, pc.renglon_id', [$id]) as $r) {
        $renglones[(int) $r['partida_id']][] = $r;
    }
    $partidas = [];      // en el orden del árbol: [padre_wbs, wbs, código, renglón, descripción, descripción larga, costo, precio]
    $presupuesto = [];
    $control = 0;
    $usados = [];        // códigos de partida ya usados (Neodata no repite)
    $costos = [];
    foreach ($conceptos as $c) $costos[(int) $c['concepto_id']] = (float) $c['costo'];
    // Regresa [costo, precio] de la partida con sus subpartidas (Costo0 / Precio0 de la hoja Partidas)
    $recorrer = function (int $padre, string $padreWbs, int $prof) use (&$recorrer, &$partidas, &$presupuesto, &$control, &$usados,
                                                                       $hijos, $renglones, $codConcepto, $costos, $precio, $indEsp, $txt): array {
        $suma = [0.0, 0.0];
        if ($prof > 30) return $suma;
        foreach ($hijos[$padre] ?? [] as $k => $r) {
            $pid = (int) $r['partida_id'];
            $wbs = ($padreWbs === '' ? '' : "$padreWbs.") . ($k + 1);
            $desc = $txt($r['descripcion']);
            $cod = mb_substr($txt($r['codigo']), 0, 30);
            if ($cod === '' || isset($usados[mb_strtoupper($cod)])) $cod = 'P' . $wbs;
            for ($n = 2; isset($usados[mb_strtoupper($cod)]); $n++) $cod = 'P' . $wbs . '-' . $n;
            $usados[mb_strtoupper($cod)] = true;
            $i = count($partidas);
            $partidas[] = [$padreWbs, $wbs, $cod, ($k + 1) * 10, $txt($r['descripcion_corta']) ?: mb_substr($desc, 0, 40) ?: $cod, $desc ?: $cod, 0, 0];
            $tot = [0.0, 0.0];
            $n = 0;
            foreach ($renglones[$pid] ?? [] as $rc) {
                $cid = (int) $rc['concepto_id'];
                if (!isset($codConcepto[$cid])) continue;
                $q = (float) $rc['cantidad'];
                $presupuesto[] = ['wbs' => $wbs, 'partida' => $cod, 'codigo' => $codConcepto[$cid], 'control' => ++$control, 'renglon' => ++$n * 10,
                                  'cantidad' => $q, 'esp' => isset($indEsp[$cid]) ? 1 : 0, 'esp_pct' => $indEsp[$cid] ?? 0,
                                  'costo' => $costos[$cid], 'precio' => $precio[$cid]];
                $tot[0] += $q * $costos[$cid];
                $tot[1] += $q * $precio[$cid];
            }
            $sub = $recorrer($pid, $wbs, $prof + 1);
            $partidas[$i][6] = $tot[0] + $sub[0];
            $partidas[$i][7] = $tot[1] + $sub[1];
            $suma[0] += $partidas[$i][6];
            $suma[1] += $partidas[$i][7];
        }
        return $suma;
    };
    [$costoTotal, $precioTotal] = $recorrer(0, '', 0);

    // ---- Fechas (Excel: días desde 1899-12-30) ----
    $hoy = date('Y-m-d');
    $serie = function (?string $f) use ($hoy): array {
        $t = strtotime((preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $f) ? $f : $hoy) . ' 00:00:00 UTC');
        return ['v' => (int) round($t / 86400) + 25569, 'e' => 'fecha'];
    };
    $dias = max(1, (int) ($p['dias'] ?? 0));
    $inicio = $txt($p['fecha_inicio']) ?: $hoy;
    $fin = date('Y-m-d', strtotime("$inicio +" . ($dias - 1) . ' days'));

    return [
        'obra' => $txt($p['nombre']) ?: $p['codigo'], 'codigo' => $p['codigo'],
        'cuentas' => ['partidas' => count($partidas), 'presupuesto' => count($presupuesto), 'catalogo' => count($catalogo), 'matrices' => count($matrices)],
        'totales' => ['costo' => round($costoTotal, $dc), 'precio' => round($precioTotal, $dc)],
        'nombres' => acrineoIntercambioNombres(),
        'hojas' => acrineoIntercambioHojas([
            'codigodelaobra' => mb_substr($txt($p['nombre']) ?: (string) $p['codigo'], 0, 60),
            'nombredelaobra' => $txt($p['descripcion']) ?: $txt($p['nombre']),
            'observacionesobra' => $txt($p['observaciones']),
            'direcciondelaobra' => $txt($p['direccion']), 'coloniadelaobra' => $txt($p['colonia']), 'estadodelaobra' => $txt($p['estado']),
            'codigopostaldelaobra' => $txt($p['codigo_postal']),
            'fechadeconcurso' => $serie($p['fecha_licitacion'] ?: $inicio), 'numerodeconcurso' => $txt($p['numero_licitacion']),
            'direcciondeconcurso' => $txt($p['lugar_celebracion']),
            'fechainicio' => $serie($inicio), 'fechaterminacion' => $serie($fin),
            'totalpresupuestoprimeramoneda' => round($precioTotal, $dc), 'totalpresupuestosegundamoneda' => 0,
            'porcentajeivapresupuesto' => ['v' => round((float) ($p['iva'] ?? $ctx['iva']) / 100, 6), 'e' => 'pct'],
            'plazocalculado' => $dias, 'plazoreal' => $dias,
            'decimalesredondeo' => (int) ($p['decimales_costos'] ?? $dc),
            'decimalesredondeoconceptos' => (int) ($p['decimales_cantidades'] ?? $ctx['dec_cantidades']),
            'decimalesredondeoexplosion' => (int) ($p['decimales_explosion'] ?? 8),
            'numconvocatoria' => $txt($p['numero_convocatoria']), 'fechaconvocatoria' => $serie($p['fecha_publicacion'] ?: $inicio),
            'fechainicioprograma' => $serie($inicio), 'fechafinalprograma' => $serie($fin), 'numerodeperiodos' => 1,
        ], array_values($catalogo), $partidas, $presupuesto, $matrices, $serie($hoy)),
    ];
}

// ---- Hoja «N_Campos Generales» como la deja Neodata: cada dato en la columna C de SU renglón, porque Neodata lo lee
//      por el nombre definido (codigodelaobra = 'N_Campos Generales'!$C$38…). Sin esos nombres responde «Invalid range reference».
//      [renglón, nombre definido (null = sin nombre), etiqueta de la columna A, descripción, valor por omisión]
const ACRINEO_INTERCAMBIO_CAMPOS = [
    [2, null, 'DATOS GENERALES PARA IMPRESIÓN DE LOS REPORTES', null, null],
    [4, null, 'NOMBRE DE CELDA', 'DESCRIPCION', 'VALOR'],
    [5, null, 'DATOS DE LA EMPRESA', null, null],
    [6, 'razonsocial', 'razonsocial', 'Nombre de la empresa.', ''],
    [7, 'domicilio', 'domicilio', 'Domicilio de la empresa.', ''],
    [8, 'colonia', 'colonia', 'Colonia de la empresa', ''],
    [9, 'ciudad', 'ciudad', 'Ciudad donde se localiza la empresa.', ''],
    [10, 'estado', 'estado', 'Entidad federativa o provincia donde se localiza la empresa', ''],
    [11, 'rfc', 'rfc', 'RFC de la empresa.', ''],
    [12, 'telefono', 'telefono', 'Telefono(s) de la empresa.', ''],
    [13, 'email', 'email', 'Correo electrónico de la empresa', ''],
    [14, 'cmic', 'cmic', 'Registro CMIC de la empresa.', ''],
    [15, 'infonavit', 'infonavit', 'Registro INFONAVIT de la empresa.', ''],
    [16, 'imss', 'imss', 'Registro IMSS de la empresa.', ''],
    [17, 'responsable', 'responsable', 'Nombre del responsable de la empresa (para firmas).', ''],
    [18, 'cargo', 'cargo', 'Cargo del responsable (para firmas).', ''],
    [19, null, 'DATOS DEL CLIENTE', null, null],
    [20, 'nombrecliente', 'nombrecliente', 'Nombre del cliente.', ''],
    [21, 'area', 'area', 'Area del cliente que convoca.', ''],
    [22, 'departamento', 'departamento', 'Departamento del cliente que licita.', ''],
    [23, 'direccioncliente', 'direccioncliente', 'Dirección del cliente.', ''],
    [24, 'coloniacliente', 'coloniacliente', 'Colonia del cliente.', ''],
    [25, 'codigopostalcliente', 'codigopostalcliente', 'Código postal del cliente.', ''],
    [26, 'ciudadcliente', 'ciudadcliente', 'Ciudad del cliente.', ''],
    [27, 'telefonocliente', 'telefonocliente', 'Teléfono del cliente.', ''],
    [28, 'emailcliente', 'emailcliente', 'e-Mail del cliente.', ''],
    [29, 'contactocliente', 'contactocliente', 'Nombre del contacto con el cliente.', ''],
    [30, 'cargocontacto', 'cargocontacto', 'Cargo del contacto del cliente.', ''],
    [31, 'telefonocontacto', 'telefonocontacto', 'Telefono del contacto del cliente.', ''],
    [32, 'mailcontacto', 'mailcontacto', 'Correo electrónico del contacto del cliente.', ''],
    [33, null, 'DATOS DEL CONCURSO', null, null],
    [34, 'fechadeconcurso', 'fechadeconcurso', 'Fecha del concurso.', ''],
    [35, 'numerodeconcurso', 'numerodeconcurso', 'Número del concurso.', ''],
    [36, 'direcciondeconcurso', 'direcciondeconcurso', 'Ubicación del concurso (dirección).', ''],
    [37, null, 'DATOS DE LA OBRA', null, null],
    [38, 'codigodelaobra', 'codigodelaobra', 'Código de la obra.', ''],
    [39, 'nombredelaobra', 'nombredelaobra', 'Nombre de la obra.', ''],
    [40, 'observacionesdelaobra', 'observacionesobra', 'observaciones de la obra', ''],
    [41, 'direcciondelaobra', 'direcciondelaobra', 'Dirección de la obra.', ''],
    [42, 'coloniadelaobra', 'coloniadelaobra', 'Colonia de la obra.', ''],
    [43, 'ciudaddelaobra', 'ciudaddelaobra', 'Ciudad donde se localiza la obra.', ''],
    [44, 'estadodelaobra', 'estadodelaobra', 'Estado o provincia donde se localiza la obra.', ''],
    [45, 'codigopostaldelaobra', 'codigopostaldelaobra', 'Código postal de la obra.', ''],
    [46, 'telefonodelaobra', 'telefonodelaobra', 'Teléfono de la obra.', ''],
    [47, 'emaildelaobra', 'emaildelaobra', 'e-Mail de la obra.', ''],
    [48, 'responsabledelaobra', 'responsabledelaobra', 'Responsable de la obra.', ''],
    [49, 'cargoresponsabledelaobra', 'cargoresponsabledelaobra', 'Cargo del responsable de la obra.', ''],
    [50, 'codigovendedor', 'codigovendedor', 'Código del vendedor.', ''],
    [51, 'nombrevendedor', 'nombrevendedor', 'Nombre del vendedor.', ''],
    [52, 'cargovendedor', 'cargovendedor', 'Cargo del vendedor.', ''],
    [53, 'telefonovendedor', 'telefonovendedor', 'Teléfono del vendedor.', ''],
    [54, 'mailvendedor', 'mailvendedor', 'e-mail del vendedor.', ''],
    [55, 'fechainicio', 'fechainicio', 'Fecha de inicio de la obra (con 1 en programa de obra).', ''],
    [56, 'fechaterminacion', 'fechaterminacion', 'Fecha de terminación de la obra (con 1 en programa de obra).', ''],
    [57, 'totalpresupuestoprimeramoneda', 'totalpresupuestoprimeramoneda', 'Total del presupuesto primera moneda.', 0],
    [58, 'totalpresupuestosegundamoneda', 'totalpresupuestosegundamoneda', 'Total del presupuesto segunda moneda.', 0],
    [59, 'porcentajeivapresupuesto', 'porcentajeivapresupuesto', 'Porcentaje iva presupuesto.', 0.16],
    [60, null, 'DATOS ENCABEZADO', null, null],
    [61, 'plazocalculado', 'plazocalculado', 'Duración de la obra en dias naturales.', 1],
    [62, 'plazoreal', 'plazoreal', 'Duración de la obra en dias habiles.', 1],
    [63, 'decimalesredondeo', 'decimalesredondeo', 'Decimales para redondeo de importes.', 2],
    [64, 'decimalesconceptos', 'decimalesredondeoconceptos', 'Decimales para redondeo de cantidades en conceptos', 4],
    [65, 'decimalesexplosion', 'decimalesredondeoexplosion', 'Decimales para redondeo de la cantidad de explosion de insumos.', 8],
    [66, 'primeramoneda', 'primeramoneda', 'Descripción de la moneda 1 en que se muestra el reporte.', ''],
    [67, 'segundamoneda', 'segundamoneda', 'Descripción de la moneda 2 en que se muestra el reporte.', ''],
    [68, 'remateprimeramoneda', 'remateprimeramoneda', 'Remate de la moneda 1', ''],
    [69, 'rematesegundamoneda', 'rematesegundamoneda', 'Remate de la moneda 2', ''],
    [70, null, 'DATOS DE LA CONVOCATORIA', null, null],
    [71, 'numconvocatoria', 'numconvocatoria', 'Numero de la convocatoria del concurso.', ''],
    [72, 'fechaconvocatoria', 'fechaconvocatoria', 'Fecha de la convocatoria.', ''],
    [73, 'tipodelicitacion', 'tipodelicitacion', 'Tipo de licitacion', ''],
    [74, null, 'DATOS DE PROGRAMA DE OBRA', null, null],
    [75, 'Periodicidad', 'Periodicidad', '1-Mensual,2-Quincenal,3-Semanal-4Diaria', 1],
    [76, 'NumeroPrograma', 'Numero de programa', 'Nnumero de programa vigente', 1],
    [77, 'ProgramaVigente', 'Programa Vigente', 'Determina si el programa es vigente', 1],
    [78, 'TipoCaptura', 'Tipo de captura', '1-Porcentajes,0-Cantidades', 1],
    [79, 'NumeroPeriodos', 'Numero de periodos', 'Numero de periodos de la obra', 1],
    [80, 'DescripcionPrograma', 'Descripcion Programa', 'Descripcion del Pregrama de Obra', 'PROGRAMA'],
    [81, 'FechaInicioPrograma', 'FechaInicioPrograma', 'Fecha de inicio del programa', ''],
    [82, 'FechaTerminoPrograma', 'FechaFinalPrograma', 'Fecha de termino del programa', ''],
    [83, null, 'DATOS DE FASAR', null, null],
    [84, 'SalarioMinimo', 'Salario Mínimo', 'Indica el salario minímo del D.F.', 278.8],
    [85, 'NominaP', 'Impuesto sobre nomina', 'Indica el porcentaje de impuesto sobre nomina', 0],
    [86, 'OtrosCargosP', 'Otros cargos', 'Indica el porcentaje de otros cargos', 0],
    [87, 'SarP', 'Sar', 'Indica el porcentaje de SAR', 2],
    [88, 'InfonavitP', 'Invonavit', 'Indica el porcentaje de Infonavit', 5],
    [89, 'RiesgoTrabajoP', 'Riesgo de trabajo', 'Indica el porcentaje de riesgo de trabajo', 7.58875],
    [90, 'PatTrab', 'Patron + Trabajado', 'Indica si se considera el porcentaje patrón mas trabajador', 1],
    [91, null, 'Datos Monedas', null, null],
    [92, 'InicioMoneda', 'Moneda1', 'Clave de la moneda 1', 0],
    [93, null, 'Descripcion Moneda1', 'Descripcion de la moneda 1', 'PESOS'],
];
// Cargos de «PorcentajesCh» (renglones 2 a 11; Espera en B y Reserva en C) y el nombre definido de cada celda
const ACRINEO_INTERCAMBIO_CH = [
    ['Depreciación', 'Depreciacion', 1, 0.15], ['Inversión', 'Inversion', 1, 1], ['Seguros', 'Seguros', 1, 1],
    ['Mantenimiento', 'Mantenimiento', 0, 0.15], ['Combustible', 'Combustible', 0.05, 0], ['Lubricante', 'Lubricante', 0.05, 0],
    ['Llantas', 'Llantas', 0.15, 0], ['Piezas Especiales', 'Piezas', 0, 0], ['Operación', 'Operacion', 1, 1],
    ['Otras Fuentes de Energia', 'OtraFuentes', 0.05, 0],
];

// Nombres definidos del libro, como los trae el Xn_Presupuesto.xlsx de Neodata
function acrineoIntercambioNombres(): array
{
    $n = [];
    foreach (ACRINEO_INTERCAMBIO_CAMPOS as [$r, $nombre]) if ($nombre) $n[] = ['nombre' => $nombre, 'ref' => "'N_Campos Generales'!\$C\$$r"];
    foreach (ACRINEO_INTERCAMBIO_CH as $i => [, $clave]) {
        $r = $i + 2;
        // así viene en Neodata (con la errata «Procentaje»)
        $n[] = ['nombre' => $clave . ($clave === 'Depreciacion' ? 'E_Procentaje' : 'E_Porcentaje'), 'ref' => "PorcentajesCh!\$B\$$r"];
        $n[] = ['nombre' => $clave . 'R_Porcentaje', 'ref' => "PorcentajesCh!\$C\$$r"];
    }
    usort($n, fn($a, $b) => strcasecmp($a['nombre'], $b['nombre']));
    return $n;
}

// Las 12 hojas del Xn_Presupuesto.xlsx, en el orden y con las columnas de Neodata
function acrineoIntercambioHojas(array $valores, array $catalogo, array $partidas, array $presupuesto, array $matrices, array $hoy): array
{
    // N_Campos Generales
    $filas = array_fill(0, 93, []);
    foreach (ACRINEO_INTERCAMBIO_CAMPOS as [$r, $nombre, $etiqueta, $desc, $omision]) {
        $clave = mb_strtolower(str_replace(' ', '', $etiqueta));
        $v = array_key_exists($clave, $valores) ? $valores[$clave] : $omision;
        if ($nombre === null && $desc === null) $v = null;
        $filas[$r - 1] = [$r === 2 || $desc === null || $r === 4 ? ['v' => $etiqueta, 'e' => 'negrita'] : $etiqueta, $desc, $v];
        if ($nombre === 'InicioMoneda') $filas[$r - 1][3] = 'M.N.';
    }
    $hojas = [['nombre' => 'N_Campos Generales', 'anchos' => [30, 60, 50, 10], 'filas' => $filas]];

    $ch = [['Cargo', 'Espera', 'Reserva']];
    foreach (ACRINEO_INTERCAMBIO_CH as [$cargo, , $e, $res]) $ch[] = [$cargo, $e, $res];
    $hojas[] = ['nombre' => 'PorcentajesCh', 'anchos' => [26, 10, 10], 'filas' => $ch];

    $cat = [['Codigo', 'Descripcion completa', 'Descripcion', 'Unidad', 'Tipo', 'Familia', 'Agrupador', '%', 'Tipo %', 'Proveedor', 'FichaTecnica',
             'Referencia', 'CodigoSap', 'InsumoDescontinuado', 'Procedimiento', 'InsumoIntegrado', 'EsCostoHorario', 'Costo0', 'Fecha0']];
    $unidades = [];
    $mat = [['Codigo', 'CostoLABM0', 'FletesM0', 'ManiobraM0', 'AlmacenajeM0', 'DerechosM0', 'MermasM0']];
    $mo = [['Codigo', 'SalarioBaseM0', 'FasarM0', 'SalarioRealM0', 'FactorSalarioIntegradoM0', 'SalarioIntegradoM0', 'ViaticosM0',
            'AlimentacionYHospedajeM0', 'GastosDeSepelioM0', 'OtrasPrestacionesM0', 'TipoFasarM0']];
    foreach ($catalogo as $c) {
        $cat[] = [$c['codigo'], $c['descripcion_completa'] ?: $c['codigo'], $c['descripcion'] ?: mb_substr($c['codigo'], 0, 40), $c['unidad'], $c['tipo'],
                  '', 0, $c['pct'], $c['tipo_pct'], '', '', '', '', 0, '', 0, 0, $c['costo'], $hoy];
        if ($c['unidad'] !== '') $unidades[mb_strtoupper($c['unidad'])] ??= $c['unidad'];
        if ($c['pct']) continue;
        if ($c['tipo'] === 1) $mat[] = [$c['codigo'], $c['costo'], 0, 0, 0, 0, 0];
        if ($c['tipo'] === 2) $mo[] = [$c['codigo'], $c['costo'], 1, $c['costo'], 1, $c['costo'], 0, 0, 0, 0, 1];
    }
    $hojas[] = ['nombre' => 'CatalogoGeneral', 'anchos' => [16, 70, 40, 8, 6, 8, 8, 6, 6, 10, 10, 10, 10, 8, 10, 8, 8, 14, 12], 'fijarFila' => 1, 'filas' => $cat];

    ksort($unidades);
    $un = [['Unidad', 'Descripcion']];
    foreach ($unidades as $u) $un[] = [$u, $u === '%' ? 'PORCENTAJE' : mb_strtoupper($u)];
    $hojas[] = ['nombre' => 'Unidades', 'anchos' => [10, 30], 'filas' => $un];

    $pres = [['PartidaWBS', 'Partida', 'Codigo', 'Control', 'Renglon', 'Cantidad', 'CantidadTotal', 'IndirectoEspecial', 'PorcentajeIndirectoEspecial',
              'CodigoAuxiliar', 'DescripcionAuxiliar', 'Costo0', 'precio0']];
    $ruta = [['Partida', 'PartidaWBS', 'Codigo', 'Control', 'Renglon', 'Responsable', 'Duracion', 'FechaInicio', 'FechaFinal', 'Rendimiento', 'Holgura', 'Periodo1']];
    $ini = $valores['fechainicio'];
    $fin = $valores['fechaterminacion'];
    $dur = $valores['plazocalculado'];
    foreach ($presupuesto as $c) {
        $pres[] = [$c['wbs'], $c['partida'], $c['codigo'], $c['control'], $c['renglon'], $c['cantidad'], $c['cantidad'], $c['esp'], $c['esp_pct'], '', '', $c['costo'], $c['precio']];
        $ruta[] = [$c['partida'], $c['wbs'], $c['codigo'], $c['control'], $c['renglon'], '', $dur, $ini, $fin, 1, -1, 100];
    }
    $hojas[] = ['nombre' => 'Presupuesto', 'anchos' => [12, 12, 16, 8, 8, 12, 12, 8, 8, 12, 20, 14, 14], 'fijarFila' => 1, 'filas' => $pres];

    $par = [['PadreWbs', 'PartidaWbs', 'Partida', 'Renglon', 'DescripcionPartida', 'DescripcionPartidaLarga', 'MetrosCuadrados', 'Cantidad', 'Costo0', 'Precio0']];
    $rp = [['PadreWbs', 'PartidaWBS', 'Partida', 'FechaInicio', 'FechaFinal', 'Duracion']];
    foreach ($partidas as $p) {
        $par[] = [['v' => $p[0]], $p[1], $p[2], $p[3], $p[4], $p[5], 1, 1, round($p[6], 2), round($p[7], 2)];
        $rp[] = [$p[0], $p[1], $p[2], $ini, $fin, $dur];
    }
    $hojas[] = ['nombre' => 'Partidas', 'anchos' => [10, 10, 12, 8, 40, 70, 10, 8, 14, 14], 'fijarFila' => 1, 'filas' => $par];

    $m = [['CodigoM', 'CodigoI', 'Renglon', '/', 'Cantidad', 'Expresion']];
    foreach ($matrices as $r) $m[] = [$r['m'], $r['i'], $r['renglon'], $r['op'], $r['cantidad'], ''];
    $hojas[] = ['nombre' => 'Matrices', 'anchos' => [16, 16, 8, 4, 14, 12], 'fijarFila' => 1, 'filas' => $m];

    $hojas[] = ['nombre' => 'DetalleMateriales', 'anchos' => [16, 12, 10, 10, 10, 10, 10], 'fijarFila' => 1, 'filas' => $mat];
    $hojas[] = ['nombre' => 'DetalleManoObra', 'anchos' => [16, 12, 10, 12, 12, 12, 10, 12, 12, 12, 10], 'fijarFila' => 1, 'filas' => $mo];
    $hojas[] = ['nombre' => 'Ruta', 'anchos' => [12, 10, 16, 8, 8, 12, 8, 12, 12, 10, 8, 8], 'fijarFila' => 1, 'filas' => $ruta];
    $hojas[] = ['nombre' => 'RutaPartida', 'anchos' => [10, 10, 12, 12, 12, 8], 'fijarFila' => 1, 'filas' => $rp];
    $hojas[] = ['nombre' => 'Calendario', 'anchos' => [18, 14, 8, 8, 10, 8, 8, 8, 8], 'filas' => [
        ['Calendario', 'Descripcion', 'Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes', 'Sabado', 'Domingo'],
        ['6DIAS', 'False', 1, 1, 1, 1, 1, 1, 0], [], ['FechaNoLaborable', 'Descripcion']]];
    return $hojas;
}
