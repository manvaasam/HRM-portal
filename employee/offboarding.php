<?php
// employee/offboarding.php - The Exit Portal (Premium Overhaul)
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireEmployee();

$emp_id = $_SESSION['emp_id'];

// Fetch employee details
$stmt = $pdo->prepare("SELECT first_name, join_date, resignation_period_days FROM employees WHERE id = ?");
$stmt->execute([$emp_id]);
$employee = $stmt->fetch();

$join_date = $employee['join_date'];
$custom_period = (int)($employee['resignation_period_days'] ?? 180);
$days_since_joining = 0;
$can_resign = false;
$days_remaining = $custom_period;
$progress_pct = 0;

if ($join_date) {
    $now = new DateTime();
    $joined = new DateTime($join_date);
    $interval = $now->diff($joined);
    $days_since_joining = $interval->days;
    
    if ($days_since_joining >= $custom_period) {
        $can_resign = true;
    } else {
        $days_remaining = $custom_period - $days_since_joining;
        $progress_pct = round(($days_since_joining / $custom_period) * 100);
    }
}


// Check if already resigned
$resign_stmt = $pdo->prepare("SELECT * FROM resignations WHERE emp_id_fk = ? AND status IN ('Pending', 'Approved') ORDER BY created_at DESC LIMIT 1");
$resign_stmt->execute([$emp_id]);
$existing_resignation = $resign_stmt->fetch();

