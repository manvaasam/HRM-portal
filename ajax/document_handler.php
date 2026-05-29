<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

// header('Content-Type: application/json'); // Moved down to avoid potential issues (actually keep it)
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'upload') {
    $emp_id = 0;
    $status = 'Approved';
    $uploaded_by = 'Admin';

    if (isAdminLoggedIn()) {
        $emp_id = (int)$_POST['emp_id'];
    } elseif (isEmployeeLoggedIn()) {
        $emp_id = (int)$_SESSION['emp_id'];
        $status = 'Pending';
        $uploaded_by = 'Employee';
    } else {
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit();
    }

    $doc_name = sanitize($_POST['doc_name']);
    
    if (!$emp_id || !$doc_name || !isset($_FILES['doc_file'])) {
        echo json_encode(['success' => false, 'message' => 'Required fields missing.']);
        exit();
    }

    $file = $_FILES['doc_file'];
    $allowed_types = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
    $max_size = 5 * 1024 * 1024; // 5MB

    if (!in_array($file['type'], $allowed_types)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only PDF, JPG, and PNG are allowed.']);
        exit();
    }

    if ($file['size'] > $max_size) {
        echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit.']);
        exit();
    }

    // Create upload directory if not exists
    $upload_dir = '../uploads/documents/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $new_filename = 'DOC_' . $emp_id . '_' . time() . '.' . $extension;
    $target_path = $upload_dir . $new_filename;
    $db_path = 'uploads/documents/' . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        $stmt = $pdo->prepare("INSERT INTO employee_documents (emp_id_fk, doc_name, file_path, status, uploaded_by) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$emp_id, $doc_name, $db_path, $status, $uploaded_by])) {
            if ($uploaded_by === 'Employee') {
                $admins = $pdo->query("SELECT id FROM admins")->fetchAll();
                foreach ($admins as $admin) {
                    createNotification(
                        $admin['id'],
                        'Admin',
                        'New Document Upload',
                        "A new document '$doc_name' has been uploaded by an employee.",
                        'admin/employees'
                    );
                }
            }
            echo json_encode(['success' => true, 'message' => 'Document uploaded successfully!']);
        } else {
            unlink($target_path); // Rollback file upload
            echo json_encode(['success' => false, 'message' => 'Failed to save document record in database.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file.']);
    }

} elseif ($action === 'delete') {
    $doc_id = (int)$_POST['doc_id'];
    $reason = sanitize($_POST['reason'] ?? '');

    if (!$doc_id || empty($reason)) {
        echo json_encode(['success' => false, 'message' => 'Document ID and deletion reason are required.']);
        exit();
    }

    // Verify ownership or admin status
    $stmt = $pdo->prepare("SELECT emp_id_fk, doc_name, uploaded_by FROM employee_documents WHERE id = ?");
    $stmt->execute([$doc_id]);
    $doc = $stmt->fetch();

    if (!$doc) {
        echo json_encode(['success' => false, 'message' => 'Document not found.']);
        exit();
    }

    $can_delete = false;
    if (isAdminLoggedIn()) {
        $can_delete = true;
    } elseif (isEmployeeLoggedIn() && $doc['emp_id_fk'] == $_SESSION['emp_id']) {
        // Only allow deleting personal uploads, or if verified by business logic
        if ($doc['uploaded_by'] == 'Employee') {
            $can_delete = true;
        } else {
            echo json_encode(['success' => false, 'message' => 'You cannot delete company-issued documents.']);
            exit();
        }
    }

    if (!$can_delete) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized deletion attempt.']);
        exit();
    }

    // Perform Soft Delete
    $del_stmt = $pdo->prepare("UPDATE employee_documents SET is_deleted = 1, deletion_reason = ?, deleted_at = NOW() WHERE id = ?");
    try {
        if ($del_stmt->execute([$reason, $doc_id])) {
            
            // Notify Admins if an Employee deleted their own doc
            if (isEmployeeLoggedIn()) {
                // Fetch full name from DB to be safe
                $stmt_name = $pdo->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
                $stmt_name->execute([$_SESSION['emp_id']]);
                $emp_data = $stmt_name->fetch();
                $emp_name = ($emp_data['first_name'] ?? 'Employee') . ' ' . ($emp_data['last_name'] ?? '');

                try {
                    $admins = $pdo->query("SELECT id FROM admins")->fetchAll();
                    foreach ($admins as $admin) {
                        createNotification(
                            $admin['id'],
                            'Admin',
                            'Document Deleted by Employee',
                            "'$emp_name' deleted document '{$doc['doc_name']}'. Reason: $reason",
                            'admin/employees'
                        );
                    }
                } catch (Throwable $e_notif) {
                    error_log("Notification Error (Non-fatal): " . $e_notif->getMessage());
                }
            }

            echo json_encode(['success' => true, 'message' => 'Document deleted successfully!']);
            exit();
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to process deletion in database.']);
        }
    } catch (Throwable $e) {
        error_log("Document Delete Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        exit();
    }
} elseif ($action === 'approve') {
    requireAdmin();
    $doc_id = (int)$_POST['doc_id'];
    $stmt = $pdo->prepare("UPDATE employee_documents SET status = 'Approved' WHERE id = ?");
    if ($stmt->execute([$doc_id])) {
        $emp_stmt = $pdo->prepare("SELECT emp_id_fk, doc_name FROM employee_documents WHERE id = ?");
        $emp_stmt->execute([$doc_id]);
        $doc = $emp_stmt->fetch();
        if ($doc) {
            createNotification(
                $doc['emp_id_fk'],
                'Employee',
                'Document Approved',
                "Your document '{$doc['doc_name']}' has been approved.",
                'employee/profile'
            );
        }
        echo json_encode(['success' => true, 'message' => 'Document approved successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to approve document.']);
    }
} elseif ($action === 'reject') {
    requireAdmin();
    $doc_id = (int)$_POST['doc_id'];
    $reason = sanitize($_POST['reason'] ?? '');
    if (empty($reason)) {
        echo json_encode(['success' => false, 'message' => 'Rejection reason is required.']);
        exit();
    }
    $stmt = $pdo->prepare("UPDATE employee_documents SET status = 'Rejected', rejection_reason = ? WHERE id = ?");
    if ($stmt->execute([$reason, $doc_id])) {
        $emp_stmt = $pdo->prepare("SELECT emp_id_fk, doc_name FROM employee_documents WHERE id = ?");
        $emp_stmt->execute([$doc_id]);
        $doc = $emp_stmt->fetch();
        if ($doc) {
            createNotification(
                $doc['emp_id_fk'],
                'Employee',
                'Document Rejected',
                "Your document '{$doc['doc_name']}' was rejected. Reason: $reason",
                'employee/profile'
            );
        }
        echo json_encode(['success' => true, 'message' => 'Document rejected successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to reject document.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>
