let currentReceiverId = null;
let currentGroupId = null;
let currentChatType = 'user'; // 'user' or 'group'
let lastUpdateTime = '2000-01-01 00:00:00';
let pollingInterval = null;
let editMode = false;
let editMessageId = null;
let selectedFile = null;
let replyToId = null;

function setReply(msgId, name, text) {
    replyToId = msgId;
    $('#replyPreviewName').text(name);
    $('#replyPreviewText').text(text);
    $('#replyPreview').css('display', 'flex');
    $('#messageInput').focus();
    // Hide edit mode if active
    if (editMode) cancelEdit();
}

function cancelReply() {
    replyToId = null;
    $('#replyPreview').hide();
}

// --- Global Utility Functions ---
window.chatModuleOpenModal = function(modalId) {
    console.log('=== NUCLEAR OPEN MODAL START ===', modalId);
    
    // 1. Remove any existing portal overlay to start fresh
    $('#chat-module-portal-overlay').remove();
    
    // 2. Create the portal overlay with pure inline styles (Nuclear Style)
    const overlay = document.createElement('div');
    overlay.id = 'chat-module-portal-overlay';
    overlay.style.cssText = `
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        background: rgba(0, 0, 0, 0.7) !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        z-index: 2147483647 !important;
        opacity: 1 !important;
        visibility: visible !important;
    `;
    
    // 3. Find or Create the modal content
    let modalElement = document.getElementById(modalId);
    
    // If it's missing but we have it in our stash, use that!
    if (!modalElement) {
        const stashed = document.querySelector(`#chat-modal-stash #${modalId}`);
        if (stashed) modalElement = stashed;
    }

    if (!modalElement || modalElement.innerHTML.trim() === '') {
        console.warn('Modal element missing or empty, using backup template');
        const tempDiv = document.createElement('div');
        if (modalId === 'manageMembersModal') {
            tempDiv.innerHTML = `
                <div class="modal" id="manageMembersModal" style="background:white; padding:20px; border-radius:12px; width:100%; max-width:500px; color:black; position:relative; z-index:2147483647;">
                    <div class="modal-header" style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #eee; padding-bottom:15px; margin-bottom:15px;">
                        <h3 style="margin:0;">Members of <span id="manageMembersGroupName"></span></h3>
                        <button onclick="chatModuleCloseModal()" style="background:none; border:none; font-size:24px; cursor:pointer;">&times;</button>
                    </div>
                    <div id="manageMembersList" style="max-height:300px; overflow-y:auto;">
                        <p style="text-align:center;"><i class="fas fa-spinner fa-spin"></i> Loading...</p>
                    </div>
                    <div style="text-align:right; margin-top:20px; border-top:1px solid #eee; padding-top:15px;">
                        <button onclick="chatModuleCloseModal()" style="padding:8px 16px; cursor:pointer; border:1px solid #28a745; background:white; color:#28a745; border-radius:4px;">Close</button>
                    </div>
                </div>`;
        } else if (modalId === 'addMemberModal') {
            tempDiv.innerHTML = `
                <div class="modal" id="addMemberModal" style="background:white; padding:20px; border-radius:12px; width:100%; max-width:500px; color:black; position:relative; z-index:2147483647;">
                    <div class="modal-header" style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #eee; padding-bottom:15px; margin-bottom:15px;">
                        <h3 style="margin:0;">Add Members to <span id="addMemberGroupName"></span></h3>
                        <button onclick="chatModuleCloseModal()" style="background:none; border:none; font-size:24px; cursor:pointer;">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="addMemberForm" onsubmit="addMembers(event)">
                            <input type="hidden" name="group_id" id="addMemberGroupId">
                            <div class="form-group" style="margin-bottom:15px;">
                                <label class="form-label" style="display:block; margin-bottom:8px; font-weight:600;">Select New Members</label>
                                <div class="member-selector" id="addMemberSelector" style="max-height: 200px; overflow-y: auto; border: 1px solid #eee; padding: 10px; border-radius: 8px;">
                                    <p style="text-align:center; padding:20px;"><i class="fas fa-spinner fa-spin"></i> Loading...</p>
                                </div>
                            </div>
                            <div class="modal-footer" style="margin-top: 20px; text-align: right; border-top: 1px solid #eee; padding-top: 15px;">
                                <button type="button" class="btn btn-outline" onclick="chatModuleCloseModal()" style="padding:8px 16px; margin-right:10px; cursor:pointer; border:1px solid #28a745; background:white; color:#28a745; border-radius:4px;">Cancel</button>
                                <button type="submit" class="btn btn-primary" style="padding:8px 16px; cursor:pointer; background:#28a745; color:white; border:none; border-radius:4px;">Add Members</button>
                            </div>
                        </form>
                    </div>
                </div>`;
        }
        modalElement = tempDiv.firstElementChild;
    } else {
        // If it's the overlay itself, get the inner modal
        if (modalElement.classList.contains('modal-overlay')) {
            const inner = modalElement.querySelector('.modal');
            if (inner) modalElement = inner;
        }
    }
    
    // 4. Assemble and Append
    overlay.appendChild(modalElement); 
    document.body.appendChild(overlay);
    
    console.log('=== NUCLEAR OPEN MODAL SUCCESS ===');
    return $(modalElement); // Return jQuery object for immediate use
};

window.chatModuleCloseModal = function() {
    console.log('=== CLOSING MODAL ===');
    const overlay = document.getElementById('chat-module-portal-overlay');
    if (overlay && overlay.firstElementChild) {
        // STASH THE CONTENT BACK
        let stash = document.getElementById('chat-modal-stash');
        if (!stash) {
            stash = document.createElement('div');
            stash.id = 'chat-modal-stash';
            stash.style.display = 'none';
            document.body.appendChild(stash);
        }
        stash.appendChild(overlay.firstElementChild);
    }
    $('#chat-module-portal-overlay').remove();
    $('.modal-overlay').css('display', 'none');
};

