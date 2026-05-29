<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

$holidays = $pdo->query("SELECT * FROM holidays ORDER BY date ASC")->fetchAll();

include_once '../includes/header.php';
?>

<div class="page-header" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h1>Holiday Management</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">Manage company holidays and events</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('addHolidayModal')">
        <i class="fas fa-plus"></i> Add Holiday
    </button>
</div>

<div style="display:grid; grid-template-columns: 1.5fr 1fr; gap:20px;">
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
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="holidayTableBody">

                <?php foreach ($holidays as $holiday): ?>
                <tr>
                    <td>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <span style="width:32px; height:32px; background:linear-gradient(135deg, #e8f5e9, #c8e6c9); border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:0.9rem;">🏖️</span>
                            <span style="font-weight:600;"><?= sanitize($holiday['name']) ?></span>
                        </div>
                    </td>
                    <td><?= date('d M Y', strtotime($holiday['date'])) ?></td>
                    <td style="color:#888; font-size:0.85rem;"><?= date('l', strtotime($holiday['date'])) ?></td>
                    <td>
                        <button class="btn" style="padding:5px 10px; font-size:0.8rem; background:#fce8e6; color:#c62828; border:none;"
                                onclick="deleteHoliday(<?= $holiday['id'] ?>, '<?= sanitize($holiday['name']) ?>')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Mini Calendar View -->
    <div class="card-table" style="padding:25px;">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22; margin-bottom:20px;">Upcoming Holidays</h3>
        <?php
        $upcoming = array_filter($holidays, fn($h) => strtotime($h['date']) >= strtotime(date('Y-m-d')));
        if (empty($upcoming)):
        ?>
            <p style="color:#999; text-align:center; padding:20px;">No upcoming holidays.</p>
        <?php else: ?>
            <?php foreach (array_slice($upcoming, 0, 5) as $h): ?>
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

<!-- Add Holiday Modal -->
<div class="modal-overlay" id="addHolidayModal">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <h3>Add Holiday</h3>
            <button class="modal-close" onclick="closeModal('addHolidayModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="holidayForm">
                <div class="form-group">
                    <label>Holiday Name *</label>
                    <input type="text" name="name" class="form-input" placeholder="e.g. Christmas, Diwali..." required>
                </div>
                <div class="form-group">
                    <label>Date *</label>
                    <input type="date" name="date" class="form-input" required>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('addHolidayModal')">Cancel</button>
            <button class="btn btn-primary" onclick="submitHoliday()">Add Holiday</button>
        </div>
    </div>
</div>

<script>
function submitHoliday() {
    const formData = new FormData(document.getElementById('holidayForm'));
    formData.append('action', 'add');
    fetch(ajaxUrl('ajax/holiday_handler'), { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message);
                closeModal('addHolidayModal');
                setTimeout(() => location.reload(), 800);
            } else { showToast(data.message, 'error'); }
        });
}

function deleteHoliday(id, name) {
    if (!confirm(`Delete holiday "${name}"?`)) return;
    fetch(ajaxUrl('ajax/holiday_handler'), {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=delete&holiday_id=${id}`
    }).then(r => r.json()).then(data => {
        if (data.success) { showToast(data.message); setTimeout(() => location.reload(), 800); }
        else { showToast(data.message, 'error'); }
    });
}
</script>

<?php include_once '../includes/footer.php'; ?>
