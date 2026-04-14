<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'passenger') {
    header("Location: /frontend/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Cockpit — Maga Mithuru</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link href="/frontend/assets/css/magamithuru-theme.css" rel="stylesheet">
</head>
<body>
    <!-- Top Command Header -->
    <header class="mm-header">
        <div class="mm-header-inner">
            <div class="d-flex align-items-center gap-3">
                <a class="mm-brand" href="/frontend/passenger/dashboard.php">
                    <span class="mm-emblem">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 18V7l8 7 8-7v11" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="12" cy="5" r="2.1" fill="#F59E0B"/>
                        </svg>
                    </span>
                    <span>Maga Mithuru</span>
                </a>
                <span class="mm-pill mm-pill-live d-none d-md-inline-flex">
                    <span class="mm-dot-live"></span> Sri Lanka Network · Live
                </span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="d-none d-sm-flex align-items-center gap-2 text-white">
                    <span class="mm-avatar">P</span>
                    <div class="lh-1">
                        <div class="fw-bold" style="font-size:.82rem;">Passenger</div>
                        <small style="color:#94A3B8; font-size:.68rem;">Verified Rider</small>
                    </div>
                </div>
                <a href="/backend/auth/logout.php" class="btn btn-mm-onyx-outline"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
            </div>
        </div>
    </header>

    <div class="mm-cockpit">
        <!-- Left Control Dock (440px) -->
        <aside class="mm-dock">
            <!-- Booking card -->
            <section class="mm-card">
                <div class="mm-card-head">
                    <div class="d-flex align-items-center gap-2">
                        <span class="mm-icon-chip mm-chip-emerald"><i class="bi bi-cursor-fill"></i></span>
                        <div>
                            <h5 class="fw-bold mb-0" style="color:var(--deep-navy); letter-spacing:-.02em;">Where to?</h5>
                            <small style="color:var(--ink-muted);">Set your route and pick a ride</small>
                        </div>
                    </div>
                </div>

                <div class="mm-card-body">
                    <div id="alertMsg"></div>

                    <form id="rideForm" action="/backend/api/request_ride.php" method="POST">
                        <datalist id="citySuggestions">
                            <option value="Maharagama"></option>
                            <option value="Colombo"></option>
                            <option value="Nugegoda"></option>
                            <option value="Kandy"></option>
                            <option value="Galle"></option>
                        </datalist>

                        <div class="d-flex gap-2 align-items-stretch mb-3">
                            <div class="flex-grow-1">
                                <div class="mm-field mb-2">
                                    <i class="bi bi-circle-fill mm-field-icon" style="color: var(--emerald-core); font-size:.6rem;"></i>
                                    <input type="text" id="pickupInput" name="pickup_location" list="citySuggestions" class="form-control" placeholder="Pickup city" autocomplete="off" required>
                                </div>
                                <div class="mm-field">
                                    <i class="bi bi-square-fill mm-field-icon" style="color: var(--amber-gold); font-size:.6rem;"></i>
                                    <input type="text" id="dropInput" name="drop_location" list="citySuggestions" class="form-control" placeholder="Drop-off city" autocomplete="off" required>
                                </div>
                            </div>
                            <button type="button" id="swapRoute" class="btn btn-mm-ghost align-self-center px-2" style="height:44px;" title="Swap pickup and drop-off" aria-label="Swap route">
                                <i class="bi bi-arrow-down-up"></i>
                            </button>
                        </div>

                        <div class="d-flex flex-wrap gap-1 mb-4">
                            <span class="small me-1" style="color:var(--ink-muted); font-weight:600;">Quick pick:</span>
                            <button type="button" class="mm-qchip" data-city="Maharagama">Maharagama</button>
                            <button type="button" class="mm-qchip" data-city="Colombo">Colombo</button>
                            <button type="button" class="mm-qchip" data-city="Nugegoda">Nugegoda</button>
                            <button type="button" class="mm-qchip" data-city="Kandy">Kandy</button>
                            <button type="button" class="mm-qchip" data-city="Galle">Galle</button>
                        </div>

                        <!-- Fleet selector cards (sync with vehicle_type radios) -->
                        <label class="mm-label">Choose your ride</label>
                        <div class="mm-fleet mb-4">
                            <div class="mm-fleet-opt">
                                <input type="radio" name="vehicle_type" id="vTypeTuk" value="Tuk" required>
                                <label class="mm-fleet-card" for="vTypeTuk">
                                    <span class="mm-fleet-art">
                                        <svg width="56" height="38" viewBox="0 0 64 44" fill="none" aria-hidden="true">
                                            <path d="M10 30V18c0-6 4-10 10-10h14l8 8h8c4 0 6 3 6 6v8" stroke="#0B192C" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" fill="#FDE68A"/>
                                            <path d="M22 12h11l5 6H20z" fill="#14B8A6" fill-opacity=".35"/>
                                            <circle cx="19" cy="33" r="5.5" fill="#0B192C"/><circle cx="19" cy="33" r="2" fill="#E2E8F0"/>
                                            <circle cx="50" cy="33" r="5.5" fill="#0B192C"/><circle cx="50" cy="33" r="2" fill="#E2E8F0"/>
                                        </svg>
                                    </span>
                                    <span class="mm-fleet-name">Tuk-Tuk</span>
                                    <span class="mm-fleet-meta"><i class="bi bi-people-fill"></i> 3 pax · 3 min</span>
                                    <span class="mm-fleet-fare" id="estTuk">LKR 100+</span>
                                </label>
                            </div>
                            <div class="mm-fleet-opt">
                                <input type="radio" name="vehicle_type" id="vTypeCar" value="Car" required>
                                <label class="mm-fleet-card" for="vTypeCar">
                                    <span class="mm-fleet-art">
                                        <svg width="60" height="38" viewBox="0 0 64 44" fill="none" aria-hidden="true">
                                            <path d="M6 30v-6c0-3 2-5 5-6l6-7c2-2 4-3 7-3h12c3 0 5 1 7 3l7 7c3 1 5 3 5 6v6z" fill="#14B8A6" fill-opacity=".28" stroke="#0B192C" stroke-width="2.6" stroke-linejoin="round"/>
                                            <path d="M20 12h11v8H14zM35 12h4l6 8H35z" fill="#fff" stroke="#0B192C" stroke-width="1.8" stroke-linejoin="round"/>
                                            <circle cx="17" cy="32" r="5.5" fill="#0B192C"/><circle cx="17" cy="32" r="2" fill="#E2E8F0"/>
                                            <circle cx="48" cy="32" r="5.5" fill="#0B192C"/><circle cx="48" cy="32" r="2" fill="#E2E8F0"/>
                                        </svg>
                                    </span>
                                    <span class="mm-fleet-name">Sedan</span>
                                    <span class="mm-fleet-meta"><i class="bi bi-people-fill"></i> 4 pax · 5 min</span>
                                    <span class="mm-fleet-fare" id="estCar">LKR 200+</span>
                                </label>
                            </div>
                            <div class="mm-fleet-opt">
                                <input type="radio" name="vehicle_type" id="vTypeBike" value="Bike" required>
                                <label class="mm-fleet-card" for="vTypeBike">
                                    <span class="mm-fleet-art">
                                        <svg width="56" height="38" viewBox="0 0 64 44" fill="none" aria-hidden="true">
                                            <circle cx="14" cy="31" r="7" stroke="#0B192C" stroke-width="2.8"/>
                                            <circle cx="50" cy="31" r="7" stroke="#0B192C" stroke-width="2.8"/>
                                            <path d="M14 31l10-12h14l12 12M30 19l-4-7h-5M38 19l3-6h6" stroke="#0B192C" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M24 19h14l-2 6H26z" fill="#F59E0B"/>
                                        </svg>
                                    </span>
                                    <span class="mm-fleet-name">Motorbike</span>
                                    <span class="mm-fleet-meta"><i class="bi bi-person-fill"></i> 1 pax · 2 min</span>
                                    <span class="mm-fleet-fare" id="estBike">LKR 50+</span>
                                </label>
                            </div>
                        </div>

                        <!-- Live route / fare preview -->
                        <div id="farePreviewBox" class="mm-route mb-4 d-none" style="background:#F8FAFC; border:1px solid var(--hairline); border-radius:14px; padding:1rem 1rem 1rem 2.6rem;">
                            <div class="d-flex justify-content-between align-items-end gap-3">
                                <div>
                                    <span class="mm-route-cap">Fare estimate</span>
                                    <div class="fw-bold small" id="farePreviewRoute" style="color:var(--deep-navy);"></div>
                                    <small class="mm-mono" id="farePreviewDistance" style="color:var(--ink-muted); font-size:.72rem;"></small>
                                </div>
                                <div class="mm-mono fw-bold" id="farePreviewAmount" style="font-size:1.5rem; color:var(--emerald-deep); letter-spacing:-.03em;">LKR 0.00</div>
                            </div>
                        </div>

                        <button type="submit" id="requestBtn" class="btn btn-mm w-100 py-3">
                            <i class="bi bi-lightning-charge-fill me-1"></i> Confirm &amp; request ride
                        </button>
                    </form>
                </div>
            </section>

            <!-- Live trip telemetry -->
            <section class="mm-card">
                <div class="mm-card-head">
                    <div class="d-flex align-items-center gap-2">
                        <span class="mm-icon-chip mm-chip-amber"><i class="bi bi-broadcast"></i></span>
                        <div>
                            <h5 class="fw-bold mb-0" style="color:var(--deep-navy); letter-spacing:-.02em;">Live trip telemetry</h5>
                            <small style="color:var(--ink-muted);">Synced every 3 seconds</small>
                        </div>
                    </div>
                    <span class="mm-role mm-role-passenger mm-mono"><span class="mm-dot-live"></span> LIVE</span>
                </div>
                <div class="mm-card-body">
                    <div id="activeTripBox" class="text-center p-4" style="background:#F8FAFC; border:1px dashed #CBD5E1; border-radius:16px; color:var(--ink-muted);">
                        Loading your trip status...
                    </div>
                </div>
            </section>
        </aside>

        <!-- Right map canvas -->
        <main class="mm-map-wrap">
            <div id="passengerMap" class="mm-map"></div>

            <div class="mm-hud mm-hud-tl">
                <div class="mm-hud-chip"><span class="mm-dot-live"></span><span id="mapStatusText">Sri Lanka network · 5 hubs online</span></div>
                <div class="mm-hud-chip mm-hud-metrics d-none" id="mapMetricsPill">
                    <i class="bi bi-signpost-split-fill text-warning"></i>
                    <span id="mapDistanceText">0 km</span><span class="sep">|</span><span id="mapEtaText">0 min</span>
                </div>
            </div>
            <div class="mm-hud mm-hud-tr">
                <div class="mm-theme-switch" role="group" aria-label="Map theme">
                    <button type="button" id="themeLight" class="active"><i class="bi bi-sun-fill"></i> Light</button>
                    <button type="button" id="themeDark"><i class="bi bi-moon-stars-fill"></i> Dark</button>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="/frontend/assets/js/mm-ui.js"></script>
    <script>
        /* ---------- Reference data (mirrors city_route + vehicle_type tables) ---------- */
        const cityCoords = {
            colombo:    [6.9271, 79.8612],
            maharagama: [6.8480, 79.9265],
            nugegoda:   [6.8649, 79.8997],
            kandy:      [7.2906, 80.6337],
            galle:      [6.0535, 80.2210]
        };
        const routeDistances = {
            'maharagama|colombo': 15.5, 'colombo|maharagama': 15.5,
            'nugegoda|colombo': 10.2,   'colombo|nugegoda': 10.2,
            'kandy|colombo': 115.0,     'colombo|kandy': 115.0,
            'galle|colombo': 125.4,     'colombo|galle': 125.4
        };
        const vehicleRates = {
            Tuk:  { base: 100, perKm: 80 },
            Car:  { base: 200, perKm: 120 },
            Bike: { base: 50,  perKm: 50 }
        };
        const prettyCity = s => s ? s.charAt(0).toUpperCase() + s.slice(1).toLowerCase() : s;
        const esc = MM.escapeHtml;

        /* ---------- Leaflet map with Dark / Light theme switcher ---------- */
        const map = L.map('passengerMap', { zoomControl: false }).setView([6.89, 79.9], 11);
        L.control.zoom({ position: 'bottomright' }).addTo(map);

        const tileAttr = '&copy; OpenStreetMap contributors';
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: tileAttr, maxZoom: 19 }).addTo(map);
        let currentTheme = 'light';

        function setTheme(name) {
            if (name === currentTheme) return;
            currentTheme = name;
            map.getContainer().classList.toggle('mm-map-dark', name === 'dark');
            document.getElementById('themeLight').classList.toggle('active', name === 'light');
            document.getElementById('themeDark').classList.toggle('active', name === 'dark');
        }
        document.getElementById('themeLight').addEventListener('click', () => setTheme('light'));
        document.getElementById('themeDark').addEventListener('click', () => setTheme('dark'));

        const pinSvg = (fill) => `<div class="mm-pin ${fill === '#F59E0B' ? 'gold' : ''}"><svg viewBox="0 0 38 46"><path d="M19 45C19 45 3 29 3 17A16 16 0 0 1 35 17C35 29 19 45 19 45Z" fill="${fill}" stroke="#fff" stroke-width="3"/><circle cx="19" cy="17" r="6" fill="#fff"/></svg></div>`;
        const originIcon = L.divIcon({ className: '', html: pinSvg('#0D9488'), iconSize: [38, 46], iconAnchor: [19, 44] });
        const destIcon   = L.divIcon({ className: '', html: pinSvg('#F59E0B'), iconSize: [38, 46], iconAnchor: [19, 44] });

        Object.entries(cityCoords).forEach(([name, c]) => {
            L.marker(c, { icon: L.divIcon({ className: '', html: '<div class="mm-hub"></div>', iconSize: [14, 14], iconAnchor: [7, 7] }) })
                .addTo(map)
                .bindTooltip(prettyCity(name) + ' hub', { className: 'mm-tip', direction: 'top', offset: [0, -8] });
        });

        let routeGlow = null, routeLine = null, originMarker = null, destMarker = null;
        let activeRideCtx = null;   // {pickup, drop} of the live ride from get_active_ride.php

        function clearRoute() {
            [routeGlow, routeLine, originMarker, destMarker].forEach(l => l && map.removeLayer(l));
            routeGlow = routeLine = originMarker = destMarker = null;
        }

        function renderMap(pickupRaw, dropRaw) {
            clearRoute();
            const pKey = (pickupRaw || '').trim().toLowerCase();
            const dKey = (dropRaw || '').trim().toLowerCase();
            const p = cityCoords[pKey], d = cityCoords[dKey];
            const status = document.getElementById('mapStatusText');
            const metrics = document.getElementById('mapMetricsPill');

            if (p && d && pKey !== dKey) {
                originMarker = L.marker(p, { icon: originIcon }).addTo(map).bindPopup('Pickup · ' + prettyCity(pKey));
                destMarker = L.marker(d, { icon: destIcon }).addTo(map).bindPopup('Drop-off · ' + prettyCity(dKey));
                routeGlow = L.polyline([p, d], { color: '#F59E0B', weight: 11, opacity: 0.22, lineCap: 'round' }).addTo(map);
                routeLine = L.polyline([p, d], { color: '#14B8A6', weight: 4, opacity: 1, lineCap: 'round', className: 'mm-route-line' }).addTo(map);
                map.flyToBounds(routeLine.getBounds(), { padding: [90, 90], duration: 1.1 });

                const km = routeDistances[pKey + '|' + dKey] || 5.0;
                const mins = Math.max(6, Math.round(km / 35 * 60));   // ~35 km/h average city+highway speed
                document.getElementById('mapDistanceText').textContent = km.toFixed(1) + ' km';
                document.getElementById('mapEtaText').textContent = '~' + mins + ' min';
                metrics.classList.remove('d-none');
                status.textContent = prettyCity(pKey) + ' → ' + prettyCity(dKey);
            } else {
                metrics.classList.add('d-none');
                if (p) { map.flyTo(p, 12, { duration: 0.9 }); status.textContent = 'Pickup · ' + prettyCity(pKey); }
                else   { status.textContent = 'Sri Lanka network · 5 hubs online'; }
            }
        }

        /* ---------- Form ⇄ UI sync (chips, swap, fleet cards, fare) ---------- */
        const pickupInput = document.getElementById('pickupInput');
        const dropInput = document.getElementById('dropInput');
        let chipTarget = 'pickup';   // chips fill pickup first, then drop-off

        function syncAll() {
            const pickup = pickupInput.value.trim();
            const drop = dropInput.value.trim();
            const pKey = pickup.toLowerCase(), dKey = drop.toLowerCase();
            const bothSet = pickup && drop;
            const dist = bothSet ? (routeDistances[pKey + '|' + dKey] || 5.0) : null;

            const set = (id, v, fallback) => {
                document.getElementById(id).textContent = v !== null ? 'LKR ' + Math.round(vehicleRates[fallback].base + v * vehicleRates[fallback].perKm).toLocaleString() : 'LKR ' + vehicleRates[fallback].base + '+';
            };
            set('estTuk', dist, 'Tuk'); set('estCar', dist, 'Car'); set('estBike', dist, 'Bike');

            const checked = document.querySelector('input[name="vehicle_type"]:checked');
            const box = document.getElementById('farePreviewBox');
            if (bothSet && checked) {
                const r = vehicleRates[checked.value];
                document.getElementById('farePreviewRoute').textContent = prettyCity(pKey) + ' → ' + prettyCity(dKey) + ' · ' + checked.value;
                document.getElementById('farePreviewDistance').textContent = dist.toFixed(1) + ' km est. distance';
                document.getElementById('farePreviewAmount').textContent = 'LKR ' + (r.base + dist * r.perKm).toFixed(2);
                box.classList.remove('d-none');
            } else {
                box.classList.add('d-none');
            }

            if (bothSet) renderMap(pickup, drop);
            else if (pickup) renderMap(pickup, '');
            else if (activeRideCtx) renderMap(activeRideCtx.pickup, activeRideCtx.drop);
            else renderMap('', '');
        }

        document.querySelectorAll('.mm-qchip').forEach(btn => btn.addEventListener('click', () => {
            const city = btn.dataset.city;
            if (chipTarget === 'pickup') { pickupInput.value = city; chipTarget = 'drop'; }
            else { dropInput.value = city; chipTarget = 'pickup'; }
            syncAll();
        }));
        document.getElementById('swapRoute').addEventListener('click', () => {
            [pickupInput.value, dropInput.value] = [dropInput.value, pickupInput.value];
            syncAll();
        });
        pickupInput.addEventListener('input', syncAll);
        dropInput.addEventListener('input', syncAll);
        document.querySelectorAll('input[name="vehicle_type"]').forEach(r => r.addEventListener('change', syncAll));

        /* ---------- 1. Ride request (POST /backend/api/request_ride.php) ---------- */
        document.getElementById('rideForm').addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = document.getElementById('requestBtn');
            const alertBox = document.getElementById('alertMsg');
            alertBox.innerHTML = '';
            MM.setLoading(btn, true);

            fetch('/backend/api/request_ride.php', { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                MM.setLoading(btn, false);
                if (data.status === 'success') {
                    showToast(data.message, 'success');
                    this.reset();
                    chipTarget = 'pickup';
                    syncAll();
                    setTimeout(checkActiveTrip, 800);
                } else {
                    showToast(data.message, 'error', 7000);
                    alertBox.innerHTML = `<div class="alert alert-danger mb-3"><i class="bi bi-exclamation-circle-fill me-1"></i> ${esc(data.message)}</div>`;
                }
            })
            .catch(() => {
                MM.setLoading(btn, false);
                showToast('API submission error! Check URL path.', 'error');
                alertBox.innerHTML = `<div class="alert alert-danger mb-3">API Submission Error! Check URL Path.</div>`;
            });
        });

        /* ---------- 2. Live trip polling (GET /backend/api/get_active_ride.php) ---------- */
        const stepLabels = ['Requested', 'Driver En Route', 'In Transit', 'Completed'];
        function stepper(activeIdx, allDone) {
            return '<div class="mm-stepper">' + stepLabels.map((label, i) => {
                const cls = allDone || i < activeIdx ? 'done' : (i === activeIdx ? 'active' : '');
                return `<div class="mm-step ${cls}"><div class="mm-step-node"><i class="bi bi-check-lg"></i></div><span class="mm-step-label">${i + 1}. ${label}</span></div>`;
            }).join('') + '</div>';
        }

        let lastStatus = null;
        function checkActiveTrip() {
            const tripBox = document.getElementById('activeTripBox');

            fetch('/backend/api/get_active_ride.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'found') {
                    const ride = data.data;
                    activeRideCtx = { pickup: ride.pickup_location, drop: ride.drop_location };
                    tripBox.removeAttribute('style');
                    tripBox.className = 'text-start';
                    if (!pickupInput.value && !dropInput.value) renderMap(ride.pickup_location, ride.drop_location);

                    const pickup = esc(ride.pickup_location).toUpperCase();
                    const drop = esc(ride.drop_location).toUpperCase();
                    const fare = parseFloat(ride.fare).toFixed(2);

                    if (ride.status === 'requested') {
                        tripBox.innerHTML = stepper(0, false) + `
                            <div class="text-center py-2">
                                <div class="mm-radar mb-3">
                                    <span class="mm-radar-ring"></span><span class="mm-radar-ring"></span><span class="mm-radar-ring"></span><span class="mm-radar-ring"></span>
                                    <span class="mm-radar-sweep"></span>
                                    <span class="mm-radar-core"><i class="bi bi-car-front-fill"></i></span>
                                </div>
                                <h5 class="fw-bold mb-1" style="color:var(--deep-navy); letter-spacing:-.02em;">Searching for nearby drivers…</h5>
                                <p class="small mb-3" style="color:var(--ink-muted);"><strong>${pickup}</strong> <i class="bi bi-arrow-right mx-1"></i> <strong>${drop}</strong></p>
                                <div class="d-inline-flex align-items-baseline gap-2 px-4 py-2 rounded-pill" style="background:var(--emerald-tint);">
                                    <span class="small" style="color:var(--ink-muted);">Fare</span>
                                    <span class="mm-mono fw-bold fs-5" style="color:var(--emerald-deep);">LKR ${fare}</span>
                                </div>
                            </div>`;
                    } else if (ride.status === 'accepted') {
                        if (lastStatus === 'requested') showToast('A driver accepted your ride and is on the way!', 'success', 6000);
                        const driver = esc(ride.driver_name || 'Assigned driver');
                        const initial = driver.charAt(0).toUpperCase();
                        const safeColor = String(ride.color || '').replace(/[^a-zA-Z0-9#\s-]/g, '');
                        const colorDot = safeColor ? `<span class="mm-swatch" style="background:${safeColor};"></span>` : '';
                        tripBox.innerHTML = stepper(1, false) + `
                            <div class="p-3 rounded-4 mb-3 text-white" style="background:linear-gradient(135deg,var(--deep-navy),var(--slate-navy));">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="mm-avatar" style="width:46px;height:46px;font-size:1.05rem;">${initial}</span>
                                        <div>
                                            <div class="fw-bold">${driver}</div>
                                            <div class="d-flex align-items-center gap-2 small" style="color:#94A3B8;">
                                                <span class="mm-role mm-role-driver" style="padding:.1rem .5rem;">4.9 ★</span>
                                                <a href="tel:${esc(ride.driver_phone || '')}" class="mm-mono text-decoration-none" style="color:#5EEAD4;">${esc(ride.driver_phone || 'N/A')}</a>
                                            </div>
                                        </div>
                                    </div>
                                    <span class="mm-plate">${esc(ride.plate_number || 'WP-0000')}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-3 small" style="border-top:1px solid rgba(255,255,255,.1);">
                                    <span class="d-inline-flex align-items-center gap-2" style="color:#CBD5E1;"><i class="bi bi-car-front-fill text-warning"></i>${esc(ride.model || 'Vehicle')} ${colorDot} ${esc(ride.color || '')}</span>
                                    <span class="mm-mono fw-bold fs-5" style="color:var(--amber-gold);">LKR ${fare}</span>
                                </div>
                            </div>
                            <div class="mm-route">
                                <div class="mm-route-stop from"><span class="mm-route-cap">Pickup</span><span class="mm-route-name">${pickup}</span></div>
                                <div class="mm-route-stop to"><span class="mm-route-cap">Drop-off</span><span class="mm-route-name">${drop}</span></div>
                            </div>`;
                    }
                    lastStatus = ride.status;
                } else {
                    activeRideCtx = null;
                    if (lastStatus === 'accepted') {
                        showToast('Trip completed. Thanks for riding with Maga Mithuru!', 'success', 6500);
                        if (!pickupInput.value && !dropInput.value) renderMap('', '');
                    } else if (lastStatus === 'requested' && !pickupInput.value && !dropInput.value) {
                        renderMap('', '');
                    }
                    lastStatus = null;
                    tripBox.className = 'text-center p-4';
                    tripBox.style.cssText = 'background:#F8FAFC; border:1px dashed #CBD5E1; border-radius:16px; color:var(--ink-muted);';
                    tripBox.innerHTML = `
                        <i class="bi bi-compass fs-1 d-block mb-2" style="color:var(--emerald-core); opacity:.65;"></i>
                        <div class="fw-bold mb-1" style="color:var(--deep-navy);">Ready when you are</div>
                        <small>Pick a route and a ride above — your driver will appear here live.</small>`;
                }
            })
            .catch(() => { tripBox.innerHTML = "<span class='text-danger'>Error loading status.</span>"; });
        }

        syncAll();
        checkActiveTrip();
        setInterval(checkActiveTrip, 3000);
    </script>
</body>
</html>
