<?php
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$base_url = $protocol . $host . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
$parent_url = $protocol . $host . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\') . '/';
$page_title = "Thiruppathi & Co Consulting | GST, Income Tax & Business Registration in Musiri, Tiruchirappalli";
$page_description = "Thiruppathi & Co Consulting is a trusted audit and tax firm in Musiri, Tiruchirappalli. Expert services in GST registration, Income Tax filing, MSME Udyam, Company registration, and bookkeeping. Call 9894970784.";
$page_keywords = "Thiruppathi Co Consulting, Audit Firm Musiri, Tax Consultant Tiruchirappalli, GST Registration Musiri, Income Tax Filing Trichy, MSME Registration Musiri, Thiruppathi Consulting EnnKha";
$share_image = $base_url . "images/tc_logo_only.png";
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
    <meta name="author" content="Thiruppathi & Co Consulting">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">
    <meta name="theme-color" content="#0a2540">
    <meta name="geo.region" content="IN-TN">
    <meta name="geo.placename" content="Musiri, Tiruchirappalli">
    <link rel="canonical" href="<?php echo htmlspecialchars($base_url); ?>">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars($base_url); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($page_title); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($share_image); ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Thiruppathi & Co Consulting - Musiri, Tiruchirappalli">
    <meta property="og:site_name" content="Thiruppathi & Co Consulting">
    <meta property="og:locale" content="en_IN">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($page_title); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($share_image); ?>">
    <meta name="twitter:image:alt" content="Thiruppathi & Co Consulting - Musiri, Tiruchirappalli">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="apple-touch-icon" href="logo.png">

    <!-- Schema.org JSON-LD: LocalBusiness -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "AccountingService",
      "name": "Thiruppathi & Co Consulting",
      "alternateName": "Thiruppathi Consulting",
      "description": "<?php echo addslashes($page_description); ?>",
      "image": "<?php echo $share_image; ?>",
      "logo": "<?php echo $base_url; ?>logo.png",
      "@id": "<?php echo $base_url; ?>#localbusiness",
      "url": "<?php echo $base_url; ?>",
      "telephone": "+919894970784",
      "email": "tcconsulting@ennkha.com",
      "priceRange": "$$",
      "currenciesAccepted": "INR",
      "address": {
        "@type": "PostalAddress",
        "streetAddress": "No.2/268, Thoppalampatty, T.Puthur Main Road, Musiri",
        "addressLocality": "Tiruchirappalli",
        "addressRegion": "Tamil Nadu",
        "postalCode": "621211",
        "addressCountry": "IN"
      },
      "openingHoursSpecification": [
        {
          "@type": "OpeningHoursSpecification",
          "dayOfWeek": ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"],
          "opens": "09:00",
          "closes": "18:00"
        }
      ],
      "parentOrganization": {
        "@type": "Organization",
        "name": "EnnKha No.1 Audit Firm",
        "url": "<?php echo $parent_url; ?>"
      },
      "hasOfferCatalog": {
        "@type": "OfferCatalog",
        "name": "Audit & Tax Services",
        "itemListElement": [
          {"@type": "Offer", "itemOffered": {"@type": "Service", "name": "GST Registration & Return Filing"}},
          {"@type": "Offer", "itemOffered": {"@type": "Service", "name": "Income Tax E-Filing Returns"}},
          {"@type": "Offer", "itemOffered": {"@type": "Service", "name": "MSME Udyam Certificate"}},
          {"@type": "Offer", "itemOffered": {"@type": "Service", "name": "Company Registration"}}
        ]
      }
    }
    </script>

    <!-- Schema.org: BreadcrumbList -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "BreadcrumbList",
      "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "EnnKha No.1", "item": "<?php echo $parent_url; ?>"},
        {"@type": "ListItem", "position": 2, "name": "Thiruppathi & Co Consulting", "item": "<?php echo $base_url; ?>"}
      ]
    }
    </script>

    <!-- Preconnect -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">

    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&family=Inter:slnt,wght@-10..0,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"></noscript>
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet"></noscript>
</head>

