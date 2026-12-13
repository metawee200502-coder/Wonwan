<?php
// Ensure this widget is only rendered once per page load
if (defined('WANAWAN_LIVE_CHAT_WIDGET_LOADED')) {
    return;
}
define('WANAWAN_LIVE_CHAT_WIDGET_LOADED', true);

$currentUserName = $_SESSION['display_name'] ?? ($_SESSION['name'] ?? 'ผู้ใช้งาน');
$currentUserRole = $_SESSION['role'] ?? 'guest';
$isSuperAdmin = $currentUserRole === 'super_admin';
$isSeller = in_array($currentUserRole, ['shop_admin', 'publisher_admin'], true);
?>

<!-- Wanawan Live Support Floating Widget -->
<div id="wanawan-live-chat-root">
    <!-- Re-open pill (shown if floating mascot is dismissed) -->
    <div id="wanawan-chat-reopen" class="wanawan-reopen-pill" style="display: none;" onclick="wanawanChat.showMascot()">
        <span class="wanawan-reopen-icon">💬</span>
        <span>ช่วยเหลือ / แชทสด</span>
    </div>
    <!-- Floating Circular Mascot Widget -->
    <div id="wanawan-floating-widget" class="wanawan-floating-container">
        <!-- Close (X) button on top of mascot -->
        <button class="wanawan-mascot-dismiss" onclick="event.stopPropagation(); wanawanChat.dismissMascot();" title="ปิดปุ่มช่วยเหลือ" aria-label="ปิด">
            ✕
        </button>
        <!-- Circular Mascot Badge -->
        <div class="wanawan-mascot-badge" onclick="wanawanChat.toggleChat()">
            <img src="/assets/image/nong_pink_support.jpg" alt="น้องพิงค์ ดูแลด้วยใจ" class="wanawan-mascot-img" onerror="this.src='/assets/image/minilogo.png'">
            <span class="wanawan-unread-badge" id="wanawan-unread-count" style="display: none;">1</span>
            <span class="wanawan-online-pulse"></span>
        </div>
        <div class="wanawan-mascot-tooltip">
            <?= $isSeller ? 'น้องพิงค์ • ช่วยเหลือร้านค้า & ติดต่อ Super Admin' : 'น้องพิงค์ • ดูแลด้วยใจ พร้อมรับฟัง' ?>
        </div>
    </div>
    <!-- Live Chat Modal Window -->
    <div id="wanawan-chat-modal" class="wanawan-chat-window" style="display: none;">
        <!-- Header -->
        <div class="wanawan-chat-header">
            <div class="wanawan-chat-header-info">
                <div class="wanawan-header-avatar-wrap">
                    <img src="/assets/image/nong_pink_support.jpg" alt="น้องพิงค์" class="wanawan-header-avatar" onerror="this.src='/assets/image/minilogo.png'">
                    <span class="wanawan-header-dot" id="wanawan-header-status-dot"></span>
                </div>
                <div>
                    <h3 class="wanawan-header-title">วนวรรณ Live Support</h3>
                    <div class="wanawan-header-status" id="wanawan-header-status-text">
                        <span class="wanawan-status-indicator">🌸</span> น้องพิงค์ (AI Support) • ดูแลด้วยใจ
                    </div>
                </div>
            </div>
            <div class="wanawan-header-actions">
                <button class="wanawan-btn-icon" onclick="wanawanChat.toggleChat()" title="ย่อหน้าต่าง">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                </button>
            </div>
        </div>
        <!-- Queue Banner (Dynamic) -->
        <div id="wanawan-queue-banner" class="wanawan-queue-banner" style="display: none;">
            <div class="wanawan-queue-spinner"></div>
            <div class="wanawan-queue-info">
                <strong>อยู่ในคิวรอ Super Admin: <span id="wanawan-queue-pos">ลำดับที่ 1</span></strong>
                <p id="wanawan-queue-subtext">เจ้าหน้าที่ได้รับแจ้งแล้ว กรุณารอสักครู่ กำลังเตรียมเชื่อมต่อ...</p>
            </div>
            <button type="button" class="wanawan-btn-cancel-queue" onclick="wanawanChat.cancelQueue()" title="ยกเลิกการรอคิว">
                ✕ ยกเลิกคิว
            </button>
        </div>
        <!-- Super Admin Connected Announcement Banner -->
        <div id="wanawan-admin-connected-banner" class="wanawan-admin-connected-banner" style="display: none;">
            <div class="wanawan-admin-shield">🛡️</div>
            <div>
                <strong>กำลังสนทนากับ Super Admin: <span id="wanawan-current-admin-name">Admin</span></strong>
                <p>เจ้าหน้าที่เข้าร่วมห้องสนทนาเรียบร้อยแล้ว สอบถามได้เลยครับ</p>
            </div>
        </div>
        <!-- Suggested FAQ Chips -->
        <div class="wanawan-faq-chips" id="wanawan-faq-container">
            <button class="wanawan-chip wanawan-chip-admin" onclick="wanawanChat.requestAdmin()">
                ⭐ คุยกับ Super Admin
            </button>
            <?php if ($isSeller): ?>

                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('ข้อมูลเกี่ยวกับเว็บวนวรรณ')">
                    🌿 เกี่ยวกับเว็บวนวรรณ
                </button>
                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('ข้อมูลค่า GP ร้านค้า 15%')">
                    💰 ค่า GP ร้านค้า 15%
                </button>
                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('การดาวน์โหลดรายงานยอดขาย Excel')">
                    📊 โหลดรายงาน Excel
                </button>
                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('การจัดการคลังสินค้าและเพิ่มหนังสือ')">
                    📚 จัดการสต็อก/เพิ่มหนังสือ
                </button>
                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('รายได้และถอนเงินเข้าบัญชี')">
                    💳 รายได้และถอนเงิน
                </button>
                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('คำขอคืนสินค้าและการคืนเงิน')">
                    🛡️ คำขอคืนสินค้า
                </button>
                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('ที่อยู่สำหรับส่งคืนสินค้า')">
                    📍 ที่อยู่ส่งคืนสินค้า
                </button>
            <?php else: ?>

                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('เว็บวนวรรณคืออะไร')">
                    🌿 วนวรรณคืออะไร
                </button>
                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('เว็บนี้ปลอดภัยไหม ระบบ Escrow')">
                    🛡️ ปลอดภัยมั้ย (Escrow)
                </button>
                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('วิธีสั่งซื้อหนังสือ')">
                    🛒 วิธีสั่งซื้อ
                </button>
                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('การจัดส่งและติดตามพัสดุ')">
                    🚚 ติดตามพัสดุ
                </button>
                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('ระบบแลกเปลี่ยนหนังสือ')">
                    🔄 ลานแลกเปลี่ยน
                </button>
                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('วิธีชำระเงินและสลิป')">
                    💳 วิธีชำระเงิน
                </button>
                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('ข้อมูลการสมัครสมาชิกและเข้าสู่ระบบ')">
                    👤 สมัครสมาชิก/บัญชี
                </button>
                <button class="wanawan-chip" onclick="wanawanChat.sendQuick('เวลาทำการและช่องทางติดต่อ')">
                    ⏰ เวลาทำการ/ติดต่อเว็บ
                </button>
            <?php endif; ?>

        </div>
        <!-- Message List -->
        <div class="wanawan-chat-body" id="wanawan-chat-messages">
            <!-- Messages populated via JS -->
            <div class="wanawan-chat-loading">กำลังโหลดข้อความ...</div>
        </div>
        <!-- Footer / Input Area -->
        <div class="wanawan-chat-footer">
            <div class="wanawan-chat-actions-bar">
                <button type="button" class="wanawan-action-btn-escalate" id="wanawan-escalate-btn" onclick="wanawanChat.requestAdmin()">
                    <span>🛎️</span> ขอคุยกับ Super Admin
                </button>
                <button type="button" class="wanawan-action-btn-cancel" id="wanawan-cancel-queue-btn" style="display: none;" onclick="wanawanChat.cancelQueue()">
                    <span>✕</span> ยกเลิกการรอคิว
                </button>
                <span class="wanawan-chat-privacy">ปลอดภัย & เป็นส่วนตัว</span>
            </div>
            <form class="wanawan-chat-form" id="wanawan-chat-form" onsubmit="event.preventDefault(); wanawanChat.sendMessage();">
                <input type="text" id="wanawan-chat-input" class="wanawan-chat-input" placeholder="พิมพ์ข้อความที่ต้องการสอบถาม..." autocomplete="off">
                <button type="submit" id="wanawan-chat-send-btn" class="wanawan-chat-send-btn" title="ส่งข้อความ">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="22" y1="2" x2="11" y2="13"></line>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</div>
