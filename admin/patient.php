<?php
session_start();
require_once '../backend/config/connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }

// Handle AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    if ($action === 'add') {
        $stmt = $conn->prepare("INSERT INTO patients (name, email, phone, dob, gender, blood_group, address, emergency_name, emergency_contact, medical_history, registered_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("ssssssssssi", $_POST['name'], $_POST['email'], $_POST['phone'], $_POST['dob'], $_POST['gender'], $_POST['blood_group'], $_POST['address'], $_POST['emergency_name'], $_POST['emergency_contact'], $_POST['medical_history'], $_SESSION['user_id']);
        $ok = $stmt->execute();
        echo json_encode(['success' => $ok, 'id' => $conn->insert_id]);
        exit;
    }
    if ($action === 'update') {
        $stmt = $conn->prepare("UPDATE patients SET name=?,email=?,phone=?,dob=?,gender=?,blood_group=?,address=?,emergency_name=?,emergency_contact=?,medical_history=? WHERE id=?");
        $stmt->bind_param("ssssssssssi", $_POST['name'], $_POST['email'], $_POST['phone'], $_POST['dob'], $_POST['gender'], $_POST['blood_group'], $_POST['address'], $_POST['emergency_name'], $_POST['emergency_contact'], $_POST['medical_history'], $_POST['id']);
        $ok = $stmt->execute();
        echo json_encode(['success' => $ok]);
        exit;
    }
    if ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM patients WHERE id=?");
        $stmt->bind_param("i", $_POST['id']);
        $ok = $stmt->execute();
        echo json_encode(['success' => $ok]);
        exit;
    }
    if ($action === 'get') {
        $stmt = $conn->prepare("SELECT * FROM patients WHERE id=?");
        $stmt->bind_param("i", $_POST['id']);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_assoc());
        exit;
    }
}

