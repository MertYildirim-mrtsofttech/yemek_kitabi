<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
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
    
    // Süreyi uygun formata çevir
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
        $resim_yolu = '';
        
        // Resim yükleme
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
        
        $stmt = $conn->prepare("INSERT INTO tarifler (user_id, baslik, resim, malzemeler, yapilis, hazirlanma_suresi, porsiyon, kategori) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssssss", $_SESSION['user_id'], $baslik, $resim_yolu, $malzemeler, $yapilis, $hazirlanma_suresi, $porsiyon, $kategori);
        
        if ($stmt->execute()) {
            $success = 'Tarif başarıyla eklendi!';
            header('Location: index.php');
            exit;
        } else {
            $error = 'Tarif eklenirken hata oluştu!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tarif Ekle - Yemek Kitabı</title>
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
        <h2>Yeni Tarif Ekle</h2>
        
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-group">
                <label>Tarif Başlığı:</label>
                <input type="text" name="baslik" required placeholder="Örn: Mercimek Çorbası">
            </div>
            
            <div class="form-group">
                <label>Tarif Resmi:</label>
                <input type="file" name="resim" id="resim" accept="image/*">
                <div id="imagePreview" style="margin-top: 10px;"></div>
            </div>
            
            <div class="form-group">
                <label>Kategori:</label>
                <select name="kategori">
                    <option value="">Seçiniz</option>
                    <option value="Ana Yemek">Ana Yemek</option>
                    <option value="Çorba">Çorba</option>
                    <option value="Salata">Salata</option>
                    <option value="Tatlı">Tatlı</option>
                    <option value="İçecek">İçecek</option>
                    <option value="Atıştırmalık">Atıştırmalık</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Hazırlanma Süresi:</label>
                <div class="time-input-group">
                    <input type="number" name="hazirlanma_suresi" placeholder="Süre" min="1">
                    <select name="sure_birimi">
                        <option value="dakika">Dakika</option>
                        <option value="saat">Saat</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>Porsiyon:</label>
                <input type="text" name="porsiyon" placeholder="Örn: 4 kişilik">
            </div>
            
            <div class="form-group">
                <label>Malzemeler:</label>
                <textarea name="malzemeler" rows="8" placeholder="Her bir malzemeyi yeni satıra yazınız&#10;Örn:&#10;1 su bardağı mercimek&#10;1 adet soğan&#10;2 yemek kaşığı salça" required></textarea>
            </div>
            
            <div class="form-group">
                <label>Yapılışı:</label>
                <textarea name="yapilis" rows="10" placeholder="Tarifin yapılışını detaylı şekilde yazınız..." required></textarea>
            </div>
            
            <button type="submit" class="btn-submit">Tarifi Paylaş</button>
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