// Tab Switching Logic
function switchTab(tab) {
    // Update tab buttons
    $('.chat-tab').removeClass('active');
    $(`.chat-tab[onclick*="${tab}"]`).addClass('active');

    // Update tab content
    $('.tab-content').removeClass('active');
    $(`#tab-${tab}`).addClass('active');

    // Clear interval when switching tabs to avoid confusion
    if (pollingInterval) {
        clearInterval(pollingInterval);
        pollingInterval = null;
    }
}

function toggleMobileChat(show) {
    if (show) {
        $('.chat-container').addClass('show-chat-main');
    } else {
        $('.chat-container').removeClass('show-chat-main');
    }
}

// Handle layout transitions on resize
$(window).on('resize', function() {
    if ($(window).width() > 768) {
        $('.chat-container').removeClass('show-chat-main');
    }
});

$(document).ready(function() {
    loadChatList();
    loadGroupList();
    
    // Check for user_id in URL to auto-open chat
    const urlParams = new URLSearchParams(window.location.search);
    const userId = urlParams.get('user_id');
    if (userId) {
        // We need to wait for chat list to load to get the name, or just select it
        setTimeout(() => {
            // Find the name from the loaded list if possible, or use a default
            const chatItem = $(`.chat-item[onclick*="selectChat(${userId})"]`);
            if (chatItem.length) {
                chatItem.click();
            }
        }, 1000);
    }
    
    // Search functionality
    $('#chatSearch').on('keyup', function() {
        let value = $(this).val().toLowerCase();
        $('.chat-item').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });

    // Emoji Picker Initialization
    if (window.picmo) {
        const { createPicker } = window.picmo;
        const container = document.getElementById('emojiPickerContainer');
        
        if (container) {
            const picker = createPicker({
                rootElement: container,
                showPreview: false,
                emojiSize: '1.4rem',
                emojisPerRow: 8,
                height: '320px',
                width: '300px'
            });

            picker.addEventListener('emoji:select', (event) => {
                const input = document.getElementById('messageInput');
                const start = input.selectionStart;
                const end = input.selectionEnd;
                const text = input.value;
                input.value = text.substring(0, start) + event.emoji + text.substring(end);
                input.selectionStart = input.selectionEnd = start + event.emoji.length;
                $('#emojiPickerContainer').hide();
                input.focus();
            });

            $('#emojiBtn').on('click', function(e) {
                e.stopPropagation();
                $('#emojiPickerContainer').toggle();
            });

            // Close picker when clicking outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('#emojiPickerContainer').length && !$(e.target).closest('#emojiBtn').length) {
                    $('#emojiPickerContainer').hide();
                }
            });
        }
    }

    // Send message on Enter (without Shift) and auto-grow input height
    $('#messageInput').on('keydown', function(e) {
        if (e.which === 13 && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    }).on('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });

    // Global refresh
    setInterval(function() {
        loadChatList();
        loadGroupList();
    }, 10000);

    // Explicit Click Handlers for Group Actions
    $(document).on('click', '#manageMembersBtn', function(e) {
        console.log('Manage Members Clicked, Group ID:', currentGroupId);
        openManageMembersModal();
    });

    $(document).on('click', '#addMemberBtn', function(e) {
        console.log('Add Member Clicked, Group ID:', currentGroupId);
        openAddMemberModal();
    });
});

function loadChatList() {
    $.ajax({
        url: ajaxUrl('modules/chat/api/get_chat_list'),
        type: 'GET',
        success: function(response) {
            if (response.success) {
                renderChatList(response.conversations || [], response.all_employees || []);
            } else {
                $('#chatList').html('<p style="text-align:center; padding:20px; color:red;">Failed to load chats: ' + (response.message || 'Unknown error') + '</p>');
            }
        },
        error: function(xhr) {
            console.error('Chat List Error:', xhr.responseText);
            $('#chatList').html('<p style="text-align:center; padding:20px; color:red;">Connection error. Please refresh.</p>');
        }
    });
}

function loadGroupList() {
    $.ajax({
        url: ajaxUrl('modules/chat/api/group/get_groups'),
        type: 'GET',
        success: function(response) {
            if (response.success) {
                renderGroupList(response.groups || []);
            } else {
                $('#groupList').html('<p style="padding:20px; color:red; text-align:center;">' + (response.message || 'Error') + '</p>');
            }
        },
        error: function() {
            $('#groupList').html('<p style="padding:20px; color:red; text-align:center;">Connection error</p>');
        }
    });
}

