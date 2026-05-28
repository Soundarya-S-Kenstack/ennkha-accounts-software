<?php
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$base_url = $protocol . $host . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
$full_url = $protocol . $host . $_SERVER['REQUEST_URI'];
$page_title = "EnnKha No.1 Audit Firm | GST, Income Tax & Business Registration in Tiruchirappalli";
$page_description = "EnnKha No.1 is Tiruchirappalli's premier Audit Firm. Expert services in GST registration & returns, Income Tax e-filing, MSME Udyam, Company & NGO registration, PAN/TAN, FSSAI, and Bookkeeping. Call 8300258645.";
$page_keywords = "EnnKha No.1, Audit Firm Trichy, Audit Firm Tiruchirappalli, GST Registration Trichy, Income Tax Return Filing Tiruchirappalli, MSME Udyam Registration, Company Registration Trichy, NGO Registration, PAN TAN Registration, FSSAI Food License, ESI PF Registration, Tax Consultant Trichy, Bookkeeping Tally Trichy";
$share_image = $base_url . "og_share.png";
$og_image_width = "1200";
$og_image_height = "630";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>

    <!-- Primary SEO Meta Tags -->
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($page_keywords); ?>">
    <meta name="author" content="EnnKha No.1 Audit Firm">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">
    <meta name="theme-color" content="#0a2540">
    <meta name="geo.region" content="IN-TN">
    <meta name="geo.placename" content="Tiruchirappalli">
    <meta name="geo.position" content="10.7878;78.7186">
    <meta name="ICBM" content="10.7878, 78.7186">
    <link rel="canonical" href="<?php echo htmlspecialchars($base_url); ?>">

    <!-- Open Graph / Facebook / WhatsApp -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars($base_url); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($page_title); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($share_image); ?>">
    <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($share_image); ?>">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="<?php echo $og_image_width; ?>">
    <meta property="og:image:height" content="<?php echo $og_image_height; ?>">
    <meta property="og:image:alt" content="EnnKha No.1 Audit Firm - Tiruchirappalli">
    <meta property="og:site_name" content="EnnKha No.1 Audit Firm">
    <meta property="og:locale" content="en_IN">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($page_title); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($share_image); ?>">
    <meta name="twitter:image:alt" content="EnnKha No.1 Audit Firm - Tiruchirappalli">

    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="32x32" href="logo.png">
    <link rel="icon" type="image/png" sizes="16x16" href="logo.png">
    <link rel="apple-touch-icon" href="logo.png">
    <link rel="shortcut icon" href="logo.png">

    <!-- Schema.org JSON-LD: LocalBusiness -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "AccountingService",
      "name": "EnnKha No.1 Audit Firm",
      "alternateName": "EnnKha No.1",
      "description": "<?php echo addslashes($page_description); ?>",
      "image": "<?php echo $share_image; ?>",
      "logo": "<?php echo $base_url; ?>logo_1.png",
      "@id": "<?php echo $base_url; ?>#localbusiness",
      "url": "<?php echo $base_url; ?>",
      "telephone": "+918300258645",
      "email": "mmts2026@ennkha.com",
      "priceRange": "$$",
      "currenciesAccepted": "INR",
      "paymentAccepted": "Cash, Bank Transfer, UPI",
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
      "openingHoursSpecification": [
        {
          "@type": "OpeningHoursSpecification",
          "dayOfWeek": ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"],
          "opens": "09:00",
          "closes": "18:00"
        }
      ],
      "hasOfferCatalog": {
        "@type": "OfferCatalog",
        "name": "Audit & Tax Services",
        "itemListElement": [
          {"@type": "Offer", "itemOffered": {"@type": "Service", "name": "GST Registration & Return Filing"}},
          {"@type": "Offer", "itemOffered": {"@type": "Service", "name": "Income Tax E-Filing Returns"}},
          {"@type": "Offer", "itemOffered": {"@type": "Service", "name": "MSME Udyam Certificate"}},
          {"@type": "Offer", "itemOffered": {"@type": "Service", "name": "Company Registration"}},
          {"@type": "Offer", "itemOffered": {"@type": "Service", "name": "NGO Registration"}},
          {"@type": "Offer", "itemOffered": {"@type": "Service", "name": "PAN / TAN Registration"}},
          {"@type": "Offer", "itemOffered": {"@type": "Service", "name": "FSSAI Food License"}},
          {"@type": "Offer", "itemOffered": {"@type": "Service", "name": "ESI / PF Registration"}}
        ]
      },
      "sameAs": [
        "https://www.facebook.com",
        "https://www.instagram.com"
      ]
    }
    </script>

    <!-- Schema.org JSON-LD: WebSite with SearchAction -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "WebSite",
      "name": "EnnKha No.1 Audit Firm",
      "url": "<?php echo $base_url; ?>",
      "description": "Expert Auditing, GST, Income Tax and Business Registration services in Tiruchirappalli",
      "inLanguage": "en-IN"
    }
    </script>

    <!-- Schema.org JSON-LD: BreadcrumbList -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "BreadcrumbList",
      "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Home", "item": "<?php echo $base_url; ?>"}
      ]
    }
    </script>

    <!-- Preconnect for performance -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">

    <!-- CSS: non-render-blocking approach -->
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&family=Inter:slnt,wght@-10..0,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"></noscript>
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet"></noscript>
</head>

