
<?php

// Default page-specific JavaScript
$pageJS = $pageJS ?? [];

?>

<!-- Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- HR STRIDE Layout JavaScript -->
<script src="<?= $baseUrl ?>/assets/js/layout.js"></script>


<!-- Page Specific JavaScript -->
<?php foreach ($pageJS as $js): ?>

    <?php
    $jsPath = strpos($js, '/') !== false
        ? $js
        : 'assets/js/' . $js;
    ?>

    <script src="<?= $baseUrl ?>/<?= htmlspecialchars($jsPath, ENT_QUOTES, 'UTF-8') ?>"></script>

<?php endforeach; ?>


</body>
</html>
