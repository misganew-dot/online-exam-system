<?php
declare(strict_types=1);

$pageScripts = $pageScripts ?? [];
?>
        </div>
    </main>

    <footer class="site-footer no-print">
        <div class="container footer-inner">
            <p>&copy; <?= e(date('Y')) ?> Online Examination Management System. All rights reserved.</p>
            <p class="footer-note">IP II Project — PHP, MySQL, HTML5, CSS3 &amp; JavaScript</p>
        </div>
    </footer>

    <?php foreach ($pageScripts as $scriptPath): ?>
        <script src="<?= e(BASE_URL . $scriptPath) ?>"></script>
    <?php endforeach; ?>
</body>
</html>