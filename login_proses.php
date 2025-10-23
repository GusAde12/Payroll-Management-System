<?php
session_start();
include 'config/database.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role'] = $user['role'];

            // Redirect based on role
            switch ($user['role']) {
                case 'admin':
                    header("Location: dashboard_admin.php");
                    break;
                case 'pegawai':
                    header("Location: dashboard_pegawai.php");
                    break;
                case 'bendahara':
                    header("Location: dashboard_bendahara.php");
                    break;
                case 'kepala desa':
                    header("Location: dashboard_kepaladesa.php");
                    break;
                default:
                    // Role tidak dikenali
                    header("Location: index.php?error=Role tidak dikenali");
                    break;
            }
            exit();
        } else {
            header("Location: index.php?error=Password salah");
            exit();
        }
    } else {
        header("Location: index.php?error=User tidak ditemukan");
        exit();
    }

    $stmt->close();
    $conn->close();
}
?>
