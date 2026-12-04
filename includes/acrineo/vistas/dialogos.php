<?php
// ACRINEO · Ventanas auxiliares: confirmación, búsqueda en catálogos, historial, compartir y vista previa de documentos.
require_once __DIR__ . '/campos.php';
?>
<!-- Confirmación (AcriNeo.ui.confirmar) -->
<dialog class="an-dialogo an-chico" id="anConfirmar" aria-labelledby="anConfirmarTitulo">
    <div class="an-titulo-barra"><h2 id="anConfirmarTitulo">Confirmar</h2></div>
    <div class="an-cuerpo"><p id="anConfirmarTexto"></p></div>
    <div class="an-botonera">
        <span class="an-flex"></span>
        <button type="button" class="an-btn" data-respuesta="no" id="anConfirmarNo">Cancelar</button>
        <button type="button" class="an-btn an-primario" data-respuesta="si" id="anConfirmarSi">Aceptar</button>
    </div>
</dialog>

<!-- Búsqueda en catálogos (js/acrineo/buscador.js) -->
<dialog class="an-dialogo an-buscador" id="anBuscador" aria-labelledby="anBuscadorTitulo">
    <div class="an-titulo-barra">
        <h2 id="anBuscadorTitulo">Buscar</h2>
        <button type="button" class="an-cerrar" data-cerrar aria-label="Cerrar"><?= anIcono('cerrar') ?></button>
    </div>
    <div class="an-cuerpo">
        <label class="an-buscar" style="max-width:none">
            <?= anIcono('buscar') ?>
            <input type="search" id="anBuscadorQ" placeholder="Escribe para filtrar…" aria-label="Buscar en el catálogo">
        </label>
        <div class="an-tabla-cont">
            <table class="an-tabla">
                <thead><tr><th><div class="an-th"><span>Nombre</span></div></th><th id="anBuscadorExtra"><div class="an-th"><span></span></div></th></tr></thead>
                <tbody id="anBuscadorFilas"></tbody>
            </table>
        </div>
        <div class="an-pie" style="border:none;background:none;padding:0">
            <span id="anBuscadorConteo"></span><span class="an-flex"></span>
            <button type="button" class="an-btn an-mini" id="anBuscadorMas" hidden>Ver más</button>
        </div>
        <form class="an-alta" id="anBuscadorAlta" hidden novalidate>
            <div class="an-campo" data-error-de="alta.nombre"><label for="anAltaNombre">Nueva empresa · Nombre:<i>*</i></label>
                <input type="text" id="anAltaNombre" maxlength="150" required><small class="an-error" hidden></small></div>
            <div class="an-campo" data-error-de="alta.rfc"><label for="anAltaRfc">RFC:</label>
                <input type="text" id="anAltaRfc" maxlength="13"><small class="an-error" hidden></small></div>
            <button type="submit" class="an-btn">Agregar</button>
        </form>
    </div>
    <div class="an-botonera">
        <span class="an-estado" id="anBuscadorEstado" role="status"></span>
        <button type="button" class="an-btn" data-cerrar>Cancelar</button>
        <button type="button" class="an-btn an-primario" id="anBuscadorElegir" disabled>Seleccionar</button>
    </div>
</dialog>