// Search / filter
$search = $_GET['search'] ?? '';
$where = '';
if ($search) {
    $s = $conn->real_escape_string($search);
    $where = "WHERE name LIKE '%$s%' OR phone LIKE '%$s%' OR email LIKE '%$s%'";
}
$patients = $conn->query("SELECT * FROM patients $where ORDER BY created_at DESC");
$total = $conn->query("SELECT COUNT(*) as c FROM patients")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients — Zeeshan Dental</title>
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
        .btn-sm{padding:6px 12px;font-size:0.78rem}
        .btn-outline{background:white;border:1px solid var(--border);color:var(--text)}
        .btn-outline:hover{border-color:var(--green);color:var(--green)}
        .btn-danger{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
        .btn-danger:hover{background:#dc2626;color:white}

        .toolbar{display:flex;align-items:center;gap:12px;margin-bottom:20px;flex-wrap:wrap}
        .search-box{position:relative;flex:1;min-width:200px}
        .search-box i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:0.85rem}
        .search-box input{width:100%;padding:10px 12px 10px 36px;border:1px solid var(--border);border-radius:10px;font-family:inherit;font-size:0.875rem;outline:none;background:white;transition:border 0.2s}
        .search-box input:focus{border-color:var(--green);box-shadow:0 0 0 3px rgba(16,185,129,0.1)}

        .stat-row{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:20px}
        .mini-stat{background:white;border:1px solid var(--border);border-radius:14px;padding:16px 20px;display:flex;align-items:center;gap:14px}
        .mini-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0}
        .mini-num{font-size:1.6rem;font-weight:800;line-height:1}
        .mini-label{font-size:0.75rem;color:var(--muted);margin-top:2px}

        .table-card{background:white;border:1px solid var(--border);border-radius:16px;overflow:hidden}
        .table-wrap{overflow-x:auto}
        table{width:100%;border-collapse:collapse}
        th{padding:12px 16px;text-align:left;font-size:0.75rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;background:#f8fafc;border-bottom:1px solid var(--border)}
        td{padding:14px 16px;font-size:0.875rem;border-bottom:1px solid var(--border);vertical-align:middle}
        tr:last-child td{border-bottom:none}
        tr:hover td{background:#f8fafc}
        .patient-cell{display:flex;align-items:center;gap:10px}
        .p-av{width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#059669,#10b981);display:flex;align-items:center;justify-content:center;color:white;font-size:0.8rem;font-weight:700;flex-shrink:0}
        .p-name{font-weight:600;color:var(--text)}
        .p-sub{font-size:0.75rem;color:var(--muted)}
        .badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:0.72rem;font-weight:600}
        .badge-m{background:#eff6ff;color:#2563eb}
        .badge-f{background:#fdf4ff;color:#9333ea}
        .actions{display:flex;gap:6px}

        /* Modal */
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:2000;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(4px)}
        .modal-overlay.open{display:flex}
        .modal{background:white;border-radius:20px;width:100%;max-width:580px;max-height:90vh;overflow-y:auto;animation:slideUp 0.25s ease}
        @keyframes slideUp{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
        .modal-header{padding:20px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:white;z-index:1}
        .modal-header h3{font-size:1rem;font-weight:700}
        .modal-close{width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:white;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.85rem;color:var(--muted)}
        .modal-close:hover{background:#f1f5f9}
        .modal-body{padding:24px}
        .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        .form-group{display:flex;flex-direction:column;gap:6px}
        .form-group.full{grid-column:1/-1}
        label{font-size:0.8rem;font-weight:600;color:var(--text)}
        input,select,textarea{padding:10px 12px;border:1.5px solid var(--border);border-radius:10px;font-family:inherit;font-size:0.875rem;outline:none;transition:border 0.2s;color:var(--text)}
        input:focus,select:focus,textarea:focus{border-color:var(--green);box-shadow:0 0 0 3px rgba(16,185,129,0.1)}
        textarea{resize:vertical;min-height:80px}
        .modal-footer{padding:16px 24px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px}

        .empty{padding:60px;text-align:center;color:var(--muted)}
        .empty i{font-size:2.5rem;display:block;margin-bottom:12px;color:#d1d5db}
        .empty p{font-size:0.9rem}
        .toast{position:fixed;bottom:24px;right:24px;padding:12px 20px;border-radius:12px;font-size:0.875rem;font-weight:600;z-index:9999;animation:slideUp 0.3s ease;display:none;gap:8px;align-items:center}
        .toast.success{background:#059669;color:white;display:flex}
        .toast.error{background:#dc2626;color:white;display:flex}

        @media(max-width:768px){.main{margin-left:0;padding:80px 16px 24px}.form-grid{grid-template-columns:1fr}.stat-row{grid-template-columns:1fr}}
    </style>
</head>
<body>
<?php include '../backend/includes/sidebar.php'; ?>

<main class="main">
    <div class="page-header">
        <div class="page-title">
            <h1><i class="fas fa-users" style="color:var(--green);margin-right:8px"></i>Patients</h1>
            <p>Manage all registered patients — <?= number_format($total) ?> total</p>
        </div>
        <button class="btn btn-primary" onclick="openModal()">
            <i class="fas fa-user-plus"></i> Add Patient
        </button>
    </div>

    <!-- Mini stats -->
    <div class="stat-row">
        <?php
        $this_month = $conn->query("SELECT COUNT(*) as c FROM patients WHERE MONTH(created_at)=MONTH(CURDATE())")->fetch_assoc()['c'];
        $male = $conn->query("SELECT COUNT(*) as c FROM patients WHERE gender='Male'")->fetch_assoc()['c'];
        $female = $conn->query("SELECT COUNT(*) as c FROM patients WHERE gender='Female'")->fetch_assoc()['c'];
        ?>
        <div class="mini-stat">
            <div class="mini-icon" style="background:#ecfdf5;color:#059669"><i class="fas fa-users"></i></div>
            <div><div class="mini-num"><?= $total ?></div><div class="mini-label">Total Registered</div></div>
        </div>
        <div class="mini-stat">
            <div class="mini-icon" style="background:#eff6ff;color:#2563eb"><i class="fas fa-user-plus"></i></div>
            <div><div class="mini-num"><?= $this_month ?></div><div class="mini-label">New This Month</div></div>
        </div>
        <div class="mini-stat">
            <div class="mini-icon" style="background:#fdf4ff;color:#9333ea"><i class="fas fa-venus-mars"></i></div>
            <div><div class="mini-num"><?= $male ?> / <?= $female ?></div><div class="mini-label">Male / Female</div></div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="toolbar">
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Search by name, phone or email..." value="<?= htmlspecialchars($search) ?>">
        </div>
    </div>

    <!-- Table -->
    <div class="table-card">
        <div class="table-wrap">
            <table id="patientsTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Contact</th>
                        <th>Gender</th>
                        <th>Blood</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($patients->num_rows > 0): $i = 1; while ($p = $patients->fetch_assoc()): ?>
                <tr>
                    <td style="color:var(--muted);font-size:0.78rem"><?= $i++ ?></td>
                    <td>
                        <div class="patient-cell">
                            <div class="p-av"><?= strtoupper(substr($p['name'],0,1)) ?></div>
                            <div>
                                <div class="p-name"><?= htmlspecialchars($p['name']) ?></div>
                                <div class="p-sub"><?= htmlspecialchars($p['email'] ?? '—') ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($p['phone'] ?? '—') ?></td>
                    <td><span class="badge badge-<?= strtolower(substr($p['gender']??'M',0,1)) ?>"><?= $p['gender'] ?? '—' ?></span></td>
                    <td><?= $p['blood_group'] ?? '—' ?></td>
                    <td style="color:var(--muted);font-size:0.8rem"><?= date('d M Y', strtotime($p['created_at'])) ?></td>
                    <td>
                        <div class="actions">
                            <button class="btn btn-outline btn-sm" onclick="editPatient(<?= $p['id'] ?>)"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-danger btn-sm" onclick="deletePatient(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['name'])) ?>')"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="7"><div class="empty"><i class="fas fa-users"></i><p>No patients found<?= $search ? " for \"$search\"" : '' ?></p></div></td></tr>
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
            <h3 id="modalTitle">Add New Patient</h3>
            <button class="modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="patientId">
            <div class="form-grid">
                <div class="form-group full"><label>Full Name *</label><input type="text" id="f_name" placeholder="Muhammad Ahmed" required></div>
                <div class="form-group"><label>Email</label><input type="email" id="f_email" placeholder="email@example.com"></div>
                <div class="form-group"><label>Phone</label><input type="text" id="f_phone" placeholder="+92-300-0000000"></div>
                <div class="form-group"><label>Date of Birth</label><input type="date" id="f_dob"></div>
                <div class="form-group"><label>Gender</label>
                    <select id="f_gender"><option value="">Select</option><option>Male</option><option>Female</option><option>Other</option></select>
                </div>
                <div class="form-group"><label>Blood Group</label>
                    <select id="f_blood"><option value="">Select</option><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>O+</option><option>O-</option><option>AB+</option><option>AB-</option></select>
                </div>
                <div class="form-group full"><label>Address</label><input type="text" id="f_address" placeholder="House #, Street, City"></div>
                <div class="form-group"><label>Emergency Contact Name</label><input type="text" id="f_ename" placeholder="Ali Khan"></div>
                <div class="form-group"><label>Emergency Phone</label><input type="text" id="f_ephone" placeholder="+92-300-0000000"></div>
                <div class="form-group full"><label>Medical History / Notes</label><textarea id="f_history" placeholder="Any allergies, chronic conditions..."></textarea></div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
            <button class="btn btn-primary" onclick="savePatient()"><i class="fas fa-save"></i> <span id="saveLabel">Save Patient</span></button>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
let editingId = null;

function openModal(reset=true) {
    if (reset) {
        editingId = null;
        document.getElementById('modalTitle').textContent = 'Add New Patient';
        document.getElementById('saveLabel').textContent = 'Save Patient';
        ['name','email','phone','dob','gender','blood','address','ename','ephone','history'].forEach(f => {
            const el = document.getElementById('f_'+f);
            if (el) el.value = '';
        });
    }
    document.getElementById('modalOverlay').classList.add('open');
}
function closeModal() { document.getElementById('modalOverlay').classList.remove('open'); }

function editPatient(id) {
    const fd = new FormData(); fd.append('action','get'); fd.append('id', id);
    fetch('', {method:'POST', body:fd})
    .then(r=>r.json()).then(p => {
        editingId = p.id;
        document.getElementById('modalTitle').textContent = 'Edit Patient';
        document.getElementById('saveLabel').textContent = 'Update Patient';
        document.getElementById('f_name').value = p.name||'';
        document.getElementById('f_email').value = p.email||'';
        document.getElementById('f_phone').value = p.phone||'';
        document.getElementById('f_dob').value = p.dob||'';
        document.getElementById('f_gender').value = p.gender||'';
        document.getElementById('f_blood').value = p.blood_group||'';
        document.getElementById('f_address').value = p.address||'';
        document.getElementById('f_ename').value = p.emergency_name||'';
        document.getElementById('f_ephone').value = p.emergency_contact||'';
        document.getElementById('f_history').value = p.medical_history||'';
        openModal(false);
    });
}

function savePatient() {
    const name = document.getElementById('f_name').value.trim();
    if (!name) { showToast('Name is required','error'); return; }
    const fd = new FormData();
    fd.append('action', editingId ? 'update' : 'add');
    if (editingId) fd.append('id', editingId);
    fd.append('name', name);
    fd.append('email', document.getElementById('f_email').value);
    fd.append('phone', document.getElementById('f_phone').value);
    fd.append('dob', document.getElementById('f_dob').value);
    fd.append('gender', document.getElementById('f_gender').value);
    fd.append('blood_group', document.getElementById('f_blood').value);
    fd.append('address', document.getElementById('f_address').value);
    fd.append('emergency_name', document.getElementById('f_ename').value);
    fd.append('emergency_contact', document.getElementById('f_ephone').value);
    fd.append('medical_history', document.getElementById('f_history').value);
    fetch('', {method:'POST', body:fd})
    .then(r=>r.json()).then(res => {
        if (res.success) { showToast(editingId ? 'Patient updated!' : 'Patient added!','success'); closeModal(); setTimeout(()=>location.reload(),800); }
        else showToast('Error saving patient','error');
    });
}

function deletePatient(id, name) {
    if (!confirm('Delete patient "' + name + '"? This cannot be undone.')) return;
    const fd = new FormData(); fd.append('action','delete'); fd.append('id',id);
    fetch('', {method:'POST', body:fd})
    .then(r=>r.json()).then(res => {
        if (res.success) { showToast('Patient deleted','success'); setTimeout(()=>location.reload(),800); }
        else showToast('Error deleting patient','error');
    });
}

function showToast(msg, type) {
    const t = document.getElementById('toast');
    t.textContent = msg; t.className = 'toast ' + type;
    setTimeout(() => t.className = 'toast', 3000);
}

// Live search
document.getElementById('searchInput').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#patientsTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>
</body>
</html>
