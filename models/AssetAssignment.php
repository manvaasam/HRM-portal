<?php
class AssetAssignment {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function assign($data) {
        try {
            $this->pdo->beginTransaction();

            // 1. Insert assignment record
            $sql = "INSERT INTO asset_assignments (asset_id, employee_id, assigned_by, assigned_date, expected_return_date, notes, status) 
                    VALUES (?, ?, ?, ?, ?, ?, 'Active')";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $data['asset_id'],
                $data['employee_id'],
                $data['assigned_by'],
                $data['assigned_date'],
                $data['expected_return_date'] ?? null,
                $data['notes'] ?? ''
            ]);

            // 2. Update asset status to 'Assigned'
            $stmt = $this->pdo->prepare("UPDATE assets SET status = 'Assigned' WHERE id = ?");
            $stmt->execute([$data['asset_id']]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    public function returnAsset($assignment_id, $return_date, $notes = '') {
        try {
            $this->pdo->beginTransaction();

            // 1. Get asset_id from assignment
            $stmt = $this->pdo->prepare("SELECT asset_id FROM asset_assignments WHERE id = ?");
            $stmt->execute([$assignment_id]);
            $assignment = $stmt->fetch();
            
            if (!$assignment) throw new Exception("Assignment not found");

            // 2. Update assignment status to 'Returned'
            $stmt = $this->pdo->prepare("UPDATE asset_assignments SET status = 'Returned', return_date = ?, notes = CONCAT(notes, '\nReturn Notes: ', ?) WHERE id = ?");
            $stmt->execute([$return_date, $notes, $assignment_id]);

            // 3. Update asset status to 'Available'
            $stmt = $this->pdo->prepare("UPDATE assets SET status = 'Available' WHERE id = ?");
            $stmt->execute([$assignment['asset_id']]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    public function getAssetHistory($asset_id) {
        $sql = "SELECT aa.*, e.first_name, e.last_name, e.emp_id, adm.full_name as admin_name 
                FROM asset_assignments aa 
                JOIN employees e ON aa.employee_id = e.id 
                JOIN admins adm ON aa.assigned_by = adm.id 
                WHERE aa.asset_id = ? 
                ORDER BY aa.assigned_date DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asset_id]);
        return $stmt->fetchAll();
    }

    public function getEmployeeAssets($employee_id) {
        $sql = "SELECT aa.*, a.name as asset_name, a.asset_code, a.brand, a.serial_number, c.name as category_name 
                FROM asset_assignments aa 
                JOIN assets a ON aa.asset_id = a.id 
                LEFT JOIN asset_categories c ON a.category_id = c.id 
                WHERE aa.employee_id = ? AND aa.status = 'Active' 
                ORDER BY aa.assigned_date DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$employee_id]);
        return $stmt->fetchAll();
    }

    public function reportIssue($data) {
        $sql = "INSERT INTO asset_issue_reports (asset_id, employee_id, issue_type, issue_description, status) VALUES (?, ?, ?, ?, 'Pending')";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['asset_id'],
            $data['employee_id'],
            $data['issue_type'] ?? 'Others',
            $data['issue_description']
        ]);
    }

    public function getRecentAssignments($limit = 5) {
        $sql = "SELECT aa.*, a.name as asset_name, e.first_name, e.last_name 
                FROM asset_assignments aa 
                JOIN assets a ON aa.asset_id = a.id 
                JOIN employees e ON aa.employee_id = e.id 
                ORDER BY aa.created_at DESC LIMIT ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}
?>
