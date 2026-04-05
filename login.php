<?php
// ============================================================
// Zeeshan Dental Clinic — Admin Login
// File: login.php
// ============================================================
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signIn'])) {
    require_once 'backend/config/connect.php';
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $stmt = $conn->prepare("SELECT id, first_name, last_name, email, password, role FROM staff WHERE email = ? AND is_active = 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $staff  = $result->fetch_assoc();
        if ($staff && password_verify($password, $staff['password'])) {
            $_SESSION['user_id']    = $staff['id'];
            $_SESSION['user_name']  = $staff['first_name'] . ' ' . $staff['last_name'];
            $_SESSION['user_role']  = $staff['role'];
            $_SESSION['user_email'] = $staff['email'];
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Invalid email or password. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — Zeeshan Dental Clinic</title>
  <link rel="icon" type="image/png" href="./frontend/img/denti.png"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./frontend/css/login.css">
</head>
<body>
<a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Website</a>
<div class="login-wrap">
  <div class="panel-left">
    <div class="brand">
      <div class="brand-icon"><i class="fas fa-tooth"></i></div>
      <h1>Zeeshan Dental Clinic</h1>
      <p>Admin Management Portal</p>
    </div>
    <div class="features">
      <div class="feature-item"><i class="fas fa-users"></i> Patient Records Management</div>
      <div class="feature-item"><i class="fas fa-calendar-check"></i> Appointment Scheduling</div>
      <div class="feature-item"><i class="fas fa-prescription"></i> Digital Prescriptions</div>
      <div class="feature-item"><i class="fas fa-chart-line"></i> Analytics &amp; Reports</div>
      <div class="feature-item"><i class="fas fa-shield-alt"></i> Secure &amp; Protected</div>
    </div>
    <div class="panel-footer">&copy; 2026 Zeeshan Dental Clinic. All rights reserved.</div>
  </div>
  <div class="panel-right">
    <div class="login-head">
      <h2>Welcome Back &#128075;</h2>
      <p>Sign in to access the admin dashboard</p>
    </div>
    <?php if ($error): ?>
    <div class="alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST" id="loginForm" novalidate>
      <div class="form-group">
        <label for="email">Email Address</label>
        <div class="input-wrap">
          <i class="fas fa-envelope"></i>
          <input type="email" name="email" id="email" placeholder="admin@zeeshanclinic.com" maxlength="150" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="field-err" id="email-err">Please enter a valid email address.</div>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <div class="input-wrap">
          <i class="fas fa-lock"></i>
          <input type="password" name="password" id="password" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" maxlength="128" minlength="6">
          <i class="fas fa-eye toggle-pw" id="togglePw" onclick="togglePw()" title="Show/hide password"></i>
        </div>
        <div class="field-err" id="pw-err">Password must be at least 6 characters.</div>
      </div>
      <button type="submit" name="signIn" class="btn-login"><i class="fas fa-sign-in-alt"></i> Sign In to Dashboard</button>
    </form>
    <div class="demo-creds">
      <strong>Demo:</strong> admin@zeeshanclinic.com &nbsp;|&nbsp; Password: <strong>password</strong>
    </div>
  </div>
</div>
<script src="./frontend/js/login.js"></script>
</body>
</html>
