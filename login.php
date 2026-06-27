<?php
// login.php - Premium login view for MediCare

require_once __DIR__ . '/auth.php';

// Redirect if already logged in
requireGuest();

$error = '';
$success = '';

if (isset($_GET['registered']) && $_GET['registered'] == 1) {
    $success = 'Registration successful! Please log in to your patient portal.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameOrEmail = $_POST['username_or_email'] ?? '';
    $password = $_POST['password'] ?? '';

    $result = loginUser($usernameOrEmail, $password);
    if ($result['success']) {
        header("Location: dashboard.php");
        exit;
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Log in to MediCare Hospital Portal to book appointments and consult with specialized doctors.">
    <title>MediCare - Log In</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Style Sheet -->
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <!-- Floating bubbles for aesthetic visual background -->
        <div class="bubble bubble-1"></div>
        <div class="bubble bubble-2"></div>
        
        <div class="glass-card auth-card">
            <div class="auth-header">
                <div class="logo">
                    <span class="logo-icon">🏥</span>
                    <span class="logo-text">MediCare</span>
                </div>
                <h2>Hospital Portal</h2>
                <p>Access your health records and book appointments</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" id="login-error-alert">
                    <span class="alert-icon">⚠️</span>
                    <span class="alert-text"><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success" id="login-success-alert">
                    <span class="alert-icon">✅</span>
                    <span class="alert-text"><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="auth-form" id="login-form">
                <div class="form-group">
                    <label for="username_or_email">Username or Email</label>
                    <div class="input-wrapper">
                        <span class="input-icon">👤</span>
                        <input type="text" id="username_or_email" name="username_or_email" required placeholder="Enter username or email" value="<?php echo htmlspecialchars($usernameOrEmail ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" id="password" name="password" required placeholder="Enter password">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="login-submit-btn">
                    <span>Enter Portal</span>
                    <span class="btn-arrow">→</span>
                </button>
            </form>

            <div class="auth-footer">
                <p>New patient? <a href="register.php" class="auth-link">Create Patient Profile</a></p>
                <p style="margin-top: 12px; font-size: 12px; color: var(--text-muted);">Staff credentials: username <code>admin</code> / password <code>admin123</code></p>
            </div>
        </div>
    </div>
</body>
</html>
