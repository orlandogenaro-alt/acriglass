// ACRINEO · Búsqueda general (F8), como en Neodata PU Nube+: busca un concepto (o un insumo de las matrices) en TODOS
// los presupuestos y dice dónde está. Por renglón: «Abrir» abre el presupuesto y «Matriz» abre la matriz del concepto
// (acrineo-hoja.php?id=…&matriz=…). Se abre con F8 en el Catálogo de presupuestos y en la hoja, o con su botón.
(function (AN) {
    'use strict';

    var $ = function (id) { return document.getElementById(id); };
    var dlg = $('anBusquedaGeneral');
    if (!dlg) return;
    var esc = AN.ui.esc, filas = $('anBgFilas'), estado = $('anBgEstado');
    var TIPOS = { MAT: 'Material', MO: 'Mano de obra', EQ: 'Equipo', HER: 'Herramienta', BAS: 'Básico', OTR: 'Otro' };
    var ctrl = null;
    AN.ui.cerrables(dlg);

    function abrir() {
        if (!dlg.open) dlg.showModal();
        $('anBgQ').focus();
        $('anBgQ').select();
    }

    function aviso(texto, tipo) { estado.textContent = texto || ''; estado.className = 'an-estado' + (tipo ? ' ' + tipo : ''); }

    async function buscar() {
        var q = $('anBgQ').value.trim();
        if (q.length < 2) { aviso('Escribe al menos 2 letras.', 'error'); return; }
        if (ctrl) ctrl.abort();
        ctrl = new AbortController();
        aviso('Buscando…', 'info');
        try {
            var r = await AN.api.get(AN.api.url(AN.api.PRESUPUESTOS, { recurso: 'busqueda', q: q, modo: $('anBgModo').value, insumos: $('anBgInsumos').checked ? 1 : 0 }), { signal: ctrl.signal });
            pintar(r.items || []);
            var n = (r.items || []).length;
            aviso(n ? n + ' resultado' + (n === 1 ? '' : 's') + (r.mas ? ' (se muestran los primeros ' + r.limite + '; escribe algo más específico)' : '') : 'No hay datos que coincidan con el filtro.', n ? 'ok' : 'error');
        } catch (e) {
            if (e.name === 'AbortError') return;
            aviso(e.message, 'error');
        }
    }

    function pintar(items) {
        if (!items.length) { filas.innerHTML = '<tr class="an-vacio"><td colspan="10">No hay datos que coincidan con el filtro.</td></tr>'; return; }
        var grupo = null, html = '';
        items.forEach(function (f) {
            if (f.presupuesto_id !== grupo) {
                grupo = f.presupuesto_id;
                var n = items.filter(function (x) { return x.presupuesto_id === grupo; }).length;
                html += '<tr class="an-grupo"><td colspan="10"><b>' + esc(f.presupuesto) + '</b> · ' + esc(f.presupuesto_nombre || '') + ' <span class="an-insignia">' + n + '</span></td></tr>';
            }
            var insumo = f.nivel === 'insumo';
            var url = 'acrineo-hoja.php?id=' + f.presupuesto_id;
            html += '<tr class="an-fila">'
                + '<td>' + esc(f.presupuesto) + '</td><td>' + esc(f.propietario || '') + '</td>'
                + '<td title="' + (insumo ? 'Insumo de la matriz de ' + esc(f.en_concepto || '') : 'Concepto del presupuesto') + '">' + (insumo ? 'Insumo' : 'Concepto') + '</td>'
                + '<td>' + esc(f.codigo || '') + '</td><td class="an-desc" title="' + esc(f.descripcion) + '">' + esc(f.descripcion) + (insumo ? ' <small class="an-ayuda">(en ' + esc(f.en_concepto || '') + ')</small>' : '') + '</td>'
                + '<td>' + esc(f.unidad || '') + '</td><td class="num">' + AN.ui.dinero(f.costo) + (f.matriz ? '<span class="an-insignia" title="Costo de su matriz">M</span>' : '') + '</td>'
                + '<td>' + esc(insumo ? (TIPOS[f.tipo] || f.tipo) : f.tipo) + '</td><td>' + esc(f.fecha ? AN.ui.fechaCorta(f.fecha) : '') + '</td>'
                + '<td style="white-space:nowrap"><a class="an-btn an-mini" href="' + url + '" title="Abrir el presupuesto">Abrir</a> '
                + '<a class="an-btn an-mini" href="' + url + '&matriz=' + f.concepto_id + '" title="Abrir la matriz del concepto">Matriz</a></td></tr>';
        });
        filas.innerHTML = html;
    }

    $('anBgForm').addEventListener('submit', function (e) { e.preventDefault(); buscar(); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'F8' && !e.ctrlKey && !e.altKey && !e.metaKey && !document.querySelector('dialog[open]:not(#anBusquedaGeneral)')) { e.preventDefault(); abrir(); }
    });
    var btn = $('anBusquedaGeneralBoton');
    if (btn) btn.addEventListener('click', abrir);

    AN.busquedaGeneral = { abrir: abrir };
})(window.AcriNeo = window.AcriNeo || {});
