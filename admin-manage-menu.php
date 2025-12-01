<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit;
}

$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 1;

// Admin kullanıcısının ID'sini al veya oluştur
$admin_user_check = $conn->query("SELECT id FROM users WHERE email = 'admin@system.local' LIMIT 1");
if ($admin_user_check->num_rows == 0) {
    $conn->query("INSERT INTO users (ad, soyad, email, sifre, created_at) VALUES ('Admin', 'User', 'admin@system.local', 'locked', NOW())");
    $admin_user_id = $conn->insert_id;
} else {
    $admin_user_id = $admin_user_check->fetch_assoc()['id'];
}

// Kategori bilgisini çek
$cat_stmt = $conn->prepare("SELECT * FROM menu_categories WHERE id = ?");
$cat_stmt->bind_param("i", $category_id);
$cat_stmt->execute();
$category = $cat_stmt->get_result()->fetch_assoc();

if (!$category) {
    header('Location: admin-panel.php');
    exit;
}

$success = '';
$error = '';

// Mevcut tariflerden ekleme
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_existing_recipe'])) {
    $tarif_id = (int)$_POST['tarif_id'];
    
    $check = $conn->prepare("SELECT id FROM daily_menu_items WHERE category_id = ? AND tarif_id = ?");
    $check->bind_param("ii", $category_id, $tarif_id);
    $check->execute();
    
    if ($check->get_result()->num_rows > 0) {
        $error = 'Bu tarif zaten bu kategoriye ekli!';
    } else {
        $stmt = $conn->prepare("INSERT INTO daily_menu_items (category_id, tarif_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $category_id, $tarif_id);
        
        if ($stmt->execute()) {
            $success = 'Tarif başarıyla eklendi!';
        } else {
            $error = 'Tarif eklenirken hata oluştu!';
        }
    }
}

// Yeni tarif oluşturma ve ekleme (Admin kullanıcısı olarak)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_new_recipe'])) {
    $baslik = trim($_POST['baslik']);
    $malzemeler = trim($_POST['malzemeler']);
    $yapilis = trim($_POST['yapilis']);
    $hazirlanma_suresi = trim($_POST['hazirlanma_suresi']);
    $sure_birimi = $_POST['sure_birimi'];
    $porsiyon = trim($_POST['porsiyon']);
    $kategori = $category['name'];
    
    // Süreyi dakikaya çevir
    if (!empty($hazirlanma_suresi)) {
        if ($sure_birimi == 'saat') {
            $hazirlanma_suresi = (int)$hazirlanma_suresi * 60 . ' dakika';
        } else {
            $hazirlanma_suresi = $hazirlanma_suresi . ' dakika';
        }
    }
    
    if (empty($baslik) || empty($malzemeler) || empty($yapilis)) {
        $error = 'Başlık, malzemeler ve yapılış zorunludur!';
    } else {
        $resim_yolu = '';
        
        if (isset($_FILES['resim']) && $_FILES['resim']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $filename = $_FILES['resim']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_filename = uniqid() . '.' . $ext;
                $upload_path = UPLOAD_DIR . $new_filename;
                
                if (move_uploaded_file($_FILES['resim']['tmp_name'], $upload_path)) {
                    $resim_yolu = $upload_path;
                }
            }
        }
        
        // Admin kullanıcı ID'sini kullan
        $stmt = $conn->prepare("INSERT INTO tarifler (user_id, baslik, resim, malzemeler, yapilis, hazirlanma_suresi, porsiyon, kategori) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssssss", $admin_user_id, $baslik, $resim_yolu, $malzemeler, $yapilis, $hazirlanma_suresi, $porsiyon, $kategori);
        
        if ($stmt->execute()) {
            $new_tarif_id = $conn->insert_id;
            
            // Yeni tarifi çarka ekle
            $add_stmt = $conn->prepare("INSERT INTO daily_menu_items (category_id, tarif_id) VALUES (?, ?)");
            $add_stmt->bind_param("ii", $category_id, $new_tarif_id);
            $add_stmt->execute();
            
            $success = 'Yeni tarif oluşturuldu ve çarka eklendi!';
        } else {
            $error = 'Tarif eklenirken hata oluştu!';
        }
    }
}

