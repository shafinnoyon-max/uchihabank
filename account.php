<?php
session_start();
include "connection.php";

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'user') {
    header("Location: login.php");
    exit;
}

$message = '';
$userId = (int) $_SESSION['id'];

function fetchUser($conn, $userId)
{
    $stmt = $conn->prepare("SELECT id, username, email, balance, account_number, created_at FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

$user = fetchUser($conn, $userId);
$siteSettings = getSiteSettings($conn);
$announcements = getSiteAnnouncements($conn);
$buttons = getSiteButtons($conn);
if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['deposit_request'])) {
        $amount = floatval($_POST['deposit_amount'] ?? 0);
        $note = trim($_POST['deposit_note'] ?? '');
        if ($amount <= 0) {
            $message = 'Enter a valid deposit amount.';
        } else {
            if ($note === '') {
                $note = null;
            }
            $stmt = $conn->prepare("INSERT INTO deposit_requests (user_id, amount, note) VALUES (?, ?, ?)");
            $stmt->bind_param("ids", $userId, $amount, $note);
            if ($stmt->execute()) {
                $message = 'Deposit request submitted successfully. The admin will review it soon.';
            } else {
                $message = 'Unable to submit deposit request. Try again later.';
            }
        }
    }

    if (isset($_POST['withdraw_request'])) {
        $amount = floatval($_POST['withdraw_amount'] ?? 0);
        $note = trim($_POST['withdraw_note'] ?? '');
        if ($amount <= 0) {
            $message = 'Enter a valid withdrawal amount.';
        } elseif ($amount > $user['balance']) {
            $message = 'You do not have sufficient funds for this withdrawal request.';
        } else {
            if ($note === '') {
                $note = null;
            }
            $stmt = $conn->prepare("INSERT INTO withdraw_requests (user_id, amount, note) VALUES (?, ?, ?)");
            $stmt->bind_param("ids", $userId, $amount, $note);
            if ($stmt->execute()) {
                $message = 'Withdraw request submitted successfully. The admin will review it soon.';
            } else {
                $message = 'Unable to submit withdraw request. Try again later.';
            }
        }
    }

    if (isset($_POST['transfer_funds'])) {
        $recipientAccount = trim($_POST['recipient_account'] ?? '');
        $amount = floatval($_POST['transfer_amount'] ?? 0);
        $note = trim($_POST['transfer_note'] ?? '');

        if ($recipientAccount === '' || $amount <= 0) {
            $message = 'Enter a valid recipient account number and amount.';
        } elseif (strcasecmp($recipientAccount, $user['account_number']) === 0) {
            $message = 'You cannot transfer money to your own account.';
        } elseif ($amount > $user['balance']) {
            $message = 'You do not have enough balance for this transfer.';
        } else {
            $recipientAccount = strtoupper($recipientAccount);
            $recipientStmt = $conn->prepare("SELECT id, username FROM users WHERE account_number = ? LIMIT 1");
            $recipientStmt->bind_param("s", $recipientAccount);
            $recipientStmt->execute();
            $recipient = $recipientStmt->get_result()->fetch_assoc();

            if (!$recipient) {
                $message = 'Recipient account not found.';
            } else {
                if ($note === '') {
                    $note = null;
                }
                $conn->begin_transaction();
                try {
                    $deduct = $conn->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
                    $deduct->bind_param("did", $amount, $userId, $amount);
                    $deduct->execute();

                    if ($deduct->affected_rows === 0) {
                        throw new Exception('Transfer failed due to insufficient funds.');
                    }

                    $add = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                    $add->bind_param("di", $amount, $recipient['id']);
                    $add->execute();

                    $tran = $conn->prepare("INSERT INTO transactions (from_user_id, to_user_id, amount, type, note) VALUES (?, ?, ?, 'transfer', ?)");
                    $tran->bind_param("iids", $userId, $recipient['id'], $amount, $note);
                    $tran->execute();

                    $conn->commit();
                    $message = 'Transfer successful to ' . htmlspecialchars($recipient['username']) . '.';
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = 'Transfer failed. Please try again.';
                }
            }
        }
    }

    $user = fetchUser($conn, $userId);
}

$depositCountStmt = $conn->prepare("SELECT COUNT(*) AS total FROM deposit_requests WHERE user_id = ? AND status = 'pending'");
$depositCountStmt->bind_param("i", $userId);
$depositCountStmt->execute();
$depositCount = $depositCountStmt->get_result()->fetch_assoc()['total'] ?? 0;

