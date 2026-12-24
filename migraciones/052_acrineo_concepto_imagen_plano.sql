/****************************************************************************************/
/****  052 · ACRINEO › pestaña Matriz: imagen del concepto (dibujo o foto del cancel,   ****/
/****        a la izquierda de los insumos) y su ubicación en el plano de obra        ****/
/****        (enlace al plano + texto de dónde va, abajo de los insumos).             ****/
/****        La imagen va en Supabase Storage (bucket de documentos de ACRINEO).      ****/
/****  Se aplica con: php herramientas/migrar.php --aplicar                          ****/
/****************************************************************************************/

create table if not exists acrineo_concepto_extra (
    concepto_id      integer      primary key references acrineo_conceptos (concepto_id) on delete cascade,
    presupuesto_id   integer      not null references acrineo_presupuestos (presupuesto_id) on delete cascade,
    imagen_ruta      varchar(200),
    imagen_almacen   varchar(10),
    imagen_mime      varchar(60),
    imagen_nombre    varchar(200),
    imagen_tamano    integer,
    plano_url        varchar(1000),
    plano_ubicacion  varchar(300),
    updated_by       varchar(50),
    updated_at       timestamptz  not null default now()
);
create index if not exists ix_acrineo_concepto_extra_ppto on acrineo_concepto_extra (presupuesto_id);

alter table acrineo_concepto_extra enable row level security;
