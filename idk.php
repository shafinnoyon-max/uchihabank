<?php
session_start();
include "connection.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION['role'] ?? '') === 'user') {
    header("Location: account.php");
    exit;
}

$siteSettings = getSiteSettings($conn);
$siteAnnouncements = getSiteAnnouncements($conn);
$siteButtons = getSiteButtons($conn);
$message = '';
$editUser = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_site_settings'])) {
        $noticeText = trim($_POST['notice_text'] ?? '');
        $linkText = trim($_POST['link_text'] ?? '');
        $linkUrl = trim($_POST['link_url'] ?? '');
        $update = $conn->prepare("UPDATE site_settings SET notice_text = ?, link_text = ?, link_url = ? WHERE id = 1");
        $update->bind_param("sss", $noticeText, $linkText, $linkUrl);
        if ($update->execute()) {
            $message = 'Site notice and login link updated successfully.';
            $siteSettings = getSiteSettings($conn);
        }
    }

    if (isset($_POST['save_announcement'])) {
        $title = trim($_POST['announcement_title'] ?? '');
        $messageText = trim($_POST['announcement_message'] ?? '');
        if ($title !== '' && $messageText !== '') {
            $insert = $conn->prepare("INSERT INTO site_announcements (title, message) VALUES (?, ?)");
            $insert->bind_param("ss", $title, $messageText);
            if ($insert->execute()) {
                $message = 'Announcement saved successfully.';
                $siteAnnouncements = getSiteAnnouncements($conn);
            }
        } else {
            $message = 'Enter both announcement title and message.';
        }
    }

    if (isset($_POST['delete_announcement'])) {
        $announcementId = (int) $_POST['delete_announcement'];
        $delete = $conn->prepare("DELETE FROM site_announcements WHERE id = ?");
        $delete->bind_param("i", $announcementId);
        if ($delete->execute()) {
            $message = 'Announcement removed.';
            $siteAnnouncements = getSiteAnnouncements($conn);
        }
    }

    if (isset($_POST['save_button'])) {
        $buttonText = trim($_POST['button_text'] ?? '');
        $buttonUrl = trim($_POST['button_url'] ?? '');
        if ($buttonText !== '' && $buttonUrl !== '') {
            $insert = $conn->prepare("INSERT INTO site_buttons (button_text, button_url) VALUES (?, ?)");
            $insert->bind_param("ss", $buttonText, $buttonUrl);
            if ($insert->execute()) {
                $message = 'Button saved successfully.';
                $siteButtons = getSiteButtons($conn);
            }
        } else {
            $message = 'Enter both button name and button link.';
        }
    }

    if (isset($_POST['delete_button'])) {
        $buttonId = (int) $_POST['delete_button'];
        $delete = $conn->prepare("DELETE FROM site_buttons WHERE id = ?");
        $delete->bind_param("i", $buttonId);
        if ($delete->execute()) {
            $message = 'Button removed.';
            $siteButtons = getSiteButtons($conn);
        }
    }

    if (isset($_POST['delete_user_id'])) {
        $userId = (int) $_POST['delete_user_id'];
        $deleteRequests = $conn->prepare("DELETE FROM deposit_requests WHERE user_id = ?");
        $deleteRequests->bind_param("i", $userId);
        $deleteRequests->execute();
        $deleteRequests = $conn->prepare("DELETE FROM withdraw_requests WHERE user_id = ?");
        $deleteRequests->bind_param("i", $userId);
        $deleteRequests->execute();
        $deleteUser = $conn->prepare("DELETE FROM users WHERE id = ?");
        $deleteUser->bind_param("i", $userId);
        if ($deleteUser->execute()) {
            $message = 'User deleted successfully.';
        }
    }

    if (isset($_POST['start_edit_user_id'])) {
        $editId = (int) $_POST['start_edit_user_id'];
        $stmt = $conn->prepare("SELECT id, username, email, balance, account_number FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $editId);
        $stmt->execute();
        $editUser = $stmt->get_result()->fetch_assoc();
    }

    if (isset($_POST['save_user'])) {
        $editId = (int) $_POST['user_id'];
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $balance = floatval($_POST['balance'] ?? 0);
        $accountNumber = trim($_POST['account_number'] ?? '');
        if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $balance < 0 || $accountNumber === '') {
            $message = 'Enter valid user details, including account number.';
        } else {
            $update = $conn->prepare("UPDATE users SET username = ?, email = ?, balance = ?, account_number = ? WHERE id = ?");
            $update->bind_param("ssdsi", $username, $email, $balance, $accountNumber, $editId);
            if ($update->execute()) {
                $message = 'User details updated successfully.';
            }
        }
    }

    if (isset($_POST['approve_deposit'])) {
        $requestId = (int) $_POST['approve_deposit'];
        $stmt = $conn->prepare("SELECT user_id, amount FROM deposit_requests WHERE id = ? AND status = 'pending' LIMIT 1");
        $stmt->bind_param("i", $requestId);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();
        if ($request) {
            $conn->begin_transaction();
            try {
                $add = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                $add->bind_param("di", $request['amount'], $request['user_id']);
                $add->execute();

                $update = $conn->prepare("UPDATE deposit_requests SET status = 'approved' WHERE id = ?");
                $update->bind_param("i", $requestId);
                $update->execute();

                $tran = $conn->prepare("INSERT INTO transactions (from_user_id, to_user_id, amount, type, note) VALUES (NULL, ?, ?, 'deposit', 'Admin approved deposit')");
                $tran->bind_param("id", $request['user_id'], $request['amount']);
                $tran->execute();

                $conn->commit();
                $message = 'Deposit request approved.';
            } catch (Exception $e) {
                $conn->rollback();
                $message = 'Unable to approve deposit request.';
            }
        }
    }

    if (isset($_POST['decline_deposit'])) {
        $requestId = (int) $_POST['decline_deposit'];
        $stmt = $conn->prepare("UPDATE deposit_requests SET status = 'declined' WHERE id = ?");
        $stmt->bind_param("i", $requestId);
        if ($stmt->execute()) {
            $message = 'Deposit request declined.';
        }
    }

    if (isset($_POST['approve_withdraw'])) {
        $requestId = (int) $_POST['approve_withdraw'];
        $stmt = $conn->prepare("SELECT user_id, amount FROM withdraw_requests WHERE id = ? AND status = 'pending' LIMIT 1");
        $stmt->bind_param("i", $requestId);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();
        if ($request) {
            $balanceStmt = $conn->prepare("SELECT balance FROM users WHERE id = ? LIMIT 1");
            $balanceStmt->bind_param("i", $request['user_id']);
            $balanceStmt->execute();
            $balanceUser = $balanceStmt->get_result()->fetch_assoc();
            if ($balanceUser && $balanceUser['balance'] >= $request['amount']) {
                $conn->begin_transaction();
                try {
                    $deduct = $conn->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
                    $deduct->bind_param("di", $request['amount'], $request['user_id']);
                    $deduct->execute();

                    $update = $conn->prepare("UPDATE withdraw_requests SET status = 'approved' WHERE id = ?");
                    $update->bind_param("i", $requestId);
                    $update->execute();

                    $tran = $conn->prepare("INSERT INTO transactions (from_user_id, to_user_id, amount, type, note) VALUES (?, NULL, ?, 'withdraw', 'Admin approved withdrawal')");
                    $tran->bind_param("id", $request['user_id'], $request['amount']);
                    $tran->execute();

                    $conn->commit();
                    $message = 'Withdraw request approved.';
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = 'Unable to approve withdraw request.';
                }
            } else {
                $message = 'User does not have enough balance to approve this withdrawal.';
            }
        }
    }

    if (isset($_POST['decline_withdraw'])) {
        $requestId = (int) $_POST['decline_withdraw'];
        $stmt = $conn->prepare("UPDATE withdraw_requests SET status = 'declined' WHERE id = ?");
        $stmt->bind_param("i", $requestId);
        if ($stmt->execute()) {
            $message = 'Withdraw request declined.';
        }
    }
}

