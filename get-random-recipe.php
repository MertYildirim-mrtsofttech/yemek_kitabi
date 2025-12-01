<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek!']);
    exit;
}

$category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;

if ($category_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Kategori ID gerekli!']);
    exit;
}

// Bu kategoriden rastgele bir tarif seç
$query = "SELECT t.id, t.baslik, t.resim
          FROM daily_menu_items dmi
          JOIN tarifler t ON dmi.tarif_id = t.id
          WHERE dmi.category_id = ? AND dmi.is_active = 1
          ORDER BY RAND()
          LIMIT 1";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $category_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $recipe = $result->fetch_assoc();
    
    // Çark çevirme geçmişine kaydet (opsiyonel)
    $session_id = session_id();
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    
    echo json_encode([
        'success' => true,
        'recipe' => $recipe
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Bu kategoride tarif bulunamadı!'
    ]);
}
?>