<!-- Teclas rápidas F1 (js/acrineo/teclas.js) -->
<dialog class="an-dialogo an-teclas" id="anTeclas" aria-labelledby="anTeclasTitulo">
    <div class="an-titulo-barra">
        <h2 id="anTeclasTitulo">Teclas rápidas</h2>
        <button type="button" class="an-cerrar" data-cerrar aria-label="Cerrar"><?= anIcono('cerrar') ?></button>
    </div>
    <div class="an-cuerpo">
        <table class="an-tabla an-teclas-tabla">
            <tbody>
                <tr class="an-grupo"><td colspan="2">En cualquier parte de ACRINEO</td></tr>
                <tr><td><kbd>F1</kbd></td><td>Esta ventana de teclas rápidas</td></tr>
                <tr><td><kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>A</kbd></td><td>Catálogo de presupuestos</td></tr>
                <tr><td><kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>M</kbd></td><td>Catálogo de maestros (elige un presupuesto y se abre como maestro, solo consulta)</td></tr>
                <tr><td><kbd>F8</kbd></td><td>Búsqueda general en todos los presupuestos</td></tr>
                <tr><td><kbd>Shift</kbd>+<kbd>H</kbd></td><td>Configuración (tema, idioma, acoplador de insumos)</td></tr>
                <tr><td><kbd>F11</kbd></td><td>Opciones generales</td></tr>
                <tr><td><kbd>F7</kbd></td><td>Buscador del menú del sistema</td></tr>
                <tr class="an-grupo"><td colspan="2">Catálogo de presupuestos</td></tr>
                <tr><td><kbd>Enter</kbd></td><td>Detalle del presupuesto seleccionado</td></tr>
                <tr><td><kbd>Ctrl</kbd>+<kbd>C</kbd></td><td>Copiar los renglones seleccionados (para Excel)</td></tr>
                <tr><td><kbd>Supr</kbd></td><td>Eliminar los seleccionados</td></tr>
                <tr class="an-grupo"><td colspan="2">Hoja del presupuesto</td></tr>
                <tr><td><kbd>F4</kbd></td><td>Presupuesto completo</td></tr>
                <tr><td><kbd>F9</kbd></td><td>Catálogo general de insumos</td></tr>
                <tr><td><kbd>F10</kbd></td><td>Cálculo</td></tr>
                <tr><td><kbd>F12</kbd></td><td>Detalle del presupuesto</td></tr>
                <tr><td><kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>S</kbd></td><td>Sobrecosto</td></tr>
                <tr><td><kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>U</kbd></td><td>Actualizar costos y matrices</td></tr>
                <tr><td><kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>F</kbd></td><td>FASAR</td></tr>
                <tr><td><kbd>Ctrl</kbd>+<kbd>P</kbd></td><td>Imprimir reportes</td></tr>
                <tr class="an-grupo"><td colspan="2">Matriz</td></tr>
                <tr><td><kbd>Alt</kbd>+<kbd>N</kbd></td><td>Agregar un renglón</td></tr>
                <tr><td><kbd>Ctrl</kbd>+<kbd>Z</kbd> / <kbd>Ctrl</kbd>+<kbd>Y</kbd></td><td>Deshacer / rehacer</td></tr>
                <tr><td><kbd>Ctrl</kbd>+<kbd>S</kbd></td><td>Guardar la matriz</td></tr>
                <tr><td><kbd>Ctrl</kbd>+<kbd>C</kbd> / <kbd>Ctrl</kbd>+<kbd>V</kbd></td><td>Copiar / pegar renglones entre matrices</td></tr>
                <tr><td><kbd>Esc</kbd></td><td>Cerrar la ventana abierta</td></tr>
            </tbody>
        </table>
    </div>
</dialog>

