<?php
/**
 * Share&Care - About Us Page
 */
$page_title = "Our Mission & Story";
require_once __DIR__ . '/../config/config.php';
include_once __DIR__ . '/../includes/header.php';
?>

<!-- About Hero Section -->
<section class="py-5 bg-success text-white" style="background: linear-gradient(135deg, #2E7D32, #1b5e20) !important;">
    <div class="container py-5 text-center" data-aos="zoom-in">
        <span class="badge bg-white text-success fw-bold mb-3 px-3 py-2 text-uppercase">About the Platform</span>
        <h1 class="display-4 fw-bold font-heading mb-3">Redefining Waste through Circular Reuse</h1>
        <p class="lead mx-auto text-white-50" style="max-width: 750px;">
            Our mission is to eliminate clean household textiles and utility products from landfills, matching local supply with charity nodes and families directly.
        </p>
    </div>
</section>

<!-- Values & Story -->
<div class="container py-5 my-4">
    <div class="row g-5 align-items-center">
        <div class="col-lg-6" data-aos="fade-right">
            <h2 class="fw-bold text-success font-heading mb-3">Our Core Vision</h2>
            <p class="text-secondary">
                Millions of tons of perfectly usable clothes, furniture, appliances, and textbooks are thrown away daily. At the same time, shelters, students, and low-income households struggle to afford essential items. 
            </p>
            <p class="text-secondary">
                <strong>Share&Care</strong> is a sustainable platform built to establish local neighborhood circular nodes. By making item listing, geolocation discovery, pickup calendars, and live chat available under a single roof, we replace traditional waste disposal with community sharing.
            </p>
            
            <div class="row g-3 mt-4">
                <div class="col-sm-6 d-flex align-items-start gap-2">
                    <i class="bi bi-patch-check-fill text-success fs-4"></i>
                    <div>
                        <h6 class="fw-bold mb-1">Direct Exchange</h6>
                        <p class="small text-muted mb-0">No middlemen. Neighbors interact directly to coordinate logistics.</p>
                    </div>
                </div>
                <div class="col-sm-6 d-flex align-items-start gap-2">
                    <i class="bi bi-building-check text-success fs-4"></i>
                    <div>
                        <h6 class="fw-bold mb-1">NGO Integrations</h6>
                        <p class="small text-muted mb-0">Verified charities request bulk loads for disaster relief drives.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6" data-aos="fade-left">
            <div class="card card-premium p-4 p-md-5 bg-white shadow-sm border-0 position-relative" style="border-radius: 20px;">
                <h4 class="fw-bold text-dark font-heading mb-4"><i class="bi bi-graph-up-arrow text-success me-2"></i>Sustainability Impact Metrics</h4>
                
                <div class="mb-4">
                    <div class="d-flex justify-content-between mb-1 small text-secondary">
                        <span>Water Saved (Liters)</span>
                        <strong class="text-success">250,000 L</strong>
                    </div>
                    <div class="progress" style="height: 10px; border-radius: 10px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: 75%; border-radius: 10px;" aria-valuenow="75" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between mb-1 small text-secondary">
                        <span>Textiles Recycled (Kg)</span>
                        <strong class="text-primary">1,200 Kg</strong>
                    </div>
                    <div class="progress" style="height: 10px; border-radius: 10px;">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: 60%; border-radius: 10px;" aria-valuenow="60" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>

                <div class="mb-0">
                    <div class="d-flex justify-content-between mb-1 small text-secondary">
                        <span>Landfill Diverted CO2 (Kg)</span>
                        <strong class="text-warning">9,800 Kg</strong>
                    </div>
                    <div class="progress" style="height: 10px; border-radius: 10px;">
                        <div class="progress-bar bg-warning" role="progressbar" style="width: 85%; border-radius: 10px;" aria-valuenow="85" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Team highlights / Section -->
<section class="py-5 bg-light border-top border-light">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="fw-bold font-heading">Our Foundational Values</h2>
            <p class="text-secondary">Pillars driving clean logistics and trustful resource reuse</p>
        </div>
        <div class="row g-4 justify-content-center text-center">
            <div class="col-md-4 col-sm-6" data-aos="zoom-in" data-aos-delay="100">
                <div class="card border-0 glass-panel p-4 h-100">
                    <div class="fs-1 text-success mb-3"><i class="bi bi-shield-check"></i></div>
                    <h5 class="fw-bold font-heading">Trust & Security</h5>
                    <p class="text-secondary small mb-0">Verified identity checks, admin spam cleanup review, and NGO certificates ensure absolute transaction clarity.</p>
                </div>
            </div>
            <div class="col-md-4 col-sm-6" data-aos="zoom-in" data-aos-delay="200">
                <div class="card border-0 glass-panel p-4 h-100">
                    <div class="fs-1 text-primary mb-3"><i class="bi bi-heart-pulse"></i></div>
                    <h5 class="fw-bold font-heading">Social Equity</h5>
                    <p class="text-secondary small mb-0">Enabling receivers and families to acquire premium household equipment, clothing, and preparatory textbooks at zero cost.</p>
                </div>
            </div>
            <div class="col-md-4 col-sm-6" data-aos="zoom-in" data-aos-delay="300">
                <div class="card border-0 glass-panel p-4 h-100">
                    <div class="fs-1 text-warning mb-3"><i class="bi bi-arrow-repeat"></i></div>
                    <h5 class="fw-bold font-heading">Zero Waste</h5>
                    <p class="text-secondary small mb-0">Shifting consumer mindsets from "throw away" to "pass forward" to reduce packaging and raw carbon footprints.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