function renderChatList(conversations, allEmployees) {
    try {
        const list = $('#chatList');
        let html = '';
        const escapeJS = (str) => str.replace(/'/g, "\\'");

        if (conversations && conversations.length > 0) {
            html += '<p class="list-label">Recent Chats</p>';
            conversations.forEach(conv => {
                const activeClass = (currentChatType === 'user' && currentReceiverId == conv.other_user_id) ? 'active' : '';
                const fullName = `${conv.first_name} ${conv.last_name}`;
                const avatarName = fullName.replace('(admin)', '').trim();
                const avatar = conv.profile_pic ? url(conv.profile_pic) : `https://ui-avatars.com/api/?name=${encodeURIComponent(avatarName)}&background=random`;
                const status = conv.current_status || 'Offline';
                const statusClass = status.replace(' ', '-').toLowerCase();
                const statusColor = status === 'Active' ? '#2ecc71' : (status === 'Busy' ? '#e74c3c' : (status === 'In Meeting' ? '#9b59b6' : (status === 'Away' ? '#f1c40f' : '#95a5a6')));

                html += `
                    <div class="chat-item ${activeClass}" onclick="selectChat(${conv.other_user_id}, '${escapeJS(fullName)}')">
                        <div class="user-avatar">
                            <img src="${avatar}">
                            <div class="status-dot dot-${statusClass}" title="${status}"></div>
                        </div>
                        <div class="chat-info">
                            <div class="chat-info-top">
                                <h4>${fullName} <small class="status-text ${statusClass}">(${status})</small></h4>
                                <span class="chat-time">${formatTime(conv.updated_at)}</span>
                            </div>
                            <div class="chat-info-bottom">
                                <p class="last-msg">${conv.last_message}</p>
                                ${conv.unread_count > 0 ? `<span class="unread-badge">${conv.unread_count}</span>` : ''}
                            </div>
                        </div>
                    </div>
                `;
            });
        }

        html += '<p class="list-label">All Employees</p>';
        const activeUserIds = (conversations || []).map(c => parseInt(c.other_user_id));
        if (allEmployees && allEmployees.length > 0) {
            allEmployees.forEach(emp => {
                if (activeUserIds.includes(parseInt(emp.id))) return;
                const fullName = `${emp.first_name} ${emp.last_name}`;
                const avatarName = fullName.replace('(admin)', '').trim();
                const avatar = emp.profile_pic ? url(emp.profile_pic) : `https://ui-avatars.com/api/?name=${encodeURIComponent(avatarName)}&background=random`;
                const status = emp.current_status || 'Offline';
                const statusColor = status === 'Active' ? '#2ecc71' : (status === 'Busy' ? '#e74c3c' : (status === 'In Meeting' ? '#9b59b6' : (status === 'Away' ? '#f1c40f' : '#95a5a6')));
                
                html += `
                    <div class="chat-item" onclick="selectChat(${emp.id}, '${escapeJS(fullName)}')">
                        <div class="user-avatar" style="position:relative;">
                            <img src="${avatar}">
                            <div class="status-dot" style="position:absolute; bottom:0; right:0; width:10px; height:10px; border-radius:50%; background:${statusColor}; border:2px solid #fff;"></div>
                        </div>
                        <div class="chat-info">
                            <h4>${fullName} <small style="font-weight:normal; font-size:0.7rem; color:${statusColor};">(${status})</small></h4>
                            <p class="last-msg">Click to start chatting</p>
                        </div>
                    </div>
                `;
            });
        }
        list.html(html);
    } catch (e) {
        console.error('Render Error:', e);
        $('#chatList').html('<p style="padding:20px; color:red; text-align:center;">Error rendering chat list</p>');
    }
}

function renderGroupList(groups) {
    const list = $('#groupList');
    let html = '';
    const escapeJS = (str) => str.replace(/'/g, "\\'");

    if (groups.length === 0) {
        let emptyMsg = IS_ADMIN ? 'No groups yet.<br>Click <b>+ New</b> to create one.' : 'No groups yet.<br>Contact Admin to join a group.';
        html = '<div style="padding:20px; color:#999; text-align:center; font-size:0.85rem; border:1px dashed #ddd; margin:15px; border-radius:10px; background:#fafafa;">' +
               '<i class="fas fa-users" style="display:block; font-size:1.5rem; margin-bottom:10px; opacity:0.3;"></i>' +
               emptyMsg +
               '</div>';
    } else {
        groups.forEach(g => {
            const activeClass = (currentChatType === 'group' && currentGroupId == g.id) ? 'active' : '';
            html += `
                <div class="chat-item ${activeClass}" onclick="selectGroup(${g.id}, '${escapeJS(g.group_name)}')">
                    <div class="user-avatar" style="background:#e8f5e9; display:flex; align-items:center; justify-content:center;">
                        <i class="fas fa-users" style="color:var(--chat-primary)"></i>
                    </div>
                    <div class="chat-info">
                        <div class="chat-info-top"><h4>${g.group_name}</h4></div>
                        <p class="last-msg">Group Chat</p>
                    </div>
                </div>
            `;
        });
    }
    list.html(html);
}

function selectChat(userId, name) {
    currentChatType = 'user';
    currentReceiverId = userId;
    currentGroupId = null;
    lastUpdateTime = '2000-01-01 00:00:00';
    setupChatWindow(name);
    $('#chatUserStatus').text(''); // Clear group members list if any
    loadMessages();
    markAsRead(userId);

    // Activity Pop-up Feature
    $.get(url('modules/chat/api/get_user_status.php'), { user_id: userId }, function(res) {
        if (res.success && res.status === 'Active') {
            const activityInfo = res.activity ? ` (Currently: ${res.activity})` : '';
            showToast(`${name} is Active${activityInfo}`, 'success');
        }
    });
    
    if ($(window).width() <= 768) {
        toggleMobileChat(true);
    }
}

function selectGroup(groupId, name) {
    currentChatType = 'group';
    currentGroupId = groupId;
    currentReceiverId = null;
    lastUpdateTime = '2000-01-01 00:00:00';
    setupChatWindow(name);

    // Fetch and show members in subtitle
    $.ajax({
        url: ajaxUrl('modules/chat/api/group/get_group_members'),
        type: 'GET',
        data: { group_id: groupId },
        success: function(response) {
            if (response.success) {
                let memberNames = response.members.map(m => m.first_name);
                let memberNamesHTML = '';
                
                if (memberNames.length > 3) {
                    memberNamesHTML = memberNames.slice(0, 3).join(', ') + ` + ${memberNames.length - 3} more`;
                } else {
                    memberNamesHTML = memberNames.join(', ');
                }
                
                $('#chatUserStatus').html(memberNamesHTML).attr('title', response.members.map(m => m.first_name + ' ' + m.last_name).join(', '));
            }
        }
    });

    loadMessages();
    markAsRead(groupId, 'group');

    if ($(window).width() <= 768) {
        toggleMobileChat(true);
    }
}

function setupChatWindow(name) {
    $('#chatEmptyState').hide();
    $('#chatWindow').css('display', 'flex');
    $('#chatUserName').text(name);
    $('#messagesArea').html('');
    $('.chat-item').removeClass('active');

    // Fetch and show user status in subtitle
    if (currentChatType === 'user') {
        $.get(ajaxUrl('modules/chat/api/get_user_status'), { user_id: currentReceiverId }, function(res) {
            if (res.success) {
                const status = res.status || 'Offline';
                const statusColor = status === 'Active' ? '#2ecc71' : (status === 'Busy' ? '#e74c3c' : (status === 'In Meeting' ? '#9b59b6' : (status === 'Away' ? '#f1c40f' : '#95a5a6')));
                $('#chatUserStatus').html(`<span style="color:${statusColor}; font-weight:600;">● ${status}</span>`);
                
                // Show a helpful tip if they are busy
                $('.status-tip').remove();
                if (status === 'Busy' || status === 'In Meeting') {
                    $('#messagesArea').prepend(`
                        <div class="status-tip" style="background:rgba(255,244,229,0.7); border:1px solid #ffe5cc; color:#b25e00; padding:10px; border-radius:8px; margin-bottom:20px; font-size:0.8rem; text-align:center;">
                            <i class="fas fa-info-circle"></i> ${name} is currently <b>${status}</b>. They may take some time to respond.
                        </div>
                    `);
                }
            }
        });
    }

    // Update Header Avatar
    let avatarUrl = '';
    if (currentChatType === 'group') {
        // Group Icon
        avatarUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&background=e8f5e9&color=1e8731&bold=true&length=1`;
    } else {
        // User Avatar
        const avatarName = name.replace('(admin)', '').trim();
        avatarUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(avatarName)}&background=random&length=1`;
    }
    $('#chatUserAvatar').attr('src', avatarUrl);
    
    // Show Manage/Add Member buttons if admin
    const isAdmin = window.IS_ADMIN || false;
    if (isAdmin && currentChatType === 'group') {
        $('#manageMembersBtn').show();
        $('#addMemberBtn').show();
    } else {
        $('#manageMembersBtn').hide();
        $('#addMemberBtn').hide();
    }
    
    if (pollingInterval) clearInterval(pollingInterval);
    pollingInterval = setInterval(loadMessages, 3000);
}

function openManageMembersModal() {
    console.log('openManageMembersModal called. currentGroupId:', currentGroupId);
    if (!currentGroupId) return;
    
    // 1. Open and get the direct reference
    const modal = chatModuleOpenModal('manageMembersModal');
    const groupName = $('#chatUserName').text();
    
    // 2. Set initial state scoped to this modal
    modal.find('#manageMembersGroupName').text(groupName);
    modal.find('#manageMembersList').html('<p style="text-align:center; padding:20px;"><i class="fas fa-spinner fa-spin"></i> Loading members...</p>');
    
    // 3. Load current members
    $.ajax({
        url: ajaxUrl('modules/chat/api/group/get_group_members'),
        type: 'GET',
        data: { group_id: currentGroupId },
        success: function(response) {
            if (response.success) {
                let html = '';
                response.members.forEach(member => {
                    let removeBtn = '';
                    const adminId = window.IS_ADMIN_ID || null;
                    if (member.id && (member.id != adminId || member.user_type != 'admin')) {
                         removeBtn = `<button class="btn-icon" onclick="removeMember(${member.id}, '${member.first_name}', '${member.user_type}')" style="color:#ff4d4d;" title="Remove Member">
                                        <i class="fas fa-user-minus"></i>
                                      </button>`;
                    }

                    html += `
                        <div style="display:flex; align-items:center; justify-content:space-between; padding:10px; border-bottom:1px solid #f5f5f5;">
                            <div style="display:flex; align-items:center; gap:10px;">
                                <div style="position:relative;">
                                    <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(member.first_name + ' ' + member.last_name)}&size=32&background=random" style="border-radius:50%;">
                                    ${member.is_online ? '<div style="position:absolute; bottom:0; right:-2px; width:10px; height:10px; background:#28a745; border:1px solid #fff; border-radius:50%;" title="Online"></div>' : ''}
                                </div>
                                <div>
                                    <div style="font-weight:600;">${member.first_name} ${member.last_name}</div>
                                    <div style="font-size:0.8rem; color:#888;">${member.role}</div>
                                </div>
                            </div>
                            ${removeBtn}
                        </div>`;
                });
                modal.find('#manageMembersList').html(html || '<p style="text-align:center; padding:20px;">No other members in this group.</p>');
            } else {
                showToast(response.message, 'error');
                chatModuleCloseModal();
            }
        },
        error: function() {
            showToast('Failed to load group members', 'error');
            chatModuleCloseModal();
        }
    });
}

function removeMember(memberId, name, userType) {
    if (!confirm(`Are you sure you want to remove ${name} from this group?`)) return;
    
    $.ajax({
        url: ajaxUrl('modules/chat/api/group/remove_group_member'),
        type: 'POST',
        data: { group_id: currentGroupId, member_id: memberId, user_type: userType },
        success: function(response) {
            if (response.success) {
                showToast('Member removed successfully');
                // Refresh both modals and the header
                openManageMembersModal();
                selectGroup(currentGroupId, $('#chatUserName').text());
            } else {
                showToast(response.message, 'error');
            }
        }
    });
}

function openAddMemberModal() {
    console.log('openAddMemberModal called. currentGroupId:', currentGroupId);
    if (!currentGroupId) return;
    
    // 1. Open and get the direct reference
    const modal = chatModuleOpenModal('addMemberModal');
    const groupName = $('#chatUserName').text();
    
    // 2. Set values scoped to this modal
    modal.find('#addMemberGroupId').val(currentGroupId);
    modal.find('#addMemberGroupName').text(groupName);
    modal.find('#addMemberSelector').html('<p style="text-align:center; padding:20px;"><i class="fas fa-spinner fa-spin"></i> Loading...</p>');
    
    // 3. Load employees
    $.ajax({
        url: ajaxUrl('modules/chat/api/get_employees'),
        type: 'GET',
        data: { group_id: currentGroupId },
        success: function(response) {
            if (response.success) {
                let html = '';
                if (response.employees.length === 0) {
                    html = '<p style="text-align:center; color:#999; padding:20px;">All employees are already in this group.</p>';
                } else {
                    response.employees.forEach(emp => {
                        html += `
                            <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px; padding:5px; border-bottom:1px solid #f9f9f9;">
                                <input type="checkbox" name="member_ids[]" value="${emp.id}" id="add_emp_${emp.id}">
                                <label for="add_emp_${emp.id}" style="cursor:pointer; flex:1; display:flex; align-items:center; gap:8px;">
                                    <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(emp.first_name + ' ' + emp.last_name)}&size=24&background=random" style="border-radius:50%;">
                                    ${emp.first_name} ${emp.last_name} <span style="color:#aaa; font-size:0.8rem;">(${emp.role})</span>
                                </label>
                            </div>
                        `;
                    });
                }
                modal.find('#addMemberSelector').html(html);
            } else {
                showToast(response.message, 'error');
                chatModuleCloseModal();
            }
        },
        error: function() {
            showToast('Failed to load employees', 'error');
            chatModuleCloseModal();
        }
    });
}

function addMembers(event) {
    event.preventDefault();
    const formData = $('#addMemberForm').serialize();
    
    $.ajax({
        url: ajaxUrl('modules/chat/api/group/add_group_member'),
        type: 'POST',
        data: formData,
        success: function(response) {
            if (response.success) {
                showToast('Members added successfully');
                chatModuleCloseModal('addMemberModal');
                // Refresh member list in header
                selectGroup(currentGroupId, $('#chatUserName').text());
            } else {
                showToast(response.message, 'error');
            }
        }
    });
}

function handleFileSelect(input) {
    if (input.files && input.files[0]) {
        selectedFile = input.files[0];
        $('#fileNameDisplay').text(selectedFile.name);
        $('#attachmentPreview').css('display', 'flex');
        $('#messageInput').focus();
    }
}

function clearAttachment() {
    selectedFile = null;
    $('#attachmentInput').val('');
    $('#attachmentPreview').hide();
}

function editMessage(msgId, currentText) {
    editMode = true;
    editMessageId = msgId;
    $('#messageInput').val(currentText).focus();
    $('#editModeIndicator').css('display', 'flex');
}

function cancelEdit() {
    editMode = false;
    editMessageId = null;
    $('#messageInput').val('');
    $('#editModeIndicator').hide();
}

function toggleReaction(msgId, emoji) {
    let data = { emoji: emoji };
    if (currentChatType === 'user') {
        data.message_id = msgId;
    } else {
        data.group_message_id = msgId;
    }

    $.ajax({
        url: ajaxUrl('modules/chat/api/add_reaction'),
        type: 'POST',
        data: data,
        success: function(response) {
            let res;
            try {
                res = typeof response === 'object' ? response : JSON.parse(response);
            } catch (e) {
                res = response;
            }
            
            if (res && res.success) {
                loadMessages();
                $('.emoji-picker').removeClass('show');
            }
        }
    });
}

function showEmojiPicker(msgId, btn) {
    // Remove existing pickers
    $('.emoji-picker').removeClass('show');
    
    const picker = $(`#emoji-picker-${msgId}`);
    picker.toggleClass('show');
    
    // Close picker when clicking outside
    $(document).one('click', function(e) {
        if (!$(e.target).closest('.msg-action-btn, .emoji-picker').length) {
            $('.emoji-picker').removeClass('show');
        }
    });
}

function loadMessages() {
    if (!currentReceiverId && !currentGroupId) return;
    
    let apiUrl = currentChatType === 'user' ? 'modules/chat/api/get_messages' : 'modules/chat/api/group/get_group_messages';
    let data = currentChatType === 'user' ? 
        { receiver_id: currentReceiverId, last_update: lastUpdateTime } : 
        { group_id: currentGroupId, last_update: lastUpdateTime };

    const isInitialLoad = lastUpdateTime === '2000-01-01 00:00:00';

    $.ajax({
        url: ajaxUrl(apiUrl),
        type: 'GET',
        data: data,
        success: function(response) {
            if (response.success && response.messages) {
                if (response.messages.length > 0) {
                    let hasNewIncomingMsg = false;
                    
                    response.messages.forEach(m => {
                        if (m.updated_at > lastUpdateTime) lastUpdateTime = m.updated_at;
                        // Determine if it's a genuinely NEW incoming message (not just an update to an old one)
                        if (Number(m.sender_id) !== Number(response.current_user_id)) {
                            if ($(`#msg-${m.id}`).length === 0) {
                                hasNewIncomingMsg = true;
                            }
                        }
                    });
                    
                    renderMessages(response.messages, response.current_user_id);
                    scrollToBottom();
                    
                    if (hasNewIncomingMsg && !isInitialLoad) {
                        if (typeof playNotificationSound === 'function') {
                            playNotificationSound();
                        }
                        // Mark as read immediately since user is viewing the chat
                        if (currentChatType === 'user') {
                            markAsRead(currentReceiverId, 'user');
                        } else {
                            markAsRead(currentGroupId, 'group');
                        }
                    }
                }
            }
        }
    });
}

function renderMessages(messages, apiUserId) {
    const area = $('#messagesArea');
    const is_admin = window.IS_ADMIN || false;
    const admin_id = window.IS_ADMIN_ID || null;
    const currentUserId = Number(apiUserId || window.CURRENT_USER_ID);

    messages.forEach(msg => {
        try {
            const existingMsg = $(`#msg-${msg.id}`);
            const isSent = Number(msg.sender_id) === currentUserId;
            const type = isSent ? 'sent' : 'received';
            
            const messageText = msg.message || "";
            const linkifiedMessage = messageText.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank" style="color:inherit; text-decoration:underline;">$1</a>');
            
            // Emoji-only detection (Big Emojis)
            const emojiOnlyRegex = /^(\u00a9|\u00ae|[\u2000-\u3300]|\ud83c[\ud000-\udfff]|\ud83d[\ud000-\udfff]|\ud83e[\ud000-\udfff]|[\s\uFE0F])+$/;
            const isEmojiOnly = emojiOnlyRegex.test(messageText.trim());
            const charCount = [...messageText.trim()].length;
            const isBigEmoji = isEmojiOnly && charCount <= 3;
            const bigEmojiClass = isBigEmoji ? 'msg-big-emoji' : '';
            
            if (existingMsg.length > 0) {
                existingMsg.find('.msg-body-text').html(linkifiedMessage);
                renderReactions(msg, currentUserId, admin_id);
                
                // Update edited tag for existing messages
                const isEditedNow = parseInt(msg.is_edited) === 1;
                if (isEditedNow && existingMsg.find('.edited-label').length === 0) {
                    existingMsg.find('.msg-time').append(' <small class="edited-label">(edited)</small>');
                }

                if (isSent && currentChatType === 'user') {
                    const tickColor = msg.is_read == 1 ? '#3498db' : '#95a5a6';
                    const tickIcon = msg.is_read == 1 ? 'fa-check-double' : 'fa-check';
                    existingMsg.find('.msg-status-tick').html(`<i class="fas ${tickIcon}" style="color:${tickColor};"></i>`);
                }
                return;
            }

        const senderName = (currentChatType === 'group' && !isSent) ? `<small class="msg-sender-name">${msg.first_name} ${msg.last_name}</small>` : '';
        
        // Escape message for JS safely
        const escapedMsg = messageText.replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '&quot;');
        const replyDisplayName = isSent ? 'You' : (currentChatType === 'user' ? $('#chatUserName').text() : (msg.first_name || 'User'));

        // Visible Hover Actions Bar (Premium Look)
        let actionsMenu = `
            <div class="msg-hover-actions">
                <div class="quick-reactions">
                    <span onclick="toggleReaction(${msg.id}, '👍')">👍</span>
                    <span onclick="toggleReaction(${msg.id}, '❤️')">❤️</span>
                    <span onclick="toggleReaction(${msg.id}, '😂')">😂</span>
                    <span onclick="toggleReaction(${msg.id}, '😮')">😮</span>
                    <span onclick="toggleReaction(${msg.id}, '😢')">😢</span>
                    <span onclick="toggleReaction(${msg.id}, '🙏')">🙏</span>
                    <span onclick="toggleReaction(${msg.id}, '🔥')">🔥</span>
                    <span onclick="toggleReaction(${msg.id}, '👏')">👏</span>
                    <span onclick="toggleReaction(${msg.id}, '💯')">💯</span>
                    <span onclick="toggleReaction(${msg.id}, '✅')">✅</span>
                    <span onclick="toggleReaction(${msg.id}, '❌')">❌</span>
                    <span onclick="toggleReaction(${msg.id}, '🤔')">🤔</span>
                </div>
                <div class="action-buttons">
                    <button onclick="setReply(${msg.id}, '${replyDisplayName}', '${escapedMsg}')" title="Reply"><i class="fas fa-reply"></i></button>
                    ${(isSent && !msg.attachment_path) ? `<button onclick="editMessage(${msg.id}, '${escapedMsg}')" title="Edit"><i class="fas fa-pencil-alt"></i></button>` : ''}
                    ${isSent ? `<button onclick="deleteMessage(${msg.id}, this)" class="delete-btn" title="Delete"><i class="fas fa-trash-alt"></i></button>` : ''}
                    <button onclick="showMsgInfo(${msg.id})" title="Info"><i class="fas fa-info-circle"></i></button>
                </div>
            </div>
        `;

        let replyHtml = '';
        if (msg.reply_to_id && msg.reply_text) {
            replyHtml = `
                <div class="replied-msg-snippet">
                    <span class="replied-msg-name">${msg.reply_name || 'User'}</span>
                    <span class="replied-msg-text">${msg.reply_text}</span>
                </div>
            `;
        }

        let ticks = '';
        if (isSent && currentChatType === 'user') {
            const tickColor = msg.is_read == 1 ? '#3498db' : '#95a5a6';
            const tickIcon = msg.is_read == 1 ? 'fa-check-double' : 'fa-check';
            ticks = `<span class="msg-status-tick"><i class="fas ${tickIcon}" style="color:${tickColor};"></i></span>`;
        } else if (isSent && currentChatType === 'group' && msg.seen_by) {
            ticks = `<i class="fas fa-check-double" style="color:#3498db; font-size:0.7rem;"></i>`;
        }

        const isEdited = parseInt(msg.is_edited) === 1;
        const editedTag = isEdited ? '<small class="edited-label">(edited)</small>' : '';

        const html = `
            <div class="msg msg-${type} ${bigEmojiClass}" id="msg-${msg.id}">
                ${senderName}
                ${actionsMenu}
                <div class="msg-body">
                    ${replyHtml}
                    <span class="msg-body-text">${linkifiedMessage}</span>
                    ${msg.attachment_path ? renderAttachment(msg) : ''}
                </div>
                <div class="msg-meta">
                    <span class="msg-time">${formatTime(msg.created_at)} ${editedTag}</span>
                    ${ticks}
                </div>
                <div class="msg-reactions-float" id="reactions-${msg.id}"></div>
            </div>
        `;
        area.append(html);
        renderReactions(msg, currentUserId, admin_id);
        } catch (err) {
            console.error("Render error for msg:", msg.id, err);
        }
    });
}

function renderAttachment(msg) {
    const path = url(msg.attachment_path);
    if (msg.attachment_type.startsWith('image/')) {
        return `
            <a href="${path}" target="_blank" class="msg-attachment-wrapper">
                <img src="${path}" class="attachment-preview-img">
                <div class="attachment-overlay"><i class="fas fa-expand"></i></div>
            </a>`;
    }
    return `
        <div class="msg-attachment-file">
            <a href="${path}" target="_blank">
                <i class="fas fa-file-pdf"></i>
                <div class="file-info">
                    <span class="file-name">Document</span>
                    <span class="file-size">Click to view</span>
                </div>
            </a>
        </div>`;
}

function renderReactions(msg, currentUserId, adminId) {
    const container = $(`#reactions-${msg.id}`);
    if (!msg.reactions) {
        container.empty().hide();
        return;
    }
    container.show();

    const myId = window.IS_ADMIN ? adminId : currentUserId;
    const myType = window.IS_ADMIN ? 'admin' : 'employee';

    const raw = msg.reactions.split(',');
    const grouped = {};
    const mine = {};

    raw.forEach(r => {
        const [emoji, userId, userType] = r.split('::');
        if (!grouped[emoji]) grouped[emoji] = 0;
        grouped[emoji]++;
        if (userId == myId && userType == myType) mine[emoji] = true;
    });

    let html = '';
    for (const emoji in grouped) {
        const activeClass = mine[emoji] ? 'active' : '';
        html += `<span class="reaction-badge ${activeClass}" onclick="toggleReaction(${msg.id}, '${emoji}')">${emoji} <span>${grouped[emoji]}</span></span>`;
    }
    container.html(html);
}

function sendMessage() {
    const input = $('#messageInput');
    const msg = input.val().trim();
    
    if (!msg && !selectedFile) return;

    const formData = new FormData();
    if (currentChatType === 'user') {
        formData.append('receiver_id', currentReceiverId);
    } else {
        formData.append('group_id', currentGroupId);
    }
    
    formData.append('message', msg);
    
    if (editMode) {
        formData.append('edit_id', editMessageId);
    }

    if (selectedFile) {
        formData.append('attachment', selectedFile);
    }

    if (replyToId) {
        formData.append('reply_to_id', replyToId);
    }

    let apiUrl = currentChatType === 'user' ? 'modules/chat/api/send_message' : 'modules/chat/api/group/send_group_message';

    // UI Feedback
    input.prop('disabled', true);
    $('#sendBtn').prop('disabled', true).find('i').attr('class', 'fas fa-spinner fa-spin');

    $.ajax({
        url: ajaxUrl(apiUrl),
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
            let res;
            try {
                res = typeof response === 'object' ? response : JSON.parse(response);
            } catch (e) {
                res = response;
            }

            if (res && res.success) {
                input.val('').css('height', 'auto').prop('disabled', false).focus();
                clearAttachment();
                if (editMode) cancelEdit();
                if (replyToId) cancelReply();
                loadMessages();
            } else {
                showToast((res && res.message) ? res.message : 'Failed to send message', 'error');
                input.prop('disabled', false).focus();
            }
        },
        error: function(xhr) {
            console.error("Chat Error:", xhr.responseText);
            showToast('Connection error', 'error');
            input.prop('disabled', false).focus();
        },
        complete: function() {
            $('#sendBtn').prop('disabled', false).find('i').attr('class', 'fas fa-paper-plane');
        }
    });
}

