
<?php

/**
 * HR STRIDE
 * Promotion Eligibility Helper Functions
 */

/**
 * Senarai laluan dan tempoh kelayakan kenaikan pangkat.
 *
 * Kategori:
 * 2 = P&P
 * 3 = Pelaksana
 */
function stride_promotion_eligibility_routes(): array
{
    return [
        'PP_Q_ACTING' => [
            'name' => 'P&P Q - Memangku',
            'category_id' => 2,
            'group' => 'Q',
            'months' => 60,
            'reference' => 'appointment_or_last_promotion'
        ],

        'PP_Q_PROMOTION' => [
            'name' => 'P&P Q - Naik Pangkat',
            'category_id' => 2,
            'group' => 'Q',
            'months' => 12,
            'reference' => 'last_substantive_promotion'
        ],

        'PP_XQ_PROMOTION' => [
            'name' => 'P&P XQ - Naik Pangkat',
            'category_id' => 2,
            'group' => 'XQ',
            'months' => 12,
            'reference' => 'last_substantive_promotion'
        ],

        'PELAKSANA_HAKIKI' => [
            'name' => 'Pelaksana - Hakiki',
            'category_id' => 3,
            'group' => 'ALL',
            'months' => 6,
            'reference' => 'last_substantive_promotion'
        ],

        'PELAKSANA_TBK1' => [
            'name' => 'Pelaksana - TBK 1',
            'category_id' => 3,
            'group' => 'ALL',
            'months' => 156,
            'reference' => 'substantive_grade_start'
        ],

        'PELAKSANA_TBK2' => [
            'name' => 'Pelaksana - TBK 2',
            'category_id' => 3,
            'group' => 'ALL',
            'months' => 156,
            'reference' => 'tbk1_effective_date'
        ],
    ];
}


/**
 * Tambah bilangan bulan kepada tarikh.
 *
 * Tarikh akan dikekalkan pada hari yang sama.
 * Jika hari tersebut tiada dalam bulan sasaran,
 * sistem akan menggunakan hari terakhir bulan itu.
 *
 * Contoh:
 * 31/01/2026 + 1 bulan = 28/02/2026
 */
function stride_add_months(string $date, int $months): ?string
{
    if ($months < 0) {
        return null;
    }

    $dateObject = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date
    );

    $errors = DateTimeImmutable::getLastErrors();

    if (
        !$dateObject ||
        ($errors !== false &&
            ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) ||
        $dateObject->format('Y-m-d') !== $date
    ) {
        return null;
    }

    $year = (int) $dateObject->format('Y');
    $month = (int) $dateObject->format('m');
    $day = (int) $dateObject->format('d');

    $totalMonths = ($year * 12) + ($month - 1) + $months;

    $targetYear = intdiv($totalMonths, 12);
    $targetMonth = ($totalMonths % 12) + 1;

    $lastDay = cal_days_in_month(
        CAL_GREGORIAN,
        $targetMonth,
        $targetYear
    );

    $targetDay = min($day, $lastDay);

    return sprintf(
        '%04d-%02d-%02d',
        $targetYear,
        $targetMonth,
        $targetDay
    );
}


/**
 * Dapatkan tarikh cukup tempoh kelayakan.
 */
function stride_get_eligible_date(
    ?string $referenceDate,
    int $requiredMonths
): ?string {
    if (empty($referenceDate)) {
        return null;
    }

    return stride_add_months(
        $referenceDate,
        $requiredMonths
    );
}


/**
 * Semak sama ada pegawai sudah mencapai
 * tarikh kelayakan.
 */
function stride_is_eligible(
    ?string $eligibleDate,
    ?string $checkDate = null
): bool {
    if (empty($eligibleDate)) {
        return false;
    }

    $checkDate = $checkDate ?? date('Y-m-d');

    return $checkDate >= $eligibleDate;
}



/**
 * Dapatkan rekod perkhidmatan semasa pegawai.
 *
 * Seorang pegawai sepatutnya mempunyai satu
 * rekod perkhidmatan aktif sahaja.
 */
function stride_get_current_service(
    PDO $pdo,
    int $staffId
): ?array {

    $sql = "
        SELECT
            s.staff_id,
            s.full_name,
            s.kategori_pegawai_id,
            s.kategori_perjawatan_id,

            ss.service_id,
            ss.gred_hakiki_id,
            g.gred_code,
            g.gred_name,

            ss.tarikh_mula_gred_hakiki,
            ss.tarikh_lantikan,
            ss.tarikh_tukar_lantik_skim,
            ss.start_date,
            ss.end_date

        FROM staff s

        INNER JOIN staff_service ss
            ON s.staff_id = ss.staff_id

        LEFT JOIN gred g
            ON ss.gred_hakiki_id = g.gred_id

        WHERE s.staff_id = :staff_id
          AND s.is_active = 1
          AND ss.end_date IS NULL

        ORDER BY ss.start_date DESC, ss.service_id DESC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':staff_id' => $staffId
    ]);

    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Tiada rekod perkhidmatan aktif.
    if (count($records) === 0) {
        return null;
    }

    // Elakkan sistem memilih rekod secara rawak
    // jika terdapat lebih daripada satu rekod aktif.
    if (count($records) > 1) {
        throw new RuntimeException(
            'Pegawai mempunyai lebih daripada satu rekod perkhidmatan aktif.'
        );
    }

    return $records[0];
}



