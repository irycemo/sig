# SIG Michoacán

Sistema de Información Geográfica (SIG) del Estado de Michoacán, México.

Mapa web de consulta pública (Leaflet) con consulta de datos por clic, respaldado por una API GeoJSON, más un panel de administración para gestionar capas y features.

100 % de código abierto. Interfaz en español.

## Características

- **Mapa público de solo lectura** — Leaflet con fondo OSM/CARTO, capas por defecto, panel de información al hacer clic sobre cualquier entidad (clic → consulta espacial en MySQL → ficha en pantalla).
- **API GeoJSON** — `application/geo+json`, identify espacial (`ST_Intersects`) y búsqueda por nombre, con rate limiting.
- **Motor espacial nativo de MySQL** — geometrías en columnas `GEOMETRY` con índice **SPATIAL** (sin extensiones externas).
- **Panel de administración** — CRUD de capas y features con editor de geometría en el mapa (leaflet-draw), importación y exportación GeoJSON.
- **Datos iniciales INEGI** (Marco Geoestadístico 2025):
  - Límite del Estado de Michoacán (polígono)
  - 113 municipios (polígonos)
  - 113 cabeceras municipales (puntos)

## Stack tecnológico

| Capa | Tecnología |
| --- | --- |
| Backend | Laravel 13 (PHP ≥ 8.3) |
| Base de datos | MySQL 8 (columna `GEOMETRY` + índice `SPATIAL`) |
| Frontend público | Leaflet 1.9 |
| Editor de geometría | leaflet-draw |
| Autenticación | Laravel Breeze (Blade + Tailwind CSS) |
| Empaquetado | Vite |

## Requisitos

- PHP ≥ 8.3 con extensiones `pdo_mysql` y `bcmath`
- MySQL 8.x
- Node.js ≥ 20 y npm

## Instalación

```bash
# 1. Dependencias
composer install
npm install

# 2. Configuración de entorno
cp .env.example .env
php artisan key:generate
# Edita .env: credenciales de MySQL (ver abajo)

# 3. Base de datos
mysql -u root -e "CREATE DATABASE sig CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE sig_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sig'@'localhost' IDENTIFIED BY '<TU_CLAVE>';
GRANT ALL PRIVILEGES ON sig.* TO 'sig'@'localhost';
GRANT ALL PRIVILEGES ON sig_test.* TO 'sig'@'localhost';
FLUSH PRIVILEGES;"
# Ajusta DB_DATABASE / DB_USERNAME / DB_PASSWORD en .env

# 4. Migraciones y datos iniciales
php artisan migrate --force
php artisan db:seed --force

# 5. Frontend
npm run build          # o: npm run dev

# 6. Servidor
php artisan serve
```

### Usuario de administración

El seeder crea un administrador para desarrollo:

- **Correo:** `admin@sig.local`
- **Contraseña:** `password`

> ⚠️ Cambia esta contraseña antes de desplegar a producción. El acceso al panel (`/admin/*`, `/dashboard`) está restringido por la política `es_admin`.

## Datos iniciales

`InegiMichoacanSeeder` descarga GeoJSON abierto de:

- **INEGI (espejo comunitario)** — límites estatales y municipales (AGEE_16 / AGEM_16, Marco Geoestadístico 2025), vía `MacWilliXD/INEGI-geojson` en GitHub.
- **SEMARNAT / INFOTECA (servicio ArcGIS público)** — cabeceras municipales.

Los GeoJSON descargados se cachean en `storage/app/inegi/` (nombre = `md5(url).json`), por lo que el seeder es idempotente y puede ejecutarse sin conexión usando la caché. Para forzar re-descarga, borra ese directorio.

## API pública

Todas las respuestas espaciales usan `Content-Type: application/geo+json`.

| Método | Ruta | Descripción |
| --- | --- | --- |
| GET | `/api/capas` | Lista de capas con metadatos y `features_url` |
| GET | `/api/capas/{slug}/features` | `FeatureCollection` de la capa (opcional `?bbox=minx,miny,maxx,maxy&limit=N`) |
| GET | `/api/features/{id}` | Feature individual |
| POST | `/api/identify` | `{"lon": -101.2, "lat": 19.7}` → features que contienen al punto (puntos > líneas > polígonos) |
| GET | `/api/search?q=morelia` | Búsqueda por nombre (máx. 20 resultados, con coordenadas) |

Ejemplo:

```bash
curl -s http://localhost:8000/api/identify \
  -H 'Content-Type: application/json' \
  -d '{"lon": -101.2, "lat": 19.7}'
```

Las rutas API tienen rate limiting de 120 peticiones/minuto por IP (`throttle:api`).

## Pruebas

```bash
# El phpunit.xml apunta a la base de datos sig_test
php artisan test
```

El suite cubre la API (GeoJSON, bbox, identify, búsqueda), el panel de administración (autenticación, permisos `es_admin`, validaciones, importación/exportación GeoJSON) y la autenticación de Breeze.

## Estructura

```
app/
├── Http/Controllers/Api/      # API GeoJSON (capas, features, identify, búsqueda)
├── Http/Controllers/Admin/    # Panel de administración (capas, features, dashboard)
├── Http/Requests/             # Validación (capas, features, importación, identify)
├── Http/Resources/            # Serialización GeoJSON
├── Models/                    # Capa, Feature (mutador de geometría + scopes espaciales)
└── Policies/                  # es_admin → acceso al panel
database/
├── migrations/                # capas, features (GEOMETRY + SPATIAL INDEX), es_admin
├── factories/                 # Capa, Feature, User
└── seeders/                   # InegiMichoacanSeeder (datos INEGI) + usuario admin
resources/
├── js/mapa.js                 # Mapa público (Leaflet)
├── js/editor-geo.js           # Editor de geometría (leaflet-draw)
└── views/                     # mapa, admin, auth
```

## Licencia

[MIT](LICENSE) — código abierto.
