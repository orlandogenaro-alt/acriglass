// ACRINEO · página del reporte (acrineo-reporte.php): «Diseñar» y exportar a Word y PowerPoint.
// Diseñar: título, letra, hoja vertical u horizontal, encabezado de la empresa, datos del presupuesto y (en los reportes
// de tabla) qué columnas salen. Se recuerda por tipo de reporte en el navegador y se respeta al imprimir y al exportar.
// Word: la misma hoja como documento .doc (Word lo abre y se puede editar). PowerPoint: un .pptx con una diapositiva de
// portada y las tablas del reporte, hasta 12 renglones por diapositiva. ?word=1 / ?pptx=1 lo bajan al cargar.
(function () {
    'use strict';

    var r = window.ACRINEO_REPORTE;
    var main = document.querySelector('main.rp');
    if (!r || !main) return;
    var $ = function (id) { return document.getElementById(id); };
    var CLAVE = 'acrineo.reporte.diseno.' + r.tipo;
    var h1 = main.querySelector('.rp-titulo');
    var tituloOriginal = h1 ? h1.textContent : r.titulo;
    var columnas = r.tabla ? r.tabla.columnas.map(function (c) { return c[0]; }) : [];
    var estiloPagina = document.createElement('style');
    document.head.appendChild(estiloPagina);

    function leer() { try { return JSON.parse(localStorage.getItem(CLAVE)) || {}; } catch (e) { return {}; } }
    function guardar(d) { try { localStorage.setItem(CLAVE, JSON.stringify(d)); } catch (e) { /* sin memoria */ } }
    function diseno() {
        var d = leer();
        return { titulo: d.titulo || '', letra: d.letra || '10', hoja: d.hoja || 'vertical', encabezado: d.encabezado !== false, datos: d.datos !== false, ocultas: d.ocultas || [] };
    }

    function aplicar() {
        var d = diseno();
        if (h1) h1.textContent = d.titulo || tituloOriginal;
        main.style.fontSize = d.letra + 'px';
        main.classList.toggle('rp-horizontal', d.hoja === 'horizontal');
        estiloPagina.textContent = d.hoja === 'horizontal' ? '@page { size: letter landscape; }' : '';
        main.classList.toggle('rp-sin-encabezado', !d.encabezado);
        main.classList.toggle('rp-sin-datos', !d.datos);
        main.querySelectorAll('[data-col]').forEach(function (c) { c.classList.toggle('rp-col-oculta', d.ocultas.indexOf(+c.dataset.col) >= 0); });
        main.querySelectorAll('.rp-generica col').forEach(function (c, i) { c.style.display = d.ocultas.indexOf(i) >= 0 ? 'none' : ''; });
    }

    function pintarDisenador() {
        var d = diseno();
        $('rpDTitulo').value = d.titulo;
        $('rpDTitulo').placeholder = tituloOriginal;
        $('rpDLetra').value = d.letra;
        $('rpDHoja').value = d.hoja;
        $('rpDEncabezado').checked = d.encabezado;
        $('rpDDatos').checked = d.datos;
        if ($('rpDColumnas')) {
            $('rpDColumnas').innerHTML = columnas.map(function (t, i) {
                return '<label class="rp-check"><input type="checkbox" data-dcol="' + i + '"' + (d.ocultas.indexOf(i) < 0 ? ' checked' : '') + '> ' + t.replace(/[<>&]/g, '') + '</label>';
            }).join('');
        }
    }
    function leerDisenador() {
        var ocultas = [];
        document.querySelectorAll('[data-dcol]').forEach(function (c) { if (!c.checked) ocultas.push(+c.dataset.dcol); });
        if (columnas.length && ocultas.length >= columnas.length) ocultas.pop();   // al menos una columna
        guardar({ titulo: $('rpDTitulo').value.trim(), letra: $('rpDLetra').value, hoja: $('rpDHoja').value,
                  encabezado: $('rpDEncabezado').checked, datos: $('rpDDatos').checked, ocultas: ocultas });
        aplicar();
    }

    var panel = $('rpDisenador');
    if (panel) {
        $('rpDisenar').addEventListener('click', function () {
            panel.hidden = !panel.hidden;
            this.setAttribute('aria-expanded', String(!panel.hidden));
            if (!panel.hidden) pintarDisenador();
        });
        panel.addEventListener('input', leerDisenador);
        panel.addEventListener('change', leerDisenador);
        $('rpDRestablecer').addEventListener('click', function () { try { localStorage.removeItem(CLAVE); } catch (e) { /* sin memoria */ } pintarDisenador(); aplicar(); });
    }
    aplicar();

    // ---------- Lo visible del reporte (para Word y PowerPoint) ----------
    function visible(el) { return el.offsetParent !== null || getComputedStyle(el).display !== 'none'; }
    function nombreArchivo(ext) {
        var e = r.encabezado || {};
        return ((h1 ? h1.textContent : r.titulo) + ' ' + (e.codigo || '') + (e.nombre ? ' ' + e.nombre : '')).replace(/[\\\/:*?"<>|]+/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 120) + '.' + ext;
    }
    function bajar(blob, nombre) {
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = nombre;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 60000);
    }

    // ---------- Word ----------
    function word() {
        var copia = main.cloneNode(true);
        // Quita lo oculto (Word no aplica bien las clases) y deja rutas absolutas en las imágenes
        var originales = main.querySelectorAll('*'), copias = copia.querySelectorAll('*'), quitar = [];
        for (var i = 0; i < originales.length; i++) if (!visible(originales[i]) && originales[i].tagName !== 'COL') quitar.push(copias[i]);
        quitar.forEach(function (n) { if (n.parentNode) n.parentNode.removeChild(n); });
        copia.querySelectorAll('img').forEach(function (img) { img.src = new URL(img.getAttribute('src'), location.href).href; });
        var css = '';
        Array.prototype.forEach.call(document.styleSheets, function (s) {
            try { Array.prototype.forEach.call(s.cssRules, function (x) { if (!/^@media print|^@page/.test(x.cssText)) css += x.cssText + '\n'; }); } catch (e) { /* hoja de otro origen */ }
        });
        var color = getComputedStyle(main).getPropertyValue('--rp-color') || '#000';
        css = css.replace(/var\(--rp-color[^)]*\)/g, color.trim() || '#000');
        var html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">'
            + '<head><meta charset="utf-8"><title>' + document.title + '</title><style>' + css
            + '\nbody{background:#fff;font-family:Arial,sans-serif;font-size:' + (main.style.fontSize || '10px') + '} .rp{width:auto;margin:0;padding:0;box-shadow:none}'
            + (main.classList.contains('rp-horizontal') ? '\n@page Section1{size:11in 8.5in;mso-page-orientation:landscape;margin:.5in} div.Section1{page:Section1}' : '\n@page Section1{size:8.5in 11in;margin:.5in} div.Section1{page:Section1}')
            + '</style></head><body><div class="Section1">' + copia.outerHTML + '</div></body></html>';
        bajar(new Blob(['﻿', html], { type: 'application/msword' }), nombreArchivo('doc'));
    }

    // ---------- HTML (como Neodata «Guardar como HTML»): una página que se abre sola, con estilos e imágenes dentro ----------
    function aDatos(src) {
        return fetch(src).then(function (res) { return res.blob(); }).then(function (b) {
            return new Promise(function (ok) { var fr = new FileReader(); fr.onload = function () { ok(fr.result); }; fr.onerror = function () { ok(src); }; fr.readAsDataURL(b); });
        }).catch(function () { return src; });
    }
    async function html() {
        var boton = $('rpHtml');
        if (boton) boton.disabled = true;
        try {
            var copia = main.cloneNode(true);
            var originales = main.querySelectorAll('*'), copias = copia.querySelectorAll('*'), quitar = [];
            for (var i = 0; i < originales.length; i++) if (!visible(originales[i]) && originales[i].tagName !== 'COL') quitar.push(copias[i]);
            quitar.forEach(function (n) { if (n.parentNode) n.parentNode.removeChild(n); });
            copia.querySelectorAll('[contenteditable]').forEach(function (n) { n.removeAttribute('contenteditable'); });
            await Promise.all(Array.prototype.map.call(copia.querySelectorAll('img'), function (img) {
                return aDatos(new URL(img.getAttribute('src'), location.href).href).then(function (d) { img.setAttribute('src', d); });
            }));
            var css = '';
            Array.prototype.forEach.call(document.styleSheets, function (s) {
                try { Array.prototype.forEach.call(s.cssRules, function (x) { css += x.cssText + '\n'; }); } catch (e) { /* hoja de otro origen */ }
            });
            var doc = '<!DOCTYPE html>\n<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">'
                + '<title>' + xml(document.title) + '</title><style>' + css + '\nbody{background:#f3f4f6} .rp-barra,.rp-disenador{display:none!important}</style></head><body>'
                + copia.outerHTML + '</body></html>';
            bajar(new Blob([doc], { type: 'text/html;charset=utf-8' }), nombreArchivo('html'));
        } finally { if (boton) boton.disabled = false; }
    }

    // ---------- PowerPoint ----------
    function xml(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }).replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, ''); }
    function texto(el) { return (el.textContent || '').replace(/\s+/g, ' ').trim(); }

    // Tablas visibles del reporte → [{ titulo, encabezado: [..], filas: [[..]], numericas: [bool] }]
    function tablas() {
        var lista = [];
        main.querySelectorAll('table.rp-tabla').forEach(function (t) {
            if (!visible(t)) return;
            var ths = Array.prototype.filter.call(t.querySelectorAll('thead tr.rp-cols th'), visible);
            var enc = ths.map(texto);
            var sub = t.querySelector('.rp-ap-concepto');
            var titulo = sub ? texto(sub).slice(0, 140) : '';
            var filas = [], numericas = enc.map(function () { return false; });
            t.querySelectorAll('tbody tr').forEach(function (tr) {
                if (!visible(tr)) return;
                var tds = Array.prototype.filter.call(tr.children, visible);
                if (!tds.length) return;
                if (tds.length === 1 && enc.length > 1) { filas.push({ grupo: texto(tds[0]) }); return; }
                var celdas = [];
                tds.forEach(function (td) {
                    var n = +(td.colSpan || 1);
                    if (td.classList.contains('num')) numericas[celdas.length] = true;
                    celdas.push(texto(td));
                    for (var k = 1; k < n; k++) celdas.push('');
                });
                filas.push(celdas.slice(0, enc.length || celdas.length));
            });
            if (filas.length) lista.push({ titulo: titulo, encabezado: enc, filas: filas, numericas: numericas });
        });
        return lista;
    }

    var NS = 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"';
    var ANCHO = 12192000, ALTO = 6858000, MARGEN = 380000;
    function cajaTexto(id, x, y, w, h, t, sz, negrita, color) {
        return '<p:sp><p:nvSpPr><p:cNvPr id="' + id + '" name="Texto ' + id + '"/><p:cNvSpPr txBox="1"/><p:nvPr/></p:nvSpPr><p:spPr><a:xfrm><a:off x="' + x + '" y="' + y + '"/><a:ext cx="' + w + '" cy="' + h + '"/></a:xfrm>'
            + '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></p:spPr><p:txBody><a:bodyPr wrap="square" rtlCol="0"><a:normAutofit/></a:bodyPr><a:lstStyle/><a:p><a:r><a:rPr lang="es-MX" sz="' + sz + '"' + (negrita ? ' b="1"' : '') + ' dirty="0">'
            + (color ? '<a:solidFill><a:srgbClr val="' + color + '"/></a:solidFill>' : '') + '</a:rPr><a:t>' + xml(t) + '</a:t></a:r></a:p></p:txBody></p:sp>';
    }
    function celda(t, opc) {
        opc = opc || {};
        var rpr = '<a:rPr lang="es-MX" sz="' + (opc.sz || 1000) + '"' + (opc.b ? ' b="1"' : '') + ' dirty="0">' + (opc.color ? '<a:solidFill><a:srgbClr val="' + opc.color + '"/></a:solidFill>' : '') + '</a:rPr>';
        var p = '<a:p>' + (opc.der ? '<a:pPr algn="r"/>' : '') + (t ? '<a:r>' + rpr + '<a:t>' + xml(t) + '</a:t></a:r>' : '<a:endParaRPr lang="es-MX" sz="' + (opc.sz || 1000) + '" dirty="0"/>') + '</a:p>';
        return '<a:tc><a:txBody><a:bodyPr/><a:lstStyle/>' + p + '</a:txBody><a:tcPr marL="45720" marR="45720" marT="22860" marB="22860">'
            + (opc.fondo ? '<a:solidFill><a:srgbClr val="' + opc.fondo + '"/></a:solidFill>' : '') + '</a:tcPr></a:tc>';
    }
    function tablaXml(id, y, tb, filas, colorEnc) {
        var n = Math.max(1, tb.encabezado.length || (filas[0] && filas[0].length) || 1);
        var ancho = ANCHO - 2 * MARGEN;
        // Anchos: las columnas de texto largo (las que tienen más letras) reciben más
        var largos = [];
        for (var i = 0; i < n; i++) largos.push(Math.max(4, (tb.encabezado[i] || '').length, filas.reduce(function (m, f) { return f.grupo ? m : Math.max(m, Math.min(60, String(f[i] || '').length)); }, 0)));
        var suma = largos.reduce(function (a, b) { return a + b; }, 0);
        var anchos = largos.map(function (l) { return Math.floor(ancho * l / suma); });
        var alto = 300000;
        var x = '<a:tbl><a:tblPr firstRow="1" bandRow="1"/><a:tblGrid>' + anchos.map(function (w) { return '<a:gridCol w="' + w + '"/>'; }).join('') + '</a:tblGrid>';
        if (tb.encabezado.length) x += '<a:tr h="' + alto + '">' + tb.encabezado.map(function (t) { return celda(t, { b: true, color: 'FFFFFF', fondo: colorEnc, sz: 1000 }); }).join('') + '</a:tr>';
        filas.forEach(function (f) {
            if (f.grupo) {
                x += '<a:tr h="' + alto + '">' + celda(f.grupo.slice(0, 150), { b: true, fondo: 'E8EEF6' }).replace('<a:tc>', '<a:tc gridSpan="' + n + '">');
                for (var k = 1; k < n; k++) x += '<a:tc hMerge="1"><a:txBody><a:bodyPr/><a:lstStyle/><a:p><a:endParaRPr lang="es-MX" dirty="0"/></a:p></a:txBody><a:tcPr/></a:tc>';
                x += '</a:tr>';
                return;
            }
            x += '<a:tr h="' + alto + '">';
            for (var c = 0; c < n; c++) x += celda(String(f[c] || '').slice(0, 160), { der: tb.numericas[c] });
            x += '</a:tr>';
        });
        x += '</a:tbl>';
        return '<p:graphicFrame><p:nvGraphicFramePr><p:cNvPr id="' + id + '" name="Tabla ' + id + '"/><p:cNvGraphicFramePr><a:graphicFrameLocks noGrp="1"/></p:cNvGraphicFramePr><p:nvPr/></p:nvGraphicFramePr>'
            + '<p:xfrm><a:off x="' + MARGEN + '" y="' + y + '"/><a:ext cx="' + ancho + '" cy="' + (alto * (filas.length + 1)) + '"/></p:xfrm>'
            + '<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/table">' + x + '</a:graphicData></a:graphic></p:graphicFrame>';
    }
    function diapositiva(contenido) {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><p:sld ' + NS + '><p:cSld><p:spTree><p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>'
            + '<p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr>' + contenido
            + '</p:spTree></p:cSld><p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr></p:sld>';
    }
    var TEMA = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><a:theme xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" name="ACRINEO"><a:themeElements>'
        + '<a:clrScheme name="ACRINEO"><a:dk1><a:srgbClr val="000000"/></a:dk1><a:lt1><a:srgbClr val="FFFFFF"/></a:lt1><a:dk2><a:srgbClr val="1F2937"/></a:dk2><a:lt2><a:srgbClr val="F3F4F6"/></a:lt2>'
        + '<a:accent1><a:srgbClr val="1F5FAE"/></a:accent1><a:accent2><a:srgbClr val="E07B00"/></a:accent2><a:accent3><a:srgbClr val="2E8B57"/></a:accent3><a:accent4><a:srgbClr val="8A5A00"/></a:accent4>'
        + '<a:accent5><a:srgbClr val="6B7280"/></a:accent5><a:accent6><a:srgbClr val="B91C1C"/></a:accent6><a:hlink><a:srgbClr val="1F5FAE"/></a:hlink><a:folHlink><a:srgbClr val="6B21A8"/></a:folHlink></a:clrScheme>'
        + '<a:fontScheme name="ACRINEO"><a:majorFont><a:latin typeface="Calibri"/><a:ea typeface=""/><a:cs typeface=""/></a:majorFont><a:minorFont><a:latin typeface="Calibri"/><a:ea typeface=""/><a:cs typeface=""/></a:minorFont></a:fontScheme>'
        + '<a:fmtScheme name="ACRINEO"><a:fillStyleLst><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:fillStyleLst>'
        + '<a:lnStyleLst><a:ln w="6350"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln><a:ln w="12700"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln><a:ln w="19050"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln></a:lnStyleLst>'
        + '<a:effectStyleLst><a:effectStyle><a:effectLst/></a:effectStyle><a:effectStyle><a:effectLst/></a:effectStyle><a:effectStyle><a:effectLst/></a:effectStyle></a:effectStyleLst>'
        + '<a:bgFillStyleLst><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:bgFillStyleLst></a:fmtScheme>'
        + '</a:themeElements></a:theme>';

    function pptx() {
        var e = r.encabezado || {};
        var color = (getComputedStyle(main).getPropertyValue('--rp-color') || '#1F5FAE').trim().replace('#', '').toUpperCase();
        if (!/^[0-9A-F]{6}$/.test(color) || color === '000000') color = '1F5FAE';
        var titulo = h1 ? h1.textContent.trim() : r.titulo;
        var slides = [];
        slides.push(diapositiva(cajaTexto(2, MARGEN, 2000000, ANCHO - 2 * MARGEN, 900000, titulo, 3600, true, color)
            + cajaTexto(3, MARGEN, 3000000, ANCHO - 2 * MARGEN, 600000, (e.codigo || '') + (e.nombre ? ' · ' + e.nombre : ''), 2000, false)
            + cajaTexto(4, MARGEN, 3600000, ANCHO - 2 * MARGEN, 900000, [e.cliente, e.lugar, e.fecha ? e.fecha.split('-').reverse().join('/') : ''].filter(Boolean).join(' · '), 1600, false, '555555')));
        var POR = 12;
        tablas().forEach(function (tb) {
            for (var i = 0; i < tb.filas.length; i += POR) {
                var parte = tb.filas.slice(i, i + POR);
                var cab = (tb.titulo || titulo) + (tb.filas.length > POR ? '  (' + (i / POR + 1) + '/' + Math.ceil(tb.filas.length / POR) + ')' : '');
                slides.push(diapositiva(cajaTexto(2, MARGEN, 250000, ANCHO - 2 * MARGEN, 550000, cab, 2000, true, color) + tablaXml(3, 900000, tb, parte, color)));
            }
        });
        var CT = 'application/vnd.openxmlformats-officedocument.presentationml.';
        var R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/';
        var rels = function (lista) {
            return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                + lista.map(function (x, i) { return '<Relationship Id="rId' + (i + 1) + '" Type="' + R + x[0] + '" Target="' + x[1] + '"/>'; }).join('') + '</Relationships>';
        };
        var archivos = [
            { nombre: '[Content_Types].xml', texto: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                + '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
                + '<Override PartName="/ppt/presentation.xml" ContentType="' + CT + 'presentation.main+xml"/>'
                + '<Override PartName="/ppt/slideMasters/slideMaster1.xml" ContentType="' + CT + 'slideMaster+xml"/>'
                + '<Override PartName="/ppt/slideLayouts/slideLayout1.xml" ContentType="' + CT + 'slideLayout+xml"/>'
                + '<Override PartName="/ppt/theme/theme1.xml" ContentType="application/vnd.openxmlformats-officedocument.theme+xml"/>'
                + '<Override PartName="/ppt/presProps.xml" ContentType="' + CT + 'presProps+xml"/><Override PartName="/ppt/viewProps.xml" ContentType="' + CT + 'viewProps+xml"/>'
                + '<Override PartName="/ppt/tableStyles.xml" ContentType="' + CT + 'tableStyles+xml"/>'
                + slides.map(function (s, i) { return '<Override PartName="/ppt/slides/slide' + (i + 1) + '.xml" ContentType="' + CT + 'slide+xml"/>'; }).join('') + '</Types>' },
            { nombre: '_rels/.rels', texto: rels([['officeDocument', 'ppt/presentation.xml']]) },
            { nombre: 'ppt/presentation.xml', texto: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><p:presentation ' + NS + ' saveSubsetFonts="1">'
                + '<p:sldMasterIdLst><p:sldMasterId id="2147483648" r:id="rId1"/></p:sldMasterIdLst><p:sldIdLst>'
                + slides.map(function (s, i) { return '<p:sldId id="' + (256 + i) + '" r:id="rId' + (i + 3) + '"/>'; }).join('')
                + '</p:sldIdLst><p:sldSz cx="' + ANCHO + '" cy="' + ALTO + '"/><p:notesSz cx="6858000" cy="9144000"/></p:presentation>' },
            { nombre: 'ppt/_rels/presentation.xml.rels', texto: rels([['slideMaster', 'slideMasters/slideMaster1.xml'], ['theme', 'theme/theme1.xml']]
                .concat(slides.map(function (s, i) { return ['slide', 'slides/slide' + (i + 1) + '.xml']; }), [['presProps', 'presProps.xml'], ['viewProps', 'viewProps.xml'], ['tableStyles', 'tableStyles.xml']])) },
            { nombre: 'ppt/presProps.xml', texto: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><p:presentationPr ' + NS + '/>' },
            { nombre: 'ppt/viewProps.xml', texto: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><p:viewPr ' + NS + '><p:normalViewPr><p:restoredLeft sz="15620"/><p:restoredTop sz="94660"/></p:normalViewPr><p:gridSpacing cx="76200" cy="76200"/></p:viewPr>' },
            { nombre: 'ppt/tableStyles.xml', texto: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><a:tblStyleLst xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" def="{5C22544A-7EE6-4342-B048-85BDC9FD1C3A}"/>' },
            { nombre: 'ppt/slideMasters/slideMaster1.xml', texto: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><p:sldMaster ' + NS + '><p:cSld><p:bg><p:bgRef idx="1001"><a:schemeClr val="bg1"/></p:bgRef></p:bg><p:spTree><p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>'
                + '<p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr></p:spTree></p:cSld>'
                + '<p:clrMap bg1="lt1" tx1="dk1" bg2="lt2" tx2="dk2" accent1="accent1" accent2="accent2" accent3="accent3" accent4="accent4" accent5="accent5" accent6="accent6" hlink="hlink" folHlink="folHlink"/>'
                + '<p:sldLayoutIdLst><p:sldLayoutId id="2147483649" r:id="rId1"/></p:sldLayoutIdLst><p:txStyles><p:titleStyle><a:lvl1pPr><a:defRPr sz="3200"/></a:lvl1pPr></p:titleStyle><p:bodyStyle><a:lvl1pPr><a:defRPr sz="1800"/></a:lvl1pPr></p:bodyStyle><p:otherStyle><a:lvl1pPr><a:defRPr sz="1800"/></a:lvl1pPr></p:otherStyle></p:txStyles></p:sldMaster>' },
            { nombre: 'ppt/slideMasters/_rels/slideMaster1.xml.rels', texto: rels([['slideLayout', '../slideLayouts/slideLayout1.xml'], ['theme', '../theme/theme1.xml']]) },
            { nombre: 'ppt/slideLayouts/slideLayout1.xml', texto: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><p:sldLayout ' + NS + ' type="blank" preserve="1"><p:cSld name="En blanco"><p:spTree><p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>'
                + '<p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr></p:spTree></p:cSld><p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr></p:sldLayout>' },
            { nombre: 'ppt/slideLayouts/_rels/slideLayout1.xml.rels', texto: rels([['slideMaster', '../slideMasters/slideMaster1.xml']]) },
            { nombre: 'ppt/theme/theme1.xml', texto: TEMA }
        ];
        slides.forEach(function (s, i) {
            archivos.push({ nombre: 'ppt/slides/slide' + (i + 1) + '.xml', texto: s });
            archivos.push({ nombre: 'ppt/slides/_rels/slide' + (i + 1) + '.xml.rels', texto: rels([['slideLayout', '../slideLayouts/slideLayout1.xml']]) });
        });
        var blob = window.XlsxSimple.zip(archivos);
        bajar(new Blob([blob], { type: 'application/vnd.openxmlformats-officedocument.presentationml.presentation' }), nombreArchivo('pptx'));
    }

    if ($('rpWord')) $('rpWord').addEventListener('click', word);
    if ($('rpPptx')) $('rpPptx').addEventListener('click', pptx);
    if ($('rpHtml')) $('rpHtml').addEventListener('click', html);
    var q = new URLSearchParams(location.search);
    if (q.get('word') === '1') word();
    else if (q.get('pptx') === '1') pptx();
    window.AcrineoReporteDiseno = { diseno: diseno, columnasOcultas: function () { return diseno().ocultas; }, titulo: function () { return h1 ? h1.textContent.trim() : r.titulo; } };
})();
