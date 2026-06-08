
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// حماية الصفحة: التأكد من صلاحية الأدامين
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

// استدعاء المكونات المطلوبة بشكل سليم
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/src/Controller/AdminController.php';

// إنشاء الـ Controller خالي بدون تمرير بارامترات لمنع الـ ArgumentCountError
$controller = new AdminController();
$controller->afficherDashboard();
?>