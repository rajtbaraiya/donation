<?php
/**
 * Share&Care - Dynamic Landing Page
 */
$page_title = "Share&Care | Sustainability & Reuse Platform";
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Fetch stats and featured data securely with try-catch fallback
$total_users = 120;
$total_donations = 350;
$completed_donations = 185;
$recent_items = [];
$testimonials = [];
$blog_posts = [];

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db) {
        // Fetch stats
        $total_users = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $total_donations = $db->query("SELECT COUNT(*) FROM donations WHERE status != 'spam'")->fetchColumn();
        $completed_donations = $db->query("SELECT COUNT(*) FROM donations WHERE status = 'delivered'")->fetchColumn();
        
        // Fetch 3 recent available donations with their first image
        $query = "SELECT d.*, u.name as donor_name, 
                 (SELECT image_path FROM donation_images WHERE donation_id = d.id LIMIT 1) as image 
                 FROM donations d 
                 JOIN users u ON d.donor_id = u.id 
                 WHERE d.status = 'available' 
                 ORDER BY d.created_at DESC LIMIT 3";
        $recent_items = $db->query($query)->fetchAll();

        // Fetch testimonials
        $testimonials = $db->query("SELECT * FROM testimonials ORDER BY created_at DESC LIMIT 3")->fetchAll();

        // Fetch blog articles
        $blog_posts = $db->query("SELECT * FROM blogs ORDER BY created_at DESC LIMIT 2")->fetchAll();
    }
} catch (Exception $e) {
    // Silent fallback if database setup hasn't run yet
    error_log("Database not ready: " . $e->getMessage());
}

include_once __DIR__ . '/../includes/header.php';
?>

<!-- Hero Section -->
<section class="py-5 overflow-hidden position-relative hero-section">
    <div class="container py-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-6" data-aos="fade-right">
                <span class="badge badge-sustainability mb-3"><i class="bi bi-globe-americas me-2"></i>Empowering Circular Economy</span>
                <h1 class="display-4 fw-extrabold font-heading text-dark mb-3" style="line-height: 1.2;">
                    Give Items a <span class="text-success">Second Life</span>, Support Your Community.
                </h1>
                <p class="lead text-secondary mb-4">
                    Share&Care connects households with verified receivers and NGOs to donate clothing, furniture, books, and household appliances securely. Earn points, generate certificates, and track impact.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?php echo BASE_URL; ?>public/donations.php" class="btn btn-primary btn-lg"><i class="bi bi-search me-2"></i>Browse Donations</a>
                    <a href="<?php echo BASE_URL; ?>dashboard/donor/add-donation.php" class="btn btn-outline-primary btn-lg"><i class="bi bi-gift me-2"></i>Donate Now</a>
                </div>
            </div>
            <div class="col-lg-6" data-aos="fade-left">
                <!-- Premium Graphic Card Grid representing reuse -->
                <div class="position-relative">
                    <div class="glass-panel p-4 p-md-5 position-relative z-2" style="border-radius: 24px;">
                        <h5 class="fw-bold mb-3"><i class="bi bi-lightning-charge text-success me-2"></i>Impact Overview</h5>
                        <div class="row g-3 text-center">
                            <div class="col-6">
                                <div class="p-3 bg-light rounded-3">
                                    <div class="h3 fw-bold text-success mb-1"><?php echo $completed_donations; ?>+</div>
                                    <span class="small text-muted">Items Reused</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 bg-light rounded-3">
                                    <div class="h3 fw-bold text-primary mb-1"><?php echo $total_users; ?>+</div>
                                    <span class="small text-muted">Active Neighbors</span>
                                </div>
                            </div>
                        </div>
                        <div class="mt-4 p-3 bg-success-subtle bg-opacity-50 border border-success-subtle rounded-3 d-flex align-items-center gap-3">
                            <i class="bi bi-recycle text-success fs-2"></i>
                            <div>
                                <h6 class="fw-bold text-success-dark mb-0">Help Reduce Carbon</h6>
                                <p class="small text-secondary mb-0">Recycling a single cotton T-shirt saves up to 2,700 liters of fresh water.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Statistics Counters -->
