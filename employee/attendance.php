<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireEmployee();

$emp_id = $_SESSION['emp_id'];

// Filters
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');

// Fetch attendance records
$stmt = $pdo->prepare("
    SELECT * FROM attendance
    WHERE emp_id_fk = ? AND MONTH(date) = ? AND YEAR(date) = ?
    ORDER BY date DESC
");
$stmt->execute([$emp_id, $month, $year]);
$records = $stmt->fetchAll();

// Summary counts
$present = count(array_filter($records, fn($r) => $r['status'] === 'Present'));
$absent  = count(array_filter($records, fn($r) => $r['status'] === 'Absent'));
$late    = count(array_filter($records, fn($r) => $r['status'] === 'Late'));
$leave   = count(array_filter($records, fn($r) => $r['status'] === 'On Leave'));
$wfh     = count(array_filter($records, fn($r) => $r['status'] === 'WFH'));

$months_list = ['January','February','March','April','May','June','July','August','September','October','November','December'];

include_once '../includes/header.php';
?>

<div class="page-header">
    <h1>My Attendance</h1>
    <p style="color:#888; margin-top:5px; font-size:0.9rem;">Your monthly attendance history</p>
</div>

<!-- Month Switcher -->
<div class="card-table" style="margin-bottom:20px; padding:15px 20px;">
    <form method="GET" class="flex-responsive" style="align-items:center;">
        <div>
            <select name="month" class="form-input" style="padding:9px 14px;" onchange="this.form.submit()">
                <?php foreach ($months_list as $i => $m): ?>
                <option value="<?= $i+1 ?>" <?= $month == $i+1 ? 'selected' : '' ?>><?= $m ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <select name="year" class="form-input" style="padding:9px 14px;" onchange="this.form.submit()">
                <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
    </form>
</div>

<!-- Stats Summary -->
<div class="grid-4" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-info"><h3>Present</h3><p><?= $present ?></p></div>
        <div class="stat-icon" style="background:#e8f5e9; color:#1e8731;"><i class="fas fa-check-circle"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info"><h3>Absent</h3><p><?= $absent ?></p></div>
        <div class="stat-icon" style="background:#fce4ec; color:#c62828;"><i class="fas fa-times-circle"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info"><h3>Late</h3><p><?= $late ?></p></div>
        <div class="stat-icon" style="background:#fff8e1; color:#f57f17;"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info"><h3>WFH</h3><p><?= $wfh ?></p></div>
        <div class="stat-icon" style="background:#e3f2fd; color:#1565c0;"><i class="fas fa-laptop-house"></i></div>
    </div>
</div>

<!-- Attendance Records -->
<div class="card-table">
    <div class="table-header">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22;">Attendance Log — <?= $months_list[$month-1] ?> <?= $year ?></h3>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Day</th>
                    <th>Status</th>
                    <th>Punch In</th>
                    <th>Idle Time</th>
                    <th>Effective Work</th>
                    <th>Punch Out</th>
                </tr>
            </thead>
            <tbody>

                <?php foreach ($records as $rec): ?>
                <tr>
                    <td style="font-weight:600; white-space: nowrap;"><?= date('d M Y', strtotime($rec['date'])) ?></td>
                    <td style="color:#888; white-space: nowrap;"><?= date('l', strtotime($rec['date'])) ?></td>
                    <td>
                        <?php
                        $badge_class = match($rec['status']) {
                            'Present' => 'badge-present',
                            'Absent'  => 'badge-absent',
                            'Late'    => 'badge-pending',
                            'On Leave'=> 'badge-pending',
                            'WFH'     => 'badge-present',
                            default   => 'badge-pending',
                        };
                        ?>
                        <span class="badge <?= $badge_class ?>"><?= $rec['status'] ?></span>
                    </td>
                    <td><?= $rec['clock_in'] ? date('h:i A', strtotime($rec['clock_in'])) : '—' ?></td>
                    <td style="color:#e67e22; font-weight:500;">
                        <?php
                        $display_idle = $rec['idle_minutes'] ?? 0;
                        if ($rec['clock_in'] && $rec['clock_out']) {
                            $start = new DateTime($rec['clock_in']);
                            $end = new DateTime($rec['clock_out']);
                            $total_diff = $start->diff($end);
                            $total_minutes = ($total_diff->h * 60) + $total_diff->i;
                            $display_idle = min((int)$display_idle, $total_minutes);
                        }
                        if ($display_idle > 0) {
                            $h = floor($display_idle / 60);
                            $m = $display_idle % 60;
                            echo $h > 0 ? "{$h} hr {$m} min" : "{$m} min";
                        } else {
                            echo '—';
                        }
                        ?>
                    </td>
                    <td style="font-weight:700; color:#1e8731;">
                        <?php
                        if ($rec['clock_in'] && $rec['clock_out']) {
                            $start = new DateTime($rec['clock_in']);
                            $end = new DateTime($rec['clock_out']);
                            $total_diff = $start->diff($end);
                            $total_minutes = ($total_diff->h * 60) + $total_diff->i;
                            $effective_minutes = max(0, $total_minutes - (int)($rec['idle_minutes'] ?? 0));
                            
                            $h = floor($effective_minutes / 60);
                            $m = $effective_minutes % 60;
                            echo "{$h} hr {$m} min";
                        } else {
                            echo '—';
                        }
                        ?>
                    </td>
                    <td><?= $rec['clock_out'] ? date('h:i A', strtotime($rec['clock_out'])) : '—' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
