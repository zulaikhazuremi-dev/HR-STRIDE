
<?php

/**
 * ==========================================
 * HR STRIDE - SHARED PHP FUNCTIONS
 * ==========================================
 */

function stride_base_url()
{
    $projectPath = realpath(__DIR__ . '/..');
    $documentPath = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');

    if ($projectPath === false || $documentPath === false) {
        return '';
    }

    if (strncasecmp($projectPath, $documentPath, strlen($documentPath)) !== 0) {
        return '';
    }

    $relativePath = substr($projectPath, strlen($documentPath));
    if ($relativePath !== '' && $relativePath[0] !== DIRECTORY_SEPARATOR) {
        return '';
    }

    $baseUrl = '/' . trim(str_replace(DIRECTORY_SEPARATOR, '/', $relativePath), '/');
    return $baseUrl === '/' ? '' : $baseUrl;
}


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
 * 11. Ambil konfigurasi sistem daripada jadual system_settings
 */
function stride_get_system_settings(PDO $pdo, string &$lastUpdated = ''): array
{
    $settings = [
        'organization_name' => '',
        'system_name' => defined('APP_NAME') ? APP_NAME : 'HR STRIDE',
        'contact_email' => '',
        'default_retirement_age' => '60',
        'retirement_notice_months' => '12'
    ];
    $lastUpdated = '';

    try {
        $rows = $pdo->query('SELECT setting_key, setting_value, updated_at FROM system_settings')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $key = (string) ($row['setting_key'] ?? '');
            if (array_key_exists($key, $settings) && $row['setting_value'] !== null) {
                $settings[$key] = (string) $row['setting_value'];
            }
            if (!empty($row['updated_at']) && $row['updated_at'] > $lastUpdated) {
                $lastUpdated = (string) $row['updated_at'];
            }
        }
    } catch (PDOException $e) {
        // Kekalkan nilai asas jika jadual system_settings belum diwujudkan
    }

    return $settings;
}
