<?php
session_start();
// Ensure user is an authenticated admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: /frontend/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Onboard Driver — Maga Mithuru</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/frontend/assets/css/magamithuru-theme.css" rel="stylesheet">
</head>
<body>
    <div class="mm-admin">
        <aside class="mm-rail">
            <a class="mm-brand" href="/frontend/admin/dashboard.php">
                <span class="mm-emblem">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M4 18V7l8 7 8-7v11" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="12" cy="5" r="2.1" fill="#F59E0B"/>
                    </svg>
                </span>
                <span>Maga Mithuru</span>
            </a>

            <div class="mm-rail-cap">Operations</div>
            <nav>
                <a href="dashboard.php#usersSection" class="mm-rail-link"><i class="bi bi-people-fill"></i><span>Fleet &amp; Users</span></a>
                <a href="dashboard.php#ridesSection" class="mm-rail-link"><i class="bi bi-signpost-split-fill"></i><span>Live Ride Logs</span></a>
                <a href="add_driver.php" class="mm-rail-link active"><i class="bi bi-person-plus-fill"></i><span>Onboard Driver</span></a>
                <a href="/backend/auth/logout.php" class="mm-rail-link signout"><i class="bi bi-box-arrow-left"></i><span>Sign Out</span></a>
            </nav>

            <div class="mm-health">
                <div class="d-flex align-items-center gap-2">
                    <span class="mm-avatar" style="width:34px;height:34px;font-size:.82rem;">A</span>
                    <div class="lh-sm">
                        <div class="fw-bold small text-white">Operations Admin</div>
                        <small style="color:#94A3B8; font-size:.72rem;">Fleet Onboarding</small>
                    </div>
                </div>
            </div>
        </aside>

        <main class="mm-admin-main">
            <div class="mx-auto" style="max-width: 880px;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                    <div>
                        <h2 class="fw-bold mb-1" style="color:var(--deep-navy); letter-spacing:-.035em;">Onboard a driver</h2>
                        <p class="small mb-0" style="color:var(--ink-muted);">Create the driver account, assign a vehicle class and issue temporary credentials.</p>
                    </div>
                    <a href="dashboard.php" class="btn btn-mm-ghost"><i class="bi bi-arrow-left me-1"></i> Back to console</a>
                </div>

                <form action="" method="POST" data-mm-loading>
                    <!-- Section 1: credentials -->
                    <section class="mm-card mb-3">
                        <div class="mm-card-head">
                            <div class="d-flex align-items-center gap-2">
                                <span class="mm-icon-chip mm-chip-emerald"><i class="bi bi-person-badge-fill"></i></span>
                                <div><h6 class="fw-bold mb-0" style="color:var(--deep-navy);">1 · Driver credentials</h6><small style="color:var(--ink-muted);">Identity, contact and licence</small></div>
                            </div>
                        </div>
                        <div class="mm-card-body">
                            <div class="row g-3">
                                <div class="col-md-6"><label class="mm-label" for="fname">First name</label><input type="text" id="fname" name="fname" class="form-control" placeholder="e.g. Kamal" required></div>
                                <div class="col-md-6"><label class="mm-label" for="lname">Last name</label><input type="text" id="lname" name="lname" class="form-control" placeholder="e.g. Perera" required></div>
                                <div class="col-md-6"><label class="mm-label" for="email">Email address</label><input type="email" id="email" name="email" class="form-control" placeholder="driver@magamithuru.com" required></div>
                                <div class="col-md-6"><label class="mm-label" for="phone">Phone number</label><input type="text" id="phone" name="phone" class="form-control" placeholder="0771234567" required></div>
                                <div class="col-md-6"><label class="mm-label" for="license">Licence number</label><input type="text" id="license" name="license" class="form-control mm-mono" placeholder="WP-BCC-1234" required></div>
                            </div>
                        </div>
                    </section>

                    <!-- Section 2: vehicle -->
                    <section class="mm-card mb-3">
                        <div class="mm-card-head">
                            <div class="d-flex align-items-center gap-2">
                                <span class="mm-icon-chip mm-chip-amber"><i class="bi bi-car-front-fill"></i></span>
                                <div><h6 class="fw-bold mb-0" style="color:var(--deep-navy);">2 · Vehicle &amp; plate details</h6><small style="color:var(--ink-muted);">Fleet class determines which fares the driver receives</small></div>
                            </div>
                        </div>
                        <div class="mm-card-body">
                            <label class="mm-label">Vehicle class</label>
                            <div class="mm-fleet mb-4">
                                <div class="mm-fleet-opt">
                                    <input type="radio" name="v_type" id="adminVTypeTuk" value="Tuk" required>
                                    <label class="mm-fleet-card" for="adminVTypeTuk">
                                        <span class="mm-fleet-art"><span class="fs-2">🛺</span></span>
                                        <span class="mm-fleet-name">Tuk</span>
                                        <span class="mm-fleet-meta">Three-wheeler · 3 pax</span>
                                        <span class="mm-fleet-fare">LKR 100 + 80/km</span>
                                    </label>
                                </div>
                                <div class="mm-fleet-opt">
                                    <input type="radio" name="v_type" id="adminVTypeCar" value="Car" checked required>
                                    <label class="mm-fleet-card" for="adminVTypeCar">
                                        <span class="mm-fleet-art"><span class="fs-2">🚗</span></span>
                                        <span class="mm-fleet-name">Car</span>
                                        <span class="mm-fleet-meta">Budget sedan · 4 pax</span>
                                        <span class="mm-fleet-fare">LKR 200 + 120/km</span>
                                    </label>
                                </div>
                                <div class="mm-fleet-opt">
                                    <input type="radio" name="v_type" id="adminVTypeBike" value="Bike" required>
                                    <label class="mm-fleet-card" for="adminVTypeBike">
                                        <span class="mm-fleet-art"><span class="fs-2">🏍️</span></span>
                                        <span class="mm-fleet-name">Bike</span>
                                        <span class="mm-fleet-meta">Motorbike · 1 pax</span>
                                        <span class="mm-fleet-fare">LKR 50 + 50/km</span>
                                    </label>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-4"><label class="mm-label" for="plate">Plate number</label><input type="text" id="plate" name="plate" class="form-control mm-mono" placeholder="WP-KV-8888" required></div>
                                <div class="col-md-4"><label class="mm-label" for="model">Vehicle model</label><input type="text" id="model" name="model" class="form-control" placeholder="Toyota Prius" required></div>
                                <div class="col-md-4">
                                    <label class="mm-label" for="color">Vehicle colour</label>
                                    <div class="mm-field">
                                        <span class="mm-field-icon"><span class="mm-swatch" id="colorPreview" style="background:#E2E8F0;"></span></span>
                                        <input type="text" id="color" name="color" class="form-control" placeholder="White" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <button type="submit" class="btn btn-mm w-100 py-3"><i class="bi bi-person-check-fill me-1"></i> Register driver &amp; generate credentials</button>
                </form>

                <?php
                if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                    require_once '../../backend/config/db.php';
                    /** @var PDO $pdo */
                    
                    try {
                        set_db_rls_context($pdo, $_SESSION['user_id'], $_SESSION['user_type']);
                        
                        // Generate a temporary 8-character password for initial login
                        $random_password = substr(bin2hex(random_bytes(4)), 0, 8); 

                        // Provision driver and vehicle records via stored procedure
                        $stmt = $pdo->prepare("CALL public.register_new_user(?, ?, ?, ?, ?, 'driver', ?, ?, ?, ?, ?)");
                        
                        $stmt->execute([
                            trim($_POST['fname']), 
                            trim($_POST['lname']), 
                            trim($_POST['email']), 
                            trim($_POST['phone']), 
                            $random_password, 
                            trim($_POST['license']), 
                            trim($_POST['v_type']), 
                            trim($_POST['plate']), 
                            trim($_POST['model']), 
                            trim($_POST['color'])
                        ]);
                        
                        // Display generated credentials to admin
                        echo "<div class='mm-card mt-3 overflow-hidden' id='credentialCard'>
                                <div class='p-4 text-white' style='background:linear-gradient(135deg,var(--deep-navy),var(--slate-navy));'>
                                    <span class='mm-pill mm-pill-live mb-2'><i class='bi bi-check-circle-fill'></i> Driver registered</span>
                                    <h5 class='fw-bold mb-0'>Hand these credentials to the driver</h5>
                                </div>
                                <div class='mm-card-body'>
                                    <div class='row g-3'>
                                        <div class='col-md-7'><span class='mm-label'>Email</span><div class='mm-mono fw-bold' style='color:var(--deep-navy); word-break:break-all;'>" . htmlspecialchars($_POST['email']) . "</div></div>
                                        <div class='col-md-5'><span class='mm-label'>Temporary password</span><div class='mm-mono fw-bold fs-4' style='color:var(--danger); letter-spacing:.06em;' id='tempPw'>$random_password</div></div>
                                    </div>
                                    <small class='d-block mt-3' style='color:var(--ink-muted);'>The driver will be forced to change this password on first login.</small>
                                </div>
                              </div>
                              <script>document.addEventListener('DOMContentLoaded', function () { showToast('Driver registered successfully.', 'success'); document.getElementById('credentialCard').scrollIntoView({ behavior: 'smooth', block: 'center' }); });</script>";
                              
                    } catch (Exception $e) {
                        echo "<div class='alert alert-danger mt-3'><strong><i class='bi bi-x-octagon-fill me-1'></i> Registration failed.</strong><div class='small mt-1'>" . htmlspecialchars($e->getMessage()) . "</div></div>
                              <script>document.addEventListener('DOMContentLoaded', function () { showToast('Registration failed. See details below the form.', 'error', 7000); });</script>";
                    }
                }
                ?>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/frontend/assets/js/mm-ui.js"></script>
    <script>
        // Live colour swatch preview next to the colour input
        document.getElementById('color').addEventListener('input', function () {
            const v = this.value.trim().replace(/[^a-zA-Z0-9#\s-]/g, '');
            const probe = new Option().style;
            probe.color = v;
            document.getElementById('colorPreview').style.background = probe.color ? v : '#E2E8F0';
        });
    </script>
</body>
</html>
