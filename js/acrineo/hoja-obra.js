// ACRINEO · Ventana «Control de obra» (botón junto a Facturas y Easy-Glass): muestra la obra de Registro de Obras ligada
// al presupuesto y la abre en su pestaña del sistema; si no tiene, la crea prellenada (obra.php?acrineo=N, que se liga al
// guardarla) o liga una existente. includes/acrineo/vistas/obra.php · includes/acrineo/obra.php (migración 045)
(function (AN) {
    'use strict';

    var H = AN.hoja;
    var $ = function (id) { return document.getElementById(id); };
    var dlg = $('anObra');
    if (!H || !dlg) return;
    var esc = AN.ui.esc;
    var cfg = window.ACRINEO || {};
    var puede = !!(cfg.permisos && cfg.permisos['presupuestos.editar']);
    var URL_API = 'api/acrineo/presupuestos.php';
    var url = function (p) { return AN.api.url(URL_API, Object.assign({ id: H.id, recurso: 'obra' }, p || {})); };
    var obra = null;
    var busqueda = null;
    var enPestana = window.parent !== window;
    var codigo = ((cfg.hoja && cfg.hoja.codigo) || '');

    function estado(t, tipo) { var e = $('anObEstado'); e.textContent = t || ''; e.className = 'an-estado' + (tipo ? ' ' + tipo : ''); }
    function fecha(f) { return AN.ui.fechaCorta(String(f || '').slice(0, 10)); }

    function pintar(d) {
        obra = d.obra;
        $('anObAviso').hidden = d.disponible !== false;
        if (d.disponible === false) {
            $('anObAviso').textContent = 'Falta aplicar la migración 045 para ligar obras a los presupuestos de ACRINEO.';
            $('anObCon').hidden = $('anObSin').hidden = $('anObAbrir').hidden = $('anObQuitar').hidden = true;
            return;
        }
        $('anObCon').hidden = !obra;
        $('anObSin').hidden = !!obra;
        $('anObAbrir').hidden = !obra;
        $('anObQuitar').hidden = !obra || !puede;
        $('anObCrear').hidden = !puede;
        $('anObQ').disabled = !puede;
        if (obra) {
            $('anObNum').textContent = '#' + obra.obra_id;
            $('anObNombre').textContent = obra.nom_obra || '';
            $('anObEstatus').textContent = obra.estatus || '';
            $('anObEstatus').dataset.estatus = obra.estatus || '';
            $('anObBarra').style.width = Math.max(0, Math.min(100, obra.avance_obra)) + '%';
            $('anObAvance').textContent = obra.avance_obra + ' % de avance';
            $('anObDir').textContent = obra.direccion || '—';
            $('anObContacto').textContent = obra.contacto || '—';
            $('anObResp').textContent = obra.responsables || '—';
            $('anObFechas').textContent = (fecha(obra.fecha_ini) || '—') + ' · ' + (fecha(obra.fecha_fin) || '—');
            setTimeout(function () { $('anObAbrir').focus(); });
        } else {
            $('anObResultados').innerHTML = '<tr class="an-vacio"><td colspan="6">Escribe para buscar, o deja vacío para ver las más recientes.</td></tr>';
            if (puede) buscar();
        }
    }

    async function cargar() {
        try { pintar(await AN.api.get(url())); estado(''); }
        catch (e) { estado(e.message, 'error'); }
    }

    // Abre la obra (o la obra nueva prellenada) en una pestaña del sistema; fuera del sistema, en otra pestaña del navegador
    function abrirObra() {
        if (!obra) return;
        if (enPestana) {
            window.parent.postMessage({ tipo: 'abrir', modulo: 'Obras', id: obra.obra_id, titulo: 'Obra · ' + String(obra.nom_obra || '').split('\n')[0] }, location.origin);
            dlg.close();
        } else {
            window.open('obra.php?id=' + obra.obra_id, '_blank', 'noopener');
        }
    }

    function crearObra() {
        if (enPestana) {
            window.parent.postMessage({ tipo: 'nueva', modulo: 'Obras', acrineo: H.id, titulo: 'Obra nueva · ' + codigo }, location.origin);
            dlg.close();
        } else {
            window.open('obra.php?acrineo=' + H.id, '_blank', 'noopener');
        }
        AN.ui.aviso('Se abrió la obra nueva con los datos del presupuesto. Revisa dirección, contacto y responsable y GUARDA: queda ligada a ' + codigo + '.', 'info', 8000);
    }

    var buscar = AN.ui.retrasar(async function () {
        if (busqueda) busqueda.abort();
        busqueda = new AbortController();
        try {
            var r = await AN.api.get(url({ buscar: 1, q: $('anObQ').value.trim() }), { signal: busqueda.signal });
            var tb = $('anObResultados');
            var obras = r.obras || [];
            tb.innerHTML = obras.length ? obras.map(function (o) {
                return '<tr><td>' + o.obra_id + '</td><td>' + esc(o.nom_obra || '') + '</td><td class="an-lg-det" title="' + esc(o.direccion || '') + '">' + esc(o.direccion || '') + '</td>'
                    + '<td>' + esc(o.estatus || '') + '</td><td class="num">' + o.avance_obra + ' %</td>'
                    + '<td><button type="button" class="an-btn an-primario an-mini" data-ob-ligar="' + o.obra_id + '">Ligar</button></td></tr>';
            }).join('') : '<tr class="an-vacio"><td colspan="6">No hay obras sin presupuesto de ACRINEO con ese texto.</td></tr>';
        } catch (e) { if (e.name !== 'AbortError') estado(e.message, 'error'); }
    }, 300);

    async function ligar(obraId) {
        var tr = dlg.querySelector('[data-ob-ligar="' + obraId + '"]').closest('tr');
        if (!(await AN.ui.confirmar({ titulo: 'Ligar obra', mensaje: '¿Ligar la obra #' + obraId + ' «' + tr.cells[1].textContent + '» a ' + codigo + '?', aceptar: 'Ligar' }))) return;
        try { pintar(await AN.api.post(url(), { obra_id: obraId })); estado('Obra ligada.', 'ok'); }
        catch (e) { estado(e.message, 'error'); }
    }

    async function quitar() {
        if (!obra || !(await AN.ui.confirmar({ titulo: 'Quitar liga', mensaje: '¿Quitar la liga entre ' + codigo + ' y la obra #' + obra.obra_id + '? La obra NO se borra; solo deja de estar ligada a este presupuesto.', aceptar: 'Quitar liga', peligro: true }))) return;
        try { pintar(await AN.api.del(url())); estado('Liga quitada.', 'ok'); }
        catch (e) { estado(e.message, 'error'); }
    }

    function abrir() {
        $('anObCon').hidden = $('anObSin').hidden = $('anObAbrir').hidden = $('anObQuitar').hidden = $('anObAviso').hidden = true;
        $('anObQ').value = '';
        estado('Cargando…', 'info');
        dlg.showModal();
        cargar();
    }

    $('anObQ').addEventListener('input', buscar);
    $('anObAbrir').addEventListener('click', abrirObra);
    $('anObCrear').addEventListener('click', crearObra);
    $('anObQuitar').addEventListener('click', quitar);
    dlg.addEventListener('click', function (e) {
        var b = e.target.closest('[data-ob-ligar]');
        if (b) { ligar(+b.dataset.obLigar); return; }
        if (e.target.closest('[data-ob-cerrar]')) dlg.close();
    });
    $('anHojaObra').addEventListener('click', abrir);
    AN.hojaObra = { abrir: abrir };
})(window.AcriNeo = window.AcriNeo || {});
