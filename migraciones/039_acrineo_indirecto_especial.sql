/****************************************************************************************/
/****  039 · ACRINEO › Indirecto especial por concepto, como en Neodata PU Nube+:      ****/
/****        «Ind. Especial» y «% Ind. Especial». Un concepto con indirecto especial  ****/
/****        lleva SU propio % de sobrecosto en vez del general del presupuesto.      ****/
/****************************************************************************************/

alter table acrineo_conceptos add column if not exists indirecto_especial     boolean not null default false;
alter table acrineo_conceptos add column if not exists indirecto_especial_pct numeric(9,4)
    check (indirecto_especial_pct is null or (indirecto_especial_pct > -100 and indirecto_especial_pct <= 1000));
