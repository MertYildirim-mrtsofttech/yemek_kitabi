<?php
session_start();
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ad = trim($_POST['ad']);
    $soyad = trim($_POST['soyad']);
    $email = trim($_POST['email']);
    $sifre = $_POST['sifre'];
    $sifre_tekrar = $_POST['sifre_tekrar'];
    
    if (empty($ad) || empty($soyad) || empty($email) || empty($sifre)) {
        $error = 'Tüm alanları doldurunuz!';
    } elseif ($sifre !== $sifre_tekrar) {
        $error = 'Şifreler eşleşmiyor!';
    } elseif (strlen($sifre) < 6) {
        $error = 'Şifre en az 6 karakter olmalıdır!';
    } else {
        // Email kontrolü
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Bu email zaten kayıtlı!';
        } else {
            $hashed_password = password_hash($sifre, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (ad, soyad, email, sifre) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $ad, $soyad, $email, $hashed_password);
            
            if ($stmt->execute()) {
                $success = 'Kayıt başarılı! Giriş yapabilirsiniz.';
            } else {
                $error = 'Kayıt başarısız!';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol - Yemek Kitabı</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/3565/3565418.png">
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
                <a href="login.php">Giriş Yap</a>
            </div>
            <div class="hamburger" id="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <div class="form-container">
        <h2>Kayıt Ol</h2>
        
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>Ad:</label>
                <input type="text" name="ad" required>
            </div>
            
            <div class="form-group">
                <label>Soyad:</label>
                <input type="text" name="soyad" required>
            </div>
            
            <div class="form-group">
                <label>Email:</label>
                <input type="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label>Şifre:</label>
                <input type="password" name="sifre" required>
            </div>
            
            <div class="form-group">
                <label>Şifre Tekrar:</label>
                <input type="password" name="sifre_tekrar" required>
            </div>
            
            <button type="submit" class="btn-submit">Kayıt Ol</button>
        </form>
        
        <p style="text-align: center; margin-top: 1rem;">
            Zaten hesabınız var mı? <a href="login.php" style="color: var(--primary);">Giriş Yapın</a>
        </p>
    </div>
    
    <script src="script.js"></script>
</body>
</html>