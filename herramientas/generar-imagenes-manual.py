# Genera los esquemas del Manual de usuario (img/manual/*.svg).
# Uso: python herramientas/generar-imagenes-manual.py img/manual
# Las capturas reales se ponen como img/manual/<id-del-tema>.png y el manual las muestra solas.
import sys, os
from html import escape as esc

OUT = sys.argv[1]
F, T, B, TX, SU, AZ, DO, RO = '#0f1623', '#172133', '#26324a', '#d7deea', '#8b97ad', '#3b82f6', '#d9b36c', '#7f1d1d'


class S:
    def __init__(s, w, h):
        s.w, s.h, s.p = w, h, []
        s.rect(0, 0, w, h, F, rx=10)

    def rect(s, x, y, w, h, fill=T, stroke=None, rx=6, extra=''):
        st = f' stroke="{stroke}"' if stroke else ''
        s.p.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{rx}" fill="{fill}"{st} {extra}/>')

    def text(s, x, y, t, fill=TX, size=12, bold=False, anchor='start'):
        b = ' font-weight="700"' if bold else ''
        s.p.append(f'<text x="{x}" y="{y}" fill="{fill}" font-size="{size}"{b} text-anchor="{anchor}">{esc(t)}</text>')

    def panel(s, x, y, w, h):
        s.rect(x, y, w, h, T, B)

    def btn(s, x, y, t, fill=B, color=TX, w=None):
        w = w or (len(t) * 6.6 + 16)
        s.rect(x, y, w, 20, fill, rx=4)
        s.text(x + w / 2, y + 14, t, color, anchor='middle')
        return x + w + 6

    def round(s, cx, cy, t, fill=AZ):
        s.p.append(f'<circle cx="{cx}" cy="{cy}" r="10" fill="{fill}"/>')
        s.text(cx, cy + 4, t, '#fff', 11, anchor='middle')

    def search(s, x, y, w, t):
        s.rect(x, y, w, 20, '#0b111c', AZ, rx=10)
        s.text(x + 12, y + 14, t, SU)

    def table(s, x, y, cols, rows, sel=None, rh=22):
        # cols: [(titulo, ancho, 'l'|'r')]
        cx = x
        for t, w, a in cols:
            s.text(cx + (w - 4 if a == 'r' else 0), y, t, SU, 11, True, 'end' if a == 'r' else 'start')
            cx += w
        for i, r in enumerate(rows):
            yy = y + (i + 1) * rh
            if sel == i:
                s.rect(x - 4, yy - 15, sum(c[1] for c in cols) + 4, 20, RO, rx=2, extra='opacity=".8"')
            cx = x
            for (t, w, a), v in zip(cols, r):
                s.text(cx + (w - 4 if a == 'r' else 0), yy, v, '#fff' if sel == i else TX, 12, False, 'end' if a == 'r' else 'start')
                cx += w

    def num(s, cx, cy, n):
        s.p.append(f'<circle cx="{cx}" cy="{cy}" r="11" fill="{DO}" stroke="{F}" stroke-width="2"/>')
        s.text(cx, cy + 5, str(n), F, 13, True, 'middle')

    def save(s, nombre):
        svg = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {s.w} {s.h}" '
               f'font-family="Segoe UI, Nunito, Arial, sans-serif" role="img">' + ''.join(s.p) + '</svg>\n')
        with open(os.path.join(OUT, nombre), 'w', encoding='utf-8') as f:
            f.write(svg)


# ---------------------------------------------------------------- Pantalla del presupuesto
s = S(920, 480)
s.panel(10, 10, 900, 34)
x = s.btn(18, 17, 'ACN-000146  ×', '#1e3a8a', '#dbeafe')
x = s.btn(x, 17, 'Detalle'); x = s.btn(x, 17, 'Facturas y Easy-Glass'); x = s.btn(x, 17, 'Imprimir ▾'); s.btn(x, 17, 'Configurar ▾')
s.text(800, 31, '% Sobrecosto', SU); s.rect(872, 17, 30, 20, '#0b111c', B, rx=4)
s.panel(10, 52, 900, 30)
s.search(18, 57, 290, 'Conceptos a filtrar en todo el presupuesto')
s.round(326, 67, '▼'); s.text(344, 71, '☑ Todo el presupuesto')
s.text(500, 71, 'Costo $ 1,586,733.16  /  Precio $ 1,840,610.46', DO)
s.round(890, 67, '▦')
# partidas
s.panel(10, 90, 300, 380)
for i, t in enumerate(['+', '⊞', '🗑', '📋', '✎']):
    s.round(28 + i * 24, 108, t, AZ if i < 4 else B)
