<?php
// ACRINEO · Pestaña «Presupuesto completo» (F4) y panel «Opciones del presupuesto» (pestaña vertical de la izquierda).
// js/acrineo/hoja-completo.js · js/acrineo/hoja-opciones.js · includes/acrineo/completo.php
require_once __DIR__ . '/campos.php';
?>
<section class="an-completo-panel" id="anCompleto" role="tabpanel" aria-labelledby="anTabCompleto" hidden>
    <section class="an-ventana" aria-label="Todos los conceptos del presupuesto">
        <div class="an-barra an-barra-chica">
            <label class="an-buscar an-buscar-azul">
                <button type="button" class="an-buscar-ico an-buscar-modo" data-modo="contiene"></button>
                <input type="search" id="anCompletoQ" placeholder="Filtrar por partida, descripción de la partida, código, descripción…" aria-label="Filtrar el presupuesto completo">
            </label>
            <label class="an-check" title="Junta en un solo renglón cada código de concepto que está en varias partidas: suma su cantidad y su importe (como «Acumular códigos» de Neodata)"><input type="checkbox" id="anCompletoAcumular"> Acumular códigos</label>
            <span class="an-ayuda" id="anCompletoConteo"></span>
            <span class="an-flex"></span>
            <span class="an-ayuda" id="anCompletoEstado" role="status"></span>
            <span class="an-rejilla-btns" data-rejilla="completo_v2" data-tabla="anTablaCompleto">
                <button type="button" class="an-btn an-mini an-btn-cuenta" data-cols title="Columnas ocultas" aria-label="Columnas ocultas" aria-haspopup="true"><?= anIcono('ojo_no') ?><span>0</span></button>
                <button type="button" class="an-btn an-mini an-btn-cuenta" data-fijas title="Columnas fijas" aria-label="Columnas fijas" aria-haspopup="true"><?= anIcono('fijar') ?><span>0</span></button>
                <span class="an-menu-cont"><button type="button" class="an-btn an-primario an-icono an-redondo" data-menu title="Más opciones" aria-label="Más opciones" aria-haspopup="true" aria-expanded="false"><?= anIcono('mas') ?></button><div class="an-menu" role="menu" hidden></div></span>
            </span>
        </div>
        <div class="an-tabla-cont">
            <table class="an-tabla an-renglones an-completo" id="anTablaCompleto">
                <thead><tr>
                    <th class="an-col-sel" scope="col" title="Marca (M): los marcados sirven para el Cálculo «Sólo conceptos marcados»"><div class="an-th"><span>M</span></div></th>
                    <th scope="col" class="an-col-pa" title="Pendiente de analizar"><div class="an-th"><span>P.A.</span></div></th>
                    <th scope="col" class="num" title="Niveles de análisis de su matriz"><div class="an-th"><span>N</span></div></th>
                    <th scope="col" title="WBS de la partida"><div class="an-th"><span>WBS</span></div></th>
                    <th scope="col"><div class="an-th"><span>Partida</span></div></th>
                    <th scope="col"><div class="an-th"><span>Descripción de la partida</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>Renglón</span></div></th>
                    <th scope="col"><div class="an-th"><span>Código</span></div></th>
                    <th scope="col"><div class="an-th"><span>Descripción completa</span></div></th>
                    <th scope="col"><div class="an-th"><span>Unidad</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>Tipo</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>Cantidad</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>Costo</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>Precio</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>Importe</span></div></th>
                    <th scope="col" class="num" title="Porcentaje del importe del presupuesto"><div class="an-th"><span>% Participación</span></div></th>
                    <th scope="col" class="num" title="Porcentaje acumulado"><div class="an-th"><span>Acumulado %</span></div></th>
                    <th scope="col" class="num an-col-m2" title="Costo en la segunda moneda (Detalle › Otros: costo ÷ tipo de cambio)"><div class="an-th"><span>Costo 2</span></div></th>
                    <th scope="col" class="num an-col-m2" title="Precio en la segunda moneda"><div class="an-th"><span>Precio 2</span></div></th>
                    <th scope="col" class="num an-col-m2" title="Importe en la segunda moneda"><div class="an-th"><span>Importe 2</span></div></th>
                </tr></thead>
                <tbody id="anCompletoFilas"></tbody>
            </table>
        </div>
        <div class="an-pie"><span class="an-ayuda">Doble clic en un concepto abre su matriz · cantidad y costo se cambian aquí mismo (Enter o al salir del campo)</span><span class="an-flex"></span>Σ <b id="anCompletoTotal">$ 0.00</b></div>
    </section>
</section>

