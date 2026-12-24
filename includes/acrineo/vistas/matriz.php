<?php
// ACRINEO · Pestaña «Matriz» de la hoja: matriz de precio unitario de un concepto (js/acrineo/hoja-matriz.js).
// Se abre con doble clic en el concepto o con su botón P.U. Arriba los insumos de la matriz (lápiz = edición) y abajo
// el catálogo de insumos del sistema, de donde se copian con su «Cantidad a copiar».
require_once __DIR__ . '/campos.php';
$puedeMatriz = acrineoPuede('presupuestos.editar');
$icoUrl = '<svg class="i" viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg>';
$icoGuardar = '<svg class="i" viewBox="0 0 24 24"><path d="M5 3h11l3 3v13a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M8 3v5h7V3M8 21v-7h8v7"/></svg>';
$icoBillete = '<svg class="i" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 10v4M18 10v4"/></svg>';
$icoCopiar = '<svg class="i" viewBox="0 0 24 24"><path d="M3 11.5 21 4l-7.5 18-2.5-8z"/></svg>';
?>
<section class="an-matriz-panel" id="anMatriz" role="tabpanel" aria-labelledby="anTabMatriz" hidden>
    <!-- Encabezado: concepto -->
    <div class="an-matriz-cab">
        <span class="an-sucio" title="Existen cambios sin guardar"><?= anIcono('aviso') ?></span>
        <h2 id="anMatrizTitulo">Matriz de precio unitario</h2>
        <span id="anMatrizUrl"></span>
        <button type="button" class="an-btn-cab an-icono" id="anMatrizGrafica" title="Explosión de insumos (gráfica por tipo de insumo)" aria-label="Gráfica de la matriz"><?= anIcono('grafica') ?></button>
        <span class="an-flex"></span>
        <button type="button" class="an-btn-cab" id="anMatrizOcultarTexto" aria-pressed="false">Ocultar texto</button>
        <?php if ($puedeMatriz): ?>
        <button type="button" class="an-btn-cab an-icono" id="anMatrizGuardarCab" title="Guardar la matriz" aria-label="Guardar la matriz" disabled><?= $icoGuardar ?></button>
        <label class="an-check an-cab-check" title="Al concepto le falta terminar su análisis (columna P.A. de los conceptos)"><input type="checkbox" id="anMatrizPendiente"> Pendiente de analizar</label>
        <?php endif; ?>
    </div>
    <div class="an-matriz-texto" id="anMatrizTexto">
        <p id="anMatrizDesc"></p>
        <small class="an-ayuda" id="anMatrizConcepto"></small>
        <label class="an-matriz-obs" id="anMatrizObs" hidden><span>Observación (pendiente de analizar)</span>
            <textarea id="anMatrizObsTexto" rows="2" maxlength="1000" placeholder="Qué le falta al análisis de este concepto…"></textarea></label>
    </div>

    <!-- Insumos de la matriz -->
    <section class="an-ventana an-matriz-insumos" aria-label="Insumos de la matriz">
        <div class="an-barra an-barra-chica">
            <label class="an-buscar an-buscar-azul">
                <button type="button" class="an-buscar-ico an-buscar-modo" data-modo="contiene"></button>
                <input type="search" id="anMatrizQ" placeholder="Filtrar por código, descripción completa, unidad" aria-label="Filtrar los insumos de la matriz">
            </label>
            <span class="an-flex"></span>
            <?php if ($puedeMatriz): ?>
            <button type="button" class="an-btn an-icono" id="anMatrizEditar" title="Editar la matriz" aria-label="Editar la matriz" aria-pressed="false"><?= anIcono('editar') ?></button>
            <button type="button" class="an-btn an-icono" id="anMatrizDeshacer" title="Deshacer (Ctrl+Z)" aria-label="Deshacer" disabled>↶</button>
            <button type="button" class="an-btn an-icono" id="anMatrizRehacer" title="Rehacer (Ctrl+Y)" aria-label="Rehacer" disabled>↷</button>
            <button type="button" class="an-btn an-icono" id="anMatrizGuardar" title="Guardar" aria-label="Guardar" disabled><?= $icoGuardar ?></button>
            <button type="button" class="an-btn an-icono" id="anMatrizCancelar" title="Cancelar los cambios" aria-label="Cancelar los cambios" disabled><?= anIcono('cerrar') ?></button>
            <button type="button" class="an-btn an-icono an-peligro" id="anMatrizQuitar" title="Quitar los marcados" aria-label="Quitar los marcados" disabled><?= anIcono('borrar') ?></button>
            <span class="an-sep-barra" aria-hidden="true"></span>
            <button type="button" class="an-btn an-mini" id="anMatrizLibre" title="Agrega un renglón que no está en el catálogo">+ Renglón libre</button>
            <button type="button" class="an-btn an-mini" id="anMatrizActualizar" title="Toma el costo vigente del catálogo de insumos (no se guarda hasta GUARDAR)">Actualizar costos</button>
            <?php endif; ?>
            <?= $rejilla('matriz', 'anTablaMatriz') ?>
            <button type="button" class="an-btn an-icono an-btn-menu" id="anMatrizMenu" title="Mostrar las acciones" aria-label="Mostrar las acciones" aria-expanded="false" aria-controls="anMatrizRiel">
                <svg class="i" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
        <div class="an-matriz-cuerpo">
        <!-- Imagen del concepto (dibujo o foto del cancel), migración 052 -->
        <aside class="an-matriz-lado" id="anMatrizLado" aria-label="Imagen del concepto" tabindex="0">
            <div class="an-mimg" id="anMatrizImagen"></div>
            <input type="file" id="anMatrizImagenInput" accept="image/png,image/jpeg,image/webp,image/gif" hidden>
        </aside>
        <div class="an-matriz-centro">
        <div class="an-tabla-cont">
            <table class="an-tabla an-renglones an-matriz" id="anTablaMatriz">
                <thead><tr>
                    <th class="an-col-sel" scope="col"><div class="an-th"><input type="checkbox" id="anMatrizTodos" aria-label="Marcar todos" disabled></div></th>
                    <th scope="col" class="num an-col-n"><div class="an-th"><span>Renglón</span></div></th>
                    <th scope="col"><div class="an-th"><span>Código</span></div></th>
                    <th scope="col"><div class="an-th"><span>Descripción completa</span></div></th>
                    <th scope="col"><div class="an-th"><span>Tipo</span></div></th>
                    <th scope="col"><div class="an-th"><span>Unidad</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>Costo</span></div></th>
                    <th scope="col"><div class="an-th"><span>Cálculo</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>Cantidad</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>% Desp.</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>Importe</span></div></th>
                </tr></thead>
                <tbody id="anMatrizFilas"></tbody>
            </table>
        </div>
        <!-- Ubicación del concepto en el plano de obra (enlace + dónde va), migración 052 -->
        <div class="an-matriz-plano" id="anMatrizPlano"></div>
        </div>
        <!-- Acciones de la matriz: solo iconos; con la hamburguesa se despliegan con su nombre -->
        <nav class="an-matriz-riel" id="anMatrizRiel" aria-label="Acciones de la matriz">
            <?php if ($puedeMatriz): ?>
            <button type="button" class="an-riel-btn an-riel-primario" id="anMatrizAjustar" title="Ajuste del precio unitario"><?= $icoBillete ?><span>Ajustar precio unitario</span></button>
            <?php endif; ?>
            <button type="button" class="an-riel-btn" id="anMatrizCopiarRen" title="Copiar renglones (Ctrl+C): los marcados o, si no hay, todos; se pegan en la matriz de otro concepto"><svg class="i" viewBox="0 0 24 24"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h8"/></svg><span>Copiar renglones</span></button>
            <?php if ($puedeMatriz): ?>
            <button type="button" class="an-riel-btn" id="anMatrizPegarRen" title="Pegar renglones (Ctrl+V) copiados de otra matriz" disabled><?= anIcono('portapapeles') ?><span>Pegar renglones</span></button>
            <?php endif; ?>
            <button type="button" class="an-riel-btn" id="anMatrizAnterior" title="Matriz del concepto anterior de la partida"><svg class="i" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg><span>Anterior</span></button>
            <button type="button" class="an-riel-btn" id="anMatrizSiguiente" title="Matriz del concepto siguiente de la partida"><svg class="i" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg><span>Siguiente</span></button>
            <button type="button" class="an-riel-btn" id="anMatrizDesacoplar" aria-pressed="false" title="Oculta el catálogo de insumos de abajo"><svg class="i" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg><span>Desacoplar exp. ins.</span></button>
            <button type="button" class="an-riel-btn" id="anMatrizRegresar" title="Regresar al presupuesto"><svg class="i" viewBox="0 0 24 24"><path d="M20 5v7a3 3 0 0 1-3 3H5M10 10l-5 5 5 5"/></svg><span>Regresar</span></button>
        </nav>
        </div>
        <div class="an-pie an-matriz-pie">
            <span># <b id="anMatrizConteo">0</b></span>
            <span class="an-estado" id="anMatrizEstado" role="status"></span>
            <span class="an-matriz-totales" id="anMatrizTotales" aria-live="polite"></span>
        </div>
    </section>

    <div class="an-divisor an-divisor-y" data-divisor="matriz" data-eje="y" aria-label="Alto de los insumos de la matriz"></div>

    <!-- Catálogo de insumos del sistema -->
    <section class="an-ventana an-matriz-catalogo" aria-label="Insumos para la matriz">
        <div class="an-barra an-barra-chica">
            <span class="an-segmento" role="group" aria-label="De dónde se toman los insumos">
                <button type="button" data-fuente="explosion" aria-pressed="false" title="Los insumos que ya usan las matrices de este presupuesto (explosión de insumos acoplada)">Explosión del presupuesto</button>
                <button type="button" data-fuente="catalogo" aria-pressed="true" title="El catálogo de insumos del sistema, con su precio vigente (el «maestro»)">Catálogo de insumos</button>
            </span>
            <label class="an-buscar an-buscar-azul">
                <button type="button" class="an-buscar-ico an-buscar-modo" data-modo="contiene"></button>
                <input type="search" id="anInsumosQ" placeholder="Filtrar por código, descripción, unidad, familia…" aria-label="Filtrar el catálogo de insumos">
            </label>
            <span class="an-ayuda" id="anInsumosConteo"></span>
            <span class="an-flex"></span>
            <?php if ($puedeMatriz): ?>
            <button type="button" class="an-btn an-mini an-primario" id="anInsumosCopiar" disabled title="Copia los marcados a la matriz con su «Cantidad a copiar»"><?= $icoCopiar ?> Copiar a la matriz</button>
            <?php endif; ?>
            <?= $rejilla('insumos', 'anTablaInsumos') ?>
        </div>
        <div class="an-tabla-cont">
            <table class="an-tabla an-insumos-tabla" id="anTablaInsumos">
                <thead><tr>
                    <th class="an-col-sel" scope="col"><div class="an-th"></div></th>
                    <th scope="col"><div class="an-th"><span>Código</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>Cantidad a copiar</span></div></th>
                    <th scope="col"><div class="an-th"><span>Descripción completa</span></div></th>
                    <th scope="col"><div class="an-th"><span>Unidad</span></div></th>
                    <th scope="col"><div class="an-th"><span>Tipo</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>Costo</span></div></th>
                    <th scope="col"><div class="an-th"><span data-cat="Familia" data-exp="N">Familia</span></div></th>
                    <th scope="col"><div class="an-th"><span data-cat="Proveedor" data-exp="Cant. exp. ins.">Proveedor</span></div></th>
                    <th scope="col"><div class="an-th"><span data-cat="Fecha precio" data-exp="Importe">Fecha precio</span></div></th>
                    <th scope="col"><div class="an-th"><span data-cat="Clave Microsip" data-exp="En matrices">Clave Microsip</span></div></th>
                </tr></thead>
                <tbody id="anInsumosFilas"></tbody>
            </table>
        </div>
        <div class="an-pie" id="anInsumosPie" hidden>
            <button type="button" class="an-btn an-mini" id="anInsumosMas">Ver más</button>
        </div>
    </section>
