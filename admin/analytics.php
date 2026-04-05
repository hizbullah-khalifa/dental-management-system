<?php
session_start();
require_once '../backend/config/connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }

// Monthly patients for chart (last 6 months)
$monthly_patients = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $label = date('M', strtotime("-$i months"));
    $count = $conn->query("SELECT COUNT(*) as c FROM patients WHERE DATE_FORMAT(created_at,'%Y-%m')='$month'")->fetch_assoc()['c'];
    $monthly_patients[] = ['label' => $label, 'count' => (int)$count];
}

// Monthly appointments
$monthly_appts = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $label = date('M', strtotime("-$i months"));
    $count = $conn->query("SELECT COUNT(*) as c FROM appointments WHERE DATE_FORMAT(appointment_date,'%Y-%m')='$month'")->fetch_assoc()['c'];
    $monthly_appts[] = ['label' => $label, 'count' => (int)$count];
}

// Summary stats
$total_patients = $conn->query("SELECT COUNT(*) as c FROM patients")->fetch_assoc()['c'];
$total_appts = $conn->query("SELECT COUNT(*) as c FROM appointments")->fetch_assoc()['c'];
$total_revenue = $conn->query("SELECT SUM(cost) as s FROM treatments WHERE status='completed'")->fetch_assoc()['s'] ?? 0;
$completion_rate = $total_appts > 0 ? round($conn->query("SELECT COUNT(*) as c FROM appointments WHERE status='completed'")->fetch_assoc()['c'] / $total_appts * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics — Zeeshan Dental</title>
    <link rel="icon" type="image/svg+xml" href="../img/denti.png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
    <style>
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
        :root{--green:#10b981;--sidebar-w:260px;--bg:#f8fafc;--text:#0f172a;--muted:#64748b;--border:#e2e8f0}
        body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);color:var(--text)}
        .main{margin-left:var(--sidebar-w);min-height:100vh;padding:28px 32px}
        .page-header{margin-bottom:28px}
        .page-header h1{font-size:1.4rem;font-weight:800}
        .page-header p{color:var(--muted);font-size:0.85rem;margin-top:2px}
        .kpi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-bottom:24px}
        .kpi{background:white;border:1px solid var(--border);border-radius:16px;padding:22px;text-align:center}
        .kpi-num{font-size:2.2rem;font-weight:800;margin-bottom:4px}
        .kpi-label{font-size:0.8rem;color:var(--muted);font-weight:500}
        .kpi-icon{width:48px;height:48px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;margin:0 auto 12px}
        .charts-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
        .chart-card{background:white;border:1px solid var(--border);border-radius:16px;padding:24px}
        .chart-card h3{font-size:0.95rem;font-weight:700;margin-bottom:20px;display:flex;align-items:center;gap:8px}
        .chart-card h3 i{color:var(--green)}
        @media(max-width:1100px){.charts-grid{grid-template-columns:1fr}}
        @media(max-width:800px){.kpi-grid{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:768px){.main{margin-left:0;padding:80px 16px 24px}}
        @media(max-width:480px){.kpi-grid{grid-template-columns:1fr 1fr}}
    </style>
</head>
<body>
<?php include '../backend/includes/sidebar.php'; ?>
<main class="main">
    <div class="page-header">
        <h1><i class="fas fa-chart-line" style="color:var(--green);margin-right:8px"></i>Analytics</h1>
        <p>Clinic performance insights and statistics</p>
    </div>

    <div class="kpi-grid">
        <div class="kpi">
            <div class="kpi-icon" style="background:#ecfdf5;color:#059669"><i class="fas fa-users"></i></div>
            <div class="kpi-num" style="color:#059669"><?= number_format($total_patients) ?></div>
            <div class="kpi-label">Total Patients</div>
        </div>
        <div class="kpi">
            <div class="kpi-icon" style="background:#eff6ff;color:#2563eb"><i class="fas fa-calendar-check"></i></div>
            <div class="kpi-num" style="color:#2563eb"><?= number_format($total_appts) ?></div>
            <div class="kpi-label">Total Appointments</div>
        </div>
        <div class="kpi">
            <div class="kpi-icon" style="background:#f5f3ff;color:#7c3aed"><i class="fas fa-rupee-sign"></i></div>
            <div class="kpi-num" style="color:#7c3aed">Rs <?= number_format($total_revenue) ?></div>
            <div class="kpi-label">Total Revenue</div>
        </div>
        <div class="kpi">
            <div class="kpi-icon" style="background:#fffbeb;color:#d97706"><i class="fas fa-percent"></i></div>
            <div class="kpi-num" style="color:#d97706"><?= $completion_rate ?>%</div>
            <div class="kpi-label">Completion Rate</div>
        </div>
    </div>

    <div class="charts-grid">
        <div class="chart-card">
            <h3><i class="fas fa-users"></i> Patient Registrations (Last 6 Months)</h3>
            <canvas id="patientsChart" height="220"></canvas>
        </div>
        <div class="chart-card">
            <h3><i class="fas fa-calendar"></i> Appointments (Last 6 Months)</h3>
            <canvas id="apptsChart" height="220"></canvas>
        </div>
    </div>
</main>

<script>
const patientData = <?= json_encode($monthly_patients) ?>;
const apptData = <?= json_encode($monthly_appts) ?>;

const chartDefaults = {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
        y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { font: { family: 'Plus Jakarta Sans', size: 11 } } },
        x: { grid: { display: false }, ticks: { font: { family: 'Plus Jakarta Sans', size: 11 } } }
    }
};

new Chart(document.getElementById('patientsChart'), {
    type: 'bar',
    data: {
        labels: patientData.map(d => d.label),
        datasets: [{
            data: patientData.map(d => d.count),
            backgroundColor: 'rgba(16,185,129,0.15)',
            borderColor: '#10b981', borderWidth: 2,
            borderRadius: 8, borderSkipped: false
        }]
    },
    options: { ...chartDefaults, plugins: { ...chartDefaults.plugins } }
});

new Chart(document.getElementById('apptsChart'), {
    type: 'line',
    data: {
        labels: apptData.map(d => d.label),
        datasets: [{
            data: apptData.map(d => d.count),
            borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,0.08)',
            borderWidth: 2.5, fill: true, tension: 0.4,
            pointBackgroundColor: '#2563eb', pointRadius: 4
        }]
    },
    options: chartDefaults
});
</script>
</body>
</html>
