<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit;
}

$success = '';
$error = '';

// Tarif silme işlemi
if (isset($_GET['delete'])) {
    $tarif_id = (int)$_GET['delete'];
    
    // Önce tarife ait yorumları sil
    $conn->query("DELETE FROM yorumlar WHERE tarif_id = $tarif_id");
    
    // Çarktan kaldır
    $conn->query("DELETE FROM daily_menu_items WHERE tarif_id = $tarif_id");
    
    // Tarif resmini sil
    $resim_query = $conn->query("SELECT resim FROM tarifler WHERE id = $tarif_id");
    if ($resim_row = $resim_query->fetch_assoc()) {
        if (!empty($resim_row['resim']) && file_exists($resim_row['resim'])) {
            unlink($resim_row['resim']);
        }
    }
    
    // Tarifi sil
    $stmt = $conn->prepare("DELETE FROM tarifler WHERE id = ?");
    $stmt->bind_param("i", $tarif_id);
    
    if ($stmt->execute()) {
        $success = 'Tarif başarıyla silindi!';
    } else {
        $error = 'Tarif silinirken hata oluştu!';
    }
}

// Arama ve filtreleme
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_user = isset($_GET['user']) ? (int)$_GET['user'] : 0;
$filter_category = isset($_GET['category']) ? trim($_GET['category']) : '';

// Tarifleri çek
$query = "SELECT t.*, u.ad, u.soyad, u.email,
          (SELECT COUNT(*) FROM yorumlar WHERE tarif_id = t.id) as yorum_sayisi,
          (SELECT COUNT(*) FROM daily_menu_items WHERE tarif_id = t.id AND is_active = 1) as cark_sayisi
          FROM tarifler t
          JOIN users u ON t.user_id = u.id
          WHERE 1=1";

