import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const CENTRO_MICH = [19.2, -101.9];
const ZOOM_INICIAL = 8;
const ZOOM_RESULTADO = 13;
const ELEMENTOS_POR_PAGINA = 5000;
const ELEMENTOS_POR_VISTA = 5000;
const PADDING_VISTA = 0.2;
const ESPERA_VISTA = 350;

function apiUrl(endpoint) {
    const url = document.body.dataset[`api${endpoint}Url`];

    if (!url) {
        throw new Error(`No está configurada la URL de la API: ${endpoint}`);
    }

    return new URL(url, window.location.href);
}

const BASEMAPS = {
    osm: {
        nombre: 'OpenStreetMap',
        url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 19,
    },
    claro: {
        nombre: 'Claro',
        url: 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png',
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> &copy; <a href="https://carto.com/attributions">CARTO</a>',
        maxZoom: 20,
    },
    oscuro: {
        nombre: 'Oscuro',
        url: 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png',
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> &copy; <a href="https://carto.com/attributions">CARTO</a>',
        maxZoom: 20,
    },
};

const mapa = L.map('map', { zoomControl: false, preferCanvas: true }).setView(CENTRO_MICH, ZOOM_INICIAL);
L.control.zoom({ position: 'bottomright' }).addTo(mapa);
L.control.scale({ position: 'bottomleft', imperial: false }).addTo(mapa);

let basemapActual = crearBasemap('osm');

/**
 * @type {Record<string, { meta: object, layer: L.GeoJSON | null, cargando: boolean, activa: boolean, bboxCargado: string | null, reintentar?: boolean }>}
 */
const capas = {};

let capaDestacada = null;

function crearBasemap(clave) {
    const cfg = BASEMAPS[clave];
    return L.tileLayer(cfg.url, {
        attribution: cfg.attribution,
        maxZoom: cfg.maxZoom,
    }).addTo(mapa);
}

function cambiarBasemap(clave) {
    if (clave === basemapActual) {
        return;
    }

    mapa.removeLayer(basemapActual);
    basemapActual = crearBasemap(clave);
    basemapActual.bringToBack();

    document.querySelectorAll('[data-basemap]').forEach((btn) => {
        const activo = btn.dataset.basemap === clave;
        btn.classList.toggle('bg-white', activo);
        btn.classList.toggle('shadow-md', activo);
        btn.classList.toggle('text-slate-900', activo);
        btn.classList.toggle('text-slate-500', !activo);
    });
}

function estiloCapa(meta) {
    if (meta.tipo === 'punto') {
        return {
            radius: 6,
            color: '#ffffff',
            weight: 1.5,
            fillColor: meta.color,
            fillOpacity: 0.95,
        };
    }

    if (meta.tipo === 'linea') {
        return { color: meta.color, weight: 3, opacity: 0.9 };
    }

    return {
        color: meta.color,
        weight: 1.5,
        opacity: 0.85,
        fillColor: meta.color,
        fillOpacity: 0.1,
    };
}

async function cargarCapas() {
    const estado = document.getElementById('estado-carga');

    try {
        const res = await fetch(apiUrl('Capas'), { headers: { Accept: 'application/json' } });

        if (!res.ok) {
            throw new Error('HTTP ' + res.status);
        }

        const { data } = await res.json();
        data.sort((a, b) => a.orden - b.orden);

        data.forEach((meta) => {
            capas[meta.slug] = { meta, layer: null, cargando: false, activa: false, bboxCargado: null };
            agregarItemLista(meta);

            if (meta.visible_por_defecto) {
                activarCapa(meta);
            }
        });

        estado.classList.add('hidden');
    } catch {
        estado.innerHTML = '<span class="text-red-600">No se pudieron cargar las capas. Intenta recargar la página o contacta al administrador.</span>';
    }
}

