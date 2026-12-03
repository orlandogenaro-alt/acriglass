<?php
// ACRINEO · Ventana «Control de obra» del presupuesto: la obra de Registro de Obras que viene de este presupuesto
// (abrirla en su pestaña) o, si no tiene, crearla prellenada o ligar una que ya existe.
// js/acrineo/hoja-obra.js · includes/acrineo/obra.php (migración 045)
require_once __DIR__ . '/campos.php';
?>
<dialog class="an-dialogo an-obra-dlg" id="anObra" aria-labelledby="anObraTitulo">
    <div class="an-titulo-barra"><?= anIcono('obra') ?><h2 id="anObraTitulo">Control de obra</h2>
        <button type="button" class="an-btn-cab an-icono" data-ob-cerrar title="Cerrar" aria-label="Cerrar"><?= anIcono('cerrar') ?></button></div>
    <div class="an-ob-cuerpo">
        <!-- Con obra ligada -->
        <div id="anObCon" hidden>
            <div class="an-ob-cab">
                <div><small class="an-ayuda">Obra <b id="anObNum"></b></small><h3 id="anObNombre"></h3></div>
                <span class="an-ob-estatus" id="anObEstatus"></span>
            </div>
            <div class="an-ob-avance" aria-label="Avance de la obra"><div id="anObBarra"></div><span id="anObAvance"></span></div>
            <dl class="an-ob-datos">
                <div><dt>Dirección</dt><dd id="anObDir"></dd></div>
                <div><dt>Contacto</dt><dd id="anObContacto"></dd></div>
                <div><dt>Responsables</dt><dd id="anObResp"></dd></div>
                <div><dt>Inicio · Término</dt><dd id="anObFechas"></dd></div>
            </dl>
            <p class="an-ayuda">En la obra se lleva el control: facturación y cobros, órdenes de trabajo, explosión y salidas de material,
                mano de obra, consumos, gastos, adjuntos, contrato, estimaciones y el programa (Gantt).</p>
            <p class="an-ayuda"><b>¿Te equivocaste de obra?</b> «Quitar liga» deja libre el presupuesto y la obra sigue como está.
                Si la obra no debía existir, cancélala en la obra (botón Cancelar): al cancelarla el presupuesto queda libre solo.</p>
        </div>
        <!-- Sin obra -->
        <div id="anObSin" hidden>
            <p>Este presupuesto todavía no tiene obra. Créala con los datos del presupuesto o liga una obra que ya esté registrada.</p>
            <div class="an-ob-opciones">
                <button type="button" class="an-btn an-primario" id="anObCrear"><?= anIcono('nuevo') ?>Crear obra desde este presupuesto</button>
            </div>
            <h3 class="an-ob-sub">Ligar a una obra existente</h3>
            <label class="an-buscar an-lg-buscar">
                <span class="an-buscar-ico"><?= anIcono('buscar') ?></span>
                <input type="search" id="anObQ" placeholder="Nombre, dirección o número de la obra…" aria-label="Buscar obra" autocomplete="off">
            </label>
            <div class="an-tabla-cont an-lg-lista">
                <table class="an-tabla" aria-label="Obras sin presupuesto de ACRINEO">
                    <thead><tr><th>#</th><th>Obra</th><th>Dirección</th><th>Estatus</th><th class="num">Avance</th><th></th></tr></thead>
                    <tbody id="anObResultados"></tbody>
                </table>
            </div>
        </div>
        <div id="anObAviso" class="an-aviso" hidden></div>
    </div>
    <div class="an-calculo-pie">
        <span id="anObEstado" class="an-estado" role="status"></span>
        <span class="an-flex"></span>
        <button type="button" class="an-btn an-peligro" id="anObQuitar" hidden>Quitar liga</button>
        <button type="button" class="an-btn an-texto" data-ob-cerrar>Cerrar</button>
        <button type="button" class="an-btn an-primario" id="anObAbrir" hidden><?= anIcono('abrir') ?>Abrir obra</button>
    </div>
</dialog>