$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (t.baslik LIKE ? OR t.malzemeler LIKE ? OR t.yapilis LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if ($filter_user > 0) {
    $query .= " AND t.user_id = ?";
    $params[] = $filter_user;
    $types .= "i";
}

if (!empty($filter_category)) {
    $query .= " AND t.kategori = ?";
    $params[] = $filter_category;
    $types .= "s";
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$tarifler = $stmt->get_result();

// Tüm kullanıcıları çek
$users = $conn->query("SELECT id, ad, soyad, email FROM users ORDER BY ad, soyad");

// Kategorileri çek
$categories = $conn->query("SELECT DISTINCT kategori FROM tarifler WHERE kategori IS NOT NULL AND kategori != '' ORDER BY kategori");

// Admin kullanıcısının ID'sini al
$admin_user_check = $conn->query("SELECT id FROM users WHERE email = 'admin@system.local' LIMIT 1");
$admin_user_id = $admin_user_check->num_rows > 0 ? $admin_user_check->fetch_assoc()['id'] : 0;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tarif Yönetimi - Admin Panel</title>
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

        .page-header {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }

        .filters-section {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .form-group label {
            font-weight: 600;
            color: #2d3436;
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group select {
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-filter {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-reset {
            background: #636e72;
            color: white;
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .recipes-table {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #e0e0e0;
        }

        tbody tr:hover {
            background: #f8f9fa;
        }

        .recipe-thumb {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .recipe-title {
            font-weight: 600;
            color: #2d3436;
            display: block;
            margin-bottom: 0.3rem;
        }

        .recipe-category {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            background: #dfe6e9;
            border-radius: 15px;
            font-size: 0.85rem;
            color: #2d3436;
        }

        .user-info {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }

        .user-name {
            font-weight: 600;
            color: #2d3436;
        }

        .user-email {
            font-size: 0.85rem;
            color: #636e72;
        }

        .admin-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 0.3rem 0.8rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 700;
            margin-top: 0.3rem;
        }

        .stats-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 0.3rem 0.6rem;
            background: #dfe6e9;
            border-radius: 12px;
            font-size: 0.85rem;
            margin-right: 0.5rem;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-edit,
        .btn-delete {
            padding: 0.6rem 1rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
        }

        .btn-edit {
            background: #3498db;
            color: white;
        }

        .btn-edit:hover {
            background: #2980b9;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
        }

        .btn-delete:hover {
            background: #c0392b;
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
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }

        .no-results {
            text-align: center;
            padding: 3rem;
            color: #636e72;
        }

        .no-results i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        @media (max-width: 1200px) {
            .recipes-table {
                overflow-x: auto;
            }

            table {
                min-width: 1000px;
            }
        }

        @media (max-width: 768px) {
            .filters-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container" style="display: flex; justify-content: space-between; align-items: center;">
            <h1 style="margin: 0; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-utensils"></i> Tarif Yönetimi
            </h1>
            <a href="admin-panel.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Admin Panel
            </a>
        </div>
    </div>

    <div class="container">
        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="page-header">
            <h2 style="margin-bottom: 0.5rem;">
                <i class="fas fa-list"></i> Tüm Tarifler
            </h2>
            <p style="color: #636e72;">
                Toplam <strong><?php echo $tarifler->num_rows; ?></strong> tarif bulundu
            </p>
        </div>

        <div class="filters-section">
            <h3 style="margin-bottom: 1rem; color: #2d3436;">
                <i class="fas fa-filter"></i> Filtrele
            </h3>
            <form method="GET" action="">
                <div class="filters-grid">
                    <div class="form-group">
                        <label>Arama:</label>
                        <input type="text" name="search" 
                               value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Tarif adı, malzeme veya yapılış...">
                    </div>

                    <div class="form-group">
                        <label>Kullanıcı:</label>
                        <select name="user">
                            <option value="0">Tüm Kullanıcılar</option>
                            <?php 
                            $users->data_seek(0);
                            while($user = $users->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $user['id']; ?>" 
                                        <?php echo $filter_user == $user['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['ad'] . ' ' . $user['soyad']); ?>
                                    <?php if($user['id'] == $admin_user_id): ?> (Admin)<?php endif; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Kategori:</label>
                        <select name="category">
                            <option value="">Tüm Kategoriler</option>
                            <?php 
                            $categories->data_seek(0);
                            while($cat = $categories->fetch_assoc()): 
                            ?>
                                <option value="<?php echo htmlspecialchars($cat['kategori']); ?>" 
                                        <?php echo $filter_category == $cat['kategori'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['kategori']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="submit" class="btn-filter">
                        <i class="fas fa-search"></i> Filtrele
                    </button>
                    <a href="admin-manage-recipes.php" class="btn-reset">
                        <i class="fas fa-redo"></i> Sıfırla
                    </a>
                </div>
            </form>
        </div>

        <?php if($tarifler->num_rows > 0): ?>
            <div class="recipes-table">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 100px;">Resim</th>
                            <th>Tarif Bilgileri</th>
                            <th>Yazar</th>
                            <th>İstatistikler</th>
                            <th style="width: 200px;">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($tarif = $tarifler->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <img src="<?php echo htmlspecialchars($tarif['resim'] ?: 'https://via.placeholder.com/400x300?text=Tarif'); ?>" 
                                         alt="<?php echo htmlspecialchars($tarif['baslik']); ?>"
                                         class="recipe-thumb">
                                </td>
                                <td>
                                    <span class="recipe-title"><?php echo htmlspecialchars($tarif['baslik']); ?></span>
                                    <?php if($tarif['kategori']): ?>
                                        <span class="recipe-category">
                                            <i class="fas fa-tag"></i> <?php echo htmlspecialchars($tarif['kategori']); ?>
                                        </span>
                                    <?php endif; ?>
                                    <div style="margin-top: 0.5rem; font-size: 0.85rem; color: #636e72;">
                                        <i class="far fa-clock"></i> <?php echo date('d.m.Y', strtotime($tarif['created_at'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-info">
                                        <span class="user-name">
                                            <?php echo htmlspecialchars($tarif['ad'] . ' ' . $tarif['soyad']); ?>
                                        </span>
                                        <span class="user-email"><?php echo htmlspecialchars($tarif['email']); ?></span>
                                        <?php if($tarif['user_id'] == $admin_user_id): ?>
                                            <span class="admin-badge">
                                                <i class="fas fa-shield-halved"></i> Admin
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="stats-badge">
                                        <i class="fas fa-comments"></i> <?php echo $tarif['yorum_sayisi']; ?>
                                    </span>
                                    <?php if($tarif['cark_sayisi'] > 0): ?>
                                        <span class="stats-badge" style="background: #d1f2eb; color: #00b894;">
                                            <i class="fas fa-circle-notch"></i> Çarkta
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit-recipe.php?id=<?php echo $tarif['id']; ?>&return=admin-manage-recipes" 
                                           class="btn-edit">
                                            <i class="fas fa-edit"></i> Düzenle
                                        </a>
                                        <button onclick="deleteRecipe(<?php echo $tarif['id']; ?>, '<?php echo htmlspecialchars(addslashes($tarif['baslik'])); ?>')" 
                                                class="btn-delete">
                                            <i class="fas fa-trash"></i> Sil
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-results">
                <i class="fas fa-search"></i>
                <h3>Tarif Bulunamadı</h3>
                <p>Arama kriterlerinize uygun tarif bulunamadı.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function deleteRecipe(tarifId, tarifBaslik) {
            if (confirm(`"${tarifBaslik}" adlı tarifi silmek istediğinize emin misiniz?\n\nBu işlem geri alınamaz ve tarifinle ilgili tüm yorumlar da silinecektir.`)) {
                window.location.href = `admin-manage-recipes.php?delete=${tarifId}<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $filter_user > 0 ? '&user=' . $filter_user : ''; ?><?php echo !empty($filter_category) ? '&category=' . urlencode($filter_category) : ''; ?>`;
            }
        }
    </script>
</body>
</html>