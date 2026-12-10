// ACRINEO · Catálogo de conceptos del presupuesto (abajo a la derecha): todo concepto guardado en alguna partida queda
// aquí. Se filtra, se marca, se pone la «Cantidad a copiar» y ➤ lo copia a la partida seleccionada (si ya estaba en
// ella, se suma la cantidad). Un concepto que no está en ninguna partida se puede quitar del catálogo.
(function (AN) {
    'use strict';

    var H = AN.hoja;
    if (!H) return;
    var $ = function (id) { return document.getElementById(id); };
    var esc = AN.ui.esc;
    var tbody = $('anConceptos');
    var BORRAR = '<svg class="i" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>';

    var DOC = '<svg class="i" viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg>';
    var st = { items: [], insumos: [], total: 0, marcados: new Map(), ctrl: null };   // marcados: concepto_id → cantidad
    var COLS = 16;
    // Tipo de insumo con número, como en Neodata (por dentro siguen MAT, MO…)
    var NUM_TIPO = { MAT: '1', MO: '2', EQ: '3', HER: '3', BAS: '4', OTR: '5' };
    function cantidadExp(n) { return (Number(n) || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 6 }); }
    // «Ver»: Todos (conceptos e insumos de las matrices) / Conceptos del presupuesto / Solo explosión (insumos); se recuerda
    try { var verGuardado = localStorage.getItem('acrineo.hoja.ver'); if (verGuardado && /^(todos|conceptos|insumos|falta)$/.test(verGuardado)) $('anConceptosVer').value = verGuardado; } catch (e) { /* sin memoria */ }

    // «Maestro»: otro presupuesto (como «Consultar maestro» de Neodata). Sus conceptos se copian a la partida con TODA su
    // matriz (accion copiar_maestro); si el código ya existe aquí, solo se suma la cantidad.
    st.maestro = null;   // { id, nombre }
    function enMaestro() { return $('anConceptosVer').value === 'maestro' && !!st.maestro; }
    async function elegirMaestro() {
        var m = await AN.buscador.abrir('presupuestos');
        if (m && m.id === H.ctx.id) { AN.ui.aviso('Elige otro presupuesto: este ya es la obra activa.', 'error'); m = null; }
        if (m) {
            st.maestro = { id: m.id, nombre: m.nombre };
            st.marcados.clear();
            $('anConceptosVerMaestro').textContent = 'Maestro: ' + m.nombre;
            $('anConceptosVerCambiar').hidden = false;
        }
        $('anConceptosVer').value = st.maestro ? 'maestro' : 'conceptos';
    }

    async function cargar() {
        if (st.ctrl) st.ctrl.abort();
        st.ctrl = new AbortController();
        var ver = $('anConceptosVer').value;
        try {
            if (ver === 'maestro' && st.maestro) {
                var mr = await AN.api.get(AN.api.url('api/acrineo/hoja.php', { id: st.maestro.id, recurso: 'conceptos', q: $('anConceptosQ').value.trim(), modo: AN.ui.modo($('anConceptosQ')), por_pagina: 300 }), { signal: st.ctrl.signal });
                st.items = mr.items;
                st.total = mr.total;
                st.insumos = [];
            } else if (ver === 'conceptos' || ver === 'maestro') {
                var r = await AN.api.get(H.url({ recurso: 'conceptos', q: $('anConceptosQ').value.trim(), modo: AN.ui.modo($('anConceptosQ')), por_pagina: 300 }), { signal: st.ctrl.signal });
                st.items = r.items;
                st.total = r.total;
                st.insumos = [];
            } else {
                // Con lo surtido a la obra (Comprado / Falta); «falta» = solo los materiales que todavía faltan
                var x = await AN.api.get(H.url({ recurso: 'explosion_acoplada', ver: ver === 'falta' ? 'insumos' : ver, compras: 1, q: $('anConceptosQ').value.trim(), modo: AN.ui.modo($('anConceptosQ')) }), { signal: st.ctrl.signal });
                st.items = x.conceptos;
                st.total = x.conceptos.length;
                st.compras = x.compras || null;
                st.insumos = ver === 'falta' ? x.insumos.filter(function (i) { return i.falta > 0; }) : x.insumos;
            }
            pintar();
        } catch (e) {
            if (e.name !== 'AbortError') tbody.innerHTML = '<tr class="an-vacio"><td colspan="' + COLS + '">' + esc(e.message) + '</td></tr>';
        }
    }
    var cargarPronto = AN.ui.retrasar(cargar, 250);

    function pintar() {
        var maestro = enMaestro();
        tbody.innerHTML = st.items.map(function (c) {
            var m = st.marcados.has(c.id);
            return '<tr class="an-fila' + (m ? ' sel' : '') + '" data-id="' + c.id + '">'
                + '<td class="an-col-sel"><input type="checkbox" data-marcar="' + c.id + '"' + (m ? ' checked' : '') + (H.puede ? '' : ' disabled') + ' aria-label="Marcar ' + esc(c.codigo) + '"></td>'
                + '<td>' + esc(c.codigo) + '</td>'
                + '<td class="num"><input class="an-catalogo-cant" type="number" min="0" step="any" data-cant="' + c.id + '" value="' + esc(m ? st.marcados.get(c.id) : '1') + '"' + (H.puede ? '' : ' disabled') + ' aria-label="Cantidad a copiar de ' + esc(c.codigo) + '"></td>'
                + '<td class="an-desc" title="' + esc(c.descripcion) + '">' + esc(c.descripcion) + '</td><td>' + esc(c.unidad || '') + '</td>'
                + '<td class="num">' + AN.ui.dinero(c.costo) + (c.matriz ? '<span class="an-insignia" title="Costo de su matriz de P.U.">M</span>' : '') + '</td>'
                + '<td class="num' + (H.bajoCosto && H.bajoCosto(c.precio_alzado, c.precio, c.costo) ? ' an-bajo-costo' : '') + '">' + AN.ui.dinero(c.precio) + (c.precio_alzado ? '<span class="an-insignia" title="Precio fijo">Fijo</span>' : '')
                + (H.bajoCosto && H.bajoCosto(c.precio_alzado, c.precio, c.costo) ? '<span class="an-insignia an-insignia-bajo" title="El precio fijo está ABAJO del costo directo: se vende con pérdida. Revisa el precio o bórralo para volver a costo × sobrecosto.">Bajo costo</span>' : '') + (c.pendiente_analizar ? '<span class="an-insignia an-insignia-pa" title="Pendiente de analizar">P.A.</span>' : '') + '</td>'
                + '<td class="num" title="Cantidad total en el presupuesto: ' + c.cantidad_total + '">' + c.usos + '</td>'
                + '<td class="num">' + esc(c.tipo) + '</td>'
                + '<td class="num">' + (c.matriz ? 1 : 0) + '</td>'
                + '<td class="num">' + cantidadExp(c.cantidad_total) + '</td>'
                + '<td class="num">' + AN.ui.dinero(H.redondear(c.costo * c.cantidad_total, H.ctx.dec_costos)) + '</td>'
                + '<td>' + (/^https?:\/\/\S+$/i.test(c.url || '') ? '<a class="an-btn-url" href="' + esc(c.url) + '" target="_blank" rel="noopener noreferrer" title="' + esc(c.url) + '" aria-label="Abrir el enlace de ' + esc(c.codigo) + '">' + DOC + '</a>' : '') + '</td>'
                + '<td><span class="an-acciones">' + (maestro
                    ? (c.matriz ? '<a class="an-btn-pu" href="acrineo-hoja.php?id=' + st.maestro.id + '&maestro=1&matriz=' + c.id + '" target="_blank" rel="noopener" title="Ver la matriz en el maestro (otra pestaña, solo consulta)">P.U.</a>' : '')
                    : '<button type="button" class="an-btn-pu' + (c.matriz ? '' : ' vacia') + '" data-pu="' + c.id + '" title="Matriz de precio unitario">' + (c.matriz ? 'P.U.' : '+ P.U.') + '</button>')
                + (H.puede && !c.usos && !maestro ? '<button type="button" class="an-borrar" data-borrar="' + c.id + '" title="Quitar del catálogo" aria-label="Quitar ' + esc(c.codigo) + ' del catálogo">' + BORRAR + '</button>' : '') + '</span></td><td></td><td></td></tr>';
        }).join('') + st.insumos.map(function (i) {
            // Insumo de las matrices del presupuesto (explosión): solo se consulta aquí; a una matriz se manda desde la matriz
            return '<tr class="an-fila an-fila-ins" data-ins="' + esc(i.clave) + '" title="Insumo de ' + i.matrices + ' matriz(ces) del presupuesto">'
                + '<td class="an-col-sel"></td><td>' + esc(i.codigo || '') + '</td><td></td>'
                + '<td class="an-desc" title="' + esc(i.descripcion) + '">' + esc(i.descripcion) + '</td><td>' + esc(i.unidad || '') + '</td>'
                + '<td class="num">' + (i.pct ? '—' : AN.ui.dinero(i.costo)) + '</td><td class="num">—</td><td class="num">—</td>'
                + '<td class="num" title="' + esc(i.tipo) + '">' + esc(NUM_TIPO[i.tipo] || i.tipo) + '</td>'
                + '<td class="num">' + i.n + '</td>'
                + '<td class="num">' + (i.pct ? '—' : cantidadExp(i.cantidad)) + '</td>'
                + '<td class="num">' + AN.ui.dinero(i.importe) + '</td><td></td><td></td>' + celdasCompra(i) + '</tr>';
        }).join('') || '<tr class="an-vacio"><td colspan="' + COLS + '">' + ($('anConceptosQ').value.trim() ? 'Nada coincide con el filtro.' : 'La cuadrícula no tiene datos: los conceptos que guardes en las partidas (y los insumos de sus matrices) aparecen aquí.') + '</td></tr>';
        pintarConteo();
        botones();
    }

    // Comprado / Falta de un insumo (null = no aplica: sin obra ligada, %, con matriz debajo o mano de obra)
    function celdasCompra(i) {
        if (i.comprado === null || i.comprado === undefined) return '<td class="num">' + (st.compras && st.compras.obra ? '—' : '') + '</td><td class="num"></td>';
        var docs = (i.comprado_docs || []).join('\n');
        return '<td class="num' + (i.comprado > 0 ? ' an-surtido' : '') + '" title="' + esc(docs ? 'Salidas a la obra:\n' + docs : 'Sin salidas a la obra con el código ' + (i.codigo || '')) + '">' + cantidadExp(i.comprado) + '</td>'
            + '<td class="num' + (i.falta > 0 ? ' an-falta' : ' an-surtido') + '" title="' + (i.falta > 0 ? 'Falta comprar' : 'Completo') + '">' + (i.falta > 0 ? cantidadExp(i.falta) : '✓') + '</td>';
    }

    function botones() {
        var b = $('anCopiar');
        if (!b) return;
        var p = H.partida();
        b.disabled = !p || !st.marcados.size;
        b.title = p ? 'Copia los marcados a la partida ' + p.codigo : 'Selecciona una partida';
    }

    async function copiar() {
        var p = H.partida();
        if (!p || !st.marcados.size) return;
        if (H.renglonesPendientes()) { AN.ui.aviso('Guarda o cancela primero los cambios de los conceptos de la partida.', 'error'); return; }
        var lista = [];
        st.marcados.forEach(function (cant, id) { lista.push({ concepto_id: id, cantidad: cant }); });
        if (lista.some(function (x) { return !(String(x.cantidad).trim() !== '' && Number(x.cantidad) >= 0); })) {
            AN.ui.aviso('La cantidad a copiar debe ser un número no negativo.', 'error');
            return;
        }
        try {
            if (enMaestro()) {
                var m = await H.post({ accion: 'copiar_maestro', partida_id: p.id, origen_id: st.maestro.id, conceptos: lista });
                st.marcados.clear();
                AN.ui.aviso('Del maestro a ' + p.codigo + ': ' + m.copiados.nuevos + ' concepto(s) nuevo(s) con su matriz'
                    + (m.copiados.existentes ? ', ' + m.copiados.existentes + ' ya existía(n) (solo se sumó la cantidad)' : '') + '.', 'ok');
                pintar();
                return;
            }
            var r = await H.post({ accion: 'copiar', partida_id: p.id, conceptos: lista });
            st.marcados.clear();
            AN.ui.aviso(r.copiados + ' concepto' + (r.copiados === 1 ? '' : 's') + ' copiado' + (r.copiados === 1 ? '' : 's') + ' a ' + p.codigo + '.', 'ok');
        } catch (e) { AN.ui.aviso(e.message, 'error'); }
    }

    async function borrar(id) {
        var c = st.items.find(function (x) { return x.id === id; });
        if (!c || !(await AN.ui.confirmar({ titulo: 'Quitar concepto', mensaje: '¿Quitar «' + c.codigo + ' · ' + c.descripcion + '» del catálogo del presupuesto?', aceptar: 'Quitar', peligro: true }))) return;
        try {
            await H.post({ accion: 'concepto_eliminar', concepto_id: id, partida_id: H.sel || 0 });
            st.marcados.delete(id);
            AN.ui.aviso('Concepto quitado del catálogo.', 'ok');
        } catch (e) { AN.ui.aviso(e.message, 'error'); }
    }

    H.on(function (evento) {
        if (evento === 'estado') cargarPronto();
        else botones();
    });
    $('anConceptosQ').addEventListener('input', cargarPronto);
    $('anConceptosVer').addEventListener('change', async function () {
        st.marcados.clear();
        if (this.value === 'maestro_cambiar' || (this.value === 'maestro' && !st.maestro)) await elegirMaestro();
        else if (this.value !== 'maestro') { try { localStorage.setItem('acrineo.hoja.ver', this.value); } catch (e) { /* sin memoria */ } }
        cargar();
    });
    $('anConceptosQ').addEventListener('modo', cargar);
    tbody.addEventListener('change', function (e) {
        var id = +(e.target.dataset.marcar || 0);
        if (id) {
            var cant = tbody.querySelector('input[data-cant="' + id + '"]').value;
            if (e.target.checked) st.marcados.set(id, cant); else st.marcados.delete(id);
            e.target.closest('tr').classList.toggle('sel', e.target.checked);
            pintarConteo();
        }
    });
    tbody.addEventListener('input', function (e) {
        var id = +(e.target.dataset.cant || 0);
        if (!id) return;
        // Escribir una cantidad marca el concepto
        st.marcados.set(id, e.target.value);
        var chk = tbody.querySelector('input[data-marcar="' + id + '"]');
        chk.checked = true;
        chk.closest('tr').classList.add('sel');
        pintarConteo();
    });
    tbody.addEventListener('click', function (e) {
        var b = e.target.closest('[data-borrar]');
        if (b) { borrar(+b.dataset.borrar); return; }
        var pu = e.target.closest('[data-pu]');
        if (pu && AN.hojaMatriz) AN.hojaMatriz.abrir(+pu.dataset.pu);
    });
    function pintarConteo() {
        var ver = $('anConceptosVer').value;
        if (ver === 'falta') ver = 'insumos';
        $('anConceptosConteo').textContent = (enMaestro() ? 'Maestro ' + st.maestro.nombre + ' · ' : '') + (ver !== 'insumos' ? st.total + ' concepto' + (st.total === 1 ? '' : 's') : '')
            + (ver !== 'conceptos' ? (ver === 'todos' ? ' · ' : '') + st.insumos.length + ' insumo' + (st.insumos.length === 1 ? '' : 's') : '')
            + (st.marcados.size ? ' · ' + st.marcados.size + ' marcado' + (st.marcados.size === 1 ? '' : 's') : '');
        var cp = ver !== 'conceptos' && ver !== 'maestro' ? st.compras : null;
        var el = $('anConceptosConteo');
        el.title = '';
        if (cp && cp.obra) {
            var faltan = st.insumos.filter(function (i) { return i.falta > 0; }).length;
            el.textContent += ' · Obra «' + cp.obra.nom_obra + '»: ' + cp.salidas + ' salida(s) de material · ' + faltan + ' material(es) por comprar'
                + (cp.fuera.length ? ' · ' + cp.fuera.length + ' artículo(s) surtidos que no están en la explosión' : '');
            if (cp.fuera.length) el.title = 'Surtidos a la obra con un código que no está en la explosión:\n' + cp.fuera.slice(0, 40).map(function (f) {
                return (f.clave || '(sin clave)') + ' · ' + f.nombre + ' · ' + f.unidades + ' ' + f.unidad;
            }).join('\n') + (cp.fuera.length > 40 ? '\n…' : '');
        } else if (cp) {
            el.textContent += ' · Comprado/Falta: liga la obra en «Control de obra» para ver lo ya surtido';
        }
        botones();
    }
    if ($('anCopiar')) $('anCopiar').addEventListener('click', copiar);
    // Conceptos marcados (para «Sólo conceptos marcados» de la ventana Cálculo)
    AN.hojaConceptos = {
        marcados: function () { return enMaestro() ? [] : Array.from(st.marcados.keys()); },
        // Marca (M) desde el Presupuesto completo: es la misma de este catálogo
        marcar: function (id, si) { if (si) st.marcados.set(id, st.marcados.get(id) || '1'); else st.marcados.delete(id); pintar(); },
        marcarVarios: function (ids, si) {
            ids.forEach(function (id) { if (si) st.marcados.set(id, st.marcados.get(id) || '1'); else st.marcados.delete(id); });
            pintar(); avisarMarcas();
        },
        desmarcarTodos: function () { st.marcados.clear(); pintar(); avisarMarcas(); }
    };
    // El Presupuesto completo repinta sus casillas (M) cuando las marcas cambian en bloque
    function avisarMarcas() { document.dispatchEvent(new CustomEvent('an-marcas')); }

    // Gráfica «Explosión de insumos» (js/acrineo/grafica.js): importe de los conceptos en el presupuesto (precio × cantidad
    // en todas sus partidas) agrupado por tipo; si hay conceptos marcados, solo esos (como en Neodata).
    async function grafica() {
        AN.grafica.cargando('Explosión de insumos · conceptos del presupuesto');
        try {
            var r = await AN.api.get(H.url({ recurso: 'conceptos', q: '', por_pagina: 500 }));
            var items = st.marcados.size ? r.items.filter(function (c) { return st.marcados.has(c.id); }) : r.items;
            AN.grafica.abrir({
                titulo: 'Explosión de insumos · conceptos del presupuesto',
                nota: (st.marcados.size ? st.marcados.size + ' concepto' + (st.marcados.size === 1 ? '' : 's') + ' marcado' + (st.marcados.size === 1 ? '' : 's')
                    : 'Todos los conceptos (marca algunos para graficar solo esos)') + ' · importe = precio × cantidad en las partidas.',
                nombreTipo: function (t) { return 'Tipo ' + t; },
                filas: items.map(function (c) { return { tipo: c.tipo, codigo: c.codigo, descripcion: c.descripcion, unidad: c.unidad, importe: H.redondear(c.precio * c.cantidad_total, H.ctx.dec_costos) }; })
            });
        } catch (e) { AN.ui.aviso(e.message, 'error'); $('anGrafica').close(); }
    }
    $('anConceptosGrafica').addEventListener('click', grafica);

    // ⋮ de la cuadrícula del catálogo
    if (AN.rejilla) AN.rejilla.opciones('conceptos', {
        fijas: 2,
        archivo: function () { return 'Catalogo de conceptos ' + H.ctx.codigo; },
        extras: function () {
            if (!H.puede) return [];
            return [
                { texto: 'Marcar todos', accion: function () {
                    st.items.forEach(function (c) { if (!st.marcados.has(c.id)) { var i = tbody.querySelector('input[data-cant="' + c.id + '"]'); st.marcados.set(c.id, i ? i.value : '1'); } });
                    pintar(); avisarMarcas();
                }, desactivado: !st.items.length },
                { texto: 'Desmarcar todos', accion: function () { st.marcados.clear(); pintar(); avisarMarcas(); }, desactivado: !st.marcados.size },
                { texto: 'Copiar los marcados a la partida', accion: copiar, desactivado: !H.partida() || !st.marcados.size }];
        }
    });
})(window.AcriNeo = window.AcriNeo || {});
