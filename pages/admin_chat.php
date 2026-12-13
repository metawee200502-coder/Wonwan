<?php
session_start();
require_once __DIR__ . '/../config/config.php';
if (empty($_SESSION['user_id'])) {
    header('Location:login.php');
    exit();
}
$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['publisher_admin', 'shop_admin'], true)) {
    header('Location:home.php');
    exit();
}
$type = $role === 'publisher_admin' ? 'publisher' : 'shop';
if ($type === 'publisher') {
    $q = $pdo->prepare(
        'SELECT p.publisher_id id,p.company_name name FROM publisher_staff ps JOIN publishers p ON p.publisher_id=ps.publisher_id WHERE ps.user_id=? LIMIT 1'
    );
} else {
    $q = $pdo->prepare(
        'SELECT s.shop_id id,s.shop_name name FROM shop_staff ss JOIN shops s ON s.shop_id=ss.shop_id WHERE ss.user_id=? LIMIT 1'
    );
}
$q->execute([$userId]);
$seller = $q->fetch(PDO::FETCH_ASSOC);
if (!$seller) {
    exit('ไม่พบร้าน');
}
$sellerId = (int) $seller['id'];
$seller_name = $seller['name'];
$active_menu = 'support';
if (empty($_SESSION['admin_chat_csrf'])) {
    $_SESSION['admin_chat_csrf'] = bin2hex(random_bytes(24));
}
$conversationId = (int) ($_GET['conversation'] ?? ($_POST['conversation_id'] ?? 0));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    if (!hash_equals($_SESSION['admin_chat_csrf'], $_POST['csrf_token'] ?? '')) {
        exit('คำขอไม่ถูกต้อง');
    }
    $text = trim($_POST['message_text'] ?? '');
    $q = $pdo->prepare('SELECT * FROM chat_conversations WHERE conversation_id=? AND seller_type=? AND seller_id=?');
    $q->execute([$conversationId, $type, $sellerId]);
    $conv = $q->fetch(PDO::FETCH_ASSOC);
    if ($conv && $text !== '') {
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'INSERT INTO chat_messages(conversation_id,sender_user_id,message_text) VALUES(?,?,?)'
            )->execute([$conversationId, $userId, $text]);
            $pdo->prepare('UPDATE chat_conversations SET last_message_at=NOW() WHERE conversation_id=?')->execute([
                $conversationId
            ]);
            wanawanNotifyUser(
                $pdo,
                (int) $conv['customer_user_id'],
                'ข้อความใหม่จากร้านค้า',
                mb_strimwidth($text, 0, 120, '…'),
                'chat',
                ['chat_conversation_id' => $conversationId]
            );
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
    header('Location:admin_chat.php?conversation=' . $conversationId);
    exit();
}
$q = $pdo->prepare(
    'SELECT c.*,u.display_name,u.profile_image,(SELECT message_text FROM chat_messages WHERE conversation_id=c.conversation_id ORDER BY message_id DESC LIMIT 1) last_text FROM chat_conversations c JOIN users u ON u.user_id=c.customer_user_id WHERE c.seller_type=? AND c.seller_id=? ORDER BY c.last_message_at DESC,c.updated_at DESC'
);
$q->execute([$type, $sellerId]);
$threads = $q->fetchAll(PDO::FETCH_ASSOC);
$active = null;
$messages = [];
$book = null;
if ($conversationId) {
    $q = $pdo->prepare(
        'SELECT c.*,u.display_name FROM chat_conversations c JOIN users u ON u.user_id=c.customer_user_id WHERE c.conversation_id=? AND c.seller_type=? AND c.seller_id=?'
    );
    $q->execute([$conversationId, $type, $sellerId]);
    $active = $q->fetch(PDO::FETCH_ASSOC);
    if ($active) {
        $q = $pdo->prepare(
            'SELECT m.*,u.display_name FROM chat_messages m JOIN users u ON u.user_id=m.sender_user_id WHERE m.conversation_id=? ORDER BY m.message_id'
        );
        $q->execute([$conversationId]);
        $messages = $q->fetchAll(PDO::FETCH_ASSOC);
        $pdo->prepare('UPDATE chat_messages SET is_read=1 WHERE conversation_id=? AND sender_user_id<>?')->execute([
            $conversationId,
            $userId
        ]);
        if ($active['referenced_book_id']) {
            $q = $pdo->prepare('SELECT * FROM books WHERE book_id=?');
            $q->execute([$active['referenced_book_id']]);
            $book = $q->fetch(PDO::FETCH_ASSOC);
        }
    }
}
if ($active) {
    $peerProfile = $pdo->prepare('SELECT profile_image FROM users WHERE user_id=?');
    $peerProfile->execute([(int) $active['customer_user_id']]);
    $active['profile_image'] = $peerProfile->fetchColumn() ?: null;
}
$threadUnreadStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM chat_messages WHERE conversation_id=? AND is_read=0 AND sender_user_id=?'
);
foreach ($threads as &$thread) {
    $threadUnreadStmt->execute([(int) $thread['conversation_id'], (int) $thread['customer_user_id']]);
    $thread['unread_count'] = (int) $threadUnreadStmt->fetchColumn();
}
unset($thread);
function acImg(?string $v): ?string
{
    $url = wanawanImageUrl($v, '', 'books');
    return $url === '' ? null : $url;
}
$adminChatError = trim((string) ($_GET['error'] ?? ''));
// ข้อความล่าสุดของร้านที่ลูกค้าอ่านแล้ว (แสดง "อ่านแล้ว" ใต้ข้อความนั้น)
$lastReadOwnMessageId = 0;
foreach ($messages as $message) {
    if ((int) $message['sender_user_id'] === (int) $_SESSION['user_id'] && (int) $message['is_read'] === 1) {
        $lastReadOwnMessageId = (int) $message['message_id'];
    }
}
$media = array_map(
    fn($m) => $m['image_path']
        ? [
            'url' => '/pages/' . ltrim(str_replace('\\', '/', $m['image_path']), '/'),
            'type' => $m['media_type'] ?: 'image'
        ]
        : null,
    $messages
);
$adminChatLive = [
    'conversationId' => $conversationId,
    'lastMessageId' => $messages ? (int) end($messages)['message_id'] : 0,
    'peerImage' => acImg($active['profile_image'] ?? null),
    'peerName' => $active['display_name'] ?? 'ลูกค้า',
    'threadProfiles' => array_map(
        fn($thread) => [
            'id' => (int) $thread['conversation_id'],
            'image' => acImg($thread['profile_image'] ?? null),
            'name' => $thread['display_name'] ?? 'ลูกค้า',
            'unread' => (int) ($thread['unread_count'] ?? 0)
        ],
        $threads
    )
];
$previousDate = '';
?>

