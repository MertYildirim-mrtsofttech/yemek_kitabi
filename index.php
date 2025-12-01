<?php
session_start();
require_once 'config.php';

// Tarifleri çek
$sql = "SELECT t.*, u.ad, u.soyad, 
        (SELECT COUNT(*) FROM tarif_begeniler WHERE tarif_id = t.id) as begeni_sayisi,
        (SELECT COUNT(*) FROM yorumlar WHERE tarif_id = t.id) as yorum_sayisi
        FROM tarifler t 
        JOIN users u ON t.user_id = u.id 
        ORDER BY t.created_at DESC";
$result = $conn->query($sql);

// Çark için kategorileri ve tariflerini çek
$wheel_query = "SELECT mc.id, mc.name, mc.icon, mc.color,
                (SELECT COUNT(*) FROM daily_menu_items WHERE category_id = mc.id AND is_active = 1) as recipe_count
                FROM menu_categories mc
                WHERE EXISTS (SELECT 1 FROM daily_menu_items WHERE category_id = mc.id AND is_active = 1)
                ORDER BY mc.display_order";
$wheel_categories = $conn->query($wheel_query);

?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yemek Kitabı</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/3565/3565418.png">
    <style>

        /* Kompakt Arama Bölümü Stilleri */
.search-section {
    padding: 1.5rem 0;
    margin-bottom: 0.1rem;
    border-radius: 0 0 20px 20px;
}

.search-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 0 15px;
}

.search-title {
    color: black;
    text-align: center;
    margin-bottom: 1rem;
    font-size: 1.1rem;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.search-title i { 
    margin-right: 0.5rem; 
    font-size: 1rem;
}

.search-box {
    display: flex;
    gap: 8px;
    margin-bottom: 0.75rem;
}

.search-input-wrapper {
    flex: 1;
    position: relative;
}

.search-input-wrapper > i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #636e72;
    font-size: 0.9rem;
    z-index: 1;
}

.search-input {
    width: 100%;
    padding: 10px 10px 10px 38px;
    border: none;
    border-radius: 25px;
    font-size: 0.9rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: all 0.3s;
}

.search-input:focus {
    outline: none;
    box-shadow: 0 0 0 2px rgba(78,205,196,0.3), 0 2px 10px rgba(0,0,0,0.1);
}

.search-btn {
    padding: 10px 20px;
    background: #4ecdc4;
    color: white;
    border: none;
    border-radius: 25px;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 6px;
}

.search-btn:hover {
    background: #3dbdb5;
    transform: translateY(-1px);
}

/* Filtreler */
.filters-toggle {
    display: flex;
    justify-content: center;
    margin-bottom: 0.75rem;
}

.filters-toggle-btn {
    background: rgba(255,255,255,0.2);
    border: 2px solid rgba(255,255,255,0.4);
    color: black;
    padding: 6px 16px;
    border-radius: 20px;
    cursor: pointer;
    font-size: 0.85rem;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 6px;
}

.filters-toggle-btn:hover,
.filters-toggle-btn.active {
    background: rgba(255,255,255,0.3);
    border-color: white;
}

.filters-panel {
    display: none;
    background: rgba(255,255,255,0.95);
    border-radius: 12px;
    padding: 1rem;
    margin-top: 0.75rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    animation: slideDown 0.3s ease;
}

.filters-panel.show { display: block; }

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.filters-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 0.75rem;
}

.filter-group label {
    display: block;
    margin-bottom: 0.4rem;
    font-weight: 600;
    color: #2d3436;
    font-size: 0.8rem;
}

.filter-group label i {
    margin-right: 4px;
    color: var(--primary);
    font-size: 0.75rem;
}

.filter-group select {
    width: 100%;
    padding: 8px 12px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 0.85rem;
    transition: border-color 0.3s;
    cursor: pointer;
    background: white;
}

.filter-group select:focus {
    outline: none;
    border-color: #4ecdc4;
}

/* Sonuç Bilgisi */
.search-results-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 1.25rem;
    padding: 0.75rem 1rem;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.results-count {
    font-size: 0.9rem;
    color: #636e72;
}

.results-count span {
    color: var(--primary);
    font-weight: 700;
}

