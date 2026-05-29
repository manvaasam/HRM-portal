<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireEmployee();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$employee_id = $_SESSION['emp_id'] ?? 0;

if (!$id) {
    redirect('modules/lms/employee/my_trainings.php');
}

// Fetch training and progress
$stmt = $pdo->prepare("SELECT t.*, tp.status as overall_status FROM trainings t 
                       JOIN training_progress tp ON t.id = tp.training_id 
                       WHERE t.id = ? AND tp.employee_id = ?");
$stmt->execute([$id, $employee_id]);
$training = $stmt->fetch();

if (!$training) {
    die("Training not found or not assigned to you.");
}

// Fetch modules
$stmt = $pdo->prepare("SELECT tm.*, 
                       (SELECT status FROM training_progress WHERE training_id = ? AND employee_id = ? AND module_id = tm.id) as module_status
                       FROM training_modules tm 
                       WHERE tm.training_id = ? 
                       ORDER BY tm.order_no ASC");
$stmt->execute([$id, $employee_id, $id]);
$modules = $stmt->fetchAll();

// If no modules found but it's assigned, maybe it's an old training? 
// (We migrated them in the script, so there should be at least one)

// Mark as in_progress if not already
if ($training['overall_status'] === 'not_started') {
    $upd = $pdo->prepare("UPDATE training_progress SET status = 'in_progress' WHERE training_id = ? AND employee_id = ? AND (module_id IS NULL OR module_id = 0)");
    $upd->execute([$id, $employee_id]);
}

// Determine active module (first incomplete module or first module)
$active_module = null;
foreach ($modules as $m) {
    if ($m['module_status'] !== 'completed') {
        $active_module = $m;
        break;
    }
}
if (!$active_module && !empty($modules)) {
    $active_module = end($modules); // All completed, show last
}
if (isset($_GET['mod_id'])) {
    foreach ($modules as $m) {
        if ($m['id'] == $_GET['mod_id']) {
            $active_module = $m;
            break;
        }
    }
}

// Fetch questions if active module is assessment
$questions = [];
if ($active_module && $active_module['module_type'] === 'assessment') {
    $stmt = $pdo->prepare("SELECT * FROM training_questions WHERE module_id = ?");
    $stmt->execute([$active_module['id']]);
    $questions = $stmt->fetchAll();
}

include_once '../../../includes/header.php';
?>
<link rel="stylesheet" href="<?= url('modules/lms/assets/css/lms.css') ?>?v=1">

<div class="page-header lms-portal-page" style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:40px;">
    <div>
        <a href="my_trainings.php" style="color:var(--primary-green); text-decoration:none; font-weight:600; font-size:0.9rem; display:flex; align-items:center; gap:8px; margin-bottom:15px;">
            <i class="fas fa-arrow-left"></i> Back to My Trainings
        </a>
        <h1><?= sanitize($training['title']) ?></h1>
        <div style="display:flex; gap:10px; margin-top:10px;">
            <?php if ($training['is_modular'] == 1): ?>
                <span class="badge" style="background:rgba(108, 92, 231, 0.1); color:#6c5ce7; font-weight: 600; padding: 6px 12px; border-radius: 50px;">
                    <i class="fas fa-layer-group" style="margin-right: 5px;"></i><?= count($modules) ?> MODULES
                </span>
            <?php else: ?>
                <span class="badge" style="background:#f1f2f6; color:#747d8c;"><?= strtoupper($training['content_type']) ?> MATERIAL</span>
            <?php endif; ?>
            <?php if ($training['is_mandatory']): ?>
                <span class="badge badge-absent">MANDATORY</span>
            <?php endif; ?>
        </div>
    </div>
    
    <div style="text-align:right;">
        <?php if ($training['overall_status'] === 'completed'): ?>
        <div style="background:#e8f5e9; color:var(--primary-green); padding:12px 25px; border-radius:30px; font-weight:700; display:flex; align-items:center; gap:10px; border:1px solid rgba(30, 135, 49, 0.2);">
            <i class="fas fa-certificate" style="font-size:1.2rem;"></i> COMPLETED
        </div>
        <?php else: ?>
        <div style="text-align:right;">
            <div style="font-size:0.8rem; color:var(--text-muted); margin-bottom:5px;">COURSE PROGRESS</div>
            <div style="width:200px; height:8px; background:#eee; border-radius:10px; overflow:hidden; display:inline-block;">
                <?php 
                $total = count($modules);
                $done = 0;
                foreach($modules as $m) if($m['module_status'] === 'completed') $done++;
                $perc = ($total > 0) ? ($done / $total) * 100 : 0;
                ?>
                <div style="width:<?= $perc ?>%; height:100%; background:var(--primary-green);"></div>
            </div>
            <div style="font-size:0.75rem; font-weight:700; color:var(--primary-green); margin-top:5px;"><?= round($perc) ?>% COMPLETE</div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="card-table" style="padding:30px; margin-bottom:30px; border-left:5px solid var(--primary-green);">
    <h4 style="color:var(--dark-brown); margin-bottom:10px; font-family:'Inter', sans-serif;">About this training</h4>
    <p style="color:var(--text-muted); font-size:1rem; line-height:1.7;"><?= nl2br(sanitize($training['description'])) ?></p>
</div>

<style>
.training-layout {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 30px;
    align-items: start;
}
.training-sidebar {
    grid-column: 2;
    grid-row: 1;
}
.training-content {
    grid-column: 1;
    grid-row: 1;
    min-width: 0; /* Prevents grid blowout on large content */
}
@media (max-width: 1024px) {
    .training-layout {
        grid-template-columns: 1fr;
    }
    .training-sidebar {
        grid-column: 1;
        grid-row: 2;
        position: static !important;
    }
    .training-content {
        grid-column: 1;
        grid-row: 1;
    }
}
</style>

<div class="training-layout">
    <!-- Sidebar: Modules List -->
    <div class="card-table training-sidebar" style="padding: 0; position: sticky; top: 20px; box-shadow: var(--shadow-sm);">
        <div class="table-header" style="background: #fafafa;">
            <h3 style="font-family:'Inter', sans-serif; font-size: 1rem;">Course Modules</h3>
        </div>
        <div class="modules-list" style="padding: 10px;">
            <?php 
            foreach ($modules as $index => $m): 
                $is_active = ($active_module && $active_module['id'] == $m['id']);
                $is_completed = ($m['module_status'] === 'completed');
                
                // Bug 4 Fix: Clear locking logic
                // A module is accessible if: it's the first one, OR it's already completed, OR the previous module is completed
                $prev_completed = ($index === 0) ? true : ($modules[$index - 1]['module_status'] === 'completed');
                $is_locked = !$is_completed && !$prev_completed;
                $is_clickable = !$is_locked;
                
                $icon = 'fa-circle-play';
                if ($m['module_type'] === 'assessment') $icon = 'fa-file-signature';
                if ($m['module_type'] === 'certificate') $icon = 'fa-certificate';
            ?>
                <div class="module-nav-item <?= $is_active ? 'active' : '' ?> <?= $is_locked ? 'locked' : '' ?>" 
                     style="padding: 15px; border-radius: 12px; margin-bottom: 8px; display: flex; align-items: center; gap: 12px; cursor: <?= $is_clickable ? 'pointer' : 'not-allowed' ?>; transition: all 0.3s; <?= $is_active ? 'background: #e8f5e9; border: 1.5px solid var(--primary-green);' : 'background: #fff; border: 1.5px solid #f0f0f0;' ?>"
                     onclick="<?= $is_clickable ? "window.location.href='?id=$id&mod_id={$m['id']}'" : "" ?>">
                    
                    <div style="width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: <?= $is_completed ? '#e8f5e9' : ($is_active ? '#1e8731' : '#f5f5f5') ?>; color: <?= $is_completed ? '#1e8731' : ($is_active ? '#fff' : '#aaa') ?>;">
                        <?php if ($is_completed): ?>
                            <i class="fas fa-check"></i>
                        <?php else: ?>
                            <?= $index + 1 ?>
                        <?php endif; ?>
                    </div>

                    <div style="flex: 1;">
                        <div style="font-size: 0.85rem; font-weight: 700; color: <?= $is_locked ? '#ccc' : '#444' ?>;"><?= sanitize($m['title']) ?></div>
                        <div style="font-size: 0.7rem; color: #999; text-transform: uppercase; letter-spacing: 0.5px;">
                            <i class="fas <?= $icon ?>"></i> <?= strtoupper($m['module_type']) ?>
                        </div>
                    </div>

                    <?php if ($is_locked): ?>
                        <i class="fas fa-lock" style="color: #eee; font-size: 0.8rem;"></i>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Main: Content Viewer -->
    <div class="training-content" style="flex: 1;">
        <?php if ($active_module): ?>
            <div class="card-table" style="padding: 0; overflow: hidden; border: 1px solid rgba(0,0,0,0.05); box-shadow: var(--shadow-lg);">
                <div class="table-header" style="background: #fff; border-bottom: 1.5px solid #eee; padding: 20px 25px;">
                    <div>
                        <h3 style="font-family:'Inter', sans-serif; font-size: 1.2rem; color: var(--dark-brown);">
                            <?= sanitize($active_module['title']) ?>
                        </h3>
                        <p style="font-size: 0.85rem; color: #888; margin-top: 5px;"><?= sanitize($active_module['description'] ?: 'Complete this module to proceed.') ?></p>
                    </div>
                    <?php if ($active_module['module_status'] !== 'completed'): ?>
                        <button class="btn btn-primary" style="border-radius: 50px; padding: 8px 20px; font-size: 0.85rem;" onclick="markModuleCompleted(<?= $id ?>, <?= $active_module['id'] ?>)">
                            <i class="fas fa-check-circle"></i> Mark as Completed
                        </button>
                    <?php else: ?>
                        <div style="color: var(--primary-green); font-weight: 700; font-size: 0.9rem;">
                            <i class="fas fa-check-double"></i> Completed
                        </div>
                    <?php endif; ?>
                </div>

                <div style="background: #f1f2f6; min-height: 600px; display: flex; flex-direction: column; align-items: stretch; position: relative;">
                    <?php if ($active_module['module_type'] === 'content'): ?>
                        <?php if ($active_module['content_type'] === 'pdf'): ?>
                            <!-- PDF Toolbar -->
                            <div style="background: #fff; padding: 12px 25px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                                <div style="font-size: 0.85rem; color: #444; font-weight: 700; display:flex; align-items:center; gap:10px;">
                                    <div style="width:30px; height:30px; background:#ffebee; color:#d32f2f; border-radius:8px; display:flex; align-items:center; justify-content:center;">
                                        <i class="fas fa-file-pdf"></i>
                                    </div>
                                    DOCUMENT VIEWER
                                </div>
                                <div style="display: flex; gap: 10px;">
                                    <a href="<?= url($active_module['content_path']) ?>" target="_blank" class="btn btn-outline" style="padding: 6px 15px; font-size: 0.8rem; border-radius:8px; border-color:#ddd;">
                                        <i class="fas fa-expand"></i> Full Screen
                                    </a>
                                    <a href="<?= url($active_module['content_path']) ?>" download class="btn btn-outline" style="padding: 6px 15px; font-size: 0.8rem; border-radius:8px; border-color:#ddd;">
                                        <i class="fas fa-download"></i> Download
                                    </a>
                                </div>
                            </div>
                            <div style="padding: 25px; background: #f8f9fc; flex: 1; display: flex; justify-content: center; align-items: flex-start; overflow-y: auto;">
                                <div style="width: 100%; max-width: 950px; background: #fff; border-radius: 12px; box-shadow: 0 15px 35px rgba(0,0,0,0.1), 0 5px 15px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #eaeaea;">
                                    <iframe src="<?= url($active_module['content_path']) ?>#toolbar=0&navpanes=0&scrollbar=0" width="100%" height="800px" style="border:none; display: block;"></iframe>
                                </div>
                            </div>
                        <?php elseif ($active_module['content_type'] === 'video'): ?>
                            <!-- Video Toolbar -->
                            <div style="background: #fff; padding: 12px 25px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                                <div style="font-size: 0.85rem; color: #444; font-weight: 700; display:flex; align-items:center; gap:10px;">
                                    <div style="width:30px; height:30px; background:#e3f2fd; color:#1565c0; border-radius:8px; display:flex; align-items:center; justify-content:center;">
                                        <i class="fas fa-video"></i>
                                    </div>
                                    VIDEO PLAYER
                                </div>
                            </div>
                            <div style="padding: 30px; background: #0f111a; flex: 1; display: flex; justify-content: center; align-items: center;">
                                <div style="width: 100%; max-width: 1000px; border-radius: 12px; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); background: #000;">
                                    <?php if (strpos($active_module['content_path'], 'youtube.com') !== false || strpos($active_module['content_path'], 'youtu.be') !== false): 
                                        $video_id = "";
                                        if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $active_module['content_path'], $match)) {
                                            $video_id = $match[1];
                                        }
                                    ?>
                                        <!-- 16:9 Aspect Ratio Wrapper -->
                                        <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">
                                            <iframe src="https://www.youtube.com/embed/<?= $video_id ?>?autoplay=0&rel=0" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border:0;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                        </div>
                                    <?php else: ?>
                                        <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">
                                            <video controls style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: contain; outline: none; background: #000;">
                                                <source src="<?= url($active_module['content_path']) ?>" type="video/mp4">
                                            </video>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php elseif ($active_module['content_type'] === 'link'): ?>
                            <div style="width: 100%; text-align: center; padding: 100px 50px; background: white;">
                                <i class="fas fa-external-link-alt" style="font-size: 4rem; color: #e8f5e9; margin-bottom: 20px;"></i>
                                <h2 style="font-family:'Inter', sans-serif;">External Module Content</h2>
                                <p style="margin: 20px 0;">This module's content is hosted externally. Please review it to proceed.</p>
                                <a href="<?= $active_module['content_path'] ?>" target="_blank" class="btn btn-primary" style="padding: 12px 35px; border-radius: 50px;">
                                    Launch External Content
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($active_module['module_type'] === 'assessment'): ?>
                        <div style="width: 100%; padding: 40px; background: white; text-align: left; flex: 1; display: flex; flex-direction: column;">
                            <div style="text-align: center; margin-bottom: 30px;">
                                <i class="fas fa-file-signature" style="font-size: 3rem; color: #f57c00; margin-bottom: 15px;"></i>
                                <h2 style="font-family:'Inter', sans-serif;">Module Assessment</h2>
                                <p style="color: #666;"><?= empty($questions) && !empty($active_module['content_path']) ? 'Please complete the external form below.' : 'Please answer all questions correctly to proceed.' ?></p>
                            </div>

                            <?php if ($active_module['module_status'] === 'completed'): ?>
                                <div style="text-align: center; padding: 50px; background: #e8f5e9; border-radius: 15px; border: 2px dashed #4caf50;">
                                    <i class="fas fa-check-circle" style="font-size: 4rem; color: #2e7d32; margin-bottom: 20px;"></i>
                                    <h2 style="font-family:'Inter', sans-serif; color: #2e7d32;">Assessment Completed!</h2>
                                    <p style="color: #555; margin-top: 10px;">You have successfully passed this assessment.</p>
                                    <div style="margin-top: 30px;">
                                        <a href="?id=<?= $id ?>" class="btn btn-primary" style="border-radius: 50px; padding: 10px 30px;">
                                            Go to Next Module <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php elseif (empty($questions)): ?>
                                <?php if (!empty($active_module['content_path'])): ?>
                                    <!-- Google Form / External Link Embedding -->
                                    <div style="flex: 1; border: 2px solid #f0f0f0; border-radius: 12px; overflow: hidden; margin-bottom: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                                        <iframe src="<?= $active_module['content_path'] ?>" width="100%" height="700" frameborder="0" marginheight="0" marginwidth="0">Loading Form...</iframe>
                                    </div>
                                    <div style="text-align:center; padding: 20px; background: #fff8f0; border-radius: 12px; border: 1px solid #ffe0b2;">
                                        <p style="font-size: 0.9rem; color: #e65100; margin-bottom: 15px;"><strong>Note:</strong> After submitting the form above, please click the button below to confirm completion on this portal.</p>
                                        <button class="btn btn-primary" style="background: #f57c00; border-color: #f57c00; padding: 12px 35px; border-radius: 50px;" onclick="markModuleCompleted(<?= $id ?>, <?= $active_module['id'] ?>)">
                                            <i class="fas fa-check-circle"></i> I Have Submitted the Form
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info" style="text-align:center;">No questions or form link added for this assessment yet.</div>
                                    <div style="text-align:center; margin-top:20px;">
                                        <button class="btn btn-primary" onclick="markModuleCompleted(<?= $id ?>, <?= $active_module['id'] ?>)">Mark as Completed</button>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <!-- Result Banner (hidden initially) -->
                                <div id="quizResult" style="display:none; margin-bottom:20px; padding:20px; border-radius:12px; text-align:center;"></div>

                                <form id="quizForm">
                                    <?php foreach ($questions as $q_idx => $q): ?>
                                        <div class="question-box" id="qbox_<?= $q['id'] ?>" style="margin-bottom: 25px; padding: 20px; border: 1px solid #eee; border-radius: 12px; transition: border-color 0.3s;">
                                            <div style="font-weight: 700; margin-bottom: 15px; color: #333;">Q<?= $q_idx + 1 ?>: <?= sanitize($q['question']) ?></div>
                                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                                <?php foreach (['a', 'b', 'c', 'd'] as $opt): ?>
                                                    <label style="display: flex; align-items: center; gap: 10px; padding: 12px; border: 1.5px solid #f0f0f0; border-radius: 8px; cursor: pointer; transition: all 0.2s;" class="quiz-option">
                                                        <input type="radio" name="q_<?= $q['id'] ?>" value="<?= strtoupper($opt) ?>" required style="width: 18px; height: 18px;">
                                                        <span><?= sanitize($q['option_'.$opt]) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    <div style="text-align: center; margin-top: 30px;">
                                        <button type="submit" id="quizSubmitBtn" class="btn btn-primary" style="padding: 15px 40px; border-radius: 50px; background: #f57c00; border-color: #f57c00;">
                                            <i class="fas fa-paper-plane"></i> Submit Assessment
                                        </button>
                                    </div>
                                </form>

                                <script>
                                // Bug 1 Fix: Real server-side answer validation
                                document.getElementById('quizForm').onsubmit = function(e) {
                                    e.preventDefault();
                                    const btn = document.getElementById('quizSubmitBtn');
                                    btn.disabled = true;
                                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking...';

                                    // Build answers payload: { question_id: selected_option }
                                    const formData = new FormData();
                                    formData.append('training_id', <?= $id ?>);
                                    formData.append('module_id', <?= $active_module['id'] ?>);

                                    let allAnswered = true;
                                    <?php foreach ($questions as $q): ?>
                                    const ans_<?= $q['id'] ?> = document.querySelector('input[name="q_<?= $q['id'] ?>"]:checked');
                                    if (!ans_<?= $q['id'] ?>) { allAnswered = false; }
                                    else { formData.append('answers[<?= $q['id'] ?>]', ans_<?= $q['id'] ?>.value); }
                                    <?php endforeach; ?>

                                    if (!allAnswered) {
                                        showToast('Please answer all questions before submitting.', 'error');
                                        btn.disabled = false;
                                        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Assessment';
                                        return;
                                    }

                                    fetch(ajaxUrl('modules/lms/api/submit_assessment'), {
                                        method: 'POST',
                                        body: formData
                                    })
                                    .then(r => r.json())
                                    .then(res => {
                                        if (!res.success && res.passed === undefined) {
                                            showToast(res.message, 'error');
                                            btn.disabled = false;
                                            btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Assessment';
                                            return;
                                        }

                                        const resultDiv = document.getElementById('quizResult');
                                        resultDiv.style.display = 'block';

                                        if (res.passed) {
                                            // PASSED
                                            resultDiv.style.background = '#e8f5e9';
                                            resultDiv.style.border = '2px solid #4caf50';
                                            resultDiv.innerHTML = `
                                                <i class="fas fa-check-circle" style="font-size:2.5rem; color:#2e7d32; margin-bottom:10px;"></i>
                                                <div style="font-size:1.3rem; font-weight:700; color:#2e7d32;">Assessment Passed!</div>
                                                <div style="font-size:1rem; color:#555; margin-top:8px;">
                                                    You scored <strong>${res.score}%</strong> (${res.correct}/${res.total} correct)
                                                </div>
                                                <div style="margin-top:15px; font-size:0.9rem; color:#888;">Loading next module...</div>`;
                                            // Reload after 2s to go to next module
                                            setTimeout(() => location.reload(), 2000);

                                        } else {
                                            // FAILED
                                            resultDiv.style.background = '#fef2f2';
                                            resultDiv.style.border = '2px solid #ef4444';
                                            resultDiv.innerHTML = `
                                                <i class="fas fa-times-circle" style="font-size:2.5rem; color:#c62828; margin-bottom:10px;"></i>
                                                <div style="font-size:1.3rem; font-weight:700; color:#c62828;">Assessment Failed</div>
                                                <div style="font-size:1rem; color:#555; margin-top:8px;">
                                                    You scored <strong>${res.score}%</strong> (${res.correct}/${res.total} correct). 
                                                    You need <strong>70%</strong> to pass.
                                                </div>
                                                <div style="margin-top:15px;">
                                                    <button class="btn btn-primary" style="background:#f57c00; border-color:#f57c00; border-radius:50px; padding:8px 25px;" 
                                                        onclick="document.getElementById('quizResult').style.display='none'; document.getElementById('quizForm').reset(); document.getElementById('quizSubmitBtn').disabled=false; document.getElementById('quizSubmitBtn').innerHTML='<i class=\\'fas fa-paper-plane\\'></i> Submit Assessment';">
                                                        <i class="fas fa-redo"></i> Try Again
                                                    </button>
                                                </div>`;

                                            // Highlight wrong question boxes
                                            if (res.wrong_ids && res.wrong_ids.length) {
                                                res.wrong_ids.forEach(qid => {
                                                    const box = document.getElementById('qbox_' + qid);
                                                    if (box) {
                                                        box.style.borderColor = '#ef4444';
                                                        box.style.background = '#fef2f2';
                                                    }
                                                });
                                            }
                                            btn.disabled = false;
                                            btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Assessment';
                                        }
                                    })
                                    .catch(() => {
                                        showToast('Network error. Please try again.', 'error');
                                        btn.disabled = false;
                                        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Assessment';
                                    });
                                };
                                </script>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($active_module['module_type'] === 'certificate'): ?>
                        <div style="width: 100%; padding: 60px; background: white; text-align: center;">
                            <div style="margin-bottom: 30px;">
                                <div style="width: 150px; height: 150px; background: #fffcf0; border: 5px double #ffd700; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                                    <i class="fas fa-award" style="font-size: 5rem; color: #ffd700;"></i>
                                </div>
                            </div>
                            <h2 style="font-family:'Inter', sans-serif; font-size: 2.5rem; color: var(--dark-brown);">Course Completed!</h2>
                            <p style="margin: 20px auto; color: #666; max-width: 500px; font-size: 1.1rem;">You have successfully mastered all modules in <strong><?= sanitize($training['title']) ?></strong>. Your certificate is ready for download.</p>
                            <div style="display:flex; justify-content:center; gap:15px; margin-top:40px;">
                                <a href="certificate.php?id=<?= $id ?>" target="_blank" class="btn btn-primary" style="padding: 10px 25px; border-radius: 50px; font-size: 0.95rem; box-shadow: var(--shadow-md);">
                                    <i class="fas fa-download"></i> Download Certificate
                                </a>
                                <a href="my_trainings.php" class="btn btn-outline" style="padding: 10px 25px; border-radius: 50px; font-size: 0.95rem;">
                                    Return to LMS
                                </a>
                            </div>
                        </div>
                        <?php if ($active_module['module_status'] !== 'completed'): ?>
                        <script>
                        // Bug 6 Fix: Auto-mark certificate module as completed when this screen is shown.
                        // This ensures progress bar hits 100% and the overall training is fully finalized.
                        (function autoCompleteCertModule() {
                            fetch(ajaxUrl('modules/lms/api/update_progress'), {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: 'training_id=<?= $id ?>&module_id=<?= $active_module['id'] ?>&action=complete'
                            })
                            .then(r => r.json())
                            .then(res => {
                                if (res.success) {
                                    // Silently reload after short delay to show 100% progress in sidebar
                                    setTimeout(() => location.reload(), 1200);
                                }
                            });
                        })();
                        </script>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 100px;">
                <i class="fas fa-book-reader" style="font-size: 4rem; color: #eee; margin-bottom: 20px;"></i>
                <h2 style="color: #999;">No modules available in this training.</h2>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function markModuleCompleted(trainingId, moduleId) {
    if (!confirm('Mark this module as completed?')) return;

    fetch(ajaxUrl('modules/lms/api/update_progress'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `training_id=${trainingId}&module_id=${moduleId}&action=complete`
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            showToast(res.message);
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(res.message, 'error');
        }
    });
}
</script>

<?php include_once '../../../includes/footer.php'; ?>
