import L from './gis/leaflet.js';
import 'leaflet.markercluster';
import 'leaflet.markercluster/dist/MarkerCluster.css';

/**
 * Network GIS (decisions GIS-A to GIS-F): the asset map and the location
 * picker of the customer form. Markers come from /network-gis/features
 * per visible area; the nearest ODP list is rendered by the server
 * (/network-gis/nearest returns its HTML and the points to draw).
 */

const parse = (value, fallback = null) => {
    try {
        return JSON.parse(value) ?? fallback;
    } catch {
        return fallback;
    }
};

const baseMap = (element) => {
    const tiles = parse(element.dataset.tiles, {});
    const map = L.map(element, { scrollWheelZoom: true });

    L.tileLayer(tiles.url, { attribution: tiles.attribution, maxZoom: tiles.max_zoom ?? 19 }).addTo(map);
    map.attributionControl.setPrefix(false);

    return map;
};

const icon = (kind, modifier = '') => L.divIcon({
    className: '',
    html: `<span class="isp-map-marker isp-map-marker--${kind} ${modifier}"></span>`,
    iconSize: kind === 'candidate' ? [22, 22] : (kind === 'odc' ? [18, 18] : (kind === 'odp' ? [16, 16] : [12, 12])),
});

const element = (tag, className, text) => {
    const node = document.createElement(tag);

    if (className) {
        node.className = className;
    }

    if (text !== undefined) {
        node.textContent = text;
    }

    return node;
};

/**
 * Popup: title, subtitle, and label/value rows; text only, never HTML from
 * the data.
 */
const popup = (title, subtitle, rows, link) => {
    const box = element('div', 'isp-map-popup');
    box.append(element('p', 'isp-map-popup__title', title));

    if (subtitle) {
        box.append(element('p', 'isp-map-popup__subtitle', subtitle));
    }

    const list = element('dl', 'isp-map-popup__facts');
    rows.forEach(([label, value]) => {
        list.append(element('dt', '', label), element('dd', 'isp-num', value));
    });
    box.append(list);

    if (link) {
        const anchor = element('a', 'isp-map-popup__link', link.label);
        anchor.href = link.href;
        box.append(anchor);
    }

    return box;
};

const STATUS = {
    pending: ['Menunggu', 'is-pending'],
    active: ['Aktif', 'is-active'],
    isolated: ['Isolir', 'is-isolated'],
    terminated: ['Berhenti', 'is-terminated'],
};

const distanceText = (metres) => (metres < 1000
    ? `${Math.round(metres).toLocaleString('id-ID')} m`
    : `${(metres / 1000).toLocaleString('id-ID', { maximumFractionDigits: 2 })} km`);

/**
 * Asks the server for the nearest ODP and shows the list; resolves to the
 * results (empty on error).
 */
const fetchNearest = async (url, params, target) => {
    target.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(`${url}?${new URLSearchParams(params)}`, { headers: { Accept: 'application/json' } });
        const body = await response.json();

        if (!response.ok) {
            const message = Object.values(body.errors ?? {}).flat()[0] ?? 'Pencarian gagal. Coba lagi.';
            target.replaceChildren(element('p', 'isp-nearest__empty text-danger', message));

            return [];
        }

        target.innerHTML = body.html;

        return body.results;
    } catch {
        target.replaceChildren(element('p', 'isp-nearest__empty text-danger', 'Server tidak dapat dihubungi. Coba lagi.'));

        return [];
    } finally {
        target.removeAttribute('aria-busy');
    }
};

/**
 * Candidate point, lines to the nearest ODP, and their labels.
 */
