<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireLoggedIn();

include_once '../../../includes/header.php';
?>

<link rel="stylesheet" href="<?= url('modules/chat/assets/css/chat.css') ?>?v=<?= ASSET_VERSION ?>">
<!-- Emoji Picker -->
<script src="https://cdn.jsdelivr.net/npm/picmo@5.8.5/dist/umd/index.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@picmo/renderer-fontawesome@5.8.5/dist/umd/index.js"></script>


<script>
    window.IS_ADMIN = <?= isAdminLoggedIn() ? 'true' : 'false' ?>;
    window.IS_ADMIN_ID = <?= isAdminLoggedIn() ? $_SESSION['admin_id'] : 'null' ?>;
</script>

<div class="chat-container">
    <!-- Sidebar: Chat List -->
    <div class="chat-sidebar">
        <div class="sidebar-header">

            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="chatSearch" placeholder="Search people...">
            </div>
        </div>

        <div class="chat-tabs">
            <button class="chat-tab active" onclick="switchTab('chats')">
                <i class="fas fa-user"></i> Chats
            </button>
            <button class="chat-tab" onclick="switchTab('groups')">
                <i class="fas fa-users"></i> Groups
            </button>
        </div>

        <!-- Tab: Chats -->
        <div id="tab-chats" class="tab-content active">
            <div class="chat-list" id="chatList">
                <!-- Loaded via JS -->
                <div style="text-align:center; padding:50px; color:#ccc;">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p style="margin-top:10px;">Loading chats...</p>
                </div>
            </div>
        </div>

        <!-- Tab: Groups -->
        <div id="tab-groups" class="tab-content">
            <div class="sidebar-header" style="border-bottom: none; padding-bottom: 0;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="margin:0; font-size:0.9rem; color:#666;">My Groups</h3>
                    <?php if(isAdminLoggedIn()): ?>
                    <button class="btn btn-primary" style="padding:4px 8px; font-size:0.7rem;" onclick="openCreateGroupModal()">
                        <i class="fas fa-plus"></i> New
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <div class="chat-list" id="groupList">
                <!-- Groups loaded via JS -->
            </div>
        </div>


    </div>

    <!-- Main: Chat Window -->
    <div class="chat-main">
        <!-- Empty State -->
        <div id="chatEmptyState" class="chat-empty">
            <i class="far fa-comments"></i>
            <h3>Your Messages</h3>
            <p>Select a person from the left to start chatting.</p>
        </div>

        <!-- Chat Window -->
        <div id="chatWindow" style="display:none; height:100%; flex-direction:column;">
            <div class="chat-header">
                <div class="current-chat-user">
                    <button class="btn-icon btn-chat-back" onclick="toggleMobileChat(false)">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <div class="user-avatar">
                        <img src="https://ui-avatars.com/api/?name=Chat&background=random" alt="" id="chatUserAvatar">
                    </div>
                    <div class="chat-header-text">
                        <h3 id="chatUserName">Select User</h3>
                        <p id="chatUserStatus"></p>
                    </div>
                </div>
                <div class="chat-actions" style="display:flex; gap:10px; align-items:center;">
                    <?php if(isAdminLoggedIn()): ?>
                    <button id="manageMembersBtn" class="btn-icon" style="display:none;" title="Manage Members">
                        <i class="fas fa-users-cog"></i>
                    </button>
                    <button id="addMemberBtn" class="btn-icon" style="display:none;" title="Add Member">
                        <i class="fas fa-user-plus"></i>
                    </button>
                    <?php endif; ?>
                    <button class="btn-icon" onclick="location.reload()" title="Refresh">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
            </div>

            <div class="messages-area" id="messagesArea">
                <!-- Messages loaded via JS -->
            </div>

            <div class="chat-input-area">
                <input type="file" id="attachmentInput" style="display:none;" onchange="handleFileSelect(this)">
                <div class="input-wrapper" style="flex:1; position:relative; display:flex; align-items:center; gap:8px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 16px; padding: 5px 15px;">
                    <button class="btn-icon" onclick="document.getElementById('attachmentInput').click()" title="Attach File" style="color: #64748b;">
                        <i class="fas fa-paperclip"></i>
                    </button>
                    <button class="btn-icon" id="emojiBtn" title="Emojis" style="color: #64748b;">
                        <i class="far fa-smile"></i>
                    </button>
                    <div id="editModeIndicator" style="display:none; position:absolute; top:-30px; left:0; right:0; background:#fff3e0; padding:4px 12px; border-radius:8px 8px 0 0; font-size:0.75rem; border:1px solid #ffe0b2; border-bottom:none; color:#e65100; justify-content:space-between; align-items:center;">
                        <span><i class="fas fa-edit"></i> Editing message...</span>
                        <button onclick="cancelEdit()" style="background:none; border:none; cursor:pointer; color:#e65100;"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="replyPreview" class="reply-preview-container" style="display:none;">
                        <div class="reply-preview-content">
                            <span id="replyPreviewName" class="reply-preview-name"></span>
                            <span id="replyPreviewText" class="reply-preview-text"></span>
                        </div>
                        <button onclick="cancelReply()" style="background:none; border:none; cursor:pointer; color:#999; font-size:1.1rem;">&times;</button>
                    </div>
                    <div id="attachmentPreview" style="display:none; position:absolute; top:-40px; left:0; right:0; background:#f0f7f2; padding:5px 12px; border-radius:8px 8px 0 0; font-size:0.75rem; border:1px solid #c8e6c9; border-bottom:none; color:#2e7d32; justify-content:space-between; align-items:center;">
                        <span id="fileNameDisplay"></span>
                        <button onclick="clearAttachment()" style="background:none; border:none; cursor:pointer; color:#2e7d32;"><i class="fas fa-times"></i></button>
                    </div>
                    <textarea id="messageInput" placeholder="Type a message..." rows="1" style="flex: 1; border: none; background: transparent; outline: none; font-size: 0.95rem; color: #333; resize: none; font-family: inherit; padding: 8px 8px; max-height: 120px; overflow-y: auto; margin: 0; line-height: 1.4; display: block;"></textarea>
                </div>
                <button class="send-btn" onclick="sendMessage()" id="sendBtn">
                    <i class="fas fa-paper-plane"></i>
                </button>
                <div id="emojiPickerContainer" style="display:none; position:absolute; bottom:80px; left:25px; z-index:10000; box-shadow: 0 10px 40px rgba(0,0,0,0.15); border-radius: 12px; overflow:hidden;"></div>
            </div>
        </div>
    </div>
