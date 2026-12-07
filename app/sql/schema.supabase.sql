-- La Rodadora — padrón (PostgreSQL / Supabase)
-- Ejecutar en SQL Editor de Supabase (o psql).

create extension if not exists "pgcrypto";

do $$ begin
  create type nivel_escolar as enum ('preescolar', 'primaria', 'secundaria');
exception when duplicate_object then null;
end $$;

do $$ begin
  create type severidad_prob as enum ('baja', 'media', 'alta');
exception when duplicate_object then null;
end $$;

do $$ begin
  create type estado_lista as enum ('pendiente', 'invitada', 'confirmada', 'atendida', 'cancelada');
exception when duplicate_object then null;
end $$;

create table if not exists escuelas (
  id            bigserial primary key,
  cct           varchar(20) not null,
  nombre        varchar(255) not null,
  nivel         nivel_escolar not null,
  sostenimiento varchar(64) not null default 'público',
  turno         varchar(64),
  municipio     varchar(120) not null default 'Juárez',
  colonia       varchar(180),
  domicilio     varchar(255),
  codigo_postal  varchar(10),
  latitud       numeric(10, 7),
  longitud      numeric(10, 7),
  estatus       varchar(40) not null default 'ACTIVO',
  fuente        varchar(80) not null default 'SEP',
  notas         text,
  created_at    timestamptz not null default now(),
  updated_at    timestamptz not null default now(),
  constraint uq_escuelas_cct unique (cct)
);

create index if not exists idx_escuelas_nivel on escuelas (nivel);
create index if not exists idx_escuelas_colonia on escuelas (colonia);
create index if not exists idx_escuelas_nombre on escuelas (nombre);

create table if not exists problematicas (
  id          serial primary key,
  codigo      varchar(40) not null,
  nombre      varchar(120) not null,
  descripcion text,
  activa      boolean not null default true,
  constraint uq_problematicas_codigo unique (codigo)
);

create table if not exists escuela_problematica (
  escuela_id      bigint not null references escuelas (id) on delete cascade,
  problematica_id int not null references problematicas (id) on delete cascade,
  severidad       severidad_prob not null default 'media',
  origen          varchar(80),
  notas           text,
  created_at      timestamptz not null default now(),
  primary key (escuela_id, problematica_id)
);

create table if not exists lista_espera (
  id                   bigserial primary key,
  escuela_id           bigint not null references escuelas (id) on delete cascade,
  motivo               varchar(255),
  contacto             varchar(180),
  telefono             varchar(40),
  estado               estado_lista not null default 'pendiente',
  problematica_foco_id int references problematicas (id) on delete set null,
  fecha_alta           date not null default current_date,
  notas                text,
  created_at           timestamptz not null default now()
);

create index if not exists idx_lista_estado on lista_espera (estado);

create or replace function rodadora_set_updated_at()
returns trigger
language plpgsql
as $$
begin
  new.updated_at = now();
  return new;
end;
$$;

drop trigger if exists trg_escuelas_updated on escuelas;
create trigger trg_escuelas_updated
before update on escuelas
for each row execute procedure rodadora_set_updated_at();

insert into problematicas (codigo, nombre, descripcion) values
  ('violencia', 'Violencia / entorno inseguro', 'Zona o comunidad con incidencia de violencia relevante para el enfoque museístico'),
  ('bullying', 'Bullying / convivencia', 'Problemas de convivencia escolar'),
  ('adicciones', 'Adicciones / prevención', 'Prevención de adicciones'),
  ('migracion', 'Migración / movilidad', 'Comunidades con alta movilidad o contexto migrante'),
  ('inclusion', 'Inclusión / diversidad', 'Necesidades de inclusión o diversidad'),
  ('ciencia', 'Interés STEM / ciencia', 'Escuelas prioritarias para material científico / STEM')
on conflict (codigo) do update set nombre = excluded.nombre;

-- Vista útil para API / PostgREST
create or replace view escuelas_listado as
select
  e.*,
  (
    select string_agg(p.codigo, ',' order by p.codigo)
    from escuela_problematica ep
    join problematicas p on p.id = ep.problematica_id
    where ep.escuela_id = e.id
  ) as problematicas
from escuelas e;

-- RLS: MVP interno con service_role desde PHP (bypass RLS).
-- Políticas mínimas por si usas anon más adelante:
alter table escuelas enable row level security;
alter table problematicas enable row level security;
alter table escuela_problematica enable row level security;
alter table lista_espera enable row level security;

drop policy if exists rodadora_service_all_escuelas on escuelas;
-- Sin policies para anon = solo service_role / postgres. Ajusta cuando haya auth.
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

-- Privilegios API (PostgREST)
grant usage on schema public to anon, authenticated, service_role;
grant all on all tables in schema public to service_role;
grant all on all sequences in schema public to service_role;
grant select on all tables in schema public to anon, authenticated;
grant usage, select on all sequences in schema public to anon, authenticated;
alter default privileges in schema public grant all on tables to service_role;
alter default privileges in schema public grant all on sequences to service_role;
