<?php
session_start();
include "connection.php";

$message = '';

if (isset($_POST['register'])) {
    $name = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $cpass = $_POST['cpass'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '' || $cpass === '') {
        $message = 'Please complete all fields and use a valid email address.';
    } elseif ($pass !== $cpass) {
        $message = 'Password and confirm password do not match.';
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $res = $check->get_result();

        if ($res->num_rows > 0) {
            $message = 'This email is already registered. Please use another email or login.';
        } else {
            $passwd = password_hash($pass, PASSWORD_DEFAULT);
            $accountNumber = generateNextAccountNumber($conn);
            $sql = $conn->prepare("INSERT INTO users(username,email,password,account_number) VALUES(?,?,?,?)");
            $sql->bind_param("ssss", $name, $email, $passwd, $accountNumber);
            if ($sql->execute()) {
                $message = 'Account created successfully. You may now login.';
            } else {
                $message = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>UCHIHA BANK | Sign Up</title>
  <link rel="icon" type="image/png" href="logo.png">
  <style>
    :root{ --primary:#007bff; --primary-dark:#0056b3; --danger:#dc3545; --bg:#f5f9ff; --card:#ffffff; --muted:#6b7280; --shadow:0 10px 28px rgba(0,0,0,.12); }
    *{box-sizing:border-box} body{margin:0;font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;background:linear-gradient(135deg,#f5f9ff,#e8f0ff);color:#333;} .page{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;} .hero{width:100%;max-width:960px;display:grid;grid-template-columns:1.1fr .9fr;gap:24px;align-items:center;} .panel{background:var(--card);padding:30px;border-radius:18px;box-shadow:var(--shadow);} .brand{font-size:2rem;font-weight:800;color:var(--primary);margin-bottom:6px;} .lead{color:var(--muted);font-size:1rem;margin-bottom:18px;} .feature-list{padding:0;margin:0 0 16px 18px;color:#4b5563;} .feature-list li{margin-bottom:8px;} .field{margin-bottom:12px;} input{width:100%;padding:12px 14px;border:1px solid #d0d7de;border-radius:10px;font-size:1rem;} .btn{width:100%;padding:12px;border:none;border-radius:10px;background:var(--primary);color:#fff;font-size:1rem;cursor:pointer;} .btn:hover{background:var(--primary-dark);} .helper{margin-top:12px;text-align:center;font-size:.95rem;} .helper a{color:var(--primary);text-decoration:none;} .alert{background:#fff3f3;border:1px solid #ffc9c9;color:#b42318;padding:10px;border-radius:8px;margin-bottom:14px;font-size:.95rem;} .note{font-size:.9rem;color:var(--muted);margin-top:10px;text-align:center;} .accent{color:var(--primary);font-weight:700;} @media (max-width: 780px){.hero{grid-template-columns:1fr;}}
  </style>
</head>
<body>
  <div class="page">
    <div class="hero">
      <div class="panel">
        <div class="brand">UCHIHA BANK</div>
        <p class="lead">Create a secure account and join the bank portal. Your email login gives you a private banking dashboard.</p>
        <ul class="feature-list">
          <li>Secure and end-to-end encryptio</li>
          <li>Personal info safe here</li>
          <li>24/7 support</li>
        </ul>
      </div>
      <div class="panel">
        <h2 style="margin-top:0;color:var(--primary);">Create Account</h2>
        <?php if ($message !== ''): ?>
          <div class="alert"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <form method="POST">
          <div class="field">
            <input type="text" name="username" placeholder="Full Name" required />
          </div>
          <div class="field">
            <input type="email" name="email" placeholder="Email Address" required />
          </div>
          <div class="field">
            <input type="password" name="password" placeholder="Password" required />
          </div>
          <div class="field">
            <input type="password" name="cpass" placeholder="Confirm Password" required />
          </div>
          <button type="submit" name="register" class="btn">Signup</button>
        </form>
        <div class="helper">Already have an account? <a href="login.php">Login here</a></div>
      </div>
    </div>
  </div>
</body>
</html>