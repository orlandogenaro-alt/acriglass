<?php
// ACRINEO · Ventana «Resumen» del presupuesto (para dirección): material, mano de obra, visitas a la obra y ganancia,
// lo presupuestado contra lo real. js/acrineo/hoja-resumen.js · includes/acrineo/resumen.php
require_once __DIR__ . '/campos.php';
?>
<dialog class="an-dialogo an-resumen-dlg" id="anResumen" aria-labelledby="anRsTitulo">
    <div class="an-titulo-barra"><?= anIcono('grafica') ?><h2 id="anRsTitulo">Resumen del presupuesto</h2>
        <button type="button" class="an-btn-cab an-icono" data-rs-cerrar title="Cerrar" aria-label="Cerrar"><?= anIcono('cerrar') ?></button></div>
    <div class="an-rs-cuerpo">
        <div class="an-rs-cab"><b id="anRsCodigo"></b> <span id="anRsNombre"></span><span class="an-flex"></span><small class="an-ayuda" id="anRsObra"></small></div>

        <div class="an-rs-tarjetas">
            <section class="an-rs-tarjeta">
                <h3>Material</h3>
                <div class="an-rs-cifra" id="anRsMat"></div>
                <div class="an-rs-real" id="anRsMatReal"></div>
            </section>
            <section class="an-rs-tarjeta">
                <h3>Mano de obra</h3>
                <div class="an-rs-cifra" id="anRsMo"></div>
                <div class="an-rs-real" id="anRsMoReal"></div>
            </section>
            <section class="an-rs-tarjeta">
                <h3>Visitas a la obra</h3>
                <div class="an-rs-cifra an-rs-visitas">
                    <input type="number" id="anRsVisitas" min="0" max="9999" step="1" inputmode="numeric" placeholder="—" aria-label="Visitas planeadas" title="Visitas planeadas (medir, instalar, revisar…). Enter para guardar.">
                    <small>planeadas</small>
                </div>
                <div class="an-rs-real" id="anRsVisReal"></div>
            </section>
            <section class="an-rs-tarjeta an-rs-ganancia">
                <h3>Ganancia</h3>
                <div class="an-rs-cifra" id="anRsGan"></div>
                <div class="an-rs-real" id="anRsGanReal"></div>
            </section>
        </div>

        <div class="an-tabla-cont">
            <table class="an-tabla an-rs-tabla" aria-label="Presupuestado contra real">
                <thead><tr><th>Concepto</th><th class="num">Presupuestado</th><th class="num">%</th><th class="num">Real (gastado)</th><th class="num">Diferencia</th></tr></thead>
                <tbody id="anRsFilas"></tbody>
            </table>
        </div>
        <p class="an-ayuda">Presupuestado: la explosión de insumos del presupuesto y sus factores de sobrecosto, sin IVA.
            Real: lo gastado en la obra ligada (salidas de material, mano de obra y gastos con importe real) más las compras y notas
            de «Facturas y Easy-Glass». La ganancia real es la venta sin IVA menos lo gastado hasta hoy (si se cobra todo).
            Las visitas reales son las notas de tipo «Visita» de la Bitácora de la obra. Pasa el mouse sobre un importe real para ver sus documentos.</p>

        <details class="an-rs-visitas-det" id="anRsVisDet" hidden>
            <summary>Visitas anotadas en la Bitácora</summary>
            <table class="an-tabla"><thead><tr><th>Fecha</th><th>Asunto</th><th>Responsable</th></tr></thead><tbody id="anRsVisFilas"></tbody></table>
        </details>
        <div id="anRsAvisos" class="an-aviso" hidden></div>
    </div>
    <div class="an-calculo-pie">
        <span id="anRsEstado" class="an-estado" role="status"></span>
        <span class="an-flex"></span>
        <button type="button" class="an-btn an-texto" id="anRsRefrescar" title="Volver a calcular"><?= anIcono('refrescar') ?>Actualizar</button>
        <button type="button" class="an-btn an-primario" data-rs-cerrar>Cerrar</button>
    </div>
</dialog>
