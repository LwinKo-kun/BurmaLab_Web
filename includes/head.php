<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/csrf.php';

if (!isset($pageTitle)) {
    $pageTitle = 'Physics Simulations Lab | Interactive Physics Suite';
}
$prefs = user_preferences();
$accentClass = 'accent-' . ($prefs['vector_color'] ?? 'indigo');
$motionClass = !empty($prefs['reduced_motion']) ? 'reduced-motion' : '';
$bodyClass = ($bodyClass ?? 'bg-[#F6F6FF] text-slate-800 antialiased min-h-screen flex flex-col justify-between selection:bg-indigo-500 selection:text-white')
    . ' ' . $accentClass . ' ' . $motionClass;
$htmlClass = $htmlClass ?? '';
$cssVer = @filemtime(__DIR__ . '/../css/lab.css') ?: '2';
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo e($htmlClass); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo e($pageTitle); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/lab.css?v=<?php echo e((string)$cssVer); ?>">
    <script>
        window.BURMALAB_CONFIG = <?php echo json_encode([
            'csrfToken' => csrf_token(),
            'loggedIn'  => !empty($_SESSION['user_id']),
            'prefs'     => $prefs,
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    </script>
</head>
<body class="<?php echo e(trim($bodyClass)); ?>">
