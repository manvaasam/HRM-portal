<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../models/Asset.php';
require_once '../models/AssetAssignment.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$assetModel = new Asset($pdo);
$assignmentModel = new AssetAssignment($pdo);

try {
    switch ($action) {
        case 'add_asset':
            requireAdmin();
            $data = [
                'name' => $_POST['name'],
                'asset_code' => $_POST['asset_code'] ?? '',
                'category_id' => $_POST['category_id'],
                'brand' => $_POST['brand'],
                'serial_number' => $_POST['serial_number'],
                'purchase_date' => $_POST['purchase_date'],
                'warranty_end_date' => $_POST['warranty_end_date'],
                'status' => 'Available',
                'description' => $_POST['description']
            ];
            $result = $assetModel->create($data);
            echo json_encode(['success' => $result, 'message' => $result ? 'Asset added successfully' : 'Failed to add asset']);
            break;

        case 'add_category':
            requireAdmin();
            $name = $_POST['name'];
            $stmt = $pdo->prepare("INSERT INTO asset_categories (name) VALUES (?)");
            $result = $stmt->execute([$name]);
            echo json_encode(['success' => $result, 'message' => $result ? 'Category added successfully' : 'Failed to add category']);
            break;

        case 'delete_category':
            requireAdmin();
            $id = $_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM asset_categories WHERE id = ?");
            $result = $stmt->execute([$id]);
            echo json_encode(['success' => $result, 'message' => $result ? 'Category deleted successfully' : 'Failed to delete category']);
            break;

        case 'update_asset':
            requireAdmin();
            $id = $_POST['id'];
            $data = [
                'name' => $_POST['name'],
                'category_id' => $_POST['category_id'],
                'brand' => $_POST['brand'],
                'serial_number' => $_POST['serial_number'],
                'purchase_date' => $_POST['purchase_date'],
                'warranty_end_date' => $_POST['warranty_end_date'],
                'status' => $_POST['status'],
                'description' => $_POST['description']
            ];
            $result = $assetModel->update($id, $data);
            echo json_encode(['success' => $result, 'message' => $result ? 'Asset updated successfully' : 'Failed to update asset']);
            break;

        case 'delete_asset':
            requireAdmin();
            $id = $_POST['id'];
            $result = $assetModel->delete($id);
            echo json_encode(['success' => $result, 'message' => $result ? 'Asset deleted successfully' : 'Failed to delete asset']);
            break;

        case 'assign_asset':
            requireAdmin();
            $data = [
                'asset_id' => $_POST['asset_id'],
                'employee_id' => $_POST['employee_id'],
                'assigned_by' => $_SESSION['admin_id'],
                'assigned_date' => $_POST['assigned_date'],
                'expected_return_date' => $_POST['expected_return_date'] ?? null,
                'notes' => $_POST['notes'] ?? ''
            ];
            
            // Check if asset is available
            $asset = $assetModel->getById($data['asset_id']);
            if ($asset['status'] !== 'Available') {
                echo json_encode(['success' => false, 'message' => 'Asset is not available for assignment']);
                exit;
            }

            $result = $assignmentModel->assign($data);
            if ($result) {
                // Notify employee
                createNotification(
                    $data['employee_id'],
                    'Employee',
                    'New Asset Assigned',
                    'A new asset (' . $asset['name'] . ') has been assigned to you.',
                    'employee/my_assets.php'
                );
            }
            echo json_encode(['success' => $result, 'message' => $result ? 'Asset assigned successfully' : 'Failed to assign asset']);
            break;

        case 'return_asset':
            requireAdmin();
            $assignment_id = $_POST['assignment_id'];
            $return_date = $_POST['return_date'];
            $notes = $_POST['notes'] ?? '';
            $result = $assignmentModel->returnAsset($assignment_id, $return_date, $notes);
            echo json_encode(['success' => $result, 'message' => $result ? 'Asset returned successfully' : 'Failed to process return']);
            break;

        case 'report_issue':
            $data = [
                'asset_id' => !empty($_POST['asset_id']) ? $_POST['asset_id'] : null,
                'employee_id' => $_SESSION['emp_id'] ?? $_POST['employee_id'],
                'issue_type' => $_POST['issue_type'] ?? 'Others',
                'issue_description' => $_POST['issue_description']
            ];
            $result = $assignmentModel->reportIssue($data);
            if ($result) {
                // Notify admins
                $admins = $pdo->query("SELECT id FROM admins")->fetchAll();
                foreach ($admins as $admin) {
                    createNotification(
                        $admin['id'],
                        'Admin',
                        'Asset Issue Reported',
                        'An issue has been reported for an asset.',
                        'admin/asset_issues.php'
                    );
                }
            }
            echo json_encode(['success' => $result, 'message' => $result ? 'Issue reported successfully' : 'Failed to report issue']);
            break;


        case 'get_asset':
            $id = $_GET['id'];
            $asset = $assetModel->getById($id);
            echo json_encode(['success' => true, 'data' => $asset]);
            break;

        case 'get_history':
            $id = $_GET['asset_id'];
            $history = $assignmentModel->getAssetHistory($id);
            echo json_encode(['success' => true, 'data' => $history]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
