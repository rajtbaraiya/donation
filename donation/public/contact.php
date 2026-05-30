<?php
/**
 * Share&Care - Contact & Support System
 */
$page_title = "Contact & Support Hub";
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Form validations
    if (!verify_csrf($csrf_token)) {
        $error = "CSRF verification failed. Security protection active.";
    } elseif (empty($name) || empty($email) || empty($message)) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();

            $query = "INSERT INTO contact_messages (name, email, subject, message) VALUES (:name, :email, :subject, :message)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':subject', $subject);
            $stmt->bindParam(':message', $message);

            if ($stmt->execute()) {
                $_SESSION['flash_success'] = "Support ticket submitted successfully! Our moderators will review it shortly.";
                header("Location: " . BASE_URL . "public/contact.php");
                exit;
            } else {
                $error = "Failed to store message. Please try again later.";
            }
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

include_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-success text-white py-4 mb-4" style="background: linear-gradient(135deg, #2E7D32, #1565C0) !important;">
    <div class="container text-center">
        <h2 class="fw-bold font-heading mb-1"><i class="bi bi-headset me-2"></i>Contact & Support Hub</h2>
        <p class="mb-0 text-white-50">Submit support tickets, report suspicious listings, or reach our community moderators</p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5">
        <!-- Contact details -->
        <div class="col-lg-5" data-aos="fade-right">
            <h3 class="fw-bold font-heading mb-4 text-dark">Get in Touch</h3>
            <p class="text-secondary mb-5">
                Have questions about points tier rewards, pickup validation, or NGO registrations? Write to our administrators directly or use the quick feedback channel.
            </p>

            <div class="d-flex align-items-start gap-3 mb-4">
                <div class="bg-success-subtle text-success p-3 rounded-3 fs-4">
                    <i class="bi bi-geo-alt-fill"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1 text-dark">Administrative HQ</h6>
                    <p class="text-secondary mb-0 small">Block C, Sustainability Campus, New Delhi, India</p>
                </div>
            </div>

            <div class="d-flex align-items-start gap-3 mb-4">
                <div class="bg-success-subtle text-success p-3 rounded-3 fs-4">
                    <i class="bi bi-telephone-fill"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1 text-dark">Community Helpline</h6>
                    <p class="text-secondary mb-0 small">+91 11 2345 6789 (Mon-Fri, 9am - 6pm)</p>
                </div>
            </div>

            <div class="d-flex align-items-start gap-3 mb-0">
                <div class="bg-success-subtle text-success p-3 rounded-3 fs-4">
                    <i class="bi bi-envelope-fill"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1 text-dark">Email Support</h6>
                    <p class="text-secondary mb-0 small">support@shareandcare.org</p>
                </div>
            </div>
        </div>

        <!-- Contact form -->
        <div class="col-lg-7" data-aos="fade-left">
            <div class="card glass-panel p-4 p-md-5">
                <h4 class="fw-bold font-heading mb-4 text-success"><i class="bi bi-envelope me-2"></i>Send Message</h4>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger small mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" class="needs-validation">
                    <input type="hidden" name="csrf_token" value="<?php echo sanitize($_SESSION['csrf_token']); ?>">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label small fw-semibold text-secondary">Your Name *</label>
                            <input type="text" name="name" id="name" class="form-control bg-light" placeholder="John Doe" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label small fw-semibold text-secondary">Email Address *</label>
                            <input type="email" name="email" id="email" class="form-control bg-light" placeholder="john@domain.com" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="subject" class="form-label small fw-semibold text-secondary">Subject</label>
                        <input type="text" name="subject" id="subject" class="form-control bg-light" placeholder="E.g. NGO Registration inquiry">
                    </div>

                    <div class="mb-4">
                        <label for="message" class="form-label small fw-semibold text-secondary">Detailed Message *</label>
                        <textarea name="message" id="message" rows="4" class="form-control bg-light" placeholder="Type your message here..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary py-2.5 px-4 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-send-fill"></i> Submit Message
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
