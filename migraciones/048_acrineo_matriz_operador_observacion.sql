/****************************************************************************************/
/****  048 · ACRINEO › Matriz como Neodata:                                          ****/
/****        · Operador del renglón: «*» (costo × cantidad, como siempre) o «/»      ****/
/****          (costo ÷ cantidad: p. ej. una cimbra que rinde 3 usos). Se guarda el  ****/
/****          valor capturado en «divisor» y en «cantidad» la cantidad efectiva     ****/
/****          (1 ÷ divisor), así todos los cálculos y reportes siguen igual. La     ****/
/****          cantidad pasa a 10 decimales para que 1 ÷ divisor no pierda precisión. ****/
/****        · Observación de «Pendiente de analizar» del concepto: se ve en la      ****/
/****          matriz (se oculta con «Ocultar texto») y en Presupuesto completo.     ****/
/****  Se aplica con: php herramientas/migrar.php --aplicar                          ****/
/****************************************************************************************/

alter table acrineo_matriz add column if not exists operador char(1) not null default '*'
    check (operador in ('*', '/'));
alter table acrineo_matriz add column if not exists divisor numeric(18,6)
    check (divisor is null or divisor > 0);
alter table acrineo_matriz alter column cantidad type numeric(24,10);

alter table acrineo_conceptos add column if not exists observacion_pa varchar(1000);