// Tarif silme
if (isset($_GET['delete'])) {
    $menu_item_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM daily_menu_items WHERE id = ?");
    $stmt->bind_param("i", $menu_item_id);
    
    if ($stmt->execute()) {
        header("Location: admin-manage-menu.php?category=$category_id&success=Tarif silindi!");
        exit;
    }
}

// Kategorideki mevcut tarifleri çek (user_id dahil)
$menu_items_query = "SELECT dmi.id, dmi.tarif_id, t.baslik, t.resim, t.kategori, t.user_id, u.ad, u.soyad
                     FROM daily_menu_items dmi
                     JOIN tarifler t ON dmi.tarif_id = t.id
                     JOIN users u ON t.user_id = u.id
                     WHERE dmi.category_id = ? AND dmi.is_active = 1
                     ORDER BY dmi.created_at DESC";
$stmt = $conn->prepare($menu_items_query);
$stmt->bind_param("i", $category_id);
$stmt->execute();
$menu_items = $stmt->get_result();

// Kategoriye uygun tarifleri çek (henüz eklenmemiş)
$available_recipes_query = "SELECT t.id, t.baslik, t.resim, t.kategori, t.user_id, u.ad, u.soyad
                           FROM tarifler t
                           JOIN users u ON t.user_id = u.id
                           WHERE t.id NOT IN (
                               SELECT tarif_id FROM daily_menu_items 
                               WHERE category_id = ? AND is_active = 1
                           )
                           ORDER BY t.created_at DESC
                           LIMIT 50";
$stmt = $conn->prepare($available_recipes_query);
$stmt->bind_param("i", $category_id);
$stmt->execute();
$available_recipes = $stmt->get_result();