$totalUsersStmt = $conn->prepare("SELECT COUNT(*) AS total_users FROM users");
$totalUsersStmt->execute();
$totalUsersStmt->bind_result($totalUsers);
$totalUsersStmt->fetch();
$totalUsersStmt->close();

$totalBalanceStmt = $conn->prepare("SELECT COALESCE(SUM(balance), 0) AS total_balance FROM users");
$totalBalanceStmt->execute();
$totalBalanceStmt->bind_result($totalBalance);
$totalBalanceStmt->fetch();
$totalBalanceStmt->close();

$pendingDepositStmt = $conn->prepare("SELECT COUNT(*) FROM deposit_requests WHERE status = 'pending'");
$pendingDepositStmt->execute();
$pendingDepositStmt->bind_result($pendingDepositCount);
$pendingDepositStmt->fetch();
$pendingDepositStmt->close();

$pendingWithdrawStmt = $conn->prepare("SELECT COUNT(*) FROM withdraw_requests WHERE status = 'pending'");
$pendingWithdrawStmt->execute();
$pendingWithdrawStmt->bind_result($pendingWithdrawCount);
$pendingWithdrawStmt->fetch();
$pendingWithdrawStmt->close();

$usersStmt = $conn->prepare("SELECT id, username, email, balance, account_number FROM users ORDER BY id DESC LIMIT 10");
$usersStmt->execute();
$recentUsers = $usersStmt->get_result();