function agregarItemLista(meta) {
    const lista = document.getElementById('lista-capas');
    const li = document.createElement('li');
    li.className = 'flex items-center gap-2 rounded-lg px-2 py-1.5 transition hover:bg-slate-50';

    const chk = document.createElement('input');
    chk.type = 'checkbox';
    chk.id = `chk-${meta.slug}`;
    chk.checked = meta.visible_por_defecto;
    chk.className = 'h-4 w-4 accent-blue-600';
    chk.addEventListener('change', () => (chk.checked ? activarCapa(meta) : desactivarCapa(meta)));

    const swatch = document.createElement('span');
    swatch.className = 'h-3 w-3 shrink-0 rounded-full';
    swatch.style.background = meta.color;

    const texto = document.createElement('div');
    texto.className = 'min-w-0 flex-1';
    const nombre = document.createElement('p');
    nombre.className = 'truncate text-sm text-slate-800';
    nombre.textContent = meta.nombre;
    const detalle = document.createElement('p');
    detalle.className = 'text-[10px] uppercase tracking-wide text-slate-400';
    detalle.textContent = `${meta.tipo} · ${meta.total_features} element${meta.total_features === 1 ? 'o' : 'os'}`
        + (esCapaPorViewport(meta) ? ` · desde zoom ${zoomMinimo(meta)}` : '');
    texto.append(nombre, detalle);

    const spin = document.createElement('span');
    spin.id = `spin-${meta.slug}`;
    spin.className = 'hidden h-3 w-3 animate-spin rounded-full border border-slate-300 border-t-blue-600';

    const centrar = document.createElement('button');
    centrar.type = 'button';
    centrar.title = 'Centrar en la capa';
    centrar.className = 'rounded-md p-1 text-slate-400 transition hover:bg-slate-200 hover:text-slate-700';
    centrar.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><circle cx="12" cy="12" r="3"/><path d="M12 2v4m0 12v4M2 12h4m12 0h4"/></svg>';
    centrar.addEventListener('click', () => centrarCapa(meta));

    li.append(chk, swatch, texto, spin, centrar);
    lista.appendChild(li);
}

/**
 * Descarga la capa completa paginando: el API devuelve como máximo 5 000
 * elementos por petición, así que se piden páginas hasta agotar la capa.
 */
async function descargarGeojson(meta) {
    const features = [];
    let offset = 0;
    let pagina = { features: [] };

    do {
        const url = new URL(meta.features_url, window.location.origin);
        url.searchParams.set('limit', String(ELEMENTOS_POR_PAGINA));
        url.searchParams.set('offset', String(offset));

        const res = await fetch(url, { headers: { Accept: 'application/geo+json' } });

        if (!res.ok) {
            throw new Error('HTTP ' + res.status);
        }

        pagina = await res.json();
        features.push(...pagina.features);
        offset += pagina.features.length;
    } while (pagina.features.length === ELEMENTOS_POR_PAGINA);

    return { ...pagina, features };
}

function esCapaPorViewport(meta) {
    return Boolean(meta.carga_por_viewport);
}

function zoomMinimo(meta) {
    return Number(meta.zoom_minimo ?? 0);
}

function crearCapaGeojson(meta) {
    return L.geoJSON(null, {
        style: () => estiloCapa(meta),
        pointToLayer: (feature, latlng) => L.circleMarker(latlng, estiloCapa(meta)),
        onEachFeature: (feature, lyr) => {
            lyr.on('click', (e) => {
                L.DomEvent.stopPropagation(e);
                resaltar(lyr, meta);
                enviarIdentify(e.latlng.lat, e.latlng.lng);
            });
        },
    });
}

/**
 * Capas pesadas: sólo se piden los elementos que caen en la vista actual y
 * a partir de un zoom mínimo, para no descargar cientos de miles de
 * geometrías al abrir el mapa.
 */
