<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Kullanıcı bilgilerini çek
$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $_SESSION['user_id']);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();

$error = '';
$success = '';

// Profil güncelleme
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $ad = trim($_POST['ad']);
    $soyad = trim($_POST['soyad']);
    $email = trim($_POST['email']);
    
    if (empty($ad) || empty($soyad) || empty($email)) {
        $error = 'Tüm alanları doldurunuz!';
    } else {
        // Email kontrolü (kendi emaili hariç)
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->bind_param("si", $email, $_SESSION['user_id']);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Bu email adresi başka bir kullanıcı tarafından kullanılıyor!';
        } else {
            $stmt = $conn->prepare("UPDATE users SET ad = ?, soyad = ?, email = ? WHERE id = ?");
            $stmt->bind_param("sssi", $ad, $soyad, $email, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $success = 'Profil bilgileriniz başarıyla güncellendi!';
                $_SESSION['user_name'] = $ad . ' ' . $soyad;
                // Güncel bilgileri tekrar çek
                $user_stmt->execute();
                $user = $user_stmt->get_result()->fetch_assoc();
            } else {
                $error = 'Güncelleme sırasında bir hata oluştu!';
            }
        }
    }
}

// Şifre değiştirme
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $eski_sifre = $_POST['eski_sifre'];
    $yeni_sifre = $_POST['yeni_sifre'];
    $yeni_sifre_tekrar = $_POST['yeni_sifre_tekrar'];
    
    if (empty($eski_sifre) || empty($yeni_sifre) || empty($yeni_sifre_tekrar)) {
        $error = 'Tüm şifre alanlarını doldurunuz!';
    } elseif ($yeni_sifre !== $yeni_sifre_tekrar) {
        $error = 'Yeni şifreler eşleşmiyor!';
    } elseif (strlen($yeni_sifre) < 6) {
        $error = 'Yeni şifre en az 6 karakter olmalıdır!';
    } else {
        // Eski şifre kontrolü
        if (password_verify($eski_sifre, $user['sifre'])) {
            $hashed_password = password_hash($yeni_sifre, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET sifre = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $success = 'Şifreniz başarıyla değiştirildi!';
            } else {
                $error = 'Şifre değiştirme sırasında bir hata oluştu!';
            }
        } else {
            $error = 'Eski şifreniz yanlış!';
        }
    }
}