s.table(20, 140, [('Partida', 70, 'l'), ('WBS', 40, 'l'), ('Descripción completa', 180, 'l')],
        [['▾ A', '1', 'CANCELERÍA'], ['   A01', '1.1', 'Ventanas'], ['   A02', '1.2', 'Puertas de cristal'],
         ['   A03', '1.3', 'Barandales'], ['▸ B', '2', 'INSTALACIÓN']], sel=2)
s.btn(20, 440, '◀    ▶    ▲    ▼', '#1e3a8a', '#dbeafe', 130)
# conceptos
s.panel(318, 90, 592, 200)
s.round(336, 108, '⋮'); s.text(354, 112, 'A02 - Puertas de cristal', '#e6ebf3', 13, True)
for i, t in enumerate(['✎', '↶', '↷', '💾', '✕', '🗑']):
    s.btn(732 + i * 28, 98, t, B, TX, 24)
s.table(328, 140, [('URL', 34, 'l'), ('P.A.', 34, 'l'), ('Código', 60, 'l'), ('Descripción completa', 190, 'l'), ('Unidad', 50, 'l'),
                   ('Cantidad', 60, 'r'), ('Precio', 70, 'r'), ('Importe', 80, 'r')],
        [['🔗', '✕', 'PC-01', 'Puerta abatible cristal 10 mm', 'PZA', '4.00', '18,500.00', '74,000.00'],
         ['🔗', '✕', 'PC-02', 'Puerta corrediza templado', 'PZA', '2.00', '22,300.00', '44,600.00'],
         ['🔗', '✕', 'HE-10', 'Herraje de acero inoxidable', 'JGO', '6.00', '3,150.00', '18,900.00']])
s.text(900, 280, 'Σ $ 137,500.00', DO, 13, True, 'end')
# acoplador
s.panel(318, 298, 592, 172)
s.search(328, 306, 230, 'Filtrar por código, descripción…'); s.text(570, 320, 'Ver: Todos ▾')
s.round(846, 316, '▮'); s.round(870, 316, '➤')
s.table(328, 348, [('Código', 80, 'l'), ('Cant. a copiar', 90, 'l'), ('Descripción completa', 220, 'l'), ('Unidad', 60, 'l'), ('Costo', 90, 'r')],
        [['CR-10', '[        ]', 'Cristal templado 10 mm', 'M2', '1,450.00'],
         ['MO-INST', '[        ]', 'Instalador de cancelería', 'JOR', '850.00'],
         ['HE-10', '[        ]', 'Herraje de acero inoxidable', 'JGO', '3,150.00']])
for n, (cx, cy) in enumerate([(612, 14), (488, 56), (150, 108), (720, 108), (870, 296), (162, 450)], 1):
    s.num(cx, cy, n)
s.save('hoja.svg')

