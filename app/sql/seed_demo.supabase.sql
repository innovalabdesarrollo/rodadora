-- Seed mínimo para probar UI (NO es padrón oficial). Borrar antes del import SEP real.

insert into escuelas (cct, nombre, nivel, sostenimiento, turno, municipio, colonia, domicilio, latitud, longitud, estatus, fuente, notas) values
('08DJN0001X', 'JARDIN DE NIÑOS DEMO CENTRO', 'preescolar', 'público', 'MATUTINO', 'Juárez', 'Centro', 'Av. 16 de Septiembre 100', 31.6904000, -106.4245000, 'ACTIVO', 'DEMO', 'Solo para pruebas'),
('08DPR0001X', 'ESCUELA PRIMARIA DEMO NORTE', 'primaria', 'público', 'MATUTINO', 'Juárez', 'Anapra', 'Calle Principal s/n', 31.7801000, -106.5752000, 'ACTIVO', 'DEMO', 'Solo para pruebas'),
('08DPR0002X', 'ESCUELA PRIMARIA DEMO SUR', 'primaria', 'público', 'VESPERTINO', 'Juárez', 'Valle del Sol', 'Blvd. Independencia 500', 31.6502000, -106.3901000, 'ACTIVO', 'DEMO', 'Solo para pruebas'),
('08DST0001X', 'SECUNDARIA DEMO ORIENTE', 'secundaria', 'público', 'MATUTINO', 'Juárez', 'Pradera Dorada', 'Av. Tecnológico 200', 31.7203000, -106.3508000, 'ACTIVO', 'DEMO', 'Solo para pruebas')
on conflict (cct) do update set nombre = excluded.nombre;

insert into escuela_problematica (escuela_id, problematica_id, severidad, origen, notas)
select e.id, p.id, 'alta', 'demo', 'Ejemplo filtro invitaciones'
from escuelas e
cross join problematicas p
where e.cct = '08DPR0001X' and p.codigo = 'violencia'
on conflict (escuela_id, problematica_id) do update set severidad = excluded.severidad;

insert into escuela_problematica (escuela_id, problematica_id, severidad, origen, notas)
select e.id, p.id, 'media', 'demo', 'Ejemplo STEM'
from escuelas e
cross join problematicas p
where e.cct = '08DST0001X' and p.codigo = 'ciencia'
on conflict (escuela_id, problematica_id) do update set severidad = excluded.severidad;
