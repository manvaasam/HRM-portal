<?php
// modules/support_requests/shared/view_request.php
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

if (!isLoggedIn()) {
    redirect('login');
}

$request_id = (int)($_GET['id'] ?? $_GET['request_id'] ?? 0);
if (!$request_id) {
    echo "Request ID missing.";
    exit;
}


// Fetch request details with employee and manager info
$stmt = $pdo->prepare("
    SELECT sr.*, 
           CONCAT(e.first_name, ' ', e.last_name) as employee_name,
           e.emp_id as employee_code,
           e.email as employee_email,
           e.phone as employee_phone,
           CONCAT(m.first_name, ' ', m.last_name) as manager_name,
           m.emp_id as manager_code,
           CONCAT(a.first_name, ' ', a.last_name) as assigned_name
    FROM support_requests sr
    JOIN employees e ON sr.employee_id = e.id
    LEFT JOIN employees m ON sr.manager_id = m.id
    LEFT JOIN employees a ON sr.assigned_to = a.id
    WHERE sr.id = ?
");
$stmt->execute([$request_id]);
$request = $stmt->fetch();

if (!$request) {
    echo "Support request not found.";
    exit;
}

// Access Control: Admins have full access. Employees must be either the request creator or the assigned manager.
$authorized = false;
$user_type = null;
$user_id = null;
$user_full_name = '';

if (isAdminLoggedIn()) {
    $authorized = true;
    $user_type = 'admin';
    $user_id = $_SESSION['admin_id'];
    $user_full_name = $_SESSION['admin']['full_name'] ?? 'Admin';
} else {
    $emp_id = $_SESSION['emp_id'];
    if ($request['employee_id'] == $emp_id || $request['manager_id'] == $emp_id || $request['assigned_to'] == $emp_id) {
        $authorized = true;
        $user_type = 'employee';
        $user_id = $emp_id;
        
        $emp_stmt = $pdo->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
        $emp_stmt->execute([$emp_id]);
        $emp_data = $emp_stmt->fetch();
        $user_full_name = $emp_data['first_name'] . ' ' . $emp_data['last_name'];
    }
}

if (!$authorized) {
    echo "Access denied. You do not have permission to view this request.";
    exit;
}

// Check if the current user can resolve/approve (Admins OR assigned reporting manager)
$can_resolve = false;
if ($user_type === 'admin' || ($user_type === 'employee' && $request['manager_id'] == $user_id)) {
    $can_resolve = true;
}

// Fetch closure details if resolved/approved
$closure_operator = '';
if (in_array($request['status'], ['Resolved', 'Approved']) && $request['closed_by_id']) {
    if ($request['closed_by_type'] === 'admin') {
        $op_stmt = $pdo->prepare("SELECT full_name FROM admins WHERE id = ?");
        $op_stmt->execute([$request['closed_by_id']]);
        $closure_operator = $op_stmt->fetchColumn() ?: 'Admin';
    } else {
        $op_stmt = $pdo->prepare("SELECT CONCAT(first_name, ' ', last_name) FROM employees WHERE id = ?");
        $op_stmt->execute([$request['closed_by_id']]);
        $closure_operator = $op_stmt->fetchColumn() ?: 'Manager';
    }
}

include_once '../../../includes/header.php';
?>

<link rel="stylesheet" href="<?= url('modules/support_requests/assets/css/styles.css?v=3') ?>">
<style>
/* Premium Chat Area (Team Chat Style) */
.chat-input-area {
    position: relative;
    padding: 15px 20px;
    background: #fff;
}

.input-tools {
    display: flex;
    gap: 5px;
}

.tool-btn {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    border: none;
    background: transparent;
    color: #667781;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    transition: all 0.2s;
}

.tool-btn:hover {
    background: #f0f2f5;
    color: var(--primary-green);
}

.input-container-main {
    flex: 1;
    background: #f0f2f5;
    border-radius: 12px;
    padding: 0 16px;
    display: flex;
    align-items: center;
    min-height: 44px;
}

#chatFooterSection {
    flex-shrink: 0;
    border-top: 1px solid #f0f0f0;
    background: #fff;
}

.selected-file-preview {
    background: #f0faf2;
    padding: 10px 14px;
    border-radius: 12px;
    font-size: 0.85rem;
    display: none;
    align-items: center;
    gap: 12px;
    margin: 10px 20px 0;
    border: 1px solid rgba(30, 135, 49, 0.25);
    color: #2d5a34;
}

.selected-file-preview .file-preview-thumb {
    width: 44px;
    height: 44px;
    border-radius: 8px;
    object-fit: cover;
    background: #e8f5e9;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: hidden;
}

.selected-file-preview .file-preview-thumb i {
    font-size: 1.25rem;
    color: var(--primary-green);
}

.selected-file-preview .file-preview-meta {
    flex: 1;
    min-width: 0;
}

.selected-file-preview .file-preview-name {
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: block;
}

.selected-file-preview .file-preview-size {
    font-size: 0.75rem;
    color: #667781;
    margin-top: 2px;
}

.selected-file-preview .file-preview-remove {
    cursor: pointer;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #888;
    transition: all 0.2s;
    flex-shrink: 0;
}

.selected-file-preview .file-preview-remove:hover {
    background: #fde8e8;
    color: #d63031;
}

.chat-drop-overlay {
    display: none;
    position: absolute;
    inset: 0;
    background: rgba(30, 135, 49, 0.12);
    border: 2px dashed var(--primary-green);
    border-radius: 12px;
    z-index: 20;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: var(--primary-green);
    pointer-events: none;
}

