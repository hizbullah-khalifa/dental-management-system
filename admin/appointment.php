<?php
session_start();
require_once '../backend/config/connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    if ($action === 'add') {
        $stmt = $conn->prepare("INSERT INTO appointments (patient_id,dentist_id,appointment_date,appointment_time,service,notes,status) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param("iissss", $_POST['patient_id'], $_POST['dentist_id'], $_POST['date'], $_POST['time'], $_POST['service'], $_POST['notes'], $_POST['status']);
        // fix: bind status properly
        $pid = (int)$_POST['patient_id']; $did = (int)$_POST['dentist_id'];
        $date = $_POST['date']; $time = $_POST['time']; $svc = $_POST['service']; $notes = $_POST['notes']; $status = $_POST['status'] ?: 'pending';
        $stmt = $conn->prepare("INSERT INTO appointments (patient_id,dentist_id,appointment_date,appointment_time,service,notes,status) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param("iisssss", $pid, $did, $date, $time, $svc, $notes, $status);
        $ok = $stmt->execute();
        echo json_encode(['success'=>$ok]);
        exit;
    }
    if ($action === 'update_status') {
        $stmt = $conn->prepare("UPDATE appointments SET status=? WHERE id=?");
        $stmt->bind_param("si", $_POST['status'], $_POST['id']);
        echo json_encode(['success'=>$stmt->execute()]);
        exit;
    }
    if ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM appointments WHERE id=?");
        $stmt->bind_param("i", $_POST['id']);
        echo json_encode(['success'=>$stmt->execute()]);
        exit;
    }
}

$filter = $_GET['filter'] ?? 'all';
$where = $filter === 'today' ? "WHERE a.appointment_date = CURDATE()" : ($filter === 'upcoming' ? "WHERE a.appointment_date >= CURDATE()" : "");

