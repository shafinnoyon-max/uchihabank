<?php
$server = "sql12.freesqldatabase.com";
$dbUser = "sql12833569";
$dbPass = "7sp5PEn9jp";
$dbName = "sql12833569";

$conn = new mysqli($server, $dbUser, $dbPass, $dbName);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

function ensureAdminTable($conn)
{
    $conn->query("CREATE TABLE IF NOT EXISTS admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(150) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $checkUser = "admin";
    $check = $conn->prepare("SELECT id FROM admins WHERE username = ?");
    $check->bind_param("s", $checkUser);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows === 0) {
        $hash = password_hash("admin123", PASSWORD_DEFAULT);
        $fullName = "System Administrator"; // Moved up so it exists before binding
        $stmt = $conn->prepare("INSERT INTO admins (username, password, full_name) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $checkUser, $hash, $fullName);
        $stmt->execute();
    }
}

function ensureUserAccountColumns($conn)
{
    $check = $conn->query("SHOW COLUMNS FROM users LIKE 'balance'");
    if ($check->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN balance DECIMAL(10,2) NOT NULL DEFAULT 0.00");
    }

    $checkAccount = $conn->query("SHOW COLUMNS FROM users LIKE 'account_number'");
    if ($checkAccount->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN account_number VARCHAR(20) NULL");
    }

    $checkCreated = $conn->query("SHOW COLUMNS FROM users LIKE 'created_at'");
    if ($checkCreated->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
    }

    $checkIndex = $conn->query("SHOW INDEX FROM users WHERE Column_name = 'account_number' AND Non_unique = 0");
    if ($checkIndex->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD UNIQUE INDEX account_number_unique (account_number)");
    }

    $conn->query("UPDATE users SET account_number = CONCAT('UCH', LPAD(id, 6, '0')) WHERE account_number IS NULL OR account_number = ''");
}

function generateNextAccountNumber($conn)
{
    $result = $conn->query("SELECT MAX(CAST(SUBSTRING(account_number, 4) AS UNSIGNED)) AS max_serial FROM users WHERE account_number LIKE 'UCH%'");
    $row = $result ? $result->fetch_assoc() : null;
    $next = 1;
    if ($row && isset($row['max_serial']) && $row['max_serial'] !== null) {
        $next = (int) $row['max_serial'] + 1;
    }
    return 'UCH' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
}

function ensureUsersTable($conn)
{
    $conn->query("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        balance DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        account_number VARCHAR(20) NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function ensureSiteSettings($conn)
{
    $conn->query("CREATE TABLE IF NOT EXISTS site_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        notice_text TEXT NULL,
        link_text VARCHAR(255) NULL,
        link_url VARCHAR(255) NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $result = $conn->query("SELECT id FROM site_settings LIMIT 1");
    if ($result->num_rows === 0) {
        $conn->query("INSERT INTO site_settings (notice_text, link_text, link_url) VALUES ('Welcome to Uchiha Bank. Securely access your account through our portal.', 'Go to Login', 'login.php')");
    }
}

function getSiteSettings($conn)
{
    $result = $conn->query("SELECT * FROM site_settings LIMIT 1");
    return $result ? $result->fetch_assoc() : ['notice_text' => '', 'link_text' => 'Login', 'link_url' => 'login.php'];
}

function ensureSiteAnnouncements($conn)
{
    $conn->query("CREATE TABLE IF NOT EXISTS site_announcements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $result = $conn->query("SELECT id FROM site_announcements LIMIT 1");
    if ($result->num_rows === 0) {
        $conn->query("INSERT INTO site_announcements (title, message) VALUES ('Welcome back', 'Uchiha Bank is back. Manage your account, send transfers, and request deposits securely.')");
    }
}

function getSiteAnnouncements($conn)
{
    return $conn->query("SELECT * FROM site_announcements WHERE is_active = 1 ORDER BY created_at DESC");
}

function ensureSiteButtons($conn)
{
    $conn->query("CREATE TABLE IF NOT EXISTS site_buttons (
        id INT AUTO_INCREMENT PRIMARY KEY,
        button_text VARCHAR(255) NOT NULL,
        button_url VARCHAR(255) NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $result = $conn->query("SELECT id FROM site_buttons LIMIT 1");
    if ($result->num_rows === 0) {
        $conn->query("INSERT INTO site_buttons (button_text, button_url) VALUES ('Go to Login', 'login.php')");
    }
}

function getSiteButtons($conn)
{
    return $conn->query("SELECT * FROM site_buttons WHERE is_active = 1 ORDER BY created_at DESC");
}

function ensureRequestsTables($conn)
{
    $conn->query("CREATE TABLE IF NOT EXISTS deposit_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        note VARCHAR(255) NULL,
        status ENUM('pending','approved','declined') NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS withdraw_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        note VARCHAR(255) NULL,
        status ENUM('pending','approved','declined') NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        from_user_id INT NULL,
        to_user_id INT NULL,
        amount DECIMAL(10,2) NOT NULL,
        type ENUM('deposit','withdraw','transfer') NOT NULL,
        note VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $checkDepositNote = $conn->query("SHOW COLUMNS FROM deposit_requests LIKE 'note'");
    if ($checkDepositNote->num_rows === 0) {
        $conn->query("ALTER TABLE deposit_requests ADD COLUMN note VARCHAR(255) NULL");
    }

    $checkWithdrawNote = $conn->query("SHOW COLUMNS FROM withdraw_requests LIKE 'note'");
    if ($checkWithdrawNote->num_rows === 0) {
        $conn->query("ALTER TABLE withdraw_requests ADD COLUMN note VARCHAR(255) NULL");
    }
}

// Fixed all execution calls down here:
ensureAdminTable($conn);
ensureUsersTable($conn);
ensureUserAccountColumns($conn);
ensureRequestsTables($conn);
ensureSiteSettings($conn);
ensureSiteAnnouncements($conn); 
ensureSiteButtons($conn);
?>