.chat-input-area.drag-over .chat-drop-overlay {
    display: flex;
}

.chat-textarea-premium {
    width: 100%;
    border: none !important;
    background: transparent !important;
    padding: 11px 0;
    font-size: 0.95rem;
    outline: none !important;
    resize: none;
    max-height: 120px;
    line-height: normal;
}

.premium-send-btn {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--primary-green);
    color: white;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    transition: all 0.2s;
    box-shadow: 0 2px 5px rgba(30, 135, 49, 0.2);
}

.premium-send-btn:hover {
    transform: scale(1.05);
    background: #176f27;
}

/* Floating Actions in Bubbles */
.msg-premium-actions {
    position: absolute;
    top: -38px;
    background: white;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    border-radius: 20px;
    padding: 5px 12px;
    display: flex;
    gap: 12px;
    opacity: 0;
    visibility: hidden;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 10;
    border: 1px solid rgba(0,0,0,0.05);
}

.message-wrapper.sent .msg-premium-actions { right: 0; }
.message-wrapper.received .msg-premium-actions { left: 0; }

.message-bubble:hover .msg-premium-actions {
    opacity: 1;
    visibility: visible;
    top: -45px;
}

.msg-premium-actions button {
    background: none;
    border: none;
    cursor: pointer;
    color: #667781;
    font-size: 0.9rem;
    padding: 2px;
    transition: color 0.2s;
}

.msg-premium-actions button:hover {
    color: var(--primary-green);
}

.msg-premium-actions button.text-danger:hover {
    color: #d32f2f;
}

.message-bubble {
    position: relative;
    padding: 12px 16px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.08);
}

.message-avatar img {
    width: 100%;
    height: 100%;
    border-radius: 12px;
    object-fit: cover;
}

.message-sender {
    margin-bottom: 6px;
}

.sender-tag {
    font-weight: 700;
    font-size: 0.6rem;
}

/* Presence Info Styles */
.chat-viewers-container {
    margin-left: auto;
    display: flex;
    align-items: center;
    padding-right: 5px;
}
.viewers-avatars {
    display: flex;
    flex-direction: row-reverse; /* For overlapping order */
}
.viewer-avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    border: 2px solid #fff;
    background: #f0f2f5;
    margin-right: -10px;
    object-fit: cover;
    cursor: help;
    transition: all 0.2s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.viewer-avatar:hover {
    transform: translateY(-3px) scale(1.1);
    z-index: 5;
    margin-right: 0;
}
.viewer-count {
    font-size: 0.72rem;
    color: var(--primary-green);
    font-weight: 700;
    margin-left: 14px;
    background: #e8f5e9;
    padding: 2px 8px;
    border-radius: 10px;
}
</style>

<!-- Page Header / Navigation -->
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
    <div>
        <h1 style="margin: 0; font-family: 'Outfit', sans-serif;">Support Request Details</h1>
        <p style="color: var(--text-muted); font-size: 0.9rem;">Inspect and communicate regarding support request <?= sanitize($request['request_code']) ?></p>
    </div>
    <div>
        <?php 
        $back_url = url('modules/support_requests/employee/manage_requests');
        if (isAdminLoggedIn()) {
            $back_url = url('modules/support_requests/admin/manage_requests');
        } elseif (isManager() && $request['manager_id'] == $_SESSION['emp_id']) {
            $back_url = url('modules/support_requests/employee/team_requests');
        }
        ?>
        <a href="<?= $back_url ?>" class="btn btn-outline" style="margin: 0; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
            <i class="fas fa-arrow-left"></i> Back to Workspace
        </a>
    </div>
</div>

