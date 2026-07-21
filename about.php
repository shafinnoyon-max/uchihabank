<?php
session_start();
include "connection.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>About Us | UCHIHA BANK</title>
  <style>
    :root {
      --primary-blue: #3b82f6;
      --dark-blue: #1e3a8a;
      --light-blue: #dbeafe;
      --text-white: #ffffff;
      --text-dark: #1f2937;
      --muted: #64748b;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: var(--light-blue);
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 20px;
    }
    .container {
      width: 100%;
      max-width: 900px;
      background-color: #ffffff;
      border-radius: 24px;
      box-shadow: 0 20px 50px rgba(30, 58, 138, 0.15);
      overflow: hidden;
    }
    .header {
      background-color: var(--primary-blue);
      color: var(--text-white);
      padding: 40px;
      text-align: center;
    }
    .header h1 { font-size: 2.5rem; margin-bottom: 10px; }
    .content { padding: 40px; color: var(--text-dark); line-height: 1.8; }
    .content h2 { color: var(--dark-blue); margin-bottom: 15px; font-size: 1.5rem; }
    .content p { margin-bottom: 25px; color: var(--muted); }
    .features { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-top: 30px; }
    .feature-box { background: #f8fafc; padding: 20px; border-radius: 12px; border-left: 4px solid var(--primary-blue); }
    .feature-box h3 { color: var(--dark-blue); margin-bottom: 8px; font-size: 1.1rem; }
    .footer-links { text-align: center; margin-top: 20px; padding-bottom: 30px; }
    .footer-links a { color: var(--primary-blue); text-decoration: none; font-weight: 600; margin: 0 15px; }
    @media (max-width: 600px) { .features { grid-template-columns: 1fr; } }
  </style>
  <link rel="icon" type="image/png" href="logo.png">
</head>
<body>

  <div class="container">
    <div class="header">
      <h1>About Uchiha Bank</h1>
      <p>Where Money Meets Trust.</p>
    </div>
    
    <div class="content">
      <h2>Our Mission</h2>
      <p>Founded with the core vision of merging rock-solid modern financial tech infrastructure with ultimate transparent security principles, Uchiha Bank stands to protect, empower, and simplify your individual economic lifecycle seamlessly daily.</p>
      
      <h2>Why Choose Us?</h2>
      <div class="features">
        <div class="feature-box">
          <h3>Trusted Owner</h3>
          <p>Our bank is owned by a company named Uchiha Mart Owned by Shafin<sup>Uchiha</sup></p>
        </div>
        <div class="feature-box">
          <h3>Streamlined Execution</h3>
          <p>We skip massive layout complexities to focus heavily on fast dashboards, explicit ledgers, and functional swift execution speeds.</p>
        </div>
      </div>
    </div>

    <div class="footer-links">
      <a href="index.php">Back to Home</a>
      <a href="contact.php">Contact Us</a>
    </div>
  </div>
</body>
</html>