<!-- Búsqueda general F8 (js/acrineo/busqueda-general.js) -->
<dialog class="an-dialogo an-historial an-busqueda-general" id="anBusquedaGeneral" aria-labelledby="anBgTitulo">
    <div class="an-titulo-barra">
        <h2 id="anBgTitulo">Búsqueda general (F8)</h2>
        <button type="button" class="an-cerrar" data-cerrar aria-label="Cerrar"><?= anIcono('cerrar') ?></button>
    </div>
    <div class="an-cuerpo" style="display:flex;flex-direction:column;gap:8px">
        <form id="anBgForm" class="an-bg-barra" novalidate>
            <label class="an-buscar" style="max-width:none;flex:1">
                <?= anIcono('buscar') ?>
                <input type="search" id="anBgQ" placeholder="Código, descripción o unidad del concepto o insumo…" aria-label="Texto a buscar en todos los presupuestos" minlength="2">
            </label>
            <select id="anBgModo" aria-label="Cómo buscar"><option value="contiene">Que contenga</option><option value="comienza">Que comience con</option></select>
            <label class="an-check" title="Busca también en los insumos de las matrices"><input type="checkbox" id="anBgInsumos"> Insumos de matrices</label>
            <button type="submit" class="an-btn an-primario"><?= anIcono('buscar') ?>Buscar</button>
        </form>
        <div class="an-tabla-cont" style="flex:1">
            <table class="an-tabla">
                <thead><tr>
                    <th><div class="an-th"><span>Presupuesto</span></div></th><th><div class="an-th"><span>Propietario</span></div></th>
                    <th><div class="an-th"><span>N</span></div></th><th><div class="an-th"><span>Código</span></div></th>
                    <th><div class="an-th"><span>Descripción completa</span></div></th><th><div class="an-th"><span>Unidad</span></div></th>
                    <th class="num"><div class="an-th"><span>Costo</span></div></th><th><div class="an-th"><span>Tipo</span></div></th>
                    <th title="Fecha del costo en pesos (en los conceptos, su última modificación)"><div class="an-th"><span>Fecha 1</span></div></th><th title="Fecha del costo en dólares"><div class="an-th"><span>Fecha 2</span></div></th><th><div class="an-th"><span></span></div></th>
                </tr></thead>
                <tbody id="anBgFilas"><tr class="an-vacio"><td colspan="11">Escribe un texto y presiona Buscar. Busca en los conceptos de todos los presupuestos.</td></tr></tbody>
            </table>
        </div>
    </div>
    <div class="an-botonera"><span class="an-estado" id="anBgEstado" role="status"></span><span class="an-flex"></span><button type="button" class="an-btn" data-cerrar>Cerrar</button></div>
</dialog>

<!-- Opciones generales F11 (js/acrineo/opciones-generales.js) -->
<dialog class="an-dialogo an-chico an-opc-generales" id="anOpcGenerales" aria-labelledby="anOgTitulo">
    <div class="an-titulo-barra">
        <h2 id="anOgTitulo">Opciones generales (F11)</h2>
        <button type="button" class="an-cerrar" data-cerrar aria-label="Cerrar"><?= anIcono('cerrar') ?></button>
    </div>
    <form class="an-cuerpo" id="anOgForm" novalidate>
        <div class="an-pestanas" role="tablist" aria-label="Opciones generales">
            <button type="button" role="tab" data-og-tab="1" aria-selected="true">Parámetros</button>
            <button type="button" role="tab" data-og-tab="2" aria-selected="false">Parámetros (2)</button>
        </div>
        <div data-og-panel="1">
            <fieldset class="an-og-grupo"><legend>Tipos</legend>
                <div class="an-campo" data-error-de="tipo_concepto"><label for="anOgTipoConcepto">Tipo predeterminado para conceptos:</label>
                    <input type="number" id="anOgTipoConcepto" name="tipo_concepto" min="0" max="99" step="1"><small class="an-error" hidden></small></div>
                <div class="an-campo" data-error-de="tipo_matriz"><label for="anOgTipoMatriz">Tipo predeterminado para matrices:</label>
                    <select id="anOgTipoMatriz" name="tipo_matriz">
                        <option value="MAT">1 · Materiales</option><option value="MO">2 · Mano de obra</option><option value="EQ">3 · Equipo</option>
                        <option value="HER">3 · Herramienta</option><option value="BAS">4 · Básicos</option><option value="OTR">5 · Otros</option>
                    </select><small class="an-error" hidden></small></div>
            </fieldset>
            <fieldset class="an-og-grupo"><legend>Unidades default para (costo horario)</legend>
                <?php foreach (['unidad_espera' => 'Insumo en espera y reserva', 'unidad_llantas' => 'Insumo de llantas', 'unidad_piezas' => 'Insumo de piezas especiales',
                                'unidad_combustible' => 'Insumo combustible del equipo', 'unidad_lubricante' => 'Insumo lubricante del equipo',
                                'unidad_adquisicion' => 'Valor de adquisición del equipo', 'unidad_potencia' => 'Potencia en costo horario'] as $k => $t): ?>
                <div class="an-campo" data-error-de="<?= $k ?>"><label for="anOg_<?= $k ?>"><?= $t ?>:</label>
                    <input type="text" id="anOg_<?= $k ?>" name="<?= $k ?>" maxlength="20" style="text-transform:uppercase"><small class="an-error" hidden></small></div>
                <?php endforeach; ?>
            </fieldset>
        </div>
        <div data-og-panel="2" hidden>
            <div class="an-campo"><label>Logotipo de los reportes:</label>
                <div class="an-og-logo"><img id="anOgLogo" alt="Logotipo" hidden><span id="anOgLogoNo" class="an-ayuda">Sin logotipo propio</span>
                    <a class="an-btn an-mini" href="hoja-membretada.php" target="_blank" rel="noopener" title="El logotipo es el de la Hoja Membretada del sistema">Cambiar en Hoja Membretada</a></div></div>
            <div class="an-campo" data-error-de="digitos_codigo"><label for="anOgDigitos">Número de caracteres para código consecutivo:</label>
                <input type="number" id="anOgDigitos" name="digitos_codigo" min="2" max="20" step="1"><small class="an-ayuda">Mín: 2 · Máx: 20. Al «Agregar registro» en los conceptos se propone el siguiente código numérico con estos caracteres.</small><small class="an-error" hidden></small></div>
        </div>
    </form>
    <div class="an-botonera">
        <span class="an-estado" id="anOgEstado" role="status"></span><span class="an-flex"></span>
        <button type="button" class="an-btn" data-cerrar>Cancelar</button>
        <button type="button" class="an-btn" id="anOgAplicar">Aplicar</button>
        <button type="button" class="an-btn an-primario" id="anOgAceptar">Aceptar</button>
    </div>
