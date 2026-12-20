<?php // Top of a policy page. Needs $page_title.
require_once __DIR__ . '/header.php'; ?>

<section class="section">
    <div class="container container-text">
        <h1 class="section-title"><?php echo e($page_title); ?></h1>
        <div class="card policy">
            <p class="updated">Last updated: <?php echo e(LAST_UPDATED); ?></p>
