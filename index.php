<?php
// ============================================================
// Zeeshan Dental Clinic — Main Landing Page
// File: index.php
// ============================================================
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

// ---- Handle appointment booking POST ----
$appt_msg   = '';
$appt_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_appointment'])) {
    require_once 'backend/config/connect.php';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone     = trim($_POST['phone']     ?? '');
    $appt_date = trim($_POST['appt_date'] ?? '');
    $appt_time = trim($_POST['appt_time'] ?? '');
    $service   = trim($_POST['service']   ?? '');
    $notes     = trim($_POST['notes']     ?? '');

    $errors = [];
    if (mb_strlen($full_name) < 3 || mb_strlen($full_name) > 100)
        $errors[] = "Full name must be 3–100 characters.";
    if (!preg_match('/^(\+92|0)[0-9]{10}$/', preg_replace('/\s+/', '', $phone)))
        $errors[] = "Enter a valid Pakistani phone number (e.g. 03001234567).";
    if (empty($appt_date))
        $errors[] = "Please select a preferred date.";
    elseif (strtotime($appt_date) < strtotime('today'))
        $errors[] = "Appointment date cannot be in the past.";
    if (empty($appt_time))  $errors[] = "Please select a preferred time.";
    if (empty($service))    $errors[] = "Please select a service.";

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM patients WHERE phone = ?");
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();

        if ($existing) {
            $patient_id = $existing['id'];
        } else {
            $stmt2 = $conn->prepare("INSERT INTO patients (name, phone, registered_by) VALUES (?, ?, 1)");
            $stmt2->bind_param("ss", $full_name, $phone);
            $stmt2->execute();
            $patient_id = $conn->insert_id;
        }

        $status = 'pending';
        $stmt3  = $conn->prepare("INSERT INTO appointments (patient_id, appointment_date, appointment_time, service, notes, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt3->bind_param("isssss", $patient_id, $appt_date, $appt_time, $service, $notes, $status);
        if ($stmt3->execute()) {
            $appt_msg   = "Appointment request submitted! We will confirm shortly via phone.";
        } else {
            $appt_error = "Something went wrong. Please try again or call us directly.";
        }
    } else {
        $appt_error = implode(" | ", $errors);
    }
}

