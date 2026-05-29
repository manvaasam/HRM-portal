<?php
// includes/header.php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

// Global Attendance Logic for Employees
$global_today_att = null;
if (isEmployeeLoggedIn()) {
    $emp_id = $_SESSION['emp_id'];
    $stmt = $pdo->prepare("SELECT a.*, e.current_status FROM employees e LEFT JOIN attendance a ON e.id = a.emp_id_fk AND a.date = CURDATE() WHERE e.id = ?");
    $stmt->execute([$emp_id]);
    $emp_data = $stmt->fetch();
    $global_today_att = $emp_data; // contains attendance if exists
    $current_emp_status = (!empty($emp_data['current_status'])) ? $emp_data['current_status'] : 'Offline';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HRM Portal - Modern Admin Dashboard</title>
    <!-- Favicon -->
    <link rel="shortcut icon" href="<?= url('assets/images/manvaasam.jpeg') ?>?v=<?= ASSET_VERSION ?>">
    <link rel="icon" type="image/jpeg" href="<?= url('assets/images/manvaasam.jpeg') ?>?v=<?= ASSET_VERSION ?>">
    <link rel="apple-touch-icon" href="<?= url('assets/images/manvaasam.jpeg') ?>?v=<?= ASSET_VERSION ?>">
    <!-- PWA Manifest -->
    <link rel="manifest" href="<?= url('manifest.json') ?>">
    <meta name="theme-color" content="#1e8731">
    <!-- Google Fonts -->
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= ASSET_VERSION ?>">
    <link rel="stylesheet" href="<?= url('assets/css/sidebar.css') ?>?v=<?= ASSET_VERSION ?>">
    <link rel="stylesheet" href="<?= url('assets/css/cursor.css') ?>">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <style>
        /* Custom DataTables Styling */
        .dataTables_wrapper .dataTables_paginate .paginate_button.current, 
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: #1e8731 !important;
            color: white !important;
            border-color: #1e8731 !important;
            border-radius: 6px;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            padding: 4px 12px !important;
            font-size: 0.8rem !important;
            margin-top: 10px !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #e8f5e9 !important;
            color: #1e8731 !important;
            border-color: #c8e6c9 !important;
            border-radius: 6px;
        }
        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 6px 10px;
            outline: none;
        }
        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: #1e8731;
        }
        .dataTables_wrapper .dataTables_info {
            margin-top: 15px !important;
            font-size: 0.85rem;
            color: #666;
        }
        .dataTables_wrapper .dataTables_paginate {
            margin-top: 10px !important;
        }
        /* Fix for horizontal scrollbar: make the table scrollable instead of the wrapper */
        .dataTables_wrapper .dataTable {
            display: table;
            width: 100% !important;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .dataTables_wrapper .dataTables_length select {
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 4px;
            outline: none;
        }
        table.dataTable.no-footer {
            border-bottom: 1px solid #f0f0f0;
        }
    </style>
    <!-- AJAX Script -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="<?= url('assets/js/main.js') ?>"></script>
    <script>
        // Global base URL for AJAX calls — set from PHP
        const BASE_URL = '<?= BASE_URL ?>';
        const IS_ADMIN = <?= isAdminLoggedIn() ? 'true' : 'false' ?>;
        const IS_ADMIN_ID = <?= $_SESSION['admin_id'] ?? 'null' ?>;
        const CURRENT_USER_ID = <?= $_SESSION['emp_id'] ?? $_SESSION['admin_id'] ?? 'null' ?>;
        const CSRF_TOKEN = '<?= generateCsrfToken() ?>';

        function ajaxUrl(path) {
            return BASE_URL + '/' + path.replace(/^\/+/, '');
        }
        function url(path) {
            return BASE_URL + '/' + path.replace(/^\/+/, '');
        }

        // Global AJAX setup for CSRF
        $.ajaxSetup({
            data: {
                csrf_token: CSRF_TOKEN
            }
        });
    </script>
    <style>
        .nav-attendance { margin-left: auto; margin-right: 20px; }
        .btn-attendance {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 18px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid #e1e4e8;
            background: white;
            color: #1e8731;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .btn-attendance:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            background: #f8f9fa;
        }
        .btn-attendance.active {
            background: #fff5f5;
            color: #d93025;
            border-color: #ffd8d6;
        }
        .btn-attendance.active:hover {
            background: #fff0f0;
        }
        .timer-val { font-family: monospace; font-size: 1rem; letter-spacing: 0.5px; }
        
        /* Summary Modal Styles */
        .summary-textarea {
            width: 100%;
            height: 250px;
            padding: 12px;
            border: 1.5px solid #eee;
            border-radius: 8px;
            resize: vertical;
            font-size: 0.9rem;
            margin-top: 10px;
            transition: border-color 0.2s;
        }
        /* Teams-Style Status Dropdown */
        .nav-user { position: relative; }
        .user-profile-trigger {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 50px;
            transition: background 0.3s;
        }
        .user-profile-trigger:hover { background: rgba(0,0,0,0.03); }
        
        .profile-image-container {
            position: relative;
            width: 38px;
            height: 38px;
        }
        .profile-image-container img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }
        .status-ring {
            position: absolute;
            bottom: -2px;
            right: -2px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            border: 2.5px solid #fff;
            z-index: 2;
        }

        /* Prevent global status indicators from floating unexpectedly */
        .status-indicator:not(.user-profile-trigger .status-indicator) {
            display: none !important;
        }

        .teams-dropdown {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 280px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            border: 1px solid rgba(0,0,0,0.05);
            display: none;
            z-index: 1000;
            padding: 15px;
            animation: dropdownFade 0.2s ease;
        }
        @keyframes dropdownFade {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .teams-dropdown.active { display: block; }

        .dropdown-header {
            display: flex;
            align-items: center;
            gap: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f0f0f0;
            margin-bottom: 10px;
        }
        .dropdown-header h4 { font-size: 0.95rem; margin: 0; color: #333; font-weight: 700; }
        .dropdown-header p { font-size: 0.75rem; margin: 2px 0 0; color: #888; }

        .status-option {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s;
            color: #444;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .status-option:hover { background: #f5f5f5; }
        .status-option.selected { background: #f0fdf4; color: #1e8731; }
        .status-option i { font-size: 0.9rem; }
        
        .bg-Active { background: #2ecc71; box-shadow: 0 0 10px rgba(46, 204, 113, 0.4); }
        .bg-Busy { background: #e74c3c; box-shadow: 0 0 10px rgba(231, 76, 60, 0.4); }
        .bg-In-Meeting { background: #9b59b6; box-shadow: 0 0 10px rgba(155, 89, 182, 0.4); }
        .bg-Away { background: #f1c40f; box-shadow: 0 0 10px rgba(241, 196, 15, 0.4); }
        .bg-Offline { background: #95a5a6; }
        
        .status-indicator { display: none; } /* Hide old one */
        .status-wrapper { display: none; } /* Hide old one */

        /* Notifications Dropdown */
        .notifications-panel {
            position: absolute;
            top: calc(100% + 15px);
            right: -90px;
            width: 350px;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            box-shadow: 0 15px 50px rgba(0,0,0,0.15);
            border: 1px solid rgba(0,0,0,0.08);
            display: none;
            z-index: 1001;
            overflow: hidden;
            animation: slideUp 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .notifications-panel.active { display: block; }
        
        .notif-header {
            padding: 20px;
            background: #fff;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .notif-header h3 { font-size: 1rem; font-weight: 700; margin: 0; color: #1a1a1a; }
        .notif-header .mark-all { font-size: 0.75rem; color: #1e8731; cursor: pointer; font-weight: 600; transition: opacity 0.2s; }
        .notif-header .mark-all:hover { opacity: 0.7; }
        .notif-header .clear-all { font-size: 0.75rem; color: #d32f2f; cursor: pointer; font-weight: 600; transition: opacity 0.2s; margin-left: 10px; }
        .notif-header .clear-all:hover { opacity: 0.7; }

        .notif-list { max-height: 400px; overflow-y: auto; }
        .notif-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f8f8f8;
            cursor: pointer;
            transition: background 0.2s;
            display: flex;
            gap: 15px;
            position: relative;
        }
        .notif-item:hover { background: #f9fafb; }
        .notif-item.unread { background: #f0fdf4; }
        .notif-item.unread::before {
            content: '';
            position: absolute;
            left: 8px;
            top: 50%;
            transform: translateY(-50%);
            width: 6px;
            height: 6px;
            background: #1e8731;
            border-radius: 50%;
        }
        .notif-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .notif-content { flex: 1; }
        .notif-title { font-size: 0.85rem; font-weight: 700; color: #333; margin-bottom: 3px; display: block; }
        .notif-msg { font-size: 0.8rem; color: #666; line-height: 1.4; display: block; }
        .notif-time { font-size: 0.7rem; color: #aaa; margin-top: 5px; display: block; }
        
        .notif-empty { padding: 40px 20px; text-align: center; color: #999; }
        .notif-empty i { font-size: 2.5rem; color: #eee; margin-bottom: 10px; display: block; }
        
        .bell-badge {
            position: absolute; top: -2px; right: -2px; background: #d93025; color: white; 
            font-size: 0.6rem; padding: 1px 4px; border-radius: 50%; min-width: 15px; 
            text-align: center; font-weight: bold; border: 1.5px solid #fff; 
        }

        /* Teams-Style Chat Notification Toast */
        .chat-toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            width: 340px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-radius: 8px;
            border-left: 4px solid #4f46e5; /* Primary accent line */
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15), 0 1px 3px rgba(0, 0, 0, 0.05);
            padding: 16px;
            z-index: 99999;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            cursor: pointer;
            transform: translateX(400px);
            transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.4s;
            opacity: 0;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        .chat-toast.show {
            transform: translateX(0);
            opacity: 1;
        }
        .chat-toast:hover {
            background: #ffffff;
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.18), 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        .chat-toast-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        .chat-toast-content {
            flex: 1;
            min-width: 0;
        }
        .chat-toast-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 4px;
        }
        .chat-toast-name {
            font-size: 0.9rem;
            font-weight: 600;
            color: #111827;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .chat-toast-time {
            font-size: 0.75rem;
            color: #6b7280;
            flex-shrink: 0;
            margin-left: 8px;
        }
        .chat-toast-msg {
            font-size: 0.85rem;
            color: #4b5563;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            word-break: break-word;
        }
        .chat-toast-close {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
            cursor: pointer;
            border-radius: 50%;
            transition: background 0.2s, color 0.2s;
        }
        .chat-toast-close:hover {
            background: #f3f4f6;
            color: #374151;
        }

        .chat-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #d93025;
            color: white;
            font-size: 0.65rem;
            padding: 2px 5px;
            border-radius: 50%;
            min-width: 18px;
            text-align: center;
            font-weight: bold;
            border: 2px solid #fff;
            box-shadow: 0 2px 5px rgba(217, 48, 37, 0.3);
        }
    </style>
    <!-- Attendance Modal -->
    <div class="modal-overlay" id="clockOutModal">
        <div class="modal" style="max-width: 550px;">
            <div class="modal-header">
                <h3>Daily Work Summary</h3>
                <button class="modal-close" onclick="closeModal('clockOutModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p style="font-size: 0.9rem; color: #666; margin-bottom: 5px;">What did you accomplish today?</p>
                <textarea id="work_summary_input" class="summary-textarea" placeholder="Describe your tasks, progress, or issues encountered..."></textarea>
                <p style="font-size: 0.75rem; color: #999; margin-top: 8px;">
                    <i class="fas fa-info-circle"></i> Minimum 10 characters required.
                </p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('clockOutModal')">Cancel</button>
                <button class="btn btn-primary" id="btnConfirmClockOut">Submit & Punch Out</button>
            </div>
        </div>
    </div>
    
    <script>
        function globalAttendanceAction(action) {
            if (action === 'ClockOut') {
                openModal('clockOutModal');
                
                // Set up the one-time click handler for the modal button
                $('#btnConfirmClockOut').off('click').on('click', function() {
                    const summary = $('#work_summary_input').val();
                    if (!summary || summary.trim().length < 10) {
                        alert('Please enter a meaningful work summary (min 10 characters).');
                        return;
                    }
                    
                    submitAttendanceRequest(action, summary);
                });
            } else {
                submitAttendanceRequest(action);
            }
        }

        function submitAttendanceRequest(action, summary = '') {
            $.ajax({
                url: ajaxUrl('ajax/attendance_handler'),
                type: 'POST',
                data: { 
                    action: action,
                    work_summary: summary
                },
                success: function(response) {
                    const res = typeof response === 'string' ? JSON.parse(response) : response;
                    if (res.success) {
                        location.reload();
                    } else {
                        alert(res.message);
                    }
                }
            });
        }

        // Online Status Heartbeat
        function sendHeartbeat() {
            $.ajax({
                url: ajaxUrl('ajax/heartbeat'),
                type: 'POST',
                cache: false
            });
        }
        
        // Mobile Sidebar Toggle
        window.toggleMobileSidebar = function() {
            if (typeof toggleSidebar === 'function') {
                toggleSidebar();
            } else {
                // Fallback if main.js is slow
                $('.sidebar').toggleClass('mobile-active');
                $('#mobileOverlay').toggle();
            }
        };

        // Fire immediately on load
        $(document).ready(function() {
            sendHeartbeat();
            setInterval(sendHeartbeat, 60000); // 60 seconds

            // Wrap tables for responsive scrolling
            $('.card-table').wrap('<div class="table-responsive"></div>');
        });

        function updateEmployeeStatus(val) {
            // Update Ring & Label Color
            $('#statusRing').removeClass('bg-Active bg-Busy bg-Away bg-In-Meeting bg-Offline');
            $('#statusRing').addClass('bg-' + val.replace(' ', '-'));
            
            // Update Text Label
            $('#currentStatusLabel').text(val);
            
            // Update selection in dropdown
            $('.status-option').removeClass('selected');
            $(`.status-option[data-status="${val}"]`).addClass('selected');

            $.ajax({
                url: ajaxUrl('ajax/status_handler'),
                type: 'POST',
                data: { status: val },
                success: function(res) {
                    toggleStatusDropdown();
                }
            });
        }

        function toggleStatusDropdown() {
            $('#teamsDropdown').toggleClass('active');
        }

        // Close dropdown when clicking outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.nav-user').length) {
                $('#teamsDropdown').removeClass('active');
            }
        });

        // Audio Notification
        const notifSoundUrl = '<?= BASE_URL ?>/assets/sound/notification.mp3';
        let lastSoundPlayTime = 0;

        function playNotificationSound() {
            const now = Date.now();
            if (now - lastSoundPlayTime < 2000) return;
            lastSoundPlayTime = now;

            const audio = document.getElementById('globalNotifAudio');
            if (audio) {
                audio.currentTime = 0;
                audio.play().catch(err => {
                    console.warn('Audio play failed:', err);
                    // If it fails, it is likely a browser restriction.
                    // We don't alert here to avoid spamming the user during polling.
                });
            }
        }

        function testNotificationSound() {
            const audio = document.getElementById('globalNotifAudio');
            if (audio) {
                audio.currentTime = 0;
                audio.play().then(() => {
                    alert('Sound playing! If you didn’t hear anything, check your volume or speakers.');
                }).catch(err => {
                    alert('Browser blocked the sound. Please CLICK anywhere on the page first, then try again.');
                });
            } else {
                alert('Audio element not found!');
            }
        }

        // Real-time Chat Notifications
        let lastGlobalStateId = null; // null = uninitialized (first poll)
        function checkChatNotifications() {
            $.ajax({
                url: ajaxUrl('ajax/chat_notifications'),
                type: 'GET',
                success: function(res) {
                    if (res.success) {
                        // Update unread count badge in header
                        const badge = $('.nav-chat-link .chat-badge');
                        if (res.unread_count > 0) {
                            if (badge.length) {
                                badge.text(res.unread_count);
                            } else {
                                $('.nav-chat-link').append(`<span class="chat-badge">${res.unread_count}</span>`);
                            }
                        } else {
                            badge.remove();
                        }

                        const currentStateId = res.global_state_id || 0;

                        if (lastGlobalStateId === null) {
                            // First poll — silently initialize, don't play sound
                            lastGlobalStateId = currentStateId;
                        } else if (currentStateId > lastGlobalStateId) {
                            // A genuinely new message was inserted into the database!
                            if (res.latest_message) {
                                showChatToast(res.latest_message);
                                playNotificationSound();
                            }
                            lastGlobalStateId = currentStateId;
                        }
                    }
                }
            });
        }

        function showChatToast(msg) {
            const bgHex = msg.type === 'group' ? '1e8731' : '4f46e5';
            const avatarUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(msg.sender)}&background=${bgHex}&color=fff&bold=true&rounded=false&length=1`;
            const chatUrl = '<?= url("modules/chat/employee/index.php") ?>';
            
            const toast = $(`
                <div class="chat-toast" onclick="window.location.href='${chatUrl}'">
                    <img src="${avatarUrl}" class="chat-toast-avatar">
                    <div class="chat-toast-content">
                        <div class="chat-toast-header">
                            <span class="chat-toast-name">${msg.sender}</span>
                            <span class="chat-toast-time">${msg.time}</span>
                        </div>
                        <div class="chat-toast-msg">${msg.message}</div>
                    </div>
                    <div class="chat-toast-close" onclick="event.stopPropagation(); $(this).parent().removeClass('show'); setTimeout(() => $(this).parent().remove(), 500);">
                        <i class="fas fa-times"></i>
                    </div>
                </div>
            `);
            
            $('body').append(toast);
            setTimeout(() => toast.addClass('show'), 100);
            
            // Auto-hide after 6 seconds
            setTimeout(() => {
                if (toast.hasClass('show')) {
                    toast.removeClass('show');
                    setTimeout(() => toast.remove(), 600);
                }
            }, 6000);
        }

        // --- Notification System ---
        function toggleNotifications() {
            $('#notifPanel').toggleClass('active');
            if ($('#notifPanel').hasClass('active')) {
                $('#teamsDropdown').removeClass('active'); // Close other dropdown
                fetchNotifications();
            }
        }

        function fetchNotifications() {
            $.ajax({
                url: ajaxUrl('ajax/fetch_notifications'),
                type: 'GET',
                success: function(res) {
                    if (res.success) {
                        updateNotifUI(res);
                    }
                }
            });
        }

        let lastSysNotifId = null; // null = uninitialized (first poll)

        function showSystemNotificationToast(n) {
            let icon = 'fa-info-circle';
            let bg = '#e3f2fd';
            let color = '#1565c0';
            
            if (n.title.toLowerCase().includes('approved') || n.title.toLowerCase().includes('success')) {
                icon = 'fa-check-circle'; bg = '#e8f5e9'; color = '#1e8731';
            } else if (n.title.toLowerCase().includes('rejected') || n.title.toLowerCase().includes('failed')) {
                icon = 'fa-times-circle'; bg = '#ffebee'; color = '#d32f2f';
            } else if (n.title.toLowerCase().includes('task') || n.title.toLowerCase().includes('meeting')) {
                icon = 'fa-calendar-alt'; bg = '#fff3e0'; color = '#f57c00';
            } else if (n.title.toLowerCase().includes('leave')) {
                icon = 'fa-plane-departure'; bg = '#f3e5f5'; color = '#7b1fa2';
            } else if (n.title.toLowerCase().includes('document') || n.title.toLowerCase().includes('proof')) {
                icon = 'fa-file-alt'; bg = '#e0f2f1'; color = '#00796b';
            } else if (n.title.toLowerCase().includes('resignation')) {
                icon = 'fa-user-minus'; bg = '#fbe9e7'; color = '#d84315';
            } else if (n.title.toLowerCase().includes('reimbursement')) {
                icon = 'fa-money-bill-wave'; bg = '#e8f5e9'; color = '#2e7d32';
            }

            const clickUrl = (n.link && n.link !== 'null') ? url(n.link) : '#';
            const toast = $(`
                <div class="chat-toast" style="border-left: 4px solid ${color};" onclick="markNotifRead(${n.id}, '${n.link}')">
                    <div style="width: 40px; height: 40px; border-radius: 50%; background: ${bg}; color: ${color}; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1.2rem;">
                        <i class="fas ${icon}"></i>
                    </div>
                    <div class="chat-toast-content">
                        <div class="chat-toast-header">
                            <span class="chat-toast-name">${n.title}</span>
                            <span class="chat-toast-time">Just now</span>
                        </div>
                        <div class="chat-toast-msg">${n.message}</div>
                    </div>
                    <div class="chat-toast-close" onclick="event.stopPropagation(); $(this).parent().removeClass('show'); setTimeout(() => $(this).parent().remove(), 500);">
                        <i class="fas fa-times"></i>
                    </div>
                </div>
            `);
            $('body').append(toast);
            setTimeout(() => toast.addClass('show'), 100);
            
            setTimeout(() => {
                if (toast.hasClass('show')) {
                    toast.removeClass('show');
                    setTimeout(() => toast.remove(), 600);
                }
            }, 6000);
        }

        function updateNotifUI(res) {
            const list = $('#notifList');
            list.empty();
            
            const latestNotifId = (res.notifications && res.notifications.length > 0) ? res.notifications[0].id : 0;

            if (lastSysNotifId === null) {
                // First load — silently initialize, don't play sound
                lastSysNotifId = latestNotifId;
            } else if (latestNotifId > lastSysNotifId) {
                // A genuinely new notification arrived
                playNotificationSound();
                
                // Show toast for any notification that is newer than lastSysNotifId
                if (res.notifications) {
                    res.notifications.forEach(n => {
                        if (n.id > lastSysNotifId) {
                            showSystemNotificationToast(n);
                        }
                    });
                }
                
                lastSysNotifId = latestNotifId;
            } else if (latestNotifId < lastSysNotifId) {
                // Silently update when notification is read or cleared
                lastSysNotifId = latestNotifId;
            }

            // Update Bell Badge
            if (res.unread_count > 0) {
                if ($('.bell-badge').length) {
                    $('.bell-badge').text(res.unread_count);
                } else {
                    $('.notifications').append(`<span class="bell-badge">${res.unread_count}</span>`);
                }
            } else {
                $('.bell-badge').remove();
            }

            if (res.notifications.length === 0) {
                list.append(`
                    <div class="notif-empty">
                        <i class="fas fa-bell-slash"></i>
                        <p>No notifications yet</p>
                    </div>
                `);
                return;
            }

            res.notifications.forEach(n => {
                const isUnread = n.is_read == 0;
                // Determine icon based on title or type (simplified here)
                let icon = 'fa-info-circle';
                let bg = '#e3f2fd';
                let color = '#1565c0';
                
                if (n.title.toLowerCase().includes('approved') || n.title.toLowerCase().includes('success')) {
                    icon = 'fa-check-circle'; bg = '#e8f5e9'; color = '#1e8731';
                } else if (n.title.toLowerCase().includes('rejected') || n.title.toLowerCase().includes('failed')) {
                    icon = 'fa-times-circle'; bg = '#ffebee'; color = '#d32f2f';
                } else if (n.title.toLowerCase().includes('task') || n.title.toLowerCase().includes('meeting')) {
                    icon = 'fa-calendar-alt'; bg = '#fff3e0'; color = '#f57c00';
                }

                const item = $(`
                    <div class="notif-item ${isUnread ? 'unread' : ''}" onclick="markNotifRead(${n.id}, '${n.link}')">
                        <div class="notif-icon" style="background:${bg}; color:${color};">
                            <i class="fas ${icon}"></i>
                        </div>
                        <div class="notif-content">
                            <span class="notif-title">${n.title}</span>
                            <span class="notif-msg">${n.message}</span>
                            <span class="notif-time">${formatTime(n.created_at)}</span>
                        </div>
                    </div>
                `);
                list.append(item);
            });
        }

        function markNotifRead(id, link) {
            $.ajax({
                url: ajaxUrl('ajax/mark_notification_read'),
                type: 'POST',
                data: { id: id },
                success: function() {
                    if (link && link !== 'null') {
                        window.location.href = url(link);
                    } else {
                        fetchNotifications();
                    }
                }
            });
        }

        function markAllRead() {
            $.ajax({
                url: ajaxUrl('ajax/mark_notification_read'),
                type: 'POST',
                data: { id: 'all' },
                success: function() {
                    fetchNotifications();
                }
            });
        }

        function clearAllNotifications() {
            if(confirm('Are you sure you want to clear all notifications?')) {
                $.ajax({
                    url: ajaxUrl('ajax/clear_notifications'),
                    type: 'POST',
                    success: function(res) {
                        if (res.success) {
                            fetchNotifications();
                        } else {
                            alert(res.message || 'Failed to clear notifications');
                        }
                    }
                });
            }
        }

        function formatTime(dateStr) {
            const date = new Date(dateStr);
            const now = new Date();
            const diff = (now - date) / 1000;
            
            if (diff < 60) return 'Just now';
            if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
            if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
            return date.toLocaleDateString();
        }

        $(document).ready(function() {
            setInterval(checkChatNotifications, 5000); 
            setInterval(fetchNotifications, 10000); // Check notifications every 10s
            fetchNotifications(); // Initial check
        });

        // Unregister Service Worker for development to avoid cache/fetch issues
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistrations().then(function(registrations) {
                for(let registration of registrations) {
                    registration.unregister();
                }
            });
        }

        // --- Smart Idle Detection (Heartbeat & Gap System) ---
        <?php 
        $clockInTimestamp = 0;
        $isShiftActive = false;
        if (isEmployeeLoggedIn() && $global_today_att && !empty($global_today_att['clock_in']) && empty($global_today_att['clock_out'])) {
            $clockInTimestamp = strtotime(date('Y-m-d') . ' ' . $global_today_att['clock_in']);
            $isShiftActive = true;
        }
        ?>
        const IS_SHIFT_ACTIVE = <?= $isShiftActive ? 'true' : 'false' ?>;
        const CLOCK_IN_TIME = <?= $clockInTimestamp ?>; // Unix timestamp in seconds

        let idleTime = 0;
        const IDLE_LIMIT = 3600; // 1 Hour Safety Net (For developers working in IDEs)
        const GAP_LIMIT = 900;   // 15 Minutes (Detection threshold for closed browsers)
        let isUserIdle = false;

        function checkAndRecordGap() {
            if (!IS_SHIFT_ACTIVE) return;
            
            const lastSeen = localStorage.getItem('lastSeenTime');
            const now = Math.floor(Date.now() / 1000);
            
            if (!lastSeen) {
                localStorage.setItem('lastSeenTime', now);
                localStorage.setItem('lastActivityTime', now);
                return;
            }
            
            const adjustedLastSeen = Math.max(parseInt(lastSeen) || 0, CLOCK_IN_TIME);
            const gap = Math.max(0, now - adjustedLastSeen);
            
            // Use GAP_LIMIT (15 mins) for detecting absences when tab was closed
            if (gap > GAP_LIMIT) {
                localStorage.setItem('lastSeenTime', now);
                const gapMins = Math.floor(gap / 60);
                if (gapMins > 0) {
                    $.ajax({ 
                        url: ajaxUrl('ajax/idle_handler'), 
                        type: 'POST', 
                        data: { minutes: gapMins }
                    });
                }
            } else {
                localStorage.setItem('lastSeenTime', now);
            }
        }

        function resetIdleTimer() {
            if (!IS_SHIFT_ACTIVE) return;
            const now = Math.floor(Date.now() / 1000);
            localStorage.setItem('lastActivityTime', now);
            
            checkAndRecordGap(); // Detects if they just came back after closing browser
            
            if (isUserIdle) {
                isUserIdle = false;
                updateEmployeeStatus('Active');
            }
        }

        // Reset on ANY activity within the HRM tab
        $(document).on('mousemove keypress mousedown touchstart scroll', resetIdleTimer);
        $(window).on('focus', resetIdleTimer);

        window.addEventListener('storage', function(e) {
            if (e.key === 'lastActivityTime') {
                if (isUserIdle) isUserIdle = false;
            }
        });

        // 15-Second Heartbeat
        setInterval(function() {
            if (!IS_SHIFT_ACTIVE) return;
            
            const lastActive = parseInt(localStorage.getItem('lastActivityTime')) || 0;
            const now = Math.floor(Date.now() / 1000);
            
            // Only update heartbeat if they've touched the HRM tab in the last hour
            if (now - lastActive < IDLE_LIMIT) {
                localStorage.setItem('lastSeenTime', now);
            }
        }, 15000);

        // 1-Hour physical inactivity check (The Safety Net)
        setInterval(function() {
            if (!IS_SHIFT_ACTIVE) return;
            
            const lastActive = parseInt(localStorage.getItem('lastActivityTime')) || 0;
            const now = Math.floor(Date.now() / 1000);
            const secondsSinceLastActive = now - lastActive;
            
            // Mark Away after 1 hour of zero activity in HRM tab
            if (secondsSinceLastActive >= IDLE_LIMIT) {
                if (!isUserIdle) {
                    isUserIdle = true;
                    updateEmployeeStatus('Away');
                }
            }
        }, 10000);

        // Tab Visibility Tracking
        document.addEventListener('visibilitychange', function() {
            if (!IS_SHIFT_ACTIVE) return;
            if (document.hidden) {
                console.log('Tab hidden');
            } else {
                resetIdleTimer();
            }
        });

        // --- NEW: Robust 60-Second Background Heartbeat ---
        // This ensures the 1-minute increments are sent for AWAY status or HIDDEN tabs
        setInterval(function() {
            if (!IS_SHIFT_ACTIVE) return;
            
            const currentStatus = $('#currentStatusLabel').text().trim();
            const isTabHidden = document.hidden;
            
            // If they are manually Away/Offline OR the tab is hidden, send the 1-minute idle increment
            if (currentStatus !== 'Active' || isTabHidden) {
                $.ajax({
                    url: ajaxUrl('ajax/idle_handler'),
                    type: 'POST',
                    data: { minutes: 1 },
                    success: function(res) {
                        console.log('Idle Heartbeat Sent:', res);
                    }
                });
            }
        }, 60000); // Every 1 minute


        // Close dropdowns when clicking outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.nav-user').length) {
                $('#teamsDropdown').removeClass('active');
            }
            if (!$(e.target).closest('.notifications').length && !$(e.target).closest('.notifications-panel').length) {
                $('#notifPanel').removeClass('active');
            }
        });
    </script>
    <style>
        .chat-badge {
            position: absolute; top: -5px; right: -5px; background: #d93025; color: white; 
            font-size: 0.65rem; padding: 2px 5px; border-radius: 50%; min-width: 18px; 
            text-align: center; font-weight: bold; border: 2px solid #fff; 
            box-shadow: 0 2px 5px rgba(217, 48, 37, 0.3);
        }
        .chat-toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 320px;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(15px) saturate(180%);
            -webkit-backdrop-filter: blur(15px) saturate(180%);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.12), 0 5px 15px rgba(0,0,0,0.05);
            border: 1px solid rgba(255,255,255,0.4);
            z-index: 99999;
            display: flex;
            gap: 15px;
            padding: 16px;
            cursor: pointer;
            transform: translateX(120%);
            transition: all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
            user-select: none;
        }
        .chat-toast.show {
            transform: translateX(0);
        }
        .chat-toast:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.95);
        }
        .chat-toast-avatar {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            object-fit: cover;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .chat-toast-content {
            flex: 1;
            min-width: 0;
        }
        .chat-toast-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 4px;
        }
        .chat-toast-name {
            font-size: 0.9rem;
            font-weight: 800;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .chat-toast-time {
            font-size: 0.7rem;
            color: #94a3b8;
            font-weight: 600;
        }
        .chat-toast-msg {
            font-size: 0.82rem;
            color: #475569;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .chat-toast-close {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
            font-size: 0.8rem;
            opacity: 0;
            transition: opacity 0.2s;
        }
        .chat-toast:hover .chat-toast-close {
            opacity: 1;
        }
        .chat-toast-close:hover {
            background: #f1f5f9;
            color: #ef4444;
        }
    </style>
</head>
<body>
    <!-- Audio element for notifications -->
    <audio id="globalNotifAudio" preload="auto">
        <source src="<?= url('assets/sound/notification.mp3') ?>" type="audio/mpeg">
    </audio>
    
    <!-- Mobile Sidebar Overlay -->
    <div id="mobileOverlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:999;" onclick="toggleMobileSidebar()"></div>
    
    <div class="wrapper">
<?php include_once 'sidebar.php'; ?>
        <div class="main-content">
            <nav class="navbar">
                <div style="display:flex; align-items:center; gap:15px; flex: 1;">
                    <button class="mobile-toggle" onclick="toggleMobileSidebar()" style="display:none; background:none; border:none; font-size:1.5rem; cursor:pointer; color:var(--dark-brown);">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="nav-search" style="flex:1; max-width:300px;">
                        <i class="fas fa-search" style="position: absolute; left: 15px; top: 12px; color: #999;"></i>
                        <input type="text" placeholder="Search...">
                    </div>
                </div>

                <?php 
                $is_emp_logged = isEmployeeLoggedIn();
                $uri_hdr = $_SERVER['REQUEST_URI'];
                $is_admin_hdr = isAdminLoggedIn();
                // Strictly employee view: URL has /employee/ but is NOT an admin-accessible shared module
                $is_emp_view = strpos($uri_hdr, '/employee/') !== false && !$is_admin_hdr;
                
                if ($is_emp_logged && ($is_emp_view || !$is_admin_hdr)): 
                ?>
                <div class="nav-attendance">
                    <?php if (!$global_today_att || empty($global_today_att['clock_in'])): ?>
                        <button class="btn-attendance" onclick="globalAttendanceAction('ClockIn')">
                            <i class="fas fa-sign-in-alt"></i>
                            <span>PUNCH IN</span>
                        </button>
                    <?php elseif ($global_today_att && empty($global_today_att['clock_out'])): ?>
                        <button class="btn-attendance active" onclick="globalAttendanceAction('ClockOut')">
                            <span class="timer-val" id="globalWorkTimer">00:00:00</span>
                            <span style="opacity: 0.6; margin: 0 2px;">|</span>
                            <span>PUNCH OUT</span>
                        </button>
                        <script>
                            (function() {
                                <?php
                                $combined = date('Y-m-d') . ' ' . $global_today_att['clock_in'];
                                $ts = strtotime($combined) * 1000;
                                ?>
                                const clockInTime = <?= $ts ?>;
                                function updateGlobalTimer() {
                                    const now = new Date().getTime();
                                    const diff = now - clockInTime;
                                    if (diff < 0) return;
                                    const h = Math.floor(diff / 3600000);
                                    const m = Math.floor((diff % 3600000) / 60000);
                                    const s = Math.floor((diff % 60000) / 1000);
                                    const display = [h,m,s].map(v => v.toString().padStart(2, '0')).join(':');
                                    const el = document.getElementById('globalWorkTimer');
                                    if (el) el.innerText = display;
                                }
                                updateGlobalTimer();
                                setInterval(updateGlobalTimer, 1000);
                            })();
                        </script>
                    <?php else: ?>
                        <div class="btn-attendance" style="background: #e8f5e9; color: #1e8731; border-color: #c8e6c9; cursor: default;">
                            <i class="fas fa-check-circle"></i>
                            <span>SHIFT COMPLETED</span>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="nav-user">
                    <?php
                    $chat_unread = 0;
                    $chat_url = url('modules/chat/employee/index.php');
                    
                    try {
                        if (isAdminLoggedIn()) {
                            // Chat system treats admin as user_id = 1 in messages table
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = 1 AND is_read = 0");
                            $stmt->execute();
                            $chat_unread = $stmt->fetchColumn();
                        } elseif (isEmployeeLoggedIn()) {
                            $curr_id = $_SESSION['emp_id'] ?? 0;
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
                            $stmt->execute([$curr_id]);
                            $chat_unread = $stmt->fetchColumn();
                        }
                    } catch (Exception $e) {
                        // Silently fail to prevent dashboard crash
                        $chat_unread = 0;
                    }
                    ?>
                    <a href="<?= $chat_url ?>" class="nav-chat-link" style="margin-right: 15px; position: relative; display: flex; align-items: center; gap: 8px; padding: 6px 15px; background: #f0f7ff; color: #1565c0; border-radius: 50px; text-decoration: none; font-weight: 600; font-size: 0.85rem; transition: all 0.3s ease; border: 1.5px solid #d0e3ff;">
                        <i class="fas fa-comments" style="font-size: 1.1rem;"></i>
                        <span class="nav-chat-text">Team Chat</span>
                        <?php if ($chat_unread > 0): ?>
                        <span class="chat-badge">
                            <?= (int)$chat_unread ?>
                        </span>
                        <?php endif; ?>
                    </a>

                    <style>
                        .nav-chat-link:hover {
                            background: #e1efff;
                            transform: translateY(-1px);
                            box-shadow: 0 4px 10px rgba(21, 101, 192, 0.1);
                        }
                    </style>

                    <?php 
                    $uri_h = $_SERVER['REQUEST_URI'];
                    $is_admin_h = isAdminLoggedIn();
                    $is_employee_page_h = strpos($uri_h, '/employee/') !== false && !$is_admin_h;

                    // Fetch user data and status based on role
                    if ($is_admin_h) {
                        $admin = getAdminData();
                        $user_name = $admin['full_name'] ?? 'Karthick';
                        $user_email = $admin['username'] ?? 'admin';
                        $current_status = (!empty($admin['current_status'])) ? $admin['current_status'] : 'Active';
                        $avatar_name = $user_name;
                    } else {
                        $emp = getEmployeeData();
                        $user_name = $emp['first_name'] . ' ' . $emp['last_name'];
                        $user_email = $emp['email'];
                        $current_status = $current_emp_status; // from employee logic at top
                        $avatar_name = $user_name;
                    }
                    $status_class = str_replace(' ', '-', $current_status);
                    ?>

                    <a href="mailto:<?= sanitize($user_email) ?>" style="margin-right: 15px; color: #666; font-size: 1.2rem; text-decoration: none; transition: color 0.3s;" onmouseover="this.style.color='#1e8731'" onmouseout="this.style.color='#666'" title="Email">
                        <i class="far fa-envelope"></i>
                    </a>

                    <div class="notifications" style="margin-right: 15px; position: relative; cursor: pointer;" onclick="toggleNotifications()">
                        <i class="far fa-bell" style="font-size: 1.2rem; color: #666;"></i>
                        <!-- Notifications Panel -->
                        <div class="notifications-panel" id="notifPanel" onclick="event.stopPropagation()">
                            <div class="notif-header">
                                <h3>Notifications</h3>
                                <div>
                                    <span class="mark-all" onclick="markAllRead()">Mark all as read</span>
                                    <span class="clear-all" onclick="clearAllNotifications()">Clear All</span>
                                </div>
                            </div>
                            <div class="notif-list" id="notifList">
                                <!-- Ajax Load -->
                            </div>
                        </div>
                    </div>
                    
                        <div class="user-profile-trigger" onclick="toggleStatusDropdown()">
                            <div class="profile-image-container">
                                <img src="https://ui-avatars.com/api/?name=<?= urlencode($avatar_name) ?>&background=1e8731&color=fff" alt="User">
                                <div id="statusRing" class="status-ring bg-<?= $status_class ?>"></div>
                            </div>
                            <div class="user-info">
                                <span style="font-weight: 600; font-size: 0.9rem;"><?= sanitize($user_name) ?></span>
                                <div style="display:flex; align-items:center; gap:4px;">
                                    <p style="font-size: 0.75rem; color: #888;" id="currentStatusLabel"><?= $current_status ?></p>
                                    <i class="fas fa-chevron-down" style="font-size: 0.6rem; color: #aaa;"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Teams-Style Dropdown -->
                        <div class="teams-dropdown" id="teamsDropdown">
                            <div class="dropdown-header">
                                <img src="https://ui-avatars.com/api/?name=<?= urlencode($avatar_name) ?>&background=1e8731&color=fff&size=45" style="width:45px; height:45px; border-radius:50%;">
                                <div>
                                    <h4><?= sanitize($user_name) ?></h4>
                                    <p><?= sanitize($user_email) ?></p>
                                </div>
                            </div>
                            
                            <div class="status-option <?= $current_status === 'Active' ? 'selected' : '' ?>" data-status="Active" onclick="updateEmployeeStatus('Active')">
                                <i class="fas fa-check-circle" style="color: #2ecc71;"></i>
                                <span>Active</span>
                            </div>
                            <div class="status-option <?= $current_status === 'Busy' ? 'selected' : '' ?>" data-status="Busy" onclick="updateEmployeeStatus('Busy')">
                                <i class="fas fa-minus-circle" style="color: #e74c3c;"></i>
                                <span>Busy</span>
                            </div>
                            <div class="status-option <?= $current_status === 'In Meeting' ? 'selected' : '' ?>" data-status="In Meeting" onclick="updateEmployeeStatus('In Meeting')">
                                <i class="fas fa-video" style="color: #9b59b6;"></i>
                                <span>In Meeting</span>
                            </div>
                            <div class="status-option <?= $current_status === 'Away' ? 'selected' : '' ?>" data-status="Away" onclick="updateEmployeeStatus('Away')">
                                <i class="fas fa-clock" style="color: #f1c40f;"></i>
                                <span>Away</span>
                            </div>
                            <div class="status-option <?= $current_status === 'Offline' ? 'selected' : '' ?>" data-status="Offline" onclick="updateEmployeeStatus('Offline')">
                                <i class="fas fa-moon" style="color: #95a5a6;"></i>
                                <span>Offline</span>
                            </div>
                        </div>
                </div>
            </nav>
            <div class="content-wrapper">
