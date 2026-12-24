<?php
// ACRINEO · Ventana «Facturas y Easy-Glass» del presupuesto: busca facturas y pedidos de Microsip y presupuestos de
// Easy-Glass (la misma búsqueda de Asignar Cotización de Obras) y los liga al presupuesto para comparar contra su precio.
// js/acrineo/hoja-ligados.js · includes/acrineo/ligados.php
require_once __DIR__ . '/campos.php';
require_once __DIR__ . '/../ligados.php';
?>
<dialog class="an-dialogo an-ligados-dlg" id="anLigados" aria-labelledby="anLigadosTitulo">
    <div class="an-titulo-barra"><?= anIcono('ligar') ?><h2 id="anLigadosTitulo">Facturas y Easy-Glass del presupuesto</h2>
        <button type="button" class="an-btn-cab an-icono" data-lg-cerrar title="Cerrar" aria-label="Cerrar"><?= anIcono('cerrar') ?></button></div>
    <div class="an-lg-cuerpo">
        <div class="an-lg-resumen" id="anLgResumen"></div>

        <section class="an-lg-seccion">
            <h3>Ligados a este presupuesto</h3>
            <div class="an-tabla-cont an-lg-lista">
                <table class="an-tabla" aria-label="Folios ligados">
                    <thead><tr><th>Origen</th><th>Folio</th><th>Fecha</th><th>Cliente</th><th>Detalle</th><th class="num">Total</th><th>Estatus</th><th>Ligó</th><th></th></tr></thead>
                    <tbody id="anLgFilas"><tr class="an-vacio"><td colspan="9">Cargando…</td></tr></tbody>
                </table>
            </div>
        </section>

        <section class="an-lg-seccion" id="anLgBuscarSec">
            <h3>Ligar una factura o folio</h3>
            <label class="an-buscar an-lg-buscar">
                <span class="an-buscar-ico"><?= anIcono('buscar') ?></span>
                <input type="search" id="anLgQ" placeholder="Folio de factura, pedido o Easy-Glass (A2080, EG9815, 9815), cliente o descripción…" aria-label="Buscar folio" autocomplete="off">
            </label>
            <div class="an-tabla-cont an-lg-lista">
                <table class="an-tabla" aria-label="Resultados de la búsqueda">
                    <thead><tr><th>Origen</th><th>Folio</th><th>Fecha</th><th>Cliente</th><th>Detalle</th><th class="num">Total</th><th>Estatus</th><th></th></tr></thead>
                    <tbody id="anLgResultados"><tr class="an-vacio"><td colspan="8">Escribe al menos 2 letras o números para buscar en Microsip y Easy-Glass (últimos 24 meses).</td></tr></tbody>
                </table>
            </div>
        </section>

        <!-- Notas de negocios que no facturan, mano de obra u otros gastos, escritos a mano (migración 044) -->
        <details class="an-lg-seccion an-lg-manual" id="anLgManualSec">
            <summary><h3><span id="anLgMTitulo">Agregar nota o gasto a mano</span> <small>(notas de remisión sin factura, mano de obra…)</small></h3></summary>
            <form id="anLgManual" class="an-lg-manual-form" autocomplete="off" novalidate>
                <div class="an-campo"><label for="anLgMCat">Tipo<i>*</i></label><select id="anLgMCat" name="categoria"></select></div>
                <div class="an-campo"><label for="anLgMFolio">No. de nota</label><input id="anLgMFolio" name="folio" maxlength="30" placeholder="N-10655 (opcional)"></div>
                <div class="an-campo"><label for="anLgMFecha">Fecha<i>*</i></label><input id="anLgMFecha" name="fecha" type="date" required></div>
                <div class="an-campo"><label for="anLgMProv">Proveedor / quién cobra</label><input id="anLgMProv" name="proveedor" maxlength="200" placeholder="Dorsa Jamh"></div>
                <div class="an-campo"><label for="anLgMTotal">Total $<i>*</i></label><input id="anLgMTotal" name="total" inputmode="decimal" required placeholder="102.00"></div>
                <div class="an-campo an-lg-m-desc"><label for="anLgMDet">Descripción<i>*</i></label><input id="anLgMDet" name="detalle" maxlength="250" required placeholder="1 JA 3&quot; 6, 1 tapón 6 · pago transferencia"></div>
                <div class="an-campo"><label for="anLgMArch">Foto o PDF de la nota</label><input id="anLgMArch" type="file" multiple accept="<?= '.' . implode(',.', array_keys(ACRINEO_LG_ARCH_EXT)) ?>,image/*"></div>
                <div class="an-lg-m-btn"><button type="button" class="an-btn an-texto" id="anLgMCancelar" hidden>Cancelar</button>
                    <button type="submit" class="an-btn an-primario" id="anLgMBoton">Agregar</button></div>
            </form>
        </details>

        <section class="an-lg-seccion" id="anLgArchSec">
            <h3>Archivos del presupuesto <small>(facturas, notas escaneadas, fotos, Excel, XML…)</small></h3>
            <div class="an-lg-arch-barra" id="anLgArchBarra">
                <label class="an-btn an-mini" tabindex="0" role="button"><?= anIcono('subir') ?>Subir archivos…
                    <input type="file" id="anLgArchInput" multiple hidden accept="<?= '.' . implode(',.', array_keys(ACRINEO_LG_ARCH_EXT)) ?>,image/*"></label>
                <label class="an-lg-arch-de">de <select id="anLgArchLigado" aria-label="El archivo es de"><option value="">General del presupuesto</option></select></label>
                <span class="an-ayuda">o arrástralos aquí · máx. <?= ACRINEO_DOC_MAX / 1024 / 1024 ?> MB c/u (las fotos grandes se reducen solas)</span>
            </div>
            <div class="an-tabla-cont an-lg-lista" id="anLgArchZona">
                <table class="an-tabla" aria-label="Archivos del presupuesto">
                    <thead><tr><th>Archivo</th><th>De</th><th class="num">Tamaño</th><th>Subió</th><th></th></tr></thead>
                    <tbody id="anLgArchivos"><tr class="an-vacio"><td colspan="5">Cargando…</td></tr></tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="an-calculo-pie">
        <span id="anLgEstado" class="an-estado" role="status"></span>
        <span class="an-flex"></span>
        <button type="button" class="an-btn an-texto" data-lg-cerrar>Cerrar</button>
    </div>
</dialog>
