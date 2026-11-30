/****************************************************************************************/
/****  040 · ACRINEO › Opciones generales (F11), como en Neodata PU Nube+: valores    ****/
/****        de toda la organización (tipo predeterminado de conceptos y de          ****/
/****        insumos de matriz, unidades por omisión del costo horario, caracteres  ****/
/****        del código consecutivo y si se muestra el acoplador de insumos).       ****/
/****        Una fila por opción: clave → valor (JSON).                              ****/
/****************************************************************************************/

create table if not exists acrineo_opciones_generales (
    clave       varchar(40) primary key,
    valor       jsonb not null,
    updated_at  timestamptz not null default now(),
    updated_by  varchar(50)
);
alter table acrineo_opciones_generales enable row level security;
