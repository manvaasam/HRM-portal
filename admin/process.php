<?php
// admin/process.php - Admin Process Sheet & SOP Upload Dashboard
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

// 1. Bulletproof: Dynamically create target tables and upload folders on load
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS company_processes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            file_type VARCHAR(50) NOT NULL,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
} catch (Exception $e) {
    die("Database table initialization failed: " . $e->getMessage());
}

$upload_dir = '../uploads/processes/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$message = '';
$message_type = '';

// 2. Handle Form Uploads
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'upload_process') {
        $title = trim($_POST['title']);
        
        if (empty($title)) {
            $message = 'Please enter a title for the process sheet.';
            $message_type = 'error';
        } elseif (!isset($_FILES['process_file']) || $_FILES['process_file']['error'] !== UPLOAD_ERR_OK) {
            $message = 'Error during file upload. Please choose a valid file.';
            $message_type = 'error';
        } else {
            $file = $_FILES['process_file'];
            $filename = basename($file['name']);
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
            
            if (!in_array($ext, $allowed)) {
                $message = 'Invalid file format. Only JPG, JPEG, PNG, GIF, and PDF are allowed.';
                $message_type = 'error';
            } else {
                $new_filename = uniqid('process_', true) . '.' . $ext;
                $target_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($file['tmp_path'] ?? $file['tmp_name'], $target_path)) {
                    // Record in db (save path relative to web root)
                    $db_path = 'uploads/processes/' . $new_filename;
                    $stmt = $pdo->prepare("INSERT INTO company_processes (title, file_path, file_type) VALUES (?, ?, ?)");
                    $stmt->execute([$title, $db_path, $file['type']]);
                    
                    $message = 'Process sheet uploaded successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to move uploaded file. Check directory permissions.';
                    $message_type = 'error';
                }
            }
        }
    } elseif ($_POST['action'] === 'delete_process') {
        $id = intval($_POST['id']);
        $stmt = $pdo->prepare("SELECT file_path FROM company_processes WHERE id = ?");
        $stmt->execute([$id]);
        $proc = $stmt->fetch();
        
        if ($proc) {
            $full_path = '../' . $proc['file_path'];
            if (file_exists($full_path)) {
                unlink($full_path);
            }
            $del = $pdo->prepare("DELETE FROM company_processes WHERE id = ?");
            $del->execute([$id]);
            
            $message = 'Process sheet deleted successfully.';
            $message_type = 'success';
        }
    }
}

// 3. Fetch All Processes
$processes = $pdo->query("SELECT * FROM company_processes ORDER BY uploaded_at DESC")->fetchAll();

include_once '../includes/header.php';
?>

