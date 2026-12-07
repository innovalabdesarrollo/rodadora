-- Seed mínimo para probar UI sin CSV SEP (NO es el padrón oficial).
-- Reemplazar con importar_sep.php + catálogo Chihuahua.

INSERT INTO escuelas (cct, nombre, nivel, sostenimiento, turno, municipio, colonia, domicilio, latitud, longitud, estatus, fuente, notas) VALUES
('08DJN0001X', 'JARDIN DE NIÑOS DEMO CENTRO', 'preescolar', 'público', 'MATUTINO', 'Juárez', 'Centro', 'Av. 16 de Septiembre 100', 31.6904000, -106.4245000, 'ACTIVO', 'DEMO', 'Solo para pruebas locales'),
('08DPR0001X', 'ESCUELA PRIMARIA DEMO NORTE', 'primaria', 'público', 'MATUTINO', 'Juárez', 'Anapra', 'Calle Principal s/n', 31.7801000, -106.5752000, 'ACTIVO', 'DEMO', 'Solo para pruebas locales'),
('08DPR0002X', 'ESCUELA PRIMARIA DEMO SUR', 'primaria', 'público', 'VESPERTINO', 'Juárez', 'Valle del Sol', 'Blvd. Independencia 500', 31.6502000, -106.3901000, 'ACTIVO', 'DEMO', 'Solo para pruebas locales'),
('08DST0001X', 'SECUNDARIA DEMO ORIENTE', 'secundaria', 'público', 'MATUTINO', 'Juárez', 'Pradera Dorada', 'Av. Tecnológico 200', 31.7203000, -106.3508000, 'ACTIVO', 'DEMO', 'Solo para pruebas locales')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

INSERT INTO escuela_problematica (escuela_id, problematica_id, severidad, origen, notas)
SELECT e.id, p.id, 'alta', 'demo', 'Ejemplo para filtrar invitaciones'
FROM escuelas e
CROSS JOIN problematicas p
WHERE e.cct = '08DPR0001X' AND p.codigo = 'violencia'
ON DUPLICATE KEY UPDATE severidad = VALUES(severidad);

INSERT INTO escuela_problematica (escuela_id, problematica_id, severidad, origen, notas)
SELECT e.id, p.id, 'media', 'demo', 'Ejemplo STEM'
FROM escuelas e
CROSS JOIN problematicas p
WHERE e.cct = '08DST0001X' AND p.codigo = 'ciencia'
ON DUPLICATE KEY UPDATE severidad = VALUES(severidad);
