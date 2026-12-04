/**
 * Technician screens (S4.7). Plain JavaScript, no jQuery: busy buttons,
 * tabs, the reboot dialog, distance from the phone (Geolocation, asked only
 * when the button is pressed), the small Leaflet map (loaded on demand),
 * and the field form (photos compressed on the phone, resend-safe save).
 * Every screen still works without JavaScript, except the map, the
 * distance, and photo compression.
 */

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

const setBusy = (button, busy) => {
    if (!button) {
        return;
    }

    if (busy) {
        button.dataset.idleHtml ??= button.innerHTML;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.innerHTML = `<span class="isp-spinner" aria-hidden="true"></span><span>${button.dataset.busyLabel ?? 'Memproses…'}</span>`;
    } else {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.innerHTML = button.dataset.idleHtml ?? button.innerHTML;
    }
};

/* A form sent with a plain submit: one press only, the button shows it is working. */
document.querySelectorAll('[data-isp-busy-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (form.dataset.sending === '1') {
            event.preventDefault();

            return;
        }

        form.dataset.sending = '1';
        setBusy(event.submitter ?? form.querySelector('[type="submit"]'), true);
    });
});

/* Tabs on the ticket detail. Without JavaScript the three panels are stacked. */
document.querySelectorAll('[data-isp-tabs]').forEach((tablist) => {
    const tabs = [...tablist.querySelectorAll('[role="tab"]')];
    const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));

    const select = (index, focus = false) => {
        tabs.forEach((tab, i) => {
            const active = i === index;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
            panels[i].hidden = !active;
        });

        if (focus) {
            tabs[index].focus();
        }

        window.dispatchEvent(new CustomEvent('isp:tab', { detail: panels[index].id }));
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => {
            select(index);
            history.replaceState(null, '', `#${panels[index].id}`);
        });
        tab.addEventListener('keydown', (event) => {
            const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];

            if (step) {
                event.preventDefault();
                select((index + step + tabs.length) % tabs.length, true);
            }
        });
    });

    tablist.hidden = false;
    const fromHash = panels.findIndex((panel) => `#${panel.id}` === window.location.hash);
    select(fromHash >= 0 ? fromHash : 0);
});

/* Confirmation dialog (reboot). */
document.querySelectorAll('[data-isp-dialog-open]').forEach((button) => {
    const dialog = document.getElementById(button.dataset.ispDialogOpen);

    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }

    button.addEventListener('click', () => dialog.showModal());
    dialog.querySelector('[data-isp-dialog-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => button.focus());
});

/* Small map: customer and ODP, plus the phone once the distance is known. */
const fieldMap = (() => {
    const element = document.querySelector('[data-isp-field-map]');

    if (!element) {
        return null;
    }

    let ready = null;
    const parse = (value) => {
        try {
            return JSON.parse(value);
        } catch {
            return null;
        }
    };

    const load = () => {
        ready ??= import('./gis/leaflet.js').then(({ default: L }) => {
            const tiles = parse(element.dataset.tiles) ?? {};
            const home = parse(element.dataset.home);
            const odp = parse(element.dataset.odp);
            const pin = (kind) => L.divIcon({ className: '', html: `<span class="isp-map-pin isp-map-pin--${kind}"></span>`, iconSize: [16, 16], iconAnchor: [8, 8] });

            element.innerHTML = '';
            const map = L.map(element, { scrollWheelZoom: false, zoomControl: true });
            L.tileLayer(tiles.url, { attribution: tiles.attribution, maxZoom: tiles.max_zoom ?? 19 }).addTo(map);
            map.attributionControl.setPrefix(false);

            const points = [[home.lat, home.lng]];
            L.marker(points[0], { icon: pin('home'), title: 'Rumah pelanggan' }).addTo(map);

            if (odp) {
                points.push([odp.lat, odp.lng]);
                L.marker(points[1], { icon: pin('odp'), title: odp.code }).addTo(map);
                L.polyline(points, { color: '#6A7686', weight: 2, dashArray: '5 4' }).addTo(map);
            }

            map.fitBounds(points, { padding: [32, 32], maxZoom: 18 });

            return { map, L, pin, points };
        });

        return ready;
    };

    const visible = () => element.offsetParent !== null;

    if (visible()) {
        load();
    }

    window.addEventListener('isp:tab', () => {
        if (visible()) {
            load().then(({ map }) => map.invalidateSize());
        }
    });

    return {
        showMe(lat, lng) {
            load().then(({ map, L, pin, points }) => {
                L.marker([lat, lng], { icon: pin('me'), title: 'Posisi Anda' }).addTo(map);
                map.fitBounds([...points, [lat, lng]], { padding: [32, 32], maxZoom: 18 });
            });
        },
    };
})();

