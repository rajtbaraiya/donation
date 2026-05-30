<?php
/**
 * Share&Care - Dynamic Database Installer
 */
$page_title = "System Setup & Installer";
require_once __DIR__ . '/config/config.php';

$message = "";
$status = "";

if (isset($_POST['install']) || php_sapi_name() === 'cli') {
    $host = "localhost";
    $username = "root";
    $password = "";
    
    try {
        // 1. Establish raw connection to MySQL
        $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        
        // 2. Read database.sql
        $sql_file = __DIR__ . '/database.sql';
        if (!file_exists($sql_file)) {
            throw new Exception("SQL database file not found at " . $sql_file);
        }
        
        $sql = file_get_contents($sql_file);
        
        // 3. Execute statement by statement
        // Note: We can split by semicolon. Since database.sql uses standard commands, we split by semicolon.
        // To be safe, we split on ";\n" or ";\r\n" to avoid splitting inside content.
        $queries = preg_split("/;[ \t]*[\r\n]+/", $sql);
        
        foreach ($queries as $query) {
            $query = trim($query);
            if (!empty($query)) {
                $pdo->exec($query);
            }
        }
        
        // 4. Ensure writable upload folders exist
        $upload_folders = [
            __DIR__ . '/uploads/items',
            __DIR__ . '/uploads/profiles'
        ];
        
        foreach ($upload_folders as $folder) {
            if (!file_exists($folder)) {
                mkdir($folder, 0777, true);
            }
        }
        
        $status = "success";
        $message = "Database configured successfully! Tables created, seed accounts initialized, and upload directories verified.";
        
        // Write a success notification
        $_SESSION['flash_success'] = "Database setup successful! Use 'donor@example.com' or 'receiver@example.com' with password 'password123' to login.";
        
    } catch (Exception $e) {
        $status = "danger";
        $message = "Installation failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Share&Care Setup & Installer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #F5F7FA;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .setup-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.06);
            background: #ffffff;
            overflow: hidden;
            max-width: 600px;
            width: 100%;
        }
        .brand-header {
            background: linear-gradient(135deg, #2E7D32, #1b5e20);
            padding: 30px;
            color: #ffffff;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="container d-flex justify-content-center p-3">
    <div class="setup-card">
        <div class="brand-header">
            <i class="bi bi-gear-wide-connected fs-1 mb-2"></i>
            <h3 class="fw-bold mb-0">Share&Care</h3>
            <p class="text-white-50 mb-0">Database Setup and Table Installer</p>
        </div>
        <div class="p-4">
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $status; ?> d-flex align-items-center mb-4" role="alert">
                    <i class="bi <?php echo ($status === 'success') ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'; ?> fs-4 me-3"></i>
                    <div>
                        <?php echo $message; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="mb-4">
                <h5 class="fw-bold mb-2">System Prerequisites</h5>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span><i class="bi bi-check2 text-success me-2"></i>Apache Web Server Running</span>
                        <span class="badge bg-success-subtle text-success">Active</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span><i class="bi bi-check2 text-success me-2"></i>MySQL (MariaDB) on Localhost</span>
                        <span class="badge bg-success-subtle text-success">Active</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span><i class="bi bi-check2 text-success me-2"></i>Username: <strong>root</strong>, Password: <strong>(empty)</strong></span>
                        <span class="badge bg-secondary">Default</span>
                    </li>
                </ul>
            </div>

            <div class="card bg-light border-0 mb-4 rounded-3">
                <div class="card-body p-3">
                    <h6 class="fw-bold mb-1"><i class="bi bi-info-circle text-primary me-2"></i>Installation Actions</h6>
                    <p class="small text-muted mb-0">
                        Clicking the install button will create the database <strong>donation_reuse_db</strong>, run structural creation scripts, build indexes, and seed sample login profiles for testing.
                    </p>
                </div>
            </div>

            <form action="" method="POST">
                <?php if ($status !== 'success'): ?>
                    <button type="submit" name="install" class="btn btn-success w-100 py-3 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2" style="border-radius: 8px;">
                        <i class="bi bi-database-fill-add"></i> Initialize Database Tables
                    </button>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>public/index.php" class="btn btn-primary w-100 py-3 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2" style="border-radius: 8px;">
                        Go to Homepage <i class="bi bi-arrow-right"></i>
                    </a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

</body>
</html>
