<?php
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$base_url = $protocol . $host . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\') . '/';
$page_url = $base_url . "services/gst-registration";
$page_title = "GST Registration & Return Filing in Tiruchirappalli | EnnKha No.1 Audit Firm";
$page_description = "Expert GST registration, monthly GSTR-1 & 3B filings, annual 9 & 9C reconciliation, GST notice replies, and export refunds in Tiruchirappalli, Tamil Nadu. Call EnnKha No.1: 8300258645.";
$share_image = $base_url . "og_share.png";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>

    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta name="keywords" content="GST Registration Trichy, GST Return Filing Tiruchirappalli, GSTR-1 GSTR-3B Filing, GST Annual Return 9 9C, GST Notice Reply, GST Refund Export, EnnKha No.1">
    <meta name="author" content="EnnKha No.1 Audit Firm">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">
    <meta name="geo.region" content="IN-TN">
    <meta name="geo.placename" content="Tiruchirappalli">
    <link rel="canonical" href="<?php echo htmlspecialchars($page_url); ?>">

    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars($page_url); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($page_title); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($share_image); ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:site_name" content="EnnKha No.1 Audit Firm">
    <meta property="og:locale" content="en_IN">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($page_title); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($share_image); ?>">

    <link rel="icon" type="image/png" href="<?php echo $base_url; ?>logo.png">
    <link rel="apple-touch-icon" href="<?php echo $base_url; ?>logo.png">

    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "Service",
      "name": "GST Registration & Return Filing",
      "description": "<?php echo addslashes($page_description); ?>",
      "provider": {
        "@type": "AccountingService",
        "name": "EnnKha No.1 Audit Firm",
        "telephone": "+918300258645",
        "email": "mmts2026@ennkha.com",
        "address": {
          "@type": "PostalAddress",
          "streetAddress": "No. 28, Street No.3, Sri Venkateswara Nagar, Kottapattu",
          "addressLocality": "Tiruchirappalli",
          "addressRegion": "Tamil Nadu",
          "postalCode": "620004",
          "addressCountry": "IN"
        },
        "url": "<?php echo $base_url; ?>"
      },
      "areaServed": {"@type": "City", "name": "Tiruchirappalli"},
      "serviceType": "GST Compliance & Advisory",
      "url": "<?php echo $page_url; ?>"
    }
    </script>

    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "BreadcrumbList",
      "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Home", "item": "<?php echo $base_url; ?>"},
        {"@type": "ListItem", "position": 2, "name": "Services", "item": "<?php echo $base_url; ?>#services"},
        {"@type": "ListItem", "position": 3, "name": "GST Registration", "item": "<?php echo $page_url; ?>"}
      ]
    }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="../styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&family=Inter:slnt,wght@-10..0,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet"></noscript>