<style>
    :root {
        --primary-green: #1e8731;
        --secondary-green: #2ecc71;
        --bg-glass: rgba(255, 255, 255, 0.95);
        --shadow-premium: 0 10px 40px rgba(0, 0, 0, 0.04);
        --border-card: 1px solid #f1f5f9;
    }

    .process-container {
        padding: 10px 0;
    }

    /* Premium Glassmorphic Form Card */
    .premium-form-card {
        background: #fff;
        border-radius: 24px;
        box-shadow: var(--shadow-premium);
        border: var(--border-card);
        padding: 35px;
        margin-bottom: 40px;
        transition: all 0.3s ease;
    }

    .form-title {
        font-weight: 800;
        color: #1e293b;
        margin-bottom: 25px;
        font-size: 1.3rem;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .form-title i {
        color: var(--primary-green);
    }

    /* Drag & Drop Upload Container Styling */
    .upload-zone {
        border: 2px dashed #cbd5e1;
        border-radius: 18px;
        padding: 35px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        background: #f8fafc;
        margin-bottom: 25px;
        position: relative;
    }

    .upload-zone:hover {
        border-color: var(--primary-green);
        background: #f0fdf4;
    }

    .upload-zone i {
        font-size: 2.5rem;
        color: var(--primary-green);
        margin-bottom: 15px;
        display: block;
    }

    .upload-zone p {
        font-weight: 600;
        color: #64748b;
        margin: 0;
        font-size: 0.95rem;
    }

    .upload-zone span {
        font-size: 0.8rem;
        color: #94a3b8;
        display: block;
        margin-top: 6px;
    }

    .upload-zone input[type="file"] {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
    }

    .input-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-bottom: 25px;
    }

    .input-group label {
        font-size: 0.78rem;
        font-weight: 800;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.8px;
    }

    .input-group input {
        padding: 14px 20px;
        border-radius: 12px;
        border: 1.5px solid #cbd5e1;
        font-size: 0.95rem;
        font-weight: 600;
        color: #1e293b;
        outline: none;
        transition: all 0.3s;
    }

    .input-group input:focus {
        border-color: var(--primary-green);
        box-shadow: 0 0 0 4px rgba(30, 135, 49, 0.1);
    }

    .btn-premium-submit {
        background: linear-gradient(135deg, var(--primary-green), var(--secondary-green));
        color: white;
        font-weight: 700;
        padding: 14px 28px;
        border-radius: 12px;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 4px 15px rgba(30, 135, 49, 0.2);
        transition: all 0.3s ease;
    }

    .btn-premium-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(30, 135, 49, 0.3);
    }

    /* Process Card Grid CSS */
    .process-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 30px;
        margin-top: 30px;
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
        padding: 10px;
        border-radius: 8px;
        font-weight: 700;
        text-align: center;
        text-decoration: none;
        font-size: 0.85rem;
        transition: opacity 0.2s;
    }

    .btn-action-view:hover {
        opacity: 0.9;
    }

    .btn-action-delete {
        background: #fee2e2;
        color: #ef4444;
        border: none;
        padding: 10px 14px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-action-delete:hover {
        background: #ef4444;
        color: white;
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

    .alert {
        padding: 15px 20px;
        border-radius: 12px;
        margin-bottom: 30px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 0.95rem;
    }

    .alert-success { background: #dcfce7; color: #15803d; border-left: 5px solid #2ecc71; }
    .alert-error { background: #fee2e2; color: #b91c1c; border-left: 5px solid #ef4444; }
</style>

<div class="process-container">
    <!-- Header -->
    <div style="margin-bottom: 35px;">
        <h1 style="font-weight: 900; color: #1e293b; margin: 0; font-size: 1.6rem;">Company Processes & SOPs</h1>
        <p style="color: #64748b; margin: 5px 0 0; font-size: 0.9rem;">Upload and manage visual flowcharts, guidelines, and SOP documentation for the entire team.</p>
    </div>

    <!-- Alert Messaging -->
    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= $message_type ?>">
            <i class="fas <?= $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
            <?= sanitize($message) ?>
        </div>
    <?php endif; ?>

    <!-- Form Upload Section -->
    <div class="premium-form-card">
        <div class="form-title">
            <i class="fas fa-cloud-arrow-up"></i>
            <span>Upload New Process Document</span>
        </div>
        
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="upload_process">
            
            <div class="input-group">
                <label>Document / Process Title</label>
                <input type="text" name="title" placeholder="e.g. Employee Onboarding Flow, Technical SOP..." required>
            </div>

            <div class="upload-zone" id="dropzone">
                <i class="fas fa-file-invoice"></i>
                <p>Drag & drop your file here, or click to browse</p>
                <span>Supported Formats: JPG, JPEG, PNG, GIF, PDF (Max: 10MB)</span>
                <input type="file" name="process_file" id="file_input" required>
            </div>

            <div id="file_badge" style="display:none; margin-bottom: 25px; padding: 12px 20px; background:#e0f2fe; color:#0369a1; font-weight:700; border-radius:10px; font-size:0.9rem; align-items:center; gap:10px;">
                <i class="fas fa-paperclip"></i>
                <span id="file_name_text"></span>
            </div>

            <button type="submit" class="btn-premium-submit">
                <i class="fas fa-arrow-up-from-bracket"></i>
                <span>Publish Document</span>
            </button>
        </form>
    </div>

    <!-- Processes Grid Section -->
    <div>
        <h2 style="font-weight: 800; color: #1e293b; margin-bottom: 20px; font-size: 1.2rem;">Published Documents (<?= count($processes) ?>)</h2>
        
        <?php if (empty($processes)): ?>
            <div style="background: white; padding: 60px; text-align: center; border-radius: 20px; border: var(--border-card);">
                <i class="fas fa-project-diagram" style="font-size:3.5rem; color:#cbd5e1; margin-bottom: 15px; display:block;"></i>
                <h3 style="margin:0; font-weight:700; color:#64748b;">No process documents published yet</h3>
                <p style="color:#94a3b8; margin: 5px 0 0; font-size:0.9rem;">Upload files above to share guidelines and onboarding charts with your employees.</p>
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
                                        <i class="fas fa-file-pdf"></i> Open PDF
                                    </a>
                                <?php else: ?>
                                    <a href="javascript:void(0)" onclick="openLightbox('<?= url($proc['file_path']) ?>')" class="btn-action-view">
                                        <i class="fas fa-expand"></i> View Full
                                    </a>
                                <?php endif; ?>
                                
                                <form method="POST" style="margin:0;" onsubmit="return confirm('Are you sure you want to delete this process sheet?');">
                                    <input type="hidden" name="action" value="delete_process">
                                    <input type="hidden" name="id" value="<?= $proc['id'] ?>">
                                    <button type="submit" class="btn-action-delete">
                                        <i class="fas fa-trash-can"></i>
                                    </button>
                                </form>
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
    // File Input styling feedback
    const fileInput = document.getElementById('file_input');
    const dropzone = document.getElementById('dropzone');
    const fileBadge = document.getElementById('file_badge');
    const fileNameText = document.getElementById('file_name_text');

    fileInput.addEventListener('change', function(e) {
        if (fileInput.files.length > 0) {
            fileNameText.textContent = fileInput.files[0].name;
            fileBadge.style.display = 'inline-flex';
            dropzone.style.background = '#f0fdf4';
            dropzone.style.borderColor = '#1e8731';
        } else {
            fileBadge.style.display = 'none';
        }
    });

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
