<?php

require_once __DIR__ . '/../includes/ui.php';

$error = '';
$registeredMessage = $_SESSION['registration_success'] ?? '';
unset($_SESSION['registration_success']);
$redirectTarget = trim((string) ($_GET['redirect'] ?? '../user/dashboard.php'));

if (isset($_SESSION['user'])) {
    if (portal_is_admin()) {
        header('Location: ../admin/dashboard.php');
    } else {
        header('Location: ' . $redirectTarget);
    }
    exit();
}

if (isset($_POST['login'])) {
    portal_require_csrf();

    $regNo = portal_normalize_reg_no($_POST['reg_no'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $redirectTarget = trim((string) ($_POST['redirect'] ?? '../user/dashboard.php'));

    if ($regNo === '' || filter_var($regNo, FILTER_VALIDATE_EMAIL) || !portal_is_valid_reg_no($regNo)) {
        $error = 'Please enter a valid registration number.';
    } else {
        $stmt = $conn->prepare("
            SELECT id, name, reg_no, email, role, department, level, bio, skills, social_links, profile_image, password
            FROM users
            WHERE reg_no = ?
            LIMIT 1
        ");
        $stmt->bind_param('s', $regNo);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            $user['role'] = portal_normalize_role($user['role'] ?? '');
            unset($user['password']);
            session_regenerate_id(true);
            $_SESSION['user'] = $user;

            $updateLoginStmt = $conn->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?");
            $updateLoginStmt->bind_param('i', $user['id']);
            $updateLoginStmt->execute();
            $updateLoginStmt->close();

            portal_log_audit($conn, 'auth.login', 'user', (int) $user['id'], 'User logged into the portal.', ['role' => $user['role']]);

            if (portal_normalize_role($user['role'] ?? '') === 'admin') {
                header('Location: ../admin/dashboard.php');
                exit();
            }

            if ($redirectTarget === '' || str_contains($redirectTarget, 'http://') || str_contains($redirectTarget, 'https://')) {
                $redirectTarget = '../user/dashboard.php';
            }
            header('Location: ' . $redirectTarget);
            exit();
        }

        $error = 'Invalid registration number or password.';
    }
}

portal_render_auth_page_start(
    'Welcome back',
    'Secure member access',
    'Log in to access announcements, events, notifications, resources, and your MSSN member profile.'
);
?>
<div class="w-full max-w-xl p-2 sm:p-4">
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
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">Member Login</p>
            <h2 class="mt-3 text-3xl font-bold text-slate-950 dark:text-white">Welcome back, member.</h2>
            <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">Use your registration number and password to continue into the portal.</p>
        </div>

        <?php if ($registeredMessage): ?>
            <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-200">
                <?= e($registeredMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-200">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="mt-6 space-y-4">
            <?= portal_csrf_field() ?>
            <input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>">
            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Registration Number</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-slate-400"><i class="fa-solid fa-id-card text-sm"></i></span>
                    <input type="text" name="reg_no" required placeholder="AUK/CSC/23/0001" class="portal-input pl-11 uppercase tracking-[0.14em]">
                </div>
                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Use your student registration number only.</p>
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Password</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-slate-400"><i class="fa-solid fa-lock text-sm"></i></span>
                    <input type="password" name="password" required placeholder="Enter your password" class="portal-input pl-11">
                </div>
            </div>

            <div class="flex items-center justify-between gap-3 text-sm">
                <label class="inline-flex items-center gap-2 text-slate-600 dark:text-slate-300">
                    <input type="checkbox" name="remember_me" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    Remember me
                </label>
                <a href="forgot_password.php" class="font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-300">Forgot password?</a>
            </div>

            <button type="submit" name="login" class="portal-btn-primary w-full px-5 py-3 text-sm font-semibold">Login</button>
        </form>

        <div class="mt-6 flex items-center justify-between gap-3 text-sm text-slate-500 dark:text-slate-400">
            <span>Need an account?</span>
            <a href="register.php" class="font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-300">Register</a>
        </div>
        <div class="mt-2 text-center text-sm">
            <a href="<?= e(portal_site_path('public/index.php')) ?>" class="font-semibold text-slate-500 hover:text-emerald-700 dark:text-slate-400">Back to homepage</a>
        </div>
    </div>
</div>
<?php
portal_render_auth_page_end();
