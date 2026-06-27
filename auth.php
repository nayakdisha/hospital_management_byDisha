<?php
// auth.php - Session and User Authentication helper library for MediCare

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

/**
 * Registers a new user (usually a patient).
 */
function registerUser($username, $email, $password, $role = 'patient') {
    $db = getDB();

    $username = trim($username);
    $email = trim($email);
    $password = trim($password);

    if (empty($username) || empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'All fields are required.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Invalid email address.'];
    }

    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'Password must be at least 6 characters.'];
    }

    try {
        // Check duplicate username
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Username is already taken.'];
        }

        // Check duplicate email
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Email is already registered.'];
        }

        // Insert
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $email, $hashed, $role]);

        return ['success' => true, 'message' => 'User registered successfully.'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

/**
 * Login user.
 */
function loginUser($usernameOrEmail, $password) {
    $db = getDB();
    $usernameOrEmail = trim($usernameOrEmail);
    $password = trim($password);

    if (empty($usernameOrEmail) || empty($password)) {
        return ['success' => false, 'message' => 'Please fill in all fields.'];
    }

    try {
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$usernameOrEmail, $usernameOrEmail]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            return ['success' => true, 'message' => 'Login successful.'];
        }

        return ['success' => false, 'message' => 'Invalid credentials.'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

/**
 * Logout.
 */
function logoutUser() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['role'] ?? null;
}

function isAdmin() {
    return isLoggedIn() && getUserRole() === 'admin';
}

function isDoctor() {
    return isLoggedIn() && getUserRole() === 'doctor';
}

function isPatient() {
    return isLoggedIn() && getUserRole() === 'patient';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}

function requireGuest() {
    if (isLoggedIn()) {
        header("Location: dashboard.php");
        exit;
    }
}

/**
 * Automatically seeds default Admin user and Doctor rosters.
 */
function seedDefaultData() {
    $db = getDB();

    try {
        // Check if admin user exists
        $stmt = $db->prepare("SELECT id FROM users WHERE role = 'admin'");
        $stmt->execute();
        if (!$stmt->fetch()) {
            // Seed default admin: admin / admin123
            $hashed = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute(['admin', 'admin@medicare.com', $hashed, 'admin']);
        }

        // Check if doctors exists
        $stmt = $db->prepare("SELECT COUNT(*) FROM doctors");
        $stmt->execute();
        $count = (int)$stmt->fetchColumn();
        if ($count === 0) {
            $defaultDoctors = [
                ['name' => 'Dr. Alexander Fleming', 'specialty' => 'Cardiology', 'email' => 'fleming@medicare.com', 'phone' => '+1 555-0199', 'schedule' => 'Mon, Wed, Fri (9 AM - 2 PM)'],
                ['name' => 'Dr. Elizabeth Blackwell', 'specialty' => 'Pediatrics', 'email' => 'blackwell@medicare.com', 'phone' => '+1 555-0145', 'schedule' => 'Mon, Tue, Thu (10 AM - 4 PM)'],
                ['name' => 'Dr. Sigmund Freud', 'specialty' => 'Neurology', 'email' => 'freud@medicare.com', 'phone' => '+1 555-0182', 'schedule' => 'Tue, Wed, Thu (1 PM - 6 PM)'],
                ['name' => 'Dr. Virginia Apgar', 'specialty' => 'General Medicine', 'email' => 'apgar@medicare.com', 'phone' => '+1 555-0112', 'schedule' => 'Mon to Fri (9 AM - 5 PM)'],
                ['name' => 'Dr. Jonas Salk', 'specialty' => 'Immunology & Virologics', 'email' => 'salk@medicare.com', 'phone' => '+1 555-0103', 'schedule' => 'Wed, Thu, Fri (8 AM - 12 PM)']
            ];

            $stmt = $db->prepare("INSERT INTO doctors (name, specialty, email, phone, schedule) VALUES (?, ?, ?, ?, ?)");
            foreach ($defaultDoctors as $doc) {
                $stmt->execute([$doc['name'], $doc['specialty'], $doc['email'], $doc['phone'], $doc['schedule']]);
            }
        }
    } catch (PDOException $e) {
        // Log error silently, don't crash page load
        error_log("Seeding error: " . $e->getMessage());
    }
}

// Execute auto-seeding immediately on auth load to ensure data is present
seedDefaultData();
?>