<!doctype html>
<html lang="th">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>กล่องข้อความลูกค้า - วนวรรณ</title>
        <?php require __DIR__ . '/../components/head_styles.php'; ?>
        <style>
            * {
                box-sizing: border-box;
            }
            body {
                margin: 0;
                font-family: var(--font-family);
                background: #fff;
            }
            .main {
                margin-left: 260px;
                width: calc(100% - 260px);
                padding: 26px 16px;
            }
            .chat {
                height: calc(100vh - 52px);
                display: grid;
                grid-template-columns: 290px 1fr 285px;
                border: 1px solid #ccd3c5;
                border-radius: 14px;
                overflow: hidden;
            }
            .threads {
                border-right: 1px solid #ccd3c5;
            }
            .threads h2,
            .chat-head,
            .product h3 {
                padding: 20px;
                margin: 0;
                color: var(--secondary-color);
                border-bottom: 1px solid #ccd3c5;
            }
            .search {
                margin: 12px;
                padding: 10px;
                border: 1px solid #ccc;
                border-radius: 8px;
                width: calc(100% - 24px);
                font: inherit;
            }
            .thread {
                display: block;
                padding: 16px;
                border-bottom: 1px solid #eee;
                color: inherit;
                text-decoration: none;
            }
            .thread.active {
                background: #e6f0f1;
            }
            .thread small {
                display: block;
                color: var(--text-muted);
                margin-top: 5px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .conversation {
                display: flex;
                flex-direction: column;
            }
            .messages {
                flex: 1;
                padding: 24px;
                overflow: auto;
                background: #fbf9f7;
            }
            .bubble {
                max-width: 72%;
                padding: 13px 16px;
                border: 1px solid #d8d2cc;
                border-radius: 16px;
                margin-bottom: 14px;
                background: #fff;
            }
            .bubble.mine {
                margin-left: auto;
                background: #d18aa7;
                color: #fff;
                border-color: #d18aa7;
            }
            .bubble time {
                display: block;
                text-align: right;
                font-size: 10px;
                opacity: 0.7;
            }
            .composer {
                display: flex;
                gap: 9px;
                padding: 14px;
                border-top: 1px solid #ddd;
            }
            .composer input {
                flex: 1;
                padding: 12px 16px;
                border: 1px solid #ccc;
                border-radius: 22px;
                font: inherit;
            }
            .composer button {
                width: 46px;
                border: 0;
                border-radius: 50%;
                background: #d18aa7;
                color: #fff;
            }
            .product {
                border-left: 1px solid #ccd3c5;
            }
            .product-card {
                margin: 18px;
                padding: 12px;
                border: 1px solid #ccd3c5;
                border-radius: 12px;
            }
            .product-card img {
                width: 100%;
                height: 220px;
                object-fit: cover;
                border-radius: 8px;
            }
            .product-card strong {
                display: block;
                margin: 10px 0;
                color: var(--secondary-color);
            }
            .empty {
                display: grid;
                place-items: center;
                color: var(--text-muted);
            }
            @media (max-width: 1000px) {
                .chat {
                    grid-template-columns: 250px 1fr;
                }
                .product {
                    display: none;
                }
            }
            @media (max-width: 800px) {
                .main {
                    margin: 0;
                    width: 100%;
                }
                .chat {
                    grid-template-columns: 1fr;
                }
                .threads {
                    display: none;
                }
            }
        </style>
    </head>
    <body>
        <?php include __DIR__.'/../components/sidebar.php';?>
        <main class="main">
            <div class="chat">
                <aside class="threads">
                    <div style="padding:12px 16px;background:#fdf2f5;border-bottom:1px solid #f0ccd5;display:flex;align-items:center;justify-content:space-between;gap:8px;"><span style="font-size:12px;color:#87384a;font-weight:600;">🌸 Live Support</span><button type="button" onclick="if(window.wanawanChat){wanawanChat.openAndRequestAdmin();}" style="background:linear-gradient(135deg,#b05467,#C97B8B);color:#fff;border:none;border-radius:12px;padding:5px 12px;font-size:11.5px;font-weight:600;cursor:pointer;box-shadow:0 2px 6px rgba(201,123,139,0.3);">ติดต่อ Super Admin</button>
                    </div>
                    <h2>ข้อความลูกค้า</h2>
                    <input class="search" placeholder="ค้นหาบทสนทนา..."><?php foreach($threads as $t):?><a class="thread <?=$conversationId==(int)$t['conversation_id']?'active':''?>" href="?conversation=<?=$t['conversation_id']?>"><strong><?=htmlspecialchars($t['display_name']?:'ลูกค้า')?></strong><small><?=htmlspecialchars($t['last_text']?:'เริ่มต้นบทสนทนา')?></small></a><?php endforeach;?>
                </aside>
                <?php if(!$active):?>
                    <section class="empty" style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:40px;text-align:center;">
                        <div style="font-size:42px;margin-bottom:10px;">💬</div>
                        <div style="font-size:16px;font-weight:600;color:#555;margin-bottom:6px;">กล่องข้อความพูดคุยกับลูกค้า</div>
                        <p style="font-size:13px;color:#888;max-width:320px;margin:0 0 20px;">เลือกรายการบทสนทนาจากแถบด้านซ้ายเพื่อตอบคำถามลูกค้า</p>
                        <div style="background:#fff5f7;border:1.5px dashed #f2b3c2;border-radius:16px;padding:18px 22px;max-width:380px;">
                            <div style="font-size:13.5px;font-weight:700;color:#87384a;margin-bottom:4px;">ต้องการติดต่อ Super Admin หรือคุยกับบอท?</div>
                            <p style="font-size:12px;color:#666;margin:0 0 12px;line-height:1.4;">สอบถามค่า GP 15%, รายงาน Excel, คลังสินค้า หรือส่งคำขอช่วยเหลือ</p>
                            <button type="button" onclick="if(window.wanawanChat){wanawanChat.openAndRequestAdmin();}" style="background:linear-gradient(135deg,#b05467,#C97B8B);color:#fff;border:none;border-radius:20px;padding:8px 20px;font-size:13px;font-weight:600;cursor:pointer;box-shadow:0 3px 10px rgba(201,123,139,0.3);display:inline-flex;align-items:center;gap:6px;"><span>🌸</span> ขอคุยกับ Super Admin / น้องพิงค์ AI</button>
                        </div>
                    </section>
                    <aside class="product"></aside>
                <?php else:?>
                    <section class="conversation">
                        <h2 class="chat-head"><?=htmlspecialchars($active['display_name']?:'ลูกค้า')?></h2>
                        <?php if($adminChatError!==''):?>
                            <div class="admin-chat-error"><?=htmlspecialchars($adminChatError)?></div>
                        <?php endif;?>
                        <div class="messages">
                            <?php foreach($messages as $m):$timestamp=strtotime($m['created_at']);$dateKey=date('Y-m-d',$timestamp);if($dateKey!==$previousDate):$previousDate=$dateKey;?>
                                    <div class="chat-date-divider"><span><?=date('d/m/Y',$timestamp)?></span>
                                    </div>
                                <?php endif;?>
                                <div class="bubble <?=$m['sender_user_id']==$userId?'mine':''?>" data-message-id="<?=(int)$m['message_id']?>" data-date="<?=$dateKey?>">
                                    <?=nl2br(htmlspecialchars($m['message_text']))?><time><?=date('H:i',strtotime($m['created_at']))?></time><?php if((int)$m['message_id']===$lastReadOwnMessageId):?><span class="read-receipt">อ่านแล้ว</span>
                                    <?php endif;?>
                                </div>
                            <?php endforeach;?>
                        </div>
                        <form class="composer" id="adminChatComposer" method="post" enctype="multipart/form-data" action="/pages/handlers/admin_chat_send_message.php"><label class="admin-chat-attach" title="แนบรูปภาพหรือวิดีโอ">＋<input id="adminChatMedia" type="file" name="chat_media" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime"></label><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['admin_chat_csrf'])?>"><input type="hidden" name="conversation_id" value="<?=$conversationId?>"><input name="message_text" placeholder="พิมพ์ข้อความตอบ..." autocomplete="off"><button name="send_message">➤</button>
                        </form>
                    </section>
                    <aside class="product">
                        <h3>ข้อมูลสินค้าที่ถามถึง</h3>
                        <?php if($book):?>
                            <div class="product-card">
                                <?php if($img=acImg($book['image_cover'])):?>
                                    <img src="<?=htmlspecialchars($img)?>"><?php endif;?><strong><?=htmlspecialchars($book['title'])?></strong><span>฿<?=number_format($book['price'],2)?></span>
                                <p>คงเหลือ <?=number_format($book['stock_quantity'])?> เล่ม</p>
                            </div>
                        <?php else:?>
                            <div class="empty" style="padding:50px">บทสนทนาทั่วไป</div>
                        <?php endif;?>
                    </aside>
                <?php endif;?>
            </div>
        </main>
        <script>
            window.wanawanAdminChat = <?=json_encode($adminChatLive,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?>;
        </script>
        <script src="/assets/js/admin-chat-live.js?v=<?=filemtime(__DIR__ . '/../assets/js/admin-chat-live.js')?>" defer></script>
        <style>
            .composer {
                position: relative;
                align-items: center;
            }
            .admin-chat-attach {
                width: 44px;
                height: 44px;
                flex: 0 0 44px;
                border: 1px solid #d18aa7;
                border-radius: 50%;
                display: grid;
                place-items: center;
                color: #b85c80;
                font-size: 25px;
                cursor: pointer;
                background: #fff;
            }
            .admin-chat-attach:hover {
                background: #fae8ef;
            }
            .admin-chat-attach input {
                position: absolute !important;
                width: 1px !important;
                height: 1px !important;
                opacity: 0 !important;
                pointer-events: none;
            }
            .admin-media-preview {
                position: absolute;
                left: 14px;
                bottom: 72px;
                padding: 7px;
                border: 1px solid #e4d3da;
                border-radius: 11px;
                background: #fff;
                box-shadow: 0 5px 18px #633b4b22;
                z-index: 6;
            }
            .admin-media-preview img,
            .admin-media-preview video {
                display: block;
                width: 130px;
                height: 90px;
                object-fit: cover;
                border-radius: 7px;
            }
            .admin-media-preview button {
                position: absolute;
                right: -8px;
                top: -8px;
                width: 24px;
                height: 24px;
                border: 0;
                border-radius: 50%;
                background: #b94f62;
                color: #fff;
                cursor: pointer;
            }
            .bubble .chat-media {
                display: block;
                width: min(320px, 100%);
                max-height: 360px;
                object-fit: cover;
                border-radius: 10px;
                margin: 4px 0 7px;
            }
            .admin-chat-error {
                margin: 8px 14px;
                padding: 9px 12px;
                border-radius: 8px;
                background: #fde5e3;
                color: #a63838;
                font-size: 13px;
            }
        </style>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const media = <?=json_encode($media,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?>;
                document.querySelectorAll('.messages .bubble').forEach((bubble, index) => {
                    const item = media[index];
                    if (!item) return;
                    const element = document.createElement(item.type === 'video' ? 'video' : 'img');
                    element.className = 'chat-media';
                    element.src = item.url;
                    if (item.type === 'video') {
                        element.controls = true;
                        element.preload = 'metadata';
                    }
                    bubble.insertBefore(element, bubble.querySelector('time'));
                });
                const input = document.getElementById('adminChatMedia'),
                    form = document.getElementById('adminChatComposer');
                input?.addEventListener('change', () => {
                    form.querySelector('.admin-media-preview')?.remove();
                    const file = input.files[0];
                    if (!file) return;
                    const box = document.createElement('div');
                    box.className = 'admin-media-preview';
                    const preview = document.createElement(file.type.startsWith('video/') ? 'video' : 'img');
                    preview.src = URL.createObjectURL(file);
                    if (preview.tagName === 'VIDEO') {
                        preview.muted = true;
                        preview.controls = true;
                    }
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.textContent = '×';
                    remove.onclick = () => {
                        input.value = '';
                        box.remove();
                    };
                    box.append(preview, remove);
                    form.append(box);
                });
            });
        </script>
    </body>
</html>

