<main class="notfound-wrap">
    <div class="notfound-box">
        <div class="notfound-code">404</div>
        <p class="notfound-desc">
            <?php echo htmlspecialchars($t['404_desc'] ?? 'Page not found.'); ?>
        </p>
        <a href="<?php echo $base; ?>/" class="btn btn-primary btn-sm">
            ← <?php echo htmlspecialchars($t['404_back'] ?? 'Back to Home'); ?>
        </a>
    </div>
</main>