<section class="py-5 bg-white border-top border-bottom border-light">
    <div class="container">
        <div class="row g-4 justify-content-center">
            <div class="col-md-3 col-sm-6 text-center" data-aos="zoom-in" data-aos-delay="100">
                <div class="counter-box">
                    <div class="counter-val"><?php echo $total_users; ?></div>
                    <p class="text-secondary small fw-medium text-uppercase mb-0">Total Platform Users</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 text-center" data-aos="zoom-in" data-aos-delay="200">
                <div class="counter-box">
                    <div class="counter-val"><?php echo $total_donations; ?></div>
                    <p class="text-secondary small fw-medium text-uppercase mb-0">Donated Items Registered</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 text-center" data-aos="zoom-in" data-aos-delay="300">
                <div class="counter-box">
                    <div class="counter-val"><?php echo $completed_donations; ?></div>
                    <p class="text-secondary small fw-medium text-uppercase mb-0">Successful Deliveries</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 text-center" data-aos="zoom-in" data-aos-delay="400">
                <div class="counter-box">
                    <div class="counter-val">4.9/5</div>
                    <p class="text-secondary small fw-medium text-uppercase mb-0">Community Satisfaction</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Overview -->
<section class="py-5 bg-light">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="fw-bold font-heading">Explore Popular Categories</h2>
            <p class="text-secondary">Select an item category to filter listings instantly</p>
        </div>
        <div class="row g-3 justify-content-center">
            <?php
            $cats = [
                ['name' => 'clothes', 'label' => 'Clothes', 'icon' => 'bi-tags', 'desc' => 'Jackets, shirts, infant clothes'],
                ['name' => 'furniture', 'label' => 'Furniture', 'icon' => 'bi-house-heart', 'desc' => 'Desks, study tables, chairs'],
                ['name' => 'appliances', 'label' => 'Appliances', 'icon' => 'bi-laptop', 'desc' => 'Mixers, iron grids, small ovens'],
                ['name' => 'books', 'label' => 'Books', 'icon' => 'bi-book', 'desc' => 'School prep materials, storybooks'],
                ['name' => 'toys', 'label' => 'Toys & Games', 'icon' => 'bi-controller', 'desc' => 'Board games, puzzles, building blocks'],
                ['name' => 'others', 'label' => 'Others', 'icon' => 'bi-grid-3x3-gap', 'desc' => 'Miscellaneous utility items']
            ];
            foreach ($cats as $c):
            ?>
                <div class="col-lg-2 col-md-4 col-sm-6" data-aos="fade-up">
                    <a href="<?php echo BASE_URL; ?>public/donations.php?category=<?php echo $c['name']; ?>" class="text-decoration-none text-dark">
                        <div class="card card-premium text-center p-4 h-100">
                            <div class="text-success fs-1 mb-2"><i class="bi <?php echo $c['icon']; ?>"></i></div>
                            <h6 class="fw-bold mb-1 font-heading"><?php echo $c['label']; ?></h6>
                            <p class="small text-muted mb-0" style="font-size: 0.75rem;"><?php echo $c['desc']; ?></p>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Donations -->