// ---- Handle contact message POST ----
$contact_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $c_name    = trim($_POST['c_name']    ?? '');
    $c_message = trim($_POST['c_message'] ?? '');
    if (mb_strlen($c_name) >= 2 && mb_strlen($c_message) >= 5) {
        $contact_msg = "Message received! We will contact you shortly.";
    } else {
        $contact_msg = "ERROR:Please fill all fields correctly.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Zeeshan Dental Clinic — Professional Dental Care, Timargara KPK</title>
  <link rel="icon" type="image/png" href="./frontend/img/denti.png"/>
  <!-- External Libraries -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <!-- Project CSS -->
  <link rel="stylesheet" href="./frontend/css/landing.css">
</head>
<body>

<!-- ============================================================ NAVBAR -->
<nav class="navbar" id="navbar">
  <a href="#home" class="nav-brand">
    <div class="nav-brand-icon"><i class="fas fa-tooth"></i></div>
    <div class="nav-brand-text"><h2>Zeeshan Dental</h2><p>Timargara, KPK</p></div>
  </a>
  <ul class="nav-links" id="navLinks">
    <li><a href="#home">Home</a></li>
    <li><a href="#services">Services</a></li>
    <li><a href="#about">About</a></li>
    <li><a href="#team">Our Team</a></li>
    <li><a href="#appointment">Appointment</a></li>
    <li><a href="#contact">Contact</a></li>
    <li><a href="#appointment" class="nav-appt-btn"><i class="fas fa-calendar-check"></i> Book Now</a></li>
  </ul>
  <button class="hamburger" onclick="toggleNav()" id="hamburger" aria-label="Menu">
    <span></span><span></span><span></span>
  </button>
</nav>

<!-- ============================================================ HERO -->
<section class="hero" id="home">
  <div class="hero-pattern"></div>
  <div class="hero-container">
    <div>
      <div class="hero-badge"><i class="fas fa-award"></i> Trusted Dental Care Since 2015</div>
      <h1>Your Perfect <em>Smile</em> Starts Here</h1>
      <p>Professional dental care with a gentle touch. Modern equipment, compassionate doctors — serving the Timargara community for over a decade.</p>
      <div class="hero-btns">
        <a href="#appointment" class="btn-hero-main"><i class="fas fa-calendar-check"></i> Book Appointment</a>
        <a href="#services" class="btn-hero-ghost"><i class="fas fa-th-large"></i> Our Services</a>
      </div>
      <div class="hero-stats">
        <div><div class="hero-stat-num">2500+</div><div class="hero-stat-label">Happy Patients</div></div>
        <div><div class="hero-stat-num">15+</div><div class="hero-stat-label">Expert Dentists</div></div>
        <div><div class="hero-stat-num">10+</div><div class="hero-stat-label">Years Experience</div></div>
      </div>
    </div>
    <div class="hero-visual">
      <div class="hero-img-frame">
        <img src="https://images.unsplash.com/photo-1606811841689-23dfddce3e95?w=800&q=80" alt="Dental Care">
      </div>
      <div class="hero-float">
        <div class="float-ico"><i class="fas fa-shield-alt"></i></div>
        <div><div class="float-num">100%</div><div class="float-lbl">Safe &amp; Sterilized</div></div>
      </div>
      <div class="hero-badge2"><div class="b2-num">4.9 &#11088;</div><div class="b2-lbl">Patient Rating</div></div>
    </div>
  </div>
</section>

<!-- ============================================================ SERVICES -->
<section class="services" id="services">
  <div class="container">
    <div class="sec-header fade-up">
      <div class="sec-tag">Our Services</div>
      <h2 class="sec-title">Comprehensive Dental Care</h2>
      <p class="sec-sub">We offer a wide range of dental services to keep your smile healthy and beautiful for a lifetime.</p>
    </div>
    <div class="services-grid">
      <div class="svc-card fade-up"><div class="svc-icon"><i class="fas fa-tooth"></i></div><h3>General Dentistry</h3><p>Regular checkups, cleanings and fillings to maintain optimal oral health.</p><ul class="svc-list"><li>Dental Exams &amp; X-Rays</li><li>Professional Cleaning</li><li>Composite Fillings</li><li>Preventive Care</li></ul></div>
      <div class="svc-card fade-up"><div class="svc-icon"><i class="fas fa-teeth"></i></div><h3>Cosmetic Dentistry</h3><p>Smile makeovers, whitening, and veneers to enhance your appearance.</p><ul class="svc-list"><li>Teeth Whitening</li><li>Porcelain Veneers</li><li>Dental Bonding</li><li>Smile Makeover</li></ul></div>
      <div class="svc-card fade-up"><div class="svc-icon"><i class="fas fa-teeth-open"></i></div><h3>Orthodontics</h3><p>Braces and aligners to straighten teeth and correct your bite.</p><ul class="svc-list"><li>Metal Braces</li><li>Clear Aligners</li><li>Retainers</li><li>Bite Correction</li></ul></div>
      <div class="svc-card fade-up"><div class="svc-icon"><i class="fas fa-procedures"></i></div><h3>Root Canal Treatment</h3><p>Save infected teeth and relieve pain with advanced endodontic treatment.</p><ul class="svc-list"><li>Single-Visit RCT</li><li>Re-Treatment</li><li>Post &amp; Crown</li></ul></div>
      <div class="svc-card fade-up"><div class="svc-icon"><i class="fas fa-child"></i></div><h3>Pediatric Dentistry</h3><p>Gentle, child-friendly dental care designed specifically for kids.</p><ul class="svc-list"><li>Child Checkups</li><li>Fluoride Treatment</li><li>Dental Sealants</li></ul></div>
      <div class="svc-card fade-up"><div class="svc-icon"><i class="fas fa-syringe"></i></div><h3>Oral Surgery</h3><p>Expert surgical procedures including wisdom teeth extractions.</p><ul class="svc-list"><li>Tooth Extractions</li><li>Dental Implants</li><li>Jaw Surgery</li></ul></div>
    </div>
  </div>
</section>

<!-- ============================================================ ABOUT -->
<section id="about">
  <div class="container">
    <div class="about-grid">
      <div class="about-img-wrap fade-up">
        <img src="https://images.unsplash.com/photo-1629909613654-28e377c37b09?w=800&q=80" alt="Zeeshan Dental Clinic">
        <div class="about-badge"><div class="num">10+</div><div class="lbl">Years of<br>Excellence</div></div>
      </div>
      <div class="fade-up">
        <div class="sec-tag">About Us</div>
        <h2 class="sec-title">About Zeeshan Dental Clinic</h2>
        <p class="sec-sub">Founded in 2015 in Timargara, we have been providing exceptional dental care to our community. Our mission is to deliver personalized, high-quality services in a welcoming environment.</p>
        <div class="about-feats">
          <div class="a-feat"><div class="a-feat-icon"><i class="fas fa-microscope"></i></div><div class="a-feat-text"><h4>Modern Equipment</h4><p>Latest dental technology for precise, comfortable, and efficient treatments.</p></div></div>
          <div class="a-feat"><div class="a-feat-icon"><i class="fas fa-heart"></i></div><div class="a-feat-text"><h4>Patient-Centered Care</h4><p>Your comfort and satisfaction are our absolute top priority every visit.</p></div></div>
          <div class="a-feat"><div class="a-feat-icon"><i class="fas fa-ambulance"></i></div><div class="a-feat-text"><h4>Emergency Services</h4><p>Available for urgent dental care when you need us the most.</p></div></div>
          <div class="a-feat"><div class="a-feat-icon"><i class="fas fa-shield-alt"></i></div><div class="a-feat-text"><h4>Fully Sterilized</h4><p>ISO-standard protocols ensuring 100% safe and hygienic treatment.</p></div></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================ TEAM -->
<section class="team" id="team">
  <div class="container">
    <div class="sec-header fade-up">
      <div class="sec-tag">Our Team</div>
      <h2 class="sec-title">Meet Our Expert Dentists</h2>
      <p class="sec-sub">Our experienced dental professionals are dedicated to giving you the best care possible.</p>
    </div>
    <div class="team-grid">
      <div class="team-card fade-up"><div class="team-photo"><img src="https://images.unsplash.com/photo-1612363584451-cd060fb62018?q=80&w=600" alt="Dr. Abdullah Khan"></div><div class="team-body"><h3>Dr. Abdullah Khan</h3><div class="role">General Dentist &amp; Director</div><p>10+ years experience in comprehensive dental care with specialization in cosmetic procedures.</p></div></div>
      <div class="team-card fade-up"><div class="team-photo"><img src="https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?w=600&q=80" alt="Dr. Misbah Ullah"></div><div class="team-body"><h3>Dr. Misbah Ullah</h3><div class="role">Orthodontist</div><p>Specialist in braces, aligners, and bite correction with over 8 years of expertise.</p></div></div>
      <div class="team-card fade-up"><div class="team-photo"><img src="https://images.unsplash.com/photo-1659353885824-1199aeeebfc6?q=80&w=600" alt="Dr. Talha Zubair"></div><div class="team-body"><h3>Dr. Talha Zubair</h3><div class="role">Pediatric Dentist</div><p>Gentle, compassionate care for children making every dental visit fun and stress-free.</p></div></div>
    </div>
  </div>
</section>

<!-- ============================================================ TESTIMONIALS -->
<section id="testimonials">
  <div class="container">
    <div class="sec-header fade-up">
      <div class="sec-tag">Testimonials</div>
      <h2 class="sec-title">What Our Patients Say</h2>
      <p class="sec-sub">Thousands of satisfied patients trust Zeeshan Dental for their oral health needs.</p>
    </div>
    <div class="test-grid">
      <div class="test-card fade-up"><div class="test-stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div><p class="test-text">"The staff at Zeeshan Dental is amazing! They made me feel comfortable during my root canal and the procedure was completely painless. Highly recommend!"</p><div class="test-author"><div class="test-av">MS</div><div><h4>Muhammad Salman</h4><p>Timargara, KPK</p></div></div></div>
      <div class="test-card fade-up"><div class="test-stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div><p class="test-text">"I've been coming here for years. The dentists are knowledgeable and take time to explain everything. My teeth have never been healthier!"</p><div class="test-author"><div class="test-av">AK</div><div><h4>Ahmad Khan</h4><p>Dir Lower</p></div></div></div>
      <div class="test-card fade-up"><div class="test-stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i></div><p class="test-text">"My kids actually look forward to dental visits! Dr. Talha is wonderful with children and makes every experience fun and stress-free."</p><div class="test-author"><div class="test-av">MY</div><div><h4>Malik Yaseen</h4><p>Timargara, KPK</p></div></div></div>
    </div>
  </div>
</section>

<!-- ============================================================ WHY US -->
<section class="why" id="why">
  <div class="container">
    <div class="sec-header fade-up">
      <div class="sec-tag">Why Us</div>
      <h2 class="sec-title">Why Choose Zeeshan Dental?</h2>
    </div>
    <div class="why-grid">
      <div class="why-card fade-up"><div class="why-icon"><i class="fas fa-user-md"></i></div><h3>Expert Dentists</h3><p>Certified professionals with years of experience delivering highest quality dental care.</p></div>
      <div class="why-card fade-up"><div class="why-icon"><i class="fas fa-clock"></i></div><h3>Flexible Hours</h3><p>Convenient appointment times including evenings to fit your busy schedule.</p></div>
      <div class="why-card fade-up"><div class="why-icon"><i class="fas fa-shield-alt"></i></div><h3>Modern Equipment</h3><p>State-of-the-art technology for precise diagnosis and comfortable treatment.</p></div>
      <div class="why-card fade-up"><div class="why-icon"><i class="fas fa-comments"></i></div><h3>Patient Education</h3><p>We take time to explain procedures and answer all your dental health questions.</p></div>
      <div class="why-card fade-up"><div class="why-icon"><i class="fas fa-hand-holding-heart"></i></div><h3>Comfortable Care</h3><p>Relaxing clinic environment designed to ease dental anxiety completely.</p></div>
      <div class="why-card fade-up"><div class="why-icon"><i class="fas fa-hand-holding-usd"></i></div><h3>Affordable Prices</h3><p>Quality care at fair prices with flexible payment options for all budgets.</p></div>
    </div>
  </div>
</section>

<!-- ============================================================ FAQ -->
<section id="faq">
  <div class="container">
    <div class="sec-header fade-up">
      <div class="sec-tag">FAQ</div>
      <h2 class="sec-title">Frequently Asked Questions</h2>
    </div>
    <div class="faq-list">
      <div class="faq-item"><div class="faq-q" onclick="toggleFaq(this)"><span>How often should I visit the dentist?</span><i class="fas fa-chevron-down"></i></div><div class="faq-a">We recommend visiting every six months for regular checkups and cleanings to maintain optimal oral health and catch any potential issues early.</div></div>
      <div class="faq-item"><div class="faq-q" onclick="toggleFaq(this)"><span>What should I do in a dental emergency?</span><i class="fas fa-chevron-down"></i></div><div class="faq-a">Contact our clinic immediately. We offer emergency dental services and will see you as soon as possible. For severe trauma, please visit the nearest emergency room first.</div></div>
      <div class="faq-item"><div class="faq-q" onclick="toggleFaq(this)"><span>How can I manage my fear of dentists?</span><i class="fas fa-chevron-down"></i></div><div class="faq-a">Dental anxiety is very common. Our team provides a welcoming environment. Please communicate your concerns and we will work together to make your visit as comfortable as possible.</div></div>
      <div class="faq-item"><div class="faq-q" onclick="toggleFaq(this)"><span>How long does teeth whitening take?</span><i class="fas fa-chevron-down"></i></div><div class="faq-a">In-office whitening takes about 60-90 minutes and provides immediate results. Take-home kits work over 1-2 weeks. We will recommend the best option during your consultation.</div></div>
      <div class="faq-item"><div class="faq-q" onclick="toggleFaq(this)"><span>Is root canal treatment painful?</span><i class="fas fa-chevron-down"></i></div><div class="faq-a">Modern root canal treatment with local anaesthesia is not painful. Most patients report feeling pressure but no pain. The procedure actually relieves the severe toothache caused by infection.</div></div>
    </div>
  </div>
</section>

<!-- ============================================================ APPOINTMENT BOOKING -->
<section class="appointment-section" id="appointment">
  <div class="container">
    <div class="appt-grid">
      <div class="appt-info fade-up">
        <div class="sec-tag">Book Online</div>
        <h2 class="sec-title">Request an Appointment</h2>
        <p class="sec-sub">Fill in the form and we will confirm your appointment via phone. No registration required.</p>
        <div class="appt-bullets">
          <div class="appt-bullet"><i class="fas fa-check-circle"></i> Same-day appointments available</div>
          <div class="appt-bullet"><i class="fas fa-check-circle"></i> All dental services under one roof</div>
          <div class="appt-bullet"><i class="fas fa-check-circle"></i> Friendly staff &amp; modern clinic</div>
          <div class="appt-bullet"><i class="fas fa-check-circle"></i> Affordable pricing &amp; payment plans</div>
          <div class="appt-bullet"><i class="fas fa-map-marker-alt"></i> Chain Market, Timargara, Dir Lower, KPK</div>
          <div class="appt-bullet"><i class="fas fa-phone"></i> +92 300 1234567</div>
        </div>
      </div>
      <div class="appt-form-card fade-up">
        <h3><i class="fas fa-calendar-check"></i> Book Your Visit</h3>
        <?php if ($appt_msg): ?>
          <div class="form-alert success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($appt_msg) ?></div>
        <?php elseif ($appt_error): ?>
          <div class="form-alert error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($appt_error) ?></div>
        <?php endif; ?>
        <form method="POST" id="apptForm" novalidate>
          <input type="hidden" name="book_appointment" value="1">
          <div class="form-row">
            <div class="form-group">
              <label>Full Name <span class="req">*</span></label>
              <input type="text" name="full_name" id="fn" placeholder="Your full name" maxlength="100" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
              <div class="field-error" id="fn-err">Name must be 3-100 characters.</div>
            </div>
            <div class="form-group">
              <label>Phone Number <span class="req">*</span></label>
              <input type="tel" name="phone" id="ap" placeholder="03001234567" maxlength="13" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
              <div class="field-error" id="ap-err">Enter valid Pakistani number (e.g. 03001234567).</div>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Preferred Date <span class="req">*</span></label>
              <input type="date" name="appt_date" id="ad" value="<?= htmlspecialchars($_POST['appt_date'] ?? '') ?>">
              <div class="field-error" id="ad-err">Please choose a valid future date.</div>
            </div>
            <div class="form-group">
              <label>Preferred Time <span class="req">*</span></label>
              <select name="appt_time" id="at">
                <option value="">Select time</option>
                <option value="09:00:00">9:00 AM</option>
                <option value="10:00:00">10:00 AM</option>
                <option value="11:00:00">11:00 AM</option>
                <option value="12:00:00">12:00 PM</option>
                <option value="14:00:00">2:00 PM</option>
                <option value="15:00:00">3:00 PM</option>
                <option value="16:00:00">4:00 PM</option>
                <option value="17:00:00">5:00 PM</option>
              </select>
              <div class="field-error" id="at-err">Please select a time slot.</div>
            </div>
          </div>
          <div class="form-group">
            <label>Service Needed <span class="req">*</span></label>
            <select name="service" id="sv">
              <option value="">Select service</option>
              <option>General Dentistry</option>
              <option>Cosmetic Dentistry</option>
              <option>Orthodontics</option>
              <option>Root Canal Treatment</option>
              <option>Pediatric Dentistry</option>
              <option>Oral Surgery</option>
              <option>Teeth Whitening</option>
              <option>Dental Cleaning</option>
              <option>Other</option>
            </select>
            <div class="field-error" id="sv-err">Please select a service.</div>
          </div>
          <div class="form-group">
            <label>Additional Notes <span style="color:var(--muted);font-weight:400">(optional, max 500 chars)</span></label>
            <textarea name="notes" placeholder="Any specific concerns..." maxlength="500"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
          </div>
          <button type="submit" class="submit-btn"><i class="fas fa-calendar-check"></i> Request Appointment</button>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================ CONTACT -->
<section class="contact" id="contact">
  <div class="container">
    <div class="sec-header fade-up">
      <div class="sec-tag">Contact</div>
      <h2 class="sec-title">Get In Touch</h2>
      <p class="sec-sub">Visit us or send a message. We would love to hear from you.</p>
    </div>
    <div class="contact-grid">
      <div class="contact-info fade-up">
        <h3>Visit Our Clinic</h3>
        <div class="c-item"><div class="c-item-icon"><i class="fas fa-map-marker-alt"></i></div><div class="c-item-text"><strong>Address</strong><span>Chain Market, Timargara, Dir Lower, KPK, Pakistan</span></div></div>
        <div class="c-item"><div class="c-item-icon"><i class="fas fa-phone"></i></div><div class="c-item-text"><strong>Phone</strong><span>+92 300 1234567</span></div></div>
        <div class="c-item"><div class="c-item-icon"><i class="fab fa-whatsapp"></i></div><div class="c-item-text"><strong>WhatsApp</strong><a href="https://wa.me/923001234567" target="_blank">+92 300 1234567</a></div></div>
        <div class="c-item"><div class="c-item-icon"><i class="fas fa-envelope"></i></div><div class="c-item-text"><strong>Email</strong><span>info@zeeshandental.com</span></div></div>
        <div class="c-item"><div class="c-item-icon"><i class="fas fa-clock"></i></div><div class="c-item-text"><strong>Hours</strong><span>Mon-Fri: 8am-7pm | Sat: 9am-3pm</span></div></div>
        <div class="map-wrap">
          <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d323364.54040906056!2d71.66114266017133!3d34.827769004870014!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x38dbf39a7ebe6a15%3A0x5a497aa51018b11c!2sTimergara%2C%20Pakistan!5e0!3m2!1sen!2s!4v1700000000000" width="100%" height="200" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
      </div>
      <div class="contact-form fade-up">
        <h3>Send Us a Message</h3>
        <?php if ($contact_msg): ?>
          <?php if (str_starts_with($contact_msg, 'ERROR:')): ?>
            <div class="form-alert error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars(substr($contact_msg, 6)) ?></div>
          <?php else: ?>
            <div class="form-alert success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($contact_msg) ?></div>
          <?php endif; ?>
        <?php endif; ?>
        <form method="POST" id="contactForm" novalidate>
          <input type="hidden" name="send_message" value="1">
          <div class="form-row">
            <div class="form-group">
              <label>Full Name <span class="req">*</span></label>
              <input type="text" name="c_name" id="cn" placeholder="Your name" maxlength="100">
              <div class="field-error" id="cn-err">Please enter your name (min 2 chars).</div>
            </div>
            <div class="form-group">
              <label>Phone Number <span class="req">*</span></label>
              <input type="tel" name="c_phone" id="cp" placeholder="03001234567" maxlength="13">
              <div class="field-error" id="cp-err">Enter a valid Pakistani phone number.</div>
            </div>
          </div>
          <div class="form-group">
            <label>Email <span style="color:var(--muted);font-weight:400">(optional)</span></label>
            <input type="email" name="c_email" id="ce" placeholder="you@email.com" maxlength="150">
            <div class="field-error" id="ce-err">Enter a valid email address.</div>
          </div>
          <div class="form-group">
            <label>Message <span class="req">*</span></label>
            <textarea name="c_message" id="cm" placeholder="How can we help you?" maxlength="1000"></textarea>
            <div class="field-error" id="cm-err">Please enter your message (min 5 chars).</div>
          </div>
          <button type="submit" class="submit-btn"><i class="fas fa-paper-plane"></i> Send Message</button>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================ FOOTER -->
<footer>
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-brand-row"><div class="footer-logo"><i class="fas fa-tooth"></i></div><span class="footer-brand-name">Zeeshan Dental</span></div>
        <p class="footer-desc">Quality dental care for your whole family. Committed to exceptional service since 2015 in Timargara, KPK.</p>
      </div>
      <div class="footer-col"><h4>Quick Links</h4><ul>
        <li><a href="#home"><i class="fas fa-chevron-right"></i> Home</a></li>
        <li><a href="#services"><i class="fas fa-chevron-right"></i> Services</a></li>
        <li><a href="#about"><i class="fas fa-chevron-right"></i> About Us</a></li>
        <li><a href="#team"><i class="fas fa-chevron-right"></i> Our Team</a></li>
        <li><a href="#appointment"><i class="fas fa-chevron-right"></i> Appointment</a></li>
        <li><a href="#contact"><i class="fas fa-chevron-right"></i> Contact</a></li>
      </ul></div>
      <div class="footer-col"><h4>Services</h4><ul>
        <li><a href="#services"><i class="fas fa-tooth"></i> General Dentistry</a></li>
        <li><a href="#services"><i class="fas fa-teeth"></i> Cosmetic Dentistry</a></li>
        <li><a href="#services"><i class="fas fa-teeth-open"></i> Orthodontics</a></li>
        <li><a href="#services"><i class="fas fa-procedures"></i> Root Canal</a></li>
        <li><a href="#services"><i class="fas fa-child"></i> Pediatric Care</a></li>
        <li><a href="#services"><i class="fas fa-syringe"></i> Oral Surgery</a></li>
      </ul></div>
      <div class="footer-col"><h4>Contact Info</h4><ul>
        <li><span><i class="fas fa-map-marker-alt"></i> Chain Market, Timargara, Dir Lower, KPK</span></li>
        <li><span><i class="fas fa-phone"></i> +92 300 1234567</span></li>
        <li><span><i class="fas fa-envelope"></i> info@zeeshandental.com</span></li>
        <li><span><i class="fas fa-clock"></i> Mon-Sat: 8am-7pm</span></li>
      </ul></div>
    </div>
    <div class="footer-bottom">
      <p>&copy; 2026 Zeeshan Dental Clinic. All rights reserved.</p>
      <div class="social-links">
        <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
        <a href="https://wa.me/923001234567" class="social-link"><i class="fab fa-whatsapp"></i></a>
      </div>
    </div>
  </div>
</footer>

<!-- Floating Action Buttons -->
<button class="fab-appt" onclick="document.getElementById('appointment').scrollIntoView({behavior:'smooth'})" title="Book Appointment"><i class="fas fa-calendar-check"></i></button>
<a href="https://wa.me/923001234567" class="fab-wa" target="_blank" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>

<!-- Project JS -->
<script src="./frontend/js/landing.js"></script>
</body>
</html>
