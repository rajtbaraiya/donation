<?php
/**
 * Share&Care - Admin Analytics & Central Statistics Console
 */
$page_title = "Admin Central Analytics";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

restrict_to_admin();

$database = new Database();
$db = $database->getConnection();

$total_users = 0;
$total_donations = 0;
$total_completed = 0;
$total_ngos = 0;

$user_distribution = [];
$category_distribution = [];

try {
    // 1. Fetch KPI totals
    $total_users = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $total_donations = $db->query("SELECT COUNT(*) FROM donations WHERE status != 'spam'")->fetchColumn();
    $total_completed = $db->query("SELECT COUNT(*) FROM donations WHERE status = 'delivered'")->fetchColumn();
    $total_ngos = $db->query("SELECT COUNT(*) FROM ngos")->fetchColumn();

    // 2. Fetch User Distribution (Pie chart data)
    $user_stmt = $db->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
    $user_distribution = $user_stmt->fetchAll();

    // 3. Fetch Category Distribution (Bar chart data)
    $cat_stmt = $db->query("SELECT category, COUNT(*) as count FROM donations GROUP BY category");
    $category_distribution = $cat_stmt->fetchAll();
} catch (Exception $e) {
    error_log("Failed to load admin analytics statistics: " . $e->getMessage());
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
                <h3 class="fw-bold font-heading mb-1 text-success">Admin Control Center</h3>
                <p class="text-secondary small mb-0">System metrics, user demographic distribution charts, and audit dashboards</p>
            </div>
        </div>

        <!-- Metric Grid -->
        <div class="row g-4 mb-5" data-aos="fade-up">
            <!-- Col 1 -->
            <div class="col-md-3 col-sm-6">
                <div class="card card-premium p-4 border-0 shadow-sm text-center bg-white">
                    <span class="text-secondary small fw-semibold text-uppercase">Total Neighbors</span>
                    <h2 class="fw-bold font-heading text-dark mt-2 mb-0"><?php echo $total_users; ?></h2>
                </div>
            </div>
            <!-- Col 2 -->
            <div class="col-md-3 col-sm-6">
                <div class="card card-premium p-4 border-0 shadow-sm text-center bg-white">
                    <span class="text-secondary small fw-semibold text-uppercase">Items Uploaded</span>
                    <h2 class="fw-bold font-heading text-dark mt-2 mb-0"><?php echo $total_donations; ?></h2>
                </div>
            </div>
            <!-- Col 3 -->
            <div class="col-md-3 col-sm-6">
                <div class="card card-premium p-4 border-0 shadow-sm text-center bg-white">
                    <span class="text-secondary small fw-semibold text-uppercase">Completed Runs</span>
                    <h2 class="fw-bold font-heading text-success mt-2 mb-0"><?php echo $total_completed; ?></h2>
                </div>
            </div>
            <!-- Col 4 -->
            <div class="col-md-3 col-sm-6">
                <div class="card card-premium p-4 border-0 shadow-sm text-center bg-white">
                    <span class="text-secondary small fw-semibold text-uppercase">Verified NGOs</span>
                    <h2 class="fw-bold font-heading text-primary mt-2 mb-0"><?php echo $total_ngos; ?></h2>
                </div>
            </div>
        </div>

        <!-- Charts panel -->
        <div class="row g-4 mb-4">
            <!-- Category Bar Chart -->
            <div class="col-lg-7" data-aos="fade-right">
                <div class="card card-premium p-4 bg-white h-100">
                    <h5 class="fw-bold mb-4 font-heading text-dark"><i class="bi bi-bar-chart-fill text-success me-2"></i>Donations by Category</h5>
                    <canvas id="categoryChart" style="max-height: 300px;"></canvas>
                </div>
            </div>

            <!-- User Pie Chart -->
            <div class="col-lg-5" data-aos="fade-left">
                <div class="card card-premium p-4 bg-white h-100">
                    <h5 class="fw-bold mb-4 font-heading text-dark"><i class="bi bi-pie-chart-fill text-success me-2"></i>User Distribution</h5>
                    <canvas id="userChart" style="max-height: 300px;"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Render Chart.js Configurations -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    // 1. Category Distribution
    const catLabels = [];
    const catData = [];
    <?php foreach($category_distribution as $cat): ?>
        catLabels.push("<?php echo ucfirst($cat['category']); ?>");
        catData.push(<?php echo $cat['count']; ?>);
    <?php endforeach; ?>

    const ctxCat = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctxCat, {
        type: 'bar',
        data: {
            labels: catLabels.length ? catLabels : ["Clothes", "Furniture", "Books"],
            datasets: [{
                label: 'Upload Counts',
                data: catData.length ? catData : [6, 4, 3],
                backgroundColor: 'rgba(46, 125, 50, 0.7)',
                borderColor: '#2E7D32',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            }
        }
    });

    // 2. User Distribution Pie
    const userLabels = [];
    const userData = [];
    <?php foreach($user_distribution as $usr): ?>
        userLabels.push("<?php echo ucfirst($usr['role']); ?>");
        userData.push(<?php echo $usr['count']; ?>);
    <?php endforeach; ?>

    const ctxUsr = document.getElementById('userChart').getContext('2d');
    new Chart(ctxUsr, {
        type: 'pie',
        data: {
            labels: userLabels.length ? userLabels : ["Donor", "Receiver", "NGO", "Admin"],
            datasets: [{
                data: userData.length ? userData : [50, 40, 8, 2],
                backgroundColor: [
                    'rgba(46, 125, 50, 0.7)',
                    'rgba(129, 199, 132, 0.7)',
                    'rgba(21, 101, 192, 0.7)',
                    'rgba(108, 117, 125, 0.7)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
});
</script>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