# ---------------------------------------------------------------- Catálogo de presupuestos
s = S(920, 330)
s.panel(10, 10, 900, 310)
s.search(20, 20, 330, 'Filtrar por organización, propietario, presupuesto…')
x = s.btn(360, 20, 'Ciudad: todas ▾'); s.btn(x, 20, 'Estatus ▾')
x = s.btn(20, 50, '＋ Nuevo', AZ, '#fff'); x = s.btn(x, 50, 'Importar de Neodata'); x = s.btn(x, 50, 'Opciones generales')
x = s.btn(x, 50, 'Configuración'); x = s.btn(x, 50, 'Búsqueda general'); x = s.btn(x, 50, 'Compartir'); x = s.btn(x, 50, 'Respaldar'); s.round(x + 12, 60, '⋮')
s.rect(20, 80, 880, 24, '#0b111c', B, rx=4); s.text(30, 96, 'Tipo ↑ ✕', DO); s.text(110, 96, 'Arrastre un encabezado aquí para agrupar por esa columna', SU)
s.table(30, 126, [('Hoja', 40, 'l'), ('Presupuesto', 100, 'l'), ('Descripción', 210, 'l'), ('Cliente', 140, 'l'), ('Ciudad', 70, 'l'),
                  ('Precio de venta', 130, 'r'), ('', 20, 'l'), ('Acciones', 120, 'l')],
        [['📄', 'ACN-000146', 'Cancelería torre norte', 'CONSTRUCTORA AG', 'MTY', '$ 2,135,108.13', '', '✎   🕑   📌   🗑'],
         ['📄', 'ACN-000145', 'Fachada integral', 'GRUPO DAGS', 'CDMX', '$ 915,420.00', '', '✎   🕑   📌   🗑'],
         ['📄', 'ACN-000144', 'Barandales de cristal', 'HEB', 'GDL', '$ 312,880.50', '', '✎   🕑   📌   🗑']], sel=0)
s.text(30, 300, '# 3 presupuestos', SU)
for n, (cx, cy) in enumerate([(16, 18), (356, 18), (16, 48), (16, 84), (20, 140), (878, 143)], 1):
    s.num(cx, cy, n)
s.save('catalogo.svg')

# ---------------------------------------------------------------- Menú de partidas (clic derecho)
s = S(620, 400)
s.panel(10, 10, 220, 380)
s.table(20, 40, [('Partida', 70, 'l'), ('Descripción', 130, 'l')],
        [['▾ A', 'CANCELERÍA'], ['   A01', 'Ventanas'], ['   A02', 'Puertas'], ['   A03', 'Barandales']], sel=2)
s.text(24, 160, '🖱 clic derecho sobre la partida', DO, 12, True)
s.rect(180, 120, 300, 270, '#1b2638', '#3b4a68', rx=6)
items = ['Nueva partida  ›', 'Regenerar WBS', 'Detalle', 'Pegado especial', 'Eliminar partida A02', 'Actualizar',
         'Aplicar expresión', 'Quitar IVA incluido en los costos', 'Renumerar renglón', "Duplicar 'n' veces la partida A02",
         'Expandir todo', 'Colapsar todo']
for i, t in enumerate(items):
    y = 140 + i * 20.5
    if t.startswith('Quitar IVA'):
        s.rect(184, y - 14, 292, 19, '#1e3a8a', rx=3)
    s.text(196, y, t, TX)
s.rect(490, 120, 120, 64, '#1b2638', '#3b4a68', rx=6)
s.text(500, 140, 'En A02', TX); s.text(500, 160, 'En la raíz', TX); s.text(500, 178, "Agregar 'n'…", SU, 11)
s.num(470, 131, 1); s.num(470, 283, 2)
s.save('menu-partidas.svg')

# ---------------------------------------------------------------- Matriz
s = S(920, 380)
s.panel(10, 10, 900, 360)
x = s.btn(20, 20, 'Presupuesto'); s.btn(x, 20, 'Matriz  ×', '#1e3a8a', '#dbeafe')
s.text(36, 66, 'Código: PC-01  |  Unidad: PZA', '#e6ebf3', 13, True)
s.text(36, 86, 'Puerta abatible de cristal templado 10 mm, incluye herrajes e instalación.', SU)
s.text(890, 66, '☐ Pendiente de analizar', TX, 12, False, 'end')
x = s.btn(36, 100, '← Anterior'); x = s.btn(x, 100, 'Siguiente →', AZ, '#fff'); x = s.btn(x, 100, '↩ Regresar')
for i, t in enumerate(['✎', '↶', '↷', '💾', '✕']):
    s.btn(760 + i * 28, 100, t, B, TX, 24)
