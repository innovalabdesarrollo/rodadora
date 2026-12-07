-- Módulo de configuración de fuentes / APIs de escuelas
-- Ejecutar en Supabase si ya corriste schema.supabase.sql

create table if not exists fuentes_datos (
  id              serial primary key,
  codigo          varchar(40) not null,
  nombre          varchar(120) not null,
  tipo            varchar(40) not null default 'csv_url'
                  check (tipo in ('csv_url', 'json_api', 'archivo_local')),
  url             text,
  auth_tipo       varchar(40) not null default 'none'
                  check (auth_tipo in ('none', 'bearer', 'basic', 'api_key_header', 'query_param')),
  auth_usuario    varchar(180),
  auth_secreto    text,
  auth_header_name varchar(80) default 'Authorization',
  auth_query_param varchar(80),
  -- Mapeo de campos remotos → padrón local (JSON)
  -- ej: {"cct":"cv_cct","nombre":"c_nombre","latitud":"latitud","longitud":"longitud","nivel":"tiponivelsub_c_servicion1","colonia":"inmueble_c_nom_asen"}
  field_map       jsonb not null default '{}'::jsonb,
  filtros_json    jsonb not null default '{}'::jsonb,
  activa          boolean not null default true,
  notas           text,
  ultimo_sync_at  timestamptz,
  ultimo_sync_ok  boolean,
  ultimo_sync_msg text,
  created_at      timestamptz not null default now(),
  updated_at      timestamptz not null default now(),
  constraint uq_fuentes_codigo unique (codigo)
);

alter table fuentes_datos enable row level security;

insert into fuentes_datos (codigo, nombre, tipo, url, auth_tipo, field_map, filtros_json, notas, activa)
values (
  'sep_chihuahua_csv',
  'Catálogo SEP Chihuahua (CSV datos.gob.mx)',
  'csv_url',
  'https://www.datos.gob.mx/dataset/2a1d047c-546b-4293-971a-c835689a37a5/resource/95eb32a4-4525-4937-8e7e-666297b1c728/download/catalogo_centro_trabajo_08_csv.csv',
  'none',
  '{
    "cct":"cv_cct",
    "nombre":"c_nombre",
    "latitud":"latitud",
    "longitud":"longitud",
    "colonia":"inmueble_c_nom_asen",
    "municipio":"inmueble_c_nom_mun",
    "domicilio":"inmueble_c_vialidad_principal",
    "nivel":"tiponivelsub_c_servicion1",
    "turno":"c_tuno_01",
    "estatus":"c_estatus",
    "sostenimiento":"sostenimiento_c_control",
    "tipo_ct":"c_tipo"
  }'::jsonb,
  '{"municipio":"Juárez","solo_publico":true,"niveles":["preescolar","primaria","secundaria"]}'::jsonb,
  'Fuente oficial preferida. Si la URL pública da 403, sube el CSV a data/ y usa tipo archivo_local.',
  true
)
on conflict (codigo) do update set url = excluded.url, field_map = excluded.field_map;
