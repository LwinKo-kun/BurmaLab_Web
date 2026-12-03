<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/progress.php';

require_auth();

$user_id    = (int)$_SESSION['user_id'];
$user_stats = get_user_stats($pdo, $user_id);
$prefs      = user_preferences();

$userStmt = $pdo->prepare('SELECT username, email, oauth_provider, created_at FROM users WHERE id = ? LIMIT 1');
$userStmt->execute([$user_id]);
$userRow = $userStmt->fetch();

if (!$userRow) {
    header('Location: /logout');
    exit();
}

$feedback_message = '';
$feedback_type    = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $newUsername = trim((string)($_POST['username'] ?? ''));

        if (mb_strlen($newUsername) < 2 || mb_strlen($newUsername) > 80) {
            $feedback_type    = 'error';
            $feedback_message = 'Display name must be between 2 and 80 characters.';
        } else {
            $upd = $pdo->prepare('UPDATE users SET username = ? WHERE id = ?');
            $upd->execute([$newUsername, $user_id]);
            $_SESSION['username'] = $newUsername;
            $userRow['username']  = $newUsername;
            $feedback_type        = 'success';
            $feedback_message     = 'Display name updated successfully!';
        }
    } elseif ($action === 'save_preferences') {
        $prefs = save_user_preferences([
            'fps_target'      => $_POST['fps_target'] ?? '60',
            'vector_color'    => $_POST['vector_color'] ?? 'indigo',
            'telemetry_theme' => $_POST['telemetry_theme'] ?? 'dark',
            'show_grid'       => isset($_POST['show_grid']),
            'reduced_motion'  => isset($_POST['reduced_motion']),
        ]);
        $feedback_type    = 'success';
        $feedback_message = 'Lab rendering & UI preferences saved!';
    } elseif ($action === 'reset_progress') {
        $confirm = trim((string)($_POST['confirm_reset'] ?? ''));
        if ($confirm !== 'RESET') {
            $feedback_type    = 'error';
            $feedback_message = 'Type RESET in capital letters to confirm clearing your progress.';
        } else {
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM user_progress WHERE user_id = ?')->execute([$user_id]);
            $pdo->prepare('UPDATE user_streaks SET total_xp = 0, current_streak = 1 WHERE user_id = ?')->execute([$user_id]);
            $pdo->commit();
            $user_stats       = get_user_stats($pdo, $user_id);
            $feedback_type    = 'success';
            $feedback_message = 'All completed labs, chapters, and XP have been reset.';
        }
    }
}

$joinedDate = !empty($userRow['created_at'])
    ? date('M j, Y', strtotime((string)$userRow['created_at']))
    : 'Active Student';

$pageTitle = 'Account Settings - Physics Simulations Lab';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/nav.php';
?>

