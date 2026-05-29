<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireEmployee();

$emp_id = $_SESSION['emp_id'];

// Fetch employee's documents (only non-deleted ones)
$stmt = $pdo->prepare("
    SELECT * FROM employee_documents 
    WHERE emp_id_fk = ? AND is_deleted = 0
    ORDER BY created_at DESC
");
$stmt->execute([$emp_id]);
$documents = $stmt->fetchAll();

include_once '../includes/header.php';
?>

<div class="page-header" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h1>My Documents</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">Manage your IDs, certificates and official letters</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('uploadDocModal')">
        <i class="fas fa-upload"></i> Upload New Document
    </button>
</div>

<style>
    .tabs-container { display: flex; gap: 20px; border-bottom: 1px solid #eee; margin-bottom: 20px; padding: 0 20px; }
    .tab-item { padding: 12px 20px; cursor: pointer; font-weight: 600; color: #888; border-bottom: 2px solid transparent; transition: all 0.3s; }
    .tab-item:hover { color: var(--primary-green); }
    .tab-item.active { color: var(--primary-green); border-bottom-color: var(--primary-green); }
</style>

<div class="card-table">
    <div class="tabs-container">
        <div class="tab-item active" onclick="switchTab('all', this)">All Documents</div>
        <div class="tab-item" onclick="switchTab('Admin', this)">Company</div>
        <div class="tab-item" onclick="switchTab('Employee', this)">Personal</div>
    </div>
    <div class="table-header" style="border-bottom:none; padding-bottom:0;">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22;" id="currentTabLabel">All Documents</h3>
    </div>
    <table>
        <thead>
            <tr>
                <th>Document Name</th>
                <th>Source</th>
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
                    <?php if ($doc['uploaded_by'] == 'Admin'): ?>
                        <span class="badge" style="background:#e3f2fd; color:#1565c0; border-color:#bbdefb;">COMPANY</span>
                    <?php else: ?>
                        <span class="badge" style="background:#f5f5f5; color:#666; border-color:#e0e0e0;">PERSONAL</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($doc['uploaded_by'] == 'Admin'): ?>
                        <span class="badge badge-present">Official</span>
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
                            <div style="font-size:0.75rem; color:#d93025; margin-top:4px; max-width:200px; line-height:1.2;">
                                <strong>Reason:</strong> <?= sanitize($doc['rejection_reason']) ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
                <td style="color:#888; font-size:0.9rem;"><?= date('d M Y, h:i A', strtotime($doc['created_at'])) ?></td>
                <td>
                    <?php 
                    $file_exists = file_exists('../' . $doc['file_path']);
                    if ($file_exists): ?>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <a href="<?= url($doc['file_path']) ?>" target="_blank" class="btn btn-outline" style="padding:5px 10px; font-size:0.8rem;">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <?php if ($doc['uploaded_by'] == 'Employee'): ?>
                                <button onclick="openDeleteModal(<?= $doc['id'] ?>, '<?= addslashes($doc['doc_name']) ?>')" class="btn btn-outline" style="padding:5px 10px; font-size:0.8rem; border-color:#ff5252; color:#ff5252;">
                                    <i class="fas fa-trash-alt"></i> Delete
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div style="display:flex; flex-direction:column; gap:5px;">
                            <span style="color:#ef4444; font-size:0.8rem; font-weight:600;">
                                <i class="fas fa-exclamation-triangle"></i> File Missing
                            </span>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <small style="color:#888; font-size:0.7rem;">Please contact Admin.</small>
                                <?php if ($doc['uploaded_by'] == 'Employee'): ?>
                                    <button onclick="openDeleteModal(<?= $doc['id'] ?>, '<?= addslashes($doc['doc_name']) ?>')" class="btn btn-outline" style="padding:2px 8px; font-size:0.7rem; border-color:#ff5252; color:#ff5252;">
                                        Delete
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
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
                    <label>Document Title *</label>
                    <input type="text" name="doc_name" class="form-input" placeholder="e.g. Aadhaar Card" required>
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

<!-- Delete Modal -->
<div class="modal-overlay" id="deleteDocModal">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <h3 style="color:#d32f2f;"><i class="fas fa-trash-alt"></i> Delete Document</h3>
            <button class="modal-close" onclick="closeModal('deleteDocModal')">&times;</button>
        </div>
        <div class="modal-body">
            <p style="margin-top:0; font-weight:600;" id="deleteDocName"></p>
            <p style="font-size:0.85rem; color:#666;">Are you sure you want to delete this document? This action is permanent but will be logged for Admin review.</p>
            
            <div class="form-group" style="margin-top:15px;">
                <label style="font-size:0.85rem; font-weight:600;">Reason for Deletion *</label>
                <textarea id="deleteReason" class="form-input" rows="3" placeholder="Explain why you are deleting this..." required></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('deleteDocModal')">Cancel</button>
            <button class="btn btn-primary" id="confirmDeleteBtn" onclick="submitDelete()" style="background:#d32f2f; border-color:#d32f2f;">
                Confirm Delete
            </button>
        </div>
    </div>
</div>

<script>
let docToDelete = null;

function openDeleteModal(id, name) {
    docToDelete = id;
    $('#deleteDocName').text(name);
    $('#deleteReason').val('');
    openModal('deleteDocModal');
}

function submitDelete() {
    const reason = $('#deleteReason').val().trim();
    if (!reason) {
        showToast('Please provide a reason for deletion.', 'error');
        return;
    }

    $('#confirmDeleteBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Deleting...');

    $.ajax({
        url: ajaxUrl('ajax/document_handler'),
        type: 'POST',
        data: {
            action: 'delete',
            doc_id: docToDelete,
            reason: reason
        },
        success: function(response) {
            if (response.success) {
                showToast(response.message);
                closeModal('deleteDocModal');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(response.message, 'error');
                $('#confirmDeleteBtn').prop('disabled', false).html('Confirm Delete');
            }
        },
        error: function() {
            showToast('Server error occurred.', 'error');
            $('#confirmDeleteBtn').prop('disabled', false).html('Confirm Delete');
        }
    });
}

function submitUpload() {
// ... existing submitUpload code ...
    const form = document.getElementById('uploadForm');
    const formData = new FormData(form);
    
    if (!form.doc_name.value || !form.doc_file.files[0]) {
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

function switchTab(source, el) {
    $('.tab-item').removeClass('active');
    $(el).addClass('active');
    
    if (source === 'all') {
        $('.doc-row').show();
        $('#currentTabLabel').text('All Documents');
    } else {
        $('.doc-row').hide();
        $(`.doc-row[data-source="${source}"]`).show();
        $('#currentTabLabel').text(source === 'Admin' ? 'Company Documents' : 'Personal Uploads');
    }
}
</script>

<?php include_once '../includes/footer.php'; ?>