</dialog>

<!-- Configuración Shift+H (js/acrineo/opciones-generales.js): de cada usuario, se recuerda en este navegador -->
<dialog class="an-dialogo an-chico an-configuracion" id="anConfiguracion" aria-labelledby="anCfgTitulo">
    <div class="an-titulo-barra">
        <h2 id="anCfgTitulo">Configuración (Shift + H)</h2>
        <button type="button" class="an-cerrar" data-cerrar aria-label="Cerrar"><?= anIcono('cerrar') ?></button>
    </div>
    <div class="an-cuerpo">
        <div class="an-campo"><label for="anCfgIdioma">Idioma</label>
            <select id="anCfgIdioma"><option value="es">ES · Español</option><option value="en">EN · English</option></select>
            <small class="an-ayuda">En inglés se traducen los menús, botones y títulos; los datos de los presupuestos, los reportes y algunos avisos siguen en español.</small></div>
        <fieldset class="an-og-grupo"><legend>Tema</legend>
            <div class="an-cfg-temas" role="radiogroup" aria-label="Tema">
                <label class="an-check"><input type="radio" name="anCfgTema" value="claro"> Claro</label>
                <label class="an-check"><input type="radio" name="anCfgTema" value="oscuro"> Oscuro</label>
                <label class="an-check"><input type="radio" name="anCfgTema" value="auto"> Automático (el del sistema)</label>
            </div>
        </fieldset>
        <label class="an-check" style="margin-top:10px"><input type="checkbox" id="anCfgAcoplador"> Mostrar Exp. Ins. acoplada por default</label>
        <small class="an-ayuda" style="display:block">La explosión de insumos (abajo de los conceptos) se muestra al abrir un presupuesto.</small>
    </div>
    <div class="an-botonera"><span class="an-flex"></span>
        <button type="button" class="an-btn" data-cerrar>Cancelar</button>
        <button type="button" class="an-btn an-primario" id="anCfgAceptar">Aceptar</button></div>
</dialog>