</section>

<?php if ($puedeMatriz): ?>
<!-- Ajuste del precio unitario: lleva el costo directo de la matriz al deseado ajustando las cantidades de los tipos marcados -->
<dialog class="an-dialogo an-chico an-ajuste" id="anAjuste" aria-labelledby="anAjusteTitulo">
    <div class="an-titulo-barra">
        <?= $icoBillete ?>
        <h2 id="anAjusteTitulo">Ajuste del precio unitario</h2>
        <button type="button" class="an-cerrar" data-ajuste-cerrar aria-label="Cerrar"><?= anIcono('cerrar') ?></button>
    </div>
    <div class="an-cuerpo">
        <div class="an-ajuste-fila">
            <span>Costo directo actual:</span>
            <b id="anAjusteActual">$ 0.00</b>
            <select id="anAjusteMoneda" aria-label="Moneda"></select>
        </div>
        <label class="an-ajuste-fila">
            <span>Costo directo deseado:</span>
            <input type="number" id="anAjusteDeseado" min="0" step="any" inputmode="decimal">
        </label>
        <fieldset class="an-ajuste-tipos">
            <legend>Tipos de insumos</legend>
            <label class="an-ajuste-todos"><input type="checkbox" id="anAjusteTodos" checked> Marcar todos</label>
            <div id="anAjusteTipos"></div>
        </fieldset>
        <p class="an-ayuda">Se ajustan las cantidades de los insumos de los tipos marcados; sus costos no cambian. Nada se guarda hasta GUARDAR.</p>
    </div>
    <div class="an-botonera">
        <span class="an-estado" id="anAjusteEstado" role="status"></span>
        <button type="button" class="an-btn an-primario" id="anAjusteAceptar">Aceptar</button>
        <button type="button" class="an-btn an-texto" data-ajuste-cerrar>Cancelar</button>
    </div>