.clear-filters {
    background: none;
    border: 2px solid var(--primary);
    color: var(--primary);
    padding: 6px 14px;
    border-radius: 20px;
    cursor: pointer;
    font-size: 0.8rem;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 4px;
}

.clear-filters:hover {
    background: var(--primary);
    color: white;
}

/* Sonuç Yok */
.no-results {
    text-align: center;
    padding: 3rem 1.5rem;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    grid-column: 1 / -1;
    display: none;
}

.no-results.show { display: block; }

.no-results i {
    font-size: 3rem;
    color: #ddd;
    margin-bottom: 0.75rem;
}

.no-results h3 {
    color: #2d3436;
    margin-bottom: 0.5rem;
    font-size: 1.1rem;
}

.no-results p { 
    color: #636e72;
    font-size: 0.9rem;
}

/* Kategori Etiketi */
.recipe-category-tag {
    position: absolute;
    top: 8px;
    left: 8px;
    background: var(--primary);
    color: white;
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 0.7rem;
    font-weight: 600;
    z-index: 1;
}

/* Mobil Uyumluluk */
@media (max-width: 768px) {
    .search-section {
        padding: 1.25rem 0;
        border-radius: 0 0 15px 15px;
    }
    
    .search-box { 
        flex-direction: column;
        gap: 8px;
    }
    
    .search-btn { 
        width: 100%; 
        justify-content: center;
        padding: 10px 16px;
    }
    
    .search-title { 
        font-size: 1rem;
        margin-bottom: 0.75rem;
    }
    
    .filters-grid { 
        grid-template-columns: 1fr 1fr;
        gap: 0.5rem;
    }
    
    .search-results-info {
        flex-direction: column;
        text-align: center;
        padding: 0.75rem;
        margin-top:-60px;
    }
    
    .btn-login {
        margin-bottom: 2%;
    }
}

@media (max-width: 480px) {
    .search-section { 
        padding: 1rem 0;
    }
    
    .search-container {
        padding: 0 10px;
    }
    
    .search-input {
        padding: 9px 9px 9px 35px;
        font-size: 0.85rem;
    }
    
    .search-input-wrapper > i {
        font-size: 0.85rem;
        left: 10px;
    }
    
    .filters-grid { 
        grid-template-columns: 1fr;
    }
    
    .search-btn { 
        padding: 9px 16px;
        font-size: 0.85rem;
    }
    
    .filters-toggle-btn {
        font-size: 0.8rem;
        padding: 5px 14px;
    }
    
    .filters-panel {
        padding: 0.75rem;
    }

}

.hero{
        background-image:url("https://static.vecteezy.com/system/resources/previews/037/236/648/large_2x/ai-generated-beautuful-fast-food-background-with-copy-space-free-photo.jpg");
        background-size: cover;
    }

    .hero-content p{
        font-weight:bold;
    }

   .wheel-section {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 1.5rem 0;
    margin-bottom: 2rem;
}

.wheel-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 0 20px;
}

.wheel-toggle-header {
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(10px);
    border-radius: 15px;
    padding: 1.2rem 1.5rem;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.wheel-toggle-header:hover {
    background: rgba(255,255,255,0.2);
    transform: translateY(-2px);
}

.wheel-toggle-title {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    color: white;
}

.wheel-toggle-title i {
    font-size: 1.8rem;
}

.wheel-toggle-title h2 {
    font-size: 1.5rem;
    margin: 0;
    font-weight: 600;
}

.wheel-toggle-icon {
    color: white;
    font-size: 1.5rem;
    transition: transform 0.3s ease;
}

.wheel-toggle-icon.active {
    transform: rotate(180deg);
}

.wheel-content-wrapper {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s ease;
}

.wheel-content-wrapper.active {
    max-height: 1000px;
}

.wheel-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    align-items: center;
    padding: 2rem 0;
    opacity: 0;
    transform: translateY(-20px);
    transition: all 0.4s ease 0.1s;
}

.wheel-content-wrapper.active .wheel-content {
    opacity: 1;
    transform: translateY(0);
}

.wheel-wrapper {
    position: relative;
    display: flex;
    justify-content: center;
    align-items: center;
}

