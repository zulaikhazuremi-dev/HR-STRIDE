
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


/**
 * 7. Kira panjang teks dengan sokongan UTF-8
 * Guna mb_strlen jika ada, atau fallback ke strlen.
 */
function stride_text_length($text)
{
    $text = (string) $text;

    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }

    return strlen($text);
}


/**
 * 8. Semak sama ada tarikh mengikut format YYYY-MM-DD yang sah
 */
function stride_is_valid_date($date)
{
    if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}


/**
 * 9. Ambil senarai nama bulan Bahasa Melayu daripada jadual `bulan`
 * Jika jadual belum wujud, guna senarai lalai supaya halaman tidak ralat.
 */
function stride_get_malay_months(PDO $pdo)
{
    $defaultMonths = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Mac',
        4 => 'April',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Julai',
        8 => 'Ogos',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Disember'
    ];

    try {
        $rows = $pdo->query('SELECT id, nama_bulan FROM bulan ORDER BY id')
            ->fetchAll(PDO::FETCH_KEY_PAIR);

        if (!empty($rows)) {
            return $rows;
        }
    } catch (PDOException $e) {
        error_log('Malay month lookup fallback: ' . $e->getMessage());
    }

    return $defaultMonths;
}


/**
 * 10. Format tarikh ke Bahasa Melayu
 * Contoh: 2026-12-08 menjadi 08 Disember 2026
 */
function stride_format_malay_date($date, array $monthsMalay = [])
{
    if ($date instanceof DateTimeInterface) {
        $dateObj = $date;
    } elseif (!empty($date)) {
        try {
            $dateObj = new DateTimeImmutable((string) $date);
        } catch (Exception $e) {
            return '—';
        }
    } else {
        return '—';
    }

    $monthNumber = (int) $dateObj->format('n');
    $monthName = $monthsMalay[$monthNumber] ?? $dateObj->format('F');

    return $dateObj->format('d') . ' ' . $monthName . ' ' . $dateObj->format('Y');
}

/**
 * 11. Paparkan status kenaikan pangkat dengan warna berbeza
 */
function stride_promotion_status_badge($status)
{
    $statuses = [
        'Belum Diambil Tindakan' => [
            'class' => 'secondary'
        ],
        'Dalam Tindakan' => [
            'class' => 'primary'
        ],
        'Menunggu Tindakan Pihak Berkaitan' => [
            'class' => 'warning'
        ],
        'Selesai Diuruskan' => [
            'class' => 'success'
        ],
        'Tidak Diteruskan' => [
            'class' => 'danger'
        ]
    ];

    $badge = $statuses[$status] ?? [
        'class' => 'secondary'
    ];

    return '<span class="badge text-bg-' .
        stride_escape($badge['class']) . '">' .
        stride_escape($status ?: '-') .
        '</span>';
}


/**
 * 12. Paparkan status kelayakan kenaikan pangkat
 */
function stride_eligibility_status_badge($status)
{
    $statuses = [
        'Belum Layak' => [
            'class' => 'secondary'
        ],
        'Layak Disemak' => [
            'class' => 'success'
        ],
        'Perlu Semakan HR' => [
            'class' => 'warning'
        ],
        'Disahkan' => [
            'class' => 'success'
        ],
        'Perlu Pembetulan' => [
            'class' => 'warning'
        ],
        'Tidak Dapat Disahkan' => [
            'class' => 'danger'
        ]
    ];

    $badge = $statuses[$status] ?? [
        'class' => 'secondary'
    ];

    return '<span class="badge text-bg-' .
        stride_escape($badge['class']) . '">' .
        stride_escape($status ?: '-') .
        '</span>';
}


// function getStatusBadge($status)
// {
//     $statusColors = [
//         // Promotion process
//         'Belum Diambil Tindakan' => 'secondary',
//         'Dalam Tindakan' => 'primary',
//         'Menunggu Tindakan Pihak Berkaitan' => 'warning',
//         'Selesai Diuruskan' => 'success',
//         'Tidak Diteruskan' => 'danger',

//         // Promotion eligibility review
//         'Disahkan' => 'success',
//         'Perlu Pembetulan' => 'warning',
//         'Tidak Dapat Disahkan' => 'danger',

//         // Notification
//         'Pending' => 'warning',
//         'Completed' => 'success',
//     ];

//     $color = $statusColors[$status] ?? 'secondary';

//     return '<span class="badge bg-' . $color . '">' .
//         htmlspecialchars($status, ENT_QUOTES, 'UTF-8') .
//         '</span>';
// }