// Kullanıcının tariflerini çek
$sql = "SELECT t.*, 
        (SELECT COUNT(*) FROM tarif_begeniler WHERE tarif_id = t.id) as begeni_sayisi,
        (SELECT COUNT(*) FROM yorumlar WHERE tarif_id = t.id) as yorum_sayisi
        FROM tarifler t 
        WHERE t.user_id = ?
        ORDER BY t.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profilim - Yemek Kitabı</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/3565/3565418.png">
    <style>
        .profile-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .profile-header {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            text-align: center;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 3rem;
            color: white;
        }

        .profile-name {
            font-size: 2rem;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .profile-email {
            color: #666;
            font-size: 1.1rem;
        }

        .profile-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .tab-btn {
            padding: 1rem 2rem;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            color: var(--dark);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .tab-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .tab-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .profile-form {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            max-width: 600px;
            margin: 0 auto;
        }

        .profile-form h3 {
            color: var(--dark);
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .edit-btn {
            position: absolute;
            top: 10px;
            left: 10px;
            background: var(--secondary);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2;
        }

        .edit-btn:hover {
            background: #3db0a7;
            transform: scale(1.1);
        }

        .recipe-image {
            position: relative;
        }

        .action-buttons {
            position: absolute;
            top: 10px;
            left: 10px;
            right: 10px;
            display: flex;
            justify-content: space-between;
            z-index: 2;
        }

        .profile-stats {
            display: flex;
            gap: 2rem;
            justify-content: center;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }

        .stat-box {
            text-align: center;
            padding: 1rem 2rem;
            background: rgba(78, 205, 196, 0.1);
            border-radius: 10px;
        }

        .stat-box .number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
        }

        .stat-box .label {
            color: #666;
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            .profile-avatar {
                width: 100px;
                height: 100px;
                font-size: 2.5rem;
            }

            .profile-name {
                font-size: 1.5rem;
            }

            .profile-tabs {
                gap: 0.5rem;
            }

            .tab-btn {
                padding: 0.8rem 1.5rem;
                font-size: 0.9rem;
                flex: 1;
                min-width: calc(50% - 0.5rem);
                justify-content: center;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .profile-form {
                padding: 1.5rem;
            }

            .profile-stats {
                gap: 1rem;
            }

            .stat-box {
                padding: 0.8rem 1.5rem;
            }

            .stat-box .number {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .tab-btn {
                min-width: 100%;
            }

            .profile-header {
                padding: 1.5rem;
            }

            .recipes-grid {
                grid-template-columns: 1fr;
            }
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

    <div class="profile-container">
        <!-- Profil Header -->
        <div class="profile-header">
            <div class="profile-avatar">
                <i class="fas fa-user"></i>
            </div>
            <h1 class="profile-name"><?php echo htmlspecialchars($user['ad'] . ' ' . $user['soyad']); ?></h1>
            <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
            
            <div class="profile-stats">
                <div class="stat-box">
                    <div class="number"><?php echo $result->num_rows; ?></div>
                    <div class="label">Tarif</div>
                </div>
                <div class="stat-box">
                    <div class="number">
                        <?php 
                        $like_stmt = $conn->prepare("SELECT COUNT(*) as total FROM tarif_begeniler tb JOIN tarifler t ON tb.tarif_id = t.id WHERE t.user_id = ?");
                        $like_stmt->bind_param("i", $_SESSION['user_id']);
                        $like_stmt->execute();
                        echo $like_stmt->get_result()->fetch_assoc()['total'];
                        ?>
                    </div>
                    <div class="label">Beğeni</div>
                </div>
                <div class="stat-box">
                    <div class="number">
                        <?php 
                        echo date('Y', strtotime($user['created_at']));
                        ?>
                    </div>
                    <div class="label">Katılım Yılı</div>
                </div>
            </div>
        </div>

        <?php if($error): ?>
            <div class="alert alert-error" style="max-width: 600px; margin: 0 auto 1rem;"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success" style="max-width: 600px; margin: 0 auto 1rem;"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Tabs -->
        <div class="profile-tabs">
            <button class="tab-btn active" onclick="switchTab('tarifler')">
                <i class="fas fa-utensils"></i> Tariflerim
            </button>
            <button class="tab-btn" onclick="switchTab('bilgiler')">
                <i class="fas fa-user-edit"></i> Bilgilerimi Düzenle
            </button>
            <button class="tab-btn" onclick="switchTab('sifre')">
                <i class="fas fa-lock"></i> Şifre Değiştir
            </button>
        </div>

        <!-- Tariflerim Tab -->
        <div id="tarifler-tab" class="tab-content active">
            <?php if($result->num_rows > 0): ?>
            <div class="recipes-grid">
                <?php while($row = $result->fetch_assoc()): ?>
                <div class="recipe-card">
                    <div class="recipe-image">
                        <img src="<?php echo htmlspecialchars($row['resim'] ?: 'https://via.placeholder.com/400x300?text=Tarif+Resmi'); ?>" alt="<?php echo htmlspecialchars($row['baslik']); ?>">
                        <div class="action-buttons">
                            <a href="tarif-duzenle.php?id=<?php echo $row['id']; ?>" class="edit-btn" title="Düzenle">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button class="delete-btn" onclick="tarifSil(<?php echo $row['id']; ?>)" title="Sil">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="recipe-content">
                        <h3><?php echo htmlspecialchars($row['baslik']); ?></h3>
                        <div class="recipe-meta">
                            <?php if($row['hazirlanma_suresi']): ?>
                            <span><i class="far fa-clock"></i> <?php echo htmlspecialchars($row['hazirlanma_suresi']); ?></span>
                            <?php endif; ?>
                            <?php if($row['porsiyon']): ?>
                            <span><i class="fas fa-users"></i> <?php echo htmlspecialchars($row['porsiyon']); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="recipe-stats">
                            <span class="stat-item">
                                <i class="fas fa-heart"></i> <?php echo $row['begeni_sayisi']; ?>
                            </span>
                            <span class="stat-item">
                                <i class="fas fa-comment"></i> <?php echo $row['yorum_sayisi']; ?>
                            </span>
                        </div>
                        <a href="tarif-detay.php?id=<?php echo $row['id']; ?>" class="btn-view">Tarifi Gör</a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div style="text-align: center; padding: 3rem; background: white; border-radius: 15px; margin-top: 2rem;">
                <i class="fas fa-utensils" style="font-size: 4rem; color: #ddd; margin-bottom: 1rem;"></i>
                <h3>Henüz tarif eklemediniz</h3>
                <p style="color: #666; margin: 1rem 0;">İlk tarifini ekleyerek başla!</p>
                <a href="tarif-ekle.php" class="btn-view" style="display: inline-block; width: auto; padding: 1rem 2rem; margin-top: 1rem;">Tarif Ekle</a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Bilgilerimi Düzenle Tab -->
        <div id="bilgiler-tab" class="tab-content">
            <div class="profile-form">
                <h3><i class="fas fa-user-edit"></i> Profil Bilgilerini Düzenle</h3>
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Ad:</label>
                            <input type="text" name="ad" value="<?php echo htmlspecialchars($user['ad']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Soyad:</label>
                            <input type="text" name="soyad" value="<?php echo htmlspecialchars($user['soyad']); ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Email:</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <button type="submit" name="update_profile" class="btn-submit">
                        <i class="fas fa-save"></i> Değişiklikleri Kaydet
                    </button>
                </form>
            </div>
        </div>

        <!-- Şifre Değiştir Tab -->
        <div id="sifre-tab" class="tab-content">
            <div class="profile-form">
                <h3><i class="fas fa-lock"></i> Şifre Değiştir</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Eski Şifre:</label>
                        <input type="password" name="eski_sifre" required>
                    </div>
                    <div class="form-group">
                        <label>Yeni Şifre:</label>
                        <input type="password" name="yeni_sifre" required minlength="6">
                        <small style="color: #666; display: block; margin-top: 5px;">En az 6 karakter olmalıdır</small>
                    </div>
                    <div class="form-group">
                        <label>Yeni Şifre Tekrar:</label>
                        <input type="password" name="yeni_sifre_tekrar" required minlength="6">
                    </div>
                    <button type="submit" name="change_password" class="btn-submit">
                        <i class="fas fa-key"></i> Şifreyi Değiştir
                    </button>
                </form>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; MRT Soft&Tech. Tüm hakları saklıdır.</p>
        </div>
    </footer>

    <script src="script.js"></script>
    <script>
        function switchTab(tabName) {
            // Tüm tabları gizle
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Tüm tab butonlarını pasif yap
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Seçili tabı göster
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Seçili butonu aktif yap
            event.target.closest('.tab-btn').classList.add('active');
            
            // Sayfa başına kaydır
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    </script>
</body>
</html>