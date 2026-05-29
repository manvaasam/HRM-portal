<?php
header('Content-Type: application/json');
ob_start();
require_once dirname(__DIR__, 3) . '/includes/db.php';
require_once dirname(__DIR__, 3) . '/includes/auth.php';

if (ob_get_length()) ob_clean();

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$request_id = (int)($_POST['request_id'] ?? 0);
$message = trim($_POST['message'] ?? '');

$has_file = isset($_FILES['attachment']) && ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
$file_ok = isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK;

if (!$request_id || (empty($message) && !$has_file)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a message or attach a file.']);
    exit;
}

function supportUploadErrorMessage(int $code): string
{
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'File is too large. Maximum allowed size is 10 MB.';
        case UPLOAD_ERR_PARTIAL:
            return 'Upload was interrupted. Please try again.';
        case UPLOAD_ERR_NO_TMP_DIR:
        case UPLOAD_ERR_CANT_WRITE:
        case UPLOAD_ERR_EXTENSION:
            return 'Server could not save the file. Contact your administrator.';
        default:
            return 'Could not upload the attachment. Please try again.';
    }
}

try {
    $req_stmt = $pdo->prepare("SELECT * FROM support_requests WHERE id = ?");
    $req_stmt->execute([$request_id]);
    $request = $req_stmt->fetch();

    if (!$request) {
        echo json_encode(['success' => false, 'message' => 'Request not found.']);
        exit;
    }

    if (in_array($request['status'], ['Resolved', 'Approved'])) {
        echo json_encode(['success' => false, 'message' => 'This request has been resolved or approved. The chat is locked.']);
        exit;
    }

    $has_access = false;
    $sender_id = null;
    $sender_type = null;
    $sender_name = '';

    if (isAdminLoggedIn()) {
        $has_access = true;
        $sender_id = $_SESSION['admin_id'];
        $sender_type = 'admin';

        $admin_stmt = $pdo->prepare("SELECT full_name FROM admins WHERE id = ?");
        $admin_stmt->execute([$sender_id]);
        $sender_name = $admin_stmt->fetchColumn() ?: 'Admin';
    } else {
        $emp_id = $_SESSION['emp_id'];
        if ($request['employee_id'] == $emp_id || $request['manager_id'] == $emp_id || $request['assigned_to'] == $emp_id) {
            $has_access = true;
            $sender_id = $emp_id;
            $sender_type = 'employee';

            $emp_stmt = $pdo->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
            $emp_stmt->execute([$sender_id]);
            $emp_data = $emp_stmt->fetch();
            $sender_name = $emp_data['first_name'] . ' ' . $emp_data['last_name'];
        }
    }

    if (!$has_access) {
        echo json_encode(['success' => false, 'message' => 'You do not have permission to participate in this discussion.']);
        exit;
    }

    $attachment_path = null;

    if ($has_file) {
        if (!$file_ok) {
            $err = (int)($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE);
            echo json_encode(['success' => false, 'message' => supportUploadErrorMessage($err)]);
            exit;
        }

        $max_bytes = 10 * 1024 * 1024;
        if ($_FILES['attachment']['size'] > $max_bytes) {
            echo json_encode(['success' => false, 'message' => 'File is too large. Maximum allowed size is 10 MB.']);
            exit;
        }

        $upload_dir = dirname(__DIR__, 3) . '/uploads/support_chat/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $original_name = $_FILES['attachment']['name'];
        $file_info = pathinfo($original_name);
        $extension = strtolower($file_info['extension'] ?? '');
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'rar'];

        if (!in_array($extension, $allowed_exts, true)) {
            echo json_encode([
                'success' => false,
                'message' => 'File type not allowed. Use images, PDF, Office documents, text, or ZIP files.',
            ]);
            exit;
        }

        $safe_base = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file_info['filename'] ?? 'file');
        $filename = 'att_' . time() . '_' . uniqid() . '_' . substr($safe_base, 0, 40) . '.' . $extension;
        $dest_path = $upload_dir . $filename;

        if (!move_uploaded_file($_FILES['attachment']['tmp_name'], $dest_path)) {
            echo json_encode(['success' => false, 'message' => 'Could not save the attachment on the server.']);
            exit;
        }

        $attachment_path = 'uploads/support_chat/' . $filename;
    }

    $stmt = $pdo->prepare("
        INSERT INTO support_request_messages (request_id, sender_id, sender_type, message, attachment_path)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$request_id, $sender_id, $sender_type, $message, $attachment_path]);

    $notification_title = "New message in Support Request {$request['request_code']}";
    $notification_message = "{$sender_name}: " . (strlen($message) > 60 ? substr($message, 0, 57) . '...' : ($message ?: 'Sent an attachment'));
    if ($attachment_path) {
        $notification_message .= ' [Attachment]';
    }
    $notification_link = "modules/support_requests/shared/view_request?id={$request_id}";

    if ($sender_type === 'employee') {
        if ($sender_id == $request['employee_id']) {
            if ($request['manager_id']) {
                createNotification($request['manager_id'], 'Employee', $notification_title, $notification_message, $notification_link);
            }
            $admins_stmt = $pdo->query("SELECT id FROM admins");
            foreach ($admins_stmt->fetchAll(PDO::FETCH_COLUMN) as $admin_id) {
                createNotification($admin_id, 'Admin', $notification_title, $notification_message, $notification_link);
            }
        } else {
            createNotification($request['employee_id'], 'Employee', $notification_title, $notification_message, $notification_link);
            $admins_stmt = $pdo->query("SELECT id FROM admins");
            foreach ($admins_stmt->fetchAll(PDO::FETCH_COLUMN) as $admin_id) {
                createNotification($admin_id, 'Admin', $notification_title, $notification_message, $notification_link);
            }
            if ($request['assigned_to'] && $request['assigned_to'] != $sender_id) {
                createNotification($request['assigned_to'], 'Employee', $notification_title, $notification_message, $notification_link);
            }
        }
    } else {
        createNotification($request['employee_id'], 'Employee', $notification_title, $notification_message, $notification_link);
        if ($request['manager_id']) {
            createNotification($request['manager_id'], 'Employee', $notification_title, $notification_message, $notification_link);
        }
        if ($request['assigned_to']) {
            createNotification($request['assigned_to'], 'Employee', $notification_title, $notification_message, $notification_link);
        }
    }

    echo json_encode([
        'success' => true,
        'attachment_path' => $attachment_path,
    ]);

} catch (Throwable $t) {
    if (ob_get_length()) ob_clean();
    echo json_encode(['success' => false, 'message' => 'Failed to send message: ' . $t->getMessage()]);
}
