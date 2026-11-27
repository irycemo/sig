# Diagrama de arquitectura del SIG

Este documento describe la arquitectura actual del proyecto. Los diagramas usan
[Mermaid](https://mermaid.js.org/).

## Arquitectura general

```mermaid
flowchart TD
    Usuario[Usuario navegador]

    subgraph Frontend
        Mapa[Mapa Leaflet<br/>resources/js/mapa.js]
        Livewire[Componentes Livewire 4<br/>CapasCrud / FeaturesCrud]
        Blade[Blade Views<br/>resources/views]
    end

    subgraph Laravel[Aplicación Laravel]
        WebRoutes[Rutas web]
        ApiRoutes[Rutas API]
        AdminRoutes[Rutas administrativas]
        Auth[Autenticación Breeze]
        Policies[Policies<br/>CapaPolicy / FeaturePolicy]
        Controllers[Controllers]
        ApiControllers[API Controllers]
        Commands[Artisan Commands]
        Models[Modelos Eloquent]
    end

    subgraph Database[MariaDB]
        Users[(users)]
        Capas[(capas)]
        Features[(features)]
    end

    ArcGIS[ArcGIS REST<br/>MapServer / FeatureServer]
    DWG[DWG / DXF / GeoJSON]

    Usuario --> Mapa
    Usuario --> Livewire
    Usuario --> Auth
    Mapa --> ApiRoutes
    Livewire --> AdminRoutes
    Blade --> WebRoutes
    WebRoutes --> Controllers
    ApiRoutes --> ApiControllers
    AdminRoutes --> Auth
    AdminRoutes --> Policies
    Policies --> Models
    Controllers --> Models
    ApiControllers --> Models
    Livewire --> Models
    Commands --> Models
    Models --> Users
    Models --> Capas
    Models --> Features
    Capas --> Features
    Commands --> ArcGIS
    DWG --> Commands
```

## Modelo de datos

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email
        boolean es_admin
        datetime email_verified_at
    }

    CAPAS {
        bigint id PK
        string nombre
        string slug UK
        enum tipo
        string color
        string fuente
        text descripcion
        int orden
        boolean visible_por_defecto
        boolean carga_por_viewport
        int zoom_minimo
    }

    FEATURES {
        bigint id PK
        bigint capa_id FK
        string nombre
        geometry geometry
        json atributos
        datetime created_at
        datetime updated_at
    }

    CAPAS ||--o{ FEATURES : contiene
```

## Flujo del mapa público

```mermaid
sequenceDiagram
    actor Usuario
    participant JS as mapa.js
    participant API as Laravel API
    participant DB as MariaDB

    Usuario->>JS: Abre el mapa
    JS->>API: GET /api/capas
    API->>DB: Consulta capas y conteos
    DB-->>API: Metadatos de capas
    API-->>JS: Lista de capas

    JS->>API: GET /api/capas/{slug}/features
    API->>DB: Consulta geometrías
    DB-->>API: GeoJSON mediante cursor
    API-->>JS: FeatureCollection
    JS-->>Usuario: Dibuja capa en Leaflet

    Usuario->>JS: Activa capa pesada
    JS->>API: GET features?bbox=...
    API->>DB: Consulta por envolvente espacial
    DB-->>API: Features visibles
    API-->>JS: GeoJSON
    JS-->>Usuario: Dibuja viewport
```

## Flujo administrativo Livewire

```mermaid
sequenceDiagram
    actor Admin
    participant Browser
    participant Livewire
    participant Policy
    participant DB as MariaDB

    Admin->>Browser: Abre /admin/livewire/capas
    Browser->>Livewire: Solicitud autenticada
    Livewire->>Policy: authorize(viewAny, Capa)
    Policy-->>Livewire: Permitido
    Livewire->>DB: Consulta capas paginadas
    DB-->>Livewire: Capas
    Livewire-->>Browser: Tabla Livewire

    Admin->>Browser: Guarda capa
    Browser->>Livewire: Acción guardar()
    Livewire->>Policy: authorize(create/update)
    Livewire->>DB: INSERT o UPDATE capas
    DB-->>Livewire: Capa guardada
    Livewire-->>Browser: Actualización parcial

    Admin->>Browser: Abre features de una capa
    Browser->>Livewire: /admin/livewire/capas/{capa}/features
    Livewire->>Policy: authorize(view, Capa)
    Livewire->>DB: Consulta features paginadas
    DB-->>Livewire: Features
    Livewire-->>Browser: Tabla de features
```

## Flujo de importación

```mermaid
flowchart LR
    DWG[DWG AutoCAD]
    DXF[DXF]
    GeoJSON[GeoJSON EPSG:4326]
    ArcGIS[ArcGIS REST MapServer]
    Artisan[gis:importar]
    Fusionar[gis:fusionar-atributos]
    DB[(MariaDB<br/>capas + features)]

    DWG --> DXF
    DXF --> GeoJSON
    ArcGIS --> Artisan
    GeoJSON --> Artisan
    Artisan --> DB
    Fusionar --> DB
```

## Estructura principal

```text
app/
├── Console/Commands/
│   ├── ImportarCapaGis.php
│   ├── FusionarAtributosGis.php
│   └── Concerns/ConsultaArcGis.php
├── Http/
│   ├── Controllers/Admin/
│   ├── Controllers/Api/
│   ├── Controllers/Auth/
│   ├── Requests/
│   └── Resources/
├── Livewire/Admin/
│   ├── CapasCrud.php
│   └── FeaturesCrud.php
├── Models/
│   ├── User.php
│   ├── Capa.php
│   └── Feature.php
└── Policies/
    ├── CapaPolicy.php
    └── FeaturePolicy.php

resources/
├── js/mapa.js
├── views/livewire/admin/
├── views/admin/
└── views/layouts/

routes/
├── web.php
├── api.php
├── admin.php
└── auth.php
```

## Rutas principales

```text
Mapa público:
GET /

Administración Livewire:
GET /admin/livewire/capas
GET /admin/livewire/capas/{capa}/features

API:
GET  /api/capas
GET  /api/capas/{capa}/features
GET  /api/features/{feature}
POST /api/identify
GET  /api/search
```