#wheelCanvas {
    max-width: 300px;
    width: 100%;
    height: auto;
    filter: drop-shadow(0 8px 20px rgba(0,0,0,0.3));
}

.wheel-spin-btn {
    position: absolute;
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: white;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    z-index: 10;
}

.wheel-spin-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 20px rgba(0,0,0,0.4);
}

.wheel-spin-btn.spinning {
    pointer-events: none;
    opacity: 0.7;
}

.wheel-spin-btn i {
    font-size: 1.6rem;
    color: #667eea;
    margin-bottom: 3px;
}

.wheel-spin-btn.spinning i {
    animation: rotate 1s linear infinite;
}

@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.wheel-spin-btn span {
    font-size: 0.65rem;
    font-weight: 700;
    color: #2d3436;
    text-align: center;
}

.menu-result {
    background: white;
    padding: 1.5rem;
    border-radius: 15px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    max-height: 450px;
    overflow-y: auto;
}

.menu-result::-webkit-scrollbar {
    width: 6px;
}

.menu-result::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.menu-result::-webkit-scrollbar-thumb {
    background: #667eea;
    border-radius: 10px;
}

.menu-result h3 {
    color: #2d3436;
    font-size: 1.3rem;
    margin-bottom: 1rem;
    text-align: center;
    position: sticky;
    top: 0;
    background: white;
    padding-bottom: 0.5rem;
    z-index: 1;
}

.menu-result h3 i {
    color: #ffd700;
}

.menu-items {
    display: flex;
    flex-direction: column;
    gap: 0.8rem;
    margin-bottom: 1rem;
}

.menu-item {
    background: #f8f9fa;
    padding: 0.8rem;
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 0.8rem;
    transition: all 0.3s;
    border-left: 3px solid var(--category-color);
    cursor: pointer;
}

.menu-item:hover {
    transform: translateX(5px);
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}

.menu-item-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: var(--category-color);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.1rem;
    flex-shrink: 0;
}

.menu-item-content {
    flex: 1;
}

.menu-item-category {
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--category-color);
    text-transform: uppercase;
    margin-bottom: 0.2rem;
}

.menu-item-title {
    font-size: 0.95rem;
    font-weight: 600;
    color: #2d3436;
}

.btn-spin-again {
    width: 100%;
    padding: 0.8rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    position: sticky;
    bottom: 0;
    box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
}

.btn-spin-again:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
}

@media (max-width: 968px) {
    .wheel-content {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }

    .wheel-toggle-title h2 {
        font-size: 1.2rem;
    }

    .wheel-toggle-title i {
        font-size: 1.5rem;
    }

    #wheelCanvas {
        max-width: 250px;
    }

    .wheel-spin-btn {
        width: 70px;
        height: 70px;
    }

    .wheel-spin-btn i {
        font-size: 1.4rem;
    }

    .menu-result {
        max-height: 350px;
    }
}

@media (max-width: 480px) {
    .wheel-section {
        padding: 1rem 0;
    }

    .wheel-toggle-header {
        padding: 1rem;
        border-radius: 12px;
    }

    .wheel-toggle-title h2 {
        font-size: 1rem;
    }

    .wheel-toggle-title i {
        font-size: 1.3rem;
    }

    .wheel-toggle-icon {
        font-size: 1.2rem;
    }

    .wheel-content {
        padding: 1.5rem 0;
        gap: 1rem;
    }

    #wheelCanvas {
        max-width: 220px;
    }

    .wheel-spin-btn {
        width: 60px;
        height: 60px;
    }

    .wheel-spin-btn i {
        font-size: 1.2rem;
    }

    .wheel-spin-btn span {
        font-size: 0.6rem;
    }

    .menu-result {
        padding: 1rem;
        max-height: 300px;
    }

    .menu-result h3 {
        font-size: 1.1rem;
        margin-bottom: 0.8rem;
    }

    .menu-items {
        gap: 0.6rem;
    }

    .menu-item {
        padding: 0.7rem;
    }

    .menu-item-icon {
        width: 35px;
        height: 35px;
        font-size: 1rem;
    }

    .menu-item-title {
        font-size: 0.85rem;
    }

    .btn-spin-again {
        padding: 0.7rem;
        font-size: 0.85rem;
    }
}

