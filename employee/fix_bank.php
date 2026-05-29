<?php
require_once '../includes/db.php';
$stmt = $pdo->prepare("UPDATE employees SET 
    bank_name = 'State Bank of India', 
    holder_name = 'Madhan Kumar', 
    account_number = '30987654321', 
    ifsc_code = 'SBIN0001234', 
    upi_id = 'madhan@okaxis' 
    WHERE emp_id = 'EMP103'");
if ($stmt->execute()) {
    echo "<h1>SUCCESS!</h1><p>Madhan Kumar's bank details updated. Please go back to your profile and refresh.</p>";
} else {
    echo "<h1>FAILED!</h1>";
}
?>
