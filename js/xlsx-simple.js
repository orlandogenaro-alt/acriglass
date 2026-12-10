// Excel (.xlsx) sin librerías: escribir una hoja con formato y leer la primera hoja de un archivo.
// XlsxSimple.crear({ nombre, anchos: [n…], filas: [[celda…]] }) → Blob
//   celda: texto, número, null, { v: '' } (texto vacío), o { v, e, f } (f = fórmula sin «=», v = su valor calculado) con e ='titulo' (negritas con fondo), 'texto' (ajustar texto, arriba),
//          'dinero' (#,##0.00), 'cantidad' (0.0000), 'pct' (0.00%), 'negrita', 'total' (negritas #,##0.00), 'fecha' (dd/mm/yyyy; v = número de serie)
//          y para formatos impresos: 'grande' (título 14 centrado), 'empresa' (13 negritas), 'sub' (8 gris), 'encabezado'
//          (barra de columnas: blanco sobre h.colorEncabezado, negro por omisión), 'caja' / 'cajaNegrita' (fondo gris con
//          borde), 'totalTexto' / 'totalGrande' (11 negritas, $#,##0.00), 'pesos' ($#,##0.00), 'justificado', 'centro'
//   opcionales: combinar: ['A1:F1'…], altos: { fila (1…): puntos }, sinCuadricula, ajustarPagina (una página de ancho,
//               carta vertical), imagen: { datos: Uint8Array PNG, col, fila (desde 0), ancho, alto (px) }
// XlsxSimple.leer(archivo) → Promise de [[texto…]] (la primera hoja, con los valores como se ven en las celdas)
window.XlsxSimple = (function () {
    var ESTILOS = { titulo: 1, texto: 2, dinero: 3, cantidad: 4, pct: 5, negrita: 6, total: 7, grande: 8, empresa: 9, sub: 10,
                    encabezado: 11, caja: 12, cajaNegrita: 13, totalTexto: 14, totalGrande: 15, pesos: 16, justificado: 17, centro: 18, fecha: 19 };

    function esc(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')
            .replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, '');
    }
    function columna(i) { var s = ''; i++; while (i) { s = String.fromCharCode(65 + (i - 1) % 26) + s; i = Math.floor((i - 1) / 26); } return s; }

    function hojaXml(h) {
        var cols = (h.anchos || []).map(function (a, i) { return '<col min="' + (i + 1) + '" max="' + (i + 1) + '" width="' + a + '" customWidth="1"/>'; }).join('');
        var altos = h.altos || {};
        var filas = h.filas.map(function (f, r) {
            var ht = altos[r + 1] ? ' ht="' + altos[r + 1] + '" customHeight="1"' : '';
            return '<row r="' + (r + 1) + '"' + ht + '>' + f.map(function (c, i) {
                if (c == null || c === '') return '';
                var v = typeof c === 'object' ? c.v : c, s = typeof c === 'object' && ESTILOS[c.e] ? ' s="' + ESTILOS[c.e] + '"' : '';
                var ref = columna(i) + (r + 1);
                if (typeof c === 'object' && c.f) return '<c r="' + ref + '"' + s + '><f>' + esc(c.f) + '</f>' + (typeof v === 'number' && isFinite(v) ? '<v>' + v + '</v>' : '') + '</c>';
                if (typeof c === 'object' && c.v === '' && !c.e) return '<c r="' + ref + '" t="inlineStr"><is><t></t></is></c>';   // texto vacío (no celda vacía)
                if (v == null || v === '') return s ? '<c r="' + ref + '"' + s + '/>' : '';
                if (typeof v === 'number' && isFinite(v)) return '<c r="' + ref + '"' + s + '><v>' + v + '</v></c>';
                return '<c r="' + ref + '"' + s + ' t="inlineStr"><is><t xml:space="preserve">' + esc(v) + '</t></is></c>';
            }).join('') + '</row>';
        }).join('');
        var combinar = h.combinar || [];
        var anchoMax = h.filas.reduce(function (m, f) { return Math.max(m, f ? f.length : 0); }, 1);
        var dimension = '<dimension ref="A1' + (h.filas.length > 1 || anchoMax > 1 ? ':' + columna(anchoMax - 1) + Math.max(1, h.filas.length) : '') + '"/>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
            '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' +
            (h.ajustarPagina ? '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>' : '') + dimension +
            '<sheetViews><sheetView workbookViewId="0"' + (h.sinCuadricula ? ' showGridLines="0"' : '') + '>' + (h.fijarFila ? '<pane ySplit="' + h.fijarFila + '" topLeftCell="A' + (h.fijarFila + 1) + '" activePane="bottomLeft" state="frozen"/>' : '') +
            '</sheetView></sheetViews>' + (cols ? '<cols>' + cols + '</cols>' : '') + '<sheetData>' + filas + '</sheetData>' +
            (combinar.length ? '<mergeCells count="' + combinar.length + '">' + combinar.map(function (m) { return '<mergeCell ref="' + m + '"/>'; }).join('') + '</mergeCells>' : '') +
            (h.ajustarPagina ? '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
                + '<pageSetup paperSize="1" orientation="portrait" fitToWidth="1" fitToHeight="0"/>' : '') +
            (h.imagen && h.imagen.datos ? '<drawing r:id="rId1"/>' : '') + '</worksheet>';
    }

    // Logo: un dibujo con la imagen anclada en una celda (tamaño en píxeles → EMU)
    function dibujoXml(im) {
        var emu = function (px) { return Math.round(px * 9525); };
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
            '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' +
            '<xdr:oneCellAnchor><xdr:from><xdr:col>' + (im.col || 0) + '</xdr:col><xdr:colOff>' + emu(im.dx || 0) + '</xdr:colOff><xdr:row>' + (im.fila || 0) + '</xdr:row><xdr:rowOff>' + emu(im.dy || 0) + '</xdr:rowOff></xdr:from>' +
            '<xdr:ext cx="' + emu(im.ancho) + '" cy="' + emu(im.alto) + '"/>' +
            '<xdr:pic><xdr:nvPicPr><xdr:cNvPr id="2" name="Logo"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr>' +
            '<xdr:blipFill><a:blip r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>' +
            '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' + emu(im.ancho) + '" cy="' + emu(im.alto) + '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr>' +
            '</xdr:pic><xdr:clientData/></xdr:oneCellAnchor></xdr:wsDr>';
    }

    function estilosXml(color) {
        var fondo = 'FF' + (/^#?[0-9a-f]{6}$/i.test(color || '') ? color.replace('#', '').toUpperCase() : '000000');
        var linea = function (lado) { return '<' + lado + ' style="thin"><color rgb="FF999999"/></' + lado + '>'; };
        var xf = function (num, font, fill, borde, alin) {
            return '<xf numFmtId="' + num + '" fontId="' + font + '" fillId="' + fill + '" borderId="' + borde + '" xfId="0" applyNumberFormat="1"'
                + ' applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment ' + alin + '/></xf>';
        };
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
        '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' +
        '<numFmts count="4"><numFmt numFmtId="164" formatCode="#,##0.00"/><numFmt numFmtId="165" formatCode="0.0000"/>' +
            '<numFmt numFmtId="166" formatCode="&quot;$&quot;#,##0.00"/><numFmt numFmtId="167" formatCode="dd/mm/yyyy"/></numFmts>' +
        '<fonts count="7"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><name val="Arial"/></font>' +
            '<font><b/><sz val="14"/><name val="Arial"/></font><font><b/><sz val="13"/><name val="Arial"/></font>' +
            '<font><sz val="8"/><color rgb="FF888888"/><name val="Arial"/></font>' +
            '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Arial"/></font><font><b/><sz val="11"/><name val="Arial"/></font></fonts>' +
        '<fills count="5"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>' +
        '<fill><patternFill patternType="solid"><fgColor rgb="FFDCE6F1"/><bgColor indexed="64"/></patternFill></fill>' +
        '<fill><patternFill patternType="solid"><fgColor rgb="' + fondo + '"/><bgColor indexed="64"/></patternFill></fill>' +
        '<fill><patternFill patternType="solid"><fgColor rgb="FFF2F2F2"/><bgColor indexed="64"/></patternFill></fill></fills>' +
        '<borders count="3"><border><left/><right/><top/><bottom/><diagonal/></border>' +
            '<border>' + linea('left') + linea('right') + linea('top') + linea('bottom') + '<diagonal/></border>' +
            '<border><left/><right style="thin"><color rgb="FFFFFFFF"/></right><top/><bottom/><diagonal/></border></borders>' +
        '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' +
        '<cellXfs count="20">' +
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment vertical="top"/></xf>' +
            '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' +
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>' +
            '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="top"/></xf>' +
            '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="top"/></xf>' +
            '<xf numFmtId="10" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="top"/></xf>' +
            '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="top"/></xf>' +
            '<xf numFmtId="164" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyNumberFormat="1" applyAlignment="1"><alignment vertical="top"/></xf>' +
            xf(0, 2, 0, 0, 'horizontal="center" vertical="center"') +              // 8 grande
            xf(0, 3, 0, 0, 'vertical="center"') +                                  // 9 empresa
            xf(0, 4, 0, 0, 'vertical="center"') +                                  // 10 sub
            xf(0, 5, 3, 2, 'horizontal="center" vertical="center" wrapText="1"') + // 11 encabezado
            xf(0, 0, 4, 1, 'vertical="center"') +                                  // 12 caja
            xf(0, 1, 4, 1, 'vertical="center"') +                                  // 13 cajaNegrita
            xf(0, 6, 0, 0, 'vertical="center"') +                                  // 14 totalTexto
            xf(166, 6, 0, 0, 'horizontal="right" vertical="center"') +             // 15 totalGrande
            xf(166, 0, 0, 0, 'horizontal="right" vertical="top"') +                // 16 pesos
            xf(0, 0, 0, 0, 'horizontal="justify" vertical="top" wrapText="1"') +   // 17 justificado
            xf(0, 0, 0, 0, 'horizontal="center" vertical="top"') +                 // 18 centro
            xf(167, 0, 0, 0, 'vertical="top"') +                                   // 19 fecha (el valor es el número de serie de Excel)
        '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    // ---------- ZIP (sin compresión) ----------
    var TABLA_CRC = (function () {
        var t = [];
        for (var n = 0; n < 256; n++) { var c = n; for (var k = 0; k < 8; k++) c = c & 1 ? 0xEDB88320 ^ (c >>> 1) : c >>> 1; t[n] = c >>> 0; }
        return t;
    })();
    function crc32(b) { var c = 0xFFFFFFFF; for (var i = 0; i < b.length; i++) c = TABLA_CRC[(c ^ b[i]) & 0xFF] ^ (c >>> 8); return (c ^ 0xFFFFFFFF) >>> 0; }
    function zip(archivos) {
        var enc = new TextEncoder(), partes = [], central = [], pos = 0;
        function u16(v) { return [v & 255, (v >>> 8) & 255]; }
        function u32(v) { return [v & 255, (v >>> 8) & 255, (v >>> 16) & 255, (v >>> 24) & 255]; }
        archivos.forEach(function (a) {
            var nombre = enc.encode(a.nombre), datos = a.bytes || enc.encode(a.texto), crc = crc32(datos);
            var comun = [].concat(u16(20), u16(0x0800), u16(0), u16(0), u16(0x21), u32(crc), u32(datos.length), u32(datos.length), u16(nombre.length), u16(0));
            var local = new Uint8Array([].concat(u32(0x04034b50), comun));
            partes.push(local, nombre, datos);
            central.push(new Uint8Array([].concat(u32(0x02014b50), u16(20), comun, u16(0), u16(0), u16(0), u32(0), u32(pos))), nombre);
            pos += local.length + nombre.length + datos.length;
        });
        var tamCentral = central.reduce(function (s, b) { return s + b.length; }, 0);
        var fin = new Uint8Array([].concat(u32(0x06054b50), u16(0), u16(0), u16(archivos.length), u16(archivos.length), u32(tamCentral), u32(pos), u16(0)));
        return new Blob(partes.concat(central, [fin]), { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
    }

    function crear(h) {
        var nombre = esc(String(h.nombre || 'Hoja1').replace(/[\\\/?*\[\]:]/g, ' ').slice(0, 31));
        var im = h.imagen && h.imagen.datos ? h.imagen : null;
        var rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        var R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/';
        // Logo: el dibujo de la hoja con su imagen
        var extra = im ? [
            { nombre: 'xl/worksheets/_rels/sheet1.xml.rels', texto: rels + '<Relationship Id="rId1" Type="' + R + 'drawing" Target="../drawings/drawing1.xml"/></Relationships>' },
            { nombre: 'xl/drawings/drawing1.xml', texto: dibujoXml(im) },
            { nombre: 'xl/drawings/_rels/drawing1.xml.rels', texto: rels + '<Relationship Id="rId1" Type="' + R + 'image" Target="../media/image1.png"/></Relationships>' },
            { nombre: 'xl/media/image1.png', bytes: im.datos }
        ] : [];
        return zip([
            { nombre: '[Content_Types].xml', texto: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
                '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' +
                '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' +
                '<Default Extension="xml" ContentType="application/xml"/>' +
                (im ? '<Default Extension="png" ContentType="image/png"/>' : '') +
                '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' +
                '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' +
                (im ? '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>' : '') +
                '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>' },
            { nombre: '_rels/.rels', texto: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
                '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
                '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>' },
            { nombre: 'xl/workbook.xml', texto: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
                '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' +
                '<sheets><sheet name="' + nombre + '" sheetId="1" r:id="rId1"/></sheets></workbook>' },
            { nombre: 'xl/_rels/workbook.xml.rels', texto: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
                '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
                '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' +
                '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>' },
            { nombre: 'xl/styles.xml', texto: estilosXml(h.colorEncabezado) },
            { nombre: 'xl/worksheets/sheet1.xml', texto: hojaXml(h) }
        ].concat(extra));
    }

    // Libro de varias hojas (sin imágenes): XlsxSimple.libro([{ nombre, anchos, filas, fijarFila }], nombres) → Blob del .xlsx
    //   nombres (opcional): [{ nombre, ref }] nombres definidos del libro, p. ej. { nombre: 'codigo', ref: "'Mi hoja'!$C$3" }
    function archivosLibro(hojas, nombresDef) {
        var CT = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
        var R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/';
        var cab = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        var vistos = {};
        var nombres = hojas.map(function (h, i) {
            var n = String(h.nombre || 'Hoja' + (i + 1)).replace(/[\\\/?*\[\]:]/g, ' ').slice(0, 31), base = n;
            for (var k = 2; vistos[n.toUpperCase()]; k++) n = base.slice(0, 28) + ' ' + k;
            vistos[n.toUpperCase()] = true;
            return n;
        });
        var archivos = [
            { nombre: '[Content_Types].xml', texto: cab + '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' +
                '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>' +
                '<Override PartName="/xl/workbook.xml" ContentType="' + CT + 'sheet.main+xml"/>' +
                hojas.map(function (h, i) { return '<Override PartName="/xl/worksheets/sheet' + (i + 1) + '.xml" ContentType="' + CT + 'worksheet+xml"/>'; }).join('') +
                '<Override PartName="/xl/styles.xml" ContentType="' + CT + 'styles+xml"/></Types>' },
            { nombre: '_rels/.rels', texto: cab + '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
                '<Relationship Id="rId1" Type="' + R + 'officeDocument" Target="xl/workbook.xml"/></Relationships>' },
            { nombre: 'xl/workbook.xml', texto: cab + '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="' + R.slice(0, -1) + '"><sheets>' +
                nombres.map(function (n, i) { return '<sheet name="' + esc(n) + '" sheetId="' + (i + 1) + '" r:id="rId' + (i + 1) + '"/>'; }).join('') + '</sheets>' +
                ((nombresDef || []).length ? '<definedNames>' + nombresDef.map(function (d) { return '<definedName name="' + esc(d.nombre) + '">' + esc(d.ref) + '</definedName>'; }).join('') + '</definedNames>' : '') +
                '</workbook>' },
            { nombre: 'xl/_rels/workbook.xml.rels', texto: cab + '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
                hojas.map(function (h, i) { return '<Relationship Id="rId' + (i + 1) + '" Type="' + R + 'worksheet" Target="worksheets/sheet' + (i + 1) + '.xml"/>'; }).join('') +
                '<Relationship Id="rId' + (hojas.length + 1) + '" Type="' + R + 'styles" Target="styles.xml"/></Relationships>' },
            { nombre: 'xl/styles.xml', texto: estilosXml() }
        ].concat(hojas.map(function (h, i) { return { nombre: 'xl/worksheets/sheet' + (i + 1) + '.xml', texto: hojaXml(h) }; }));
        return archivos;
    }
    function libro(hojas, nombres) { return zip(archivosLibro(hojas, nombres)); }

    // ---------- Leer: zip (guardado o deflate) → primera hoja ----------
    function inflar(datos) {
        var flujo = new Blob([datos]).stream().pipeThrough(new DecompressionStream('deflate-raw'));
        return new Response(flujo).arrayBuffer().then(function (b) { return new Uint8Array(b); });
    }
    function archivosZip(buf) {
        var b = new Uint8Array(buf), dv = new DataView(buf), fin = -1;
        for (var i = b.length - 22; i >= Math.max(0, b.length - 65557); i--) if (dv.getUint32(i, true) === 0x06054b50) { fin = i; break; }
        if (fin < 0) throw new Error('El archivo no es un Excel (.xlsx).');
        var n = dv.getUint16(fin + 10, true), p = dv.getUint32(fin + 16, true), dec = new TextDecoder(), lista = {};
        for (var k = 0; k < n; k++) {
            var metodo = dv.getUint16(p + 10, true), tam = dv.getUint32(p + 20, true), largo = dv.getUint16(p + 28, true);
            var extra = dv.getUint16(p + 30, true), coment = dv.getUint16(p + 32, true), local = dv.getUint32(p + 42, true);
            var nombre = dec.decode(b.subarray(p + 46, p + 46 + largo));
            var ini = local + 30 + dv.getUint16(local + 26, true) + dv.getUint16(local + 28, true);
            lista[nombre] = { metodo: metodo, datos: b.subarray(ini, ini + tam) };
            p += 46 + largo + extra + coment;
        }
        return lista;
    }
    function texto(lista, nombre) {
        var a = lista[nombre];
        if (!a) return Promise.resolve('');
        return (a.metodo === 8 ? inflar(a.datos) : Promise.resolve(a.datos)).then(function (d) { return new TextDecoder().decode(d); });
    }
    function indiceColumna(ref) {
        var m = /^([A-Z]+)/.exec(ref || ''), n = 0;
        if (!m) return -1;
        for (var i = 0; i < m[1].length; i++) n = n * 26 + m[1].charCodeAt(i) - 64;
        return n - 1;
    }
    // elegir (opcional): function (filas, nombreHoja) → true para la hoja que se quiere. Se prueban en el orden del
    // libro; si ninguna cumple (o no se pasa), se devuelve la primera hoja.
    function leer(archivo, elegir) {
        return archivo.arrayBuffer().then(function (buf) { return libroDe(buf, elegir); });
    }
    // Todas las hojas del libro: { nombreHoja: [[texto…]] }
    function hojas(datos) {
        var buf = datos instanceof ArrayBuffer ? datos : datos.buffer.slice(datos.byteOffset, datos.byteOffset + datos.byteLength);
        var todas = {};
        return Promise.resolve().then(function () {
            return libroDe(buf, function (filas, nombre) { todas[nombre] = filas; return false; });
        }).then(function () { return todas; });
    }
    // Un .zip cualquiera: { nombres: [...], leer(nombre) → Promise de Uint8Array (null si no está) }
    function abrirZip(buf) {
        var lista = archivosZip(buf);
        return {
            nombres: Object.keys(lista),
            leer: function (nombre) {
                var a = lista[nombre];
                if (!a) return Promise.resolve(null);
                return a.metodo === 8 ? inflar(a.datos) : Promise.resolve(a.datos);
            }
        };
    }
    function libroDe(buf, elegir) {
        {
            var lista = archivosZip(buf);
            return Promise.all([texto(lista, 'xl/workbook.xml'), texto(lista, 'xl/_rels/workbook.xml.rels'), texto(lista, 'xl/sharedStrings.xml')]).then(function (t) {
                var dp = new DOMParser();
                // Las hojas en el orden del libro (la primera no siempre es sheet1.xml)
                var destino = {};
                Array.prototype.forEach.call(dp.parseFromString(t[1] || '<x/>', 'application/xml').getElementsByTagName('Relationship'), function (r) {
                    destino[r.getAttribute('Id')] = 'xl/' + r.getAttribute('Target').replace(/^\/?xl\//, '').replace(/^\//, '');
                });
                var hojas = Array.prototype.map.call(dp.parseFromString(t[0], 'application/xml').getElementsByTagName('sheet'), function (h) {
                    var rid = h.getAttribute('r:id') || h.getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
                    return { nombre: h.getAttribute('name') || '', ruta: destino[rid] };
                }).filter(function (h) { return h.ruta; });
                if (!hojas.length) hojas = [{ nombre: '', ruta: 'xl/worksheets/sheet1.xml' }];
                var compartidos = Array.prototype.map.call(dp.parseFromString(t[2] || '<x/>', 'application/xml').getElementsByTagName('si'), function (si) {
                    return Array.prototype.map.call(si.getElementsByTagName('t'), function (x) { return x.textContent; }).join('');
                });
                var primera = null;
                function probar(i) {
                    if (i >= hojas.length) return primera;
                    return leerHoja(hojas[i].ruta).then(function (filas) {
                        if (i === 0) primera = filas;
                        if (!elegir || elegir(filas, hojas[i].nombre)) return filas;
                        return probar(i + 1);
                    });
                }
                return probar(0);
                function leerHoja(ruta) { return texto(lista, ruta).then(function (xml) {
                    var filas = [];
                    Array.prototype.forEach.call(dp.parseFromString(xml, 'application/xml').getElementsByTagName('row'), function (r) {
                        var fila = [];
                        Array.prototype.forEach.call(r.getElementsByTagName('c'), function (c) {
                            var i = indiceColumna(c.getAttribute('r')), tipo = c.getAttribute('t'), v = c.getElementsByTagName('v')[0];
                            var val = tipo === 's' ? compartidos[+(v && v.textContent)] || ''
                                    : tipo === 'inlineStr' ? Array.prototype.map.call(c.getElementsByTagName('t'), function (x) { return x.textContent; }).join('')
                                    : v ? v.textContent : '';
                            fila[i < 0 ? fila.length : i] = val;
                        });
                        for (var k = 0; k < fila.length; k++) if (fila[k] == null) fila[k] = '';
                        filas[(+r.getAttribute('r') || filas.length + 1) - 1] = fila;
                    });
                    for (var k = 0; k < filas.length; k++) if (!filas[k]) filas[k] = [];
                    return filas;
                }); }
            });
        }
    }

    // Filas → texto con tabuladores y comillas (como lo que se copia de Excel), para las ventanas de importar
    function aTexto(filas) {
        return filas.map(function (f) {
            return f.map(function (v) { v = String(v == null ? '' : v); return /[\t\n\r"]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; }).join('\t');
        }).join('\n');
    }

    function descargar(blob, nombre) {
        var enlace = document.createElement('a');
        enlace.href = URL.createObjectURL(blob);
        enlace.download = String(nombre).replace(/\.xlsx$/i, '').replace(/[\\/:*?"<>|]+/g, ' ').trim() + '.xlsx';
        enlace.click();
        setTimeout(function () { URL.revokeObjectURL(enlace.href); }, 60000);   // la descarga puede tardar en tomar el archivo
    }

    return { crear: crear, libro: libro, leer: leer, hojas: hojas, abrirZip: abrirZip, aTexto: aTexto, descargar: descargar, zip: zip };
})();