/**
 * Dapatkan kenaikan pangkat hakiki terakhir.
 *
 * Pemangkuan tidak dikira sebagai kenaikan
 * pangkat hakiki.
 */
function stride_get_last_substantive_promotion(
    PDO $pdo,
    int $staffId
): ?array {

            $sql = "
            SELECT
                promotion_id,
                staff_id,
                promotion_type,
                promotion_scheme,
                previous_grade_id,
                new_grade_id,
                effective_date
            FROM staff_promotion_history
            WHERE staff_id = :staff_id
            AND is_archived = 0
            AND effective_date IS NOT NULL
            AND (
                promotion_type = 'Hakiki'
                OR promotion_scheme IN ('TBK 1', 'TBK 2')
            )
            ORDER BY effective_date DESC, promotion_id DESC
            LIMIT 1
        ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':staff_id' => $staffId]);

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return $result ?: null;
}


/**
 * Dapatkan rekod TBK 1 dan TBK 2 pegawai.
 */

function stride_get_tbk_history(
    PDO $pdo,
    int $staffId
): array {

    $sql = "
        SELECT
            promotion_id,
            promotion_type,
            promotion_scheme,
            effective_date
        FROM staff_promotion_history
        WHERE staff_id = :staff_id
          AND is_archived = 0
          AND effective_date IS NOT NULL
          AND promotion_scheme IN ('TBK 1', 'TBK 2')
        ORDER BY effective_date ASC, promotion_id ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':staff_id' => $staffId]);

    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $tbk1 = null;
    $tbk2 = null;
    $totalTbK = 0;

    foreach ($records as $record) {

        if ($record['promotion_scheme'] === 'TBK 1') {
            if ($tbk1 !== null) {
                throw new RuntimeException(
                    'Pegawai mempunyai lebih daripada satu rekod TBK 1.'
                );
            }

            $tbk1 = $record;
        }

        if ($record['promotion_scheme'] === 'TBK 2') {
            if ($tbk2 !== null) {
                throw new RuntimeException(
                    'Pegawai mempunyai lebih daripada satu rekod TBK 2.'
                );
            }

            $tbk2 = $record;
        }

        $totalTbK++;
    }

    return [
        'tbk1' => $tbk1,
        'tbk2' => $tbk2,
        'total_tbk' => $totalTbK,
        'has_tbk1' => $tbk1 !== null,
        'has_tbk2' => $tbk2 !== null
    ];
}




/**
 * Kira laluan kelayakan kenaikan pangkat pegawai.
 *
 * Kategori:
 * 2 = P&P
 * 3 = Pelaksana
 *
 * Kategori perjawatan:
 * Q = ID 8
 * XQ = selain ID 8
 */
function stride_calculate_staff_eligibility(
    PDO $pdo,
    int $staffId,
    ?string $checkDate = null
): array {

    $checkDate = $checkDate ?? date('Y-m-d');

    $service = stride_get_current_service($pdo, $staffId);

    if (!$service) {
        return [
            'staff_id' => $staffId,
            'status' => 'Tiada rekod perkhidmatan aktif',
            'routes' => []
        ];
    }

    $categoryId = (int) $service['kategori_pegawai_id'];
    $perjawatanId = (int) $service['kategori_perjawatan_id'];

    $isQ = ($perjawatanId === 8);

    $lastPromotion = stride_get_last_substantive_promotion(
        $pdo,
        $staffId
    );

    $tbk = stride_get_tbk_history($pdo, $staffId);

    $routes = [];

    /*
     * Helper untuk menyediakan keputusan setiap laluan.
     */
    
        $addRoute = function (
            string $code,
            string $name,
            ?string $referenceDate,
            int $months,
            ?int $referencePromotionId = null
        ) use (&$routes, $checkDate, $service) {

            $eligibleDate = stride_get_eligible_date(
                $referenceDate,
                $months
            );

            $routes[] = [
                'tracking_code' => $code,
                'promotion_route' => $name,

                'reference_service_id' => (int) $service['service_id'],

                'reference_promotion_id' => $referencePromotionId,

                'current_grade_id' => $service['gred_hakiki_id']
                    ? (int) $service['gred_hakiki_id']
                    : null,

                'reference_date' => $referenceDate,
                'required_months' => $months,
                'eligible_date' => $eligibleDate,

                'tracking_status' => $eligibleDate === null
                    ? 'Perlu Semakan HR'
                    : (
                        stride_is_eligible($eligibleDate, $checkDate)
                            ? 'Layak Disemak'
                            : 'Belum Layak'
                    )
            ];
        };


    /*
     * P&P
     */
    if ($categoryId === 2) {

        // P&P Q
        if ($isQ) {

            $gradeCode = (string) ($service['gred_code'] ?? '');

            // Gred 1, 5 dan 9 menggunakan tarikh lantikan.
            if (in_array($gradeCode, ['1', '5', '9'], true)) {
                $actingReference = $service['tarikh_lantikan'];
            } else {
                $actingReference = $lastPromotion['effective_date'] ?? null;
            }

            $addRoute(
                'PP_Q_ACTING',
                'P&P Q - Memangku',
                $actingReference,
                60,
                $lastPromotion['promotion_id'] ?? null
            );

            $addRoute(
                'PP_Q_PROMOTION',
                'P&P Q - Naik Pangkat',
                $lastPromotion['effective_date'] ?? null,
                12,
                $lastPromotion['promotion_id'] ?? null
            );

        } else {

            // P&P XQ
            $addRoute(
                'PP_XQ_PROMOTION',
                'P&P XQ - Naik Pangkat',
                $lastPromotion['effective_date'] ?? null,
                12,
                $lastPromotion['promotion_id'] ?? null
            );
        }
    }

    /*
     * Pelaksana
     */
    if ($categoryId === 3) {

        // Pelaksana Hakiki
        $addRoute(
            'PELAKSANA_HAKIKI',
            'Pelaksana - Hakiki',
            $lastPromotion['effective_date'] ?? null,
            6,
            $lastPromotion['promotion_id'] ?? null
        );

        // TBK 1
        if (!$tbk['has_tbk1'] && !$tbk['has_tbk2']) {

            $addRoute(
                'PELAKSANA_TBK1',
                'Pelaksana - TBK 1',
                $service['tarikh_mula_gred_hakiki'],
                156
            );
        }

        // TBK 2
        if ($tbk['has_tbk1'] && !$tbk['has_tbk2']) {

            $addRoute(
                'PELAKSANA_TBK2',
                'Pelaksana - TBK 2',
                $tbk['tbk1']['effective_date'],
                156,
                (int) $tbk['tbk1']['promotion_id']
            );
        }
    }

    return [
        'staff_id' => $staffId,
        'staff_name' => $service['full_name'],
        'category_id' => $categoryId,
        'grade_code' => $service['gred_code'],
        'status' => 'Berjaya dikira',
        'routes' => $routes
    ];
}


