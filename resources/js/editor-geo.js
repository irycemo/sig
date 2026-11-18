import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import 'leaflet-draw';
import 'leaflet-draw/dist/leaflet.draw.css';

const cont = document.getElementById('editor-map');

if (cont === null) {
    return;
}

const tipo = cont.dataset.tipo;

let inicial = null;

try {
    inicial = cont.dataset.geojson ? JSON.parse(cont.dataset.geojson) : null;
} catch {
    inicial = null;
}

const mapa = L.map('editor-map').setView([19.2, -101.9], 8);

L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 19,
}).addTo(mapa);

let activo = null;
const featureGroup = L.featureGroup();

function estiloBase() {
    if (tipo === 'punto') {
        return { radius: 7, color: '#0f172a', weight: 2, fillColor: '#2563eb', fillOpacity: 0.9 };
    }

    return { color: '#2563eb', weight: 2.5, opacity: 0.9, fillOpacity: 0.12 };
}

function mostrar(geojson) {
    if (activo) {
        mapa.removeLayer(activo);
    }

    activo = L.geoJSON(geojson, { style: estiloBase() });
    activo.addTo(mapa);
    featureGroup.clearLayers();
    featureGroup.addLayer(activo);

    const bounds = activo.getBounds ? activo.getBounds() : null;

    if (bounds && bounds.isValid()) {
        mapa.fitBounds(bounds, { padding: [40, 40] });
    }

    document.getElementById('geometry').value = JSON.stringify(geojson);
}

if (inicial) {
    mostrar(inicial);
}

const opcionesDibujo = {
    polygon: tipo === 'poligono',
    polyline: tipo === 'linea',
    circlemarker: tipo === 'punto',
    marker: false,
    rectangle: false,
    circle: false,
};

mapa.addControl(
    L.Control.Draw({
        position: 'topleft',
        draw: opcionesDibujo,
        edit: { featureGroup },
    }),
);

mapa.on(L.Draw.Event.CREATED, (e) => {
    mostrar(e.layer.toGeoJSON());
});

mapa.on(L.Draw.Event.EDITED, (e) => {
    const layers = e.layers.getLayers();

    if (layers.length > 0) {
        mostrar(layers[0].toGeoJSON());
    }
});

mapa.on(L.Draw.Event.DELETED, () => {
    document.getElementById('geometry').value = '';
});

const limpiar = document.getElementById('editor-limpiar');

if (limpiar) {
    limpiar.addEventListener('click', () => {
        if (activo) {
            mapa.removeLayer(activo);
        }

        activo = null;
        featureGroup.clearLayers();
        document.getElementById('geometry').value = '';
    });
}
