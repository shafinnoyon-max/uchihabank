<?php
session_start();
include "connection.php";
$siteSettings = getSiteSettings($conn);
if (isset($_SESSION['role']) && $_SESSION['role'] === 'user') {
    header("Location: account.php");
    exit;
}

if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: home.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Welcome to Uchiha Bank</title>
  <style>
    :root {
      --primary-blue: #3b82f6;
      --dark-blue: #1e3a8a;
      --light-blue: #dbeafe;
      --text-white: #ffffff;
      --text-muted: #93c5fd;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: var(--light-blue);
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 20px;
      overflow: hidden; /* Prevents scrolling while the intro screen is active */
    }

    /* ==========================================================================
       INTRO SPLASH SCREEN STYLES
       ========================================================================== */
    #intro-screen {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100vh;
      background-color: #ffffff;
      display: flex;
      justify-content: center;
      align-items: center;
      z-index: 9999;
      opacity: 1;
      transition: opacity 0.5s ease-in-out;
    }

    .intro-logo {
      max-width: 320px;
      width: 80%;
      height: auto;
      animation: introPulse 1.2s ease-in-out infinite alternate;
    }

    @keyframes introPulse {
      from { transform: scale(0.96); opacity: 0.8; }
      to { transform: scale(1.02); opacity: 1; }
    }

    /* ==========================================================================
       MAIN CONTENT CONTAINER
       ========================================================================== */
    .container {
      width: 100%;
      max-width: 1000px;
      background-color: var(--primary-blue);
      border-radius: 24px;
      box-shadow: 0 20px 50px rgba(30, 58, 138, 0.2);
      overflow: hidden;
      display: none; /* Starts hidden until intro fades out */
      flex-direction: column;
      position: relative;
      animation: fadeInMain 0.6s ease-out forwards;
    }

    @keyframes fadeInMain {
      from { opacity: 0; transform: translateY(15px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Top Navigation Bar */
    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0 40px;
      height: 80px;
    }

    .nav-links {
      display: flex;
      background-color: var(--dark-blue);
      padding: 15px 30px;
      border-bottom-left-radius: 20px;
      border-bottom-right-radius: 20px;
      list-style: none;
      gap: 25px;
    }

    .nav-links a {
      color: var(--text-white);
      text-decoration: none;
      font-size: 0.95rem;
      font-weight: 500;
      opacity: 0.9;
    }

    .nav-links a:hover {
      opacity: 1;
    }

    .auth-btn {
      background-color: var(--dark-blue);
      color: var(--text-white);
      padding: 10px 24px;
      border-radius: 30px;
      text-decoration: none;
      font-weight: 600;
      font-size: 0.9rem;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .auth-btn:hover {
      background-color: #172554;
    }

    /* Hero Main Section */
    .hero-section {
      display: grid;
      grid-template-columns: 1.1fr 0.9fr;
      padding: 40px;
      align-items: center;
      gap: 30px;
    }

    .hero-content {
      color: var(--text-white);
      padding-right: 20px;
    }

    .decoration-dots {
      color: var(--text-muted);
      font-size: 1.5rem;
      letter-spacing: 4px;
      margin-bottom: 15px;
    }

    .hero-content h1 {
      font-size: 3rem;
      font-weight: 700;
      line-height: 1.2;
      margin-bottom: 20px;
    }

    .hero-content p {
      color: var(--light-blue);
      font-size: 1rem;
      line-height: 1.6;
      margin-bottom: 30px;
      opacity: 0.9;
    }

    .btn-know-more {
      display: inline-block;
      background-color: var(--dark-blue);
      color: var(--text-white);
      padding: 12px 32px;
      border-radius: 8px;
      text-decoration: none;
      font-weight: 600;
      font-size: 1rem;
    }

    .btn-know-more:hover {
      background-color: #172554;
    }

    /* Right Side Image Showcase Area */
    .image-container {
      position: relative;
      width: 100%;
      height: 320px;
      background-color: #e2e8f0;
      border-radius: 16px;
      background-image: url('bankphoto.jpg');
      background-size: cover;
      background-position: center;
    }

    /* Floating Circle Badge Graphics */
    .floating-badge {
      position: absolute;
      width: 50px;
      height: 50px;
      background-color: var(--light-blue);
      border-radius: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
      font-weight: bold;
      color: var(--primary-blue);
      box-shadow: 0 4px 10px rgba(0,0,0,0.15);
      font-size: 1.5rem;
    }

    .badge-top {
      top: -20px;
      left: -20px;
    }

    .badge-bottom {
      bottom: -20px;
      right: -20px;
    }

    /* Bottom Features Ribbon Bar */
    .features-ribbon {
      background-color: var(--dark-blue);
      border-top-left-radius: 40px;
      padding: 30px 40px;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 30px;
      margin-top: 20px;
    }

    .feature-item {
      display: flex;
      align-items: flex-start;
      gap: 15px;
      color: var(--text-white);
    }

    .feature-icon {
      background-color: rgba(255, 255, 255, 0.1);
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .feature-text h3 {
      font-size: 1rem;
      margin-bottom: 5px;
      font-weight: 600;
    }

    .feature-text p {
      color: var(--text-muted);
      font-size: 0.8rem;
      line-height: 1.4;
    }

    /* Responsiveness Rules */
    @media (max-width: 850px) {
      .navbar { padding: 0 20px; }
      .hero-section { grid-template-columns: 1fr; padding: 30px 20px; }
      .features-ribbon { grid-template-columns: 1fr; border-top-left-radius: 0; padding: 30px 20px; }
      .nav-links { display: none; }
    }
  </style>
  <link rel="icon" type="image/png" href="logo.png">
</head>
<body>

  <!-- Clean Animated Logo Intro Overlay Screen -->
  <div id="intro-screen">
    <img src="logo.png" alt="Uchiha Bank Logo" class="intro-logo">
  </div>

  <!-- Main Website Interface -->
  <div class="container" id="main-content">
    <!-- Header Top Navigation -->
    <header class="navbar">
      <ul class="nav-links">
        <li><a href="about.php">About us</a></li>
        <li><a href="contact.php">Contact</a></li>
      </ul>
      
      <a class="auth-btn" href="<?php echo htmlspecialchars($siteSettings['link_url'] ?? 'login.php'); ?>">
        <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16" style="vertical-align: middle;">
          <path d="M11 6a3 3 0 1 1-6 0 3 3 0 0 1 6 0zM14 14s-1 0-1-1-4-6-5-6-5 5-5 6-1 1-1 1h12z"/>
        </svg>
        <?php echo htmlspecialchars($siteSettings['link_text'] ?? 'Sign Up | Log In'); ?>
      </a>
    </header>

    <!-- Main Content Presentation Layout Area -->
    <main class="hero-section">
      <div class="hero-content">
        <div class="decoration-dots">•••••</div>
        <h1>Where Money<br>Meet Trust.</h1>
        <p>
          <?php echo htmlspecialchars($siteSettings['notice_text'] ?? 'Access your secure banking account with a simple email login. Manage your balance, send transfers, and request deposits from a user-friendly banking portal.'); ?>
        </p>
        <a href="<?php echo htmlspecialchars($siteSettings['link_url'] ?? 'login.php'); ?>" class="btn-know-more">Get started</a>
      </div>

      <div class="image-container">
        <!-- Circular Icon Accents matching visual theme design layout styles -->
        <div class="floating-badge badge-top">$</div>
        <div class="floating-badge badge-bottom">$</div>
      </div>
    </main>

    <!-- Bottom Features Panel Footer Showcase Box Layout styling strip metrics -->
    <footer class="features-ribbon">
      <div class="feature-item">
        <div class="feature-icon">🏦</div>
        <div class="feature-text">
          <h3>Safe Account</h3>
          <p>Secure personal database portal accounts with custom metrics variables tracking details dynamically.</p>
        </div>
      </div>
      <div class="feature-item">
        <div class="feature-icon">💼</div>
        <div class="feature-text">
          <h3>Full support</h3>
          <p>24/7 customer support for all your business financing needs.</p>
        </div>
      </div>
      <div class="feature-item">
        <div class="feature-icon">💳</div>
        <div class="feature-text">
          <h3>Digital Debit & Credit Card</h3>
          <p>Instantly perform direct ledger wire transfers between domestic account routing networks.</p>
        </div>
      </div>
    </footer>
  </div>

  <!-- JavaScript to trigger smooth transition out -->
  <script>
    window.addEventListener('DOMContentLoaded', () => {
      setTimeout(() => {
        const intro = document.getElementById('intro-screen');
        const mainContent = document.getElementById('main-content');
        
        // Begin fading the intro screen out
        intro.style.opacity = '0';
        
        // Simultaneously ready the layout dimensions of the main frame
        mainContent.style.display = 'flex';
        document.body.style.overflow = 'auto';
        
        // Remove the overlay node entirely after transition completes
        setTimeout(() => {
          intro.remove();
        }, 500);
        
      }, 1300); // Intro plays for 1.3 seconds
    });
  </script>
</body>
</html>