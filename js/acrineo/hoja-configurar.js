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
        filas.innerHTML = '<tr class="an-vacio"><td colspan="8">Cargando…</td></tr>';
        if (!dlg.open) dlg.showModal();
        try {
            var r = await AN.api.get(AN.api.url(AN.api.PRESUPUESTOS, { id: H.ctx.id, recurso: 'historial' }));
            filas.innerHTML = (r.historial || []).map(function (h) {
                // Partida eliminada con respaldo (migración 047): botón «Restablecer» junto a la IP
                var accion = h.restablecido_en ? '<span class="an-hist-rest" title="' + esc(h.restablecido_en) + '">Restablecida por ' + esc(h.restablecido_por) + '</span>'
                    : h.con_respaldo ? '<button type="button" class="an-btn an-mini an-hist-restablecer" data-restablecer="' + h.id + '"'
                        + ' title="Volver a poner la partida con sus subpartidas y conceptos">Restablecer</button>' : '';
                return '<tr class="an-fila"><td>' + esc(AN.ui.fechaCorta(h.fecha)) + '</td><td>' + esc(h.usuario) + '</td>'
                    + '<td>' + esc(h.accion_texto) + '</td><td>' + esc(h.campo) + '</td><td>' + esc(h.valor_anterior) + '</td>'
                    + '<td>' + esc(h.valor_nuevo) + '</td><td>' + esc(h.ip) + '</td><td>' + accion + '</td></tr>';
            }).join('') || '<tr class="an-vacio"><td colspan="8">Sin movimientos.</td></tr>';
        } catch (e) {
            filas.innerHTML = '<tr class="an-vacio"><td colspan="8">' + esc(e.message) + '</td></tr>';
        }
    }

    async function restablecer(b) {
        var tr = b.closest('tr'), nombre = tr ? tr.children[4].textContent : '';
        if (!(await AN.ui.confirmar({ titulo: 'Restablecer partida',
            mensaje: '¿Volver a poner la partida ' + nombre + ' con sus subpartidas y conceptos en el presupuesto?', aceptar: 'Restablecer' }))) return;
        b.disabled = true;
        try {
            var r = await H.post({ accion: 'partida_restablecer', historial_id: +b.dataset.restablecer, partida_id: 0 });
            AN.ui.aviso('Partida restablecida' + (r.omitidos ? ' (' + r.omitidos + ' concepto(s) ya no existían en el catálogo)' : '') + '.', 'ok');
            if (r.partida_id && H.seleccionar) H.seleccionar(r.partida_id);
            bitacora();
        } catch (e) {
            b.disabled = false;
            AN.ui.aviso(e.message, 'error');
        }
    }

    if ($('anHistorial')) {
        AN.ui.cerrables($('anHistorial'));   // la X de la ventana (en la hoja no la conectaba nadie)
        $('anHistorialFilas').addEventListener('click', function (e) {
            var b = e.target.closest('[data-restablecer]');
            if (b) restablecer(b);
        });
    }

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
