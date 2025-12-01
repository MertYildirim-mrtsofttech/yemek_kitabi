<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit;
}

// Profil güncelleme işlemi
$profile_error = '';
$profile_success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $new_username = trim($_POST['new_username']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Mevcut admin bilgilerini çek
    $stmt = $conn->prepare("SELECT * FROM admin_users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['admin_id']);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    
    if (empty($new_username)) {
        $profile_error = 'Kullanıcı adı boş olamaz!';
    } elseif (strlen($new_username) < 3) {
        $profile_error = 'Kullanıcı adı en az 3 karakter olmalıdır!';
    } else {
        // Kullanıcı adı güncellemesi
        if ($new_username !== $admin['username']) {
            // Yeni kullanıcı adı zaten kullanılıyor mu?
            $check = $conn->prepare("SELECT id FROM admin_users WHERE username = ? AND id != ?");
            $check->bind_param("si", $new_username, $_SESSION['admin_id']);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $profile_error = 'Bu kullanıcı adı zaten kullanılıyor!';
            } else {
                $update = $conn->prepare("UPDATE admin_users SET username = ? WHERE id = ?");
                $update->bind_param("si", $new_username, $_SESSION['admin_id']);
                $update->execute();
                $_SESSION['admin_username'] = $new_username;
                $profile_success = 'Kullanıcı adı güncellendi!';
            }
        }
        
        // Şifre güncellemesi
        if (!empty($new_password) && $profile_error === '') {
            if (empty($current_password)) {
                $profile_error = 'Mevcut şifrenizi girmelisiniz!';
            } elseif (!password_verify($current_password, $admin['password'])) {
                $profile_error = 'Mevcut şifre hatalı!';
            } elseif (strlen($new_password) < 6) {
                $profile_error = 'Yeni şifre en az 6 karakter olmalıdır!';
            } elseif ($new_password !== $confirm_password) {
                $profile_error = 'Yeni şifreler eşleşmiyor!';
            } else {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE admin_users SET password = ? WHERE id = ?");
                $update->bind_param("si", $hashed, $_SESSION['admin_id']);
                $update->execute();
                $profile_success = 'Şifre güncellendi!';
            }
        }
    }
}

// Kategorileri çek
$categories_result = $conn->query("SELECT * FROM menu_categories ORDER BY display_order");

// İstatistikler
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM users) as total_users,
    (SELECT COUNT(*) FROM tarifler) as total_recipes,
    (SELECT COUNT(*) FROM yorumlar) as total_comments,
    (SELECT COUNT(*) FROM daily_menu_items) as total_menu_items";
$stats = $conn->query($stats_query)->fetch_assoc();

