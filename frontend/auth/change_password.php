<?php
session_start();
// Redirect unauthenticated users to login
if (!isset($_SESSION['user_id'])) {
    header("Location: /frontend/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Credential Vault — Maga Mithuru</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/frontend/assets/css/magamithuru-theme.css" rel="stylesheet">
</head>
<body class="mm-vault-bg">
    <header class="mm-header">
        <div class="mm-header-inner">
            <span class="mm-brand">
                <span class="mm-emblem"><i class="bi bi-shield-lock-fill"></i></span>
                <span>Maga Mithuru</span>
            </span>
            <a href="/backend/auth/logout.php" class="btn btn-mm-onyx-outline"><i class="bi bi-box-arrow-right me-1"></i> Sign out</a>
        </div>
    </header>

    <main class="container d-flex align-items-center justify-content-center" style="min-height: calc(100vh - var(--header-h)); padding: 2rem 0;">
        <div class="mm-card w-100" style="max-width: 480px; border: 0; box-shadow: 0 40px 90px -30px rgba(0,0,0,.7); overflow: hidden;">
            <div class="p-4 text-white" style="background: linear-gradient(135deg, var(--deep-navy), var(--slate-navy));">
                <div class="d-flex align-items-center gap-3">
                    <div class="mm-shield"><i class="bi bi-shield-lock-fill"></i></div>
                    <div>
                        <span class="mm-pill mm-pill-busy mb-2"><i class="bi bi-exclamation-triangle-fill"></i> First-time login security</span>
                        <h4 class="fw-bold mb-0" style="letter-spacing: -0.02em;">Secure your account</h4>
                    </div>
                </div>
            </div>

            <div class="mm-card-body p-4">
                <p class="small mb-4" style="color: var(--ink-muted);">
                    Your account was created with a temporary password. Choose a private password to unlock your dashboard.
                </p>

                <!-- Alert Message Box -->
                <div id="alertMsg"></div>

                <!-- Password update form -->
                <form id="passwordForm" action="/backend/auth/update_password.php" method="POST">
                    <div class="mb-3">
                        <label class="mm-label" for="newPwInput">New password</label>
                        <div class="mm-field">
                            <i class="bi bi-key-fill mm-field-icon"></i>
                            <input type="password" id="newPwInput" name="new_password" class="form-control has-eye" placeholder="At least 8 characters recommended" autocomplete="new-password" required>
                            <button type="button" class="mm-eye" data-mm-toggle="#newPwInput" aria-label="Show or hide password"><i class="bi bi-eye-fill"></i></button>
                        </div>
                        <div class="mt-2">
                            <div class="mm-strength"><i id="pwStrengthBar"></i></div>
                            <div class="d-flex justify-content-between mt-1">
                                <small style="color: var(--ink-muted); font-size: .72rem;">Password strength</small>
                                <small id="pwStrengthText" class="fw-bold" style="font-size: .72rem; color: #94A3B8;">Enter a password</small>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="mm-label" for="confirmPwInput">Confirm new password</label>
                        <div class="mm-field">
                            <i class="bi bi-check2-square mm-field-icon"></i>
                            <input type="password" id="confirmPwInput" name="confirm_password" class="form-control has-eye" placeholder="Repeat your password" autocomplete="new-password" required>
                            <button type="button" class="mm-eye" data-mm-toggle="#confirmPwInput" aria-label="Show or hide password"><i class="bi bi-eye-fill"></i></button>
                        </div>
                        <small id="matchHint" class="fw-bold d-block mt-1" style="font-size: .72rem; min-height: 1em;"></small>
                    </div>

                    <button type="submit" id="pwSubmitBtn" class="btn btn-mm w-100 py-3">
                        <i class="bi bi-shield-check me-1"></i> Update password &amp; continue
                    </button>
                </form>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/frontend/assets/js/mm-ui.js"></script>
    <script>
        const newPw = document.getElementById('newPwInput');
        const confirmPw = document.getElementById('confirmPwInput');

        function paintStrength() {
            const s = MM.passwordStrength(newPw.value);
            const bar = document.getElementById('pwStrengthBar');
            const text = document.getElementById('pwStrengthText');
            bar.style.width = s.pct + '%';
            bar.style.background = s.color;
            text.textContent = s.label;
            text.style.color = s.color;
        }

        function paintMatch() {
            const hint = document.getElementById('matchHint');
            if (!confirmPw.value) { hint.textContent = ''; return; }
            const ok = confirmPw.value === newPw.value;
            hint.textContent = ok ? '✓ Passwords match' : '✕ Passwords do not match yet';
            hint.style.color = ok ? '#0D9488' : '#E11D48';
        }

        newPw.addEventListener('input', () => { paintStrength(); paintMatch(); });
        confirmPw.addEventListener('input', paintMatch);

        // AJAX Password Update (/backend/auth/update_password.php)
        document.getElementById('passwordForm').addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(this);
            const alertBox = document.getElementById('alertMsg');
            const btn = document.getElementById('pwSubmitBtn');
            alertBox.innerHTML = '';
            MM.setLoading(btn, true);

            fetch(this.action, { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    showToast(data.message, 'success');
                    alertBox.innerHTML = `<div class="alert alert-success"><i class="bi bi-check-circle-fill me-1"></i> ${MM.escapeHtml(data.message)}</div>`;
                    setTimeout(() => { window.location.href = data.redirect; }, 2000);
                } else {
                    MM.setLoading(btn, false);
                    showToast(data.message, 'error');
                    alertBox.innerHTML = `<div class="alert alert-danger"><i class="bi bi-exclamation-circle-fill me-1"></i> ${MM.escapeHtml(data.message)}</div>`;
                }
            })
            .catch(() => {
                MM.setLoading(btn, false);
                showToast('An error occurred. Try again.', 'error');
                alertBox.innerHTML = `<div class="alert alert-danger">An error occurred. Try again.</div>`;
            });
        });
    </script>
</body>
</html>
