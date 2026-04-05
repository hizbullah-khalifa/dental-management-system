<?php
session_start();
require_once '../backend/config/connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'add') {
        $stmt = $conn->prepare("INSERT INTO treatments (patient_id,dentist_id,treatment_name,description,cost,status,treatment_date) VALUES (?,?,?,?,?,?,?)");
        $pid=(int)$_POST['patient_id']; $did=(int)$_POST['dentist_id'];
        $cost=(float)$_POST['cost']; $status=$_POST['status']; $date=$_POST['treatment_date'];
        $stmt->bind_param("iissdss", $pid,$did,$_POST['treatment_name'],$_POST['description'],$cost,$status,$date);
        echo json_encode(['success'=>$stmt->execute()]);
        exit;
    }
    if ($_POST['action'] === 'update_status') {
        $stmt = $conn->prepare("UPDATE treatments SET status=? WHERE id=?");
        $stmt->bind_param("si",$_POST['status'],$_POST['id']);
        echo json_encode(['success'=>$stmt->execute()]);
        exit;
    }
    if ($_POST['action'] === 'delete') {
        $stmt = $conn->prepare("DELETE FROM treatments WHERE id=?");
        $stmt->bind_param("i",$_POST['id']);
        echo json_encode(['success'=>$stmt->execute()]);
        exit;
    }
}

