/* Asetra: Google Maps coordinate capture; no external dependency if no browser API key. */
(() => {
  'use strict';
  const decimal = (input) => {
    const value = String(input || '').trim().replace(',', '.');
    if (!/^-?\d{1,3}(?:\.\d{1,12})?$/.test(value)) return null;
    const n = Number(value);
    return Number.isFinite(n) ? n : null;
  };
  const validPair = (lat, lng) => lat !== null && lng !== null && Math.abs(lat) <= 90 && Math.abs(lng) <= 180;
  function parseGoogleCoordinates(value) {
    const raw = value.trim();
    const pair = /^\s*(-?\d+(?:[.,]\d+)?)\s*[,;\s]\s*(-?\d+(?:[.,]\d+)?)\s*$/.exec(raw);
    if (pair) {
      const lat = decimal(pair[1]), lng = decimal(pair[2]);
      return validPair(lat, lng) ? [lat, lng] : null;
    }
    let url;
    try { url = new URL(raw); } catch (_) { return null; }
    const hostname = url.hostname.toLowerCase();
    if (hostname !== 'google.com' && hostname !== 'www.google.com' && hostname !== 'maps.google.com' && hostname !== 'maps.app.goo.gl' && hostname !== 'goo.gl') return null;
    // Prefer the actual place coordinate; @lat,lng can merely be the viewport center.
    const decoded = decodeURIComponent(url.pathname + url.search + url.hash);
    let match = /!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/.exec(decoded);
    if (!match) {
      for (const name of ['query', 'q', 'll', 'center', 'destination']) {
        const query = url.searchParams.get(name) || '';
        match = /^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/.exec(query);
        if (match) break;
      }
    }
    if (!match) match = /\/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/.exec(decoded);
    if (!match) return null;
    const lat = decimal(match[1]), lng = decimal(match[2]);
    return validPair(lat, lng) ? [lat, lng] : null;
  }
  const widgets = [];
  for (const root of document.querySelectorAll('[data-coordinate-picker]')) {
    const lat = root.querySelector('[name="latitude"]');
    const lng = root.querySelector('[name="longitude"]');
    const entry = root.querySelector('[data-google-url]');
    const feedback = root.querySelector('[data-google-feedback]');
    const open = root.querySelector('[data-google-open]');
    if (!lat || !lng || !entry || !feedback || !open) continue;
    const form = root.closest('form');
    const modes = form.querySelectorAll('[name="coordinate_source"]');
    const opd = form.querySelector('select[name="opd_id"]');
    const coords = new Map([...root.querySelectorAll('[data-opd-id]')].map(node => [node.dataset.opdId, [node.dataset.latitude, node.dataset.longitude]]));
    const inherited = () => modes.length && form.querySelector('[name="coordinate_source"]:checked')?.value === 'opd';
    const manualMode = () => { const control = form.querySelector('[name="coordinate_source"][value="manual"]'); if (control) control.checked = true; refresh(); };
    const set = (y, x) => {
      lat.value = y.toFixed(6); lng.value = x.toFixed(6);
      manualMode(); feedback.textContent = 'Koordinat berhasil diambil. Periksa titik sebelum menyimpan.';
      widget.render();
    };
    const refresh = () => {
      if (inherited()) {
        const pair = coords.get(opd?.value) || ['', ''];
        lat.value = pair[0] || ''; lng.value = pair[1] || '';
      }
      lat.readOnly = !!inherited(); lng.readOnly = !!inherited();
      widget.render();
    };
    const widget = { root, lat, lng, render() {
      const y = decimal(lat.value), x = decimal(lng.value);
      open.href = validPair(y, x) ? 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(y + ',' + x) : 'https://www.google.com/maps';
      if (widget.map && validPair(y, x)) {
        const point = { lat: y, lng: x };
        widget.map.setCenter(point);
        if (widget.marker) widget.marker.setPosition(point);
      }
    }, set };
    widgets.push(widget);
    root.querySelector('[data-google-apply]')?.addEventListener('click', () => {
      const point = parseGoogleCoordinates(entry.value);
      if (!point) {
        feedback.textContent = 'Koordinat tidak ditemukan. Gunakan URL lengkap Google Maps atau pasangan latitude, longitude; tautan pendek tidak didukung.';
        return;
      }
      set(...point);
    });
    if (opd) opd.addEventListener('change', refresh);
    for (const radio of modes) radio.addEventListener('change', refresh);
    lat.addEventListener('input', () => { if (!inherited()) widget.render(); });
    lng.addEventListener('input', () => { if (!inherited()) widget.render(); });
    refresh();
  }
  window.asetraInitGooglePicker = () => {
    for (const widget of widgets) {
      const container = widget.root.querySelector('[data-google-map]');
      if (!container || !window.google?.maps) continue;
      const y = decimal(widget.lat.value), x = decimal(widget.lng.value);
      const point = validPair(y, x) ? { lat: y, lng: x } : { lat: -6.57, lng: 107.76 };
      widget.map = new google.maps.Map(container, { center: point, zoom: 16, mapTypeControl: false });
      widget.marker = new google.maps.Marker({ map: widget.map, position: point });
      widget.map.addListener('click', event => {
        if (event.latLng) widget.set(event.latLng.lat(), event.latLng.lng());
      });
    }
  };
  // Google JS map click requires an authorized browser key. The external script is
  // loaded only when ASETRA_GOOGLE_MAPS_BROWSER_KEY is configured by administrator.
  const key = widgets.map(w => w.root.dataset.googleKey).find(Boolean);
  if (key && widgets.some(w => w.root.querySelector('[data-google-map]'))) {
    const script = document.createElement('script');
    script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(key) + '&callback=asetraInitGooglePicker&v=weekly';
    script.async = true;
    script.onerror = () => { for (const w of widgets) { const feedback = w.root.querySelector('[data-google-feedback]'); if (feedback) feedback.textContent = 'Google Maps interaktif gagal dimuat. Anda tetap dapat menempel URL koordinat.'; } };
    document.head.appendChild(script);
  }
})();