function deleteMessage(msgId, btn) {
    if (!confirm('Are you sure you want to delete this message?')) return;
    
    let apiUrl = currentChatType === 'user' ? 'modules/chat/api/delete_message' : 'modules/chat/api/group/delete_group_message';
    
    $.ajax({
        url: ajaxUrl(apiUrl),
        type: 'POST',
        data: { message_id: msgId },
        success: function(response) {
            if (response.success) {
                $(btn).closest('.msg').fadeOut(300, function() {
                    $(this).remove();
                });
                showToast('Message deleted');
            } else {
                showToast(response.message, 'error');
            }
        },
        error: function() {
            showToast('Failed to delete message', 'error');
        }
    });
}

function markAsRead(id, type = 'user') {
    let data = type === 'user' ? { sender_id: id } : { group_id: id };
    $.ajax({ url: ajaxUrl('modules/chat/api/mark_read'), type: 'POST', data: data });
}

function scrollToBottom() {
    const area = document.getElementById('messagesArea');
    if(area) area.scrollTop = area.scrollHeight;
}

function formatTime(timestamp) {
    if (!timestamp) return '';
    try {
        // Simple extraction for speed and reliability
        const parts = timestamp.split(' ');
        if (parts.length > 1) {
            const timePart = parts[1]; // "HH:MM:SS"
            const [h, m] = timePart.split(':');
            let hour = parseInt(h);
            const ampm = hour >= 12 ? 'PM' : 'AM';
            hour = hour % 12;
            hour = hour ? hour : 12; // the hour '0' should be '12'
            return `${hour}:${m} ${ampm}`;
        }
        
        // Fallback to JS Date if format is different
        const date = new Date(timestamp.replace(' ', 'T'));
        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: true });
    } catch (e) {
        return timestamp; // Last resort: show raw timestamp
    }
}

