<?php
mysqli_report(MYSQLI_REPORT_OFF);

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';
$dbName = getenv('DB_NAME') ?: 'mssn_web';
$dbPort = (int) (getenv('DB_PORT') ?: 3307);


$conn = @new mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);

if ($conn->connect_error) {
    http_response_code(500);
    $attemptedHost = (string) $dbHost;
    $attemptedPort = (string) $dbPort;
    $attemptedDb = (string) $dbName;

    die(
        "Database connection failed. Technical details: "
        . $conn->connect_error
        . "\nAttempted: host={$attemptedHost}, port={$attemptedPort}, db={$attemptedDb}, user={$dbUser}"
    );
}


$conn->set_charset('utf8mb4');

$usersTableCheck = $conn->query("SHOW TABLES LIKE 'users'");
if ($usersTableCheck instanceof mysqli_result && $usersTableCheck->num_rows > 0) {
    $conn->query("
        UPDATE users
        SET role = CASE
            WHEN LOWER(TRIM(role)) IN ('admin', 'super_admin', 'administrator') THEN 'admin'
            WHEN LOWER(TRIM(role)) IN ('user', 'student', 'member') THEN 'user'
            ELSE role
        END
        WHERE LOWER(TRIM(role)) IN ('admin', 'super_admin', 'administrator', 'user', 'student', 'member')
    ");
}

$userCreatedAtCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'created_at'");
if ($userCreatedAtCheck instanceof mysqli_result && $userCreatedAtCheck->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
}

$userRegNoCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'reg_no'");
if ($userRegNoCheck instanceof mysqli_result && $userRegNoCheck->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD COLUMN reg_no VARCHAR(30) NULL AFTER name");
    $conn->query("ALTER TABLE users ADD UNIQUE KEY unique_reg_no (reg_no)");
}

$adminEmail = 'admin@auk.com';
$adminPassword = 'admin123';
$adminName = 'Admin User';
$adminRegNo = 'AUK/ADM/00/0001';

$adminByRegNoStmt = $conn->prepare("SELECT id FROM users WHERE reg_no = ? LIMIT 1");
if ($adminByRegNoStmt) {
    $adminByRegNoStmt->bind_param("s", $adminRegNo);
    $adminByRegNoStmt->execute();
    $adminByRegNoResult = $adminByRegNoStmt->get_result();
    $adminByRegNo = $adminByRegNoResult ? $adminByRegNoResult->fetch_assoc() : null;
    $adminByRegNoStmt->close();
}

if ($adminByRegNo) {
    $hashedAdminPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
    $syncAdminStmt = $conn->prepare("UPDATE users SET name = ?, email = ?, password = ?, role = 'admin' WHERE id = ?");
    if ($syncAdminStmt) {
        $syncAdminStmt->bind_param("sssi", $adminName, $adminEmail, $hashedAdminPassword, $adminByRegNo['id']);
        $syncAdminStmt->execute();
        $syncAdminStmt->close();
    }
}

$adminByEmailStmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
if (!$adminByRegNo && $adminByEmailStmt) {
    $adminByEmailStmt->bind_param("s", $adminEmail);
    $adminByEmailStmt->execute();
    $adminByEmailResult = $adminByEmailStmt->get_result();
    $adminByEmail = $adminByEmailResult ? $adminByEmailResult->fetch_assoc() : null;
    $adminByEmailStmt->close();

    if ($adminByEmail) {
        $hashedAdminPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
        $updateAdminStmt = $conn->prepare("UPDATE users SET name = ?, reg_no = ?, password = ?, role = 'admin' WHERE id = ?");
        if ($updateAdminStmt) {
            $updateAdminStmt->bind_param("sssi", $adminName, $adminRegNo, $hashedAdminPassword, $adminByEmail['id']);
            $updateAdminStmt->execute();
            $updateAdminStmt->close();
        }
    }
}

if (!$adminByRegNo) {
    $adminCheckStmt = $conn->prepare("SELECT id FROM users WHERE reg_no = ? LIMIT 1");
    if ($adminCheckStmt) {
        $adminCheckStmt->bind_param("s", $adminRegNo);
        $adminCheckStmt->execute();
        $adminCheckResult = $adminCheckStmt->get_result();
        $existingAdminByRegNo = $adminCheckResult ? $adminCheckResult->fetch_assoc() : null;
        $adminCheckStmt->close();
    } else {
        $existingAdminByRegNo = null;
    }

    if (!$existingAdminByRegNo) {
        $existingAdminStmt = $conn->prepare("SELECT id FROM users WHERE LOWER(TRIM(role)) IN ('admin', 'super_admin', 'administrator') ORDER BY id ASC LIMIT 1");
        if ($existingAdminStmt) {
            $existingAdminStmt->execute();
            $existingAdminResult = $existingAdminStmt->get_result();
            $existingAdmin = $existingAdminResult ? $existingAdminResult->fetch_assoc() : null;
            $existingAdminStmt->close();

            $hashedAdminPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
            if ($existingAdmin) {
                $replaceAdminStmt = $conn->prepare("UPDATE users SET name = ?, reg_no = ?, email = ?, password = ? WHERE id = ?");
                if ($replaceAdminStmt) {
                    $replaceAdminStmt->bind_param("ssssi", $adminName, $adminRegNo, $adminEmail, $hashedAdminPassword, $existingAdmin['id']);
                    $replaceAdminStmt->execute();
                    $replaceAdminStmt->close();
                }
            } else {
                $insertAdminStmt = $conn->prepare("INSERT INTO users (name, reg_no, email, password, role) VALUES (?, ?, ?, ?, 'admin')");
                if ($insertAdminStmt) {
                    $insertAdminStmt->bind_param("ssss", $adminName, $adminRegNo, $adminEmail, $hashedAdminPassword);
                    $insertAdminStmt->execute();
                    $insertAdminStmt->close();
                }
            }
        }
    }
}
?>
