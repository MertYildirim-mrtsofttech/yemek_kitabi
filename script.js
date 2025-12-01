// Hamburger Menu
const hamburger = document.getElementById('hamburger');
const navMenu = document.getElementById('navMenu');

if (hamburger) {
    hamburger.addEventListener('click', () => {
        navMenu.classList.toggle('active');
    });
}

// Menü dışına tıklandığında menüyü kapat
document.addEventListener('click', function(event) {
    if (navMenu && hamburger) {
        const isClickInsideMenu = navMenu.contains(event.target);
        const isClickOnHamburger = hamburger.contains(event.target);
        
        if (!isClickInsideMenu && !isClickOnHamburger && navMenu.classList.contains('active')) {
            navMenu.classList.remove('active');
        }
    }
});

// Tarif Beğen
async function tarifBegen(tarifId) {
    try {
        const response = await fetch('api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=like_tarif&tarif_id=${tarifId}`
        });
        
        const data = await response.json();
        
        if (data.success) {
            const likeCount = document.querySelector(`.like-count[data-tarif="${tarifId}"]`);
            if (likeCount) {
                likeCount.textContent = data.begeni_sayisi;
                
                // Animasyon efekti
                likeCount.style.transform = 'scale(1.3)';
                setTimeout(() => {
                    likeCount.style.transform = 'scale(1)';
                }, 300);
            }
        } else {
            alert(data.message || 'Beğenmek için giriş yapmalısınız!');
        }
    } catch (error) {
        console.error('Hata:', error);
        alert('Bir hata oluştu. Lütfen tekrar deneyin!');
    }
}

// Yorum Beğen
async function yorumBegen(yorumId) {
    try {
        const response = await fetch('api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=like_yorum&yorum_id=${yorumId}`
        });
        
        const data = await response.json();
        
        if (data.success) {
            const likeCount = document.querySelector(`.yorum-like-count[data-yorum="${yorumId}"]`);
            if (likeCount) {
                likeCount.textContent = data.begeni_sayisi;
                
                // Animasyon efekti
                likeCount.style.transform = 'scale(1.3)';
                setTimeout(() => {
                    likeCount.style.transform = 'scale(1)';
                }, 300);
            }
        } else {
            alert(data.message || 'Beğenmek için giriş yapmalısınız!');
        }
    } catch (error) {
        console.error('Hata:', error);
        alert('Bir hata oluştu. Lütfen tekrar deneyin!');
    }
}

// Tarif Sil
async function tarifSil(tarifId) {
    if (!confirm('Bu tarifi silmek istediğinizden emin misiniz?\n\nBu işlem geri alınamaz!')) {
        return;
    }
    
    try {
        const response = await fetch('api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=delete_tarif&tarif_id=${tarifId}`
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Tarif başarıyla silindi!');
            location.reload();
        } else {
            alert(data.message || 'Tarif silinemedi!');
        }
    } catch (error) {
        console.error('Hata:', error);
        alert('Bir hata oluştu. Lütfen tekrar deneyin!');
    }
}

// Yanıt Formunu Göster/Gizle
function toggleReplyForm(yorumId) {
    const form = document.getElementById(`reply-form-${yorumId}`);
    if (form) {
        if (form.style.display === 'none' || form.style.display === '') {
            form.style.display = 'block';
            // Formdaki textarea'ya odaklan
            const textarea = form.querySelector('textarea');
            if (textarea) {
                setTimeout(() => {
                    textarea.focus();
                }, 100);
            }
        } else {
            form.style.display = 'none';
        }
    }
}

// Resim Önizleme
const imageInput = document.getElementById('resim');
const imagePreview = document.getElementById('imagePreview');

if (imageInput && imagePreview) {
    imageInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        
        if (file) {
            // Dosya boyutu kontrolü (5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('Resim boyutu 5MB\'dan küçük olmalıdır!');
                imageInput.value = '';
                imagePreview.innerHTML = '';
                return;
            }
            
            // Dosya tipi kontrolü
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                alert('Sadece resim dosyaları yükleyebilirsiniz! (JPG, PNG, GIF, WEBP)');
                imageInput.value = '';
                imagePreview.innerHTML = '';
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                imagePreview.innerHTML = `
                    <div style="position: relative; display: inline-block;">
                        <img src="${e.target.result}" 
                             style="max-width: 100%; 
                                    max-height: 300px; 
                                    border-radius: 10px; 
                                    box-shadow: 0 3px 10px rgba(0,0,0,0.2);">
                        <button type="button" 
                                onclick="removeImage()" 
                                style="position: absolute; 
                                       top: 10px; 
                                       right: 10px; 
                                       background: #d63031; 
                                       color: white; 
                                       border: none; 
                                       width: 30px; 
                                       height: 30px; 
                                       border-radius: 50%; 
                                       cursor: pointer; 
                                       font-size: 16px; 
                                       display: flex; 
                                       align-items: center; 
                                       justify-content: center;">
                            ×
                        </button>
                    </div>
                `;
            };
            reader.readAsDataURL(file);
        } else {
            imagePreview.innerHTML = '';
        }
    });
}