s.table(30, 146, [('Código', 90, 'l'), ('Descripción completa', 260, 'l'), ('Tipo', 50, 'l'), ('Unidad', 70, 'l'), ('Costo', 90, 'r'),
                  ('Cantidad', 90, 'r'), ('Importe', 110, 'r')],
        [['CR-10', 'Cristal templado 10 mm', '1', 'M2', '1,450.00', '2.2000', '3,190.00'],
         ['HE-10', 'Herraje de acero inoxidable', '1', 'JGO', '3,150.00', '1.0000', '3,150.00'],
         ['1F1A', '▸ Cuadrilla instalador + ayudante', '2', 'JOR', '1,600.00', '0.5000', '800.00'],
         ['%MO1', 'Herramienta menor', '3', '%', '800.00', '0.0300', '24.00']], sel=2)
s.text(890, 270, 'Costo directo  $ 7,164.00', DO, 13, True, 'end')
s.rect(20, 290, 880, 70, '#0b111c', B, rx=6)
s.text(32, 312, 'Abajo sigue la explosión de insumos acoplada: marca los insumos y pulsa «Copiar a la matriz».', SU)
s.text(32, 336, 'Clic derecho en un renglón: Ver matriz (Ctrl+M) · Participa (en qué conceptos se usa) · Copiar / Pegar renglones · Marcar todo.', SU)
for n, (cx, cy) in enumerate([(28, 66), (28, 116), (750, 116), (28, 218), (760, 68)], 1):
    s.num(cx - 8, cy - 6, n)
s.save('matriz.svg')

# ---------------------------------------------------------------- Quitar IVA (confirmación)
s = S(620, 300)
s.rect(60, 16, 500, 270, '#172133', '#3b4a68', rx=10)
s.rect(60, 16, 500, 36, '#1e3a8a', rx=10); s.rect(60, 40, 500, 12, '#1e3a8a', rx=0)
s.text(80, 40, 'Quitar IVA incluido', '#fff', 14, True)
lines = ['Úsalo solo si los costos de este presupuesto YA traen el IVA',
         '(por ejemplo, copiados de un PDF con IVA).', '',
         'Se dividirá entre 1.16 el costo y el precio fijo de TODOS',
         'los conceptos sin matriz.']
for i, t in enumerate(lines):
    s.text(80, 76 + i * 18, t)
s.text(80, 176, 'Total actual:', SU); s.text(540, 176, '$ 2,135,108.13', TX, 12, True, 'end')
s.text(80, 196, 'Queda aprox.:', SU); s.text(540, 196, '$ 1,840,610.46 + IVA 16 % $ 294,497.67', DO, 12, True, 'end')
s.text(80, 222, 'No lo apliques dos veces: queda en la bitácora.', '#f3c969')
s.btn(380, 248, 'Cancelar', B, TX, 76); s.btn(462, 248, 'Quitar IVA', '#b91c1c', '#fff', 84)
s.num(66, 186, 1); s.num(552, 258, 2)
s.save('quitar-iva.svg')
# ---------------------------------------------------------------- Ajustar al total (ejemplo ACN-000146)
s = S(920, 360)
s.panel(10, 10, 900, 30)
s.text(22, 30, 'ACN-000146 · TLAXCALA 67', '#e6ebf3', 12, True)
s.text(330, 30, 'Pre $ 2,100,000.00 / $ 2,100,000.00', DO, 12, True)
s.text(640, 30, '→ después de ajustar:  Pre $ 1,810,344.83', '#86efac', 12, True)
# menú
s.rect(20, 54, 270, 150, '#1b2638', '#3b4a68', rx=6)
for i, t in enumerate(['Aplicar expresión', 'Quitar IVA incluido en los costos', 'Ajustar al total (descuento)…', 'Renumerar renglón', "Duplicar 'n' veces la partida"]):
    y = 78 + i * 26
    if t.startswith('Ajustar'):
        s.rect(24, y - 16, 262, 22, '#1e3a8a', rx=3)
    s.text(36, y, t, TX)
