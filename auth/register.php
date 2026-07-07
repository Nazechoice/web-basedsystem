<?php

require_once __DIR__ . '/../includes/ui.php';

$error = '';

if (isset($_SESSION['user'])) {
    if (portal_is_admin()) {
        header('Location: ../admin/dashboard.php');
    } else {
        header('Location: ../user/dashboard.php');
    }
    exit();
}

if (isset($_POST['register'])) {
    portal_require_csrf();

    $name = trim((string) ($_POST['name'] ?? ''));
    $regNo = portal_normalize_reg_no($_POST['reg_no'] ?? '');
    $department = trim((string) ($_POST['department'] ?? ''));
    $level = trim((string) ($_POST['level'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($name === '' || $regNo === '' || $password === '') {
        $error = 'All required fields must be completed.';
    } elseif (filter_var($regNo, FILTER_VALIDATE_EMAIL) || !portal_is_valid_reg_no($regNo)) {
        $error = 'Please enter a valid registration number.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE reg_no = ? LIMIT 1");
        $check->bind_param('s', $regNo);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = 'This registration number already has an account.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $generatedEmail = strtolower(str_replace('/', '.', $regNo)) . '@student.auk.local';
            $role = 'user';
            $departmentValue = $department !== '' ? $department : null;
            $levelValue = $level !== '' ? $level : null;

            $stmt = $conn->prepare("
                INSERT INTO users (name, reg_no, email, password, role, department, level)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param('sssssss', $name, $regNo, $generatedEmail, $hashedPassword, $role, $departmentValue, $levelValue);

            if ($stmt->execute()) {
                portal_log_audit($conn, 'auth.register', 'user', (int) $stmt->insert_id, 'A new user account was registered.', ['reg_no' => $regNo]);
                $_SESSION['registration_success'] = 'Registration successful. Please log in.';
                header('Location: login.php');
                exit();
            }

            $error = 'Something went wrong while creating the account.';
        }
    }
}

portal_render_auth_page_start(
    'Create account',
    'Join the MSSN portal',
    'Create your member account to access events, resources, announcements, and your chapter profile.'
);
?>
<div class="w-full max-w-2xl p-2 sm:p-4">
    <div class="mb-6 flex items-center justify-between">
        <a href="<?= e(portal_site_path('public/index.php')) ?>" class="inline-flex items-center gap-3">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-950 p-2 shadow-soft">
                <img src="<?= e(portal_site_path('assets/images/mssn-logo.png')) ?>" alt="MSSN Logo" class="h-8 w-8 object-contain">
            </span>
            <span>
                <span class="block text-sm font-semibold tracking-[0.24em] text-emerald-700 uppercase">MSSN Connect</span>
                <span class="block text-xs text-slate-500 dark:text-slate-400">Al-Qalam University Katsina</span>
            </span>
        </a>
        <button type="button" class="portal-theme-toggle inline-flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200" data-theme-toggle aria-label="Toggle theme">
            <i class="fa-regular fa-moon"></i>
        </button>
    </div>

    <div class="portal-card p-6 sm:p-8">
        <div class="text-center">
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">New Member Registration</p>
            <h2 class="mt-3 text-3xl font-bold text-slate-950 dark:text-white">Create your portal account.</h2>
            <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">OTP-ready, email-verification-ready, and secure by default.</p>
        </div>

        <?php if ($error): ?>
            <div class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-200">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="mt-6 grid gap-4 md:grid-cols-2">
            <?= portal_csrf_field() ?>
            <div class="md:col-span-2">
                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Full Name</label>
                <input type="text" name="name" placeholder="Enter your full name" required class="portal-input">
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Registration Number</label>
                <input type="text" name="reg_no" placeholder="AUK/CSC/23/0001" required class="portal-input uppercase tracking-[0.14em]">
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Password</label>
                <input type="password" name="password" placeholder="Create a strong password" required class="portal-input">
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Department</label>
                <input type="text" name="department" placeholder="Department (optional)" class="portal-input">
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Level</label>
                <input type="text" name="level" placeholder="100L, 200L, PG..." class="portal-input">
            </div>

            <div class="md:col-span-2 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-4 text-sm text-slate-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-slate-200">
                <span>By registering, you agree to the portal terms and community guidelines.</span>
                <span class="font-semibold text-emerald-700 dark:text-emerald-300">Email verification ready</span>
            </div>

            <div class="md:col-span-2">
                <button name="register" class="portal-btn-primary w-full px-5 py-3 text-sm font-semibold">Register</button>
            </div>
        </form>

        <div class="mt-6 flex items-center justify-between gap-3 text-sm text-slate-500 dark:text-slate-400">
            <span>Already have an account?</span>
            <a href="login.php" class="font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-300">Login</a>
        </div>
        <div class="mt-2 text-center text-sm">
            <a href="<?= e(portal_site_path('public/index.php')) ?>" class="font-semibold text-slate-500 hover:text-emerald-700 dark:text-slate-400">Back to homepage</a>
        </div>
    </div>
</div>
<?php
portal_render_auth_page_end();