$withdrawCountStmt = $conn->prepare("SELECT COUNT(*) AS total FROM withdraw_requests WHERE user_id = ? AND status = 'pending'");
$withdrawCountStmt->bind_param("i", $userId);
$withdrawCountStmt->execute();
$withdrawCount = $withdrawCountStmt->get_result()->fetch_assoc()['total'] ?? 0;

$transactionsStmt = $conn->prepare(
    "SELECT t.*, u1.username AS from_name, u2.username AS to_name
     FROM transactions t
     LEFT JOIN users u1 ON t.from_user_id = u1.id
     LEFT JOIN users u2 ON t.to_user_id = u2.id
     WHERE t.from_user_id = ? OR t.to_user_id = ?
     ORDER BY t.created_at DESC
     LIMIT 8"
);
$transactionsStmt->bind_param("ii", $userId, $userId);
$transactionsStmt->execute();
$transactions = $transactionsStmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="logo.png">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>UCHIHA BANK | My Account</title>
  <style>
    :root{ --primary:#007bff; --primary-dark:#0056b3; --danger:#dc3545; --bg:#f5f9ff; --card:#fff; --muted:#6b7280; --shadow:0 10px 28px rgba(0,0,0,.12); }
    *{box-sizing:border-box} body{margin:0;font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;background:linear-gradient(135deg,#f5f9ff,#e8f0ff);color:#222;} .page{min-height:100vh;padding:24px;background:var(--bg);} .wrap{max-width:1120px;margin:0 auto;} .topbar{display:flex;justify-content:space-between;align-items:center;background:var(--primary);color:#fff;padding:16px 20px;border-radius:14px;box-shadow:var(--shadow);} .topbar-title{font-size:1.2rem;font-weight:700;} .card{background:var(--card);border-radius:18px;padding:22px;box-shadow:var(--shadow);margin-top:18px;} .grid{display:grid;grid-template-columns:repeat(3, minmax(0,1fr));gap:16px;} .grid-2{display:grid;grid-template-columns:1fr 1fr;gap:18px;} .label{font-size:.85rem;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;} .value{font-size:1rem;font-weight:600;margin-top:6px;} .balance{font-size:2rem;font-weight:700;color:var(--primary);} h3{margin-top:0;margin-bottom:12px;font-size:1.1rem;color:#111;} .notice-text{background:#f4f8ff;border:1px solid #dbeafe;color:#334155;padding:16px;border-radius:14px;line-height:1.7;white-space:pre-wrap;margin-top:8px;} .form-group{margin-bottom:14px;} input{width:100%;padding:12px 14px;border:1px solid #d0d7de;border-radius:10px;font-size:1rem;} button, .btn{display:inline-flex;align-items:center;justify-content:center;width:100%;padding:12px 14px;border:none;border-radius:10px;background:var(--primary);color:#fff;font-size:1rem;cursor:pointer;text-decoration:none;} button:hover, .btn:hover{background:var(--primary-dark);} .btn-secondary{background:#6b7280;} .btn-secondary:hover{background:#4b5563;} .alert{background:#fff3f3;border:1px solid #ffc9c9;color:#b42318;padding:12px;border-radius:10px;margin-bottom:18px;} table{width:100%;border-collapse:collapse;margin-top:16px;} th,td{padding:10px 12px;border-bottom:1px solid #e5e7eb;text-align:left;} th{background:#f3f6ff;color:#374151;} .status{display:inline-flex;padding:6px 10px;border-radius:999px;font-size:.85rem;color:#fff;background:#8b5cf6;} .note{color:var(--muted);font-size:.95rem;margin-top:6px;} @media (max-width: 900px){.grid{grid-template-columns:1fr;} .grid-2{grid-template-columns:1fr;} }
  </style>
</head>
<body>
  <div class="page">
    <div class="wrap">
      <div class="topbar">
        <div>
          <div style="opacity:.85;">UCHIHA BANK</div>
          <div class="topbar-title">Welcome, <?php echo htmlspecialchars($user['username']); ?></div>
        </div>
        <a href="logout.php" style="text-decoration:none;"><button>Logout</button></a>
      </div>

      <?php if ($message !== ''): ?>
        <div class="alert"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>

      <div class="grid">
        <div class="card">
          <div class="label">Available Balance</div>
          <div class="balance">$<?php echo number_format((float) $user['balance'], 2); ?></div>
          <div class="note">Account Number: <?php echo htmlspecialchars($user['account_number']); ?></div>
          <div class="note">Member Since: <?php echo htmlspecialchars($user['created_at']); ?></div>
        </div>
        <div class="card">
          <div class="label">Pending Requests</div>
          <div class="value"><?php echo (int) $depositCount; ?> deposit request(s)</div>
          <div class="value"><?php echo (int) $withdrawCount; ?> withdrawal request(s)</div>
          <div class="note">Requests are reviewed by admin before funds move.</div>
        </div>
        <div class="card">
          <div class="label">Account Email</div>
          <div class="value"><?php echo htmlspecialchars($user['email']); ?></div>
          <div class="note"><a href="edit.php" style="color:var(--primary);text-decoration:none;">Edit profile</a></div>
        </div>
      </div>

      <div class="grid-2">
        <div class="card">
          <h3>Notice Board</h3>
          <?php if ($announcements && $announcements->num_rows > 0): ?>
            <?php while ($announcement = $announcements->fetch_assoc()): ?>
              <div class="notice-text">
                <strong><?php echo htmlspecialchars($announcement['title']); ?></strong>
                <div style="margin-top:10px;"><?php echo nl2br(htmlspecialchars($announcement['message'])); ?></div>
                <div class="note" style="margin-top:10px;color:#475569;font-size:.9rem;"><?php echo htmlspecialchars($announcement['created_at']); ?></div>
              </div>
            <?php endwhile; ?>
          <?php else: ?>
            <p class="note">No announcements at this time.</p>
          <?php endif; ?>
        </div>
        <div class="card">
          <h3>Quick Actions</h3>
          <?php if ($buttons && $buttons->num_rows > 0): ?>
            <?php while ($button = $buttons->fetch_assoc()): ?>
              <a class="btn" href="<?php echo htmlspecialchars($button['button_url']); ?>" style="margin-bottom:12px;display:inline-flex;"><?php echo htmlspecialchars($button['button_text']); ?></a>
            <?php endwhile; ?>
          <?php else: ?>
            <p class="note">No quick actions configured.</p>
          <?php endif; ?>
        </div>
      </div>

      <div class="grid-2">
        <div class="card">
          <h3>Deposit Request</h3>
          <form method="POST">
            <div class="form-group">
              <input type="number" name="deposit_amount" step="0.01" min="1" placeholder="Amount to request" required>
            </div>
          <div class="form-group">
            <input type="text" name="deposit_note" placeholder="Optional note for admin">
          </div>
          <button type="submit" name="deposit_request">Request Deposit</button>
        </form>
      </div>

      <div class="card">
        <h3>Withdrawal Request</h3>
        <form method="POST">
          <div class="form-group">
            <input type="number" name="withdraw_amount" step="0.01" min="1" placeholder="Amount to withdraw" required>
          </div>
          <div class="form-group">
            <input type="text" name="withdraw_note" placeholder="Optional note for admin">
          </div>
          <button type="submit" name="withdraw_request">Request Withdrawal</button>
        </form>
      </div>
      </div>

      <div class="card">
        <h3>Transfer Money</h3>
        <form method="POST">
          <div class="form-group">
            <input type="text" name="recipient_account" placeholder="Recipient Account Number (UCH0000X)" required>
          </div>
          <div class="form-group">
            <input type="number" name="transfer_amount" step="0.01" min="1" placeholder="Amount" required>
          </div>
          <div class="form-group">
            <input type="text" name="transfer_note" placeholder="Optional note for recipient">
          </div>
          <button type="submit" name="transfer_funds">Send Transfer</button>
        </form>
      </div>

      <div class="card">
        <h3>Recent Transactions</h3>
        <?php if ($transactions->num_rows === 0): ?>
          <p class="note">No transactions yet.</p>
        <?php else: ?>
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
              <?php while ($tx = $transactions->fetch_assoc()): ?>
                <tr>
                  <td><?php echo htmlspecialchars($tx['created_at']); ?></td>
                  <td><?php echo htmlspecialchars(ucfirst($tx['type'])); ?></td>
                  <td>$<?php echo number_format((float) $tx['amount'], 2); ?></td>
                  <td>
                    <?php
                      if ($tx['type'] === 'deposit') {
                          echo 'Deposit credited';
                      } elseif ($tx['type'] === 'withdraw') {
                          echo 'Withdrawal debited';
                      } else {
                          if ((int) $tx['from_user_id'] === $userId) {
                              echo 'Sent to ' . htmlspecialchars($tx['to_name']);
                              if (!empty($tx['note'])) {
                                  echo ': ' . htmlspecialchars($tx['note']);
                              }
                          } else {
                              echo 'Received from ' . htmlspecialchars($tx['from_name']);
                              if (!empty($tx['note'])) {
                                  echo ': ' . htmlspecialchars($tx['note']);
                              }
                          }
                      }
                    ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>