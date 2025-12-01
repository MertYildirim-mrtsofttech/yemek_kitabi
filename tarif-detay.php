<?php
session_start();
require_once 'config.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$tarif_id = (int)$_GET['id'];

// Tarif bilgilerini çek
$stmt = $conn->prepare("SELECT t.*, u.ad, u.soyad, 
                        (SELECT COUNT(*) FROM tarif_begeniler WHERE tarif_id = t.id) as begeni_sayisi
                        FROM tarifler t 
                        JOIN users u ON t.user_id = u.id 
                        WHERE t.id = ?");
$stmt->bind_param("i", $tarif_id);
$stmt->execute();
$tarif = $stmt->get_result()->fetch_assoc();

if (!$tarif) {
    header('Location: index.php');
    exit;
}

// Yorum ekleme
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    if (isset($_POST['yorum'])) {
        $yorum = trim($_POST['yorum']);
        $parent_id = isset($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        
        if (!empty($yorum)) {
            if ($parent_id) {
                $stmt = $conn->prepare("INSERT INTO yorumlar (tarif_id, user_id, parent_id, yorum) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("iiis", $tarif_id, $_SESSION['user_id'], $parent_id, $yorum);
            } else {
                $stmt = $conn->prepare("INSERT INTO yorumlar (tarif_id, user_id, yorum) VALUES (?, ?, ?)");
                $stmt->bind_param("iis", $tarif_id, $_SESSION['user_id'], $yorum);
            }
            $stmt->execute();
            header("Location: tarif-detay.php?id=" . $tarif_id);
            exit;
        }
    }
}

// Ana yorumları çek
$yorumlar_sql = "SELECT y.*, u.ad, u.soyad,
                 (SELECT COUNT(*) FROM yorum_begeniler WHERE yorum_id = y.id) as begeni_sayisi
                 FROM yorumlar y
                 JOIN users u ON y.user_id = u.id
                 WHERE y.tarif_id = ? AND y.parent_id IS NULL
                 ORDER BY y.created_at DESC";
$stmt = $conn->prepare($yorumlar_sql);
$stmt->bind_param("i", $tarif_id);
$stmt->execute();
$yorumlar = $stmt->get_result();

// Yorum yanıtlarını getir fonksiyonu
function getYorumYanitlari($conn, $parent_id) {
    $stmt = $conn->prepare("SELECT y.*, u.ad, u.soyad,
                            (SELECT COUNT(*) FROM yorum_begeniler WHERE yorum_id = y.id) as begeni_sayisi
                            FROM yorumlar y
                            JOIN users u ON y.user_id = u.id
                            WHERE y.parent_id = ?
                            ORDER BY y.created_at ASC");
    $stmt->bind_param("i", $parent_id);
    $stmt->execute();
    return $stmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($tarif['baslik']); ?> - Yemek Kitabı</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/3565/3565418.png">
</head>

<style>
    .btn-login {
        margin-bottom: 2%;
    }
</style>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <i class="fas fa-utensils"></i>
                <a href="index.php" style="text-decoration: none; color:var(--primary);"><span>Yemek Kitabı</span></a>
            </div>
            <div class="nav-menu" id="navMenu">
                <a href="index.php">Ana Sayfa</a>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="tarif-ekle.php">Tarif Ekle</a>
                    <a href="profilim.php">Profilim</a>
                    <a href="logout.php" class="btn-logout">Çıkış Yap</a>
                <?php else: ?>
                    <a href="login.php" class="btn-login">Giriş Yap</a>
                    <a href="register.php" class="btn-register">Kayıt Ol</a>
                <?php endif; ?>
            </div>
            <div class="hamburger" id="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <div class="recipe-detail">
        <img src="<?php echo htmlspecialchars($tarif['resim'] ?: 'https://via.placeholder.com/900x400?text=Tarif+Resmi'); ?>" alt="<?php echo htmlspecialchars($tarif['baslik']); ?>" class="detail-image">
        
        <div class="detail-content">
            <div class="detail-header">
                <h1><?php echo htmlspecialchars($tarif['baslik']); ?></h1>
                
                <p class="recipe-author">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($tarif['ad'] . ' ' . $tarif['soyad']); ?>
                    <span style="margin-left: 20px; color: #999;">
                        <i class="far fa-calendar"></i> <?php echo date('d.m.Y', strtotime($tarif['created_at'])); ?>
                    </span>
                </p>
                
                <div class="detail-info">
                    <?php if($tarif['kategori']): ?>
                    <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($tarif['kategori']); ?></span>
                    <?php endif; ?>
                    <?php if($tarif['hazirlanma_suresi']): ?>
                    <span><i class="far fa-clock"></i> <?php echo htmlspecialchars($tarif['hazirlanma_suresi']); ?></span>
                    <?php endif; ?>
                    <?php if($tarif['porsiyon']): ?>
                    <span><i class="fas fa-users"></i> <?php echo htmlspecialchars($tarif['porsiyon']); ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="recipe-stats" style="margin-top: 1rem;">
                    <button class="stat-btn like-btn" onclick="tarifBegen(<?php echo $tarif['id']; ?>)">
                        <i class="fas fa-heart"></i>
                        <span class="like-count" data-tarif="<?php echo $tarif['id']; ?>"><?php echo $tarif['begeni_sayisi']; ?></span> Beğeni
                    </button>
                </div>
            </div>
            
            <div class="detail-section">
                <h2>Malzemeler</h2>
                <p><?php echo nl2br(htmlspecialchars($tarif['malzemeler'])); ?></p>
            </div>
            
            <div class="detail-section">
                <h2>Yapılışı</h2>
                <p><?php echo nl2br(htmlspecialchars($tarif['yapilis'])); ?></p>
            </div>
            
            <div class="comments-section">
                <h2>Yorumlar (<?php echo $yorumlar->num_rows; ?>)</h2>
                
                <?php if(isset($_SESSION['user_id'])): ?>
                <form method="POST" action="" style="margin-bottom: 2rem;">
                    <div class="form-group">
                        <textarea name="yorum" placeholder="Yorumunuzu yazın..." rows="4" required style="width: 100%; padding: 1rem; border: 2px solid #e0e0e0; border-radius: 8px;"></textarea>
                    </div>
                    <button type="submit" class="btn-submit">Yorum Yap</button>
                </form>
                <?php else: ?>
                <p style="text-align: center; padding: 2rem; background: #f8f9fa; border-radius: 10px;">
                    Yorum yapmak için <a href="login.php" style="color: var(--primary);">giriş yapın</a>
                </p>
                <?php endif; ?>
                
                <?php while($yorum = $yorumlar->fetch_assoc()): ?>
                <div class="comment">
                    <div class="comment-header">
                        <span class="comment-author">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($yorum['ad'] . ' ' . $yorum['soyad']); ?>
                        </span>
                        <span class="comment-date"><?php echo date('d.m.Y H:i', strtotime($yorum['created_at'])); ?></span>
                    </div>
                    <div class="comment-content">
                        <?php echo nl2br(htmlspecialchars($yorum['yorum'])); ?>
                    </div>
                    <div class="comment-actions">
                        <button class="comment-like-btn" onclick="yorumBegen(<?php echo $yorum['id']; ?>)">
                            <i class="fas fa-heart"></i>
                            <span class="yorum-like-count" data-yorum="<?php echo $yorum['id']; ?>"><?php echo $yorum['begeni_sayisi']; ?></span>
                        </button>
                        <?php if(isset($_SESSION['user_id'])): ?>
                        <button class="reply-btn" onclick="toggleReplyForm(<?php echo $yorum['id']; ?>)">
                            <i class="fas fa-reply"></i> Yanıtla
                        </button>
                        <?php endif; ?>
                    </div>
                    
                    <?php if(isset($_SESSION['user_id'])): ?>
                    <div class="reply-form" id="reply-form-<?php echo $yorum['id']; ?>" style="display: none;">
                        <form method="POST" action="">
                            <input type="hidden" name="parent_id" value="<?php echo $yorum['id']; ?>">
                            <div class="form-group">
                                <textarea name="yorum" placeholder="Yanıtınızı yazın..." rows="3" required style="width: 100%; padding: 0.8rem; border: 2px solid #e0e0e0; border-radius: 8px;"></textarea>
                            </div>
                            <button type="submit" class="btn-submit" style="padding: 0.5rem 1rem; font-size: 0.9rem;">Yanıtla</button>
                        </form>
                    </div>
                    <?php endif; ?>
                    
                    <?php
                    // Alt yorumları getir
                    $yanitlar = getYorumYanitlari($conn, $yorum['id']);
                    while($yanit = $yanitlar->fetch_assoc()):
                    ?>
                    <div class="comment nested-comment">
                        <div class="comment-header">
                            <span class="comment-author">
                                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($yanit['ad'] . ' ' . $yanit['soyad']); ?>
                            </span>
                            <span class="comment-date"><?php echo date('d.m.Y H:i', strtotime($yanit['created_at'])); ?></span>
                        </div>
                        <div class="comment-content">
                            <?php echo nl2br(htmlspecialchars($yanit['yorum'])); ?>
                        </div>
                        <div class="comment-actions">
                            <button class="comment-like-btn" onclick="yorumBegen(<?php echo $yanit['id']; ?>)">
                                <i class="fas fa-heart"></i>
                                <span class="yorum-like-count" data-yorum="<?php echo $yanit['id']; ?>"><?php echo $yanit['begeni_sayisi']; ?></span>
                            </button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; MRT Soft&Tech. Tüm hakları saklıdır.</p>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>