<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? '../admin/dashboard.php' : '../customer/home.php'));
    exit;
}

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize($conn, $_POST['name'] ?? '');
    $email    = sanitize($conn, $_POST['email'] ?? '');
    $phone    = sanitize($conn, $_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!$name || !$email || !$password) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?,?,?,'$hash','customer')");
            $stmt->bind_param('sss', $name, $email, $phone);
            // Re-prepare properly
            $stmt2 = $conn->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'customer')");
            $stmt2->bind_param('ssss', $name, $email, $phone, $hash);
            if ($stmt2->execute()) {
                $success = 'Account created! You can now log in.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — FloraPick</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo">
            <div style="font-size:2.5rem;margin-bottom:.25rem;">🌸</div>
            FloraPick
            <span>Create your account</span>
        </div>

        <?php if ($error): ?>
        <div style="background:#fcebeb;color:#a32d2d;border:1px solid #f7c1c1;border-radius:8px;padding:10px 16px;margin-bottom:16px;font-size:14px;"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div style="background:#eaf3de;color:#3b6d11;border:1px solid #c0dd97;border-radius:8px;padding:10px 16px;margin-bottom:16px;font-size:14px;">
            <?= htmlspecialchars($success) ?> <a href="login.php" style="color:#3b6d11;font-weight:600;">Login now →</a>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Full Name <span style="color:var(--pink)">*</span></label>
                <input type="text" name="name" placeholder="Your name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Email Address <span style="color:var(--pink)">*</span></label>
                <input type="email" name="email" placeholder="you@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" name="phone" placeholder="09XXXXXXXXX" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Password <span style="color:var(--pink)">*</span></label>
                    <input type="password" name="password" placeholder="Min 6 characters" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password <span style="color:var(--pink)">*</span></label>
                    <input type="password" name="confirm" placeholder="Repeat password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:.5rem;">
                Create Account
            </button>
        </form>

        <p style="text-align:center;margin-top:1.25rem;font-size:13px;color:var(--gray-400);">
            Already have an account?
            <a href="login.php" style="color:var(--pink);font-weight:500;text-decoration:none;">Sign in</a>
        </p>
    </div>
</div>
</body>
</html>
