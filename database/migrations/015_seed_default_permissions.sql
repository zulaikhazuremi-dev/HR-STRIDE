-- Seed standard module permissions for role management without overwriting existing rows
INSERT IGNORE INTO `permissions` (`permission_name`, `description`) VALUES
    ('dashboard.view', 'Lihat papan pemuka dan statistik utama'),
    ('staff.view', 'Lihat maklumat dan senarai pekerja'),
    ('staff.manage', 'Tambah, sunting dan nyahaktif pekerja'),
    ('promotion.manage', 'Urus rekod kenaikan pangkat pekerja'),
    ('retirement.manage', 'Urus rekod pegawai bersara'),
    ('service_changes.manage', 'Urus rekod perubahan perkhidmatan'),
    ('vacancy.manage', 'Urus rekod kekosongan jawatan'),
    ('reports.view', 'Lihat dan muat turun laporan sistem'),
    ('settings.manage', 'Urus pengguna dan peranan sistem'),
    ('audit.view', 'Lihat sejarah audit trail sistem');

-- Grant all seeded permissions to Admin role (role_id = 1) if role 1 exists
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.role_id, p.permission_id
FROM `roles` AS r
CROSS JOIN `permissions` AS p
WHERE r.role_id = 1;
