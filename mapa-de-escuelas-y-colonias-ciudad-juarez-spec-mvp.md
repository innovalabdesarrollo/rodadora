# Mapa de escuelas y colonias · Ciudad Juárez — Especificación MVP

> Exportado desde **Traductor Dev** · 24/11/2026, 5:44:46 p.m.

## Resumen del proyecto

| Campo | Valor |
| --- | --- |
| Estado | draft |
| Presupuesto | $0 |
| Tipo de sistema | — |
| Plazo MVP | — |

### Objetivo

El objetivo parece ser ayudar al museo La Rodadora a identificar y organizar escuelas para planear visitas escolares. El sistema muestra escuelas y colonias sobre un mapa, permite buscarlas y filtrarlas por nivel, sostenimiento y tipo de asentamiento. El alcance declarado incluye datos del IMIP y una lista de escuelas con información adicional. No está claro qué versión está destinada a uso operativo, porque las páginas visibles del inventario se describen como demostraciones con datos inventados y el README menciona un archivo principal que no aparece en el inventario.

### Propuesta de solución

Qué hace:
- Muestra colonias y escuelas de Ciudad Juárez en un mapa.
- Al seleccionar una colonia, presenta las escuelas ubicadas dentro de ella y su matrícula.
- Permite buscar por nombre de colonia o de escuela.
- Filtra las escuelas por nivel educativo, sostenimiento y tipo de asentamiento.
- Permite cambiar entre fondos topográfico, satélite y claro.
- Al seleccionar una escuela de la lista, centra el mapa en su ubicación.

Qué no hace / no está declarado:
- No se declara como un sistema público para familias, escuelas o autoridades; el README lo presenta como una herramienta interna del museo.
- No se declara que gestione visitas, contactos, calendarios, rutas de transporte o seguimiento de relaciones con escuelas.
- No debe asumirse que los índices de inseguridad o los datos de las páginas visibles sean reales: el README indica que son datos inventados de demostración y que no deben publicarse.
- No está claro cuál es la versión vigente para uso real ni si el inventario incluye el mapa con datos del IMIP descrito en el README.

Señales del código:
- `index.html` tiene el título “Colonias y escuelas · Ciudad Juárez”.
- `mapa-real.html` tiene el título “Mapa de escuelas · Ciudad Juárez (mapa real)”.
- `old.html` conserva otra pantalla titulada “Mapa de escuelas · Ciudad Juárez”.
- `datos.js` y las páginas visibles se identifican en el README como una demostración con datos de ejemplo.
- `actualizar-datos.ps1` y `procesar-escuelas.py` apuntan a un flujo para descargar, procesar y cruzar datos del IMIP.
- El README describe filtros, búsqueda, selección de colonias y desplazamiento del mapa hacia una escuela.

Lo que el repositorio no declara (confirmar con el equipo):
- Rutas: no se encontraron archivos candidatos.
- Modelos: no se encontraron archivos candidatos.
- Actores: no se encontraron archivos candidatos.
- El README menciona `imip-colonias.html` como mapa principal, pero ese archivo no aparece entre los entrypoints ni en los archivos visibles del inventario.
- No está confirmado si las páginas visibles funcionan con datos reales del IMIP o únicamente con los datos de ejemplo señalados en el README.
- No se conocen los actores concretos que usarán la herramienta dentro del museo ni sus permisos o necesidades diferenciadas.
- No se declara cómo se validan, actualizan o corrigen las escuelas, colonias, matrículas y ubicaciones una vez procesados los datos.
- No se identifican rutas de aplicación, modelos de datos ni actores en el inventario.
- No está documentado si existe una versión publicada, un mecanismo de despliegue o controles para impedir la publicación de los datos ficticios.

## Hoja de Verdad

**Frontend:** HTML/CSS

**Backend:** Python

## Actores del sistema (5)

### Paola

Programa

### Abcsa

Programa

### Lalito

Disque programa

### Charro

Respira

### Chuy

Programa

## Historias de usuario (4)

### Consultar la pantalla de colonias y escuelas

- **Rol:** Lalito
- **Prioridad:** media
- **Formato:** Como **Lalito**, quiero **abrir y visualizar la pantalla “Colonias y escuelas · Ciudad Juárez”** para **pueda consultar la vista existente del proyecto para colonias y escuelas**.

**Criterios de aceptación:**

- La pantalla se identifica con el título “Colonias y escuelas · Ciudad Juárez” y corresponde al archivo `index.html`.

**Casos de uso vinculados:** Visualizar pantalla de colonias y escuelas

### Consultar el mapa real de escuelas

- **Rol:** Lalito
- **Prioridad:** media
- **Formato:** Como **Lalito**, quiero **abrir y visualizar la pantalla “Mapa de escuelas · Ciudad Juárez (mapa real)”** para **pueda consultar la vista existente del mapa real de escuelas**.

