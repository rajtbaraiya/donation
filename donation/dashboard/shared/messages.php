<?php
/**
 * Share&Care - Dynamic Live Chat Messaging Interface
 */
$page_title = "Messaging Chatroom";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

check_login();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$database = new Database();
$db = $database->getConnection();

$request_id = isset($_GET['request_id']) ? intval($_GET['request_id']) : 0;

$active_thread = null;
$chat_threads = [];

try {
    // 1. Fetch user's active messaging threads
    // User can be a requester (receiver) or listing owner (donor)
    $threads_query = "SELECT r.id as request_id, r.status as request_status, d.title as item_title, 
                      u_req.name as requester_name, u_don.name as donor_name, u_req.id as requester_id, u_don.id as donor_id
                      FROM requests r
                      JOIN donations d ON r.donation_id = d.id
                      JOIN users u_req ON r.requester_id = u_req.id
                      JOIN users u_don ON d.donor_id = u_don.id
                      WHERE r.requester_id = :uid OR d.donor_id = :uid
                      ORDER BY r.requested_date DESC";
    $t_stmt = $db->prepare($threads_query);
    $t_stmt->execute([':uid' => $user_id]);
    $chat_threads = $t_stmt->fetchAll();

    // If no request_id is provided but threads exist, load the first thread automatically
    if ($request_id === 0 && !empty($chat_threads)) {
        $request_id = $chat_threads[0]['request_id'];
    }

    // 2. Fetch details for active thread
    if ($request_id > 0) {
        $active_stmt = $db->prepare("SELECT r.*, d.title as item_title, u_req.name as requester_name, u_don.name as donor_name,
                                     u_req.id as requester_id, u_don.id as donor_id
                                     FROM requests r
                                     JOIN donations d ON r.donation_id = d.id
                                     JOIN users u_req ON r.requester_id = u_req.id
                                     JOIN users u_don ON d.donor_id = u_don.id
                                     WHERE r.id = :rid AND (r.requester_id = :uid OR d.donor_id = :uid) LIMIT 1");
        $active_stmt->execute([':rid' => $request_id, ':uid' => $user_id]);
        if ($active_stmt->rowCount() > 0) {
            $active_thread = $active_stmt->fetch();
        }
    }
} catch (Exception $e) {
    error_log("Failed to load chat thread summaries: " . $e->getMessage());
}

include_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-content">
        <!-- Header -->
        <div class="mb-4 d-flex align-items-center gap-3">
            <button id="sidebarCollapse" class="btn btn-outline-success d-lg-none">
                <i class="bi bi-list"></i>
            </button>
            <div>
                <h3 class="fw-bold font-heading mb-1 text-success">Live Chat System</h3>
                <p class="text-secondary small mb-0">Coordinate drop-off coordinates or clarify item fit specifications directly</p>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left Side: Threads List -->
            <div class="col-lg-4" data-aos="fade-right">
                <div class="card card-premium bg-white p-4 h-100">
                    <h5 class="fw-bold mb-4 font-heading text-dark border-bottom pb-2"><i class="bi bi-chat-left-dots-fill text-success me-2"></i>Active Chats</h5>
                    
                    <?php if (empty($chat_threads)): ?>
                        <div class="text-center py-5 text-secondary">
                            <i class="bi bi-chat-quote display-4 text-muted mb-2"></i>
                            <p class="mb-0">No active messaging chats.</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush" style="max-height: 400px; overflow-y: auto;">
                            <?php foreach ($chat_threads as $th): ?>
                                <?php
                                $other_party = ($user_id == $th['requester_id']) ? $th['donor_name'] : $th['requester_name'];
                                $is_active = ($request_id === $th['request_id']);
                                ?>
                                <a href="<?php echo BASE_URL; ?>dashboard/shared/messages.php?request_id=<?php echo $th['request_id']; ?>" 
                                   class="list-group-item list-group-item-action border-light rounded-3 mb-2 p-3 <?php echo $is_active ? 'bg-success bg-opacity-10 border-success border-1' : 'bg-light border-0'; ?>">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <h6 class="fw-bold mb-0 text-dark small text-truncate" style="max-width: 140px;"><?php echo sanitize($other_party); ?></h6>
                                        <span class="badge text-capitalize <?php echo ($th['request_status'] === 'approved') ? 'bg-success' : 'bg-secondary'; ?>" style="font-size:0.6rem;">
                                            <?php echo sanitize($th['request_status']); ?>
                                        </span>
                                    </div>
                                    <p class="text-secondary small mb-0 text-truncate font-heading fw-medium"><?php echo sanitize($th['item_title']); ?></p>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Side: Active Thread Chat room -->
            <div class="col-lg-8" data-aos="fade-left">
                <?php if (!$active_thread): ?>
                    <div class="card card-premium bg-white p-5 text-center h-100 d-flex flex-column align-items-center justify-content-center">
                        <i class="bi bi-chat-dots text-muted display-3 mb-3"></i>
                        <h5 class="fw-bold">Welcome to Live Chat</h5>
                        <p class="text-secondary small mb-0">Select an active contact thread on the left side to begin coordination.</p>
                    </div>
                <?php else: ?>
                    <?php
                    $partner_name = ($user_id == $active_thread['requester_id']) ? $active_thread['donor_name'] : $active_thread['requester_name'];
                    $partner_id = ($user_id == $active_thread['requester_id']) ? $active_thread['donor_id'] : $active_thread['requester_id'];
                    ?>
                    <div class="card card-premium bg-white p-4 h-100 d-flex flex-column">
                        <!-- Partner Header Info -->
                        <div class="d-flex justify-content-between align-items-center border-bottom border-light pb-3 mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-success text-white rounded-circle fw-bold text-center" style="width: 40px; height: 40px; line-height: 40px;">
                                    <?php echo strtoupper(substr($partner_name, 0, 1)); ?>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark font-heading"><?php echo sanitize($partner_name); ?></h6>
                                    <span class="text-muted small" style="font-size:0.75rem;"><i class="bi-gift-fill text-success small me-1"></i>Listing: <?php echo sanitize($active_thread['item_title']); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Chat messages Container -->
                        <div class="chat-messages mb-3" id="chatMessagesArea">
                            <!-- Populated in Real-time via JavaScript Fetch Polling -->
                        </div>

                        <!-- Chat Input Form -->
                        <form id="chatForm" class="mt-auto">
                            <input type="hidden" id="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">
                            <input type="hidden" id="request_id" value="<?php echo $request_id; ?>">
                            <input type="hidden" id="receiver_id" value="<?php echo $partner_id; ?>">
                            <input type="hidden" id="sender_id" value="<?php echo $user_id; ?>">

                            <div class="input-group">
                                <input type="text" id="chatInput" class="form-control bg-light py-2.5" placeholder="Type message coordinates or instructions..." required autocomplete="off">
                                <button type="submit" class="btn btn-success fw-bold px-4"><i class="bi bi-send-fill"></i> Send</button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($active_thread): ?>
<!-- Live Messaging JavaScript Polling -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const messagesArea = document.getElementById("chatMessagesArea");
    const chatForm = document.getElementById("chatForm");
    const chatInput = document.getElementById("chatInput");
    
    const requestId = document.getElementById("request_id").value;
    const receiverId = document.getElementById("receiver_id").value;
    const senderId = document.getElementById("sender_id").value;

    // Load Chat messages
    function loadMessages() {
        fetch(`<?php echo BASE_URL; ?>api/chat-handler.php?request_id=${requestId}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    let html = '';
                    if (data.messages.length === 0) {
                        html = `<div class="text-center text-muted small py-5 italic">No message exchange history. Write a greeting to initiate conversation.</div>`;
                    } else {
                        data.messages.forEach(msg => {
                            const isSent = (msg.sender_id == senderId);
                            const bubbleClass = isSent ? 'sent' : 'received';
                            html += `
                                <div class="chat-bubble ${bubbleClass}">
                                    ${escapeHtml(msg.message)}
                                    <div class="chat-meta small">${msg.sent_at}</div>
                                </div>
                            `;
                        });
                    }
                    
                    // Determine if scroll is near bottom before update to maintain view
                    const isNearBottom = messagesArea.scrollHeight - messagesArea.clientHeight - messagesArea.scrollTop < 120;
                    messagesArea.innerHTML = html;
                    
                    if (isNearBottom || messagesArea.scrollTop === 0) {
                        messagesArea.scrollTop = messagesArea.scrollHeight;
                    }
                }
            })
            .catch(err => console.error("Chat fetch error", err));
    }

    // Escape script inputs
    function escapeHtml(text) {
        return text
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Submit Text Message
    chatForm.addEventListener("submit", function(e) {
        e.preventDefault();
        const text = chatInput.value.trim();
        const csrfToken = document.getElementById("csrf_token").value;

        if (text === '') return;

        chatInput.value = '';

        fetch("<?php echo BASE_URL; ?>api/chat-handler.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: `request_id=${requestId}&receiver_id=${receiverId}&message=${encodeURIComponent(text)}&csrf_token=${csrfToken}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                loadMessages();
            } else {
                Swal.fire('Error', data.message || 'Failed to transmit message.', 'error');
            }
        })
        .catch(err => console.error("Chat send error", err));
    });

    // Run first load and set interval polling
    loadMessages();
    setInterval(loadMessages, 3000); // Poll every 3 seconds for instant-like chat experience
});
</script>
<?php endif; ?>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