async function refrescarViewport(meta) {
    const registro = capas[meta.slug];

    if (!registro.activa) {
        return;
    }

    if (mapa.getZoom() < zoomMinimo(meta)) {
        registro.layer?.clearLayers();
        registro.bboxCargado = null;

        return;
    }

    // Al desactivar la capa se quita del mapa pero el objeto se conserva:
    // hay que volver a agregarlo siempre, no sólo cuando se crea.
    if (!registro.layer) {
        registro.layer = crearCapaGeojson(meta);
    }

    if (!mapa.hasLayer(registro.layer)) {
        registro.layer.addTo(mapa);
    }

    if (registro.cargando) {
        registro.reintentar = true;

        return;
    }

    const bounds = mapa.getBounds().pad(PADDING_VISTA);
    const bbox = [bounds.getWest(), bounds.getSouth(), bounds.getEast(), bounds.getNorth()]
        .map((valor) => valor.toFixed(5))
        .join(',');

    if (registro.bboxCargado === bbox) {
        return;
    }

    registro.cargando = true;
    document.getElementById(`spin-${meta.slug}`)?.classList.remove('hidden');

    try {
        const url = new URL(meta.features_url, window.location.origin);
        url.searchParams.set('bbox', bbox);
        url.searchParams.set('limit', String(ELEMENTOS_POR_VISTA));

        const res = await fetch(url, { headers: { Accept: 'application/geo+json' } });

        if (!res.ok) {
            throw new Error('HTTP ' + res.status);
        }

        const geojson = await res.json();

        if (!registro.activa) {
            return;
        }

        registro.layer.clearLayers();
        registro.layer.addData(geojson);
        registro.bboxCargado = bbox;

        if (geojson.features.length >= ELEMENTOS_POR_VISTA) {
            avisar(`«${meta.nombre}»: hay más elementos de los que caben en pantalla. Acerca el zoom para verlos todos.`);
        }
    } catch {
        avisar(`No se pudo cargar la capa «${meta.nombre}».`);
    } finally {
        registro.cargando = false;
        document.getElementById(`spin-${meta.slug}`)?.classList.add('hidden');

        if (registro.reintentar) {
            registro.reintentar = false;
            refrescarViewport(meta);
        }
    }
}

let temporizadorVista = null;

mapa.on('moveend zoomend', () => {
    if (temporizadorVista) {
        clearTimeout(temporizadorVista);
    }

    temporizadorVista = setTimeout(() => {
        Object.values(capas).forEach((registro) => {
            if (registro.activa && esCapaPorViewport(registro.meta)) {
                refrescarViewport(registro.meta);
            }
        });
    }, ESPERA_VISTA);
});

async function activarCapa(meta) {
    const registro = capas[meta.slug];
    registro.activa = true;

    if (esCapaPorViewport(meta)) {
        await refrescarViewport(meta);

        return;
    }

    if (registro.layer) {
        if (!mapa.hasLayer(registro.layer)) {
            registro.layer.addTo(mapa);
        }

        return;
    }

    if (registro.cargando) {
        return;
    }

    registro.cargando = true;
    document.getElementById(`spin-${meta.slug}`)?.classList.remove('hidden');

    try {
        const geojson = await descargarGeojson(meta);
        const layer = L.geoJSON(geojson, {
            style: () => estiloCapa(meta),
            pointToLayer: (feature, latlng) => L.circleMarker(latlng, estiloCapa(meta)),
            onEachFeature: (feature, lyr) => {
                lyr.on('click', (e) => {
                    L.DomEvent.stopPropagation(e);
                    resaltar(lyr, meta);
                    enviarIdentify(e.latlng.lat, e.latlng.lng);
                });
            },
        });

        registro.layer = layer;

        if (registro.activa) {
            layer.addTo(mapa);
        }
    } catch {
        avisar(`No se pudo cargar la capa «${meta.nombre}».`);
    } finally {
        registro.cargando = false;
        document.getElementById(`spin-${meta.slug}`)?.classList.add('hidden');
    }
}

function desactivarCapa(meta) {
    const registro = capas[meta.slug];
    registro.activa = false;

    if (esCapaPorViewport(meta)) {
        registro.layer?.clearLayers();
        registro.bboxCargado = null;
    }

    if (registro.layer && mapa.hasLayer(registro.layer)) {
        mapa.removeLayer(registro.layer);
    }
}

async function centrarCapa(meta) {
    const registro = capas[meta.slug];

    if (!registro.layer) {
        await activarCapa(meta);
    }

    if (esCapaPorViewport(meta)) {
        mapa.setView(CENTRO_MICH, Math.max(zoomMinimo(meta), ZOOM_INICIAL));

        return;
    }

    if (registro.layer) {
        const bounds = registro.layer.getBounds ? registro.layer.getBounds() : null;

        if (bounds && bounds.isValid()) {
            mapa.fitBounds(bounds, { padding: [40, 40] });
        }
    }
}

