<?php

require_once dirname(__DIR__, 2) . '/config/database.php';

class AdminController {
    private $pdo;

    // رجعنا الـ Constructor خاوي ويجيب الـ $pdo بوحدو باش يطير الـ Fatal Error فاع الملفات
    public function __construct(){
        global $pdo; 
        $this->pdo = $pdo;
    }
    
    public function afficherDashboard(){
        // 1. جلب الإحصائيات العامة (Global KPIs) بـ SQL مباشر
        $stats_global = [
            'total_medecins' => 0,
            'total_patients' => 0,
            'total_rdv' => 0,
            'rdv_confirme' => 0
        ];

        try {
            // حساب عدد الأطباء
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'medecin'");
            $stats_global['total_medecins'] = $stmt->fetchColumn();

            // حساب عدد المرضى
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient'");
            $stats_global['total_patients'] = $stmt->fetchColumn();

            // حساب إجمالي المواعيد
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM rendez_vous");
            $stats_global['total_rdv'] = $stmt->fetchColumn();

            // حساب المواعيد المؤكدة
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE LOWER(statut) = 'confirme'");
            $stats_global['rdv_confirme'] = $stmt->fetchColumn();
        } catch (Exception $e) {
            // في حالة لم تكن الجداول مكتملة بعد
        }

        // 2. جلب أداء الأطباء (Medecins Performance)
        $medecins_stats = [];
        try {
            $sql_perf = "SELECT u.nom, u.prenom, COUNT(r.id) as total_rdv 
                         FROM users u
                         LEFT JOIN rendez_vous r ON u.id = r.id_medecin
                         WHERE u.role = 'medecin'
                         GROUP BY u.id
                         ORDER BY total_rdv DESC";
            $stmt = $this->pdo->query($sql_perf);
            $medecins_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $medecins_stats = [];
        }
        
        require_once dirname(__DIR__, 2) . '/templates/admin/dashboard_view.php';
    }

    public function gererMedecins(){
        // إضافة طبيب جديد
        if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_medecin'){
            $nom = trim($_POST['nom']);
            $prenom = trim($_POST['prenom']);
            $email = trim($_POST['email']);
            $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
            $id_specialite = intval($_POST['id_specialite']);

            if(!empty($nom) && !empty($prenom) && !empty($email) && !empty($id_specialite)){
                try {
                    // إدخال في جدول users أولاً
                    $stmt = $this->pdo->prepare("INSERT INTO users (nom, prenom, email, password, role) VALUES (?, ?, ?, ?, 'medecin')");
                    $stmt->execute([$nom, $prenom, $email, $password]);
                    $id_user = $this->pdo->lastInsertId();

                    // إدخال في جدول medecins لربطه بالـ user والـ specialite
                    $stmt2 = $this->pdo->prepare("INSERT INTO medecins (id_user, id_specialite) VALUES (?, ?)");
                    $stmt2->execute([$id_user, $id_specialite]);
                } catch (Exception $e) {
                    // معالجة الخطأ
                }
                
                header('Location: medcins.php');
                exit();
            }
        }

        // تفعيل أو تعطيل حساب الطبيب (Toggle Status)
        if(isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id']) && isset($_GET['status'])){
            $medecinId = intval($_GET['id']);
            $newStatus = (intval($_GET['status']) === 1) ? 0 : 1;

            try {
                // تحديث الـ status مباشرة في جدول users
                $stmt = $this->pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'medecin'");
                $stmt->execute([$newStatus, $medecinId]);
            } catch (Exception $e) {}

            header('Location: medcins.php');
            exit();
        }

        // جلب قائمة الأطباء مع التخصصات بـ SQL المباشر
        $medecins = [];
        try {
            $sql_meds = "SELECT u.*, s.nom as specialite ,m.actif
                         FROM users u
                         INNER JOIN medecins m ON u.id = m.id_user
                         INNER JOIN specialites s ON s.id = m.id_specialite
                         
                         WHERE u.role = 'medecin'";
            $stmt = $this->pdo->query($sql_meds);
            $medecins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {}

        // جلب كاع التخصصات للفورم
        $specialites = [];
        try {
            $stmt = $this->pdo->query("SELECT * FROM specialites");
            $specialites = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {}

        require_once dirname(__DIR__, 2) . '/templates/admin/medcins_view.php';
    }

    public function gererSpecialites(){
        // إضافة تخصص جديد
        if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_specialite'){
            $nom = trim($_POST['nom']);
            $description = trim($_POST['description']);

            if (!empty($nom)){
                try {
                    $stmt = $this->pdo->prepare("INSERT INTO specialites (nom, description) VALUES (?, ?)");
                    $stmt->execute([$nom, $description]);
                } catch (Exception $e) {}
                
                header('Location: specialites.php');
                exit();
            }
        }

        // مسح تخصص
        if(isset($_GET['action']) && $_GET['action'] === 'delete_specialite' && isset($_GET['id'])){
            $id = intval($_GET['id']);
            try {
                $stmt = $this->pdo->prepare("DELETE FROM specialites WHERE id = ?");
                $stmt->execute([$id]);
            } catch (Exception $e) {}

            header('Location: specialites.php');
            exit();
        }

        // جلب التخصصات المتوفرة لجدول العرض
        $specialites = [];
        try {
            $stmt = $this->pdo->query("SELECT * FROM specialites");
            $specialites = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {}
        
        require_once dirname(__DIR__, 2) . '/templates/admin/specialites_view.php';
    }
}