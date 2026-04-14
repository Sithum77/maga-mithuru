<?php
session_start();
// Ensure user is an authenticated admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: /frontend/login.php");
    exit();
}
require_once __DIR__ . '/../../backend/config/db.php';
/** @var PDO $pdo */

// Fetch all users and their assigned vehicle colors
try {
    set_db_rls_context($pdo, $_SESSION['user_id'], 'admin');
    $u_stmt = $pdo->query("
        SELECT u.user_id, u.first_name, u.last_name, u.email, u.user_type,
               COALESCE(v.color, 'N/A') AS vehicle_color
        FROM public.app_user u
        LEFT JOIN public.driver d ON u.user_id = d.user_id
        LEFT JOIN public.vehicle v ON d.driver_id = v.driver_id
        ORDER BY u.user_id ASC
    ");
    $all_users = $u_stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching users: " . $e->getMessage());
}

$total_users = count($all_users);
$active_drivers = count(array_filter($all_users, fn($u) => $u['user_type'] === 'driver'));
$current_admin_name = 'Operations Admin';
foreach ($all_users as $u) {
    if ((int)$u['user_id'] === (int)$_SESSION['user_id']) {
        $current_admin_name = trim($u['first_name'] . ' ' . $u['last_name']) ?: 'Operations Admin';
        break;
    }
}
$admin_initial = strtoupper(substr($current_admin_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Operations Console — MagaMithuru</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/frontend/assets/css/magamithuru-theme.css" rel="stylesheet">
</head>
<body>
    <div class="mm-admin">
        <!-- Fixed dark navigation rail -->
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
                <a href="#usersSection" class="mm-rail-link active" data-rail><i class="bi bi-people-fill"></i><span>Fleet &amp; Users</span></a>
                <a href="#ridesSection" class="mm-rail-link" data-rail><i class="bi bi-signpost-split-fill"></i><span>Live Ride Logs</span></a>
                <a href="add_driver.php" class="mm-rail-link"><i class="bi bi-person-plus-fill"></i><span>Onboard Driver</span></a>
                <a href="/backend/auth/logout.php" class="mm-rail-link signout"><i class="bi bi-box-arrow-left"></i><span>Sign Out</span></a>
            </nav>

            <div class="mm-health">
                <div class="d-flex align-items-center gap-2">
                    <span class="mm-avatar" style="width:34px;height:34px;font-size:.82rem;"><?php echo htmlspecialchars($admin_initial); ?></span>
                    <div class="lh-sm" style="min-width:0;">
                        <div class="fw-bold small text-white text-truncate"><?php echo htmlspecialchars($current_admin_name); ?></div>
                        <small style="color:#94A3B8; font-size:.72rem;">Operations Admin</small>
                    </div>
                </div>
            </div>
        </aside>

        <main class="mm-admin-main">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="fw-bold mb-1" style="color:var(--deep-navy); letter-spacing:-.035em;">Operations Console</h2>
                    <p class="small mb-0" style="color:var(--ink-muted);">Live view of users, fleet vehicles and every trip on the Maga Mithuru network.</p>
                </div>
                <a href="add_driver.php" class="btn btn-mm"><i class="bi bi-plus-lg me-1"></i> Onboard driver</a>
            </div>

            <div id="alertBoxGlobal"></div>

            <!-- KPI bento strip -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="mm-kpi">
                        <div>
                            <span class="mm-label mb-1">Platform users</span>
                            <div class="mm-kpi-num"><?php echo $total_users; ?></div>
                            <small style="color:var(--ink-muted);">All registered accounts</small>
                        </div>
                        <div class="mm-kpi-ico mm-chip-violet"><i class="bi bi-people-fill"></i></div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="mm-kpi">
                        <div>
                            <span class="mm-label mb-1">Active fleet drivers</span>
                            <div class="mm-kpi-num" style="color:var(--amber-deep);"><?php echo $active_drivers; ?></div>
                            <small style="color:var(--ink-muted);">Registered driver partners</small>
                        </div>
                        <div class="mm-kpi-ico mm-chip-amber"><i class="bi bi-car-front-fill"></i></div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="mm-kpi">
                        <div>
                            <span class="mm-label mb-1">Total logged rides</span>
                            <div class="mm-kpi-num" id="metricTotalRides" style="color:var(--emerald-deep);">—</div>
                            <small style="color:var(--ink-muted);">Across all statuses</small>
                        </div>
                        <div class="mm-kpi-ico mm-chip-emerald"><i class="bi bi-signpost-split-fill"></i></div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="mm-kpi">
                        <div>
                            <span class="mm-label mb-1">Completed trips</span>
                            <div class="mm-kpi-num" id="metricCompletedRides" style="color:var(--emerald-deep);">—</div>
                            <small style="color:var(--ink-muted);">Successfully settled rides</small>
                        </div>
                        <div class="mm-kpi-ico mm-chip-navy"><i class="bi bi-check-circle-fill"></i></div>
                    </div>
                </div>
            </div>

            <!-- Users & vehicles -->
            <section id="usersSection" class="mm-card mb-4">
                <div class="mm-card-head flex-wrap">
                    <div>
                        <h5 class="fw-bold mb-0" style="color:var(--deep-navy); letter-spacing:-.02em;">Fleet &amp; users</h5>
                        <small style="color:var(--ink-muted);">Search by email, filter by role, edit or remove accounts</small>
                    </div>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <div class="mm-field" style="width:250px;">
                            <i class="bi bi-search mm-field-icon"></i>
                            <input type="text" id="userSearch" class="form-control form-control-sm" style="padding-left:2.4rem;" placeholder="Search users by email…">
                        </div>
                        <div class="mm-filter" id="roleFilterPills" role="group" aria-label="Filter by role">
                            <button type="button" class="active" data-role-filter="all">All</button>
                            <button type="button" data-role-filter="admin">Admin</button>
                            <button type="button" data-role-filter="driver">Driver</button>
                            <button type="button" data-role-filter="passenger">Passenger</button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table mm-table table-hover">
                        <thead>
                            <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Vehicle color</th><th class="text-center">Actions</th></tr>
                        </thead>
                        <tbody id="usersTableBody">
                            <?php foreach ($all_users as $u): ?>
                                <?php
                                    $roleClass = $u['user_type'] === 'admin' ? 'mm-role-admin' : ($u['user_type'] === 'driver' ? 'mm-role-driver' : 'mm-role-passenger');
                                    $vColor = trim((string)$u['vehicle_color']);
                                    $hasColor = $vColor !== '' && strtoupper($vColor) !== 'N/A';
                                    $swatch = preg_replace('/[^a-zA-Z0-9#\s-]/', '', $vColor);
                                ?>
                                <tr data-role="<?php echo htmlspecialchars($u['user_type']); ?>">
                                    <td class="mm-mono" style="color:var(--ink-muted);">#<?php echo (int)$u['user_id']; ?></td>
                                    <td class="fw-bold" style="color:var(--deep-navy);"><?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name']); ?></td>
                                    <td style="color:var(--ink-muted);"><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td><span class="mm-role <?php echo $roleClass; ?>"><?php echo htmlspecialchars(ucfirst($u['user_type'])); ?></span></td>
                                    <td>
                                        <?php if ($hasColor): ?>
                                            <span class="d-inline-flex align-items-center gap-2 mm-mono fw-semibold"><span class="mm-swatch" style="background: <?php echo htmlspecialchars($swatch); ?>;"></span><?php echo htmlspecialchars($vColor); ?></span>
                                        <?php else: ?>
                                            <span class="mm-mono small" style="color:#A3B1C2;">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <button type="button" class="btn btn-mm-ghost btn-sm me-1 js-edit-user"
                                            data-user-id="<?php echo (int)$u['user_id']; ?>"
                                            data-first-name="<?php echo htmlspecialchars($u['first_name'], ENT_QUOTES); ?>"
                                            data-email="<?php echo htmlspecialchars($u['email'], ENT_QUOTES); ?>"
                                            data-user-type="<?php echo htmlspecialchars($u['user_type'], ENT_QUOTES); ?>"
                                            data-vehicle-color="<?php echo htmlspecialchars($u['vehicle_color'], ENT_QUOTES); ?>">
                                            <i class="bi bi-pencil-square me-1"></i>Edit
                                        </button>
                                        <button type="button" class="btn btn-mm-danger btn-sm" onclick="deleteUser(<?php echo (int)$u['user_id']; ?>)">
                                            <i class="bi bi-trash3 me-1"></i>Delete
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Ride logs -->
            <section id="ridesSection" class="mm-card">
                <div class="mm-card-head">
                    <div>
                        <h5 class="fw-bold mb-0" style="color:var(--deep-navy); letter-spacing:-.02em;">Live ride logs</h5>
                        <small style="color:var(--ink-muted);">Every trip across passengers and drivers</small>
                    </div>
                    <button type="button" class="btn btn-mm-ghost btn-sm" onclick="loadAllRides()"><i class="bi bi-arrow-clockwise me-1"></i> Refresh</button>
                </div>
                <div class="table-responsive">
                    <table class="table mm-table table-hover">
                        <thead>
                            <tr><th>Ride</th><th>Passenger</th><th>Driver</th><th>Route</th><th>Fare</th><th>Status</th></tr>
                        </thead>
                        <tbody id="ridesTableBody">
                            <tr><td colspan="6" class="text-center py-4" style="color:var(--ink-muted);">Loading rides...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <!-- Edit user modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
            <div class="modal-content">
                <div class="modal-header border-0 text-white" style="background:linear-gradient(135deg,var(--deep-navy),var(--slate-navy)); padding:1.15rem 1.4rem;">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2"><span class="mm-icon-chip mm-chip-amber" style="width:32px;height:32px;"><i class="bi bi-pencil-square"></i></span> Edit user details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editForm">
                    <div class="modal-body p-4">
                        <input type="hidden" name="user_id" id="editUserId">
                        <div class="mb-3">
                            <label class="mm-label" for="editFirstName">First name</label>
                            <input type="text" name="first_name" id="editFirstName" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="mm-label" for="editEmail">Email address</label>
                            <input type="email" name="email" id="editEmail" class="form-control" required>
                        </div>
                        <div class="mb-0" id="vehicleColorSection" style="display:none;">
                            <label class="mm-label" for="editVehicleColor">Vehicle color</label>
                            <input type="text" name="vehicle_color" id="editVehicleColor" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4 pt-0 gap-2">
                        <button type="button" class="btn btn-mm-ghost" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="editSaveBtn" class="btn btn-mm" style="padding:.55rem 1.3rem;">Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete confirmation modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
            <div class="modal-content">
                <div class="modal-body p-4 text-center">
                    <div class="mx-auto mb-3 d-grid" style="width:60px;height:60px;border-radius:18px;background:rgba(225,29,72,.1);color:var(--danger);place-items:center;font-size:1.7rem;"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <h5 class="fw-bold mb-2" style="color:var(--deep-navy);">Delete this user?</h5>
                    <p class="small mb-4" style="color:var(--ink-muted);">This permanently removes the user and all related records. This action cannot be undone.</p>
                    <div class="d-flex gap-2 justify-content-center">
                        <button type="button" class="btn btn-mm-ghost px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" id="confirmDeleteBtn" class="btn btn-mm-solid-danger px-4">Delete user</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/frontend/assets/js/mm-ui.js"></script>
    <script>
        const esc = MM.escapeHtml;

        // 1. Open edit modal (signature preserved; invoked from data-* attributes of each row button)
        function openEditModal(userId, firstName, email, userType, vehicleColor) {
            document.getElementById('editUserId').value = userId;
            document.getElementById('editFirstName').value = firstName;
            document.getElementById('editEmail').value = email;

            const colorSec = document.getElementById('vehicleColorSection');
            const colorInput = document.getElementById('editVehicleColor');
            if (userType === 'driver') {
                colorSec.style.display = 'block';
                colorInput.value = (vehicleColor !== 'N/A') ? vehicleColor : '';
            } else {
                colorSec.style.display = 'none';
                colorInput.value = '';
            }
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editModal')).show();
        }

        document.querySelectorAll('.js-edit-user').forEach(btn => btn.addEventListener('click', () => {
            const d = btn.dataset;
            openEditModal(d.userId, d.firstName, d.email, d.userType, d.vehicleColor);
        }));

        // 2. Save edits (../../backend/api/admin_update_user_details.php)
        document.getElementById('editForm').addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = document.getElementById('editSaveBtn');
            MM.setLoading(btn, true);

            fetch('../../backend/api/admin_update_user_details.php', { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    showToast(data.message || 'User updated.', 'success');
                    setTimeout(() => location.reload(), 700);
                } else {
                    MM.setLoading(btn, false);
                    showToast(data.message, 'error', 7000);
                }
            }).catch(() => {
                MM.setLoading(btn, false);
                showToast('Error updating user records. Check Database Connection.', 'error');
            });
        });

        // 3. Delete user (../../backend/api/admin_delete_user.php) behind a styled confirmation
        let pendingDeleteId = null;
        function deleteUser(userId) {
            pendingDeleteId = userId;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteModal')).show();
        }

        document.getElementById('confirmDeleteBtn').addEventListener('click', function () {
            if (pendingDeleteId === null) return;
            MM.setLoading(this, true);
            const formData = new FormData();
            formData.append('user_id', pendingDeleteId);

            fetch('../../backend/api/admin_delete_user.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    showToast(data.message || 'User deleted.', 'success');
                    setTimeout(() => location.reload(), 700);
                } else {
                    MM.setLoading(this, false);
                    bootstrap.Modal.getInstance(document.getElementById('deleteModal'))?.hide();
                    showToast(data.message, 'error', 7000);
                }
            }).catch(() => {
                MM.setLoading(this, false);
                showToast('Delete action failed. Check API Permissions.', 'error');
            });
        });

        // 4. Instant search + role pills
        const searchInput = document.getElementById('userSearch');
        let activeRole = 'all';

        function applyUserFilters() {
            const q = searchInput.value.toLowerCase();
            document.querySelectorAll('#usersTableBody tr').forEach(row => {
                const email = (row.getElementsByTagName('td')[2]?.textContent || '').toLowerCase();
                const matchesRole = activeRole === 'all' || row.dataset.role === activeRole;
                row.style.display = (email.includes(q) && matchesRole) ? '' : 'none';
            });
        }
        searchInput.addEventListener('keyup', applyUserFilters);
        document.querySelectorAll('[data-role-filter]').forEach(btn => btn.addEventListener('click', () => {
            document.querySelectorAll('[data-role-filter]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeRole = btn.dataset.roleFilter;
            applyUserFilters();
        }));

        // 5. Ride logs (../../backend/api/admin_get_rides.php)
        function loadAllRides() {
            fetch('../../backend/api/admin_get_rides.php')
            .then(res => res.json())
            .then(res => {
                const tbody = document.getElementById('ridesTableBody');
                const metricEl = document.getElementById('metricTotalRides');
                const completedEl = document.getElementById('metricCompletedRides');
                if (res.status === 'success') {
                    metricEl.textContent = res.data.length;
                    if (completedEl) {
                        completedEl.textContent = res.data.filter(r => (r.status || '').toLowerCase() === 'completed').length;
                    }
                    const statusClass = { completed: 'mm-role-passenger', accepted: 'mm-role-driver', cancelled: 'mm-role-danger', requested: 'mm-role-info' };
                    tbody.innerHTML = res.data.map(ride => {
                        const st = (ride.status || '').toLowerCase();
                        return `<tr>
                            <td class="mm-mono" style="color:var(--ink-muted);">#${esc(ride.ride_id)}</td>
                            <td class="fw-bold" style="color:var(--deep-navy);">${esc(ride.passenger_name)}</td>
                            <td class="fw-semibold" style="color:var(--emerald-deep);">${esc(ride.driver_name || 'N/A')}</td>
                            <td><span class="fw-semibold">${esc(ride.pickup_location).toUpperCase()}</span><i class="bi bi-arrow-right mx-2" style="color:#A3B1C2;"></i><span class="fw-semibold">${esc(ride.drop_location).toUpperCase()}</span></td>
                            <td class="mm-mono fw-bold">LKR ${parseFloat(ride.fare).toFixed(2)}</td>
                            <td><span class="mm-role ${statusClass[st] || 'mm-role-info'}">${esc(st).toUpperCase()}</span></td>
                        </tr>`;
                    }).join('') || '<tr><td colspan="6" class="text-center py-4" style="color:var(--ink-muted);">No rides found.</td></tr>';
                } else {
                    tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">Error: ${esc(res.message)}</td></tr>`;
                }
            }).catch(() => {
                document.getElementById('ridesTableBody').innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Error loading ride records.</td></tr>';
            });
        }
        document.addEventListener('DOMContentLoaded', loadAllRides);

        // Rail active state
        document.querySelectorAll('[data-rail]').forEach(link => link.addEventListener('click', () => {
            document.querySelectorAll('[data-rail]').forEach(l => l.classList.remove('active'));
            link.classList.add('active');
        }));
    </script>
</body>
</html>
