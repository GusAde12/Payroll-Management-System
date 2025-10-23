<?php
// Mulai sesi jika diperlukan (misalnya untuk autentikasi pengguna)
session_start();
include 'config/database.php';
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

$cek_validasi = mysqli_query($conn, "SELECT COUNT(*) AS belum_validasi FROM gaji WHERE validasi_kades = 0");
$hasil = mysqli_fetch_assoc($cek_validasi);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Absensi & Penggajian | Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --accent: #4895ef;
            --dark: #1b263b;
            --light: #f8f9fa;
        }
        .sidebar {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .dashboard-card {
            border-left: 4px solid var(--primary);
        }
    </style>
</head>
<body class="bg-gray-50 font-sans antialiased">
    <div class="flex h-screen overflow-hidden">
        
        <!-- Sidebar -->
        <?php include 'design/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            
            <!-- Header -->
            <?php include 'design/header.php'; ?>
            
            <!-- Content Area -->
            <main class="flex-1 overflow-y-auto p-6 bg-gray-50">
                <?php if ($hasil['belum_validasi'] > 0): ?>
                <div class="bg-amber-50 border-l-4 border-amber-400 text-amber-800 p-4 mb-6 rounded-md flex items-start">
                    <i class="fas fa-exclamation-circle mt-1 mr-3 text-amber-500"></i>
                    <div>
                        <h3 class="font-bold text-lg">Perhatian!</h3>
                        <p>Terdapat <span class="font-semibold"><?= $hasil['belum_validasi'] ?></span> data gaji yang belum divalidasi oleh Kepala Desa.</p>
                    </div>
                </div>
                <?php endif; ?>

                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-gray-800">Dashboard Overview</h1>
                    <p class="text-gray-600">Ringkasan aktivitas sistem hari ini</p>
                </div>

                <?php
                // Ambil total gaji per bulan untuk tahun ini
                $tahun_ini = date("Y");
                $query = "SELECT bulan, SUM(total_gaji - potongan) AS total FROM gaji WHERE tahun = '$tahun_ini' GROUP BY bulan ORDER BY bulan";
                $result = mysqli_query($conn, $query);

                $bulan = [];
                $total = [];

                $nama_bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];

                while ($row = mysqli_fetch_assoc($result)) {
                    $bulan[] = $nama_bulan[$row['bulan'] - 1]; // index mulai dari 0
                    $total[] = $row['total'];
                }
                ?>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    <div class="bg-white p-6 rounded-lg shadow-sm dashboard-card transition-all duration-300 card-hover">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-blue-50 text-blue-600 mr-4">
                                <i class="fas fa-users text-lg"></i>
                            </div>
                            <div>
                                <p class="text-gray-500 text-sm font-medium">Total Pegawai</p>
                                <h3 class="text-2xl font-bold text-gray-800">
                                    <?php
                                    $q = mysqli_query($conn, "SELECT COUNT(*) AS total_pegawai FROM pegawai");
                                    $data = mysqli_fetch_assoc($q);
                                    echo $data['total_pegawai'];
                                    ?>
                                </h3>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-lg shadow-sm dashboard-card transition-all duration-300 card-hover">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-50 text-green-600 mr-4">
                                <i class="fas fa-calendar-check text-lg"></i>
                            </div>
                            <div>
                                <p class="text-gray-500 text-sm font-medium">Kehadiran Hari Ini</p>
                                <h3 class="text-2xl font-bold text-gray-800">
                                    <?php
                                    $q = mysqli_query($conn, "SELECT COUNT(*) AS hadir FROM absensi WHERE tanggal = CURDATE()");
                                    $data = mysqli_fetch_assoc($q);
                                    echo $data['hadir'];
                                    ?>
                                </h3>
                                <p class="text-xs text-gray-500 mt-1"><?= date('d M Y') ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- <div class="bg-white p-6 rounded-lg shadow-sm dashboard-card transition-all duration-300 card-hover">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-red-50 text-red-600 mr-4">
                                <i class="fas fa-user-times text-lg"></i>
                            </div>
                            <div>
                                <p class="text-gray-500 text-sm font-medium">Belum Absen Hari Ini</p>
                                <h3 class="text-2xl font-bold text-gray-800">
                                    <?php
                                    $q = mysqli_query($conn, "
                                        SELECT COUNT(*) AS belum_absen 
                                        FROM pegawai 
                                        WHERE id NOT IN (SELECT pegawai_id FROM absensi WHERE tanggal = CURDATE())
                                    ");
                                    $data = mysqli_fetch_assoc($q);
                                    echo $data['belum_absen'];
                                    ?>
                                </h3>
                            </div>
                        </div>
                    </div> -->
                </div>

                <!-- Charts Section -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white p-6 rounded-lg shadow-sm">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Pengeluaran Gaji <?= $tahun_ini ?></h3>
                            <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded-full">Tahunan</span>
                        </div>
                        <div class="relative w-full" style="height: 300px;">
                            <canvas id="gajiChart"></canvas>
                        </div>
                    </div>

                    <!-- <div class="bg-white p-6 rounded-lg shadow-sm">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Aktivitas Terkini</h3>
                            <span class="text-xs bg-gray-100 text-gray-800 px-2 py-1 rounded-full">Hari Ini</span>
                        </div>
                        <div class="space-y-4">
                            <?php
                            // Contoh aktivitas terkini
                            $activities = [
                                ['icon' => 'fas fa-user-check', 'color' => 'text-green-500', 'title' => 'Absensi Masuk', 'time' => '08:30', 'desc' => '5 pegawai telah absen masuk'],
                                ['icon' => 'fas fa-money-bill-wave', 'color' => 'text-blue-500', 'title' => 'Pembayaran Gaji', 'time' => '09:15', 'desc' => 'Proses pembayaran gaji bulan ini'],
                                ['icon' => 'fas fa-exclamation-triangle', 'color' => 'text-amber-500', 'title' => 'Validasi', 'time' => '10:00', 'desc' => $hasil['belum_validasi'].' data gaji belum divalidasi']
                            ];
                            
                            foreach ($activities as $activity): ?>
                            <div class="flex items-start pb-4 border-b border-gray-100 last:border-0 last:pb-0">
                                <div class="p-2 rounded-full <?= str_replace('text', 'bg', $activity['color']) ?>-50 <?= $activity['color'] ?> mr-3">
                                    <i class="<?= $activity['icon'] ?> text-sm"></i>
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-800"><?= $activity['title'] ?></h4>
                                    <p class="text-sm text-gray-600"><?= $activity['desc'] ?></p>
                                    <span class="text-xs text-gray-400 mt-1 block"><?= $activity['time'] ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div> -->
                </div>
            </main>

            <script>
            const ctx = document.getElementById('gajiChart').getContext('2d');
            const gajiChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($bulan); ?>,
                    datasets: [{
                        label: 'Total Pengeluaran Gaji',
                        data: <?= json_encode($total); ?>,
                        backgroundColor: 'rgba(67, 97, 238, 0.7)',
                        borderColor: 'rgba(67, 97, 238, 1)',
                        borderWidth: 1,
                        borderRadius: 6,
                        hoverBackgroundColor: 'rgba(63, 55, 201, 0.8)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                drawBorder: false,
                                color: "rgba(0,0,0,0.05)"
                            },
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Total: Rp ' + context.raw.toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
            </script>

            <!-- Footer -->
            <?php include 'design/footer.php'; ?>
        </div>
    </div>
</body>
</html>