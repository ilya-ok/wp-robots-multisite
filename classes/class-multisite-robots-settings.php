<?php
/**
 * Класс для управления настройками плагина
 */
class Multisite_Robots_Settings {
    private static $instance = null;

    /**
     * Получение экземпляра класса (Singleton)
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Приватный конструктор
     */
    private function __construct() {
        // Добавляем страницу настроек в зависимости от типа установки
        if (is_multisite()) {
            add_action('network_admin_menu', [$this, 'add_network_settings_page']);
            add_action('network_admin_edit_update_multisite_robots_settings', [$this, 'save_network_settings']);
        } else {
            add_action('admin_menu', [$this, 'add_settings_page']);
        }
        add_action('admin_init', [$this, 'register_settings']);
    }

    /**
     * Добавление страницы настроек для сети
     */
    public function add_network_settings_page() {
        add_menu_page(
            'Настройки Robots.txt',
            'Robots.txt',
            'manage_network_options',
            'multisite-robots-settings',
            [$this, 'render_network_settings_page'],
            'dashicons-admin-tools'
        );
    }

    /**
     * Добавление страницы настроек для одиночного сайта
     */
    public function add_settings_page() {
        add_options_page(
            'Настройки Robots.txt',
            'Robots.txt',
            'manage_options',
            'multisite-robots-settings',
            [$this, 'render_settings_page']
        );
    }

    /**
     * Регистрация настроек
     */
    public function register_settings() {
        register_setting('multisite_robots_settings', 'multisite_robots_common_rules', ['sanitize_callback' => [$this, 'sanitize_textarea']]);
        register_setting('multisite_robots_settings', 'multisite_robots_site_rules', ['sanitize_callback' => [$this, 'sanitize_site_rules']]);
        register_setting('multisite_robots_settings', 'multisite_robots_disable_yoast', ['sanitize_callback' => 'absint']);
    }

    /**
     * Санитизация текстового поля
     */
    public function sanitize_textarea($input) {
        return sanitize_textarea_field($input);
    }

    /**
     * Санитизация правил для сайтов
     */
    public function sanitize_site_rules($input) {
        $sanitized = [];
        if (is_array($input)) {
            foreach ($input as $blog_id => $rules) {
                $sanitized[$blog_id] = sanitize_textarea_field($rules);
            }
        }
        return $sanitized;
    }

    /**
     * Отображение страницы настроек для сети
     */
    public function render_network_settings_page() {
        if (!current_user_can('manage_network_options')) {
            wp_die('Доступ запрещен.');
        }
        ?>
        <div class="wrap">
            <h1>Настройки Robots.txt</h1>
            <form method="post" action="edit.php?action=update_multisite_robots_settings">
                <?php
                settings_fields('multisite_robots_settings');
                wp_nonce_field('multisite_robots_nonce', 'multisite_robots_nonce_field');
                $common_rules = get_site_option('multisite_robots_common_rules', '');
                $site_rules = get_site_option('multisite_robots_site_rules', []);
                ?>
                <h2>Интеграция с плагинами</h2>
                <?php $disable_yoast = get_site_option('multisite_robots_disable_yoast', 0); ?>
                <p>
                    <label>
                        <input type="checkbox" name="multisite_robots_disable_yoast" value="1" <?php checked(1, $disable_yoast); ?>>
                        Отключить блок Yoast SEO (<code># START YOAST BLOCK ... # END YOAST BLOCK</code>) на всех сайтах
                    </label>
                </p>

                <h2>Общие правила для всей сети</h2>
                <textarea name="multisite_robots_common_rules" rows="10" cols="50" class="large-text"><?php echo esc_textarea($common_rules); ?></textarea>
                <p class="description">Введите общие правила для всех сайтов сети (например, User-agent: *).</p>

                <h2>Индивидуальные правила для сайтов</h2>
                <?php
                $sites = get_sites();
                foreach ($sites as $site) {
                    switch_to_blog($site->blog_id);
                    $site_name = get_bloginfo('name');
                    $site_rules_value = isset($site_rules[$site->blog_id]) ? $site_rules[$site->blog_id] : '';
                    ?>
                    <h3><?php echo esc_html($site_name); ?> (ID: <?php echo $site->blog_id; ?>)</h3>
                    <textarea name="multisite_robots_site_rules[<?php echo $site->blog_id; ?>]" rows="5" cols="50" class="large-text"><?php echo esc_textarea($site_rules_value); ?></textarea>
                    <p class="description">Введите правила для сайта, включая Host и Sitemap (например, Host: example.com\nSitemap: https://example.com/sitemap.xml).</p>
                    <?php
                    restore_current_blog();
                }
                submit_button('Сохранить настройки');
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Отображение страницы настроек для одиночного сайта
     */
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            wp_die('Доступ запрещен.');
        }
        ?>
        <div class="wrap">
            <h1>Настройки Robots.txt</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('multisite_robots_settings');
                $common_rules = get_option('multisite_robots_common_rules', '');
                $site_rules = get_option('multisite_robots_site_rules', []);
                $site_rules_value = isset($site_rules[1]) ? $site_rules[1] : '';
                ?>
                <h2>Интеграция с плагинами</h2>
                <?php $disable_yoast = get_option('multisite_robots_disable_yoast', 0); ?>
                <p>
                    <label>
                        <input type="checkbox" name="multisite_robots_disable_yoast" value="1" <?php checked(1, $disable_yoast); ?>>
                        Отключить блок Yoast SEO (<code># START YOAST BLOCK ... # END YOAST BLOCK</code>)
                    </label>
                </p>

                <h2>Правила для сайта</h2>
                <textarea name="multisite_robots_site_rules[1]" rows="10" cols="50" class="large-text"><?php echo esc_textarea($site_rules_value); ?></textarea>
                <p class="description">Введите правила для сайта, включая Host и Sitemap (например, Host: example.com\nSitemap: https://example.com/sitemap.xml).</p>
                <?php submit_button('Сохранить настройки'); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Сохранение настроек для сети
     */
    public function save_network_settings() {
        check_admin_referer('multisite_robots_nonce', 'multisite_robots_nonce_field');
        if (!current_user_can('manage_network_options')) {
            wp_die('Доступ запрещен.');
        }

        update_site_option('multisite_robots_disable_yoast', !empty($_POST['multisite_robots_disable_yoast']) ? 1 : 0);

        if (isset($_POST['multisite_robots_common_rules'])) {
            update_site_option('multisite_robots_common_rules', sanitize_textarea_field($_POST['multisite_robots_common_rules']));
        }
        if (isset($_POST['multisite_robots_site_rules'])) {
            $site_rules = [];
            foreach ($_POST['multisite_robots_site_rules'] as $blog_id => $rules) {
                $site_rules[$blog_id] = sanitize_textarea_field($rules);
            }
            update_site_option('multisite_robots_site_rules', $site_rules);
        }

        wp_redirect(network_admin_url('admin.php?page=multisite-robots-settings&updated=true'));
        exit;
    }
}
?>