// --- Admin Group Management Functions ---
function openCreateGroupModal() {
    $('#createGroupForm')[0].reset();
    chatModuleOpenModal('createGroupModal');
    // Load all employees for selection
    $.ajax({
        url: ajaxUrl('modules/chat/api/get_employees'),
        type: 'GET',
        success: function(response) {
            if (response.success) {
                let html = '';
                if (response.employees.length === 0) {
                    html = '<p style="text-align:center; color:#999; padding:10px;">No employees found.</p>';
                } else {
                    response.employees.forEach(u => {
                        html += `
                            <div style="display:flex; align-items:center; gap:10px; padding:8px 0; border-bottom:1px solid #f9f9f9;">
                                <input type="checkbox" name="member_ids[]" value="${u.id}" id="user_cb_${u.id}">
                                <label for="user_cb_${u.id}" style="font-size:0.9rem; cursor:pointer; display:flex; align-items:center; gap:8px;">
                                    <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(u.first_name + ' ' + u.last_name)}&size=24&background=random" style="border-radius:50%;">
                                    ${u.first_name} ${u.last_name} <span style="color:#999; font-size:0.8rem;">(${u.role})</span>
                                </label>
                            </div>
                        `;
                    });
                }
                $('#memberSelector').html(html);
            } else {
                $('#memberSelector').html('<p style="color:red; padding:10px;">Failed to load employees.</p>');
            }
        }
    });
}

