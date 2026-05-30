<?php
/**
 * Share&Care - Admin System Reports Console
 */
$page_title = "Admin System Performance Reports";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

restrict_to_admin();

$database = new Database();
$db = $database->getConnection();

// Reports data summaries
$users_count = 0;
$donations_count = 0;
$delivered_count = 0;
$contact_messages_count = 0;

$categories_data = [];
$recent_messages = [];

try {
    $users_count = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $donations_count = $db->query("SELECT COUNT(*) FROM donations")->fetchColumn();
    $delivered_count = $db->query("SELECT COUNT(*) FROM donations WHERE status = 'delivered'")->fetchColumn();
    $contact_messages_count = $db->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();

    $categories_data = $db->query("SELECT category, COUNT(*) as count, SUM(quantity) as qty FROM donations GROUP BY category")->fetchAll();
    $recent_messages = $db->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 5")->fetchAll();
} catch (Exception $e) {
    error_log("Failed to build admin reports summaries: " . $e->getMessage());
}

include_once __DIR__ . '/../../includes/header.php';
?>

<!-- Printable CSS rules -->
<style>
@media print {
    body * { visibility: hidden; }
    #printableReportArea, #printableReportArea * { visibility: visible; }
    #printableReportArea { position: absolute; left: 0; top: 0; width: 100%; }
    .no-print { display: none !important; }
}
</style>

<div class="dashboard-wrapper">
    <?php include_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-content">
        <!-- Header -->
        <div class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <button id="sidebarCollapse" class="btn btn-outline-success d-lg-none me-2">
                    <i class="bi bi-list"></i>
                </button>
                <h3 class="fw-bold font-heading mb-1 text-success">System Reports</h3>
                <p class="text-secondary small mb-0">Generate, review, and print platform-wide reuse statistics audits</p>
            </div>
            
            <button onclick="window.print()" class="btn btn-success fw-bold d-flex align-items-center gap-2">
                <i class="bi bi-printer-fill"></i> Print Report Document
            </button>
        </div>

        <!-- Printable Area Wrapper -->
        <div id="printableReportArea">
            <div class="card card-premium bg-white p-4 p-md-5 mb-4" data-aos="fade-up">
                <!-- Document Header -->
                <div class="border-bottom border-secondary pb-4 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h2 class="fw-bold text-success font-heading mb-1"><i class="bi bi-recycle text-success me-2"></i>Share&Care Audit</h2>
                        <span class="text-secondary small">Circular Ecology Reuse Metrics Documentation</span>
                    </div>
                    <div class="text-md-end">
                        <div class="fw-bold text-dark">Date Generated:</div>
                        <span class="text-muted small"><?php echo date('d F Y, h:i A'); ?></span>
                    </div>
                </div>

                <!-- KPI stats layout -->
                <div class="row g-4 mb-5 text-center">
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded border">
                            <h4 class="fw-bold text-dark mb-0"><?php echo $users_count; ?></h4>
                            <span class="text-muted small">Registered Accounts</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded border">
                            <h4 class="fw-bold text-dark mb-0"><?php echo $donations_count; ?></h4>
                            <span class="text-muted small">Items Logged</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded border">
                            <h4 class="fw-bold text-success mb-0"><?php echo $delivered_count; ?></h4>
                            <span class="text-muted small">Items Delivered</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded border">
                            <h4 class="fw-bold text-primary mb-0"><?php echo $contact_messages_count; ?></h4>
                            <span class="text-muted small">Support Tickets</span>
                        </div>
                    </div>
                </div>

                <!-- Category Breakdown Table -->
                <h5 class="fw-bold font-heading text-dark mb-3"><i class="bi bi-file-earmark-bar-graph me-2 text-success"></i>Category Distribution Index</h5>
                <div class="table-responsive mb-5">
                    <table class="table table-bordered align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>Category Category Name</th>
                                <th>Individual Listings</th>
                                <th>Total Stock Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories_data as $cat): ?>
                                <tr>
                                    <td class="text-capitalize fw-semibold"><?php echo sanitize($cat['category']); ?></td>
                                    <td><?php echo intval($cat['count']); ?> items</td>
                                    <td><?php echo intval($cat['qty']); ?> units</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Contact Messages breakdown -->
                <h5 class="fw-bold font-heading text-dark mb-3"><i class="bi bi-chat-left-text me-2 text-success"></i>Recent Support Inquiries</h5>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Sender Name</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Received Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_messages)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-3 text-secondary">No support entries recorded.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_messages as $msg): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?php echo sanitize($msg['name']); ?></div>
                                            <span class="text-muted font-monospace" style="font-size:0.7rem;"><?php echo sanitize($msg['email']); ?></span>
                                        </td>
                                        <td class="fw-semibold text-dark"><?php echo sanitize($msg['subject'] ?? 'No Subject'); ?></td>
                                        <td class="text-secondary" style="font-size:0.75rem;"><?php echo sanitize($msg['message']); ?></td>
                                        <td><?php echo format_date($msg['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
