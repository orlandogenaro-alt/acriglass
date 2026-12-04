// ACRINEO · Catálogo › ⋮ › «Restaurar respaldo…»: lee en el navegador el .json de «Respaldar» y restaura cada presupuesto
// (uno por petición, para no mandar un archivo enorme de golpe) como presupuesto nuevo o encima del que tiene su mismo código.
(function (AN) {
    'use strict';
    function $(id) { return document.getElementById(id); }
    var esc = AN.ui.esc;
    var dlg = $('anRestaurarDlg');
    if (!dlg) return;
    var puedeCrear = dlg.dataset.crear === '1', puedeEditar = dlg.dataset.editar === '1';
    var st = { archivo: null, lista: [], existen: {} };

    AN.ui.cerrables(dlg);

    function abrir() {
        st = { archivo: null, lista: [], existen: {} };
        $('anRestaurarArchivo').value = '';
        $('anRestaurarInfo').textContent = '';
        $('anRestaurarEstado').textContent = '';
        $('anRestaurarFilas').innerHTML = '<tr class="an-vacio"><td colspan="7">Elige un archivo de respaldo.</td></tr>';
        $('anRestaurarAceptar').disabled = true;
        dlg.showModal();
    }

    function cuenta(p, tabla) { return p.datos && Array.isArray(p.datos[tabla]) ? p.datos[tabla].length : '—'; }

    function pintar() {
        $('anRestaurarFilas').innerHTML = st.lista.map(function (p, i) {
            var completo = !!(p.datos && Array.isArray(p.datos.acrineo_presupuestos));
            var ex = st.existen[p.codigo];
            var opciones = '';
            if (completo) {
                if (puedeCrear) opciones += '<option value="nuevo">Como presupuesto nuevo</option>';
                if (puedeEditar && ex) opciones += '<option value="reemplazar">Encima del actual (' + esc(p.codigo) + ')</option>';
            }
            opciones += '<option value="">No restaurar</option>';
            return '<tr class="an-fila"><td>' + esc(p.codigo) + '</td><td>' + esc(p.nombre) + '</td>'
                + '<td>' + cuenta(p, 'acrineo_partidas') + '</td><td>' + cuenta(p, 'acrineo_conceptos') + '</td>'
                + '<td>' + (ex ? (ex.eliminado ? 'Sí (eliminado)' : 'Sí') : 'No') + '</td>'
                + '<td><select data-modo="' + i + '"' + (completo ? '' : ' disabled') + '>' + opciones + '</select></td>'
                + '<td data-resultado="' + i + '">' + (completo ? '' : 'Respaldo del formato anterior: solo trae el Detalle, no se puede restaurar.') + '</td></tr>';
        }).join('') || '<tr class="an-vacio"><td colspan="7">El archivo no trae presupuestos.</td></tr>';
        $('anRestaurarAceptar').disabled = !st.lista.some(function (p) { return p.datos; });
    }

    $('anRestaurarArchivo').addEventListener('change', async function () {
        var f = this.files && this.files[0];
        if (!f) return;
        $('anRestaurarEstado').textContent = 'Leyendo…';
        try {
            var r = JSON.parse(await f.text());
            if (!r || !Array.isArray(r.presupuestos)) throw new Error('El archivo no es un respaldo de ACRINEO.');
            st.archivo = r;
            st.lista = r.presupuestos;
            $('anRestaurarInfo').textContent = 'Respaldo del ' + String(r.generado || '').slice(0, 16).replace('T', ' ')
                + (r.usuario ? ' · hecho por ' + r.usuario : '') + ' · ' + st.lista.length + ' presupuesto(s)';
            var ex = await AN.api.post(AN.api.url(AN.api.PRESUPUESTOS, { recurso: 'restaurar_existen' }),
                { codigos: st.lista.map(function (p) { return p.codigo; }) });
            st.existen = ex.existen || {};
            $('anRestaurarEstado').textContent = '';
            pintar();
        } catch (e) {
            st.lista = [];
            $('anRestaurarFilas').innerHTML = '<tr class="an-vacio"><td colspan="7">' + esc(e instanceof SyntaxError ? 'El archivo no es un JSON válido.' : e.message) + '</td></tr>';
            $('anRestaurarEstado').textContent = '';
            $('anRestaurarAceptar').disabled = true;
        }
    });

    $('anRestaurarAceptar').addEventListener('click', async function () {
        var tareas = [];
        dlg.querySelectorAll('select[data-modo]').forEach(function (s) { if (s.value) tareas.push({ i: +s.dataset.modo, modo: s.value }); });
        if (!tareas.length) { AN.ui.aviso('Elige en «Restaurar» cómo restaurar al menos un presupuesto.', 'info'); return; }
        var encima = tareas.filter(function (t) { return t.modo === 'reemplazar'; }).map(function (t) { return st.lista[t.i].codigo; });
        if (encima.length && !(await AN.ui.confirmar({ titulo: 'Restaurar encima del actual',
            mensaje: 'Se reemplazará el Detalle, las partidas, conceptos, matrices y opciones de ' + encima.join(', ')
                + ' por lo que trae el respaldo. Lo que se hizo después del respaldo se pierde.\n¿Continuar?',
            aceptar: 'Reemplazar', peligro: true }))) return;
        var btn = this, bien = 0;
        btn.disabled = true;
        for (var k = 0; k < tareas.length; k++) {
            var t = tareas[k], celda = dlg.querySelector('[data-resultado="' + t.i + '"]');
            $('anRestaurarEstado').textContent = 'Restaurando ' + (k + 1) + ' de ' + tareas.length + '…';
            celda.textContent = 'Restaurando…';
            try {
                var r = await AN.api.post(AN.api.url(AN.api.PRESUPUESTOS, { recurso: 'restaurar' }),
                    { modo: t.modo, generado: st.archivo.generado || '', presupuesto: st.lista[t.i] });
                celda.textContent = '✔ ' + (t.modo === 'nuevo' ? 'Quedó como ' : 'Restaurado ') + r.restaurado.codigo
                    + ' (' + r.restaurado.partidas + ' partidas, ' + r.restaurado.conceptos + ' conceptos)';
                dlg.querySelector('select[data-modo="' + t.i + '"]').value = '';
                bien++;
            } catch (e) {
                celda.textContent = '✖ ' + e.message;
            }
        }
        $('anRestaurarEstado').textContent = bien + ' de ' + tareas.length + ' restaurado(s).';
        btn.disabled = false;
        if (bien) {
            AN.ui.aviso(bien + ' presupuesto(s) restaurado(s).', 'ok');
            if (AN.catalogo) AN.catalogo.recargar();
        }
    });

    $('anMenuMas').addEventListener('click', function (e) {
        var b = e.target.closest('[data-menu="restaurar"]');
        if (b && !b.disabled) abrir();
    });

    AN.restaurarRespaldo = { abrir: abrir };
})(window.AcriNeo = window.AcriNeo || {});
