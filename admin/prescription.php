<?php
session_start();
require_once '../backend/config/connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'add') {
        $pid=(int)$_POST['patient_id']; $did=(int)$_POST['dentist_id']; $date=$_POST['issued_date']?:date('Y-m-d');
        $stmt = $conn->prepare("INSERT INTO prescriptions (patient_id,dentist_id,medicine,dosage,instructions,issued_date) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("iissss",$pid,$did,$_POST['medicine'],$_POST['dosage'],$_POST['instructions'],$date);
        echo json_encode(['success'=>$stmt->execute(),'id'=>$conn->insert_id]);
        exit;
    }
    if ($_POST['action'] === 'delete') {
        $stmt=$conn->prepare("DELETE FROM prescriptions WHERE id=?");
        $stmt->bind_param("i",$_POST['id']);
        echo json_encode(['success'=>$stmt->execute()]);
        exit;
    }
    if ($_POST['action'] === 'get') {
        $stmt=$conn->prepare("SELECT pr.*,p.name as patient_name,s.first_name,s.last_name FROM prescriptions pr LEFT JOIN patients p ON pr.patient_id=p.id LEFT JOIN staff s ON pr.dentist_id=s.id WHERE pr.id=?");
        $stmt->bind_param("i",$_POST['id']);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_assoc());
        exit;
    }
}

