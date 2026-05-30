<?php
/**
 * Share&Care - Dynamic Printable Donation Certificate Generator
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';

check_login();

$user_id = $_SESSION['user_id'];
$request_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($request_id <= 0) {
    die("Invalid Certificate Request Access Parameters.");
}

$database = new Database();
$db = $database->getConnection();

$certificate = null;

try {
    // Select certificate alongside user and donation item details
    $q = "SELECT c.*, u.name as requester_name, d.title as item_title, d.category, d.pickup_date, u_don.name as donor_name 
          FROM certificates c 
          JOIN donations d ON c.donation_id = d.id 
          JOIN users u ON c.user_id = u.id 
          JOIN users u_don ON d.donor_id = u_don.id 
          JOIN requests r ON r.donation_id = d.id 
          WHERE r.id = :rid AND (r.requester_id = :uid OR d.donor_id = :uid) LIMIT 1";
    $stmt = $db->prepare($q);
    $stmt->execute([':rid' => $request_id, ':uid' => $user_id]);

    if ($stmt->rowCount() === 0) {
        die("Verification error: You do not have access authorization for this certificate.");
    }
    $certificate = $stmt->fetch();
} catch (Exception $e) {
    die("Database setup lookup failed: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate: <?php echo sanitize($certificate['certificate_code']); ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;700;800&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #5E6360;
            font-family: 'Montserrat', sans-serif;
            padding: 40px 15px;
        }
        .cert-outer {
            border: 15px solid #2E7D32;
            padding: 10px;
            background-color: #FCF9F2;
            border-radius: 4px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.4);
            max-width: 850px;
            margin: 0 auto;
            position: relative;
        }
        .cert-inner {
            border: 3px double #DAA520;
            padding: 50px 30px;
            text-align: center;
            background-color: #FCF9F2;
            position: relative;
        }
        .cert-title {
            font-family: 'Cinzel', serif;
            font-weight: 800;
            color: #2E7D32;
            letter-spacing: 2px;
            font-size: 2.3rem;
            margin-bottom: 20px;
        }
        .cert-badge {
            width: 90px;
            height: 90px;
            background: radial-gradient(circle, #DAA520 0%, #B8860B 100%);
            border: 4px solid #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
            margin: 0 auto 30px auto;
        }
        .cert-code {
            font-family: 'Courier New', Courier, monospace;
            font-weight: bold;
            color: #555;
            font-size: 0.85rem;
            letter-spacing: 1px;
        }
        .signature-line {
            border-top: 2px solid #aaa;
            width: 180px;
            margin: 30px auto 10px auto;
            text-align: center;
            font-size: 0.8rem;
            color: #555;
        }

        /* Print formatting */
        @media print {
            body { background: white; padding: 0; }
            .cert-outer { box-shadow: none; border-width: 10px; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<!-- Floating Action Button for printing -->
<div class="text-center mb-4 no-print">
    <button onclick="window.print()" class="btn btn-warning btn-lg fw-bold text-dark px-4 shadow-lg border border-white">
        <i class="bi bi-printer-fill me-2"></i> Print / Save as PDF
    </button>
    <button onclick="window.close()" class="btn btn-outline-light btn-lg px-4 ms-2">
        Close Window
    </button>
</div>

<div class="cert-outer" id="certFrame">
    <div class="cert-inner">
        <!-- Stamp Badge -->
        <div class="cert-badge">
            <i class="bi bi-patch-check-fill"></i>
        </div>

        <h1 class="cert-title">CERTIFICATE OF SUSTAINABLE IMPACT</h1>
        <p class="text-uppercase text-secondary fw-semibold letter-spacing-1 mb-4" style="font-size: 0.75rem;">Awarded by Share&Care Zero-Waste Community Platform</p>
        
        <p class="lead text-dark mt-4" style="font-size: 1.15rem; line-height: 1.8;">
            This certificate of impact is proudly presented to:
        </p>
        <h2 class="fw-bold font-heading text-dark text-decoration-underline my-3"><?php echo sanitize($certificate['requester_name']); ?></h2>
        
        <p class="text-secondary mx-auto mt-4" style="max-width: 650px; line-height: 1.6;">
            for participating in active circular economy principles. By reclaiming and reuse-cycling the clothing/household item titled <strong>"<?php echo sanitize($certificate['item_title']); ?>"</strong> (Category: <span class="text-capitalize"><?php echo sanitize($certificate['category']); ?></span>) from donor <strong><?php echo sanitize($certificate['donor_name']); ?></strong> on <?php echo format_date($certificate['pickup_date']); ?>, they successfully diverted textiles/plastics from municipal landfill wastes.
        </p>

        <!-- Signature blocks -->
        <div class="row mt-5 pt-3">
            <div class="col-4">
                <div class="signature-line">
                    <span class="fw-bold text-dark">Share&Care Admin</span>
                    <div class="text-muted small" style="font-size:0.65rem;">System Auditor Node</div>
                </div>
            </div>
            <div class="col-4 d-flex align-items-end justify-content-center">
                <div class="cert-code mb-2">Code: <?php echo sanitize($certificate['certificate_code']); ?></div>
            </div>
            <div class="col-4">
                <div class="signature-line">
                    <span class="fw-bold text-dark">Circular Economy Dir</span>
                    <div class="text-muted small" style="font-size:0.65rem;">Ecology Board Coordinator</div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
