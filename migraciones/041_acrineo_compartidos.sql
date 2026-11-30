/****************************************************************************************/
/****  041 · ACRINEO › Compartir presupuesto con permisos, como en Neodata PU Nube+:  ****/
/****        a qué usuarios se comparte, como Lectura (solo consulta) o Escritura,   ****/
/****        y hasta qué fecha (vigencia). Un presupuesto SIN renglones aquí sigue   ****/
/****        como hasta ahora (lo ven todos con permiso de ACRINEO); con renglones,  ****/
/****        solo lo ven su propietario, los administradores y los compartidos       ****/
/****        vigentes, y solo «Escritura» lo puede modificar.                        ****/
/****************************************************************************************/

create table if not exists acrineo_presupuesto_compartidos (
    presupuesto_id  integer not null references acrineo_presupuestos (presupuesto_id) on delete cascade,
    usuario         varchar(50) not null,
    nivel           varchar(10) not null check (nivel in ('lectura', 'escritura')),
    vigencia        date,
    created_at      timestamptz not null default now(),
    created_by      varchar(50),
    primary key (presupuesto_id, usuario)
);
create index if not exists ix_acrineo_compartidos_usuario on acrineo_presupuesto_compartidos (lower(usuario));
alter table acrineo_presupuesto_compartidos enable row level security;
