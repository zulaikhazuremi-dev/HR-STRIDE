
<?php

/**
 * ==========================================
 * HR STRIDE - SHARED PHP FUNCTIONS
 * ==========================================
 */


/**
 * 1. Escape HTML output
 * Digunakan untuk mengelakkan XSS.
 */
function stride_escape($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


/**
 * 2. Format tarikh
 * Contoh: 2026-12-04 menjadi 04/12/2026
 */
function stride_format_date($date, $format = 'd/m/Y')
{
    if (empty($date)) {
        return '-';
    }

    try {
        return (new DateTime($date))->format($format);
    } catch (Exception $e) {
        return '-';
    }
}


/**
 * 3. Format mata wang Ringgit Malaysia
 * Contoh: 1500 menjadi RM 1,500.00
 */
function stride_format_currency($amount)
{
    if (!is_numeric($amount)) {
        return 'RM 0.00';
    }

    return 'RM ' . number_format((float) $amount, 2);
}


/**
 * 4. Paparkan status sebagai badge
 */
function stride_status_badge($status)
{
    $statuses = [
        'active' => [
            'label' => 'Aktif',
            'class' => 'success'
        ],
        'inactive' => [
            'label' => 'Tidak Aktif',
            'class' => 'secondary'
        ],
        'pending' => [
            'label' => 'Menunggu',
            'class' => 'warning'
        ],
        'approved' => [
            'label' => 'Diluluskan',
            'class' => 'success'
        ],
        'rejected' => [
            'label' => 'Ditolak',
            'class' => 'danger'
        ]
    ];

    $key = strtolower(trim((string) $status));

    $badge = $statuses[$key] ?? [
        'label' => $status,
        'class' => 'secondary'
    ];

    return '<span class="stride-badge stride-badge-' .
        stride_escape($badge['class']) . '">' .
        stride_escape($badge['label']) .
        '</span>';
}


/**
 * 5. Generate CSRF token
 */
function stride_csrf_token()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException(
            'Session mesti dimulakan sebelum menjana CSRF token.'
        );
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


/**
 * 6. Verify CSRF token
 */
function stride_verify_csrf($token)
{
    return (
        session_status() === PHP_SESSION_ACTIVE &&
        !empty($_SESSION['csrf_token']) &&
        is_string($token) &&
        hash_equals($_SESSION['csrf_token'], $token)
    );
}
