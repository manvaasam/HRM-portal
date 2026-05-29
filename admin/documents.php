<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Fetch employees for the dropdown
$employees = $pdo->query("SELECT id, emp_id, first_name, last_name FROM employees WHERE status = 'Active' ORDER BY first_name")->fetchAll();

// Fetch all documents
$documents = $pdo->query("
    SELECT d.*, e.first_name, e.last_name, e.emp_id 
    FROM employee_documents d
    JOIN employees e ON d.emp_id_fk = e.id
    WHERE d.is_deleted = 0
    ORDER BY d.created_at DESC
")->fetchAll();

include_once '../includes/header.php';
?>

<style>
    .tabs-container { display: flex; gap: 20px; border-bottom: 1px solid #eee; margin-bottom: 20px; padding: 0 20px; }
    .tab-item { padding: 12px 20px; cursor: pointer; font-weight: 600; color: #888; border-bottom: 2px solid transparent; transition: all 0.3s; }
    .tab-item:hover { color: var(--primary-green); }
    .tab-item.active { color: var(--primary-green); border-bottom-color: var(--primary-green); }
</style>

<div class="page-header" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h1>Document Management</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">Store and manage employee contracts, IDs, and certificates</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('uploadDocModal')">
        <i class="fas fa-upload"></i> Upload Document
    </button>
</div>

<!-- Documents Table -->
<div class="card-table">
    <div class="tabs-container">
        <div class="tab-item active" onclick="switchTab('all', this)">All Documents</div>
        <div class="tab-item" onclick="switchTab('Admin', this)">Company</div>
        <div class="tab-item" onclick="switchTab('Employee', this)">Personal</div>
    </div>
    <div class="table-header" style="border-bottom:none; padding-bottom:0;">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22;" id="currentTabLabel">All Employee Documents</h3>
    </div>
    <table class="no-auto-dt" id="documentsTable">
        <thead>
            <tr>
                <th>Document Name</th>
                <th>Employee</th>
                <th>Status</th>
                <th>Uploaded Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($documents as $doc): ?>
            <tr class="doc-row" data-source="<?= $doc['uploaded_by'] ?>">
                <td>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <i class="far fa-file-pdf" style="font-size:1.5rem; color:#d93025;"></i>
                        <div style="font-weight:600;"><?= sanitize($doc['doc_name']) ?></div>
                    </div>
                </td>
                <td>
                    <div style="font-weight:600;"><?= sanitize($doc['first_name'] . ' ' . $doc['last_name']) ?></div>
                    <div style="font-size:0.8rem; color:#888;"><?= sanitize($doc['emp_id']) ?></div>
                </td>
                <td>
                    <?php if ($doc['uploaded_by'] == 'Admin'): ?>
                        <span class="badge" style="background:#e3f2fd; color:#1565c0; border-color:#bbdefb;">OFFICIAL</span>
                    <?php else: ?>
                        <?php 
                        if ($doc['status'] == 'Approved') {
                            $s_badge = 'badge-present';
                        } elseif ($doc['status'] == 'Rejected') {
                            $s_badge = 'badge-absent';
                        } else {
                            $s_badge = 'badge-pending';
                        }
                        ?>
                        <span class="badge <?= $s_badge ?>"><?= $doc['status'] ?></span>
                        <?php if ($doc['status'] === 'Rejected' && !empty($doc['rejection_reason'])): ?>
                            <div style="font-size:0.75rem; color:#d93025; margin-top:4px; max-width:180px; line-height:1.2; word-break:break-all;">
                                <strong>Reason:</strong> <?= sanitize($doc['rejection_reason']) ?>
                            </div>
                        <?php endif; ?>
                        <small style="display:block; color:#888; font-size:0.7rem; margin-top:3px;">By Employee</small>
                    <?php endif; ?>
                </td>
                <td style="color:#888; font-size:0.9rem;"><?= date('d M Y, h:i A', strtotime($doc['created_at'])) ?></td>
                <td>
                    <div style="display:flex; gap:8px;">
                        <?php if ($doc['status'] == 'Pending'): ?>
                        <button class="btn btn-primary" style="padding:5px 10px; font-size:0.8rem; background:#e8f5e9; color:#1e8731; border-color:#c8e6c9;"
                                onclick="approveDocument(<?= $doc['id'] ?>)">
                            <i class="fas fa-check"></i> Approve
                        </button>
                        <button class="btn" style="padding:5px 10px; font-size:0.8rem; background:#fce8e6; color:#d93025; border:none;"
                                onclick="rejectDocument(<?= $doc['id'] ?>)">
                            <i class="fas fa-times"></i> Reject
                        </button>
                        <?php endif; ?>
                        <?php 
                        $full_path = '../' . $doc['file_path'];
                        if (file_exists($full_path)): ?>
                        <a href="<?= url($doc['file_path']) ?>" target="_blank" class="btn btn-outline" style="padding:5px 10px; font-size:0.8rem;">
                            <i class="fas fa-eye"></i> View
                        </a>
                        <?php else: ?>
                        <span class="badge" style="background:#fff1f0; color:#cf1322; border-color:#ffa39e; font-size:0.7rem;">
                            <i class="fas fa-exclamation-triangle"></i> File Missing
                        </span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Upload Modal -->
<div class="modal-overlay" id="uploadDocModal">
    <div class="modal" style="max-width:450px;">
        <div class="modal-header">
            <h3>Upload New Document</h3>
            <button class="modal-close" onclick="closeModal('uploadDocModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="uploadForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload">
                <div class="form-group">
                    <label>Select Employee *</label>
                    <select name="emp_id" class="form-input" required>
                        <option value="">-- Choose Employee --</option>
                        <?php foreach ($employees as $emp): ?>
                        <option value="<?= $emp['id'] ?>"><?= sanitize($emp['first_name'] . ' ' . $emp['last_name']) ?> (<?= $emp['emp_id'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Document Title *</label>
                    <input type="text" name="doc_name" class="form-input" placeholder="e.g. Employment Contract" required>
                </div>
                <div class="form-group">
                    <label>File (PDF, JPG, PNG) *</label>
                    <input type="file" name="doc_file" class="form-input" required accept=".pdf,.jpg,.jpeg,.png">
                    <p style="font-size:0.75rem; color:#888; margin-top:5px;">Max size: 5MB</p>
                </div>
                <div id="uploadProgress" style="display:none; margin-top:10px;">
                    <div style="height:5px; background:#eee; border-radius:10px; overflow:hidden;">
                        <div id="progressBar" style="height:100%; background:var(--primary-green); width:0%;"></div>
                    </div>
                    <p style="font-size:0.75rem; text-align:center; margin-top:5px;">Uploading...</p>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('uploadDocModal')">Cancel</button>
            <button class="btn btn-primary" id="uploadBtn" onclick="submitUpload()">
                <i class="fas fa-cloud-upload-alt"></i> Start Upload
            </button>
        </div>
    </div>
</div>

<script>
function submitUpload() {
    const form = document.getElementById('uploadForm');
    const formData = new FormData(form);
    
    if (!form.emp_id.value || !form.doc_name.value || !form.doc_file.files[0]) {
        showToast('Please fill all fields.', 'error');
        return;
    }

    $('#uploadBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Uploading...');
    $('#uploadProgress').show();

    $.ajax({
        url: ajaxUrl('ajax/document_handler'),
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        xhr: function() {
            const xhr = new window.XMLHttpRequest();
            xhr.upload.addEventListener("progress", function(evt) {
                if (evt.lengthComputable) {
                    const percentComplete = (evt.loaded / evt.total) * 100;
                    $('#progressBar').css('width', percentComplete + '%');
                }
            }, false);
            return xhr;
        },
        success: function(response) {
            if (response.success) {
                showToast(response.message);
                closeModal('uploadDocModal');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(response.message, 'error');
                $('#uploadBtn').prop('disabled', false).html('<i class="fas fa-cloud-upload-alt"></i> Start Upload');
                $('#uploadProgress').hide();
            }
        },
        error: function() {
            showToast('Server error occurred.', 'error');
            $('#uploadBtn').prop('disabled', false).html('<i class="fas fa-cloud-upload-alt"></i> Start Upload');
            $('#uploadProgress').hide();
        }
    });
}

function deleteDocument(id, name) {
    if (!confirm(`Are you sure you want to delete "${name}"? This action cannot be undone.`)) return;
    
    $.ajax({
        url: ajaxUrl('ajax/document_handler'),
        type: 'POST',
        data: { action: 'delete', doc_id: id },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showToast(response.message);
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(response.message, 'error');
            }
        }
    });
}

function approveDocument(id) {
    if (!confirm('Are you sure you want to approve this document?')) return;
    $.ajax({
        url: ajaxUrl('ajax/document_handler'),
        type: 'POST',
        data: { action: 'approve', doc_id: id },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showToast(response.message);
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(response.message, 'error');
            }
        }
    });
}

function rejectDocument(id) {
    if (!document.getElementById('reject-modal-styles')) {
        const styleSheet = document.createElement('style');
        styleSheet.id = 'reject-modal-styles';
        styleSheet.textContent = `
            .reject-modal-overlay {
                position: fixed;
                inset: 0;
                background: rgba(15, 11, 9, 0.4);
                backdrop-filter: blur(8px) saturate(120%);
                -webkit-backdrop-filter: blur(8px) saturate(120%);
                z-index: 99999;
                display: flex;
                align-items: center;
                justify-content: center;
                opacity: 0;
                transition: opacity 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            }
            .reject-modal-overlay.active {
                opacity: 1;
            }
            .reject-modal-card {
                background: #ffffff;
                width: 90%;
                max-width: 460px;
                border-radius: 16px;
                box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04), 0 0 0 1px rgba(0,0,0,0.05);
                transform: translateY(20px) scale(0.95);
                transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
                overflow: hidden;
                display: flex;
                flex-direction: column;
            }
            .reject-modal-overlay.active .reject-modal-card {
                transform: translateY(0) scale(1);
            }
            .reject-modal-header {
                padding: 24px 24px 16px;
                display: flex;
                align-items: center;
                gap: 12px;
            }
            .reject-modal-icon-wrapper {
                width: 40px;
                height: 40px;
                border-radius: 50%;
                background: #fef2f2;
                color: #dc2626;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.1rem;
                flex-shrink: 0;
            }
            .reject-modal-title {
                font-size: 1.15rem;
                font-weight: 600;
                color: #1f2937;
                margin: 0;
                font-family: 'Outfit', sans-serif;
            }
            .reject-modal-body {
                padding: 0 24px 20px;
                display: flex;
                flex-direction: column;
                gap: 12px;
            }
            .reject-modal-desc {
                font-size: 0.9rem;
                color: #4b5563;
                line-height: 1.5;
                margin: 0;
            }
            .reject-textarea-container {
                position: relative;
            }
            .reject-textarea {
                width: 100%;
                min-height: 100px;
                max-height: 180px;
                resize: vertical;
                padding: 12px;
                border-radius: 8px;
                border: 1px solid #d1d5db;
                font-family: 'Inter', sans-serif;
                font-size: 0.92rem;
                color: #1f2937;
                background-color: #f9fafb;
                transition: all 0.2s ease;
                outline: none;
                box-sizing: border-box;
            }
            .reject-textarea:focus {
                border-color: #dc2626;
                background-color: #fff;
                box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15);
            }
            .reject-textarea.error {
                border-color: #ef4444;
                background-color: #fef2f2;
            }
            .reject-error-msg {
                color: #dc2626;
                font-size: 0.78rem;
                margin-top: 4px;
                display: none;
                align-items: center;
                gap: 4px;
            }
            .reject-modal-footer {
                padding: 16px 24px 24px;
                background: #f9fafb;
                display: flex;
                justify-content: flex-end;
                gap: 12px;
                border-top: 1px solid #f3f4f6;
            }
            .reject-btn {
                padding: 10px 18px;
                border-radius: 8px;
                font-size: 0.9rem;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s ease;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                border: none;
                outline: none;
            }
            .reject-btn-cancel {
                background: #ffffff;
                color: #374151;
                border: 1px solid #d1d5db;
            }
            .reject-btn-cancel:hover:not(:disabled) {
                background: #f3f4f6;
                color: #111827;
                border-color: #c5c9d0;
            }
            .reject-btn-confirm {
                background: #dc2626;
                color: #ffffff;
            }
            .reject-btn-confirm:hover:not(:disabled) {
                background: #b91c1c;
            }
            .reject-btn:disabled {
                opacity: 0.6;
                cursor: not-allowed;
            }
        `;
        document.head.appendChild(styleSheet);
    }

    const modalDiv = document.createElement('div');
    modalDiv.className = 'reject-modal-overlay';
    modalDiv.innerHTML = `
        <div class="reject-modal-card">
            <div class="reject-modal-header">
                <div class="reject-modal-icon-wrapper">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h3 class="reject-modal-title">Reject Document</h3>
            </div>
            <div class="reject-modal-body">
                <p class="reject-modal-desc">Please specify the reason for rejecting this document. This explanation will help the employee submit the correct document.</p>
                <div class="reject-textarea-container">
                    <textarea class="reject-textarea" placeholder="e.g., The uploaded image is blurry, or the document expiry date has passed..." autofocus></textarea>
                    <div class="reject-error-msg"><i class="fas fa-exclamation-circle"></i> Rejection reason cannot be empty.</div>
                </div>
            </div>
            <div class="reject-modal-footer">
                <button type="button" class="reject-btn reject-btn-cancel">Cancel</button>
                <button type="button" class="reject-btn reject-btn-confirm">
                    <i class="fas fa-ban"></i> Confirm Rejection
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(modalDiv);

    const textarea = modalDiv.querySelector('.reject-textarea');
    const cancelBtn = modalDiv.querySelector('.reject-btn-cancel');
    const confirmBtn = modalDiv.querySelector('.reject-btn-confirm');
    const errorMsg = modalDiv.querySelector('.reject-error-msg');

    setTimeout(() => textarea.focus(), 150);

    const closeModal = () => {
        modalDiv.classList.remove('active');
        setTimeout(() => {
            modalDiv.remove();
        }, 300);
    };

    requestAnimationFrame(() => {
        modalDiv.classList.add('active');
    });

    cancelBtn.addEventListener('click', closeModal);
    modalDiv.addEventListener('click', (e) => {
        if (e.target === modalDiv) closeModal();
    });

    confirmBtn.addEventListener('click', () => {
        const trimmedReason = textarea.value.trim();
        if (trimmedReason === '') {
            textarea.classList.add('error');
            errorMsg.style.display = 'flex';
            textarea.focus();
            return;
        }

        textarea.classList.remove('error');
        errorMsg.style.display = 'none';

        cancelBtn.disabled = true;
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Rejecting...';

        $.ajax({
            url: ajaxUrl('ajax/document_handler'),
            type: 'POST',
            data: { action: 'reject', doc_id: id, reason: trimmedReason },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showToast(response.message);
                    closeModal();
                    setTimeout(() => location.reload(), 800);
                } else {
                    showToast(response.message, 'error');
                    cancelBtn.disabled = false;
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = '<i class="fas fa-ban"></i> Confirm Rejection';
                }
            },
            error: function() {
                showToast('Server error occurred.', 'error');
                cancelBtn.disabled = false;
                confirmBtn.disabled = false;
                confirmBtn.innerHTML = '<i class="fas fa-ban"></i> Confirm Rejection';
            }
        });
    });

    textarea.addEventListener('input', () => {
        if (textarea.value.trim() !== '') {
            textarea.classList.remove('error');
            errorMsg.style.display = 'none';
        }
    });
}

function switchTab(source, el) {
    $('.tab-item').removeClass('active');
    $(el).addClass('active');
    
    // Use DataTables search if it exists
    if ($.fn.DataTable.isDataTable('#documentsTable')) {
        const table = $('#documentsTable').DataTable();
        if (source === 'all') {
            table.column(2).search('').draw(); // This might need adjustment based on column index
            $('#currentTabLabel').text('All Employee Documents');
        } else {
            // This is tricky because the badge text varies. 
            // For now, let's stick to the simple row hide/show if source filtering is needed,
            // but we must do it via DataTables API.
            table.search(source === 'Admin' ? 'OFFICIAL' : 'By Employee').draw();
            $('#currentTabLabel').text(source === 'Admin' ? 'Company Documents' : 'Personal Uploads');
        }
    } else {
        // Fallback if DT failed
        if (source === 'all') {
            $('.doc-row').show();
            $('#currentTabLabel').text('All Employee Documents');
        } else {
            $('.doc-row').hide();
            $(`.doc-row[data-source="${source}"]`).show();
            $('#currentTabLabel').text(source === 'Admin' ? 'Company Documents' : 'Personal Uploads');
        }
    }
}

$(document).ready(function() {
    // Check if DataTables is already initialized
    if ($.fn.DataTable.isDataTable('#documentsTable')) {
        $('#documentsTable').DataTable().destroy();
    }

    $('#documentsTable').DataTable({
        "destroy": true,
        "pageLength": 10,
        "ordering": true,
        "info": true,
        "language": {
            "emptyTable": "No documents uploaded yet.",
            "search": "",
            "searchPlaceholder": "Search documents..."
        }
    });
});
</script>

<?php include_once '../includes/footer.php'; ?>