$treatments = $conn->query("
    SELECT t.*, p.name as patient_name, s.first_name, s.last_name
    FROM treatments t
    LEFT JOIN patients p ON t.patient_id=p.id
    LEFT JOIN staff s ON t.dentist_id=s.id
    ORDER BY t.created_at DESC
");
$patients_list = $conn->query("SELECT id,name FROM patients ORDER BY name");
$dentists_list = $conn->query("SELECT id,first_name,last_name FROM staff WHERE role='dentist' AND is_active=1");
$total_rev = $conn->query("SELECT SUM(cost) as s FROM treatments WHERE status='completed'")->fetch_assoc()['s'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Treatments — Zeeshan Dental</title>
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
        .stat-row{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:20px}
        .mini-stat{background:white;border:1px solid var(--border);border-radius:14px;padding:16px 20px;display:flex;align-items:center;gap:14px}
        .mini-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0}
        .mini-num{font-size:1.5rem;font-weight:800;line-height:1}
        .mini-label{font-size:0.75rem;color:var(--muted);margin-top:2px}
        .table-card{background:white;border:1px solid var(--border);border-radius:16px;overflow:hidden}
        .table-wrap{overflow-x:auto}
        table{width:100%;border-collapse:collapse}
        th{padding:12px 16px;text-align:left;font-size:0.75rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;background:#f8fafc;border-bottom:1px solid var(--border)}
        td{padding:13px 16px;font-size:0.875rem;border-bottom:1px solid var(--border);vertical-align:middle}
        tr:last-child td{border-bottom:none}
        tr:hover td{background:#f8fafc}
        .status-select{padding:5px 8px;border:1px solid var(--border);border-radius:8px;font-family:inherit;font-size:0.75rem;cursor:pointer;outline:none}
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:2000;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(4px)}
        .modal-overlay.open{display:flex}
        .modal{background:white;border-radius:20px;width:100%;max-width:540px;animation:slideUp 0.25s ease}
        @keyframes slideUp{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
        .modal-header{padding:20px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
        .modal-header h3{font-size:1rem;font-weight:700}
        .modal-close{width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:white;cursor:pointer;display:flex;align-items:center;justify-content:center;color:var(--muted)}
        .modal-body{padding:24px;display:grid;grid-template-columns:1fr 1fr;gap:14px}
        .form-group{display:flex;flex-direction:column;gap:6px}
        .form-group.full{grid-column:1/-1}
        label{font-size:0.8rem;font-weight:600}
        input,select,textarea{padding:10px 12px;border:1.5px solid var(--border);border-radius:10px;font-family:inherit;font-size:0.875rem;outline:none;transition:border 0.2s}
        input:focus,select:focus,textarea:focus{border-color:var(--green);box-shadow:0 0 0 3px rgba(16,185,129,0.1)}
        textarea{resize:vertical;min-height:70px}
        .modal-footer{padding:16px 24px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px}
        .empty{padding:50px;text-align:center;color:var(--muted)}
        .toast{position:fixed;bottom:24px;right:24px;padding:12px 20px;border-radius:12px;font-size:0.875rem;font-weight:600;z-index:9999;display:none;gap:8px;align-items:center}
        .toast.success{background:#059669;color:white;display:flex}
        .toast.error{background:#dc2626;color:white;display:flex}
        @media(max-width:768px){.main{margin-left:0;padding:80px 16px 24px}.modal-body{grid-template-columns:1fr}.stat-row{grid-template-columns:1fr}}
    </style>
</head>
<body>
<?php include '../backend/includes/sidebar.php'; ?>
<main class="main">
    <div class="page-header">
        <div class="page-title">
            <h1><i class="fas fa-procedures" style="color:var(--green);margin-right:8px"></i>Treatments</h1>
            <p>Record and track patient treatments</p>
        </div>
        <button class="btn btn-primary" onclick="document.getElementById('modalOverlay').classList.add('open')">
            <i class="fas fa-plus"></i> Add Treatment
        </button>
    </div>

    <?php
    $total_t = $conn->query("SELECT COUNT(*) as c FROM treatments")->fetch_assoc()['c'];
    $completed_t = $conn->query("SELECT COUNT(*) as c FROM treatments WHERE status='completed'")->fetch_assoc()['c'];
    ?>
    <div class="stat-row">
        <div class="mini-stat">
            <div class="mini-icon" style="background:#ecfdf5;color:#059669"><i class="fas fa-procedures"></i></div>
            <div><div class="mini-num"><?= $total_t ?></div><div class="mini-label">Total Treatments</div></div>
        </div>
        <div class="mini-stat">
            <div class="mini-icon" style="background:#eff6ff;color:#2563eb"><i class="fas fa-check-double"></i></div>
            <div><div class="mini-num"><?= $completed_t ?></div><div class="mini-label">Completed</div></div>
        </div>
        <div class="mini-stat">
            <div class="mini-icon" style="background:#f5f3ff;color:#7c3aed"><i class="fas fa-money-bill"></i></div>
            <div><div class="mini-num" style="font-size:1.1rem">Rs <?= number_format($total_rev) ?></div><div class="mini-label">Revenue Earned</div></div>
        </div>
    </div>

    <div class="table-card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Patient</th><th>Treatment</th><th>Dentist</th><th>Cost</th><th>Date</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php if ($treatments->num_rows > 0): $i=1; while ($t=$treatments->fetch_assoc()): ?>
                <tr>
                    <td style="color:var(--muted);font-size:0.78rem"><?= $i++ ?></td>
                    <td style="font-weight:600"><?= htmlspecialchars($t['patient_name']??'—') ?></td>
                    <td>
                        <div style="font-weight:600"><?= htmlspecialchars($t['treatment_name']) ?></div>
                        <?php if ($t['description']): ?><div style="font-size:0.75rem;color:var(--muted)"><?= htmlspecialchars(substr($t['description'],0,40)) ?>...</div><?php endif; ?>
                    </td>
                    <td style="color:var(--muted)">Dr. <?= htmlspecialchars(($t['first_name']??'').' '.($t['last_name']??'')) ?></td>
                    <td style="font-weight:600;color:#059669">Rs <?= number_format($t['cost']) ?></td>
                    <td style="color:var(--muted);font-size:0.8rem"><?= $t['treatment_date'] ? date('d M Y',strtotime($t['treatment_date'])) : '—' ?></td>
                    <td>
                        <select class="status-select" onchange="updateStatus(<?= $t['id'] ?>,this.value)">
                            <?php foreach(['planned','in_progress','completed'] as $s): ?>
                            <option value="<?= $s ?>" <?= $t['status']===$s?'selected':'' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <button class="btn btn-danger btn-sm" onclick="deleteTreatment(<?= $t['id'] ?>)"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="8"><div class="empty"><i class="fas fa-procedures" style="font-size:2rem;display:block;margin-bottom:8px;color:#d1d5db"></i>No treatments recorded yet</div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<div class="modal-overlay" id="modalOverlay">
    <div class="modal">
        <div class="modal-header">
            <h3>Add Treatment Record</h3>
            <button class="modal-close" onclick="document.getElementById('modalOverlay').classList.remove('open')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="form-group full"><label>Patient *</label>
                <select id="f_patient">
                    <option value="">Select Patient</option>
                    <?php $patients_list->data_seek(0); while($p=$patients_list->fetch_assoc()): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group full"><label>Dentist</label>
                <select id="f_dentist">
                    <option value="">Select Dentist</option>
                    <?php $dentists_list->data_seek(0); while($d=$dentists_list->fetch_assoc()): ?>
                    <option value="<?= $d['id'] ?>">Dr. <?= htmlspecialchars($d['first_name'].' '.$d['last_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group full"><label>Treatment Name *</label><input type="text" id="f_name" placeholder="e.g. Root Canal, Teeth Whitening"></div>
            <div class="form-group"><label>Cost (Rs)</label><input type="number" id="f_cost" placeholder="5000" min="0"></div>
            <div class="form-group"><label>Date</label><input type="date" id="f_date" value="<?= date('Y-m-d') ?>"></div>
            <div class="form-group"><label>Status</label>
                <select id="f_status"><option value="planned">Planned</option><option value="in_progress">In Progress</option><option value="completed">Completed</option></select>
            </div>
            <div class="form-group full"><label>Description</label><textarea id="f_desc" placeholder="Details about the treatment..."></textarea></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="document.getElementById('modalOverlay').classList.remove('open')">Cancel</button>
            <button class="btn btn-primary" onclick="addTreatment()"><i class="fas fa-save"></i> Save Treatment</button>
        </div>
    </div>
</div>
<div class="toast" id="toast"></div>
<script>
function addTreatment() {
    const pid = document.getElementById('f_patient').value;
    const name = document.getElementById('f_name').value.trim();
    if (!pid||!name) { showToast('Patient and treatment name required','error'); return; }
    const fd = new FormData();
    fd.append('action','add'); fd.append('patient_id',pid);
    fd.append('dentist_id',document.getElementById('f_dentist').value||0);
    fd.append('treatment_name',name);
    fd.append('description',document.getElementById('f_desc').value);
    fd.append('cost',document.getElementById('f_cost').value||0);
    fd.append('status',document.getElementById('f_status').value);
    fd.append('treatment_date',document.getElementById('f_date').value);
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
        if(res.success){showToast('Treatment saved!','success');setTimeout(()=>location.reload(),800);}
        else showToast('Error saving treatment','error');
    });
}
function updateStatus(id,status){
    const fd=new FormData(); fd.append('action','update_status'); fd.append('id',id); fd.append('status',status);
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(()=>showToast('Status updated','success'));
}
function deleteTreatment(id){
    if(!confirm('Delete this treatment record?')) return;
    const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
        if(res.success){showToast('Deleted','success');setTimeout(()=>location.reload(),800);}
    });
}
function showToast(msg,type){
    const t=document.getElementById('toast'); t.textContent=msg; t.className='toast '+type;
    setTimeout(()=>t.className='toast',3000);
}
</script>
</body>
</html>
