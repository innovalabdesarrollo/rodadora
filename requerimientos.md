# La Rodadora — Requerimientos MVP (padrón de escuelas)

**Proyecto CLA:** La Rodadora — Mapa de Cobertura e Impacto del Programa de Patrocinio Escolar  
**Carpeta:** `rodadora/`  
**Fecha:** 24 nov 2026 (Cd. Juárez / México)

## Objetivo

Tener el **padrón de escuelas públicas** de Ciudad Juárez (preescolar, primaria, secundaria), **sin duplicados**, para clasificarlas por **problemáticas / incidencias** comunes y planear invitaciones al museo (pláticas o material enfocado).

## Reglas de negocio

1. Fuente de escuelas: catálogo SEP (CCT).
2. Solo **públicas**.
3. Solo niveles: **preescolar**, **primaria**, **secundaria**.
4. **No repetir escuelas** → clave única `cct`.
5. Guardar **ubicación** (lat/lng + colonia/asentamiento cuando exista).
6. Clasificar por **problemáticas** (violencia, adicciones, bullying, etc.) para enfocar la convocatoria.
7. Lista de espera / invitaciones: fase siguiente del mismo modelo (tabla lista).
8. Mapa de calor / API de violencia: fase 2 (capa aparte sobre el padrón).

## Stack

| Pieza | Ahora | Migración posterior |
|-------|--------|---------------------|
| Backend | **PHP ≥ 8.4** (cPanel) | Igual |
| Datos | **Supabase** (Postgres + PostgREST vía `service_role`) | MariaDB/MySQL del cPanel (`driver=mysql`) |
| Frontend | HTML/CSS/JS en `app/public` | Igual |

Misma forma de tablas en `schema.supabase.sql` y `schema.mysql.sql` → cambiar `env.php` y reimportar datos.

## Fuera de alcance (MVP 1)

- Auth multi-usuario avanzada  
- App móvil  
- Datos inventados de demo como “oficiales”  
- Publicar capa de violencia sin fuente validada  

## Entregable MVP 1

App en `rodadora/app/`: importar CSV SEP → padrón único → listar/filtrar → asignar problemáticas → exportar/consultar por problemática para invitar al museo.