<body>
    <!-- Skip to main content for accessibility -->
    <a href="#main-content" class="skip-link" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;z-index:9999;background:#0052ff;color:#fff;padding:8px 16px;border-radius:4px;" onFocus="this.style.left='8px';this.style.width='auto';this.style.height='auto';" onBlur="this.style.left='-9999px';this.style.width='1px';this.style.height='1px';">Skip to main content</a>

    <div class="top-bar" role="complementary" aria-label="Contact information">
        <div class="container">
            <div class="top-info">
                <span><i class="fas fa-map-marker-alt" aria-hidden="true"></i> <span>No. 28, Street No.3, Sri Venkateswara Nagar, Kottapattu, Tiruchirappalli - 620004</span></span>
                <span><i class="fas fa-phone" aria-hidden="true"></i> <a href="tel:+918300258645" style="color:inherit;text-decoration:none;" aria-label="Call EnnKha No.1">8300258645</a></span>
                <span><i class="fas fa-envelope" aria-hidden="true"></i> <a href="mailto:mmts2026@ennkha.com" style="color:inherit;text-decoration:none;" aria-label="Email EnnKha No.1">mmts2026@ennkha.com</a></span>
            </div>
            <div class="top-socials" aria-label="Social media links">
                <a href="#" aria-label="EnnKha No.1 on Facebook" rel="noopener noreferrer"><i class="fab fa-facebook-f" aria-hidden="true"></i></a>
                <a href="#" aria-label="EnnKha No.1 on Instagram" rel="noopener noreferrer"><i class="fab fa-instagram" aria-hidden="true"></i></a>
                <a href="#" aria-label="EnnKha No.1 on YouTube" rel="noopener noreferrer"><i class="fab fa-youtube" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>

    <header role="banner">
        <nav aria-label="Main navigation">
            <div class="nav-inner">
                <!-- Logo -->
                <a href="index.php" class="logo" aria-label="EnnKha No.1 Audit Firm - Home">
                    <div class="logo-mark">
                        <img src="logo_1.png" alt="EnnKha No.1 Audit Firm Logo" width="70" height="70"
                            style="width: 70px; height: 70px; object-fit: contain; position: relative; z-index: 1;">
                    </div>
                    <div class="logo-text">
                        <span class="firm-name">Enn Kha No.1</span>
                        <span class="firm-sub">Audit Firm</span>
                    </div>
                </a>

                <!-- Links -->
                <ul class="nav-links" role="menubar">
                    <li role="none" class="active"><a href="index.php" role="menuitem">Home</a></li>
                    <li role="none"><a href="#about" role="menuitem">About Us</a></li>

                    <li role="none" class="has-dropdown">
                        <a href="javascript:void(0)" role="menuitem" aria-haspopup="true" aria-expanded="false">
                            Services
                            <svg class="chevron" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </a>
                        <ul class="dropdown" role="menu">
                            <li role="none"><a href="services/income-tax.php" role="menuitem"><span class="dot" aria-hidden="true"></span>Income Tax Related</a></li>
                            <li role="none"><a href="services/gst-registration.php" role="menuitem"><span class="dot" aria-hidden="true"></span>GST Related</a></li>
                            <li role="none"><a href="#services" data-service="bookkeeping" role="menuitem"><span class="dot" aria-hidden="true"></span>Book Keeping</a></li>
                            <li role="none"><a href="#services" data-service="certificates" role="menuitem"><span class="dot" aria-hidden="true"></span>Certificates</a></li>
                            <li role="none"><a href="#services" data-service="forms" role="menuitem"><span class="dot" aria-hidden="true"></span>Forms, Appl. &amp; Registrations</a></li>
                            <li role="none"><a href="#services" data-service="support" role="menuitem"><span class="dot" aria-hidden="true"></span>Support Services</a></li>
                            <li role="none"><a href="#services" data-service="audits" role="menuitem"><span class="dot" aria-hidden="true"></span>Reports &amp; Audits</a></li>
                            <li role="none"><a href="#services" data-service="deeds" role="menuitem"><span class="dot" aria-hidden="true"></span>Deeds &amp; Documents</a></li>
                        </ul>
                    </li>
                    <li role="none" class="has-dropdown">
                        <a href="javascript:void(0)" role="menuitem" aria-haspopup="true" aria-expanded="false">
                            Franchises
                            <svg class="chevron" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </a>
                        <ul class="dropdown" role="menu">
                            <li role="none"><a href="#" role="menuitem"><span class="dot" aria-hidden="true"></span>NS Consultancy</a></li>
                            <li role="none"><a href="#" role="menuitem"><span class="dot" aria-hidden="true"></span>Radhaswamy Association</a></li>
                            <li role="none"><a href="#" role="menuitem"><span class="dot" aria-hidden="true"></span>RD Audits</a></li>
                            <li role="none"><a href="#" role="menuitem"><span class="dot" aria-hidden="true"></span>RK Audit Firm</a></li>
                            <li role="none"><a href="thiruppathi_consulting/" role="menuitem"><span class="dot" aria-hidden="true"></span>Thiruppathi Consulting</a></li>
                        </ul>
                    </li>
                    <li role="none">
                        <a href="#contact" class="nav-cta" role="menuitem">
                            <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M13 8.5V13a1 1 0 01-1 1H4a1 1 0 01-1-1V4a1 1 0 011-1h4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                                <path d="M10 3h3v3M13 3L8.5 7.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            Contact Us
                        </a>
                    </li>
                    <li role="none">
                        <a href="admin/" class="nav-cta" role="menuitem" aria-label="Admin Login Portal"
                            style="background:transparent;border:1px solid currentColor;opacity:0.7;">
                            <i class="fas fa-lock" style="font-size:12px;" aria-hidden="true"></i>
                            Admin Login
                        </a>
                    </li>
                </ul>

                <!-- Hamburger -->
                <button class="hamburger" id="mobile-toggle" aria-label="Toggle mobile menu" aria-expanded="false" aria-controls="nav-links">
                    <span aria-hidden="true"></span>
                    <span aria-hidden="true"></span>
                    <span aria-hidden="true"></span>
                </button>
            </div>
        </nav>
    </header>

    <main id="main-content">
        <section id="home" class="hero" aria-label="Hero section"
            style="background-image: url('https://images.unsplash.com/photo-1554224155-6726b3ff858f?auto=format&fit=crop&q=80&w=1920');">
            <div class="hero-content" data-aos="fade-up">
                <p class="subtitle">CALL US TO FIND OUT MORE</p>
                <h1>Strategic Financial Oversight</h1>
                <p>GST, Income Tax and Business Registrations made easy!</p>
                <a href="#contact" class="btn-primary">Connect With Us</a>
            </div>
        </section>

        <section id="about" class="about" aria-labelledby="about-heading"
            style="background-image: url('https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&q=80&w=1920');">
            <div class="container">
                <div class="section-header" data-aos="fade-up">
                    <h2 id="about-heading">About EnnKha No.1 Audit Firm</h2>
                    <p>Innovative auditing and taxation strategies for the modern enterprise.</p>
                </div>
                <div style="text-align: center; max-width: 900px; margin: 0 auto;" data-aos="fade-up">
                    <p>EnnKha No.1 is a forward-thinking Audit Firm in Tiruchirappalli (Trichy), Tamil Nadu, committed to delivering high-impact financial solutions. We specialize in providing comprehensive Auditing, Tax planning, GST services, and Corporate compliance that help our clients achieve sustainable growth and regulatory peace of mind.</p>
                </div>
            </div>
        </section>

        <section id="featured-services" class="featured-services" aria-labelledby="featured-services-heading">
            <div class="container">
                <div class="section-header" data-aos="fade-up">
                    <h2 id="featured-services-heading">Our Core Expertise</h2>
                    <p>Comprehensive financial and regulatory solutions for businesses in Tiruchirappalli and across Tamil Nadu.</p>
                </div>
                <div class="services-grid">
                    <article class="service-card" data-aos="fade-up" data-aos-delay="100">
                        <h3><a href="services/pan-tan-registration.php" style="color:inherit;text-decoration:none;">PAN / TAN Registration</a></h3>
                        <p>Secure your business's identity with our hassle-free PAN and TAN registration services in Trichy.</p>
                        <div class="service-image">
                            <img src="images/pantan.png" alt="PAN TAN Registration service in Tiruchirappalli" width="200" height="150" loading="lazy">
                        </div>
                    </article>
                    <article class="service-card" data-aos="fade-up">
                        <h3><a href="services/gst-registration.php" style="color:inherit;text-decoration:none;">GST Registration</a></h3>
                        <p>Expert help with easy registration, timely filings, and compliance audits for a stress-free GST experience.</p>
                        <div class="service-image">
                            <img src="images/gst.png" alt="GST Registration and Return Filing service in Trichy" width="200" height="150" loading="lazy">
                        </div>
                    </article>
                    <article class="service-card" data-aos="fade-up" data-aos-delay="100">
                        <h3><a href="services/income-tax.php" style="color:inherit;text-decoration:none;">Income Tax Filings</a></h3>
                        <p>Stay ahead with expert advice and hassle-free ITR filings to reduce tax liabilities and ensure compliance.</p>
                        <div class="service-image">
                            <img src="images/income_tax.png" alt="Income Tax Return E-Filing service Tiruchirappalli" width="200" height="150" loading="lazy">
                        </div>
                    </article>
                    <article class="service-card" data-aos="fade-up" data-aos-delay="300">
                        <h3><a href="services/msme-registration.php" style="color:inherit;text-decoration:none;">MSME Udyam Certificate</a></h3>
                        <p>Access Government benefits and grow hassle-free with our simple MSME Udyam registration process.</p>
                        <div class="service-image">
                            <img src="images/msme.png" alt="MSME Udyam Certificate Registration Trichy" width="200" height="150" loading="lazy">
                        </div>
                    </article>
                    <article class="service-card" data-aos="fade-up" data-aos-delay="200">
                        <h3><a href="services/ngo-registration.php" style="color:inherit;text-decoration:none;">NGO Registration</a></h3>
                        <p>Create impact with our affordable NGO registration services, handling all legalities and paperwork.</p>
                        <div class="service-image">
                            <img src="images/ngo.png" alt="NGO Registration service in Tiruchirappalli" width="200" height="150" loading="lazy">
                        </div>
                    </article>
                    <article class="service-card" data-aos="fade-up" data-aos-delay="200">
                        <h3><a href="services/company-registration.php" style="color:inherit;text-decoration:none;">Company Registration</a></h3>
                        <p>Start your business hassle-free with quick setup, smooth paperwork, and stress-free incorporation in Trichy.</p>
                        <div class="service-image">
                            <img src="images/company.png" alt="Company Registration service Tiruchirappalli" width="200" height="150" loading="lazy">
                        </div>
                    </article>
                    <article class="service-card" data-aos="fade-up">
                        <h3><a href="services/food-license.php" style="color:inherit;text-decoration:none;">Food License / FSSAI</a></h3>
                        <p>Running a food business? Let us handle your FSSAI license, paperwork, and renewals with ease.</p>
                        <div class="service-image">
                            <img src="images/fssai.png" alt="FSSAI Food License Registration Trichy" width="200" height="150" loading="lazy">
                        </div>
                    </article>
                    <article class="service-card" data-aos="fade-up" data-aos-delay="300">
                        <h3><a href="services/esi-pf-registration.php" style="color:inherit;text-decoration:none;">ESI / PF Registration</a></h3>
                        <p>Simplify ESI and PF registrations, ensuring employee benefits while we handle the complexity.</p>
                        <div class="service-image">
                            <img src="images/esi-pf.png" alt="ESI PF Registration service Tiruchirappalli" width="200" height="150" loading="lazy">
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section id="services" class="service-hub" aria-labelledby="services-heading">
            <div class="container">
                <div class="section-header" data-aos="fade-up">
                    <h2 id="services-heading">Our Services</h2>
                    <p>Explore our comprehensive range of financial and legal solutions in Tiruchirappalli.</p>
                </div>

                <div class="hub-container" data-aos="zoom-in">
                    <div class="hub-tabs" role="tablist" aria-label="Service categories">
                        <div class="hub-tab active" data-target="tax" role="tab" aria-selected="true" aria-controls="tax" tabindex="0">
                            <i class="fas fa-rupee-sign" aria-hidden="true"></i> Income Tax Related
                        </div>
                        <div class="hub-tab" data-target="gst" role="tab" aria-selected="false" aria-controls="gst" tabindex="-1">
                            <i class="fas fa-receipt" aria-hidden="true"></i> GST Related
                        </div>
                        <div class="hub-tab" data-target="bookkeeping" role="tab" aria-selected="false" aria-controls="bookkeeping" tabindex="-1">
                            <i class="fas fa-book" aria-hidden="true"></i> Book Keeping
                        </div>
                        <div class="hub-tab" data-target="certificates" role="tab" aria-selected="false" aria-controls="certificates" tabindex="-1">
                            <i class="fas fa-certificate" aria-hidden="true"></i> Certificates
                        </div>
                        <div class="hub-tab" data-target="forms" role="tab" aria-selected="false" aria-controls="forms" tabindex="-1">
                            <i class="fas fa-file-signature" aria-hidden="true"></i> Forms, Applications &amp; Registrations
                        </div>
                        <div class="hub-tab" data-target="support" role="tab" aria-selected="false" aria-controls="support" tabindex="-1">
                            <i class="fas fa-headset" aria-hidden="true"></i> Support Services
                        </div>
                        <div class="hub-tab" data-target="audits" role="tab" aria-selected="false" aria-controls="audits" tabindex="-1">
                            <i class="fas fa-chart-line" aria-hidden="true"></i> Reports &amp; Audits
                        </div>
                        <div class="hub-tab" data-target="deeds" role="tab" aria-selected="false" aria-controls="deeds" tabindex="-1">
                            <i class="fas fa-gavel" aria-hidden="true"></i> Deeds &amp; Documents
                        </div>
                    </div>

                    <div class="hub-content-wrapper">
                        <div class="hub-bg-overlay" aria-hidden="true"></div>

                        <!-- Background Images -->
                        <div class="hub-bg-image active" id="bg-tax" aria-hidden="true"
                            style="background-image: url('https://images.unsplash.com/photo-1554224155-6726b3ff858f?auto=format&fit=crop&q=80&w=1920');"></div>
                        <div class="hub-bg-image" id="bg-gst" aria-hidden="true"
                            style="background-image: url('https://images.unsplash.com/photo-1450101499163-c8848c66ca85?auto=format&fit=crop&q=80&w=1920');"></div>
                        <div class="hub-bg-image" id="bg-bookkeeping" aria-hidden="true"
                            style="background-image: url('https://images.unsplash.com/photo-1543286386-713bdd548da4?auto=format&fit=crop&q=80&w=1920');"></div>
                        <div class="hub-bg-image" id="bg-certificates" aria-hidden="true"
                            style="background-image: url('https://images.unsplash.com/photo-1589829545856-d10d557cf95f?auto=format&fit=crop&q=80&w=1920');"></div>
                        <div class="hub-bg-image" id="bg-forms" aria-hidden="true"
                            style="background-image: url('https://images.unsplash.com/photo-1517048676732-d65bc937f952?auto=format&fit=crop&q=80&w=1920');"></div>
                        <div class="hub-bg-image" id="bg-support" aria-hidden="true"
                            style="background-image: url('https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&q=80&w=1920');"></div>
                        <div class="hub-bg-image" id="bg-audits" aria-hidden="true"
                            style="background-image: url('https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&q=80&w=1920');"></div>
                        <div class="hub-bg-image" id="bg-deeds" aria-hidden="true"
                            style="background-image: url('https://images.unsplash.com/photo-1505664194779-8beaceb93744?auto=format&fit=crop&q=80&w=1920');"></div>

                        <!-- Content Areas -->
                        <div class="hub-content-area active" id="tax" role="tabpanel" aria-labelledby="tab-tax">
                            <h3>Income Tax Related Services</h3>
                            <div class="service-list">
                                <div class="service-item"><i class="fas fa-check-circle" aria-hidden="true"></i> Income Tax E-Filing Returns</div>
                                <div class="service-item"><i class="fas fa-check-circle" aria-hidden="true"></i> Income Tax Notice Replies</div>
                                <div class="service-item"><i class="fas fa-check-circle" aria-hidden="true"></i> Income Tax Advance Tax Challans</div>
                                <div class="service-item"><i class="fas fa-check-circle" aria-hidden="true"></i> Income Tax Capital Gains Works</div>
                            </div>
                        </div>

                        <div class="hub-content-area" id="gst" role="tabpanel" aria-labelledby="tab-gst" hidden>
                            <h3>GST Related Services</h3>
                            <div class="service-list">
                                <div class="service-item"><i class="fas fa-receipt" aria-hidden="true"></i> GST Registrations</div>
                                <div class="service-item"><i class="fas fa-receipt" aria-hidden="true"></i> GST Return Filings</div>
                                <div class="service-item"><i class="fas fa-receipt" aria-hidden="true"></i> GST 9 &amp; 9C Filings</div>
                                <div class="service-item"><i class="fas fa-receipt" aria-hidden="true"></i> GST Notice Replies</div>
                                <div class="service-item"><i class="fas fa-receipt" aria-hidden="true"></i> GST Refund for Exports</div>
                                <div class="service-item"><i class="fas fa-receipt" aria-hidden="true"></i> GST Refund for Inverted Duty Structure</div>
                            </div>
                        </div>

                        <div class="hub-content-area" id="bookkeeping" role="tabpanel" aria-labelledby="tab-bookkeeping" hidden>
                            <h3>Book Keeping Services</h3>
                            <div class="service-list">
                                <div class="service-item"><i class="fas fa-calculator" aria-hidden="true"></i> Tally Books</div>
                                <div class="service-item"><i class="fas fa-calculator" aria-hidden="true"></i> Zoho Books</div>
                            </div>
                        </div>

                        <div class="hub-content-area" id="certificates" role="tabpanel" aria-labelledby="tab-certificates" hidden>
                            <h3>Certificate Services</h3>
                            <div class="service-list">
                                <div class="service-item"><i class="fas fa-stamp" aria-hidden="true"></i> MSME Udyam Certificate</div>
                                <div class="service-item"><i class="fas fa-stamp" aria-hidden="true"></i> ISO Certificate</div>
                                <div class="service-item"><i class="fas fa-stamp" aria-hidden="true"></i> IEC Certificate</div>
                                <div class="service-item"><i class="fas fa-stamp" aria-hidden="true"></i> Turnover Certificate</div>
                                <div class="service-item"><i class="fas fa-stamp" aria-hidden="true"></i> Pollution Control Certificate</div>
                                <div class="service-item"><i class="fas fa-stamp" aria-hidden="true"></i> VISA Certificate</div>
                                <div class="service-item"><i class="fas fa-stamp" aria-hidden="true"></i> Trust Utilisation Certificate</div>
                                <div class="service-item"><i class="fas fa-stamp" aria-hidden="true"></i> Networth Certificate</div>
                                <div class="service-item"><i class="fas fa-stamp" aria-hidden="true"></i> 15CA-CB / Form 145-146 from a Chartered Accountant</div>
                            </div>
                        </div>

                        <div class="hub-content-area" id="forms" role="tabpanel" aria-labelledby="tab-forms" hidden>
                            <h3>Forms, Applications &amp; Registrations</h3>
                            <div class="service-list">
                                <div class="service-item">PAN Application</div>
                                <div class="service-item">TAN Application</div>
                                <div class="service-item">LUT Application</div>
                                <div class="service-item">FSSAI License</div>
                                <div class="service-item">LEI Registration</div>
                                <div class="service-item">PF &amp; ESI Registration</div>
                                <div class="service-item">Labour Act Registration</div>
                                <div class="service-item">Shop Establishment Act Registration</div>
                                <div class="service-item">Drugs Licence Application</div>
                                <div class="service-item">Trade Mark Application</div>
                                <div class="service-item">Firm / Association / Body of Individuals Registrations and Renewals</div>
                                <div class="service-item">Society / Trust Registration and Renewals</div>
                                <div class="service-item">DARPAN Registration</div>
                                <div class="service-item">Professional Tax Registration</div>
                            </div>
                        </div>

                        <div class="hub-content-area" id="support" role="tabpanel" aria-labelledby="tab-support" hidden>
                            <h3>Support Services</h3>
                            <div class="service-list">
                                <div class="service-item">Provisional / Projected Statements</div>
                                <div class="service-item">TDS and TCS Returns</div>
                                <div class="service-item">Digital Signature Certificate (Types: Individuals / Tenders / Organization)</div>
                                <div class="service-item">ROC Filing for companies / LLPs</div>
                                <div class="service-item">FCRA Registration and Return filing</div>
                                <div class="service-item">Form 26QB / Form 141</div>
                            </div>
                        </div>

                        <div class="hub-content-area" id="audits" role="tabpanel" aria-labelledby="tab-audits" hidden>
                            <h3>Reports &amp; Audits</h3>
                            <div class="service-list">
                                <div class="service-item">Project Report</div>
                                <div class="service-item">CMA Report</div>
                                <div class="service-item">Income Tax Audit</div>
                                <div class="service-item">Companies Act Audit</div>
                                <div class="service-item">Stock Audit</div>
                                <div class="service-item">Internal Audit</div>
                            </div>
                        </div>

                        <div class="hub-content-area" id="deeds" role="tabpanel" aria-labelledby="tab-deeds" hidden>
                            <h3>Deeds &amp; Documents</h3>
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
    </main>

    <footer id="contact" class="footer" aria-label="Site footer"
        style="background-image: url('https://images.unsplash.com/photo-1423666639041-f56000c27a9a?auto=format&fit=crop&q=80&w=1920'); position: relative; background-size: cover; background-position: center; background-attachment: fixed;">
        <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); z-index: 1;" aria-hidden="true"></div>
        <div class="container footer-content" data-aos="fade-up" style="position: relative; z-index: 2;">
            <div class="footer-brand">
                <a href="index.php" class="logo" aria-label="EnnKha No.1 Audit Firm Home">
                    <div class="logo-text">
                        <span class="firm-name">Enn Kha No.1</span>
                        <span class="firm-sub">Audit Firm</span>
                    </div>
                </a>
                <p style="margin-top: 20px; opacity: 0.8;">Expert auditing, taxation, and corporate compliance services under one roof in Tiruchirappalli.</p>
            </div>
            <nav class="footer-links" aria-label="Footer navigation">
                <h3>Useful Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="#about">About Us</a></li>
                    <li><a href="#services">Services</a></li>
                    <li><a href="services/gst-registration.php">GST Registration</a></li>
                    <li><a href="services/income-tax.php">Income Tax Filing</a></li>
                    <li><a href="services/company-registration.php">Company Registration</a></li>
                    <li><a href="#contact">Contact Us</a></li>
                    <li><a href="admin/" rel="nofollow">Admin Login</a></li>
                </ul>
            </nav>
            <address class="footer-contact" style="font-style:normal;">
                <h3>Contact Us</h3>
                <p><i class="fas fa-user" aria-hidden="true"></i> Ms. Mangaiyarkarasi</p>
                <p><i class="fas fa-phone" aria-hidden="true"></i> <a href="tel:+918300258645" style="color:inherit;text-decoration:none;">8300258645</a></p>
                <p><i class="fas fa-envelope" aria-hidden="true"></i> <a href="mailto:mmts2026@ennkha.com" style="color:inherit;text-decoration:none;">mmts2026@ennkha.com</a></p>
                <p><i class="fas fa-map-marker-alt" aria-hidden="true"></i> <span>No. 28, Street No.3, Sri Venkateswara Nagar, Kottapattu,<br>Tiruchirappalli - 620004, Tamil Nadu</span></p>
            </address>
        </div>
        <div class="footer-bottom">
            <p>Copyright &copy; 2026 EnnKha No.1 Audit Firm. All Rights Reserved. | <a href="sitemap.xml" style="color:inherit;opacity:0.7;">Sitemap</a></p>
        </div>
    </footer>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof AOS !== 'undefined') AOS.init({ once: true, duration: 800 });

            // Service Hub Interactivity
            const tabs = document.querySelectorAll('.hub-tab');
            const contents = document.querySelectorAll('.hub-content-area');
            const images = document.querySelectorAll('.hub-bg-image');

            function switchService(target) {
                tabs.forEach(t => { t.classList.remove('active'); t.setAttribute('aria-selected','false'); t.setAttribute('tabindex','-1'); });
                const activeTab = document.querySelector(`.hub-tab[data-target="${target}"]`);
                if (activeTab) { activeTab.classList.add('active'); activeTab.setAttribute('aria-selected','true'); activeTab.setAttribute('tabindex','0'); }

                contents.forEach(c => { c.classList.remove('active'); c.hidden = true; });
                const activeContent = document.getElementById(target);
                if (activeContent) { activeContent.classList.add('active'); activeContent.hidden = false; }

                images.forEach(i => i.classList.remove('active'));
                const activeBg = document.getElementById('bg-' + target);
                if (activeBg) activeBg.classList.add('active');
            }

            tabs.forEach(tab => {
                tab.addEventListener('click', () => switchService(tab.getAttribute('data-target')));
                tab.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); switchService(tab.getAttribute('data-target')); }
                });
            });

            // Navbar dropdown → scroll to #services and activate tab
            document.querySelectorAll('.dropdown a[data-service]').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const target = this.getAttribute('data-service');
                    switchService(target);
                    closeMenu();
                    setTimeout(() => document.getElementById('services').scrollIntoView({ behavior: 'smooth' }), 300);
                });
            });

            const hamburger = document.querySelector(".hamburger");
            const navLinks = document.querySelector(".nav-links");
            const dropdownParents = document.querySelectorAll(".has-dropdown");

            const overlay = document.createElement("div");
            overlay.classList.add("menu-overlay");
            document.body.appendChild(overlay);

            hamburger.addEventListener("click", () => {
                const expanded = hamburger.getAttribute('aria-expanded') === 'true';
                hamburger.classList.toggle("active");
                hamburger.setAttribute('aria-expanded', !expanded);
                navLinks.classList.toggle("active");
                overlay.classList.toggle("active");
                document.body.style.overflow = navLinks.classList.contains("active") ? "hidden" : "";
            });

            overlay.addEventListener("click", closeMenu);

            navLinks.querySelectorAll("a").forEach(link => {
                link.addEventListener("click", (e) => {
                    if (!link.parentElement.classList.contains("has-dropdown") || window.innerWidth > 1024) closeMenu();
                });
            });

            function closeMenu() {
                hamburger.classList.remove("active");
                hamburger.setAttribute('aria-expanded', 'false');
                navLinks.classList.remove("active");
                overlay.classList.remove("active");
                document.body.style.overflow = "";
                dropdownParents.forEach(item => item.classList.remove("active"));
            }

            dropdownParents.forEach(parent => {
                const link = parent.querySelector("a");
                link.addEventListener("click", (e) => {
                    if (window.innerWidth <= 1024) {
                        e.preventDefault();
                        dropdownParents.forEach(item => { if (item !== parent) item.classList.remove("active"); });
                        parent.classList.toggle("active");
                    }
                });
            });
        });

        // Init AOS if loaded synchronously
        window.addEventListener('load', function() {
            if (typeof AOS !== 'undefined') AOS.init({ once: true, duration: 800 });
        });
    </script>
</body>

</html>
