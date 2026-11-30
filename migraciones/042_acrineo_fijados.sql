/****************************************************************************************/
/****  042 · ACRINEO › Presupuestos fijados (el «pin» del Catálogo de presupuestos,    ****/
/****        como en Neodata PU Nube+): cada usuario fija hasta 3 que se ven arriba.  ****/
/****************************************************************************************/

create table if not exists acrineo_presupuestos_fijados (
    usuario         varchar(50) not null,
    presupuesto_id  integer not null references acrineo_presupuestos (presupuesto_id) on delete cascade,
    created_at      timestamptz not null default now(),
    primary key (usuario, presupuesto_id)
);
alter table acrineo_presupuestos_fijados enable row level security;
