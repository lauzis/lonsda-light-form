<?php
/**
 * Entries list.
 */

defined('ABSPATH') || exit;

use LonsdaLightForm\Entries;

$llf_form_id  = isset($_GET['llf_form']) ? (int) $_GET['llf_form'] : 0;
$llf_status   = isset($_GET['llf_status']) ? sanitize_key(wp_unslash($_GET['llf_status'])) : '';
$llf_language = isset($_GET['llf_language']) ? sanitize_text_field(wp_unslash($_GET['llf_language'])) : '';
$llf_open     = isset($_GET['llf_entry']) ? (int) $_GET['llf_entry'] : 0;
$llf_page     = max(1, isset($_GET['paged']) ? (int) $_GET['paged'] : 1);
$llf_per_page = 25;

// Marked before anything is read back, so the badge and the unread count on
// this very page reflect the opening rather than lagging a request behind.
if ($llf_open > 0) {
    Entries::markViewed($llf_open);
}
$llf_total    = Entries::count($llf_form_id, $llf_status, $llf_language);
$llf_pages    = (int) ceil($llf_total / $llf_per_page);
$llf_rows     = Entries::all([
    'form_id'  => $llf_form_id,
    'status'   => $llf_status,
    'language' => $llf_language,
    'per_page' => $llf_per_page,
    'page'     => $llf_page,
    'orderby'  => isset($_GET['llf_orderby']) ? sanitize_key(wp_unslash($_GET['llf_orderby'])) : '',
    'order'    => isset($_GET['llf_order']) ? sanitize_key(wp_unslash($_GET['llf_order'])) : '',
]);
$llf_forms    = Entries::formsWithEntries();
$llf_base     = admin_url('admin.php?page=' . LLF_SLUG . '-entries');
$llf_args     = [
    'llf_form'     => $llf_form_id,
    'llf_status'   => $llf_status,
    'llf_language' => $llf_language,
];

// Carried on every link, so opening an entry or paging does not silently
// reset the order back to newest-first.
$llf_keep = $llf_args + [
    'llf_orderby' => isset($_GET['llf_orderby']) ? sanitize_key(wp_unslash($_GET['llf_orderby'])) : '',
    'llf_order'   => isset($_GET['llf_order']) ? sanitize_key(wp_unslash($_GET['llf_order'])) : '',
];
$llf_languages = Entries::languages();

$llf_orderby = isset($_GET['llf_orderby']) ? sanitize_key(wp_unslash($_GET['llf_orderby'])) : 'submitted_at';
$llf_order   = isset($_GET['llf_order']) && 'asc' === strtolower(wp_unslash($_GET['llf_order'])) ? 'asc' : 'desc';

if (!in_array($llf_orderby, Entries::SORTABLE, true)) {
    $llf_orderby = 'submitted_at';
}

/**
 * A sortable column header, in WordPress's own markup so it looks native.
 *
 * Clicking the current column flips the direction; clicking another starts it
 * descending, which for a date means newest first and for a name is at least
 * consistent.
 */
