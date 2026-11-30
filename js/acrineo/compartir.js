// ACRINEO · Compartir presupuesto con permisos (ventana «Compartir» del catálogo), como en Neodata PU Nube+:
// usuarios del sistema con nivel Lectura (solo consulta) o Escritura y fecha de vigencia. «Agregar usuario…» los toma
// del catálogo de usuarios; «Asignar a marcados» les pone el nivel y la vigencia de arriba; GUARDAR reemplaza la lista.
// Solo el propietario o un administrador la cambia. Servidor: api/acrineo/presupuestos.php?recurso=compartidos
(function (AN) {
    'use strict';

    var $ = function (id) { return document.getElementById(id); };
    if (!$('anCompartirFilas')) return;
    var esc = AN.ui.esc, cuerpo = $('anCompartirFilas');
    var st = { id: 0, filas: [], original: '' };

    function aviso(t, tipo) { var e = $('anCompartirEstado'); e.textContent = t || ''; e.className = 'an-estado' + (tipo ? ' ' + tipo : ''); }

    function pintar() {
        cuerpo.innerHTML = st.filas.map(function (f, i) {
            return '<tr class="an-fila"><td class="an-col-sel"><input type="checkbox" data-comp-marca="' + i + '"' + (f.marcado ? ' checked' : '') + ' aria-label="Marcar"></td>'
                + '<td>' + esc(f.nombre || f.usuario) + (f.nombre && f.nombre !== f.usuario ? ' <small class="an-ayuda">' + esc(f.usuario) + '</small>' : '') + '</td>'
                + '<td><select data-comp-nivel="' + i + '"><option value="escritura"' + (f.nivel === 'escritura' ? ' selected' : '') + '>Escritura</option><option value="lectura"' + (f.nivel === 'lectura' ? ' selected' : '') + '>Lectura</option></select></td>'
                + '<td><input type="date" data-comp-vig="' + i + '" value="' + esc(f.vigencia || '') + '"></td>'
                + '<td><button type="button" class="an-borrar" data-comp-quitar="' + i + '" title="Quitar" aria-label="Quitar a ' + esc(f.usuario) + '">✕</button></td></tr>';
        }).join('') || '<tr class="an-vacio"><td colspan="5">No está compartido con nadie en particular.</td></tr>';
        $('anCompartirNota').hidden = st.filas.length > 0;
    }

    async function cargar(id) {
        st.id = id;
        st.filas = [];
        pintar();
        aviso('Cargando…', 'info');
        try {
            var r = await AN.api.get(AN.api.url(AN.api.PRESUPUESTOS, { id: id, recurso: 'compartidos' }));
            st.filas = (r.compartidos || []).map(function (f) { return { usuario: f.usuario, nombre: f.nombre, nivel: f.nivel, vigencia: f.vigencia }; });
            st.original = JSON.stringify(st.filas);
            pintar();
            aviso(r.disponible ? '' : 'Falta aplicar la migración 041 para compartir con permisos.', r.disponible ? '' : 'error');
        } catch (e) { aviso(e.message, 'error'); }
    }

    $('anCompartirAgregar').addEventListener('click', async function () {
        var u = await AN.buscador.abrir('usuarios');
        if (!u) return;
        var login = u.extra || u.nombre;
        if (st.filas.some(function (f) { return f.usuario.toLowerCase() === String(login).toLowerCase(); })) { aviso('Ese usuario ya está en la lista.', 'error'); return; }
        st.filas.push({ usuario: login, nombre: u.nombre, nivel: $('anCompartirNivel').value, vigencia: $('anCompartirVigencia').value });
        pintar();
        aviso('Agregado. Recuerda GUARDAR.', 'info');
    });
    $('anCompartirAsignar').addEventListener('click', function () {
        var n = 0;
        st.filas.forEach(function (f) { if (f.marcado) { f.nivel = $('anCompartirNivel').value; f.vigencia = $('anCompartirVigencia').value; n++; } });
        pintar();
        aviso(n ? 'Asignado a ' + n + ' usuario(s). Recuerda GUARDAR.' : 'Marca primero los usuarios.', n ? 'info' : 'error');
    });
    cuerpo.addEventListener('change', function (e) {
        var t = e.target;
        if (t.dataset.compMarca !== undefined) st.filas[+t.dataset.compMarca].marcado = t.checked;
        if (t.dataset.compNivel !== undefined) st.filas[+t.dataset.compNivel].nivel = t.value;
        if (t.dataset.compVig !== undefined) st.filas[+t.dataset.compVig].vigencia = t.value;
    });
    cuerpo.addEventListener('click', function (e) {
        var b = e.target.closest('[data-comp-quitar]');
        if (!b) return;
        st.filas.splice(+b.dataset.compQuitar, 1);
        pintar();
    });
    $('anCompartirGuardar').addEventListener('click', async function () {
        aviso('Guardando…', 'info');
        try {
            var r = await AN.api.post(AN.api.url(AN.api.PRESUPUESTOS, { id: st.id, recurso: 'compartidos' }), {
                filas: st.filas.map(function (f) { return { usuario: f.usuario, nivel: f.nivel, vigencia: f.vigencia || '' }; })
            });
            st.filas = (r.compartidos || []).map(function (f) { return { usuario: f.usuario, nombre: f.nombre, nivel: f.nivel, vigencia: f.vigencia }; });
            st.original = JSON.stringify(st.filas);
            pintar();
            aviso(st.filas.length ? 'Guardado: compartido con ' + st.filas.length + ' usuario(s).' : 'Guardado: abierto a todos los que tienen permiso de ACRINEO.', 'ok');
        } catch (e) { aviso(e.message, 'error'); }
    });

    AN.compartirLista = { cargar: cargar };
})(window.AcriNeo = window.AcriNeo || {});
