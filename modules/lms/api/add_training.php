<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->beginTransaction();
    try {
        $title = sanitize($_POST['title']);
        $description = sanitize($_POST['description']);
        $is_mandatory = isset($_POST['is_mandatory']) ? 1 : 0;
        $created_by = $_SESSION['admin_id'] ?? 0;

        if (!$title) {
            echo json_encode(['success' => false, 'message' => 'Training title is required.']);
            exit();
        }

        // Bug 8 Fix: Require at least one module
        if (empty($_POST['modules']) || !is_array($_POST['modules'])) {
            echo json_encode(['success' => false, 'message' => 'Please add at least one module to the training.']);
            exit();
        }

        // Insert Parent Training
        // We still keep the main content_type/path for backward compatibility if needed, 
        // but primarily we use modules now.
        $stmt = $pdo->prepare("INSERT INTO trainings (title, description, content_type, content_path, is_mandatory, created_by, is_modular) VALUES (?, ?, 'link', '', ?, ?, 1)");
        $stmt->execute([$title, $description, $is_mandatory, $created_by]);
        $training_id = $pdo->lastInsertId();

        // Handle Modules
        if (isset($_POST['modules']) && is_array($_POST['modules'])) {
            $order_no = 1;
            foreach ($_POST['modules'] as $idx => $mod) {
                $m_title = sanitize($mod['title']);
                $m_type = $mod['type']; // 'content', 'assessment', 'certificate'
                $m_content_type = $mod['content_type'] ?? 'pdf';
                $m_content_path = $mod['url'] ?? '';

                // Handle Assessment Method
                if ($m_type === 'assessment') {
                    $method = $mod['assessment_method'] ?? 'manual';
                    if ($method === 'external') {
                        $m_content_path = $mod['external_url'] ?? '';
                        $m_content_type = 'link'; // Treat Google Form as a link content
                    }
                }

                // Handle File Upload for this module
                $file_key = "module_file_" . $idx;
                if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES[$file_key];
                    $upload_dir = '../uploads/trainings/';
                    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

                    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $new_filename = 'MOD_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
                    $target_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $target_path)) {
                        $m_content_path = 'modules/lms/uploads/trainings/' . $new_filename;
                    }
                }

                $stmt = $pdo->prepare("INSERT INTO training_modules (training_id, title, module_type, content_type, content_path, order_no) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$training_id, $m_title, $m_type, $m_content_type, $m_content_path, $order_no++]);
                $module_id = $pdo->lastInsertId();

                // Handle Questions if it's an assessment
                if ($m_type === 'assessment' && isset($mod['questions']) && is_array($mod['questions'])) {
                    foreach ($mod['questions'] as $q) {
                        $q_stmt = $pdo->prepare("INSERT INTO training_questions (module_id, question, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $q_stmt->execute([$module_id, $q['text'], $q['a'], $q['b'], $q['c'], $q['d'], $q['correct']]);
                    }
                }
            }
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Modular Training created successfully!']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