$prescriptions = $conn->query("
    SELECT pr.*, p.name as patient_name, p.phone, s.first_name, s.last_name
    FROM prescriptions pr
    LEFT JOIN patients p ON pr.patient_id=p.id
    LEFT JOIN staff s ON pr.dentist_id=s.id
    ORDER BY pr.created_at DESC
");
$patients_list=$conn->query("SELECT id,name FROM patients ORDER BY name");
$dentists_list=$conn->query("SELECT id,first_name,last_name FROM staff WHERE role='dentist' AND is_active=1");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescriptions — Zeeshan Dental</title>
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
        .btn-info{background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe}
        .rx-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:18px}
        .rx-card{background:white;border:1px solid var(--border);border-radius:16px;padding:20px;transition:box-shadow 0.2s}
        .rx-card:hover{box-shadow:0 4px 20px rgba(0,0,0,0.08)}
        .rx-top{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px}
        .rx-id{font-size:0.7rem;font-weight:700;color:var(--muted);background:#f1f5f9;padding:3px 8px;border-radius:6px}
        .rx-date{font-size:0.75rem;color:var(--muted)}
        .rx-patient{font-size:1rem;font-weight:700;margin-bottom:2px}
        .rx-doctor{font-size:0.8rem;color:var(--muted);margin-bottom:12px}
        .rx-med{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:10px 14px;margin-bottom:10px}
        .rx-med-label{font-size:0.68rem;font-weight:700;color:#059669;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:4px}
        .rx-med-name{font-size:0.875rem;font-weight:600}
        .rx-dosage{font-size:0.78rem;color:var(--muted)}
        .rx-actions{display:flex;gap:8px;margin-top:14px}
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:2000;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(4px)}
        .modal-overlay.open{display:flex}
        .modal{background:white;border-radius:20px;width:100%;max-width:520px;animation:slideUp 0.25s ease}
        @keyframes slideUp{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
        .modal-header{padding:20px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
        .modal-header h3{font-size:1rem;font-weight:700}
        .modal-close{width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:white;cursor:pointer;display:flex;align-items:center;justify-content:center;color:var(--muted)}
        .modal-body{padding:24px;display:flex;flex-direction:column;gap:14px}
        .form-group{display:flex;flex-direction:column;gap:6px}
        label{font-size:0.8rem;font-weight:600}
        input,select,textarea{padding:10px 12px;border:1.5px solid var(--border);border-radius:10px;font-family:inherit;font-size:0.875rem;outline:none;transition:border 0.2s}
        input:focus,select:focus,textarea:focus{border-color:var(--green);box-shadow:0 0 0 3px rgba(16,185,129,0.1)}
        textarea{resize:vertical;min-height:80px}
        .modal-footer{padding:16px 24px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px}
        .toast{position:fixed;bottom:24px;right:24px;padding:12px 20px;border-radius:12px;font-size:0.875rem;font-weight:600;z-index:9999;display:none;gap:8px;align-items:center}
        .toast.success{background:#059669;color:white;display:flex}
        .toast.error{background:#dc2626;color:white;display:flex}
        /* Print modal */
        .print-modal{background:white;border-radius:20px;width:100%;max-width:600px;max-height:90vh;overflow-y:auto;animation:slideUp 0.25s ease}
        .print-header{background:linear-gradient(135deg,#059669,#10b981);color:white;padding:24px;border-radius:20px 20px 0 0;text-align:center}
        .print-header h2{font-size:1.3rem;font-weight:800}
        .print-header p{font-size:0.85rem;opacity:0.8}
        .print-body{padding:24px}
        .print-section{margin-bottom:18px}
        .print-section h4{font-size:0.75rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px;border-bottom:1px solid var(--border);padding-bottom:6px}
        .print-section p{font-size:0.9rem;color:var(--text)}
        @media print{.sidebar,.sidebar-toggle,.sidebar-overlay,.page-header,.rx-actions,.modal-overlay:not(.open){display:none!important}.main{margin:0!important;padding:0!important}}
        @media(max-width:768px){.main{margin-left:0;padding:80px 16px 24px}}
        .empty{padding:60px;text-align:center;color:var(--muted)}
    </style>
</head>
<body>
<?php include '../backend/includes/sidebar.php'; ?>
<main class="main">
    <div class="page-header">
        <div class="page-title">
            <h1><i class="fas fa-file-prescription" style="color:var(--green);margin-right:8px"></i>Prescriptions</h1>
            <p>Create and manage digital prescriptions</p>
        </div>
        <button class="btn btn-primary" onclick="document.getElementById('newModal').classList.add('open')">
            <i class="fas fa-plus"></i> New Prescription
        </button>
    </div>

    <?php if ($prescriptions->num_rows > 0): ?>
    <div class="rx-grid">
        <?php $i=1; while ($rx=$prescriptions->fetch_assoc()): ?>
        <div class="rx-card">
            <div class="rx-top">
                <span class="rx-id">RX-<?= str_pad($rx['id'],4,'0',STR_PAD_LEFT) ?></span>
                <span class="rx-date"><?= date('d M Y',strtotime($rx['issued_date']??$rx['created_at'])) ?></span>
            </div>
            <div class="rx-patient"><?= htmlspecialchars($rx['patient_name']??'—') ?></div>
            <div class="rx-doctor">Dr. <?= htmlspecialchars(($rx['first_name']??'').(' '.($rx['last_name']??''))) ?></div>
            <div class="rx-med">
                <div class="rx-med-label"><i class="fas fa-pills"></i> Medicine</div>
                <div class="rx-med-name"><?= htmlspecialchars(substr($rx['medicine'],0,60)) ?><?= strlen($rx['medicine'])>60?'...':'' ?></div>
                <?php if ($rx['dosage']): ?><div class="rx-dosage"><?= htmlspecialchars($rx['dosage']) ?></div><?php endif; ?>
            </div>
            <div class="rx-actions">
                <button class="btn btn-info btn-sm" onclick="viewPrescription(<?= $rx['id'] ?>)" style="flex:1"><i class="fas fa-eye"></i> View & Print</button>
                <button class="btn btn-danger btn-sm" onclick="deleteRx(<?= $rx['id'] ?>)"><i class="fas fa-trash"></i></button>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="empty" style="background:white;border:1px solid var(--border);border-radius:16px">
        <i class="fas fa-file-prescription" style="font-size:2.5rem;display:block;margin-bottom:12px;color:#d1d5db"></i>
        <p>No prescriptions created yet</p>
    </div>
    <?php endif; ?>
</main>

<!-- New Prescription Modal -->
<div class="modal-overlay" id="newModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Create Prescription</h3>
            <button class="modal-close" onclick="document.getElementById('newModal').classList.remove('open')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="form-group"><label>Patient *</label>
                <select id="f_patient">
                    <option value="">Select Patient</option>
                    <?php $patients_list->data_seek(0); while($p=$patients_list->fetch_assoc()): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group"><label>Prescribing Dentist</label>
                <select id="f_dentist">
                    <option value="">Select Dentist</option>
                    <?php $dentists_list->data_seek(0); while($d=$dentists_list->fetch_assoc()): ?>
                    <option value="<?= $d['id'] ?>">Dr. <?= htmlspecialchars($d['first_name'].' '.$d['last_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group"><label>Medicine(s) *</label><textarea id="f_medicine" placeholder="Amoxicillin 500mg, Ibuprofen 400mg..."></textarea></div>
            <div class="form-group"><label>Dosage & Frequency</label><input type="text" id="f_dosage" placeholder="e.g. 1 tablet 3 times daily for 5 days"></div>
            <div class="form-group"><label>Instructions</label><textarea id="f_instructions" placeholder="Special instructions, precautions..."></textarea></div>
            <div class="form-group"><label>Issue Date</label><input type="date" id="f_date" value="<?= date('Y-m-d') ?>"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="document.getElementById('newModal').classList.remove('open')">Cancel</button>
            <button class="btn btn-primary" onclick="savePrescription()"><i class="fas fa-save"></i> Create Prescription</button>
        </div>
    </div>
</div>

<!-- View/Print Modal -->
<div class="modal-overlay" id="viewModal">
    <div class="print-modal">
        <div class="print-header">
            <div style="font-size:1.5rem;margin-bottom:6px">⚕️</div>
            <h2>Zeeshan Dental Clinic</h2>
            <p>Digital Prescription</p>
        </div>
        <div class="print-body" id="printBody">
            <div style="text-align:center;padding:40px;color:var(--muted)">Loading...</div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="document.getElementById('viewModal').classList.remove('open')">Close</button>
            <button class="btn btn-primary" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>
<script>
function savePrescription() {
    const pid=document.getElementById('f_patient').value;
    const med=document.getElementById('f_medicine').value.trim();
    if(!pid||!med){showToast('Patient and medicine required','error');return;}
    const fd=new FormData();
    fd.append('action','add'); fd.append('patient_id',pid);
    fd.append('dentist_id',document.getElementById('f_dentist').value||0);
    fd.append('medicine',med);
    fd.append('dosage',document.getElementById('f_dosage').value);
    fd.append('instructions',document.getElementById('f_instructions').value);
    fd.append('issued_date',document.getElementById('f_date').value);
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
        if(res.success){showToast('Prescription created!','success');setTimeout(()=>location.reload(),800);}
        else showToast('Error creating prescription','error');
    });
}

function viewPrescription(id) {
    const fd=new FormData(); fd.append('action','get'); fd.append('id',id);
    fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(rx=>{
        document.getElementById('printBody').innerHTML = `
            <div style="display:flex;justify-content:space-between;margin-bottom:20px;padding-bottom:16px;border-bottom:2px dashed #e2e8f0">
                <div><div style="font-size:0.72rem;font-weight:700;color:#64748b;text-transform:uppercase">Patient</div><div style="font-size:1rem;font-weight:700">${rx.patient_name||'—'}</div></div>
                <div style="text-align:right"><div style="font-size:0.72rem;font-weight:700;color:#64748b;text-transform:uppercase">RX Number</div><div style="font-size:1rem;font-weight:700">RX-${String(rx.id).padStart(4,'0')}</div></div>
            </div>
            <div style="display:flex;justify-content:space-between;margin-bottom:20px">
                <div><div style="font-size:0.72rem;font-weight:700;color:#64748b;text-transform:uppercase">Prescribed By</div><div style="font-weight:600">Dr. ${rx.first_name||''} ${rx.last_name||''}</div></div>
                <div style="text-align:right"><div style="font-size:0.72rem;font-weight:700;color:#64748b;text-transform:uppercase">Date</div><div style="font-weight:600">${rx.issued_date||new Date().toISOString().split('T')[0]}</div></div>
            </div>
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;padding:16px;margin-bottom:16px">
                <div style="font-size:0.72rem;font-weight:700;color:#059669;text-transform:uppercase;margin-bottom:8px">💊 Medicine</div>
                <div style="font-weight:600;font-size:0.95rem">${rx.medicine}</div>
                ${rx.dosage?`<div style="color:#64748b;font-size:0.85rem;margin-top:6px">Dosage: ${rx.dosage}</div>`:''}
            </div>
            ${rx.instructions?`<div style="background:#fffbeb;border:1px solid #fde68a;border-radius:12px;padding:14px">
                <div style="font-size:0.72rem;font-weight:700;color:#d97706;text-transform:uppercase;margin-bottom:6px">📋 Instructions</div>
                <div style="font-size:0.875rem">${rx.instructions}</div>
            </div>`:''}
            <div style="margin-top:24px;padding-top:16px;border-top:1px solid #e2e8f0;text-align:center;color:#64748b;font-size:0.75rem">
                This is a digital prescription from Zeeshan Dental Clinic
            </div>
        `;
        document.getElementById('viewModal').classList.add('open');
    });
}

function deleteRx(id){
    if(!confirm('Delete this prescription?')) return;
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