<link rel="stylesheet" href="/assets/css/components/live-chat.css?v=<?= filemtime(__DIR__ . '/../assets/css/components/live-chat.css') ?>">
<script>
window.wanawanChat = (function () {
    const apiBase =
        (window.location.pathname.includes('/wanawan_project') ? '/wanawan_project' : '') + '/api/live_support_api.php';
    let initPromise = null;
    let isOpen = false;
    let isDismissed = false;
    let sessionId = null;
    let chatStatus = 'bot'; // 'bot' | 'queued' | 'active' | 'closed'
    let assignedAdminName = null;
    let queuePosition = 0;
    let queueAhead = 0;
    let queueTotal = 0;
    let lastMessageId = 0;
    let pollInterval = null;

    // Check if dismissed in this session
    if (sessionStorage.getItem('wanawan_chat_dismissed') === 'true') {
        isDismissed = true;
    }

    function initUI() {
        const floatWidget = document.getElementById('wanawan-floating-widget');
        const reopenPill = document.getElementById('wanawan-chat-reopen');
        if (isDismissed) {
            floatWidget.style.display = 'none';
            reopenPill.style.display = 'flex';
        } else {
            floatWidget.style.display = 'flex';
            reopenPill.style.display = 'none';
        }
    }

    // Play subtle soft notification chime using Web Audio API
    function playChime() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
            osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.15); // A5
            gain.gain.setValueAtTime(0.08, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.35);
        } catch (e) {}
    }

    function renderClosedSessionCard() {
        const container = document.getElementById('wanawan-chat-messages');
        if (!container || document.getElementById('wanawan-closed-session-card')) return;
        const card = document.createElement('div');
        card.id = 'wanawan-closed-session-card';
        card.className = 'wanawan-session-closed-card';
        card.innerHTML = `
            <div class="wanawan-closed-title">✨ บทสนทนานี้จบลงแล้ว (บันทึกประวัติเรียบร้อย)</div>
            <div class="wanawan-closed-subtitle">หากต้องการสอบถามเพิ่มเติม สามารถเริ่มต้นคุยกับน้องพิงค์ AI ได้ตลอดเวลาค่ะ 🌸</div>
            <button type="button" class="wanawan-btn-restart-chat" onclick="wanawanChat.startNewChat()">
                <span>🔄</span> เริ่มต้นการสนทนาใหม่
            </button>
        `;
        container.appendChild(card);
        container.scrollTop = container.scrollHeight;
    }

    function initChat() {
        if (!initPromise) {
            initPromise = (async () => {
                try {
                    const res = await fetch(`${apiBase}?action=init&_t=${Date.now()}`, {
                        cache: 'no-store',
                        headers: { 'Cache-Control': 'no-cache, no-store, must-revalidate', 'Pragma': 'no-cache' }
                    });
                    const data = await res.json();
                    if (data.success) {
                        sessionId = data.session_id;
                        chatStatus = data.status;
                        assignedAdminName = data.assigned_admin_name;
                        queuePosition = data.queue_position || 0;
                        queueAhead = data.queue_ahead || 0;
                        queueTotal = data.queue_total || 0;
                        renderMessages(data.messages, true);
                        updateStatusHeader();
                        if (data.is_closed) {
                            renderClosedSessionCard();
                        }
                    }
                } catch (err) {
                    console.error('Wanawan Live Chat init error:', err);
                }
            })();
        }
        return initPromise;
    }

    async function startNewChat(firstText = null) {
        try {
            const res = await fetch(apiBase + '?action=start_new_session', { method: 'POST' });
            const data = await res.json();
            if (data.success) {
                sessionId = data.session_id;
                chatStatus = data.status;
                assignedAdminName = null;
                queuePosition = 0;
                queueAhead = 0;
                queueTotal = 0;
                lastMessageId = 0;
                const existingClosed = document.getElementById('wanawan-closed-session-card');
                if (existingClosed) existingClosed.remove();
                renderMessages(data.messages, true);
                updateStatusHeader();
                if (firstText) {
                    await sendMessage(firstText);
                }
            }
        } catch (err) {
            console.error('Error starting new session:', err);
        }
    }

    function updateStatusHeader() {
        const dot = document.getElementById('wanawan-header-status-dot');
        const text = document.getElementById('wanawan-header-status-text');
        const queueBanner = document.getElementById('wanawan-queue-banner');
        const adminBanner = document.getElementById('wanawan-admin-connected-banner');
        const queuePosSpan = document.getElementById('wanawan-queue-pos');
        const queueSubtext = document.getElementById('wanawan-queue-subtext');
        const currentAdminSpan = document.getElementById('wanawan-current-admin-name');
        const escalateBtn = document.getElementById('wanawan-escalate-btn');
        const cancelBtn = document.getElementById('wanawan-cancel-queue-btn');

        if (chatStatus === 'queued') {
            dot.style.background = '#ffb300';
            queueBanner.style.display = 'flex';
            adminBanner.style.display = 'none';
            if (escalateBtn) escalateBtn.style.display = 'none';
            if (cancelBtn) cancelBtn.style.display = 'inline-flex';

            const pos = Math.max(1, queuePosition || 1);
            const ahead = Math.max(0, queueAhead !== undefined ? queueAhead : pos - 1);

            if (pos <= 1 || ahead <= 0) {
                text.innerHTML = '<span class="wanawan-status-indicator">⏳</span> รอรับสาย • ถึงคิวของคุณแล้ว (ลำดับที่ 1)';
                if (queuePosSpan) queuePosSpan.textContent = 'ลำดับที่ 1 (ถึงคิวของคุณแล้ว)';
                if (queueSubtext) queueSubtext.textContent = 'ถึงคิวของคุณแล้ว เจ้าหน้าที่กำลังเตรียมเข้าร่วมห้องสนทนาสักครู่ครับ...';
            } else {
                text.innerHTML = `<span class="wanawan-status-indicator">⏳</span> รอคิวรับสาย (ลำดับที่ ${pos} • รออีก ${ahead} คิว)`;
                if (queuePosSpan) queuePosSpan.textContent = `ลำดับที่ ${pos} (รออีก ${ahead} คิวก่อนหน้า)`;
                if (queueSubtext)
                    queueSubtext.textContent = `มีคิวก่อนหน้าคุณ ${ahead} คิว (คิวทั้งหมด ${queueTotal || pos} คิว) เจ้าหน้าที่จะให้บริการตามลำดับเวลาจริงครับ`;
            }
        } else if (chatStatus === 'active' && assignedAdminName) {
            dot.style.background = '#4caf50';
            text.innerHTML = `<span class="wanawan-status-indicator">🟢</span> สนทนากับ Super Admin: <strong>${escapeHtml(assignedAdminName)}</strong>`;
            queueBanner.style.display = 'none';
            adminBanner.style.display = 'flex';
            if (currentAdminSpan) currentAdminSpan.textContent = assignedAdminName;
            if (escalateBtn) escalateBtn.style.display = 'none';
            if (cancelBtn) cancelBtn.style.display = 'none';
        } else if (chatStatus === 'closed') {
            dot.style.background = '#9e9e9e';
            text.innerHTML = '<span class="wanawan-status-indicator">⚪</span> สิ้นสุดการสนทนา (บันทึกประวัติแล้ว)';
            queueBanner.style.display = 'none';
            adminBanner.style.display = 'none';
            if (escalateBtn) escalateBtn.style.display = 'inline-flex';
            if (cancelBtn) cancelBtn.style.display = 'none';
        } else {
            // bot
            dot.style.background = '#4caf50';
            text.innerHTML = '<span class="wanawan-status-indicator">🌸</span> น้องพิงค์ (AI Support) • ดูแลด้วยใจ';
            queueBanner.style.display = 'none';
            adminBanner.style.display = 'none';
            if (escalateBtn) escalateBtn.style.display = 'inline-flex';
            if (cancelBtn) cancelBtn.style.display = 'none';
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function formatMarkdown(str) {
        if (!str) return '';
        return str.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
    }

    function formatTime(dateStr) {
        if (!dateStr) return '';
        try {
            const d = new Date(dateStr.replace(' ', 'T'));
            return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        } catch (e) {
            return '';
        }
    }

    function renderMessages(messages, isInitial = false) {
        const container = document.getElementById('wanawan-chat-messages');
        if (isInitial) {
            container.innerHTML = '';
        }

        let hasNewAdminMsg = false;

        messages.forEach(m => {
            const mid = parseInt(m.message_id, 10);
            if (mid > lastMessageId) lastMessageId = mid;

            const msgDiv = document.createElement('div');
            const type = m.sender_type;

            if (type === 'user') {
                msgDiv.className = 'wanawan-msg wanawan-msg-user';
                msgDiv.innerHTML = `
                    <div class="wanawan-msg-sender">คุณ</div>
                    <div class="wanawan-msg-text">${escapeHtml(m.message_text)}</div>
                    <div class="wanawan-msg-time">${formatTime(m.created_at)}</div>
                `;
            } else if (type === 'admin') {
                hasNewAdminMsg = true;
                msgDiv.className = 'wanawan-msg wanawan-msg-admin';
                msgDiv.innerHTML = `
                    <div class="wanawan-msg-sender">
                        <span>🛡️ ${escapeHtml(m.sender_name)}</span>
                        <span class="wanawan-admin-badge">Super Admin</span>
                    </div>
                    <div class="wanawan-msg-text">${escapeHtml(m.message_text)}</div>
                    <div class="wanawan-msg-time">${formatTime(m.created_at)}</div>
                `;
            } else if (type === 'system') {
                msgDiv.className = 'wanawan-msg wanawan-msg-system';
                msgDiv.innerHTML = `
                    <div class="wanawan-msg-text">${formatMarkdown(escapeHtml(m.message_text))}</div>
                `;
            } else {
                // bot
                const shouldSuggestAdmin =
                    chatStatus === 'bot' && (m.suggest_admin || /คุยกับ\s*Super\s*Admin/i.test(m.message_text));
                const escalateBtnHtml = shouldSuggestAdmin
                    ? `
                    <div class="wanawan-bot-escalate-wrap">
                        <button type="button" class="wanawan-bot-escalate-btn" onclick="wanawanChat.requestAdmin()">
                            <span>🛎️</span> คุยกับ Super Admin (เข้าคิว)
                        </button>
                    </div>`
                    : '';

                msgDiv.className = 'wanawan-msg wanawan-msg-bot';
                msgDiv.innerHTML = `
                    <div class="wanawan-msg-sender">🌸 ${escapeHtml(m.sender_name || 'น้องพิงค์ (AI Support)')}</div>
                    <div class="wanawan-msg-text">
                        ${formatMarkdown(escapeHtml(m.message_text))}
                        ${escalateBtnHtml}
                    </div>
                    <div class="wanawan-msg-time">${formatTime(m.created_at)}</div>
                `;
            }
            container.appendChild(msgDiv);
        });

        container.scrollTop = container.scrollHeight;

        if (hasNewAdminMsg && !isInitial) {
            playChime();
        }
    }

    async function poll() {
        if (!isOpen) return;
        try {
            const res = await fetch(`${apiBase}?action=poll&last_id=${lastMessageId}&_t=${Date.now()}`, {
                cache: 'no-store',
                headers: { 'Cache-Control': 'no-cache, no-store, must-revalidate', 'Pragma': 'no-cache' }
            });
            const data = await res.json();
            if (data.success) {
                const prevStatus = chatStatus;
                const prevQueuePos = queuePosition;
                const prevQueueAhead = queueAhead;
                const prevQueueTotal = queueTotal;

                chatStatus = data.status;
                queuePosition = data.queue_position || 0;
                queueAhead = data.queue_ahead || 0;
                queueTotal = data.queue_total || 0;
                assignedAdminName = data.assigned_admin_name;

                if (data.session_id && data.session_id !== sessionId) {
                    sessionId = data.session_id;
                    lastMessageId = 0;
                }

                if (
                    prevStatus !== chatStatus ||
                    (chatStatus === 'queued' &&
                        (prevQueuePos !== queuePosition ||
                            prevQueueAhead !== queueAhead ||
                            prevQueueTotal !== queueTotal))
                ) {
                    updateStatusHeader();
                    if (chatStatus === 'closed') {
                        renderClosedSessionCard();
                    }
                }

                if (data.messages && data.messages.length > 0) {
                    renderMessages(data.messages, false);
                }
            }
        } catch (e) {}
    }

    async function sendMessage(textToSend = null) {
        const input = document.getElementById('wanawan-chat-input');
        const text = (textToSend !== null ? textToSend : input.value).trim();
        if (!text) return;

        if (textToSend === null) {
            input.value = '';
        }

        // If current session was closed, restart cleanly
        if (chatStatus === 'closed') {
            await startNewChat(text);
            return;
        }

        // Add user bubble optimistically
        renderMessages([
            {
                message_id: lastMessageId + 1,
                sender_type: 'user',
                sender_name: 'คุณ',
                message_text: text,
                created_at: new Date().toISOString()
            }
        ]);

        try {
            const formData = new FormData();
            formData.append('text', text);
            const res = await fetch(apiBase + '?action=send_message', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            if (data.success) {
                if (data.session_id && data.session_id !== sessionId) {
                    sessionId = data.session_id;
                    chatStatus = data.status || 'bot';
                    updateStatusHeader();
                    const existingClosed = document.getElementById('wanawan-closed-session-card');
                    if (existingClosed) existingClosed.remove();
                }
                if (data.bot_response) {
                    setTimeout(() => {
                        renderMessages([data.bot_response]);
                        playChime();
                    }, 400);
                }
            }
        } catch (err) {
            console.error('Error sending message:', err);
        }
    }

    async function requestAdmin() {
        if (initPromise) {
            await initPromise;
        }
        if (chatStatus === 'active') {
            alert(`คุณกำลังสนทนากับ Super Admin: ${assignedAdminName} อยู่แล้วครับ`);
            return;
        }

        try {
            const res = await fetch(apiBase + '?action=request_admin', { method: 'POST' });
            const data = await res.json();
            if (data.success) {
                const wasClosed = chatStatus === 'closed';
                if (data.session_id) sessionId = data.session_id;
                chatStatus = data.status;
                queuePosition = data.queue_position || 1;
                queueAhead = data.queue_ahead || 0;
                queueTotal = data.queue_total || 1;
                updateStatusHeader();
                const existingClosed = document.getElementById('wanawan-closed-session-card');
                if (existingClosed) existingClosed.remove();
                if (wasClosed || (data.messages && data.messages.length > 0)) {
                    lastMessageId = 0;
                    renderMessages(data.messages, true);
                } else if (data.system_message) {
                    renderMessages([
                        {
                            message_id: lastMessageId + 1,
                            sender_type: 'system',
                            sender_name: 'ระบบวนวรรณ',
                            message_text: data.system_message,
                            created_at: new Date().toISOString()
                        }
                    ]);
                }
                playChime();
                poll();
                if (!pollInterval) {
                    pollInterval = setInterval(poll, 1500);
                }
            }
        } catch (err) {
            alert('ไม่สามารถเชื่อมต่อคิวแอดมินได้ กรุณาลองใหม่อีกครั้ง');
        }
    }

    async function cancelQueue() {
        if (!confirm('ต้องการยกเลิกการรอคิวติดต่อ Super Admin ใช่หรือไม่?')) return;
        try {
            const res = await fetch(apiBase + '?action=cancel_queue', { method: 'POST' });
            const data = await res.json();
            if (data.success) {
                chatStatus = 'bot';
                queuePosition = 0;
                queueAhead = 0;
                queueTotal = 0;
                updateStatusHeader();
                if (data.system_message) {
                    renderMessages([data.system_message]);
                    playChime();
                }
            }
        } catch (err) {
            alert('ไม่สามารถยกเลิกคิวได้ กรุณาลองใหม่อีกครั้ง');
        }
    }

    function toggleChat() {
        const modal = document.getElementById('wanawan-chat-modal');
        isOpen = !isOpen;
        if (isOpen) {
            modal.style.display = 'flex';
            document.getElementById('wanawan-unread-count').style.display = 'none';
            if (!sessionId) {
                initChat();
            } else {
                poll();
            }
            if (!pollInterval) {
                pollInterval = setInterval(poll, 1500);
            }
            setTimeout(() => {
                const inp = document.getElementById('wanawan-chat-input');
                if (inp) inp.focus();
            }, 100);
        } else {
            modal.style.display = 'none';
            if (pollInterval) {
                clearInterval(pollInterval);
                pollInterval = null;
            }
        }
    }

    function openChat() {
        isDismissed = false;
        sessionStorage.removeItem('wanawan_chat_dismissed');
        initUI();
        const modal = document.getElementById('wanawan-chat-modal');
        if (!isOpen) {
            isOpen = true;
            modal.style.display = 'flex';
            const unreadBadge = document.getElementById('wanawan-unread-count');
            if (unreadBadge) unreadBadge.style.display = 'none';
            if (!sessionId) {
                initChat();
            } else {
                poll();
            }
            if (!pollInterval) {
                pollInterval = setInterval(poll, 1500);
            }
            setTimeout(() => {
                const inp = document.getElementById('wanawan-chat-input');
                if (inp) inp.focus();
            }, 100);
        }
    }

    function dismissMascot() {
        isDismissed = true;
        sessionStorage.setItem('wanawan_chat_dismissed', 'true');
        initUI();
    }

    function showMascot() {
        openChat();
    }

    function sendQuick(text) {
        sendMessage(text);
    }

    async function openAndRequestAdmin() {
        openChat();
        if (initPromise) {
            await initPromise;
        }
        if (chatStatus === 'queued') {
            return;
        }
        if (chatStatus === 'active') {
            return;
        }
        await requestAdmin();
    }

    // Auto init on page load
    document.addEventListener('DOMContentLoaded', () => {
        initUI();
        initChat();
    });

    return {
        openChat,
        openAndRequestAdmin,
        startNewChat,
        toggleChat,
        dismissMascot,
        showMascot,
        sendMessage,
        sendQuick,
        requestAdmin,
        cancelQueue
    };
})();
</script>
<script src="/assets/js/live-chat-avoid.js?v=<?= filemtime(__DIR__ . '/../assets/js/live-chat-avoid.js') ?>" defer></script>
<!-- End Wanawan Live Support Floating Widget -->
