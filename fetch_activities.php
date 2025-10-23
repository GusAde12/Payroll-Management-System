<?php
session_start();
include 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header("HTTP/1.1 401 Unauthorized");
    exit();
}

$last_id = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;

$query = "
    (
        SELECT 
            a.id,
            p.nama AS pegawai_nama,
            a.tanggal,
            a.jam_masuk,
            a.jam_keluar,
            a.keterangan,
            'absensi' AS type,
            CONCAT('Absensi ', IF(a.jam_keluar IS NULL, 'Masuk', 'Pulang')) AS activity_title,
            IF(a.jam_keluar IS NULL, 
                CONCAT('Absen masuk pada ', TIME_FORMAT(a.jam_masuk, '%H:%i')), 
                CONCAT('Absen pulang pada ', TIME_FORMAT(a.jam_keluar, '%H:%i'))
            ) AS activity_desc,
            a.tanggal AS activity_time
        FROM absensi a
        JOIN pegawai p ON a.pegawai_id = p.id
        WHERE a.id > ? AND a.tanggal = CURDATE()
        ORDER BY a.id DESC
        LIMIT 5
    )
    UNION
    (
        SELECT 
            g.id,
            p.nama AS pegawai_nama,
            NULL AS tanggal,
            NULL AS jam_masuk,
            NULL AS jam_keluar,
            NULL AS keterangan,
            'gaji' AS type,
            CASE 
                WHEN g.validasi_kades = 1 THEN 'Validasi Gaji'
                ELSE 'Input Gaji Baru'
            END AS activity_title,
            CONCAT(
                CASE 
                    WHEN g.validasi_kades = 1 THEN 'Gaji telah divalidasi'
                    ELSE 'Gaji baru diinput'
                END,
                ' untuk bulan ', 
                MONTHNAME(STR_TO_DATE(CONCAT(g.bulan, '/1/2012'), '%m/%d/%Y')),
                ' ', g.tahun
            ) AS activity_desc,
            g.created_at AS activity_time
        FROM gaji g
        JOIN pegawai p ON g.pegawai_id = p.id
        WHERE g.id > ?
        ORDER BY g.id DESC
        LIMIT 5
    )
    ORDER BY activity_time DESC
    LIMIT 5
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $last_id, $last_id);
$stmt->execute();
$result = $stmt->get_result();

$activities = [];
while ($row = $result->fetch_assoc()) {
    $activities[] = $row;
}

header('Content-Type: application/json');
echo json_encode($activities);
?>