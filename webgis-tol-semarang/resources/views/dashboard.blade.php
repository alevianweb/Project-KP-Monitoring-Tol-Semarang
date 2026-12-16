@extends('layouts.app')

@section('title', 'WebGIS Pemantauan CCTV')

@section('styles')
<style>
    .map-container {
        display: grid;
        grid-template-columns: 320px 1fr;
        gap: 1.5rem;
        height: calc(100vh - 160px);
        min-height: 550px;
    }

    @media (max-width: 900px) {
        .map-container {
            grid-template-columns: 1fr;
            height: auto;
            min-height: 0;
        }
        .camera-list-card {
            max-height: 300px;
        }
        .map-card {
            height: 440px;
        }
    }

    @media (max-width: 600px) {
        .map-hud-badge {
            display: none;
        }
    }

    /* Sidebar list of cameras */
    .camera-list-card {
        display: flex;
        flex-direction: column;
        height: 100%;
        overflow: hidden;
    }

    .camera-items {
        overflow-y: auto;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        padding-right: 0.25rem;
    }

    .camera-item {
        background: var(--item-bg);
        border: 1px solid var(--item-border);
        border-radius: 12px;
        padding: 1rem;
        cursor: pointer;
        transition: all 0.25s ease;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }

    .camera-item:hover {
        background: var(--item-hover-bg);
        border-color: rgba(59, 130, 246, 0.2);
        transform: translateY(-2px);
    }

    .camera-item.active {
        background: var(--item-active-bg);
        border-color: var(--accent);
    }

    .camera-item-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .camera-name {
        font-weight: 600;
        font-size: 1rem;
        color: var(--text-primary);
    }

    .status-badge {
        font-size: 0.7rem;
        font-weight: 700;
        padding: 0.15rem 0.5rem;
        border-radius: 9999px;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }

    .status-lancar {
        background: rgba(16, 185, 129, 0.15);
        color: var(--accent-green, #10b981);
        border: 1px solid rgba(16, 185, 129, 0.2);
    }
    .status-padat {
        background: rgba(245, 158, 11, 0.15);
        color: var(--accent-yellow, #f59e0b);
        border: 1px solid rgba(245, 158, 11, 0.2);
    }
    .status-macet {
        background: rgba(239, 68, 68, 0.15);
        color: var(--accent-red, #ef4444);
        border: 1px solid rgba(239, 68, 68, 0.2);
    }
    .status-offline {
        background: rgba(156, 163, 175, 0.15);
        color: var(--text-secondary, #9ca3af);
        border: 1px solid rgba(156, 163, 175, 0.2);
    }

    .camera-loc {
        font-size: 0.8rem;
        color: var(--text-secondary);
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }

    /* Map view wrapper */
    .map-card {
        padding: 0;
        overflow: hidden;
        position: relative;
        height: 100%;
    }

    #map {
        width: 100%;
        height: 100%;
        z-index: 10;
        background: var(--map-bg);
    }

    /* Live Popup Styling */
    .popup-content {
        width: 280px;
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        font-family: var(--font-family);
    }

    .popup-title {
        font-weight: 700;
        font-size: 1.05rem;
        color: var(--popup-text);
        margin-bottom: 2px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .popup-video-container {
        width: 100%;
        position: relative;
        background: #000;
        border-radius: 8px;
        overflow: hidden;
        aspect-ratio: 16/9;
        border: 1px solid var(--popup-border);
    }

    .popup-video {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .popup-actions {
        display: flex;
        justify-content: space-between;
        margin-top: 4px;
        gap: 0.5rem;
    }

    .btn {
        flex: 1;
        padding: 0.4rem;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 600;
        text-align: center;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 0.35rem;
        border: none;
    }

    .btn-primary {
        background: #3b82f6;
        color: #ffffff !important;
    }

    .btn-primary:hover {
        background: #2563eb;
        color: #ffffff !important;
    }

    .btn-secondary {
        background: var(--item-bg);
        color: var(--text-primary);
        border: 1px solid var(--card-border);
    }

    .btn-secondary:hover {
        background: var(--item-hover-bg);
        border-color: var(--accent);
        color: var(--text-primary);
    }

    /* Modern Map Controls, Collapsible Legend & Labels */
    .map-top-controls {
        position: absolute;
        top: 14px;
        right: 14px;
        z-index: 800;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .map-hud-badge {
        position: absolute;
        top: 14px;
        left: 14px;
        z-index: 800;
        background: var(--popup-bg);
        color: var(--popup-text);
        border: 1px solid var(--card-border);
        border-radius: 9999px;
        padding: 0.42rem 0.9rem;
        font-size: 0.78rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
        backdrop-filter: blur(12px);
        pointer-events: none;
    }

    .map-layer-switch {
        display: inline-flex;
        background: var(--popup-bg);
        border: 1px solid var(--card-border);
        border-radius: 11px;
        padding: 3px;
        gap: 3px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
        backdrop-filter: blur(12px);
    }

    .map-layer-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        border: none;
        background: transparent;
        color: var(--text-secondary);
        font-family: var(--font-family);
        font-size: 0.76rem;
        font-weight: 600;
        padding: 0.36rem 0.72rem;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .map-layer-btn:hover {
        color: var(--text-primary);
    }

    .map-layer-btn.active {
        background: var(--accent);
        color: #ffffff;
        box-shadow: 0 2px 8px var(--accent-glow);
    }

    .map-recenter-btn {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        border: 1px solid var(--card-border);
        background: var(--popup-bg);
        color: var(--text-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 0.85rem;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
        backdrop-filter: blur(12px);
        transition: all 0.2s ease;
    }

    .map-recenter-btn:hover {
        border-color: var(--accent);
        color: var(--accent);
    }

    /* Collapsible Map Legend */
    .map-legend-wrapper {
        background: transparent;
        font-family: var(--font-family);
    }

    .map-legend-panel {
        display: none;
        background: var(--popup-bg);
        color: var(--popup-text);
        border: 1px solid var(--card-border);
        border-radius: 12px;
        padding: 0.7rem 0.9rem;
        margin-bottom: 0.45rem;
        box-shadow: 0 10px 28px rgba(0, 0, 0, 0.24);
        font-size: 0.75rem;
        line-height: 1.5;
        min-width: 185px;
        backdrop-filter: blur(12px);
    }

    .map-legend-wrapper.is-open .map-legend-panel {
        display: block;
    }

    .map-legend-toggle {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: var(--popup-bg);
        color: var(--popup-text);
        border: 1px solid var(--card-border);
        border-radius: 10px;
        padding: 0.42rem 0.78rem;
        font-family: var(--font-family);
        font-size: 0.76rem;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.22);
        backdrop-filter: blur(12px);
        transition: border-color 0.2s ease, transform 0.15s ease;
    }

    .map-legend-toggle:hover {
        border-color: var(--accent);
        transform: translateY(-1px);
    }

    .map-legend-toggle i.legend-chevron {
        transition: transform 0.2s ease;
        font-size: 0.65rem;
        color: var(--text-secondary);
    }

    .map-legend-wrapper.is-open .map-legend-toggle i.legend-chevron {
        transform: rotate(180deg);
    }

    .map-legend-title {
        font-weight: 700;
        font-size: 0.78rem;
        margin-bottom: 0.4rem;
        padding-bottom: 0.3rem;
        border-bottom: 1px solid var(--card-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.4rem;
    }

    .legend-row {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-top: 0.3rem;
        color: var(--text-secondary);
    }

    .legend-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    .legend-line-sample {
        width: 14px;
        height: 3px;
        border-radius: 2px;
        background: #3b82f6;
        display: inline-block;
        flex-shrink: 0;
    }

    .legend-marker-dot {
        width: 14px;
        height: 14px;
        border-radius: 50%;
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        border: 1.5px solid #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 7px;
        flex-shrink: 0;
    }

    /* Modern Zoom Controls & Marker Labels */
    .leaflet-control-zoom {
        border: 1px solid var(--card-border) !important;
        border-radius: 12px !important;
        overflow: hidden;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.22) !important;
    }

    .leaflet-control-zoom a {
        background: var(--popup-bg) !important;
        color: var(--popup-text) !important;
        border-bottom: 1px solid var(--card-border) !important;
        width: 34px !important;
        height: 34px !important;
        line-height: 34px !important;
        font-weight: 600 !important;
    }

    .leaflet-control-zoom a:last-child {
        border-bottom: none !important;
    }

    .leaflet-control-zoom a:hover {
        background: var(--item-hover-bg) !important;
        color: var(--accent) !important;
    }

    .gt-map-label {
        background: var(--popup-bg) !important;
        color: var(--popup-text) !important;
        border: 1px solid var(--card-border) !important;
        border-radius: 9999px !important;
        padding: 2px 8px !important;
        font-family: var(--font-family) !important;
        font-size: 0.7rem !important;
        font-weight: 600 !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18) !important;
        white-space: nowrap;
        pointer-events: none;
    }

    .gt-map-label::before {
        display: none !important;
    }

    @keyframes marker-halo {
        0% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.45), 0 4px 15px rgba(59, 130, 246, 0.4); }
        70% { box-shadow: 0 0 0 10px rgba(59, 130, 246, 0), 0 4px 15px rgba(59, 130, 246, 0.4); }
        100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0), 0 4px 15px rgba(59, 130, 246, 0.4); }
    }

    /* Custom scrollbar for camera list */
    .camera-items::-webkit-scrollbar {
        width: 6px;
    }
    .camera-items::-webkit-scrollbar-track {
        background: transparent;
    }
    .camera-items::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.1);
        border-radius: 9999px;
    }
    .camera-items::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.2);
    }

    /* Dynamic pulsing dots */
    .pulse-dot-green {
        width: 6px; height: 6px; border-radius: 50%; display: inline-block;
        background-color: var(--accent-green, #10b981);
        animation: pulse-green 1.6s infinite;
    }
    .pulse-dot-yellow {
        width: 6px; height: 6px; border-radius: 50%; display: inline-block;
        background-color: var(--accent-yellow, #f59e0b);
        animation: pulse-yellow 1.2s infinite;
    }
    .pulse-dot-red {
        width: 6px; height: 6px; border-radius: 50%; display: inline-block;
        background-color: var(--accent-red, #ef4444);
        animation: pulse-red 0.8s infinite;
    }
    .pulse-dot-offline {
        width: 6px; height: 6px; border-radius: 50%; display: inline-block;
        background-color: var(--text-secondary, #9ca3af);
    }

    @keyframes pulse-green {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
    @keyframes pulse-yellow {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(245, 158, 11, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
    }
    @keyframes pulse-red {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.8); }
        70% { transform: scale(1); box-shadow: 0 0 0 12px rgba(239, 68, 68, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }

    /* Zoom Button & Modal Styles */
    .zoom-btn {
        position: absolute;
        bottom: 8px;
        right: 8px;
        background: rgba(0, 0, 0, 0.6);
        color: white;
        border: none;
        border-radius: 4px;
        padding: 6px 8px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.2s;
        z-index: 10;
    }
    .zoom-btn:hover {
        background: rgba(0, 0, 0, 0.8);
    }
    .zoom-btn i {
        font-size: 14px;
    }

    .zoom-modal {
        position: fixed;
        z-index: 9999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.9);
        display: none;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .zoom-modal-title {
        color: white;
        margin-bottom: 1rem;
        font-size: 1.5rem;
    }

    .zoomed-video {
        max-width: 90%;
        max-height: 80%;
        object-fit: contain;
        border: 2px solid var(--card-border);
        border-radius: 8px;
    }

    .close-zoom {
        position: absolute;
        top: 20px;
        right: 35px;
        color: #f1f1f1;
        font-size: 40px;
        font-weight: bold;
        cursor: pointer;
        line-height: 1;
    }

    .close-zoom:hover {
        color: #bbb;
    }
</style>
@section('content')
<div class="map-container">
    
    <!-- Sidebar -->
    <div class="card camera-list-card">
        <div class="card-title">
            <i class="fa-solid fa-video"></i>
            <span>Daftar Kamera CCTV</span>
        </div>
        <div class="camera-items">
            @foreach($cameras as $camera)
                <div class="camera-item" id="cam-item-{{ $camera->id }}" onclick="focusCamera({{ $camera->id }}, {{ $camera->latitude }}, {{ $camera->longitude }})">
                    <div class="camera-item-header">
                        <span class="camera-name">{{ $camera->name }}</span>
                        <span class="status-badge status-offline" id="cam-status-{{ $camera->id }}">
                            <span class="pulse-dot-offline"></span> Offline
                        </span>
                    </div>
                    <span class="camera-loc">
                        <i class="fa-solid fa-location-dot"></i>
                        {{ $camera->location }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Map View -->
    <div class="card map-card">
        <div class="map-hud-badge">
            <span class="pulse-dot-green"></span>
            <span>Pemantauan Tol Semarang ({{ count($cameras) }} Titik)</span>
        </div>

        <div class="map-top-controls">
            <div class="map-layer-switch" role="group" aria-label="Pilih Layer Peta">
                <button type="button" class="map-layer-btn active" id="btn-layer-street" onclick="switchBaseLayer('street')">
                    <i class="fa-solid fa-map"></i> Street
                </button>
                <button type="button" class="map-layer-btn" id="btn-layer-satellite" onclick="switchBaseLayer('satellite')">
                    <i class="fa-solid fa-satellite"></i> Satelit
                </button>
            </div>
            <button type="button" class="map-recenter-btn" onclick="recenterMap()" data-tooltip="Pusatkan Peta" data-tooltip-pos="bottom" aria-label="Pusatkan Peta Semarang">
                <i class="fa-solid fa-crosshairs"></i>
            </button>
        </div>

        <div id="map"></div>
    </div>

</div>

<!-- Zoom Modal -->
<div id="zoomModal" class="zoom-modal">
    <span class="close-zoom" onclick="closeZoomModal()">&times;</span>
    <h3 id="zoomModalTitle" class="zoom-modal-title"></h3>
    <img id="zoomedVideo" class="zoomed-video" src="" alt="Zoomed Video">
</div>
@endsection

@section('scripts')
<script>
    // Initialize Leaflet Map centered on Semarang
    const DEFAULT_CENTER = [-7.02, 110.42];
    const DEFAULT_ZOOM = 12;

    const map = L.map('map', {
        zoomControl: false
    }).setView(DEFAULT_CENTER, DEFAULT_ZOOM);

    // Basemap: OpenStreetMap standar (Street) & Esri World Imagery (Satelit)
    const initialTheme = localStorage.getItem('theme') === 'light' ? 'light' : 'dark';
    let currentBaseLayer = 'street';

    const streetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19
    });

    const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles &copy; Esri',
        maxZoom: 19
    });

    streetLayer.addTo(map);

    function applyMapTheme(isLight) {
        const tilePane = document.querySelector('.leaflet-tile-pane');
        if (tilePane) {
            if (isLight || currentBaseLayer === 'satellite') {
                tilePane.style.filter = 'none';
            } else {
                tilePane.style.filter = 'brightness(0.6) invert(1) contrast(3) hue-rotate(200deg) saturate(0.3) brightness(0.7)';
            }
        }
    }

    function switchBaseLayer(layerName) {
        currentBaseLayer = layerName;
        const btnStreet = document.getElementById('btn-layer-street');
        const btnSat = document.getElementById('btn-layer-satellite');

        if (layerName === 'satellite') {
            if (map.hasLayer(streetLayer)) map.removeLayer(streetLayer);
            if (!map.hasLayer(satelliteLayer)) satelliteLayer.addTo(map);
            btnStreet.classList.remove('active');
            btnSat.classList.add('active');
        } else {
            if (map.hasLayer(satelliteLayer)) map.removeLayer(satelliteLayer);
            if (!map.hasLayer(streetLayer)) streetLayer.addTo(map);
            btnStreet.classList.add('active');
            btnSat.classList.remove('active');
        }

        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        applyMapTheme(isLight);
    }

    function recenterMap() {
        map.flyTo(DEFAULT_CENTER, DEFAULT_ZOOM, { duration: 0.9 });
        map.closePopup();
    }

    // Apply initial theme
    setTimeout(() => applyMapTheme(initialTheme === 'light'), 100);

    // Listen to theme changes
    window.addEventListener('themeChanged', () => {
        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        applyMapTheme(isLight);
    });

    // Add zoom control at bottom right
    L.control.zoom({
        position: 'bottomright'
    }).addTo(map);

    // Add Collapsible Map Legend at bottom left (collapsed by default so map stays clean)
    const mapLegend = L.control({ position: 'bottomleft' });
    mapLegend.onAdd = function () {
        const wrapper = L.DomUtil.create('div', 'map-legend-wrapper');
        L.DomEvent.disableClickPropagation(wrapper);
        L.DomEvent.disableScrollPropagation(wrapper);

        wrapper.innerHTML = `
            <div class="map-legend-panel">
                <div class="map-legend-title">
                    <span><i class="fa-solid fa-layer-group" style="color: var(--accent);"></i> Legenda Peta</span>
                </div>
                <div class="legend-row">
                    <span class="legend-marker-dot"><i class="fa-solid fa-video"></i></span>
                    <span>Titik CCTV Gerbang Tol</span>
                </div>
                <div class="legend-row">
                    <span class="legend-dot" style="background: var(--accent-green);"></span>
                    <span>Lancar (&le; 12 kend.)</span>
                </div>
                <div class="legend-row">
                    <span class="legend-dot" style="background: var(--accent-yellow);"></span>
                    <span>Padat (13 – 25 kend.)</span>
                </div>
                <div class="legend-row">
                    <span class="legend-dot" style="background: var(--accent-red);"></span>
                    <span>Macet (&gt; 25 kend.)</span>
                </div>
                <div class="legend-row">
                    <span class="legend-dot" style="background: var(--text-secondary);"></span>
                    <span>Kamera Offline</span>
                </div>
            </div>
            <button type="button" class="map-legend-toggle" aria-label="Buka/Tutup Legenda Peta">
                <i class="fa-solid fa-layer-group" style="color: var(--accent);"></i>
                <span>Legenda</span>
                <i class="fa-solid fa-chevron-up legend-chevron"></i>
            </button>
        `;

        const toggleBtn = wrapper.querySelector('.map-legend-toggle');
        toggleBtn.addEventListener('click', function () {
            wrapper.classList.toggle('is-open');
        });

        return wrapper;
    };
    mapLegend.addTo(map);

    // Store markers for focusing
    const markers = {};

    // Camera icons (Blue circular marker with subtle pulse halo)
    const cctvIcon = L.divIcon({
        className: 'custom-div-icon',
        html: `
            <div style="
                background: linear-gradient(135deg, #3b82f6, #1d4ed8);
                color: white;
                width: 36px;
                height: 36px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                border: 2px solid white;
                animation: marker-halo 2.4s infinite;
                cursor: pointer;
            ">
                <i class="fa-solid fa-video" style="font-size: 13px;"></i>
            </div>
        `,
        iconSize: [36, 36],
        iconAnchor: [18, 18],
        popupAnchor: [0, -18]
    });

    // Populate cameras
    const camerasData = @json($cameras);
    
    camerasData.forEach(cam => {
        const marker = L.marker([cam.latitude, cam.longitude], { icon: cctvIcon }).addTo(map);
        marker.bindTooltip(`Gerbang Tol ${cam.name}`, {
            permanent: false,
            direction: 'top',
            offset: [0, -18],
            className: 'gt-map-label'
        });
        
        // Popup template with live MJPEG streaming pointing to FastAPI (running on port 8000)
        const popupContent = `
            <div class="popup-content">
                <div class="popup-title">
                    <span>${cam.name}</span>
                    <span class="status-badge status-offline" id="popup-status-${cam.id}"><span class="pulse-dot-offline"></span> Offline</span>
                </div>
                <div class="popup-loc" style="font-size: 0.75rem; color: #9ca3af; margin-bottom: 4px;">
                    <i class="fa-solid fa-location-dot"></i> ${cam.location}
                </div>
                <div class="popup-video-container">
                    <!-- Point to the FastAPI backend stream -->
                    <img class="popup-video" src="http://localhost:8001/stream/${cam.id}" alt="CCTV Stream ${cam.name}" 
                         onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?q=80&w=600&auto=format&fit=crop'; console.log('FastAPI stream offline. Showing fallback image.');">
                    <button class="zoom-btn" onclick="openZoomModal('http://localhost:8001/stream/${cam.id}', '${cam.name}')" data-tooltip="Perbesar Kamera" aria-label="Perbesar Kamera">
                        <i class="fa-solid fa-expand"></i>
                    </button>
                </div>
                <div class="popup-actions">
                    <a href="/analytics?camera_id=${cam.id}" class="btn btn-primary">
                        <i class="fa-solid fa-chart-bar"></i> Analisis Tren
                    </a>
                    <button class="btn btn-secondary" onclick="map.closePopup();">
                        Tutup
                    </button>
                </div>
            </div>
        `;
        
        marker.bindPopup(popupContent);
        markers[cam.id] = marker;

        // Custom action when opening/closing popup to handle list active states
        marker.on('popupopen', function() {
            document.querySelectorAll('.camera-item').forEach(item => item.classList.remove('active'));
            const listItem = document.getElementById(`cam-item-${cam.id}`);
            if (listItem) {
                listItem.classList.add('active');
                listItem.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    });

    // Function to pan and focus a camera from sidebar click
    function focusCamera(id, lat, lng) {
        document.querySelectorAll('.camera-item').forEach(item => item.classList.remove('active'));
        document.getElementById(`cam-item-${id}`).classList.add('active');
        
        map.flyTo([lat, lng], 14, {
            duration: 1.2
        });
        
        setTimeout(() => {
            markers[id].openPopup();
        }, 1200);
    }

    // Zoom modal functions
    function openZoomModal(src, name) {
        document.getElementById('zoomModal').style.display = 'flex';
        document.getElementById('zoomedVideo').src = src;
        document.getElementById('zoomModalTitle').innerText = name;
    }

    function closeZoomModal() {
        document.getElementById('zoomModal').style.display = 'none';
        document.getElementById('zoomedVideo').src = '';
    }

    // Function to check camera status
    function checkCameraStatus() {
        fetch('http://localhost:8001/status')
            .then(response => response.json())
            .then(data => {
                camerasData.forEach(cam => {
                    const status = data[cam.id] || 'offline';
                    updateCameraUI(cam.id, status);
                });
            })
            .catch(error => {
                // If API is down, all offline
                camerasData.forEach(cam => {
                    updateCameraUI(cam.id, 'offline');
                });
            });
    }

    function updateCameraUI(camId, statusData) {
        let badgeClass = 'status-offline';
        let badgeHtml = '<span class="pulse-dot-offline"></span> Offline';
        
        let statusString = (typeof statusData === 'object') ? statusData.status : statusData;
        let vehiclesCount = (typeof statusData === 'object') ? statusData.vehicles : 0;

        if (statusString === 'online') {
            if (vehiclesCount <= 12) {
                badgeClass = 'status-lancar';
                badgeHtml = '<span class="pulse-dot-green"></span> Lancar';
            } else if (vehiclesCount <= 25) {
                badgeClass = 'status-padat';
                badgeHtml = '<span class="pulse-dot-yellow"></span> Padat';
            } else {
                badgeClass = 'status-macet';
                badgeHtml = '<span class="pulse-dot-red"></span> Macet';
            }
        }
        
        const badge = document.getElementById(`cam-status-${camId}`);
        if (badge) {
            badge.className = `status-badge ${badgeClass}`;
            badge.innerHTML = badgeHtml;
        }
        
        const popupBadge = document.getElementById(`popup-status-${camId}`);
        if (popupBadge) {
            popupBadge.className = `status-badge ${badgeClass}`;
            popupBadge.innerHTML = badgeHtml;
        }
    }

    // Check status periodically
    setInterval(checkCameraStatus, 5000);
    setTimeout(checkCameraStatus, 1000); // initial check
</script>
@endsection
