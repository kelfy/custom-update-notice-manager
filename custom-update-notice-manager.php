<?php
/**
 * Plugin Name: Custom Update Notice Manager
 * Description: Allows administrators to hide update notifications and checks for specific plugins.
 * Version: 1.0
 * Author: Kelvin Lai
 */

if (!defined('ABSPATH')) exit;

class UpdateNoticeManager {

    public function __construct() {
        add_action('admin_menu', [$this, 'add_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        
        // Filter the update transient to remove specific plugins
        add_filter('site_transient_update_plugins', [$this, 'remove_update_notifications']);
    }

    public function add_settings_page() {
        add_options_page(
            'Plugin Update Manager',
            'Update Manager',
            'manage_options',
            'update-notice-manager',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings() {
        register_setting('update_manager_group', 'hidden_updates');
    }

    public function render_settings_page() {
        $all_plugins = get_plugins();
        $hidden_updates = get_option('hidden_updates', []);
        ?>
        <div class="wrap">
            <h1>Plugin Update Notification Manager</h1>
            <p>Select the plugins you want to hide update notifications for:</p>
            <form method="post" action="options.php">
                <?php settings_fields('update_manager_group'); ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th style="width: 50px;">Hide?</th>
                            <th>Plugin Name</th>
                            <th>Current Version</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_plugins as $file => $data): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="hidden_updates[]" value="<?php echo esc_attr($file); ?>" 
                                        <?php checked(in_array($file, (array)$hidden_updates)); ?>>
                                </td>
                                <td><strong><?php echo esc_html($data['Name']); ?></strong></td>
                                <td><?php echo esc_html($data['Version']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * This removes the plugin from the update check response.
     * WordPress won't know there is an update available.
     */
    public function remove_update_notifications($value) {
        if (!isset($value->response) || !is_object($value)) {
            return $value;
        }

        $hidden_updates = get_option('hidden_updates', []);
        
        if (!empty($hidden_updates)) {
            foreach ($hidden_updates as $plugin_path) {
                if (isset($value->response[$plugin_path])) {
                    unset($value->response[$plugin_path]);
                }
            }
        }
        
        return $value;
    }
}

new UpdateNoticeManager();