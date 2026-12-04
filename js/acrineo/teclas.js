// ACRINEO · Teclas rápidas generales (como en Neodata PU Nube+), en el Catálogo de presupuestos y en la hoja:
//   F1                 ventana «Teclas rápidas» con la lista de atajos (includes/acrineo/vistas/dialogos.php)
//   Ctrl+Shift+A       Catálogo de presupuestos (en el catálogo, pone el cursor en su buscador)
//   Ctrl+Shift+M       Catálogo de maestros: se elige un presupuesto y se abre como maestro (solo consulta, &maestro=1)
// Las del presupuesto (F4, F9, F10, F12, Ctrl+Shift+S/U/F) siguen en hoja-opciones.js.
(function (AN) {
    'use strict';

    var dlg = document.getElementById('anTeclas');
    if (!dlg) return;
    if (AN.ui && AN.ui.cerrables) AN.ui.cerrables(dlg);
    var enCatalogo = !!document.getElementById('anBuscar') && !(AN.hoja && AN.hoja.ctx);

    function abrir() { if (!dlg.open) dlg.showModal(); }

    function catalogo() {
        if (enCatalogo) { var q = document.getElementById('anBuscar'); q.focus(); q.select(); return; }
        location.href = 'acrineo-presupuestos.php';
    }

    async function maestros() {
        if (!AN.buscador) return;
        var m = await AN.buscador.abrir('presupuestos');
        if (m && m.id) location.href = 'acrineo-hoja.php?id=' + m.id + '&maestro=1';
    }

    document.addEventListener('keydown', function (e) {
        var otroDialogo = document.querySelector('dialog[open]:not(#anTeclas)');
        if (e.key === 'F1' && !e.ctrlKey && !e.altKey && !e.metaKey && !e.shiftKey) {
            e.preventDefault();
            if (!otroDialogo) { if (dlg.open) dlg.close(); else abrir(); }
            return;
        }
        if (!(e.ctrlKey || e.metaKey) || !e.shiftKey || e.altKey || otroDialogo) return;
        var k = (e.key || '').toLowerCase();
        if (k === 'a') { e.preventDefault(); if (dlg.open) dlg.close(); catalogo(); }
        else if (k === 'm') { e.preventDefault(); if (dlg.open) dlg.close(); maestros(); }
    });

    AN.teclas = { abrir: abrir };
})(window.AcriNeo = window.AcriNeo || {});