/* Distance from the phone: permission is asked on this press only, the position is not stored. */
document.querySelectorAll('[data-isp-distance]').forEach((box) => {
    const button = box.querySelector('button');
    const result = box.querySelector('[role="status"]');

    const show = (text, error = false) => {
        result.textContent = text;
        result.classList.toggle('isp-error', error);
    };

    button.addEventListener('click', () => {
        if (!('geolocation' in navigator)) {
            show('Ponsel ini tidak bisa membaca lokasi.', true);

            return;
        }

        setBusy(button, true);
        show('');

        navigator.geolocation.getCurrentPosition(async ({ coords }) => {
            try {
                const response = await fetch(box.dataset.url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ latitude: coords.latitude, longitude: coords.longitude }),
                });
                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    show(data.message ?? 'Jarak belum bisa dihitung. Coba lagi.', true);
                } else {
                    show(data.text);
                    fieldMap?.showMe(coords.latitude, coords.longitude);
                }
            } catch {
                show('Koneksi terputus. Coba lagi setelah sinyal membaik.', true);
            } finally {
                setBusy(button, false);
            }
        }, (error) => {
            setBusy(button, false);
            show({
                1: 'Izin lokasi ditolak. Aktifkan izin lokasi untuk situs ini di pengaturan browser, lalu coba lagi.',
                2: 'Lokasi tidak terbaca. Pastikan GPS menyala.',
                3: 'Membaca lokasi terlalu lama. Coba lagi di tempat terbuka.',
            }[error.code] ?? 'Lokasi tidak terbaca.', true);
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 });
    });
});

/* Field form. */
const MAX_EDGE = 1600;
const QUALITY = 0.8;

const compress = async (file) => {
    if (!file.type.startsWith('image/')) {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, MAX_EDGE / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close?.();

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', QUALITY));

        if (!blob || blob.size >= file.size) {
            return file;
        }

        return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
    } catch {
        return file;
    }
};

