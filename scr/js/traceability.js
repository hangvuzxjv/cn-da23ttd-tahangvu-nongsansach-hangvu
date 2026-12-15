(() => {
    const mapElement = document.querySelector('[data-trace-map]');
    if (!mapElement) {
        return;
    }

    if (!window.L) {
        mapElement.textContent = 'Không thể tải bản đồ lúc này.';
        return;
    }

    const leafletStylesheet = document.createElement('link');
    leafletStylesheet.rel = 'stylesheet';
    leafletStylesheet.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
    document.head.appendChild(leafletStylesheet);

    const latitude = Number(mapElement.dataset.lat);
    const longitude = Number(mapElement.dataset.lng);
    if (!Number.isFinite(latitude) || !Number.isFinite(longitude)
        || latitude < -90 || latitude > 90 || longitude < -180 || longitude > 180) {
        mapElement.textContent = 'Chưa có dữ liệu vị trí hợp lệ để hiển thị bản đồ.';
        return;
    }

    const zoom = Number(mapElement.dataset.zoom) || 9;
    const markerIcon = window.L.icon({
        iconRetinaUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
        iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
        shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41],
    });
    const map = window.L.map(mapElement).setView([latitude, longitude], zoom);
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(map);

    const popupLabel = document.createElement('span');
    popupLabel.textContent = mapElement.dataset.locationLabel || 'Vị trí nông trại';
    window.L.marker([latitude, longitude], { icon: markerIcon }).addTo(map).bindPopup(popupLabel);
})();
