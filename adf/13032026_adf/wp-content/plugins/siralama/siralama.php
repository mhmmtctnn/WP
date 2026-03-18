<?php
/**
 * Plugin Name: JSON Düzenleme ve Sıralama
 * Description: WordPress için JSON dosyalarını düzenleme ve sıralama eklentisi
 * Version: 1.0.1
 * Author: Numan Turle @ Opinion
 * Text Domain: json-siralama
 */

$sablon = '[row]
[col span__sm="12"]
[row_inner]

{sablon}

[/row_inner]
[/col]
[/row]
 ';

$katilimci_sablon = '
[col_inner span="3" span__sm="12"]
[team_member img="{$img_id}" name="{$name}" title="{$title}" image_height="100%" image_width="80" image_radius="100" image_hover="color"]
[/team_member]
[/col_inner]
';

// Default settings (will be overridden by options)
$hard_post_tr_id = get_option('json_siralama_tr_post_id', 7835);
$hard_post_en_id = get_option('json_siralama_en_post_id', 7839);
$is_archived = get_option('json_siralama_is_archived', false);


// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}



// Plugin class
class JSON_Siralama_Plugin {
    private $plugin_path;
    private $plugin_url;
    private $json_file;
    private $all_data;
    private $current_lang;

    public function __construct() {
        $this->plugin_path = plugin_dir_path(__FILE__);
        $this->plugin_url = plugin_dir_url(__FILE__);
        $this->json_file = $this->plugin_path . 'all.json';
        
        // Create JSON file if it doesn't exist
        if (!file_exists($this->json_file)) {
            file_put_contents($this->json_file, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        
        // Read the JSON file
        $json_content = file_get_contents($this->json_file);
        $this->all_data = json_decode($json_content, true);
        
        // Determine which language data to use based on selection
        $this->current_lang = isset($_GET['lang']) ? $_GET['lang'] : 'tr';
        
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Handle AJAX requests
        add_action('wp_ajax_json_siralama_update', array($this, 'handle_update'));
        add_action('wp_ajax_json_siralama_add', array($this, 'handle_add'));
        add_action('wp_ajax_json_siralama_upload_image', array($this, 'handle_upload_image'));
        add_action('wp_ajax_json_siralama_reorder', array($this, 'handle_reorder'));
        add_action('wp_ajax_json_siralama_delete', array($this, 'handle_delete'));
        add_action('wp_ajax_json_siralama_update_content', array($this, 'handle_update_content'));
        add_action('wp_ajax_json_siralama_auto_sort', array($this, 'handle_auto_sort'));
        add_action('wp_ajax_json_siralama_save_settings', array($this, 'handle_save_settings'));
        add_action('wp_ajax_json_siralama_toggle_archive', array($this, 'handle_toggle_archive'));
        add_action('wp_ajax_json_siralama_reset_data', array($this, 'handle_reset_data'));
    }

    private function check_security() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Yetkisiz erişim');
        }
        check_ajax_referer('json_siralama_nonce', 'nonce');
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Katılımcı Yönetimi',
            'Katılımcı Yönetimi',
            'manage_options',
            'json-siralama',
            array($this, 'admin_page'),
            'dashicons-editor-ol',
            30
        );
    }
    
    public function handle_update() {
        $this->check_security();
        if (!isset($_POST['name']) || !isset($_POST['old_name'])) {
            wp_send_json_error('Eksik parametreler');
        }
        
        $name = $_POST['name'];
        $old_name = $_POST['old_name'];
        $img_id = $_POST['img_id'];
        $tr_title = $_POST['tr_title'];
        $en_title = $_POST['en_title'];
        
        // Create temporary array to preserve order
        $updated_data = [];
        
        // If name changed, replace the old entry with the new one while maintaining order
        if ($name !== $old_name) {
            foreach ($this->all_data as $key => $value) {
                if ($key === $old_name) {
                    $updated_data[$name] = [
                        'img_id' => $img_id,
                        'titles' => [
                            'en' => $en_title,
                            'tr' => $tr_title
                        ]
                    ];
                } else {
                    $updated_data[$key] = $value;
                }
            }
            
            $this->all_data = $updated_data;
        } else {
            // Just update the existing entry without changing order
            $this->all_data[$name] = [
                'img_id' => $img_id,
                'titles' => [
                    'en' => $en_title,
                    'tr' => $tr_title
                ]
            ];
        }
        
        // Save updated JSON file
        file_put_contents($this->json_file, json_encode($this->all_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        wp_send_json_success(array(
            'message' => 'Kayıt başarıyla güncellendi',
            'name' => $name
        ));
    }
    
    public function handle_add() {
        $this->check_security();
        if (!isset($_POST['name'])) {
            wp_send_json_error('Eksik parametreler');
        }
        
        $name = $_POST['name'];
        $img_id = $_POST['img_id'];
        $tr_title = $_POST['tr_title'];
        $en_title = $_POST['en_title'];
        
        // Add new entry to the data
        $this->all_data[$name] = [
            'img_id' => $img_id,
            'titles' => [
                'en' => $en_title,
                'tr' => $tr_title
            ]
        ];
        
        // Save updated JSON file
        file_put_contents($this->json_file, json_encode($this->all_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        wp_send_json_success(array(
            'message' => 'Yeni kayıt başarıyla eklendi',
            'name' => $name
        ));
    }
    
    public function handle_delete() {
        $this->check_security();
        if (!isset($_POST['name'])) {
            wp_send_json_error('Eksik parametreler');
        }
        
        $name = $_POST['name'];
        
        // Check if the entry exists
        if (isset($this->all_data[$name])) {
            // Remove the entry
            unset($this->all_data[$name]);
            
            // Save updated JSON file
            file_put_contents($this->json_file, json_encode($this->all_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            
            wp_send_json_success(array(
                'message' => 'Kayıt başarıyla silindi'
            ));
        } else {
            wp_send_json_error('Kayıt bulunamadı');
        }
    }
    
    public function handle_upload_image() {
        $this->check_security();
        if (!empty($_FILES['image'])) {
            // WordPress media handling
            require_once(ABSPATH . 'wp-admin/includes/image.php');
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            require_once(ABSPATH . 'wp-admin/includes/media.php');
            
            $attachment_id = media_handle_upload('image', 0);
            
            if (is_wp_error($attachment_id)) {
                wp_send_json_error($attachment_id->get_error_message());
            } else {
                $image_url = wp_get_attachment_url($attachment_id);
                wp_send_json_success(array(
                    'id' => $attachment_id,
                    'url' => $image_url
                ));
            }
        } else {
            wp_send_json_error('Dosya yüklenemedi');
        }
    }
    
    public function handle_reorder() {
        $this->check_security();
        if (!isset($_POST['order'])) {
            wp_send_json_error('Eksik parametreler');
        }
        
        $new_order = json_decode(stripslashes($_POST['order']), true);
        
        // Reorder the data
        $new_data = [];
        
        foreach ($new_order as $name) {
            if (isset($this->all_data[$name])) {
                $new_data[$name] = $this->all_data[$name];
            }
        }
        
        file_put_contents($this->json_file, json_encode($new_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        wp_send_json_success('Sıralama başarıyla kaydedildi');
    }
    
    public function handle_auto_sort() {
        $this->check_security();
        // Read the JSON file again to ensure we have the latest data
        $json_content = file_get_contents($this->json_file);
        $this->all_data = json_decode($json_content, true);
        
        // Get the sort type from the request
        $sort_type = isset($_POST['sort_type']) ? $_POST['sort_type'] : 'asc';
        
        // Create a temporary array for sorting with Turkish characters
        $temp_array = [];
        foreach ($this->all_data as $key => $value) {
            $temp_array[$key] = $value;
        }
        
        // Sort the data alphabetically by name with Turkish character support
        if ($sort_type === 'asc') {
            // Sort in ascending order with Turkish character support
            uksort($temp_array, function($a, $b) {
                setlocale(LC_COLLATE, 'tr_TR.utf8', 'tr_TR.UTF-8', 'tr_TR', 'Turkish_Turkey.1254');
                return strcoll($a, $b);
            });
        } else {
            // Sort in descending order with Turkish character support
            uksort($temp_array, function($a, $b) {
                setlocale(LC_COLLATE, 'tr_TR.utf8', 'tr_TR.UTF-8', 'tr_TR', 'Turkish_Turkey.1254');
                return strcoll($b, $a);
            });
        }
        
        // Update the all_data with the sorted array
        $this->all_data = $temp_array;
        
        // Save the sorted data
        file_put_contents($this->json_file, json_encode($this->all_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        wp_send_json_success(array(
            'message' => 'Veriler alfabetik olarak sıralandı (Türkçe karakterler dahil)',
            'data' => $this->all_data
        ));
    }
    
    public function handle_update_content() {
        $this->check_security();
        
        $result = $this->_do_content_update();
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success($result);
        }
    }

    private function _do_content_update() {
        global $sablon, $katilimci_sablon;
        
        $hard_post_tr_id = get_option('json_siralama_tr_post_id');
        $hard_post_en_id = get_option('json_siralama_en_post_id');
        $is_archived = get_option('json_siralama_is_archived');

        if ($is_archived && !doing_action('wp_ajax_json_siralama_toggle_archive')) {
            return new WP_Error('archived', 'Eklenti şu an arşiv modunda. İçerik güncellenemez.');
        }

        if (empty($hard_post_tr_id) || empty($hard_post_en_id)) {
            return new WP_Error('missing_ids', 'Lütfen ayarlardan TR ve EN Post ID değerlerini girin.');
        }
        
        // Read the JSON file again to ensure we have the latest data
        $json_content = file_get_contents($this->json_file);
        $this->all_data = json_decode($json_content, true);
        
        // Generate content for TR and EN posts
        $tr_content = $sablon;
        $en_content = $sablon;
        
        $tr_inner_content = '';
        $en_inner_content = '';
        
        foreach ($this->all_data as $name => $info) {
            $tr_title = isset($info['titles']['tr']) ? $info['titles']['tr'] : '';
            $en_title = isset($info['titles']['en']) ? $info['titles']['en'] : '';
            $img_id = $info['img_id'];
            
            // Generate TR content
            $tr_item = str_replace('{$img_id}', $img_id, $katilimci_sablon);
            $tr_item = str_replace('{$name}', $name, $tr_item);
            $tr_item = str_replace('{$title}', $tr_title, $tr_item);
            $tr_inner_content .= $tr_item;
            
            // Generate EN content
            $en_item = str_replace('{$img_id}', $img_id, $katilimci_sablon);
            $en_item = str_replace('{$name}', $name, $en_item);
            $en_item = str_replace('{$title}', $en_title, $en_item);
            $en_inner_content .= $en_item;
        }
        
        // Replace placeholders with generated content
        $tr_content = str_replace('{sablon}', $tr_inner_content, $tr_content);
        $en_content = str_replace('{sablon}', $en_inner_content, $en_content);
        
        // Update posts
        $tr_update = wp_update_post([
            'ID' => $hard_post_tr_id,
            'post_content' => $tr_content
        ], true);
        
        $en_update = wp_update_post([
            'ID' => $hard_post_en_id,
            'post_content' => $en_content
        ], true);
        
        if (is_wp_error($tr_update) || is_wp_error($en_update)) {
            return new WP_Error('update_failed', 'İçerik güncellenirken bir hata oluştu.');
        }
        
        return 'İçerik başarıyla güncellendi.';
    }

    public function handle_save_settings() {
        $this->check_security();
        
        $tr_id = isset($_POST['tr_id']) ? intval($_POST['tr_id']) : 0;
        $en_id = isset($_POST['en_id']) ? intval($_POST['en_id']) : 0;
        
        update_option('json_siralama_tr_post_id', $tr_id);
        update_option('json_siralama_en_post_id', $en_id);
        
        // Reset archive status when new IDs are entered
        update_option('json_siralama_is_archived', false);
        
        wp_send_json_success('Ayarlar başarıyla kaydedildi.');
    }

    public function handle_toggle_archive() {
        $this->check_security();
        
        $is_archived = get_option('json_siralama_is_archived');
        $new_status = !$is_archived;
        
        if ($new_status) {
            // Trigger automatic update before archiving
            $this->_do_content_update();
            
            // Create date-stamped backup (Y-d-m as requested)
            $backup_file = $this->plugin_path . 'all-' . date('Y-d-m') . '.json';
            copy($this->json_file, $backup_file);
        }
        
        update_option('json_siralama_is_archived', $new_status);
        
        $message = $new_status ? 'Eklenti arşivlendi (İçerik güncellendi ve yedeklendi). Artık manuel değişiklik yapılamaz.' : 'Arşiv kaldırıldı.';
        wp_send_json_success(['message' => $message, 'is_archived' => $new_status]);
    }

    public function handle_reset_data() {
        $this->check_security();
        
        if (!get_option('json_siralama_is_archived')) {
            wp_send_json_error('Verileri sıfırlamak için önce eklentiyi arşivlemeniz gerekmektedir.');
        }
        
        // Empty the JSON data
        $this->all_data = [];
        file_put_contents($this->json_file, json_encode($this->all_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        wp_send_json_success('Veriler başarıyla sıfırlandı. Yeni yıl için hazırsınız!');
    }
    
    public function admin_page() {
        // Properly enqueue WordPress media scripts
        wp_enqueue_media();
        
        // Enqueue jQuery UI for sortable
        wp_enqueue_script('jquery-ui-sortable');
        
        // Enqueue SweetAlert2
        wp_enqueue_script('sweetalert2', 'https://cdn.jsdelivr.net/npm/sweetalert2@11', array(), '11.0.0', true);
        
        // Enqueue jQuery UI Touch Punch for mobile sorting
        wp_enqueue_script('jquery-ui-touch-punch', 'https://cdnjs.cloudflare.com/ajax/libs/jqueryui-touch-punch/0.2.3/jquery.ui.touch-punch.min.js', array('jquery-ui-sortable'), '0.2.3', true);
        
        // Read the JSON file again to ensure we have the latest data
        $json_content = file_get_contents($this->json_file);
        $this->all_data = json_decode($json_content, true);
        
        $tr_post_id = get_option('json_siralama_tr_post_id');
        $en_post_id = get_option('json_siralama_en_post_id');
        $is_archived = get_option('json_siralama_is_archived');
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">Katılımcı Yönetimi</h1>
            
            <div class="card" style="max-width: 100%; margin-top: 20px; background: #fff; padding: 15px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                <h2 style="margin-top: 0;">Ayarlar & Arşiv</h2>
                <div style="display: flex; gap: 20px; align-items: flex-end; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 200px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Türkçe Post ID</label>
                        <input type="number" id="settings-tr-id" value="<?php echo esc_attr($tr_post_id); ?>" class="regular-text" style="width: 100%;">
                    </div>
                    <div style="flex: 1; min-width: 200px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">İngilizce Post ID</label>
                        <input type="number" id="settings-en-id" value="<?php echo esc_attr($en_post_id); ?>" class="regular-text" style="width: 100%;">
                    </div>
                    <div>
                        <button id="save-settings" class="button button-secondary">ID'leri Kaydet</button>
                    </div>
                    <div style="margin-left: auto; display: flex; align-items: center; gap: 10px;">
                        <span id="archive-status" style="font-weight: 600; color: <?php echo $is_archived ? '#d63638' : '#28a745'; ?>">
                            Durum: <?php echo $is_archived ? 'Arşivlendi' : 'Aktif'; ?>
                        </span>
                        <button id="toggle-archive" class="button <?php echo $is_archived ? 'button-primary' : ''; ?>" style="<?php echo $is_archived ? 'background: #28a745; border-color: #28a745;' : 'color: #d63638; border-color: #d63638;'; ?>">
                            <?php echo $is_archived ? 'Arşivi Kaldır' : 'Arşivle'; ?>
                        </button>
                        <?php if ($is_archived): ?>
                            <button id="reset-data" class="button" style="color: #d63638; border-color: #d63638; margin-left: 5px;">
                                <span class="dashicons dashicons-trash" style="vertical-align: middle;"></span> Verileri Sıfırla
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($is_archived): ?>
                    <p style="color: #d63638; margin-top: 10px; font-weight: 500;">
                        <span class="dashicons dashicons-warning" style="vertical-align: middle;"></span> 
                        Eklenti şu an arşiv modunda. WordPress içeriği güncellenemez. Yeni ID kaydedilince otomatik olarak aktifleşir.
                    </p>
                <?php endif; ?>
            </div>

            <!-- Fixed Save Order Button -->
            <button id="save-order" class="button button-primary" style="position: fixed; right: 20px; bottom: 20px; z-index: 1000; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">Sıralamayı Kaydet</button>
            
            <div class="card" style="max-width: 100%; margin-top: 20px; margin-bottom: 20px; background: #fff; padding: 15px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div class="language-selector">
                        <span style="margin-right: 10px; font-weight: 500;">Görüntüleme Dili:</span>
                        <a href="?page=json-siralama&lang=tr" class="button <?php echo $this->current_lang === 'tr' ? 'button-primary' : ''; ?>">Türkçe</a>
                        <a href="?page=json-siralama&lang=en" class="button <?php echo $this->current_lang === 'en' ? 'button-primary' : ''; ?>">İngilizce</a>
                    </div>
                    <div>
                        <span style="font-weight: 500;">Şu an görüntülenen:</span> 
                        <span style="font-weight: 600;"><?php echo $this->current_lang === 'tr' ? 'Türkçe' : 'İngilizce'; ?></span>
                    </div>
                </div>
                <p style="margin-bottom: 10px; color: #555;">Öğeleri sürükleyip bırakarak sıralayabilir veya düzenleyebilirsiniz. Düzenleme sırasında hem Türkçe hem İngilizce içeriği aynı anda güncelleyebilirsiniz.</p>
                <div style="text-align: right; display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <button id="update-content" class="button button-primary" style="background-color: <?php echo $is_archived ? '#999' : '#28a745'; ?>; border-color: <?php echo $is_archived ? '#999' : '#28a745'; ?>;" <?php echo $is_archived ? 'disabled' : ''; ?>>
                            <?php echo $is_archived ? 'Arşiv Modunda (Güncellenemez)' : 'WordPress İçeriğini Güncelle'; ?>
                        </button>
                        <div class="auto-sort-buttons" style="display: inline-block; margin-left: 10px;">
                            <button id="auto-sort-asc" class="button" title="A'dan Z'ye Sırala"><span class="dashicons dashicons-arrow-down-alt"></span> A-Z</button>
                            <button id="auto-sort-desc" class="button" title="Z'den A'ya Sırala"><span class="dashicons dashicons-arrow-up-alt"></span> Z-A</button>
                        </div>
                    </div>
                    <button id="add-new" class="button button-primary">Yeni Kayıt Ekle</button>
                </div>
            </div>
            
            <ul id="sortable-list" style="padding: 0; margin: 0; list-style: none;">
                <?php 
                foreach ($this->all_data as $name => $info): 
                    $title = isset($info['titles'][$this->current_lang]) ? $info['titles'][$this->current_lang] : '';
                    $img_url = wp_get_attachment_image_src($info['img_id'], 'thumbnail');
                    $img_url = $img_url ? $img_url[0] : '';
                ?>
                <li id="<?php echo urlencode($name); ?>" style="background: #fff; padding: 15px; margin-bottom: 10px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); display: flex; align-items: center;" data-name="<?php echo htmlspecialchars($name); ?>">
                    <div class="drag-handle" style="margin-right: 15px; color: #aaa; cursor: grab;">
                        <span class="dashicons dashicons-menu"></span>
                    </div>
                    <div style="flex-grow: 1; display: flex; align-items: center;">
                        <?php if ($img_url): ?>
                        <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo htmlspecialchars($name); ?>" style="width: 60px; height: 60px; object-fit: cover; margin-right: 15px;">
                        <?php endif; ?>
                        <div>
                            <div style="font-weight: 600;"><?php echo htmlspecialchars($name); ?></div>
                            <div style="font-size: 13px; color: #666;">
                                <span style="font-weight: 500;">IMG ID:</span> <?php echo htmlspecialchars($info['img_id']); ?>
                            </div>
                            <div style="font-size: 13px; color: #666;">
                                <span style="font-weight: 500;">Title:</span> <?php echo htmlspecialchars($title); ?>
                            </div>
                        </div>
                    </div>
                    <div style="display: flex; gap: 5px;">
                        <button class="edit-btn button button-secondary" 
                                data-name="<?php echo htmlspecialchars($name); ?>"
                                data-img="<?php echo htmlspecialchars($info['img_id']); ?>"
                                data-img-url="<?php echo esc_url($img_url); ?>"
                                data-tr-title="<?php echo htmlspecialchars(isset($info['titles']['tr']) ? $info['titles']['tr'] : ''); ?>"
                                data-en-title="<?php echo htmlspecialchars(isset($info['titles']['en']) ? $info['titles']['en'] : ''); ?>">
                            Düzenle
                        </button>
                        <button class="delete-btn button button-secondary" style="color: #d63638; border-color: #d63638;"
                                data-name="<?php echo htmlspecialchars($name); ?>">
                            Sil
                        </button>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
            
            <!-- Edit Modal -->
            <div id="edit-modal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.7); z-index: 9999;">
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: #fff; padding: 20px; border-radius: 3px; width: 90%; max-width: 500px;">
                    <h2 id="modal-title" style="margin-top: 0; border-bottom: 1px solid #eee; padding-bottom: 10px;">Düzenle</h2>
                    <form id="edit-form">
                        <input type="hidden" name="action" value="update" id="form-action">
                        <input type="hidden" name="old_name" id="old-name">
                        
                        <div style="margin-bottom: 15px;">
                            <label for="name" style="display: block; margin-bottom: 5px; font-weight: 500;">İsim</label>
                            <input type="text" id="name" name="name" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        </div>
                        
                        <div style="margin-bottom: 15px;">
                            <label for="img_id" style="display: block; margin-bottom: 5px; font-weight: 500;">Resim</label>
                            <div style="display: flex; align-items: center;">
                                <input type="text" id="img_id" name="img_id" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" readonly>
                                <button type="button" id="select-image" class="button button-secondary" style="margin-left: 10px;">Seç</button>
                            </div>
                            <div id="image-preview-container" style="margin-top: 10px;">
                                <img id="image-preview" style="max-width: 100px; max-height: 100px; display: none;" src="" alt="Resim Önizleme">
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 15px;">
                            <label for="tr_title" style="display: block; margin-bottom: 5px; font-weight: 500;">Türkçe Title</label>
                            <textarea id="tr_title" name="tr_title" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" rows="3"></textarea>
                        </div>
                        
                        <div style="margin-bottom: 15px;">
                            <label for="en_title" style="display: block; margin-bottom: 5px; font-weight: 500;">İngilizce Title</label>
                            <textarea id="en_title" name="en_title" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" rows="3"></textarea>
                        </div>
                        
                        <div style="text-align: right;">
                            <button type="button" id="cancel-edit" class="button button-secondary" style="margin-right: 10px;">İptal</button>
                            <button type="submit" class="button button-primary">Kaydet</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <script>
                jQuery(document).ready(function($) {
                    // Initialize jQuery UI Sortable
                    $("#sortable-list").sortable({
                        handle: '.drag-handle',
                        placeholder: 'sortable-placeholder',
                        opacity: 0.7
                    }).disableSelection();
                    
                    // Current language and nonce
                    const currentLang = '<?php echo $this->current_lang; ?>';
                    const securityNonce = '<?php echo wp_create_nonce("json_siralama_nonce"); ?>';
                    
                    // Helper for AJAX data with nonce
                    function getAjaxData(baseData) {
                        return $.extend({ nonce: securityNonce }, baseData);
                    }
                    
                    // Auto Sort Functionality
                    $('#auto-sort-asc').on('click', function() {
                        autoSort('asc');
                    });
                    
                    $('#auto-sort-desc').on('click', function() {
                        autoSort('desc');
                    });
                    
                    function autoSort(sortType) {
                        Swal.fire({
                            title: 'Otomatik Sıralama',
                            text: 'Kayıtları alfabetik olarak sıralamak istediğinizden emin misiniz?',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonColor: '#3085d6',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Evet, Sırala!',
                            cancelButtonText: 'İptal'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                // Show loading
                                Swal.fire({
                                    title: 'İşleniyor...',
                                    text: 'Veriler sıralanıyor, lütfen bekleyin.',
                                    allowOutsideClick: false,
                                    didOpen: () => {
                                        Swal.showLoading();
                                    }
                                });
                                
                                $.ajax({
                                    url: ajaxurl,
                                    type: 'POST',
                                    data: getAjaxData({
                                        action: 'json_siralama_auto_sort',
                                        sort_type: sortType
                                    }),
                                    success: function(response) {
                                        if (response.success) {
                                            Swal.fire({
                                                icon: 'success',
                                                title: 'Başarılı!',
                                                text: 'Veriler alfabetik olarak sıralandı!',
                                                confirmButtonColor: '#3085d6'
                                            }).then(() => {
                                                // Reload the page to reflect changes
                                                location.reload();
                                            });
                                        } else {
                                            Swal.fire({
                                                icon: 'error',
                                                title: 'Hata!',
                                                text: response.data || 'Sıralama sırasında bir hata oluştu!',
                                                confirmButtonColor: '#d33'
                                            });
                                        }
                                    },
                                    error: function() {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Hata!',
                                            text: 'Sıralama sırasında bir hata oluştu!',
                                            confirmButtonColor: '#d33'
                                        });
                                    }
                                });
                            }
                        });
                    }
                    
                    // Save Settings Functionality
                    $('#save-settings').on('click', function() {
                        const trId = $('#settings-tr-id').val();
                        const enId = $('#settings-en-id').val();
                        
                        if (!trId || !enId) {
                            Swal.fire('Hata!', 'Lütfen her iki ID\'yi de doldurun.', 'error');
                            return;
                        }
                        
                        $.ajax({
                            url: ajaxurl,
                            type: 'POST',
                            data: getAjaxData({
                                action: 'json_siralama_save_settings',
                                tr_id: trId,
                                en_id: enId
                            }),
                            success: function(response) {
                                if (response.success) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Başarılı!',
                                        text: response.data,
                                        confirmButtonColor: '#3085d6'
                                    }).then(() => {
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire('Hata!', response.data || 'Kaydedilemedi.', 'error');
                                }
                            }
                        });
                    });
                    
                    // Toggle Archive Functionality
                    $('#toggle-archive').on('click', function() {
                        const btn = $(this);
                        
                        Swal.fire({
                            title: 'Emin misiniz?',
                            text: 'Arşiv durumunu değiştirmek istediğinizden emin misiniz?',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonText: 'Evet',
                            cancelButtonText: 'İptal'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $.ajax({
                                    url: ajaxurl,
                                    type: 'POST',
                                    data: getAjaxData({
                                        action: 'json_siralama_toggle_archive'
                                    }),
                                    success: function(response) {
                                        if (response.success) {
                                            Swal.fire('Başarılı!', response.data.message, 'success').then(() => {
                                                location.reload();
                                            });
                                        }
                                    }
                                });
                            }
                        });
                    });
                    
                    // Reset Data Functionality
                    $('#reset-data').on('click', function() {
                        Swal.fire({
                            title: 'TÜM VERİLER SİLİNECEK!',
                            text: 'Gecen yılın verilerini yedeklediğinizden eminseniz sıfırlama yapabilirsiniz. Bu işlem geri alınamaz!',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#d33',
                            confirmButtonText: 'Evet, Her Şeyi Sil!',
                            cancelButtonText: 'İptal'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $.ajax({
                                    url: ajaxurl,
                                    type: 'POST',
                                    data: getAjaxData({
                                        action: 'json_siralama_reset_data'
                                    }),
                                    success: function(response) {
                                        if (response.success) {
                                            Swal.fire('Başarılı!', response.data, 'success').then(() => {
                                                location.reload();
                                            });
                                        } else {
                                            Swal.fire('Hata!', response.data, 'error');
                                        }
                                    }
                                });
                            }
                        });
                    });
                    
                    // Save order
                    $('#save-order').on('click', function() {
                        const items = $('#sortable-list li');
                        const order = items.map(function() {
                            return $(this).data('name');
                        }).get();
                        
                        $.ajax({
                            url: ajaxurl,
                            type: 'POST',
                            data: getAjaxData({
                                action: 'json_siralama_reorder',
                                order: JSON.stringify(order)
                            }),
                            success: function(response) {
                                if (response.success) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Başarılı!',
                                        text: 'Sıralama başarıyla kaydedildi!',
                                        confirmButtonColor: '#3085d6'
                                    });
                                }
                            },
                            error: function() {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Hata!',
                                    text: 'Sıralama kaydedilirken bir hata oluştu!',
                                    confirmButtonColor: '#d33'
                                });
                            }
                        });
                    });
                    
                    // Update WordPress Content
                    $('#update-content').on('click', function() {
                        Swal.fire({
                            title: 'WordPress İçeriğini Güncelle',
                            text: 'WordPress içeriğini güncellemek istediğinizden emin misiniz?',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonColor: '#28a745',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Evet, Güncelle!',
                            cancelButtonText: 'İptal'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                // Show loading
                                Swal.fire({
                                    title: 'İşleniyor...',
                                    text: 'İçerik güncelleniyor, lütfen bekleyin.',
                                    allowOutsideClick: false,
                                    didOpen: () => {
                                        Swal.showLoading();
                                    }
                                });
                                
                                $.ajax({
                                    url: ajaxurl,
                                    type: 'POST',
                                    data: getAjaxData({
                                        action: 'json_siralama_update_content'
                                    }),
                                    success: function(response) {
                                        if (response.success) {
                                            Swal.fire({
                                                icon: 'success',
                                                title: 'Başarılı!',
                                                text: 'WordPress içeriği başarıyla güncellendi!',
                                                confirmButtonColor: '#28a745'
                                            });
                                        } else {
                                            Swal.fire({
                                                icon: 'error',
                                                title: 'Hata!',
                                                text: response.data || 'İçerik güncellenirken bir hata oluştu!',
                                                confirmButtonColor: '#d33'
                                            });
                                        }
                                    },
                                    error: function() {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Hata!',
                                            text: 'İçerik güncellenirken bir hata oluştu!',
                                            confirmButtonColor: '#d33'
                                        });
                                    }
                                });
                            }
                        });
                    });
                    
                    // Delete functionality
                    $('.delete-btn').on('click', function() {
                        const name = $(this).data('name');
                        
                        Swal.fire({
                            title: 'Emin misiniz?',
                            text: `"${name}" kaydını silmek istediğinizden emin misiniz?`,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#d33',
                            cancelButtonColor: '#3085d6',
                            confirmButtonText: 'Evet, sil!',
                            cancelButtonText: 'İptal'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $.ajax({
                                    url: ajaxurl,
                                    type: 'POST',
                                    data: getAjaxData({
                                        action: 'json_siralama_delete',
                                        name: name
                                    }),
                                    success: function(response) {
                                        if (response.success) {
                                            Swal.fire({
                                                icon: 'success',
                                                title: 'Başarılı!',
                                                text: 'Kayıt başarıyla silindi!',
                                                confirmButtonColor: '#3085d6'
                                            }).then(() => {
                                                // Remove the item from the list
                                                $(`li[data-name="${name}"]`).fadeOut(300, function() {
                                                    $(this).remove();
                                                });
                                            });
                                        } else {
                                            Swal.fire({
                                                icon: 'error',
                                                title: 'Hata!',
                                                text: response.data || 'Kayıt silinirken bir hata oluştu!',
                                                confirmButtonColor: '#d33'
                                            });
                                        }
                                    },
                                    error: function() {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Hata!',
                                            text: 'Kayıt silinirken bir hata oluştu!',
                                            confirmButtonColor: '#d33'
                                        });
                                    }
                                });
                            }
                        });
                    });
                    
                    // WordPress Media Uploader
                    $('#select-image').on('click', function(e) {
                        e.preventDefault();
                        
                        // Create the media uploader
                        const mediaUploader = wp.media({
                            title: 'Resim Seç',
                            button: {
                                text: 'Resmi Kullan'
                            },
                            multiple: false
                        });
                        
                        // When a file is selected, grab the URL and set it as the text field's value
                        mediaUploader.on('select', function() {
                            const attachment = mediaUploader.state().get('selection').first().toJSON();
                            $('#img_id').val(attachment.id);
                            
                            // Show image preview
                            const imagePreview = $('#image-preview');
                            imagePreview.attr('src', attachment.url);
                            imagePreview.css('display', 'block');
                        });
                        
                        // Open the uploader dialog
                        mediaUploader.open();
                    });
                    
                    // Edit functionality
                    $('.edit-btn').on('click', function() {
                        const name = $(this).data('name');
                        const img = $(this).data('img');
                        const imgUrl = $(this).data('img-url');
                        const trTitle = $(this).data('tr-title');
                        const enTitle = $(this).data('en-title');
                        
                        $('#old-name').val(name);
                        $('#name').val(name);
                        $('#img_id').val(img);
                        $('#tr_title').val(trTitle);
                        $('#en_title').val(enTitle);
                        
                        // Show image preview if available
                        const imagePreview = $('#image-preview');
                        if (imgUrl) {
                            imagePreview.attr('src', imgUrl);
                            imagePreview.css('display', 'block');
                        } else {
                            imagePreview.css('display', 'none');
                        }
                        
                        $('#modal-title').text('Düzenle');
                        $('#form-action').val('json_siralama_update');
                        
                        $('#edit-modal').show();
                    });
                    
                    // Add new record functionality
                    $('#add-new').on('click', function() {
                        $('#old-name').val('');
                        $('#name').val('');
                        $('#img_id').val('');
                        $('#tr_title').val('');
                        $('#en_title').val('');
                        
                        // Hide image preview
                        $('#image-preview').css('display', 'none');
                        
                        $('#modal-title').text('Yeni Kayıt Ekle');
                        $('#form-action').val('json_siralama_add');
                        
                        $('#edit-modal').show();
                    });
                    
                    $('#cancel-edit').on('click', function() {
                        $('#edit-modal').hide();
                    });
                    
                    // Handle form submission with AJAX
                    $('#edit-form').on('submit', function(e) {
                        e.preventDefault();
                        
                        const formData = new FormData(this);
                        formData.append('nonce', securityNonce); // Add nonce to FormData
                        const action = formData.get('action');
                        
                        $.ajax({
                            url: ajaxurl,
                            type: 'POST',
                            data: formData,
                            processData: false,
                            contentType: false,
                            success: function(response) {
                                if (response.success) {
                                    $('#edit-modal').hide();
                                    
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Başarılı!',
                                        text: response.data.message,
                                        confirmButtonColor: '#3085d6'
                                    }).then(() => {
                                        // Reload the page to reflect changes
                                        window.location.href = '?page=json-siralama&lang=' + currentLang + '#' + encodeURIComponent(response.data.name);
                                        location.reload();
                                    });
                                }
                            },
                            error: function() {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Hata!',
                                    text: 'İşlem sırasında bir hata oluştu!',
                                    confirmButtonColor: '#d33'
                                });
                            }
                        });
                    });
                    
                    // Highlight item if hash is present
                    if (window.location.hash) {
                        const element = $(window.location.hash);
                        if (element.length) {
                            $('html, body').animate({
                                scrollTop: element.offset().top - 50
                            }, 500);
                            
                            element.css('background-color', '#fef9c3');
                            setTimeout(() => {
                                element.css('background-color', '#fff');
                                element.css('transition', 'background-color 1s ease');
                            }, 2000);
                        }
                    }
                });
            </script>
        </div>
        <?php
    }
}

// Initialize the plugin
$json_siralama_plugin = new JSON_Siralama_Plugin();
