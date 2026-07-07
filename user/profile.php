<?php

require_once __DIR__ . '/bootstrap.php';

portal_refresh_session_user($conn);
$user = portal_current_user() ?? [];
$success = '';
$error = '';
$socialLinks = portal_decode_social_links($user['social_links'] ?? '');

$completionFields = ['name', 'department', 'level', 'bio', 'skills', 'profile_image'];
$completionFilled = 0;
foreach ($completionFields as $field) {
    if (!empty($user[$field])) {
        $completionFilled++;
    }
}
$profileCompletion = (int) round(($completionFilled / count($completionFields)) * 100);

if (isset($_POST['update'])) {
    portal_require_csrf();

    $name = trim((string) ($_POST['name'] ?? ''));
    $department = trim((string) ($_POST['department'] ?? ''));
    $level = trim((string) ($_POST['level'] ?? ''));
    $bio = trim((string) ($_POST['bio'] ?? ''));
    $skills = trim((string) ($_POST['skills'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $socialLinksJson = portal_social_links_from_request();
    $profileImage = $user['profile_image'] ?? null;

    if ($name === '') {
        $error = 'Name cannot be empty.';
    } elseif ($password !== '' && strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        if (!empty($_FILES['profile_image']['name'])) {
            $upload = portal_store_upload('profile_image', [
                'prefix' => 'profile',
                'directory' => portal_uploads_directory(),
                'max_bytes' => 3 * 1024 * 1024,
                'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp'],
                'allowed_mime_prefixes' => ['image/'],
            ]);

            if (!$upload['ok']) {
                $error = (string) $upload['error'];
            } else {
                if (!empty($profileImage)) {
                    portal_delete_uploaded_file($profileImage);
                }
                $profileImage = $upload['filename'];
            }
        }

        if ($error === '') {
            $query = "
                UPDATE users
                SET name = ?, department = ?, level = ?, bio = ?, skills = ?, social_links = ?, profile_image = ?
            ";
            $params = [$name, $department !== '' ? $department : null, $level !== '' ? $level : null, $bio !== '' ? $bio : null, $skills !== '' ? $skills : null, $socialLinksJson, $profileImage];
            $types = 'sssssss';

            if ($password !== '') {
                $query .= ", password = ?";
                $params[] = password_hash($password, PASSWORD_DEFAULT);
                $types .= 's';
            }

            $query .= " WHERE id = ?";
            $params[] = (int) $user['id'];
            $types .= 'i';

            $stmt = $conn->prepare($query);
            $stmt->bind_param($types, ...$params);

            if ($stmt->execute()) {
                $success = 'Profile updated successfully.';
                portal_log_audit($conn, 'profile.update', 'user', (int) $user['id'], 'Updated profile details.', ['department' => $department, 'level' => $level]);
                portal_refresh_session_user($conn);
                $user = portal_current_user() ?? [];
                $socialLinks = portal_decode_social_links($user['social_links'] ?? '');
                $completionFilled = 0;
                foreach ($completionFields as $field) {
                    if (!empty($user[$field])) {
                        $completionFilled++;
                    }
                }
                $profileCompletion = (int) round(($completionFilled / count($completionFields)) * 100);
            } else {
                $error = 'We could not save your changes right now.';
            }
            $stmt->close();
        }
    }
}

user_page_start('Profile', 'profile', 'Update your account details, profile image, academic details, interests, and social links securely.');
?>
<section class="grid gap-6 xl:grid-cols-[0.85fr,1.15fr]">
    <article class="portal-card overflow-hidden">
        <div class="portal-soft-gradient p-7 text-white">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-100">Member profile</p>
                    <h2 class="mt-2 text-3xl font-bold leading-tight"><?= e($user['name'] ?? 'Member Profile') ?></h2>
                    <p class="mt-3 text-sm text-emerald-50/85"><?= e($user['reg_no'] ?? 'Reg no not available') ?></p>
                </div>
                <span class="portal-badge border-0 bg-white/10 text-emerald-50"><?= e($profileCompletion) ?>% complete</span>
            </div>

            <div class="mt-6 flex items-center gap-4">
                <div class="flex h-24 w-24 items-center justify-center overflow-hidden rounded-[1.75rem] bg-white/10">
                    <?php if (!empty($user['profile_image'])): ?>
                        <img src="<?= e(portal_upload_url((string) $user['profile_image'])) ?>" alt="<?= e($user['name'] ?? 'Profile image') ?>" class="h-full w-full object-cover">
                    <?php else: ?>
                        <span class="text-3xl font-bold text-emerald-200"><?= e(strtoupper(substr((string) ($user['name'] ?? 'M'), 0, 1))) ?></span>
                    <?php endif; ?>
                </div>
                <div class="space-y-2 text-sm text-emerald-50/85">
                    <p><span class="font-semibold text-white">Department:</span> <?= e($user['department'] ?? 'Not added') ?></p>
                    <p><span class="font-semibold text-white">Level:</span> <?= e($user['level'] ?? 'Not added') ?></p>
                    <p><span class="font-semibold text-white">Skills:</span> <?= e($user['skills'] ?? 'Not added') ?></p>
                </div>
            </div>
        </div>

        <div class="grid gap-4 p-7 sm:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Profile completion</p>
                <p class="mt-2 text-2xl font-bold text-slate-900"><?= e($profileCompletion) ?>%</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Status</p>
                <p class="mt-2 text-lg font-semibold text-slate-900">Active member</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Bio</p>
                <p class="mt-2 text-sm leading-7 text-slate-600"><?= e($user['bio'] ?: 'No bio added yet.') ?></p>
            </div>
        </div>
    </article>

    <article class="portal-card p-7">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Edit profile</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-900">Keep your member record current</h2>
            </div>
            <span class="portal-badge portal-badge-gold">Secure form</span>
        </div>

        <?php if ($success !== ''): ?>
            <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><?= e($success) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="mt-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="mt-6 grid gap-5 md:grid-cols-2">
            <?= portal_csrf_field() ?>
            <div class="md:col-span-2">
                <label class="mb-2 block text-sm font-medium text-slate-700">Profile Image</label>
                <input type="file" name="profile_image" accept=".jpg,.jpeg,.png,.webp" class="portal-input">
            </div>
            <div class="md:col-span-2">
                <label class="mb-2 block text-sm font-medium text-slate-700">Name</label>
                <input type="text" name="name" value="<?= e($user['name'] ?? '') ?>" class="portal-input">
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">Reg No</label>
                <input type="text" value="<?= e($user['reg_no'] ?? '') ?>" disabled class="portal-input bg-slate-100 text-slate-500">
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">Department</label>
                <input type="text" name="department" value="<?= e($user['department'] ?? '') ?>" class="portal-input">
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">Level</label>
                <input type="text" name="level" value="<?= e($user['level'] ?? '') ?>" placeholder="100L, 200L, PG..." class="portal-input">
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">Skills / Interests</label>
                <input type="text" name="skills" value="<?= e($user['skills'] ?? '') ?>" placeholder="Writing, design, teaching..." class="portal-input">
            </div>
            <div class="md:col-span-2">
                <label class="mb-2 block text-sm font-medium text-slate-700">Bio</label>
                <textarea name="bio" rows="4" class="portal-textarea"><?= e($user['bio'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">X / Twitter Link</label>
                <input type="url" name="social_x" value="<?= e($socialLinks['x'] ?? '') ?>" class="portal-input">
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">LinkedIn Link</label>
                <input type="url" name="social_linkedin" value="<?= e($socialLinks['linkedin'] ?? '') ?>" class="portal-input">
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">Instagram Link</label>
                <input type="url" name="social_instagram" value="<?= e($socialLinks['instagram'] ?? '') ?>" class="portal-input">
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">Website Link</label>
                <input type="url" name="social_website" value="<?= e($socialLinks['website'] ?? '') ?>" class="portal-input">
            </div>
            <div class="md:col-span-2">
                <label class="mb-2 block text-sm font-medium text-slate-700">New Password</label>
                <input type="password" name="password" class="portal-input">
                <p class="mt-2 text-sm text-slate-500">Leave blank if you want to keep your current password.</p>
            </div>
            <div class="md:col-span-2">
                <button name="update" class="portal-btn-primary px-6 py-3 text-sm font-semibold">Save changes</button>
            </div>
        </form>
    </article>
</section>
<?php user_page_end(); ?>