function createGroup(event) {
    event.preventDefault();
    const formData = $('#createGroupForm').serialize();

    $.ajax({
        url: ajaxUrl('modules/chat/api/group/create_group'),
        type: 'POST',
        data: formData,
        success: function(response) {
            if (response.success) {
                chatModuleCloseModal('createGroupModal');
                loadGroupList();
                showToast('Group created successfully!');
            } else {
                showToast(response.message, 'error');
            }
        }
    });
}

// --- Utility Functions ---
function showToast(message, type = 'success') {
    // Check if toast container exists, create if not
    if ($('#toastContainer').length === 0) {
        $('body').append('<div id="toastContainer" style="position:fixed; top:20px; right:20px; z-index:9999;"></div>');
    }
    
    const bgColor = type === 'success' ? '#1e8731' : '#ff4d4d';
    const toast = $(`
        <div style="background:${bgColor}; color:white; padding:12px 24px; border-radius:8px; margin-bottom:10px; box-shadow:0 4px 12px rgba(0,0,0,0.15); display:none;">
            ${message}
        </div>
    `);
    
    $('#toastContainer').append(toast);
    toast.slideDown(200).delay(3000).slideUp(200, function() {
        $(this).remove();
    });
}

function toggleMsgMenu(msgId, event) {
    event.stopPropagation();
    const dropdown = $(`#dropdown-${msgId}`);
    const isOpen = dropdown.is(':visible');
    $('.msg-dropdown').hide(); // Close all others
    if (!isOpen) dropdown.css('display', 'flex');
    
    $(document).one('click', function() {
        $('.msg-dropdown').hide();
    });
}

