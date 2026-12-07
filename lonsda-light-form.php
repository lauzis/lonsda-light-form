<?php
/**
 * Plugin Name: Lonsda Light Form
 * Plugin URI:  https://github.com/lauzis/lonsda-light-form
 * Description: Lightweight Carbon Fields form builder.
 * Version:     0.30.0
 * Author:      Aivars Lauzis
 * Text Domain: lonsda-light-form
 * Domain Path: /languages
 * License:     MIT
 * Requires PHP: 8.0
 */

if (!defined('ABSPATH')) {
    exit;
}

define('LLF_VERSION', '0.30.0');
define('LLF_DIR', plugin_dir_path(__FILE__));
define('LLF_URL', plugin_dir_url(__FILE__));
define('LLF_SLUG', 'lonsda-light-form');

$llf_autoload = LLF_DIR . 'vendor/autoload.php';

if (!file_exists($llf_autoload)) {
    add_action('admin_notices', static function (): void {
        echo '<div class="notice notice-error"><p><strong>Lonsda Light Form:</strong> run <code>composer install</code> in the plugin directory.</p></div>';
    });

    return;
}

require_once $llf_autoload;
// Required explicitly: Composer's files autoload runs only one copy of this
// package per request, so the version gate would never see the others.
require_once LLF_DIR . 'vendor/lauzis/wp-plugin-packages/bootstrap.php';

if (!defined('LLF_LOG_PATH')) {
    // Under uploads/, never inside the plugin directory: WordPress deletes and
    // re-extracts that folder on every update.
    $llf_uploads = wp_upload_dir();
    define('LLF_LOG_PATH', str_replace('\\', '/', $llf_uploads['basedir']) . '/lonsda-light-form-logs/');
    unset($llf_uploads);
}

add_action('after_setup_theme', static function (): void {
    if (class_exists('\Carbon_Fields\Carbon_Fields')) {
        \Carbon_Fields\Carbon_Fields::boot();
    }
});

// Carbon Fields fires this on init at priority 0, so it must be attached before
// init runs rather than from inside an init callback.
add_action('carbon_fields_register_fields', ['\LonsdaLightForm\Settings', 'register']);

// The Slack test button answers over admin-ajax, which never renders the
// settings page, so its endpoint is registered on every admin request.
if (is_admin()) {
    add_action('admin_init', static function (): void {
        $tester = \LonsdaLightForm\Logs::slackTester();

        if ($tester) {
            $tester->boot();
        }
    });
}

add_action('admin_menu', static function (): void {
    add_menu_page(
        __('Lonsda Forms', 'lonsda-light-form'),
        __('Lonsda Forms', 'lonsda-light-form'),
        'manage_options',
        LLF_SLUG,
        ['\LonsdaLightForm\Admin', 'render'],
        'dashicons-feedback',
        82
    );

    add_submenu_page(
        LLF_SLUG,
        __('Forms', 'lonsda-light-form'),
        __('Forms', 'lonsda-light-form'),
        'manage_options',
        LLF_SLUG,
        ['\LonsdaLightForm\Admin', 'render']
    );

    // No Add Form entry: the Forms page carries its own Add button, in the
    // place WordPress puts one on every other list screen. A second route to
    // the same screen only makes the menu longer.

    // The unread count in the menu, the way WordPress shows pending anything
    // else. Without it a stored entry is only found by going to look.
    $llf_unread = \LonsdaLightForm\Entries::countNew();
    $llf_label  = __('Entries', 'lonsda-light-form');

    add_submenu_page(
        LLF_SLUG,
        $llf_label,
        $llf_unread
            ? $llf_label . ' <span class="update-plugins count-' . $llf_unread . '"><span class="update-count">'
                . number_format_i18n($llf_unread) . '</span></span>'
            : $llf_label,
        'manage_options',
        LLF_SLUG . '-entries',
        ['\LonsdaLightForm\Admin', 'renderEntries']
    );

    add_submenu_page(
        LLF_SLUG,
        __('Translations', 'lonsda-light-form'),
        __('Translations', 'lonsda-light-form'),
        'manage_options',
        LLF_SLUG . '-translations',
        ['\LonsdaLightForm\Admin', 'renderTranslations']
    );

    add_submenu_page(
        LLF_SLUG,
        __('Self Tests', 'lonsda-light-form'),
        __('Self Tests', 'lonsda-light-form'),
        'manage_options',
        LLF_SLUG . '-tests',
        ['\LonsdaLightForm\Admin', 'renderTests']
    );

    // Only when there is something to read: logging off with nothing written
    // is a menu entry that leads to an empty page. It stays while old files
    // remain, since switching logging off is often exactly when somebody wants
    // to look at what it caught.
    if (\LonsdaLightForm\Logs::hasSomethingToShow()) {
        add_submenu_page(
            LLF_SLUG,
            __('Logs', 'lonsda-light-form'),
            __('Logs', 'lonsda-light-form'),
            'manage_options',
            LLF_SLUG . '-logs',
            ['\LonsdaLightForm\Admin', 'renderLogs']
        );
    }

    add_submenu_page(
        LLF_SLUG,
        __('Help', 'lonsda-light-form'),
        __('Help', 'lonsda-light-form'),
        'manage_options',
        LLF_SLUG . '-help',
        ['\LonsdaLightForm\Admin', 'renderHelp']
    );
}, 5);

