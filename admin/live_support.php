<?php
session_start();
require_once __DIR__ . '/../config/config.php';

if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header('Location: /pages/login.php');
    exit();
}

$active_menu = 'live_support';
$adminName = $_SESSION['display_name'] ?? 'Super Admin';
$adminId = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="th">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>ศูนย์บริการแชทสด (Live Support) - วนวรรณ Admin</title>
        <?php require __DIR__ . '/../components/head_styles.php'; ?>

        <link rel="stylesheet" href="/assets/css/layouts/admin-sidebar.css?v=<?= filemtime(__DIR__ . '/../assets/css/layouts/admin-sidebar.css') ?>">
        <style>
            body {
                background-color: #f4f6f8;
                margin: 0;
                padding: 0;
                display: flex;
                min-height: 100vh;
                font-family:
                    "Prompt",
                    -apple-system,
                    BlinkMacSystemFont,
                    sans-serif;
            }

            .admin-main-wrap {
                margin-left: 260px;
                flex: 1;
                display: flex;
                flex-direction: column;
                height: 100vh;
                overflow: hidden;
            }

            .support-container {
                display: grid;
                grid-template-columns: 360px 1fr;
                height: 100%;
                overflow: hidden;
                background: #ffffff;
            }

            /* Left Panel - Queue & Sessions List */
            .queue-panel {
                border-right: 1px solid #e0e6ed;
                display: flex;
                flex-direction: column;
                background: #ffffff;
                height: 100vh;
                max-height: 100vh;
                overflow: hidden;
            }

            .panel-header {
                padding: 20px;
                border-bottom: 1px solid #eef2f5;
                background: #fafbfc;
            }

            .panel-title {
                margin: 0 0 10px;
                font-size: 18px;
                font-weight: 700;
                color: #1a202c;
                display: flex;
                align-items: center;
                justify-content: space-between;
            }

            .status-badge-count {
                background: #94a3b8;
                color: #fff;
                font-size: 11px;
                padding: 2px 8px;
                border-radius: 12px;
                font-weight: 700;
                transition: all 0.3s ease;
            }

            .status-badge-count.has-queue {
                background: #e53935;
                animation: queuePulse 2s infinite;
            }

            @keyframes queuePulse {
                0% {
                    transform: scale(1);
                    box-shadow: 0 0 0 0 rgba(229, 57, 53, 0.7);
                }
                70% {
                    transform: scale(1.06);
                    box-shadow: 0 0 0 8px rgba(229, 57, 53, 0);
                }
                100% {
                    transform: scale(1);
                    box-shadow: 0 0 0 0 rgba(229, 57, 53, 0);
                }
            }

            .filter-tabs {
                display: flex;
                gap: 6px;
                background: #eef2f6;
                padding: 4px;
                border-radius: 10px;
            }

            .filter-tab {
                flex: 1;
                padding: 7px 4px;
                text-align: center;
                font-size: 12px;
                font-weight: 600;
                color: #5a6a85;
                background: none;
                border: none;
                border-radius: 7px;
                cursor: pointer;
                transition: all 0.2s;
                position: relative;
            }

            .filter-tab.has-queue-highlight {
                color: #c2410c;
                background: #fff7ed;
                font-weight: 700;
                border: 1px dashed #fb923c;
            }

            .filter-tab.active {
                background: #ffffff;
                color: #1b5e20;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
            }

            .session-list {
                flex: 1;
                min-height: 0;
                overflow-y: auto;
                padding: 10px;
                display: flex;
                flex-direction: column;
                gap: 8px;
            }

            .session-card {
                padding: 14px;
                border-radius: 12px;
                border: 1px solid #edf2f7;
                background: #ffffff;
                cursor: pointer;
                transition: all 0.2s;
                position: relative;
            }

            .session-card:hover {
                border-color: #cbd5e1;
                background: #f8fafc;
                transform: translateY(-1px);
            }

            .session-card.active {
                border-color: #4caf50;
                background: #f1f8f3;
                box-shadow: 0 4px 12px rgba(76, 175, 80, 0.12);
            }

            .session-card.queued-card {
                border-left: 4px solid #ff9800;
            }

            .session-card.closed-card {
                border-left: 4px solid #94a3b8;
                opacity: 0.85;
            }

            .status-pill {
                font-size: 10px;
                padding: 2px 7px;
                border-radius: 10px;
                font-weight: 700;
            }
            .pill-closed {
                background: #f1f5f9;
                color: #64748b;
            }
            .pill-bot {
                background: #f0fdf4;
                color: #166534;
            }
            .pill-queued {
                background: #fff7ed;
                color: #c2410c;
            }
            .pill-active {
                background: #eff6ff;
                color: #1d4ed8;
            }

            .card-top {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 6px;
            }

            .card-name {
                font-size: 14px;
                font-weight: 700;
                color: #1e293b;
                display: flex;
                align-items: center;
            }

            .queue-rank-badge {
                background: #ea580c;
                color: #ffffff;
                font-size: 11px;
                font-weight: 800;
                padding: 2px 7px;
                border-radius: 10px;
                margin-right: 6px;
                display: inline-flex;
                align-items: center;
                letter-spacing: 0.3px;
                box-shadow: 0 1px 3px rgba(234, 88, 12, 0.25);
                flex-shrink: 0;
            }

            .card-role-tag {
                font-size: 10px;
                padding: 2px 6px;
                border-radius: 4px;
                font-weight: 600;
                text-transform: uppercase;
            }
            .role-reader {
                background: #e0f2fe;
                color: #0369a1;
            }
            .role-shop_admin {
                background: #fef3c7;
                color: #b45309;
            }
            .role-publisher_admin {
                background: #fce7f3;
                color: #be185d;
            }
            .role-guest {
                background: #f1f5f9;
                color: #64748b;
            }

            .card-snippet {
                font-size: 12px;
                color: #64748b;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                margin-bottom: 6px;
            }

            .card-bottom {
                display: flex;
                justify-content: space-between;
                align-items: center;
                font-size: 11px;
                color: #94a3b8;
            }

            .card-assigned {
                color: #059669;
                font-weight: 600;
            }

            .wait-pill {
                background: #fff7ed;
                color: #c2410c;
                padding: 2px 6px;
                border-radius: 4px;
                font-weight: 600;
            }

            /* Right Panel - Chat Stream */
            .chat-panel {
                display: flex;
                flex-direction: column;
                height: 100vh;
                max-height: 100vh;
                background: #f8fafc;
                overflow: hidden;
            }

            .chat-topbar {
                padding: 16px 24px;
                background: #ffffff;
                border-bottom: 1px solid #e2e8f0;
                display: flex;
                align-items: center;
                justify-content: space-between;
            }

            .user-headline {
                display: flex;
                align-items: center;
                gap: 12px;
            }

            .user-avatar-circle {
                width: 44px;
                height: 44px;
                border-radius: 50%;
                background: linear-gradient(135deg, #1b5e20, #43a047);
                color: #ffffff;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 18px;
                font-weight: 700;
            }

            .user-title-group h2 {
                margin: 0;
                font-size: 16px;
                font-weight: 700;
                color: #0f172a;
            }

            .user-title-group p {
                margin: 2px 0 0;
                font-size: 12px;
                color: #64748b;
            }

            .topbar-actions {
                display: flex;
                align-items: center;
                gap: 10px;
            }

            .btn-claim {
                background: linear-gradient(135deg, #2e7d32, #43a047);
                color: #ffffff;
                border: none;
                padding: 9px 18px;
                border-radius: 8px;
                font-size: 13px;
                font-weight: 600;
                cursor: pointer;
                box-shadow: 0 2px 8px rgba(46, 125, 50, 0.25);
                display: flex;
                align-items: center;
                gap: 6px;
                transition: all 0.2s;
            }
            .btn-claim:hover {
                transform: translateY(-1px);
                box-shadow: 0 4px 12px rgba(46, 125, 50, 0.35);
            }

            .btn-ask-close {
                background: #fff7ed;
                color: #c2410c;
                border: 1px solid #fed7aa;
                padding: 8px 16px;
                border-radius: 8px;
                font-size: 13px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s;
            }
            .btn-ask-close:hover {
                background: #ffedd5;
            }
            .btn-ask-close:disabled {
                opacity: 0.5;
                cursor: not-allowed;
            }

            .btn-close-chat {
                background: #ffffff;
                color: #dc2626;
                border: 1px solid #fecaca;
                padding: 8px 16px;
                border-radius: 8px;
                font-size: 13px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s;
            }
            .btn-close-chat:hover {
                background: #fee2e2;
            }

            .btn-audit-logs {
                background: #f8fafc;
                color: #475569;
                border: 1px solid #cbd5e1;
                padding: 8px 16px;
                border-radius: 8px;
                font-size: 13px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s;
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }
            .btn-audit-logs:hover {
                background: #f1f5f9;
                color: #0f172a;
                border-color: #94a3b8;
            }

            /* Audit Logs Modal */
            .audit-modal-backdrop {
                position: fixed;
                inset: 0;
                background: rgba(15, 23, 42, 0.45);
                backdrop-filter: blur(4px);
                z-index: 9999;
                display: none;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .audit-modal-box {
                background: #ffffff;
                width: 100%;
                max-width: 680px;
                max-height: 85vh;
                border-radius: 16px;
                box-shadow:
                    0 20px 25px -5px rgba(0, 0, 0, 0.1),
                    0 8px 10px -6px rgba(0, 0, 0, 0.1);
                display: flex;
                flex-direction: column;
                overflow: hidden;
                animation: modalFadeIn 0.2s ease-out;
            }
            @keyframes modalFadeIn {
                from {
                    opacity: 0;
                    transform: scale(0.97);
                }
                to {
                    opacity: 1;
                    transform: scale(1);
                }
            }
            .audit-modal-header {
                padding: 18px 24px;
                border-bottom: 1px solid #e2e8f0;
                display: flex;
                align-items: center;
                justify-content: space-between;
            }
            .audit-modal-header h3 {
                margin: 0;
                font-size: 16px;
                color: #0f172a;
                font-weight: 700;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .audit-modal-close {
                background: none;
                border: none;
                font-size: 20px;
                cursor: pointer;
                color: #94a3b8;
                padding: 4px;
                border-radius: 6px;
                transition: all 0.2s;
            }
            .audit-modal-close:hover {
                background: #f1f5f9;
                color: #334155;
            }
            .audit-modal-body {
                padding: 20px 24px;
                overflow-y: auto;
                flex: 1;
            }
            .audit-timeline {
                display: flex;
                flex-direction: column;
                gap: 16px;
                position: relative;
            }
            .audit-item {
                display: flex;
                gap: 14px;
                position: relative;
            }
            .audit-item-dot {
                width: 12px;
                height: 12px;
                border-radius: 50%;
                background: #0284c7;
                margin-top: 5px;
                flex-shrink: 0;
                box-shadow: 0 0 0 3px #e0f2fe;
            }
            .audit-item.claim .audit-item-dot {
                background: #0284c7;
                box-shadow: 0 0 0 3px #e0f2fe;
            }
            .audit-item.reply .audit-item-dot {
                background: #10b981;
                box-shadow: 0 0 0 3px #d1fae5;
            }
            .audit-item.close .audit-item-dot {
                background: #64748b;
                box-shadow: 0 0 0 3px #f1f5f9;
            }
            .audit-item-content {
                flex: 1;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                padding: 10px 14px;
            }
            .audit-item-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 4px;
            }
            .audit-item-author {
                font-weight: 700;
                font-size: 13px;
                color: #1e293b;
                display: flex;
                align-items: center;
                flex-wrap: wrap;
                gap: 4px;
            }
            .audit-item-time {
                font-size: 11px;
                color: #94a3b8;
            }
            .audit-item-desc {
                font-size: 13px;
                color: #475569;
                line-height: 1.4;
            }
            .audit-modal-footer {
                padding: 14px 24px;
                border-top: 1px solid #e2e8f0;
                background: #f8fafc;
                display: flex;
                align-items: center;
                justify-content: space-between;
            }
            .audit-modal-link {
                font-size: 13px;
                color: #0284c7;
                text-decoration: none;
                font-weight: 600;
            }
            .audit-modal-link:hover {
                text-decoration: underline;
            }

            /* Auto-close countdown banner */
            .autoclose-banner {
                background: linear-gradient(135deg, #fff7ed, #ffedd5);
                border: 1px solid #fed7aa;
                color: #9a3412;
                padding: 10px 20px;
                font-size: 13px;
                font-weight: 600;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                animation: slideDown 0.3s ease;
            }
            @keyframes slideDown {
                from {
                    opacity: 0;
                    transform: translateY(-8px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            .autoclose-cancel {
                background: #ffffff;
                border: 1px solid #fdba74;
                color: #9a3412;
                padding: 4px 12px;
                border-radius: 6px;
                font-size: 12px;
                font-weight: 600;
                cursor: pointer;
            }
            .autoclose-cancel:hover {
                background: #fff7ed;
            }

            /* Message Stream */
            .chat-stream {
                flex: 1;
                min-height: 0;
                overflow-y: auto;
                padding: 24px;
                display: flex;
                flex-direction: column;
                gap: 14px;
            }

            .empty-chat-state {
                margin: auto;
                text-align: center;
                color: #94a3b8;
            }
            .empty-chat-state svg {
                width: 64px;
                height: 64px;
                stroke: #cbd5e1;
                margin-bottom: 12px;
            }

            .stream-bubble {
                max-width: 75%;
                display: flex;
                flex-direction: column;
                animation: fadeIn 0.2s ease;
            }
            @keyframes fadeIn {
                from {
                    opacity: 0;
                    transform: translateY(4px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            .stream-bubble.user {
                align-self: flex-start;
            }
            .stream-bubble.user .bubble-box {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                color: #1e293b;
                border-radius: 16px;
                border-bottom-left-radius: 4px;
                padding: 12px 16px;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
            }

            .stream-bubble.admin {
                align-self: flex-end;
            }
            .stream-bubble.admin .bubble-box {
                background: linear-gradient(135deg, #1e3a8a, #2563eb);
                color: #ffffff;
                border-radius: 16px;
                border-bottom-right-radius: 4px;
                padding: 12px 16px;
                box-shadow: 0 4px 14px rgba(37, 99, 235, 0.25);
            }
            .stream-bubble.admin .bubble-author {
                text-align: right;
                color: #1e40af;
            }
            .stream-bubble.admin .bubble-time {
                text-align: right;
            }

            .stream-bubble.bot {
                align-self: flex-start;
            }
            .stream-bubble.bot .bubble-box {
                background: #f0fdf4;
                border: 1px solid #bbf7d0;
                color: #166534;
                border-radius: 16px;
                border-bottom-left-radius: 4px;
                padding: 12px 16px;
            }

            .stream-bubble.system {
                align-self: center;
                max-width: 85%;
            }
            .stream-bubble.system .bubble-box {
                background: #fffbeb;
                border: 1px solid #fde68a;
                color: #92400e;
                border-radius: 12px;
                font-size: 12.5px;
                text-align: center;
                padding: 8px 16px;
            }

            .bubble-author {
                font-size: 11px;
                font-weight: 700;
                margin-bottom: 4px;
                display: flex;
                align-items: center;
                gap: 4px;
            }
            .bubble-box {
                font-size: 14px;
                line-height: 1.5;
                white-space: pre-line;
                word-break: break-word;
            }
            .bubble-time {
                font-size: 10px;
                color: #94a3b8;
                margin-top: 3px;
            }

            /* Message Composer */
            .chat-bottombar {
                padding: 16px 24px;
                background: #ffffff;
                border-top: 1px solid #e2e8f0;
            }

            .composer-form {
                display: flex;
                gap: 12px;
            }

            .composer-input {
                flex: 1;
                padding: 12px 18px;
                border: 1.5px solid #cbd5e1;
                border-radius: 12px;
                font-size: 14px;
                outline: none;
                transition: all 0.2s;
                font-family: inherit;
            }
            .composer-input:focus {
                border-color: #2563eb;
                box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
            }

            .composer-btn {
                background: linear-gradient(135deg, #1e3a8a, #2563eb);
                color: #ffffff;
                border: none;
                padding: 0 24px;
                border-radius: 12px;
                font-weight: 600;
                font-size: 14px;
                cursor: pointer;
                box-shadow: 0 2px 8px rgba(37, 99, 235, 0.2);
                transition: all 0.2s;
            }
            .composer-btn:hover {
                transform: translateY(-1px);
                box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
            }
            .composer-btn:disabled {
                background: #94a3b8;
                cursor: not-allowed;
                transform: none;
                box-shadow: none;
            }

            .composer-meta {
                font-size: 11px;
                color: #64748b;
                margin-top: 8px;
                display: flex;
                align-items: center;
                gap: 6px;
            }
        </style>
    </head>
    <body>
        <?php include __DIR__ . '/../components/admin_sidebar.php'; ?>

        <main class="admin-main-wrap">
            <div class="support-container">
                <!-- Left Column: Queue & Active Sessions -->
                <aside class="queue-panel">
                    <div class="panel-header">
                        <div class="panel-title">
                    <span>🛎️ ศูนย์ Live Support</span>
                    <span class="status-badge-count" id="queue-badge-count">0 คิว</span>
                        </div>
                        <div class="filter-tabs">
                    <button class="filter-tab active" data-tab="queued" onclick="switchTab('queued')">
                        รอคิว (<span id="tab-cnt-queued">0</span>)
                    </button>
                    <button class="filter-tab" data-tab="active" onclick="switchTab('active')">
                        สนทนา (<span id="tab-cnt-active">0</span>)
                    </button>
                    <button class="filter-tab" data-tab="bot" onclick="switchTab('bot')">
                        ประวัติแชท (<span id="tab-cnt-bot">0</span>)
                    </button>
                        </div>
                    </div>
                    <div class="session-list" id="session-list-container">
                        <div style="text-align: center; color: #94a3b8; padding: 40px 10px; font-size: 13px;">
                    กำลังโหลดรายการ...
                </div>
                    </div>
                </aside>
                <!-- Right Column: Active Conversation Stream -->
                <section class="chat-panel">
                    <div class="chat-topbar">
                        <div class="user-headline" id="chat-user-headline">
                            <div class="user-avatar-circle" id="chat-avatar">?</div>
                            <div class="user-title-group">
                                <h2 id="chat-user-name">กรุณาเลือกการสนทนาจากแถบด้านซ้าย</h2>
                                <p id="chat-user-sub">พร้อมให้คำปรึกษาและช่วยเหลือแบบเรียลไทม์</p>
                            </div>
                        </div>
                        <div class="topbar-actions" id="chat-topbar-actions" style="display: none;">
                    <button class="btn-audit-logs" id="btn-audit-logs" onclick="toggleAuditModal()" title="ตรวจสอบประวัติการทำรายการและแอดมินที่ตอบสนทนานี้">
                        📜 ประวัติการดูแล
                    </button>
                    <button class="btn-claim" id="btn-claim-chat" onclick="claimCurrentSession()">
                        <span>⚡</span> รับเรื่อง / เข้าร่วมสนทนา
                    </button>
                    <button class="btn-ask-close" id="btn-ask-close" onclick="askBeforeClose()">
                        💬 ถามก่อนปิด
                    </button>
                    <button class="btn-close-chat" id="btn-close-chat" onclick="closeCurrentSession()">
                        ✕ จบการสนทนา
                    </button>
                        </div>
                    </div>
                    <div class="chat-stream" id="chat-stream">
                        <div class="empty-chat-state">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                            <p>เลือกคิวหรือผู้ใช้งานจากรายการด้านซ้ายเพื่อเริ่มสนทนา</p>
                        </div>
                    </div>
                    <div class="chat-bottombar" id="chat-composer-wrap">
                        <form class="composer-form" onsubmit="event.preventDefault(); sendAdminMessage();">
                    <input type="text" id="composer-text" class="composer-input" placeholder="กรุณาเลือกการสนทนาจากด้านซ้ายก่อน..." autocomplete="off" disabled>
                    <button type="submit" id="composer-btn" class="composer-btn" disabled>
                        ส่งข้อความ
                    </button>
                        </form>
                        <div class="composer-meta">
                    <span>🛡️ กำลังตอบกลับในนาม Super Admin:</span>
                    <strong><?= htmlspecialchars($adminName) ?></strong>
                        </div>
                    </div>
                </section>
            </div>
        </main>
        <!-- Audit Logs Modal -->
        <div class="audit-modal-backdrop" id="audit-modal-backdrop" onclick="if(event.target === this) toggleAuditModal();">
            <div class="audit-modal-box">
                <div class="audit-modal-header">
                    <h3>📜 ประวัติการดูแลและตรวจสอบย้อนหลัง (Audit Trail)</h3>
                    <button class="audit-modal-close" onclick="toggleAuditModal()">✕</button>
                </div>
                <div class="audit-modal-body" id="audit-modal-body">
                    <div style="text-align: center; color: #94a3b8; padding: 30px;">กำลังโหลดประวัติ...</div>
                </div>
                <div class="audit-modal-footer">
            <span id="audit-modal-sid-label" style="font-size: 13px; color: #64748b; font-weight: 600;"></span>
            <a href="action_logs.php" target="_blank" class="audit-modal-link">
                🔍 ไปที่ระบบประวัติการทำรายการรวม (Action Logs) →
            </a>
                </div>
            </div>
        </div>
        <script>
const apiBase =
    (window.location.pathname.includes('/wanawan_project') ? '/wanawan_project' : '') + '/api/live_support_api.php';

// State
let currentTab = 'queued';
let currentSessionId = null;
let allQueued = [];
let allActive = [];
let allBot = [];
let pollTimer = null;
let prevQueuedCount = null;
let prevKnownQueueIds = new Set();

// Flicker-free tracking
let lastListHash = null;
let lastRenderedSessionId = null;
let lastRenderedMsgId = null;
let currentActionLogs = [];

const loggedAdminName = <?= json_encode($adminName) ?>;

// Web Audio API Sound Synthesizer (crisp 2-tone melodic chime)
function playNotificationSound() {
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        const ctx = new AudioCtx();
        if (ctx.state === 'suspended') {
            ctx.resume();
        }
        const now = ctx.currentTime;

        // Note 1: D5
        const osc1 = ctx.createOscillator();
        const gain1 = ctx.createGain();
        osc1.type = 'sine';
        osc1.frequency.setValueAtTime(587.33, now);
        gain1.gain.setValueAtTime(0.18, now);
        gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
        osc1.connect(gain1);
        gain1.connect(ctx.destination);
        osc1.start(now);
        osc1.stop(now + 0.35);

        // Note 2: A5
        const osc2 = ctx.createOscillator();
        const gain2 = ctx.createGain();
        osc2.type = 'sine';
        osc2.frequency.setValueAtTime(880.0, now + 0.12);
        gain2.gain.setValueAtTime(0.22, now + 0.12);
        gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.55);
        osc2.connect(gain2);
        gain2.connect(ctx.destination);
        osc2.start(now + 0.12);
        osc2.stop(now + 0.55);
    } catch (e) {
        // Audio might be blocked until user gesture, ignore
    }
}

// Request Desktop Notification Permission
function requestNotificationPermission() {
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }
}

// Utilities
function escapeHtml(str) {
    if (!str) return '';
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}
function roleLabel(role) {
    switch (role) {
        case 'reader':
            return { text: 'ผู้อ่าน (ผู้ใช้ปกติ)', cls: 'role-reader' };
        case 'shop_admin':
            return { text: 'ร้านหนังสือ', cls: 'role-shop_admin' };
        case 'publisher_admin':
            return { text: 'สำนักพิมพ์ (ร้านค้า)', cls: 'role-publisher_admin' };
        default:
            return { text: 'ผู้ใช้ทั่วไป (Guest)', cls: 'role-guest' };
    }
}
function formatTime(str) {
    if (!str) return '';
    try {
        return new Date(str.replace(' ', 'T')).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    } catch (e) {
        return '';
    }
}

// Tab switching
function switchTab(tab) {
    currentTab = tab;
    document
        .querySelectorAll('.filter-tab')
        .forEach(b => b.classList.toggle('active', b.getAttribute('data-tab') === tab));
    lastListHash = null;
    renderSessionList();
}

// Session list - hash-diff to avoid full re-render on every poll
function buildListHash(list) {
    return (
        currentTab +
        '|sel=' +
        currentSessionId +
        '|' +
        list
            .map((s, idx) =>
                [
                    s.session_id,
                    idx,
                    s.status,
                    s.user_name,
                    s.user_role,
                    s.last_message,
                    s.wait_minutes,
                    s.assigned_admin_name,
                    s.closed_by_admin_name
                ].join(':')
            )
            .join(';')
    );
}

function renderSessionList() {
    const container = document.getElementById('session-list-container');
    const list = currentTab === 'queued' ? allQueued : currentTab === 'active' ? allActive : allBot;

    const hash = buildListHash(list);
    if (hash === lastListHash) return;
    lastListHash = hash;

    if (list.length === 0) {
        container.innerHTML =
            '<div style="text-align:center;color:#94a3b8;padding:40px 10px;font-size:13px;">ไม่มีรายการในหมวดนี้</div>';
        return;
    }

    container.innerHTML = list
        .map((s, idx) => {
            const isQueued = s.status === 'queued';
            const isClosed = s.status === 'closed';
            const isSelected = String(s.session_id) === String(currentSessionId);
            const role = roleLabel(s.user_role);
            const wait = s.wait_minutes ? `<span class="wait-pill">รอ ${s.wait_minutes} นาที</span>` : '';
            let admin = '';
            if (s.assigned_admin_name) {
                admin = `<span class="card-assigned">🛡️ ${escapeHtml(s.assigned_admin_name)}</span>`;
            } else if (s.closed_by_admin_name) {
                admin = `<span class="card-assigned" style="color:#64748b;">🛡️ ปิด: ${escapeHtml(s.closed_by_admin_name)}</span>`;
            }
            const queueBadge = isQueued ? `<span class="queue-rank-badge">คิว #${idx + 1}</span>` : '';

            // Status pill
            let statusPill = '';
            if (s.status === 'closed') statusPill = `<span class="status-pill pill-closed">✓ ปิดแล้ว</span>`;
            else if (s.status === 'bot') statusPill = `<span class="status-pill pill-bot">🤖 บอท</span>`;
            else if (s.status === 'queued')
                statusPill = `<span class="status-pill pill-queued">⏳ คิวที่ ${idx + 1}</span>`;
            else if (s.status === 'active') statusPill = `<span class="status-pill pill-active">💬 กำลังสนทนา</span>`;

            let cardClass = `session-card`;
            if (isQueued) cardClass += ' queued-card';
            if (isClosed) cardClass += ' closed-card';
            if (isSelected) cardClass += ' active';

            return `<div class="${cardClass}" data-sid="${s.session_id}">
            <div class="card-top">
                <span class="card-name">${queueBadge}${escapeHtml(s.user_name)}</span>
                <span class="card-role-tag ${role.cls}">${role.text}</span>
            </div>
            <div class="card-snippet">${escapeHtml(s.last_message || 'เริ่มต้นการสนทนา')}</div>
            <div class="card-bottom">
                <span>${formatTime(s.last_message_time || s.created_at)}</span>
                <div>${statusPill} ${wait} ${admin}</div>
            </div>
        </div>`;
        })
        .join('');

    container
        .querySelectorAll('.session-card')
        .forEach(card => card.addEventListener('click', () => selectSession(card.dataset.sid)));
}

// Reset chat panel when closing or unselecting
function resetChatPanel() {
    currentSessionId = null;
    lastRenderedSessionId = null;
    lastRenderedMsgId = null;
    lastListHash = null;
    currentActionLogs = [];
    renderSessionList();
    document.getElementById('chat-topbar-actions').style.display = 'none';
    document.getElementById('chat-avatar').textContent = '?';
    document.getElementById('chat-user-name').textContent = 'กรุณาเลือกการสนทนาจากแถบด้านซ้าย';
    document.getElementById('chat-user-sub').textContent = 'พร้อมให้คำปรึกษาและช่วยเหลือแบบเรียลไทม์';
    document.getElementById('chat-stream').innerHTML = `
        <div class="empty-chat-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
            </svg>
            <p>เลือกคิวหรือผู้ใช้งานจากรายการด้านซ้ายเพื่อเริ่มสนทนา</p>
        </div>`;
    const inp = document.getElementById('composer-text');
    const btn = document.getElementById('composer-btn');
    inp.value = '';
    inp.disabled = true;
    btn.disabled = true;
    inp.placeholder = 'กรุณาเลือกการสนทนาจากด้านซ้ายก่อน...';
}

// Poll
async function fetchQueueData() {
    try {
        const res = await fetch(`${apiBase}?action=admin_get_queue&_t=${Date.now()}`, {
            cache: 'no-store',
            headers: { 'Cache-Control': 'no-cache, no-store, must-revalidate', 'Pragma': 'no-cache' }
        });
        const data = await res.json();
        if (!data.success) return;

        const newQueued = data.queued || [];
        allActive = data.active || [];
        allBot = data.bot || [];

        // Check for newly arriving queues
        const currentQueueIds = new Set(newQueued.map(s => Number(s.session_id)));
        let hasNewIncomingQueue = false;
        if (prevQueuedCount !== null) {
            for (const qid of currentQueueIds) {
                if (!prevKnownQueueIds.has(qid)) {
                    hasNewIncomingQueue = true;
                    break;
                }
            }
        }

        // Always force list refresh if count changes or new queue arrives
        if (hasNewIncomingQueue || (prevQueuedCount !== null && prevQueuedCount !== newQueued.length)) {
            lastListHash = null;
        }

        if (hasNewIncomingQueue) {
            playNotificationSound();
            if ('Notification' in window && Notification.permission === 'granted') {
                try {
                    new Notification('🛎️ มีคิว Live Chat ใหม่!', {
                        body: `มีลูกค้า/ร้านค้ารอติดต่อ ${newQueued.length} คิว`,
                        icon: '/assets/image/minilogo.png'
                    });
                } catch (e) {}
            }
            // If admin has 0 active ongoing chats, automatically switch to queued tab
            if (allActive.length === 0 && currentTab !== 'queued') {
                switchTab('queued');
            }
        }

        prevQueuedCount = newQueued.length;
        prevKnownQueueIds = currentQueueIds;
        allQueued = newQueued;

        const badgeEl = document.getElementById('queue-badge-count');
        badgeEl.textContent = `${allQueued.length} คิว`;
        badgeEl.classList.toggle('has-queue', allQueued.length > 0);

        document.getElementById('tab-cnt-queued').textContent = allQueued.length;
        document.getElementById('tab-cnt-active').textContent = allActive.length;
        document.getElementById('tab-cnt-bot').textContent = allBot.length;

        // Highlight queued tab if queued > 0 and not on queued tab
        const tabQueuedBtn = document.querySelector('.filter-tab[data-tab="queued"]');
        if (tabQueuedBtn) {
            tabQueuedBtn.classList.toggle('has-queue-highlight', allQueued.length > 0 && currentTab !== 'queued');
        }

        // Title alert
        if (allQueued.length > 0) {
            document.title = `(${allQueued.length}) 🛎️ คิวแชทสด - วนวรรณ Admin`;
        } else {
            document.title = `ศูนย์บริการแชทสด (Live Support) - วนวรรณ Admin`;
        }

        renderSessionList();
        if (currentSessionId) {
            refreshActiveMessages();
        }
    } catch (err) {
        console.error('fetchQueueData error:', err);
    }
}

// Select session
async function selectSession(sessionId) {
    currentSessionId = String(sessionId);
    lastRenderedSessionId = null;
    lastRenderedMsgId = null;
    lastListHash = null;
    renderSessionList();
    document.getElementById('chat-topbar-actions').style.display = 'flex';
    document.getElementById('chat-stream').innerHTML = '';
    await refreshActiveMessages();

    // Configure composer depending on session status
    const allSessions = [...allQueued, ...allActive, ...allBot];
    const sess = allSessions.find(s => String(s.session_id) === String(sessionId));
    const inp = document.getElementById('composer-text');
    const btn = document.getElementById('composer-btn');
    if (sess && (sess.status === 'closed' || sess.status === 'bot')) {
        inp.disabled = true;
        btn.disabled = true;
        inp.placeholder = sess.status === 'closed' ? '📋 บทสนทนานี้ปิดแล้ว (ดูประวัติเท่านั้น)' : '🤖 บทสนทนาบอท (ดูประวัติเท่านั้น)';
    } else {
        inp.disabled = false;
        btn.disabled = false;
        inp.placeholder =
            sess && sess.status === 'queued' ? 'พิมพ์ข้อความเพื่อตอบรับคิวและเริ่มสนทนา...' : 'พิมพ์ข้อความตอบกลับผู้ใช้...';
        inp.focus();
    }
}

// Append a single bubble (no flicker)
function appendBubble(m, stream) {
    const bubble = document.createElement('div');
    bubble.className = `stream-bubble ${m.sender_type}`;
    bubble.dataset.mid = m.message_id;
    let authorHtml = '';
    if (m.sender_type === 'user') authorHtml = `<div class="bubble-author">👤 ${escapeHtml(m.sender_name)}</div>`;
    else if (m.sender_type === 'admin') {
        const emailTag = m.admin_email
            ? ` <span style="font-size:10px;opacity:0.75;font-weight:normal;">(${escapeHtml(m.admin_email)})</span>`
            : '';
        authorHtml = `<div class="bubble-author">🛡️ Super Admin: ${escapeHtml(m.sender_name)}${emailTag}</div>`;
    } else if (m.sender_type === 'bot') authorHtml = `<div class="bubble-author">🤖 ${escapeHtml(m.sender_name)}</div>`;
    bubble.innerHTML = `${authorHtml}<div class="bubble-box">${escapeHtml(m.message_text)}</div><div class="bubble-time">${formatTime(m.created_at)}</div>`;
    stream.appendChild(bubble);
}

// Refresh messages - incremental append only
async function refreshActiveMessages() {
    if (!currentSessionId) return;
    try {
        const res = await fetch(
            `${apiBase}?action=admin_get_messages&session_id=${currentSessionId}&_t=${Date.now()}`,
            {
                cache: 'no-store',
                headers: { 'Cache-Control': 'no-cache, no-store, must-revalidate', 'Pragma': 'no-cache' }
            }
        );
        const data = await res.json();
        if (!data.success) return;

        const s = data.session;
        const messages = data.messages || [];
        const role = roleLabel(s.user_role);

        // Topbar - minimal DOM writes
        const avatarEl = document.getElementById('chat-avatar');
        const newInitial = (s.user_name || '?')[0].toUpperCase();
        if (avatarEl.textContent !== newInitial) avatarEl.textContent = newInitial;
        const nameEl = document.getElementById('chat-user-name');
        if (nameEl.textContent !== s.user_name) nameEl.textContent = s.user_name;

        let queueInfoText = '';
        if (s.status === 'queued') {
            const queueIdx = allQueued.findIndex(q => String(q.session_id) === String(s.session_id));
            if (queueIdx !== -1) {
                const qPos = queueIdx + 1;
                queueInfoText = ` • <span style="color:#c2410c;font-weight:700;">คิวที่ #${qPos} (มีคิวก่อนหน้า ${queueIdx} คิว)</span>`;
            }
        }

        let adminAuditText = '';
        if (s.assigned_admin_name) {
            adminAuditText += ` • ผู้รับเรื่อง: <strong>${escapeHtml(s.assigned_admin_name)}</strong>`;
        }
        if (s.last_reply_by_admin_name) {
            adminAuditText += ` • ตอบล่าสุด: <strong>${escapeHtml(s.last_reply_by_admin_name)}</strong>`;
        }
        if (s.closed_by_admin_name) {
            adminAuditText += ` • ปิดโดย: <strong>${escapeHtml(s.closed_by_admin_name)}</strong>`;
        }

        document.getElementById('chat-user-sub').innerHTML =
            `สถานะ: <strong>${s.status}</strong>${queueInfoText} • ผู้ใช้ประเภท: <strong>${role.text}</strong>${adminAuditText}`;

        // Save action logs for audit modal
        currentActionLogs = data.action_logs || [];
        const modalBackdrop = document.getElementById('audit-modal-backdrop');
        if (modalBackdrop && modalBackdrop.style.display === 'flex') {
            renderAuditModalContent();
        }

        // Claim button
        const claimBtn = document.getElementById('btn-claim-chat');
        claimBtn.style.display =
            s.status === 'queued' || s.assigned_admin_name !== loggedAdminName ? 'inline-flex' : 'none';

        const stream = document.getElementById('chat-stream');

        // New session selected - clear stream
        if (lastRenderedSessionId !== currentSessionId) {
            stream.innerHTML = '';
            lastRenderedMsgId = null;
            lastRenderedSessionId = currentSessionId;
        }

        // Empty state
        const placeholder = stream.querySelector('.empty-chat-state');
        if (messages.length === 0) {
            if (!placeholder) stream.innerHTML = '<div class="empty-chat-state"><p>ยังไม่มีข้อความในการสนทนานี้</p></div>';
            return;
        }
        if (placeholder) placeholder.remove();

        // Only append new messages
        const newMessages = messages.filter(
            m => lastRenderedMsgId === null || Number(m.message_id) > Number(lastRenderedMsgId)
        );
        if (newMessages.length === 0) return;

        const isAtBottom = stream.scrollHeight - stream.clientHeight - stream.scrollTop < 80;
        newMessages.forEach(m => appendBubble(m, stream));
        lastRenderedMsgId = Math.max(...messages.map(m => Number(m.message_id)));
        if (isAtBottom) stream.scrollTop = stream.scrollHeight;

        // Auto-cancel countdown if user replied
        checkUserRepliedToCancel(messages);
    } catch (e) {
        console.error('refreshActiveMessages error:', e);
    }
}

// Actions
async function claimCurrentSession() {
    if (!currentSessionId) return;
    try {
        const fd = new FormData();
        fd.append('session_id', currentSessionId);
        const data = await (await fetch(`${apiBase}?action=admin_claim`, { method: 'POST', body: fd })).json();
        if (data.success) {
            switchTab('active');
            await fetchQueueData();
            await refreshActiveMessages();
            document.getElementById('composer-text').focus();
        }
    } catch (e) {
        alert('เกิดข้อผิดพลาดในการรับเรื่อง');
    }
}

async function sendAdminMessage() {
    if (!currentSessionId) return;
    const input = document.getElementById('composer-text');
    const text = input.value.trim();
    if (!text) return;
    input.value = '';
    try {
        const fd = new FormData();
        fd.append('session_id', currentSessionId);
        fd.append('text', text);
        const data = await (await fetch(`${apiBase}?action=admin_send_message`, { method: 'POST', body: fd })).json();
        if (data.success) {
            await refreshActiveMessages();
            await fetchQueueData();
        }
    } catch (e) {
        alert('ส่งข้อความไม่สำเร็จ');
    }
}

async function closeCurrentSession() {
    if (!currentSessionId) return;
    if (!confirm('ต้องการปิดการสนทนานี้และส่งข้อความขอบคุณผู้ใช้ใช่หรือไม่?')) return;
    cancelAutoClose();
    try {
        const fd = new FormData();
        fd.append('session_id', currentSessionId);
        const data = await (await fetch(`${apiBase}?action=admin_close_session`, { method: 'POST', body: fd })).json();
        if (data.success) {
            resetChatPanel();
            await fetchQueueData();
            // Automatically switch tab to queued if queues are waiting, else active if active chats exist
            if (allQueued.length > 0) {
                switchTab('queued');
            } else if (allActive.length > 0) {
                switchTab('active');
                selectSession(allActive[0].session_id);
            } else {
                switchTab('queued');
            }
        }
    } catch (e) {
        alert('เกิดข้อผิดพลาดในการปิดการสนทนา');
    }
}

// ── Ask Before Close (3 minutes / auto-detect user reply) ─────────────────────
const AUTO_CLOSE_TOTAL = 180; // 3 minutes in seconds
let autoCloseSeconds = 0;
let autoCloseCountdown = null;
let autoCloseTimer = null;
let autoCloseWatchMsgId = null; // last msg id when countdown started — detect user reply

function fmtCountdown(s) {
    const m = Math.floor(s / 60);
    const sec = String(s % 60).padStart(2, '0');
    return `${m}:${sec}`;
}

async function askBeforeClose() {
    if (!currentSessionId) return;
    const btn = document.getElementById('btn-ask-close');
    btn.disabled = true;

    // Send the closing prompt message
    const closingMsg =
        'ขอบคุณที่ติดต่อวนวรรณนะครับ 🙏 มีอะไรให้ช่วยเพิ่มเติมอีกไหมครับ? หากไม่มีข้อสงสัยเพิ่มเติม ทางทีมงานจะขอปิดบทสนทนานี้ภายใน 3 นาทีนะครับ ⏱️';
    try {
        const fd = new FormData();
        fd.append('session_id', currentSessionId);
        fd.append('text', closingMsg);
        await fetch(`${apiBase}?action=admin_send_message`, { method: 'POST', body: fd });
        await refreshActiveMessages();
    } catch (e) {
        btn.disabled = false;
        return;
    }

    // Record the current last-message-id so we can detect if user replies
    autoCloseWatchMsgId = lastRenderedMsgId;

    // Start 3-minute countdown
    autoCloseSeconds = AUTO_CLOSE_TOTAL;
    showAutoCloseBanner();

    autoCloseCountdown = setInterval(() => {
        autoCloseSeconds--;
        const secEl = document.getElementById('autoclose-seconds');
        if (secEl) secEl.textContent = fmtCountdown(autoCloseSeconds);
        if (autoCloseSeconds <= 0) {
            cancelAutoClose();
            forceCloseSession();
        }
    }, 1000);
}

function showAutoCloseBanner() {
    removeBanner();
    const stream = document.getElementById('chat-stream');
    const banner = document.createElement('div');
    banner.id = 'autoclose-banner';
    banner.className = 'autoclose-banner';
    banner.innerHTML = `
        <span>⏱️ จะปิดบทสนทนาอัตโนมัติใน <strong id="autoclose-seconds">${fmtCountdown(autoCloseSeconds)}</strong> หากลูกค้าไม่ตอบกลับ</span>
        <button class="autoclose-cancel" onclick="cancelAutoClose()">ยกเลิก</button>
    `;
    stream.parentElement.insertBefore(banner, stream);
}

function removeBanner() {
    const b = document.getElementById('autoclose-banner');
    if (b) b.remove();
}

function cancelAutoClose() {
    if (autoCloseCountdown) {
        clearInterval(autoCloseCountdown);
        autoCloseCountdown = null;
    }
    if (autoCloseTimer) {
        clearTimeout(autoCloseTimer);
        autoCloseTimer = null;
    }
    autoCloseWatchMsgId = null;
    removeBanner();
    const btn = document.getElementById('btn-ask-close');
    if (btn) btn.disabled = false;
}

// Called after each message refresh — detects user reply and cancels countdown
function checkUserRepliedToCancel(messages) {
    if (!autoCloseCountdown || autoCloseWatchMsgId === null) return;
    // Find any USER message newer than the watch point
    const userReplied = messages.some(
        m => m.sender_type === 'user' && Number(m.message_id) > Number(autoCloseWatchMsgId)
    );
    if (userReplied) {
        cancelAutoClose();
        // Re-enable ask button after user replied
        const btn = document.getElementById('btn-ask-close');
        if (btn) btn.disabled = false;
    }
}

async function forceCloseSession() {
    if (!currentSessionId) return;
    cancelAutoClose();
    try {
        const fd = new FormData();
        fd.append('session_id', currentSessionId);
        const data = await (await fetch(`${apiBase}?action=admin_close_session`, { method: 'POST', body: fd })).json();
        if (data.success) {
            resetChatPanel();
            await fetchQueueData();
            if (allQueued.length > 0) {
                switchTab('queued');
            } else if (allActive.length > 0) {
                switchTab('active');
                selectSession(allActive[0].session_id);
            } else {
                switchTab('queued');
            }
        }
    } catch (e) {
        console.error('Auto-close failed:', e);
    }
}

function toggleAuditModal() {
    const modal = document.getElementById('audit-modal-backdrop');
    if (!modal) return;
    const isShowing = modal.style.display === 'flex';
    if (isShowing) {
        modal.style.display = 'none';
    } else {
        modal.style.display = 'flex';
        renderAuditModalContent();
    }
}

function renderAuditModalContent() {
    const body = document.getElementById('audit-modal-body');
    const sidLabel = document.getElementById('audit-modal-sid-label');
    if (sidLabel) sidLabel.textContent = currentSessionId ? `ห้องสนทนา Live Chat #${currentSessionId}` : '';
    if (!body) return;

    if (!currentActionLogs || currentActionLogs.length === 0) {
        body.innerHTML = `
            <div style="text-align:center;color:#94a3b8;padding:40px 10px;font-size:14px;">
                <p style="font-size:36px;margin:0 0 10px;">📋</p>
                ยังไม่มีบันทึกประวัติการทำรายการของแอดมินในห้องสนทนานี้
            </div>`;
        return;
    }

    body.innerHTML = `
        <div class="audit-timeline">
            ${currentActionLogs
                .map(log => {
                    let dotClass = 'reply';
                    let actionLabel = 'ตอบข้อความ';
                    if (log.action_type === 'LIVE_CHAT_CLAIM') {
                        dotClass = 'claim';
                        actionLabel = 'เข้ารับเรื่อง';
                    } else if (log.action_type === 'LIVE_CHAT_CLOSE') {
                        dotClass = 'close';
                        actionLabel = 'จบการสนทนา';
                    }
                    return `
                    <div class="audit-item ${dotClass}">
                        <div class="audit-item-dot"></div>
                        <div class="audit-item-content">
                            <div class="audit-item-header">
                                <span class="audit-item-author">
                                    🛡️ ${escapeHtml(log.admin_name)} 
                                    <span style="font-size:11px;font-weight:normal;color:#64748b;">(${escapeHtml(log.admin_email)})</span>
                                    <span style="font-size:10px;padding:2px 7px;border-radius:6px;font-weight:bold;margin-left:6px;background:${dotClass === 'claim' ? '#e0f2fe' : dotClass === 'reply' ? '#ecfdf5' : '#f1f5f9'};color:${dotClass === 'claim' ? '#0369a1' : dotClass === 'reply' ? '#047857' : '#475569'};">${actionLabel}</span>
                                </span>
                                <span class="audit-item-time">${formatTime(log.created_at)}</span>
                            </div>
                            <div class="audit-item-desc">${escapeHtml(log.details)}</div>
                        </div>
                    </div>`;
                })
                .join('')}
        </div>`;
}

document.addEventListener('DOMContentLoaded', () => {
    // Request notification permission on first interaction
    document.addEventListener('click', requestNotificationPermission, { once: true });

    fetchQueueData();
    pollTimer = setInterval(fetchQueueData, 1500);

    // Deep link from Action Logs: ?session_id=X
    const urlParams = new URLSearchParams(window.location.search);
    const directSid = urlParams.get('session_id');
    if (directSid) {
        selectSession(directSid);
    }
});
        </script>
    </body>
</html>
