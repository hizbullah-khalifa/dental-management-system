<?php
session_start();
require_once '../backend/config/connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }

// Summary
$total_patients = $conn->query("SELECT COUNT(*) as c FROM patients")->fetch_assoc()['c'];
$total_appts = $conn->query("SELECT COUNT(*) as c FROM appointments")->fetch_assoc()['c'];
$total_revenue = $conn->query("SELECT SUM(cost) as s FROM treatments WHERE status='completed'")->fetch_assoc()['s'] ?? 0;
$pending_appts = $conn->query("SELECT COUNT(*) as c FROM appointments WHERE status='pending'")->fetch_assoc()['c'];

// Top services
$top_services = $conn->query("SELECT service, COUNT(*) as cnt FROM appointments WHERE service IS NOT NULL AND service != '' GROUP BY service ORDER BY cnt DESC LIMIT 5");

// Gender distribution
$gender_dist = $conn->query("SELECT gender, COUNT(*) as cnt FROM patients GROUP BY gender");

// Recent completed treatments with revenue
$recent_revenue = $conn->query("
    SELECT t.treatment_name, t.cost, t.treatment_date, p.name as patient_name
    FROM treatments t LEFT JOIN patients p ON t.patient_id=p.id
    WHERE t.status='completed' ORDER BY t.treatment_date DESC LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports — Zeeshan Dental</title>
    <link rel="icon" type="image/svg+xml" href="../img/denti.png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
        :root{--green:#10b981;--sidebar-w:260px;--bg:#f8fafc;--text:#0f172a;--muted:#64748b;--border:#e2e8f0}
        body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);color:var(--text)}
        .main{margin-left:var(--sidebar-w);min-height:100vh;padding:28px 32px}
        .page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;flex-wrap:wrap;gap:12px}
        .page-title h1{font-size:1.4rem;font-weight:800}
        .page-title p{color:var(--muted);font-size:0.85rem;margin-top:2px}
        .btn{display:inline-flex;align-items:center;gap:6px;padding:10px 18px;border-radius:10px;font-family:inherit;font-size:0.85rem;font-weight:600;cursor:pointer;border:none;transition:all 0.15s}
        .btn-outline{background:white;border:1px solid var(--border);color:var(--text)}
        .btn-outline:hover{border-color:var(--green);color:var(--green)}
        .summary-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px}
        .sum-card{background:white;border:1px solid var(--border);border-radius:14px;padding:20px;display:flex;align-items:center;gap:14px}
        .sum-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0}
        .sum-num{font-size:1.6rem;font-weight:800;line-height:1}
        .sum-label{font-size:0.75rem;color:var(--muted);margin-top:3px}
        .reports-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
        .card{background:white;border:1px solid var(--border);border-radius:16px;overflow:hidden}
        .card-header{padding:18px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
        .card-header h3{font-size:0.95rem;font-weight:700;display:flex;align-items:center;gap:8px}
        .card-header h3 i{color:var(--green)}
        .service-row{display:flex;align-items:center;justify-content:space-between;padding:12px 22px;border-bottom:1px solid var(--border)}
        .service-row:last-child{border-bottom:none}
        .service-bar-wrap{flex:1;margin:0 16px}
        .service-bar{height:6px;background:#e2e8f0;border-radius:99px;overflow:hidden}
        .service-fill{height:100%;background:linear-gradient(90deg,#059669,#10b981);border-radius:99px;transition:width 0.8s}
        .service-count{font-size:0.8rem;font-weight:700;color:var(--green);white-space:nowrap}
        table{width:100%;border-collapse:collapse}
        th{padding:10px 16px;text-align:left;font-size:0.72rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;background:#f8fafc;border-bottom:1px solid var(--border)}
        td{padding:12px 16px;font-size:0.875rem;border-bottom:1px solid var(--border)}
        tr:last-child td{border-bottom:none}
        tr:hover td{background:#f8fafc}
        .gender-circles{display:flex;justify-content:space-around;padding:24px}
        .gender-circle{text-align:center}
        .circle{width:80px;height:80px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.4rem;font-weight:800;margin:0 auto 8px}
        .circle-m{background:#eff6ff;color:#2563eb}
        .circle-f{background:#fdf4ff;color:#9333ea}
        .circle-o{background:#f8fafc;color:#64748b}
        @media(max-width:1100px){.reports-grid{grid-template-columns:1fr}}
        @media(max-width:800px){.summary-grid{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:768px){.main{margin-left:0;padding:80px 16px 24px}}
    </style>
</head>
<body>
<?php include '../backend/includes/sidebar.php'; ?>
<main class="main">
    <div class="page-header">
        <div class="page-title">
            <h1><i class="fas fa-file-medical" style="color:var(--green);margin-right:8px"></i>Reports</h1>
            <p>Overview of clinic performance and data</p>
        </div>
        <button class="btn btn-outline" onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
    </div>

    <div class="summary-grid">
        <div class="sum-card">
            <div class="sum-icon" style="background:#ecfdf5;color:#059669"><i class="fas fa-users"></i></div>
            <div><div class="sum-num"><?= number_format($total_patients) ?></div><div class="sum-label">Total Patients</div></div>
        </div>
        <div class="sum-card">
            <div class="sum-icon" style="background:#eff6ff;color:#2563eb"><i class="fas fa-calendar-check"></i></div>
            <div><div class="sum-num"><?= number_format($total_appts) ?></div><div class="sum-label">Total Appointments</div></div>
        </div>
        <div class="sum-card">
            <div class="sum-icon" style="background:#f5f3ff;color:#7c3aed"><i class="fas fa-money-bill-wave"></i></div>
            <div><div class="sum-num" style="font-size:1.1rem">Rs <?= number_format($total_revenue) ?></div><div class="sum-label">Total Revenue</div></div>
        </div>
        <div class="sum-card">
            <div class="sum-icon" style="background:#fffbeb;color:#d97706"><i class="fas fa-clock"></i></div>
            <div><div class="sum-num"><?= $pending_appts ?></div><div class="sum-label">Pending Appointments</div></div>
        </div>
    </div>

    <div class="reports-grid">
        <!-- Top Services -->
        <div class="card">
            <div class="card-header"><h3><i class="fas fa-star"></i> Top Services</h3></div>
            <?php
            $services = []; $top_services->data_seek(0);
            while ($s=$top_services->fetch_assoc()) $services[]=$s;
            $max = $services ? max(array_column($services,'cnt')) : 1;
            foreach ($services as $s):
                $pct = round($s['cnt']/$max*100);
            ?>
            <div class="service-row">
                <span style="font-size:0.85rem;font-weight:600;min-width:120px"><?= htmlspecialchars($s['service']) ?></span>
                <div class="service-bar-wrap">
                    <div class="service-bar"><div class="service-fill" style="width:<?= $pct ?>%"></div></div>
                </div>
                <span class="service-count"><?= $s['cnt'] ?></span>
            </div>
            <?php endforeach; ?>
            <?php if (!$services): ?><div style="padding:30px;text-align:center;color:var(--muted)">No data yet</div><?php endif; ?>
        </div>

        <!-- Patient Gender -->
        <div class="card">
            <div class="card-header"><h3><i class="fas fa-venus-mars"></i> Patient Distribution</h3></div>
            <div class="gender-circles">
                <?php
                $genders = []; $gender_dist->data_seek(0);
                while($g=$gender_dist->fetch_assoc()) $genders[$g['gender']]=$g['cnt'];
                $gmap = ['Male'=>['circle-m','♂'],'Female'=>['circle-f','♀'],'Other'=>['circle-o','⚧']];
                foreach($gmap as $label=>$info):
                    if(isset($genders[$label])):
                ?>
                <div class="gender-circle">
                    <div class="circle <?= $info[0] ?>"><?= $info[1] ?></div>
                    <div style="font-size:1.2rem;font-weight:800"><?= $genders[$label] ?></div>
                    <div style="font-size:0.75rem;color:var(--muted)"><?= $label ?></div>
                </div>
                <?php endif; endforeach; ?>
            </div>
        </div>

        <!-- Revenue Table -->
        <div class="card" style="grid-column:1/-1">
            <div class="card-header"><h3><i class="fas fa-receipt"></i> Recent Revenue (Completed Treatments)</h3></div>
            <div style="overflow-x:auto">
                <table>
                    <thead><tr><th>Patient</th><th>Treatment</th><th>Date</th><th>Amount</th></tr></thead>
                    <tbody>
                    <?php
                    $total_shown=0;
                    $recent_revenue->data_seek(0);
                    while($r=$recent_revenue->fetch_assoc()):
                        $total_shown+=$r['cost'];
                    ?>
                    <tr>
                        <td style="font-weight:600"><?= htmlspecialchars($r['patient_name']??'—') ?></td>
                        <td><?= htmlspecialchars($r['treatment_name']) ?></td>
                        <td style="color:var(--muted)"><?= $r['treatment_date']?date('d M Y',strtotime($r['treatment_date'])):'—' ?></td>
                        <td style="font-weight:700;color:#059669">Rs <?= number_format($r['cost']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <tr style="background:#f8fafc">
                        <td colspan="3" style="font-weight:700;text-align:right;padding-right:24px">Total Shown:</td>
                        <td style="font-weight:800;color:#059669;font-size:1rem">Rs <?= number_format($total_shown) ?></td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
</body>
</html>
