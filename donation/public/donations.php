<?php
/**
 * Share&Care - Dynamic Marketplace Donations Listing
 */
$page_title = "Browse Donations";
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

$database = new Database();
$db = $database->getConnection();

// Read query params safely
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$city = isset($_GET['city']) ? sanitize($_GET['city']) : '';
$condition = isset($_GET['condition']) ? sanitize($_GET['condition']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'latest';

// Base Query
$query = "SELECT d.*, u.name as donor_name, 
         (SELECT image_path FROM donation_images WHERE donation_id = d.id LIMIT 1) as image 
         FROM donations d 
         JOIN users u ON d.donor_id = u.id 
         WHERE d.status = 'available' ";

// Prepare bindings array
$bindings = [];

// Apply Filters
if (!empty($search)) {
    $query .= " AND (d.title LIKE :search OR d.description LIKE :search_desc) ";
    $bindings[':search'] = '%' . $search . '%';
    $bindings[':search_desc'] = '%' . $search . '%';
}

if (!empty($category)) {
    $query .= " AND d.category = :category ";
    $bindings[':category'] = $category;
}

if (!empty($city)) {
    $query .= " AND d.city = :city ";
    $bindings[':city'] = $city;
}

if (!empty($condition)) {
    $query .= " AND d.item_condition = :condition ";
    $bindings[':condition'] = $condition;
}

// Sorting logic
if ($sort === 'oldest') {
    $query .= " ORDER BY d.created_at ASC ";
} else {
    $query .= " ORDER BY d.created_at DESC ";
}

// Execute query using prepared statements
$stmt = $db->prepare($query);
foreach ($bindings as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->execute();
$items = $stmt->fetchAll();

// Fetch distinct cities that have listings to populate dynamic dropdown
$city_stmt = $db->query("SELECT DISTINCT city FROM donations WHERE status = 'available'");
$active_cities = $city_stmt->fetchAll(PDO::FETCH_COLUMN);

include_once __DIR__ . '/../includes/header.php';
?>

<!-- Banner Section -->
<div class="bg-success text-white py-4 mb-4" style="background: linear-gradient(135deg, #2E7D32, #81C784) !important;">
    <div class="container text-center">
        <h2 class="fw-bold font-heading mb-1"><i class="bi bi-shop me-2"></i>Community Recycle Marketplace</h2>
        <p class="mb-0 text-white-50">Browse and request available clothes, school prep items, and home goods at zero price</p>
    </div>
</div>

<div class="container py-4">
    <div class="row g-4">
        <!-- Sidebar Filters panel -->
        <div class="col-lg-3">
            <div class="card glass-panel p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 font-heading"><i class="bi bi-sliders me-2 text-success"></i>Filters</h5>
                    <a href="<?php echo BASE_URL; ?>public/donations.php" class="text-decoration-none small text-success fw-semibold">Reset All</a>
                </div>

                <form action="" method="GET">
                    <!-- Search Input -->
                    <div class="mb-3">
                        <label for="search" class="form-label small fw-semibold text-secondary">Search Keyword</label>
                        <div class="input-group">
                            <input type="text" name="search" id="search" class="form-control bg-light" placeholder="Table, shirt..." value="<?php echo sanitize($search); ?>">
                            <button class="btn btn-outline-success" type="submit"><i class="bi bi-search"></i></button>
                        </div>
                    </div>

                    <!-- Geolocation Nearby button (Advanced feature) -->
                    <div class="mb-4">
                        <button type="button" id="detectLocationBtn" class="btn btn-outline-primary btn-sm w-100 py-2 d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-geo-fill"></i> Show Nearby Items
                        </button>
                        <div id="locationStatus" class="form-text small text-muted text-center mt-1 d-none"></div>
                    </div>

                    <!-- Category selection -->
                    <div class="mb-3">
                        <label for="category" class="form-label small fw-semibold text-secondary">Category</label>
                        <select name="category" id="category" class="form-select bg-light" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <option value="clothes" <?php echo ($category === 'clothes') ? 'selected' : ''; ?>>Clothes</option>
                            <option value="furniture" <?php echo ($category === 'furniture') ? 'selected' : ''; ?>>Furniture</option>
                            <option value="appliances" <?php echo ($category === 'appliances') ? 'selected' : ''; ?>>Appliances</option>
                            <option value="books" <?php echo ($category === 'books') ? 'selected' : ''; ?>>Books</option>
                            <option value="toys" <?php echo ($category === 'toys') ? 'selected' : ''; ?>>Toys & Games</option>
                            <option value="others" <?php echo ($category === 'others') ? 'selected' : ''; ?>>Others</option>
                        </select>
                    </div>

                    <!-- City Selection -->
                    <div class="mb-3">
                        <label for="city" class="form-label small fw-semibold text-secondary">City/Location</label>
                        <select name="city" id="city" class="form-select bg-light" onchange="this.form.submit()">
                            <option value="">All Cities</option>
                            <!-- Dynamic active cities -->
                            <?php foreach ($active_cities as $c): ?>
                                <option value="<?php echo sanitize($c); ?>" <?php echo ($city === $c) ? 'selected' : ''; ?>><?php echo sanitize($c); ?></option>
                            <?php endforeach; ?>
                            <!-- Fallback standard listing -->
                            <?php if (!in_array('Mumbai', $active_cities)): ?><option value="Mumbai" <?php echo ($city === 'Mumbai') ? 'selected' : ''; ?>>Mumbai</option><?php endif; ?>
                            <?php if (!in_array('Ahmedabad', $active_cities)): ?><option value="Ahmedabad" <?php echo ($city === 'Ahmedabad') ? 'selected' : ''; ?>>Ahmedabad</option><?php endif; ?>
                            <?php if (!in_array('New Delhi', $active_cities)): ?><option value="New Delhi" <?php echo ($city === 'New Delhi') ? 'selected' : ''; ?>>New Delhi</option><?php endif; ?>
                            <?php if (!in_array('Kolkata', $active_cities)): ?><option value="Kolkata" <?php echo ($city === 'Kolkata') ? 'selected' : ''; ?>>Kolkata</option><?php endif; ?>
                        </select>
                    </div>

                    <!-- Condition Selection -->
                    <div class="mb-3">
                        <label for="condition" class="form-label small fw-semibold text-secondary">Item Condition</label>
                        <select name="condition" id="condition" class="form-select bg-light" onchange="this.form.submit()">
                            <option value="">All Conditions</option>
                            <option value="new" <?php echo ($condition === 'new') ? 'selected' : ''; ?>>Brand New</option>
                            <option value="like_new" <?php echo ($condition === 'like_new') ? 'selected' : ''; ?>>Like New</option>
                            <option value="good" <?php echo ($condition === 'good') ? 'selected' : ''; ?>>Good condition</option>
                            <option value="fair" <?php echo ($condition === 'fair') ? 'selected' : ''; ?>>Fair condition</option>
                        </select>
                    </div>

                    <!-- Sort -->
                    <div class="mb-0">
                        <label for="sort" class="form-label small fw-semibold text-secondary">Sort By</label>
                        <select name="sort" id="sort" class="form-select bg-light" onchange="this.form.submit()">
                            <option value="latest" <?php echo ($sort === 'latest') ? 'selected' : ''; ?>>Latest First</option>
                            <option value="oldest" <?php echo ($sort === 'oldest') ? 'selected' : ''; ?>>Oldest First</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <!-- Donations Grid list -->
        <div class="col-lg-9">
            <!-- Skeleton Loader Wrapper (Simulated for portfolio visual wow factor) -->
            <div class="skeleton-wrapper row g-4">
                <?php for ($i=0; $i < 3; $i++): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card card-premium p-3 h-100">
                            <div class="skeleton skeleton-image"></div>
                            <div class="skeleton skeleton-text" style="width: 50%;"></div>
                            <div class="skeleton skeleton-text" style="width: 90%;"></div>
                            <div class="skeleton skeleton-text" style="width: 70%;"></div>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>

            <!-- Actual Grid Contents -->
            <div class="dynamic-content-grid d-none row g-4">
                <?php if (empty($items)): ?>
                    <div class="col-12 text-center py-5 bg-white rounded-3 shadow-sm border">
                        <i class="bi bi-search text-muted display-3 mb-3"></i>
                        <h4 class="fw-bold">No Matching Donations Found</h4>
                        <p class="text-secondary">Try adjusting your filters or search keywords.</p>
                        <a href="<?php echo BASE_URL; ?>public/donations.php" class="btn btn-success mt-2">View All Items</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <div class="col-md-6 col-lg-4" data-aos="fade-up">
                            <div class="card card-premium overflow-hidden h-100">
                                <div class="position-relative">
                                    <?php if (!empty($item['image'])): ?>
                                        <img src="<?php echo BASE_URL; ?>uploads/items/<?php echo $item['image']; ?>" class="card-img-top" alt="<?php echo sanitize($item['title']); ?>" style="height: 200px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center text-secondary" style="height: 200px;">
                                            <i class="bi bi-image fs-1"></i>
                                        </div>
                                    <?php endif; ?>
                                    <span class="badge bg-success position-absolute top-0 start-0 m-3 px-3 py-2 text-capitalize"><?php echo sanitize($item['category']); ?></span>
                                </div>
                                <div class="card-body p-4 d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="small text-secondary fw-semibold text-uppercase"><i class="bi bi-geo-alt me-1 text-danger"></i><?php echo sanitize($item['city']); ?></span>
                                        <span class="small text-muted" style="font-size: 0.75rem;"><?php echo format_date($item['created_at']); ?></span>
                                    </div>
                                    <h5 class="fw-bold card-title mb-2 font-heading text-dark text-truncate" title="<?php echo sanitize($item['title']); ?>"><?php echo sanitize($item['title']); ?></h5>
                                    <p class="card-text text-secondary small mb-3" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 38px;">
                                        <?php echo sanitize($item['description']); ?>
                                    </p>
                                    
                                    <div class="mt-auto d-flex justify-content-between align-items-center pt-3 border-top border-light">
                                        <div class="small">
                                            <span class="text-muted">Condition:</span>
                                            <span class="badge bg-light text-success border border-success-subtle text-capitalize ms-1"><?php echo sanitize($item['item_condition']); ?></span>
                                        </div>
                                        <a href="<?php echo BASE_URL; ?>public/donation-details.php?id=<?php echo $item['id']; ?>" class="btn btn-primary btn-sm py-1.5 px-3">Request</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Geolocation controller hooks -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const detectBtn = document.getElementById("detectLocationBtn");
    const statusText = document.getElementById("locationStatus");
    const citySelector = document.getElementById("city");

    if (detectBtn) {
        detectBtn.addEventListener("click", function() {
            statusText.classList.remove("d-none");
            statusText.innerHTML = `<span class="spinner-border spinner-border-sm me-1 text-primary" role="status"></span> Acquiring location...`;
            
            detectUserLocation(
                // Success
                function(lat, lon) {
                    statusText.innerHTML = `<span class="spinner-border spinner-border-sm me-1 text-success" role="status"></span> Identifying city...`;
                    
                    getCityFromCoordinates(lat, lon, function(err, city) {
                        if (err || !city) {
                            statusText.innerHTML = `<i class="bi bi-x-circle-fill text-danger me-1"></i> Offline lookup failed.`;
                            setTimeout(() => statusText.classList.add("d-none"), 3000);
                            return;
                        }

                        statusText.innerHTML = `<i class="bi bi-check-circle-fill text-success me-1"></i> Located: <strong>${city}</strong>`;
                        
                        // Select city in dropdown and submit
                        let optionFound = false;
                        for (let i = 0; i < citySelector.options.length; i++) {
                            if (citySelector.options[i].value.toLowerCase() === city.toLowerCase()) {
                                citySelector.selectedIndex = i;
                                optionFound = true;
                                break;
                            }
                        }

                        if (!optionFound) {
                            // Add custom city to dropdown if not exists
                            const newOpt = document.createElement('option');
                            newOpt.value = city;
                            newOpt.text = city;
                            newOpt.selected = true;
                            citySelector.add(newOpt);
                        }
                        
                        // Submit form automatically
                        setTimeout(() => {
                            citySelector.form.submit();
                        }, 1000);
                    });
                },
                // Error
                function(errMsg) {
                    statusText.innerHTML = `<i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> ${errMsg}`;
                    setTimeout(() => statusText.classList.add("d-none"), 4000);
                }
            );
        });
    }
});
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
