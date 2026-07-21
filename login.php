<?php
session_start();
include "connection.php";

$message = "";

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (filter_var($email, FILTER_VALIDATE_EMAIL) && $pass !== '') {
        $stmt = $conn->prepare("SELECT id, username, email, password FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $storedPassword = $row['password'];
            $valid = password_verify($pass, $storedPassword) || $storedPassword === $pass;

            if ($valid) {
                $_SESSION['id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['role'] = 'user';
                header("Location: account.php");
                exit;
            }

            $message = "Wrong password. Please try again.";
        } else {
            $message = "No account found for that email address.";
        }
    } else {
        $message = "Please enter a valid email address and password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" type="image/png" href="logo.png">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>UCHIHA BANK</title>
  <style>
    :root{ --primary:#007bff; --primary-dark:#0056b3; --danger:#dc3545; --bg:#f5f9ff; --card:#ffffff; --muted:#6b7280; --shadow:0 10px 28px rgba(0,0,0,.12); }
    *{box-sizing:border-box} body{margin:0;font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;background:linear-gradient(135deg,#f5f9ff,#e8f0ff);color:#333;} 
    .page{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;} .hero{width:100%;max-width:960px;display:grid;grid-template-columns:1.1fr .9fr;gap:24px;align-items:center;} .panel{background:var(--card);padding:30px;border-radius:18px;box-shadow:var(--shadow);} .brand{font-size:2rem;font-weight:800;color:var(--primary);margin-bottom:6px;} .lead{color:var(--muted);font-size:1rem;margin-bottom:18px;} .feature-list{padding:0;margin:0 0 16px 18px;color:#4b5563;} .feature-list li{margin-bottom:8px;} .field{margin-bottom:12px;} input{width:100%;padding:12px 14px;border:1px solid #d0d7de;border-radius:10px;font-size:1rem;} .btn{width:100%;padding:12px;border:none;border-radius:10px;background:var(--primary);color:#fff;font-size:1rem;cursor:pointer;} .btn:hover{background:var(--primary-dark);} .helper{margin-top:12px;text-align:center;font-size:.95rem;} .helper a{color:var(--primary);text-decoration:none;} .alert{background:#fff3f3;border:1px solid #ffc9c9;color:#b42318;padding:10px;border-radius:8px;margin-bottom:14px;font-size:.95rem;} .note{font-size:.9rem;color:var(--muted);margin-top:10px;text-align:center;} .accent{color:var(--primary);font-weight:700;} @media (max-width: 780px){.hero{grid-template-columns:1fr;}}
  </style>
</head>
<body>
  <div class="page">
    <div class="hero">
      <div class="panel">
        <div class="brand">UCHIHA BANK</div>
        <p class="lead">Welcome to your secure digital banking experience. Sign in with your email to open your account dashboard.</p>
        <ul class="feature-list">
          <li>Secure and end-to-end encryption</li>
          <li>Personal info safe here</li>
          <li>24/7 support</li>
        </ul>
      </div>
      <div class="panel">
        <h2 style="margin-top:0;color:var(--primary);">User Login</h2>
        <?php if ($message !== ''): ?>
          <div class="alert"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <form method="POST">
          <div class="field">
            <input type="email" name="email" placeholder="Email Address" required />
          </div>
          <div class="field">
            <input type="password" name="password" placeholder="Password" required />
          </div>
          <button type="submit" name="login" class="btn">Login</button>
        </form>
        <div class="helper">No account yet? <a href="signup.php">Create one</a></div>
      </div>
    </div>
  </div>
</body>
</html>