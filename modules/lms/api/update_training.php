<?php
// API: Update an existing training (title, description, mandatory) + manage modules
// Strategy:
//   - Update training header fields
//   - Delete modules that were removed (sent in 'deleted_modules' array)
//   - Update existing modules that are unchanged
//   - Insert brand new modules added during edit
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$training_id  = (int)($_POST['training_id'] ?? 0);
$title        = sanitize($_POST['title'] ?? '');
$description  = sanitize($_POST['description'] ?? '');
$is_mandatory = isset($_POST['is_mandatory']) ? 1 : 0;

if (!$training_id || !$title) {
    echo json_encode(['success' => false, 'message' => 'Training ID and title are required.']);
    exit();
}

try {
    $pdo->beginTransaction();

    // 1. Update training header
    $stmt = $pdo->prepare("UPDATE trainings SET title = ?, description = ?, is_mandatory = ? WHERE id = ?");
    $stmt->execute([$title, $description, $is_mandatory, $training_id]);

    // 2. Delete removed modules (and their questions)
    $deleted_modules = isset($_POST['deleted_modules']) ? json_decode($_POST['deleted_modules'], true) : [];
    if (!empty($deleted_modules)) {
        foreach ($deleted_modules as $mod_id) {
            $mod_id = (int)$mod_id;
            if ($mod_id > 0) {
                // Delete questions for this module first
                $pdo->prepare("DELETE FROM training_questions WHERE module_id = ?")->execute([$mod_id]);
                // Delete progress for this module
                $pdo->prepare("DELETE FROM training_progress WHERE module_id = ?")->execute([$mod_id]);
                // Delete the module
                $pdo->prepare("DELETE FROM training_modules WHERE id = ? AND training_id = ?")->execute([$mod_id, $training_id]);
            }
        }
    }

    // 3. Update existing modules (title + description update only — content path stays unless new file uploaded)
    if (isset($_POST['existing_modules']) && is_array($_POST['existing_modules'])) {
        foreach ($_POST['existing_modules'] as $mod_id => $mod) {
            $mod_id    = (int)$mod_id;
            $m_title   = sanitize($mod['title'] ?? '');
            $m_type    = $mod['type'] ?? 'content';

            if (!$mod_id || !$m_title) continue;

            // Check if new file uploaded for this existing module
            $file_key = "existing_module_file_" . $mod_id;
            if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
                $file       = $_FILES[$file_key];
                $upload_dir = '../uploads/trainings/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

                $extension    = pathinfo($file['name'], PATHINFO_EXTENSION);
                $new_filename = 'MOD_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
                $target_path  = $upload_dir . $new_filename;

                if (move_uploaded_file($file['tmp_name'], $target_path)) {
                    $new_content_path = 'modules/lms/uploads/trainings/' . $new_filename;
                    $pdo->prepare("UPDATE training_modules SET title = ?, content_path = ? WHERE id = ? AND training_id = ?")
                        ->execute([$m_title, $new_content_path, $mod_id, $training_id]);
                } else {
                    $pdo->prepare("UPDATE training_modules SET title = ? WHERE id = ? AND training_id = ?")
                        ->execute([$m_title, $mod_id, $training_id]);
                }
            } else {
                // Update title only (and URL if content type is link)
                $m_url = sanitize($mod['url'] ?? '');
                if ($m_url) {
                    $pdo->prepare("UPDATE training_modules SET title = ?, content_path = ? WHERE id = ? AND training_id = ?")
                        ->execute([$m_title, $m_url, $mod_id, $training_id]);
                } else {
                    $pdo->prepare("UPDATE training_modules SET title = ? WHERE id = ? AND training_id = ?")
                        ->execute([$m_title, $mod_id, $training_id]);
                }
            }
        }
    }

    // 4. Get current highest order_no for this training
    $stmt = $pdo->prepare("SELECT COALESCE(MAX(order_no), 0) FROM training_modules WHERE training_id = ?");
    $stmt->execute([$training_id]);
    $order_no = (int)$stmt->fetchColumn() + 1;

    // 5. Insert new modules added during edit
    if (isset($_POST['new_modules']) && is_array($_POST['new_modules'])) {
        foreach ($_POST['new_modules'] as $idx => $mod) {
            $m_title        = sanitize($mod['title'] ?? '');
            $m_type         = $mod['type'] ?? 'content';
            $m_content_type = $mod['content_type'] ?? 'pdf';
            $m_content_path = sanitize($mod['url'] ?? '');

            // Handle Assessment Method for new modules
            if ($m_type === 'assessment') {
                $method = $mod['assessment_method'] ?? 'manual';
                if ($method === 'external') {
                    $m_content_path = sanitize($mod['external_url'] ?? '');
                    $m_content_type = 'link';
                }
            }

            if (!$m_title) continue;

            // Handle file upload for new module
            $file_key = "new_module_file_" . $idx;
            if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
                $file       = $_FILES[$file_key];
                $upload_dir = '../uploads/trainings/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

                $extension    = pathinfo($file['name'], PATHINFO_EXTENSION);
                $new_filename = 'MOD_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
                $target_path  = $upload_dir . $new_filename;

                if (move_uploaded_file($file['tmp_name'], $target_path)) {
                    $m_content_path = 'modules/lms/uploads/trainings/' . $new_filename;
                }
            }

            $stmt = $pdo->prepare("INSERT INTO training_modules (training_id, title, module_type, content_type, content_path, order_no) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$training_id, $m_title, $m_type, $m_content_type, $m_content_path, $order_no++]);
            $new_module_id = $pdo->lastInsertId();

            // Insert questions for new assessment modules
            if ($m_type === 'assessment' && isset($mod['questions']) && is_array($mod['questions'])) {
                foreach ($mod['questions'] as $q) {
                    $pdo->prepare("INSERT INTO training_questions (module_id, question, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?, ?)")
                        ->execute([$new_module_id, $q['text'], $q['a'], $q['b'], $q['c'], $q['d'], $q['correct']]);
                }
            }
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Training updated successfully!']);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