</div>

<?php if(isAdminLoggedIn()): ?>
<!-- Create Group Modal -->
<div class="modal-overlay" id="createGroupModal">
    <div class="modal" style="max-width: 500px;">
        <div class="modal-header">
            <h3>Create New Group</h3>
            <button class="modal-close" onclick="chatModuleCloseModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="createGroupForm" onsubmit="createGroup(event)">
                <div class="form-group">
                    <label class="form-label">Group Name</label>
                    <input type="text" name="group_name" class="form-input" required placeholder="Enter group name">
                </div>
                <div class="form-group">
                    <label class="form-label">Select Members</label>
                    <div class="member-selector" id="memberSelector" style="max-height: 200px; overflow-y: auto; border: 1px solid #eee; padding: 10px; border-radius: 8px;">
                        <!-- Loaded via JS -->
                    </div>
                </div>
                <div class="modal-footer" style="margin-top: 20px; text-align: right; border-top: 1px solid #eee; padding-top: 15px;">
                    <button type="button" class="btn btn-outline" onclick="chatModuleCloseModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Group</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Member Modal -->
<div class="modal-overlay" id="addMemberModal">
    <div class="modal" style="max-width: 500px;">
        <div class="modal-header">
            <h3>Add Members to <span id="addMemberGroupName"></span></h3>
            <button class="modal-close" onclick="chatModuleCloseModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="addMemberForm" onsubmit="addMembers(event)">
                <input type="hidden" name="group_id" id="addMemberGroupId">
                <div class="form-group">
                    <label class="form-label">Select New Members</label>
                    <div class="member-selector" id="addMemberSelector" style="max-height: 200px; overflow-y: auto; border: 1px solid #eee; padding: 10px; border-radius: 8px;">
                        <!-- Loaded via JS -->
                    </div>
                </div>
                <div class="modal-footer" style="margin-top: 20px; text-align: right; border-top: 1px solid #eee; padding-top: 15px;">
                    <button type="button" class="btn btn-outline" onclick="chatModuleCloseModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Members</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Manage Members Modal -->
<div class="modal-overlay" id="manageMembersModal">
    <div class="modal" style="max-width: 500px;">
        <div class="modal-header">
            <h3>Members of <span id="manageMembersGroupName"></span></h3>
            <button class="modal-close" onclick="chatModuleCloseModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="manageMembersList" style="max-height: 300px; overflow-y: auto;">
                <!-- Loaded via JS -->
            </div>
            <div style="margin-top: 15px; text-align: right; border-top: 1px solid #eee; padding-top: 15px;">
                <button class="btn btn-outline" onclick="chatModuleCloseModal()">Close</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="<?= url('modules/chat/assets/js/chat.js') ?>?v=<?= ASSET_VERSION ?>"></script>

<?php include_once '../../../includes/footer.php'; ?>