<!-- Historial -->
<dialog class="an-dialogo an-historial" id="anHistorial" aria-labelledby="anHistorialTitulo">
    <div class="an-titulo-barra">
        <h2 id="anHistorialTitulo">Historial del presupuesto</h2>
        <button type="button" class="an-cerrar" data-cerrar aria-label="Cerrar"><?= anIcono('cerrar') ?></button>
    </div>
    <div class="an-cuerpo" style="padding:0">
        <div class="an-tabla-cont" style="height:100%">
            <table class="an-tabla">
                <thead><tr>
                    <th><div class="an-th"><span>Fecha</span></div></th><th><div class="an-th"><span>Usuario</span></div></th>
                    <th><div class="an-th"><span>Acción</span></div></th><th><div class="an-th"><span>Campo</span></div></th>
                    <th><div class="an-th"><span>Valor anterior</span></div></th><th><div class="an-th"><span>Valor nuevo</span></div></th>
                    <th><div class="an-th"><span>IP</span></div></th><th><div class="an-th"><span></span></div></th>
                </tr></thead>
                <tbody id="anHistorialFilas"></tbody>
            </table>
        </div>
    </div>
</dialog>

<!-- Compartir -->
<dialog class="an-dialogo an-chico an-compartir" id="anCompartirDlg" aria-labelledby="anCompartirTitulo">
    <div class="an-titulo-barra">
        <h2 id="anCompartirTitulo">Compartir presupuesto</h2>
        <button type="button" class="an-cerrar" data-cerrar aria-label="Cerrar"><?= anIcono('cerrar') ?></button>
    </div>
    <div class="an-cuerpo">
        <p style="margin-bottom:8px">Enlace directo al presupuesto <b id="anCompartirNombre"></b>. Quien lo abra necesita iniciar sesión
            y tener permiso para consultar presupuestos de ACRINEO.</p>
        <div style="display:flex;gap:6px"><input type="text" id="anCompartirUrl" readonly aria-label="Enlace del presupuesto" style="flex:1">
            <button type="button" class="an-btn" id="anCompartirCopiar">Copiar enlace</button></div>
        <h3 class="an-comp-sub">Compartido con</h3>
        <p class="an-ayuda" id="anCompartirNota">Sin usuarios: el presupuesto lo ven todos los que tienen permiso de ACRINEO. Si lo compartes con alguien,
            solo lo verán su propietario, los administradores y los usuarios de esta lista (mientras su vigencia no venza).</p>
        <div class="an-comp-barra">
            <label>Compartido como <select id="anCompartirNivel"><option value="escritura">Escritura</option><option value="lectura">Lectura</option></select></label>
            <label>Vigencia <input type="date" id="anCompartirVigencia"></label>
            <button type="button" class="an-btn an-mini" id="anCompartirAgregar"><?= anIcono('nuevo') ?>Agregar usuario…</button>
            <button type="button" class="an-btn an-mini" id="anCompartirAsignar" title="Pone el nivel y la vigencia de arriba a los usuarios marcados">Asignar a marcados</button>
        </div>
        <div class="an-tabla-cont" style="max-height:240px">
            <table class="an-tabla"><thead><tr><th class="an-col-sel"><div class="an-th"></div></th><th><div class="an-th"><span>Usuario</span></div></th>
                <th><div class="an-th"><span>Compartido como</span></div></th><th><div class="an-th"><span>Fecha de vigencia</span></div></th><th><div class="an-th"></div></th></tr></thead>
                <tbody id="anCompartirFilas"></tbody></table>
        </div>
    </div>
    <div class="an-botonera">
        <span class="an-estado" id="anCompartirEstado" role="status"></span>
        <span class="an-flex"></span>
        <button type="button" class="an-btn" data-cerrar>Cerrar</button>
        <button type="button" class="an-btn an-primario" id="anCompartirGuardar">Guardar</button>
    </div>
</dialog>

<!-- Vista previa de documentos -->
<dialog class="an-dialogo an-vista" id="anVista" aria-labelledby="anVistaTitulo">
    <div class="an-titulo-barra">
        <h2 id="anVistaTitulo">Vista previa</h2>
        <button type="button" class="an-cerrar" data-cerrar aria-label="Cerrar"><?= anIcono('cerrar') ?></button>
    </div>
    <div class="an-cuerpo" style="padding:0">
        <p class="an-ayuda" id="anVistaNota" style="padding:8px 12px"></p>
        <div class="an-tabla-cont"><table class="an-tabla"><tbody id="anVistaFilas"></tbody></table></div>
    </div>
</dialog>
