<?php
/**
 * Shared Footer Layout
 */
require_once __DIR__ . '/../config/config.php';
?>

<!-- Footer Section -->
<footer class="bg-dark text-white pt-5 pb-3 mt-auto border-top border-secondary">
    <div class="container">
        <div class="row g-4">
            <!-- Col 1: About Platform -->
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
                <h5 class="text-success mb-3 font-heading"><i class="bi bi-recycle me-2"></i>Share&Care</h5>
                <p class="text-secondary small">
                    A premium web platform dedicated to fostering circular economy principles. Donate, reuse, and trackclothes and household products safely through verified community nodes and NGO hubs.
                </p>
                <div class="d-flex gap-2 mt-3">
                    <a href="#" class="btn btn-outline-light btn-sm rounded-circle" style="width: 32px; height:32px; padding: 4px;"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="btn btn-outline-light btn-sm rounded-circle" style="width: 32px; height:32px; padding: 4px;"><i class="bi bi-twitter-x"></i></a>
                    <a href="#" class="btn btn-outline-light btn-sm rounded-circle" style="width: 32px; height:32px; padding: 4px;"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="btn btn-outline-light btn-sm rounded-circle" style="width: 32px; height:32px; padding: 4px;"><i class="bi bi-linkedin"></i></a>
                </div>
            </div>

            <!-- Col 2: Quick Links -->
            <div class="col-lg-2 col-md-6" data-aos="fade-up" data-aos-delay="200">
                <h6 class="text-white mb-3 font-heading">Explore Platform</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>public/donations.php" class="text-secondary text-decoration-none hover-light">Browse Donations</a></li>
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>public/ngos.php" class="text-secondary text-decoration-none hover-light">Verified NGOs</a></li>
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>public/blog.php" class="text-secondary text-decoration-none hover-light">Blog Articles</a></li>
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>public/faq.php" class="text-secondary text-decoration-none hover-light">Help & FAQs</a></li>
                </ul>
            </div>

            <!-- Col 3: Support Info -->
            <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="300">
                <h6 class="text-white mb-3 font-heading">Legal & Guidelines</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="#" class="text-secondary text-decoration-none">Terms of Service</a></li>
                    <li class="mb-2"><a href="#" class="text-secondary text-decoration-none">Privacy Policy</a></li>
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>public/about.php" class="text-secondary text-decoration-none">Our Story & Impact</a></li>
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>public/contact.php" class="text-secondary text-decoration-none">Submit Support Ticket</a></li>
                </ul>
            </div>

            <!-- Col 4: Newsletter -->
            <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="400">
                <h6 class="text-white mb-3 font-heading">Sustainability Newsletter</h6>
                <p class="text-secondary small mb-3">Stay updated with environmental awareness guidelines and local donation drives.</p>
                <form action="#" method="POST" onsubmit="event.preventDefault(); Swal.fire('Subscribed!', 'Thank you for joining our community newsletter.', 'success');">
                    <div class="input-group">
                        <input type="email" class="form-control form-control-sm" placeholder="Enter email" required>
                        <button class="btn btn-success btn-sm" type="submit">Join</button>
                    </div>
                </form>
            </div>
        </div>
        
        <hr class="border-secondary my-4">

        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start small text-secondary">
                &copy; <?php echo date('Y'); ?> Share&Care. Portfolio placement platform built for sustainability.
            </div>
            <div class="col-md-6 text-center text-md-end small text-secondary mt-2 mt-md-0">
                Developed for MCA Portfolio &bull; Clean Code Certified
            </div>
        </div>
    </div>
</footer>

<!-- JS Script Dependencies -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>

</body>
</html>
