# SIG Michoacán

Sistema de Información Geográfica (SIG) del Estado de Michoacán, México.

Mapa web de consulta pública (Leaflet), API GeoJSON, panel de administración y herramientas para migrar datos desde ArcGIS REST o GeoJSON hacia MariaDB. Todo en español y bajo licencia MIT.

## Características

- **Mapa público** con Leaflet, fondos OSM/CARTO, panel por capas, búsqueda y ficha de información al hacer clic.
- **API GeoJSON** con `identify` espacial, búsqueda por nombre, `bbox`, paginación por `offset` y respuesta en streaming.
- **Carga por viewport** para capas pesadas: sólo se piden los elementos de la vista y a partir de un zoom mínimo.
- **Motor espacial nativo** con columnas `GEOMETRY`, índice `SPATIAL` y SRID 4326 (WGS84).
- **Panel de administración clásico** (Blade) y **panel Livewire 4** con CRUD de `Capa` y `Feature`.
- **Importación desde ArcGIS REST / GeoJSON** mediante comandos Artisan, con paginación por `OBJECTID`, reproyección a 4326 y modo inspección.
- **Fusión de atributos** por clave para evitar duplicar geometrías (por ejemplo SGC/SACPI dentro de municipios).
- **Documentación de arquitectura** en `docs/diagrama-arquitectura.md`, visible también en `/diagrama`.

Estado actual de la base de datos de desarrollo: **16 capas, 256 467 features, ~93 MB de geometría**, SRID 4326 en todas las geometrías.

## Stack tecnológico

| Capa | Tecnología |
| --- | --- |
| Backend | Laravel 13 (PHP ≥ 8.3, entorno actual PHP 8.5) |
| Base de datos | MariaDB 11.8 (`GEOMETRY` + índice `SPATIAL`) |
| Frontend público | Leaflet 1.9 + Vite |
| Administración | Blade + Livewire 4.4 |
| Autenticación | Laravel Breeze |
| Estilos | Tailwind CSS 4 |
| Importación | Comandos Artisan + ArcGIS REST / GeoJSON |

## Requisitos

- PHP ≥ 8.3 con `pdo_mysql`, `bcmath`
- MariaDB 11.x (o MySQL 8 con soporte de `ST_GeomFromGeoJSON` y `ST_SRID` de un argumento)
- Node.js ≥ 20 y npm

## Instalación

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate
# Configura DB_* en .env

mysql -u root -e "CREATE DATABASE sig CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE sig_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate --force
php artisan db:seed --force