function resaltar(lyr, meta) {
    if (capaDestacada) {
        const { lyr: previo, meta: metaPrevio, layer } = capaDestacada;

        if (previo && layer && typeof layer.resetStyle === 'function') {
            layer.resetStyle(previo);
        } else if (previo && typeof previo.setStyle === 'function') {
            previo.setStyle(estiloCapa(metaPrevio));
        }

        capaDestacada = null;
    }

    if (typeof lyr.setStyle === 'function') {
        const estilo = estiloCapa(meta);

        if (meta.tipo === 'punto') {
            lyr.setStyle({ radius: 10, weight: 2.5, color: '#0f172a' });
        } else {
            lyr.setStyle({ weight: estilo.weight + 2, opacity: 1, fillOpacity: (estilo.fillOpacity ?? 0.1) + 0.15 });
        }
    }

    capaDestacada = { lyr, meta, layer: capas[meta.slug]?.layer ?? null };
}

async function enviarIdentify(lat, lon) {
    const panel = document.getElementById('panel-info');
    const cuerpo = document.getElementById('panel-info-cuerpo');
    const coords = document.getElementById('panel-info-coords');
    const capasSeleccionadas = Object.values(capas)
        .filter((registro) => registro.activa)
        .map((registro) => registro.meta.slug);

    panel.classList.remove('hidden');
    cuerpo.innerHTML = '<p class="text-sm text-slate-400">Consultando…</p>';
    coords.textContent = `${lat.toFixed(5)}, ${lon.toFixed(5)}`;

    try {
        const res = await fetch(apiUrl('Identify'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ lat, lon, zoom: mapa.getZoom(), layers: capasSeleccionadas }),
        });

        if (!res.ok) {
            throw new Error('HTTP ' + res.status);
        }

        const data = await res.json();
        renderizarResultados(cuerpo, data.features ?? []);
    } catch {
        cuerpo.innerHTML = '<p class="text-sm text-red-600">Error al consultar el servicio.</p>';
    }
}

function renderizarResultados(contenedor, features) {
    contenedor.innerHTML = '';

    if (features.length === 0) {
        const vacio = document.createElement('p');
        vacio.className = 'text-sm text-slate-400';
        vacio.textContent = 'Sin datos en este punto.';
        contenedor.appendChild(vacio);

        return;
    }

    features.forEach((f) => contenedor.appendChild(tarjetaDe(f)));
}

function tarjetaDe(f) {
    const capaMeta = f.properties?.capa ? capas[f.properties.capa]?.meta : null;

    const card = document.createElement('div');
    card.className = 'rounded-xl border border-slate-200 bg-white p-4 shadow-sm';

    const head = document.createElement('div');
    head.className = 'mb-1 flex items-center gap-2';

    const dot = document.createElement('span');
    dot.className = 'h-2.5 w-2.5 shrink-0 rounded-full';
    dot.style.background = capaMeta?.color ?? '#94a3b8';

    const badge = document.createElement('span');
    badge.className = 'truncate text-[10px] font-semibold uppercase tracking-wider text-slate-500';
    badge.textContent = capaMeta?.nombre ?? 'Capa';

    head.append(dot, badge);

    const nombre = document.createElement('h3');
    nombre.className = 'text-sm font-semibold text-slate-900';
    nombre.textContent = f.properties?.nombre ?? `Feature #${f.id}`;

    card.append(head, nombre);

    const atributos = f.properties?.atributos ?? {};
    const filas = Object.entries(atributos).filter(([, v]) => v !== null && v !== undefined && v !== '');

    if (filas.length > 0) {
        const tabla = document.createElement('dl');
        tabla.className = 'mt-2 divide-y divide-slate-100 text-sm';

        filas.forEach(([clave, valor]) => {
            const fila = document.createElement('div');
            fila.className = 'flex items-baseline justify-between gap-3 py-1';

            const dt = document.createElement('dt');
            dt.className = 'shrink-0 text-xs text-slate-500';
            dt.textContent = clave;

            const dd = document.createElement('dd');
            dd.className = 'text-right text-xs font-medium text-slate-800';
            dd.textContent = String(valor);

            fila.append(dt, dd);
            tabla.appendChild(fila);
        });

        card.appendChild(tabla);
    }

    if (f.geometry) {
        const geo = document.createElement('p');
        geo.className = 'mt-2 text-[10px] uppercase tracking-wide text-slate-400';
        geo.textContent = `Geometría: ${f.geometry.type}`;
        card.appendChild(geo);
    }

    return card;
}

