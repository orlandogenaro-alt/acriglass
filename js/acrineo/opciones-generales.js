// ACRINEO · Opciones generales (F11), como en Neodata PU Nube+: tipo predeterminado de conceptos y de insumos de matriz,
// unidades por omisión del costo horario, logotipo (el de la Hoja Membretada) y caracteres del código consecutivo.
// AN.opcGenerales.datos() → promesa con las opciones (las usan la hoja y la matriz para los valores por omisión).
// Servidor: api/acrineo/opciones-generales.php
(function (AN) {
    'use strict';

    var API = 'api/acrineo/opciones-generales.php';
    var $ = function (id) { return document.getElementById(id); };
    var dlg = $('anOpcGenerales');
    var cache = null;

    function datos(recargar) {
        if (!cache || recargar) cache = AN.api.get(API).catch(function () { cache = null; return { opciones: {}, puede: false }; });
        return cache;
    }

    // Siguiente código consecutivo de concepto del presupuesto (para «Agregar registro»)
    function codigoConsecutivo(presupuestoId) {
        return AN.api.get(AN.api.url(API, { recurso: 'codigo', id: presupuestoId })).then(function (r) { return r.codigo; });
    }

    AN.opcGenerales = { datos: datos, codigoConsecutivo: codigoConsecutivo, abrir: function () {}, configuracion: function () {} };

    // ---------- Configuración (Shift+H): idioma, tema y acoplador; de cada usuario en este navegador ----------
    var cfgDlg = $('anConfiguracion');
    if (cfgDlg) {
        AN.ui.cerrables(cfgDlg);
        var leerLS = function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : v; } catch (e) { return d; } };
        var configuracion = function () {
            var t = leerLS('acri-tema', 'auto');
            cfgDlg.querySelectorAll('[name="anCfgTema"]').forEach(function (r) { r.checked = r.value === t; });
            $('anCfgAcoplador').checked = leerLS('acrineo.config.acoplador', '1') !== '0';
            $('anCfgIdioma').value = leerLS('acrineo.idioma', 'es') === 'en' ? 'en' : 'es';
            if (!cfgDlg.open) cfgDlg.showModal();
        };
        $('anCfgAceptar').addEventListener('click', function () {
            var sel = cfgDlg.querySelector('[name="anCfgTema"]:checked'), t = sel ? sel.value : 'auto';
            var idiomaAntes = leerLS('acrineo.idioma', 'es'), idioma = $('anCfgIdioma').value;
            try { localStorage.setItem('acri-tema', t); localStorage.setItem('acrineo.config.acoplador', $('anCfgAcoplador').checked ? '1' : '0'); localStorage.setItem('acrineo.idioma', idioma); } catch (e) { /* sin memoria */ }
            // Mismo efecto que el botón de tema (js/tema.js)
            if (t === 'auto') document.documentElement.removeAttribute('data-theme');
            else document.documentElement.setAttribute('data-theme', t === 'oscuro' ? 'dark' : 'light');
            document.querySelectorAll('[data-tema]').forEach(function (b) { b.dataset.tema = t; });
            cfgDlg.close();
            // El idioma se aplica al cargar la página (js/acrineo/idioma.js)
            if (idioma !== idiomaAntes) { location.reload(); return; }
            AN.ui.aviso('Configuración guardada. El acoplador se aplica al abrir un presupuesto.', 'ok');
        });
        document.addEventListener('keydown', function (e) {
            var en = document.activeElement, escribe = en && (/^(INPUT|TEXTAREA|SELECT)$/.test(en.tagName) || en.isContentEditable);
            if (e.shiftKey && !e.ctrlKey && !e.altKey && !e.metaKey && (e.key === 'H' || e.key === 'h') && !escribe && !document.querySelector('dialog[open]')) { e.preventDefault(); configuracion(); }
        });
        var btnCfg = $('anConfiguracionBoton');
        if (btnCfg) btnCfg.addEventListener('click', configuracion);
        AN.opcGenerales.configuracion = configuracion;
    }
    if (!dlg) return;
    AN.ui.cerrables(dlg);
    var form = $('anOgForm'), estado = $('anOgEstado');

    function aviso(t, tipo) { estado.textContent = t || ''; estado.className = 'an-estado' + (tipo ? ' ' + tipo : ''); }
    function pestana(n) {
        dlg.querySelectorAll('[data-og-tab]').forEach(function (b) { b.setAttribute('aria-selected', String(b.dataset.ogTab === n)); });
        dlg.querySelectorAll('[data-og-panel]').forEach(function (p) { p.hidden = p.dataset.ogPanel !== n; });
    }
    function limpiarErrores() {
        form.querySelectorAll('[data-error-de]').forEach(function (c) { c.classList.remove('con-error'); var s = c.querySelector('.an-error'); if (s) { s.hidden = true; s.textContent = ''; } });
    }

    async function abrir() {
        limpiarErrores();
        pestana('1');
        aviso('Cargando…', 'info');
        if (!dlg.open) dlg.showModal();
        var r = await datos(true);
        var o = r.opciones || {};
        Array.prototype.forEach.call(form.elements, function (el) { if (el.name && o[el.name] !== undefined) el.value = o[el.name]; });
        $('anOgLogo').hidden = !r.logo;
        if (r.logo) $('anOgLogo').src = r.logo;
        $('anOgLogoNo').hidden = !!r.logo;
        Array.prototype.forEach.call(form.elements, function (el) { el.disabled = !r.puede; });
        $('anOgAplicar').hidden = $('anOgAceptar').hidden = !r.puede;
        aviso(!r.disponible ? 'Falta aplicar la migración 040: se usan los valores por omisión.' : r.puede ? '' : 'Solo consulta: cambiarlas requiere el permiso «Configuración de ACRINEO».', r.disponible ? 'info' : 'error');
    }

    async function guardar(cerrar) {
        limpiarErrores();
        var cuerpo = {};
        Array.prototype.forEach.call(form.elements, function (el) { if (el.name) cuerpo[el.name] = el.value; });
        aviso('Guardando…', 'info');
        try {
            var r = await AN.api.post(API, cuerpo);
            cache = Promise.resolve({ opciones: r.opciones, puede: true, disponible: true });
            if (cerrar) { dlg.close(); AN.ui.aviso('Opciones generales guardadas.', 'ok'); } else aviso('Guardado.', 'ok');
        } catch (e) {
            Object.keys(e.errores || {}).forEach(function (k) {
                var c = form.querySelector('[data-error-de="' + k + '"]');
                if (!c) return;
                c.classList.add('con-error');
                var s = c.querySelector('.an-error');
                if (s) { s.hidden = false; s.textContent = e.errores[k]; }
                var p = c.closest('[data-og-panel]');
                if (p) pestana(p.dataset.ogPanel);
            });
            aviso(e.message, 'error');
        }
    }

    dlg.querySelectorAll('[data-og-tab]').forEach(function (b) { b.addEventListener('click', function () { pestana(b.dataset.ogTab); }); });
    $('anOgAplicar').addEventListener('click', function () { guardar(false); });
    $('anOgAceptar').addEventListener('click', function () { guardar(true); });
    form.addEventListener('submit', function (e) { e.preventDefault(); guardar(true); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'F11' && !e.ctrlKey && !e.altKey && !e.metaKey && !document.querySelector('dialog[open]')) { e.preventDefault(); abrir(); }
    });
    var btn = $('anOpcGeneralesBoton');
    if (btn) btn.addEventListener('click', abrir);
    AN.opcGenerales.abrir = abrir;
})(window.AcriNeo = window.AcriNeo || {});
