<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/progress.php';
require_auth();

function lab_shell_start(string $slug, string $pageTitle, string $badge, string $heading, string $subtitle = ''): void
{
    global $pdo;
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $isDone = $userId ? is_item_completed($pdo, $userId, 'lab', $slug) : false;

    $bodyClass = 'min-h-screen flex flex-col justify-between bg-[#F8F9FA] text-slate-800 antialiased selection:bg-indigo-500 selection:text-white';
    include __DIR__ . '/head.php';
    include __DIR__ . '/nav.php';
    ?>
    <main class="flex-grow w-full max-w-[1140px] mx-auto px-4 sm:px-6 py-6 sm:py-8" data-lab-slug="<?php echo e($slug); ?>">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                    <a href="/lab/" class="text-indigo-600 font-semibold text-xs sm:text-sm hover:text-indigo-800 transition-colors">&larr; All Labs</a>
                    <span class="text-slate-300">•</span>
                    <span class="bg-indigo-50 text-indigo-600 border border-indigo-100 font-bold text-[10px] px-2.5 py-0.5 rounded-md uppercase tracking-wide"><?php echo e($badge); ?></span>
                </div>
                <h1 class="text-xl sm:text-[24px] font-extrabold text-slate-900 tracking-tight"><?php echo e($heading); ?></h1>
                <?php if ($subtitle !== ''): ?>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1"><?php echo e($subtitle); ?></p>
                <?php endif; ?>
            </div>

            <button type="button"
                    id="markLabCompleteBtn"
                    data-slug="<?php echo e($slug); ?>"
                    <?php echo $isDone ? 'disabled' : ''; ?>
                    class="self-start sm:self-center min-h-[42px] px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all flex items-center gap-2 shadow-sm <?php echo $isDone
                        ? 'bg-emerald-100 text-emerald-800 border border-emerald-200 cursor-default'
                        : 'bg-emerald-600 hover:bg-emerald-700 text-white active:scale-95'; ?>">
                <?php echo $isDone ? '✓ Completed (+50 XP)' : '✓ Mark Lab Completed (+50 XP)'; ?>
            </button>
        </div>
    <?php
}

function lab_shell_end(string $scriptSrc): void
{
    $enhancerVer = @filemtime(__DIR__ . '/../js/lab-enhancer.js') ?: '1';
    $cleanPath   = '/' . ltrim((string)strtok($scriptSrc, '?'), '/');
    $scriptVer   = @filemtime(__DIR__ . '/..' . $cleanPath) ?: '1';
    $sep         = str_contains($scriptSrc, '?') ? '&' : '?';
    ?>
    </main>
    <script src="/js/lab-enhancer.js?v=<?php echo e((string)$enhancerVer); ?>"></script>
    <script src="<?php echo e($scriptSrc . $sep . 'v=' . $scriptVer); ?>"></script>
    <?php
    include __DIR__ . '/footer.php';
}