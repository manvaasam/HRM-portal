<?php
// ajax/employee_handler.php - Employee CRUD AJAX backend
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

// Auto-generate Employee ID (MT0001, MT0002...) — strictly sequential
function generateEmpId($pdo) {
    // Parse the highest numeric suffix from existing emp_ids (e.g. 'MT0007' → 7)
    $stmt = $pdo->query("SELECT emp_id FROM employees ORDER BY id DESC LIMIT 50");
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $maxNum = 0;
    foreach ($rows as $empId) {
        // Extract trailing digits from emp_id (works for MT0001, EMP001, etc.)
        if (preg_match('/(\d+)$/', $empId, $matches)) {
            $num = (int)$matches[1];
            if ($num > $maxNum) {
                $maxNum = $num;
            }
        }
    }

    $next = $maxNum + 1;

    // Ensure uniqueness — loop until we find one that doesn't exist
    do {
        $candidate = 'MT' . str_pad($next, 4, '0', STR_PAD_LEFT);
        $check = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE emp_id = ?");
        $check->execute([$candidate]);
        if ($check->fetchColumn() == 0) break;
        $next++;
    } while (true);

    return $candidate;
}

// Check for cycle in employee reporting hierarchy
function wouldCreateCycle($emp_id, $proposed_manager_id, $pdo) {
    if (!$emp_id || !$proposed_manager_id) return false;
    if ($emp_id === $proposed_manager_id) return true;
    
    $current_id = $proposed_manager_id;
    $visited = [];
    
    while ($current_id !== null) {
        if ($current_id == $emp_id) {
            return true; // proposed manager reports to the employee, creating a cycle!
        }
        if (in_array($current_id, $visited)) {
            return true; // Cycle detected elsewhere
        }
        $visited[] = $current_id;
        
        $stmt = $pdo->prepare("SELECT reporting_manager_id FROM employees WHERE id = ?");
        $stmt->execute([$current_id]);
        $current_id = $stmt->fetchColumn() ?: null;
    }
    
    return false;
}