<div class="workspace-grid">
    <!-- Left Column: Request Profile / Details -->
    <div class="workspace-detail-panel">
        <div class="panel-header">
            <span class="req-code"><?= sanitize($request['request_code']) ?></span>
            <?php 
                $status_class = '';
                if ($request['status'] === 'Pending') $status_class = 'badge-pending';
                elseif (in_array($request['status'], ['In Progress', 'Close Requested'])) $status_class = 'badge-inprogress';
                elseif ($request['status'] === 'Resolved') $status_class = 'badge-resolved';
                elseif ($request['status'] === 'Approved') $status_class = 'badge-approved';
            ?>
            <span class="badge-status <?= $status_class ?>" id="currentStatusBadge"><?= $request['status'] ?></span>
        </div>
        
        <div class="panel-body">
            <div class="detail-section">
                <div class="detail-label">Subject / Title</div>
                <h3 style="font-weight: 700; font-size: 1.2rem; color: var(--dark-brown); margin: 5px 0 0; line-height: 1.3;"><?= sanitize($request['title']) ?></h3>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                <div>
                    <div class="detail-label">Category</div>
                    <div class="detail-value"><?= sanitize($request['category']) ?></div>
                </div>
                <div>
                    <div class="detail-label">Priority</div>
                    <?php 
                        $prio_class = '';
                        if ($request['priority'] === 'High') $prio_class = 'prio-high';
                        elseif ($request['priority'] === 'Medium') $prio_class = 'prio-medium';
                        elseif ($request['priority'] === 'Low') $prio_class = 'prio-low';
                    ?>
                    <div><span class="badge-priority <?= $prio_class ?>"><?= $request['priority'] ?></span></div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; border-top: 1px solid #f0f0f0; padding-top: 15px;">
                <div>
                    <div class="detail-label">Raised By</div>
                    <div class="detail-value" style="font-size: 0.9rem;"><?= sanitize($request['employee_name']) ?></div>
                    <div style="font-size: 0.75rem; color: var(--text-muted);">(ID: <?= sanitize($request['employee_code']) ?>)</div>
                </div>
                <div>
                    <div class="detail-label">Date Raised</div>
                    <div class="detail-value" style="font-size: 0.9rem;"><?= date('d M Y, h:i A', strtotime($request['created_at'])) ?></div>
                </div>
            </div>

            <div class="detail-section" style="border-top: 1px solid #f0f0f0; padding-top: 15px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <div class="detail-label">Assigned Manager</div>
                        <div class="detail-value" style="font-size: 0.9rem; color: #555;">
                            <?= sanitize($request['manager_name'] ?: 'No Manager Assigned') ?>
                        </div>
                    </div>
                    <div>
                        <div class="detail-label">Assigned Support Agent</div>
                        <div class="detail-value" style="font-size: 0.9rem; color: #555; font-weight: 600;">
                            <?= sanitize($request['assigned_name'] ?: 'Not Assigned Yet') ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="detail-section">
                <div class="detail-label">Issue Details</div>
                <div class="description-box"><?= sanitize($request['description']) ?></div>
            </div>

            <!-- Closure Record (if closed) -->
            <?php if (in_array($request['status'], ['Resolved', 'Approved'])): ?>
            <div class="detail-section" style="background: #e8f5e9; border: 1px solid #c8e6c9; padding: 15px; border-radius: 12px; margin-top: 25px;">
                <div class="detail-label" style="color: #1e8731; font-weight: 700;">Resolution Record</div>
                <div style="font-size: 0.88rem; font-weight: 600; color: #2e7d32; margin-top: 5px;">
                    <i class="fas fa-check-circle"></i> Closed as <?= $request['status'] ?>
                </div>
                <div style="font-size: 0.8rem; color: #555; margin-top: 4px;">
                    Closed by: <strong><?= sanitize($closure_operator) ?></strong>
                </div>
                <div style="font-size: 0.8rem; color: #555;">
                    Date: <?= date('d M Y, h:i A', strtotime($request['closed_at'])) ?>
                </div>
                <?php if (!empty($request['closure_notes'])): ?>
                <div style="margin-top: 10px; font-size: 0.85rem; background: rgba(255,255,255,0.7); padding: 10px; border-radius: 6px; border-left: 3.5px solid #2e7d32; font-style: italic; color: #333;">
                    "<?= sanitize($request['closure_notes']) ?>"
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Resolve Actions -->
            <div style="margin-top: 30px; display: flex; flex-direction: column; gap: 10px;">
                <?php if ($user_type === 'admin' && $request['status'] === 'Pending'): ?>
                    <button type="button" id="btnOpenAssignModal" class="btn btn-primary" style="background: var(--primary-green); border: none; width: 100%; padding: 12px; border-radius: 10px; font-weight: 700; font-size: 0.95rem; display: inline-flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                        <i class="fas fa-user-check"></i> Approve & Assign Agent
                    </button>
                <?php endif; ?>

                <?php if ($user_type === 'employee' && $request['assigned_to'] == $user_id && in_array($request['status'], ['In Progress'])): ?>
                    <button class="btn btn-primary" onclick="requestToCloseTicket()" style="background: #e67e22; border: none; width: 100%; padding: 12px; border-radius: 10px; font-weight: 700; font-size: 0.95rem; display: inline-flex; align-items: center; justify-content: center; gap: 8px;">
                        <i class="fas fa-flag-checkered"></i> Request to End Ticket
                    </button>
                <?php endif; ?>

                <?php if ($user_type === 'admin' && in_array($request['status'], ['In Progress', 'Close Requested'])): ?>
                    <?php if($request['status'] === 'Close Requested'): ?>
                    <div style="background: #fff3cd; color: #856404; padding: 10px; border-radius: 8px; font-size: 0.85rem; text-align: center; margin-bottom: 5px;">
                        <i class="fas fa-info-circle"></i> Assigned agent has requested to close this ticket.
                    </div>
                    <?php endif; ?>
                    <button class="btn btn-primary" onclick="openResolveModal('Resolved')" style="background: #d63031; border: none; width: 100%; padding: 12px; border-radius: 10px; font-weight: 700; font-size: 0.95rem; display: inline-flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                        <i class="fas fa-times-circle"></i> Analyze & End Request
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column: Interactive Chat Thread -->
    <div class="workspace-chat-panel">
        <div class="chat-header">
            <div style="width: 42px; height: 42px; background: #e8f5e9; color: var(--primary-green); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                <i class="fas fa-comments"></i>
            </div>
            <div>
                <h3 style="font-weight: 700; font-size: 1.05rem; color: var(--dark-brown); margin: 0;">Discussion Workspace</h3>
                <span id="chatSubHeader" style="font-size: 0.75rem; color: var(--text-muted); font-weight: 500;">
                    Admins, Managers, and Employee feed
                </span>
            </div>
            
            <div class="chat-viewers-container" id="chatViewersPanel" style="display: none;">
                <div class="viewers-avatars" id="viewerAvatarsList"></div>
                <div class="viewer-count" id="viewerCountLabel"></div>
            </div>
        </div>

        <div class="chat-messages" id="chatMessagesList">
            <!-- Messages will load dynamically via AJAX -->
        </div>

        <!-- Chat Input / Lock Banner -->
        <div id="chatFooterSection">
            <?php if ($request['status'] === 'Pending'): ?>
                <div class="chat-locked-message" style="background:#fff3cd; color:#856404; border-top:1px solid #ffeeba; padding: 15px; text-align: center; border-bottom-left-radius: 20px; border-bottom-right-radius: 20px;">
                    <i class="fas fa-clock" style="font-size: 1.2rem; margin-bottom: 5px; display: block;"></i>
                    Chat will be enabled once an Admin approves and assigns this request.
                </div>
            <?php elseif (in_array($request['status'], ['Resolved', 'Approved'])): ?>
                <div class="chat-locked-message" style="padding: 15px; text-align: center; border-top: 1px solid #eee; background: #fafafa; border-bottom-left-radius: 20px; border-bottom-right-radius: 20px; color: #999;">
                    <i class="fas fa-lock" style="font-size: 1.2rem; margin-bottom: 5px; display: block;"></i>
                    This support request is <?= strtolower($request['status']) ?>. Discussion thread is locked.
                </div>
            <?php else: ?>

                <!-- Selected File Preview -->
                <div class="selected-file-preview" id="filePreview">
                    <div class="file-preview-thumb" id="filePreviewThumb"><i class="fas fa-file-alt"></i></div>
                    <div class="file-preview-meta">
                        <span class="file-preview-name" id="fileName">No file selected</span>
                        <span class="file-preview-size" id="fileSize"></span>
                    </div>
                    <span class="file-preview-remove" onclick="supportChatRemoveAttachment()" title="Remove attachment"><i class="fas fa-times"></i></span>
                </div>

                <div class="chat-input-area" id="chatInputArea">
                    <div class="chat-drop-overlay"><i class="fas fa-cloud-upload-alt" style="margin-right:8px;"></i> Drop file to attach</div>
                    <form id="supportChatForm" onsubmit="return false;" method="POST" enctype="multipart/form-data" style="width: 100%; display: flex; gap: 12px; align-items: flex-end;">
                        <input type="hidden" name="request_id" value="<?= $request_id ?>">
                        <input type="file"
                               name="attachment"
                               id="chatFileInput"
                               style="display:none;"
                               accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar,image/*,application/pdf"
                               onchange="supportChatHandleFileSelect(this)">
                        
                        <div class="input-tools">
                            <label for="chatFileInput" class="tool-btn" title="Attach File (max 10 MB)" style="margin:0; cursor:pointer;">
                                <i class="fas fa-paperclip"></i>
                            </label>
                        </div>

                        <div class="input-container-main">
                            <textarea name="message" id="chatMessageInput" class="chat-textarea-premium" placeholder="Type your response here..." autocomplete="off" rows="1"></textarea>
                        </div>
                        
                        <button type="button" id="btnSendChatMessage" onclick="window.submitSupportChatAJAX()" class="premium-send-btn">
                            <i class="fas fa-paper-plane"></i>
                        </button>

                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Message Context Menu -->
<div class="msg-context-menu" id="msgContextMenu" style="display:none;"></div>


<!-- Modal: Edit Message -->
<div class="custom-modal-overlay" id="editMsgModal">
    <div class="glass-modal">
        <div class="glass-modal-header">
            <h3>Edit Message</h3>
            <button class="glass-modal-close" onclick="closeEditModal()">&times;</button>
        </div>
        <div class="glass-modal-body">
            <textarea id="editMsgTextarea" class="form-input" rows="4" style="width:100%; resize:none;"></textarea>
        </div>
        <div class="glass-modal-footer">
            <button class="btn btn-outline" style="border:none;" onclick="closeEditModal()">Cancel</button>
            <button class="btn btn-primary" onclick="submitEditMessage()">Save Changes</button>
        </div>
    </div>
</div>

<!-- Modal: Message Info -->
<div class="custom-modal-overlay" id="infoMsgModal">
    <div class="glass-modal" style="max-width: 400px;">
        <div class="glass-modal-header">
            <h3>Message Details</h3>
            <button class="glass-modal-close" onclick="closeInfoModal()">&times;</button>
        </div>
        <div class="glass-modal-body" id="infoMsgContent">
            <!-- Dynamic content -->
        </div>
        <div class="glass-modal-footer">
            <button class="btn btn-primary" onclick="closeInfoModal()">Close</button>
        </div>
    </div>
</div>

<!-- Modal: Assign Request -->
<div class="custom-modal-overlay" id="assignModalOverlay">
    <div class="glass-modal">
        <div class="glass-modal-header">
            <h3>Approve & Assign Request</h3>
            <button class="glass-modal-close" onclick="closeAssignModal()">&times;</button>
        </div>
        <form id="assignRequestForm">
            <input type="hidden" name="request_id" value="<?= $request_id ?>">
            <div class="glass-modal-body">
                <div class="form-group">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--dark-brown); margin-bottom: 8px;">
                        Select Agent to Handle this Ticket <span style="color:red;">*</span>
                    </label>
                    <select name="assigned_to" required class="form-input" style="width:100%; padding:12px; border-radius:10px; border:1px solid #ddd; outline:none; background:white;">
                        <option value="">-- Choose Employee --</option>
                        <?php
                        $emps = $pdo->query("SELECT id, first_name, last_name, emp_id FROM employees ORDER BY first_name ASC")->fetchAll();
                        foreach($emps as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= sanitize($e['first_name'].' '.$e['last_name']) ?> (<?= sanitize($e['emp_id']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 15px;">
                    <i class="fas fa-info-circle" style="color:var(--primary-green);"></i> 
                    Approving this request will enable the Chat Workspace and notify the assigned agent immediately.
                </p>
            </div>
            <div class="glass-modal-footer">
                <button type="button" class="btn btn-outline" style="border:none; color:#777; margin:0;" onclick="closeAssignModal()">Cancel</button>
                <button type="submit" id="btnSubmitAssign" class="btn btn-primary" style="background: var(--primary-green); border:none; padding:12px 30px; border-radius:10px;">
                    Confirm & Assign
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Resolve/Approve Request -->
<div class="custom-modal-overlay" id="resolveModalOverlay">
    <div class="glass-modal">
        <div class="glass-modal-header">
            <h3 id="resolveModalTitle">Resolve Request</h3>
            <button class="glass-modal-close" onclick="closeResolveModal()">&times;</button>
        </div>
        <form id="resolveRequestForm">
            <input type="hidden" name="request_id" value="<?= $request_id ?>">
            <input type="hidden" name="status" id="resolveTargetStatus">
            
            <div class="glass-modal-body">
                <div class="form-group">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--dark-brown); margin-bottom: 8px;">
                        Resolution Notes / Approval Remarks
                    </label>
                    <textarea name="closure_notes" rows="4" class="form-input" placeholder="Enter instructions or remarks regarding how this ticket was resolved/approved..." style="width:100%; padding:12px; border-radius:10px; border:1px solid #ddd; outline:none; resize:none;"></textarea>
                </div>
                <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 10px;">
                    <i class="fas fa-info-circle" style="color:var(--primary-green);"></i> 
                    Closing this request will permanently lock the chat room and notify the employee immediately.
                </p>
            </div>
            
            <div class="glass-modal-footer">
                <button type="button" class="btn btn-outline" style="border:none; color:#777; margin:0;" onclick="closeResolveModal()">Cancel</button>
                <button type="submit" id="btnSubmitClosure" class="btn btn-primary" style="background: var(--primary-green); border:none; padding:12px 30px; border-radius:10px;">
                    Confirm & Close
                </button>
            </div>
        </form>
    </div>
</div>

<script>
console.log('Support Chat Script Starting...');
// Use existing global constants from header.php when possible
const REQUEST_ID_VAL = <?= json_encode($request_id) ?>;
// CURRENT_USER_ID and BASE_URL are already defined as 'const' in header.php
const VIEW_USER_TYPE = <?= json_encode($user_type) ?>;
let lastMsgCount = -1;
let contextMsg = null; 
let globalMessagesCache = [];
let supportChatPreviewUrl = null;

const SUPPORT_CHAT_MAX_BYTES = 10 * 1024 * 1024;
const SUPPORT_CHAT_ALLOWED_EXT = ['jpg','jpeg','png','gif','webp','pdf','doc','docx','xls','xlsx','ppt','pptx','txt','csv','zip','rar'];

function ajaxUrl(path) {
    return (window.BASE_URL || '/Final_Hrm') + '/' + path.replace(/^\/+/, '');
}

$(document).ready(function() {
    console.log('Support Workspace Loaded - Version 6.0');
    loadChatMessages(true);

    setInterval(function() {
        loadChatMessages(false);
    }, 4000);

    // Initial presence update
    updatePresence();
    setInterval(updatePresence, 15000); // Heartbeat every 15s

    $('#chatMessageInput').on('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });
    
    $('#chatMessageInput').on('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            console.log('Enter pressed in textarea');
            window.submitSupportChatAJAX();
        }
    });


    // Native jQuery binding as fallback
    $('#supportChatForm').on('submit', function(e) {
        e.preventDefault();
        window.submitSupportChatAJAX(e);
        return false;
    });

    // ROBUST NUCLEAR BINDING FOR ASSIGN BUTTON
    $(document).on('click', '#btnOpenAssignModal', function(e) {
        e.preventDefault();
        console.log('Assign Button Clicked (Global Listener)!');
        openAssignModal();
    });

    initSupportChatDragDrop();

}); // End of document.ready

$(document).on('click', function(e) {
    if (!$(e.target).closest('.message-wrapper').length) {
        $('#msgContextMenu').removeClass('active');
    }
    if (!$(e.target).closest('#emojiPanel').length && !$(e.target).closest('.tool-btn').length) {
        $('#emojiPanel').removeClass('active');
    }
});

function supportChatNotify(msg, type) {
    if (typeof showToast === 'function') {
        showToast(msg, type === 'error' ? 'error' : 'success');
    } else {
        alert(msg);
    }
}

function supportChatFormatSize(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
}

function supportChatValidateFile(file) {
    if (!file) return 'No file selected.';
    if (file.size > SUPPORT_CHAT_MAX_BYTES) {
        return 'File is too large. Maximum size is 10 MB.';
    }
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    if (!SUPPORT_CHAT_ALLOWED_EXT.includes(ext)) {
        return 'File type not allowed. Use images, PDF, Office documents, text, or ZIP.';
    }
    return null;
}

function supportChatHandleFileSelect(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    const err = supportChatValidateFile(file);
    if (err) {
        supportChatNotify(err, 'error');
        input.value = '';
        return;
    }
    supportChatShowFilePreview(file);
}

function supportChatShowFilePreview(file) {
    const thumb = document.getElementById('filePreviewThumb');
    const nameEl = document.getElementById('fileName');
    const sizeEl = document.getElementById('fileSize');

    if (supportChatPreviewUrl) {
        URL.revokeObjectURL(supportChatPreviewUrl);
        supportChatPreviewUrl = null;
    }

    nameEl.textContent = file.name;
    sizeEl.textContent = supportChatFormatSize(file.size);

    if (file.type.startsWith('image/')) {
        supportChatPreviewUrl = URL.createObjectURL(file);
        thumb.innerHTML = `<img src="${supportChatPreviewUrl}" alt="">`;
    } else {
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        let icon = 'fa-file-alt';
        if (['pdf'].includes(ext)) icon = 'fa-file-pdf';
        else if (['doc','docx'].includes(ext)) icon = 'fa-file-word';
        else if (['xls','xlsx','csv'].includes(ext)) icon = 'fa-file-excel';
        else if (['ppt','pptx'].includes(ext)) icon = 'fa-file-powerpoint';
        else if (['zip','rar'].includes(ext)) icon = 'fa-file-archive';
        thumb.innerHTML = `<i class="fas ${icon}"></i>`;
    }

    $('#filePreview').css('display', 'flex');
}

function supportChatRemoveAttachment() {
    const input = document.getElementById('chatFileInput');
    if (input) input.value = '';
    if (supportChatPreviewUrl) {
        URL.revokeObjectURL(supportChatPreviewUrl);
        supportChatPreviewUrl = null;
    }
    const thumb = document.getElementById('filePreviewThumb');
    if (thumb) thumb.innerHTML = '<i class="fas fa-file-alt"></i>';
    $('#filePreview').hide();
}

function initSupportChatDragDrop() {
    const area = document.getElementById('chatInputArea');
    const input = document.getElementById('chatFileInput');
    if (!area || !input) return;

    ['dragenter', 'dragover'].forEach(evt => {
        area.addEventListener(evt, function(e) {
            e.preventDefault();
            e.stopPropagation();
            area.classList.add('drag-over');
        });
    });

    ['dragleave', 'drop'].forEach(evt => {
        area.addEventListener(evt, function(e) {
            e.preventDefault();
            e.stopPropagation();
            area.classList.remove('drag-over');
        });
    });

    area.addEventListener('drop', function(e) {
        const files = e.dataTransfer && e.dataTransfer.files;
        if (!files || !files.length) return;
        const dt = new DataTransfer();
        dt.items.add(files[0]);
        input.files = dt.files;
        supportChatHandleFileSelect(input);
    });
}

function renderSupportAttachment(path) {
    const fileUrl = ajaxUrl(path);
    const fileName = path.split('/').pop();
    const ext = (fileName.split('.').pop() || '').toLowerCase();
    const imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (imageExts.includes(ext)) {
        return `<div class="attachment-preview-container">
            <a href="${fileUrl}" target="_blank" rel="noopener" class="attachment-image-link">
                <img src="${fileUrl}" class="attachment-image" alt="${fileName}">
                <span class="attachment-image-hint"><i class="fas fa-expand"></i> View</span>
            </a>
        </div>`;
    }

    let icon = 'fa-file-alt';
    if (ext === 'pdf') icon = 'fa-file-pdf';
    else if (['doc','docx'].includes(ext)) icon = 'fa-file-word';
    else if (['xls','xlsx','csv'].includes(ext)) icon = 'fa-file-excel';
    else if (['ppt','pptx'].includes(ext)) icon = 'fa-file-powerpoint';
    else if (['zip','rar'].includes(ext)) icon = 'fa-file-archive';

    return `<div class="attachment-preview-container">
        <a href="${fileUrl}" target="_blank" rel="noopener" class="attachment-file" download>
            <i class="fas ${icon}"></i>
            <span class="attachment-file-name">${fileName.replace(/</g, '&lt;')}</span>
            <i class="fas fa-download attachment-download-icon" title="Download"></i>
        </a>
    </div>`;
}

window.submitSupportChatAJAX = function(e) {
    if (e) e.preventDefault();

    var input = document.getElementById('chatMessageInput');
    var btn = document.getElementById('btnSendChatMessage');
    var fileInput = document.getElementById('chatFileInput');

    var message = input.value.trim();
    var hasFile = fileInput && fileInput.files.length > 0;

    if (!message && !hasFile) return;

    if (hasFile) {
        var fileErr = supportChatValidateFile(fileInput.files[0]);
        if (fileErr) {
            supportChatNotify(fileErr, 'error');
            return;
        }
    }

    btn.disabled = true;
    var originalBtnHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    var formData = new FormData(document.getElementById('supportChatForm'));

    fetch(ajaxUrl('modules/support_requests/api/send_message'), {
        method: 'POST',
        body: formData
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res.success) {
            input.value = '';
            input.style.height = 'auto';
            input.focus();
            supportChatRemoveAttachment();
            loadChatMessages(true);
            if (hasFile) supportChatNotify('Message sent with attachment', 'success');
        } else {
            supportChatNotify(res.message || 'Could not send message', 'error');
        }
    })
    .catch(function() {
        supportChatNotify('Network error. Please try again.', 'error');
    })
    .finally(function() {
        btn.disabled = false;
        btn.innerHTML = originalBtnHtml;
    });
};






// Global scope initialization for modal handlers
$(document).ready(function() {
    $('#resolveRequestForm').on('submit', function(e) {
        e.preventDefault();
        $('#btnSubmitClosure').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');
        $.ajax({
            url: ajaxUrl('modules/support_requests/api/update_status'),
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    closeResolveModal();
                    location.reload();
                } else {
                    alert('Error: ' + res.message);
                    $('#btnSubmitClosure').prop('disabled', false).text('Confirm & Close');
                }
            },
            error: function(xhr, status, err) {
                console.error('Resolution Error:', xhr.responseText);
                alert('Connection failure. Check if server is running.');
                $('#btnSubmitClosure').prop('disabled', false).text('Confirm & Close');
            }
        });
    });

    $('#assignRequestForm').on('submit', function(e) {
        e.preventDefault();
        $('#btnSubmitAssign').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Assigning...');
        $.ajax({
            url: ajaxUrl('modules/support_requests/api/assign_request'),
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    closeAssignModal();
                    location.reload();
                } else {
                    alert('Assignment Failed: ' + res.message);
                    $('#btnSubmitAssign').prop('disabled', false).text('Confirm & Assign');
                }
            },
            error: function(xhr) {
                console.error('Assign API Error:', xhr.responseText);
                alert('Failed to communicate with assignment server.');
                $('#btnSubmitAssign').prop('disabled', false).text('Confirm & Assign');
            }
        });
    });
});

function viewMessageInfo() {
    if (!contextMsg) return;
    let html = `
        <div style="margin-bottom:15px;">
            <div class="detail-label">Sender</div>
            <div class="detail-value">${contextMsg.sender_name || 'Unknown'}</div>
        </div>
        <div style="margin-bottom:15px;">
            <div class="detail-label">Sent At</div>
            <div class="detail-value">${formatChatDateFull(contextMsg.created_at)}</div>
        </div>
    `;
    
    if (contextMsg.is_edited) {
        html += `
            <div style="margin-bottom:15px; color:#e67e22;">
                <div class="detail-label">Last Edited</div>
                <div class="detail-value">${formatChatDateFull(contextMsg.updated_at)}</div>
            </div>
        `;
    }

    $('#infoMsgContent').html(html);
    $('#infoMsgModal').addClass('active');
}

function formatChatDateFull(dateStr) {
    let d = new Date(dateStr);
    return d.toLocaleString('en-US', { day:'numeric', month:'short', year:'numeric', hour:'numeric', minute:'2-digit', hour12:true });
}

function closeInfoModal() {
    $('#infoMsgModal').removeClass('active');
}

function startEditMessage() {
    if (!contextMsg) return;
    $('#editMsgTextarea').val(contextMsg.message);
    $('#editMsgModal').addClass('active');
}

function closeEditModal() {
    $('#editMsgModal').removeClass('active');
}

function submitEditMessage() {
    let newMsg = $('#editMsgTextarea').val().trim();
    if (!newMsg || newMsg === contextMsg.message) {
        closeEditModal();
        return;
    }

    $.ajax({
        url: ajaxUrl('modules/support_requests/api/edit_message'),
        type: 'POST',
        data: { message_id: contextMsg.id, message: newMsg },
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                closeEditModal();
                loadChatMessages(true);
            } else {
                alert('Edit Failed: ' + res.message);
            }
        },
        error: function() { alert('Could not update message.'); }
    });
}

function confirmDeleteMessage() {
    if (confirm('Delete this message? This action cannot be undone.')) {
        $.ajax({
            url: ajaxUrl('modules/support_requests/api/delete_message'),
            type: 'POST',
            data: { message_id: contextMsg.id },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    loadChatMessages(true);
                } else {
                    alert('Delete Failed: ' + res.message);
                }
            },
            error: function() { alert('Could not delete message.'); }
        });
    }
}

function viewMessageInfoById(id) {
    let msg = globalMessagesCache.find(m => m.id == id);
    if (!msg) return;
    contextMsg = msg;
    viewMessageInfo();
}

function startEditMessageById(id) {
    let msg = globalMessagesCache.find(m => m.id == id);
    if (!msg) return;
    contextMsg = msg;
    startEditMessage();
}

function confirmDeleteMessageById(id) {
    let msg = globalMessagesCache.find(m => m.id == id);
    if (!msg) return;
    contextMsg = msg;
    confirmDeleteMessage();
}

function loadChatMessages(forceScroll = false) {
    fetch(ajaxUrl('modules/support_requests/api/get_request_messages?request_id=' + REQUEST_ID_VAL))
    .then(response => response.json())
    .then(res => {
        if (res.success) {
            let msgs = res.messages || [];
            globalMessagesCache = msgs;
            let current_user_id = res.current_user_id;
            let current_user_type = res.current_user_type;
            
            if (msgs.length !== lastMsgCount || forceScroll) {
                lastMsgCount = msgs.length;
                let html = '';
                
                if (msgs.length === 0) {
                    html = '<div style="text-align:center; color:#999; margin-top:50px;">No messages yet.<br>Start the discussion!</div>';
                } else {
                    msgs.forEach(function(m) {
                        if (m.message && (m.message.startsWith('⚠️ System Notification:') || m.message.includes('System Alert:'))) {
                            html += `
                            <div class="system-alert">
                                <i class="fas fa-triangle-exclamation"></i>
                                <div>${m.message.replace(/\n/g, '<br>')}</div>
                            </div>`;
                        } else {
                            let isSent = (m.sender_type === current_user_type && m.sender_id == current_user_id);
                            let cls = isSent ? 'sent' : 'received';
                            let tagCls = m.sender_role_label === 'Admin' ? 'tag-admin' : (m.sender_role_label === 'Manager' ? 'tag-manager' : 'tag-employee');
                            
                            let avatarSrc = '';
                            if (m.sender_profile_pic) {
                                avatarSrc = m.sender_profile_pic.startsWith('http') ? m.sender_profile_pic : ajaxUrl(m.sender_profile_pic);
                            } else {
                                let avatarName = encodeURIComponent(m.sender_name || 'User');
                                avatarSrc = `https://ui-avatars.com/api/?name=${avatarName}&background=1e8731&color=fff`;
                            }

                            let attachmentHtml = m.attachment_path ? renderSupportAttachment(m.attachment_path) : '';

                             let editedMarkup = m.is_edited ? '<span class="edited-badge">(edited)</span>' : '';
                             const text = m.message || "";
                             // Improved Emoji Detection: Supports simple & complex emojis (ZWS, Skintones, etc)
                             const emojiRegex = /(\u00a9|\u00ae|[\u2000-\u3300]|\ud83c[\ud000-\udfff]|\ud83d[\ud000-\udfff]|\ud83e[\ud000-\udfff]|[\s\uFE0F])+/g;
                             const cleanText = text.trim();
                             const matchedEmoji = cleanText.match(emojiRegex);
                             const isEmojiOnly = matchedEmoji && matchedEmoji.join('').length === cleanText.length;
                             
                             // Count actual visual characters (handling surrogate pairs)
                             const charCount = [...cleanText].length;
                             const isBigEmoji = isEmojiOnly && charCount <= 3;
                             const bigEmojiClass = isBigEmoji ? 'msg-big-emoji' : '';

                            html += `
                            <div class="message-wrapper ${cls} ${bigEmojiClass}" data-id="${m.id}">
                                <div class="message-avatar">
                                    <img src="${avatarSrc}" title="${m.sender_name}">
                                </div>
                                <div class="message-bubble-container">
                                    <div class="message-sender">
                                        <span>${m.sender_name}</span>
                                        <span class="sender-tag ${tagCls}">${m.sender_role_label}</span>
                                    </div>
                                    <div class="message-bubble">
                                        <div class="msg-premium-actions">
                                            <button onclick="viewMessageInfoById(${m.id})" title="Message info"><i class="fas fa-info-circle"></i></button>
                                            ${isSent ? `
                                                <button onclick="startEditMessageById(${m.id})" title="Edit"><i class="fas fa-edit"></i></button>
                                                <button onclick="confirmDeleteMessageById(${m.id})" class="text-danger" title="Delete"><i class="fas fa-trash-alt"></i></button>
                                            ` : ''}
                                        </div>
                                        
                                        ${text.trim() ? `<div class="msg-text-content">${text.replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/\n/g, "<br>")}</div>` : ''}
                                        ${attachmentHtml}
                                        ${!isBigEmoji ? `
                                            <div class="msg-status-meta">
                                                <span class="msg-time-status">${formatChatTime(m.created_at)}</span>
                                                ${isSent ? '<i class="fas fa-check msg-check-icon"></i>' : ''}
                                            </div>
                                        ` : ''}
                                    </div>
                                    ${isBigEmoji ? `
                                        <div class="message-time">
                                            ${formatChatTime(m.created_at)} ${isSent ? '<i class="fas fa-check"></i>' : ''} ${editedMarkup}
                                        </div>
                                    ` : `
                                        <div class="message-time" style="display:none;">${formatChatTime(m.created_at)} ${editedMarkup}</div>
                                    `}
                                </div>
                            </div>`;
                        }
                    });
                }
                
                let chatList = document.getElementById('chatMessagesList');
                if (chatList) {
                    let isAtBottom = chatList.scrollHeight - chatList.scrollTop <= chatList.offsetHeight + 80;
                    chatList.innerHTML = html;
                    if (forceScroll || isAtBottom) {
                        chatList.scrollTop = chatList.scrollHeight;
                    }
                }
            }
        }
    });
}

function requestToCloseTicket() {
    if(confirm('Are you sure you want to request Admin to end this ticket?')) {
        $.ajax({
            url: ajaxUrl('modules/support_requests/api/request_close'),
            type: 'POST',
            data: { request_id: REQUEST_ID_VAL },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    alert('Close request sent to Admins successfully.');
                    location.reload();
                } else {
                    alert('Error: ' + res.message);
                }
            },
            error: function() { alert('Connection error while requesting close.'); }
        });
    }
}

function openAssignModal() { 
    console.log('Function openAssignModal executed');
    $('#assignModalOverlay').addClass('active').fadeIn(200); 
}
function closeAssignModal() { $('#assignModalOverlay').removeClass('active'); $('#assignRequestForm')[0].reset(); }

function openResolveModal(status) {
    document.getElementById('resolveTargetStatus').value = status;
    $('#resolveModalTitle').text(status === 'Resolved' ? 'Resolve Support Request' : 'Approve Support Request');
    $('#resolveModalOverlay').addClass('active');
}
function closeResolveModal() { $('#resolveModalOverlay').removeClass('active'); $('#resolveRequestForm')[0].reset(); }

function formatChatTime(dateStr) {
    let d = new Date(dateStr);
    let hours = d.getHours();
    let ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12 || 12;
    let mins = d.getMinutes().toString().padStart(2, '0');
    return hours + ':' + mins + ' ' + ampm;
}

function updatePresence() {
    $.ajax({
        url: ajaxUrl('modules/support_requests/api/update_presence'),
        type: 'POST',
        data: { request_id: REQUEST_ID_VAL },
        dataType: 'json',
        success: function(res) {
            if (res.success && res.viewers) {
                renderViewers(res.viewers);
            }
        }
    });
}

function renderViewers(viewers) {
    const avatarsList = $('#viewerAvatarsList');
    const panel = $('#chatViewersPanel');
    const label = $('#viewerCountLabel');
    
    if (viewers.length === 0) {
        panel.fadeOut();
        return;
    }

    let html = '';
    viewers.forEach(v => {
        let src = v.profile_pic ? (v.profile_pic.startsWith('http') ? v.profile_pic : ajaxUrl(v.profile_pic)) : `https://ui-avatars.com/api/?name=${encodeURIComponent(v.name)}&background=1e8731&color=fff`;
        html += `<img src="${src}" class="viewer-avatar" title="${v.name} is viewing this chat">`;
    });
    
    avatarsList.html(html);
    label.text(viewers.length + (viewers.length === 1 ? ' other viewing' : ' others viewing'));
    panel.fadeIn();
}
</script>

<?php include_once '../../../includes/footer.php'; ?>
