// ACRINEO · Controles de una cuadrícula, como en Neodata: ojo = columnas ocultas (con cuántas), chincheta = columnas fijas
// a la izquierda al desplazarse (con cuántas) y ⋮ = más opciones (las propias de la cuadrícula, exportar a Excel y
// restablecer las columnas). Además: arrastrar un encabezado lo mueve de lugar, y soltarlo en la franja de arriba agrupa
// por esa columna (como Neodata). Cada cuadrícula se declara en el HTML con
//   <span class="an-rejilla-btns" data-rejilla="nombre" data-tabla="idDeLaTabla"> [data-cols] [data-fijas] [data-menu] </span>
// y su módulo puede agregar opciones: AN.rejilla.opciones('nombre', { fijas: 1, archivo: 'Partidas', extras: fn → [{texto, accion}],
// trasExportar: fn → [{texto, accion}] (van justo debajo de «Exportar a Excel», antes de «Exportar PDF»),
// exportarPdf: fn (reemplaza la hoja imprimible genérica de «Exportar PDF») }).
// Lo que elige cada usuario se recuerda en este navegador.
(function (AN) {
    'use strict';

    var esc = AN.ui.esc;
    var rejillas = {};
    var pop = null;

    function leer(nombre) {
        try { return JSON.parse(localStorage.getItem('acrineo.rejilla.' + nombre)) || null; } catch (e) { return null; }
    }
    function escribir(r) {
        try {
            localStorage.setItem('acrineo.rejilla.' + r.nombre, JSON.stringify({ ocultas: r.ocultas, fijas: r.fijas, ajustar: !!r.ajustar, altoAuto: !!r.altoAuto,
                orden: r.orden || null, agrupar: r.agrupar || 0 }));
        } catch (e) { /* sin memoria */ }
    }

    // Columnas en el orden en que se ven: [{ n: número ORIGINAL de la columna (1…), pos: posición actual (1…), texto, th }].
    // Las ocultas y el agrupar se guardan con el número original; el CSS usa la posición actual (se pueden reordenar).
    function columnas(r) {
        var ths = r.tabla.tHead.rows[0].cells;
        // Encabezado recién pintado por su módulo (viene en el orden original): se numera y se reordena
        if (ths.length && !ths[0].dataset.rjOrig) {
            Array.prototype.forEach.call(ths, function (th, i) { th.dataset.rjOrig = i + 1; });
            if (r.orden) reordenar(r);
        }
        return Array.prototype.map.call(r.tabla.tHead.rows[0].cells, function (th, i) {
            var s = th.querySelector('.an-th > span');
            return { n: +th.dataset.rjOrig || i + 1, pos: i + 1, texto: s ? s.textContent.trim() : '', th: th };
        });
    }
    function conNombre(r) { return columnas(r).filter(function (c) { return c.texto; }); }

    // ---------- Reordenar columnas (arrastrando el encabezado) ----------
    // r.orden = números originales en el orden en que se ven. Cada renglón recuerda en qué orden quedaron sus celdas.
    function ordenValido(r, total) {
        return Array.isArray(r.orden) && r.orden.length === total && r.orden.slice().sort(function (a, b) { return a - b; }).every(function (v, i) { return v === i + 1; });
    }
    function moverCeldas(fila, actual, deseado) {
        // actual: números originales de las celdas como están ahora; deseado: como deben quedar
        var porOrig = {};
        Array.prototype.forEach.call(fila.cells, function (td, i) { porOrig[actual[i]] = td; });
        deseado.forEach(function (n) { if (porOrig[n]) fila.appendChild(porOrig[n]); });
    }
    function reordenar(r) {
        var head = r.tabla.tHead.rows[0], total = head.cells.length;
        var deseado = ordenValido(r, total) ? r.orden : null;
        var id = function (n) { return Array.from({ length: n }, function (_, i) { return i + 1; }); };
        var clave = deseado ? deseado.join(',') : '';
        var actualHead = Array.prototype.map.call(head.cells, function (th, i) { return +th.dataset.rjOrig || i + 1; });
        if (actualHead.join(',') !== (deseado || id(total)).join(',')) moverCeldas(head, actualHead, deseado || id(total));
        Array.prototype.forEach.call(r.tabla.tBodies[0].rows, function (tr) {
            if (tr.cells.length !== total) return;
            var antes = tr.dataset.rjOrden || '';
            if (antes === clave) return;
            moverCeldas(tr, antes ? antes.split(',').map(Number) : id(total), deseado || id(total));
            if (clave) tr.dataset.rjOrden = clave; else delete tr.dataset.rjOrden;
        });
    }

    // ---------- Agrupar (soltando un encabezado en la franja de arriba, como Neodata) ----------
    function textoCelda(td) {
        var i = td && td.querySelector('input:not([type=checkbox]), select');
        return (i ? (i.tagName === 'SELECT' ? (i.selectedOptions[0] || {}).textContent || '' : i.value) : td ? td.textContent : '').replace(/\s+/g, ' ').trim();
    }
    function agrupar(r) {
        var cuerpo = r.tabla.tBodies[0];
        var viejas = cuerpo.querySelectorAll(':scope > tr.an-grupo-rj');
        var col = r.agrupar ? columnas(r).find(function (c) { return c.n === r.agrupar; }) : null;
        // En edición (renglones con campos) o sin columna, sin grupos
        if (!col || cuerpo.querySelector(':scope > tr [data-k], :scope > tr textarea')) { viejas.forEach(function (g) { g.remove(); }); pintarZona(r); return; }
        var total = r.tabla.tHead.rows[0].cells.length;
        var datos = Array.prototype.filter.call(cuerpo.rows, function (tr) { return !tr.classList.contains('an-grupo-rj') && tr.cells.length === total; });
        if (!datos.length) { viejas.forEach(function (g) { g.remove(); }); pintarZona(r); return; }
        var grupos = [], porClave = {};
        datos.forEach(function (tr) {
            var k = textoCelda(tr.cells[col.pos - 1]) || '(vacío)';
            if (!porClave[k]) { porClave[k] = { k: k, filas: [] }; grupos.push(porClave[k]); }
            porClave[k].filas.push(tr);
        });
        grupos.sort(function (a, b) { return a.k.localeCompare(b.k, 'es', { numeric: true }); });
        r.gruposDom = r.gruposDom || {};
        var deseado = [];
        grupos.forEach(function (g) {
            var tr = r.gruposDom[g.k];
            if (!tr || tr.dataset.col !== String(col.n)) {
                tr = document.createElement('tr');
                tr.className = 'an-grupo an-grupo-rj';
                r.gruposDom[g.k] = tr;
            }
            tr.dataset.col = col.n;
            var cerrado = !!(r.cerradosGrupo && r.cerradosGrupo[g.k]);
            var html = '<td colspan="' + total + '"><button type="button" data-rj-grupo="' + esc(g.k) + '" aria-expanded="' + !cerrado + '">' + esc(col.texto) + ': <b>' + esc(g.k) + '</b> <span class="an-cuenta">' + g.filas.length + '</span></button></td>';
            if (tr.innerHTML !== html) tr.innerHTML = html;
            tr.classList.toggle('cerrado', cerrado);
            deseado.push(tr);
            g.filas.forEach(function (f) { f.hidden = cerrado; deseado.push(f); });
        });
        // Solo se mueven si cambió el orden (si no, el MutationObserver volvería a llamar sin fin)
        var actuales = Array.prototype.filter.call(cuerpo.children, function (tr) { return tr.classList.contains('an-grupo-rj') || tr.cells.length === total; });
        if (actuales.length !== deseado.length || actuales.some(function (tr, i) { return tr !== deseado[i]; })) {
            viejas.forEach(function (g) { if (deseado.indexOf(g) < 0) g.remove(); });
            var frag = document.createDocumentFragment();
            deseado.forEach(function (tr) { frag.appendChild(tr); });
            cuerpo.appendChild(frag);
        }
        pintarZona(r);
    }
    function pintarZona(r) {
        if (!r.zona) return;
        var col = r.agrupar ? conNombre(r).find(function (c) { return c.n === r.agrupar; }) : null;
        r.zona.innerHTML = col
            ? 'Agrupado por <span class="an-chip">' + esc(col.texto) + ' <button type="button" data-rj-desagrupar aria-label="Quitar agrupación" title="Quitar agrupación">×</button></span>'
            : 'Arrastre un encabezado de columna y suéltelo aquí para agrupar por esa columna.';
        r.zona.classList.toggle('activa', !!col);
    }
    function prepararArrastre(r) {
        var cont = r.tabla.parentNode;
        r.zona = document.createElement('div');
        r.zona.className = 'an-rj-zona';
        cont.parentNode.insertBefore(r.zona, cont);
        r.tabla.tHead.addEventListener('dragstart', function (e) {
            var th = e.target.closest && e.target.closest('th');
            if (!th || !th.querySelector('.an-th > span')) return;
            r.arrastre = +th.dataset.rjOrig;
            e.dataTransfer.effectAllowed = 'move';
            try { e.dataTransfer.setData('text/plain', String(r.arrastre)); } catch (err) { /* IE */ }
            r.zona.classList.add('lista');
        });
        r.tabla.tHead.addEventListener('dragend', function () { r.arrastre = 0; r.zona.classList.remove('lista', 'sobre'); });
        r.tabla.tHead.addEventListener('dragover', function (e) { if (r.arrastre && e.target.closest('th')) e.preventDefault(); });
        r.tabla.tHead.addEventListener('drop', function (e) {
            var th = e.target.closest('th');
            if (!r.arrastre || !th) return;
            e.preventDefault();
            var destino = +th.dataset.rjOrig, total = r.tabla.tHead.rows[0].cells.length;
            if (!destino || destino === r.arrastre) return;
            var orden = ordenValido(r, total) ? r.orden.slice() : columnas(r).map(function (c) { return c.n; });
            orden.splice(orden.indexOf(r.arrastre), 1);
            var i = orden.indexOf(destino), caja = th.getBoundingClientRect();
            orden.splice(e.clientX > caja.left + caja.width / 2 ? i + 1 : i, 0, r.arrastre);
            r.orden = orden;
            escribir(r);
            reordenar(r);
            agrupar(r);
            aplicar(r);
        });
        r.zona.addEventListener('dragover', function (e) { if (r.arrastre) { e.preventDefault(); r.zona.classList.add('sobre'); } });
        r.zona.addEventListener('dragleave', function () { r.zona.classList.remove('sobre'); });
        r.zona.addEventListener('drop', function (e) {
            if (!r.arrastre) return;
            e.preventDefault();
            r.agrupar = r.arrastre;
            r.cerradosGrupo = {};
            escribir(r);
            agrupar(r);
            aplicar(r);
        });
        r.zona.addEventListener('click', function (e) {
            if (!e.target.closest('[data-rj-desagrupar]')) return;
            r.agrupar = 0;
            escribir(r);
            agrupar(r);
            aplicar(r);
        });
        r.tabla.tBodies[0].addEventListener('click', function (e) {
            var b = e.target.closest('[data-rj-grupo]');
            if (!b) return;
            r.cerradosGrupo = r.cerradosGrupo || {};
            r.cerradosGrupo[b.dataset.rjGrupo] = !r.cerradosGrupo[b.dataset.rjGrupo];
            agrupar(r);
        });
    }
    function marcarArrastrables(r) {
        Array.prototype.forEach.call(r.tabla.tHead.rows[0].cells, function (th) {
            var si = !!th.querySelector('.an-th > span') && !!th.querySelector('.an-th > span').textContent.trim();
            if (si && th.getAttribute('draggable') !== 'true') { th.setAttribute('draggable', 'true'); th.title = th.title || 'Arrastra para mover la columna o para agrupar'; }
        });
    }

    // Reglas de estilo: ocultas con display:none y fijas con position:sticky (left = ancho de las de antes)
    function aplicar(r) {
        var sel = '#' + r.tabla.id + ' tr > :nth-child(';
        var cols = columnas(r);
        var posDe = {};
        cols.forEach(function (c) { posDe[c.n] = c.pos; });
        var css = r.ocultas.filter(function (n) { return posDe[n]; }).map(function (n) { return sel + posDe[n] + ') { display: none; }'; }).join('\n');
        var visibles = conNombre(r).filter(function (c) { return r.ocultas.indexOf(c.n) < 0; });
        var hasta = r.fijas > 0 && visibles.length ? visibles[Math.min(r.fijas, visibles.length) - 1].pos : 0;
        var izq = 0;
        cols.forEach(function (c) {
            if (c.pos > hasta || r.ocultas.indexOf(c.n) >= 0) return;
            css += '\n' + sel + c.pos + ') { position: sticky; left: ' + Math.round(izq) + 'px; z-index: 1; }'
                + '\n:where(' + sel + c.pos + ')) { background: var(--tarjeta); }'
                + '\n#' + r.tabla.id + ' thead tr > :nth-child(' + c.pos + ') { z-index: 3; }'
                + (c.pos === hasta ? '\n' + sel + c.pos + ') { box-shadow: inset -2px 0 0 var(--borde-2); }' : '');
            izq += c.th.getBoundingClientRect().width;
        });
        css += '\n#' + r.tabla.id + ' tr.an-grupo-rj > td { position: static; display: table-cell; }';
        marcarArrastrables(r);
        if (r.estilo.textContent !== css) r.estilo.textContent = css;
        r.tabla.classList.toggle('an-rejilla-ajustar', !!r.ajustar);
        r.tabla.classList.toggle('an-rejilla-alto', !!r.altoAuto);
        r.btnCols.querySelector('span').textContent = r.ocultas.length;
        r.btnFijas.querySelector('span').textContent = hasta ? visibles.filter(function (c) { return c.n <= hasta; }).length : 0;
        r.btnCols.classList.toggle('activo', r.ocultas.length > 0);
    }

    function cerrarPop() {
        if (pop) { pop.remove(); pop = null; }
        document.querySelectorAll('.an-rejilla-btns .an-menu:not(.an-menu-hijo), .an-menu-cont > .an-menu, .an-menu-rejilla').forEach(function (m) {
            m.hidden = true;
            if (m === ctx) return;
            var b = m.parentNode.querySelector('[aria-expanded]');
            if (b) b.setAttribute('aria-expanded', 'false');
        });
    }

    function abrirPop(boton, html, alClic) {
        cerrarPop();
        pop = document.createElement('div');
        pop.className = 'an-pop an-pop-rejilla';
        pop.innerHTML = html;
        document.body.appendChild(pop);
        var b = boton.getBoundingClientRect();
        pop.style.top = Math.min(b.bottom + 4, window.innerHeight - pop.offsetHeight - 8) + 'px';
        pop.style.left = Math.max(8, Math.min(b.right - pop.offsetWidth, window.innerWidth - pop.offsetWidth - 8)) + 'px';
        pop.addEventListener('change', alClic);
        pop.addEventListener('click', alClic);
        var primero = pop.querySelector('input');
        if (primero) primero.focus();
    }

    function popColumnas(r) {
        var html = '<b class="an-pop-titulo">Columnas visibles</b><div class="an-pop-lista">'
            + conNombre(r).map(function (c) {
                return '<label class="an-check"><input type="checkbox" data-col="' + c.n + '"' + (r.ocultas.indexOf(c.n) < 0 ? ' checked' : '') + '> ' + esc(c.texto) + '</label>';
            }).join('') + '</div><div class="an-pop-botones"><button type="button" class="an-btn an-mini" data-todas>Mostrar todas</button></div>';
        abrirPop(r.btnCols, html, function (e) {
            if (e.type === 'click' && e.target.closest('[data-todas]')) {
                r.ocultas = [];
                pop.querySelectorAll('[data-col]').forEach(function (i) { i.checked = true; });
            } else if (e.type === 'change' && e.target.dataset.col) {
                var n = +e.target.dataset.col;
                r.ocultas = r.ocultas.filter(function (x) { return x !== n; });
                if (!e.target.checked) {
                    if (conNombre(r).length - r.ocultas.length <= 1) { e.target.checked = true; return; }   // al menos una visible
                    r.ocultas.push(n);
                }
            } else return;
            escribir(r);
            aplicar(r);
        });
    }

    function popFijas(r) {
        var visibles = conNombre(r).filter(function (c) { return r.ocultas.indexOf(c.n) < 0; });
        var actual = Math.min(r.fijas, visibles.length);
        var html = '<b class="an-pop-titulo">Columnas fijas a la izquierda</b><div class="an-pop-lista">'
            + '<label class="an-check"><input type="radio" name="anFijas" value="0"' + (actual === 0 ? ' checked' : '') + '> Ninguna</label>'
            + visibles.map(function (c, i) {
                return '<label class="an-check"><input type="radio" name="anFijas" value="' + (i + 1) + '"' + (actual === i + 1 ? ' checked' : '') + '> '
                    + (i ? 'Hasta ' : '') + esc(c.texto) + ' <small class="an-ayuda">(' + (i + 1) + ')</small></label>';
            }).join('') + '</div>';
        abrirPop(r.btnFijas, html, function (e) {
            if (e.type !== 'change' || e.target.name !== 'anFijas') return;
            r.fijas = +e.target.value;
            escribir(r);
            aplicar(r);
        });
    }

    // Lo que se ve (columnas visibles y renglones pintados): { cols, filas } con el encabezado en filas[0]
    function datosVisibles(r) {
        var cols = conNombre(r).filter(function (c) { return r.ocultas.indexOf(c.n) < 0; });
        var filas = [cols.map(function (c) { return c.texto; })];
        Array.prototype.forEach.call(r.tabla.tBodies[0].rows, function (tr) {
            if (tr.classList.contains('an-vacio') || tr.cells.length < cols.length) return;
            filas.push(cols.map(function (c) {
                var td = tr.cells[c.pos - 1];
                if (!td) return '';
                var i = td.querySelector('input:not([type=checkbox]), select');
                var t = (i ? (i.tagName === 'SELECT' ? (i.selectedOptions[0] || {}).textContent || '' : i.value) : td.textContent).replace(/\s+/g, ' ').trim();
                var num = /^\$?\s?-?[\d,]+(\.\d+)?$/.test(t) ? Number(t.replace(/[$,\s]/g, '')) : NaN;
                return isNaN(num) || t === '' ? t : num;
            }));
        });
        return { cols: cols, filas: filas };
    }

    // Exporta lo que se ve a un .xlsx
    function exportar(r) {
        var d = datosVisibles(r), cols = d.cols, filas = d.filas;
        if (filas.length < 2) { AN.ui.aviso('No hay renglones para exportar.', 'error'); return; }
        var nombre = (r.cfg.archivo && r.cfg.archivo()) || r.nombre;
        var blob = window.XlsxSimple.crear({ nombre: nombre, anchos: cols.map(function (c) { return /descrip/i.test(c.texto) ? 50 : 16; }), filas: filas });
        window.XlsxSimple.descargar(blob, nombre.replace(/[\\\/:*?"<>|]+/g, ' ').trim() + '.xlsx');
    }

    // Exporta lo que se ve a PDF: arma una hoja imprimible (horizontal, encabezado repetido en cada página) y abre
    // el diálogo de impresión del navegador, donde se elige «Guardar como PDF»
    function exportarPdf(r) {
        var d = datosVisibles(r), filas = d.filas;
        if (filas.length < 2) { AN.ui.aviso('No hay renglones para exportar.', 'error'); return; }
        var nombre = ((r.cfg.archivo && r.cfg.archivo()) || r.nombre).replace(/[\\\/:*?"<>|]+/g, ' ').trim();
        var fmt = function (v) { return typeof v === 'number' ? v.toLocaleString('es-MX', { maximumFractionDigits: 6 }) : esc(v).replace(/\n/g, '<br>'); };
        var html = '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>' + esc(nombre) + '</title><style>'
            + '@page { size: landscape; margin: 12mm; }'
            + 'body { font: 10px/1.35 Arial, Helvetica, sans-serif; color: #000; margin: 0; }'
            + 'h1 { font-size: 14px; margin: 0 0 2px; } .fecha { color: #555; margin-bottom: 8px; }'
            + 'table { border-collapse: collapse; width: 100%; } thead { display: table-header-group; } tr { page-break-inside: avoid; }'
            + 'th, td { border: 1px solid #999; padding: 3px 5px; vertical-align: top; text-align: left; }'
            + 'th { background: #e6e6e6; -webkit-print-color-adjust: exact; print-color-adjust: exact; } td.num { text-align: right; white-space: nowrap; }'
            + '</style></head><body><h1>' + esc(nombre) + '</h1><div class="fecha">' + esc(new Date().toLocaleString('es-MX')) + '</div><table><thead><tr>'
            + filas[0].map(function (t) { return '<th>' + esc(t) + '</th>'; }).join('') + '</tr></thead><tbody>'
            + filas.slice(1).map(function (f) {
                return '<tr>' + f.map(function (v) { return '<td' + (typeof v === 'number' ? ' class="num"' : '') + '>' + fmt(v) + '</td>'; }).join('') + '</tr>';
            }).join('') + '</tbody></table></body></html>';
        var marco = document.createElement('iframe');
        marco.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
        document.body.appendChild(marco);
        var doc = marco.contentWindow.document;
        doc.open(); doc.write(html); doc.close();
        var titulo = document.title;
        document.title = nombre;   // nombre sugerido del archivo PDF
        setTimeout(function () {
            marco.contentWindow.focus();
            marco.contentWindow.print();
            setTimeout(function () { document.title = titulo; marco.remove(); }, 1000);
        }, 150);
    }

    // Pinta un menú: null = separador; { texto, accion, desactivado, marcado, atajo, sub: [...] }
    function pintarMenu(menu, acciones, pre) {
        pre = pre || '';
        menu.innerHTML = acciones.map(function (a, i) {
            if (!a) return '<div class="an-sep"></div>';
            var marca = a.marcado != null ? '<i class="an-menu-marca">' + (a.marcado ? '✓' : '') + '</i>' : '';
            var atajo = a.atajo ? '<small class="an-menu-atajo">' + esc(a.atajo) + '</small>' : '';
            if (a.sub) {
                return '<div class="an-menu-sub"><button type="button" role="menuitem" aria-haspopup="true" data-sub="' + pre + i + '">' + marca + '<span>' + esc(a.texto) + '</span><small class="an-menu-atajo">▸</small></button>'
                    + '<div class="an-menu an-menu-hijo" role="menu"></div></div>';
            }
            return '<button type="button" role="menuitem" data-accion="' + pre + i + '"' + (a.desactivado ? ' disabled' : '') + '>' + marca + '<span>' + esc(a.texto) + '</span>' + atajo + '</button>';
        }).join('');
        acciones.forEach(function (a, i) {
            if (a && a.sub) pintarMenu(menu.querySelector('[data-sub="' + pre + i + '"]').nextElementSibling, a.sub, pre + i + '.');
        });
    }
    function accionDe(acciones, ruta) {
        var a = null;
        String(ruta).split('.').forEach(function (k, n) { a = n ? (a && a.sub ? a.sub[+k] : null) : acciones[+k]; });
        return a;
    }

    // «Config. grid ▸» (como en Neodata): alto de fila automático, guardar y restablecer
    function configGrid(r) {
        return [
            { texto: 'Alto de fila automático', marcado: !!r.altoAuto, accion: function () { r.altoAuto = !r.altoAuto; escribir(r); aplicar(r); } },
            { texto: 'Guardar config. grid', accion: function () { escribir(r); AN.ui.aviso('Se guardó la configuración de la cuadrícula.', 'ok'); } },
            { texto: 'Restablecer config. grid', accion: function () { restablecer(r); } }
        ];
    }
    function restablecer(r) {
        try { localStorage.removeItem('acrineo.rejilla.' + r.nombre); } catch (e) { /* sin memoria */ }
        r.ocultas = (r.cfg.ocultas || []).slice();
        r.fijas = r.cfg.fijas || 0;
        r.ajustar = false;
        r.altoAuto = false;
        r.orden = null;
        r.agrupar = 0;
        reordenar(r);
        agrupar(r);
        aplicar(r);
        AN.ui.aviso('La cuadrícula quedó como al principio.', 'ok');
    }

    function abrirMenu(r) {
        var menu = r.btnMenu.parentNode.querySelector('.an-menu');
        if (!menu.hidden) { cerrarPop(); return; }
        cerrarPop();
        var extras = r.cfg.extras ? r.cfg.extras() : [];
        r.acciones = extras.concat([null,
            { texto: 'Ajustar', marcado: !!r.ajustar, accion: function () { r.ajustar = !r.ajustar; escribir(r); aplicar(r); } },
            { texto: 'Exportar a Excel', accion: function () { exportar(r); } }],
            r.cfg.trasExportar ? r.cfg.trasExportar() : [],
            [{ texto: 'Exportar PDF', accion: function () { if (r.cfg.exportarPdf) r.cfg.exportarPdf(); else exportarPdf(r); } }],
            r.cfg.limpiarFiltro ? [{ texto: 'Limpiar filtro', accion: r.cfg.limpiarFiltro, desactivado: r.cfg.hayFiltro ? !r.cfg.hayFiltro() : false }] : [], [null,
            { texto: 'Mostrar todas las columnas', accion: function () { r.ocultas = []; escribir(r); aplicar(r); }, desactivado: !r.ocultas.length },
            { texto: 'Quitar las columnas fijas', accion: function () { r.fijas = 0; escribir(r); aplicar(r); }, desactivado: !r.fijas },
            { texto: 'Config. grid', sub: configGrid(r) }]);
        if (r.acciones[0] === null) r.acciones.shift();
        pintarMenu(menu, r.acciones);
        menu.hidden = false;
        r.btnMenu.setAttribute('aria-expanded', 'true');
    }

    // Menú del clic derecho sobre una cuadrícula: las acciones que da la pantalla + «Config. grid ▸»
    var ctx = document.createElement('div'), ctxAcciones = [];
    ctx.className = 'an-menu an-menu-ctx an-menu-rejilla';
    ctx.setAttribute('role', 'menu');
    ctx.hidden = true;
    document.body.appendChild(ctx);
    ctx.addEventListener('click', function (e) {
        var b = e.target.closest('[data-accion]');
        if (!b || b.disabled) return;
        var a = accionDe(ctxAcciones, b.dataset.accion);
        cerrarPop();
        if (a && a.accion) a.accion();
    });
    function contextual(nombre, e, acciones) {
        var r = rejillas[nombre];
        e.preventDefault();
        cerrarPop();
        ctxAcciones = (acciones || []).slice();
        if (r && r.tabla) ctxAcciones = ctxAcciones.concat(ctxAcciones.length ? [null] : [], [{ texto: 'Config. grid', sub: configGrid(r) }]);
        pintarMenu(ctx, ctxAcciones);
        ctx.hidden = false;
        ctx.style.left = Math.max(8, Math.min(e.clientX, window.innerWidth - ctx.offsetWidth - 8)) + 'px';
        ctx.style.top = Math.max(8, Math.min(e.clientY, window.innerHeight - ctx.offsetHeight - 8)) + 'px';
        ctx.classList.toggle('an-menu-izq', ctx.getBoundingClientRect().right + 230 > window.innerWidth);
    }

    function preparar(cont) {
        var nombre = cont.dataset.rejilla, tabla = document.getElementById(cont.dataset.tabla);
        if (!tabla) return;
        var r = rejillas[nombre] = rejillas[nombre] || { nombre: nombre, cfg: {} };
        var guardado = leer(nombre);
        r.tabla = tabla;
        r.btnCols = cont.querySelector('[data-cols]');
        r.btnFijas = cont.querySelector('[data-fijas]');
        r.btnMenu = cont.querySelector('[data-menu]');
        r.ocultas = guardado && Array.isArray(guardado.ocultas) ? guardado.ocultas : (r.cfg.ocultas || []).slice();
        r.fijas = guardado && guardado.fijas != null ? +guardado.fijas : (r.cfg.fijas || 0);
        r.ajustar = !!(guardado && guardado.ajustar);
        r.altoAuto = !!(guardado && guardado.altoAuto);
        r.orden = guardado && Array.isArray(guardado.orden) ? guardado.orden : null;
        r.agrupar = guardado && guardado.agrupar ? +guardado.agrupar : 0;
        r.estilo = document.createElement('style');
        document.head.appendChild(r.estilo);
        r.btnCols.addEventListener('click', function (e) { e.stopPropagation(); if (pop && pop.dataset.de === 'cols-' + nombre) cerrarPop(); else { popColumnas(r); pop.dataset.de = 'cols-' + nombre; } });
        r.btnFijas.addEventListener('click', function (e) { e.stopPropagation(); if (pop && pop.dataset.de === 'fijas-' + nombre) cerrarPop(); else { popFijas(r); pop.dataset.de = 'fijas-' + nombre; } });
        r.btnMenu.addEventListener('click', function (e) { e.stopPropagation(); abrirMenu(r); });
        r.btnMenu.parentNode.querySelector('.an-menu').addEventListener('click', function (e) {
            var b = e.target.closest('[data-accion]');
            if (!b) return;
            if (b.disabled) return;
            var a = accionDe(r.acciones, b.dataset.accion);
            cerrarPop();
            if (a && a.accion) a.accion();
        });
        // Los anchos cambian al pintar renglones o al cambiar el tamaño: se recalculan las posiciones de las fijas
        // (y al pintar se reordenan las columnas y se agrupa, si el usuario lo eligió)
        var pronto = AN.ui.retrasar(function () { columnas(r); reordenar(r); agrupar(r); aplicar(r); }, 60);
        if (window.ResizeObserver) new ResizeObserver(pronto).observe(tabla);
        new MutationObserver(pronto).observe(tabla.tBodies[0], { childList: true });
        new MutationObserver(pronto).observe(tabla.tHead, { childList: true, subtree: true });
        prepararArrastre(r);
        columnas(r);
        reordenar(r);
        agrupar(r);
        aplicar(r);
    }

    document.addEventListener('click', function (e) {
        if (pop && !pop.contains(e.target)) cerrarPop();
        else if (!pop && !e.target.closest('.an-menu-cont, .an-menu-rejilla')) cerrarPop();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && (pop || !ctx.hidden || document.querySelector('.an-menu-cont > .an-menu:not([hidden])'))) cerrarPop(); });
    window.addEventListener('resize', function () { if (pop) cerrarPop(); });

    AN.rejilla = {
        opciones: function (nombre, cfg) {
            var r = rejillas[nombre] = rejillas[nombre] || { nombre: nombre, cfg: {} };
            r.cfg = Object.assign(r.cfg, cfg);
            // Valores por omisión si el usuario nunca los ha cambiado
            if (r.tabla && !leer(nombre)) { r.ocultas = (cfg.ocultas || r.ocultas || []).slice(); if (cfg.fijas != null) r.fijas = cfg.fijas; aplicar(r); }
        },
        cerrar: cerrarPop,
        contextual: contextual,
        exportar: function (nombre) { if (rejillas[nombre]) exportar(rejillas[nombre]); }
    };
    document.querySelectorAll('[data-rejilla]').forEach(preparar);
})(window.AcriNeo = window.AcriNeo || {});
