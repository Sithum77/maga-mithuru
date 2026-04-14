<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account — Maga Mithuru</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/frontend/assets/css/magamithuru-theme.css" rel="stylesheet">
</head>
<body>
    <div class="mm-auth">
        <!-- Left Brand Showcase (56%) -->
        <section class="mm-auth-showcase" aria-label="Maga Mithuru brand showcase">
            <svg class="mm-net" viewBox="0 0 800 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <g><path class="grid-line" d="M0 150H800M0 300H800M0 450H800M0 600H800M0 750H800M100 0V900M250 0V900M400 0V900M550 0V900M700 0V900"/></g>
                <path class="route gold" d="M110 700 C220 640 300 520 390 470 S560 380 640 250 S720 150 760 90"/>
                <path class="route" d="M390 470 C430 560 520 640 600 690"/>
                <g><circle class="node gold" cx="110" cy="700" r="5"/><circle class="node-ring gold" cx="110" cy="700" r="6"/></g>
                <g><circle class="node" cx="390" cy="470" r="6"/><circle class="node-ring" cx="390" cy="470" r="7"/></g>
                <g><circle class="node gold" cx="640" cy="250" r="5"/></g>
                <g><circle class="node" cx="600" cy="690" r="4"/></g>
            </svg>

            <div class="position-relative" style="z-index:2;">
                <div class="mm-brand">
                    <span class="mm-emblem">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 18V7l8 7 8-7v11" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="12" cy="5" r="2.1" fill="#F59E0B"/>
                        </svg>
                    </span>
                    <span class="fs-5">Maga Mithuru</span>
                </div>
            </div>

            <div class="position-relative" style="z-index:2; max-width: 600px;">
                <span class="mm-pill mm-pill-busy mb-4"><i class="bi bi-lightning-charge-fill"></i> Passenger onboarding · under 60 seconds</span>
                <h1 class="fw-bold mb-3" style="font-size: clamp(2.3rem, 3.6vw, 3.4rem); line-height: 1.06; letter-spacing: -0.035em;">
                    Precision Mobility<br><span style="color: var(--amber-gold);">Across Sri Lanka.</span>
                </h1>
                <p class="mb-4" style="color:#94A3B8; max-width: 470px; line-height: 1.65;">
                    Create your passenger profile and book Tuk-Tuks, Sedans or Motorbikes with the fare shown before you confirm.
                </p>

                <div class="d-flex flex-column gap-3" style="max-width: 470px;">
                    <div class="mm-glass d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3"><span class="fs-3">🛺</span><div><div class="fw-bold">Tuk-Tuk</div><div style="color:#94A3B8; font-size:.78rem;">Agile City Hop · 3 pax</div></div></div>
                        <span class="mm-rate">LKR 100 + 80/km</span>
                    </div>
                    <div class="mm-glass d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3"><span class="fs-3">🚗</span><div><div class="fw-bold">Sedan Car</div><div style="color:#94A3B8; font-size:.78rem;">Executive Comfort · 4 pax</div></div></div>
                        <span class="mm-rate">LKR 200 + 120/km</span>
                    </div>
                    <div class="mm-glass d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3"><span class="fs-3">🏍️</span><div><div class="fw-bold">Motorbike</div><div style="color:#94A3B8; font-size:.78rem;">Express Commute · 1 pax</div></div></div>
                        <span class="mm-rate">LKR 50 + 50/km</span>
                    </div>
                </div>
            </div>

            <div class="position-relative d-flex flex-wrap gap-4 pt-4 small" style="z-index:2; color:#94A3B8; border-top: 1px solid rgba(255,255,255,.08);">
                <span><i class="bi bi-broadcast text-warning me-2"></i>24/7 Live Dispatch</span>
                <span><i class="bi bi-patch-check-fill me-2" style="color: var(--emerald-bright);"></i>Verified Drivers</span>
                <span><i class="bi bi-receipt me-2 text-info"></i>Instant Fare Clarity</span>
            </div>
        </section>

        <!-- Right Auth Surface (44%) -->
        <section class="mm-auth-surface">
            <div class="mm-auth-card" style="max-width: 500px;">
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <div class="mm-brand d-lg-none" style="color: var(--deep-navy) !important;">
                        <span class="mm-emblem"><i class="bi bi-geo-alt-fill"></i></span><span>Maga Mithuru</span>
                    </div>
                    <span class="mm-role mm-role-driver ms-auto"><i class="bi bi-person-plus-fill"></i> Passenger sign-up</span>
                </div>

                <h2 class="fw-bold mb-1" style="color: var(--deep-navy); letter-spacing: -0.03em;">Create your account</h2>
                <p class="mb-4" style="color: var(--ink-muted);">Join the network and request your first ride.</p>

                <form action="register.php" method="POST" data-mm-loading>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="mm-field">
                                <i class="bi bi-person-fill mm-field-icon"></i>
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="regFirstName" name="first_name" placeholder="First name" required>
                                    <label for="regFirstName">First name</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="mm-field">
                                <i class="bi bi-person-vcard-fill mm-field-icon"></i>
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="regLastName" name="last_name" placeholder="Last name" required>
                                    <label for="regLastName">Last name</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="mm-field">
                                <i class="bi bi-envelope-fill mm-field-icon"></i>
                                <div class="form-floating">
                                    <input type="email" class="form-control" id="regEmail" name="email" placeholder="Email address" autocomplete="email" required>
                                    <label for="regEmail">Email address</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="mm-field">
                                <i class="bi bi-telephone-fill mm-field-icon"></i>
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="regPhone" name="phone" placeholder="Phone number" autocomplete="tel" required>
                                    <label for="regPhone">Phone number</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="mm-field">
                                <i class="bi bi-lock-fill mm-field-icon"></i>
                                <div class="form-floating">
                                    <input type="password" class="form-control has-eye" id="regPassword" name="password" placeholder="Password" autocomplete="new-password" required>
                                    <label for="regPassword">Password</label>
                                </div>
                                <button type="button" class="mm-eye" data-mm-toggle="#regPassword" aria-label="Show or hide password"><i class="bi bi-eye-fill"></i></button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-mm w-100 py-3 mt-4">
                        Create account &amp; start riding <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </form>

                <div class="text-center mt-4 pt-3" style="border-top: 1px solid var(--hairline);">
                    <span class="small" style="color: var(--ink-muted);">Already registered?</span>
                    <a href="/frontend/login.php" class="fw-bold text-decoration-none small ms-1" style="color: var(--emerald-core);">Sign in</a>
                </div>
            </div>
        </section>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/frontend/assets/js/mm-ui.js"></script>
    <?php
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        require_once '../backend/config/db.php';

        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $password = $_POST['password'];

        try {
            // Register new passenger via stored procedure
            $stmt = $pdo->prepare("CALL public.register_new_user(?, ?, ?, ?, ?, 'passenger', NULL, NULL, NULL, NULL, NULL)");
            $stmt->execute([$first_name, $last_name, $email, $phone, $password]);

            echo "<script>showToast('Registration successful! Redirecting to sign in…', 'success'); setTimeout(function () { window.location.href = 'login.php'; }, 1600);</script>";
        } catch (PDOException $e) {
            echo "<script>showToast(" . json_encode('Error: ' . $e->getMessage(), JSON_HEX_TAG | JSON_HEX_AMP) . ", 'error', 9000);</script>";
        }
    }
    ?>
</body>
</html>
