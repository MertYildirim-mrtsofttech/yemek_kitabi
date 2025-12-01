<?php
session_start();
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $sifre = $_POST['sifre'];
    
    if (empty($email) || empty($sifre)) {
        $error = 'Email ve şifre gereklidir!';
    } else {
        $stmt = $conn->prepare("SELECT id, ad, soyad, sifre FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            if (password_verify($sifre, $user['sifre'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['ad'] . ' ' . $user['soyad'];
                header('Location: index.php');
                exit;
            } else {
                $error = 'Şifre hatalı!';
            }
        } else {
            $error = 'Bu email ile kayıtlı kullanıcı bulunamadı!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - Yemek Kitabı</title>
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
                <a href="register.php">Kayıt Ol</a>
            </div>
            <div class="hamburger" id="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <div class="form-container">
        <h2>Giriş Yap</h2>
        
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>Email:</label>
                <input type="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label>Şifre:</label>
                <input type="password" name="sifre" required>
            </div>
            
            <button type="submit" class="btn-submit">Giriş Yap</button>
        </form>
        
        <p style="text-align: center; margin-top: 1rem;">
            Hesabınız yok mu? <a href="register.php" style="color: var(--primary);">Kayıt Olun</a>
        </p>
    </div>
    
    <script src="script.js"></script>
</body>
</html>