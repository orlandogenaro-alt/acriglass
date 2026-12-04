// ACRINEO · Pestaña «Presupuesto completo» (F4), como en Neodata: todos los conceptos del presupuesto en orden, sin el
// árbol de partidas, con su % de participación y el acumulado. La cantidad y el costo se cambian aquí mismo (Enter o al
// salir del campo; el costo de un concepto con matriz sale de ella). La marca (M) es la misma del catálogo de abajo y
// sirve para el Cálculo «Sólo conceptos marcados». Doble clic abre la matriz del concepto.
(function (AN) {
    'use strict';

    var H = AN.hoja;
    if (!H || !document.getElementById('anCompleto')) return;
    var $ = function (id) { return document.getElementById(id); };
    var esc = AN.ui.esc;
    var tbody = $('anCompletoFilas');
    var panel = $('anCompleto');
    var st = { filas: [], vista: [], abierta: false, cargando: 0, ultimaCopia: '' };
    var COLS = 20;

    function cantidad(n) { return (Number(n) || 0).toLocaleString('es-MX', { minimumFractionDigits: H.ctx.dec_cantidades, maximumFractionDigits: H.ctx.dec_cantidades }); }
    function estado(t, tipo) { var e = $('anCompletoEstado'); e.textContent = t || ''; e.className = 'an-ayuda an-estado' + (tipo ? ' ' + tipo : ''); }

    // ---------- Pestaña ----------
    function ver(si) {
        panel.hidden = !si;
        $('anTabCompleto').setAttribute('aria-selected', String(si));
        if (si) {
            $('anHoja').hidden = true;
            $('anMatriz').hidden = true;
            $('anTabPresupuesto').setAttribute('aria-selected', 'false');
            $('anTabMatriz').setAttribute('aria-selected', 'false');
        }
    }
    function abrir() {
        st.abierta = true;
        $('anTabCompletoCont').hidden = false;
        ver(true);
        cargar();
    }
    function cerrar() {
        st.abierta = false;
        $('anTabCompletoCont').hidden = true;
        ver(false);
        $('anTabPresupuesto').click();
    }
    // Si se muestra la hoja o la matriz (sus pestañas, doble clic…), esta pestaña se oculta
    var obs = new MutationObserver(function () { if (!panel.hidden && (!$('anHoja').hidden || !$('anMatriz').hidden)) ver(false); });
    obs.observe($('anHoja'), { attributes: true, attributeFilter: ['hidden'] });
    obs.observe($('anMatriz'), { attributes: true, attributeFilter: ['hidden'] });

    // ---------- Datos ----------
    async function cargar() {
        var n = ++st.cargando;
        if (!st.filas.length) tbody.innerHTML = '<tr class="an-vacio"><td colspan="' + COLS + '">Cargando…</td></tr>';
        try {
            var r = await AN.api.get(H.url({ recurso: 'completo' }));
            if (n !== st.cargando) return;
            st.filas = r.renglones;
            pintar();
        } catch (e) { tbody.innerHTML = '<tr class="an-vacio"><td colspan="' + COLS + '">' + esc(e.message) + '</td></tr>'; }
    }

    // «Acumular códigos»: un renglón por código de concepto, con la cantidad y el importe de todas sus partidas
    function acumuladas() {
        var por = {}, lista = [];
        st.filas.forEach(function (r) {
            var k = String(r.codigo || '').trim().toUpperCase() || ('#' + r.concepto_id);
            var a = por[k];
            if (!a) {
                a = por[k] = Object.assign({}, r, { cantidad: 0, importe: 0, partidas: [], acumulado: true });
                lista.push(a);
            }
            a.cantidad += Number(r.cantidad) || 0;
            a.importe += Number(r.importe) || 0;
            if (a.partidas.indexOf(r.partida_codigo) < 0) a.partidas.push(r.partida_codigo);
        });
        lista.forEach(function (a) {
            a.cantidad = H.redondear(a.cantidad, H.ctx.dec_cantidades);
            a.importe = H.redondear(a.importe, H.ctx.dec_costos);
            a.partida_codigo = a.partidas.length === 1 ? a.partidas[0] : a.partidas.length + ' partidas';
            a.partida_descripcion = a.partidas.join(', ');
            a.partida_wbs = a.partidas.length === 1 ? a.partida_wbs : '';
            a.renglon = a.partidas.length === 1 ? a.renglon : '';
        });
        return lista;
    }

    function pintar() {
        var q = $('anCompletoQ').value.trim(), modo = AN.ui.modo($('anCompletoQ'));
        var acumular = $('anCompletoAcumular').checked;
        var base = acumular ? acumuladas() : st.filas;
        var filas = base.filter(function (r) { return AN.ui.coincide([r.partida_codigo, r.partida_descripcion, r.codigo, r.descripcion, r.unidad], q, modo); });
        var total = st.filas.reduce(function (t, r) { return t + r.importe; }, 0), acum = 0;
        var marcado = function (id) { return AN.hojaConceptos && AN.hojaConceptos.marcados().indexOf(id) >= 0; };
        var puede = H.puede && !acumular;
        st.vista = filas;
        tbody.innerHTML = filas.map(function (r, i) {
            var pct = total ? r.importe / total * 100 : 0;
            acum += pct;
            return '<tr class="an-fila" data-i="' + i + '" data-renglon="' + r.renglon_id + '" data-concepto="' + r.concepto_id + '">'
                + '<td class="an-col-sel"><input type="checkbox" data-marca' + (marcado(r.concepto_id) ? ' checked' : '') + ' aria-label="Marcar ' + esc(r.codigo) + '"></td>'
                + '<td class="an-col-pa">' + (r.pendiente_analizar ? '<span class="an-pa si" title="Pendiente de analizar">✓</span>' : '<span class="an-pa" title="Analizado">✕</span>') + '</td>'
                + '<td class="num">' + r.n + '</td>'
                + '<td>' + esc(r.partida_wbs || '') + '</td><td>' + esc(r.partida_codigo) + '</td><td class="an-desc-corta" title="' + esc(r.partida_descripcion) + '">' + esc(r.partida_descripcion) + '</td>'
                + '<td class="num">' + r.renglon + '</td><td>' + esc(r.codigo) + '</td>'
                + '<td class="an-desc">' + esc(r.descripcion) + (r.observacion_pa ? '<small class="an-completo-obs" title="Observación de pendiente de analizar">P.A.: ' + esc(r.observacion_pa) + '</small>' : '') + '</td><td>' + esc(r.unidad || '') + '</td><td class="num">' + esc(r.tipo) + '</td>'
                + '<td class="num">' + (puede ? '<input class="an-celda-in num" type="number" min="0" step="any" inputmode="decimal" data-k="cantidad" value="' + esc(r.cantidad) + '" aria-label="Cantidad de ' + esc(r.codigo) + '">' : cantidad(r.cantidad)) + '</td>'
                + '<td class="num">' + (puede && !r.matriz ? '<input class="an-celda-in num" type="number" min="0" step="any" inputmode="decimal" data-k="costo" value="' + esc(r.costo) + '" aria-label="Costo de ' + esc(r.codigo) + '">'
                    : AN.ui.dinero(r.costo) + (r.matriz ? '<span class="an-insignia" title="Sale de su matriz">M</span>' : '')) + '</td>'
                + '<td class="num">' + AN.ui.dinero(r.precio) + (r.precio_alzado ? '<span class="an-insignia" title="Precio fijo">Fijo</span>' : '') + '</td>'
                + '<td class="num">' + AN.ui.dinero(r.importe) + '</td>'
                + '<td class="num">' + pct.toFixed(2) + ' %</td><td class="num">' + acum.toFixed(2) + ' %</td>' + H.celdasMoneda2(r.costo, r.precio, r.importe) + '</tr>';
        }).join('') || '<tr class="an-vacio"><td colspan="' + COLS + '">' + (q ? 'Ningún concepto coincide con el filtro.' : 'El presupuesto todavía no tiene conceptos en sus partidas.') + '</td></tr>';
        $('anCompletoConteo').textContent = (filas.length < base.length ? filas.length + ' de ' : '') + base.length + (acumular ? ' código' + (base.length === 1 ? '' : 's') + ' acumulado' + (base.length === 1 ? '' : 's') : ' concepto' + (base.length === 1 ? '' : 's'));
        $('anCompletoTotal').textContent = AN.ui.dinero(total);
    }

    // ---------- Cambios ----------
    async function cambiar(input) {
        var tr = input.closest('tr[data-renglon]'), r = st.filas.find(function (x) { return x.renglon_id === +tr.dataset.renglon; });
        var k = input.dataset.k, v = input.value.trim();
        if (!r || String(r[k]) === v || (v !== '' && Number(v) === Number(r[k]))) return;
        input.classList.remove('invalido');
        estado('Guardando…', 'info');
        var cuerpo = { accion: 'renglon_cambiar', renglon_id: r.renglon_id, partida_id: H.sel || 0 };
        cuerpo[k] = v;
        try {
            var resp = await AN.api.post(H.url(), cuerpo);
            st.propio = true;   // este mismo panel recarga abajo (sin perder el foco)
            try { H.aplicar(resp); } finally { st.propio = false; }
            await cargar();
            estado(r.codigo + ': ' + (k === 'cantidad' ? 'cantidad' : 'costo') + ' guardado', 'ok');
            var sig = tbody.querySelector('tr[data-renglon="' + r.renglon_id + '"] [data-k="' + k + '"]');
            if (sig && document.activeElement === document.body) sig.focus();
        } catch (e) {
            input.classList.add('invalido');
            input.title = e.message;
            estado(e.message, 'error');
        }
    }
    tbody.addEventListener('change', function (e) {
        if (e.target.dataset.k) { cambiar(e.target); return; }
        if (e.target.matches('[data-marca]') && AN.hojaConceptos) {
            var cid = +e.target.closest('tr').dataset.concepto;
            AN.hojaConceptos.marcar(cid, e.target.checked);
            tbody.querySelectorAll('tr[data-concepto="' + cid + '"] [data-marca]').forEach(function (c) { c.checked = e.target.checked; });   // el mismo concepto en otras partidas
        }
    });
    tbody.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.dataset.k) { e.preventDefault(); e.target.blur(); }
        else if (e.key === 'Escape' && e.target.dataset.k) {
            var r = st.filas.find(function (x) { return x.renglon_id === +e.target.closest('tr').dataset.renglon; });
            if (r) e.target.value = r[e.target.dataset.k];
            e.target.blur();
        }
    });
    tbody.addEventListener('dblclick', function (e) {
        if (e.target.closest('input')) return;
        var tr = e.target.closest('tr[data-concepto]');
        if (tr && AN.hojaMatriz) AN.hojaMatriz.abrir(+tr.dataset.concepto);
    });
    // ---------- Selección (clic; Ctrl+clic suma o quita; Mayús+clic, un rango) ----------
    var ancla = null;
    var ultimo = null;   // el último concepto tocado (para Ctrl+M y Ctrl+C)
    tbody.addEventListener('click', function (e) {
        if (e.target.closest('input, button, a')) return;
        var tr = e.target.closest('tr[data-i]');
        if (!tr) return;
        ultimo = filaDe(tr);
        var trs = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-i]'));
        if (e.shiftKey && ancla) {
            var a = trs.indexOf(ancla), b = trs.indexOf(tr);
            if (a >= 0) { trs.forEach(function (x, k) { x.classList.toggle('sel', k >= Math.min(a, b) && k <= Math.max(a, b)); }); return; }
        }
        if (e.ctrlKey || e.metaKey) tr.classList.toggle('sel');
        else trs.forEach(function (x) { x.classList.toggle('sel', x === tr); });
        ancla = tr;
    });
    function filaDe(tr) { return tr ? st.vista[+tr.dataset.i] : null; }
    function seleccionadas() { return Array.prototype.map.call(tbody.querySelectorAll('tr.sel[data-i]'), filaDe).filter(Boolean); }
    function seleccionarTodo(si) { tbody.querySelectorAll('tr[data-i]').forEach(function (x) { x.classList.toggle('sel', si); }); }
    function conceptosDe(filas) { var v = []; filas.forEach(function (r) { if (v.indexOf(r.concepto_id) < 0) v.push(r.concepto_id); }); return v; }
    function repintarMarcas() {
        if (!AN.hojaConceptos) return;
        var m = AN.hojaConceptos.marcados();
        tbody.querySelectorAll('tr[data-concepto] [data-marca]').forEach(function (c) { c.checked = m.indexOf(+c.closest('tr').dataset.concepto) >= 0; });
    }
    document.addEventListener('an-marcas', function () { if (!panel.hidden) repintarMarcas(); });

    // Copiar: los seleccionados (o el del clic derecho, o todos) en el formato del Pegado especial
    function copiar(filas) {
        if (!filas.length) return;
        var celda = function (v) { v = String(v == null ? '' : v); return /[\t\n"]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
        var texto = [['Código', 'Descripción completa', 'Unidad', 'Cantidad', 'Costo']].concat(filas.map(function (x) { return [x.codigo, x.descripcion, x.unidad || '', x.cantidad, x.costo]; }))
            .map(function (f) { return f.map(celda).join('\t'); }).join('\n');
        st.ultimaCopia = texto;
        var listo = function () { AN.ui.aviso(filas.length + ' concepto' + (filas.length === 1 ? '' : 's') + ' copiado' + (filas.length === 1 ? '' : 's') + ': pégalos en una partida o en Excel.', 'ok'); };
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(texto).then(listo, function () { AN.ui.aviso('El navegador no dejó copiar al portapapeles.', 'error'); });
        else AN.ui.aviso('Este navegador no permite copiar al portapapeles.', 'error');
    }
    function aCopiar(r) { var s = seleccionadas(); return s.length ? s : r ? [r] : st.vista.slice(); }
    // Pegar: entra por el Pegado especial, en la partida seleccionada de la hoja
    function pegar() {
        if (!AN.hojaPegado) return;
        var abrirP = function (t) { AN.hojaPegado.abrir(t || ''); };
        if (navigator.clipboard && navigator.clipboard.readText) navigator.clipboard.readText().then(abrirP, function () { abrirP(st.ultimaCopia); });
        else abrirP(st.ultimaCopia);
    }

    // ---------- Clic derecho (como en Neodata) ----------
    tbody.addEventListener('contextmenu', function (e) {
        if (e.target.closest('input:not([type=checkbox])') || !AN.rejilla) return;
        var tr = e.target.closest('tr[data-i]'), r = filaDe(tr);
        if (tr && !tr.classList.contains('sel')) { seleccionarTodo(false); tr.classList.add('sel'); ancla = tr; }
        if (r) ultimo = r;
        var sel = seleccionadas(), marcas = AN.hojaConceptos ? AN.hojaConceptos.marcados() : [];
        var ed = !H.puede, p = H.partida();
        AN.rejilla.contextual('completo_v2', e, [
            { texto: 'Ver matriz' + (r ? ' de ' + r.codigo : ''), atajo: 'Ctrl+M', desactivado: !r || !AN.hojaMatriz, accion: function () { AN.hojaMatriz.abrir(r.concepto_id); } },
            { texto: 'Explosión de insumos por concepto' + (r ? ' (' + r.codigo + ')' : ''), desactivado: !r || !AN.hojaCalculo, accion: function () { AN.hojaCalculo.explosionConcepto(r.concepto_id); } },
            null,
            { texto: 'Seleccionar todo', desactivado: !st.vista.length, accion: function () { seleccionarTodo(true); } },
            { texto: 'Deseleccionar todo', desactivado: !sel.length, accion: function () { seleccionarTodo(false); } },
            null,
            { texto: sel.length > 1 ? 'Marcar seleccionados (' + sel.length + ')' : 'Marcar todo', desactivado: !AN.hojaConceptos || !st.vista.length,
              accion: function () { AN.hojaConceptos.marcarVarios(conceptosDe(sel.length > 1 ? sel : st.vista), true); } },
            { texto: 'Desmarcar todo', desactivado: !AN.hojaConceptos || !marcas.length, accion: function () { AN.hojaConceptos.desmarcarTodos(); } },
            null,
            { texto: 'Aplicar expresión', desactivado: ed || !AN.hojaPartidas || !AN.hojaPartidas.expresion, accion: function () { AN.hojaPartidas.expresion(); } },
            { texto: 'Renumerar renglón', desactivado: ed || !AN.hojaPartidas || !AN.hojaPartidas.renumerar || !(H.partidas || []).length, accion: function () { AN.hojaPartidas.renumerar(); } },
            null,
            { texto: sel.length > 1 ? 'Copiar seleccionados (' + sel.length + ')' : 'Copiar', atajo: 'Ctrl+C', desactivado: !st.vista.length, accion: function () { copiar(aCopiar(r)); } },
            { texto: 'Pegar' + (p ? ' en la partida ' + p.codigo : ' (selecciona una partida)'), atajo: 'Ctrl+V', desactivado: ed || !p || !AN.hojaPegado, accion: pegar }
        ]);
    });
    document.addEventListener('keydown', function (e) {
        if (panel.hidden || !(e.ctrlKey || e.metaKey) || e.shiftKey || e.altKey || document.querySelector('dialog[open]')) return;
        var k = e.key.toLowerCase(), a = document.activeElement;
        var enCampo = a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) && a.type !== 'checkbox';
        if (k === 'm' && ultimo && AN.hojaMatriz) { e.preventDefault(); AN.hojaMatriz.abrir(ultimo.concepto_id); }
        else if (k === 'c' && !enCampo && !(window.getSelection && String(window.getSelection())) && (seleccionadas().length || ultimo)) { e.preventDefault(); copiar(aCopiar(ultimo)); }
        else if (k === 'v' && !enCampo && H.puede && H.partida() && AN.hojaPegado) { e.preventDefault(); pegar(); }
    });

    $('anCompletoQ').addEventListener('input', AN.ui.retrasar(pintar, 150));
    $('anCompletoQ').addEventListener('modo', pintar);
    $('anCompletoAcumular').addEventListener('change', pintar);
    $('anTabCompleto').addEventListener('click', function () { ver(true); cargar(); });
    $('anCompletoCerrar').addEventListener('click', cerrar);
    // Si cambia algo en la hoja (otra pestaña), al volver se recarga
    // (y si está a la vista —Aplicar expresión, Pegar…—, se recarga en ese momento)
    var recargar = AN.ui.retrasar(function () { if (st.abierta && !panel.hidden) cargar(); }, 300);
    H.on(function (evento) {
        if (evento !== 'estado' || !st.abierta || st.propio) return;
        if (panel.hidden) st.filas = []; else recargar();
    });

    if (AN.rejilla) AN.rejilla.opciones('completo_v2', { fijas: 0, ocultas: [18, 19, 20], archivo: function () { return 'Presupuesto completo ' + H.ctx.codigo; } });
    AN.hojaCompleto = { abrir: abrir };
})(window.AcriNeo = window.AcriNeo || {});
