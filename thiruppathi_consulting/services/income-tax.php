<?php
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$tc_base = $protocol . $host . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\') . '/';
$main_base = $protocol . $host . rtrim(dirname(dirname(dirname($_SERVER['SCRIPT_NAME']))), '/\\') . '/';
$page_url = $tc_base . "services/income-tax";
$page_title = "Income Tax Return Filing in Musiri, Tiruchirappalli | Thiruppathi & Co Consulting";
$page_description = "Professional Income Tax ITR e-filing, advance tax planning, TDS returns, and capital gains advisory in Musiri, Tiruchirappalli. Thiruppathi & Co Consulting – Call 9894970784.";
$share_image = $tc_base . "images/income_tax.png";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta name="keywords" content="Income Tax Filing Musiri, ITR Filing Tiruchirappalli, Tax Consultant Musiri, Thiruppathi Consulting Income Tax, EnnKha Franchise Musiri">
    <meta name="author" content="Thiruppathi & Co Consulting"><meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large"><meta name="geo.region" content="IN-TN">
    <link rel="canonical" href="<?php echo htmlspecialchars($page_url); ?>">
    <meta property="og:type" content="website"><meta property="og:url" content="<?php echo htmlspecialchars($page_url); ?>"><meta property="og:title" content="<?php echo htmlspecialchars($page_title); ?>"><meta property="og:description" content="<?php echo htmlspecialchars($page_description); ?>"><meta property="og:image" content="<?php echo htmlspecialchars($share_image); ?>"><meta property="og:site_name" content="Thiruppathi & Co Consulting"><meta property="og:locale" content="en_IN">
    <meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="<?php echo htmlspecialchars($page_title); ?>"><meta name="twitter:description" content="<?php echo htmlspecialchars($page_description); ?>"><meta name="twitter:image" content="<?php echo htmlspecialchars($share_image); ?>">
    <link rel="icon" type="image/png" href="<?php echo $tc_base; ?>logo.png">
    <script type="application/ld+json">{"@context":"https://schema.org","@type":"Service","name":"Income Tax Return Filing","description":"<?php echo addslashes($page_description); ?>","provider":{"@type":"AccountingService","name":"Thiruppathi & Co Consulting","telephone":"+919894970784","email":"tcconsulting@ennkha.com","address":{"@type":"PostalAddress","streetAddress":"No.2/268, Thoppalampatty, T.Puthur Main Road, Musiri","addressLocality":"Tiruchirappalli","addressRegion":"Tamil Nadu","postalCode":"621211","addressCountry":"IN"},"url":"<?php echo $tc_base; ?>"},"areaServed":{"@type":"City","name":"Musiri"},"serviceType":"Income Tax Advisory","url":"<?php echo $page_url; ?>"}</script>
    <script type="application/ld+json">{"@context":"https://schema.org","@type":"BreadcrumbList","itemListElement":[{"@type":"ListItem","position":1,"name":"EnnKha No.1","item":"<?php echo $main_base; ?>"},{"@type":"ListItem","position":2,"name":"Thiruppathi & Co","item":"<?php echo $tc_base; ?>"},{"@type":"ListItem","position":3,"name":"Income Tax Filing","item":"<?php echo $page_url; ?>"}]}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="../../styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&family=Inter:slnt,wght@-10..0,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" media="print" onload="this.media='all'"><noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"></noscript>
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet" media="print" onload="this.media='all'"><noscript><link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet"></noscript>
</head>
<body>
    <a href="#main-content" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;" onFocus="this.style.cssText='position:fixed;top:8px;left:8px;width:auto;height:auto;padding:8px 16px;background:#0052ff;color:#fff;z-index:9999;border-radius:4px;'" onBlur="this.style.cssText='position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;'">Skip to main content</a>
    <div class="top-bar" role="complementary"><div class="container"><div class="top-info"><span><i class="fas fa-map-marker-alt" aria-hidden="true"></i> No.2/268, Thoppalampatty, T.Puthur Main Road, Musiri, Tiruchirappalli - 621 211</span><span><i class="fas fa-phone" aria-hidden="true"></i> <a href="tel:+919894970784" style="color:inherit;text-decoration:none;">9894970784</a></span><span><i class="fas fa-envelope" aria-hidden="true"></i> <a href="mailto:tcconsulting@ennkha.com" style="color:inherit;text-decoration:none;">tcconsulting@ennkha.com</a></span></div><div class="top-socials"><a href="#" aria-label="Facebook" rel="noopener noreferrer"><i class="fab fa-facebook-f" aria-hidden="true"></i></a><a href="#" aria-label="Instagram" rel="noopener noreferrer"><i class="fab fa-instagram" aria-hidden="true"></i></a></div></div></div>
    <header role="banner"><nav aria-label="Main navigation"><div class="nav-inner">
        <a href="<?php echo $tc_base; ?>" class="logo" aria-label="Thiruppathi & Co Consulting Home" style="display:flex;align-items:center;gap:12px;text-decoration:none;">
            <img src="<?php echo $tc_base; ?>logo.png" alt="Thiruppathi & Co Consulting Logo" width="60" height="60" style="height:60px;width:auto;object-fit:contain;">
            <div class="logo-text" style="display:flex;flex-direction:column;"><span class="firm-name" style="font-family:'Playfair Display',serif;font-size:20px;font-weight:700;color:#0a2540;">Thiruppathi &amp; Co</span><span class="firm-sub" style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#0a2540;">Consulting</span></div>
        </a>
        <ul class="nav-links"><li><a href="<?php echo $tc_base; ?>">Home</a></li><li><a href="<?php echo $tc_base; ?>#about">About Us</a></li>
            <li class="has-dropdown active"><a href="<?php echo $tc_base; ?>#services" aria-haspopup="true">Services <i class="fas fa-chevron-down" style="font-size:0.7rem;" aria-hidden="true"></i></a>
                <ul class="dropdown"><li><a href="gst-registration.php">GST Registration</a></li><li><a href="income-tax.php">Income Tax Filing</a></li><li><a href="company-registration.php">Company Registration</a></li><li><a href="msme-registration.php">MSME Registration</a></li><li><a href="food-license.php">Food License (FSSAI)</a></li><li><a href="pan-tan-registration.php">PAN / TAN Registration</a></li><li><a href="ngo-registration.php">NGO Registration</a></li><li><a href="esi-pf-registration.php">ESI / PF Registration</a></li></ul>
            </li>
            <li><a href="<?php echo $tc_base; ?>#contact">Contact Us</a></li>
            <li><a href="<?php echo $main_base; ?>" style="opacity:0.7;font-size:0.85em;">EnnKha No.1</a></li>
        </ul>
        <button class="hamburger" id="mobile-toggle" aria-label="Toggle menu" aria-expanded="false"><span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span></button>
    </div></nav></header>
    <main id="main-content">
        <section class="hero" aria-label="Income Tax hero" style="background-image:url('https://images.unsplash.com/photo-1554224155-6726b3ff858f?auto=format&fit=crop&q=80&w=1920');height:40vh;"><div class="hero-content" data-aos="fade-up"><h1>Income Tax Return Filing in Musiri, Tiruchirappalli</h1><p>Professional direct tax solutions for individuals and businesses.</p></div></section>
        <nav aria-label="Breadcrumb" style="padding:12px 0;background:#f8f9fa;"><div class="container"><ol style="list-style:none;display:flex;flex-wrap:wrap;gap:6px;margin:0;padding:0;font-size:0.875rem;"><li><a href="<?php echo $main_base; ?>">EnnKha No.1</a></li><li style="color:#999;">/</li><li><a href="<?php echo $tc_base; ?>">Thiruppathi &amp; Co</a></li><li style="color:#999;">/</li><li style="color:#666;">Income Tax Filing</li></ol></div></nav>
        <section class="service-detail" aria-labelledby="svc-heading"><div class="container"><div class="section-header" data-aos="fade-up"><h2 id="svc-heading">Income Tax Advisory &amp; ITR Filing in Musiri</h2><p>Expert management of all personal and corporate income tax requirements.</p></div>
            <div style="max-width:900px;margin:0 auto;" data-aos="fade-up">
                <p>Thiruppathi &amp; Co Consulting provides comprehensive Income Tax services for individuals, salaried employees, and businesses in Musiri and the surrounding Tiruchirappalli district.</p>
                <h3 style="margin-top:2rem;margin-bottom:1rem;color:var(--color-primary);">Income Tax Services:</h3>
                <ul style="list-style:disc;margin-left:20px;line-height:2;"><li>E-Filing of Income Tax Returns (ITR-1 to ITR-7)</li><li>Income Tax Notice Representation &amp; Replies</li><li>Advance Tax Planning &amp; Challan Payments</li><li>Capital Gains Advisory &amp; Compliance</li><li>TDS &amp; TCS Returns Management</li></ul>
                <a href="<?php echo $tc_base; ?>#contact" class="btn-primary" style="margin-top:30px;display:inline-block;">Get Started Now</a>
            </div></div>
        </section>
    </main>
    <footer id="contact" class="footer" aria-label="Site footer"><div class="container footer-content"><div class="footer-brand"><a href="<?php echo $tc_base; ?>" class="logo" style="color:white;">Thiruppathi &amp; Co <span>Consulting</span></a><p style="margin-top:20px;opacity:0.8;">Expert auditing, taxation, and business registration in Musiri, Tiruchirappalli.</p></div><nav class="footer-links" aria-label="Footer links"><h3>Quick Links</h3><ul><li><a href="<?php echo $tc_base; ?>">Home</a></li><li><a href="<?php echo $tc_base; ?>#services">All Services</a></li><li><a href="gst-registration.php">GST Registration</a></li><li><a href="income-tax.php">Income Tax</a></li><li><a href="<?php echo $main_base; ?>">EnnKha No.1</a></li></ul></nav><address class="footer-contact" style="font-style:normal;"><h3>Contact Us</h3><p><i class="fas fa-user" aria-hidden="true"></i> Thiruppathi R</p><p><i class="fas fa-phone" aria-hidden="true"></i> <a href="tel:+919894970784" style="color:inherit;text-decoration:none;">9894970784</a></p><p><i class="fas fa-envelope" aria-hidden="true"></i> <a href="mailto:tcconsulting@ennkha.com" style="color:inherit;text-decoration:none;">tcconsulting@ennkha.com</a></p><p><i class="fas fa-map-marker-alt" aria-hidden="true"></i> Musiri, Tiruchirappalli - 621 211</p></address></div><div class="footer-bottom"><p>Copyright &copy; 2026 Thiruppathi &amp; Co Consulting. All Rights Reserved. | <a href="<?php echo $main_base; ?>sitemap.xml" style="color:inherit;opacity:0.7;">Sitemap</a></p></div></footer>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js" defer></script>
    <script>window.addEventListener('load',function(){if(typeof AOS!=='undefined')AOS.init({once:true,duration:800});});var h=document.getElementById('mobile-toggle'),n=document.querySelector('.nav-links');if(h)h.addEventListener('click',function(){h.classList.toggle('active');n.classList.toggle('active');});document.querySelectorAll('.has-dropdown > a').forEach(function(l){l.addEventListener('click',function(e){if(window.innerWidth<=1024){e.preventDefault();l.parentElement.classList.toggle('active');}});});</script>
</body></html>
