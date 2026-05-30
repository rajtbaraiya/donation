<?php
/**
 * Share&Care - NGOs Partners List
 */
$page_title = "Verified NGO Partners";
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

$database = new Database();
$db = $database->getConnection();

$ngos = [];
try {
    // Select NGOs details alongside user accounts
    $query = "SELECT n.*, u.name, u.email, u.phone, u.city 
              FROM ngos n 
              JOIN users u ON n.user_id = u.id 
              ORDER BY n.is_verified DESC, u.name ASC";
    $stmt = $db->query($query);
    $ngos = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("NGO fetch error: " . $e->getMessage());
}

include_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-success text-white py-4 mb-4" style="background: linear-gradient(135deg, #1b5e20, #2E7D32) !important;">
    <div class="container text-center">
        <h2 class="fw-bold font-heading mb-1"><i class="bi bi-building-check me-2"></i>Verified NGO Network</h2>
        <p class="mb-0 text-white-50">Charitable foundations, recycling teams, and support centers verified by administrators</p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">
        <?php if (empty($ngos)): ?>
            <div class="col-12 text-center py-5 bg-white rounded-3 shadow-sm border">
                <i class="bi bi-building-exclamation text-muted display-3 mb-3"></i>
                <h4 class="fw-bold">No NGOs Registered Yet</h4>
                <p class="text-secondary mb-0">Be the first NGO to join our eco-friendly network!</p>
            </div>
        <?php else: ?>
            <?php foreach ($ngos as $ngo): ?>
                <div class="col-md-6" data-aos="fade-up">
                    <div class="card card-premium p-4 h-100 position-relative">
                        <!-- Verification Status badge -->
                        <div class="position-absolute top-0 end-0 m-3">
                            <?php if ($ngo['is_verified'] == 1): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-semibold text-uppercase small shadow-sm d-flex align-items-center gap-1">
                                    <i class="bi bi-patch-check-fill"></i> Verified NGO
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-2 rounded-pill fw-semibold text-uppercase small shadow-sm">
                                    Pending Audit
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex align-items-start gap-3 mt-2">
                            <div class="bg-success-subtle text-success rounded-circle text-center fw-bold fs-3" style="width: 60px; height: 60px; line-height: 60px;">
                                <i class="bi bi-building"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h4 class="fw-bold font-heading mb-1 text-dark"><?php echo sanitize($ngo['name']); ?></h4>
                                <span class="text-muted small"><i class="bi bi-file-earmark-text me-1"></i>Reg Code: <?php echo sanitize($ngo['registration_number']); ?></span>
                                <p class="text-secondary small mt-3 leading-relaxed mb-4"><?php echo nl2br(sanitize($ngo['description'] ?? 'No vision statement provided.')); ?></p>
                                
                                <div class="row g-2 border-top border-light pt-3 small text-secondary">
                                    <div class="col-sm-6">
                                        <i class="bi bi-envelope me-1 text-success"></i> <?php echo sanitize($ngo['email']); ?>
                                    </div>
                                    <div class="col-sm-6">
                                        <i class="bi bi-telephone me-1 text-success"></i> <?php echo sanitize($ngo['phone']); ?>
                                    </div>
                                    <div class="col-sm-6">
                                        <i class="bi bi-geo-alt me-1 text-success"></i> Hub Location: <?php echo sanitize($ngo['city']); ?>
                                    </div>
                                    <?php if (!empty($ngo['website'])): ?>
                                        <div class="col-sm-6">
                                            <i class="bi bi-globe me-1 text-success"></i> <a href="http://<?php echo sanitize($ngo['website']); ?>" target="_blank" class="text-decoration-none text-success fw-semibold"><?php echo sanitize($ngo['website']); ?></a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
