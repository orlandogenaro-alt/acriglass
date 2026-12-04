// ACRINEO · Idioma inglés (Configuración › Idioma, Shift+H). Se guarda por usuario en este navegador
// (localStorage «acrineo.idioma»). Traduce en el navegador, con un diccionario, los textos FIJOS de la interfaz: botones,
// menús, encabezados, pestañas, títulos y placeholders, también los que se pintan después (MutationObserver).
// NO traduce los datos (descripciones de conceptos e insumos, nombres, notas), los reportes impresos ni la mayoría de los
// mensajes de error que vienen del servidor: esos siguen en español. Un texto que no está en el diccionario queda igual.
(function (AN) {
    'use strict';

    var CLAVE = 'acrineo.idioma';
    var idioma = 'es';
    try { idioma = localStorage.getItem(CLAVE) || 'es'; } catch (e) { /* sin memoria */ }
    AN.idioma = { actual: idioma, clave: CLAVE };
    if (idioma !== 'en') return;

    var D = {
        // Generales
        'Aceptar': 'OK', 'Cancelar': 'Cancel', 'Cerrar': 'Close', 'CERRAR': 'CLOSE', 'Aplicar': 'Apply', 'Guardar': 'Save', 'Agregar': 'Add', '+ Agregar': '+ Add',
        'Editar': 'Edit', 'Eliminar': 'Delete', 'Quitar': 'Remove', 'Abrir': 'Open', 'Buscar': 'Search', 'Buscar…': 'Search…', 'Filtrar': 'Filter', 'Limpiar': 'Clear',
        'Confirmar': 'Confirm', 'Regresar': 'Back', 'Anterior': 'Previous', 'Siguiente': 'Next', 'Refrescar': 'Refresh', 'Actualizar': 'Update', 'Seleccionar': 'Select',
        'Copiar': 'Copy', 'Pegar': 'Paste', 'Duplicar': 'Duplicate', 'Imprimir': 'Print', 'Imprimir ▾': 'Print ▾', 'Imprimir / PDF': 'Print / PDF', 'Exportar a Excel': 'Export to Excel',
        'Vista previa': 'Preview', 'Ver más': 'Show more', 'Ver tabla': 'Show table', 'Ver historial': 'View history', 'Cargando…': 'Loading…', 'Guardando…': 'Saving…',
        'Guardado.': 'Saved.', 'Todos': 'All', 'Ninguno': 'None', 'Sí': 'Yes', 'No': 'No', 'Nuevo': 'New', 'Nueva': 'New', 'Total': 'Total', 'Subtotal': 'Subtotal',
        'Acción': 'Action', 'Acciones': 'Actions', 'Acciones ▾': 'Actions ▾', 'Configurar ▾': 'Configure ▾', 'Columnas': 'Columns', 'Config. grid': 'Grid settings',
        'Marcar todos': 'Select all', 'Marcar': 'Select', 'Deshacer': 'Undo', 'Rehacer': 'Redo', 'Ajustar': 'Adjust', 'Considerar': 'Include', 'Respaldar': 'Back up', 'Respaldos': 'Backups',
        'Sistema de presupuestos y control de costos': 'Budgeting and cost control system', '← Volver al catálogo de presupuestos': '← Back to the budget catalog',
        'Ningún archivo elegido': 'No file chosen', 'Archivo': 'File', 'Contenido:': 'Content:', 'Lectura': 'Read', 'Escritura': 'Write', 'Usuario': 'User', 'Nombre': 'Name',
        'Fecha': 'Date', 'Estado': 'Status', 'Estatus': 'Status', 'Estatus: todos': 'Status: all', 'Ciudad: todas': 'City: all', 'Quitar filtros': 'Clear filters',
        'Que contenga': 'Contains', 'Que comience con': 'Starts with', 'Diferencia': 'Difference', 'Origen': 'Source', 'Campo': 'Field', 'Valor anterior': 'Old value', 'Valor nuevo': 'New value',
        'Tamaño': 'Size', 'Tema': 'Theme', 'Claro': 'Light', 'Oscuro': 'Dark', 'Automático (el del sistema)': 'Automatic (system)', 'Idioma': 'Language',
        // Catálogo de presupuestos y detalle
        'Presupuestos': 'Budgets', 'Presupuesto': 'Budget', 'Catálogo de presupuestos': 'Budget catalog', 'Detalle': 'Details', 'Detalle del presupuesto': 'Budget details',
        'Detalle del presupuesto:': 'Budget details:', 'Detalle del presupuesto (F12)': 'Budget details (F12)', 'Detalle del presupuesto seleccionado': 'Details of the selected budget',
        'Historial del presupuesto': 'Budget history', 'Bitácora de cambios': 'Change log', 'Compartir': 'Share', 'Compartir…': 'Share…', 'Compartir presupuesto': 'Share budget',
        'Compartido con': 'Shared with', 'Compartido como': 'Shared as', 'Copiar enlace': 'Copy link', 'Enlace directo al presupuesto': 'Direct link to the budget', 'Agregar usuario…': 'Add user…',
        'Eliminar seleccionados': 'Delete selected', 'Eliminar los seleccionados': 'Delete the selected ones', 'Propietario': 'Owner', 'Cliente': 'Customer', 'Dirección': 'Address',
        'Contacto': 'Contact', 'Responsable': 'Person in charge', 'Responsables': 'People in charge', 'Folio': 'Folio', 'Vigencia': 'Validity', 'Fecha de vigencia': 'Validity date',
        'Obra': 'Job', 'Control de obra': 'Job control', 'Crear obra desde este presupuesto': 'Create job from this budget', 'Ligar a una obra existente': 'Link to an existing job',
        'Quitar liga': 'Unlink', 'Avance': 'Progress', 'Inicio · Término': 'Start · End', 'Abrir en otra pestaña del navegador': 'Open in another browser tab',
        'Anclar arriba del catálogo': 'Pin to the top of the catalog', 'Desanclar (quitar de arriba)': 'Unpin', 'Importar de Neodata': 'Import from Neodata',
        'Importar mis presupuestos de Neodata': 'Import my Neodata budgets', 'Documentos por presupuesto:': 'Documents per budget:', 'Archivos del presupuesto': 'Budget files',
        'Subir archivos': 'Upload files', 'Facturas y Easy-Glass': 'Invoices and Easy-Glass', 'Facturas y Easy-Glass del presupuesto': 'Budget invoices and Easy-Glass',
        'Ligados a este presupuesto': 'Linked to this budget', 'Ligar una factura o folio': 'Link an invoice or folio', 'Agregar nota o gasto a mano': 'Add a manual note or expense',
        'No. de nota': 'Note no.', 'Proveedor': 'Supplier', 'Proveedor / quién cobra': 'Supplier / payee', 'Foto o PDF de la nota': 'Photo or PDF of the note',
        'Resumen': 'Summary', 'Resumen del presupuesto': 'Budget summary', 'Presupuestado': 'Budgeted', 'Real (gastado)': 'Actual (spent)', 'Ganancia': 'Profit',
        'Visitas a la obra': 'Job site visits', 'planeadas': 'planned', 'Visitas anotadas en la Bitácora': 'Visits logged in the job log',
        // Hoja
        'Hoja del presupuesto': 'Budget sheet', 'Partida': 'Item group', 'Partidas:': 'Item groups:', 'Partida auxiliar': 'Auxiliary group', 'Agregar partidas': 'Add item groups',
        'Descripción de la partida': 'Item group description', 'Detalle de la partida': 'Item group details', 'Selecciona una partida': 'Select an item group',
        'Concepto': 'Line item', 'Conceptos del presupuesto': 'Budget line items', 'Conceptos P.U.': 'Unit price items', 'Renglón': 'Row', 'Código': 'Code', 'Código:': 'Code:',
        'Descripción': 'Description', 'Descripción completa': 'Full description', 'Unidad': 'Unit', 'Cantidad': 'Quantity', 'Costo': 'Cost', 'Precio': 'Price', 'Importe': 'Amount',
        'Tipo': 'Type', 'Tipos': 'Types', 'Pendiente de analizar': 'Pending analysis', 'Participa': 'In use', 'Acumulado %': 'Cumulative %', 'Precio unitario': 'Unit price',
        'Costo directo': 'Direct cost', 'Precio de venta': 'Sale price', 'precio de venta': 'sale price', 'Cantidad a copiar': 'Quantity to copy', 'Cant. en el presupuesto': 'Qty in budget',
        'Matriz': 'Analysis', 'Matriz de precio unitario': 'Unit price analysis', 'Guardar la matriz': 'Save the analysis', 'Copiar renglones': 'Copy rows', 'Pegar renglones': 'Paste rows',
        'Copiar a la matriz': 'Copy to the analysis', 'Enviar a matriz activa': 'Send to active analysis', 'Ocultar texto': 'Hide text', 'Mostrar texto': 'Show text',
        'Desacoplar exp. ins.': 'Undock resource list', 'Acoplar exp. ins.': 'Dock resource list', 'Agregar registro': 'Add record', 'Agregar un renglón': 'Add a row',
        'Observación (pendiente de analizar)': 'Note (pending analysis)', 'Maestro · solo lectura': 'Master · read only', 'Maestro (otro presupuesto)…': 'Master (another budget)…',
        'Elegir otro maestro…': 'Choose another master…', 'Insumos de matrices': 'Analysis resources', 'Insumo / concepto': 'Resource / line item',
        // Opciones del presupuesto
        'Opciones del Presupuesto': 'Budget options', 'Opciones del presupuesto': 'Budget options', 'Catálogos': 'Catalogs', 'Consultas': 'Queries', 'Procesos': 'Processes',
        'Reporte': 'Report', 'Reportes': 'Reports', 'Otros': 'Other', 'Cálculo': 'Calculation', 'Cálculo (F10)': 'Calculation (F10)', 'Presupuesto completo': 'Full budget',
        'Presupuesto completo (F4)': 'Full budget (F4)', 'Búsqueda general': 'Global search', 'Búsqueda general (F8)': 'Global search (F8)', 'Opciones generales': 'General options',
        'Opciones generales (F11)': 'General options (F11)', 'Configuración': 'Settings', 'Configuración (Shift + H)': 'Settings (Shift + H)', 'Teclas rápidas': 'Keyboard shortcuts',
        'Teclas rápidas (F1)': 'Keyboard shortcuts (F1)', 'Catálogo general': 'General catalog', 'Catálogo general (F9)': 'General catalog (F9)', 'Catálogo general de insumos': 'General resource catalog',
        'Catálogo de insumos': 'Resource catalog', 'Materiales': 'Materials', 'Material': 'Material', 'Mano de obra': 'Labor', 'Maquinaria': 'Machinery', 'Básicos': 'Composites',
        'Herramienta': 'Tools', 'Equipo y maquinaria': 'Equipment and machinery', 'Tipos de insumos': 'Resource types', 'Tipo de insumo': 'Resource type',
        'Sobrecosto': 'Markup', 'Sobrecosto (Ctrl + Shift + S)': 'Markup (Ctrl + Shift + S)', 'Imprimir reportes': 'Print reports', 'Imprimir reportes (Ctrl + P)': 'Print reports (Ctrl + P)',
        'Actualizar costos': 'Update costs', 'Actualizar costos y matrices': 'Update costs and analyses', 'Actualizar costos y matrices (Ctrl + Shift + U)': 'Update costs and analyses (Ctrl + Shift + U)',
        'Depurar': 'Clean up', 'Depurar presupuesto': 'Clean up budget', 'Renumerar': 'Renumber', 'Pegado especial': 'Paste special', 'Pegado especial (Excel)': 'Paste special (Excel)',
        'Recibir archivo': 'Receive file', 'Recibir archivo de intercambio': 'Receive exchange file', 'Unir archivo intercambio': 'Merge exchange files', 'Unir archivos': 'Merge files',
        'FASAR (Ctrl + Shift + F)': 'FASAR (Ctrl + Shift + F)', 'Salario base': 'Base wage', 'Salario real': 'Real wage', 'Salario integrado': 'Integrated wage',
        'Factor de salario integrado': 'Integrated wage factor', 'Tipo FASAR': 'FASAR type', 'Jornada normal': 'Normal shift', 'Jornada con horas extras': 'Shift with overtime',
        'Costo horario': 'Hourly cost', 'Ajustar al total': 'Adjust to total', 'Ajustar precio unitario': 'Adjust unit price', 'Explosión de insumos': 'Resource breakdown',
        'Explosión del presupuesto': 'Budget breakdown', 'Familia': 'Family', 'Asignar familia…': 'Assign family…', 'Asignar proveedor…': 'Assign supplier…',
        'Quitar familia': 'Remove family', 'Quitar proveedor': 'Remove supplier', 'Cambiar propiedades tipo': 'Change type properties', 'Solo los marcados': 'Selected only',
        'Solo explosión': 'Breakdown only', 'Gráfica de la explosión de insumos': 'Resource breakdown chart', 'Espera': 'Standby', 'Reserva': 'Reserve', 'Elemento': 'Element',
        'Parámetros': 'Parameters', 'Factores': 'Factors', 'Monedas:': 'Currencies:',
        // Teclas rápidas
        'En cualquier parte de ACRINEO': 'Anywhere in ACRINEO', 'Esta ventana de teclas rápidas': 'This keyboard shortcuts window', 'Búsqueda general en todos los presupuestos': 'Global search across all budgets',
        'Configuración (tema, idioma, acoplador de insumos)': 'Settings (theme, language, resource dock)', 'Buscador del menú del sistema': 'System menu search',
        'Copiar los renglones seleccionados (para Excel)': 'Copy the selected rows (for Excel)', 'Deshacer / rehacer': 'Undo / redo', 'Copiar / pegar renglones entre matrices': 'Copy / paste rows between analyses',
        'Cerrar la ventana abierta': 'Close the open window', 'Materiales del presupuesto': 'Budget materials', 'Mano de obra del presupuesto': 'Budget labor',
        'Maquinaria del presupuesto': 'Budget machinery', 'Catálogo general del presupuesto': 'Budget general catalog'
    };
    // Frases con una parte variable
    var PATRONES = [
        [/^Abrir (.+)$/, 'Open $1'], [/^Eliminar (\d+) seleccionados$/, 'Delete $1 selected'], [/^(\d+) resultados?$/, '$1 result(s)'],
        [/^(\d+) registros?$/, '$1 record(s)'], [/^Matriz · (.+)$/, 'Analysis · $1'], [/^Maestro: (.+)$/, 'Master: $1'], [/^Copiar marcados \((\d+)\)$/, 'Copy selected ($1)'],
        [/^Pegar renglones \((\d+)\)$/, 'Paste rows ($1)'], [/^Copiar a la matriz \((\d+)\)$/, 'Copy to the analysis ($1)']
    ];

    function traducir(t) {
        if (!t) return null;
        var k = t.replace(/\s+/g, ' ').trim();
        if (!k || k.length > 160) return null;
        var v = D[k];
        if (v === undefined) {
            for (var i = 0; i < PATRONES.length; i++) if (PATRONES[i][0].test(k)) { v = k.replace(PATRONES[i][0], PATRONES[i][1]); break; }
        }
        if (v === undefined || v === k) return null;
        // Conserva los espacios de alrededor
        return t.match(/^\s*/)[0] + v + t.match(/\s*$/)[0];
    }
    var ATRIBUTOS = ['placeholder', 'title', 'aria-label'];
    var SALTAR = { SCRIPT: 1, STYLE: 1, TEXTAREA: 1, CODE: 1, PRE: 1 };
    function nodo(n) {
        if (n.nodeType === 3) {
            var p = n.parentNode;
            if (!p || SALTAR[p.nodeName] || p.isContentEditable || (p.closest && p.closest('[data-sin-traducir], .an-desc, .an-print'))) return;
            var t = traducir(n.nodeValue);
            if (t !== null) n.nodeValue = t;
            return;
        }
        if (n.nodeType !== 1 || SALTAR[n.nodeName]) return;
        ATRIBUTOS.forEach(function (a) {
            var v = n.getAttribute(a);
            if (v) { var t = traducir(v); if (t !== null) n.setAttribute(a, t); }
        });
        if (n.nodeName === 'INPUT' && (n.type === 'button' || n.type === 'submit') && n.value) { var tv = traducir(n.value); if (tv !== null) n.value = tv; }
        for (var c = n.firstChild; c; c = c.nextSibling) nodo(c);
    }

    function iniciar() {
        document.documentElement.lang = 'en';
        nodo(document.body);
        new MutationObserver(function (lista) {
            lista.forEach(function (m) {
                if (m.type === 'attributes') { var v = m.target.getAttribute(m.attributeName), t = traducir(v); if (t !== null) m.target.setAttribute(m.attributeName, t); }
                else if (m.type === 'characterData') nodo(m.target);
                else m.addedNodes.forEach(nodo);
            });
        }).observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATRIBUTOS });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar); else iniciar();
})(window.AcriNeo = window.AcriNeo || {});