<body>
    <a href="#main-content" class="skip-link" style="position:absolute;top:-40px;left:0;background:#0a2540;color:#fff;padding:8px 16px;z-index:9999;text-decoration:none;border-radius:0 0 4px 0;transition:top 0.2s;" onfocus="this.style.top='0'" onblur="this.style.top='-40px'">Skip to main content</a>
    <div class="top-bar">
        <div class="container">
            <div class="top-info">
                <span><i class="fas fa-map-marker-alt" aria-hidden="true"></i> No.2/268, Thoppalampatty, T.Puthur Main Road, Musiri, Tiruchirappalli - 621 211</span>
                <span><i class="fas fa-phone" aria-hidden="true"></i> <a href="tel:+919894970784" style="color:inherit;text-decoration:none;">9894970784</a></span>
                <span><i class="fas fa-envelope" aria-hidden="true"></i> <a href="mailto:tcconsulting@ennkha.com"
                        style="color:inherit;text-decoration:none;">tcconsulting@ennkha.com</a></span>
            </div>
            <div class="top-socials">
                <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f" aria-hidden="true"></i></a>
                <a href="#" aria-label="Instagram"><i class="fab fa-instagram" aria-hidden="true"></i></a>
                <a href="#" aria-label="YouTube"><i class="fab fa-youtube" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>

    <header role="banner">
    <nav aria-label="Main navigation">
        <div class="nav-inner">
            <!-- Logo -->
            <a href="<?php echo $base_url; ?>" class="logo"
                style="display: flex; align-items: center; gap: 15px; text-decoration: none;">
                <div class="logo-mark">
                    <img src="logo.png" alt="Thiruppathi & Co Consulting Logo" width="70" height="70"
                        style="height: 70px; width: auto; object-fit: contain;">
                </div>
                <div class="logo-text" style="display: flex; flex-direction: column;">
                    <span class="firm-name"
                        style="font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 700; color: #0a2540; text-transform: uppercase; letter-spacing: 1px; line-height: 1.1;">Thiruppathi
                        &amp; <span style="color: #b68d40;">Co</span></span>
                    <span class="firm-sub"
                        style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; color: #0a2540; letter-spacing: 4px; text-transform: uppercase; margin-top: 2px;">Consulting</span>
                    <span class="firm-tagline"
                        style="font-family: 'DM Sans', sans-serif; font-size: 10px; font-weight: 400; color: #0a2540; letter-spacing: 1px; margin-top: 4px;">AUDIT
                        <span style="color: #b68d40;" aria-hidden="true">|</span> TAX <span style="color: #b68d40;" aria-hidden="true">|</span> ADVISORY <span
                            style="color: #b68d40;" aria-hidden="true">|</span> COMPLIANCE</span>
                </div>
            </a>

            <!-- Links -->
            <ul class="nav-links">
                <li class="active"><a href="<?php echo $base_url; ?>">Home</a></li>
                <li><a href="#about">About Us</a></li>

                <li class="has-dropdown">
                    <a href="javascript:void(0)" aria-haspopup="true" aria-expanded="false">
                        Services
                        <svg class="chevron" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </a>
                    <ul class="dropdown">
                        <li><a href="#services" data-service="tax"><span class="dot" aria-hidden="true"></span>Income Tax Related</a></li>
                        <li><a href="#services" data-service="gst"><span class="dot" aria-hidden="true"></span>GST Related</a></li>
                        <li><a href="#services" data-service="bookkeeping"><span class="dot" aria-hidden="true"></span>Book Keeping</a></li>
                        <li><a href="#services" data-service="certificates"><span class="dot" aria-hidden="true"></span>Certificates</a></li>
                        <li><a href="#services" data-service="forms"><span class="dot" aria-hidden="true"></span>Forms, Appl. &amp; Registrations</a></li>
                        <li><a href="#services" data-service="support"><span class="dot" aria-hidden="true"></span>Support Services</a></li>
                        <li><a href="#services" data-service="audits"><span class="dot" aria-hidden="true"></span>Reports &amp; Audits</a></li>
                        <li><a href="#services" data-service="deeds"><span class="dot" aria-hidden="true"></span>Deeds &amp; Documents</a></li>
                    </ul>
                </li>

                <li><a href="<?php echo $parent_url; ?>">EnnKha No.1</a></li>

                <li>
                    <a href="#contact" class="nav-cta">
                        <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M13 8.5V13a1 1 0 01-1 1H4a1 1 0 01-1-1V4a1 1 0 011-1h4.5" stroke="currentColor"
                                stroke-width="1.5" stroke-linecap="round" />
                            <path d="M10 3h3v3M13 3L8.5 7.5" stroke="currentColor" stroke-width="1.5"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        Contact Us
                    </a>
                </li>
                <li>
                    <a href="<?php echo $parent_url; ?>admin/" class="nav-cta" rel="nofollow"
                        style="background:transparent;border:1px solid currentColor;opacity:0.7;">
                        <i class="fas fa-lock" style="font-size:12px;" aria-hidden="true"></i>
                        Admin Login
                    </a>
                </li>
            </ul>

            <!-- Hamburger -->
            <button class="hamburger" id="mobile-toggle" aria-label="Toggle mobile menu" aria-expanded="false">
                <span aria-hidden="true"></span>
                <span aria-hidden="true"></span>
                <span aria-hidden="true"></span>
            </button>
        </div>
    </nav>
    </header>

    <main id="main-content">
    <section id="home" class="hero" style="background-image: url('8d5b77d3-d5af-4719-8210-f306b75fb38b.png');">
        <div class="hero-content" data-aos="fade-up">
            <p class="subtitle">CALL US TO FIND OUT MORE</p>
            <h1>Strategic Financial Oversight</h1>
            <p>GST, Income Tax and Business Registrations made easy!</p>
            <a href="#contact" class="btn-primary">Connect With Us</a>
        </div>
    </section><br><br><br>

    <section id="about" class="about" aria-labelledby="about-heading" style="background-image: url('830d2543-2066-437d-af58-76e04c5a223b.png');">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <h2 id="about-heading">About Thiruppathi &amp; Co Consulting</h2>
                <p>Innovative auditing and taxation strategies for the modern enterprise.</p>
            </div>
            <div style="text-align: center; max-width: 900px; margin: 0 auto;" data-aos="fade-up">
                <p>Thiruppathi & Co is a forward-thinking Consulting firm committed to deliver high-impact Financial
                    solutions. We
                    specialize in providing Comprehensive Auditing, Tax planning, and Corporate compliance services that
                    help our clients achieve sustainable growth and regulatory peace of mind.</p>
            </div>
        </div>
    </section>

    <section id="featured-services" class="featured-services" aria-labelledby="expertise-heading">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <h2 id="expertise-heading">Our Core Expertise</h2>
                <p>Comprehensive solutions for all your Financial and regulatory requirements.</p>
            </div>
            <div class="services-grid">
                <article class="service-card" data-aos="fade-up" data-aos-delay="100">
                    <h3><a href="services/pan-tan-registration.php" style="color:inherit;text-decoration:none;">PAN / TAN Registration</a></h3>
                    <p>Secure your business's identity with our hassle-free PAN and TAN registration services.</p>
                    <div class="service-image">
                        <img src="images/pantan.png" alt="PAN and TAN Registration" width="200" height="150" loading="lazy">
                    </div>
                </article>
                <article class="service-card" data-aos="fade-up">
                    <h3><a href="services/gst-registration.php" style="color:inherit;text-decoration:none;">GST Registration</a></h3>
                    <p>Expert help with easy registration, timely filings, and Compliance Audits for a stress-free experience.</p>
                    <div class="service-image">
                        <img src="images/gst.png" alt="GST Registration" width="200" height="150" loading="lazy">
                    </div>
                </article>
                <article class="service-card" data-aos="fade-up" data-aos-delay="100">
                    <h3><a href="services/income-tax.php" style="color:inherit;text-decoration:none;">Income Tax Filings</a></h3>
                    <p>Stay ahead with expert advice and hassle-free filings to reduce tax liabilities and ensure compliance.</p>
                    <div class="service-image">
                        <img src="images/income_tax.png" alt="Income Tax Filing" width="200" height="150" loading="lazy">
                    </div>
                </article>
                <article class="service-card" data-aos="fade-up" data-aos-delay="300">
                    <h3><a href="services/msme-registration.php" style="color:inherit;text-decoration:none;">MSME Udyam Certificate</a></h3>
                    <p>Access Government benefits and grow hassle-free with our simple, compliance registration process.</p>
                    <div class="service-image">
                        <img src="images/msme.png" alt="MSME Udyam Certificate" width="200" height="150" loading="lazy">
                    </div>
                </article>
                <article class="service-card" data-aos="fade-up" data-aos-delay="200">
                    <h3><a href="services/ngo-registration.php" style="color:inherit;text-decoration:none;">NGO Registration</a></h3>
                    <p>Create impact with our affordable NGO registration services, handling all legalities and paperwork.</p>
                    <div class="service-image">
                        <img src="images/ngo.png" alt="NGO Registration" width="200" height="150" loading="lazy">
                    </div>
                </article>
                <article class="service-card" data-aos="fade-up" data-aos-delay="200">
                    <h3><a href="services/company-registration.php" style="color:inherit;text-decoration:none;">Company Registration</a></h3>
                    <p>Start your business hassle-free with quick setup, smooth paperwork, and stress-free incorporation.</p>
                    <div class="service-image">
                        <img src="images/company.png" alt="Company Registration" width="200" height="150" loading="lazy">
                    </div>
                </article>
                <article class="service-card" data-aos="fade-up">
                    <h3><a href="services/food-license.php" style="color:inherit;text-decoration:none;">Food License / FSSAI</a></h3>
                    <p>Running a food business? Let us handle your FSSAI license, paperwork, and renewals with ease.</p>
                    <div class="service-image">
                        <img src="images/fssai.png" alt="FSSAI Food License" width="200" height="150" loading="lazy">
                    </div>
                </article>
                <article class="service-card" data-aos="fade-up" data-aos-delay="300">
                    <h3><a href="services/esi-pf-registration.php" style="color:inherit;text-decoration:none;">ESI / PF Registration</a></h3>
                    <p>Simplify ESI and PF registrations, ensuring employee benefits while we handle the complexity.</p>
                    <div class="service-image">
                        <img src="images/esi-pf.png" alt="ESI PF Registration" width="200" height="150" loading="lazy">
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section id="services" class="service-hub" aria-labelledby="services-heading">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <h2 id="services-heading">Our Services</h2>
                <p>Explore our Comprehensive range of Financial and Legal solutions.</p>
            </div>

            <div class="hub-container" data-aos="zoom-in">
                <div class="hub-tabs" role="tablist" aria-label="Service categories">
                    <button class="hub-tab active" data-target="tax" role="tab" aria-selected="true" aria-controls="tax" id="tab-tax">
                        <i class="fas fa-rupee-sign" aria-hidden="true"></i> Income Tax Related
                    </button>
                    <button class="hub-tab" data-target="gst" role="tab" aria-selected="false" aria-controls="gst" id="tab-gst">
                        <i class="fas fa-receipt" aria-hidden="true"></i> GST Related
                    </button>
                    <button class="hub-tab" data-target="bookkeeping" role="tab" aria-selected="false" aria-controls="bookkeeping" id="tab-bookkeeping">
                        <i class="fas fa-book" aria-hidden="true"></i> Book Keeping
                    </button>
                    <button class="hub-tab" data-target="certificates" role="tab" aria-selected="false" aria-controls="certificates" id="tab-certificates">
                        <i class="fas fa-certificate" aria-hidden="true"></i> Certificates
                    </button>
                    <button class="hub-tab" data-target="forms" role="tab" aria-selected="false" aria-controls="forms" id="tab-forms">
                        <i class="fas fa-file-signature" aria-hidden="true"></i> Forms, Applications &amp; Registrations
                    </button>
                    <button class="hub-tab" data-target="support" role="tab" aria-selected="false" aria-controls="support" id="tab-support">
                        <i class="fas fa-headset" aria-hidden="true"></i> Support Services
                    </button>
                    <button class="hub-tab" data-target="audits" role="tab" aria-selected="false" aria-controls="audits" id="tab-audits">
                        <i class="fas fa-chart-line" aria-hidden="true"></i> Reports &amp; Audits
                    </button>
                    <button class="hub-tab" data-target="deeds" role="tab" aria-selected="false" aria-controls="deeds" id="tab-deeds">
                        <i class="fas fa-gavel" aria-hidden="true"></i> Deeds &amp; Documents
                    </button>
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
                    <div class="hub-content-area active" id="tax" role="tabpanel" aria-labelledby="tab-tax">
                        <h3>Income Tax Related</h3>
                        <div class="service-list">
                            <div class="service-item"><i class="fas fa-check-circle" aria-hidden="true"></i> Income Tax E-Filing Returns</div>
                            <div class="service-item"><i class="fas fa-check-circle" aria-hidden="true"></i> Income Tax Notice Replies</div>
                            <div class="service-item"><i class="fas fa-check-circle" aria-hidden="true"></i> Income Tax Advance Tax Challans</div>
                            <div class="service-item"><i class="fas fa-check-circle" aria-hidden="true"></i> Income Tax Capital Gains Works</div>
                        </div>
                    </div>

                    <div class="hub-content-area" id="gst" role="tabpanel" aria-labelledby="tab-gst" hidden>
                        <h3>GST Related</h3>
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
                        <h3>Book Keeping</h3>
                        <div class="service-list">
                            <div class="service-item"><i class="fas fa-calculator" aria-hidden="true"></i> Tally Books</div>
                            <div class="service-item"><i class="fas fa-calculator" aria-hidden="true"></i> Zoho Books</div>
                        </div>
                    </div>

                    <div class="hub-content-area" id="certificates" role="tabpanel" aria-labelledby="tab-certificates" hidden>
                        <h3>Certificates</h3>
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
                        <h3>Forms &amp; Registrations</h3>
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

    <footer id="contact" class="footer" style="background-color: #000000; color: #ffffff; position: relative;">
        <div
            style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0); z-index: 1;">
        </div>
        <div class="container footer-content" data-aos="fade-up" style="position: relative; z-index: 2;">
            <div class="footer-brand">
                <a href="<?php echo $base_url; ?>" class="logo"
                    style="display: flex; align-items: center; gap: 15px; text-decoration: none;">
                    <div class="logo-mark">
                        <img src="logo.png" alt="Thiruppathi &amp; Co Consulting Logo" width="50" height="50" style="height: 50px; width: auto;" loading="lazy">
                    </div>
                    <div class="logo-text" style="display: flex; flex-direction: column; align-items: flex-start;">
                        <span class="firm-name"
                            style="font-family: 'Playfair Display', serif; font-size: 20px; font-weight: 700; color: rgba(211, 217, 225, 1); text-transform: uppercase; letter-spacing: 1px; line-height: 1.1;">Thiruppathi
                            &amp; <span style="color: #dfdcd5ff;">Co</span></span>
                        <span class="firm-sub"
                            style="font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 500; color: rgba(211, 217, 225, 1); letter-spacing: 4px; text-transform: uppercase; margin-top: 2px;">Consulting</span>
                    </div>
                </a>
                <p style="margin-top: 20px; opacity: 0.8; color: rgba(222, 188, 18, 1);">Expert auditing, taxation, and corporate compliance services under one roof.</p>
            </div>
            <nav class="footer-links" aria-label="Footer navigation">
                <h3>Useful Links</h3>
                <ul>
                    <li><a href="<?php echo $base_url; ?>">Home</a></li>
                    <li><a href="#about">About Us</a></li>
                    <li><a href="#services">Services</a></li>
                    <li><a href="#contact">Contact Us</a></li>
                    <li><a href="<?php echo $parent_url; ?>">EnnKha No.1</a></li>
                    <li><a href="<?php echo $parent_url; ?>sitemap.xml">Sitemap</a></li>
                </ul>
            </nav>
            <address class="footer-contact" style="font-style:normal;">
                <h3>Contact Us</h3>
                <p><i class="fas fa-user" aria-hidden="true"></i> Thiruppathi R</p>
                <p><i class="fas fa-phone" aria-hidden="true"></i> <a href="tel:+919894970784" style="color:inherit;text-decoration:none;">9894970784</a></p>
                <p><i class="fas fa-envelope" aria-hidden="true"></i> <a href="mailto:tcconsulting@ennkha.com"
                        style="color:inherit;text-decoration:none;">tcconsulting@ennkha.com</a></p>
                <p><i class="fas fa-map-marker-alt" aria-hidden="true"></i> No.2/268, Thoppalampatty, T.Puthur Main Road, Musiri, Tiruchirappalli - 621 211</p>
            </address>
        </div>
        <div class="footer-bottom">
            <p>Copyright &copy; 2026 Thiruppathi &amp; Co Consulting. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js" defer></script>
    <script>
        window.addEventListener('load', function() {
            if (typeof AOS !== 'undefined') AOS.init({ once: true, duration: 800 });
        });

        // Service Hub Interactivity
        const tabs = document.querySelectorAll('.hub-tab');
        const contents = document.querySelectorAll('.hub-content-area');
        const images = document.querySelectorAll('.hub-bg-image');

        function switchService(target) {
            tabs.forEach(t => { t.classList.remove('active'); t.setAttribute('aria-selected', 'false'); });
            const activeTab = document.querySelector(`.hub-tab[data-target="${target}"]`);
            if (activeTab) { activeTab.classList.add('active'); activeTab.setAttribute('aria-selected', 'true'); }

            contents.forEach(c => { c.classList.remove('active'); c.hidden = true; });
            const activePanel = document.getElementById(target);
            if (activePanel) { activePanel.classList.add('active'); activePanel.hidden = false; }

            images.forEach(i => i.classList.remove('active'));
            const activeBg = document.getElementById('bg-' + target);
            if (activeBg) activeBg.classList.add('active');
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
                closeMenu();
                setTimeout(() => {
                    document.getElementById('services').scrollIntoView({ behavior: 'smooth' });
                }, 300);
            });
        });

        const hamburger = document.getElementById('mobile-toggle');
        const navLinks = document.querySelector(".nav-links");
        const dropdownParents = document.querySelectorAll(".has-dropdown");

        const overlay = document.createElement("div");
        overlay.classList.add("menu-overlay");
        document.body.appendChild(overlay);

        hamburger.addEventListener("click", () => {
            const expanded = hamburger.getAttribute('aria-expanded') === 'true';
            hamburger.setAttribute('aria-expanded', String(!expanded));
            hamburger.classList.toggle("active");
            navLinks.classList.toggle("active");
            overlay.classList.toggle("active");
            document.body.style.overflow = navLinks.classList.contains("active") ? "hidden" : "";
        });

        overlay.addEventListener("click", () => { closeMenu(); });

        navLinks.querySelectorAll("a").forEach(link => {
            link.addEventListener("click", () => {
                if (!link.parentElement.classList.contains("has-dropdown") || window.innerWidth > 1024) {
                    closeMenu();
                }
            });
        });

        function closeMenu() {
            hamburger.setAttribute('aria-expanded', 'false');
            hamburger.classList.remove("active");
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
    </script>
</body>

</html>