include_once '../includes/header.php';
?>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap');

    .exit-container {
        font-family: 'Outfit', sans-serif;
        max-width: 900px;
        margin: 20px auto;
        padding: 0 20px;
    }

    .premium-glass-card {
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(10px);
        border-radius: 30px;
        border: 1px solid rgba(255, 255, 255, 0.3);
        box-shadow: 0 20px 50px rgba(0,0,0,0.08);
        padding: 50px;
        position: relative;
        overflow: hidden;
    }

    .exit-header {
        margin-bottom: 40px;
        text-align: center;
    }

    .exit-header h1 {
        font-size: 2.5rem;
        font-weight: 800;
        color: #1e293b;
        margin-bottom: 10px;
    }

    .exit-header p {
        color: #64748b;
        font-size: 1.1rem;
    }

    /* Circular Progress */
    .progress-wrapper {
        position: relative;
        width: 220px;
        height: 220px;
        margin: 0 auto 30px;
    }

    .progress-circle {
        transform: rotate(-90deg);
    }

    .progress-circle circle {
        fill: none;
        stroke-width: 12;
        stroke-linecap: round;
    }

    .circle-bg { stroke: #f1f5f9; }
    .circle-progress {
        stroke: #ef4444;
        stroke-dasharray: 628;
        stroke-dashoffset: <?= 628 - (628 * $progress_pct / 100) ?>;
        transition: stroke-dashoffset 1s ease-out;
    }

    .progress-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
    }

    .days-num {
        font-size: 3.5rem;
        font-weight: 800;
        color: #ef4444;
        line-height: 1;
    }

    .days-label {
        font-size: 0.8rem;
        font-weight: 700;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-top: 5px;
    }

    /* Form Styling */
    .form-section {
        display: grid;
        gap: 25px;
    }

    .input-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .input-group label {
        font-weight: 700;
        font-size: 0.9rem;
        color: #1e293b;
    }

    .exit-input {
        padding: 15px 20px;
        border-radius: 15px;
        border: 2px solid #f1f5f9;
        background: #f8fafc;
        font-size: 1rem;
        transition: all 0.3s;
        font-family: inherit;
    }

    .exit-input:focus {
        border-color: #3b82f6;
        background: #fff;
        outline: none;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
    }

    .submit-exit-btn {
        background: linear-gradient(135deg, #ef4444, #b91c1c);
        color: white;
        border: none;
        padding: 18px 40px;
        border-radius: 50px;
        font-size: 1.1rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 12px;
        box-shadow: 0 10px 25px rgba(239, 68, 68, 0.3);
    }

    .submit-exit-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 15px 35px rgba(239, 68, 68, 0.4);
    }

    /* Status Badge */
    .exit-badge {
        padding: 8px 20px;
        border-radius: 50px;
        font-weight: 700;
        font-size: 0.85rem;
        text-transform: uppercase;
        display: inline-block;
        margin-bottom: 20px;
    }

    .badge-pending { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
    .badge-approved { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }
</style>

<div class="exit-container">
    
    <div class="exit-header">
        <h1>Leave Organization</h1>
        <p>Your transition journey and offboarding hub</p>
    </div>

    <?php if (!$can_resign): ?>
        <!-- Premium Locked View -->
        <div class="premium-glass-card" style="text-align: center;">
            <div style="margin-bottom: 40px;">
                <span style="background: #fef2f2; color: #ef4444; padding: 10px 25px; border-radius: 50px; font-weight: 700; font-size: 0.9rem; border: 1px solid #fee2e2;">
                    <i class="fas fa-lock"></i> Resignation Temporarily Restricted
                </span>
            </div>

            <div class="progress-wrapper">
                <svg class="progress-circle" width="220" height="220">
                    <circle class="circle-bg" cx="110" cy="110" r="100"></circle>
                    <circle class="circle-progress" cx="110" cy="110" r="100"></circle>
                </svg>
                <div class="progress-text">
                    <div class="days-num"><?= $days_remaining ?></div>
                    <div class="days-label">Days Left</div>
                </div>
            </div>

            <h2 style="font-weight: 800; color: #1e293b; margin-bottom: 15px; font-size: 1.8rem;">Policy Awareness</h2>
            <p style="color: #64748b; margin-bottom: 40px; max-width: 500px; margin-left: auto; margin-right: auto; line-height: 1.7;">
                As part of our commitment to stability, the resignation process becomes available after completing <strong style="color:#ef4444;"><?= $custom_period ?> days</strong> of dedicated service.
            </p>

            <div style="background: #f8fafc; padding: 20px; border-radius: 20px; display: inline-flex; align-items: center; gap: 15px; border: 1px solid #f1f5f9;">
                <i class="fas fa-calendar-alt" style="color: #3b82f6; font-size: 1.2rem;"></i>
                <span style="font-size: 0.9rem; color: #475569; font-weight: 600;">Joining Date: <strong><?= date('d M Y', strtotime($join_date)) ?></strong></span>
            </div>
        </div>

    <?php elseif ($existing_resignation): ?>
        <!-- Active Request Status -->
        <div class="premium-glass-card" style="text-align: center;">
            <div class="exit-badge <?= 'badge-' . strtolower($existing_resignation['status']) ?>">
                Status: <?= $existing_resignation['status'] ?>
            </div>
            <h2 style="font-weight: 800; color: #1e293b; margin-bottom: 30px; font-size: 2rem;">Processing Your Exit</h2>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 40px;">
                <div style="background: #f8fafc; padding: 25px; border-radius: 20px; border: 1px solid #f1f5f9; text-align: left;">
                    <div class="days-label" style="margin-bottom: 5px;">Last Working Day</div>
                    <div style="font-size: 1.2rem; font-weight: 800; color: #1e293b;"><?= date('d M Y', strtotime($existing_resignation['last_working_day'])) ?></div>
                </div>
                <div style="background: #f8fafc; padding: 25px; border-radius: 20px; border: 1px solid #f1f5f9; text-align: left;">
                    <div class="days-label" style="margin-bottom: 5px;">Primary Reason</div>
                    <div style="font-size: 1.2rem; font-weight: 800; color: #1e293b;"><?= sanitize($existing_resignation['reason']) ?></div>
                </div>
            </div>

            <p style="color: #64748b; font-size: 0.95rem;">Please check your email for the next steps regarding asset handover and clearance.</p>
        </div>

    <?php else: ?>
        <!-- Resignation Submission Form -->
        <div class="premium-glass-card">
            <h2 style="font-weight: 800; color: #1e293b; margin-bottom: 10px; font-size: 2rem;">Initiate Exit</h2>
            <p style="color: #64748b; margin-bottom: 40px;">Please provide the necessary details for your resignation process.</p>
            
            <form id="resignationForm" class="form-section">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
                    <div class="input-group">
                        <label>Reason for Departure <span style="color:#ef4444;">*</span></label>
                        <select name="reason" class="exit-input" required>
                            <option value="">Choose one...</option>
                            <option value="Better career opportunity">Better career opportunity</option>
                            <option value="Personal Reasons">Personal Reasons</option>
                            <option value="Higher Studies">Higher Studies</option>
                        </select>
                    </div>
                    <div class="input-group">
                        <label>Expected Final Day <span style="color:#ef4444;">*</span></label>
                        <input type="date" name="last_working_day" class="exit-input" required min="<?= date('Y-m-d') ?>">
                    </div>
                </div>

                <div class="input-group">
                    <label>Exit Feedback & Experience <span style="color:#ef4444;">*</span></label>
                    <textarea name="feedback" class="exit-input" style="height: 180px; resize: none;" placeholder="We value your feedback. Please share your thoughts about your time with the organization..." required></textarea>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" class="submit-exit-btn">
                        <i class="fas fa-door-open"></i> Leave the Team
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>

</div>

<script>
$(document).ready(function() {
    $('#resignationForm').on('submit', function(e) {
        e.preventDefault();
        
        if (!confirm('This action will initiate the formal resignation process. Are you sure you wish to proceed?')) {
            return;
        }

        const btn = $(this).find('.submit-exit-btn');
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');

        $.ajax({
            url: ajaxUrl('ajax/resignation_handler'),
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                if (res.success) {
                    showToast('Process initiated successfully');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(res.message, 'error');
                    btn.prop('disabled', false).html(originalHtml);
                }
            }
        });
    });
});
</script>

<?php include_once '../includes/footer.php'; ?>