/**
 * Simpan atau kemas kini rekod pemantauan kelayakan.
 *
 * Menggunakan UNIQUE KEY (staff_id, tracking_code)
 * untuk mengelakkan rekod tracking berganda.
 */

function stride_save_eligibility_tracking(
    PDO $pdo,
    array $calculation
): int {

    if (empty($calculation['staff_id'])) {
        throw new InvalidArgumentException('Staff ID diperlukan.');
    }

    if (!isset($calculation['routes']) || !is_array($calculation['routes'])) {
        throw new InvalidArgumentException('Data laluan tidak sah.');
    }

    $staffId = (int) $calculation['staff_id'];

    $sql = "
        INSERT INTO promotion_eligibility_tracking (
            staff_id,
            tracking_code,
            promotion_route,
            reference_service_id,
            reference_promotion_id,
            current_grade_id,
            reference_date,
            required_months,
            eligible_date,
            tracking_status,
            is_active,
            last_checked_at
        ) VALUES (
            :staff_id,
            :tracking_code,
            :promotion_route,
            :reference_service_id,
            :reference_promotion_id,
            :current_grade_id,
            :reference_date,
            :required_months,
            :eligible_date,
            :tracking_status,
            1,
            NOW()
        )
        ON DUPLICATE KEY UPDATE
            promotion_route = VALUES(promotion_route),
            reference_service_id = VALUES(reference_service_id),
            reference_promotion_id = VALUES(reference_promotion_id),
            current_grade_id = VALUES(current_grade_id),
            reference_date = VALUES(reference_date),
            required_months = VALUES(required_months),
            eligible_date = VALUES(eligible_date),
            tracking_status = VALUES(tracking_status),
            is_active = 1,
            last_checked_at = NOW()
    ";

    $pdo->beginTransaction();

    try {

        // Nyahaktifkan laluan lama untuk pegawai ini.
        $deactivate = $pdo->prepare("
            UPDATE promotion_eligibility_tracking
            SET is_active = 0,
                last_checked_at = NOW()
            WHERE staff_id = :staff_id
        ");

        $deactivate->execute([
            ':staff_id' => $staffId
        ]);

        // Simpan atau aktifkan semula laluan yang masih terpakai.
        $stmt = $pdo->prepare($sql);

        foreach ($calculation['routes'] as $route) {

            $stmt->execute([
                ':staff_id' => $staffId,
                ':tracking_code' => $route['tracking_code'],
                ':promotion_route' => $route['promotion_route'],
                ':reference_service_id' => $route['reference_service_id'] ?? null,
                ':reference_promotion_id' => $route['reference_promotion_id'] ?? null,
                ':current_grade_id' => $route['current_grade_id'] ?? null,
                ':reference_date' => $route['reference_date'] ?? null,
                ':required_months' => $route['required_months'],
                ':eligible_date' => $route['eligible_date'] ?? null,
                ':tracking_status' => $route['tracking_status'] ?? 'Perlu Semakan HR'
            ]);
        }

        $pdo->commit();

        return count($calculation['routes']);

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}