const sizeText = (bytes) => (bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1).replace('.', ',')} MB` : `${Math.round(bytes / 1024)} KB`);

document.querySelectorAll('[data-isp-report]').forEach((form) => {
    const note = form.querySelector('#note');
    const count = form.querySelector('[data-isp-count]');
    const input = form.querySelector('#photos');
    const grid = form.querySelector('[data-isp-photos]');
    const addLabel = grid.querySelector('.isp-photo-add');
    const alertBox = document.querySelector('[data-isp-report-error]');
    const submit = document.querySelector('[form="form-tindakan"][type="submit"]');
    const maxPhotos = Number(form.dataset.maxPhotos);
    const photos = [];

    const updateCount = () => {
        count.textContent = `${note.value.trim().length} karakter`;
    };
    note.addEventListener('input', updateCount);
    updateCount();

    const showAlert = (text) => {
        alertBox.querySelector('[data-isp-alert-text]').textContent = text;
        alertBox.hidden = false;
        alertBox.focus();
    };

    const fieldError = (name, text) => {
        const field = name === 'field_status' ? form.querySelector('.isp-status-options') : (name.startsWith('photos') ? grid : form.querySelector(`[name="${name}"]`));
        const holder = field?.closest('.isp-field-group');

        if (!holder) {
            return;
        }

        const p = document.createElement('p');
        p.className = 'isp-error';
        p.dataset.clientError = '1';
        p.textContent = text;
        holder.append(p);

        if (name === 'note') {
            note.classList.add('is-invalid');
            note.setAttribute('aria-invalid', 'true');
        }
    };

    const clearErrors = () => {
        form.querySelectorAll('.isp-error').forEach((p) => p.remove());
        note.classList.remove('is-invalid');
        note.removeAttribute('aria-invalid');
        alertBox.hidden = true;
    };

    const renderPhotos = () => {
        grid.querySelectorAll('.isp-photo').forEach((figure) => {
            URL.revokeObjectURL(figure.querySelector('img').src);
            figure.remove();
        });

        photos.forEach((file, index) => {
            const figure = document.createElement('figure');
            figure.className = 'isp-photo';
            figure.innerHTML = `<img alt="Foto bukti ${index + 1}"><figcaption>${sizeText(file.size)}</figcaption>`
                + `<button class="isp-photo__remove" type="button" aria-label="Hapus foto ${index + 1}"><svg viewBox="0 -960 960 960" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="m256-200-56-56 224-224-224-224 56-56 224 224 224-224 56 56-224 224 224 224-56 56-224-224-224 224Z"/></svg></button>`;
            figure.querySelector('img').src = URL.createObjectURL(file);
            figure.querySelector('button').addEventListener('click', () => {
                photos.splice(index, 1);
                renderPhotos();
                input.focus();
            });
            grid.insertBefore(figure, addLabel);
        });

        addLabel.hidden = photos.length >= maxPhotos;
    };

    input.addEventListener('change', async () => {
        const picked = [...input.files];
        input.value = '';
        const room = maxPhotos - photos.length;

        if (picked.length > room) {
            showAlert(`Paling banyak ${maxPhotos} foto. ${picked.length - room} foto tidak ditambahkan.`);
        }

        setBusy(submit, true);
        submit.dataset.busyLabel = 'Memperkecil foto…';

        for (const file of picked.slice(0, Math.max(room, 0))) {
            photos.push(await compress(file));
        }

        submit.dataset.busyLabel = 'Menyimpan…';
        setBusy(submit, false);
        renderPhotos();
    });

    let sending = false;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (sending) {
            return;
        }

        clearErrors();

        const errors = [];

        if (!form.querySelector('[name="field_status"]:checked')) {
            errors.push(['field_status', 'Pilih status lapangan.']);
        }

        if (note.value.trim().length < 15) {
            errors.push(['note', 'Laporan minimal 15 karakter.']);
        }

        if (errors.length) {
            errors.forEach(([name, text]) => fieldError(name, text));
            showAlert('Belum tersimpan. Periksa isian yang ditandai.');

            return;
        }

        const data = new FormData(form);
        data.delete('photos[]');
        photos.forEach((file) => data.append('photos[]', file, file.name));

        sending = true;
        setBusy(submit, true);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                body: data,
            });
            const body = await response.json().catch(() => ({}));

            if (response.ok) {
                window.location.assign(body.redirect);

                return;
            }

            if (response.status === 422 && body.errors) {
                Object.entries(body.errors).forEach(([name, messages]) => fieldError(name, messages[0]));
                showAlert('Belum tersimpan. Periksa isian yang ditandai.');
            } else if (response.status === 419) {
                showAlert('Sesi berakhir. Salin laporan Anda, muat ulang halaman, lalu kirim lagi.');
            } else if (response.status === 413) {
                showAlert('Foto terlalu besar untuk dikirim. Hapus satu foto lalu coba lagi.');
            } else {
                showAlert(body.message ? `Belum tersimpan: ${body.message}` : 'Belum tersimpan karena galat server. Coba lagi sebentar lagi.');
            }
        } catch {
            showAlert('Koneksi terputus, laporan belum terkirim. Isian Anda masih di sini; tekan Simpan lagi. Laporan tidak akan tercatat dua kali.');
        }

        sending = false;
        setBusy(submit, false);
    });
});
