<?php
// employee/process.php - Employee view for visual SOPs & Company Processes
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireEmployee();

// 1. Fetch All Published Processes
$processes = [];
try {
    $processes = $pdo->query("SELECT * FROM company_processes ORDER BY uploaded_at DESC")->fetchAll();
} catch (Exception $e) {
    // If table doesn't exist, keep list empty (will show no documents message)
    $processes = [];
}

include_once '../includes/header.php';
?>

<style>
    :root {
        --primary-green: #1e8731;
        --secondary-green: #2ecc71;
        --shadow-premium: 0 10px 40px rgba(0, 0, 0, 0.04);
        --border-card: 1px solid #f1f5f9;
    }

    .process-container {
        padding: 10px 0;
    }

    /* Process Card Grid CSS */
    .process-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 30px;
        margin-top: 20px;
    }

    .process-card {
        background: white;
        border-radius: 20px;
        box-shadow: var(--shadow-premium);
        border: var(--border-card);
        overflow: hidden;
        position: relative;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        flex-direction: column;
    }

    .process-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 35px rgba(0,0,0,0.08);
    }

    .card-preview {
        height: 180px;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        position: relative;
        border-bottom: var(--border-card);
    }

    .card-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        cursor: pointer;
        transition: transform 0.5s;
    }

    .process-card:hover .card-preview img {
        transform: scale(1.06);
    }

    .pdf-preview-box {
        font-size: 3.5rem;
        color: #ef4444;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
    }

    .pdf-preview-box span {
        font-size: 0.8rem;
        font-weight: 700;
        background: #fee2e2;
        padding: 4px 12px;
        border-radius: 50px;
    }

    .card-body {
        padding: 22px;
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .card-title {
        font-weight: 800;
        font-size: 1.05rem;
        color: #1e293b;
        margin: 0 0 10px 0;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .card-meta {
        font-size: 0.8rem;
        color: #94a3b8;
        font-weight: 600;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .card-actions {
        display: flex;
        gap: 10px;
        border-top: var(--border-card);
        padding-top: 15px;
    }

    .btn-action-view {
        flex: 1;
        background: var(--primary-green);
        color: white;
        padding: 12px;
        border-radius: 10px;
        font-weight: 700;
        text-align: center;
        text-decoration: none;
        font-size: 0.88rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 4px 12px rgba(30, 135, 49, 0.15);
        transition: all 0.2s;
    }

    .btn-action-view:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(30, 135, 49, 0.25);
        opacity: 0.95;
    }

    /* Modal / Lightbox CSS */
    .lightbox-modal {
        display: none;
        position: fixed;
        top: 0; left: 0;
        width: 100%; height: 100%;
        background: rgba(15, 23, 42, 0.9);
        z-index: 9999;
        justify-content: center;
        align-items: center;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .lightbox-modal.show {
        display: flex;
        opacity: 1;
    }

    .lightbox-content {
        max-width: 90%;
        max-height: 85%;
        border-radius: 16px;
        box-shadow: 0 25px 50px rgba(0,0,0,0.5);
        overflow: hidden;
        background: white;
        position: relative;
    }

    .lightbox-content img {
        display: block;
        max-width: 100%;
        height: auto;
        max-height: 80vh;
    }

    .lightbox-close {
        position: absolute;
        top: -45px;
        right: 0;
        background: none;
        border: none;
        color: white;
        font-size: 2.2rem;
        cursor: pointer;
    }
</style>

<div class="process-container">
    <!-- Header -->
    <div style="margin-bottom: 35px;">
        <h1 style="font-weight: 900; color: #1e293b; margin: 0; font-size: 1.6rem;">Company Flowcharts & SOPs</h1>
        <p style="color: #64748b; margin: 5px 0 0; font-size: 0.9rem;">View and download authorized onboarding flowcharts, SOP procedures, and process guidelines.</p>
    </div>

    <!-- Processes Grid Section -->
    <div>
        <?php if (empty($processes)): ?>
            <div style="background: white; padding: 60px; text-align: center; border-radius: 20px; border: var(--border-card);">
                <i class="fas fa-project-diagram" style="font-size:3.5rem; color:#cbd5e1; margin-bottom: 15px; display:block;"></i>
                <h3 style="margin:0; font-weight:700; color:#64748b;">No process documents published yet</h3>
                <p style="color:#94a3b8; margin: 5px 0 0; font-size:0.9rem;">The administrative team has not published any visual flowcharts yet.</p>
            </div>
        <?php else: ?>
            <div class="process-grid">
                <?php foreach ($processes as $proc): 
                    $is_pdf = strpos(strtolower($proc['file_type']), 'pdf') !== false;
                ?>
                    <div class="process-card">
                        <div class="card-preview">
                            <?php if ($is_pdf): ?>
                                <div class="pdf-preview-box">
                                    <i class="fas fa-file-pdf"></i>
                                    <span>PDF Document</span>
                                </div>
                            <?php else: ?>
                                <img src="<?= url($proc['file_path']) ?>" alt="<?= sanitize($proc['title']) ?>" onclick="openLightbox('<?= url($proc['file_path']) ?>')">
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-body">
                            <div>
                                <h3 class="card-title"><?= sanitize($proc['title']) ?></h3>
                                <div class="card-meta">
                                    <i class="fas fa-calendar-day"></i>
                                    <span><?= date('d M Y', strtotime($proc['uploaded_at'])) ?></span>
                                </div>
                            </div>
                            
                            <div class="card-actions">
                                <?php if ($is_pdf): ?>
                                    <a href="<?= url($proc['file_path']) ?>" target="_blank" class="btn-action-view">
                                        <i class="fas fa-file-pdf"></i> Open PDF Document
                                    </a>
                                <?php else: ?>
                                    <a href="javascript:void(0)" onclick="openLightbox('<?= url($proc['file_path']) ?>')" class="btn-action-view">
                                        <i class="fas fa-expand"></i> View Full Image
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Premium Lightbox Modal -->
<div class="lightbox-modal" id="lightboxModal" onclick="closeLightbox()">
    <div class="lightbox-content" onclick="event.stopPropagation()">
        <button class="lightbox-close" onclick="closeLightbox()">&times;</button>
        <img id="lightboxImg" src="" alt="Full Preview">
    </div>
</div>

<script>
    // Lightbox triggers
    function openLightbox(src) {
        document.getElementById('lightboxImg').src = src;
        const modal = document.getElementById('lightboxModal');
        modal.classList.add('show');
    }

    function closeLightbox() {
        const modal = document.getElementById('lightboxModal');
        modal.classList.remove('show');
    }

    // Keyboard ESC to close lightbox
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeLightbox();
    });
</script>

<?php include_once '../includes/footer.php'; ?>
