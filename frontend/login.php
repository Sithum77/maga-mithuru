<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — Maga Mithuru</title>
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
                <g>
                    <path class="grid-line" d="M0 150H800M0 300H800M0 450H800M0 600H800M0 750H800M100 0V900M250 0V900M400 0V900M550 0V900M700 0V900"/>
                </g>
                <path class="route" d="M90 760 C180 640 240 600 330 540 S470 430 520 330 S650 190 730 120"/>
                <path class="route gold" d="M330 540 C400 600 470 690 560 740 S690 800 750 840"/>
                <path class="route" d="M330 540 C260 470 230 380 190 300"/>
                <g><circle class="node" cx="90" cy="760" r="5"/><circle class="node-ring" cx="90" cy="760" r="6"/></g>
                <g><circle class="node gold" cx="330" cy="540" r="6"/><circle class="node-ring gold" cx="330" cy="540" r="7"/></g>
                <g><circle class="node" cx="520" cy="330" r="5"/><circle class="node-ring" cx="520" cy="330" r="6"/></g>
                <g><circle class="node gold" cx="730" cy="120" r="5"/></g>
                <g><circle class="node" cx="190" cy="300" r="4"/></g>
                <g><circle class="node gold" cx="750" cy="840" r="4"/></g>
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
                <span class="mm-pill mm-pill-live mb-4"><span class="mm-dot-live"></span> Live across 5 cities · Colombo to Galle</span>
                <h1 class="fw-bold mb-3" style="font-size: clamp(2.3rem, 3.6vw, 3.4rem); line-height: 1.06; letter-spacing: -0.035em;">
                    Precision Mobility<br><span style="color: var(--amber-gold);">Across Sri Lanka.</span>
                </h1>
                <p class="mb-4" style="color:#94A3B8; max-width: 470px; line-height: 1.65;">
                    Transparent fares, verified drivers and live dispatch — a ride network engineered for the way Sri Lanka moves.
                </p>

                <div class="d-flex flex-column gap-3" style="max-width: 470px;">
                    <div class="mm-glass d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="fs-3">🛺</span>
                            <div><div class="fw-bold">Tuk-Tuk</div><div style="color:#94A3B8; font-size:.78rem;">Agile City Hop</div></div>
                        </div>
                        <span class="mm-rate">LKR 100 + 80/km</span>
                    </div>
                    <div class="mm-glass d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="fs-3">🚗</span>
                            <div><div class="fw-bold">Sedan Car</div><div style="color:#94A3B8; font-size:.78rem;">Executive Comfort</div></div>
                        </div>
                        <span class="mm-rate">LKR 200 + 120/km</span>
                    </div>
                    <div class="mm-glass d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="fs-3">🏍️</span>
                            <div><div class="fw-bold">Motorbike</div><div style="color:#94A3B8; font-size:.78rem;">Express Commute</div></div>
                        </div>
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
            <div class="mm-auth-card">
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <div class="mm-brand d-lg-none" style="color: var(--deep-navy) !important;">
                        <span class="mm-emblem"><i class="bi bi-geo-alt-fill"></i></span><span>Maga Mithuru</span>
                    </div>
                    <span class="mm-role mm-role-passenger ms-auto"><i class="bi bi-shield-lock-fill"></i> Secure session</span>
                </div>

                <h2 class="fw-bold mb-1" style="color: var(--deep-navy); letter-spacing: -0.03em;">Welcome back</h2>
                <p class="mb-4" style="color: var(--ink-muted);">Sign in as a passenger, driver or administrator.</p>

                <form action="/backend/auth/login.php" method="POST" data-mm-loading>
                    <div class="mm-field mb-3">
                        <i class="bi bi-envelope-fill mm-field-icon"></i>
                        <div class="form-floating">
                            <input type="email" class="form-control" id="loginEmail" name="email" placeholder="Email address" autocomplete="username" required>
                            <label for="loginEmail">Email address</label>
                        </div>
                    </div>

                    <div class="mm-field mb-4">
                        <i class="bi bi-lock-fill mm-field-icon"></i>
                        <div class="form-floating">
                            <input type="password" class="form-control has-eye" id="loginPassword" name="password" placeholder="Password" autocomplete="current-password" required>
                            <label for="loginPassword">Password</label>
                        </div>
                        <button type="button" class="mm-eye" data-mm-toggle="#loginPassword" aria-label="Show or hide password"><i class="bi bi-eye-fill"></i></button>
                    </div>

                    <button type="submit" class="btn btn-mm w-100 py-3">
                        Sign in to dashboard <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </form>

                <div class="text-center mt-4 pt-3" style="border-top: 1px solid var(--hairline);">
                    <span class="small" style="color: var(--ink-muted);">New to Maga Mithuru?</span>
                    <a href="/frontend/register.php" class="fw-bold text-decoration-none small ms-1" style="color: var(--emerald-core);">Create passenger account</a>
                </div>
            </div>
        </section>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/frontend/assets/js/mm-ui.js"></script>
</body>
</html>