</head>
<body>
    <a href="#main-content" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;" onFocus="this.style.cssText='position:fixed;top:8px;left:8px;width:auto;height:auto;padding:8px 16px;background:#0052ff;color:#fff;z-index:9999;border-radius:4px;'" onBlur="this.style.cssText='position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;'">Skip to main content</a>

    <div class="top-bar" role="complementary" aria-label="Contact information">
        <div class="container">
            <div class="top-info">
                <span><i class="fas fa-map-marker-alt" aria-hidden="true"></i> No. 28, Street No.3, Sri Venkateswara Nagar, Kottapattu, Tiruchirappalli - 620004</span>
                <span><i class="fas fa-phone" aria-hidden="true"></i> <a href="tel:+918300258645" style="color:inherit;text-decoration:none;">8300258645</a></span>
                <span><i class="fas fa-envelope" aria-hidden="true"></i> <a href="mailto:mmts2026@ennkha.com" style="color:inherit;text-decoration:none;">mmts2026@ennkha.com</a></span>
            </div>
            <div class="top-socials" aria-label="Social media">
                <a href="#" aria-label="Facebook" rel="noopener noreferrer"><i class="fab fa-facebook-f" aria-hidden="true"></i></a>
                <a href="#" aria-label="Instagram" rel="noopener noreferrer"><i class="fab fa-instagram" aria-hidden="true"></i></a>
                <a href="#" aria-label="YouTube" rel="noopener noreferrer"><i class="fab fa-youtube" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>

    <header role="banner">
        <nav aria-label="Main navigation">
            <div class="nav-inner">
                <a href="../index.php" class="logo" aria-label="EnnKha No.1 Audit Firm - Home">
                    <div class="logo-mark">
                        <img src="../logo_1.png" alt="EnnKha No.1 Audit Firm Logo" width="70" height="70" style="width:70px;height:70px;object-fit:contain;">
                    </div>
                    <div class="logo-text">
                        <span class="firm-name">Enn Kha No.1</span>
                        <span class="firm-sub">Audit Firm</span>
                    </div>
                </a>
                <ul class="nav-links">
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="../index.php#about">About Us</a></li>
                    <li class="has-dropdown active">
                        <a href="../index.php#services" aria-haspopup="true">Services <i class="fas fa-chevron-down" style="font-size:0.7rem;margin-left:5px;" aria-hidden="true"></i></a>
                        <ul class="dropdown">
                            <li><a href="gst-registration.php">GST Registration</a></li>
                            <li><a href="income-tax.php">Income Tax Filing</a></li>
                            <li><a href="company-registration.php">Company Registration</a></li>
                            <li><a href="msme-registration.php">MSME Registration</a></li>
                            <li><a href="food-license.php">Food License (FSSAI)</a></li>
                            <li><a href="pan-tan-registration.php">PAN / TAN Registration</a></li>
                            <li><a href="ngo-registration.php">NGO Registration</a></li>
                            <li><a href="esi-pf-registration.php">ESI / PF Registration</a></li>
                        </ul>
                    </li>
                    <li><a href="../index.php#contact">Contact Us</a></li>
                </ul>
                <button class="hamburger" id="mobile-toggle" aria-label="Toggle menu" aria-expanded="false">
                    <span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span>
                </button>
            </div>
        </nav>
    </header>

    <main id="main-content">
        <section class="hero" aria-label="GST Registration hero" style="background-image: url('https://images.unsplash.com/photo-1450101499163-c8848c66ca85?auto=format&fit=crop&q=80&w=1920'); height: 40vh;">
            <div class="hero-content" data-aos="fade-up">
                <h1>GST Registration &amp; Filing in Tiruchirappalli</h1>
                <p>Precise GST compliance and advisory for your business in Trichy.</p>
            </div>
        </section>

        <nav aria-label="Breadcrumb" style="padding:12px 0;background:#f8f9fa;">
            <div class="container">
                <ol style="list-style:none;display:flex;flex-wrap:wrap;gap:6px;margin:0;padding:0;font-size:0.875rem;" itemscope itemtype="https://schema.org/BreadcrumbList">
                    <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                        <a href="../index.php" itemprop="item"><span itemprop="name">Home</span></a>
                        <meta itemprop="position" content="1">
                    </li>
                    <li aria-hidden="true" style="color:#999;">/</li>
                    <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                        <a href="../index.php#services" itemprop="item"><span itemprop="name">Services</span></a>
                        <meta itemprop="position" content="2">
                    </li>
                    <li aria-hidden="true" style="color:#999;">/</li>
                    <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                        <span itemprop="name" style="color:#666;">GST Registration</span>
                        <meta itemprop="position" content="3">
                    </li>
                </ol>
            </div>
        </nav>

        <section class="service-detail" aria-labelledby="gst-heading">
            <div class="container">
                <div class="section-header" data-aos="fade-up">
                    <h2 id="gst-heading">Comprehensive GST Solutions in Tiruchirappalli</h2>
                    <p>Ensuring your business stays compliant with the latest GST regulations across Tamil Nadu.</p>
                </div>
                <div style="max-width: 900px; margin: 0 auto;" data-aos="fade-up">
                    <p>EnnKha No.1 Audit Firm provides seamless GST registration and advisory services to navigate the Indian indirect tax landscape with ease. Whether you are a new business requiring GST registration in Tiruchirappalli or an established enterprise needing ongoing compliance support, our experienced team handles everything.</p>

                    <h3 style="margin-top: 2rem; margin-bottom: 1rem; color: var(--color-primary);">Our GST Services Include:</h3>
                    <ul style="list-style: disc; margin-left: 20px; line-height: 2;">
                        <li>New GST Registration</li>
                        <li>Monthly GSTR-1 &amp; GSTR-3B Filings</li>
                        <li>Annual GSTR-9 &amp; GSTR-9C Reconciliation</li>
                        <li>GST Notice Replies &amp; Investigation Support</li>
                        <li>GST Refund for Exports</li>
                        <li>GST Refund for Inverted Duty Structure</li>
                    </ul>

                    <h3 style="margin-top: 2rem; margin-bottom: 1rem; color: var(--color-primary);">Why Choose EnnKha No.1?</h3>
                    <ul style="list-style: disc; margin-left: 20px; line-height: 2;">
                        <li>Experienced GST practitioners serving Tiruchirappalli &amp; Tamil Nadu</li>
                        <li>Timely filing — zero late-fee risk</li>
                        <li>End-to-end support from registration to refunds</li>
                        <li>Franchise network across Trichy for local accessibility</li>
                    </ul>

                    <a href="../index.php#contact" class="btn-primary" style="margin-top: 30px; display: inline-block;">Get Started Now</a>
                </div>
            </div>
        </section>
    </main>

    <footer id="contact" class="footer" aria-label="Site footer">
        <div class="container footer-content" data-aos="fade-up">
            <div class="footer-brand">
                <a href="../index.php" class="logo" style="color: white;" aria-label="EnnKha No.1 Home">Enn Kha No.1 <span>Audit Firm</span></a>
                <p style="margin-top: 20px; opacity: 0.8;">Expert auditing, taxation, and business registration services in Tiruchirappalli.</p>
            </div>
            <nav class="footer-links" aria-label="Footer links">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="../index.php#about">About Us</a></li>
                    <li><a href="../index.php#services">All Services</a></li>
                    <li><a href="gst-registration.php">GST Registration</a></li>
                    <li><a href="income-tax.php">Income Tax Filing</a></li>
                    <li><a href="../index.php#contact">Contact Us</a></li>
                </ul>
            </nav>
            <address class="footer-contact" style="font-style:normal;">
                <h3>Contact Us</h3>
                <p><i class="fas fa-user" aria-hidden="true"></i> Ms. Mangaiyarkarasi</p>
                <p><i class="fas fa-phone" aria-hidden="true"></i> <a href="tel:+918300258645" style="color:inherit;text-decoration:none;">8300258645</a></p>
                <p><i class="fas fa-envelope" aria-hidden="true"></i> <a href="mailto:mmts2026@ennkha.com" style="color:inherit;text-decoration:none;">mmts2026@ennkha.com</a></p>
                <p><i class="fas fa-map-marker-alt" aria-hidden="true"></i> No. 28, Street No.3, Sri Venkateswara Nagar, Kottapattu, Tiruchirappalli - 620004</p>
            </address>
        </div>
        <div class="footer-bottom">
            <p>Copyright &copy; 2026 EnnKha No.1 Audit Firm. All Rights Reserved. | <a href="../sitemap.xml" style="color:inherit;opacity:0.7;">Sitemap</a></p>
        </div>
    </footer>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js" defer></script>
    <script>
        window.addEventListener('load', function() { if (typeof AOS !== 'undefined') AOS.init({ once: true, duration: 800 }); });
        var hamburger = document.getElementById('mobile-toggle');
        var navLinks = document.querySelector('.nav-links');
        if (hamburger) hamburger.addEventListener('click', function() {
            var exp = hamburger.getAttribute('aria-expanded') === 'true';
            hamburger.setAttribute('aria-expanded', !exp);
            hamburger.classList.toggle('active');
            navLinks.classList.toggle('active');
        });
        document.querySelectorAll('.has-dropdown > a').forEach(function(link) {
            link.addEventListener('click', function(e) {
                if (window.innerWidth <= 1024) { e.preventDefault(); link.parentElement.classList.toggle('active'); }
            });
        });
    </script>
</body>
</html>
