
<?php

// Default page-specific JavaScript
$pageJS = $pageJS ?? [];

?>

<!-- ==================================
     BOOTSTRAP JAVASCRIPT
================================== -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


<!-- ==================================
     HR STRIDE LAYOUT JAVASCRIPT
================================== -->

<script src="<?= $baseUrl ?>/assets/js/layout.js"></script>


<!-- ==================================
     PAGE SPECIFIC JAVASCRIPT
================================== -->

<?php foreach ($pageJS as $js): ?>

    <script src="<?= $baseUrl ?>/assets/js/<?= htmlspecialchars(basename($js), ENT_QUOTES, 'UTF-8') ?>"></script>

<?php endforeach; ?>


</body>
</html>
