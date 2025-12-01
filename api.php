<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Giriş yapmalısınız!']);
    exit;
}

$action = $_POST['action'] ?? '';

// Tarif Beğenme
if ($action == 'like_tarif') {
    $tarif_id = (int)$_POST['tarif_id'];
    $user_id = $_SESSION['user_id'];
    
    // Daha önce beğenmiş mi kontrol et
    $check = $conn->prepare("SELECT id FROM tarif_begeniler WHERE tarif_id = ? AND user_id = ?");
    $check->bind_param("ii", $tarif_id, $user_id);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows > 0) {
        // Beğeniyi kaldır
        $stmt = $conn->prepare("DELETE FROM tarif_begeniler WHERE tarif_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $tarif_id, $user_id);
        $stmt->execute();
    } else {
        // Beğeni ekle
        $stmt = $conn->prepare("INSERT INTO tarif_begeniler (tarif_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $tarif_id, $user_id);
        $stmt->execute();
    }
    
    // Toplam beğeni sayısını getir
    $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM tarif_begeniler WHERE tarif_id = ?");
    $count_stmt->bind_param("i", $tarif_id);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result()->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'begeni_sayisi' => $count_result['total']
    ]);
}

// Yorum Beğenme
elseif ($action == 'like_yorum') {
    $yorum_id = (int)$_POST['yorum_id'];
    $user_id = $_SESSION['user_id'];
    
    // Daha önce beğenmiş mi kontrol et
    $check = $conn->prepare("SELECT id FROM yorum_begeniler WHERE yorum_id = ? AND user_id = ?");
    $check->bind_param("ii", $yorum_id, $user_id);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows > 0) {
        // Beğeniyi kaldır
        $stmt = $conn->prepare("DELETE FROM yorum_begeniler WHERE yorum_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $yorum_id, $user_id);
        $stmt->execute();
    } else {
        // Beğeni ekle
        $stmt = $conn->prepare("INSERT INTO yorum_begeniler (yorum_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $yorum_id, $user_id);
        $stmt->execute();
    }
    
    // Toplam beğeni sayısını getir
    $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM yorum_begeniler WHERE yorum_id = ?");
    $count_stmt->bind_param("i", $yorum_id);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result()->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'begeni_sayisi' => $count_result['total']
    ]);
}

// Tarif Silme
elseif ($action == 'delete_tarif') {
    $tarif_id = (int)$_POST['tarif_id'];
    $user_id = $_SESSION['user_id'];
    
    // Tarifinuzun olup olmadığını kontrol et
    $check = $conn->prepare("SELECT id, resim FROM tarifler WHERE id = ? AND user_id = ?");
    $check->bind_param("ii", $tarif_id, $user_id);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows > 0) {
        $tarif = $result->fetch_assoc();
        
        // Resmi sil
        if ($tarif['resim'] && file_exists($tarif['resim'])) {
            unlink($tarif['resim']);
        }
        
        // Tarifi sil (cascade ile diğerleri de silinecek)
        $stmt = $conn->prepare("DELETE FROM tarifler WHERE id = ?");
        $stmt->bind_param("i", $tarif_id);
        $stmt->execute();
        
        echo json_encode([
            'success' => true,
            'message' => 'Tarif başarıyla silindi!'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Bu tarifi silme yetkiniz yok!'
        ]);
    }
}

else {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz işlem!'
    ]);
}
?>