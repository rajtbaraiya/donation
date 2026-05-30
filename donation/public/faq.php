<?php
/**
 * Share&Care - Help & FAQ Accordions
 */
$page_title = "Help & FAQs";
require_once __DIR__ . '/../config/config.php';
include_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-success text-white py-4 mb-4" style="background: linear-gradient(135deg, #2E7D32, #81C784) !important;">
    <div class="container text-center">
        <h2 class="fw-bold font-heading mb-1"><i class="bi bi-question-circle me-2"></i>Help & FAQ Portal</h2>
        <p class="mb-0 text-white-50">Quick answers to questions regarding pickup coordinates, rewards system, and listing parameters</p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4 justify-content-center">
        <div class="col-lg-8" data-aos="fade-up">
            <div class="accordion shadow-sm" id="faqAccordion" style="border-radius: 12px; overflow:hidden;">
                
                <!-- Q1 -->
                <div class="accordion-item border-0 border-bottom">
                    <h2 class="accordion-header" id="headingOne">
                        <button class="accordion-button fw-bold py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                            Who can request items on Share&Care?
                        </button>
                    </h2>
                    <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne" data-bs-parent="#faqAccordion">
                        <div class="accordion-body text-secondary small py-3">
                            Any registered user with a <strong>Receiver</strong> or <strong>NGO</strong> role can request available items. The donor reviews submitted requests and approves coordinates based on pickup scheduling requirements.
                        </div>
                    </div>
                </div>

                <!-- Q2 -->
                <div class="accordion-item border-0 border-bottom">
                    <h2 class="accordion-header" id="headingTwo">
                        <button class="accordion-button collapsed fw-bold py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                            How does the Reward Points system work?
                        </button>
                    </h2>
                    <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#faqAccordion">
                        <div class="accordion-body text-secondary small py-3">
                            When a Donor registers a donation and marks the status as <strong>Delivered</strong>, they automatically earn points (e.g., 50 to 100 points depending on categories). These points accumulate on your profile page to unlock contribution badges (Bronze, Silver, Gold, Platinum).
                        </div>
                    </div>
                </div>

                <!-- Q3 -->
                <div class="accordion-item border-0 border-bottom">
                    <h2 class="accordion-header" id="headingThree">
                        <button class="accordion-button collapsed fw-bold py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                            What items are forbidden on the platform?
                        </button>
                    </h2>
                    <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#faqAccordion">
                        <div class="accordion-body text-secondary small py-3">
                            We forbid hazardous materials, weapons, expired chemicals, medication, and highly soiled garments. Administrators monitor listings daily and flag items as spam or delete profiles violating guidelines.
                        </div>
                    </div>
                </div>

                <!-- Q4 -->
                <div class="accordion-item border-0 border-bottom">
                    <h2 class="accordion-header" id="headingFour">
                        <button class="accordion-button collapsed fw-bold py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                            How is the Donation Certificate generated?
                        </button>
                    </h2>
                    <div id="collapseFour" class="accordion-collapse collapse" aria-labelledby="headingFour" data-bs-parent="#faqAccordion">
                        <div class="accordion-body text-secondary small py-3">
                            Once a donation delivery is finalized by both parties, the donor or receiver can visit their dashboard to click "Download Certificate". It renders a beautiful parchment document on screen that can be printed or saved locally as a PDF.
                        </div>
                    </div>
                </div>

                <!-- Q5 -->
                <div class="accordion-item border-0">
                    <h2 class="accordion-header" id="headingFive">
                        <button class="accordion-button collapsed fw-bold py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFive" aria-expanded="false" aria-controls="collapseFive">
                            How do NGOs get verified?
                        </button>
                    </h2>
                    <div id="collapseFive" class="accordion-collapse collapse" aria-labelledby="headingFive" data-bs-parent="#faqAccordion">
                        <div class="accordion-body text-secondary small py-3">
                            NGOs must input their Govt registration number during signup and upload certificate PDFs from their dashboard verification screen. System administrators review documents and activate verification badges.
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
