<?php
session_start();
require_once 'backend/config/connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

// Get stats
$total_patients = $conn->query("SELECT COUNT(*) as c FROM patients")->fetch_assoc()['c'] ?? 0;
$today_appointments = $conn->query("SELECT COUNT(*) as c FROM appointments WHERE appointment_date = CURDATE()")->fetch_assoc()['c'] ?? 0;
$total_dentists = $conn->query("SELECT COUNT(*) as c FROM staff WHERE role = 'dentist' AND is_active = 1")->fetch_assoc()['c'] ?? 0;
$month_treatments = $conn->query("SELECT COUNT(*) as c FROM treatments WHERE MONTH(treatment_date) = MONTH(CURDATE())")->fetch_assoc()['c'] ?? 0;
$pending_appointments = $conn->query("SELECT COUNT(*) as c FROM appointments WHERE status = 'pending'")->fetch_assoc()['c'] ?? 0;
$total_revenue = $conn->query("SELECT SUM(cost) as s FROM treatments WHERE status = 'completed'")->fetch_assoc()['s'] ?? 0;

// Today's appointments with patient & dentist name
$appts_today = $conn->query("
    SELECT a.*, p.name as patient_name, s.first_name, s.last_name 
    FROM appointments a 
    LEFT JOIN patients p ON a.patient_id = p.id 
    LEFT JOIN staff s ON a.dentist_id = s.id 
    WHERE a.appointment_date = CURDATE() 
    ORDER BY a.appointment_time 
    LIMIT 6
");

// Recent patients
$recent_patients = $conn->query("SELECT * FROM patients ORDER BY created_at DESC LIMIT 5");

// New patients this month
$new_this_month = $conn->query("SELECT COUNT(*) as c FROM patients WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetch_assoc()['c'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Zeeshan Dental</title>
    <link rel="icon" type="image/svg+xml" href="./img/denti.png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        :root {
            --green: #10b981; --green-dark: #059669;
            --sidebar-w: 260px; --bg: #f8fafc;
            --card: #ffffff; --text: #0f172a;
            --muted: #64748b; --border: #e2e8f0;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text); }
        .main { margin-left: var(--sidebar-w); min-height: 100vh; padding: 28px 32px; transition: margin 0.3s; }

        /* Top bar */
        .topbar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 28px; flex-wrap: wrap; gap: 12px; }
        .topbar-left h1 { font-size: 1.5rem; font-weight: 800; color: var(--text); }
        .topbar-left p { color: var(--muted); font-size: 0.875rem; margin-top: 2px; }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .date-badge { background: var(--card); border: 1px solid var(--border); padding: 8px 14px; border-radius: 10px; font-size: 0.8rem; color: var(--muted); font-weight: 500; }

        /* Stats grid */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-bottom: 24px; }
        .stat-card {
            background: var(--card); border: 1px solid var(--border);
            border-radius: 16px; padding: 22px; position: relative; overflow: hidden;
        }
        .stat-card::before {
            content: ''; position: absolute;
            top: 0; right: 0; bottom: 0;
            width: 4px;
        }
        .stat-card.blue::before { background: #3b82f6; }
        .stat-card.green::before { background: #10b981; }
        .stat-card.orange::before { background: #f59e0b; }
        .stat-card.purple::before { background: #8b5cf6; }
        .stat-card.teal::before { background: #06b6d4; }
        .stat-card.red::before { background: #ef4444; }
        .stat-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
        .stat-icon {
            width: 44px; height: 44px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
        }
        .stat-icon.blue { background: #eff6ff; color: #3b82f6; }
        .stat-icon.green { background: #ecfdf5; color: #10b981; }
        .stat-icon.orange { background: #fffbeb; color: #f59e0b; }
        .stat-icon.purple { background: #f5f3ff; color: #8b5cf6; }
        .stat-icon.teal { background: #ecfeff; color: #06b6d4; }
        .stat-icon.red { background: #fef2f2; color: #ef4444; }
        .stat-num { font-size: 2rem; font-weight: 800; color: var(--text); line-height: 1; }
        .stat-label { font-size: 0.82rem; color: var(--muted); font-weight: 500; margin-top: 4px; }
        .stat-badge { font-size: 0.72rem; font-weight: 600; padding: 3px 8px; border-radius: 20px; }
        .stat-badge.up { background: #ecfdf5; color: #059669; }
        .stat-badge.warn { background: #fffbeb; color: #d97706; }

        /* Content grid */
        .content-row { display: grid; grid-template-columns: 1fr 380px; gap: 20px; margin-bottom: 20px; }

        /* Card */
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 16px; overflow: hidden; }
        .card-header {
            padding: 18px 22px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .card-header h3 { font-size: 0.95rem; font-weight: 700; color: var(--text); display: flex; align-items: center; gap: 8px; }
        .card-header h3 i { color: var(--green); }
        .view-all { font-size: 0.78rem; color: var(--green); text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 4px; }
        .card-body { padding: 0; }

        /* Appointments table */
        .appt-row {
            display: flex; align-items: center; justify-content: space-between;
            padding: 14px 22px; border-bottom: 1px solid var(--border); transition: background 0.15s;
        }
        .appt-row:last-child { border-bottom: none; }
        .appt-row:hover { background: #f8fafc; }
        .appt-left { display: flex; align-items: center; gap: 12px; }
        .av {
            width: 38px; height: 38px; border-radius: 10px;
            background: linear-gradient(135deg, #059669, #10b981);
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 0.8rem; font-weight: 700; flex-shrink: 0;
        }
        .appt-name { font-size: 0.875rem; font-weight: 600; color: var(--text); }
        .appt-sub { font-size: 0.75rem; color: var(--muted); margin-top: 2px; }
        .appt-right { text-align: right; }
        .appt-time { font-size: 0.8rem; font-weight: 600; color: var(--text); }
        .status { display: inline-block; font-size: 0.7rem; font-weight: 600; padding: 3px 9px; border-radius: 20px; margin-top: 3px; }
        .status.confirmed { background: #ecfdf5; color: #059669; }
        .status.pending { background: #fffbeb; color: #d97706; }
        .status.completed { background: #eff6ff; color: #2563eb; }
        .status.cancelled { background: #fef2f2; color: #dc2626; }

        /* Recent patients */
        .patient-row {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 22px; border-bottom: 1px solid var(--border);
        }
        .patient-row:last-child { border-bottom: none; }
        .p-av {
            width: 36px; height: 36px; border-radius: 9px;
            background: #f1f5f9; display: flex; align-items: center;
            justify-content: center; color: var(--muted); font-size: 0.8rem; flex-shrink: 0;
        }
        .p-name { font-size: 0.84rem; font-weight: 600; color: var(--text); }
        .p-sub { font-size: 0.73rem; color: var(--muted); }
        .p-date { font-size: 0.72rem; color: var(--muted); margin-left: auto; white-space: nowrap; }

        .empty-state { padding: 40px; text-align: center; color: var(--muted); font-size: 0.875rem; }

        @media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 900px) { .content-row { grid-template-columns: 1fr; } }
        @media (max-width: 768px) {
            .main { margin-left: 0; padding: 80px 16px 24px; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
        }
        @media (max-width: 480px) { .stats-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<?php include 'backend/includes/sidebar.php'; ?>

<main class="main">
    <div class="topbar">
        <div class="topbar-left">
            <h1>Welcome back, <?= htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]) ?> 👋</h1>
            <p>Here's what's happening at your clinic today</p>
        </div>
        <div class="topbar-right">
            <div class="date-badge"><i class="fas fa-calendar" style="color:var(--green);margin-right:6px"></i><?= date('l, d M Y') ?></div>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card blue">
            <div class="stat-top">
                <div>
                    <div class="stat-num"><?= number_format($total_patients) ?></div>
                    <div class="stat-label">Total Patients</div>
                </div>
                <div class="stat-icon blue"><i class="fas fa-users"></i></div>
            </div>
            <span class="stat-badge up"><i class="fas fa-arrow-up"></i> +<?= $new_this_month ?> this month</span>
        </div>

        <div class="stat-card green">
            <div class="stat-top">
                <div>
                    <div class="stat-num"><?= $today_appointments ?></div>
                    <div class="stat-label">Today's Appointments</div>
                </div>
                <div class="stat-icon green"><i class="fas fa-calendar-check"></i></div>
            </div>
            <span class="stat-badge warn"><i class="fas fa-clock"></i> <?= $pending_appointments ?> pending</span>
        </div>

        <div class="stat-card orange">
            <div class="stat-top">
                <div>
                    <div class="stat-num"><?= $total_dentists ?></div>
                    <div class="stat-label">Active Dentists</div>
                </div>
                <div class="stat-icon orange"><i class="fas fa-user-md"></i></div>
            </div>
            <span class="stat-badge up">Available today</span>
        </div>

        <div class="stat-card purple">
            <div class="stat-top">
                <div>
                    <div class="stat-num"><?= $month_treatments ?></div>
                    <div class="stat-label">Treatments This Month</div>
                </div>
                <div class="stat-icon purple"><i class="fas fa-procedures"></i></div>
            </div>
            <span class="stat-badge up">Rs <?= number_format($total_revenue) ?> earned</span>
        </div>
    </div>

    <!-- Today's Appointments + Recent Patients -->
    <div class="content-row">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-calendar-alt"></i> Today's Appointments</h3>
                <a href="./admin/appointment.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="card-body">
                <?php if ($appts_today->num_rows > 0): ?>
                    <?php while ($appt = $appts_today->fetch_assoc()): 
                        $initials = strtoupper(substr($appt['patient_name'], 0, 1));
                    ?>
                    <div class="appt-row">
                        <div class="appt-left">
                            <div class="av"><?= $initials ?></div>
                            <div>
                                <div class="appt-name"><?= htmlspecialchars($appt['patient_name']) ?></div>
                                <div class="appt-sub"><?= htmlspecialchars($appt['service'] ?? 'General Visit') ?> — Dr. <?= htmlspecialchars($appt['first_name'] ?? 'N/A') ?></div>
                            </div>
                        </div>
                        <div class="appt-right">
                            <div class="appt-time"><?= date('h:i A', strtotime($appt['appointment_time'])) ?></div>
                            <span class="status <?= $appt['status'] ?>"><?= ucfirst($appt['status']) ?></span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state"><i class="fas fa-calendar-check" style="font-size:2rem;margin-bottom:8px;display:block;color:#d1d5db"></i>No appointments today</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-user-plus"></i> Recent Patients</h3>
                <a href="./admin/patient.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="card-body">
                <?php if ($recent_patients->num_rows > 0): ?>
                    <?php while ($p = $recent_patients->fetch_assoc()): ?>
                    <div class="patient-row">
                        <div class="p-av"><i class="fas fa-user"></i></div>
                        <div>
                            <div class="p-name"><?= htmlspecialchars($p['name']) ?></div>
                            <div class="p-sub"><?= htmlspecialchars($p['phone'] ?? '—') ?></div>
                        </div>
                        <div class="p-date"><?= date('d M', strtotime($p['created_at'])) ?></div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">No patients yet</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header"><h3><i class="fas fa-bolt"></i> Quick Actions</h3></div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1px;background:var(--border);">
            <?php
            $actions = [
                ['admin/patient.php','fa-user-plus','Add Patient','Register new patient','#ecfdf5','#059669'],
                ['admin/appointment.php','fa-calendar-plus','Book Appointment','Schedule visit','#eff6ff','#2563eb'],
                ['admin/prescription.php','fa-file-prescription','Prescription','Create new prescription','#f5f3ff','#7c3aed'],
                ['admin/treatment.php','fa-procedures','Treatment','Record treatment','#fffbeb','#d97706'],
                ['admin/reports.php','fa-file-medical','Reports','View clinic reports','#ecfeff','#0e7490'],
                ['admin/staff.php','fa-user-md','Staff','Manage staff','#fef2f2','#dc2626'],
            ];
            foreach ($actions as $a): ?>
            <a href="<?= $a[0] ?>" style="display:flex;align-items:center;gap:12px;padding:18px 22px;background:white;text-decoration:none;transition:background 0.15s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='white'">
                <div style="width:40px;height:40px;border-radius:10px;background:<?= $a[4] ?>;display:flex;align-items:center;justify-content:center;color:<?= $a[5] ?>;font-size:1rem;flex-shrink:0;">
                    <i class="fas <?= $a[1] ?>"></i>
                </div>
                <div>
                    <div style="font-size:0.85rem;font-weight:700;color:#0f172a;font-family:'Plus Jakarta Sans',sans-serif;"><?= $a[2] ?></div>
                    <div style="font-size:0.72rem;color:#64748b;"><?= $a[3] ?></div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</main>
</body>
</html>
