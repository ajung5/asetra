/* Asetra 1.12.1: OSM/Leaflet picker. Google Maps URL parser only; no Google API key. */
(() => {
  'use strict';
  const INITIAL_CENTER = [-6.5718, 107.7644]; // Tampilan awal Subang; BUKAN koordinat yang disimpan.

  const decimal = (value) => {
    const text = String(value ?? '').trim().replace(',', '.').replace('−', '-');
    if (!/^-?\d{1,3}(?:\.\d{1,12})?$/.test(text)) return null;
    const number = Number(text);
    return Number.isFinite(number) ? number : null;
  };
  const validPair = (lat, lng) => lat !== null && lng !== null && Math.abs(lat) <= 90 && Math.abs(lng) <= 180;
  const format = (number) => number.toFixed(6);

  function parseGoogleCoordinates(value) {
    const raw = String(value ?? '').trim().replace(/−/g, '-');
    const pair = /^\s*(-?\d+(?:[.,]\d+)?)\s*[,;\s]\s*(-?\d+(?:[.,]\d+)?)\s*$/.exec(raw);
    if (pair) {
      const lat = decimal(pair[1]), lng = decimal(pair[2]);
      return validPair(lat, lng) ? [lat, lng] : null;
    }
    let url;
    try { url = new URL(raw); } catch (_) { return null; }
    const host = url.hostname.toLowerCase();
    if (!['google.com', 'www.google.com', 'maps.google.com', 'maps.app.goo.gl', 'goo.gl'].includes(host)) return null;
    let decoded;
    try { decoded = decodeURIComponent(url.pathname + url.search + url.hash); }
    catch (_) { return null; }
    // Pilih koordinat lokasi (!3d.. !4d..) lebih dahulu; @.. dapat hanya pusat tampilan.
    let match = /!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/.exec(decoded);
    if (!match) {
      for (const name of ['query', 'q', 'll', 'center', 'destination']) {
        match = /^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/.exec(url.searchParams.get(name) || '');
        if (match) break;
      }
    }
    if (!match) match = /\/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/.exec(decoded);
    if (!match) return null;
    const lat = decimal(match[1]), lng = decimal(match[2]);
    return validPair(lat, lng) ? [lat, lng] : null;
  }

  function initialize(root) {
    const form = root.closest('form');
    const lat = root.querySelector('[name="latitude"]');
    const lng = root.querySelector('[name="longitude"]');
    const entry = root.querySelector('[data-google-url]');
    const googleFeedback = root.querySelector('[data-google-feedback]');
    const osmFeedback = root.querySelector('[data-osm-feedback]');
    const openGoogle = root.querySelector('[data-google-open]');
    const mapNode = root.querySelector('[data-osm-map]');
    if (!form || !lat || !lng || !entry || !googleFeedback || !osmFeedback || !openGoogle || !mapNode) return;

    const modes = form.querySelectorAll('[name="coordinate_source"]');
    const selectOpd = form.querySelector('select[name="opd_id"]');
    const opdCoordinates = new Map([...root.querySelectorAll('[data-opd-id]')].map((node) => [
      node.dataset.opdId, [node.dataset.latitude, node.dataset.longitude]
    ]));
    const inherited = () => modes.length > 0 &&
      form.querySelector('[name="coordinate_source"]:checked')?.value === 'opd';
    const chooseManual = () => {
      const radio = form.querySelector('[name="coordinate_source"][value="manual"]');
      if (radio) radio.checked = true;
    };
    let map = null;
    let marker = null;

    function render(recenter = true) {
      const y = decimal(lat.value), x = decimal(lng.value);
      const valid = validPair(y, x);
      openGoogle.href = valid
        ? 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(y + ',' + x)
        : 'https://www.google.com/maps';
      if (!map) return;
      if (!valid) {
        if (marker) { map.removeLayer(marker); marker = null; }
        return;
      }
      if (!marker) {
        marker = window.L.marker([y, x], { draggable: true, autoPan: true }).addTo(map);
        marker.on('dragend', () => {
          const point = marker.getLatLng();
          setPoint(point.lat, point.lng, 'Pin dipindahkan.');
        });
      } else {
        marker.setLatLng([y, x]);
      }
      if (recenter) map.setView([y, x], Math.max(map.getZoom(), 15));
    }

    function setPoint(y, x, message) {
      if (!validPair(y, x)) return;
      chooseManual(); // Pemilihan manual tidak dapat tertimpa sinkronisasi OPD.
      lat.readOnly = false;
      lng.readOnly = false;
      lat.value = format(y);
      lng.value = format(x);
      render();
      osmFeedback.textContent = message + ' Koordinat: ' + lat.value + ', ' + lng.value + '. Simpan formulir untuk menerapkan.';
    }

    function refresh() {
      if (inherited()) {
        const pair = opdCoordinates.get(selectOpd?.value) || ['', ''];
        lat.value = pair[0] || '';
        lng.value = pair[1] || '';
      }
      lat.readOnly = inherited();
      lng.readOnly = inherited();
      render();
      if (inherited()) {
        osmFeedback.textContent = 'Koordinat sedang mengikuti Unit Kerja. Klik peta atau geser pin untuk menggunakan lokasi khusus aset.';
      } else {
        osmFeedback.textContent = 'Klik peta atau geser pin untuk memilih lokasi. Hanya disimpan ketika formulir dikirim.';
      }
    }

    let appliedEntry = '';
    let resolving = false;
    async function applyEntry() {
      if (resolving) return false;
      resolving = true;
      const applyButton = root.querySelector('[data-google-apply]');
      if (applyButton) applyButton.disabled = true;
      try {
        const value = entry.value.trim();
        let coordinates = parseGoogleCoordinates(value);
        if (!coordinates) {
          let host = '';
          try { host = new URL(value).hostname.toLowerCase(); } catch (_) { /* Invalid or plain text. */ }
          if (['maps.app.goo.gl', 'goo.gl'].includes(host) && root.dataset.resolveUrl) {
            googleFeedback.textContent = 'Membaca tautan berbagi Google Maps…';
            const response = await fetch(root.dataset.resolveUrl, {
              method: 'POST',
              headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': form.querySelector('[name="_token"]')?.value || '',
              },
              body: JSON.stringify({ url: value }),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(result.message || 'Tautan berbagi tidak dapat dibaca.');
            const latitude = typeof result.latitude === 'number' ? result.latitude : null;
            const longitude = typeof result.longitude === 'number' ? result.longitude : null;
            coordinates = validPair(latitude, longitude) ? [latitude, longitude] : null;
          }
        }
        if (!coordinates) {
          googleFeedback.textContent = 'Koordinat tidak ditemukan dari tautan. Coba link berbagi Google Maps atau masukkan pasangan latitude, longitude.';
          return false;
        }
        if (entry.value.trim() !== value) {
          googleFeedback.textContent = 'Tautan berubah. Silakan ambil koordinat lagi.';
          return false;
        }
        appliedEntry = value;
        googleFeedback.textContent = 'Koordinat berhasil dibaca dari tautan.';
        setPoint(coordinates[0], coordinates[1], 'Titik dari tautan berhasil dipilih.');
        return true;
      } catch (error) {
        googleFeedback.textContent = error instanceof Error ? error.message : 'Tautan Google Maps tidak dapat dibaca.';
        return false;
      } finally {
        resolving = false;
        if (applyButton) applyButton.disabled = false;
      }
    }
    root.querySelector('[data-google-apply]')?.addEventListener('click', () => { applyEntry(); });
    entry.addEventListener('keydown', (event) => {
      if (event.key === 'Enter') {
        event.preventDefault();
        applyEntry();
      }
    });
    form.addEventListener('submit', (event) => {
      // Pasting a link and directly pressing Save must not silently save old/empty coordinates.
      if (entry.value.trim() && entry.value.trim() !== appliedEntry) {
        event.preventDefault();
        entry.focus();
        if (!resolving) {
          applyEntry().then((success) => {
            if (success) form.requestSubmit();
          });
        }
      }
    });
    root.querySelector('[data-osm-recenter]')?.addEventListener('click', () => {
      const y = decimal(lat.value), x = decimal(lng.value);
      if (!map) {
        osmFeedback.textContent = 'Peta belum tersedia. Periksa koneksi internet atau pemblokiran CDN.';
      } else if (!validPair(y, x)) {
        map.setView(INITIAL_CENTER, 12);
        osmFeedback.textContent = 'Belum ada koordinat. Pilih titik pada peta.';
      } else {
        map.setView([y, x], 17);
      }
    });
    if (selectOpd) selectOpd.addEventListener('change', refresh);
    for (const mode of modes) mode.addEventListener('change', refresh);
    lat.addEventListener('input', () => { if (!inherited()) render(); });
    lng.addEventListener('input', () => { if (!inherited()) render(); });

    if (typeof window.L === 'undefined') {
      mapNode.textContent = 'OpenStreetMap belum berhasil dimuat. Anda tetap bisa mengisi koordinat manual atau menempel tautan Google Maps.';
      osmFeedback.textContent = 'Peta interaktif tidak tersedia. Periksa koneksi internet atau kebijakan pemblokiran CDN.';
      refresh();
      return;
    }
    const currentLat = decimal(lat.value), currentLng = decimal(lng.value);
    const hasCurrent = validPair(currentLat, currentLng);
    map = window.L.map(mapNode, {
      scrollWheelZoom: false,
      zoomControl: true,
      attributionControl: true,
    }).setView(hasCurrent ? [currentLat, currentLng] : INITIAL_CENTER, hasCurrent ? 16 : 12);
    window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a>',
    }).addTo(map);
    map.on('click', (event) => {
      if (event.latlng) setPoint(event.latlng.lat, event.latlng.lng, 'Titik dipilih dari peta.');
    });
    refresh();
    // Leaflet membutuhkan ukuran kontainer final (khususnya tampilan mobile).
    window.requestAnimationFrame?.(() => map.invalidateSize());
  }

  for (const root of document.querySelectorAll('[data-coordinate-picker]')) initialize(root);
})();