</dialog>
<?php endif; ?>

<!-- «Participa»: en qué conceptos y matrices se usa un insumo (clic derecho en la matriz o en los insumos de abajo) -->
<dialog class="an-dialogo an-participa" id="anParticipa" aria-labelledby="anParticipaTitulo">
    <div class="an-titulo-barra"><h2 id="anParticipaTitulo">Participa</h2>
        <button type="button" class="an-btn-cab an-icono" data-participa-cerrar title="Cerrar" aria-label="Cerrar"><?= anIcono('cerrar') ?></button></div>
    <div class="an-participa-cuerpo">
        <p class="an-ayuda" id="anParticipaInsumo"></p>
        <div class="an-tabla-cont">
            <table class="an-tabla">
                <thead><tr>
                    <th scope="col"><div class="an-th"><span>Concepto</span></div></th>
                    <th scope="col"><div class="an-th"><span>Descripción</span></div></th>
                    <th scope="col"><div class="an-th"><span>Matriz</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>Cantidad</span></div></th>
                    <th scope="col" class="num"><div class="an-th"><span>Cant. en el presupuesto</span></div></th>
                    <th scope="col"><div class="an-th"></div></th>
                </tr></thead>
                <tbody id="anParticipaFilas"></tbody>
            </table>
        </div>
    </div>
    <div class="an-pie"><span class="an-estado" id="anParticipaEstado" role="status"></span>
        <button type="button" class="an-btn" data-participa-cerrar>CERRAR</button></div>
</dialog>