// Tüm kategorileri çek
$all_categories = $conn->query("SELECT * FROM menu_categories ORDER BY display_order");
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($category['name']); ?> Yönetimi</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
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
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 20px;
        }

        .back-btn {
            color: white;
            text-decoration: none;
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            background: rgba(255,255,255,0.2);
            border: 2px solid white;
            transition: all 0.3s;
            font-weight: 500;
            display: inline-block;
        }

        .back-btn:hover {
            background: white;
            color: #667eea;
        }

        .category-header {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .category-icon-large {
            width: 100px;
            height: 100px;
            border-radius: 20px;
            background: <?php echo htmlspecialchars($category['color']); ?>;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .category-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .category-tab {
            padding: 0.8rem 1.5rem;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            text-decoration: none;
            color: #2d3436;
            transition: all 0.3s;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .category-tab.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .section {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 1.5rem;
            color: #2d3436;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .recipes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .recipe-card {
            background: #f8f9fa;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s;
            border: 2px solid transparent;
            position: relative;
        }

        .recipe-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .recipe-image {
            height: 180px;
            overflow: hidden;
            position: relative;
        }

        .recipe-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .admin-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 5px;
            box-shadow: 0 2px 10px rgba(102, 126, 234, 0.4);
        }

        .recipe-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .btn-add, .btn-remove, .btn-edit {
            flex: 1;
            padding: 0.7rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .btn-add {
            background: <?php echo htmlspecialchars($category['color']); ?>;
            color: white;
        }

        .btn-add:hover {
            filter: brightness(1.1);
        }

        .btn-remove {
            background: #e74c3c;
            color: white;
        }

        .btn-remove:hover {
            background: #c0392b;
        }

        .btn-edit {
            background: #3498db;
            color: white;
        }

        .btn-edit:hover {
            background: #2980b9;
        }

        .btn-create-new {
            background: #27ae60;
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }

        .btn-create-new:hover {
            background: #229954;
            transform: translateY(-2px);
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
            overflow-y: auto;
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            max-width: 600px;
            width: 100%;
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

        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
            font-family: inherit;
        }

        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .time-input-group {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .time-input-group input {
            flex: 1;
        }

        .time-input-group select {
            width: 120px;
            background: white;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .category-header {
                flex-direction: column;
                text-align: center;
            }

            .recipes-grid {
                grid-template-columns: 1fr;
            }

            .category-tabs {
                overflow-x: auto;
            }

            .time-input-group {
                flex-direction: column;
            }

            .time-input-group select {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container" style="display: flex; justify-content: space-between; align-items: center;">
            <h1 style="margin: 0; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-shield-halved"></i> Menü Yönetimi
            </h1>
            <a href="admin-panel.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Geri Dön
            </a>
        </div>
    </div>

    <div class="container">
        <div class="category-header">
            <div class="category-icon-large">
                <i class="fas <?php echo htmlspecialchars($category['icon']); ?>"></i>
            </div>
            <div>
                <h1><?php echo htmlspecialchars($category['name']); ?></h1>
                <p>Bu kategorideki tarifleri yönetin</p>
            </div>
        </div>

        <div class="category-tabs">
            <?php 
            $all_categories->data_seek(0);
            while($cat = $all_categories->fetch_assoc()): 
            ?>
                <a href="admin-manage-menu.php?category=<?php echo $cat['id']; ?>" 
                   class="category-tab <?php echo $cat['id'] == $category_id ? 'active' : ''; ?>">
                    <i class="fas <?php echo htmlspecialchars($cat['icon']); ?>"></i>
                    <?php echo htmlspecialchars($cat['name']); ?>
                </a>
            <?php endwhile; ?>
        </div>

        <?php if($success): ?>
            <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="section">
            <h2 class="section-title">
                <i class="fas fa-check-circle"></i>
                Çarkta Olan Tarifler (<?php echo $menu_items->num_rows; ?>)
            </h2>

            <?php if($menu_items->num_rows > 0): ?>
                <div class="recipes-grid">
                    <?php while($item = $menu_items->fetch_assoc()): ?>
                        <div class="recipe-card">
                            <div class="recipe-image">
                                <img src="<?php echo htmlspecialchars($item['resim'] ?: 'https://via.placeholder.com/400x300?text=Tarif'); ?>" 
                                     alt="<?php echo htmlspecialchars($item['baslik']); ?>">
                                <?php if($item['user_id'] == $admin_user_id): ?>
                                    <div class="admin-badge">
                                        <i class="fas fa-shield-halved"></i> Admin
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div style="padding: 1.2rem;">
                                <h3 style="margin-bottom: 0.5rem; font-size: 1.1rem;"><?php echo htmlspecialchars($item['baslik']); ?></h3>
                                <p style="color: #636e72; font-size: 0.85rem; margin-bottom: 1rem;">
                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($item['ad'] . ' ' . $item['soyad']); ?>
                                </p>
                                <div class="recipe-actions">
                                    <button onclick="editRecipe(<?php echo $item['tarif_id']; ?>)" class="btn-edit" title="Tarifi Düzenle">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="removeRecipe(<?php echo $item['id']; ?>)" class="btn-remove" title="Çarktan Çıkar">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #636e72; padding: 2rem;">Henüz tarif eklenmemiş</p>
            <?php endif; ?>
        </div>

        <div class="section">
            <h2 class="section-title">
                <i class="fas fa-plus-circle"></i>
                Tarif Ekle
            </h2>

            <button class="btn-create-new" onclick="openCreateModal()">
                <i class="fas fa-magic"></i> Yeni Tarif Oluştur
            </button>

            <h3 style="margin: 2rem 0 1rem; color: #2d3436;">Veya Mevcut Tariflerden Seç:</h3>

            <?php if($available_recipes->num_rows > 0): ?>
                <div class="recipes-grid">
                    <?php while($recipe = $available_recipes->fetch_assoc()): ?>
                        <div class="recipe-card">
                            <div class="recipe-image">
                                <img src="<?php echo htmlspecialchars($recipe['resim'] ?: 'https://via.placeholder.com/400x300?text=Tarif'); ?>" 
                                     alt="<?php echo htmlspecialchars($recipe['baslik']); ?>">
                                <?php if($recipe['user_id'] == $admin_user_id): ?>
                                    <div class="admin-badge">
                                        <i class="fas fa-shield-halved"></i> Admin
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div style="padding: 1.2rem;">
                                <h3 style="margin-bottom: 0.5rem; font-size: 1.1rem;"><?php echo htmlspecialchars($recipe['baslik']); ?></h3>
                                <p style="color: #636e72; font-size: 0.85rem; margin-bottom: 1rem;">
                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($recipe['ad'] . ' ' . $recipe['soyad']); ?>
                                </p>
                                <form method="POST" style="margin: 0;">
                                    <input type="hidden" name="tarif_id" value="<?php echo $recipe['id']; ?>">
                                    <button type="submit" name="add_existing_recipe" class="btn-add" style="width: 100%;">
                                        <i class="fas fa-plus"></i> Çarka Ekle
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #636e72; padding: 2rem;">Tüm tarifler eklendi!</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Yeni Tarif Oluşturma Modal -->
    <div class="modal" id="createModal">
        <div class="modal-content">
            <h2 style="margin-bottom: 1.5rem;">
                <i class="fas fa-magic"></i> Yeni Tarif Oluştur
                <span style="display: block; font-size: 0.9rem; color: #636e72; font-weight: normal; margin-top: 0.5rem;">
                    Bu tarif "Admin" olarak kaydedilecektir
                </span>
            </h2>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Tarif Başlığı:</label>
                    <input type="text" name="baslik" required placeholder="Örn: Mercimek Çorbası">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Resim:</label>
                    <input type="file" name="resim" accept="image/*">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Hazırlanma Süresi:</label>
                    <div class="time-input-group">
                        <input type="number" name="hazirlanma_suresi" placeholder="Süre" min="1">
                        <select name="sure_birimi">
                            <option value="dakika">Dakika</option>
                            <option value="saat">Saat</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-users"></i> Porsiyon:</label>
                    <input type="text" name="porsiyon" placeholder="Örn: 4 kişilik">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-list"></i> Malzemeler:</label>
                    <textarea name="malzemeler" rows="6" required placeholder="Her satıra bir malzeme yazın&#10;Örn:&#10;1 su bardağı mercimek&#10;1 adet soğan&#10;2 yemek kaşığı tereyağı"></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-book-open"></i> Yapılışı:</label>
                    <textarea name="yapilis" rows="8" required placeholder="Tarif adımlarını yazın"></textarea>
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="submit" name="create_new_recipe" class="btn-add" style="flex: 1; padding: 0.8rem;">
                        <i class="fas fa-save"></i> Oluştur ve Ekle
                    </button>
                    <button type="button" onclick="closeCreateModal()" 
                            style="background: #636e72; color: white; padding: 0.8rem 1.5rem; border: none; border-radius: 8px; cursor: pointer; transition: all 0.3s;">
                        <i class="fas fa-times"></i> İptal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function removeRecipe(menuItemId) {
            if (confirm('Bu tarifi çarktan çıkarmak istediğinize emin misiniz?\n\nNot: Tarif sadece çarktan çıkarılacak, sistemden silinmeyecektir.')) {
                window.location.href = `admin-manage-menu.php?category=<?php echo $category_id; ?>&delete=${menuItemId}`;
            }
        }

        function editRecipe(tarifId) {
            window.location.href = `edit-recipe.php?id=${tarifId}&return=admin-manage-menu&category=<?php echo $category_id; ?>`;
        }

        function openCreateModal() {
            document.getElementById('createModal').classList.add('show');
        }

        function closeCreateModal() {
            document.getElementById('createModal').classList.remove('show');
        }

        document.getElementById('createModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeCreateModal();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeCreateModal();
            }
        });
    </script>
</body>
</html>