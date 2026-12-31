
<?php

/**
 * Jana notifikasi kelayakan kenaikan pangkat
 * kepada semua pengguna HR yang mempunyai akaun aktif.
 */

function stride_generate_promotion_notifications(PDO $pdo): array
{
    $notificationType = 'PROMOTION_ELIGIBILITY';

    $sql = "
        INSERT INTO notifications (
            staff_id,
            tracking_id,
            notification_type,
            title,
            message,
            trigger_date,
            due_date,
            status,
            recipient_user_id
        )

        SELECT
            pet.staff_id,
            pet.tracking_id,
            :notification_type,
            'Kelayakan Kenaikan Pangkat',
            CONCAT(
                'Pegawai ',
                s.full_name,
                ' telah mencapai tarikh kelayakan bagi laluan ',
                pet.promotion_route,
                '. Sila semak rekod kelayakan pegawai.'
            ),
            pet.eligible_date,
            pet.eligible_date,
            'Pending',
            u.user_id

        FROM promotion_eligibility_tracking pet

        INNER JOIN staff s
            ON pet.staff_id = s.staff_id

        CROSS JOIN users u

        WHERE pet.is_active = 1
          AND pet.tracking_status = 'Layak Disemak'
          AND pet.eligible_date IS NOT NULL
          AND pet.eligible_date <= CURDATE()
          AND s.is_active = 1
          AND u.account_status = 'Active'

          AND NOT EXISTS (
              SELECT 1
              FROM notifications n
              WHERE n.tracking_id = pet.tracking_id
                AND n.recipient_user_id = u.user_id
                AND n.notification_type = :check_type
          )
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':notification_type' => $notificationType,
        ':check_type' => $notificationType
    ]);

    return [
        'notifications_created' => $stmt->rowCount()
    ];
}
