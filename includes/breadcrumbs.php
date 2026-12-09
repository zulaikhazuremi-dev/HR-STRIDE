
<?php

// Default breadcrumb items
$breadcrumbs = $breadcrumbs ?? [];

?>

<!-- HR STRIDE BREADCRUMBS -->

<?php if (!empty($breadcrumbs)): ?>

    <nav aria-label="breadcrumb" class="mb-3">

        <ol class="breadcrumb">

            <!-- Dashboard -->
            <li class="breadcrumb-item">

                <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/modules/dashboard/index.php">
                    <i class="bi bi-house"></i>
                    Dashboard
                </a>

            </li>


            <!-- Dynamic Breadcrumbs -->
            <?php foreach ($breadcrumbs as $index => $item): ?>

                <?php
                $isLast = ($index === array_key_last($breadcrumbs));

                $label = $item['label'] ?? '';
                $url = $item['url'] ?? null;
                ?>

                <?php if ($isLast): ?>

                    <li class="breadcrumb-item active"
                        aria-current="page">

                        <?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?>

                    </li>

                <?php elseif (!empty($url)): ?>

                    <li class="breadcrumb-item">

                        <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>">

                            <?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?>

                        </a>

                    </li>

                <?php else: ?>

                    <li class="breadcrumb-item">

                        <?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?>

                    </li>

                <?php endif; ?>

            <?php endforeach; ?>

        </ol>

    </nav>

<?php endif; ?>