s.text(20, 226, 'Clic derecho en el árbol de partidas (o ⋮)', SU, 11)
# diálogo
s.rect(320, 54, 580, 290, '#172133', '#3b4a68', rx=10)
s.rect(320, 54, 580, 34, '#1e3a8a', rx=10); s.rect(320, 76, 580, 12, '#1e3a8a', rx=0)
s.text(340, 76, '$   Ajustar al total', '#fff', 14, True)
s.text(340, 112, 'Deja el precio de venta del presupuesto (sin IVA) en el total que escribas.', TX)
s.text(340, 140, 'Total actual:', SU); s.text(440, 140, '$ 2,100,000.00', TX, 12, True)
s.text(340, 176, 'Nuevo total', TX)
s.rect(440, 160, 200, 26, '#0b111c', AZ, rx=4); s.text(452, 178, '2100000', '#fff', 13, True)
s.text(340, 206, '☑ El total que escribo ya incluye IVA', '#fff', 12, True)
s.text(340, 226, 'Sin IVA: $ 1,810,344.83 + IVA 16 % $ 289,655.17 = $ 2,100,000.00', DO)
s.text(340, 250, 'Conceptos con costo directo × el mismo factor; los centavos se acomodan en un concepto', SU, 11)
s.text(340, 264, 'con cantidad 1. Los de matriz no cambian.', SU, 11)
s.text(340, 284, 'Al imprimir:  Subtotal $ 1,810,344.83  +  IVA 16 % $ 289,655.17  =  $ 2,100,000.00', '#86efac', 12, True)
s.btn(740, 308, 'Ajustar', AZ, '#fff', 70); s.btn(816, 308, 'Cancelar', B, TX, 74)
s.num(18, 124, 1); s.num(432, 160, 2); s.num(330, 200, 3); s.num(736, 306, 4); s.num(630, 20, 5)
s.save('ajustar-total.svg')
# ---------------------------------------------------------------- Facturas, compras y Easy-Glass
s = S(920, 380)
s.rect(10, 10, 900, 34, '#1e3a8a', rx=8); s.text(26, 32, '🔗  Facturas y Easy-Glass del presupuesto', '#fff', 14, True)
datos = [('Precio de venta', '$ 1,810,344.83', 'sin IVA', TX), ('Precio con IVA', '$ 2,100,000.00', '16 %', TX),
         ('Facturado', '$ 0.00', 'con IVA · 0.0 %', '#86efac'), ('Por facturar', '$ 2,100,000.00', 'con IVA', TX),
         ('Comprado (Microsip)', '$ 390.54', '0.0 % del costo directo', '#c084fc')]
for i, (t, v, sub, c) in enumerate(datos):
    x = 20 + i * 178
    s.panel(x, 54, 170, 62); s.text(x + 10, 72, t, SU, 11); s.text(x + 10, 92, v, c, 14, True); s.text(x + 10, 108, sub, SU, 10)
s.text(20, 138, 'Ligados a este presupuesto', '#e6ebf3', 12, True)
s.panel(20, 146, 880, 52)
s.table(30, 164, [('Origen', 130, 'l'), ('Folio', 90, 'l'), ('Fecha', 90, 'l'), ('Cliente / proveedor', 230, 'l'), ('Detalle', 130, 'l'), ('Total', 110, 'r')],
        [['Compra Microsip', 'A8173', '09/03/2026', 'ROTO FRANK MEXICO S.A DE C.V', 'Factura 23940', '$ 390.54']])
s.text(20, 222, 'Ligar una factura o folio', '#e6ebf3', 12, True)
s.search(20, 230, 300, 'A8173')
s.panel(20, 258, 880, 112)
s.table(30, 276, [('Origen', 130, 'l'), ('Folio', 90, 'l'), ('Fecha', 90, 'l'), ('Cliente / proveedor', 230, 'l'), ('Detalle', 130, 'l'), ('Total', 110, 'r')],
        [['Compra Microsip', 'A8173', '09/03/2026', 'ROTO FRANK MEXICO S.A DE C.V', 'Factura 23940', '$ 390.54'],
         ['Easy-Glass', 'EG0008173', '23/02/2026', 'AMM GLASS', '8173', '$ 3,261.62']])
s.p.append('<rect x="28" y="285" width="104" height="17" rx="8" fill="none" stroke="#c084fc"/>')
s.btn(830, 280, 'Ligado', B, SU, 60); s.btn(830, 302, 'Ligar', AZ, '#fff', 60)
s.num(14, 60, 1); s.num(14, 152, 2); s.num(330, 240, 3); s.num(822, 312, 4)
s.save('facturas-compras.svg')
print('listo')