<!-- Opciones del presupuesto: pestaña vertical a la izquierda (como Neodata) -->
<button type="button" class="an-opciones-tab" id="anOpcionesBoton" aria-controls="anOpciones" aria-expanded="false">Opciones del Presupuesto</button>
<div class="an-opciones-velo" id="anOpcionesVelo" hidden></div>
<aside class="an-opciones" id="anOpciones" aria-label="Opciones del presupuesto" hidden>
    <div class="an-opciones-cab"><b>Opciones del Presupuesto</b><span class="an-flex"></span>
        <button type="button" class="an-btn an-icono an-texto" id="anOpcionesCerrar" title="Cerrar" aria-label="Cerrar"><?= anIcono('cerrar') ?></button></div>
    <label class="an-opciones-buscar"><?= anIcono('buscar') ?><input type="search" id="anOpcionesQ" placeholder="Buscar opción" aria-label="Buscar opción"></label>
    <nav class="an-opciones-lista" id="anOpcionesLista">
        <h3><span class="an-op-ico"><?= anIcono('cuadricula') ?></span>Catálogos</h3>
        <button type="button" data-opcion="cat_general"><span class="an-op-ico"><?= anIcono('cuadricula') ?></span><span>Catálogo general (F9)<small>Catálogos</small></span></button>
        <button type="button" data-opcion="cat_MAT"><span class="an-op-ico">M</span><span>Materiales<small>Catálogos</small></span></button>
        <button type="button" data-opcion="cat_MO"><span class="an-op-ico">MO</span><span>Mano de obra<small>Catálogos</small></span></button>
        <button type="button" data-opcion="cat_EQ"><span class="an-op-ico">EQ</span><span>Maquinaria<small>Catálogos</small></span></button>
        <h3><span class="an-op-ico"><?= anIcono('buscar') ?></span>Consultas</h3>
        <button type="button" data-opcion="completo"><span class="an-op-ico"><?= anIcono('cuadricula') ?></span><span>Presupuesto completo (F4)<small>Consultas</small></span></button>
        <button type="button" data-opcion="opc_generales"><span class="an-op-ico"><?= anIcono('config') ?></span><span>Opciones generales (F11)<small>Herramientas · de toda la organización</small></span></button>
        <button type="button" data-opcion="configuracion"><span class="an-op-ico"><?= anIcono('config') ?></span><span>Configuración (Shift + H)<small>Herramientas · tema y acoplador de insumos</small></span></button>
        <button type="button" data-opcion="unir"><span class="an-op-ico"><?= anIcono('subir') ?></span><span>Unir archivo intercambio<small>Herramientas · de 2 a 6 archivos de Neodata en un presupuesto</small></span></button>
        <button type="button" data-opcion="teclas"><span class="an-op-ico"><?= anIcono('config') ?></span><span>Teclas rápidas (F1)<small>Herramientas · lista de atajos de teclado</small></span></button>
        <button type="button" data-opcion="busqueda"><span class="an-op-ico"><?= anIcono('buscar') ?></span><span>Búsqueda general (F8)<small>Consultas · en todos los presupuestos</small></span></button>
        <h3><span class="an-op-ico"><?= anIcono('refrescar') ?></span>Procesos</h3>
        <button type="button" data-opcion="actualizar"><span class="an-op-ico"><?= anIcono('refrescar') ?></span><span>Actualizar costos y matrices (Ctrl + Shift + U)<small>Procesos</small></span></button>
        <button type="button" data-opcion="calculo"><span class="an-op-ico"><?= anIcono('calc') ?></span><span>Cálculo (F10)<small>Procesos</small></span></button>
        <button type="button" data-opcion="detalle"><span class="an-op-ico"><?= anIcono('aviso') ?></span><span>Detalle del presupuesto (F12)<small>Otros</small></span></button>
        <button type="button" data-opcion="pegado"><span class="an-op-ico"><?= anIcono('portapapeles') ?></span><span>Pegado especial (Excel)<small>Otros</small></span></button>
        <button type="button" data-opcion="recibir"><span class="an-op-ico"><?= anIcono('subir') ?></span><span>Recibir archivo de intercambio<small>Otros · crea un presupuesto nuevo desde Neodata</small></span></button>
        <button type="button" data-opcion="generar"><span class="an-op-ico"><?= anIcono('descargar') ?></span><span>Generar archivo de intercambio<small>Otros · baja este presupuesto en el formato de Neodata (.zip)</small></span></button>
        <button type="button" data-opcion="depurar"><span class="an-op-ico"><?= anIcono('limpiar') ?></span><span>Depurar presupuesto<small>Otros</small></span></button>
        <button type="button" data-opcion="renumerar"><span class="an-op-ico">#</span><span>Renumerar control<small>Otros</small></span></button>
        <h3><span class="an-op-ico">1×</span>Factores</h3>
        <button type="button" data-opcion="fasar"><span class="an-op-ico"><?= anIcono('calc') ?></span><span>FASAR (Ctrl + Shift + F)<small>Factores</small></span></button>
        <button type="button" data-opcion="sobrecosto"><span class="an-op-ico">$</span><span>Sobrecosto (Ctrl + Shift + S)<small>Factores</small></span></button>
        <h3><span class="an-op-ico"><?= anIcono('grafica') ?></span>Reporte</h3>
        <button type="button" data-opcion="reportes"><span class="an-op-ico"><?= anIcono('imprimir') ?></span><span>Imprimir reportes (Ctrl + P)<small>Presupuesto, análisis de P.U., explosión de insumos</small></span></button>
        <button type="button" data-opcion="grafica"><span class="an-op-ico"><?= anIcono('grafica') ?></span><span>Gráfica de la explosión de insumos<small>Reporte</small></span></button>
    </nav>
</aside>
