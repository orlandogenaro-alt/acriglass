// ACRINEO · Ventana «Resumen» del presupuesto (botón Resumen de la barra de la hoja): material, mano de obra, visitas a la
// obra y ganancia, lo presupuestado contra lo real. Las visitas planeadas se capturan aquí (Enter o al salir del campo).
// includes/acrineo/vistas/resumen.php · includes/acrineo/resumen.php (migración 046)
(function (AN) {
    'use strict';

    var H = AN.hoja;
    var $ = function (id) { return document.getElementById(id); };
    var dlg = $('anResumen');
    var boton = $('anHojaResumen');
    if (!H || !dlg || !boton) return;
    var esc = AN.ui.esc;
    var dinero = AN.ui.dinero;
    var cfg = window.ACRINEO || {};
    var puede = !!(cfg.permisos && cfg.permisos['presupuestos.editar']);
    var url = function () { return AN.api.url('api/acrineo/presupuestos.php', { id: H.id, recurso: 'resumen' }); };
    var datos = null;

    function estado(t, tipo) { var e = $('anRsEstado'); e.textContent = t || ''; e.className = 'an-estado' + (tipo ? ' ' + tipo : ''); }
    function num(n) { return String(Math.round((Number(n) || 0) * 10000) / 10000); }
    function margen(m) { return m === null || m === undefined ? '' : ' · ' + m.toFixed(1) + ' %'; }
    function fecha(f) { return AN.ui.fechaCorta(String(f || '').slice(0, 10)); }
    // Documentos de un importe real, para el title
    function docs(lista) {
        if (!lista || !lista.length) return 'Sin documentos';
        return lista.map(function (d) { return (d.fecha ? fecha(d.fecha) + '  ' : '') + d.doc + '  ' + dinero(d.importe); }).join('\n');
    }

    function fila(concepto, pres, real, opc) {
        opc = opc || {};
        var base = datos.presupuestado.venta;
        var dif = real === null || real === undefined || pres === null || opc.sinDif ? null : pres - real;
        return '<tr class="' + (opc.clase || '') + '"><td>' + esc(concepto) + '</td>'
            + '<td class="num">' + (pres === null ? '—' : dinero(pres)) + '</td>'
            + '<td class="num an-rs-pct">' + (pres === null || !base || opc.sinPct ? '' : (pres / base * 100).toFixed(1) + ' %') + '</td>'
            + '<td class="num"' + (opc.docs ? ' title="' + esc(docs(opc.docs)) + '"' : '') + '>' + (real === null || real === undefined ? '—' : dinero(real)) + '</td>'
            + '<td class="num ' + (dif === null ? '' : (opc.alReves ? dif > 0.005 : dif < -0.005) ? 'an-rs-mal' : 'an-rs-bien') + '">'
            + (dif === null ? '' : dinero(opc.alReves ? -dif : dif)) + '</td></tr>';
    }

    function pintar(d) {
        datos = d;
        var p = d.presupuestado, r = d.real;
        var hayReal = !!d.obra || r.gastado > 0 || r.facturado > 0;
        $('anRsCodigo').textContent = d.codigo;
        $('anRsNombre').textContent = d.nombre || '';
        $('anRsObra').textContent = d.obra ? 'Obra #' + d.obra.obra_id + ' · ' + (d.obra.estatus || '') + ' · ' + d.obra.avance_obra + ' % de avance'
            : d.obra_oculta ? 'Tiene obra ligada (sin permiso para verla)' : 'Sin obra ligada (Control de obra)';

        $('anRsMat').textContent = dinero(p.material);
        $('anRsMatReal').innerHTML = hayReal ? 'Real: <b>' + dinero(r.material) + '</b>' : 'Real: sin gastos aún';
        $('anRsMatReal').title = docs(r.material_det);
        $('anRsMo').textContent = dinero(p.mano_obra);
        $('anRsMoReal').innerHTML = hayReal ? 'Real: <b>' + dinero(r.mano_obra) + '</b>' : 'Real: sin gastos aún';
        $('anRsMoReal').title = docs(r.mano_obra_det);

        var vis = $('anRsVisitas');
        vis.value = p.visitas === null ? '' : p.visitas;
        vis.dataset.antes = vis.value;
        vis.disabled = !puede || !d.visitas_disponible;
        $('anRsVisReal').innerHTML = r.visitas === null ? (d.obra ? 'Reales: sin Bitácora' : 'Reales: liga la obra para contarlas')
            : 'Reales: <b>' + r.visitas + '</b>' + (p.visitas !== null && r.visitas > p.visitas ? ' <span class="an-rs-mal">(' + (r.visitas - p.visitas) + ' de más)</span>' : '');

        $('anRsGan').innerHTML = dinero(p.utilidad) + '<small>' + margen(p.margen) + '</small>';
        $('anRsGan').classList.toggle('an-rs-mal', p.utilidad < 0);
        $('anRsGanReal').innerHTML = hayReal ? 'Real: <b class="' + (r.utilidad < 0 ? 'an-rs-mal' : '') + '">' + dinero(r.utilidad) + '</b>' + margen(r.margen) : 'Real: sin gastos aún';

        var h = '';
        h += fila('Material', p.material, hayReal ? r.material : null, { docs: r.material_det });
        h += fila('Mano de obra', p.mano_obra, hayReal ? r.mano_obra : null, { docs: r.mano_obra_det });
        if (p.equipo) h += fila('Equipo y herramienta', p.equipo, null);
        if (p.otros || r.otros) h += fila(p.otros ? 'Otros (ajuste al costo directo) · gastos de obra' : 'Otros gastos de obra', p.otros, hayReal ? r.otros : null, { docs: r.otros_det });
        h += fila('Costo directo', p.costo_directo, hayReal ? r.gastado : null, { clase: 'an-rs-sub' });
        if (p.desglosado) {
            h += fila('Indirectos (' + num(p.factores.indirecto_campo + p.factores.indirecto_oficina) + ' %)', p.indirectos, null);
            if (p.financiamiento) h += fila('Financiamiento (' + num(p.factores.financiamiento) + ' %)', p.financiamiento, null);
            if (p.cargos) h += fila('Cargos adicionales (' + num(p.factores.cargos_adicionales) + ' %)', p.cargos, null);
            h += fila('Costo total', p.costo_total, null, { clase: 'an-rs-sub' });
        }
        h += fila('Venta sin IVA' + (hayReal ? ' · real: lo facturado' : ''), p.venta, hayReal ? r.facturado : null, { clase: 'an-rs-sub an-rs-venta', sinDif: true });
        h += fila('Ganancia' + (p.desglosado ? ' (utilidad ' + num(p.factores.utilidad) + ' %)' : ' (venta − costo directo)'), p.utilidad, hayReal ? r.utilidad : null,
            { clase: 'an-rs-total', alReves: true });
        $('anRsFilas').innerHTML = h;
        // En «Venta» la columna real es lo facturado: se aclara
        var trVenta = $('anRsFilas').querySelector('tr.an-rs-venta');
        if (trVenta && hayReal) trVenta.cells[3].title = 'Facturado en Microsip (sin IVA), ligado en Facturas y Easy-Glass';

        var lv = r.visitas_det || [];
        $('anRsVisDet').hidden = !lv.length;
        $('anRsVisFilas').innerHTML = lv.map(function (v) {
            return '<tr><td>' + esc(fecha(v.fecha)) + '</td><td>' + esc(v.asunto || '') + '</td><td>' + esc(v.responsable || '') + '</td></tr>';
        }).join('');

        var av = (d.avisos || []).slice();
        if (r.sin_real > 0) av.push('Hay ' + dinero(r.sin_real) + ' capturados en la obra sin importe real: todavía no cuentan en lo gastado.');
        $('anRsAvisos').hidden = !av.length;
        $('anRsAvisos').innerHTML = av.map(esc).join('<br>');
    }

    async function cargar() {
        estado('Calculando…', 'info');
        try { pintar(await AN.api.get(url())); estado(''); }
        catch (e) { estado(e.message, 'error'); }
    }

    async function guardarVisitas() {
        var vis = $('anRsVisitas');
        if (vis.disabled || vis.value === vis.dataset.antes) return;
        if (vis.value !== '' && !vis.checkValidity()) { estado('Las visitas van de 0 a 9999, sin decimales.', 'error'); return; }
        vis.dataset.antes = vis.value;
        try {
            var r = await AN.api.put(url(), { visitas: vis.value === '' ? null : +vis.value });
            pintar(r);
            estado(r.mensaje || 'Guardado.', 'ok');
        } catch (e) { estado(e.message, 'error'); }
    }

    function abrir() {
        $('anRsFilas').innerHTML = '';
        $('anRsAvisos').hidden = true;
        dlg.showModal();
        cargar();
    }

    $('anRsVisitas').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); guardarVisitas(); }
    });
    $('anRsVisitas').addEventListener('change', guardarVisitas);
    $('anRsRefrescar').addEventListener('click', cargar);
    dlg.addEventListener('click', function (e) { if (e.target.closest('[data-rs-cerrar]')) dlg.close(); });
    boton.addEventListener('click', abrir);
    AN.hojaResumen = { abrir: abrir };
})(window.AcriNeo = window.AcriNeo || {});
