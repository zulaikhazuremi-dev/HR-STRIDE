
<?php

// ========================================
// HR STRIDE - HEADER CONFIGURATION
// ========================================

require_once __DIR__ . '/functions.php';

// Default page title
$pageTitle = $pageTitle ?? 'HR STRIDE';

// Find the project's URL path relative to the web server document root.
$baseUrl = stride_base_url();

// Default page-specific CSS
$pageCSS = $pageCSS ?? [];

?>

<!DOCTYPE html>
<html lang="ms">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <link rel="icon"
          type="image/png"
          href="<?= $baseUrl ?>/assets/images/logo-stride.png">

    <title>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
        | HR STRIDE
    </title>


    <!-- ==================================
         BOOTSTRAP 5.3.3
    =================================== -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- ==================================
         BOOTSTRAP ICONS
    =================================== -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >


    <!-- ==================================
         HR STRIDE DESIGN SYSTEM
    =================================== -->

    <link rel="stylesheet"
          href="<?= $baseUrl ?>/assets/css/variables.css">

    <link rel="stylesheet"
          href="<?= $baseUrl ?>/assets/css/global.css">

    <link rel="stylesheet"
          href="<?= $baseUrl ?>/assets/css/layout.css">

    <link rel="stylesheet"
          href="<?= $baseUrl ?>/assets/css/components.css">

    <link rel="stylesheet"
          href="<?= $baseUrl ?>/assets/css/responsive.css">


    <!-- ==================================
         PAGE SPECIFIC CSS
    =================================== -->

    <!-- <?php foreach ($pageCSS as $css): ?>

        <link rel="stylesheet"
              href="<?= $baseUrl ?>/assets/css/<?= htmlspecialchars(basename($css), ENT_QUOTES, 'UTF-8') ?>">

    <?php endforeach; ?> -->


<!-- PAGE SPECIFIC CSS -->
<?php foreach ($pageCSS as $css): ?>

    <?php
    $cssPath = strpos($css, '/') !== false
        ? $css
        : 'assets/css/' . $css;
    ?>

    <link rel="stylesheet"
          href="<?= $baseUrl ?>/<?= htmlspecialchars($cssPath, ENT_QUOTES, 'UTF-8') ?>">

<?php endforeach; ?>



</head>

<body>

