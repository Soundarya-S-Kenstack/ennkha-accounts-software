<?php
// Dynamically calculate absolute URLs for SEO and Social Media sharing
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$base_url = $protocol . $host . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
$full_url = $protocol . $host . $_SERVER['REQUEST_URI'];
$page_title = "EnnKha No.1 | Expert Auditing & Tax Solutions in Trichy";
$page_description = "EnnKha No.1 is a premier Audit Firm in Tiruchirappalli specializing in Income Tax filings, GST registration & returns, MSME registration, NGO & Company incorporation, and Bookkeeping services.";
$page_keywords = "Audit Firm, Tax Consultant, GST Registration, Income Tax Return E-Filing, Bookkeeping Tally, MSME Udyam, Company Registration Trichy, Trichy Audit Firm, Ennkha No.1";
$share_image = $base_url . "og_share.png";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    
    <!-- Standard SEO Meta Tags -->
    <meta name="description" content="<?php echo $page_description; ?>">
    <meta name="keywords" content="<?php echo $page_keywords; ?>">
    <meta name="author" content="EnnKha No.1">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?php echo $base_url; ?>">

    <!-- Open Graph / Facebook / WhatsApp Meta Tags -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo $full_url; ?>">
    <meta property="og:title" content="<?php echo $page_title; ?>">
    <meta property="og:description" content="<?php echo $page_description; ?>">
    <meta property="og:image" content="<?php echo $share_image; ?>">
    <meta property="og:image:secure_url" content="<?php echo $share_image; ?>">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="300">
    <meta property="og:image:height" content="300">
    <meta property="og:site_name" content="EnnKha No.1 Audit Firm">

    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?php echo $page_title; ?>">
    <meta name="twitter:description" content="<?php echo $page_description; ?>">
    <meta name="twitter:image" content="<?php echo $share_image; ?>">

    <!-- Schema.org JSON-LD Structured Data -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "LocalBusiness",
      "name": "EnnKha No.1 Audit Firm",
      "image": "<?php echo $share_image; ?>",
      "@id": "<?php echo $base_url; ?>#localbusiness",
      "url": "<?php echo $base_url; ?>",
      "telephone": "+918300258645",
      "priceRange": "$$",
      "address": {
        "@type": "PostalAddress",
        "streetAddress": "No. 28, Street No.3, Sri Venkateswara Nagar, Kottapattu",
        "addressLocality": "Tiruchirappalli",
        "addressRegion": "Tamil Nadu",
        "postalCode": "620004",
        "addressCountry": "IN"
      },
      "geo": {
        "@type": "GeoCoordinates",
        "latitude": 10.7878,
        "longitude": 78.7186
      },
      "openingHoursSpecification": {
        "@type": "OpeningHoursSpecification",
        "dayOfWeek": [
          "Monday",
          "Tuesday",
          "Wednesday",
          "Thursday",
          "Friday",
          "Saturday"
        ],
        "opens": "09:00",
        "closes": "18:00"
      },
      "sameAs": [
        "https://www.facebook.com",
        "https://www.instagram.com"
      ]
    }
    </script>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:slnt,wght@-10..0,100..900&display=swap" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
</head>

