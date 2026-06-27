<?php
// api.php - Hospital Management REST API (JSON controller)

header('Content-Type: application/json');

require_once __DIR__ . '/auth.php';

// Enforce login
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

$db = getDB();
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'];
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_doctors':
        try {
            $stmt = $db->query("SELECT * FROM doctors ORDER BY specialty ASC, name ASC");
            $doctors = $stmt->fetchAll();
            echo json_encode(['success' => true, 'doctors' => $doctors]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_appointments':
        try {
            if ($userRole === 'patient') {
                // Patients only see their own appointments
                $stmt = $db->prepare("
                    SELECT a.*, d.name AS doctor_name, d.specialty AS doctor_specialty 
                    FROM appointments a
                    JOIN doctors d ON a.doctor_id = d.id
                    WHERE a.patient_id = ?
                    ORDER BY a.appointment_date ASC, a.time_slot ASC
                ");
                $stmt->execute([$userId]);
            } else {
                // Admins & Doctors see all appointments
                $stmt = $db->prepare("
                    SELECT a.*, d.name AS doctor_name, d.specialty AS doctor_specialty, u.username AS patient_name, u.email AS patient_email
                    FROM appointments a
                    JOIN doctors d ON a.doctor_id = d.id
                    JOIN users u ON a.patient_id = u.id
                    ORDER BY a.appointment_date ASC, a.time_slot ASC
                ");
                $stmt->execute();
            }
            $appointments = $stmt->fetchAll();
            echo json_encode(['success' => true, 'appointments' => $appointments]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'book_appointment':
        if ($userRole !== 'patient') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Only patients can book appointments.']);
            exit;
        }

        $doctorId = $_POST['doctor_id'] ?? null;
        $appointmentDate = $_POST['appointment_date'] ?? null;
        $timeSlot = $_POST['time_slot'] ?? null;
        $symptoms = trim($_POST['symptoms_description'] ?? '');

        if (!$doctorId || !$appointmentDate || !$timeSlot) {
            echo json_encode(['success' => false, 'message' => 'Doctor, date, and time slot are required.']);
            exit;
        }

        // Verify doctor exists
        try {
            $stmt = $db->prepare("SELECT id FROM doctors WHERE id = ?");
            $stmt->execute([$doctorId]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Selected doctor does not exist.']);
                exit;
            }

            // Check if slot is already booked for this doctor on this day
            $stmt = $db->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND time_slot = ? AND status != 'cancelled'");
            $stmt->execute([$doctorId, $appointmentDate, $timeSlot]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'This time slot is already booked. Please choose another time.']);
                exit;
            }

            // Insert
            $stmt = $db->prepare("
                INSERT INTO appointments (patient_id, doctor_id, appointment_date, time_slot, symptoms_description, status)
                VALUES (?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([$userId, $doctorId, $appointmentDate, $timeSlot, $symptoms]);

            echo json_encode(['success' => true, 'message' => 'Appointment booked successfully!']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'update_appointment':
        if ($userRole === 'patient') {
            // Patients can only cancel their own appointments
            $id = $_POST['id'] ?? null;
            $status = $_POST['status'] ?? '';
            
            if ($status !== 'cancelled') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Unauthorized action.']);
                exit;
            }

            try {
                $stmt = $db->prepare("SELECT id FROM appointments WHERE id = ? AND patient_id = ?");
                $stmt->execute([$id, $userId]);
                if (!$stmt->fetch()) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'You do not own this appointment.']);
                    exit;
                }

                $stmt = $db->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ? AND patient_id = ?");
                $stmt->execute([$id, $userId]);
                echo json_encode(['success' => true, 'message' => 'Appointment cancelled successfully.']);
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
        } else {
            // Admins/Doctors can approve, complete, or cancel any appointment
            $id = $_POST['id'] ?? null;
            $status = $_POST['status'] ?? '';

            if (!in_array($status, ['pending', 'approved', 'completed', 'cancelled'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid status.']);
                exit;
            }

            try {
                $stmt = $db->prepare("UPDATE appointments SET status = ? WHERE id = ?");
                $stmt->execute([$status, $id]);
                echo json_encode(['success' => true, 'message' => 'Appointment status updated.']);
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
        }
        break;

    case 'add_doctor':
        if ($userRole !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Only admins can add doctors.']);
            exit;
        }

        $name = trim($_POST['name'] ?? '');
        $specialty = trim($_POST['specialty'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $schedule = trim($_POST['schedule'] ?? '9:00 AM - 5:00 PM');

        if (empty($name) || empty($specialty) || empty($email) || empty($phone)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in name, specialty, email, and phone.']);
            exit;
        }

        try {
            // Check email uniqueness
            $stmt = $db->prepare("SELECT id FROM doctors WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Doctor email already registered.']);
                exit;
            }

            $stmt = $db->prepare("INSERT INTO doctors (name, specialty, email, phone, schedule) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $specialty, $email, $phone, $schedule]);
            echo json_encode(['success' => true, 'message' => 'Doctor added successfully.']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'delete_doctor':
        if ($userRole !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Only admins can delete doctors.']);
            exit;
        }

        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Doctor ID is required.']);
            exit;
        }

        try {
            $stmt = $db->prepare("DELETE FROM doctors WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Doctor removed successfully.']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_stats':
        try {
            $stats = [];
            if ($userRole === 'patient') {
                // Patient stats
                $stmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
                $stmt->execute([$userId]);
                $stats['total'] = (int)$stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = 'pending'");
                $stmt->execute([$userId]);
                $stats['pending'] = (int)$stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = 'approved'");
                $stmt->execute([$userId]);
                $stats['approved'] = (int)$stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = 'completed'");
                $stmt->execute([$userId]);
                $stats['completed'] = (int)$stmt->fetchColumn();
            } else {
                // Admin stats
                $stmt = $db->prepare("SELECT COUNT(*) FROM appointments");
                $stmt->execute();
                $stats['total'] = (int)$stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE status = 'pending'");
                $stmt->execute();
                $stats['pending'] = (int)$stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COUNT(*) FROM doctors");
                $stmt->execute();
                $stats['doctors'] = (int)$stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE status = 'completed'");
                $stmt->execute();
                $stats['treated'] = (int)$stmt->fetchColumn();
            }
            echo json_encode(['success' => true, 'stats' => $stats]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        break;
}
?>
