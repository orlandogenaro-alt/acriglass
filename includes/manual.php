<?php
// Manual de usuario (Ayuda › Manual de usuario, manual.php). Sigue los capítulos del manual de Neodata PU Nube+ y
// solo describe lo que YA funciona en ACRINEO. Cada tema es un paso a paso.
// Para agregar un tema: un arreglo más en su capítulo. **texto** sale en negritas y `tecla` como tecla.
//   id      ancla del tema (manual.php#id)
//   titulo  lo que se busca hacer
//   para    para qué sirve / cuándo usarlo
//   pasos   lista de pasos
//   notas   cuidados y aclaraciones (opcional)
return [
    // ------------------------------------------------------------------ 1
    [
        'capitulo' => '1 · Catálogo de presupuestos',
        'temas' => [
            [
                'id' => 'catalogo',
                'titulo' => 'Buscar, filtrar y ordenar presupuestos',
                'imagen' => ['img/manual/catalogo.svg', '① Buscar · ② Ciudad y estatus · ③ Botones del catálogo · ④ Franja para agrupar · ⑤ Abre la hoja del presupuesto · ⑥ Detalle, historial, anclar y eliminar.'],
                'para' => 'Encontrar rápido un presupuesto en la lista de ACRINEO › Presupuestos.',
                'pasos' => [
                    'Escribe en el buscador de arriba (código, nombre, cliente…). El botón de la izquierda cambia entre **Contiene** y **Comienza con**.',
                    'Para filtrar una sola columna usa el **embudo** de su encabezado.',
                    'Clic en el encabezado ordena ascendente / descendente.',
                    'Arrastra un encabezado a la franja «Arrastre un encabezado…» para **agrupar** por esa columna (por ejemplo, Tipo o Ciudad). La × quita la agrupación.',
                    'Arrastra un encabezado a otro lugar para **mover la columna**.',
                    'Con los botones de **ojo** y **chincheta** ocultas o fijas columnas; el número dice cuántas hay.',
                    '**⋮ › Quitar filtros** limpia todo; **Refrescar** vuelve a leer la lista.',
                    '**Clic derecho** sobre un presupuesto: **Abrir ACN-…** (su hoja de partidas y conceptos), abrirlo en otra pestaña del navegador, **Copiar**, **Duplicar**, Detalle, Ver historial, Anclar, Compartir y Eliminar. Si tenías varios seleccionados y das clic derecho sobre uno de ellos, «Copiar» y «Eliminar» toman todos los seleccionados.',
                ],
                'notas' => [
                    'Lo que acomodas (columnas, orden, agrupación) se recuerda en tu navegador. «Restablecer config. grid» lo regresa a como venía.',
                    '**Copiar** (`Ctrl+C`) pasa los renglones seleccionados al portapapeles con las columnas que se ven y sus encabezados: pégalos en Excel o en un correo con `Ctrl+V`.',
                    '**Duplicar** crea otro presupuesto con su propio código (ej. ACN-000146 → ACN-000149), con nombre «… (copia)», en BORRADOR y a tu nombre, con los mismos datos generales, opciones, partidas, conceptos y matrices; queda seleccionado en la lista. No copia el historial, los documentos, Facturas y Easy-Glass ni la obra. Pide el permiso de crear presupuestos.',
                ],
            ],
            [
                'id' => 'nuevo-presupuesto',
                'titulo' => 'Crear un presupuesto nuevo',
                'pasos' => [
                    'En el Catálogo de presupuestos da clic en **Nuevo**.',
                    'Llena la pestaña **Presupuesto** (nombre y descripción son obligatorios).',
                    'Completa las demás pestañas si las necesitas: Generales, Documentos, Licitación, C.H, Cálculo y Otros.',
                    '**Aplicar** guarda sin cerrar; **Aceptar** guarda y cierra.',
                    'Abre el presupuesto con **doble clic** en su renglón.',
                ],
            ],
            [
                'id' => 'detalle-presupuesto',
                'titulo' => 'Detalle del presupuesto (F12)',
                'para' => 'Consultar o cambiar los datos generales: cliente, responsable, licitación, % de IVA, decimales, monedas, libros, etc.',
                'pasos' => [
                    'Desde el catálogo: selecciona el presupuesto › **⋮ › Abrir detalle**. Dentro del presupuesto: botón **Detalle** o `F12`.',
                    '**Presupuesto**: nombre, descripción, dirección, ciudad, observaciones.',
                    '**Generales**: responsable, empresa, cliente, contacto, vendedor y región (con su lupa para elegir del catálogo).',
                    '**Documentos**: sube, descarga o ve los libros de C.H., FASAR y pie de indirectos (moneda 1 y 2).',
                    '**Licitación**: fecha, número, lugar, convocatoria, tipo y duración de la obra (los días calculan la fecha de terminación).',
                    '**C.H**: % de espera y reserva, factores de lubricante y combustible, indicadores.',
                    '**Cálculo**: **% IVA** y decimales de costos, cantidades y explosión.',
                    '**Otros**: monedas y tipo de cambio, separador de partidas para Excel y URL.',
                    '**Aplicar** o **Aceptar** para guardar.',
                ],
                'notas' => ['El % de IVA de **Cálculo** es el que suman los reportes en su renglón «IVA».'],
            ],
            [
                'id' => 'tipo-presupuesto',
                'titulo' => 'Marcar un presupuesto como propio o público',
                'para' => 'Separar en el catálogo las obras privadas de la empresa de las obras públicas (licitaciones), como en Neodata.',
                'pasos' => [
                    'En el Catálogo de presupuestos selecciona el presupuesto y da **Enter** (o clic derecho › **Detalle del presupuesto**).',
                    'En la pestaña **Presupuesto**, da clic en el campo **Tipo**: salen las sugerencias **01_Propios** (obra privada) y **02_Públicos** (obra pública / licitación). Elige una o escribe otra.',
                    'Da **Aceptar**.',
                    'En el catálogo, arrastra el encabezado **Tipo** a la franja de agrupar para ver los presupuestos separados en Propios y Públicos.',
                ],
                'notas' => ['Un presupuesto nuevo sale como 01_Propios. Si es público, llena también la pestaña **Licitación** (número, convocatoria, fechas).'],
            ],
            [
                'id' => 'agrupadores',
                'titulo' => 'Clasificar con Agrupador, Agrupador 2 y Agrupador 3',
                'para' => 'Ordenar el catálogo en más niveles, por ejemplo Tipo «02_Públicos» › Agrupador «CFE» › Agrupador 2 «2027» › Agrupador 3 «Monterrey».',
                'pasos' => [
                    'Abre el **Detalle del presupuesto** (Enter en el catálogo).',
                    'En la pestaña **Presupuesto** escribe **Agrupador**, **Agrupador 2** y **Agrupador 3** (texto libre, hasta 60 letras) y da **Aceptar**.',
                    'En el catálogo, las columnas **Agrupador 2** y **Agrupador 3** se filtran con su embudo y se ordenan con clic en el encabezado.',
                ],
                'notas' => [
                    'La columna **Nivel de acceso** dice qué puedes hacer con cada presupuesto: **Propietario** (es tuyo), **Escritura** o **Lectura** (te lo compartieron así), **Restringido** (compartido con otros; lo ves como administrador) o **Todos** (no está compartido: lo ve toda la organización).',
                    'Agrupador 2 y 3 requieren la migración 049.',
                ],
            ],
            [
                'id' => 'anclar',
                'titulo' => 'Anclar presupuestos arriba de la lista',
                'para' => 'Tener a la mano los presupuestos en los que trabajas.',
                'pasos' => ['Da clic en la **chincheta** del renglón. Para desanclar, el mismo botón.'],
                'notas' => ['Cada usuario ancla hasta 3; para anclar otro hay que desanclar uno.'],
            ],
            [
                'id' => 'compartir',
                'titulo' => 'Compartir un presupuesto con permisos',
                'para' => 'Que otros usuarios lo vean (Lectura) o lo editen (Escritura), con fecha de vigencia.',
                'pasos' => [
                    'Selecciona el presupuesto y da clic en **Compartir**.',
                    '**Agregar usuario…**, elige el nivel (Lectura o Escritura) y la vigencia.',
                    'Para cambiar varios a la vez, márcalos y usa **Asignar a marcados**.',
                    'También puedes **copiar la liga** del presupuesto.',
                ],
                'notas' => [
                    'Sin usuarios en la lista, el presupuesto sigue abierto como siempre. Compartido con alguien, solo lo ven su propietario, los administradores y los de la lista.',
                    'Solo el propietario o un administrador cambia la lista. Por ahora no se manda correo de aviso.',
                ],
            ],
            [
                'id' => 'respaldar',
                'titulo' => 'Respaldar presupuestos',
                'para' => 'Guardar una copia completa de uno o varios presupuestos en un archivo, para restaurarla después si algo se borra o se descompone.',
                'pasos' => [
                    'Marca uno o varios presupuestos en el catálogo (hasta 100).',
                    'Da clic en **Respaldar**: se descarga un archivo `.json` (ej. `acrineo-respaldo-2026-12-04.json`).',
                    'Guárdalo en un lugar seguro (carpeta de la obra, Drive…).',
                ],
                'notas' => [
                    'Trae **todo el presupuesto**: Detalle (cliente, licitación, cálculo, configuración), opciones (FASAR, monedas, insumos, costos horarios), partidas y subpartidas, conceptos con sus cantidades y matrices con submatrices.',
                    'NO trae el historial, los archivos de Documentos (solo su lista), Facturas y Easy-Glass, con quién está compartido ni la obra ligada.',
                    'Los respaldos bajados **antes del 04/12/2026** solo traían el Detalle y no se pueden restaurar: vuelve a respaldar.',
                    'También puedes recibirlo por correo desde la ventana **Cálculo** (Enviar respaldo por correo); es el mismo archivo.',
                ],
            ],
            [
                'id' => 'restaurar-respaldo',
                'titulo' => 'Restaurar un respaldo',
                'para' => 'Volver a poner un presupuesto como estaba cuando se respaldó, desde el archivo `.json` de «Respaldar».',
                'pasos' => [
                    'En el catálogo de presupuestos da clic en **⋮** (junto a Respaldar) › **Restaurar respaldo…**',
                    'En la ventana elige el archivo `.json`. Sale la fecha del respaldo, quién lo hizo y un renglón por presupuesto con sus partidas, conceptos y si **ya existe en el sistema**.',
                    'En la columna **Restaurar** elige para **cada** presupuesto: **Como presupuesto nuevo**, **Encima del actual (ACN-…)** o **No restaurar**.',
                    'Da clic en **Restaurar**. Si elegiste «Encima del actual» te pide confirmar.',
                    'En **Resultado** sale ✔ con el código que quedó (y cuántas partidas y conceptos) o ✖ con el motivo. El catálogo se refresca solo.',
                    'Abre el presupuesto, revisa los importes y, si hace falta, da **Calcular**.',
                ],
                'notas' => [
                    '**Como presupuesto nuevo**: crea otro ACN-… con nombre «… (restaurado)», en **BORRADOR** y a tu nombre. El presupuesto actual no se toca; compara los dos y elimina el que sobre. Pide permiso de crear presupuestos.',
                    '**Encima del actual**: reemplaza en el presupuesto con el mismo código el Detalle, las opciones, partidas, conceptos y matrices por lo del respaldo. Conserva su código, propietario, historial, documentos, Facturas y Easy-Glass, compartidos y obra. **Lo que se hizo después del respaldo se pierde.** Si estaba eliminado, vuelve a aparecer. Pide permiso de modificar presupuestos (y Escritura si está compartido contigo).',
                    'Queda en la Bitácora: «Creó el presupuesto · restaurado del respaldo de ACN-…» o «Modificó · Restauró el respaldo».',
                    'Si el presupuesto ya no existe en el sistema, solo se puede restaurar como nuevo.',
                ],
            ],
            [
                'id' => 'eliminar-presupuesto',
                'titulo' => 'Eliminar presupuestos',
                'pasos' => [
                    'Marca el o los presupuestos.',
                    '**⋮ › Eliminar seleccionados** y confirma.',
                ],
                'notas' => ['Queda registrado en el historial. Conviene **Respaldar** antes.'],
            ],
            [
                'id' => 'importar-neodata',
                'titulo' => 'Importar presupuestos de Neodata PU Win+',
                'para' => 'Traer tus obras de Neodata desde sus archivos de intercambio.',
                'pasos' => [
                    'En el catálogo da clic en **Importar de Neodata** (o en el Panel de usuario › Importar mis presupuestos de Neodata).',
                    'Elige la carpeta `C:\NEODATAWinPlus\Archivos Intercambio` o los `.zip`.',
                    'Se muestra una obra por renglón con su respaldo más reciente; marca las que quieras y da **Importar**.',
                ],
                'notas' => ['La carpeta elegida se recuerda en tu navegador.'],
            ],
        ],
    ],
    // ------------------------------------------------------------------ 2
    [
        'capitulo' => '2 · Partidas',
        'temas' => [
            [
                'id' => 'partidas',
                'titulo' => 'Crear, editar, mover y eliminar partidas',
                'imagen' => ['img/manual/hoja.svg', 'Pantalla del presupuesto. ① Detalle, Facturas, Imprimir, Configurar y % sobrecosto · ② Filtro en todo el presupuesto y totales · ③ Botones de partidas · ④ Editar conceptos: lápiz, deshacer, rehacer, guardar, cancelar, quitar · ⑤ Gráfica y copiar a la partida · ⑥ Mover partidas.'],
                'pasos' => [
                    'Botón **+**: nueva partida en la raíz. Botón **⊞**: subpartida dentro de la seleccionada.',
                    'Captura código y descripción en la misma fila: **Enter** o **Aplicar** guarda, **Esc** cancela.',
                    'El lápiz edita la partida seleccionada; la papelera la elimina con sus subpartidas y conceptos (pide confirmación).',
                    'Las flechas de abajo **◀ ▶** cambian el nivel; **▲ ▼** la suben o bajan dentro de su nivel.',
                ],
            ],
            [
                'id' => 'menu-partidas',
                'titulo' => 'Menú de partidas (clic derecho o ⋮)',
                'imagen' => ['img/manual/menu-partidas.svg', '① Nueva partida (en la seleccionada, en la raíz o varias) · ② Quitar IVA incluido en los costos.'],
                'pasos' => [
                    '**Nueva partida ›** en la seleccionada, en la raíz, o **Agregar ’n’ partidas** de golpe.',
                    '**Regenerar WBS**: vuelve a numerar el WBS según el árbol.',
                    '**Detalle**: descripción corta y completa, partida auxiliar, renglón, costos, precios y m².',
                    '**Pegado especial**: partidas y conceptos copiados de Excel (ver tema «Pegado especial»).',
                    '**Aplicar expresión**, **Renumerar renglón** y **Duplicar ’n’ veces la partida**.',
                    '**Expandir todo / Colapsar todo**.',
                ],
            ],
            [
                'id' => 'aplicar-expresion',
                'titulo' => 'Cambiar de golpe las cantidades (Aplicar expresión)',
                'para' => 'Multiplicar, dividir, sumar, restar o igualar las cantidades de muchos conceptos a la vez.',
                'pasos' => [
                    'Selecciona la partida (o ninguna, para todo el presupuesto).',
                    'Menú **⋮** o clic derecho › **Aplicar expresión**.',
                    'Elige **De la partida seleccionada y sus subpartidas** o **De todo el presupuesto**.',
                    'Elige la operación (× ÷ + − =) y escribe el valor. Abajo se ve un ejemplo.',
                    'Da clic en **Aceptar** y confirma.',
                ],
                'notas' => ['Solo cambia cantidades; los costos y precios unitarios no cambian.'],
            ],
            [
                'id' => 'duplicar-partida',
                'titulo' => 'Duplicar una partida varias veces',
                'pasos' => [
                    'Selecciona la partida.',
                    'Menú **⋮** › **Duplicar ’n’ veces la partida** y escribe cuántas copias.',
                    'Cada copia lleva sus subpartidas y conceptos con sus cantidades.',
                ],
            ],
            [
                'id' => 'pegado-especial',
                'titulo' => 'Pegado especial (partidas y conceptos desde Excel)',
                'pasos' => [
                    'En Excel copia (`Ctrl+C`) las columnas Partida, Código, Descripción, Cantidad y Unidad (con encabezado).',
                    'En la hoja, botón de **portapapeles** de las partidas (o menú › Pegado especial).',
                    'Pega (`Ctrl+V`) o sube el `.xlsx`. Revisa la vista previa.',
                    'Da clic en **Pegar**.',
                ],
                'notas' => ['El separador de partidas (por ejemplo «.») se define en **Detalle › Otros**.'],
            ],
            [
                'id' => 'filtrar-presupuesto',
                'titulo' => 'Buscar conceptos en todo el presupuesto',
                'pasos' => [
                    'Escribe en «Conceptos a filtrar en todo el presupuesto» (arriba de las partidas).',
                    'El botón de la izquierda cambia entre **Contiene** y **Comienza**.',
                    'Deja marcada **Todo el presupuesto** para buscar en todas las partidas.',
                    'Da **Enter** o el embudo: solo quedan las partidas con conceptos que coinciden.',
                ],
            ],
        ],
    ],
    // ------------------------------------------------------------------ 3
    [
        'capitulo' => '3 · Conceptos',
        'temas' => [
            [
                'id' => 'conceptos',
                'titulo' => 'Capturar conceptos en una partida',
                'pasos' => [
                    'Selecciona la partida en el árbol.',
                    'Da clic en el **lápiz** de los conceptos (o `F2`) para entrar a edición.',
                    '**Agregar registro**: escribe Código, Descripción, Unidad, Cantidad y Costo. Si el código ya existe en el presupuesto, se llenan sus datos.',
                    '↶ / ↷ (`Ctrl+Z` / `Ctrl+Y`) deshacen y rehacen.',
                    '**Guardar** (disco) guarda todo; **Cancelar** descarta.',
                ],
                'notas' => [
                    'Precio = costo × (1 + % sobrecosto), o el precio fijo si el concepto es P.A.',
                    'Si el concepto tiene matriz (botón P.U.), su costo sale de ella y no se captura aquí.',
                ],
            ],
            [
                'id' => 'indirecto-especial',
                'titulo' => 'Ponerle a un concepto su propio % de sobrecosto (indirecto especial)',
                'pasos' => [
                    'Entra a editar los conceptos con el **lápiz**.',
                    'En la columna **% Ind. esp.** escribe el % de ese concepto (vacía = usa el general).',
                    'Guarda.',
                ],
                'notas' => ['El Análisis de precios unitarios lo imprime como «Sobrecosto (indirecto especial)».'],
            ],
            [
                'id' => 'bajo-costo',
                'titulo' => 'Aviso rojo «Bajo costo»',
                'para' => 'Avisa que un concepto con precio fijo (P.A.) se está vendiendo por debajo de su costo directo.',
                'pasos' => [
                    'Si ves un precio en rojo con la insignia **Bajo costo**, revisa el concepto.',
                    'Corrige el precio fijo, o quítalo para que el precio salga del costo + % de sobrecosto.',
                ],
            ],
            [
                'id' => 'quitar-iva',
                'titulo' => 'Quitar el IVA que venía incluido en los precios',
                'imagen' => ['img/manual/quitar-iva.svg', '① Antes de aceptar ves el total actual y cómo queda sin IVA · ② Confirma con «Quitar IVA».'],
                'para' => 'Cuando un presupuesto se capturó o se copió de un PDF con precios que YA traían el IVA. Así el precio queda sin IVA y el reporte suma el IVA una sola vez.',
                'pasos' => [
                    'Abre el presupuesto. Guarda o cancela los conceptos que estén en edición.',
                    'En el árbol de partidas abre el menú **⋮** o da **clic derecho**.',
                    'Elige **Quitar IVA incluido en los costos**.',
                    'Revisa el aviso: **total actual** y cómo **queda** (subtotal sin IVA + IVA). Da clic en **Quitar IVA**.',
                    'Imprime (`Ctrl+P`) para ver Subtotal, IVA y Total.',
                ],
                'notas' => [
                    'Antes, **lee el PDF**: si dice «Este precio no incluye IVA», NO uses esta opción. Para llegar a un total con descuento usa **Ajustar al total**.',
                    'Divide entre 1 + % IVA (el de **Detalle › Cálculo**; 16 % si no hay). Ejemplo: $116.00 queda en $100.00 y el reporte suma $16.00 de IVA.',
                    'Es para TODO el presupuesto. Los conceptos con matriz no se tocan; al terminar se dice cuáles son.',
                    '**No lo apliques dos veces.** Queda en **Configurar ▾ › Bitácora de cambios**.',
                ],
            ],
            [
                'id' => 'ajustar-total',
                'titulo' => 'Ajustar al total pactado (descuento)',
                'imagen' => ['img/manual/ajustar-total.svg', 'Ejemplo ACN-000146: ① menú de partidas › Ajustar al total · ② escribe el total pactado · ③ marca «ya incluye IVA» si el total es con IVA · ④ Ajustar · ⑤ «Pre» queda en $ 1,810,344.83 sin IVA.'],
                'para' => 'Cuando el cliente acordó un total distinto a la suma. Ejemplo ACN-000146: el total pactado es **$2,100,000.00 con IVA**, o sea **$1,810,344.83 sin IVA** ($2,100,000.00 ÷ 1.16) + IVA $289,655.17.',
                'pasos' => [
                    'Abre el presupuesto (ej. **ACN-000146**). Guarda o cancela los conceptos que estén en edición.',
                    'En el árbol de partidas da **clic derecho** (o el botón **⋮**) y elige **Ajustar al total (descuento)…**',
                    'Escribe el total pactado, ej. `2100000`.',
                    'Marca si ese total trae IVA: **«NO incluye IVA»** (se toma tal cual) o **«ya incluye IVA»** (se divide entre 1 + % IVA); una de las dos es obligatoria. Con IVA, abajo ves: Sin IVA $ 1,810,344.83 + IVA $ 289,655.17 = $ 2,100,000.00.',
                    'Da clic en **Ajustar** y confirma.',
                    'Arriba, en «Pre», debe quedar **$ 1,810,344.83** (el presupuesto siempre se guarda sin IVA) y junto, en «Con IVA», **$ 2,100,000.00**.',
                    'Al imprimir (`Ctrl+P`): Subtotal $ 1,810,344.83 + IVA 16 % $ 289,655.17 = **$ 2,100,000.00**.',
                    'Para revisarlo sin imprimir, pasa el mouse sobre «Pre … / … Par …»: debajo de Precio de venta salen **IVA 16 % $ 289,655.17** y **Total con IVA $ 2,100,000.00**.',
                    'En Bienvenido, la tarjeta **POR FACTURAR** queda en **$ 2,100,000.00** con IVA, menos lo que se vaya facturando (también con IVA).',
                ],
                'notas' => [
                    'Todos los conceptos suben o bajan en la misma proporción, como si el descuento se repartiera entre todos. Por eso los precios unitarios no quedan iguales a los del PDF.',
                    'Si un concepto tiene matriz, ese no cambia (su costo sale de sus insumos).',
                    'Los centavos del redondeo se ponen en un concepto con cantidad 1 (en ACN-000146, C-10 a C-15) para que el total salga exacto.',
                    'Queda anotado en **Configurar ▾ › Bitácora de cambios**.',
                    'Para ajustar **solo una partida** usa «Ajustar partida … al total» (tema siguiente).',
                ],
            ],
            [
                'id' => 'ajustar-partida',
                'titulo' => 'Ajustar una partida al total (descuento por partida)',
                'para' => 'Cuando el cliente pactó un precio para **una partida** (ej. «los canceles quedan en $30,000 + IVA») y las demás deben seguir igual. Se puede hacer en una partida y después en otra, cada una con su total.',
                'pasos' => [
                    'Abre el presupuesto. Guarda o cancela los conceptos que estén en edición.',
                    'En el árbol, da clic en la partida que quieres ajustar (ej. **CA-02 · CANCELES**).',
                    'Clic derecho (o el botón **⋮**) › **Ajustar partida \'CA-02\' al total…** (sale justo debajo de «Ajustar al total (descuento)…»).',
                    'La ventana muestra el total actual de esa partida (columna Precio del árbol, con sus subpartidas). Escribe el nuevo total, ej. `30000`.',
                    'Marca una de las dos casillas: **«NO incluye IVA»** si el total es sin IVA (se toma tal cual) o **«ya incluye IVA»** si lo trae (se divide entre 1 + % IVA). Sin marcar una, «Ajustar» no deja continuar.',
                    'Da clic en **Ajustar** y confirma. El Precio de la partida queda exacto en el total y el «Pre» del presupuesto cambia solo por la diferencia de esa partida.',
                    'Para otra partida: selecciónala y repite. Cada partida guarda su propio ajuste.',
                ],
                'notas' => [
                    'Solo cambian los conceptos de esa partida y sus subpartidas, todos en la misma proporción.',
                    'Concepto **sin matriz**: cambia su costo. Concepto **con matriz** (botón P.U.): su costo NO cambia (la matriz queda igual) y se le pone su propio **% de sobrecosto** en la columna **% Ind. esp.**, así el descuento sale de la ganancia y no del costo.',
                    'Un concepto que **también está en otra partida** (en el catálogo de abajo, «En partidas» mayor que 1) no cambia, porque movería la otra partida. El aviso al terminar dice cuáles fueron. Si necesitas ajustarlo, primero dale a esa partida su propio concepto (otro código).',
                    'Los centavos del redondeo se ponen en un concepto con cantidad 1 para que dé exacto.',
                    'Queda anotado en **Configurar ▾ › Bitácora de cambios** («Ajustó la partida CA-02 al total», antes y después).',
                    'Si después usas «Ajustar al total» de todo el presupuesto, los conceptos con matriz conservan su % Ind. esp.',
                ],
            ],
            [
                'id' => 'catalogo-conceptos',
                'titulo' => 'Copiar conceptos del catálogo de abajo (explosión acoplada)',
                'para' => 'Reusar un concepto que ya está en el presupuesto en otra partida.',
                'pasos' => [
                    'Selecciona la partida destino en el árbol.',
                    'En el panel de abajo filtra el concepto y escribe la **Cantidad a copiar**.',
                    'Márcalo y da clic en **➤**.',
                ],
                'notas' => [
                    'Si ya estaba en esa partida, se suma la cantidad.',
                    'El icono de gráfica muestra la explosión de insumos en columnas o barras.',
                    'Mostrarlo u ocultarlo al abrir se elige en **Configuración (Shift+H)**.',
                ],
            ],
            [
                'id' => 'maestro',
                'titulo' => 'Copiar conceptos de otro presupuesto (Maestro)',
                'pasos' => [
                    'En el panel de abajo, **Ver › Maestro (otro presupuesto)…** y elige el presupuesto.',
                    'Marca los conceptos y escribe la cantidad a copiar.',
                    'Selecciona la partida destino y da clic en **➤**.',
                ],
                'notas' => ['Se copian CON su matriz. Si el código ya existe en tu presupuesto, no se cambia su matriz: solo se suma la cantidad.', 'La matriz del maestro (botón P.U.) se abre solo para consulta.'],
            ],
            [
                'id' => 'comprado-falta',
                'titulo' => 'Explosión: qué ya se compró y qué falta',
                'para' => 'Saber qué materiales de la explosión ya se surtieron a la obra y cuáles faltan por comprar.',
                'pasos' => [
                    'Liga la obra del presupuesto en **Control de obra** (si no está ligada, no hay con qué comparar).',
                    'En el panel de abajo, **Ver › Solo explosión (insumos)** o **Todos**: las columnas **Comprado** y **Falta** (al final) dicen, por insumo, lo ya surtido a la obra y lo que falta.',
                    '**Ver › Explosión: falta por comprar** deja solo los materiales que todavía faltan.',
                    'Pasa el mouse sobre **Comprado** para ver de qué salidas viene; sobre el conteo de arriba, para ver los artículos surtidos que no están en la explosión.',
                    'La ventana **Explosión de insumos** (por concepto o la del Cálculo) también trae **Surtido a la obra** y **Falta** (y salen en su Excel).',
                    'En la obra, pestaña **4-Explosión Material**: después de **Desde el presupuesto**, cada material muestra **Surtido** (lo que ya salió a la obra) y **Falta**.',
                ],
                'notas' => ['«Comprado» son las **Salidas de Material** de la obra (5-Salidas Material, sin canceladas), cruzadas con el **código del insumo** igual a la **clave del artículo** de Microsip. Si un insumo tiene otro código que el artículo, sale como que falta y el artículo aparece en «surtidos que no están en la explosión».', 'Falta = Cant. exp. ins. − Comprado (nunca menos de cero). Solo se calcula en materiales (tipo 1) y en los insumos que sí tuvieron salidas; la mano de obra y los % no.'],
            ],
        ],
    ],
    // ------------------------------------------------------------------ 4
    [
        'capitulo' => '4 · Matriz (análisis de precio unitario)',
        'temas' => [
            [
                'id' => 'matriz',
                'titulo' => 'Capturar la matriz de un concepto',
                'imagen' => ['img/manual/matriz.svg', '① Concepto de la matriz · ② Anterior / Siguiente / Regresar · ③ Edición · ④ Básico o cuadrilla con su propia submatriz (▸) · ⑤ Pendiente de analizar.'],
                'pasos' => [
                    'Doble clic en el concepto (o su botón **P.U.**): se abre la pestaña **Matriz**.',
                    'Da clic en el **lápiz** para editar.',
                    'Agrega insumos: escribe el código (o búscalo con la lupa), o cópialos del catálogo de abajo con su cantidad.',
                    'Para herramienta menor, seguridad, etc. usa **% de M.O.** o **% de materiales**.',
                    '**Guardar**: el costo directo del concepto queda igual al total de la matriz, en todas sus partidas.',
                ],
                'notas' => [
                    'Doble clic en un básico abre su submatriz; arriba se ve la cascada de códigos y **Regresar** sube un nivel.',
                    '**Anterior / Siguiente** pasan a la matriz de otro concepto.',
                    'La casilla **Pendiente de analizar** marca el concepto como P.A.; abajo de la descripción se escribe la **Observación** (qué le falta al análisis). Se ve también en **Presupuesto completo** y se oculta con **Ocultar texto**.',
                    'En la **Cantidad** de cada renglón, el operador **×** multiplica el costo por la cantidad (lo normal) y **÷** lo divide (ej. cimbra que rinde 3 usos: costo ÷ 3). Las matrices importadas de Neodata conservan su «/».',
                ],
            ],
            [
                'id' => 'matriz-operador',
                'titulo' => 'Dividir en vez de multiplicar un insumo de la matriz (operador ÷)',
                'para' => 'Insumos que rinden varias unidades del concepto, como la cimbra que se usa 3 veces o una herramienta que alcanza para 50 m²: su costo se divide entre la cantidad.',
                'pasos' => [
                    'Abre la matriz del concepto y da clic en el **lápiz** para editar.',
                    'En el renglón del insumo, en la columna **Cantidad**, cambia el selector de **×** a **÷**.',
                    'Escribe en la cantidad entre cuánto se divide (ej. `3` usos). El importe del renglón queda como costo ÷ 3.',
                    'Da **Guardar**.',
                ],
                'notas' => [
                    'Con **÷** la cantidad debe ser mayor que cero. Fuera de edición, la cantidad sale como «÷ 3».',
                    'Los renglones de **% de M.O.** y **% de materiales** no tienen operador.',
                    'Al importar de Neodata, los renglones con «/» llegan ya con **÷**.',
                    'Requiere la migración 048.',
                ],
            ],
            [
                'id' => 'observacion-pa',
                'titulo' => 'Anotar qué le falta al análisis (Observación de pendiente de analizar)',
                'para' => 'Dejar escrito por qué un concepto sigue pendiente de analizar (falta cotización, falta definir el material…), para que otro lo termine.',
                'pasos' => [
                    'Abre la matriz del concepto.',
                    'Arriba a la derecha marca **Pendiente de analizar**: debajo de la descripción aparece el cuadro **Observación (pendiente de analizar)**.',
                    'Escribe la observación (hasta 1,000 caracteres) y da clic fuera del cuadro: se guarda sola y sale «Observación guardada».',
                    'Para verla de todos los conceptos abre **Presupuesto completo** (`F4`): sale en ámbar debajo de la descripción, como «P.A.: …».',
                    'Para ocultarla en la matriz usa **Ocultar texto** (oculta la descripción y la observación).',
                ],
                'notas' => [
                    'Para borrarla, deja el cuadro vacío y da clic fuera. Si quitas la marca de pendiente, la observación se conserva hasta que la borres.',
                    'Cada cambio queda en el historial del presupuesto. Requiere la migración 048.',
                ],
            ],
            [
                'id' => 'participa',
                'titulo' => 'Ver en qué conceptos participa un insumo',
                'pasos' => ['En la matriz o el Catálogo general, clic derecho en el insumo › **Participa**.'],
            ],
        ],
    ],
    // ------------------------------------------------------------------ 5
    [
        'capitulo' => '5 · Opciones del presupuesto',
        'temas' => [
            [
                'id' => 'opciones',
                'titulo' => 'Abrir las Opciones del presupuesto',
                'pasos' => [
                    'Da clic en la pestaña vertical **Opciones del presupuesto** (a la izquierda de la hoja).',
                    'Usa **Buscar opción** para filtrar la lista.',
                    'Teclas: `F4` Presupuesto completo · `F9` Catálogo general · `F10` Cálculo · `F12` Detalle · `Ctrl+Shift+U` Actualizar costos · `Ctrl+Shift+F` FASAR · `Ctrl+Shift+S` Sobrecosto · `Ctrl+P` Imprimir.',
                ],
            ],
            [
                'id' => 'catalogo-general',
                'titulo' => 'Catálogo general (F9), Materiales, Mano de obra y Maquinaria',
                'para' => 'Ver y cambiar los insumos que participan en las matrices del presupuesto.',
                'pasos' => [
                    'Opciones del presupuesto › **Catálogo general** (`F9`), o Materiales / Mano de obra / Maquinaria.',
                    'Filtra con **Todos / Solo explosión / Conceptos del presupuesto / Básicos / Solo los marcados**.',
                    'Cambia un costo en la celda y da **Enter**: se guarda en TODAS las matrices donde está ese insumo y se recalcula.',
                    '**Factor**: multiplica o divide el costo de los marcados (o de todos los que se ven) y da **Aplicar**.',
                    '**Acciones ▾** (o clic derecho): Cambiar propiedades tipo, Asignar familia, Asignar proveedor o Quitar.',
                    '**Enviar a matriz activa** manda los marcados a la matriz abierta.',
                    '**Mano de obra**: además del salario base y el FASAR (Salario real = base × FASAR), captura el **Factor de salario integrado** (sale el **Salario integrado** = base × factor) y el **Tipo FASAR** (Jornada normal, con horas extras, PEMEX 28x14 o 14x14).',
                    'En Materiales, Mano de obra y Maquinaria, **URL contenido** guarda el enlace a la ficha técnica o al catálogo del proveedor (empieza con `https://`); la flecha ↗ lo abre en otra pestaña.',
                    '**Maquinaria (costo horario)**: con **Valor de adquisición** y **Vida económica (h)** el costo se calcula solo: depreciación (con valor de rescate %), inversión (tasa de interés %) y seguros (prima %) sobre las **Hrs x año** (vacío = 2,000), mantenimiento (factor × depreciación), combustible (factor × potencia HP × precio), lubricante (factor × HP + cárter ÷ hrs de cambio, × precio), llantas, piezas especiales, otras fuentes (% del combustible) y operación (salario por turno ÷ 8 h × factor de operación %). Si el factor de combustible o de lubricante va vacío se toma el de la pestaña **C.H.** del Detalle, y con sus % de espera y reserva salen las columnas **C.H. espera** y **C.H. reserva**. Marca, modelo, número de serie, capacidad, ubicación, vida útil y propietario son informativos. Sin valor de adquisición, el costo se captura directo como antes.',
                ],
            ],
            [
                'id' => 'costo-horario',
                'titulo' => 'Calcular el costo horario de una máquina',
                'para' => 'Que el costo de la maquinaria salga de sus datos (valor, vida, combustible, operador…) y no capturado a mano, como en Neodata.',
                'pasos' => [
                    'Opciones del presupuesto › **Maquinaria** (solo salen las máquinas que están en las matrices).',
                    'En el renglón de la máquina captura al menos **Valor de adquisición** y **Vida económica (h)**: desde ese momento el **Costo horario** se calcula solo y se pone en todas las matrices donde está.',
                    'Completa los demás datos y da **Enter** en cada celda: **Hrs x año** (vacío = 2,000), **Valor de rescate %**, **Tasa de interés %**, **Prima anual de seguros %** y **Factor de mantenimiento** (ej. 0.8).',
                    'Combustible: **Potencia (HP)**, **Factor combustible** (vacío = el de diésel de la pestaña C.H.) y **Precio combustible** por litro.',
                    'Lubricante: **Factor lubricante** (vacío = el de la pestaña C.H.), **Capacidad del cárter** (litros), **Hrs cambio** y **Precio lubricante**.',
                    'Llantas y piezas especiales: su **valor** y su **vida económica (h)**. Otras fuentes de energía: **Factor otras fuentes %** sobre el combustible.',
                    'Operación: **Salario operación (turno)** y **Factor de operación %** (horas efectivas = 8 × factor; vacío = 100 %).',
                    'Las columnas **C.H. espera** y **C.H. reserva** dan el costo de la máquina parada, con los % de espera y reserva de **Detalle › C.H.**',
                    '**Marca, Modelo, Número de serie, Capacidad, Ubicación, Vida útil y Propietario** son de consulta: no cambian el costo.',
                ],
                'notas' => [
                    'Ejemplo: valor $1,000,000, vida 10,000 h, rescate 10 %, interés 10 %, seguros 2 %, mantenimiento 0.8, 150 HP, diésel $24, lubricante $80 con cárter de 20 L cada 200 h y operador $800 por turno → costo horario $887.64 (depreciación $90, inversión $27.50, seguros $5.50, mantenimiento $72, combustible $545.04, lubricante $47.60, operación $100).',
                    'Mientras la máquina tenga valor de adquisición y vida económica, el costo ya no se captura a mano. Para volver a capturarlo directo, borra el valor de adquisición.',
                    'Si cambias los factores o los % de la pestaña C.H., vuelve a dar Enter en un dato de la máquina para recalcular.',
                ],
            ],
            [
                'id' => 'salario-integrado',
                'titulo' => 'Salario integrado y Tipo FASAR de la mano de obra',
                'pasos' => [
                    'Opciones del presupuesto › **Mano de obra**.',
                    'Captura el **Salario base** y, si la categoría lleva otro distinto al del presupuesto, su **FASAR** (vacío = el FASAR del presupuesto). **Salario real** = base × FASAR y es el que va al costo.',
                    'En **Factor de salario integrado** escribe el factor (ej. `1.0493`): **Salario integrado** = base × factor, se calcula solo.',
                    'En **Tipo FASAR** elige **Jornada normal**, **Jornada con horas extras**, **PEMEX 28x14** o **14x14**.',
                ],
                'notas' => ['El salario integrado y el Tipo FASAR son de consulta: el costo de la mano de obra sigue saliendo de salario base × FASAR + viáticos, alimentación, sepelio y otras prestaciones.'],
            ],
            [
                'id' => 'url-contenido',
                'titulo' => 'Ligar la ficha técnica de un insumo (URL contenido)',
                'pasos' => [
                    'Opciones del presupuesto › **Materiales**, **Mano de obra** o **Maquinaria**.',
                    'Ve hasta la columna **URL contenido** (a la derecha) y pega el enlace: la ficha técnica, la página del proveedor o un archivo en la nube. Debe empezar con `https://` o `http://`.',
                    'Da **Enter**: junto al enlace aparece la flecha **↗**, que lo abre en otra pestaña.',
                ],
                'notas' => ['Para quitarlo, borra la celda y da Enter.'],
            ],
            [
                'id' => 'presupuesto-completo',
                'titulo' => 'Presupuesto completo (F4)',
                'para' => 'Ver todos los conceptos en orden, sin el árbol, con su % de participación y el acumulado.',
                'pasos' => [
                    'Opciones del presupuesto › **Presupuesto completo** o `F4`.',
                    'Cambia **cantidad** o **costo** en la misma celda (Enter o al salir del campo).',
                    'La marca **M** sirve para el Cálculo «Sólo conceptos marcados».',
                    'Doble clic abre la matriz del concepto.',
                    '**Acumular códigos**: marca la casilla de arriba y cada código que está en varias partidas sale en un solo renglón, con la cantidad y el importe sumados; en Partida dice «3 partidas» (pasa el mouse para ver cuáles). Desmárcala para volver a cambiar cantidades y costos.',
                ],
            ],
            [
                'id' => 'segunda-moneda',
                'titulo' => 'Ver costos, precios e importes en la segunda moneda',
                'para' => 'Ver el presupuesto también en dólares (o la moneda 2 que tenga), sin cambiar nada.',
                'pasos' => [
                    'Revisa el tipo de cambio en **Detalle del presupuesto** (`F12`) › pestaña **Otros** › Moneda 2 (ej. DOLARES, T.C. `17.50`).',
                    'En los conceptos de la partida o en **Presupuesto completo**, da clic en el **ojo** (columnas ocultas) y marca **Costo 2**, **Precio 2** e **Importe 2**.',
                    'Salen al final: cada valor ÷ tipo de cambio (ej. $1,750.00 con T.C. 17.50 = 100.00). Pasa el mouse sobre la celda para ver la moneda y el T.C.',
                ],
                'notas' => ['Vienen ocultas. Si ya tenías acomodadas las columnas de la cuadrícula, pueden salir visibles: ocúltalas con el ojo si no las usas.', '«Exportar a Excel» las incluye cuando están visibles.'],
            ],
            [
                'id' => 'calculo',
                'titulo' => 'Cálculo (F10)',
                'pasos' => [
                    'Opciones del presupuesto › **Cálculo** o `F10`.',
                    'Elige el tipo de explosión: **De todo el presupuesto**, **Sólo conceptos marcados** o **No explotar insumos**.',
                    'Marca **Mostrar errores potenciales** (recomendado) y, si la quieres, **Explosión de insumos x concepto**.',
                    'Elige la moneda y los decimales.',
                    '**Aceptar**: recalcula matrices y totales y muestra el resultado y los errores.',
                ],
            ],
            [
                'id' => 'actualizar-costos',
                'titulo' => 'Actualizar costos y matrices (Ctrl+Shift+U)',
                'para' => 'Traer del maestro (los Conceptos P.U. y el catálogo de insumos del sistema) las matrices y los costos vigentes.',
                'pasos' => [
                    'Opciones del presupuesto › **Actualizar costos y matrices**.',
                    'Importar matrices: **No**, **Todas**, **Solo sin análisis** o **Solo pendientes de analizar**.',
                    'Costos: **Todos**, **Los de fecha más reciente**, **Los de costo cero** o **No actualizar**.',
                    'Da clic en **Aceptar**.',
                ],
            ],
            [
                'id' => 'recibir-archivo',
                'titulo' => 'Recibir y generar archivo de intercambio, Unir archivos',
                'pasos' => [
                    'Opciones del presupuesto › **Recibir archivo de intercambio**.',
                    'Arrastra el archivo de Neodata (`.zip` o `.neodata.json`) o búscalo: se crea un presupuesto nuevo.',
                    'Para **unir** de 2 a 6 archivos: agrégalos todos y da **Unir archivos** (crea UNION-aaaammdd con una partida raíz por archivo).',
                    'Para **generar** el archivo de intercambio del presupuesto abierto: Opciones del presupuesto › **Generar archivo de intercambio** (o «Generar archivo» en la ventana de Recibir). Baja `OBRA_d-m-aaaa_HrHMnM.zip` con `Xn_Presupuesto.xlsx` igual al que genera Neodata (datos generales, catálogo, partidas, conceptos con cantidades y matrices con submatrices), que se recibe en Neodata PU Win+ (Recibe archivo de intercambio) o en otro presupuesto u otra cuenta de ACRINEO.',
                ],
                'notas' => ['En el archivo generado el % de desperdicio va sumado a la cantidad del insumo (Neodata no lo tiene aparte), y si dos renglones tienen el mismo código con distintos datos, el segundo sale como CÓDIGO-2.'],
            ],
            [
                'id' => 'depurar',
                'titulo' => 'Depurar presupuesto y Renumerar control',
                'pasos' => [
                    '**Depurar presupuesto** quita los insumos y matrices que ya no participan. Confirma; no se puede deshacer.',
                    '**Renumerar control** vuelve a numerar el control del presupuesto y de las matrices.',
                ],
                'notas' => ['Revisa que el presupuesto ya tenga todos sus conceptos antes de depurar.'],
            ],
            [
                'id' => 'fasar',
                'titulo' => 'FASAR (Ctrl+Shift+F)',
                'para' => 'Calcular el factor de salario real de la mano de obra.',
                'pasos' => [
                    'Opciones del presupuesto › **FASAR** o `Ctrl+Shift+F`.',
                    'Revisa año, salario mínimo, UMA, impuesto sobre nómina, otros cargos, SAR, INFONAVIT y **riesgo de trabajo**.',
                    'Elige **Solo % patrón** o **% patrón + % trabajador**.',
                    'Ajusta días pagados y no laborados; abajo ves cada categoría con su FASAR.',
                    'Deja marcado **Aplicar a la mano de obra** y da **Aceptar**.',
                ],
            ],
            [
                'id' => 'sobrecosto',
                'titulo' => 'Sobrecosto (Ctrl+Shift+S)',
                'pasos' => [
                    'Opciones del presupuesto › **Sobrecosto** o `Ctrl+Shift+S`.',
                    'Captura indirectos de campo y oficina, financiamiento, utilidad y cargos adicionales.',
                    'Se calcula el **% de sobrecosto** en cascada; **Aceptar** lo guarda y los precios se recalculan.',
                ],
                'notas' => ['También puedes escribir el % directo en «% Sobrecosto» arriba a la derecha de la hoja.'],
            ],
        ],
    ],
    // ------------------------------------------------------------------ 6
    [
        'capitulo' => '6 · Reportes',
        'temas' => [
            [
                'id' => 'imprimir',
                'titulo' => 'Imprimir reportes (Ctrl+P)',
                'pasos' => [
                    'Dentro del presupuesto: **Imprimir ▾**, `Ctrl+P` o `Ctrl+Shift+P`.',
                    'Elige el reporte: **Presupuesto**, **Análisis de precios unitarios** (estos dos, todos o solo los conceptos marcados), **Explosión de insumos**, **Insumos**, **Resumen de insumos**, **Matrices de básicos** o **Costos horarios**.',
                    'Da **Vista previa**, **Imprimir / PDF**, **Excel**, **Word** o **PowerPoint**. También están en la barra azul de la vista.',
                ],
                'notas' => [
                    'El logotipo es el de la Hoja Membretada. El Presupuesto trae Subtotal, IVA (el % de Detalle › Cálculo), Total e importe con letra.',
                    '**Insumos**: el catálogo de insumos del presupuesto por tipo, con costo, familia, proveedor y fecha. **Resumen de insumos**: cuánto suma cada tipo (materiales, mano de obra, equipo…) y su %. **Matrices de básicos**: cada básico o cuadrilla con sus componentes. **Costos horarios**: cada máquina con sus elementos en activo, espera y reserva (ver «Calcular el costo horario de una máquina»).',
                    '**Word** baja un .doc que se abre y edita en Word. **PowerPoint** baja un .pptx con una portada y las tablas del reporte, 12 renglones por diapositiva.',
                ],
            ],
            [
                'id' => 'disenar-reporte',
                'titulo' => 'Diseñar un reporte (título, letra, hoja y columnas)',
                'pasos' => [
                    'Abre el reporte en **Vista previa** y da clic en **Diseñar ▾** (barra azul).',
                    'Cambia el **Título** (vacío = el de siempre), la **Letra** (chica, normal, grande) y la **Hoja** (vertical u horizontal).',
                    'Quita la palomita a **Encabezado de la empresa** o **Datos del presupuesto** para que no salgan.',
                    'En los reportes de tabla (Insumos, Resumen de insumos, Matrices de básicos, Costos horarios) quita las **Columnas** que no quieras.',
                    'Los cambios se ven al momento y valen para Imprimir, Excel, Word y PowerPoint. **Restablecer** regresa al diseño original.',
                ],
                'notas' => ['El diseño se recuerda por tipo de reporte en tu navegador: la próxima vez sale igual.'],
            ],
            [
                'id' => 'avisos-correo',
                'titulo' => 'Avisos por correo y respaldo por correo',
                'pasos' => [
                    'Cada usuario necesita su **correo** en Administración › Usuarios.',
                    '**Al compartir**: cuando el propietario agrega a alguien en Compartir, a esa persona le llega un correo con el presupuesto, el permiso (lectura o escritura), la vigencia y un botón para abrirlo.',
                    '**Al eliminar**: cuando alguien elimina un presupuesto, al propietario y a los usuarios con quienes estaba compartido les llega un aviso (a quien lo eliminó no).',
                    '**Respaldo por correo**: en la ventana **Cálculo** palomea **Enviar respaldo por correo** y da Aceptar; al terminar de calcular te llega el respaldo del presupuesto (.json) como adjunto.',
                ],
                'notas' => [
                    'Lo configura el administrador en Vercel › Settings › Environment Variables: **RESEND_API_KEY** (clave de resend.com), **CORREO_REMITENTE** (p. ej. «ACRINEO <avisos@acriglass.com>», de un dominio verificado en Resend) y, opcional, **ACRI_URL** (la dirección del sistema para el botón «Abrir»). Después hay que volver a desplegar.',
                    'Sin esas variables no se manda ningún correo y la casilla del respaldo sale deshabilitada; lo demás funciona igual.',
                ],
            ],
            [
                'id' => 'grafica',
                'titulo' => 'Gráfica de la explosión de insumos',
                'pasos' => [
                    'Opciones del presupuesto › **Gráfica** (o el icono de gráfica del catálogo de abajo o de la matriz).',
                    'Elige agrupar por tipo, insumo o unidad, y columnas o barras.',
                ],
            ],
            [
                'id' => 'bitacora',
                'titulo' => 'Ver quién cambió qué (Bitácora de cambios)',
                'para' => 'Saber quién movió el presupuesto, cuándo, desde qué IP y qué valor tenía antes. Nadie la escribe a mano: cada renglón lo agrega el sistema solo al guardar un cambio. Solo se consulta; no se puede editar ni borrar.',
                'pasos' => [
                    'Dentro del presupuesto: **Configurar ▾ › Bitácora de cambios**. Desde el catálogo de presupuestos: **⋮ › Ver historial** (o clic derecho › Ver historial).',
                    'Lo más reciente sale arriba. Columnas: **Fecha** · **Usuario** · **Acción** (tipo de movimiento) · **Campo** (qué se movió) · **Valor anterior** · **Valor nuevo** · **IP** (equipo desde donde se hizo) · y a la derecha el botón **Restablecer** cuando aplica.',
                    'Para saber qué hizo alguien, busca su renglón y compara **Valor anterior** contra **Valor nuevo**. Un valor anterior vacío es algo que se agregó; un valor nuevo vacío, algo que se quitó.',
                ],
                'notas' => [
                    '**Creó el presupuesto**: se agrega al dar de alta un presupuesto nuevo, o al **Duplicar** uno desde el catálogo (dice «duplicado de ACN-…»).',
                    '**Modificó**: se agrega al **Guardar** el Detalle del presupuesto (un renglón por cada campo que cambió: estatus, cliente, % IVA…), al cambiar el **% Sobrecosto** de arriba a la derecha o los **factores del sobrecosto**, al **Compartir** y al cambiar las **visitas planeadas** del Resumen.',
                    '**Hoja del presupuesto**: se agrega al trabajar en la hoja: agregar, modificar, copiar, **eliminar** o **restablecer** partidas; guardar los conceptos de una partida; copiar conceptos (o del maestro); pegado especial; eliminar un concepto del catálogo; marcar P.A.; guardar una matriz; **Calcular**; Presupuesto completo (F4); Quitar IVA; Ajustar al total; Expresión; Regenerar WBS; Renumerar; Depurar; Actualizar costos; FASAR; cambios a insumos; e importar de Neodata.',
                    '**Documento**: al subir, reemplazar o quitar un documento del presupuesto (PDF, Excel…).',
                    '**Ligó / Quitó lo ligado / Archivo (Facturas y Easy-Glass)**: al ligar o desligar facturas, folios de Easy-Glass o notas a mano, y al subir o quitar sus archivos.',
                    '**Control de obra**: al ligar, quitar la liga o cancelar la obra de Registro de Obras.',
                    '**Duplicó el presupuesto**: queda en el presupuesto de origen con el código de la copia (ACN-…).',
                    '**Eliminó el presupuesto**: al eliminarlo desde el catálogo.',
                ],
            ],
            [
                'id' => 'restablecer-partida',
                'titulo' => 'Restablecer una partida eliminada',
                'para' => 'Si alguien eliminó una partida por error, volverla a poner en su lugar con sus subpartidas y sus conceptos (con sus cantidades), sin capturarla de nuevo.',
                'pasos' => [
                    'Abre el presupuesto y entra a **Configurar ▾ › Bitácora de cambios**.',
                    'Busca el renglón con Acción **Hoja del presupuesto** y Campo **Eliminó partida**. En **Valor anterior** viene el código y nombre de la partida (ej. `CA-02 · CANCELES`).',
                    'A la derecha de la **IP** da clic en **Restablecer** y confirma.',
                    'La partida vuelve al mismo lugar del árbol, con sus subpartidas y conceptos, y queda seleccionada. Sale el aviso «Partida restablecida».',
                    'En la bitácora el botón cambia a **Restablecida por USUARIO** y arriba aparece un renglón nuevo **Restableció partida**.',
                    'Revisa los importes y, si hace falta, da **Calcular**.',
                ],
                'notas' => [
                    'Para restablecer **cada una** de varias partidas eliminadas, repite los pasos en el renglón «Eliminó partida» de cada una. Si borraron una partida y luego su partida de arriba (padre), restablece **primero la de arriba** y después la subpartida; si no, el sistema te lo pide.',
                    'Si mientras tanto otra partida tomó el mismo código, la restablecida entra con **«-2»** (ej. `CA-02-2`); cámbiale el código si lo necesitas.',
                    'Si algún concepto se eliminó del catálogo del presupuesto (ej. con Depurar), ese renglón no se puede poner y el aviso dice cuántos faltaron.',
                    'Cada eliminación se restablece **una sola vez**. Si la vuelven a eliminar, sale otro renglón «Eliminó partida» con su propio botón.',
                    'Solo aparece el botón en partidas eliminadas **después** de aplicar la migración 047; las anteriores no guardaron copia y no se pueden restablecer. Necesitas permiso de modificar presupuestos (y Escritura si el presupuesto está compartido contigo).',
                ],
            ],
        ],
    ],
    // ------------------------------------------------------------------ 7
    [
        'capitulo' => '7 · Herramientas y catálogos generales',
        'temas' => [
            [
                'id' => 'busqueda-general',
                'titulo' => 'Búsqueda general (F8)',
                'para' => 'Encontrar un concepto o insumo en todos los presupuestos.',
                'pasos' => [
                    'Botón **Búsqueda general** del catálogo o `F8`.',
                    'Escribe el texto; marca **Insumos de matrices** para buscar también ahí.',
                    '**Abrir** abre el presupuesto; **Matriz** abre directo la matriz del concepto.',
                    'Clic derecho en un resultado: **Abrir como maestro** (solo consulta: sale «Maestro · solo lectura» y nada se puede cambiar; clic en esa etiqueta para abrirlo normal), la matriz, otra pestaña del navegador o el **Detalle del presupuesto**.',
                ],
            ],
            [
                'id' => 'abrir-maestro',
                'titulo' => 'Abrir un presupuesto como maestro (solo consulta)',
                'para' => 'Revisar otro presupuesto para tomarlo de referencia sin riesgo de cambiarlo.',
                'pasos' => [
                    'Opción 1: `Ctrl+Shift+M` (Catálogo de maestros), elige el presupuesto y da **Aceptar**.',
                    'Opción 2: en la **Búsqueda general** (`F8`) busca un concepto, da **clic derecho** en el resultado › **Abrir como maestro**.',
                    'El presupuesto se abre con la etiqueta **Maestro · solo lectura** junto a su nombre: puedes ver partidas, conceptos, matrices y reportes, pero no cambiar nada.',
                    'Para editarlo, da clic en la etiqueta **Maestro · solo lectura**: se vuelve a abrir normal (si tienes permiso).',
                ],
                'notas' => ['En el mismo clic derecho de la Búsqueda general está **Detalle del presupuesto**, que abre sus datos generales sin salir de la búsqueda.'],
            ],
            [
                'id' => 'opciones-generales',
                'titulo' => 'Opciones generales (F11)',
                'para' => 'Valores por omisión de toda la organización.',
                'pasos' => [
                    'Botón **Opciones generales** del catálogo o `F11`.',
                    '**Parámetros**: tipo predeterminado de conceptos y de insumos de matriz; unidades por omisión del costo horario.',
                    '**Parámetros (2)**: logotipo (el de la Hoja Membretada) y caracteres del código consecutivo.',
                    '**Aplicar** o **Aceptar**.',
                ],
                'notas' => ['Cambiarlas pide el permiso «Configuración de ACRINEO».'],
            ],
            [
                'id' => 'configuracion',
                'titulo' => 'Mi configuración (Shift+H)',
                'pasos' => [
                    'Botón **Configuración** del catálogo, o `Shift+H` fuera de un campo de captura.',
                    'Elige el **Idioma** (Español o English), el tema **Claro, Oscuro o Automático** y si se muestra la explosión de insumos acoplada al abrir.',
                    '**Aceptar**. Si cambiaste el idioma, la página se vuelve a cargar.',
                ],
                'notas' => ['Es de cada usuario y se recuerda en este navegador.', 'En inglés se traducen los menús, botones, pestañas y títulos de ACRINEO; los datos de los presupuestos (descripciones, nombres, notas), los reportes impresos y algunos avisos del servidor siguen en español.'],
            ],
            [
                'id' => 'idioma',
                'titulo' => 'Cambiar ACRINEO a inglés',
                'pasos' => [
                    'Presiona `Shift+H` (fuera de un campo de captura) o el botón **Configuración**.',
                    'En **Idioma** elige **EN · English** y da **Aceptar**: la página se vuelve a cargar en inglés.',
                    'Para regresar a español, `Shift+H` › **ES · Español** › **OK**.',
                ],
                'notas' => ['Se traducen menús, botones, pestañas, encabezados y títulos. Los datos (descripciones, nombres, notas), los reportes impresos y algunos avisos siguen en español. Es de cada usuario en su navegador.'],
            ],
            [
                'id' => 'catalogos-generales',
                'titulo' => 'Catálogos generales (unidades, familias, ciudades…)',
                'para' => 'Unidades, Tipos de insumos, Familias, Estados, Ciudades, Proveedores, Responsables, Empresas, Tipos de licitación y Regiones. Son de toda la organización.',
                'pasos' => [
                    'En el menú lateral (☰) › **Catálogos** y elige el catálogo; se abre en su pestaña.',
                    '**+ Nuevo** (`Insert`) agrega; lápiz, doble clic o `F2` edita en la fila (**Enter** guarda, **Esc** cancela).',
                    'Papelera (`Supr`) borra, solo si ningún presupuesto lo usa.',
                    'Para cargar muchos: copia de Excel con encabezados y pega con `Ctrl+V`.',
                    '**Exportar a Excel** baja lo que se ve.',
                ],
            ],
            [
                'id' => 'teclas',
                'titulo' => 'Teclas rápidas',
                'pasos' => [
                    '`F1` abre la ventana **Teclas rápidas** con la lista completa (también en Opciones del presupuesto › Teclas rápidas).',
                    '`Ctrl+Shift+A` Catálogo de presupuestos · `Ctrl+Shift+M` Catálogo de maestros (eliges un presupuesto y se abre como maestro, solo consulta).',
                    '`F2` editar · `F4` Presupuesto completo · `F8` Búsqueda general · `F9` Catálogo general · `F10` Cálculo · `F11` Opciones generales · `F12` Detalle.',
                    '`Ctrl+P` / `Ctrl+Shift+P` Imprimir · `Ctrl+Shift+U` Actualizar costos · `Ctrl+Shift+F` FASAR · `Ctrl+Shift+S` Sobrecosto · `Shift+H` Configuración.',
                    'En edición: `Ctrl+Z` deshacer · `Ctrl+Y` rehacer · `Insert` nuevo · `Supr` borrar · `Esc` cancelar.',
                ],
                'notas' => ['Algunos navegadores usan `F11` para pantalla completa; si pasa, usa el botón «Opciones generales».', 'Si `Ctrl+Shift+A` abre la búsqueda de pestañas del navegador, da clic primero dentro de ACRINEO.'],
            ],
            [
                'id' => 'facturas-easyglass',
                'titulo' => 'Facturas, compras, notas y archivos del presupuesto',
                'imagen' => ['img/manual/facturas-compras.svg', '① Resumen: precio sin IVA, facturado, por facturar y comprado · ② Lo ligado al presupuesto · ③ Busca por folio, cliente o proveedor · ④ Liga el renglón (morado = compra de Microsip).'],
                'para' => 'Ligar al presupuesto las **facturas de venta** y **pedidos** de Microsip, los presupuestos de Easy-Glass y las **compras a proveedores** de Microsip, para ver cuánto falta por facturar y cuánto se ha comprado.',
                'pasos' => [
                    'Dentro del presupuesto: botón **Facturas y Easy-Glass**.',
                    'En «Ligar una factura o folio» escribe el folio (ej. `A8173`), el cliente o el **proveedor**.',
                    'Salen los renglones con su origen: **Factura Microsip** (verde), **Pedido Microsip** (azul), **Easy-Glass** (ámbar) y **Compra Microsip** (morado; en Cliente va el proveedor y en Detalle la factura del proveedor).',
                    'Da clic en **Ligar** en el que corresponde. Se pasa a «Ligados a este presupuesto».',
                    'Revisa el resumen de arriba: **Precio de venta** (sin IVA), **Precio con IVA**, **Facturado** y **Por facturar** (con IVA), y **Comprado (Microsip)** con su % del costo directo.',
                    '**Notas sin factura y mano de obra:** abre «Agregar nota o gasto a mano», elige el Tipo (**Material**, **Mano de obra** u **Otro gasto**), escribe el No. de nota (ej. `N-10655`; si no tiene, se numera NOTA-1, NOTA-2…), la fecha, el proveedor (ej. Dorsa Jamh), qué se compró y el total (ej. `102`). Si quieres, adjunta la foto de la nota. **Agregar**: sale en la lista como «Nota manual» (verde agua) y suma en el recuadro **Notas y mano de obra**, que también da el **Gasto total** (compras + notas) contra el costo directo.',
                    '**Archivos:** en «Archivos del presupuesto» usa **Subir archivos…** o arrástralos a la tabla: facturas en PDF, notas escaneadas o fotos (JPG, PNG, HEIC), Excel, Word, XML del CFDI o ZIP. En «de» eliges si el archivo es general o de un renglón ligado (la factura de una compra, la foto de una nota); ese renglón muestra 📎 con cuántos tiene. Clic en el nombre abre el PDF o la imagen; los demás se descargan.',
                ],
                'notas' => [
                    'Facturado y Por facturar van **con IVA**: las facturas se ligan sin IVA y se les suma el IVA del presupuesto. Ej. ACN-000146: Por facturar = $ 2,100,000.00 − lo facturado con IVA.',
                    'Las **compras no se restan** de «Por facturar»: son lo que se paga a proveedores, no lo que se cobra al cliente.',
                    'Si sale un aviso en rojo «Compras de Microsip: …», la API de Easy-Glass no contestó las compras; avisa a sistemas.',
                    'Si un folio ya está ligado a otro presupuesto, te avisa antes de ligarlo también aquí.',
                    'Las notas a mano, como las compras, **no se restan** de «Por facturar». El total de la nota se captura tal cual viene (las notas sin factura no desglosan IVA).',
                    'Cada archivo puede pesar hasta 4 MB; las fotos grandes del celular se reducen solas antes de subirse. Quitar una nota no borra sus archivos: se quedan como generales.',
                ],
            ],
            [
                'id' => 'control-obra',
                'titulo' => 'Control de obra del presupuesto',
                'para' => 'Llevar la obra que sale de un presupuesto de ACRINEO en Registro de Obras (avance, facturación, material, mano de obra, gastos, contrato, estimaciones y programa) sin capturar dos veces.',
                'pasos' => [
                    'Dentro del presupuesto: botón **Control de obra** (junto a Facturas y Easy-Glass).',
                    'Si el presupuesto **ya tiene obra**: ves su número, estatus, % de avance, dirección, responsables y fechas. **Abrir obra** la abre en su pestaña del sistema.',
                    'Si **no tiene**: **Crear obra desde este presupuesto** abre una obra nueva con el nombre (ej. `ACN-000146 · TLAXCALA 67`), la dirección, el contacto y el vendedor del presupuesto como responsable. Revisa los datos y **Guardar** (arriba a la izquierda): la obra queda ligada al presupuesto.',
                    '**Importante:** mientras la pestaña diga «Obra nueva · ACN-…» la obra NO está guardada y sus pestañas (2-Facturacion, 4-Explosion, 6-Mano de obra) avisan «La obra todavía no está guardada». Para guardar pide **dirección, contacto y al menos un responsable**. Al guardar se carga sola la pestaña abierta y la pestaña del sistema toma el nombre de la obra.',
                    'O busca en «Ligar a una obra existente» por nombre, dirección o número y da **Ligar**.',
                    'En la obra, en 1-Datos › Presupuesto de Obra, sale «ACRINEO: ACN-…» para saber de qué presupuesto viene.',
                    '**2-Facturacion** muestra también lo ligado en «Facturas y Easy-Glass» del presupuesto (renglones en cursiva con «· ACN-…»): facturas de Microsip con IVA, pedidos y Easy-Glass por facturar, y las compras y notas a mano como **gasto** (se ven pero no suman al Importe; cuentan en «Gastado» del resumen). El «Presupuesto al cliente» es el precio con IVA del ACN.',
                    '**4-Explosion Material**: la obra creada desde el presupuesto ya trae su explosión: los materiales de las matrices y, los conceptos sin matriz (como en ACN-000146), cada concepto con su cantidad y costo directo. **Desde el presupuesto** la vuelve a generar (reemplaza solo lo que se generó así).',
                    '**6-Mano de Obra** muestra las notas a mano de tipo «Mano de obra» del presupuesto.',
                ],
                'notas' => [
                    'Un presupuesto tiene una sola obra y una obra un solo presupuesto de ACRINEO.',
                    'Los renglones que vienen de ACRINEO no se editan en la obra: doble clic te dice que se cambian en «Facturas y Easy-Glass» del presupuesto.',
                    '**Quitar liga** no borra la obra: solo deja de estar ligada al presupuesto, que queda libre para crear o ligar otra.',
                    '¿Se registró una obra por error? Ábrela y dale **Cancelar** (pide el permiso «Cerrar obras»): al cancelarla el presupuesto queda libre solo y lo dice. Las obras canceladas ya no salen para ligar.',
                    'El botón sale a quien tiene permiso de ver Obras. Ligar o quitar pide el permiso de editar presupuestos.',
                ],
            ],
            [
                'id' => 'liberar-obra',
                'titulo' => 'Cambiar o liberar la obra del presupuesto (si me equivoqué de obra)',
                'para' => 'Dejar el presupuesto sin obra cuando se ligó o se registró la obra equivocada, para crearle o ligarle la correcta.',
                'pasos' => [
                    '**La obra está bien pero no es de este presupuesto:** abre el presupuesto › **Control de obra** › **Quitar liga** y confirma. La obra sigue como está; el presupuesto queda libre.',
                    '**La obra no debía existir:** en Control de obra da **Abrir obra** y, en la obra, **Cancelar** (pide el permiso «Cerrar obras»). Al cancelarla sale el aviso «El presupuesto ACN-… de ACRINEO quedó libre» y en 1-Datos desaparece «ACRINEO: ACN-…».',
                    'Vuelve al presupuesto › **Control de obra**: ya dice que no tiene obra. Da **Crear obra desde este presupuesto** (y **Guardar**) o busca la correcta en «Ligar a una obra existente» y da **Ligar**.',
                ],
                'notas' => [
                    'Cancelar la obra es definitivo y, como siempre, también cierra sus órdenes de trabajo y salidas de material pendientes. Si solo quieres cambiarla de presupuesto, usa **Quitar liga**.',
                    'Las obras canceladas no salen en «Ligar a una obra existente» y no se pueden ligar.',
                    'Una obra cancelada antes de este cambio sigue ligada: suéltala con **Quitar liga**.',
                    'Todo queda en la bitácora del presupuesto (Control de obra).',
                ],
            ],
            [
                'id' => 'resumen-presupuesto',
                'titulo' => 'Resumen del presupuesto: material, mano de obra, visitas y ganancia',
                'para' => 'Ver de un vistazo, para dirección, **cuánto cuesta todo el material**, **cuánto la mano de obra**, **cuántas visitas a la obra** y **cuánto se va a ganar** con el presupuesto, y compararlo con lo que de verdad se lleva gastado en la obra.',
                'pasos' => [
                    'Dentro del presupuesto: botón **Resumen** (junto a Detalle).',
                    'Arriba salen 4 tarjetas: **Material**, **Mano de obra**, **Visitas a la obra** y **Ganancia**. La cifra grande es lo **presupuestado**; abajo, en chico, lo **real**.',
                    'Abajo, la tabla compara renglón por renglón **Presupuestado**, su **%** sobre la venta, **Real (gastado)** y la **Diferencia** (verde = vamos bien, rojo = nos pasamos). Pasa el mouse sobre un importe real para ver los documentos que lo forman.',
                    '**Actualizar** lo vuelve a calcular (por ejemplo después de capturar gastos en la obra).',
                    '**1. Material presupuestado** — sale solo de la **matriz** de cada concepto: los insumos de tipo material por la cantidad del concepto en todas sus partidas (ver «Capturar la matriz de un concepto»). Los conceptos **sin matriz** cuentan completos como material (cantidad × costo directo). Para que salga bien: captura la matriz de cada concepto y corre el **Cálculo** (`F10`).',
                    '**1. Material real** — se agrega de tres formas: en la obra, **5-Salidas Material** (las salidas de almacén); en el presupuesto › **Facturas y Easy-Glass**, ligando las **compras de Microsip** al proveedor; o con «Agregar nota o gasto a mano» de Tipo **Material** (notas sin factura).',
                    '**2. Mano de obra presupuestada** — sale de los insumos de **mano de obra** (cuadrillas, oficiales, ayudantes) de las matrices. Si un concepto no tiene matriz, su mano de obra queda dentro de «Material»: para separarla, captúrale la matriz.',
                    '**2. Mano de obra real** — en la obra, **6-Mano de Obra**, capturando el **importe real** de cada asignación (lo que solo tiene importe asignado todavía no cuenta y la ventana lo avisa); o en **Facturas y Easy-Glass** › «Agregar nota o gasto a mano» de Tipo **Mano de obra**.',
                    '**3. Visitas planeadas** — se escriben en la misma ventana, en la tarjeta **Visitas a la obra**: pon cuántas visitas calculas (medir, instalar, revisar, entregar) y da `Enter` (o sal del campo). Se guarda y queda en la bitácora del presupuesto. Para borrarlas deja el campo vacío.',
                    '**3. Visitas reales** — se cuentan solas de la **Bitácora de obra** (menú **Servicios** › 📓 Bitácora de obra, o `F7` y escribe `bitácora`): **Nuevo**, elige la obra, la fecha, en **Tipo** escoge **Visita** y escribe el asunto (ej. «Medición de canceles») y el responsable. Cada nota de tipo Visita es una visita. En el Resumen se listan abajo en «Visitas anotadas en la Bitácora» y, si ya van más que las planeadas, sale en rojo cuántas de más.',
                    '**4. Ganancia presupuestada** — sale de los factores del **Sobrecosto** (`Ctrl+Shift+S`, ver «Sobrecosto»): indirecto de campo y de oficina, financiamiento, **utilidad** y cargos adicionales. La ganancia es la venta sin IVA menos el costo directo, los indirectos, el financiamiento y los cargos. Si el % de sobrecosto se escribió directo en la barra (sin factores) la ganancia sale como venta − costo directo, con los indirectos adentro, y la ventana lo avisa.',
                    '**4. Ganancia real** — se calcula sola: **venta sin IVA − todo lo gastado hasta hoy** (material + mano de obra + otros gastos reales), con su % de margen. En el renglón «Venta sin IVA» la columna real es lo **facturado** (facturas de Microsip ligadas en Facturas y Easy-Glass).',
                ],
                'notas' => [
                    'Todo va **sin IVA**. La venta es el precio de venta del presupuesto (el «Pre» de la barra de totales).',
                    'Lo real de la obra (salidas, mano de obra, gastos y Bitácora) solo sale si el presupuesto tiene **obra ligada** (ver «Control de obra del presupuesto») y tú tienes permiso de ver Obras. Las compras y notas de Facturas y Easy-Glass cuentan aunque no haya obra.',
                    '«Otros gastos de obra» son los gastos adicionales de la obra (8-Gastos Adicion.) con importe real y las notas a mano de Tipo **Otro gasto**.',
                    'Si sale el aviso «La explosión de insumos no cuadra con el costo directo», corre el **Cálculo** (`F10`) y da **Actualizar**.',
                    'Cualquiera que abra el presupuesto ve el Resumen; escribir las visitas planeadas pide el permiso de editar presupuestos. Requiere la migración 046.',
                ],
            ],
            [
                'id' => 'buscador-menu',
                'titulo' => 'Buscar una opción del menú (F7)',
                'para' => 'Abrir rápido cualquier módulo del sistema sin recorrer el menú.',
                'pasos' => [
                    'Presiona `F7` (funciona también estando dentro de una pestaña) o el botón 🔍 de arriba.',
                    'Escribe parte del nombre (ej. `obra`, `presupuesto`) y da clic en el resultado: se abre en su pestaña.',
                    '`F7` otra vez, `Esc` o un clic en cualquier otra parte lo ocultan.',
                ],
            ],
        ],
    ],
    // ------------------------------------------------------------------ 8
    [
        'capitulo' => '8 · Lo que todavía NO tiene ACRINEO (comparado con Neodata)',
        'temas' => [
            [
                'id' => 'pendientes',
                'titulo' => 'Funciones de Neodata que aún no están',
                'para' => 'Para que nadie las busque: estas partes del manual de Neodata todavía no existen en ACRINEO.',
                'pasos' => [
                    'Mi consumo y licencias (no aplican a ACRINEO).',
                ],
            ],
        ],
    ],
];
