// ACRINEO · Botón «Configurar ▾» de la hoja del presupuesto (junto a «Imprimir ▾»).
// «Bitácora de cambios»: historial del presupuesto (quién, cuándo, qué campo, valor anterior y nuevo, IP) en la ventana anHistorial.
(function (AN) {
    'use strict';
    var H = AN.hoja = AN.hoja || {};
    function $(id) { return document.getElementById(id); }
    var esc = AN.ui.esc;

    async function bitacora() {
        var dlg = $('anHistorial'), filas = $('anHistorialFilas');
        if (!dlg || !filas || !H.ctx || !H.ctx.id) return;
        $('anHistorialTitulo').textContent = 'Bitácora de cambios · ' + (($('anHojaTitulo') || {}).textContent || '#' + H.ctx.id);
        filas.innerHTML = '<tr class="an-vacio"><td colspan="7">Cargando…</td></tr>';
        dlg.showModal();
        try {
            var r = await AN.api.get(AN.api.url(AN.api.PRESUPUESTOS, { id: H.ctx.id, recurso: 'historial' }));
            filas.innerHTML = (r.historial || []).map(function (h) {
                return '<tr class="an-fila"><td>' + esc(AN.ui.fechaCorta(h.fecha)) + '</td><td>' + esc(h.usuario) + '</td>'
                    + '<td>' + esc(h.accion_texto) + '</td><td>' + esc(h.campo) + '</td><td>' + esc(h.valor_anterior) + '</td>'
                    + '<td>' + esc(h.valor_nuevo) + '</td><td>' + esc(h.ip) + '</td></tr>';
            }).join('') || '<tr class="an-vacio"><td colspan="7">Sin movimientos.</td></tr>';
        } catch (e) {
            filas.innerHTML = '<tr class="an-vacio"><td colspan="7">' + esc(e.message) + '</td></tr>';
        }
    }

    if ($('anHistorial')) AN.ui.cerrables($('anHistorial'));   // la X de la ventana (en la hoja no la conectaba nadie)

    var btn = $('anHojaConfigurar'), menu = $('anHojaConfigurarMenu');
    function abrirMenu(abierto) {
        menu.hidden = !abierto;
        btn.setAttribute('aria-expanded', abierto ? 'true' : 'false');
        if (abierto) menu.querySelector('button').focus();
    }
    if (btn && menu) {
        btn.addEventListener('click', function (e) { e.stopPropagation(); abrirMenu(menu.hidden); });
        menu.addEventListener('click', function (e) {
            var b = e.target.closest('[data-configurar]');
            if (!b) return;
            abrirMenu(false);
            if (b.dataset.configurar === 'bitacora') bitacora();
        });
        document.addEventListener('click', function (e) { if (!menu.hidden && !e.target.closest('#anHojaConfigurarMenu')) abrirMenu(false); });
        menu.addEventListener('keydown', function (e) { if (e.key === 'Escape') { abrirMenu(false); btn.focus(); } });
    }

    AN.hojaConfigurar = { bitacora: bitacora };
})(window.AcriNeo = window.AcriNeo || {});