switch ($action) {
    case 'add':
        // Validation
        $first_name = sanitize($_POST['first_name'] ?? '');
        $last_name  = sanitize($_POST['last_name'] ?? '');
        $email      = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $phone      = sanitize($_POST['phone'] ?? '');
        $dob        = $_POST['dob'] ?? null;
        $gender     = $_POST['gender'] ?? null;
        $address    = sanitize($_POST['address'] ?? '');
        $dept_id    = (int)($_POST['dept_id'] ?? 0);
        $desig_id   = (int)($_POST['desig_id'] ?? 0);
        $join_date  = $_POST['join_date'] ?? null;
        $salary     = (float)($_POST['salary'] ?? 0);
        $status     = $_POST['status'] ?? 'Active';
        $password   = $_POST['password'] ?? '';
        $reporting_manager_id = !empty($_POST['reporting_manager_id']) ? (int)$_POST['reporting_manager_id'] : null;
        $is_top_level = isset($_POST['is_top_level']) ? 1 : 0;
        $is_manager = (isset($_POST['is_manager']) || $is_top_level === 1) ? 1 : 0;
        $bank_name      = sanitize($_POST['bank_name'] ?? '');
        $holder_name    = sanitize($_POST['holder_name'] ?? '');
        $account_number = sanitize($_POST['account_number'] ?? '');
        $ifsc_code      = sanitize($_POST['ifsc_code'] ?? '');
        $upi_id         = sanitize($_POST['upi_id'] ?? '');
        $emergency_contact_name  = sanitize($_POST['emergency_contact_name'] ?? '');
        $emergency_contact_phone = sanitize($_POST['emergency_contact_phone'] ?? '');
        if ($address === '') { $address = 'N/A'; }
        if ($emergency_contact_name === '') { $emergency_contact_name = 'N/A'; }
        if ($emergency_contact_phone === '') { $emergency_contact_phone = 'N/A'; }
        $resignation_period_days = (int)($_POST['resignation_period_days'] ?? 180);

        if (empty($first_name) || empty($last_name) || !$email) {
            echo json_encode(['success' => false, 'message' => 'First Name, Last Name, and Email are required.']);
            exit();
        }

        if (empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Password is required.']);
            exit();
        }

        if ($is_top_level === 1) {
            $reporting_manager_id = null; // Top-level boss reports to no one
            $check_top = $pdo->query("SELECT id, first_name, last_name FROM employees WHERE is_top_level = 1 AND status = 'Active'");
            $existing_top = $check_top->fetch();
            if ($existing_top) {
                echo json_encode(['success' => false, 'message' => "Only one top-level boss is allowed in the organization. Current boss: " . $existing_top['first_name'] . ' ' . $existing_top['last_name'] . "."]);
                exit();
            }
        } else {
            if (empty($reporting_manager_id)) {
                echo json_encode(['success' => false, 'message' => 'Reporting Manager is required. Only the top-level boss can have no manager.']);
                exit();
            }
        }

        // Check email unique
        $check = $pdo->prepare("SELECT id FROM employees WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email already exists.']);
            exit();
        }

        $emp_id  = generateEmpId($pdo);
        $hashed  = password_hash($password, PASSWORD_DEFAULT);

        ensureManagerColumns();
        $manager_welcome_seen = $is_manager ? 0 : 1;
        $new_db_id = null;

        try {
            $stmt = $pdo->prepare("
                INSERT INTO employees (emp_id, first_name, last_name, email, password, phone, dob, gender, address, dept_id, desig_id, join_date, salary, status, bank_name, holder_name, account_number, ifsc_code, upi_id, reporting_manager_id, is_top_level, is_manager, manager_welcome_seen, emergency_contact_name, emergency_contact_phone, resignation_period_days)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $emp_id, $first_name, $last_name, $email, $hashed,
                $phone ?: null, $dob ?: null, $gender ?: null, $address,
                $dept_id ?: null, $desig_id ?: null, $join_date ?: null, $salary, $status,
                $bank_name, $holder_name, $account_number, $ifsc_code, $upi_id,
                $reporting_manager_id, $is_top_level, $is_manager, $manager_welcome_seen,
                $emergency_contact_name, $emergency_contact_phone,
                $resignation_period_days
            ]);
        } catch (PDOException $e) {
            $stmt = $pdo->prepare("
                INSERT INTO employees (emp_id, first_name, last_name, email, password, phone, dob, gender, address, dept_id, desig_id, join_date, salary, status, bank_name, holder_name, account_number, ifsc_code, upi_id, reporting_manager_id, is_top_level, is_manager, emergency_contact_name, emergency_contact_phone, resignation_period_days)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $emp_id, $first_name, $last_name, $email, $hashed,
                $phone ?: null, $dob ?: null, $gender ?: null, $address,
                $dept_id ?: null, $desig_id ?: null, $join_date ?: null, $salary, $status,
                $bank_name, $holder_name, $account_number, $ifsc_code, $upi_id,
                $reporting_manager_id, $is_top_level, $is_manager,
                $emergency_contact_name, $emergency_contact_phone,
                $resignation_period_days
            ]);
        }
        $new_db_id = (int)$pdo->lastInsertId();

        if ($is_manager && $new_db_id) {
            notifyManagerPromotion($new_db_id, trim($first_name . ' ' . $last_name));
        }

        echo json_encode(['success' => true, 'message' => "Employee $emp_id added successfully!"]);
        break;

    case 'edit':
        $id         = (int)($_POST['emp_db_id'] ?? 0);
        $first_name = sanitize($_POST['first_name'] ?? '');
        $last_name  = sanitize($_POST['last_name'] ?? '');
        $email      = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $phone      = sanitize($_POST['phone'] ?? '');
        $dob        = $_POST['dob'] ?? null;
        $gender     = $_POST['gender'] ?? null;
        $address    = sanitize($_POST['address'] ?? '');
        $dept_id    = (int)($_POST['dept_id'] ?? 0);
        $desig_id   = (int)($_POST['desig_id'] ?? 0);
        $join_date  = $_POST['join_date'] ?? null;
        $salary     = (float)($_POST['salary'] ?? 0);
        $status     = $_POST['status'] ?? 'Active';
        $reporting_manager_id = !empty($_POST['reporting_manager_id']) ? (int)$_POST['reporting_manager_id'] : null;
        $is_top_level = isset($_POST['is_top_level']) ? 1 : 0;
        $is_manager = (isset($_POST['is_manager']) || $is_top_level === 1) ? 1 : 0;
        $bank_name      = sanitize($_POST['bank_name'] ?? '');
        $holder_name    = sanitize($_POST['holder_name'] ?? '');
        $account_number = sanitize($_POST['account_number'] ?? '');
        $ifsc_code      = sanitize($_POST['ifsc_code'] ?? '');
        $upi_id         = sanitize($_POST['upi_id'] ?? '');
        $emergency_contact_name  = sanitize($_POST['emergency_contact_name'] ?? '');
        $emergency_contact_phone = sanitize($_POST['emergency_contact_phone'] ?? '');
        if ($address === '') { $address = 'N/A'; }
        if ($emergency_contact_name === '') { $emergency_contact_name = 'N/A'; }
        if ($emergency_contact_phone === '') { $emergency_contact_phone = 'N/A'; }
        $resignation_period_days = (int)($_POST['resignation_period_days'] ?? 180);

        if ($is_top_level === 1) {
            $reporting_manager_id = null; // Top-level boss
            $check_top = $pdo->prepare("SELECT id FROM employees WHERE is_top_level = 1 AND id != ? AND status = 'Active'");
            $check_top->execute([$id]);
            if ($check_top->fetch()) {
                echo json_encode(['success' => false, 'message' => "Only one top-level boss is allowed."]);
                exit();
            }
        } else {
            if (empty($reporting_manager_id)) {
                echo json_encode(['success' => false, 'message' => 'Reporting Manager is required.']);
                exit();
            }
            if (wouldCreateCycle($id, $reporting_manager_id, $pdo)) {
                echo json_encode(['success' => false, 'message' => 'Reporting loop detected.']);
                exit();
            }
        }

        if (!$id || empty($first_name) || !$email) {
            echo json_encode(['success' => false, 'message' => 'ID, First Name, Last Name, and Email are required.']);
            exit();
        }

        ensureManagerColumns();
        $prev_stmt = $pdo->prepare("SELECT is_manager FROM employees WHERE id = ?");
        $prev_stmt->execute([$id]);
        $was_manager = (int)$prev_stmt->fetchColumn();
        $promoted_to_manager = ($is_manager === 1 && $was_manager === 0);
        $manager_welcome_seen = $promoted_to_manager ? 0 : null;

        if ($promoted_to_manager) {
            $stmt = $pdo->prepare("
                UPDATE employees SET
                    first_name=?, last_name=?, email=?, phone=?, dob=?,
                    gender=?, address=?, dept_id=?, desig_id=?,
                    join_date=?, salary=?, status=?,
                    bank_name=?, holder_name=?, account_number=?, ifsc_code=?, upi_id=?,
                    reporting_manager_id=?, is_top_level=?, is_manager=?, manager_welcome_seen=0,
                    emergency_contact_name=?, emergency_contact_phone=?,
                    resignation_period_days=?
                WHERE id=?
            ");
        } else {
            $stmt = $pdo->prepare("
                UPDATE employees SET
                    first_name=?, last_name=?, email=?, phone=?, dob=?,
                    gender=?, address=?, dept_id=?, desig_id=?,
                    join_date=?, salary=?, status=?,
                    bank_name=?, holder_name=?, account_number=?, ifsc_code=?, upi_id=?,
                    reporting_manager_id=?, is_top_level=?, is_manager=?,
                    emergency_contact_name=?, emergency_contact_phone=?,
                    resignation_period_days=?
                WHERE id=?
            ");
        }

        $params = [
            $first_name, $last_name, $email,
            $phone ?: null, $dob ?: null, $gender ?: null, $address,
            $dept_id ?: null, $desig_id ?: null, $join_date ?: null,
            $salary, $status,
            $bank_name, $holder_name, $account_number, $ifsc_code, $upi_id,
            $reporting_manager_id, $is_top_level, $is_manager,
            $emergency_contact_name, $emergency_contact_phone,
            $resignation_period_days,
            $id
        ];
        $stmt->execute($params);

        if ($promoted_to_manager) {
            notifyManagerPromotion($id, trim($first_name . ' ' . $last_name));
        }

        echo json_encode(['success' => true, 'message' => 'Employee updated successfully!']);
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid employee ID.']);
            exit();
        }
        $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
        if ($stmt->execute([$id])) {
            echo json_encode(['success' => true, 'message' => 'Employee deleted successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete employee.']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>