/* Daha Fazla Göster Butonu */
.load-more-container {
    text-align: center;
    margin: 3rem 0;
    padding: 2rem 0;
}

.btn-load-more {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 1rem 3rem;
    border-radius: 50px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-load-more:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
}

.btn-load-more:disabled {
    background: #ccc;
    cursor: not-allowed;
    transform: none;
}

.btn-load-more i {
    transition: transform 0.3s ease;
}

.btn-load-more:hover i {
    transform: translateY(3px);
}

/* Yükleniyor Animasyonu */
.loading-spinner {
    display: none;
    text-align: center;
    padding: 2rem;
}

.loading-spinner.show {
    display: block;
}

.spinner {
    border: 4px solid #f3f3f3;
    border-top: 4px solid #667eea;
    border-radius: 50%;
    width: 40px;
    height: 40px;
    animation: spin 1s linear infinite;
    margin: 0 auto;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Mobil Uyumluluk */
@media (max-width: 768px) {
    .btn-load-more {
        padding: 0.9rem 2.5rem;
        font-size: 0.95rem;
    }
}

@media (max-width: 480px) {
    .btn-load-more {
        padding: 0.8rem 2rem;
        font-size: 0.9rem;
        width: 90%;
    }
    
    .load-more-container {
        margin: 2rem 0;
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

    <header class="hero">
        <div class="hero-content">
            <h1>Lezzetli Tariflerin Adresi</h1>
            <p>En özel yemek tariflerini keşfedin ve paylaşın</p>
        </div>
    </header>
<br>
    <section class="wheel-section">
    <div class="wheel-container">
        <div class="wheel-toggle-header" onclick="toggleWheelSection()">
            <div class="wheel-toggle-title">
                <i class="fas fa-circle-notch"></i>
                <h2>🍽️Günün Menüsü Çarkı</h2>
            </div>
            <i class="fas fa-chevron-down wheel-toggle-icon" id="wheelToggleIcon"></i>
        </div>

        <div class="wheel-content-wrapper" id="wheelContentWrapper">
            <div class="wheel-content">
                <div class="wheel-wrapper">
                    <div class="wheel-spin-btn" id="spinButton">
                        <i class="fas fa-sync-alt"></i>
                        <span>Çarkı Çevir</span>
                    </div>
                    <canvas id="wheelCanvas" width="300" height="300"></canvas>
                </div>

                <div class="menu-result" id="menuResult" style="display: none;">
                    <h3><i class="fas fa-star"></i> Bugünün Menüsü</h3>
                    <div class="menu-items" id="menuItems"></div>
                    <button class="btn-spin-again" onclick="resetWheel()">
                        <i class="fas fa-redo"></i> Tekrar Çevir
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>


    <!-- ARAMA BÖLÜMÜ -->
    <section class="search-section">
        <div class="search-container">
            <h2 class="search-title"><i class="fas fa-search"></i> Tarif Ara</h2>
            <div class="search-box">
                <div class="search-input-wrapper">
                    <i class="fas fa-utensils"></i>
                    <input type="text" id="searchInput" class="search-input" 
                           placeholder="Tarif adı, malzeme veya yazar ara..." 
                           onkeyup="handleSearchKeyup(event)">
                </div>
                <button class="search-btn" onclick="searchRecipes()">
                    <i class="fas fa-search"></i> Ara
                </button>
            </div>
            <div class="filters-toggle">
                <button class="filters-toggle-btn" onclick="toggleFilters(this)">
                    <i class="fas fa-sliders-h"></i> Filtreler
                </button>
            </div>
            <div class="filters-panel" id="filtersPanel">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label><i class="fas fa-layer-group"></i> Kategori</label>
                        <select id="filterCategory" onchange="searchRecipes()">
                            <option value="">Tümü</option>
                            <option value="Ana Yemek">Ana Yemek</option>
                            <option value="Çorba">Çorba</option>
                            <option value="Salata">Salata</option>
                            <option value="Tatlı">Tatlı</option>
                            <option value="Aperatif">Aperatif</option>
                            <option value="İçecek">İçecek</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-clock"></i> Süre</label>
                        <select id="filterTime" onchange="searchRecipes()">
                            <option value="">Tümü</option>
                            <option value="15">15 dk ve altı</option>
                            <option value="30">30 dk ve altı</option>
                            <option value="60">1 saat ve altı</option>
                            <option value="61">1 saatten fazla</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-sort"></i> Sıralama</label>
                        <select id="filterSort" onchange="searchRecipes()">
                            <option value="newest">En Yeni</option>
                            <option value="oldest">En Eski</option>
                            <option value="popular">En Popüler</option>
                            <option value="az">A-Z</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
<br>
<br>
        <div class="search-results-info" id="resultsInfo" style="display: none;">
                <span class="results-count">
                    <span id="resultCount">0</span> tarif bulundu
                </span>
                <button class="clear-filters" onclick="clearFilters()">
                    <i class="fas fa-times"></i> Temizle
                </button>
            </div>

             <!-- Sonuç Yok Mesajı -->
            <div class="no-results" id="noResults">
                <i class="fas fa-search"></i>
                <h3>Tarif Bulunamadı</h3>
                <p>Arama kriterlerinize uygun tarif bulunamadı. Farklı kelimeler deneyin.</p>
            </div>
    </section>


<main class="container">
        <section class="recipes-section">

            <h2>Son Tarifler</h2>
            
            <div class="recipes-grid" id="recipesGrid">
                <?php if($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <div class="recipe-card" 
                         data-title="<?php echo htmlspecialchars($row['baslik']); ?>"
                         data-author="<?php echo htmlspecialchars($row['ad'] . ' ' . $row['soyad']); ?>"
                         data-category="<?php echo htmlspecialchars($row['kategori'] ?? ''); ?>"
                         data-time="<?php echo intval($row['hazirlanma_suresi'] ?? 0); ?>"
                         data-likes="<?php echo $row['begeni_sayisi']; ?>"
                         data-date="<?php echo $row['created_at']; ?>"
                         data-ingredients="<?php echo htmlspecialchars($row['malzemeler'] ?? ''); ?>">
                        <div class="recipe-image">
                            <?php if(!empty($row['kategori'])): ?>
                            <span class="recipe-category-tag"><?php echo htmlspecialchars($row['kategori']); ?></span>
                            <?php endif; ?>
                            <img src="<?php echo htmlspecialchars($row['resim'] ?: 'https://via.placeholder.com/400x300?text=Tarif+Resmi'); ?>" alt="<?php echo htmlspecialchars($row['baslik']); ?>">
                            <?php if(isset($_SESSION['user_id']) && $_SESSION['user_id'] == $row['user_id']): ?>
                            <button class="delete-btn" onclick="tarifSil(<?php echo $row['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                        <div class="recipe-content">
                            <h3><?php echo htmlspecialchars($row['baslik']); ?></h3>
                            <p class="recipe-author">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($row['ad'] . ' ' . $row['soyad']); ?>
                            </p>
                            <div class="recipe-meta">
                                <?php if($row['hazirlanma_suresi']): ?>
                                <span><i class="far fa-clock"></i> <?php echo htmlspecialchars($row['hazirlanma_suresi']); ?></span>
                                <?php endif; ?>
                                <?php if($row['porsiyon']): ?>
                                <span><i class="fas fa-users"></i> <?php echo htmlspecialchars($row['porsiyon']); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="recipe-stats">
                                <button class="stat-btn like-btn" onclick="tarifBegen(<?php echo $row['id']; ?>)">
                                    <i class="fas fa-heart"></i>
                                    <span class="like-count" data-tarif="<?php echo $row['id']; ?>"><?php echo $row['begeni_sayisi']; ?></span>
                                </button>
                                <span class="stat-item">
                                    <i class="fas fa-comment"></i> <?php echo $row['yorum_sayisi']; ?>
                                </span>
                            </div>
                            <a href="tarif-detay.php?id=<?php echo $row['id']; ?>" class="btn-view">Tarifi Gör</a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; grid-column: 1/-1; padding: 3rem;">Henüz tarif eklenmemiş. İlk tarifi siz ekleyin!</p>
                <?php endif; ?>
            </div>

            <!-- Yükleniyor Göstergesi -->
<div class="loading-spinner" id="loadingSpinner">
    <div class="spinner"></div>
</div>

<!-- Daha Fazla Göster Butonu -->
<div class="load-more-container">
    <button class="btn-load-more" id="loadMoreBtn" onclick="loadMoreRecipes()">
        <span>Daha Fazla Göster</span>
        <i class="fas fa-chevron-down"></i>
    </button>
</div>
        </section>
    </main>



    
    <footer class="footer">
        <div class="container">
            <p>&copy; MRT Soft&Tech. Tüm hakları saklıdır.</p>
        </div>
    </footer>

    <script src="script.js"></script>
    <script>

        const wheelData = <?php 
$categories_data = [];
$wheel_categories->data_seek(0);
while($cat = $wheel_categories->fetch_assoc()) {
    $categories_data[] = [
        'id' => $cat['id'],
        'name' => $cat['name'],
        'icon' => $cat['icon'],
        'color' => $cat['color'],
        'count' => $cat['recipe_count']
    ];
}
echo json_encode($categories_data);
?>;

let currentRotation = 0;
let isSpinning = false;
let selectedMenuItems = [];

function drawWheel() {
    const canvas = document.getElementById('wheelCanvas');
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    const centerX = canvas.width / 2;
    const centerY = canvas.height / 2;
    const radius = 135;
    
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    
    const sliceAngle = (2 * Math.PI) / wheelData.length;
    
    wheelData.forEach((category, index) => {
        const startAngle = index * sliceAngle + currentRotation;
        const endAngle = startAngle + sliceAngle;
        
        // Dilimi çiz
        ctx.beginPath();
        ctx.moveTo(centerX, centerY);
        ctx.arc(centerX, centerY, radius, startAngle, endAngle);
        ctx.closePath();
        ctx.fillStyle = category.color;
        ctx.fill();
        
        // Kenarlık
        ctx.strokeStyle = 'white';
        ctx.lineWidth = 3;
        ctx.stroke();
        
        // Metin
        ctx.save();
        ctx.translate(centerX, centerY);
        ctx.rotate(startAngle + sliceAngle / 2);
        ctx.textAlign = 'center';
        ctx.fillStyle = 'white';
        ctx.font = 'bold 14px Arial';
        ctx.fillText(category.name, radius / 1.5, 5);
        ctx.restore();
    });
    
    // Merkez daire
    ctx.beginPath();
    ctx.arc(centerX, centerY, 40, 0, 2 * Math.PI);
    ctx.fillStyle = 'white';
    ctx.fill();
    ctx.strokeStyle = '#667eea';
    ctx.lineWidth = 4;
    ctx.stroke();
    
    // Ok işareti (üstte)
    ctx.beginPath();
    ctx.moveTo(centerX, 15);
    ctx.lineTo(centerX - 12, 40);
    ctx.lineTo(centerX + 12, 40);
    ctx.closePath();
    ctx.fillStyle = '#ff6b6b';
    ctx.fill();
    ctx.strokeStyle = 'white';
    ctx.lineWidth = 2;
    ctx.stroke();
}

function toggleWheelSection() {
    const wrapper = document.getElementById('wheelContentWrapper');
    const icon = document.getElementById('wheelToggleIcon');
    
    wrapper.classList.toggle('active');
    icon.classList.toggle('active');
    
    // İlk açılışta çarkı çiz
    if (wrapper.classList.contains('active') && wheelData.length > 0) {
        setTimeout(() => {
            drawWheel();
        }, 100);
    }
}

async function spinWheel() {
    if (isSpinning || wheelData.length === 0) return;
    
    isSpinning = true;
    const spinBtn = document.getElementById('spinButton');
    spinBtn.classList.add('spinning');
    
    selectedMenuItems = [];
    
    // Her kategoriden bir tarif seç
    for (const category of wheelData) {
        try {
            const response = await fetch('get-random-recipe.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `category_id=${category.id}`
            });
            const data = await response.json();
            if (data.success && data.recipe) {
                selectedMenuItems.push({
                    category: category.name,
                    categoryColor: category.color,
                    categoryIcon: category.icon,
                    recipe: data.recipe
                });
            }
        } catch (error) {
            console.error('Hata:', error);
        }
    }
    
    // Çark animasyonu
    const spins = 5 + Math.random() * 3;
    const totalRotation = spins * 2 * Math.PI;
    const duration = 3000;
    const startTime = Date.now();
    
    function animate() {
        const elapsed = Date.now() - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        // Easing function
        const easeOut = 1 - Math.pow(1 - progress, 3);
        currentRotation = easeOut * totalRotation;
        
        drawWheel();
        
        if (progress < 1) {
            requestAnimationFrame(animate);
        } else {
            showResults();
            isSpinning = false;
            spinBtn.classList.remove('spinning');
        }
    }
    
    animate();
}

function showResults() {
    const resultDiv = document.getElementById('menuResult');
    const itemsDiv = document.getElementById('menuItems');
    
    itemsDiv.innerHTML = '';
    
    selectedMenuItems.forEach(item => {
        const menuItem = document.createElement('div');
        menuItem.className = 'menu-item';
        menuItem.style.setProperty('--category-color', item.categoryColor);
        menuItem.innerHTML = `
            <div class="menu-item-icon">
                <i class="fas ${item.categoryIcon}"></i>
            </div>
            <div class="menu-item-content">
                <div class="menu-item-category">${item.category}</div>
                <div class="menu-item-title">${item.recipe.baslik}</div>
            </div>
        `;
        
        menuItem.style.cursor = 'pointer';
        menuItem.onclick = () => {
            window.location.href = `tarif-detay.php?id=${item.recipe.id}`;
        };
        
        itemsDiv.appendChild(menuItem);
    });
    
    resultDiv.style.display = 'block';
}

function resetWheel() {
    document.getElementById('menuResult').style.display = 'none';
    selectedMenuItems = [];
    currentRotation = 0;
    drawWheel();
}

// Sayfa yüklendiğinde çarkı çiz
window.addEventListener('load', () => {
    if (wheelData.length > 0) {
        drawWheel();
        document.getElementById('spinButton').addEventListener('click', spinWheel);
    }
});
    // Arama Fonksiyonları
    function handleSearchKeyup(event) {
        if (event.key === 'Enter') {
            searchRecipes();
        }
        // Anlık arama (300ms gecikme ile)
        clearTimeout(window.searchTimeout);
        window.searchTimeout = setTimeout(() => {
            searchRecipes();
        }, 300);
    }

    function toggleFilters(btn) {
        const panel = document.getElementById('filtersPanel');
        btn.classList.toggle('active');
        panel.classList.toggle('show');
    }

    // Sayfalama Değişkenleri
let currentPage = 1;
const recipesPerPage = 9;
let allRecipes = [];

// Sayfa yüklendiğinde tarifleri hazırla
document.addEventListener('DOMContentLoaded', function() {
    initializeRecipes();
});

function initializeRecipes() {
    const recipeCards = document.querySelectorAll('.recipe-card');
    allRecipes = Array.from(recipeCards);
    
    // İlk 9 tarifi göster, diğerlerini gizle
    showRecipes();
    updateLoadMoreButton();
}

function showRecipes() {
    const startIndex = 0;
    const endIndex = currentPage * recipesPerPage;
    
    allRecipes.forEach((card, index) => {
        if (index < endIndex) {
            card.style.display = '';
            card.classList.remove('hidden');
        } else {
            card.style.display = 'none';
            card.classList.add('hidden');
        }
    });
}

function loadMoreRecipes() {
    const loadMoreBtn = document.getElementById('loadMoreBtn');
    const spinner = document.getElementById('loadingSpinner');
    
    // Butonu devre dışı bırak ve spinner göster
    loadMoreBtn.disabled = true;
    spinner.classList.add('show');
    
    // Yükleme simülasyonu (gerçek bir API çağrısı gibi)
    setTimeout(() => {
        currentPage++;
        showRecipes();
        updateLoadMoreButton();
        
        // Spinner'ı gizle
        spinner.classList.remove('show');
        loadMoreBtn.disabled = false;
        
        // Yeni yüklenen ilk tarife kaydır
        const newFirstRecipe = allRecipes[(currentPage - 1) * recipesPerPage];
        if (newFirstRecipe) {
            newFirstRecipe.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }, 600);
}

function updateLoadMoreButton() {
    const loadMoreBtn = document.getElementById('loadMoreBtn');
    const totalVisible = currentPage * recipesPerPage;
    
    // Tüm tarifler görüntülendiyse butonu gizle
    if (totalVisible >= allRecipes.length) {
        loadMoreBtn.style.display = 'none';
    } else {
        loadMoreBtn.style.display = 'inline-flex';
        // Kalan tarif sayısını göster
        const remaining = allRecipes.length - totalVisible;
        loadMoreBtn.querySelector('span').textContent = `Daha Fazla Göster (${remaining} tarif)`;
    }
}

// Arama fonksiyonunu güncelle
function searchRecipes() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase().trim();
    const category = document.getElementById('filterCategory').value;
    const timeFilter = document.getElementById('filterTime').value;
    const sortBy = document.getElementById('filterSort').value;
    
    const cards = document.querySelectorAll('.recipe-card');
    const resultsInfo = document.getElementById('resultsInfo');
    const noResults = document.getElementById('noResults');
    let visibleCards = [];

    cards.forEach(card => {
        const title = (card.dataset.title || '').toLowerCase();
        const author = (card.dataset.author || '').toLowerCase();
        const cardCategory = card.dataset.category || '';
        const time = parseInt(card.dataset.time) || 0;
        const ingredients = (card.dataset.ingredients || '').toLowerCase();

        let show = true;

        if (searchTerm) {
            const matchesSearch = title.includes(searchTerm) || 
                                 author.includes(searchTerm) || 
                                 ingredients.includes(searchTerm);
            if (!matchesSearch) show = false;
        }

        if (category && cardCategory !== category) {
            show = false;
        }

        if (timeFilter) {
            const maxTime = parseInt(timeFilter);
            if (maxTime === 61) {
                if (time <= 60) show = false;
            } else {
                if (time > maxTime || time === 0) show = false;
            }
        }

        if (show) {
            card.classList.remove('hidden');
            visibleCards.push(card);
        } else {
            card.classList.add('hidden');
        }
    });

    // Sıralama
    const grid = document.getElementById('recipesGrid');
    visibleCards.sort((a, b) => {
        switch(sortBy) {
            case 'oldest':
                return new Date(a.dataset.date) - new Date(b.dataset.date);
            case 'popular':
                return parseInt(b.dataset.likes) - parseInt(a.dataset.likes);
            case 'az':
                return (a.dataset.title || '').localeCompare(b.dataset.title || '', 'tr');
            case 'newest':
            default:
                return new Date(b.dataset.date) - new Date(a.dataset.date);
        }
    });

    visibleCards.forEach(card => grid.appendChild(card));

    // Sayfalamayı sıfırla ve tüm sonuçları göster
    const hasFilters = searchTerm || category || timeFilter;
    if (hasFilters) {
        allRecipes = visibleCards;
        currentPage = Math.ceil(visibleCards.length / recipesPerPage);
        
        visibleCards.forEach(card => card.style.display = '');
        
        resultsInfo.style.display = 'flex';
        document.getElementById('resultCount').textContent = visibleCards.length;
        document.getElementById('loadMoreBtn').style.display = 'none';
    } else {
        // Filtre yoksa normal sayfalamaya dön
        allRecipes = Array.from(cards);
        currentPage = 1;
        showRecipes();
        updateLoadMoreButton();
        resultsInfo.style.display = 'none';
    }

    // Sonuç yok mesajı
    if (visibleCards.length === 0 && hasFilters) {
        noResults.classList.add('show');
    } else {
        noResults.classList.remove('show');
    }
}

    function clearFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('filterCategory').value = '';
        document.getElementById('filterTime').value = '';
        document.getElementById('filterSort').value = 'newest';
        
        document.querySelectorAll('.recipe-card').forEach(card => {
            card.classList.remove('hidden');
            card.style.display = '';
        });
        
        document.getElementById('resultsInfo').style.display = 'none';
        document.getElementById('noResults').classList.remove('show');
    }
    </script>
</body>
</html>