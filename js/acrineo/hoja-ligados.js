// ACRINEO · Ventana «Facturas y Easy-Glass» del presupuesto (botón junto a Detalle): lo que tiene ligado (facturas y
// pedidos de Microsip, presupuestos de Easy-Glass) con el resumen contra el precio de venta, y la búsqueda para ligar
// más (la misma de Asignar Cotización de Obras). includes/acrineo/vistas/ligados.php · includes/acrineo/ligados.php
(function (AN) {
    'use strict';

    var H = AN.hoja;
    var $ = function (id) { return document.getElementById(id); };
    var dlg = $('anLigados');
    if (!H || !dlg) return;
    var esc = AN.ui.esc, dinero = AN.ui.dinero;
    var cfg = window.ACRINEO || {};
    var puede = !!(cfg.permisos && cfg.permisos['presupuestos.documentos']);
    var URL = 'api/acrineo/presupuestos.php';
    var url = function (p) { return AN.api.url(URL, Object.assign({ id: H.id, recurso: 'ligados' }, p || {})); };
    var resultados = [];
    var busqueda = null;
    var CLASE = { 'Factura Microsip': 'fac', 'Pedido Microsip': 'ped', 'Easy-Glass': 'eg', 'Compra Microsip': 'com', 'Nota manual': 'man' };
    var MAX = (cfg.docMaxMb || 4) * 1024 * 1024;
    var ultimo = null;   // última respuesta de la lista (renglones y archivos)

    function estado(t, tipo) { var e = $('anLgEstado'); e.textContent = t || ''; e.className = 'an-estado' + (tipo ? ' ' + tipo : ''); }
    function origen(o) { return '<span class="an-lg-origen ' + (CLASE[o] || '') + '">' + esc(o) + '</span>'; }
    function fecha(f) { return esc(AN.ui.fechaCorta(String(f || '').slice(0, 10))); }
    var corto = AN.ui.folioCorto;   // EG0000270 → EG270 (solo al mostrarlo; se guarda completo)

    function pintarResumen(r) {
        var dif = r.por_facturar;
        $('anLgResumen').innerHTML = [
            ['Precio de venta', dinero(r.precio_venta), 'sin IVA'],
            ['Precio con IVA', dinero(r.precio_con_iva), r.iva_pct + ' %'],
            ['Facturado', dinero(r.facturado), 'con IVA · ' + r.avance_pct.toFixed(1) + ' % del precio', 'fac'],
            [dif >= 0 ? 'Por facturar' : 'Facturado de más', dinero(Math.abs(dif)), 'con IVA', dif >= 0 ? '' : 'mas'],
            ['Pedidos Microsip', dinero(r.pedidos), '', 'ped'],
            ['Presupuestos Easy-Glass', dinero(r.easyglass), '', 'eg'],
            ['Comprado (Microsip)', dinero(r.comprado || 0), r.costo_directo ? ((r.comprado || 0) / r.costo_directo * 100).toFixed(1) + ' % del costo directo' : 'compras a proveedores', 'com'],
            ['Notas y mano de obra', dinero(r.manual || 0), 'Gasto total ' + dinero((r.comprado || 0) + (r.manual || 0))
                + (r.costo_directo ? ' · ' + (((r.comprado || 0) + (r.manual || 0)) / r.costo_directo * 100).toFixed(1) + ' % del costo directo' : ''), 'man']
        ].map(function (c) {
            return '<div class="an-lg-dato ' + (c[3] || '') + '"><span>' + esc(c[0]) + '</span><b>' + esc(c[1]) + '</b>' + (c[2] ? '<small>' + esc(c[2]) + '</small>' : '') + '</div>';
        }).join('');
    }

    function pintarLigados(d) {
        ultimo = d;
        pintarResumen(d.resumen);
        pintarArchivos(d);
        var tb = $('anLgFilas');
        if (!d.disponible) { tb.innerHTML = '<tr class="an-vacio"><td colspan="9">Falta aplicar la migración 034 para poder ligar facturas y folios.</td></tr>'; return; }
        if (!d.filas.length) { tb.innerHTML = '<tr class="an-vacio"><td colspan="9">Todavía no hay facturas ni folios ligados. Búscalos abajo o agrega una nota a mano.</td></tr>'; return; }
        tb.innerHTML = d.filas.map(function (f) {
            var clip = f.archivos ? ' <button type="button" class="an-lg-clip" data-ver-de="' + f.id + '" title="Ver sus archivos">📎' + f.archivos + '</button>' : '';
            var editable = puede && f.origen === 'Nota manual';
            return '<tr data-lg-fila="' + f.id + '"' + (editable ? ' class="an-lg-editable" title="Triple clic para corregir la nota o subirle su PDF"' : '') + '><td>' + origen(f.origen) + '</td><td><b title="' + esc(f.folio) + '">' + esc(corto(f.folio)) + '</b>' + clip + (f.folio_easy ? '<small class="an-ayuda"> · ' + esc(corto(f.folio_easy)) + '</small>' : '') + '</td>'
                + '<td>' + fecha(f.fecha) + '</td><td>' + esc(f.cliente || '') + '</td><td class="an-lg-det" title="' + esc(f.detalle || '') + '">' + esc(f.detalle || '') + '</td>'
                + '<td class="num">' + dinero(f.total) + (f.moneda && f.moneda !== 'MN' && f.moneda !== 'MXN' ? ' <small>' + esc(f.moneda) + '</small>' : '') + '</td>'
                + '<td>' + esc(f.estatus || '') + (f.tambien_en ? '<small class="an-lg-tambien">También en ' + esc(f.tambien_en) + '</small>' : '') + '</td>'
                + '<td><small>' + esc(f.ligo || '') + '<br>' + fecha(f.ligado_el) + '</small></td>'
                + '<td>' + (puede ? '<button type="button" class="an-btn an-mini an-icono" data-quitar="' + f.id + '" title="Quitar de este presupuesto" aria-label="Quitar ' + esc(f.folio) + '">' + '×' + '</button>' : '') + '</td></tr>';
        }).join('');
    }

    // ----- Archivos del presupuesto -----

    function tamano(n) { return n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }
    function urlArchivo(a, modo) { return url({ archivo: a.id, modo: modo }); }

    function pintarArchivos(d) {
        var sec = $('anLgArchSec');
        sec.hidden = !d.archivos_disponible;
        $('anLgManualSec').hidden = !puede || !d.archivos_disponible;
        if (!d.archivos_disponible) return;
        $('anLgArchBarra').hidden = !puede;
        // «de»: general o uno de los renglones ligados
        var sel = $('anLgArchLigado'), antes = sel.value;
        sel.innerHTML = '<option value="">General del presupuesto</option>' + d.filas.map(function (f) {
            return '<option value="' + f.id + '">' + esc(f.origen + ' ' + corto(f.folio) + (f.cliente ? ' · ' + f.cliente : '')) + '</option>';
        }).join('');
        if (antes && sel.querySelector('option[value="' + antes + '"]')) sel.value = antes;
        var tb = $('anLgArchivos');
        if (!d.archivos.length) { tb.innerHTML = '<tr class="an-vacio"><td colspan="5">Sin archivos. Sube facturas en PDF, fotos de notas, Excel o XML' + (puede ? ' (botón «Subir archivos…» o arrástralos aquí).' : '.') + '</td></tr>'; return; }
        tb.innerHTML = d.archivos.map(function (a) {
            return '<tr data-arch-de="' + (a.ligado_id || '') + '"><td><button type="button" class="an-lg-arch-nom" data-arch-ver="' + a.id + '" title="' + (a.en_linea ? 'Ver' : 'Descargar') + '">' + esc(a.nombre_original) + '</button></td>'
                + '<td>' + (a.ligado_id ? esc(a.ligado_origen + ' ' + corto(a.ligado_folio)) : '<span class="an-ayuda">General</span>') + '</td>'
                + '<td class="num">' + tamano(a.tamano) + '</td><td><small>' + esc(a.uploaded_by || '') + '<br>' + fecha(a.created_at) + '</small></td>'
                + '<td><button type="button" class="an-btn an-mini an-icono" data-arch-bajar="' + a.id + '" title="Descargar" aria-label="Descargar ' + esc(a.nombre_original) + '">⭳</button>'
                + (puede ? ' <button type="button" class="an-btn an-mini an-icono" data-arch-quitar="' + a.id + '" title="Eliminar archivo" aria-label="Eliminar ' + esc(a.nombre_original) + '">×</button>' : '') + '</td></tr>';
        }).join('');
    }

    function archivo(id) { return ((ultimo && ultimo.archivos) || []).filter(function (a) { return a.id === id; })[0]; }

    function verArchivo(id, bajar) {
        var a = archivo(id);
        if (!a) return;
        if (a.en_linea && !bajar) { window.open(urlArchivo(a, 'ver'), '_blank', 'noopener'); return; }
        var l = document.createElement('a');
        l.href = urlArchivo(a, 'descargar');
        l.download = a.nombre_original;
        document.body.appendChild(l);
        l.click();
        l.remove();
    }

    async function quitarArchivo(id) {
        var a = archivo(id);
        if (!a || !(await AN.ui.confirmar({ titulo: 'Eliminar archivo', mensaje: '¿Eliminar «' + a.nombre_original + '» del presupuesto?', aceptar: 'Eliminar', peligro: true }))) return;
        try { pintarLigados(await AN.api.del(url({ archivo: id }))); estado('Archivo eliminado.', 'ok'); }
        catch (e) { estado(e.message, 'error'); }
    }

    // Las fotos del celular suelen pesar más de lo que acepta el servidor: se reducen a 2400 px en JPEG
    function reducir(f) {
        if (!/^image\/(jpeg|png|webp)$/.test(f.type) || f.size <= 2.5 * 1024 * 1024) return Promise.resolve(f);
        return new Promise(function (ok) {
            var img = new Image(), u = window.URL.createObjectURL(f);
            img.onload = function () {
                var k = Math.min(1, 2400 / Math.max(img.width, img.height));
                var c = document.createElement('canvas');
                c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
                c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                window.URL.revokeObjectURL(u);
                c.toBlob(function (b) {
                    ok(b && b.size < f.size ? new File([b], f.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }) : f);
                }, 'image/jpeg', 0.85);
            };
            img.onerror = function () { window.URL.revokeObjectURL(u); ok(f); };
            img.src = u;
        });
    }

    // Sube uno por uno (el servidor acepta hasta 4 MB por petición). ligado: id del renglón o '' (general)
    async function subirArchivos(lista, ligado) {
        lista = Array.prototype.slice.call(lista || []);
        var bien = 0;
        for (var i = 0; i < lista.length; i++) {
            var f = await reducir(lista[i]);
            if (f.size > MAX) { estado('«' + f.name + '» pesa más de ' + (MAX / 1048576) + ' MB.', 'error'); continue; }
            if (!f.size) { estado('«' + f.name + '» está vacío.', 'error'); continue; }
            estado('Subiendo ' + f.name + (lista.length > 1 ? ' (' + (i + 1) + ' de ' + lista.length + ')' : '') + '…', 'info');
            var datos = new FormData();
            datos.append('archivo', f, f.name);
            if (ligado) datos.append('ligado', ligado);
            try { pintarLigados(await AN.api.post(url(), datos)); bien++; }
            catch (e) { estado(f.name + ': ' + e.message, 'error'); return false; }
        }
        if (bien) estado(bien === 1 ? 'Archivo guardado.' : bien + ' archivos guardados.', 'ok');
        return bien === lista.length;
    }

    // Lleva a los archivos de un renglón y los resalta
    function verArchivosDe(id) {
        $('anLgArchSec').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        dlg.querySelectorAll('#anLgArchivos tr').forEach(function (tr) { tr.classList.toggle('an-lg-resaltar', tr.dataset.archDe === String(id)); });
        setTimeout(function () { dlg.querySelectorAll('.an-lg-resaltar').forEach(function (tr) { tr.classList.remove('an-lg-resaltar'); }); }, 2500);
    }

    // ----- Nota capturada a mano -----

    var editando = null;   // id de la nota a mano que se está corrigiendo (triple clic en su renglón)

    function limpiarManual() {
        var fm = $('anLgManual');
        fm.reset();
        $('anLgMFecha').value = AN.ui.hoy();
        editando = null;
        $('anLgMTitulo').textContent = 'Agregar nota o gasto a mano';
        $('anLgMBoton').textContent = 'Agregar';
        $('anLgMCancelar').hidden = true;
        dlg.querySelectorAll('.an-lg-editando').forEach(function (tr) { tr.classList.remove('an-lg-editando'); });
    }

    // Triple clic en una nota a mano: sus datos pasan al formulario para corregirlos o subirle su foto o PDF
    function editarManual(id) {
        var f = ((ultimo && ultimo.filas) || []).filter(function (x) { return x.id === id; })[0];
        if (!f || f.origen !== 'Nota manual' || !puede) return;
        limpiarManual();
        editando = id;
        var fm = $('anLgManual');
        fm.elements.categoria.value = f.estatus || 'Material';
        fm.elements.folio.value = f.folio || '';
        fm.elements.fecha.value = String(f.fecha || '').slice(0, 10) || AN.ui.hoy();
        fm.elements.proveedor.value = f.cliente || '';
        fm.elements.detalle.value = f.detalle || '';
        fm.elements.total.value = (Number(f.total) || 0).toFixed(2);
        $('anLgMTitulo').textContent = 'Corregir nota ' + corto(f.folio);
        $('anLgMBoton').textContent = 'Guardar cambios';
        $('anLgMCancelar').hidden = false;
        var tr = dlg.querySelector('tr[data-lg-fila="' + id + '"]');
        if (tr) tr.classList.add('an-lg-editando');
        var sec = $('anLgManualSec');
        sec.open = true;
        sec.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        $('anLgMDet').focus();
        estado('Corrige los datos o elige su foto o PDF y presiona «Guardar cambios».', 'info');
    }

    async function agregarManual(e) {
        e.preventDefault();
        var fm = $('anLgManual');
        var datos = { manual: 1 };
        if (editando) datos.editar = editando;
        ['categoria', 'folio', 'fecha', 'proveedor', 'detalle', 'total'].forEach(function (k) { datos[k] = fm.elements[k].value; });
        var total = Number(String(datos.total).replace(/[,$\s]/g, ''));
        if (!datos.detalle.trim()) { estado('Escribe la descripción de la nota.', 'error'); $('anLgMDet').focus(); return; }
        if (!(total > 0)) { estado('Escribe el total de la nota.', 'error'); $('anLgMTotal').focus(); return; }
        datos.total = total;
        var archivos = $('anLgMArch').files;
        var corrige = !!editando;
        estado(corrige ? 'Guardando la nota…' : 'Agregando nota…', 'info');
        try {
            var r = await AN.api.post(url(), datos);
            pintarLigados(r);
            var folio = (r.filas.filter(function (f) { return f.id === r.nuevo; })[0] || {}).folio || '';
            var lista = Array.prototype.slice.call(archivos);
            var todos = !lista.length || await subirArchivos(lista, r.nuevo);
            limpiarManual();
            if (todos) estado('Nota ' + corto(folio) + (corrige ? ' guardada' : ' agregada') + (lista.length ? ' con su archivo.' : '.'), 'ok');
        } catch (er) { estado(er.message, 'error'); }
    }

    async function cargar() {
        try { pintarLigados(await AN.api.get(url())); estado(''); }
        catch (e) { estado(e.message, 'error'); }
    }

    function pintarResultados() {
        var tb = $('anLgResultados');
        if (!resultados.length) { tb.innerHTML = '<tr class="an-vacio"><td colspan="8">Sin coincidencias en Microsip (facturas, pedidos y compras) ni en Easy-Glass.</td></tr>'; return; }
        tb.innerHTML = resultados.map(function (f, i) {
            var boton = f.ligado ? '<span class="an-lg-ya">Ligado</span>'
                : puede ? '<button type="button" class="an-btn an-primario an-mini" data-ligar="' + i + '">Ligar</button>' : '';
            return '<tr' + (f.exacto ? ' class="an-lg-exacto"' : '') + '><td>' + origen(f.origen) + '</td><td><b title="' + esc(f.folio) + '">' + esc(corto(f.folio)) + '</b></td><td>' + fecha(f.fecha) + '</td>'
                + '<td>' + esc(f.cliente || '') + '</td><td class="an-lg-det" title="' + esc(f.detalle || '') + '">' + esc(f.detalle || '') + '</td>'
                + '<td class="num">' + dinero(f.total) + '</td><td>' + esc(f.estatus || '') + (f.tambien_en ? '<small class="an-lg-tambien">Ya está en ' + esc(f.tambien_en) + '</small>' : '') + '</td>'
                + '<td>' + boton + '</td></tr>';
        }).join('');
    }

    var buscar = AN.ui.retrasar(async function () {
        var q = $('anLgQ').value.trim();
        if (busqueda) busqueda.abort();
        if (q.length < 2) { resultados = []; $('anLgResultados').innerHTML = '<tr class="an-vacio"><td colspan="8">Escribe al menos 2 letras o números.</td></tr>'; return; }
        busqueda = new AbortController();
        estado('Buscando «' + q + '» en Microsip y Easy-Glass…', 'info');
        try {
            var r = await AN.api.get(url({ q: q }), { signal: busqueda.signal });
            resultados = r.filas;
            pintarResultados();
            estado(r.aviso || '', r.aviso ? 'error' : '');
        } catch (e) { if (e.name !== 'AbortError') estado(e.message, 'error'); }
    }, 350);

    async function ligar(i) {
        var f = resultados[i];
        if (!f) return;
        if (f.tambien_en && !(await AN.ui.confirmar({
            titulo: 'Ese folio ya está en otro presupuesto',
            mensaje: f.origen + ' ' + corto(f.folio) + ' ya está ligado a ' + f.tambien_en + '.\n\n¿Ligarlo también a este presupuesto?',
            aceptar: 'Ligar también'
        }))) return;
        estado('Ligando ' + corto(f.folio) + '…', 'info');
        try {
            var r = await AN.api.post(url(), f);
            f.ligado = true;
            pintarLigados(r);
            pintarResultados();
            estado(f.origen + ' ' + corto(f.folio) + ' ligado.', 'ok');
        } catch (e) { estado(e.message, 'error'); }
    }

    async function quitar(id) {
        var f = ((ultimo && ultimo.filas) || []).filter(function (x) { return x.id === id; })[0];
        if (!f) return;
        var folio = corto(f.folio);
        var manual = f.origen === 'Nota manual';
        var mensaje = manual
            ? '¿Quitar la nota ' + folio + ' (' + dinero(f.total) + ') de este presupuesto? Se borra la captura' + (f.archivos ? '; sus archivos se quedan como generales del presupuesto.' : '.')
            : '¿Quitar ' + folio + ' de este presupuesto? La factura o el folio no se borra de Microsip ni de Easy-Glass.';
        if (!(await AN.ui.confirmar({ titulo: manual ? 'Quitar nota' : 'Quitar folio', mensaje: mensaje, aceptar: 'Quitar', peligro: true }))) return;
        try {
            var r = await AN.api.del(url({ ligado: id }));
            pintarLigados(r);
            resultados.forEach(function (x) { if (r.filas.every(function (l) { return l.origen !== x.origen || l.folio.toUpperCase() !== String(x.folio).toUpperCase(); })) x.ligado = false; });
            if (resultados.length) pintarResultados();
            estado(folio + ' quitado.', 'ok');
        } catch (e) { estado(e.message, 'error'); }
    }

    function abrir() {
        $('anLgBuscarSec').hidden = !puede;
        $('anLgFilas').innerHTML = '<tr class="an-vacio"><td colspan="9">Cargando…</td></tr>';
        $('anLgResumen').innerHTML = '';
        $('anLgArchivos').innerHTML = '<tr class="an-vacio"><td colspan="5">Cargando…</td></tr>';
        $('anLgArchLigado').value = '';
        limpiarManual();
        estado('');
        dlg.showModal();
        cargar();
        if (puede) {
            AN.api.get(url({ precargar: 1 })).catch(function () {});   // deja listo el índice de facturas de Microsip
            $('anLgQ').focus();
        }
    }

    $('anLgQ').addEventListener('input', buscar);
    dlg.addEventListener('click', function (e) {
        if (e.detail === 3) {   // triple clic en una nota a mano: corregirla
            var tr = e.target.closest('tr[data-lg-fila]');
            if (tr && !e.target.closest('button')) { window.getSelection && window.getSelection().removeAllRanges(); editarManual(+tr.dataset.lgFila); return; }
        }
        var b = e.target.closest('[data-ligar]');
        if (b) { ligar(+b.dataset.ligar); return; }
        b = e.target.closest('[data-quitar]');
        if (b) { quitar(+b.dataset.quitar); return; }
        b = e.target.closest('[data-arch-ver]');
        if (b) { verArchivo(+b.dataset.archVer, false); return; }
        b = e.target.closest('[data-arch-bajar]');
        if (b) { verArchivo(+b.dataset.archBajar, true); return; }
        b = e.target.closest('[data-arch-quitar]');
        if (b) { quitarArchivo(+b.dataset.archQuitar); return; }
        b = e.target.closest('[data-ver-de]');
        if (b) { verArchivosDe(+b.dataset.verDe); return; }
        if (e.target.closest('[data-lg-cerrar]')) dlg.close();
    });

    // Tipos de nota (Material, Mano de obra, Otro gasto)
    ['Material', 'Mano de obra', 'Otro gasto'].forEach(function (c) {
        var o = document.createElement('option');
        o.value = o.textContent = c;
        $('anLgMCat').appendChild(o);
    });
    $('anLgManual').addEventListener('submit', agregarManual);
    $('anLgMCancelar').addEventListener('click', function () { limpiarManual(); estado(''); });
    $('anLgArchInput').addEventListener('change', function () {
        var l = Array.prototype.slice.call(this.files);
        this.value = '';
        subirArchivos(l, $('anLgArchLigado').value);
    });
    $('anLgArchBarra').querySelector('label[role=button]').addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $('anLgArchInput').click(); }
    });
    // Arrastrar archivos a la sección
    var zona = $('anLgArchSec');
    ['dragenter', 'dragover'].forEach(function (t) {
        zona.addEventListener(t, function (e) {
            if (!puede || !e.dataTransfer || Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') < 0) return;
            e.preventDefault();
            zona.classList.add('an-lg-soltar');
        });
    });
    zona.addEventListener('dragleave', function (e) { if (!zona.contains(e.relatedTarget)) zona.classList.remove('an-lg-soltar'); });
    zona.addEventListener('drop', function (e) {
        zona.classList.remove('an-lg-soltar');
        if (!puede || !e.dataTransfer || !e.dataTransfer.files.length) return;
        e.preventDefault();
        subirArchivos(e.dataTransfer.files, $('anLgArchLigado').value);
    });
    $('anHojaLigados').addEventListener('click', abrir);
    AN.hojaLigados = { abrir: abrir };
})(window.AcriNeo = window.AcriNeo || {});
