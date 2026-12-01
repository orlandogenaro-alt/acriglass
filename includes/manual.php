<?php
// Manual de usuario (Ayuda › Manual de usuario, manual.php). Cada tema es un paso a paso.
// Para agregar un tema: un arreglo más en su capítulo. **texto** sale en negritas y `tecla` como tecla.
//   id      ancla del tema (manual.php#id)
//   titulo  lo que se busca hacer
//   para    para qué sirve / cuándo usarlo
//   pasos   lista de pasos
//   notas   cuidados y aclaraciones (opcional)
return [
    [
        'capitulo' => 'ACRINEO · Hoja del presupuesto',
        'temas' => [
            [
                'id' => 'quitar-iva',
                'titulo' => 'Quitar el IVA que venía incluido en los precios',
                'para' => 'Cuando un presupuesto se capturó o se copió de un PDF con precios que YA traían el IVA. Así el precio queda sin IVA y el reporte suma el IVA una sola vez, en su renglón «IVA» abajo del subtotal.',
                'pasos' => [
                    'Abre el presupuesto desde el **Catálogo de presupuestos** (doble clic).',
                    'Revisa que no haya conceptos en edición (lápiz): guarda o cancela antes.',
                    'En el árbol de partidas (izquierda) abre el menú **⋮** o da **clic derecho** sobre una partida.',
                    'Elige **Quitar IVA incluido en los costos**.',
                    'Lee el aviso: muestra el **total actual** y cómo **queda** (subtotal sin IVA + IVA). Si es correcto, da clic en **Quitar IVA**.',
                    'Al terminar sale cuántos conceptos se corrigieron. Los totales del presupuesto se actualizan solos.',
                    'Imprime con **Imprimir ▾** (o `Ctrl+P`) para ver el reporte: Subtotal, IVA y Total.',
                ],
                'notas' => [
                    'Se divide entre 1 + % IVA (el de **Detalle › Datos de cálculo**; 16 % si no se capturó). Ejemplo: $116.00 queda en $100.00 y el reporte suma $16.00 de IVA.',
                    'Es para TODO el presupuesto: un concepto tiene un solo costo aunque esté en varias partidas.',
                    'Los conceptos con **matriz** (análisis con insumos) no se tocan, porque su costo sale de sus insumos; al terminar se dice cuáles son.',
                    '**No lo apliques dos veces**: quitaría el IVA otra vez. Queda anotado en **Configurar ▾ › Bitácora de cambios** para revisar si ya se hizo.',
                    'El total con IVA puede variar unos centavos porque cada precio unitario se redondea a 2 decimales.',
                ],
            ],
            [
                'id' => 'aplicar-expresion',
                'titulo' => 'Cambiar de golpe las cantidades (Aplicar expresión)',
                'para' => 'Multiplicar, dividir, sumar, restar o igualar las cantidades de muchos conceptos a la vez (por ejemplo, duplicar una partida para dos niveles).',
                'pasos' => [
                    'En el árbol de partidas, selecciona la partida (o ninguna, para todo el presupuesto).',
                    'Menú **⋮** o clic derecho › **Aplicar expresión**.',
                    'Elige **De la partida seleccionada y sus subpartidas** o **De todo el presupuesto**.',
                    'Elige la operación (× ÷ + − =) y escribe el valor. Abajo se ve un ejemplo del resultado.',
                    'Da clic en **Aceptar** y confirma.',
                ],
                'notas' => ['Solo cambia cantidades; los costos y precios unitarios no cambian.'],
            ],
            [
                'id' => 'indirecto-especial',
                'titulo' => 'Ponerle a un concepto su propio % de sobrecosto (indirecto especial)',
                'para' => 'Cuando un concepto debe llevar un % distinto al general del presupuesto, sin fijar el precio a mano.',
                'pasos' => [
                    'Selecciona la partida y entra a editar los conceptos con el **lápiz**.',
                    'En la columna **% Ind. esp.** escribe el % de ese concepto (vacía = usa el general).',
                    'Guarda con el botón de **disco**.',
                ],
                'notas' => ['El Análisis de precios unitarios lo imprime como «Sobrecosto (indirecto especial)».'],
            ],
            [
                'id' => 'bajo-costo',
                'titulo' => 'Aviso rojo «Bajo costo»',
                'para' => 'Avisa que un concepto con precio fijo (P.A.) se está vendiendo por debajo de su costo directo.',
                'pasos' => [
                    'Si ves un precio en rojo con la insignia **Bajo costo**, abre la matriz o el concepto.',
                    'Corrige el precio fijo, o quítalo para que el precio salga del costo + % de sobrecosto.',
                ],
            ],
            [
                'id' => 'maestro',
                'titulo' => 'Copiar conceptos de otro presupuesto (Maestro)',
                'para' => 'Reusar conceptos ya analizados de otro presupuesto, con toda su matriz.',
                'pasos' => [
                    'En el panel de abajo de la hoja, **Ver › Maestro (otro presupuesto)…** y elige el presupuesto.',
                    'Marca los conceptos y escribe la cantidad a copiar.',
                    'Selecciona la partida destino y da clic en **➤**.',
                ],
                'notas' => ['Si el código ya existe en tu presupuesto, no se cambia su matriz: solo se suma la cantidad.'],
            ],
            [
                'id' => 'imprimir',
                'titulo' => 'Imprimir reportes',
                'para' => 'Sacar el Presupuesto, el Análisis de precios unitarios o la Explosión de insumos en PDF.',
                'pasos' => [
                    'Dentro del presupuesto, **Imprimir ▾** o `Ctrl+P` / `Ctrl+Shift+P`.',
                    'Elige el reporte y, si aplica, los conceptos marcados.',
                    'Se abre la vista para imprimir o guardar como PDF.',
                ],
            ],
            [
                'id' => 'bitacora',
                'titulo' => 'Ver quién cambió qué (Bitácora de cambios)',
                'para' => 'Revisar los cambios hechos al presupuesto, con usuario, fecha y hora.',
                'pasos' => ['Dentro del presupuesto, **Configurar ▾ › Bitácora de cambios**.'],
            ],
        ],
    ],
    [
        'capitulo' => 'ACRINEO · Catálogo de presupuestos',
        'temas' => [
            [
                'id' => 'compartir',
                'titulo' => 'Compartir un presupuesto con permisos',
                'para' => 'Que otros usuarios lo vean (Lectura) o lo editen (Escritura), con fecha de vigencia.',
                'pasos' => [
                    'En el catálogo, botón **Compartir** del presupuesto.',
                    '**Agregar usuario…**, elige el nivel (Lectura o Escritura) y la vigencia.',
                    'Para cambiar varios a la vez, márcalos y usa **Asignar a marcados**.',
                ],
                'notas' => ['Sin usuarios en la lista, el presupuesto sigue abierto como siempre. Solo el propietario o un administrador cambia la lista.'],
            ],
            [
                'id' => 'anclar',
                'titulo' => 'Anclar presupuestos arriba de la lista',
                'para' => 'Tener a la mano los presupuestos en los que trabajas.',
                'pasos' => ['Da clic en la **chincheta** del renglón. Para desanclar, el mismo botón.'],
                'notas' => ['Cada usuario ancla hasta 3.'],
            ],
            [
                'id' => 'busqueda-general',
                'titulo' => 'Buscar en todos los presupuestos (Búsqueda general)',
                'para' => 'Encontrar un concepto o insumo en cualquier presupuesto.',
                'pasos' => [
                    'Botón **Búsqueda general** o `F8`.',
                    'Escribe el texto; marca **Insumos de matrices** para buscar también ahí.',
                    '**Abrir** abre el presupuesto; **Matriz** abre directo la matriz del concepto.',
                ],
            ],
            [
                'id' => 'unir',
                'titulo' => 'Unir varios archivos de Neodata en un presupuesto',
                'pasos' => [
                    '**Recibir archivo de intercambio** (o Opciones del presupuesto › Unir archivo intercambio).',
                    'Agrega de 2 a 6 archivos (.zip o .neodata.json).',
                    'Da clic en **Unir archivos**: se crea un presupuesto nuevo con una partida por archivo.',
                ],
            ],
        ],
    ],
    [
        'capitulo' => 'ACRINEO · Opciones',
        'temas' => [
            [
                'id' => 'opciones-generales',
                'titulo' => 'Opciones generales (F11)',
                'para' => 'Valores por omisión de toda la organización: tipo de conceptos e insumos, unidades del costo horario, logotipo y dígitos del código consecutivo.',
                'pasos' => [
                    'Botón **Opciones generales** del catálogo o `F11`.',
                    'Cambia lo necesario en sus pestañas y da clic en **Aceptar**.',
                ],
                'notas' => ['Cambiarlas pide el permiso «Configuración de ACRINEO».'],
            ],
            [
                'id' => 'configuracion',
                'titulo' => 'Mi configuración (Shift+H)',
                'para' => 'Tema claro u oscuro y si la explosión de insumos se muestra al abrir un presupuesto. Es de cada usuario.',
                'pasos' => [
                    'Botón **Configuración** del catálogo, o `Shift+H` fuera de un campo de captura.',
                    'Elige el tema y la opción del acoplador; da clic en **Aceptar**.',
                ],
            ],
        ],
    ],
];