$depositRequestsStmt = $conn->prepare("SELECT dr.id, dr.user_id, dr.amount, dr.note, dr.status, dr.created_at, u.username, u.email FROM deposit_requests dr JOIN users u ON dr.user_id = u.id WHERE dr.status = 'pending' ORDER BY dr.created_at ASC");
$depositRequestsStmt->execute();
$depositRequests = $depositRequestsStmt->get_result();

$withdrawRequestsStmt = $conn->prepare("SELECT wr.id, wr.user_id, wr.amount, wr.note, wr.status, wr.created_at, u.username, u.email FROM withdraw_requests wr JOIN users u ON wr.user_id = u.id WHERE wr.status = 'pending' ORDER BY wr.created_at ASC");
$withdrawRequestsStmt->execute();
$withdrawRequests = $withdrawRequestsStmt->get_result();

$transactionsStmt = $conn->prepare(
    "SELECT t.id, t.type, t.amount, t.note, t.created_at, u1.username AS from_name, u2.username AS to_name
     FROM transactions t
     LEFT JOIN users u1 ON t.from_user_id = u1.id
     LEFT JOIN users u2 ON t.to_user_id = u2.id
     ORDER BY t.created_at DESC
     LIMIT 8"
);
$transactionsStmt->execute();
$transactions = $transactionsStmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>UCHIHA BANK | Admin Panel</title>
  <style>
    :root{ --primary:#007bff; --primary-dark:#0056b3; --accent:#0f766e; --danger:#dc3545; --bg:#f5f9ff; --card:#fff; --muted:#6b7280; --shadow:0 10px 28px rgba(0,0,0,.12); }
    *{box-sizing:border-box} body{margin:0;font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;background:linear-gradient(135deg,#eef4ff,#f8fbff);color:#222;} .page{min-height:100vh;padding:24px;} .wrap{max-width:1180px;margin:0 auto;} .topbar{display:flex;justify-content:space-between;align-items:center;background:var(--primary);color:#fff;padding:18px 22px;border-radius:16px;box-shadow:var(--shadow);} .topbar .brand{font-size:1.2rem;font-weight:700;} .btn-primary{padding:10px 16px;border:none;border-radius:12px;background:var(--danger);color:#fff;cursor:pointer;text-decoration:none;} .btn-primary:hover{background:#b91c1c;} .cards{display:grid;grid-template-columns:repeat(4, minmax(0,1fr));gap:16px;margin-top:18px;} .card{background:var(--card);border-radius:18px;padding:20px;box-shadow:var(--shadow);} .card h3{margin:0 0 12px;font-size:1rem;color:#475569;} .big{font-size:1.8rem;font-weight:700;color:var(--primary);} .panel{background:var(--card);border-radius:18px;padding:20px;box-shadow:var(--shadow);margin-top:18px;} .table-wrap{overflow-x:auto;} table{width:100%;border-collapse:collapse;} th,td{padding:12px 14px;border-bottom:1px solid #e5e7eb;text-align:left;} th{background:#f3f7ff;color:#334155;} .action-btn{padding:8px 12px;border:none;border-radius:10px;color:#fff;cursor:pointer;font-size:.85rem;margin-right:6px;} .action-edit{background:#2563eb;} .action-delete{background:var(--danger);} .action-approve{background:var(--accent);} .action-decline{background:#f97316;} .status-pill{display:inline-flex;padding:6px 10px;border-radius:999px;background:#e0f2fe;color:#0369a1;font-size:.85rem;} .notice{background:#fef3c7;border:1px solid #fde68a;border-radius:14px;padding:14px;color:#92400e;margin-top:12px;} .field{margin-bottom:14px;} input{width:100%;padding:12px 14px;border:1px solid #d1d5db;border-radius:12px;font-size:1rem;} button[type="submit"]{padding:12px 14px;border:none;border-radius:12px;background:var(--primary);color:#fff;cursor:pointer;} button[type="submit"]:hover{background:var(--primary-dark);} @media (max-width:980px){.cards{grid-template-columns:repeat(2, minmax(0,1fr));}} @media (max-width:700px){.cards{grid-template-columns:1fr;}}
  </style>
</head>
<body>
  <div class="page">
    <div class="wrap">
      <div class="topbar">
        <div>
          <div style="opacity:.85;">UCHIHA BANK</div>
          <div class="brand">Admin Panel</div>
        </div>
        <a class="btn-primary" href="logout.php">Logout</a>
      </div>

      <?php if ($message !== ''): ?>
        <div class="notice"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>
      <div class="cards">
        <div class="card">
          <h3>Total Users</h3>
          <div class="big"><?php echo (int) $totalUsers; ?></div>
        </div>
        <div class="card">
          <h3>Total Balance</h3>
          <div class="big">$<?php echo number_format($totalBalance, 2); ?></div>
        </div>
        <div class="card">
          <h3>Pending Deposits</h3>
          <div class="big"><?php echo (int) $pendingDepositCount; ?></div>
        </div>
        <div class="card">
          <h3>Pending Withdrawals</h3>
          <div class="big"><?php echo (int) $pendingWithdrawCount; ?></div>
        </div>
      </div>

      <?php if ($editUser): ?>
        <div class="panel">
          <h3>Edit User Account</h3>
          <form method="POST">
            <input type="hidden" name="user_id" value="<?php echo (int) $editUser['id']; ?>">
            <div class="field"><input type="text" name="username" value="<?php echo htmlspecialchars($editUser['username']); ?>" required placeholder="Username"></div>
            <div class="field"><input type="email" name="email" value="<?php echo htmlspecialchars($editUser['email']); ?>" required placeholder="Email"></div>
            <div class="field"><input type="text" name="account_number" value="<?php echo htmlspecialchars($editUser['account_number']); ?>" required placeholder="Account Number"></div>
            <div class="field"><input type="number" name="balance" step="0.01" min="0" value="<?php echo number_format((float) $editUser['balance'], 2, '.', ''); ?>" required placeholder="Balance"></div>
            <button type="submit" name="save_user">Save Changes</button>
          </form>
        </div>
      <?php endif; ?>

      <div class="panel">
        <h3>Accounts</h3>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Account No.</th>
                <th>Balance</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($user = $recentUsers->fetch_assoc()): ?>
                <tr>
                  <td><?php echo (int) $user['id']; ?></td>
                  <td><?php echo htmlspecialchars($user['username']); ?></td>
                  <td><?php echo htmlspecialchars($user['email']); ?></td>
                  <td><?php echo htmlspecialchars($user['account_number'] ?? '-'); ?></td>
                  <td>$<?php echo number_format((float) $user['balance'], 2); ?></td>
                  <td>
                    <form method="POST" style="display:inline-block;margin-right:6px;"><input type="hidden" name="start_edit_user_id" value="<?php echo (int) $user['id']; ?>"><button type="submit" class="action-btn action-edit">Edit</button></form>
                    <form method="POST" style="display:inline-block;"><input type="hidden" name="delete_user_id" value="<?php echo (int) $user['id']; ?>"><button type="submit" class="action-btn action-delete">Delete</button></form>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel">
        <h3>Deposit Requests</h3>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>User</th>
                <th>Email</th>
                <th>Amount</th>
                <th>Note</th>
                <th>Requested</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($depositRequests->num_rows === 0): ?>
                <tr><td colspan="7">No pending deposit requests.</td></tr>
              <?php else: ?>
                <?php while ($request = $depositRequests->fetch_assoc()): ?>
                  <tr>
                    <td><?php echo (int) $request['id']; ?></td>
                    <td><?php echo htmlspecialchars($request['username']); ?></td>
                    <td><?php echo htmlspecialchars($request['email']); ?></td>
                    <td>$<?php echo number_format((float) $request['amount'], 2); ?></td>
                    <td><?php echo htmlspecialchars($request['note'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($request['created_at']); ?></td>
                    <td>
                      <form method="POST" style="display:inline-block;margin-right:6px;"><button type="submit" name="approve_deposit" value="<?php echo (int) $request['id']; ?>" class="action-btn action-approve">Approve</button></form>
                      <form method="POST" style="display:inline-block;"><button type="submit" name="decline_deposit" value="<?php echo (int) $request['id']; ?>" class="action-btn action-decline">Decline</button></form>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel">
        <h3>Withdraw Requests</h3>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>User</th>
                <th>Email</th>
                <th>Amount</th>
                <th>Note</th>
                <th>Requested</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($withdrawRequests->num_rows === 0): ?>
                <tr><td colspan="7">No pending withdraw requests.</td></tr>
              <?php else: ?>
                <?php while ($request = $withdrawRequests->fetch_assoc()): ?>
                  <tr>
                    <td><?php echo (int) $request['id']; ?></td>
                    <td><?php echo htmlspecialchars($request['username']); ?></td>
                    <td><?php echo htmlspecialchars($request['email']); ?></td>
                    <td>$<?php echo number_format((float) $request['amount'], 2); ?></td>
                    <td><?php echo htmlspecialchars($request['note'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($request['created_at']); ?></td>
                    <td>
                      <form method="POST" style="display:inline-block;margin-right:6px;"><button type="submit" name="approve_withdraw" value="<?php echo (int) $request['id']; ?>" class="action-btn action-approve">Approve</button></form>
                      <form method="POST" style="display:inline-block;"><button type="submit" name="decline_withdraw" value="<?php echo (int) $request['id']; ?>" class="action-btn action-decline">Decline</button></form>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel">
        <h3>Recent Transactions</h3>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Amount</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($transactions->num_rows === 0): ?>
                <tr><td colspan="4">No transactions recorded yet.</td></tr>
              <?php else: ?>
                <?php while ($tx = $transactions->fetch_assoc()): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($tx['created_at']); ?></td>
                    <td><?php echo htmlspecialchars(ucfirst($tx['type'])); ?></td>
                    <td>$<?php echo number_format((float) $tx['amount'], 2); ?></td>
                    <td><?php echo htmlspecialchars($tx['note'] ?: ($tx['from_name'] . ' → ' . $tx['to_name'])); ?></td>
                  </tr>
                <?php endwhile; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</body>
</html>