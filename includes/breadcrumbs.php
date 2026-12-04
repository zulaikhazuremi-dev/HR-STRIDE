
<?php

// Default breadcrumb items
$breadcrumbs = $breadcrumbs ?? [];

?>

<!-- HR STRIDE BREADCRUMBS -->

<?php if (!empty($breadcrumbs)): ?>

    <nav aria-label="breadcrumb" class="mb-3">

        <ol class="breadcrumb">

            <li class="breadcrumb-item">
                <a href="<?= $baseUrl ?>/modules/dashboard/index.php">
                    <i class="bi bi-house"></i>
                    Dashboard
                </a>
            </li>

            <?php foreach ($breadcrumbs as $index => $item): ?>

                <?php
                $isLast = ($index === array_key_last($breadcrumbs));
                ?>

                <?php if ($isLast): ?>

                    <li class="breadcrumb-item active"
                        aria-current="page">

                        <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>

                    </li>

                <?php else: ?>

                    <li class="breadcrumb-item">

                        <a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>">

                            <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>

                        </a>

                    </li>

                <?php endif; ?>

            <?php endforeach; ?>

        </ol>

    </nav>

<?php endif; ?>