<body>
    <div class="top-bar">
        <div class="container">
            <div class="top-info">
                <span><i class="fas fa-map-marker-alt"></i> No. 28, Street No.3, Sri Venkateswara Nagar, Kottapattu,
                    Tiruchirappalli - 620004</span>
                <span><i class="fas fa-phone"></i> 8300258645</span>
                <span><i class="fas fa-envelope"></i> <a href="mailto:mmts2026@ennkha.com"
                        style="color:inherit;text-decoration:none;">mmts2026@ennkha.com</a></span>
            </div>
            <div class="top-socials">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
    </div>

    <nav>
        <div class="nav-inner">
            <!-- Logo -->
            <a href="index.php" class="logo">
                <div class="logo-mark">
                    <img src="logo_1.png" alt="Ennkhaa Logo"
                        style="width: 70px; height: 70px; object-fit: contain; position: relative; z-index: 1;">
                </div>
                <div class="logo-text">
                    <span class="firm-name">Enn Kha No.1</span>
                    <span class="firm-sub">Audit Firm</span>
                </div>
            </a>

            <!-- Links -->
            <ul class="nav-links">
                <li class="active"><a href="index.php">Home</a></li>
                <li><a href="#about">About Us</a></li>

                <li class="has-dropdown">
                    <a href="javascript:void(0)">
                        Services
                        <svg class="chevron" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </a>
                    <ul class="dropdown">
                        <li><a href="#services" data-service="tax"><span class="dot"></span>Income Tax Related</a></li>
                        <li><a href="#services" data-service="gst"><span class="dot"></span>GST Related</a></li>
                        <li><a href="#services" data-service="bookkeeping"><span class="dot"></span>Book Keeping</a>
                        </li>
                        <li><a href="#services" data-service="certificates"><span class="dot"></span>Certificates</a>
                        </li>
                        <li><a href="#services" data-service="forms"><span class="dot"></span>Forms, Appl. &
                                Registrations</a>
                        </li>
                        <li><a href="#services" data-service="support"><span class="dot"></span>Support Services</a>
                        </li>
                        <li><a href="#services" data-service="audits"><span class="dot"></span>Reports & Audits</a></li>
                        <li><a href="#services" data-service="deeds"><span class="dot"></span>Deeds & Documents</a></li>
                    </ul>
                </li>
                <li class="has-dropdown">
                    <a href="javascript:void(0)">
                        Franchises
                        <svg class="chevron" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </a>
                    <ul class="dropdown">
                        <li><a href="Thiruppathi_Consulting/index.php" data-service="NS_Consultancy"><span class="dot"></span>NS_Consultancy</a></li>
                        <li><a href="#Franchises" data-service="Radhaswamy_Association"><span class="dot"></span>Radhaswamy_Association</a></li>
                        <li><a href="#Franchises" data-service="RD_Audits"><span class="dot"></span>RD_Audits</a>
                        </li>
                        <li><a href="#Franchises" data-service="RK_Audit_Firm"><span class="dot"></span>RK_Audit_Firm</a>
                        </li>
                        <li><a href="#Franchises" data-service="Thirupathi_Consulting"><span class="dot"></span>Thirupathi_Consulting</a>
                        </li>
                    </ul>
                

                </li>
                <li>
                    <a href="#contact" class="nav-cta">
                        <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M13 8.5V13a1 1 0 01-1 1H4a1 1 0 01-1-1V4a1 1 0 011-1h4.5" stroke="currentColor"
                                stroke-width="1.5" stroke-linecap="round" />
                            <path d="M10 3h3v3M13 3L8.5 7.5" stroke="currentColor" stroke-width="1.5"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        Contact Us
                    </a>
                </li>
                <li>
                    <a href="admin/" class="nav-cta" style="background:transparent;border:1px solid currentColor;opacity:0.7;">
                        <i class="fas fa-lock" style="font-size:12px;"></i>
                        Admin Login
                    </a>
                </li>
            </ul>

            <!-- Hamburger -->
            <div class="hamburger" id="mobile-toggle">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <section id="home" class="hero"
        style="background-image: url('https://images.unsplash.com/photo-1554224155-6726b3ff858f?auto=format&fit=crop&q=80&w=1920');">
        <div class="hero-content" data-aos="fade-up">
            <p class="subtitle">CALL US TO FIND OUT MORE</p>
            <h1>Strategic Financial Oversight</h1>
            <p>GST, Income Tax and Business Registrations made easy!</p>
            <a href="#contact" class="btn-primary">Connect With Us</a>
        </div>
    </section><br><br><br>

    <section id="about" class="about"
        style="background-image: url('https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&q=80&w=1920');">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <h2>ABOUT US</h2>
                <p>Innovative auditing and taxation strategies for the modern enterprise.</p>
            </div>
            <div style="text-align: center; max-width: 900px; margin: 0 auto;" data-aos="fade-up">
                <p>Enn Kha is a forward-thinking Audit firm committed to deliver high-impact Financial solutions. We
                    specialize in providing Comprehensive Auditing, Tax planning, and Corporate compliance services that
                    help our clients achieve sustainable growth and regulatory peace of mind.</p>
            </div>
        </div>
    </section>

    <section id="featured-services" class="featured-services">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <h2>Our Core Expertise</h2>
                <p>Comprehensive solutions for all your Financial and regulatory requirements.</p>
            </div>
            <div class="services-grid">
                <div class="service-card" data-aos="fade-up" data-aos-delay="100">
                    <h3>PAN / TAN Registration</h3>
                    <p>Secure your business's identity with our hassle-free PAN and TAN registration services.</p>
                    <div class="service-image">
                        <img src="images/pantan.png"
                            alt="PAN">
                    </div>
                </div>
                <div class="service-card" data-aos="fade-up">
                    <h3>GST Registration</h3>
                    <p>Expert help with easy registration, timely filings, and Compliance Audits for a stress-free
                        experience.</p>
                    <div class="service-image">
                    <img 
                        src="images/gst.png" 
                        alt="GST">
                    </div>
                </div>
                <div class="service-card" data-aos="fade-up" data-aos-delay="100">
                    <h3>Income Tax Filings</h3>
                    <p>Stay ahead with expert advice and hassle-free filings to reduce tax liabilities and ensure
                        compliance.</p>
                    <div class="service-image">
                        <img src="images/income_tax.png"
                            alt="Income Tax">
                    </div>
                </div>
                <div class="service-card" data-aos="fade-up" data-aos-delay="300">
                    <h3>MSME Udyam Certificate</h3>
                    <p>Access Government benefits and grow hassle-free with our simple, compliance registration process.
                    </p>
                    <div class="service-image">
                        <img src="images/msme.png"
                            alt="MSME">
                    </div>
                </div>
                <div class="service-card" data-aos="fade-up" data-aos-delay="200">
                    <h3>NGO Registration</h3>
                    <p>Create impact with our affordable NGO registration services, handling all legalities and
                        paperwork.</p>
                    <div class="service-image">
                        <img src="images/ngo.png"
                            alt="NGO">
                    </div>
                </div>
                <div class="service-card" data-aos="fade-up" data-aos-delay="200">
                    <h3>Company Registration</h3>
                    <p>Start your business hassle-free with quick setup, smooth paperwork, and stress-free
                        incorporation.</p>
                    <div class="service-image">
                        <img src="images/company.png"
                            alt="Company">
                    </div>
                </div>

                <div class="service-card" data-aos="fade-up">
                    <h3>Food License / FSSAI</h3>
                    <p>Running a food business? Let us handle your FSSAI license, paperwork, and renewals with ease.</p>
                    <div class="service-image">
                        <img src="images/fssai.png"
                            alt="FSSAI">
                    </div>
                </div>


                <div class="service-card" data-aos="fade-up" data-aos-delay="300">
                    <h3>ESI / PF Registration</h3>
                    <p>Simplify ESI and PF registrations, ensuring employee benefits while we handle the complexity.</p>
                    <div class="service-image">
                        <img src="images/esi-pf.png"
                            alt="ESI PF">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="services" class="service-hub">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <h2>Our Services</h2>
                <p>Explore our Comprehensive range of Financial and Legal solutions.</p>
            </div>

            <div class="hub-container" data-aos="zoom-in">
                <div class="hub-tabs">
                    <div class="hub-tab active" data-target="tax">
                        <i class="fas fa-rupee-sign"></i> Income Tax Related
                    </div>
                    <div class="hub-tab" data-target="gst">
                        <i class="fas fa-receipt"></i> GST Related
                    </div>
                    <div class="hub-tab" data-target="bookkeeping">
                        <i class="fas fa-book"></i> Book Keeping
                    </div>
                    <div class="hub-tab" data-target="certificates">
                        <i class="fas fa-certificate"></i> Certificates
                    </div>
                    <div class="hub-tab" data-target="forms">
                        <i class="fas fa-file-signature"></i> Forms, Applications & Registrations
                    </div>
                    <div class="hub-tab" data-target="support">
                        <i class="fas fa-headset"></i> Support Services
                    </div>
                    <div class="hub-tab" data-target="audits">
                        <i class="fas fa-chart-line"></i> Reports & Audits
                    </div>
                    <div class="hub-tab" data-target="deeds">
                        <i class="fas fa-gavel"></i> Deeds & Documents
                    </div>
                </div>

                <div class="hub-content-wrapper">
                    <div class="hub-bg-overlay"></div>

                    <!-- Background Images -->
                    <div class="hub-bg-image active" id="bg-tax"
                        style="background-image: url('https://images.unsplash.com/photo-1554224155-6726b3ff858f?auto=format&fit=crop&q=80&w=1920');">
                    </div>
                    <div class="hub-bg-image" id="bg-gst"
                        style="background-image: url('https://images.unsplash.com/photo-1450101499163-c8848c66ca85?auto=format&fit=crop&q=80&w=1920');">
                    </div>
                    <div class="hub-bg-image" id="bg-bookkeeping"
                        style="background-image: url('https://images.unsplash.com/photo-1543286386-713bdd548da4?auto=format&fit=crop&q=80&w=1920');">
                    </div>
                    <div class="hub-bg-image" id="bg-certificates"
                        style="background-image: url('https://images.unsplash.com/photo-1589829545856-d10d557cf95f?auto=format&fit=crop&q=80&w=1920');">
                    </div>
                    <div class="hub-bg-image" id="bg-forms"
                        style="background-image: url('https://images.unsplash.com/photo-1517048676732-d65bc937f952?auto=format&fit=crop&q=80&w=1920');">
                    </div>
                    <div class="hub-bg-image" id="bg-support"
                        style="background-image: url('https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&q=80&w=1920');">
                    </div>
                    <div class="hub-bg-image" id="bg-audits"
                        style="background-image: url('https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&q=80&w=1920');">
                    </div>
                    <div class="hub-bg-image" id="bg-deeds"
                        style="background-image: url('https://images.unsplash.com/photo-1505664194779-8beaceb93744?auto=format&fit=crop&q=80&w=1920');">
                    </div>

                    <!-- Content Areas -->
                    <div class="hub-content-area active" id="tax">
                        <h2>Income Tax Related</h2>
                        <div class="service-list">
                            <div class="service-item"><i class="fas fa-check-circle"></i> Income Tax E - Filing Returns
                            </div>
                            <div class="service-item"><i class="fas fa-check-circle"></i> Income Tax Notice Replies
                            </div>

                            <div class="service-item"><i class="fas fa-check-circle"></i> Income Tax Advance Tax
                                Challans</div>
                            <!--<div class="service-item"><i class="fas fa-check-circle"></i> Income Tax Advance Tax-->
                            <!--    Challans</div>-->
                            <div class="service-item"><i class="fas fa-check-circle"></i> Income Tax Capital Gains Works
                            </div>
                        </div>
                    </div>

                    <div class="hub-content-area" id="gst">
                        <h2>GST Related</h2>
                        <div class="service-list">
                            <div class="service-item"><i class="fas fa-receipt"></i> GST Registrations</div>
                            <div class="service-item"><i class="fas fa-receipt"></i> GST Return Filings</div>
                            <div class="service-item"><i class="fas fa-receipt"></i> GST 9 & 9C Filings</div>
                            <div class="service-item"><i class="fas fa-receipt"></i> GST Notice Replies</div>
                            <div class="service-item"><i class="fas fa-receipt"></i> GST Refund for Exports</div>
                            <div class="service-item"><i class="fas fa-receipt"></i> GST Refund for Inverted Duty
                                Structure</div>
                        </div>
                    </div>


                    <div class="hub-content-area" id="bookkeeping">
                        <h2>Book Keeping</h2>
                        <div class="service-list">
                            <div class="service-item"><i class="fas fa-calculator"></i> Tally Books</div>
                            <div class="service-item"><i class="fas fa-calculator"></i> Zoho Books</div>
                        </div>
                    </div>

                    <div class="hub-content-area" id="certificates">
                        <h2>Certificates</h2>
                        <div class="service-list">
                            <div class="service-item"><i class="fas fa-stamp"></i> MSME Udyam Certificate</div>
                            <div class="service-item"><i class="fas fa-stamp"></i> ISO Certificate</div>
                            <div class="service-item"><i class="fas fa-stamp"></i> IEC Certificate</div>
                            <div class="service-item"><i class="fas fa-stamp"></i> Turnover Certificate</div>
                            <div class="service-item"><i class="fas fa-stamp"></i> Pollution Control Certificate</div>
                            <div class="service-item"><i class="fas fa-stamp"></i> VISA Certificate</div>
                            <div class="service-item"><i class="fas fa-stamp"></i> Trust Utilisation Certificate</div>
                            <div class="service-item"><i class="fas fa-stamp"></i> Networth Certificate</div>
                            <div class="service-item"><i class="fas fa-stamp"></i> 15CA-CB / Form145-146 from a
                                Chartered Accountant</div>
                        </div>
                    </div>

                    <div class="hub-content-area" id="forms">
                        <h2>Forms & Registrations</h2>
                        <div class="service-list">
                            <div class="service-item">PAN Application</div>
                            <div class="service-item">TAN Application</div>
                            <div class="service-item">LUT Application</div>
                            <div class="service-item">FSSAI License</div>
                            <div class="service-item">LEI Registration</div>
                            <div class="service-item">PF & ESI Registration</div>
                            <div class="service-item">Labour Act Registration</div>
                            <div class="service-item">Shop Establishment Act Registration</div>
                            <div class="service-item">Drugs Licence Application</div>
                            <div class="service-item">Trade Mark Application</div>
                            <div class="service-item">Firm / Association / Body of Individuals Registrations and Renewals
                            </div>
                            <div class="service-item">Society / Trust Registration and Renewals</div>
                            <div class="service-item">DARPAN Registration</div>
                            <div class="service-item">Professional Tax Registration</div>
                        </div>
                    </div>

                    <div class="hub-content-area" id="support">
                        <h2>Support Services</h2>
                        <div class="service-list">
                            <div class="service-item">Provisional / Projected Statements</div>
                            <div class="service-item">TDS and TCS Returns</div>
                            <div class="service-item">Digital Signature
                                Certificate (Types: Individuals / Tenders / Organization)</div>
                            <div class="service-item">ROC Filing for companies / LLPs</div>
                            <div class="service-item">FCRA Registration and Return filing</div>
                            <div class="service-item">Form 26QB / Form 141</div>
                        </div>
                    </div>

                    <div class="hub-content-area" id="audits">
                        <h2>Reports & Audits</h2>
                        <div class="service-list">
                            <div class="service-item">Project Report</div>
                            <div class="service-item">CMA Report</div>
                            <div class="service-item">Income Tax Audit</div>
                            <div class="service-item">Companies Act Audit</div>
                            <div class="service-item">Stock Audit</div>
                            <div class="service-item">Internal Audit</div>
                        </div>
                    </div>

                    <div class="hub-content-area" id="deeds">
                        <h2>Deeds & Documents</h2>
                        <div class="service-list">
                            <div class="service-item">HUF Deed</div>
                            <div class="service-item">Partnership Deed</div>
                            <div class="service-item">LLP Deed</div>
                            <div class="service-item">Trust Deed</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer id="contact" class="footer"
        style="background-image: url('https://images.unsplash.com/photo-1423666639041-f56000c27a9a?auto=format&fit=crop&q=80&w=1920'); position: relative; background-size: cover; background-position: center; background-attachment: fixed;">
        <div
            style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); z-index: 1;">
        </div>
        <div class="container footer-content" data-aos="fade-up" style="position: relative; z-index: 2;">
            <div class="footer-brand">
                <a href="index.php" class="logo">
                    <div class="logo-text">
                        <span class="firm-name">Enn Kha No.1</span>
                        <span class="firm-sub">Audit Firm</span>
                    </div>
                </a>
                <p style="margin-top: 20px; opacity: 0.8;">Expert auditing, taxation, and corporate compliance services
                    under one roof.</p>
            </div>
            <div class="footer-links">
                <h3>Useful Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="#about">About Us</a></li>
                    <li><a href="#services">Services</a></li>
                    <li><a href="#contact">Contact Us</a></li>
                    <li><a href="admin/">Admin Login</a></li>
                </ul>
            </div>
            <div class="footer-contact">
                <h3>Contact Us</h3>
                <p><i class="fas fa-user"></i>Ms.Mangaiyarkarasi</p>
                <p><i class="fas fa-phone"></i> 8300258645</p>
                <p><i class="fas fa-envelope"></i> <a href="mailto:mmts2026@ennkha.com"
                        style="color:inherit;text-decoration:none;">mmts2026@ennkha.com</a></p>
                <p><i class="fas fa-map-marker-alt"></i> <span>No. 28, Street No.3, Sri Venkateswara Nagar,
                        Kottapattu.<br>Tiruchirappalli - 620004</span></p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>Copyright &copy; 2026 EnnKha No.1 Audit Firm. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ once: true, duration: 800 });

        // Service Hub Interactivity
        const tabs = document.querySelectorAll('.hub-tab');
        const contents = document.querySelectorAll('.hub-content-area');
        const images = document.querySelectorAll('.hub-bg-image');

        function switchService(target) {
            // Update Tabs
            tabs.forEach(t => t.classList.remove('active'));
            const activeTab = document.querySelector(`.hub-tab[data-target="${target}"]`);
            if (activeTab) activeTab.classList.add('active');

            // Update Content
            contents.forEach(c => c.classList.remove('active'));
            document.getElementById(target).classList.add('active');

            // Update Background
            images.forEach(i => i.classList.remove('active'));
            document.getElementById('bg-' + target).classList.add('active');
        }

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                const target = tab.getAttribute('data-target');
                switchService(target);
            });
        });

        // Navbar dropdown → scroll to #services and activate tab
        document.querySelectorAll('.dropdown a[data-service]').forEach(link => {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                const target = this.getAttribute('data-service');
                switchService(target);
                // Close mobile menu if open
                closeMenu();
                // Small delay so menu closes before scroll
                setTimeout(() => {
                    document.getElementById('services').scrollIntoView({ behavior: 'smooth' });
                }, 300);
            });
        });

        const hamburger = document.querySelector(".hamburger");
        const navLinks = document.querySelector(".nav-links");
        const dropdownParents = document.querySelectorAll(".has-dropdown");

        // Overlay
        const overlay = document.createElement("div");
        overlay.classList.add("menu-overlay");
        document.body.appendChild(overlay);

        // Toggle mobile menu
        hamburger.addEventListener("click", () => {
            hamburger.classList.toggle("active");
            navLinks.classList.toggle("active");
            overlay.classList.toggle("active");
            document.body.style.overflow = navLinks.classList.contains("active") ? "hidden" : "";
        });

        // Close menu on overlay click
        overlay.addEventListener("click", () => {
            closeMenu();
        });

        // Close menu on link click
        const menuLinks = navLinks.querySelectorAll("a");
        menuLinks.forEach(link => {
            link.addEventListener("click", (e) => {
                // Only close if it's not a dropdown toggle
                if (!link.parentElement.classList.contains("has-dropdown") || window.innerWidth > 1024) {
                    closeMenu();
                }
            });
        });

        function closeMenu() {
            hamburger.classList.remove("active");
            navLinks.classList.remove("active");
            overlay.classList.remove("active");
            document.body.style.overflow = "";
            dropdownParents.forEach(item => item.classList.remove("active"));
        }

        // FIX: handle ALL dropdowns
        dropdownParents.forEach(parent => {
            const link = parent.querySelector("a");

            link.addEventListener("click", (e) => {
                if (window.innerWidth <= 1024) {
                    e.preventDefault();

                    // close others
                    dropdownParents.forEach(item => {
                        if (item !== parent) item.classList.remove("active");
                    });

                    // toggle current
                    parent.classList.toggle("active");
                }
            });
        });
    </script>
</body>

</html>