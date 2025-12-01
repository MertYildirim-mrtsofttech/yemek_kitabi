<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: profilim.php');
    exit;
}

$tarif_id = (int)$_GET['id'];

// Tarifin kullanıcıya ait olup olmadığını kontrol et
$check = $conn->prepare("SELECT * FROM tarifler WHERE id = ? AND user_id = ?");
$check->bind_param("ii", $tarif_id, $_SESSION['user_id']);
$check->execute();
$tarif = $check->get_result()->fetch_assoc();

if (!$tarif) {
    header('Location: profilim.php');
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
        
        $stmt = $conn->prepare("UPDATE tarifler SET baslik = ?, resim = ?, malzemeler = ?, yapilis = ?, hazirlanma_suresi = ?, porsiyon = ?, kategori = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sssssssii", $baslik, $resim_yolu, $malzemeler, $yapilis, $hazirlanma_suresi, $porsiyon, $kategori, $tarif_id, $_SESSION['user_id']);
        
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
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tarif Düzenle - Yemek Kitabı</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/3565/3565418.png">
    <style>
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
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            background: white;
            cursor: pointer;
        }
        .current-image {
            margin-top: 10px;
            position: relative;
            display: inline-block;
        }
        .current-image img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <i class="fas fa-utensils"></i>
                <a href="index.php" style="text-decoration: none; color:var(--primary);"><span>Yemek Kitabı</span></a>
            </div>
            <div class="nav-menu" id="navMenu">
                <a href="index.php">Ana Sayfa</a>
                <a href="tarif-ekle.php">Tarif Ekle</a>
                <a href="profilim.php">Profilim</a>
                <a href="logout.php" class="btn-logout">Çıkış Yap</a>
            </div>
            <div class="hamburger" id="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <div class="form-container" style="max-width: 700px;">
        <h2>Tarif Düzenle</h2>
        
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-group">
                <label>Tarif Başlığı:</label>
                <input type="text" name="baslik" required placeholder="Örn: Mercimek Çorbası" value="<?php echo htmlspecialchars($tarif['baslik']); ?>">
            </div>
            
            <div class="form-group">
                <label>Tarif Resmi:</label>
                <?php if($tarif['resim']): ?>
                <div class="current-image">
                    <img src="<?php echo htmlspecialchars($tarif['resim']); ?>" alt="Mevcut resim">
                    <p style="margin-top: 10px; color: #666; font-size: 0.9rem;">Yeni resim yüklerseniz mevcut resim değişecektir</p>
                </div>
                <?php endif; ?>
                <input type="file" name="resim" id="resim" accept="image/*" style="margin-top: 10px;">
                <div id="imagePreview" style="margin-top: 10px;"></div>
            </div>
            
            <div class="form-group">
                <label>Kategori:</label>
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
                <label>Hazırlanma Süresi:</label>
                <div class="time-input-group">
                    <input type="number" name="hazirlanma_suresi" placeholder="Süre" min="1" value="<?php echo htmlspecialchars($sure_deger); ?>">
                    <select name="sure_birimi">
                        <option value="dakika" <?php echo $sure_birimi_secili == 'dakika' ? 'selected' : ''; ?>>Dakika</option>
                        <option value="saat" <?php echo $sure_birimi_secili == 'saat' ? 'selected' : ''; ?>>Saat</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>Porsiyon:</label>
                <input type="text" name="porsiyon" placeholder="Örn: 4 kişilik" value="<?php echo htmlspecialchars($tarif['porsiyon']); ?>">
            </div>
            
            <div class="form-group">
                <label>Malzemeler:</label>
                <textarea name="malzemeler" rows="8" placeholder="Her bir malzemeyi yeni satıra yazınız" required><?php echo htmlspecialchars($tarif['malzemeler']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Yapılışı:</label>
                <textarea name="yapilis" rows="10" placeholder="Tarifin yapılışını detaylı şekilde yazınız..." required><?php echo htmlspecialchars($tarif['yapilis']); ?></textarea>
            </div>
            
            <button type="submit" class="btn-submit">Güncelle</button>
            <a href="profilim.php" class="btn-submit" style="display: inline-block; text-align: center; background: #636e72; margin-top: 10px; text-decoration: none;">İptal</a>
        </form>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; MRT Soft&Tech. Tüm hakları saklıdır.</p>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>