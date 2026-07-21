<?php
session_start();
include "connection.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION['id'];
$message = '';

$stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

if (isset($_POST['update'])) {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $message = 'Complete all fields with a valid email and password.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $updateStmt = $conn->prepare("UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?");
        $updateStmt->bind_param("sssi", $username, $email, $hash, $userId);
        if ($updateStmt->execute()) {
            $message = 'Profile updated successfully.';
            $_SESSION['username'] = $username;
            $_SESSION['email'] = $email;
            $user['username'] = $username;
            $user['email'] = $email;
        } else {
            $message = 'Unable to update profile. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>UCHIHA BANK | Edit Profile</title>
  <link rel="icon" type="image/png" href="logo.png">
  <style>
    :root{ --primary:#007bff; --primary-dark:#0056b3; --bg:#f5f9ff; --card:#fff; --muted:#6b7280; --shadow:0 10px 28px rgba(0,0,0,.12); }
    *{box-sizing:border-box} body{margin:0;font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;background:linear-gradient(135deg,#f5f9ff,#e8f0ff);color:#333;} .page{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;} .panel{background:var(--card);width:100%;max-width:500px;padding:32px;border-radius:18px;box-shadow:var(--shadow);} h1{margin-top:0;color:var(--primary);text-align:center;} .field{margin-bottom:14px;} input{width:100%;padding:12px 14px;border:1px solid #d0d7de;border-radius:10px;font-size:1rem;} .btn{width:100%;padding:12px;border:none;border-radius:10px;background:var(--primary);color:#fff;font-size:1rem;cursor:pointer;} .btn:hover{background:var(--primary-dark);} .alert{background:#fff3f3;border:1px solid #ffc9c9;color:#b42318;padding:12px;border-radius:10px;margin-bottom:18px;} .links{text-align:center;margin-top:16px;font-size:.95rem;} .links a{color:var(--primary);text-decoration:none;}
  </style>
</head>
<body>
  <div class="page">
    <div class="panel">
      <h1>Edit Profile</h1>
      <?php if ($message !== ''): ?>
        <div class="alert"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>
      <form method="POST">
        <div class="field"><input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" placeholder="Username" required></div>
        <div class="field"><input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" placeholder="Email" required></div>
        <div class="field"><input type="password" name="password" placeholder="New Password" required></div>
        <button type="submit" name="update" class="btn">Update Profile</button>
      </form>
      <div class="links"><a href="account.php">Back to Account</a></div>
    </div>
  </div>
</body>
</html>