npm run build
php artisan serve
```

### Usuario de administración

El seeder crea:

- **Correo:** `admin@sig.local`
- **Contraseña:** `password`

Cámbiala antes de producción. El acceso a `/admin/*`, `/dashboard`, `/diagrama` y a los componentes Livewire requiere login y `es_admin = true`.

## Datos iniciales e importación GIS

`InegiMichoacanSeeder` descarga y cachea en `storage/app/inegi/`:

- Límites estatales y municipales de INEGI (Marco Geoestadístico 2025).
- Cabeceras municipales desde el servicio público de SEMARNAT/INFOTECA.

Para cargar la informacióncatastral desde el ArcGIS 10.2.2 de la VM (`http://10.0.253.217:6080/arcgis/rest/services/dCarto/SIGCATASTRO/MapServer`):

```bash
# Inspeccionar una capa (no escribe nada)
php artisan gis:importar \
  "http://10.0.253.217:6080/arcgis/rest/services/dCarto/SIGCATASTRO/MapServer/4" \
  --inspeccionar

# Importar predios con carga por viewport
php artisan gis:importar \
  "http://10.0.253.217:6080/arcgis/rest/services/dCarto/SIGCATASTRO/MapServer/4" \
  --nombre="Predios" --capa=predios --color=#e11d48 --orden=14 \
  --campo-nombre=CTA_PRED \
  --atributos=CVE_MUN,CVE_ZONA_C,CVE_LOC,CVE_SECTOR,CVE_MZNA,NO_PRED,USO_PRED,CTA_PRED \
  --viewport --zoom-minimo=16 \
  --fuente="ArcGIS · 10.0.253.217 (SIG Catastral)" \
  --descripcion="Predios catastrales (53 959 lotes)." \
  --reemplazar
```

Opciones importantes de `gis:importar`:

| Opción | Uso |
| --- | --- |
| `--inspeccionar` | Muestra metadata, campos y total de elementos sin escribir |
| `--campo-nombre=` | Campos candidatos para `features.nombre` (el `displayField` de ArcGIS suele ser una clave) |
| `--atributos=ninguno|todos|CAMPO,...` | Controla qué campos se guardan en `atributos` |
| `--viewport` | Marca la capa para carga por `bbox` en el mapa |
| `--zoom-minimo=` | Zoom de Leaflet a partir del cual se pide la capa |
| `--visible=0` | Deja la capa oculta al abrir el mapa |
| `--limite=` | Importa sólo los primeros N elementos |
| `--reemplazar` | Borra y recarga una capa existente |
| `--token=` / `ARCGIS_TOKEN` | Token para servicios protegidos |

ArcGIS devuelve geometrías en una proyección Lambert personalizada; el importador pide `outSR=4326` y verifica la respuesta antes de insertar.

### Fusión de atributos SGC/SACPI

Los polígonos municipales de SGC y SACPI son los mismos que los de INEGI, por lo que no se importan como capas separadas. Sus atributos se fusionan en `municipios-michoacan`:

```bash
php artisan gis:fusionar-atributos \
  "http://10.0.253.217:6080/arcgis/rest/services/SGCv2FileSd/SGCv2/MapServer/1" \
  --capa=municipios-michoacan \
  --clave-servicio=CVE_MUN --clave-destino="Clave INEGI" \
  --prefijo-clave=16 \
  --campos=sgc,red,Reg_Catast,No_Re_Ca,por_vehi,por_pag,por_no_pag

php artisan gis:fusionar-atributos \
  "http://10.0.253.217:6080/arcgis/rest/services/SACPI/SACPI/MapServer/1" \
  --capa=municipios-michoacan \
  --clave-servicio=CVE_MUN --clave-destino="Clave INEGI" \
  --prefijo-clave=16 \
  --campos=sacpi,Equipo
```

Usa `--simular` para ver cuántos elementos coincidirían sin escribir.

### De DWG a la base de datos

AutoCAD no exporta GeoJSON directamente. Flujo recomendado:

```text
DWG → DXF (AutoCAD) → QGIS / ArcGIS → GeoJSON EPSG:4326 → gis:importar
```

En ArcGIS también puede usarse `CAD To Geodatabase` y luego publicar como `MapServer`. Verifica siempre CRS, unidades y polilíneas cerradas antes de importar.

## API pública

| Método | Ruta | Descripción |
| --- | --- | --- |
| GET | `/api/capas` | Capas con metadatos, conteo y banderas de viewport/zoom |
| GET | `/api/capas/{slug}/features` | `FeatureCollection` con `?bbox=`, `?limit=` (≤5000) y `?offset=` |
| GET | `/api/features/{id}` | Feature individual |
| POST | `/api/identify` | `{"lon": -101.2, "lat": 19.7, "zoom": 14}` → features ordenadas por especificidad |
| GET | `/api/search?q=morelia` | Búsqueda por nombre con coordenadas |

Notas:

- La geometría se sirve en streaming con cursor, sin decodificarla toda en PHP (evita agotar el `memory_limit` en capas de 28 MB).
- `identify` devuelve propiedades, no geometría (el panel usa la capa dibujada en Leaflet).
- Todas las respuestas espaciales usan `Content-Type: application/geo+json`.
- Rate limiting: 120 peticiones/minuto por IP.

## Panel de administración

### Administración clásica (Blade)

```text
/admin/capas
/admin/capas/crear
/admin/capas/{capa}/editar
/admin/capas/{capa}/features/crear
```

Incluye editor de geometría con leaflet-draw, importación/exportación GeoJSON y acciones con policies `es_admin`.

### Administración Livewire 4

```text
/admin/livewire/capas
/admin/livewire/capas/{capa}/features
```

Componentes:

- `App\Livewire\Admin\CapasCrud`
- `App\Livewire\Admin\FeaturesCrud`

CRUD con búsqueda, paginación y validación. Requiere sesión y `es_admin`.

## Carga por viewport en el mapa

`capas.carga_por_viewport = true` y `capas.zoom_minimo = N` indican a `resources/js/mapa.js` que:

- no descarga la capa al abrir el mapa;
- pide `/api/capas/{slug}/features?bbox=...&limit=5000` al alcanzar el zoom mínimo;
- refresca tras mover/zoom (debounce de 350 ms);
- avisa si la vista supera 5 000 elementos.

Zoom mínimo actual: caminos 12, traza urbana/INEGI y zonas parcela 13, manzanas/ejes 14, predios 16.

## Arquitectura y diagramas

- Documento: `docs/diagrama-arquitectura.md`
- Vista web: `/diagrama` (requiere login)

Incluye diagramas Mermaid de arquitectura, modelo de datos, flujo del mapa, flujo Livewire y flujo de importación.

## Pruebas

```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent
```

Suite actual: **96 tests, 315 assertions**. Cubre API, panel admin clásico, Livewire, importación desde ArcGIS, fusión de atributos, autorización y diagrama.

## Estructura principal

```text
app/
├── Console/Commands/          # gis:importar, gis:fusionar-atributos
├── Http/Controllers/Api/      # capas, features, identify, búsqueda
├── Http/Controllers/Admin/    # panel Blade
├── Http/Resources/            # serialización GeoJSON
├── Livewire/Admin/            # CapasCrud, FeaturesCrud
├── Models/                    # Capa, Feature, User
└── Policies/                  # CapaPolicy, FeaturePolicy

database/
├── migrations/                # capas/features, SRID, viewport, es_admin
├── factories/
└── seeders/

docs/
└── diagrama-arquitectura.md

resources/
├── js/mapa.js                 # mapa público y carga por viewport
├── views/livewire/admin/      # vistas Livewire
└── views/admin/               # vistas Blade

routes/
├── api.php
├── admin.php
├── web.php                    # incluye /diagrama
└── auth.php
```

## Licencia

[MIT](LICENSE) — código abierto.
