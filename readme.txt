=== Loruv Dynamic Navigation ===
Version: 1.0.0
Author: Loruv
Requires at least: WordPress 6.8
Requires PHP: 7.4
License: GPL-2.0-or-later

KURULUM
1. Eklentiler > Yeni Eklenti Ekle > Eklenti Yükle ile ZIP dosyasını yükleyin ve etkinleştirin.
2. Araçlar > Loruv Dynamic Navigation ekranına gidin.
3. Üst bilgi menüsü (veya sitenizin kullandığı yayımlanmış blok menüsü) seçin, Menüyü aç'a tıklayın.
4. Projelerim -> Portfolio, Blog Yazılarım -> Blog, Teknoloji Gündeminden Yazılarım -> Teknoloji Haberleri eşleşmelerini kontrol edin. Hakkımda ve İletişim için Bağlama seçin. Haber menüsünü değiştirmek istemiyorsanız Bağlama seçin.
5. Boş kategorileri gizle seçeneği varsayılan olarak açıktır. Otomatik menüyü etkinleştir seçeneğini işaretleyin.
6. Ön izle düğmesi kaydetmeden kategori ağacını gösterir. Ayarları kaydet ile etkinleştirin.
7. Site/CDN/önbellek eklentisi önbelleğini temizleyin. Ziyaretçi görünümünü masaüstü ve mobil cihazda kontrol edin.

NASIL ÇALIŞIR?
- Yalnızca seçilen wp_navigation kaydına referans veren WordPress core/navigation bloklarında çalışır. Aynı menü birden fazla yerde kullanılıyorsa hepsine uygulanır.
- Seçilen üst düzey bağlantıların bütün eski alt menüleri ziyaretçi görünümünde kategori ağacıyla değiştirilir. Ana bağlantı ve metin korunur; aynı kategoriye işaret eden ana kategori bağlantısı da güncel URL ile yenilenir.
- Diğer menü öğeleri olduğu gibi korunur. Özgün menü veritabanında değişmez; hiçbir kategori, slug, yazı ilişkisi veya yönlendirme değiştirilmez.
- Kategori kimlikleri kaynak olarak kullanılır, güncel URL WordPress'ten alınır. Kategori adları ve hiyerarşi mevcut verilerden gelir. Her istekte kategori ağacı hesaplanır; tam sayfa önbelleği güncellemeyi geciktirebilir.
- Boş kategoriler gizlenirken içerikli torun kategorilere sahip üst kategoriler korunur. Sıralama kategori adına göredir. Derinlik kategori ağacına göre belirlenir; temanın çok katmanlı menüleri nasıl gösterdiği değişebilir.
- Görsel stil, klavye ve mobil açılır menü davranışı WordPress'in yerel gezinme bloğu ve teması tarafından sağlanır. Harici CSS/JS yoktur.
- Site düzenleyicisinde kayıtlı özgün menü görünür. Dinamik ağacı Araçlar ekranında ve canlı sitede görebilirsiniz. Klasik menüler, referansı olmayan blok menüler ve farklı gezinme eklentileri desteklenmez.
- Bir menü başlığı yeniden adlandırılırsa eşleştirmeyi yeniden kaydedin. Aynı isimli tekrar eden başlıklar ve silinmiş kaynak kategorilerde kayıtlı menü korunur.
- Eklentiyi kapatmak veya devre dışı bırakmak özgün menüyü geri getirir. Önbelleği temizleyin.
- İki dilli altyapıyı kendisi kurmaz. Çok dilli eklentilerin menü/kategori filtreleri ile entegrasyon ayrıca test edilmelidir.

TEST DURUMU
PHP 8.4 sözdizimi kontrolü ve simüle edilmiş WordPress API testleri yapıldı. Canlı WordPress, tema, mobil görünüm, önbellek ve diğer eklentilerle entegrasyon test edilmedi.