const candidateLayer = (map) => {
    const layer = L.layerGroup().addTo(map);

    return {
        show(lat, lng, results) {
            layer.clearLayers();
            const point = L.latLng(lat, lng);
            L.marker(point, { icon: icon('candidate'), title: 'Lokasi calon pelanggan', keyboard: false, zIndexOffset: 1000 }).addTo(layer);

            results.forEach((result, index) => {
                L.polyline([point, [result.lat, result.lng]], { className: index === 0 ? 'isp-map-line is-nearest' : 'isp-map-line', interactive: false }).addTo(layer);
                L.marker([result.lat, result.lng], { icon: icon('odp', index === 0 ? 'is-nearest' : ''), title: result.code, keyboard: false })
                    .bindTooltip(`${result.code} · ${distanceText(result.distance)}`, { permanent: index === 0, direction: 'top', offset: [0, -8] })
                    .addTo(layer);
            });

            const bounds = L.latLngBounds([point, ...results.map((result) => [result.lat, result.lng])]);
            map.fitBounds(bounds.pad(0.3), { maxZoom: 18 });
        },
        clear() {
            layer.clearLayers();
        },
    };
};

const readPoint = (latInput, lngInput) => {
    const lat = Number.parseFloat(latInput.value.replace(',', '.'));
    const lng = Number.parseFloat(lngInput.value.replace(',', '.'));

    return Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180 ? [lat, lng] : null;
};

const fixed = (value) => value.toFixed(7).replace(/0+$/, '').replace(/\.$/, '');

const fitStart = (map, container) => {
    const extent = parse(container.dataset.extent);

    if (extent) {
        map.fitBounds(extent, { padding: [24, 24], maxZoom: 17 });
    } else {
        map.setView(parse(container.dataset.center, [-2.5, 118]), Number(container.dataset.zoom ?? 5));
    }
};

/* Asset map ------------------------------------------------------------ */

const assetMap = (container) => {
    const map = baseMap(container);
    const customerUrl = container.dataset.customerUrl;
    const notice = document.querySelector('[data-gis-truncated]');
    const odcLayer = L.layerGroup().addTo(map);
    const odpLayer = L.layerGroup().addTo(map);
    const customerLayer = L.markerClusterGroup({
        showCoverageOnHover: false,
        maxClusterRadius: 40,
        iconCreateFunction: (cluster) => L.divIcon({
            className: '',
            html: `<span class="isp-map-cluster">${cluster.getChildCount()}</span>`,
            iconSize: [34, 34],
        }),
    }).addTo(map);
    const candidate = candidateLayer(map);

    L.control.layers(null, { ODC: odcLayer, ODP: odpLayer, Pelanggan: customerLayer }, { collapsed: window.matchMedia('(max-width: 767.98px)').matches, position: 'topright' }).addTo(map);
    fitStart(map, container);

    let request = null;

    const load = async () => {
        const bounds = map.getBounds();
        const bbox = [bounds.getWest(), bounds.getSouth(), bounds.getEast(), bounds.getNorth()].map((value) => value.toFixed(6)).join(',');

        request?.abort();
        request = new AbortController();

        let data;

        try {
            const response = await fetch(`${container.dataset.featuresUrl}?bbox=${bbox}`, { headers: { Accept: 'application/json' }, signal: request.signal });

            if (!response.ok) {
                return;
            }

            data = await response.json();
        } catch {
            return;
        }

        odcLayer.clearLayers();
        odpLayer.clearLayers();
        customerLayer.clearLayers();

        data.odcs.forEach((odc) => {
            L.marker([odc.lat, odc.lng], { icon: icon('odc'), title: odc.code, alt: `ODC ${odc.code}` })
                .bindPopup(() => popup(odc.code, odc.name, [['Jenis', 'ODC'], ['Kapasitas', `${odc.totalPorts} port`], ['ODP terhubung', String(odc.odpCount)]]))
                .addTo(odcLayer);
        });

        data.odps.forEach((odp) => {
            const state = odp.freePorts <= 0 ? 'is-full' : (odp.freePorts <= 2 ? 'is-low' : '');
            L.marker([odp.lat, odp.lng], { icon: icon('odp', state), title: odp.code, alt: `ODP ${odp.code}` })
                .bindPopup(() => popup(odp.code, odp.name, [['ODC', odp.odc], ['Port kosong', `${Math.max(odp.freePorts, 0)} dari ${odp.totalPorts}`]]))
                .addTo(odpLayer);
        });

        data.customers.forEach((customer) => {
            const [label, state] = STATUS[customer.status] ?? [customer.status, ''];
            const link = customerUrl ? { label: 'Buka data pelanggan', href: customerUrl.replace('__ID__', customer.id) } : null;
            L.marker([customer.lat, customer.lng], { icon: icon('customer', state), title: customer.name, alt: `Pelanggan ${customer.code}` })
                .bindPopup(() => popup(customer.name, customer.code, [['Status', label], ['ODP', customer.odp ?? 'Belum disambungkan']], link))
                .addTo(customerLayer);
        });

        if (notice) {
            notice.hidden = !data.truncated;
        }
    };

    let timer;
    map.on('moveend', () => {
        clearTimeout(timer);
        timer = setTimeout(load, 250);
    });
    load();

    const form = document.querySelector('[data-gis-nearest-form]');

    if (!form) {
        return;
    }

    const latInput = form.querySelector('[name="lat"]');
    const lngInput = form.querySelector('[name="lng"]');
    const result = form.querySelector('[data-gis-nearest-result]');

    const search = async () => {
        const point = readPoint(latInput, lngInput);

        if (!point) {
            result.replaceChildren(element('p', 'isp-nearest__empty text-danger', 'Isi latitude dan longitude dengan angka desimal, mis. -6.9147 dan 107.6098.'));
            candidate.clear();

            return;
        }

        const results = await fetchNearest(container.dataset.nearestUrl, { lat: point[0], lng: point[1] }, result);
        candidate.show(point[0], point[1], results);
        history.replaceState(null, '', `?lat=${fixed(point[0])}&lng=${fixed(point[1])}`);
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        search();
    });

    map.on('click', (event) => {
        latInput.value = fixed(event.latlng.lat);
        lngInput.value = fixed(event.latlng.lng);
        search();
    });

    if (readPoint(latInput, lngInput)) {
        search();
    }
};

