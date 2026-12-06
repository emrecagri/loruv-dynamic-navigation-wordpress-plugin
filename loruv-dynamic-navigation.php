<?php
/**
 * Plugin Name: Loruv Dynamic Navigation
 * Description: Seçilen blok menüsünün alt menülerini kategori ağacından otomatik oluşturur. Kayıtlı menüyü değiştirmez.
 * Version: 1.0.0
 * Author: Loruv
 * Requires at least: 6.8
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */
if (!defined('ABSPATH')) { exit; }

final class Loruv_Dynamic_Navigation {
    const OPTION = 'loruv_dynamic_navigation_v1';
    const PAGE = 'loruv-dynamic-navigation';
    private static $terms = null;
    private static $children = array();

    public static function boot() {
        add_action('admin_menu', array(__CLASS__, 'admin_menu'));
        add_filter('render_block_data', array(__CLASS__, 'render'), 20, 1);
    }
    public static function settings() {
        $value = get_option(self::OPTION, array());
        return wp_parse_args(is_array($value) ? $value : array(), array(
            'enabled' => false, 'menu' => 0, 'hide_empty' => true, 'map' => array(),
        ));
    }
    public static function admin_menu() {
        add_management_page('Loruv Dynamic Navigation', 'Loruv Dynamic Navigation', 'manage_options', self::PAGE, array(__CLASS__, 'admin_page'));
    }
    private static function menu_post($id) {
        $post = get_post(absint($id));
        return $id && $post && $post->post_type === 'wp_navigation' && $post->post_status === 'publish' ? $post : null;
    }
    private static function label($block) {
        if (!in_array($block['blockName'] ?? '', array('core/navigation-link', 'core/navigation-submenu'), true)) { return ''; }
        $label = $block['attrs']['label'] ?? '';
        if (!is_string($label)) { return ''; }
        return trim(wp_strip_all_tags(html_entity_decode($label, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
    private static function menus_blocks($post, $with_hooks = false) {
        $content = $post->post_content;
        if ($with_hooks && function_exists('apply_block_hooks_to_content_from_post_object')) {
            $content = apply_block_hooks_to_content_from_post_object($content, $post);
        }
        return array_values(array_filter(parse_blocks($content), static function($b) {
            return !empty($b['blockName']) || trim($b['innerHTML'] ?? '') !== '';
        }));
    }
    private static function unique_labels($blocks) {
        $counts = array();
        foreach ($blocks as $block) {
            $label = self::label($block);
            if ($label !== '') { $counts[$label] = ($counts[$label] ?? 0) + 1; }
        }
        return array_filter($counts, static function($count) { return $count === 1; });
    }
    // One term query per request. Keep empty ancestors if they contain visible descendants.
    private static function load_terms() {
        if (self::$terms !== null) { return self::$terms !== false; }
        $terms = get_terms(array('taxonomy'=>'category', 'hide_empty'=>false, 'orderby'=>'name', 'order'=>'ASC'));
        if (is_wp_error($terms)) { self::$terms = false; return false; }
        self::$terms = array();
        self::$children = array();
        foreach ($terms as $term) {
            self::$terms[(int)$term->term_id] = $term;
            self::$children[(int)$term->parent][] = (int)$term->term_id;
        }
        return true;
    }
    private static function root_exists($id) {
        return self::load_terms() && isset(self::$terms[$id]) && (int)self::$terms[$id]->parent === 0;
    }
    private static function make_block($name, $attrs, $children = array()) {
        return array('blockName'=>$name, 'attrs'=>$attrs, 'innerBlocks'=>$children, 'innerHTML'=>'', 'innerContent'=>array_fill(0, count($children), null));
    }
    private static function branch($parent, $hide, $ancestors = array()) {
        $result = array();
        $ancestors[$parent] = true;
        foreach (self::$children[$parent] ?? array() as $id) {
            if (isset($ancestors[$id])) { continue; }
            $term = self::$terms[$id];
            $nested = self::branch($id, $hide, $ancestors);
            if (is_wp_error($nested)) { return $nested; }
            if ($hide && (int)$term->count === 0 && !$nested) { continue; }
            $url = get_term_link($term, 'category');
            if (is_wp_error($url)) { return $url; }
            $result[] = self::make_block($nested ? 'core/navigation-submenu' : 'core/navigation-link', array(
                'label'=>esc_html($term->name), 'url'=>esc_url_raw($url), 'id'=>$id,
                'kind'=>'taxonomy', 'type'=>'category',
            ), $nested);
        }
        return $result;
    }
    private static function transform($blocks, $config, &$report) {
        $report = array();
        if (!self::load_terms() || !is_array($config['map'])) { return $blocks; }
        $unique = self::unique_labels($blocks);
        foreach ($blocks as $index=>$block) {
            $label = self::label($block);
            $root = absint($config['map'][$label] ?? 0);
            if (!$label || !$root || !isset($unique[$label]) || !self::root_exists($root)) { continue; }
            $children = self::branch($root, !empty($config['hide_empty']));
            if (is_wp_error($children)) { continue; }
            $attrs = $block['attrs'] ?? array();
            // Keep the original parent label and page/custom URL. Refresh a category root link only if it is that same category.
            if (($attrs['kind'] ?? '') === 'taxonomy' && ($attrs['type'] ?? '') === 'category' && absint($attrs['id'] ?? 0) === $root) {
                $url = get_term_link(self::$terms[$root], 'category');
                if (!is_wp_error($url)) { $attrs['url'] = esc_url_raw($url); }
            }
            // A label-only parent without any visible descendants remains a native link/label.
            $blocks[$index] = self::make_block($children ? 'core/navigation-submenu' : 'core/navigation-link', $attrs, $children);
            $report[$label] = $children;
        }
        return $blocks;
    }
    public static function render($block) {
        if (($block['blockName'] ?? '') !== 'core/navigation' || is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) { return $block; }
        $config = self::settings();
        $ref = absint($block['attrs']['ref'] ?? $block['attrs']['navigationMenuId'] ?? 0);
        if (empty($config['enabled']) || !$ref || $ref !== absint($config['menu']) || empty($config['map'])) { return $block; }
        $post = self::menu_post($ref);
        if (!$post) { return $block; }
        $report = array();
        $items = self::transform(self::menus_blocks($post, true), $config, $report);
        if (!$report) { return $block; }
        // Replace the referenced content only for this render. Keep navigation block styles, layout and accessibility attributes.
        unset($block['attrs']['ref'], $block['attrs']['navigationMenuId'], $block['attrs']['__unstableLocation']);
        if (empty($block['attrs']['ariaLabel'])) { $block['attrs']['ariaLabel'] = wp_strip_all_tags($post->post_title); }
        $block['innerBlocks'] = $items;
        $block['innerHTML'] = '';
        $block['innerContent'] = array_fill(0, count($items), null);
        return $block;
    }
    private static function suggested_root($label) {
        $slug = sanitize_title($label);
        $map = array('projelerim'=>'portfolio', 'portfolio'=>'portfolio', 'projects'=>'portfolio', 'blog-yazilarim'=>'blog', 'blog'=>'blog', 'blog-posts'=>'blog', 'teknoloji-gundeminden-yazilarim'=>'teknoloji-haberleri', 'teknoloji-gundemi'=>'teknoloji-haberleri', 'teknoloji-haberleri'=>'teknoloji-haberleri', 'technology-news'=>'teknoloji-haberleri');
        if (!isset($map[$slug]) || !self::load_terms()) { return 0; }
        foreach (self::$terms as $term) {
            if ((int)$term->parent === 0 && $term->slug === $map[$slug]) { return (int)$term->term_id; }
        }
        return 0;
    }
    private static function preview_tree($blocks) {
        if (!$blocks) { echo '<p class="description">Gösterilecek alt kategori yok.</p>'; return; }
        echo '<ul style="list-style:disc;margin:8px 0 8px 22px">';
        foreach ($blocks as $b) {
            echo '<li><a href="'.esc_url($b['attrs']['url']).'" target="_blank" rel="noopener noreferrer">'.esc_html(self::label($b)).'</a>';
            if (!empty($b['innerBlocks'])) { self::preview_tree($b['innerBlocks']); }
            echo '</li>';
        }
        echo '</ul>';
    }
    public static function admin_page() {
        if (!current_user_can('manage_options')) { wp_die('Bu sayfa için yetkiniz yok.'); }
        $saved = self::settings();
        $menus = get_posts(array('post_type'=>'wp_navigation','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC','suppress_filters'=>false));
        $id = isset($_GET['ldn_menu']) && is_scalar($_GET['ldn_menu']) ? absint($_GET['ldn_menu']) : absint($saved['menu']);
        if (!$id && $menus) { $id = (int)$menus[0]->ID; foreach ($menus as $menu) { if (sanitize_title($menu->post_title) === 'ust-bilgi-menusu') { $id = (int)$menu->ID; break; } } }
        $notice = ''; $error = ''; $candidate = null;
        if (isset($_POST['ldn_action'])) {
            check_admin_referer('ldn_settings');
            $action = sanitize_key(is_string($_POST['ldn_action']) ? wp_unslash($_POST['ldn_action']) : '');
            if ($action === 'disable') {
                $saved['enabled'] = false; update_option(self::OPTION, $saved, false); $notice = 'Otomatik menü kapatıldı. Kayıtlı özgün menü yeniden gösterilecek.';
            } elseif (in_array($action, array('preview','save'), true)) {
                $id = isset($_POST['ldn_menu']) && is_scalar($_POST['ldn_menu']) ? absint($_POST['ldn_menu']) : 0;
                $post = self::menu_post($id);
                if (!$post || !self::load_terms()) { $error = 'Menü veya kategoriler okunamadı. Ayarlar değiştirilmedi.'; }
                else {
                    $labels = self::unique_labels(self::menus_blocks($post));
                    $map = array();
                    $raw = isset($_POST['root']) && is_array($_POST['root']) ? wp_unslash($_POST['root']) : array();
                    foreach (array_keys($labels) as $label) {
                        $key = hash('sha256', (string)$label);
                        $root = isset($raw[$key]) && is_scalar($raw[$key]) ? absint($raw[$key]) : 0;
                        if ($root && !self::root_exists($root)) { $error = 'Geçersiz ana kategori. Ayarlar değiştirilmedi.'; break; }
                        if ($root) { $map[$label] = $root; }
                    }
                    $candidate = array('enabled'=>!empty($_POST['enabled']), 'menu'=>$id, 'hide_empty'=>!empty($_POST['hide_empty']), 'map'=>$map);
                    if (!$error && $candidate['enabled'] && !$map) { $error = 'Etkinleştirmek için en az bir menü başlığını kategoriye bağlayın.'; }
                    if (!$error && $action === 'save') { update_option(self::OPTION, $candidate, false); $saved = self::settings(); $notice = 'Ayarlar kaydedildi. Site önbelleği varsa temizleyin.'; }
                    elseif (!$error) { $notice = 'Bu yalnızca ön izlemedir; canlı menü henüz değiştirilmedi.'; }
                }
            }
        }
        $post = self::menu_post($id);
        $blocks = $post ? self::menus_blocks($post) : array();
        $labels = self::unique_labels($blocks);
        $config = $candidate ?: ((int)$saved['menu'] === $id ? $saved : array('enabled'=>true,'menu'=>$id,'hide_empty'=>true,'map'=>array()));
        if (!$candidate && (int)$saved['menu'] !== $id) { foreach (array_keys($labels) as $label) { $root = self::suggested_root($label); if ($root) { $config['map'][$label] = $root; } } }
        echo '<div class="wrap"><h1>Loruv Dynamic Navigation <small style="font-size:14px;color:#646970">1.0.0</small></h1><p>Üst menünüzü kategori ağacına bağlayın. Kategori ekleme, taşıma ve slug değişiklikleri ziyaretçi menüsüne otomatik yansır.</p>';
        if ($notice) { echo '<div class="notice notice-success"><p>'.esc_html($notice).'</p></div>'; }
        if ($error) { echo '<div class="notice notice-error"><p>'.esc_html($error).'</p></div>'; }
        echo '<p><strong>Canlı durum:</strong> '.(!empty($saved['enabled']) ? 'Etkin (menü #'.absint($saved['menu']).')' : 'Kapalı').'</p>';
        echo '<form method="get" action="'.esc_url(admin_url('tools.php')).'"><input type="hidden" name="page" value="'.esc_attr(self::PAGE).'"><h2>1. Menü seç</h2><label for="ldn-menu">Kayıtlı blok menüsü: </label><select id="ldn-menu" name="ldn_menu">';
        foreach ($menus as $menu) { echo '<option value="'.absint($menu->ID).'" '.selected($id, $menu->ID, false).'>'.esc_html($menu->post_title).' (#'.absint($menu->ID).')</option>'; }
        echo '</select> '; submit_button('Menüyü aç', 'secondary', '', false); echo '</form>';
        if (!$post || !self::load_terms()) { echo '<p>Kayıtlı yayımlanmış blok menüsü veya kategori bulunamadı. Görünüm → Düzenleyici → Gezinme ekranında menüyü kaydedin.</p></div>'; return; }
        echo '<form method="post">'; wp_nonce_field('ldn_settings'); echo '<input type="hidden" name="ldn_menu" value="'.absint($id).'"><h2>2. Menü başlıklarını kategorilere bağla</h2><p>Yalnızca seçilen başlıkların alt bağlantıları otomatik oluşturulur. Başlığın mevcut bağlantısı ve diğer menü öğeleri korunur. “Bağlama” seçili olanlara dokunulmaz.</p><table class="widefat striped" style="max-width:900px"><thead><tr><th>Menü başlığı</th><th>Otomatik kategori kaynağı</th></tr></thead><tbody>';
        foreach (array_keys($labels) as $label) {
            echo '<tr><td><strong>'.esc_html($label).'</strong></td><td><select aria-label="'.esc_attr($label).'" name="root['.esc_attr(hash('sha256', (string)$label)).']"><option value="0">Bağlama — mevcut alt menüyü koru</option>';
            foreach (self::$children[0] ?? array() as $root) { echo '<option value="'.absint($root).'" '.selected($config['map'][$label] ?? 0, $root, false).'>'.esc_html(self::$terms[$root]->name).'</option>'; }
            echo '</select></td></tr>';
        }
        echo '</tbody></table><p class="description">Aynı adlı tekrarlanan başlıklar ve özel bloklar güvenlik için eşleştirilmez.</p><h2>3. Görünüm</h2><p><label><input type="checkbox" name="hide_empty" value="1" '.checked(!empty($config['hide_empty']), true, false).'> Boş kategorileri gizle (içerik barındıran alt kategorilerin üst başlıkları kalır)</label></p><p><label><input type="checkbox" name="enabled" value="1" '.checked(!empty($config['enabled']), true, false).'> Otomatik menüyü etkinleştir</label></p><p>Alt kategoriler ada göre sıralanır. Renkler, yazı tipi, mobil menü ve açılır menü davranışı mevcut temadan gelir.</p><p><button class="button" name="ldn_action" value="preview">Ön izle</button> <button class="button button-primary" name="ldn_action" value="save">Ayarları kaydet</button></p></form>';
        $report = array(); $preview = self::transform($blocks, $config, $report);
        echo '<h2>4. Kategori ağacı ön izlemesi</h2><p>Bu liste seçili ayarları gösterir. Canlı menünün renk ve yerleşimi temaya bağlıdır.</p><div style="background:#fff;border:1px solid #c3c4c7;padding:16px;max-width:860px">';
        foreach ($preview as $b) {
            $label = self::label($b); if ($label === '') { continue; }
            echo '<p><strong>'.esc_html($label).'</strong> — '.(array_key_exists($label,$report) ? 'Otomatik' : 'Mevcut menü korunur').'</p>';
            if (array_key_exists($label,$report)) { self::preview_tree($report[$label]); }
        }
        echo '</div><h2>5. Özgün menüye dön</h2><p>Bu eklenti hiçbir kategori, yazı veya kayıtlı menü içeriğini değiştirmez. Otomatik menüyü kapatmak veya eklentiyi devre dışı bırakmak yeterlidir.</p><form method="post">'; wp_nonce_field('ldn_settings'); echo '<button class="button" name="ldn_action" value="disable">Otomatik menüyü kapat</button></form><p><strong>Loruv</strong> · <a href="https://loruv.com" target="_blank" rel="noopener noreferrer">loruv.com</a></p></div>';
    }
}
Loruv_Dynamic_Navigation::boot();
