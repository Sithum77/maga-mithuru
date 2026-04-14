<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: /frontend/login.php");
    exit();
}


require_once __DIR__ . '/../../backend/config/db.php';
/** @var PDO $pdo */

$driver_user_id = $_SESSION['user_id'];
$rides = [];
$active_ride = null;

try {
    set_db_rls_context($pdo, $_SESSION['user_id'], $_SESSION['user_type']);
    
    // Fetch driver_id, current_city, and assigned vehicle type_id
    $dr_stmt = $pdo->prepare("
        SELECT d.driver_id, d.current_city, v.type_id 
        FROM public.driver d
        LEFT JOIN public.vehicle v ON d.driver_id = v.driver_id
        WHERE d.user_id = :user_id
    ");
    $dr_stmt->execute(['user_id' => $driver_user_id]);
    $driver_data = $dr_stmt->fetch(PDO::FETCH_ASSOC);
    
    $driver_id = $driver_data['driver_id'] ?? 0;
    $driver_city = $driver_data['current_city'] ?? 'maharagama';
    $driver_vehicle_type = $driver_data['type_id'] ?? 0; // Vehicle type ID (1=Tuk, 2=Car, 3=Bike)

    // Check if the driver currently has an accepted ride
    $active_stmt = $pdo->prepare("SELECT ride_id, pickup_location, drop_location, fare FROM public.ride WHERE driver_id = :driver_id AND status = 'accepted' LIMIT 1");
    $active_stmt->execute(['driver_id' => $driver_id]);
    $active_ride = $active_stmt->fetch(PDO::FETCH_ASSOC);

    // Query open requests matching the driver's city and vehicle fare rate when idle
if (!$active_ride) {
    $stmt = $pdo->prepare("
        SELECT r.ride_id, r.pickup_location, r.drop_location, r.fare, r.requested_at 
        FROM public.ride r
        
        -- Join city_route to determine route distance
        JOIN public.city_route cr ON 
            (LOWER(cr.start_location) = LOWER(r.pickup_location) AND LOWER(cr.end_location) = LOWER(r.drop_location)) OR
            (LOWER(cr.start_location) = LOWER(r.drop_location) AND LOWER(cr.end_location) = LOWER(r.pickup_location))
            
        -- Join vehicle_type to match fare calculation for driver's vehicle tier
        JOIN public.vehicle_type vt ON vt.type_id = :type_id
        
        WHERE r.status = 'requested' 
          AND r.driver_id IS NULL 
          AND LOWER(r.pickup_location) = LOWER(:driver_city)
          -- Match ride fare against driver's vehicle base fare and per-km rate
          AND r.fare = (vt.base_fare + (cr.distance_km * vt.per_km_rate)) 
        ORDER BY r.requested_at DESC
    ");
    
    $stmt->execute([
        'driver_city' => $driver_city,
        'type_id'     => $driver_vehicle_type
    ]);
    $rides = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

} catch (PDOException $e) {
    $error_msg = "Database Error: " . $e->getMessage();
}

$vehicle_label_map = [1 => 'Tuk-Tuk', 2 => 'Sedan Car', 3 => 'Motorbike'];
$vehicle_label = $vehicle_label_map[(int)$driver_vehicle_type] ?? 'Vehicle';
$city_options = ['maharagama' => 'Maharagama', 'colombo' => 'Colombo', 'nugegoda' => 'Nugegoda', 'kandy' => 'Kandy'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Dispatch Terminal — Maga Mithuru</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link href="/frontend/assets/css/magamithuru-theme.css" rel="stylesheet">
</head>
<body>
    <!-- Top Telemetry Bar -->
    <header class="mm-header" style="height:auto; min-height: var(--header-h); padding: 0.55rem 0;">
        <div class="mm-header-inner flex-wrap">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <a class="mm-brand" href="/frontend/driver/dashboard.php">
                    <span class="mm-emblem">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 18V7l8 7 8-7v11" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="12" cy="5" r="2.1" fill="#F59E0B"/>
                        </svg>
                    </span>
                    <span>Maga Mithuru <span class="fw-medium d-none d-xl-inline" style="color:#7C8DA6;">· Driver</span></span>
                </a>

                <?php if ($active_ride): ?>
                    <span class="mm-pill mm-pill-busy mm-mono"><span class="mm-dot-live mm-dot-busy"></span> ON TRIP · DISPATCH PAUSED</span>
                <?php else: ?>
                    <span class="mm-pill mm-pill-live mm-mono"><span class="mm-dot-live"></span> ONLINE · RECEIVING DISPATCHES</span>
                <?php endif; ?>
            </div>

            <div class="d-flex align-items-center gap-3 flex-wrap">
                <?php if (!$active_ride): ?>
                    <!-- City segmented selector (posts new_city + update_location exactly like before) -->
                    <form action="" method="POST" id="cityForm" class="m-0">
                        <input type="hidden" name="update_location" value="1">
                        <div class="mm-seg" role="radiogroup" aria-label="Current city">
                            <?php foreach ($city_options as $val => $label): ?>
                                <input type="radio" name="new_city" id="city_<?php echo $val; ?>" value="<?php echo $val; ?>" <?php echo ($driver_city === $val) ? 'checked' : ''; ?>>
                                <label for="city_<?php echo $val; ?>"><?php if ($driver_city === $val): ?><i class="bi bi-geo-alt-fill"></i><?php endif; ?><?php echo $label; ?></label>
                            <?php endforeach; ?>
                        </div>
                        <noscript><button type="submit" class="btn btn-mm-amber btn-sm ms-2">Update</button></noscript>
                    </form>
                <?php else: ?>
                    <span class="mm-pill"><i class="bi bi-geo-alt-fill text-warning"></i> Hub · <?php echo htmlspecialchars(ucfirst($driver_city)); ?></span>
                <?php endif; ?>

                <span class="mm-pill d-none d-lg-inline-flex" style="padding-left:.4rem;">
                    <span class="mm-avatar" style="width:26px;height:26px;font-size:.66rem;">D<?php echo htmlspecialchars((string)$driver_user_id); ?></span>
                    <?php echo htmlspecialchars($vehicle_label); ?> partner
                </span>
                <a href="/backend/auth/logout.php" class="btn btn-mm-onyx-outline"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
            </div>
        </div>
    </header>

    <div class="mm-dispatch">
        <!-- Left dispatch feed -->
        <section class="d-flex flex-column gap-3" style="min-width:0;">
            <?php if (isset($error_msg)): ?>
                <div class="alert alert-danger mb-0"><i class="bi bi-exclamation-triangle-fill me-1"></i> <?php echo htmlspecialchars($error_msg); ?></div>
            <?php endif; ?>

            <?php if ($active_ride): ?>
                <!-- Active trip card -->
                <article class="mm-card mm-active-border overflow-hidden">
                    <div class="p-4 text-white" style="background:linear-gradient(135deg,var(--deep-navy),var(--slate-navy));">
                        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
                            <div>
                                <span class="mm-pill mm-pill-busy mm-mono mb-2"><span class="mm-dot-live mm-dot-busy"></span> ACTIVE · RIDE #<?php echo (int)$active_ride['ride_id']; ?></span>
                                <h4 class="fw-bold mb-0" style="letter-spacing:-.02em;">Passenger on board</h4>
                            </div>
                            <div class="text-end">
                                <small style="color:#94A3B8;" class="d-block">Fare to collect</small>
                                <span class="mm-mono fw-bold" style="font-size:1.9rem; color:var(--amber-gold); letter-spacing:-.03em;">LKR <?php echo number_format($active_ride['fare'], 2); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="mm-card-body">
                        <div class="mm-route mb-4">
                            <div class="mm-route-stop from"><span class="mm-route-cap">Pickup</span><span class="mm-route-name"><?php echo htmlspecialchars(ucfirst($active_ride['pickup_location'])); ?></span></div>
                            <div class="mm-route-stop to"><span class="mm-route-cap">Destination</span><span class="mm-route-name"><?php echo htmlspecialchars(ucfirst($active_ride['drop_location'])); ?></span></div>
                        </div>

                        <div id="completeRideAlert"></div>
                        <form id="completeRideForm" action="/backend/api/complete_ride.php" method="POST">
                            <input type="hidden" name="ride_id" value="<?php echo $active_ride['ride_id']; ?>">
                            <label class="mm-label">Payment received via</label>
                            <div class="mm-pay mb-3">
                                <div class="mm-pay-opt">
                                    <input type="radio" name="payment_method" id="payCash" value="cash" checked>
                                    <label class="mm-pay-card" for="payCash"><span class="mm-pay-ico"><i class="bi bi-cash-stack"></i></span><span><span class="fw-bold d-block" style="color:var(--deep-navy);">Cash</span><small style="color:var(--ink-muted);">Collected in hand</small></span></label>
                                </div>
                                <div class="mm-pay-opt">
                                    <input type="radio" name="payment_method" id="payCard" value="card">
                                    <label class="mm-pay-card" for="payCard"><span class="mm-pay-ico"><i class="bi bi-credit-card-2-front-fill"></i></span><span><span class="fw-bold d-block" style="color:var(--deep-navy);">Card</span><small style="color:var(--ink-muted);">Paid on terminal</small></span></label>
                                </div>
                            </div>
                            <button type="submit" id="completeRideBtn" class="btn btn-mm w-100 py-3"><i class="bi bi-flag-fill me-1"></i> Complete trip &amp; collect fare</button>
                        </form>
                    </div>
                </article>
            <?php else: ?>
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                    <div>
                        <h4 class="fw-bold mb-1" style="color:var(--deep-navy); letter-spacing:-.03em;">Incoming dispatches</h4>
                        <p class="small mb-0" style="color:var(--ink-muted);">
                            <strong style="color:var(--emerald-deep);"><?php echo htmlspecialchars(ucfirst($driver_city)); ?></strong> hub · matched to your <strong><?php echo htmlspecialchars($vehicle_label); ?></strong>
                        </p>
                    </div>
                    <span class="mm-role mm-role-driver mm-mono"><?php echo count($rides); ?> OPEN</span>
                </div>

                <?php if (!empty($rides)): ?>
                    <?php foreach ($rides as $ride): ?>
                        <article class="mm-card mm-card-lift" data-pickup="<?php echo htmlspecialchars(strtolower($ride['pickup_location'])); ?>" data-drop="<?php echo htmlspecialchars(strtolower($ride['drop_location'])); ?>">
                            <div class="mm-card-body">
                                <div class="row g-3 align-items-stretch">
                                    <div class="col-md-7">
                                        <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
                                            <span class="mm-role mm-role-info mm-mono">#<?php echo (int)$ride['ride_id']; ?></span>
                                            <span class="small mm-mono" style="color:var(--ink-muted);"><i class="bi bi-clock me-1"></i><?php echo htmlspecialchars(date('H:i', strtotime($ride['requested_at']))); ?></span>
                                            <span class="small mm-mono js-route-km" style="color:var(--ink-muted);"></span>
                                        </div>
                                        <div class="mm-route">
                                            <div class="mm-route-stop from"><span class="mm-route-cap">Pickup</span><span class="mm-route-name"><?php echo htmlspecialchars(ucfirst($ride['pickup_location'])); ?></span></div>
                                            <div class="mm-route-stop to"><span class="mm-route-cap">Drop-off</span><span class="mm-route-name"><?php echo htmlspecialchars(ucfirst($ride['drop_location'])); ?></span></div>
                                        </div>
                                    </div>
                                    <div class="col-md-5 d-flex flex-column justify-content-between gap-3">
                                        <div class="text-md-end">
                                            <span class="mm-label mb-1">Payout</span>
                                            <span class="mm-payout d-inline-block" style="font-size:1.3rem;">LKR <?php echo number_format($ride['fare'], 2); ?></span>
                                        </div>
                                        <form action="/backend/api/accept_ride.php" method="POST" class="m-0" data-mm-loading>
                                            <input type="hidden" name="ride_id" value="<?php echo $ride['ride_id']; ?>">
                                            <button type="submit" class="btn btn-mm w-100"><i class="bi bi-check2-circle me-1"></i> Accept dispatch</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <article class="mm-card">
                        <div class="mm-card-body text-center py-5">
                            <div class="mm-radar mb-3">
                                <span class="mm-radar-ring"></span><span class="mm-radar-ring"></span><span class="mm-radar-ring"></span><span class="mm-radar-ring"></span>
                                <span class="mm-radar-sweep"></span>
                                <span class="mm-radar-core"><i class="bi bi-broadcast"></i></span>
                            </div>
                            <h5 class="fw-bold mb-1" style="color:var(--deep-navy);">Listening for rides in <?php echo htmlspecialchars(ucfirst($driver_city)); ?>…</h5>
                            <p class="small mb-0 mx-auto" style="color:var(--ink-muted); max-width:380px;">No open requests match your vehicle class right now. Switch hub in the top bar to cover another city.</p>
                        </div>
                    </article>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <!-- Right: zone radar + shift summary -->
        <aside class="mm-dispatch-map d-flex flex-column gap-3">
            <div class="mm-card">
                <div class="mm-card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="mm-label mb-1">Shift snapshot</span>
                            <h5 class="fw-bold mb-0" style="color:var(--deep-navy);"><?php echo htmlspecialchars($vehicle_label); ?> partner</h5>
                        </div>
                        <span class="mm-role mm-role-passenger"><?php echo htmlspecialchars(ucfirst($driver_city)); ?> zone</span>
                    </div>
                    <div class="row g-2 text-center">
                        <div class="col-4"><div class="p-2 rounded-3" style="background:#F8FAFC; border:1px solid var(--hairline);"><div class="mm-mono fw-bold" style="color:var(--deep-navy);">#<?php echo (int)$driver_id; ?></div><small style="color:var(--ink-muted); font-size:.68rem;">Driver ID</small></div></div>
                        <div class="col-4"><div class="p-2 rounded-3" style="background:#F8FAFC; border:1px solid var(--hairline);"><div class="mm-mono fw-bold" style="color:<?php echo $active_ride ? 'var(--amber-deep)' : 'var(--emerald-deep)'; ?>;"><?php echo $active_ride ? 'BUSY' : 'READY'; ?></div><small style="color:var(--ink-muted); font-size:.68rem;">Status</small></div></div>
                        <div class="col-4"><div class="p-2 rounded-3" style="background:#F8FAFC; border:1px solid var(--hairline);"><div class="mm-mono fw-bold" style="color:var(--deep-navy);"><?php echo $active_ride ? 1 : count($rides); ?></div><small style="color:var(--ink-muted); font-size:.68rem;"><?php echo $active_ride ? 'Active trip' : 'Open requests'; ?></small></div></div>
                    </div>
                </div>
            </div>

            <div class="mm-map-wrap">
                <div id="driverMap" class="mm-map"></div>
                <div class="mm-hud mm-hud-tl" style="right:1rem;">
                    <div class="mm-hud-chip"><span class="mm-dot-live"></span> Zone radar · <?php echo htmlspecialchars(ucfirst($driver_city)); ?></div>
                </div>
            </div>
        </aside>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="/frontend/assets/js/mm-ui.js"></script>
    <script>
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

        // City segmented selector: auto-submit the original form (new_city + update_location)
        const cityForm = document.getElementById('cityForm');
        if (cityForm) {
            cityForm.querySelectorAll('input[name="new_city"]').forEach(r => r.addEventListener('change', () => cityForm.submit()));
        }

        // Fill route distance on each dispatch card
        document.querySelectorAll('[data-pickup][data-drop]').forEach(card => {
            const km = routeDistances[card.dataset.pickup + '|' + card.dataset.drop];
            const slot = card.querySelector('.js-route-km');
            if (km && slot) slot.innerHTML = '<i class="bi bi-signpost-split me-1"></i>' + km.toFixed(1) + ' km';
        });

        // Complete Ride AJAX handler (always resets spinner and reports exact error)
        const completeForm = document.getElementById('completeRideForm');
        if (completeForm) {
            completeForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                const btn = document.getElementById('completeRideBtn');
                const alertBox = document.getElementById('completeRideAlert');
                if (alertBox) alertBox.innerHTML = '';
                MM.setLoading(btn, true);

                let succeeded = false;
                try {
                    const res = await fetch(this.action, {
                        method: 'POST',
                        body: new FormData(this),
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const raw = await res.text();
                    let data;
                    try {
                        data = JSON.parse(raw);
                    } catch (_) {
                        throw new Error(raw || ('Server returned HTTP ' + res.status));
                    }
                    if (!res.ok || data.status !== 'success') {
                        throw new Error(data.message || ('Unable to complete ride (HTTP ' + res.status + ')'));
                    }
                    succeeded = true;
                    showToast(data.message || 'Ride completed successfully!', 'success');
                    setTimeout(() => {
                        window.location.href = data.redirect || '/frontend/driver/dashboard.php';
                    }, 900);
                } catch (err) {
                    const msg = (err && err.message) ? err.message : 'Network error completing ride.';
                    showToast(msg, 'error', 7000);
                    if (alertBox) {
                        alertBox.innerHTML = `<div class="alert alert-danger mb-3"><i class="bi bi-exclamation-octagon-fill me-1"></i> ${MM.escapeHtml(msg)}</div>`;
                    }
                } finally {
                    if (!succeeded) MM.setLoading(btn, false);
                }
            });
        }

        // Zone radar map
        const hub = <?php echo json_encode(strtolower($driver_city)); ?>;
        const hubCoord = cityCoords[hub] || cityCoords.maharagama;
        const map = L.map('driverMap', { zoomControl: false }).setView(hubCoord, 12);
        L.control.zoom({ position: 'bottomright' }).addTo(map);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors', maxZoom: 19
        }).addTo(map);

        L.circle(hubCoord, { radius: 3000, color: '#14B8A6', weight: 2, fillColor: '#14B8A6', fillOpacity: 0.12, dashArray: '6 8' }).addTo(map);
        L.circle(hubCoord, { radius: 1400, color: '#14B8A6', weight: 1, fillColor: '#14B8A6', fillOpacity: 0.1 }).addTo(map);

        const pinSvg = (fill) => `<div class="mm-pin ${fill === '#F59E0B' ? 'gold' : ''}"><svg viewBox="0 0 38 46"><path d="M19 45C19 45 3 29 3 17A16 16 0 0 1 35 17C35 29 19 45 19 45Z" fill="${fill}" stroke="#fff" stroke-width="3"/><circle cx="19" cy="17" r="6" fill="#fff"/></svg></div>`;
        const icon = (fill) => L.divIcon({ className: '', html: pinSvg(fill), iconSize: [38, 46], iconAnchor: [19, 44] });

        L.marker(hubCoord, { icon: icon('#F59E0B') }).addTo(map)
            .bindTooltip('You · ' + hub.charAt(0).toUpperCase() + hub.slice(1) + ' hub', { className: 'mm-tip', direction: 'top', offset: [0, -40], permanent: true });

        <?php if ($active_ride): ?>
        (function () {
            const p = cityCoords[<?php echo json_encode(strtolower($active_ride['pickup_location'])); ?>];
            const d = cityCoords[<?php echo json_encode(strtolower($active_ride['drop_location'])); ?>];
            if (!p || !d) return;
            L.polyline([p, d], { color: '#F59E0B', weight: 11, opacity: 0.22, lineCap: 'round' }).addTo(map);
            const line = L.polyline([p, d], { color: '#14B8A6', weight: 4, lineCap: 'round', className: 'mm-route-line' }).addTo(map);
            L.marker(p, { icon: icon('#0D9488') }).addTo(map).bindPopup('Pickup');
            L.marker(d, { icon: icon('#F59E0B') }).addTo(map).bindPopup('Destination');
            map.fitBounds(line.getBounds(), { padding: [60, 60] });
        })();
        <?php endif; ?>
    </script>

    <?php
    // Update driver's active hub city
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_location'])) {
        $up_stmt = $pdo->prepare("UPDATE public.driver SET current_city = :city WHERE user_id = :user_id");
        $up_stmt->execute(['city' => trim($_POST['new_city']), 'user_id' => $driver_user_id]);
        echo "<script>window.location.href='dashboard.php';</script>";
    }
    ?>
</body>
</html>