$appointments = $conn->query("
    SELECT a.*, p.name as patient_name, s.first_name, s.last_name 
    FROM appointments a 
    LEFT JOIN patients p ON a.patient_id = p.id 
    LEFT JOIN staff s ON a.dentist_id = s.id 
    $where ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$patients_list = $conn->query("SELECT id, name FROM patients ORDER BY name");
$dentists_list = $conn->query("SELECT id, first_name, last_name FROM staff WHERE role='dentist' AND is_active=1");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments — Zeeshan Dental</title>
    <link rel="icon" type="image/svg+xml" href="../img/denti.png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
        :root{--green:#10b981;--green-dark:#059669;--sidebar-w:260px;--bg:#f8fafc;--card:#fff;--text:#0f172a;--muted:#64748b;--border:#e2e8f0}
        body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);color:var(--text)}
        .main{margin-left:var(--sidebar-w);min-height:100vh;padding:28px 32px}
        .page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px}
        .page-title h1{font-size:1.4rem;font-weight:800}
        .page-title p{color:var(--muted);font-size:0.85rem;margin-top:2px}
        .btn{display:inline-flex;align-items:center;gap:6px;padding:10px 18px;border-radius:10px;font-family:inherit;font-size:0.85rem;font-weight:600;cursor:pointer;border:none;transition:all 0.15s;text-decoration:none}
        .btn-primary{background:linear-gradient(135deg,#059669,#10b981);color:white}
        .btn-primary:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(16,185,129,0.4)}
        .btn-sm{padding:6px 10px;font-size:0.75rem}
        .btn-outline{background:white;border:1px solid var(--border);color:var(--text)}
        .btn-danger{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
        .filter-tabs{display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap}
        .filter-tab{padding:7px 16px;border-radius:20px;font-size:0.8rem;font-weight:600;text-decoration:none;border:1.5px solid var(--border);color:var(--muted);background:white;transition:all 0.15s}
        .filter-tab.active{background:var(--green);color:white;border-color:var(--green)}
        .table-card{background:white;border:1px solid var(--border);border-radius:16px;overflow:hidden}
        .table-wrap{overflow-x:auto}
        table{width:100%;border-collapse:collapse}
        th{padding:12px 16px;text-align:left;font-size:0.75rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;background:#f8fafc;border-bottom:1px solid var(--border)}
        td{padding:14px 16px;font-size:0.875rem;border-bottom:1px solid var(--border);vertical-align:middle}
        tr:last-child td{border-bottom:none}
        tr:hover td{background:#f8fafc}
        .badge{display:inline-block;padding:4px 10px;border-radius:20px;font-size:0.72rem;font-weight:600}
        .badge-confirmed{background:#ecfdf5;color:#059669}
        .badge-pending{background:#fffbeb;color:#d97706}
        .badge-completed{background:#eff6ff;color:#2563eb}
        .badge-cancelled{background:#fef2f2;color:#dc2626}
        .actions{display:flex;gap:6px;align-items:center}
        .status-select{padding:5px 8px;border:1px solid var(--border);border-radius:8px;font-family:inherit;font-size:0.75rem;cursor:pointer;outline:none}
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:2000;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(4px)}
        .modal-overlay.open{display:flex}
        .modal{background:white;border-radius:20px;width:100%;max-width:540px;animation:slideUp 0.25s ease}
        @keyframes slideUp{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
        .modal-header{padding:20px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
        .modal-header h3{font-size:1rem;font-weight:700}
        .modal-close{width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:white;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.85rem;color:var(--muted)}
        .modal-body{padding:24px;display:grid;grid-template-columns:1fr 1fr;gap:16px}
        .form-group{display:flex;flex-direction:column;gap:6px}
        .form-group.full{grid-column:1/-1}
        label{font-size:0.8rem;font-weight:600;color:var(--text)}
        input,select,textarea{padding:10px 12px;border:1.5px solid var(--border);border-radius:10px;font-family:inherit;font-size:0.875rem;outline:none;transition:border 0.2s}
        input:focus,select:focus,textarea:focus{border-color:var(--green);box-shadow:0 0 0 3px rgba(16,185,129,0.1)}
        .modal-footer{padding:16px 24px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px}
        .empty{padding:60px;text-align:center;color:var(--muted)}
        .empty i{font-size:2.5rem;display:block;margin-bottom:12px;color:#d1d5db}
        .toast{position:fixed;bottom:24px;right:24px;padding:12px 20px;border-radius:12px;font-size:0.875rem;font-weight:600;z-index:9999;display:none;gap:8px;align-items:center}
        .toast.success{background:#059669;color:white;display:flex}
        .toast.error{background:#dc2626;color:white;display:flex}
        @media(max-width:768px){.main{margin-left:0;padding:80px 16px 24px}.modal-body{grid-template-columns:1fr}}
    </style>
</head>
<body>
<?php include '../backend/includes/sidebar.php'; ?>
<main class="main">
    <div class="page-header">
        <div class="page-title">
            <h1><i class="fas fa-calendar-check" style="color:var(--green);margin-right:8px"></i>Appointments</h1>
            <p>Schedule and manage patient appointments</p>
        </div>
        <button class="btn btn-primary" onclick="document.getElementById('modalOverlay').classList.add('open')">
            <i class="fas fa-calendar-plus"></i> Book Appointment
        </button>
    </div>

    <div class="filter-tabs">
        <a href="?filter=all" class="filter-tab <?= $filter==='all'?'active':'' ?>">All</a>
        <a href="?filter=today" class="filter-tab <?= $filter==='today'?'active':'' ?>">Today</a>
        <a href="?filter=upcoming" class="filter-tab <?= $filter==='upcoming'?'active':'' ?>">Upcoming</a>
    </div>

    <div class="table-card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Patient</th><th>Dentist</th><th>Date & Time</th><th>Service</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if ($appointments->num_rows > 0): $i=1; while ($a = $appointments->fetch_assoc()): ?>
                <tr>
                    <td style="color:var(--muted);font-size:0.78rem"><?= $i++ ?></td>
                    <td style="font-weight:600"><?= htmlspecialchars($a['patient_name'] ?? '—') ?></td>
                    <td style="color:var(--muted)">Dr. <?= htmlspecialchars(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? '')) ?></td>
                    <td>
                        <div style="font-weight:600;font-size:0.85rem"><?= date('d M Y', strtotime($a['appointment_date'])) ?></div>
                        <div style="color:var(--muted);font-size:0.75rem"><?= date('h:i A', strtotime($a['appointment_time'])) ?></div>
                    </td>
                    <td><?= htmlspecialchars($a['service'] ?? '—') ?></td>
                    <td>
                        <select class="status-select" onchange="updateStatus(<?= $a['id'] ?>, this.value)">
                            <?php foreach (['pending','confirmed','completed','cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $a['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <div class="actions">
                            <button class="btn btn-danger btn-sm" onclick="deleteAppt(<?= $a['id'] ?>)"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="7"><div class="empty"><i class="fas fa-calendar"></i><p>No appointments found</p></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- Modal -->
<div class="modal-overlay" id="modalOverlay">
    <div class="modal">
        <div class="modal-header">
            <h3>Book New Appointment</h3>
            <button class="modal-close" onclick="document.getElementById('modalOverlay').classList.remove('open')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="form-group full">
                <label>Patient *</label>
                <select id="f_patient">
                    <option value="">Select Patient</option>
                    <?php $patients_list->data_seek(0); while ($p = $patients_list->fetch_assoc()): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group full">
                <label>Dentist</label>
                <select id="f_dentist">
                    <option value="">Select Dentist</option>
                    <?php $dentists_list->data_seek(0); while ($d = $dentists_list->fetch_assoc()): ?>
                    <option value="<?= $d['id'] ?>">Dr. <?= htmlspecialchars($d['first_name'].' '.$d['last_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group"><label>Date *</label><input type="date" id="f_date" min="<?= date('Y-m-d') ?>"></div>
            <div class="form-group"><label>Time *</label><input type="time" id="f_time"></div>
            <div class="form-group full"><label>Service</label><input type="text" id="f_service" placeholder="e.g. Teeth Cleaning, Root Canal..."></div>
            <div class="form-group full"><label>Notes</label><textarea id="f_notes" placeholder="Additional notes..."></textarea></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="document.getElementById('modalOverlay').classList.remove('open')">Cancel</button>
            <button class="btn btn-primary" onclick="bookAppt()"><i class="fas fa-calendar-plus"></i> Book Appointment</button>
        </div>
    </div>
</div>
<div class="toast" id="toast"></div>

<script>
function bookAppt() {
    const pid = document.getElementById('f_patient').value;
    const date = document.getElementById('f_date').value;
    const time = document.getElementById('f_time').value;
    if (!pid || !date || !time) { showToast('Patient, date & time required','error'); return; }
    const fd = new FormData();
    fd.append('action','add'); fd.append('patient_id',pid);
    fd.append('dentist_id', document.getElementById('f_dentist').value);
    fd.append('date',date); fd.append('time',time);
    fd.append('service', document.getElementById('f_service').value);
    fd.append('notes', document.getElementById('f_notes').value);
    fd.append('status','pending');
    fetch('', {method:'POST',body:fd}).then(r=>r.json()).then(res => {
        if (res.success) { showToast('Appointment booked!','success'); setTimeout(()=>location.reload(),800); }
        else showToast('Error booking appointment','error');
    });
}
function updateStatus(id, status) {
    const fd = new FormData(); fd.append('action','update_status'); fd.append('id',id); fd.append('status',status);
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res => showToast(res.success?'Status updated':'Error','success'));
}
function deleteAppt(id) {
    if (!confirm('Delete this appointment?')) return;
    const fd = new FormData(); fd.append('action','delete'); fd.append('id',id);
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res => {
        if (res.success) { showToast('Deleted','success'); setTimeout(()=>location.reload(),800); }
    });
}
function showToast(msg, type) {
    const t = document.getElementById('toast'); t.textContent=msg; t.className='toast '+type;
    setTimeout(()=>t.className='toast',3000);
}
</script>
</body>
</html>
