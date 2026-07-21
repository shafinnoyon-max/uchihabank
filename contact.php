<?php
session_start();
include "connection.php";

$statusMessage = "";
$statusType = "";

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['send_message'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $messageText = trim($_POST['message'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $messageText === '') {
        $statusMessage = "Please fill in all fields with a valid email address.";
        $statusType = "error";
    } else {
        // Secure prepared statement using your exact database columns
        $stmt = $conn->prepare("INSERT INTO contact (name, email, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $subject, $messageText);
        
        if ($stmt->execute()) {
            $statusMessage = "Thank you! Your message has been sent successfully.";
            $statusType = "success";
        } else {
            $statusMessage = "Something went wrong. Please try again later.";
            $statusType = "error";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Contact Us | UCHIHA BANK</title>
  <style>
    :root {
      --primary-blue: #3b82f6;
      --dark-blue: #1e3a8a;
      --light-blue: #dbeafe;
      --text-white: #ffffff;
      --text-dark: #1f2937;
      --muted: #64748b;
      --success: #10b981;
      --danger: #ef4444;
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
      max-width: 950px;
      background-color: #ffffff;
      border-radius: 24px;
      box-shadow: 0 20px 50px rgba(30, 58, 138, 0.15);
      overflow: hidden;
      display: grid;
      grid-template-columns: 1fr 1.2fr;
    }
    .info-side {
      background-color: var(--dark-blue);
      color: var(--text-white);
      padding: 40px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }
    .info-side h2 { font-size: 2rem; margin-bottom: 20px; }
    .info-side p { margin-bottom: 30px; opacity: 0.8; font-size: 0.95rem; line-height: 1.6; }
    .detail-item { display: flex; align-items: center; gap: 15px; margin-bottom: 25px; }
    .icon { background: rgba(255,255,255,0.1); width: 40px; height: 40px; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 1.2rem; }
    
    .form-side { padding: 40px; position: relative; }
    .form-side h3 { color: var(--dark-blue); margin-bottom: 20px; font-size: 1.5rem; }
    
    .alert { padding: 12px; border-radius: 8px; margin-bottom: 15px; font-size: 0.95rem; font-weight: 500; }
    .alert-success { background-color: #ecfdf5; color: var(--success); border: 1px solid #a7f3d0; }
    .alert-error { background-color: #fef2f2; color: var(--danger); border: 1px solid #fca5a5; }

    .field { margin-bottom: 15px; }
    input, textarea { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; font-family: inherit; }
    textarea { height: 110px; resize: none; }
    .btn-send { width: 100%; padding: 12px; border: none; background: var(--primary-blue); color: #fff; font-size: 1rem; font-weight: 600; border-radius: 8px; cursor: pointer; }
    .btn-send:hover { background: #2563eb; }
    .back-link { text-align: center; margin-top: 20px; }
    .back-link a { color: var(--muted); text-decoration: none; font-size: 0.9rem; }
    @media (max-width: 768px) { .container { grid-template-columns: 1fr; } }
  </style>
  <link rel="icon" type="image/png" href="logo.png">
</head>
<body>

  <div class="container">
    <!-- Left Side: Bank Contact Details (Static HTML Information) -->
    <div class="info-side">
      <h2>Contact Us</h2>
      <p>Have system queries, bug reports, or customer support questions? Drop us a message and our team will review it under 3 days.</p>
      
      <div class="detail-item">
        <div class="icon">💬</div>
        <div>
          <small style="opacity: 0.6; display:block;">Whatsapp Support 💬</small>
          <strong>+880 1960-133979</strong>
        </div>
      </div>

      <div class="detail-item">
        <div class="icon">✉️</div>
        <div>
          <small style="opacity: 0.6; display:block;">Email Address 📧</small>
          <strong>shafinuchiha0100@gmail.com</strong>
        </div>
      </div>
    </div>

    <!-- Right Side: Form Saving Into Database -->
    <div class="form-side">
      <h3>Send a Message</h3>

      <?php if ($statusMessage !== ''): ?>
        <div class="alert alert-<?php echo $statusType; ?>">
          <?php echo htmlspecialchars($statusMessage); ?>
        </div>
      <?php endif; ?>

      <form action="" method="POST">
        <div class="field">
          <input type="text" name="name" placeholder="Your Full Name" required />
        </div>
        <div class="field">
          <input type="email" name="email" placeholder="Your Email Address" required />
        </div>
        <div class="field">
          <input type="text" name="subject" placeholder="Subject Topic" required />
        </div>
        <div class="field">
          <textarea name="message" placeholder="Type your message details here..." required></textarea>
        </div>
        <button type="submit" name="send_message" class="btn-send">Send Message</button>
      </form>
      
      <div class="back-link">
        <a href="index.php">← Return to Main Page</a>
      </div>
    </div>
  </div>

</body>
</html>