**Criterios de aceptación:**

- La pantalla se identifica con el título “Mapa de escuelas · Ciudad Juárez (mapa real)” y corresponde al archivo `mapa-real.html`.

**Casos de uso vinculados:** Visualizar mapa real de escuelas

### Consultar la pantalla alternativa del mapa de escuelas

- **Rol:** Lalito
- **Prioridad:** media
- **Formato:** Como **Lalito**, quiero **abrir y visualizar la pantalla “Mapa de escuelas · Ciudad Juárez”** para **pueda consultar la versión de pantalla existente para el mapa de escuelas**.

**Criterios de aceptación:**

- La pantalla se identifica con el título “Mapa de escuelas · Ciudad Juárez” y corresponde al archivo `old.html`.

**Casos de uso vinculados:** Visualizar mapa alternativo de escuelas

### Visualizar los mapas de escuelas y colonias de Ciudad Juárez

- **Rol:** Chuy
- **Prioridad:** media
- **Formato:** Como **Programa**, quiero **consultar las pantallas de mapa disponibles del sistema** para **pueda visualizar la información geográfica de escuelas y colonias en Ciudad Juárez**.

**Criterios de aceptación:**

- La pantalla `index.html` muestra “Colonias y escuelas · Ciudad Juárez”; `mapa-real.html` muestra “Mapa de escuelas · Ciudad Juárez (mapa real)”; y `old.html` muestra “Mapa de escuelas · Ciudad Juárez”.

**Casos de uso vinculados:** Visualizar mapas de escuelas y colonias

## Casos de uso (5)

### Visualizar pantalla de colonias y escuelas

- **Rol:** Lalito
- **Prioridad:** Media

Permitir a Lalito abrir y consultar la pantalla existente de colonias y escuelas de Ciudad Juárez.

**Pasos:**

1. Lalito abre `index.html`.
2. El sistema muestra la pantalla «Colonias y escuelas · Ciudad Juárez».

### Visualizar mapa real de escuelas

- **Rol:** Lalito
- **Prioridad:** Media

Permitir a Lalito abrir y consultar la pantalla existente del mapa real de escuelas de Ciudad Juárez.

**Pasos:**

1. Lalito abre `mapa-real.html`.
2. El sistema muestra la pantalla «Mapa de escuelas · Ciudad Juárez (mapa real)».

### Visualizar mapa alternativo de escuelas

- **Rol:** Lalito
- **Prioridad:** Media

Permitir a Lalito abrir y consultar la versión alternativa existente del mapa de escuelas de Ciudad Juárez.

**Pasos:**

1. Lalito abre `old.html`.
2. El sistema muestra la pantalla «Mapa de escuelas · Ciudad Juárez».

### Visualizar mapas de escuelas y colonias

- **Rol:** Chuy
- **Prioridad:** Media

Permitir a Chuy consultar las pantallas disponibles con información geográfica de escuelas y colonias de Ciudad Juárez, implementadas en index.html, mapa-real.html y old.html.

**Pasos:**

1. Chuy accede a la pantalla "Colonias y escuelas · Ciudad Juárez" en index.html.
2. El sistema muestra el mapa de colonias y escuelas de Ciudad Juárez.
3. Chuy accede a la pantalla "Mapa de escuelas · Ciudad Juárez (mapa real)" en mapa-real.html.
4. El sistema muestra el mapa de escuelas correspondiente.
5. Chuy accede a la pantalla "Mapa de escuelas · Ciudad Juárez" en old.html.
6. El sistema muestra la pantalla de mapa de escuelas disponible.

### Visualizar colonias y escuelas en el mapa

- **Rol:** Paola
- **Prioridad:** Media

Permitir a Paola acceder a la pantalla «Colonias y escuelas · Ciudad Juárez».

**Pasos:**

1. Paola accede a la pantalla «Colonias y escuelas · Ciudad Juárez».
2. El sistema muestra la pantalla correspondiente.

## Modelo de datos (1 objetos)

### alumnos

viven en las escuelas

| Campo | Tipo | PK | Requerido | Descripción |
| --- | --- | --- | --- | --- |
| id | uuid | Sí | Sí | Identificador único del alumno |
| nombre | text | — | Sí | Nombre del alumno |
| escuela | text | — | Sí | Escuela donde vive o está registrado el alumno |
| colonia | text | — | — | Colonia donde vive el alumno |
| nivelEducativo | text | — | — | Nivel educativo del alumno |

## Épicas (3)

### Lalito

- **Estado:** Abierta
- **Prioridad:** Media

Implementar capacidades para el rol Lalito.

### Chuy

- **Estado:** Abierta
- **Prioridad:** Media

Implementar capacidades para el rol Chuy.

### Paola

- **Estado:** Abierta
- **Prioridad:** Media

Implementar capacidades para el rol Paola.

---

_Fin de la especificación._