// Resim önizlemeyi kaldır
function removeImage() {
    const imageInput = document.getElementById('resim');
    const imagePreview = document.getElementById('imagePreview');
    
    if (imageInput) {
        imageInput.value = '';
    }
    if (imagePreview) {
        imagePreview.innerHTML = '';
    }
}

// Form validasyonu
document.addEventListener('DOMContentLoaded', function() {
    // Tarif ekleme formu validasyonu
    const tarifForm = document.querySelector('form[action=""][method="POST"]');
    if (tarifForm && tarifForm.querySelector('textarea[name="malzemeler"]')) {
        tarifForm.addEventListener('submit', function(e) {
            const baslik = tarifForm.querySelector('input[name="baslik"]');
            const malzemeler = tarifForm.querySelector('textarea[name="malzemeler"]');
            const yapilis = tarifForm.querySelector('textarea[name="yapilis"]');
            
            if (baslik && baslik.value.trim().length < 3) {
                e.preventDefault();
                alert('Tarif başlığı en az 3 karakter olmalıdır!');
                baslik.focus();
                return false;
            }
            
            if (malzemeler && malzemeler.value.trim().length < 10) {
                e.preventDefault();
                alert('Malzemeler en az 10 karakter olmalıdır!');
                malzemeler.focus();
                return false;
            }
            
            if (yapilis && yapilis.value.trim().length < 20) {
                e.preventDefault();
                alert('Yapılış en az 20 karakter olmalıdır!');
                yapilis.focus();
                return false;
            }
        });
    }
    
    // Kayıt formu validasyonu
    const registerForm = document.querySelector('form input[name="sifre_tekrar"]');
    if (registerForm) {
        const form = registerForm.closest('form');
        form.addEventListener('submit', function(e) {
            const ad = form.querySelector('input[name="ad"]');
            const soyad = form.querySelector('input[name="soyad"]');
            const email = form.querySelector('input[name="email"]');
            const sifre = form.querySelector('input[name="sifre"]');
            const sifreTekrar = form.querySelector('input[name="sifre_tekrar"]');
            
            if (ad && ad.value.trim().length < 2) {
                e.preventDefault();
                alert('Ad en az 2 karakter olmalıdır!');
                ad.focus();
                return false;
            }
            
            if (soyad && soyad.value.trim().length < 2) {
                e.preventDefault();
                alert('Soyad en az 2 karakter olmalıdır!');
                soyad.focus();
                return false;
            }
            
            if (email && !isValidEmail(email.value)) {
                e.preventDefault();
                alert('Geçerli bir email adresi giriniz!');
                email.focus();
                return false;
            }
            
            if (sifre && sifre.value.length < 6) {
                e.preventDefault();
                alert('Şifre en az 6 karakter olmalıdır!');
                sifre.focus();
                return false;
            }
            
            if (sifre && sifreTekrar && sifre.value !== sifreTekrar.value) {
                e.preventDefault();
                alert('Şifreler eşleşmiyor!');
                sifreTekrar.focus();
                return false;
            }
        });
    }
});

// Email validasyon fonksiyonu
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Sayfa yüklendiğinde animasyonlar
window.addEventListener('load', function() {
    // Tarif kartlarına fade-in animasyonu
    const recipeCards = document.querySelectorAll('.recipe-card');
    recipeCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
});

// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Sayfa scroll olduğunda navbar'a shadow ekle
let lastScroll = 0;
const navbar = document.querySelector('.navbar');

window.addEventListener('scroll', function() {
    const currentScroll = window.pageYOffset;
    
    if (currentScroll > 50) {
        navbar.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
    } else {
        navbar.style.boxShadow = '0 2px 10px rgba(0,0,0,0.1)';
    }
    
    lastScroll = currentScroll;
});

// Console'da hoş geldiniz mesajı
console.log('%cYemek Kitabı ', 'background: #ff6b6b; color: white; font-size: 20px; padding: 10px; border-radius: 5px;');
console.log('%cYemek Tarifi Paylaşım Platformu', 'color: #4ecdc4; font-size: 14px;');
console.log('%c© MRT Soft&Tech', 'color: #999; font-size: 12px;');