function cerrarPanelInfo() {
    document.getElementById('panel-info')?.classList.add('hidden');
}

let temporizadorBusqueda = null;
let resultadosBusqueda = [];

function buscar(evento) {
    if (evento) {
        evento.preventDefault();
    }

    const q = document.getElementById('buscador')?.value.trim();

    if (q.length < 2) {
        document.getElementById('resultados-busqueda').classList.add('hidden');
        return;
    }

    clearTimeout(temporizadorBusqueda);
    temporizadorBusqueda = setTimeout(async () => {
        try {
            const url = apiUrl('Search');
            url.searchParams.set('q', q);

            const res = await fetch(url, {
                headers: { Accept: 'application/json' },
            });

            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }

            const data = await res.json();
            renderizarResultadosBusqueda(data.data ?? []);
        } catch {
            renderizarResultadosBusqueda([]);
        }
    }, 300);
}

function renderizarResultadosBusqueda(items) {
    const cont = document.getElementById('resultados-busqueda');
    cont.innerHTML = '';
    resultadosBusqueda = items;

    if (items.length === 0) {
        const vacio = document.createElement('p');
        vacio.className = 'px-2 py-1.5 text-xs text-slate-400';
        vacio.textContent = 'Sin coincidencias.';
        cont.appendChild(vacio);
        cont.classList.remove('hidden');
        return;
    }

    items.forEach((item, i) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-left transition hover:bg-slate-100';

        const dot = document.createElement('span');
        dot.className = 'h-2.5 w-2.5 shrink-0 rounded-full';
        dot.style.background = item.capa?.color ?? '#94a3b8';

        const div = document.createElement('div');
        div.className = 'min-w-0 flex-1';
        const n = document.createElement('p');
        n.className = 'truncate text-sm text-slate-800';
        n.textContent = item.nombre;
        const c = document.createElement('p');
        c.className = 'truncate text-[10px] text-slate-400';
        c.textContent = item.capa?.nombre ?? '';
        div.append(n, c);

        btn.append(dot, div);
        btn.addEventListener('click', () => irAResultado(i));
        cont.appendChild(btn);
    });

    cont.classList.remove('hidden');
}

async function irAResultado(i) {
    const item = resultadosBusqueda[i];
    document.getElementById('resultados-busqueda').classList.add('hidden');

    mapa.flyTo([item.lat, item.lon], ZOOM_RESULTADO, { duration: 1 });
    await new Promise((resolve) => {
        if (mapa._loaded) {
            resolve();
        } else {
            mapa.once('moveend', resolve);
        }
    });

    await enviarIdentify(item.lat, item.lon);
}

function avisar(mensaje) {
    const toast = document.createElement('div');
    toast.className =
        'fixed bottom-6 left-1/2 z-[2000] -translate-x-1/2 rounded-xl bg-slate-900/95 px-4 py-2 text-sm text-white shadow-xl';
    toast.textContent = mensaje;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 4000);
}

function inicializar() {
    document.querySelectorAll('[data-basemap]').forEach((btn) => {
        btn.addEventListener('click', () => cambiarBasemap(btn.dataset.basemap));
    });

    document.getElementById('cierre-panel-info')?.addEventListener('click', cerrarPanelInfo);
    document.getElementById('buscador')?.addEventListener('input', buscar);
    document.getElementById('form-busqueda')?.addEventListener('submit', buscar);

    mapa.on('click', (e) => enviarIdentify(e.latlng.lat, e.latlng.lng));

    cargarCapas();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inicializar);
} else {
    inicializar();
}
