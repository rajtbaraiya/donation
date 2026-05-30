<?php
/**
 * Share&Care - Blogs Section & Sustainability Guide
 */
$page_title = "Sustainability & Reuse Articles";
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

$database = new Database();
$db = $database->getConnection();

$blogs = [];
try {
    $query = "SELECT * FROM blogs ORDER BY created_at DESC";
    $stmt = $db->query($query);
    $blogs = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Blog fetch error: " . $e->getMessage());
}

include_once __DIR__ . '/../includes/header.php';
?>

<!-- Blog Header -->
<div class="bg-success text-white py-4 mb-4" style="background: linear-gradient(135deg, #2E7D32, #1b5e20) !important;">
    <div class="container text-center">
        <h2 class="fw-bold font-heading mb-1"><i class="bi bi-book-half me-2"></i>Ecology & Recycling Blog</h2>
        <p class="mb-0 text-white-50">Educational guides, tips on zero-waste, and recycling audits for your household closet</p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">
        <!-- Main Blog Articles -->
        <div class="col-lg-8">
            <?php if (empty($blogs)): ?>
                <div class="text-center py-5 bg-white rounded-3 shadow-sm border">
                    <i class="bi bi-journal-x text-muted display-3 mb-3"></i>
                    <h4 class="fw-bold">No Articles Posted Yet</h4>
                    <p class="text-secondary mb-0">Check back later for sustainable living guidelines!</p>
                </div>
            <?php else: ?>
                <?php foreach ($blogs as $blog): ?>
                    <article class="card card-premium p-4 p-md-5 mb-4" id="post-<?php echo $blog['id']; ?>" data-aos="fade-up">
                        <span class="badge badge-sustainability mb-3 d-inline-block" style="width: max-content;">Eco Guidelines</span>
                        <h2 class="fw-bold font-heading mb-3 text-dark"><?php echo sanitize($blog['title']); ?></h2>
                        
                        <div class="d-flex gap-3 text-muted small mb-4">
                            <span><i class="bi bi-person me-1 text-success"></i>By <?php echo sanitize($blog['author']); ?></span>
                            <span><i class="bi bi-calendar me-1 text-success"></i><?php echo format_date($blog['created_at']); ?></span>
                        </div>

                        <!-- Short mockup image for placeholder -->
                        <div class="blog-guide-card border rounded-4 mb-4 p-4 text-center">
                            <i class="bi bi-globe-americas fs-1 mb-2"></i>
                            <h6 class="fw-bold">Zero-Waste Impact Guide</h6>
                            <p class="mb-0">Recycle. Reuse. Repair. Divert clothes and appliances from local landfills.</p>
                        </div>

                        <p class="text-secondary leading-relaxed mb-0" style="font-size: 1.05rem; line-height: 1.7;">
                            <?php echo nl2br(sanitize($blog['content'])); ?>
                        </p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Sidebar Widgets -->
        <div class="col-lg-4">
            <!-- Impact Facts -->
            <div class="card glass-panel p-4 mb-4" data-aos="fade-left">
                <h5 class="fw-bold mb-3 font-heading text-success"><i class="bi bi-info-square me-2"></i>Ecology Facts</h5>
                <div class="small text-secondary">
                    <div class="p-3 bg-light rounded-3 mb-3 border-start border-success border-3">
                        <strong>2,700 Liters</strong> of water is saved for every single cotton shirt donated and cycled through local reuse loops.
                    </div>
                    <div class="p-3 bg-light rounded-3 mb-3 border-start border-success border-3">
                        <strong>85% of textiles</strong> end up in landfills or incineration furnaces, creating unnecessary methane pollutants.
                    </div>
                    <div class="p-3 bg-light rounded-3 mb-0 border-start border-success border-3">
                        <strong>Doubling furniture use</strong> service life from 5 to 10 years reduces manufacturing carbon costs by over 40%.
                    </div>
                </div>
            </div>

            <!-- Categories Widget -->
            <div class="card glass-panel p-4" data-aos="fade-left" data-aos-delay="100">
                <h5 class="fw-bold mb-3 font-heading text-dark"><i class="bi bi-tags me-2 text-success"></i>Popular Topics</h5>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-light text-success border px-3 py-2 rounded">Zero Waste</span>
                    <span class="badge bg-light text-success border px-3 py-2 rounded">Textile Cycling</span>
                    <span class="badge bg-light text-success border px-3 py-2 rounded">Upcycling Wood</span>
                    <span class="badge bg-light text-success border px-3 py-2 rounded">Green Cities</span>
                    <span class="badge bg-light text-success border px-3 py-2 rounded">Charity Hubs</span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