function showMsgInfo(msgId) {
    const type = currentChatType === 'user' ? 'private' : 'group';
    
    $.get(url('modules/chat/api/get_message_info.php'), { message_id: msgId, type: type }, function(res) {
        if (!res.success) {
            showToast(res.message, 'error');
            return;
        }

        let bodyHtml = '';
        if (type === 'private') {
            bodyHtml = `
                <div class="info-row">
                    <label><i class="fas fa-paper-plane"></i> Sent</label>
                    <span>${formatFullDate(res.sent_at)}</span>
                </div>
                <div class="info-row">
                    <label><i class="fas fa-check-double seen-icon" style="color: ${res.read_at ? '#3498db' : '#95a5a6'}"></i> Read Status</label>
                    <span>${res.read_at ? formatFullDate(res.read_at) : '<span style="color:#95a5a6; font-style:italic;">Not read yet</span>'}</span>
                </div>
            `;
        } else {
            // Group Chat Info
            bodyHtml = `
                <div class="info-row" style="margin-bottom: 20px;">
                    <label><i class="fas fa-paper-plane"></i> Sent At</label>
                    <span>${formatFullDate(res.sent_at)}</span>
                </div>
                <div style="margin-top: 20px;">
                    <h4 style="font-size: 0.85rem; color: #718096; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Read by (${res.readers ? res.readers.length : 0})</h4>
                    <div class="readers-list">
            `;
            
            if (res.readers && res.readers.length > 0) {
                res.readers.forEach(r => {
                    const avatar = r.profile_pic ? url(r.profile_pic) : `https://ui-avatars.com/api/?name=${encodeURIComponent(r.first_name)}&background=random`;
                    bodyHtml += `
                        <div class="reader-item">
                            <img src="${avatar}" class="reader-avatar">
                            <div class="reader-info">
                                <span class="reader-name">${r.first_name} ${r.last_name}</span>
                                <span class="reader-time">${formatFullDate(r.read_at)}</span>
                            </div>
                            <i class="fas fa-check-double seen-icon"></i>
                        </div>
                    `;
                });
            } else {
                bodyHtml += `<p style="text-align:center; color:#a0aec0; padding:30px 10px; font-size:0.9rem; background:#f7fafc; border-radius:12px; border:1px dashed #e2e8f0;">No one has seen this message yet.</p>`;
            }
            bodyHtml += `</div></div>`;
        }

        const modalHtml = `
            <div class="info-modal" id="msgInfoModal">
                <div class="info-modal-content">
                    <div class="info-modal-header">
                        <h3>Message Details</h3>
                        <button onclick="closeInfoModal()" class="close-btn-round"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="info-modal-body">
                        ${bodyHtml}
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        
        // Close on background click
        $('#msgInfoModal').on('click', function(e) {
            if (e.target === this) closeInfoModal();
        });
    });
}

function closeInfoModal() {
    $('#msgInfoModal').fadeOut(200, function() { $(this).remove(); });
}

function formatFullDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    return d.toLocaleString([], { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
}

