<?php
$current_page = basename($_SERVER['PHP_SELF']);
$base = (strpos($current_page, 'admin') !== false || dirname($_SERVER['PHP_SELF']) === '/admin') ? '../' : './';
// Determine base path
$in_admin = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
$base = $in_admin ? '../' : './';
?>
<style>
:root {
    --sidebar-w: 260px;
    --green: #10b981;
    --green-dark: #059669;
    --teal: #0d9488;
    --sidebar-bg: #0a2e1f;
    --sidebar-text: rgba(255,255,255,0.75);
    --sidebar-active: rgba(16,185,129,0.15);
    --sidebar-hover: rgba(255,255,255,0.06);
}
.sidebar {
    position: fixed; left: 0; top: 0;
    height: 100vh; width: var(--sidebar-w);
    background: var(--sidebar-bg);
    display: flex; flex-direction: column;
    z-index: 1000;
    transition: transform 0.3s ease;
}
.sidebar-brand {
    padding: 24px 20px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
    display: flex; align-items: center; gap: 12px;
}
.brand-icon {
    width: 42px; height: 42px;
    background: linear-gradient(135deg, #059669, #10b981);
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem; color: white; flex-shrink: 0;
}
.brand-text h2 {
    color: white; font-size: 0.95rem; font-weight: 700; line-height: 1.2;
    font-family: 'Plus Jakarta Sans', sans-serif;
}
.brand-text p { color: rgba(255,255,255,0.5); font-size: 0.72rem; }
.sidebar-nav { flex: 1; padding: 16px 12px; overflow-y: auto; }
.nav-section { margin-bottom: 24px; }
.nav-label {
    color: rgba(255,255,255,0.3); font-size: 0.65rem; font-weight: 700;
    letter-spacing: 1.5px; text-transform: uppercase;
    padding: 0 8px; margin-bottom: 8px;
    font-family: 'Plus Jakarta Sans', sans-serif;
}
.nav-item a {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 12px; border-radius: 10px;
    color: var(--sidebar-text); text-decoration: none;
    font-size: 0.875rem; font-weight: 500;
    transition: all 0.15s; margin-bottom: 2px;
    font-family: 'Plus Jakarta Sans', sans-serif;
}
.nav-item a:hover { background: var(--sidebar-hover); color: white; }
.nav-item a.active {
    background: var(--sidebar-active);
    color: var(--green); font-weight: 600;
    border-left: 3px solid var(--green);
}
.nav-item a i { width: 18px; text-align: center; font-size: 0.9rem; flex-shrink: 0; }
.sidebar-user {
    padding: 16px 20px;
    border-top: 1px solid rgba(255,255,255,0.08);
    display: flex; align-items: center; gap: 10px;
}
.user-av {
    width: 36px; height: 36px;
    background: linear-gradient(135deg, #059669, #10b981);
    border-radius: 10px; display: flex; align-items: center;
    justify-content: center; color: white; font-size: 0.8rem;
    font-weight: 700; flex-shrink: 0;
    font-family: 'Plus Jakarta Sans', sans-serif;
}
.user-info-side { flex: 1; min-width: 0; }
.user-info-side strong {
    display: block; color: white; font-size: 0.8rem;
    font-weight: 600; white-space: nowrap; overflow: hidden;
    text-overflow: ellipsis; font-family: 'Plus Jakarta Sans', sans-serif;
}
.user-info-side span { color: rgba(255,255,255,0.4); font-size: 0.7rem; }
.logout-link {
    color: rgba(255,255,255,0.4); text-decoration: none;
    font-size: 0.85rem; transition: color 0.15s;
}
.logout-link:hover { color: #ef4444; }

/* Mobile hamburger */
.sidebar-toggle {
    display: none;
    position: fixed; top: 16px; left: 16px;
    z-index: 1100; background: var(--green);
    border: none; border-radius: 10px;
    width: 42px; height: 42px; cursor: pointer;
    color: white; font-size: 1rem;
    box-shadow: 0 4px 12px rgba(16,185,129,0.4);
}
.sidebar-overlay {
    display: none;
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 999; backdrop-filter: blur(2px);
}

@media (max-width: 768px) {
    .sidebar { transform: translateX(-100%); }
    .sidebar.open { transform: translateX(0); }
    .sidebar-toggle { display: flex; align-items: center; justify-content: center; }
    .sidebar-overlay.show { display: block; }
}
</style>

<button class="sidebar-toggle" onclick="toggleSidebar()" id="sidebarToggle">
    <i class="fas fa-bars"></i>
</button>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-tooth"></i></div>
        <div class="brand-text">
            <h2>Zeeshan Dental</h2>
            <p>Management System</p>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-label">Main</div>
            <div class="nav-item">
                <a href="<?= $base ?>dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fas fa-th-large"></i> Dashboard
                </a>
            </div>
        </div>
        <div class="nav-section">
            <div class="nav-label">Management</div>
            <div class="nav-item">
                <a href="<?= $base ?>admin/patient.php" class="<?= $current_page === 'patient.php' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i> Patients
                </a>
            </div>
            <div class="nav-item">
                <a href="<?= $base ?>admin/staff.php" class="<?= $current_page === 'staff.php' ? 'active' : '' ?>">
                    <i class="fas fa-user-md"></i> Staff & Dentists
                </a>
            </div>
            <div class="nav-item">
                <a href="<?= $base ?>admin/appointment.php" class="<?= $current_page === 'appointment.php' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-check"></i> Appointments
                </a>
            </div>
            <div class="nav-item">
                <a href="<?= $base ?>admin/treatment.php" class="<?= $current_page === 'treatment.php' ? 'active' : '' ?>">
                    <i class="fas fa-procedures"></i> Treatments
                </a>
            </div>
            <div class="nav-item">
                <a href="<?= $base ?>admin/prescription.php" class="<?= $current_page === 'prescription.php' ? 'active' : '' ?>">
                    <i class="fas fa-file-prescription"></i> Prescriptions
                </a>
            </div>
        </div>
        <div class="nav-section">
            <div class="nav-label">Insights</div>
            <div class="nav-item">
                <a href="<?= $base ?>admin/reports.php" class="<?= $current_page === 'reports.php' ? 'active' : '' ?>">
                    <i class="fas fa-file-medical"></i> Reports
                </a>
            </div>
            <div class="nav-item">
                <a href="<?= $base ?>admin/analytics.php" class="<?= $current_page === 'analytics.php' ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i> Analytics
                </a>
            </div>
        </div>
    </nav>

    <div class="sidebar-user">
        <?php
        $initials = strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1) . substr(strrchr($_SESSION['user_name'] ?? 'A', ' '), 1, 1));
        ?>
        <div class="user-av"><?= $initials ?></div>
        <div class="user-info-side">
            <strong><?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?></strong>
            <span><?= ucfirst($_SESSION['user_role'] ?? 'staff') ?></span>
        </div>
        <a href="<?= $base ?>logout.php" class="logout-link" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</aside>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('show');
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
}
</script>
