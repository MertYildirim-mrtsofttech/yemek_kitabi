<?php
session_start();
require_once 'config.php';

// Admin kontrolü
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit;
}

// Tarif ID kontrolü
if (!isset($_GET['id'])) {
    header('Location: admin-manage-recipes.php');
    exit;
}

$tarif_id = (int)$_GET['id'];
$return_page = isset($_GET['return']) ? $_GET['return'] : 'admin-manage-recipes';
$return_category = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Tarifi çek
$check = $conn->prepare("SELECT t.*, u.ad, u.soyad, u.email FROM tarifler t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
$check->bind_param("i", $tarif_id);
$check->execute();
$tarif = $check->get_result()->fetch_assoc();

if (!$tarif) {
    header('Location: admin-manage-recipes.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $baslik = trim($_POST['baslik']);
    $malzemeler = trim($_POST['malzemeler']);
    $yapilis = trim($_POST['yapilis']);
    $hazirlanma_suresi = trim($_POST['hazirlanma_suresi']);
    $sure_birimi = $_POST['sure_birimi'];
    $porsiyon = trim($_POST['porsiyon']);
    $kategori = trim($_POST['kategori']);
    
    // Süreyi dakikaya çevir
    if (!empty($hazirlanma_suresi)) {
        if ($sure_birimi == 'saat') {
            $hazirlanma_suresi = (int)$hazirlanma_suresi * 60 . ' dakika';
        } else {
            $hazirlanma_suresi = $hazirlanma_suresi . ' dakika';
        }
    }
    
    if (empty($baslik) || empty($malzemeler) || empty($yapilis)) {
        $error = 'Başlık, malzemeler ve yapılış alanları zorunludur!';
    } else {
        $resim_yolu = $tarif['resim'];
        
        // Yeni resim yüklendiyse
        if (isset($_FILES['resim']) && $_FILES['resim']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $filename = $_FILES['resim']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_filename = uniqid() . '.' . $ext;
                $upload_path = UPLOAD_DIR . $new_filename;
                
                if (move_uploaded_file($_FILES['resim']['tmp_name'], $upload_path)) {
                    // Eski resmi sil
                    if ($resim_yolu && file_exists($resim_yolu)) {
                        unlink($resim_yolu);
                    }
                    $resim_yolu = $upload_path;
                }
            }
        }
        
        $stmt = $conn->prepare("UPDATE tarifler SET baslik = ?, resim = ?, malzemeler = ?, yapilis = ?, hazirlanma_suresi = ?, porsiyon = ?, kategori = ? WHERE id = ?");
        $stmt->bind_param("sssssssi", $baslik, $resim_yolu, $malzemeler, $yapilis, $hazirlanma_suresi, $porsiyon, $kategori, $tarif_id);
        
        if ($stmt->execute()) {
            $success = 'Tarif başarıyla güncellendi!';
            // Güncel tarifu yeniden çek
            $check->execute();
            $tarif = $check->get_result()->fetch_assoc();
        } else {
            $error = 'Tarif güncellenirken hata oluştu!';
        }
    }
}

// Mevcut süreyi ayrıştır
$sure_deger = '';
$sure_birimi_secili = 'dakika';
if (!empty($tarif['hazirlanma_suresi'])) {
    $sure_str = $tarif['hazirlanma_suresi'];
    preg_match('/(\d+)\s*(dakika|saat)/i', $sure_str, $matches);
    if ($matches) {
        $sure_deger = $matches[1];
        $sure_birimi_secili = strtolower($matches[2]);
    }
}

// Geri dönüş URL'sini oluştur
$back_url = $return_page . '.php';
if ($return_page == 'admin-manage-menu' && $return_category > 0) {
    $back_url .= '?category=' . $return_category;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tarif Düzenle - Admin Panel</title>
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
            max-width: 900px;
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
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn:hover {
            background: white;
            color: #667eea;
        }

        .form-card {
            background: white;
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .form-title {
            font-size: 1.8rem;
            color: #2d3436;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .recipe-owner-info {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #636e72;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2d3436;
            font-weight: 600;
            font-size: 0.95rem;
        }

        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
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
        }

        .current-image {
            margin-top: 10px;
            position: relative;
        }

        .current-image img {
            max-width: 100%;
            max-height: 250px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .current-image-label {
            display: inline-block;
            margin-top: 10px;
            padding: 0.5rem 1rem;
            background: #dfe6e9;
            border-radius: 6px;
            font-size: 0.85rem;
            color: #2d3436;
        }

        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
            margin-top: 10px;
        }

        .file-input-wrapper input[type=file] {
            position: absolute;
            left: -9999px;
        }

        .file-input-label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 0.8rem;
            background: #f8f9fa;
            border: 2px dashed #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            color: #636e72;
            font-weight: 500;
        }

        .file-input-label:hover {
            border-color: #667eea;
            background: #f0f3ff;
            color: #667eea;
        }

        .btn-group {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            flex: 1;
            padding: 1rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #636e72;
            color: white;
        }

        .btn-secondary:hover {
            background: #4a5459;
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.3s ease;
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

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        #imagePreview {
            margin-top: 10px;
        }

        #imagePreview img {
            max-width: 100%;
            max-height: 250px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        @media (max-width: 768px) {
            .container {
                padding: 1.5rem 15px;
            }

            .form-card {
                padding: 1.5rem;
            }

            .form-title {
                font-size: 1.5rem;
            }

            .btn-group {
                flex-direction: column;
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
        <div class="container" style="max-width: 1400px; display: flex; justify-content: space-between; align-items: center;">
            <h1 style="margin: 0; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-edit"></i> Tarif Düzenle
            </h1>
            <a href="<?php echo htmlspecialchars($back_url); ?>" class="back-btn">
                <i class="fas fa-arrow-left"></i> Geri Dön
            </a>
        </div>
    </div>

    <div class="container">
        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <h2 class="form-title">
                <i class="fas fa-utensils"></i>
                <?php echo htmlspecialchars($tarif['baslik']); ?>
            </h2>

            <div class="recipe-owner-info">
                <i class="fas fa-user-circle"></i>
                <span>Tarif Sahibi: <strong><?php echo htmlspecialchars($tarif['ad'] . ' ' . $tarif['soyad']); ?></strong> (<?php echo htmlspecialchars($tarif['email']); ?>)</span>
            </div>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Tarif Başlığı:</label>
                    <input type="text" name="baslik" required placeholder="Örn: Mercimek Çorbası" value="<?php echo htmlspecialchars($tarif['baslik']); ?>">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Tarif Resmi:</label>
                    <?php if($tarif['resim']): ?>
                    <div class="current-image">
                        <img src="<?php echo htmlspecialchars($tarif['resim']); ?>" alt="Mevcut resim">
                        <span class="current-image-label">
                            <i class="fas fa-check-circle"></i> Mevcut resim gösteriliyor
                        </span>
                    </div>
                    <?php endif; ?>
                    <div class="file-input-wrapper">
                        <input type="file" name="resim" id="resim" accept="image/*" onchange="previewImage(this)">
                        <label for="resim" class="file-input-label">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span>Yeni Resim Yükle (İsteğe Bağlı)</span>
                        </label>
                    </div>
                    <div id="imagePreview"></div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Kategori:</label>
                    <select name="kategori">
                        <option value="">Seçiniz</option>
                        <option value="Ana Yemek" <?php echo $tarif['kategori'] == 'Ana Yemek' ? 'selected' : ''; ?>>Ana Yemek</option>
                        <option value="Çorba" <?php echo $tarif['kategori'] == 'Çorba' ? 'selected' : ''; ?>>Çorba</option>
                        <option value="Salata" <?php echo $tarif['kategori'] == 'Salata' ? 'selected' : ''; ?>>Salata</option>
                        <option value="Tatlı" <?php echo $tarif['kategori'] == 'Tatlı' ? 'selected' : ''; ?>>Tatlı</option>
                        <option value="İçecek" <?php echo $tarif['kategori'] == 'İçecek' ? 'selected' : ''; ?>>İçecek</option>
                        <option value="Atıştırmalık" <?php echo $tarif['kategori'] == 'Atıştırmalık' ? 'selected' : ''; ?>>Atıştırmalık</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Hazırlanma Süresi:</label>
                    <div class="time-input-group">
                        <input type="number" name="hazirlanma_suresi" placeholder="Süre" min="1" value="<?php echo htmlspecialchars($sure_deger); ?>">
                        <select name="sure_birimi">
                            <option value="dakika" <?php echo $sure_birimi_secili == 'dakika' ? 'selected' : ''; ?>>Dakika</option>
                            <option value="saat" <?php echo $sure_birimi_secili == 'saat' ? 'selected' : ''; ?>>Saat</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-users"></i> Porsiyon:</label>
                    <input type="text" name="porsiyon" placeholder="Örn: 4 kişilik" value="<?php echo htmlspecialchars($tarif['porsiyon']); ?>">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-list"></i> Malzemeler:</label>
                    <textarea name="malzemeler" rows="8" placeholder="Her bir malzemeyi yeni satıra yazınız&#10;Örn:&#10;1 su bardağı mercimek&#10;1 adet soğan&#10;2 yemek kaşığı tereyağı" required><?php echo htmlspecialchars($tarif['malzemeler']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-book-open"></i> Yapılışı:</label>
                    <textarea name="yapilis" rows="10" placeholder="Tarifin yapılışını detaylı şekilde yazınız..." required><?php echo htmlspecialchars($tarif['yapilis']); ?></textarea>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Değişiklikleri Kaydet
                    </button>
                    <a href="<?php echo htmlspecialchars($back_url); ?>" class="btn btn-secondary">
                        <i class="fas fa-times"></i> İptal
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const label = document.querySelector('.file-input-label span');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = '<img src="' + e.target.result + '" alt="Yeni resim önizleme">';
                    label.textContent = input.files[0].name;
                };
                
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.innerHTML = '';
                label.textContent = 'Yeni Resim Yükle (İsteğe Bağlı)';
            }
        }
    </script>
</body>
</html>