<main class="w-full max-w-[1140px] mx-auto px-4 sm:px-8 py-8 sm:py-10 flex-grow space-y-8">
    <!-- Header Banner -->
    <div class="bg-white p-6 sm:p-10 rounded-3xl border border-[#CEB5EF]/40 shadow-xl shadow-indigo-100/40 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <span class="inline-block bg-indigo-50 text-indigo-600 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider border border-indigo-200/60 mb-2">Account &amp; Lab Controls</span>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900">Settings &amp; Preferences</h1>
            <p class="text-slate-500 text-sm mt-1">Customize simulation frame rate, visual contrast, Google account details, and progress data.</p>
        </div>
        <div class="flex items-center gap-3 bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl">
            <div class="w-10 h-10 bg-indigo-600 text-white font-black rounded-xl flex items-center justify-center text-sm shadow-md">
                <?php echo e(strtoupper(substr((string)$userRow['username'], 0, 1))); ?>
            </div>
            <div>
                <div class="flex items-center gap-1.5">
                    <p class="text-[11px] text-slate-400 font-mono">#BL-<?php echo e(str_pad((string)$user_id, 5, '0', STR_PAD_LEFT)); ?></p>
                    <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold px-2 py-0.5 rounded-full">
                        Google Verified
                    </span>
                </div>
                <p class="text-sm font-bold text-slate-900"><?php echo e((string)$userRow['username']); ?></p>
            </div>
        </div>
    </div>

    <?php if ($feedback_message): ?>
        <div role="alert" class="p-4 rounded-2xl border text-sm font-bold flex items-center gap-2.5 <?php echo $feedback_type === 'error'
            ? 'bg-rose-50 border-rose-200 text-rose-700'
            : 'bg-emerald-50 border-emerald-200 text-emerald-800'; ?>">
            <span><?php echo $feedback_type === 'error' ? '⚠' : '✓'; ?></span>
            <span><?php echo e($feedback_message); ?></span>
        </div>
    <?php endif; ?>

    <!-- Gamification Summary -->
    <div class="p-6 bg-white border border-[#CEB5EF]/40 rounded-3xl shadow-sm space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-xs font-mono font-bold uppercase text-indigo-600 tracking-wider">Learning Summary</h2>
            <a href="/progress" class="text-xs font-bold text-indigo-600 hover:underline">Full Progress Report &rarr;</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 text-center">
            <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200/70">
                <p class="text-xs text-slate-500 font-bold">Total XP</p>
                <p class="text-xl font-black text-violet-600 mt-1"><?php echo (int)$user_stats['xp']; ?></p>
            </div>
            <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200/70">
                <p class="text-xs text-slate-500 font-bold">Streak</p>
                <p class="text-xl font-black text-orange-500 mt-1"><?php echo (int)$user_stats['streak']; ?>d</p>
            </div>
            <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200/70">
                <p class="text-xs text-slate-500 font-bold">Labs Done</p>
                <p class="text-xl font-black text-emerald-600 mt-1"><?php echo (int)$user_stats['completed_labs']; ?></p>
            </div>
            <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200/70">
                <p class="text-xs text-slate-500 font-bold">Chapters Read</p>
                <p class="text-xl font-black text-indigo-600 mt-1"><?php echo (int)$user_stats['completed_chapters']; ?></p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- 1. Lab Simulation & UI Preferences -->
        <section class="bg-white p-6 sm:p-8 rounded-3xl border border-[#CEB5EF]/40 shadow-sm space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Lab Engine &amp; Display Preferences</h2>
                <p class="text-xs text-slate-500 mt-0.5">Customize simulation frame rate, telemetry theme, and visual accents.</p>
            </div>

            <form method="POST" class="space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_preferences">

                <div>
                    <label for="fps_target" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-1.5">Canvas Frame Target</label>
                    <select id="fps_target" name="fps_target" class="w-full min-h-[44px] bg-slate-50 border border-slate-200 focus:border-indigo-500 focus:bg-white rounded-2xl px-4 py-2.5 text-slate-800 text-sm font-semibold">
                        <option value="60" <?php echo $prefs['fps_target'] === '60' ? 'selected' : ''; ?>>60 FPS (Smooth / Desktop)</option>
                        <option value="30" <?php echo $prefs['fps_target'] === '30' ? 'selected' : ''; ?>>30 FPS (Battery Saver / Mobile)</option>
                    </select>
                </div>

                <div>
                    <label for="vector_color" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-1.5">Control &amp; Slider Accent</label>
                    <select id="vector_color" name="vector_color" class="w-full min-h-[44px] bg-slate-50 border border-slate-200 focus:border-indigo-500 focus:bg-white rounded-2xl px-4 py-2.5 text-slate-800 text-sm font-semibold">
                        <option value="indigo" <?php echo $prefs['vector_color'] === 'indigo' ? 'selected' : ''; ?>>Indigo (Standard)</option>
                        <option value="emerald" <?php echo $prefs['vector_color'] === 'emerald' ? 'selected' : ''; ?>>High-Contrast Emerald</option>
                        <option value="amber" <?php echo $prefs['vector_color'] === 'amber' ? 'selected' : ''; ?>>Warm Amber</option>
                    </select>
                </div>

                <div>
                    <label for="telemetry_theme" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-1.5">Telemetry Readout Theme</label>
                    <select id="telemetry_theme" name="telemetry_theme" class="w-full min-h-[44px] bg-slate-50 border border-slate-200 focus:border-indigo-500 focus:bg-white rounded-2xl px-4 py-2.5 text-slate-800 text-sm font-semibold">
                        <option value="dark" <?php echo $prefs['telemetry_theme'] === 'dark' ? 'selected' : ''; ?>>Dark Instrument Console</option>
                        <option value="light" <?php echo $prefs['telemetry_theme'] === 'light' ? 'selected' : ''; ?>>Clean Light Card</option>
                    </select>
                </div>

                <label class="flex items-center justify-between gap-3 py-2 cursor-pointer min-h-[44px]">
                    <span class="text-sm font-semibold text-slate-700">Show Canvas Alignment Guides</span>
                    <input type="checkbox" name="show_grid" class="w-5 h-5 accent-indigo-600 rounded" <?php echo !empty($prefs['show_grid']) ? 'checked' : ''; ?>>
                </label>

                <label class="flex items-center justify-between gap-3 py-2 cursor-pointer min-h-[44px]">
                    <span class="text-sm font-semibold text-slate-700">Reduced UI Motion</span>
                    <input type="checkbox" name="reduced_motion" class="w-5 h-5 accent-indigo-600 rounded" <?php echo !empty($prefs['reduced_motion']) ? 'checked' : ''; ?>>
                </label>

                <button type="submit" class="w-full min-h-[46px] py-3 rounded-2xl bg-indigo-600 text-white text-sm font-extrabold hover:bg-indigo-700 transition shadow-lg shadow-indigo-200 active:scale-[0.99]">
                    Save Preferences
                </button>
            </form>
        </section>

        <!-- 2. Student Profile -->
        <section class="bg-white p-6 sm:p-8 rounded-3xl border border-[#CEB5EF]/40 shadow-sm space-y-5 flex flex-col justify-between">
            <div class="space-y-5">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">Student Profile</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Your email is verified via Google Sign-In. You can update your display name below.</p>
                </div>

                <form method="POST" class="space-y-4">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="update_profile">

                    <div>
                        <label for="username" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-1.5">Display Name</label>
                        <input type="text" id="username" name="username" required minlength="2" maxlength="80"
                               value="<?php echo e((string)$userRow['username']); ?>"
                               class="w-full min-h-[44px] bg-slate-50 border border-slate-200 focus:border-indigo-500 focus:bg-white rounded-2xl px-4 py-2.5 text-slate-800 text-sm font-medium">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="email" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500">Email Address</label>
                            <span class="text-[11px] font-semibold text-emerald-700">✓ Verified via Google</span>
                        </div>
                        <input type="email" id="email" readonly
                               value="<?php echo e((string)$userRow['email']); ?>"
                               class="w-full min-h-[44px] rounded-2xl px-4 py-2.5 text-sm font-medium border bg-slate-100 border-slate-200 text-slate-500 cursor-not-allowed">
                    </div>

                    <button type="submit" class="w-full min-h-[46px] py-3 rounded-2xl bg-slate-900 text-white text-sm font-extrabold hover:bg-indigo-600 transition active:scale-[0.99]">
                        Update Display Name
                    </button>
                </form>
            </div>
        </section>

        <!-- 3. Connected Google Account -->
        <section class="bg-white p-6 sm:p-8 rounded-3xl border border-[#CEB5EF]/40 shadow-sm space-y-5 flex flex-col justify-between">
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">Authentication &amp; Security</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Your account is protected by Google OAuth 2.0—no password is stored on our servers.</p>
                </div>

                <div class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200/70 flex items-center gap-3.5">
                    <span class="w-10 h-10 rounded-xl bg-white border border-indigo-100 flex items-center justify-center shrink-0 shadow-sm">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.49 12.275c0-.85-.075-1.675-.215-2.475H12v4.685h6.445c-.28 1.495-1.125 2.765-2.395 3.615v3.005h3.875c2.265-2.085 3.565-5.155 3.565-8.83z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.955-1.075 7.94-2.91l-3.875-3.005c-1.075.72-2.45 1.15-4.065 1.15-3.125 0-5.77-2.11-6.715-4.945H1.28v3.1C3.255 21.31 7.31 24 12 24z"/>
                            <path fill="#FBBC05" d="M5.285 14.29c-.24-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29v-3.1H1.28C.465 8.235 0 10.065 0 12s.465 3.765 1.28 5.39l4.005-3.1z"/>
                            <path fill="#EA4335" d="M12 4.765c1.76 0 3.34.605 4.585 1.795l3.435-3.435C17.95 1.19 15.235 0 12 0 7.31 0 3.255 2.69 1.28 6.61l4.005 3.1C6.23 6.875 8.875 4.765 12 4.765z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-extrabold text-indigo-950">Connected with Google</p>
                        <p class="text-xs text-indigo-800/80 truncate"><?php echo e((string)$userRow['email']); ?></p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/70">
                        <p class="text-slate-400 font-mono uppercase text-[10px]">Member Since</p>
                        <p class="font-bold text-slate-800 mt-0.5"><?php echo e($joinedDate); ?></p>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/70">
                        <p class="text-slate-400 font-mono uppercase text-[10px]">Sign-In Method</p>
                        <p class="font-bold text-slate-800 mt-0.5">OAuth 2.0 (SSO)</p>
                    </div>
                </div>
            </div>

            <a href="/logout" class="w-full min-h-[46px] py-3 rounded-2xl bg-slate-100 hover:bg-rose-50 text-slate-700 hover:text-rose-600 border border-slate-200 hover:border-rose-200 text-sm font-extrabold transition flex items-center justify-center">
                Sign Out of Current Session
            </a>
        </section>

        <!-- 4. Reset Progress Data -->
        <section class="bg-white p-6 sm:p-8 rounded-3xl border border-rose-200/70 shadow-sm space-y-5 flex flex-col justify-between">
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-rose-700">Reset Course Progress</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Clear all completed labs, read chapters, and earned XP to start fresh.</p>
                </div>

                <form method="POST" class="space-y-4">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="reset_progress">

                    <div>
                        <label for="confirm_reset" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-1.5">Type RESET to confirm</label>
                        <input type="text" id="confirm_reset" name="confirm_reset" required pattern="RESET" placeholder="RESET"
                               class="w-full min-h-[44px] bg-rose-50/40 border border-rose-200 focus:border-rose-500 focus:bg-white rounded-2xl px-4 py-2.5 text-slate-800 text-sm font-mono">
                    </div>

                    <button type="submit" class="w-full min-h-[46px] py-3 rounded-2xl bg-rose-600 text-white text-sm font-extrabold hover:bg-rose-700 transition">
                        Reset All Progress
                    </button>
                </form>
            </div>
        </section>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>