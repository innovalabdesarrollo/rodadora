-- Auth local: admin y personal (sesión PHP; no Supabase Auth)
do $$ begin
  create type rol_usuario as enum ('admin', 'personal');
exception when duplicate_object then null;
end $$;

create table if not exists usuarios (
  id              bigserial primary key,
  email           varchar(180) not null,
  nombre          varchar(120) not null,
  password_hash   text not null,
  rol             rol_usuario not null default 'personal',
  activo          boolean not null default true,
  last_login_at   timestamptz,
  created_at      timestamptz not null default now(),
  updated_at      timestamptz not null default now(),
  constraint uq_usuarios_email unique (email)
);

create index if not exists idx_usuarios_rol on usuarios (rol);
create index if not exists idx_usuarios_activo on usuarios (activo);

drop trigger if exists trg_usuarios_updated on usuarios;
create trigger trg_usuarios_updated
before update on usuarios
for each row execute procedure rodadora_set_updated_at();

alter table usuarios enable row level security;

grant all on table usuarios to service_role;
grant usage, select on sequence usuarios_id_seq to service_role;

-- Admin inicial (cambiar contraseña tras el primer acceso)
-- email: admin@larodadora.local
-- pass:  RodadoraAdmin2026!
insert into usuarios (email, nombre, password_hash, rol, activo)
values (
  'admin@larodadora.local',
  'Administrador',
  '$2y$12$9U7If3tz4bVNzzG7sTpQ0OP/TlCLDzeZS7YDaO89A86g1BwDktkeG',
  'admin',
  true
)
on conflict (email) do nothing;
