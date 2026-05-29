<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isEmployeeLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$emp_id = $_SESSION['emp_id'];

// --- Collect Fields ---
$first_name = sanitize($_POST['first_name'] ?? '');
$last_name  = sanitize($_POST['last_name'] ?? '');
$phone      = sanitize($_POST['phone'] ?? '');
$dob        = !empty($_POST['dob']) ? $_POST['dob'] : null;
$gender     = sanitize($_POST['gender'] ?? '');

$bank_name      = sanitize($_POST['bank_name'] ?? '');
$holder_name    = sanitize($_POST['holder_name'] ?? '');
$account_number = sanitize($_POST['account_number'] ?? '');
$ifsc_code      = sanitize($_POST['ifsc_code'] ?? '');
$upi_id         = sanitize($_POST['upi_id'] ?? '');
$address        = sanitize($_POST['address'] ?? '');

$emergency_contact_name  = sanitize($_POST['emergency_contact_name'] ?? '');
$emergency_contact_phone = sanitize($_POST['emergency_contact_phone'] ?? '');

$current_password = $_POST['current_password'] ?? '';

// --- Required Field Check ---
if (empty($first_name) || empty($last_name)) {
    echo json_encode(['success' => false, 'message' => 'First Name and Last Name are required.']);
    exit();
}

if (empty($current_password)) {
    echo json_encode(['success' => false, 'message' => 'Identity verification failed: Password is required.']);
    exit();
}

// --- Clean & Validate Emergency Contact Phone (only if provided) ---
if (!empty($emergency_contact_name) && !preg_match('/^[A-Za-z\s]+$/', $emergency_contact_name)) {
    echo json_encode(['success' => false, 'message' => 'Emergency Contact Name must contain only letters and spaces.']);
    exit();
}

if (!empty($emergency_contact_phone)) {
    $ec_phone = preg_replace('/[^0-9]/', '', $emergency_contact_phone);
    // Strip country code if present
    if (strpos($ec_phone, '91') === 0 && strlen($ec_phone) == 12) {
        $ec_phone = substr($ec_phone, 2);
    }
    if (strlen($ec_phone) !== 10) {
        echo json_encode(['success' => false, 'message' => 'Emergency Contact Phone must be exactly 10 digits.']);
        exit();
    }
    $emergency_contact_phone = '+91 ' . $ec_phone;
}

try {
    // --- Verify Password ---
    $auth_stmt = $pdo->prepare("SELECT password FROM employees WHERE id = ?");
    $auth_stmt->execute([$emp_id]);
    $user_pw = $auth_stmt->fetchColumn();

    if (!password_verify($current_password, $user_pw)) {
        echo json_encode(['success' => false, 'message' => 'Identity verification failed: Incorrect password.']);
        exit();
    }

    // --- Handle Optional File Upload ---
    $doc_uploaded = false;
    if (isset($_FILES['proof_doc']) && $_FILES['proof_doc']['error'] === UPLOAD_ERR_OK) {
        $file          = $_FILES['proof_doc'];
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        $max_size      = 5 * 1024 * 1024; // 5MB

        if (!in_array($file['type'], $allowed_types)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only PDF, JPG, and PNG are allowed.']);
            exit();
        }
        if ($file['size'] > $max_size) {
            echo json_encode(['success' => false, 'message' => 'Proof document exceeds 5MB limit.']);
            exit();
        }

        $upload_dir = '../uploads/documents/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $extension    = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_filename = 'PROOF_' . $emp_id . '_' . time() . '.' . $extension;
        $target_path  = $upload_dir . $new_filename;
        $db_path      = 'uploads/documents/' . $new_filename;

        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            $doc_stmt = $pdo->prepare("INSERT INTO employee_documents (emp_id_fk, doc_name, file_path, status, uploaded_by) VALUES (?, ?, ?, ?, ?)");
            $doc_stmt->execute([$emp_id, 'Profile Proof Document', $db_path, 'Pending', 'Employee']);
            $doc_uploaded = true;

            // Notify Admins
            $admins = $pdo->query("SELECT id FROM admins")->fetchAll();
            foreach ($admins as $admin) {
                createNotification(
                    $admin['id'],
                    'Admin',
                    'New Profile Proof Upload',
                    "An employee uploaded a new profile proof document.",
                    'admin/employees'
                );
            }
        }
    }

    // --- Update Employee Record ---
    $stmt = $pdo->prepare("
        UPDATE employees SET 
            first_name               = ?,
            last_name                = ?,
            phone                    = ?,
            dob                      = ?,
            gender                   = ?,
            bank_name                = ?,
            holder_name              = ?,
            account_number           = ?,
            ifsc_code                = ?,
            upi_id                   = ?,
            address                  = ?,
            emergency_contact_name   = ?,
            emergency_contact_phone  = ?
        WHERE id = ?
    ");

    if ($stmt->execute([
        $first_name, $last_name,
        $phone ?: null, $dob, $gender ?: null,
        $bank_name, $holder_name, $account_number, $ifsc_code, $upi_id,
        $address, $emergency_contact_name, $emergency_contact_phone,
        $emp_id
    ])) {
        $msg = 'Profile updated successfully!';
        if ($doc_uploaded) {
            $msg .= ' Proof document uploaded and pending admin approval.';
        }
        echo json_encode(['success' => true, 'message' => $msg]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update profile.']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
