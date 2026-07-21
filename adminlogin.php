<?php
session_start();
include "connection.php";

$message = "";

if (isset($_POST['admin_login'])) {
    $username = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';

    if ($username !== '' && $pass !== '') {
        $stmt = $conn->prepare("SELECT id, username, password, full_name FROM admins WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if (password_verify($pass, $row['password'])) {
                $_SESSION['id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['full_name'] = $row['full_name'];
                $_SESSION['role'] = 'admin';
                header("Location: idk.php");
                exit;
            }
            $message = "Incorrect password.";
        } else {
            $message = "Admin account not found.";
        }
    } else {
        $message = "Please enter admin username and password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>UCHIHA BANK | Admin Login</title>
  <style>
    :root{ --primary:#007bff; --primary-dark:#0056b3; }
    *{box-sizing:border-box} body{margin:0;font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;background:#f3f7ff;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;} .card{background:#fff;width:100%;max-width:420px;padding:32px;border-radius:16px;box-shadow:0 10px 28px rgba(0,0,0,.12);} h1{margin:0 0 8px;color:var(--primary);text-align:center;} p{color:#6b7280;text-align:center;margin-bottom:18px;} .field{margin-bottom:14px;} input{width:100%;padding:12px 14px;border:1px solid #d0d7de;border-radius:10px;font-size:1rem;} .btn{width:100%;padding:12px;border:none;border-radius:10px;background:var(--primary);color:#fff;font-size:1rem;cursor:pointer;} .btn:hover{background:var(--primary-dark);} .alert{background:#fff3f3;border:1px solid #ffc9c9;color:#b42318;padding:10px;border-radius:8px;margin-bottom:14px;font-size:.95rem;} .link{margin-top:12px;text-align:center;font-size:.9rem;} .link a{color:var(--primary);text-decoration:none;}
  </style>
</head>
<body>
  <div class="card">
    <h1>Admin Access</h1>
    <p>Hidden administrator login</p>
    <?php if ($message !== ''): ?>
      <div class="alert"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="field">
        <input type="text" name="username" placeholder="Admin Username" required />
      </div>
      <div class="field">
        <input type="password" name="password" placeholder="Password" required />
      </div>
      <button type="submit" name="admin_login" class="btn">Admin Login</button>
    </form>
    <div class="link"><a href="login.php">Back to User Login</a></div>
  </div>
</body>
</html>