<section class="py-5 bg-white">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-end mb-5">
            <div>
                <h2 class="fw-bold font-heading mb-1">Featured Available Items</h2>
                <p class="text-secondary mb-0">Claim quality items donated by neighbors in your area</p>
            </div>
            <a href="<?php echo BASE_URL; ?>public/donations.php" class="btn btn-outline-primary d-none d-sm-inline-block">View All Items <i class="bi bi-arrow-right ms-2"></i></a>
        </div>

        <div class="row g-4">
            <?php if (empty($recent_items)): ?>
                <div class="col-12 text-center py-5">
                    <i class="bi bi-box2-open text-muted display-4"></i>
                    <p class="text-secondary mt-3">No available donations listed yet. Be the first to upload an item!</p>
                    <a href="<?php echo BASE_URL; ?>dashboard/donor/add-donation.php" class="btn btn-success"><i class="bi bi-plus-circle me-2"></i>List Item</a>
                </div>
            <?php else: ?>
                <?php foreach ($recent_items as $item): ?>
                    <div class="col-lg-4 col-md-6" data-aos="fade-up">
                        <div class="card card-premium overflow-hidden h-100">
                            <div class="position-relative">
                                <?php if (!empty($item['image'])): ?>
                                    <img src="<?php echo BASE_URL; ?>uploads/items/<?php echo $item['image']; ?>" class="card-img-top" alt="<?php echo sanitize($item['title']); ?>" style="height: 220px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center text-secondary" style="height: 220px;">
                                        <i class="bi bi-image fs-1"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="badge bg-success position-absolute top-0 start-0 m-3 px-3 py-2 text-capitalize"><?php echo sanitize($item['category']); ?></span>
                            </div>
                            <div class="card-body p-4 d-flex flex-column">
                                <span class="small text-secondary fw-semibold text-uppercase mb-1"><i class="bi bi-geo-alt me-1 text-danger"></i><?php echo sanitize($item['city']); ?></span>
                                <h5 class="fw-bold card-title mb-2 font-heading"><?php echo sanitize($item['title']); ?></h5>
                                <p class="card-text text-secondary small text-truncate mb-3"><?php echo sanitize($item['description']); ?></p>
                                
                                <div class="mt-auto d-flex justify-content-between align-items-center pt-3 border-top border-light">
                                    <div class="small">
                                        <span class="text-muted">Condition:</span>
                                        <span class="badge bg-light text-success border border-success-subtle text-capitalize ms-1"><?php echo sanitize($item['item_condition']); ?></span>
                                    </div>
                                    <a href="<?php echo BASE_URL; ?>public/donation-details.php?id=<?php echo $item['id']; ?>" class="btn btn-primary btn-sm py-1.5 px-3">View Details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section class="py-5 bg-light border-top border-bottom border-light">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="fw-bold font-heading">How Share&Care Works</h2>
            <p class="text-secondary">Simplifying recycling and reuse in four seamless steps</p>
        </div>
        <div class="row g-4 text-center">
            <div class="col-md-3" data-aos="fade-up" data-aos-delay="100">
                <div class="p-3">
                    <div class="d-inline-flex align-items-center justify-content-center bg-white text-success rounded-circle shadow-sm fs-2 mb-3" style="width: 70px; height: 70px;">
                        <i class="bi bi-gift-fill"></i>
                    </div>
                    <h5 class="fw-bold font-heading">1. List Items</h5>
                    <p class="text-secondary small">Donors snap photos of surplus clothes or goods and configure pick-up calendars.</p>
                </div>
            </div>
            <div class="col-md-3" data-aos="fade-up" data-aos-delay="200">
                <div class="p-3">
                    <div class="d-inline-flex align-items-center justify-content-center bg-white text-success rounded-circle shadow-sm fs-2 mb-3" style="width: 70px; height: 70px;">
                        <i class="bi bi-patch-check-fill"></i>
                    </div>
                    <h5 class="fw-bold font-heading">2. Review Claims</h5>
                    <p class="text-secondary small">Receivers or verified NGOs request items. Donors accept proposals directly.</p>
                </div>
            </div>
            <div class="col-md-3" data-aos="fade-up" data-aos-delay="300">
                <div class="p-3">
                    <div class="d-inline-flex align-items-center justify-content-center bg-white text-success rounded-circle shadow-sm fs-2 mb-3" style="width: 70px; height: 70px;">
                        <i class="bi bi-truck-flatbed"></i>
                    </div>
                    <h5 class="fw-bold font-heading">3. Track Pickups</h5>
                    <p class="text-secondary small">Monitor delivery timelines from requested, approved, up to doorstep delivery.</p>
                </div>
            </div>
            <div class="col-md-3" data-aos="fade-up" data-aos-delay="400">
                <div class="p-3">
                    <div class="d-inline-flex align-items-center justify-content-center bg-white text-success rounded-circle shadow-sm fs-2 mb-3" style="width: 70px; height: 70px;">
                        <i class="bi bi-award-fill"></i>
                    </div>
                    <h5 class="fw-bold font-heading">4. Get Certified</h5>
                    <p class="text-secondary small">Earn sustainable reward points and download official certificates of impact.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="py-5 bg-white">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="fw-bold font-heading">What Our Neighbors Say</h2>
            <p class="text-secondary">Stories of sharing, community action, and zero-waste impact</p>
        </div>
        <div class="row g-4">
            <?php if (empty($testimonials)): ?>
                <div class="col-md-6 mx-auto text-center">
                    <p class="text-secondary font-monospace italic">"The simplest way to recycle clothes. Pickup tracking timeline makes it highly transparent!"</p>
                    <small class="text-muted fw-bold">- Priya Sharma, Receiver</small>
                </div>
            <?php else: ?>
                <?php foreach ($testimonials as $t): ?>
                    <div class="col-md-6" data-aos="fade-up">
                        <div class="card card-premium p-4 h-100">
                            <div class="d-flex text-warning mb-3">
                                <?php for ($i=0; $i < $t['rating']; $i++): ?>
                                    <i class="bi bi-star-fill me-1"></i>
                                <?php endfor; ?>
                            </div>
                            <p class="card-text text-secondary italic mb-3">"<?php echo sanitize($t['feedback']); ?>"</p>
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-success text-white rounded-circle fw-bold text-center" style="width: 40px; height: 40px; line-height: 40px;">
                                    <?php echo strtoupper(substr($t['name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-0 small"><?php echo sanitize($t['name']); ?></h6>
                                    <span class="text-muted" style="font-size: 0.75rem;"><?php echo sanitize($t['role']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Blog Preview Section -->
<?php if (!empty($blog_posts)): ?>
<section class="py-5 bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-end mb-5">
            <div>
                <h2 class="fw-bold font-heading mb-1">Sustainability & Ecology Blog</h2>
                <p class="text-secondary mb-0">Learn metrics and advice to recycle furniture, clothes, and plastics</p>
            </div>
            <a href="<?php echo BASE_URL; ?>public/blog.php" class="btn btn-outline-primary d-none d-sm-inline-block">Read All Blogs</a>
        </div>
        <div class="row g-4">
            <?php foreach ($blog_posts as $post): ?>
                <div class="col-md-6" data-aos="fade-up">
                    <div class="card card-premium overflow-hidden h-100">
                        <div class="card-body p-4">
                            <span class="badge bg-success-subtle text-success mb-2 px-3 py-1 text-uppercase" style="font-size: 0.7rem; font-weight:600;">Ecology Guidelines</span>
                            <h4 class="fw-bold font-heading mb-2"><a href="<?php echo BASE_URL; ?>public/blog.php#post-<?php echo $post['id']; ?>" class="text-decoration-none text-dark hover-success"><?php echo sanitize($post['title']); ?></a></h4>
                            <p class="text-secondary small mb-3"><?php echo substr(sanitize($post['content']), 0, 160); ?>...</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small text-muted"><i class="bi bi-person me-1"></i>By <?php echo sanitize($post['author']); ?></span>
                                <span class="small text-muted"><i class="bi bi-calendar me-1"></i><?php echo format_date($post['created_at']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- NGO Partners section -->
<section class="py-5 bg-white border-top border-light">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h5 class="text-uppercase text-secondary fw-semibold mb-2" style="font-size: 0.8rem; tracking-wide: 2px;">Supported NGO Partners</h5>
            <h3 class="fw-bold font-heading text-dark">Connecting with NGO Networks</h3>
        </div>
        <div class="row g-4 align-items-center justify-content-center text-center">
            <div class="col-lg-3 col-md-4 col-6 opacity-75 hover-opacity-100" data-aos="zoom-in" data-aos-delay="100">
                <h5 class="fw-bold text-muted"><i class="bi bi-globe2 text-success me-2"></i>Save Lives NGO</h5>
            </div>
            <div class="col-lg-3 col-md-4 col-6 opacity-75 hover-opacity-100" data-aos="zoom-in" data-aos-delay="200">
                <h5 class="fw-bold text-muted"><i class="bi bi-shield-heart text-success me-2"></i>Green Foundation</h5>
            </div>
            <div class="col-lg-3 col-md-4 col-6 opacity-75 hover-opacity-100" data-aos="zoom-in" data-aos-delay="300">
                <h5 class="fw-bold text-muted"><i class="bi bi-flower1 text-success me-2"></i>Eco Cycle Co</h5>
            </div>
        </div>
    </div>
</section>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