add_action('init', ['\LonsdaLightForm\Admin', 'init']);
add_action('admin_init', ['\LonsdaLightForm\Admin', 'handleTranslationActions']);
add_action('admin_init', ['\LonsdaLightForm\Strings', 'registerForPolylangScreen']);
add_action('admin_init', ['\LonsdaLightForm\Admin', 'handleEntryActions']);
add_action('admin_post_llf_export', ['\LonsdaLightForm\Admin', 'handleExport']);
add_action('admin_post_llf_import', ['\LonsdaLightForm\Admin', 'handleImport']);
add_action('admin_post_llf_recaptcha_test', ['\LonsdaLightForm\Admin', 'handleRecaptchaTest']);
add_action('admin_post_llf_test_mail', ['\LonsdaLightForm\Admin', 'handleTestMail']);
add_action('admin_post_llf_clear_logs', ['\LonsdaLightForm\Admin', 'handleClearLogs']);
add_action('admin_enqueue_scripts', ['\LonsdaLightForm\Admin', 'enqueueSettings']);
add_action('admin_enqueue_scripts', ['\LonsdaLightForm\Admin', 'enqueueFormEditor']);
add_action('admin_enqueue_scripts', ['\LonsdaLightForm\Admin', 'enqueueTranslations']);
add_action('add_meta_boxes_' . \LonsdaLightForm\Forms::POST_TYPE, ['\LonsdaLightForm\Admin', 'registerPlaceholderBox']);

\LonsdaLightForm\Translations::init();
\LonsdaLightForm\MultilingualNotice::init();
\LonsdaLightForm\Entries::init();
\LonsdaLightForm\Notifications::init();
\LonsdaLightForm\AutoReply::init();
\LonsdaLightForm\Forms::init();
\LonsdaLightForm\FormBuilder::init();
\LonsdaLightForm\Submission::init();
\LonsdaLightForm\Shortcode::init();
\LonsdaLightForm\Block::init();
\LonsdaLightForm\Styles::init();

// Applied on every request, but the runner returns immediately once there is
// nothing outstanding.
// init 20, not plugins_loaded: Carbon Fields registers its fields on init at
// priority 0, and a migration that rebuilds form definitions has to be able to
// read them. Running earlier meant reading nothing and writing that back.
add_action('init', ['\LonsdaLightForm\Migrations', 'run'], 20);

// A fresh install has no data to migrate, so the table is created directly and
// the history is marked as already applied.
register_activation_hook(__FILE__, ['\LonsdaLightForm\Migrations', 'activate']);

add_action('plugins_loaded', static function (): void {
    load_plugin_textdomain('lonsda-light-form', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

// The plugin's version in the admin footer, beside WordPress's own — the first
// thing worth knowing about a page misbehaving is which version drew it.
add_action( 'admin_init', static function () {
    if ( ! class_exists( '\\Lauzis\\WpPackages\\Admin\\Footer' ) ) {
        return;
    }

    \Lauzis\WpPackages\Admin\Footer::show(
        'lonsda-light-form',
        array(
            'name'    => 'Lonsda Light Form',
            'version' => defined( 'LLF_VERSION' ) ? LLF_VERSION : '',
        'types'   => array( 'llf_form' ),
        )
    );
} );
