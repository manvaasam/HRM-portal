<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireEmployee();

$holidays = $pdo->query("SELECT * FROM holidays ORDER BY date ASC")->fetchAll();

include_once '../includes/header.php';
?>

<div class="page-header">
    <h1>Company Holidays</h1>
    <p style="color:#888; margin-top:5px; font-size:0.9rem;">Official company holiday list for <?= date('Y') ?></p>
</div>

<style>
/* Responsive layout for Holidays page */
.holidays-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 20px;
}
.card-table {
    overflow-x: auto;
}
@media (max-width: 768px) {
    .holidays-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="holidays-grid">
    <!-- Holiday List -->
    <div class="card-table">
        <div class="table-header">
            <h3 style="font-size:1rem; font-weight:600; color:#422b22;">Holiday List (<?= date('Y') ?>)</h3>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Holiday</th>
                    <th>Date</th>
                    <th>Day</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($holidays)): ?>
                <tr>
                    <td colspan="3" style="text-align:center; padding:30px; color:#999;">No holidays listed yet.</td>
                </tr>
                <?php endif; ?>
                <?php foreach ($holidays as $holiday): 
                    $isPast = strtotime($holiday['date']) < strtotime(date('Y-m-d'));
                ?>
                <tr style="<?= $isPast ? 'opacity: 0.6;' : '' ?>">
                    <td>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <span style="width:32px; height:32px; background:linear-gradient(135deg, #e8f5e9, #c8e6c9); border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:0.9rem;">🏖️</span>
                            <span style="font-weight:600;"><?= sanitize($holiday['name']) ?></span>
                            <?php if($isPast): ?>
                                <small style="background:#eee; padding:2px 6px; border-radius:4px; font-size:0.7rem;">Past</small>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><?= date('d M Y', strtotime($holiday['date'])) ?></td>
                    <td style="color:#888; font-size:0.85rem;"><?= date('l', strtotime($holiday['date'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Upcoming Holidays Card -->
    <div class="card-table" style="padding:25px;">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22; margin-bottom:20px;">Upcoming Holidays</h3>
        <?php
        $upcoming = array_filter($holidays, fn($h) => strtotime($h['date']) >= strtotime(date('Y-m-d')));
        if (empty($upcoming)):
        ?>
            <div style="text-align:center; padding:20px;">
                <i class="fas fa-calendar-times" style="font-size:2rem; color:#eee; margin-bottom:10px; display:block;"></i>
                <p style="color:#999;">No upcoming holidays.</p>
            </div>
        <?php else: ?>
            <?php foreach (array_slice($upcoming, 0, 8) as $h): ?>
            <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 0; border-bottom:1px solid #f5f5f5;">
                <div>
                    <div style="font-weight:600; font-size:0.9rem;"><?= sanitize($h['name']) ?></div>
                    <div style="font-size:0.75rem; color:#888;"><?= date('l', strtotime($h['date'])) ?></div>
                </div>
                <div style="background:#e8f5e9; color:#1e8731; padding:5px 10px; border-radius:8px; font-size:0.8rem; font-weight:600;">
                    <?= date('d M', strtotime($h['date'])) ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
