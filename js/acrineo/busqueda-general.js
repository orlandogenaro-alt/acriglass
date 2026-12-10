// ACRINEO · Búsqueda general (F8), como en Neodata PU Nube+: busca un concepto (o un insumo de las matrices) en TODOS
// los presupuestos y dice dónde está. Por renglón: «Abrir» abre el presupuesto y «Matriz» abre la matriz del concepto
// (acrineo-hoja.php?id=…&matriz=…). La matriz de OTRO presupuesto (distinto del que está abierto) se abre como maestro,
// solo consulta (&maestro=1): así nadie cambia sin querer la matriz de otro presupuesto creyendo que es la suya.
// Clic derecho: además «Abrir como maestro» (solo consulta), «Abrir la matriz para modificarla» y «Detalle».
// Se abre con F8 en el Catálogo de presupuestos y en la hoja, o con su botón.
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

    // Presupuesto abierto en esta hoja (0 en el Catálogo de presupuestos)
    function actual() { return AN.hoja && AN.hoja.ctx ? +AN.hoja.ctx.id || 0 : 0; }
    // Liga a la matriz: la del presupuesto abierto se edita; la de cualquier otro, solo consulta
    function urlMatriz(id, concepto) { return 'acrineo-hoja.php?id=' + id + (id !== actual() ? '&maestro=1' : '') + '&matriz=' + concepto; }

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
        if (!items.length) { filas.innerHTML = '<tr class="an-vacio"><td colspan="11">No hay datos que coincidan con el filtro.</td></tr>'; return; }
        var grupo = null, html = '';
        items.forEach(function (f) {
            if (f.presupuesto_id !== grupo) {
                grupo = f.presupuesto_id;
                var n = items.filter(function (x) { return x.presupuesto_id === grupo; }).length;
                html += '<tr class="an-grupo"><td colspan="11"><b>' + esc(f.presupuesto) + '</b> · ' + esc(f.presupuesto_nombre || '') + ' <span class="an-insignia">' + n + '</span></td></tr>';
            }
            var insumo = f.nivel === 'insumo';
            var url = 'acrineo-hoja.php?id=' + f.presupuesto_id;
            html += '<tr class="an-fila" data-ppto="' + f.presupuesto_id + '" data-concepto="' + f.concepto_id + '" data-codigo="' + esc(f.presupuesto) + '">'
                + '<td>' + esc(f.presupuesto) + '</td><td>' + esc(f.propietario || '') + '</td>'
                + '<td title="' + (insumo ? 'Insumo de la matriz de ' + esc(f.en_concepto || '') : 'Concepto del presupuesto') + '">' + (insumo ? 'Insumo' : 'Concepto') + '</td>'
                + '<td>' + esc(f.codigo || '') + '</td><td class="an-desc" title="' + esc(f.descripcion) + '">' + esc(f.descripcion) + (insumo ? ' <small class="an-ayuda">(en ' + esc(f.en_concepto || '') + ')</small>' : '') + '</td>'
                + '<td>' + esc(f.unidad || '') + '</td><td class="num">' + AN.ui.dinero(f.costo) + (f.matriz ? '<span class="an-insignia" title="Costo de su matriz">M</span>' : '') + '</td>'
                + '<td>' + esc(insumo ? (TIPOS[f.tipo] || f.tipo) : f.tipo) + '</td><td>' + esc(f.fecha1 ? AN.ui.fechaCorta(f.fecha1) : '') + '</td><td>' + esc(f.fecha2 ? AN.ui.fechaCorta(f.fecha2) : '') + '</td>'
                + '<td style="white-space:nowrap"><a class="an-btn an-mini" href="' + url + '" title="Abrir el presupuesto">Abrir</a> '
                + '<a class="an-btn an-mini" href="' + urlMatriz(f.presupuesto_id, f.concepto_id) + '" title="' + (f.presupuesto_id !== actual()
                    ? 'Ver la matriz del concepto (solo consulta: es de otro presupuesto)' : 'Abrir la matriz del concepto') + '">Matriz</a></td></tr>';
        });
        filas.innerHTML = html;
    }

    // ---------- Clic derecho ----------
    // Menú propio dentro de la ventana (un menú fuera del <dialog> modal quedaría debajo de él)
    var menu = document.createElement('div');
    menu.className = 'an-bg-menu';
    menu.setAttribute('role', 'menu');
    menu.hidden = true;
    dlg.appendChild(menu);
    var acciones = [];
    function cerrarMenu() { menu.hidden = true; }
    filas.addEventListener('contextmenu', function (e) {
        var tr = e.target.closest('tr[data-ppto]');
        if (!tr) return;
        e.preventDefault();
        var id = +tr.dataset.ppto, url = 'acrineo-hoja.php?id=' + id, codigo = tr.dataset.codigo;
        acciones = [
            { t: 'Abrir ' + codigo, f: function () { location.href = url; } },
            { t: 'Abrir como maestro (solo consulta)', f: function () { location.href = url + '&maestro=1'; } },
            { t: id !== actual() ? 'Ver la matriz del concepto (solo consulta)' : 'Abrir la matriz del concepto', f: function () { location.href = urlMatriz(id, tr.dataset.concepto); } },
            { t: 'Abrir la matriz para modificarla (en ' + codigo + ')', f: function () { location.href = url + '&matriz=' + tr.dataset.concepto; }, no: id === actual() },
            { t: 'Abrir en otra pestaña del navegador', f: function () { window.open(url, '_blank', 'noopener'); } },
            null,
            { t: 'Detalle del presupuesto', f: function () { if (AN.detalle) AN.detalle.abrir(id); }, no: !AN.detalle }
        ];
        menu.innerHTML = acciones.map(function (a, i) {
            return a ? '<button type="button" role="menuitem" data-i="' + i + '"' + (a.no ? ' disabled' : '') + '>' + esc(a.t) + '</button>' : '<hr>';
        }).join('');
        menu.hidden = false;
        menu.style.left = Math.max(8, Math.min(e.clientX, window.innerWidth - menu.offsetWidth - 8)) + 'px';
        menu.style.top = Math.max(8, Math.min(e.clientY, window.innerHeight - menu.offsetHeight - 8)) + 'px';
        menu.querySelector('button').focus();
    });
    menu.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-i]');
        if (!b) return;
        cerrarMenu();
        acciones[+b.dataset.i].f();
    });
    menu.addEventListener('keydown', function (e) {
        var bs = Array.prototype.slice.call(menu.querySelectorAll('button:not([disabled])')), i = bs.indexOf(document.activeElement);
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); cerrarMenu(); }
        else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); bs[(i + (e.key === 'ArrowDown' ? 1 : bs.length - 1)) % bs.length].focus(); }
    });
    dlg.addEventListener('click', function (e) { if (!menu.contains(e.target)) cerrarMenu(); });
    dlg.addEventListener('close', cerrarMenu);
    dlg.addEventListener('cancel', function (e) { if (!menu.hidden) { e.preventDefault(); cerrarMenu(); } });

    $('anBgForm').addEventListener('submit', function (e) { e.preventDefault(); buscar(); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'F8' && !e.ctrlKey && !e.altKey && !e.metaKey && !document.querySelector('dialog[open]:not(#anBusquedaGeneral)')) { e.preventDefault(); abrir(); }
    });
    var btn = $('anBusquedaGeneralBoton');
    if (btn) btn.addEventListener('click', abrir);

    AN.busquedaGeneral = { abrir: abrir };
})(window.AcriNeo = window.AcriNeo || {});