$success = isset($_GET['success']) ? $_GET['success'] : '';
$error = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Yemek Kitabı</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/3565/3565418.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
            min-height: 100vh;
        }

        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .admin-header .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .admin-brand {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .admin-nav {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .admin-nav a, .admin-nav button {
            color: white;
            text-decoration: none;
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            transition: all 0.3s;
            font-weight: 500;
            background: none;
            border: none;
            cursor: pointer;
            font-family: inherit;
            font-size: inherit;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .admin-nav a:hover, .admin-nav button:hover {
            background: rgba(255,255,255,0.2);
        }

        .btn-logout {
            background: rgba(255,255,255,0.2);
            border: 2px solid white;
        }

        .btn-logout:hover {
            background: white !important;
            color: #667eea;
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 20px;
        }

        .page-title {
            font-size: 2rem;
            color: #2d3436;
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            color: #636e72;
            margin-bottom: 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 1.5rem;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            flex-shrink: 0;
        }

        .stat-icon.users { background: linear-gradient(135deg, #667eea, #764ba2); }
        .stat-icon.recipes { background: linear-gradient(135deg, #f093fb, #f5576c); }
        .stat-icon.comments { background: linear-gradient(135deg, #4facfe, #00f2fe); }
        .stat-icon.menu { background: linear-gradient(135deg, #43e97b, #38f9d7); }

        .stat-content h3 {
            font-size: 1.8rem;
            margin-bottom: 0.3rem;
        }

        .stat-content p {
            color: #636e72;
            font-size: 0.9rem;
        }

        .stat-link {
            font-size: 0.85rem;
            color: #667eea;
            text-decoration: none;
            margin-top: 0.5rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .stat-link:hover {
            gap: 8px;
        }

        .section-title {
            font-size: 1.5rem;
            color: #2d3436;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quick-action-card {
            background: linear-gradient(135deg, #f093fb, #f5576c);
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
            box-shadow: 0 10px 30px rgba(240, 147, 251, 0.3);
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .quick-action-content h3 {
            font-size: 1.4rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quick-action-content p {
            opacity: 0.95;
            font-size: 1rem;
        }

        .btn-quick-action {
            background: white;
            color: #f5576c;
            padding: 1rem 2rem;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            font-size: 1rem;
        }

        .btn-quick-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .category-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            text-align: center;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--category-color);
        }

        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }

        .category-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1rem;
            border-radius: 50%;
            background: var(--category-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .category-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 0.8rem;
            color: #2d3436;
        }

        .category-count {
            color: #636e72;
            margin-bottom: 1.2rem;
            font-size: 0.95rem;
        }

        .btn-manage {
            display: inline-block;
            padding: 0.8rem 2rem;
            background: var(--category-color);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-manage:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s;
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            max-width: 500px;
            width: 100%;
            animation: slideUp 0.3s;
            max-height: 90vh;
            overflow-y: auto;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2d3436;
        }

        .form-group input {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-update {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-update:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @media (max-width: 992px) {
            .quick-action-card {
                text-align: center;
                justify-content: center;
            }

            .quick-action-content {
                text-align: center;
            }
        }

        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }

            .admin-nav {
                position: fixed;
                top: 70px;
                left: -100%;
                width: 100%;
                height: calc(100vh - 70px);
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                flex-direction: column;
                padding: 2rem;
                transition: 0.3s;
                overflow-y: auto;
            }

            .admin-nav.active {
                left: 0;
            }

            .admin-nav a, .admin-nav button {
                width: 100%;
                justify-content: center;
                padding: 1rem;
                font-size: 1.1rem;
            }

            .admin-brand {
                font-size: 1.2rem;
            }

            .page-title {
                font-size: 1.5rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .stat-card {
                flex-direction: row;
            }

            .categories-grid {
                grid-template-columns: 1fr;
            }

            .quick-action-card {
                padding: 1.5rem;
            }

            .quick-action-content h3 {
                font-size: 1.2rem;
            }

            .btn-quick-action {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 1.5rem 15px;
            }

            .stat-icon {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
            }

            .stat-content h3 {
                font-size: 1.5rem;
            }

            .modal-content {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="admin-brand">
                <i class="fas fa-shield-halved"></i>
                <span>Admin Panel</span>
            </div>
            <button class="mobile-menu-btn" onclick="toggleMobileMenu()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="admin-nav" id="adminNav">
                <a href="admin-manage-recipes.php">
                    <i class="fas fa-utensils"></i> Tüm Tarifler
                </a>
                <button onclick="openProfileModal()">
                    <i class="fas fa-user-cog"></i> Profil Ayarları
                </button>
                <a href="index.php" target="_blank">
                    <i class="fas fa-home"></i> Siteyi Görüntüle
                </a>
                <a href="admin-logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Çıkış
                </a>
            </div>
        </div>
    </div>

    <!-- Profil Güncelleme Modal -->
    <div class="modal" id="profileModal">
        <div class="modal-content">
            <h2 style="margin-bottom: 1.5rem; color: #2d3436;">
                <i class="fas fa-user-cog"></i> Profil Ayarları
            </h2>
            
            <?php if($profile_error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($profile_error); ?>
                </div>
            <?php endif; ?>
            
            <?php if($profile_success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($profile_success); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Yeni Kullanıcı Adı:</label>
                    <input type="text" name="new_username" 
                           value="<?php echo htmlspecialchars($_SESSION['admin_username']); ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label>Mevcut Şifre (şifre değiştirmek için):</label>
                    <input type="password" name="current_password" 
                           placeholder="Boş bırakabilirsiniz">
                </div>
                
                <div class="form-group">
                    <label>Yeni Şifre:</label>
                    <input type="password" name="new_password" 
                           placeholder="En az 6 karakter">
                </div>
                
                <div class="form-group">
                    <label>Yeni Şifre Tekrar:</label>
                    <input type="password" name="confirm_password">
                </div>
                
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button type="submit" name="update_profile" class="btn-update">
                        <i class="fas fa-save"></i> Kaydet
                    </button>
                    <button type="button" onclick="closeProfileModal()" 
                            style="background: #636e72; color: white; padding: 0.8rem 2rem; border: none; border-radius: 8px; cursor: pointer;">
                        <i class="fas fa-times"></i> İptal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="container">
        <h1 class="page-title">Hoşgeldiniz, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</h1>
        <p class="page-subtitle">Günün menüsü çarkını yönetin</p>

        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon users">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($stats['total_users']); ?></h3>
                    <p>Toplam Kullanıcı</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon recipes">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($stats['total_recipes']); ?></h3>
                    <p>Toplam Tarif</p>
                    <a href="admin-manage-recipes.php" class="stat-link">
                        <i class="fas fa-arrow-right"></i> Tümünü Yönet
                    </a>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon comments">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($stats['total_comments']); ?></h3>
                    <p>Toplam Yorum</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon menu">
                    <i class="fas fa-circle-notch"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($stats['total_menu_items']); ?></h3>
                    <p>Çark Menü Öğesi</p>
                </div>
            </div>
        </div>

        <div class="quick-action-card">
            <div class="quick-action-content">
                <h3>
                    <i class="fas fa-tasks"></i> Tüm Tarifleri Yönet
                </h3>
                <p>Tüm kullanıcıların tariflerini görüntüleyin, düzenleyin veya silin</p>
            </div>
            <a href="admin-manage-recipes.php" class="btn-quick-action">
                <i class="fas fa-cog"></i> Tarif Yönetimine Git
            </a>
        </div>

        <h2 class="section-title">
            <i class="fas fa-list"></i>
            Menü Kategorileri
        </h2>

        <div class="categories-grid">
            <?php while($category = $categories_result->fetch_assoc()): ?>
                <?php
                $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM daily_menu_items WHERE category_id = ? AND is_active = 1");
                $count_stmt->bind_param("i", $category['id']);
                $count_stmt->execute();
                $count = $count_stmt->get_result()->fetch_assoc()['total'];
                ?>
                <div class="category-card" style="--category-color: <?php echo htmlspecialchars($category['color']); ?>">
                    <div class="category-icon">
                        <i class="fas <?php echo htmlspecialchars($category['icon']); ?>"></i>
                    </div>
                    <div class="category-name"><?php echo htmlspecialchars($category['name']); ?></div>
                    <div class="category-count">
                        <i class="fas fa-utensils"></i> <?php echo $count; ?> Tarif
                    </div>
                    <a href="admin-manage-menu.php?category=<?php echo $category['id']; ?>" class="btn-manage">
                        <i class="fas fa-edit"></i> Yönet
                    </a>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script>
        function toggleMobileMenu() {
            const nav = document.getElementById('adminNav');
            nav.classList.toggle('active');
        }

        function openProfileModal() {
            document.getElementById('profileModal').classList.add('show');
            // Mobil menüyü kapat
            document.getElementById('adminNav').classList.remove('active');
        }

        function closeProfileModal() {
            document.getElementById('profileModal').classList.remove('show');
        }

        <?php if($profile_error || $profile_success): ?>
        window.onload = function() {
            openProfileModal();
        };
        <?php endif; ?>

        document.getElementById('profileModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeProfileModal();
            }
        });

        // Mobil menüde linklere tıklandığında menüyü kapat
        document.querySelectorAll('.admin-nav a').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    document.getElementById('adminNav').classList.remove('active');
                }
            });
        });

        // Sayfa dışına tıklandığında mobil menüyü kapat
        document.addEventListener('click', function(e) {
            const nav = document.getElementById('adminNav');
            const btn = document.querySelector('.mobile-menu-btn');
            
            if (window.innerWidth <= 768 && 
                !nav.contains(e.target) && 
                !btn.contains(e.target) && 
                nav.classList.contains('active')) {
                nav.classList.remove('active');
            }
        });
    </script>
</body>
</html>