$llf_column = static function (string $column, string $label, string $width = '') use ($llf_base, $llf_args, $llf_orderby, $llf_order): string {
    if (!in_array($column, Entries::SORTABLE, true)) {
        return '<th' . ($width ? ' style="width:' . esc_attr($width) . ';"' : '') . '>' . esc_html($label) . '</th>';
    }

    $active = $llf_orderby === $column;
    $next   = ($active && 'desc' === $llf_order) ? 'asc' : 'desc';

    $url = add_query_arg(
        $llf_args + ['llf_orderby' => $column, 'llf_order' => $next],
        $llf_base
    );

    return sprintf(
        '<th scope="col" class="manage-column sortable %1$s%2$s"%3$s><a href="%4$s"><span>%5$s</span><span class="sorting-indicator"></span></a></th>',
        $active ? $llf_order : $next,
        $active ? ' sorted' : '',
        $width ? ' style="width:' . esc_attr($width) . ';"' : '',
        esc_url($url),
        esc_html($label)
    );
};
?>
<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e('Entries', 'lonsda-light-form'); ?></h1>

    <?php if ($llf_total) : ?>
        <a class="page-title-action"
           href="<?php echo esc_url(wp_nonce_url($llf_base . '&llf_action=csv&llf_form=' . $llf_form_id, 'llf-entries')); ?>">
            <?php esc_html_e('Download CSV', 'lonsda-light-form'); ?>
        </a>
    <?php endif; ?>
    <hr class="wp-header-end">

    <?php if (!empty($_GET['llf_done'])) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Entry deleted.', 'lonsda-light-form'); ?></p></div>
    <?php endif; ?>

    <?php if (isset($_GET['llf_deleted'])) : ?>
        <div class="notice notice-success is-dismissible"><p>
            <?php
            $llf_deleted = (int) $_GET['llf_deleted'];
            printf(
                /* translators: %d: number of deleted entries */
                esc_html(_n('%d entry deleted.', '%d entries deleted.', $llf_deleted, 'lonsda-light-form')),
                $llf_deleted
            );
            ?>
        </p></div>
    <?php endif; ?>

    <?php if ($llf_forms) : ?>
        <form method="get" style="margin:12px 0;">
            <input type="hidden" name="page" value="<?php echo esc_attr(LLF_SLUG . '-entries'); ?>">
            <select name="llf_form">
                <option value="0"><?php esc_html_e('All forms', 'lonsda-light-form'); ?></option>
                <?php foreach ($llf_forms as $llf_id => $llf_label) : ?>
                    <option value="<?php echo esc_attr($llf_id); ?>" <?php selected($llf_id, $llf_form_id); ?>>
                        <?php echo esc_html($llf_label); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if ($llf_languages) : ?>
                <select name="llf_language">
                    <option value=""><?php esc_html_e('Any language', 'lonsda-light-form'); ?></option>
                    <?php foreach ($llf_languages as $llf_code => $llf_label) : ?>
                        <option value="<?php echo esc_attr($llf_code); ?>" <?php selected($llf_code, $llf_language); ?>>
                            <?php echo esc_html($llf_label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <select name="llf_status">
                <option value=""><?php esc_html_e('Any status', 'lonsda-light-form'); ?></option>
                <option value="<?php echo esc_attr(Entries::STATUS_NEW); ?>" <?php selected(Entries::STATUS_NEW, $llf_status); ?>>
                    <?php
                    printf(
                        /* translators: %d: number of unread entries */
                        esc_html__('New (%d)', 'lonsda-light-form'),
                        Entries::countNew($llf_form_id)
                    );
                    ?>
                </option>
                <option value="<?php echo esc_attr(Entries::STATUS_VIEWED); ?>" <?php selected(Entries::STATUS_VIEWED, $llf_status); ?>>
                    <?php esc_html_e('Viewed', 'lonsda-light-form'); ?>
                </option>
            </select>
            <?php submit_button(__('Filter', 'lonsda-light-form'), 'secondary', '', false); ?>
        </form>
    <?php endif; ?>

    <?php if (!$llf_rows) : ?>
        <p>
            <?php if ($llf_form_id) : ?>
                <em><?php esc_html_e('No entries for that form yet.', 'lonsda-light-form'); ?></em>
            <?php else : ?>
                <em><?php esc_html_e('No entries yet. They appear here once a form is submitted, as long as the form is set to keep them — see the Notifications tab when editing a form.', 'lonsda-light-form'); ?></em>
            <?php endif; ?>
        </p>
    <?php else : ?>
        <p class="description">
            <?php
            printf(
                /* translators: %d: number of entries */
                esc_html(_n('%d entry.', '%d entries.', $llf_total, 'lonsda-light-form')),
                (int) $llf_total
            );
            ?>
        </p>

        <?php // Posted back to this page; Admin::handleEntryActions() deletes the ticked rows. ?>
        <form method="post" action="<?php echo esc_url(add_query_arg($llf_keep, $llf_base)); ?>" class="llf-entries-form">
        <?php wp_nonce_field('llf-entries'); ?>
        <input type="hidden" name="llf_action" value="bulk_delete">

        <?php
        // Built twice, above and below the table, as WordPress's own lists.
        $llf_bulk = static function (string $which): void {
            ?>
            <div class="tablenav <?php echo esc_attr($which); ?>">
                <div class="alignleft actions bulkactions">
                    <button type="submit" class="button action llf-bulk-delete" disabled
                            onclick="return confirm('<?php echo esc_js(__('Delete the selected entries? This cannot be undone.', 'lonsda-light-form')); ?>');">
                        <?php esc_html_e('Delete selected', 'lonsda-light-form'); ?>
                    </button>
                </div>
                <br class="clear">
            </div>
            <?php
        };
        $llf_bulk('top');
        ?>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <td class="manage-column column-cb check-column">
                        <input type="checkbox" class="llf-check-all" aria-label="<?php esc_attr_e('Select all', 'lonsda-light-form'); ?>">
                    </td>
                    <?php
                    // Summary is not sortable: it is assembled from the stored
                    // answers at render time and does not exist as a column.
                    echo $llf_column('id', __('ID', 'lonsda-light-form'), '70px');
                    echo $llf_column('status', __('Status', 'lonsda-light-form'), '90px');
                    echo $llf_column('form_title', __('Form', 'lonsda-light-form'), '20%');
                    echo $llf_column('language', __('Language', 'lonsda-light-form'), '90px');
                    echo $llf_column('submitted_at', __('Submitted (UTC)', 'lonsda-light-form'), '150px');
                    echo $llf_column('ip', __('IP address', 'lonsda-light-form'), '130px');
                    ?>
                    <th><?php esc_html_e('Summary', 'lonsda-light-form'); ?></th>
                    <th style="width:150px;"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($llf_rows as $llf_row) : ?>
                    <?php
                    $llf_entry   = Entries::decode($llf_row);
                    $llf_summary = [];

                    foreach ($llf_entry['fields'] as $llf_field) {
                        $llf_value = $llf_field['value'];

                        if ('checkbox' === $llf_field['type']) {
                            $llf_value = $llf_value
                                ? __('Yes', 'lonsda-light-form')
                                : __('No', 'lonsda-light-form');
                        }

                        $llf_value = trim((string) $llf_value);

                        if ('' !== $llf_value) {
                            $llf_summary[] = $llf_field['label'] . ': ' . $llf_value;
                        }
                    }

                    $llf_is_open = $llf_open === $llf_entry['id'];
                    $llf_is_new  = Entries::STATUS_NEW === $llf_entry['status'];
                    ?>
                    <tr<?php echo $llf_is_new ? ' class="llf-entry--new"' : ''; ?>>
                        <th scope="row" class="check-column">
                            <input type="checkbox" name="llf_entries[]" class="llf-check" value="<?php echo esc_attr((string) $llf_entry['id']); ?>"
                                   aria-label="<?php echo esc_attr(sprintf(/* translators: %d: entry id */ __('Select entry %d', 'lonsda-light-form'), $llf_entry['id'])); ?>">
                        </th>
                        <td><?php echo esc_html((string) $llf_entry['id']); ?></td>
                        <td>
                            <?php if ($llf_is_new) : ?>
                                <span class="llf-badge llf-badge--new"><?php esc_html_e('New', 'lonsda-light-form'); ?></span>
                            <?php else : ?>
                                <span class="llf-badge"><?php esc_html_e('Viewed', 'lonsda-light-form'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html($llf_entry['form_title']); ?></td>
                        <td>
                            <?php if ('' === $llf_entry['language']) : ?>
                                <span style="color:#999;">&mdash;</span>
                            <?php else : ?>
                                <?php // The locale as a tooltip: the column stays narrow, but the ?>
                                <?php // full form is there for anyone who needs to tell en_US from en_GB. ?>
                                <code title="<?php echo esc_attr($llf_entry['locale'] ?: $llf_entry['language']); ?>">
                                    <?php echo esc_html($llf_entry['language']); ?>
                                </code>
                            <?php endif; ?>
                        </td>
                        <td><code><?php echo esc_html($llf_entry['submitted_at']); ?></code></td>
                        <td>
                            <?php if ('' === $llf_entry['ip']) : ?>
                                <span style="color:#999;">&mdash;</span>
                            <?php else : ?>
                                <code><?php echo esc_html($llf_entry['ip']); ?></code>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html(wp_trim_words(implode(' · ', $llf_summary), 18)); ?></td>
                        <td>
                            <a class="button button-small"
                               href="<?php echo esc_url($llf_is_open ? add_query_arg($llf_keep, $llf_base) : add_query_arg($llf_keep + ['llf_entry' => $llf_entry['id']], $llf_base)); ?>">
                                <?php echo $llf_is_open ? esc_html__('Hide', 'lonsda-light-form') : esc_html__('View', 'lonsda-light-form'); ?>
                            </a>
                            <?php if (!$llf_is_new) : ?>
                                <?php // For a row opened by mistake, so it can go back on the pile. ?>
                                <a class="button button-small"
                                   href="<?php echo esc_url(wp_nonce_url(add_query_arg($llf_keep + ['llf_action' => 'unread', 'llf_entry' => $llf_entry['id']], $llf_base), 'llf-entries')); ?>">
                                    <?php esc_html_e('Mark unread', 'lonsda-light-form'); ?>
                                </a>
                            <?php endif; ?>
                            <a class="button button-small"
                               href="<?php echo esc_url(wp_nonce_url(add_query_arg($llf_keep + ['llf_action' => 'delete', 'llf_entry' => $llf_entry['id']], $llf_base), 'llf-entries')); ?>"
                               onclick="return confirm('<?php echo esc_js(__('Delete this entry? This cannot be undone.', 'lonsda-light-form')); ?>');">
                                <?php esc_html_e('Delete', 'lonsda-light-form'); ?>
                            </a>
                        </td>
                    </tr>
                    <?php if ($llf_is_open) : ?>
                        <tr>
                            <td colspan="9" style="background:#fbfbfb;">
                                <table class="widefat striped" style="margin:8px 0;">
                                    <tbody>
                                        <?php foreach ($llf_entry['fields'] as $llf_field) : ?>
                                            <tr>
                                                <th style="width:220px;"><?php echo esc_html($llf_field['label']); ?></th>
                                                <td>
                                                    <?php if ('checkbox' === $llf_field['type']) : ?>
                                                        <?php echo $llf_field['value'] ? esc_html__('Yes', 'lonsda-light-form') : esc_html__('No', 'lonsda-light-form'); ?>
                                                    <?php elseif ('' === trim((string) $llf_field['value'])) : ?>
                                                        <span style="color:#999;"><?php esc_html_e('(not answered)', 'lonsda-light-form'); ?></span>
                                                    <?php else : ?>
                                                        <?php echo nl2br(esc_html((string) $llf_field['value'])); ?>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr>
                                            <th><?php esc_html_e('Page', 'lonsda-light-form'); ?></th>
                                            <td>
                                                <?php if ($llf_entry['post_id']) : ?>
                                                    <a href="<?php echo esc_url((string) get_permalink($llf_entry['post_id'])); ?>">
                                                        <?php echo esc_html(get_the_title($llf_entry['post_id']) ?: (string) $llf_entry['post_id']); ?>
                                                    </a>
                                                <?php else : ?>
                                                    <span style="color:#999;">&mdash;</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th><?php esc_html_e('Language', 'lonsda-light-form'); ?></th>
                                            <td>
                                                <code><?php echo esc_html($llf_entry['language'] ?: '—'); ?></code>
                                                <?php if (!empty($llf_entry['locale']) && $llf_entry['locale'] !== $llf_entry['language']) : ?>
                                                    <span class="description"><?php echo esc_html($llf_entry['locale']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th><?php esc_html_e('IP address', 'lonsda-light-form'); ?></th>
                                            <td><code><?php echo esc_html($llf_entry['ip'] ?: '—'); ?></code></td>
                                        </tr>
                                        <tr>
                                            <th><?php esc_html_e('User agent', 'lonsda-light-form'); ?></th>
                                            <td style="word-break:break-all;"><?php echo esc_html($llf_entry['user_agent'] ?: '—'); ?></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php $llf_bulk('bottom'); ?>
        </form>

        <script>
            // The button is live only with a row ticked; the header box ticks the page.
            (function () {
                var form = document.querySelector('.llf-entries-form');
                if (!form) { return; }
                var all = form.querySelector('.llf-check-all');
                var boxes = form.querySelectorAll('.llf-check');
                var buttons = form.querySelectorAll('.llf-bulk-delete');
                function update() {
                    var n = form.querySelectorAll('.llf-check:checked').length;
                    buttons.forEach(function (b) { b.disabled = n === 0; });
                    all.checked = n > 0 && n === boxes.length;
                    all.indeterminate = n > 0 && n < boxes.length;
                }
                all.addEventListener('change', function () {
                    boxes.forEach(function (b) { b.checked = all.checked; });
                    update();
                });
                boxes.forEach(function (b) { b.addEventListener('change', update); });
                // WordPress's own list script ticks rows (shift-click, the header
                // box) without a change event: look again after every click.
                form.addEventListener('click', function () { setTimeout(update, 0); });
                update();
            })();
        </script>

        <?php if ($llf_pages > 1) : ?>
            <div class="tablenav"><div class="tablenav-pages">
                <?php
                echo paginate_links([
                    'base'      => add_query_arg('paged', '%#%', add_query_arg($llf_keep, $llf_base)),
                    'format'    => '',
                    'current'   => $llf_page,
                    'total'     => $llf_pages,
                    'prev_text' => '&laquo;',
                    'next_text' => '&raquo;',
                ]);
                ?>
            </div></div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
    .llf-badge { display:inline-block; padding:2px 8px; border-radius:9px; font-size:11px; background:#f0f0f1; color:#50575e; }
    .llf-badge--new { background:#d63638; color:#fff; font-weight:600; }
    .llf-entry--new td { font-weight:600; }
</style>
