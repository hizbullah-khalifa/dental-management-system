<?php
session_start();
require_once '../backend/config/connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'add') {
        $hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO staff (first_name,last_name,email,password,role,phone,specialization) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param("sssssss", $_POST['first_name'], $_POST['last_name'], $_POST['email'], $hashed, $_POST['role'], $_POST['phone'], $_POST['specialization']);
        $ok = $stmt->execute();
        echo json_encode(['success'=>$ok, 'error'=>$stmt->error]);
        exit;
    }
    if ($_POST['action'] === 'toggle') {
        $stmt = $conn->prepare("UPDATE staff SET is_active = NOT is_active WHERE id=?");
        $stmt->bind_param("i", $_POST['id']);
        echo json_encode(['success'=>$stmt->execute()]);
        exit;
    }
    if ($_POST['action'] === 'delete') {
        $stmt = $conn->prepare("DELETE FROM staff WHERE id=? AND id != ?");
        $stmt->bind_param("ii", $_POST['id'], $_SESSION['user_id']);
        echo json_encode(['success'=>$stmt->execute()]);
        exit;
    }
}
$staff = $conn->query("SELECT * FROM staff ORDER BY role, first_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff — Zeeshan Dental</title>
    <link rel="icon" type="image/svg+xml" href="../img/denti.png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
        :root{--green:#10b981;--sidebar-w:260px;--bg:#f8fafc;--text:#0f172a;--muted:#64748b;--border:#e2e8f0}
        body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);color:var(--text)}
        .main{margin-left:var(--sidebar-w);min-height:100vh;padding:28px 32px}
        .page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px}
        .page-title h1{font-size:1.4rem;font-weight:800}
        .page-title p{color:var(--muted);font-size:0.85rem;margin-top:2px}
        .btn{display:inline-flex;align-items:center;gap:6px;padding:10px 18px;border-radius:10px;font-family:inherit;font-size:0.85rem;font-weight:600;cursor:pointer;border:none;transition:all 0.15s}
        .btn-primary{background:linear-gradient(135deg,#059669,#10b981);color:white}
        .btn-primary:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(16,185,129,0.4)}
        .btn-sm{padding:6px 10px;font-size:0.75rem}
        .btn-outline{background:white;border:1px solid var(--border);color:var(--text)}
        .btn-danger{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
        .staff-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:18px}
        .staff-card{background:white;border:1px solid var(--border);border-radius:16px;padding:24px;transition:box-shadow 0.2s}
        .staff-card:hover{box-shadow:0 4px 20px rgba(0,0,0,0.08)}
        .sc-top{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:16px}
        .sc-av{width:52px;height:52px;border-radius:14px;background:linear-gradient(135deg,#059669,#10b981);display:flex;align-items:center;justify-content:center;color:white;font-size:1.2rem;font-weight:700}
        .sc-badge{padding:4px 10px;border-radius:20px;font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px}
        .badge-admin{background:#fef3c7;color:#d97706}
        .badge-dentist{background:#ecfdf5;color:#059669}
        .badge-receptionist{background:#eff6ff;color:#2563eb}
        .sc-name{font-size:1rem;font-weight:700;margin-bottom:2px}
        .sc-spec{font-size:0.8rem;color:var(--muted)}
        .sc-meta{margin-top:12px;padding-top:12px;border-top:1px solid var(--border)}
        .sc-meta-row{display:flex;align-items:center;gap:8px;font-size:0.8rem;color:var(--muted);margin-bottom:6px}
        .sc-meta-row i{color:var(--green);width:14px}
        .sc-actions{display:flex;gap:8px;margin-top:14px}
        .inactive-overlay{opacity:0.5}
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:2000;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(4px)}
        .modal-overlay.open{display:flex}
        .modal{background:white;border-radius:20px;width:100%;max-width:500px;animation:slideUp 0.25s ease}
        @keyframes slideUp{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
        .modal-header{padding:20px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
        .modal-header h3{font-size:1rem;font-weight:700}
        .modal-close{width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:white;cursor:pointer;display:flex;align-items:center;justify-content:center;color:var(--muted)}
        .modal-body{padding:24px;display:grid;grid-template-columns:1fr 1fr;gap:14px}
        .form-group{display:flex;flex-direction:column;gap:6px}
        .form-group.full{grid-column:1/-1}
        label{font-size:0.8rem;font-weight:600}
        input,select{padding:10px 12px;border:1.5px solid var(--border);border-radius:10px;font-family:inherit;font-size:0.875rem;outline:none;transition:border 0.2s}
        input:focus,select:focus{border-color:var(--green);box-shadow:0 0 0 3px rgba(16,185,129,0.1)}
        .modal-footer{padding:16px 24px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px}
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
            <h1><i class="fas fa-user-md" style="color:var(--green);margin-right:8px"></i>Staff & Dentists</h1>
            <p>Manage clinic staff members and roles</p>
        </div>
        <button class="btn btn-primary" onclick="document.getElementById('modalOverlay').classList.add('open')">
            <i class="fas fa-user-plus"></i> Add Staff
        </button>
    </div>

    <div class="staff-grid">
        <?php $staff->data_seek(0); while ($s = $staff->fetch_assoc()): 
            $initials = strtoupper(substr($s['first_name'],0,1).substr($s['last_name'],0,1));
        ?>
        <div class="staff-card <?= !$s['is_active']?'inactive-overlay':'' ?>">
            <div class="sc-top">
                <div class="sc-av"><?= $initials ?></div>
                <span class="sc-badge badge-<?= $s['role'] ?>"><?= ucfirst($s['role']) ?></span>
            </div>
            <div class="sc-name"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></div>
            <div class="sc-spec"><?= htmlspecialchars($s['specialization'] ?? 'General Staff') ?></div>
            <div class="sc-meta">
                <div class="sc-meta-row"><i class="fas fa-envelope"></i><?= htmlspecialchars($s['email']) ?></div>
                <?php if ($s['phone']): ?>
                <div class="sc-meta-row"><i class="fas fa-phone"></i><?= htmlspecialchars($s['phone']) ?></div>
                <?php endif; ?>
                <div class="sc-meta-row"><i class="fas fa-circle" style="color:<?= $s['is_active']?'#10b981':'#ef4444' ?>"></i><?= $s['is_active']?'Active':'Inactive' ?></div>
            </div>
            <?php if ($s['id'] != $_SESSION['user_id']): ?>
            <div class="sc-actions">
                <button class="btn btn-outline btn-sm" onclick="toggleStaff(<?= $s['id'] ?>)" style="flex:1">
                    <i class="fas fa-<?= $s['is_active']?'ban':'check' ?>"></i> <?= $s['is_active']?'Deactivate':'Activate' ?>
                </button>
                <button class="btn btn-danger btn-sm" onclick="deleteStaff(<?= $s['id'] ?>, '<?= htmlspecialchars(addslashes($s['first_name'])) ?>')"><i class="fas fa-trash"></i></button>
            </div>
            <?php else: ?>
            <div style="margin-top:14px;font-size:0.75rem;color:var(--muted);text-align:center"><i class="fas fa-shield-alt" style="color:var(--green)"></i> Your Account</div>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    </div>
</main>

<div class="modal-overlay" id="modalOverlay">
    <div class="modal">
        <div class="modal-header">
            <h3>Add New Staff Member</h3>
            <button class="modal-close" onclick="document.getElementById('modalOverlay').classList.remove('open')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="form-group"><label>First Name *</label><input type="text" id="f_fn" placeholder="Muhammad"></div>
            <div class="form-group"><label>Last Name *</label><input type="text" id="f_ln" placeholder="Ahmed"></div>
            <div class="form-group full"><label>Email *</label><input type="email" id="f_email" placeholder="staff@clinic.com"></div>
            <div class="form-group full"><label>Password *</label><input type="password" id="f_pass" placeholder="Minimum 8 characters"></div>
            <div class="form-group"><label>Role *</label>
                <select id="f_role"><option value="receptionist">Receptionist</option><option value="dentist">Dentist</option><option value="admin">Admin</option></select>
            </div>
            <div class="form-group"><label>Phone</label><input type="text" id="f_phone" placeholder="+92-300-0000000"></div>
            <div class="form-group full"><label>Specialization</label><input type="text" id="f_spec" placeholder="e.g. Orthodontics, General Dentistry"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="document.getElementById('modalOverlay').classList.remove('open')">Cancel</button>
            <button class="btn btn-primary" onclick="addStaff()"><i class="fas fa-save"></i> Add Staff</button>
        </div>
    </div>
</div>
<div class="toast" id="toast"></div>
<script>
function addStaff() {
    const fn = document.getElementById('f_fn').value.trim();
    const ln = document.getElementById('f_ln').value.trim();
    const email = document.getElementById('f_email').value.trim();
    const pass = document.getElementById('f_pass').value;
    if (!fn || !ln || !email || !pass) { showToast('All required fields must be filled','error'); return; }
    const fd = new FormData();
    fd.append('action','add'); fd.append('first_name',fn); fd.append('last_name',ln);
    fd.append('email',email); fd.append('password',pass);
    fd.append('role',document.getElementById('f_role').value);
    fd.append('phone',document.getElementById('f_phone').value);
    fd.append('specialization',document.getElementById('f_spec').value);
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
        if (res.success) { showToast('Staff member added!','success'); setTimeout(()=>location.reload(),800); }
        else showToast('Error: '+(res.error||'Could not add staff'),'error');
    });
}
function toggleStaff(id) {
    const fd = new FormData(); fd.append('action','toggle'); fd.append('id',id);
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
        if (res.success) { showToast('Updated!','success'); setTimeout(()=>location.reload(),600); }
    });
}
function deleteStaff(id, name) {
    if (!confirm('Delete staff member "'+name+'"?')) return;
    const fd = new FormData(); fd.append('action','delete'); fd.append('id',id);
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
        if (res.success) { showToast('Deleted','success'); setTimeout(()=>location.reload(),800); }
        else showToast('Cannot delete this account','error');
    });
}
function showToast(msg, type) {
    const t = document.getElementById('toast'); t.textContent=msg; t.className='toast '+type;
    setTimeout(()=>t.className='toast',3000);
}
</script>
</body>
</html>
