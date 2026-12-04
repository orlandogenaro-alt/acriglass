<?php
// ACRINEO · Ventana «Restaurar respaldo» del catálogo (js/acrineo/restaurar-respaldo.js). Se incluye si puede crear o editar.
?>
<dialog class="an-dialogo an-historial an-restaurar" id="anRestaurarDlg" aria-labelledby="anRestaurarTitulo"
        data-crear="<?= $puede['presupuestos.crear'] ? '1' : '0' ?>" data-editar="<?= $puede['presupuestos.editar'] ? '1' : '0' ?>">
    <div class="an-titulo-barra">
        <h2 id="anRestaurarTitulo">Restaurar respaldo</h2>
        <button type="button" class="an-cerrar" data-cerrar aria-label="Cerrar"><?= anIcono('cerrar') ?></button>
    </div>
    <div class="an-cuerpo">
        <p class="an-ayuda" style="margin-bottom:8px">Elige el archivo <b>.json</b> que bajaste con «Respaldar». Para cada presupuesto del archivo decide cómo restaurarlo:
            <b>Como presupuesto nuevo</b> crea otro ACN-… «(restaurado)» en BORRADOR y no toca el actual;
            <b>Encima del actual</b> reemplaza el Detalle, las partidas, conceptos, matrices y opciones del presupuesto con el mismo código por lo del respaldo
            (lo que se hizo después del respaldo se pierde).</p>
        <div style="display:flex;gap:8px;align-items:center;margin-bottom:8px">
            <input type="file" id="anRestaurarArchivo" accept=".json,application/json" aria-label="Archivo de respaldo">
            <span class="an-ayuda" id="anRestaurarInfo"></span>
        </div>
        <div class="an-tabla-cont" style="max-height:360px">
            <table class="an-tabla">
                <thead><tr>
                    <th><div class="an-th"><span>Código</span></div></th><th><div class="an-th"><span>Presupuesto</span></div></th>
                    <th><div class="an-th"><span>Partidas</span></div></th><th><div class="an-th"><span>Conceptos</span></div></th>
                    <th><div class="an-th"><span>En el sistema</span></div></th><th><div class="an-th"><span>Restaurar</span></div></th>
                    <th><div class="an-th"><span>Resultado</span></div></th>
                </tr></thead>
                <tbody id="anRestaurarFilas"><tr class="an-vacio"><td colspan="7">Elige un archivo de respaldo.</td></tr></tbody>
            </table>
        </div>
    </div>
    <div class="an-botonera">
        <span class="an-estado" id="anRestaurarEstado" role="status"></span>
        <span class="an-flex"></span>
        <button type="button" class="an-btn" data-cerrar>Cerrar</button>
        <button type="button" class="an-btn an-primario" id="anRestaurarAceptar" disabled>Restaurar</button>
    </div>
</dialog>