/* Customer form location picker ---------------------------------------- */

const locationPicker = (container) => {
    const map = baseMap(container);
    const form = container.closest('form');
    const latInput = form.querySelector('[name="latitude"]');
    const lngInput = form.querySelector('[name="longitude"]');
    const result = form.querySelector('[data-gis-nearest-result]');
    const searchButton = form.querySelector('[data-gis-search]');
    const clearButton = form.querySelector('[data-gis-clear]');
    const candidate = candidateLayer(map);

    fitStart(map, container);

    const search = async () => {
        const point = readPoint(latInput, lngInput);

        if (!point) {
            result.replaceChildren(element('p', 'isp-nearest__empty', 'Klik peta atau isi koordinat untuk melihat ODP terdekat.'));
            candidate.clear();

            return;
        }

        const checked = form.querySelector('[name="odp_id"]:checked');
        const params = { lat: point[0], lng: point[1], selectable: 1 };

        if (container.dataset.customer) {
            params.customer = container.dataset.customer;
        }

        if (checked) {
            params.selected = checked.value === '' ? 0 : checked.value;
        }

        const results = await fetchNearest(container.dataset.nearestUrl, params, result);
        candidate.show(point[0], point[1], results);
    };

    map.on('click', (event) => {
        latInput.value = fixed(event.latlng.lat);
        lngInput.value = fixed(event.latlng.lng);
        search();
    });

    searchButton?.addEventListener('click', search);
    clearButton?.addEventListener('click', () => {
        latInput.value = '';
        lngInput.value = '';
        candidate.clear();
        result.replaceChildren(element('p', 'isp-nearest__empty', 'Lokasi akan dihapus saat disimpan.'));
    });

    if (readPoint(latInput, lngInput)) {
        const point = readPoint(latInput, lngInput);
        const odps = parse(container.dataset.results, []);
        candidate.show(point[0], point[1], odps);
    }
};

document.querySelectorAll('[data-gis-map]').forEach(assetMap);
document.querySelectorAll('[data-gis-picker]').forEach(locationPicker);
