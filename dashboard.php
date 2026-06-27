<?php
// dashboard.php - Main dashboard for MediCare patients and staff

require_once __DIR__ . '/auth.php';

// Enforce auth
requireLogin();

$username = $_SESSION['username'];
$role = $_SESSION['role'];

// Logout trigger
if (isset($_GET['logout'])) {
    logoutUser();
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Access the MediCare hospital dashboard to schedule appointments, manage roster, and check clinic stats.">
    <title>MediCare - Dashboard</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Style Sheet -->
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-page" data-role="<?php echo htmlspecialchars($role); ?>">
    <div class="dashboard-wrapper">
        <!-- Floating background elements -->
        <div class="bubble bubble-1"></div>
        <div class="bubble bubble-2"></div>

        <!-- Navigation Bar -->
        <header class="glass-header" id="main-header">
            <div class="header-container">
                <div class="logo">
                    <span class="logo-icon">🏥</span>
                    <span class="logo-text">MediCare</span>
                </div>
                
                <div class="header-actions">
                    <div class="user-badge" id="user-profile-badge">
                        <span class="user-avatar"><?php echo strtoupper(substr($username, 0, 1)); ?></span>
                        <div class="user-info-text">
                            <span class="user-name"><?php echo htmlspecialchars($username); ?></span>
                            <span class="user-role-label"><?php echo ucfirst(htmlspecialchars($role)); ?></span>
                        </div>
                    </div>

                    <!-- Theme Toggle Button -->
                    <button class="theme-toggle-btn" id="theme-toggle-btn" aria-label="Toggle Theme">
                        <span class="theme-icon-light">☀️</span>
                        <span class="theme-icon-dark">🌙</span>
                    </button>

                    <a href="dashboard.php?logout=1" class="btn btn-outline" id="logout-btn">
                        <span>Log Out</span>
                        <span class="btn-icon">🚪</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="dashboard-main container">
            <!-- Welcome Header -->
            <section class="welcome-section">
                <h1>Hello, <span class="text-gradient"><?php echo htmlspecialchars($username); ?></span>!</h1>
                <p class="subtitle">Welcome to your MediCare Portal. Manage appointments and check health information.</p>
            </section>

            <!-- ---------------- PATIENT VIEW ---------------- -->
            <?php if ($role === 'patient'): ?>
                <!-- Stats Grid -->
                <section class="stats-grid" id="stats-container">
                    <div class="glass-card stat-card total" id="stat-total-card">
                        <div class="stat-header">
                            <span class="stat-title">Total Bookings</span>
                            <span class="stat-icon">📅</span>
                        </div>
                        <div class="stat-value" id="stat-total-value">0</div>
                        <div class="stat-footer">Consults scheduled</div>
                    </div>

                    <div class="glass-card stat-card pending" id="stat-pending-card">
                        <div class="stat-header">
                            <span class="stat-title">Pending</span>
                            <span class="stat-icon">⏳</span>
                        </div>
                        <div class="stat-value" id="stat-pending-value">0</div>
                        <div class="stat-footer">Awaiting verification</div>
                    </div>

                    <div class="glass-card stat-card in-progress" id="stat-progress-card">
                        <div class="stat-header">
                            <span class="stat-title">Approved</span>
                            <span class="stat-icon">✅</span>
                        </div>
                        <div class="stat-value" id="stat-progress-value">0</div>
                        <div class="stat-footer">Visits scheduled</div>
                    </div>

                    <div class="glass-card stat-card overdue" id="stat-overdue-card">
                        <div class="stat-header">
                            <span class="stat-title">Completed</span>
                            <span class="stat-icon">🩹</span>
                        </div>
                        <div class="stat-value" id="stat-overdue-value">0</div>
                        <div class="stat-footer">Treated sessions</div>
                    </div>
                </section>

                <div class="dashboard-two-columns">
                    <!-- Booking Form -->
                    <section class="booking-section glass-card">
                        <h3>Schedule a Consultation</h3>
                        <p class="section-desc">Select a specialty and doctor to book your medical session.</p>
                        
                        <form id="book-appointment-form" class="dashboard-form">
                            <div class="form-group">
                                <label for="booking-specialty">Specialty *</label>
                                <select id="booking-specialty" required>
                                    <option value="" disabled selected>Select specialty...</option>
                                    <!-- Populated dynamically -->
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="booking-doctor">Doctor *</label>
                                <select id="booking-doctor" required disabled>
                                    <option value="" disabled selected>Choose a doctor...</option>
                                </select>
                                <span class="doc-schedule-hint" id="doc-schedule-hint"></span>
                            </div>

                            <div class="form-row">
                                <div class="form-group col">
                                    <label for="booking-date">Appointment Date *</label>
                                    <input type="date" id="booking-date" required>
                                </div>
                                
                                <div class="form-group col">
                                    <label for="booking-time">Preferred Slot *</label>
                                    <select id="booking-time" required>
                                        <option value="" disabled selected>Select slot...</option>
                                        <option value="09:00 AM">09:00 AM</option>
                                        <option value="10:00 AM">10:00 AM</option>
                                        <option value="11:00 AM">11:00 AM</option>
                                        <option value="12:00 PM">12:00 PM</option>
                                        <option value="02:00 PM">02:00 PM</option>
                                        <option value="03:00 PM">03:00 PM</option>
                                        <option value="04:00 PM">04:00 PM</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="booking-symptoms">Symptoms / Reason for Visit</label>
                                <textarea id="booking-symptoms" rows="3" placeholder="Describe symptoms or request reasons..."></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary" id="book-submit-btn">
                                <span>Request Appointment</span>
                                <span>📅</span>
                            </button>
                        </form>
                    </section>

                    <!-- Appointments List -->
                    <section class="appointments-section">
                        <div class="section-header-row">
                            <h3>My Appointments</h3>
                            <span class="tasks-count-badge" id="appointments-count-badge">0 bookings</span>
                        </div>
                        
                        <div class="appointments-list-container" id="appointments-list">
                            <!-- Populated dynamically -->
                            <div class="loading-spinner-wrapper">
                                <div class="spinner"></div>
                                <p>Loading your appointments...</p>
                            </div>
                        </div>
                    </section>
                </div>

            <!-- ---------------- ADMIN / DOCTOR VIEW ---------------- -->
            <?php else: ?>
                <!-- Stats Grid -->
                <section class="stats-grid" id="stats-container">
                    <div class="glass-card stat-card total" id="stat-total-card">
                        <div class="stat-header">
                            <span class="stat-title">Total Bookings</span>
                            <span class="stat-icon">📋</span>
                        </div>
                        <div class="stat-value" id="stat-total-value">0</div>
                        <div class="stat-footer">All records</div>
                    </div>

                    <div class="glass-card stat-card pending" id="stat-pending-card">
                        <div class="stat-header">
                            <span class="stat-title">Pending</span>
                            <span class="stat-icon">⏳</span>
                        </div>
                        <div class="stat-value" id="stat-pending-value">0</div>
                        <div class="stat-footer">Needs verification</div>
                    </div>

                    <div class="glass-card stat-card in-progress" id="stat-progress-card">
                        <div class="stat-header">
                            <span class="stat-title">Active Roster</span>
                            <span class="stat-icon">🩺</span>
                        </div>
                        <div class="stat-value" id="stat-progress-value">0</div>
                        <div class="stat-footer">Doctors registered</div>
                    </div>

                    <div class="glass-card stat-card overdue" id="stat-overdue-card">
                        <div class="stat-header">
                            <span class="stat-title">Treated</span>
                            <span class="stat-icon">🩹</span>
                        </div>
                        <div class="stat-value" id="stat-overdue-value">0</div>
                        <div class="stat-footer">Unique patients checked</div>
                    </div>
                </section>

                <div class="dashboard-tabs">
                    <div class="tab-headers glass-card">
                        <button class="tab-btn active" data-tab="appointments-tab">Consultation Schedules</button>
                        <button class="tab-btn" data-tab="doctors-tab">Doctor Roster</button>
                    </div>

                    <div class="tab-contents">
                        <!-- Appointments Tab -->
                        <div class="tab-pane active" id="appointments-tab">
                            <div class="pane-header">
                                <h3>Patient Schedule List</h3>
                                <span class="tasks-count-badge" id="admin-appointments-count-badge">0 appointments</span>
                            </div>
                            
                            <div class="appointments-list-container admin" id="admin-appointments-list">
                                <!-- Populated dynamically -->
                                <div class="loading-spinner-wrapper">
                                    <div class="spinner"></div>
                                    <p>Loading clinic schedule...</p>
                                </div>
                            </div>
                        </div>

                        <!-- Doctors Tab -->
                        <div class="tab-pane" id="doctors-tab">
                            <div class="pane-header-split">
                                <div>
                                    <h3>Clinical Doctors</h3>
                                    <p class="section-desc">Manage doctors and medical staff schedules.</p>
                                </div>
                                <button class="btn btn-primary" id="open-doctor-modal-btn">+ Add Doctor</button>
                            </div>

                            <div class="roster-container glass-card">
                                <table class="roster-table" id="roster-table">
                                    <thead>
                                        <tr>
                                            <th>Doctor Name</th>
                                            <th>Specialty</th>
                                            <th>Schedule</th>
                                            <th>Contact</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="doctors-roster-body">
                                        <!-- Populated dynamically -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal: Add Doctor -->
                <div class="modal-overlay" id="add-doctor-modal">
                    <div class="glass-card modal-card">
                        <div class="modal-header">
                            <h3>Register Clinical Doctor</h3>
                            <button class="modal-close-btn" id="close-doctor-modal-btn">&times;</button>
                        </div>
                        <form id="add-doctor-form" class="modal-form">
                            <div class="form-group">
                                <label for="doc-name">Doctor Name *</label>
                                <input type="text" id="doc-name" required placeholder="Dr. First Last">
                            </div>

                            <div class="form-group">
                                <label for="doc-specialty">Medical Specialty *</label>
                                <input type="text" id="doc-specialty" required placeholder="e.g. Cardiology, Pediatrics">
                            </div>

                            <div class="form-row">
                                <div class="form-group col">
                                    <label for="doc-email">Email Address *</label>
                                    <input type="email" id="doc-email" required placeholder="doc@medicare.com">
                                </div>
                                
                                <div class="form-group col">
                                    <label for="doc-phone">Phone Number *</label>
                                    <input type="text" id="doc-phone" required placeholder="+1 555-0100">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="doc-schedule">Weekly Schedule</label>
                                <input type="text" id="doc-schedule" placeholder="Mon, Wed, Fri (9 AM - 5 PM)">
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline" id="cancel-doctor-btn">Cancel</button>
                                <button type="submit" class="btn btn-primary">Add to Roster</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Scripts -->
    <script src="app.js"></script>
</body>
</html>
