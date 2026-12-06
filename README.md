# Loruv Dynamic Navigation

![Loruv Dynamic Navigation](assets/banner.png)

[English](#english) | [Türkçe](#turkish)

![Version](https://img.shields.io/badge/version-1.0.0-blue) ![WordPress](https://img.shields.io/badge/WordPress-6.8%2B-21759b) ![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4) ![License](https://img.shields.io/badge/license-GPL--2.0--or--later-green)

<a id="english"></a>
## English

Loruv Dynamic Navigation is a lightweight WordPress plugin that automatically synchronizes category hierarchies with selected block-based navigation menus. It generates nested submenus at render time without permanently modifying the saved navigation menu.

![Loruv Dynamic Navigation SS](assets/en.png)

### Features

- Automatic category tree and multi-level submenus
- Select a published navigation menu and map its top-level items to categories
- Hide empty categories while retaining ancestors of non-empty categories
- Alphabetical category sorting and current category URLs
- Preview before saving settings
- Preserve unrelated menu items and the original stored menu
- Native WordPress navigation markup, without extra front-end JavaScript or CSS
- Turkish administration interface

### Requirements

- WordPress 6.8 or later
- PHP 7.4 or later
- A published block navigation menu referenced by a `core/navigation` block

### Installation

1. Download the installable plugin ZIP from the repository's Releases section (once published), or download the source and place the PHP file and `readme.txt` in a folder named `loruv-dynamic-navigation` under `wp-content/plugins/`.
2. For a release ZIP, use **Plugins → Add New Plugin → Upload Plugin** in WordPress.
3. Activate the plugin and open **Tools → Loruv Dynamic Navigation**.
4. Select the navigation menu, open it, and map the desired top-level items to source categories.
5. Choose whether to hide empty categories, enable dynamic navigation, preview and save.
6. Clear any page/CDN cache and check desktop and mobile navigation.

### How it works

The plugin reads WordPress category data using native APIs and filters navigation block data at render time. Category IDs are used as sources, and current links are resolved through WordPress. Saved menu records, categories, slugs, post associations and redirects are not changed. Deactivation restores the original menu after cache invalidation.

### Limitations

Classic menus and navigation blocks without a published menu reference are not supported. Renamed menu labels may require remapping. The editor continues to display the saved menu; the dynamic result appears in the plugin preview and public front end. Theme rendering, caching and multilingual integrations must be checked in the target environment. The interface currently uses Turkish; this plugin does not provide multilingual site infrastructure.

### License

The plugin is licensed under GPL-2.0-or-later. See [LICENSE](LICENSE).

---

<a id="turkish"></a>
## Türkçe

Loruv Dynamic Navigation, WordPress kategori ağacını seçilen blok tabanlı gezinme menülerine otomatik olarak aktaran hafif bir eklentidir. Kayıtlı menü içeriğini kalıcı olarak değiştirmeden, sayfa oluşturulurken çok seviyeli alt menüler üretir.

![Loruv Dynamic Navigation SS](assets/tr.png)

### Özellikler

- Otomatik kategori ağacı ve çok seviyeli alt menüler
- Menü seçimi ve kategori eşleştirme
- Boş kategorileri gizleme; içerikli alt kategorilerin üst dallarını koruma
- Alfabetik sıralama ve güncel kategori bağlantıları
- Ayarları kaydetmeden önce ön izleme
- Eşleştirilmeyen bağlantıları ve özgün menüyü koruma
- Ek ön yüz CSS veya JavaScript gerektirmeyen yerel WordPress menü altyapısı
- Türkçe yönetim paneli

### Gereksinimler

- WordPress 6.8 veya üzeri
- PHP 7.4 veya üzeri
- `core/navigation` bloğu tarafından referans verilen yayımlanmış blok menüsü

### Kurulum

1. Releases bölümünde yayımlandığında kurulabilir eklenti ZIP dosyasını indirin. Alternatif olarak kaynak kodundaki PHP ve `readme.txt` dosyalarını `wp-content/plugins/loruv-dynamic-navigation/` klasörüne yerleştirin.
2. Kurulabilir ZIP için WordPress yönetim panelinde **Eklentiler → Yeni Eklenti Ekle → Eklenti Yükle** yolunu izleyin.
3. Eklentiyi etkinleştirin ve **Araçlar → Loruv Dynamic Navigation** ekranını açın.
4. Menü seçin, menüyü açın ve istediğiniz üst düzey bağlantıları kaynak kategorilerle eşleştirin.
5. Boş kategori tercihini belirleyin, otomatik menüyü etkinleştirin, ön izleyin ve ayarları kaydedin.
6. Site/CDN önbelleğini temizleyerek masaüstü ve mobil menüyü kontrol edin.

### Teknik altyapı

Eklenti, WordPress'in yerleşik kategori API'leri ve blok filtrelerini kullanır. Kaynak kategori kimlikleri üzerinden güncel bağlantıları alır. Kayıtlı menüler, kategoriler, slug'lar, yazı ilişkileri ve yönlendirmeler değiştirilmez. Eklentiyi devre dışı bıraktığınızda, önbellek temizlendikten sonra özgün menü geri gelir.

### Sınırlamalar

Klasik menüler ve yayımlanmış menü referansı olmayan gezinme blokları desteklenmez. Menü başlığı değiştiğinde yeniden eşleştirme gerekebilir. Site düzenleyicisinde özgün kayıtlı menü görünür; dinamik sonuç eklenti ön izlemesinde ve ziyaretçi görünümünde bulunur. Tema, mobil görünüm, önbellek ve çok dilli eklenti uyumluluğu hedef sitede test edilmelidir. Eklenti kendi başına çok dilli site altyapısı kurmaz.

### Lisans

Eklenti GPL-2.0-or-later lisansı ile dağıtılır. Bkz. [LICENSE](LICENSE).

---

Developed by **Loruv** · [loruv.com](https://loruv.com)
