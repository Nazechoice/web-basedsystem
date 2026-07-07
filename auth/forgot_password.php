<?php

require_once __DIR__ . '/../includes/ui.php';

$error = '';
$success = '';

if (isset($_POST['reset'])) {
    portal_require_csrf();
    $regNo = portal_normalize_reg_no($_POST['reg_no'] ?? '');

    if ($regNo === '' || filter_var($regNo, FILTER_VALIDATE_EMAIL) || !portal_is_valid_reg_no($regNo)) {
        $error = 'Please enter a valid registration number.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE reg_no = ? LIMIT 1");
        $stmt->bind_param('s', $regNo);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user) {
            $error = 'We could not find a matching account.';
        } else {
            $newpass = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 8);
            $hash = password_hash($newpass, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE users SET password = ? WHERE reg_no = ?");
            $update->bind_param('ss', $hash, $regNo);
            $update->execute();
            $update->close();

            portal_log_audit($conn, 'auth.password_reset', 'user', (int) $user['id'], 'Password reset initiated through reg number flow.');
            $success = 'Password reset complete. Temporary password: ' . $newpass . '. Change it immediately after login.';
        }
    }
}

portal_render_auth_page_start(
    'Reset password',
    'Forgot password workflow',
    'Enter your registration number to generate a temporary password and continue into the portal.'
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
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-700">Recovery Center</p>
            <h2 class="mt-3 text-3xl font-bold text-slate-950 dark:text-white">Reset your password.</h2>
            <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">OTP and email verification can be wired in later without changing the interface.</p>
        </div>

        <?php if ($success !== ''): ?>
            <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-200">
                <?= e($success) ?>
            </div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-200">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="mt-6 space-y-4">
            <?= portal_csrf_field() ?>
            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Registration Number</label>
                <input type="text" name="reg_no" class="portal-input uppercase tracking-[0.14em]" placeholder="AUK/CSC/23/0001" required>
            </div>
            <button type="submit" name="reset" class="portal-btn-primary w-full px-5 py-3 text-sm font-semibold">Reset Password</button>
        </form>

        <div class="mt-6 flex items-center justify-between gap-3 text-sm text-slate-500 dark:text-slate-400">
            <a href="login.php" class="font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-300">Back to login</a>
            <span>Security token enabled</span>
        </div>
    </div>
</div>
<?php
portal_render_auth_page_end();
