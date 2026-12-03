<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_auth();
require_once __DIR__ . '/includes/curriculum.php';
require_once __DIR__ . '/includes/progress.php';

$userId    = (int)$_SESSION['user_id'];
$stats     = get_user_stats($pdo, $userId);
$completed = get_completed_map($pdo, $userId);

$totalLabs     = count($activeLabs);
$totalChapters = 0;
foreach ($curriculum as $sec) {
    $totalChapters += count($sec['items']);
}

$labPct     = $totalLabs > 0 ? (int)round(($stats['completed_labs'] / $totalLabs) * 100) : 0;
$chapterPct = $totalChapters > 0 ? (int)round(($stats['completed_chapters'] / $totalChapters) * 100) : 0;

$pageTitle = 'Learning Progress - Physics Simulations Lab';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/nav.php';
?>

<main class="w-full max-w-[1440px] mx-auto px-4 sm:px-10 lg:px-16 py-8 space-y-8 flex-grow">
    <div class="bg-white p-6 sm:p-10 rounded-3xl border border-[#CEB5EF]/45 shadow-xl shadow-indigo-100/30 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
        <div class="space-y-2">
            <span class="inline-block bg-indigo-50 text-indigo-600 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider border border-indigo-200/60">Student Analytics</span>
            <h1 class="text-2xl sm:text-4xl font-black text-slate-900">Your Physics <span class="bg-gradient-to-r from-indigo-600 to-violet-600 bg-clip-text text-transparent">Progress</span></h1>
            <p class="text-slate-500 text-sm sm:text-base">Track completed simulations (+50 XP) and theory chapters (+20 XP) across Grades 10–12.</p>
        </div>
        <a href="/lab/" class="w-full sm:w-auto text-center px-6 py-3.5 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm shadow-lg shadow-indigo-200 transition">Continue Labs &rarr;</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-6 rounded-2xl border border-[#CEB5EF]/40 shadow-sm">
            <p class="text-xs font-mono font-bold uppercase text-slate-400">Total XP</p>
            <p class="text-3xl font-black text-violet-600 mt-1"><?php echo (int)$stats['xp']; ?> XP</p>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-[#CEB5EF]/40 shadow-sm">
            <p class="text-xs font-mono font-bold uppercase text-slate-400">Active Streak</p>
            <p class="text-3xl font-black text-orange-500 mt-1"><?php echo (int)$stats['streak']; ?> Days</p>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-[#CEB5EF]/40 shadow-sm">
            <p class="text-xs font-mono font-bold uppercase text-slate-400">Labs Completed</p>
            <p class="text-3xl font-black text-emerald-600 mt-1"><?php echo (int)$stats['completed_labs']; ?> / <?php echo $totalLabs; ?></p>
            <div class="w-full bg-slate-100 rounded-full h-2 mt-3">
                <div class="bg-emerald-500 h-2 rounded-full" style="width: <?php echo $labPct; ?>%"></div>
            </div>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-[#CEB5EF]/40 shadow-sm">
            <p class="text-xs font-mono font-bold uppercase text-slate-400">Chapters Read</p>
            <p class="text-3xl font-black text-indigo-600 mt-1"><?php echo (int)$stats['completed_chapters']; ?> / <?php echo $totalChapters; ?></p>
            <div class="w-full bg-slate-100 rounded-full h-2 mt-3">
                <div class="bg-indigo-600 h-2 rounded-full" style="width: <?php echo $chapterPct; ?>%"></div>
            </div>
        </div>
    </div>

    <section class="bg-white p-6 sm:p-8 rounded-3xl border border-[#CEB5EF]/40 shadow-sm space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Simulation Checklist</h2>
            <span class="text-xs font-mono font-bold text-indigo-600"><?php echo $labPct; ?>% Complete</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            <?php foreach ($activeLabs as $lab):
                $slug = basename($lab['href']);
                $done = isset($completed['lab'][$slug]);
            ?>
                <a href="<?php echo e($lab['href']); ?>" class="p-4 rounded-2xl border <?php echo $done ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 hover:border-indigo-400'; ?> flex items-center justify-between gap-3 transition">
                    <div class="min-w-0">
                        <p class="text-xs font-mono text-slate-400"><?php echo e($lab['badge']); ?></p>
                        <p class="font-bold text-sm text-slate-900 truncate"><?php echo e($lab['title']); ?></p>
                    </div>
                    <span class="text-xs font-extrabold px-2.5 py-1 rounded-lg flex-shrink-0 <?php echo $done ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500'; ?>">
                        <?php echo $done ? '✓ Done' : 'Start'; ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
