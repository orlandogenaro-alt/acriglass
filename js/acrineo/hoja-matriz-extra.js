// ACRINEO · Pestaña Matriz: imagen del concepto (a la izquierda de los insumos: dibujo o foto del cancel) y su
// ubicación en el plano de obra (abajo de los insumos: enlace al plano + texto de dónde va). Migración 052.
// La imagen se sube con clic, arrastrándola o pegándola (Ctrl+V con el recuadro seleccionado); las fotos grandes se
// reducen antes de subirlas. includes/acrineo/concepto-extra.php · includes/acrineo/vistas/matriz.php
(function (AN) {
    'use strict';

    var H = AN.hoja;
    var $ = function (id) { return document.getElementById(id); };
    var lado = $('anMatrizLado'), caja = $('anMatrizImagen'), input = $('anMatrizImagenInput'), plano = $('anMatrizPlano');
    if (!H || !lado || !plano) return;
    var esc = AN.ui.esc;
    var cfg = window.ACRINEO || {};
    var MAX = (cfg.docMaxMb || 4) * 1024 * 1024;
    var st = { concepto: null, extra: null, editandoPlano: false, subiendo: false };

    function puede() { return !!H.puede && st.extra && st.extra.disponible; }
    function urlImagen() {
        return H.url({ recurso: 'concepto_imagen', concepto: st.concepto.concepto_id, v: st.extra.imagen.version });
    }

    // ---------- Imagen ----------
    function pintarImagen() {
        lado.hidden = !st.concepto;
        if (!st.concepto) { caja.innerHTML = ''; return; }
        var x = st.extra || {};
        if (x.disponible === false) {
            caja.innerHTML = '<p class="an-mimg-vacia">Para poner la imagen del concepto falta aplicar la migración 052.</p>';
            return;
        }
        if (x.imagen) {
            caja.innerHTML = '<a class="an-mimg-ver" href="' + esc(urlImagen()) + '" target="_blank" rel="noopener" title="Ver en grande">'
                + '<img src="' + esc(urlImagen()) + '" alt="Imagen del concepto ' + esc(st.concepto.codigo) + '"></a>'
                + (puede() ? '<div class="an-mimg-acc"><button type="button" class="an-btn an-mini" data-mimg="cambiar">Cambiar</button>'
                    + '<button type="button" class="an-btn an-mini an-peligro" data-mimg="quitar">Quitar</button></div>' : '');
            return;
        }
        caja.innerHTML = puede()
            ? '<button type="button" class="an-mimg-vacia an-mimg-subir" data-mimg="cambiar"><b>＋ Imagen del concepto</b>'
              + '<span>Clic para elegirla, arrástrala aquí o pégala con Ctrl+V (selecciona este recuadro).</span></button>'
            : '<p class="an-mimg-vacia">Sin imagen.</p>';
    }

    // Las fotos del celular suelen pesar más de lo que acepta el servidor: se reducen a 2000 px en JPEG
    function reducir(f) {
        if (!/^image\/(jpeg|png|webp)$/.test(f.type) || f.size <= 1.5 * 1024 * 1024) return Promise.resolve(f);
        return new Promise(function (ok) {
            var img = new Image(), u = window.URL.createObjectURL(f);
            img.onload = function () {
                var k = Math.min(1, 2000 / Math.max(img.width, img.height));
                var c = document.createElement('canvas');
                c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
                var g = c.getContext('2d');
                g.fillStyle = '#fff';
                g.fillRect(0, 0, c.width, c.height);
                g.drawImage(img, 0, 0, c.width, c.height);
                window.URL.revokeObjectURL(u);
                c.toBlob(function (b) { ok(b && b.size < f.size ? new File([b], f.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }) : f); }, 'image/jpeg', 0.85);
            };
            img.onerror = function () { window.URL.revokeObjectURL(u); ok(f); };
            img.src = u;
        });
    }

    async function subir(f) {
        if (!f || !puede() || st.subiendo) return;
        if (!/^image\/(png|jpeg|webp|gif)$/.test(f.type)) { AN.ui.aviso('Solo se aceptan imágenes PNG, JPG, WEBP o GIF.', 'error'); return; }
        var concepto = st.concepto;
        st.subiendo = true;
        caja.classList.add('subiendo');
        try {
            f = await reducir(f);
            if (f.size > MAX) throw new Error('La imagen pesa más de ' + (MAX / 1048576) + ' MB.');
            var nombre = f.name && f.name !== 'image.png' ? f.name : 'imagen-' + concepto.codigo + '.' + (f.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
            var datos = new FormData();
            datos.append('imagen', f, nombre);
            datos.append('concepto_id', concepto.concepto_id);
            var r = await AN.api.post(H.url(), datos);
            if (st.concepto && st.concepto.concepto_id === concepto.concepto_id) { st.extra = r.extra; pintarImagen(); }
            AN.ui.aviso('Imagen de ' + concepto.codigo + ' guardada.', 'ok');
        } catch (e) { AN.ui.aviso(e.message, 'error'); }
        finally { st.subiendo = false; caja.classList.remove('subiendo'); }
    }

    async function quitar() {
        if (!puede() || !(await AN.ui.confirmar({ titulo: 'Quitar imagen', mensaje: '¿Quitar la imagen del concepto ' + st.concepto.codigo + '?', aceptar: 'Quitar', peligro: true }))) return;
        try {
            var r = await AN.api.post(H.url(), { accion: 'concepto_imagen_quitar', concepto_id: st.concepto.concepto_id });
            st.extra = r.extra;
            pintarImagen();
        } catch (e) { AN.ui.aviso(e.message, 'error'); }
    }

    caja.addEventListener('click', function (e) {
        var b = e.target.closest('[data-mimg]');
        if (!b) return;
        if (b.dataset.mimg === 'cambiar') input.click();
        else if (b.dataset.mimg === 'quitar') quitar();
    });
    input.addEventListener('change', function () { var f = this.files[0]; this.value = ''; subir(f); });
    ['dragenter', 'dragover'].forEach(function (t) {
        lado.addEventListener(t, function (e) {
            if (!puede() || !e.dataTransfer || Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') < 0) return;
            e.preventDefault();
            lado.classList.add('soltar');
        });
    });
    lado.addEventListener('dragleave', function (e) { if (!lado.contains(e.relatedTarget)) lado.classList.remove('soltar'); });
    lado.addEventListener('drop', function (e) {
        lado.classList.remove('soltar');
        if (!puede() || !e.dataTransfer || !e.dataTransfer.files.length) return;
        e.preventDefault();
        subir(e.dataTransfer.files[0]);
    });
    // Ctrl+V con el recuadro seleccionado: pega la imagen copiada (captura de pantalla, imagen de un PDF…)
    lado.addEventListener('paste', function (e) {
        var items = (e.clipboardData && e.clipboardData.files) || [];
        var img = Array.prototype.filter.call(items, function (f) { return /^image\//.test(f.type); })[0];
        if (!img) return;
        e.preventDefault();
        e.stopPropagation();
        subir(img);
    });
    lado.addEventListener('keydown', function (e) {
        // Que el Ctrl+V de «Pegar renglones» de la matriz no se dispare con el recuadro de la imagen seleccionado
        if ((e.ctrlKey || e.metaKey) && (e.key === 'v' || e.key === 'V')) e.stopPropagation();
        if ((e.key === 'Enter' || e.key === ' ') && e.target === lado && puede()) { e.preventDefault(); input.click(); }
    });

    // ---------- Ubicación en el plano de obra ----------
    function pintarPlano() {
        plano.hidden = !st.concepto;
        if (!st.concepto) { plano.innerHTML = ''; return; }
        var x = st.extra || {};
        if (x.disponible === false) {
            plano.innerHTML = '<span class="an-ayuda">📍 Ubicación en el plano de obra: falta aplicar la migración 052.</span>';
            return;
        }
        if (st.editandoPlano) {
            plano.innerHTML = '<form class="an-mplano-form" id="anMPlanoForm" novalidate>'
                + '<span class="an-mplano-ico" aria-hidden="true">📍</span>'
                + '<label>Enlace del plano<input type="url" name="plano_url" maxlength="1000" placeholder="https://… (Drive, Autodesk, PDF con #page=3…)" value="' + esc(x.plano_url || '') + '"></label>'
                + '<label class="an-mplano-donde">Dónde va<input name="plano_ubicacion" maxlength="300" placeholder="Planta baja, eje 3-B, ventana V-01" value="' + esc(x.plano_ubicacion || '') + '"></label>'
                + '<button type="submit" class="an-btn an-mini an-primario">Guardar</button>'
                + '<button type="button" class="an-btn an-mini an-texto" data-mplano="cancelar">Cancelar</button></form>';
            var i = plano.querySelector('input[name=plano_url]');
            i.focus();
            return;
        }
        var url = x.plano_url, donde = x.plano_ubicacion;
        var html = '<span class="an-mplano-ico" aria-hidden="true">📍</span><b>Ubicación en el plano de obra:</b> ';
        if (url || donde) {
            html += url ? '<a href="' + esc(url) + '" target="_blank" rel="noopener noreferrer" title="Abrir el plano: ' + esc(url) + '">' + esc(donde || 'Abrir el plano') + ' ↗</a>'
                        : '<span>' + esc(donde) + '</span> <small class="an-ayuda">(sin enlace al plano)</small>';
        } else html += '<span class="an-ayuda">sin ubicación</span>';
        if (puede()) html += ' <button type="button" class="an-btn an-mini" data-mplano="editar">' + (url || donde ? 'Cambiar' : '+ Agregar') + '</button>';
        plano.innerHTML = html;
    }

    plano.addEventListener('click', function (e) {
        var b = e.target.closest('[data-mplano]');
        if (!b) return;
        st.editandoPlano = b.dataset.mplano === 'editar';
        pintarPlano();
    });
    plano.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && st.editandoPlano) { e.stopPropagation(); st.editandoPlano = false; pintarPlano(); }
        if ((e.ctrlKey || e.metaKey) && /^[vczy]$/i.test(e.key)) e.stopPropagation();   // que no se vayan a la matriz
    });
    plano.addEventListener('submit', async function (e) {
        e.preventDefault();
        var fm = e.target;
        var url = fm.elements.plano_url.value.trim();
        if (url && !/^https?:\/\/\S+$/i.test(url)) { fm.elements.plano_url.classList.add('invalido'); AN.ui.aviso('El enlace del plano debe empezar con http:// o https://', 'error'); return; }
        try {
            var r = await AN.api.post(H.url(), { accion: 'concepto_plano', concepto_id: st.concepto.concepto_id, plano_url: url, plano_ubicacion: fm.elements.plano_ubicacion.value });
            st.extra = r.extra;
            st.editandoPlano = false;
            pintarPlano();
        } catch (er) { AN.ui.aviso(er.message, 'error'); }
    });

    AN.matrizExtra = {
        // c: concepto de la matriz (null = limpiar) · extra: lo que regresa el servidor con la matriz
        pintar: function (c, extra) {
            var otro = !c || !st.concepto || st.concepto.concepto_id !== c.concepto_id;
            st.concepto = c;
            st.extra = extra || null;
            if (otro) st.editandoPlano = false;
            if (!extra) { lado.hidden = plano.hidden = true; return; }   // servidor sin esta función todavía
            pintarImagen();
            pintarPlano();
        }
    };
    lado.hidden = plano.hidden = true;
})(window.AcriNeo = window.AcriNeo || {});
