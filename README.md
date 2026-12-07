# La Rodadora — Padrón de escuelas (MVP)

Herramienta interna para el museo **La Rodadora** (Cd. Juárez): padrón de escuelas **públicas** (preescolar / primaria / secundaria), **CCT único**, clasificadas por **problemáticas** para invitar a pláticas o material enfocado.

## Stack actual

| Pieza | Ahora | Después (migración) |
|-------|--------|----------------------|
| App | PHP ≥ 8.4 en cPanel | Igual |
| Datos | **Supabase** (Postgres + PostgREST) | MariaDB/MySQL del cPanel |
| Conexión PHP | cURL → REST (`service_role`) | PDO `mysql:` |

No hace falta `pdo_pgsql` en el hosting. Los repositorios ya soportan ambos drivers (`env.php` → `driver`).

## Módulos en `app/public`

| Pantalla | Qué hace |
|----------|----------|
| `index.php` | Padrón + filtros + asignar problemáticas |
| `mapa.php` | Mapa Leaflet centrado en Cd. Juárez |
| `configuracion.php` | Fuentes/APIs: URL, credenciales, mapeo, Sync |
| `api/escuelas.php` | JSON para integraciones |

Schemas:

- `app/sql/schema.supabase.sql` — **usar ahora**
- `app/sql/schema.mysql.sql` — guardar para migrar
- Seeds demo: `seed_demo.supabase.sql` / `seed_demo.mysql.sql`

## Setup Supabase (ahora)

1. Crear proyecto en Supabase.
2. SQL Editor → pegar y correr `app/sql/schema.supabase.sql` (incluye `fuentes_datos`).
   Si el schema ya estaba aplicado: corre solo `migration_fuentes.supabase.sql`.
3. (Opcional) `seed_demo.supabase.sql` solo para probar UI / mapa.
4. Copiar `app/config/env.example.php` → `app/config/env.php`:
   - `driver` => `supabase`
   - `url` + `service_role_key` (Project Settings → API)
5. Document root / subcarpeta → `app/public`.
6. Cargar escuelas: en **Configuración APIs** → Sync de la fuente SEP, **o**:

```bash
# Si la URL pública da 403: descarga CSV a app/data/ y usa tipo archivo_local
cd app
php bin/importar_sep.php data/catalogo_chihuahua_sep.csv
```

## Migrar a MySQL/Maria del cPanel (después)

1. Crear BD en cPanel e importar `schema.mysql.sql`.
2. Exportar datos de Supabase (CSV o script) e importar a MySQL (mismas tablas).
3. En `env.php`: `driver` => `mysql` + bloque `mysql` con host/user/pass.
4. Listo: la UI/API no cambian.

## Estructura

```
rodadora/
├── README.md
├── requerimientos.md
├── mapa-de-escuelas-…spec-mvp.md   # borrador Traductor Dev
└── app/
    ├── bin/importar_sep.php
    ├── config/env.example.php
    ├── public/index.php | mapa.php | configuracion.php
    ├── public/api/escuelas.php
    ├── sql/schema.supabase.sql (+ migration_fuentes.*)
    └── src/   # Database, SupabaseRest, FuenteSync, repos
```

