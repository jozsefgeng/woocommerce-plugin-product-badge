<?php
/**
 * Admin View: Product Badge List
 *
 * @package J2GProductBadge\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<?php if (! current_user_can('manage_woocommerce')) {
        wp_die(esc_html__('You do not have permission to access this page.', 'j2g-product-badge'));
    }
?>
<?php $badges = $this->getBadges();

    $isEditMode = false;
    $editBadge = array();

    if (
        isset($_GET['action'])
        && $_GET['action'] === 'edit_product_badge'
        && isset($_GET['product_badge_id'])
        && ctype_digit((string) $_GET['product_badge_id'])
    ) {
        $editBadgeId = (int) sanitize_text_field(wp_unslash($_GET['product_badge_id']));

        foreach ($badges as $badge) {
            if (isset($badge['id']) && (int) $badge['id'] === $editBadgeId) {
                $editBadge = $badge;
                $isEditMode = true;
                break;
            }
        }
    }

    $formAction = $isEditMode ? 'update' : 'create';
    $formNonceAction = $isEditMode ? 'j2g_update_product_badge' : 'j2g_create_product_badge';
    $formTitle = $isEditMode ? __('Edit Badge', 'j2g-product-badge') : __('Add New Badge', 'j2g-product-badge');
    $submitLabel = $isEditMode ? __('Update Badge', 'j2g-product-badge') : __('Add New Badge', 'j2g-product-badge');

    $formBadgeId = isset($editBadge['id']) ? (string) $editBadge['id'] : '';
    $formName = isset($editBadge['name']) ? (string) $editBadge['name'] : '';
    $formText = isset($editBadge['text']) ? (string) $editBadge['text'] : '';
    $formSlug = isset($editBadge['slug']) ? (string) $editBadge['slug'] : '';
    $formHexColor = isset($editBadge['hex_color']) ? (string) $editBadge['hex_color'] : '';
    $formDescription = isset($editBadge['description']) ? (string) $editBadge['description'] : '';

    usort(
        $badges,
        static function (array $a, array $b): int {
            return strcasecmp($a['name'] ?? '', $b['name'] ?? '');
        }
    );
?>
<div class="wrap">
    <h1><?php echo esc_html__('Badges', 'j2g-product-badge'); ?></h1>
    <?php $this->renderAdminNotices(); ?>
    
    <div id="col-container" class="wp-clearfix">
        <div id="col-left">
            <div class="col-wrap">
                <div class="form-wrap">
                    <h2><?php echo esc_html($formTitle); ?></h2>
                    <form method="post" action="<?php echo esc_url($this->getPageUrl()); ?>">
                        <?php wp_nonce_field($formNonceAction, 'j2g_product_badge_nonce'); ?>
                        <input type="hidden" name="j2g_product_badge_action" value="<?php echo esc_attr($formAction); ?>">
                        <?php if ($isEditMode) : ?>
                            <input type="hidden" name="product_badge_id" value="<?php echo esc_attr($formBadgeId); ?>">
                        <?php endif; ?>

                        <div class="form-field form-required term-name-wrap">
                            <label for="product_badge_name"><?php echo esc_html__('Name', 'j2g-product-badge'); ?></label>
                            <input name="product_badge_name" id="product_badge_name" type="text" value="<?php echo esc_attr($formName); ?>" size="40" aria-required="true">
                        </div>

                        <div class="form-field term-text-wrap">
                            <label for="product_badge_text"><?php echo esc_html__('Text', 'j2g-product-badge'); ?></label>
                            <input name="product_badge_text" id="product_badge_text" type="text" value="<?php echo esc_attr($formText); ?>" size="40">
                            <p><?php echo esc_html__('Short text displayed inside the badge.', 'j2g-product-badge'); ?></p>
                        </div>

                        <div class="form-field term-slug-wrap">
                            <label for="product_badge_slug"><?php echo esc_html__('Slug', 'j2g-product-badge'); ?></label>
                            <input name="product_badge_slug" id="product_badge_slug" type="text" value="<?php echo esc_attr($formSlug); ?>" size="40">
                            <p><?php echo esc_html__('The “slug” is the URL-friendly version of the name.', 'j2g-product-badge'); ?></p>
                        </div>

                        <div class="form-field term-hex-color-wrap">
                            <label for="product_badge_hex_color"><?php echo esc_html__('Hex Color', 'j2g-product-badge'); ?></label>
                            <input name="product_badge_hex_color" id="product_badge_hex_color" type="text" value="<?php echo esc_attr($formHexColor); ?>" size="40" placeholder="#FFFFFF">
                            <p><?php echo esc_html__('Use #RGB or #RRGGBB format.', 'j2g-product-badge'); ?></p>
                        </div>

                        <div class="form-field term-description-wrap">
                            <label for="product_badge_description"><?php echo esc_html__('Description', 'j2g-product-badge'); ?></label>
                            <textarea name="product_badge_description" id="product_badge_description" rows="5" cols="40"><?php echo esc_textarea($formDescription); ?></textarea>
                            <p><?php echo esc_html__('The description is not prominent by default; however, some themes may show it.', 'j2g-product-badge'); ?></p>
                        </div>

                        <?php submit_button($submitLabel); ?>
                        <?php if ($isEditMode) : ?>
                            <a class="button" href="<?php echo esc_url($this->getPageUrl()); ?>"><?php echo esc_html__('Cancel', 'j2g-product-badge'); ?></a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div id="col-right">
            <div class="col-wrap">
                <h2><?php echo esc_html__('Badges', 'j2g-product-badge'); ?></h2>
                <table class="wp-list-table widefat fixed striped table-view-list tags">
                    <thead>
                        <tr>
                            <th scope="col" class="manage-column column-name column-primary"><?php echo esc_html__('Name', 'j2g-product-badge'); ?></th>
                            <th scope="col" class="manage-column"><?php echo esc_html__('Text', 'j2g-product-badge'); ?></th>
                            <th scope="col" class="manage-column"><?php echo esc_html__('Slug', 'j2g-product-badge'); ?></th>
                            <th scope="col" class="manage-column"><?php echo esc_html__('Hex Color', 'j2g-product-badge'); ?></th>
                            <th scope="col" class="manage-column"><?php echo esc_html__('Description', 'j2g-product-badge'); ?></th>
                        </tr>
                    </thead>
                    <tbody>

                        <?php if (empty($badges)) : ?>
                            <tr class="no-items"><td class="colspanchange" colspan="5"><?php echo esc_html__('No badges found.', 'j2g-product-badge'); ?>
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($badges as $badge) : ?>
                                <?php
                                    $badgeId = isset($badge['id']) ? $badge['id'] : '';
                                    $name = isset($badge['name']) ? $badge['name'] : '';
                                    $text = isset($badge['text']) ? $badge['text'] : '';
                                    $slug = isset($badge['slug']) ? $badge['slug'] : '';
                                    $hexColor = isset($badge['hex_color']) ? $badge['hex_color'] : '';
                                    $description = isset($badge['description']) ? $badge['description'] : '';

                                    $deleteUrl = wp_nonce_url(
                                        add_query_arg(
                                            array(
                                                'post_type' => 'product',
                                                'page' => $this->menuSlug,
                                                'action' => 'delete_product_badge',
                                                'product_badge_id' => $badgeId,
                                            ),
                                            admin_url('edit.php')
                                        ),
                                        'j2g_delete_product_badge_' . $badgeId
                                    );

                                    $editUrl = add_query_arg(
                                        array(
                                            'post_type' => 'product',
                                            'page' => $this->menuSlug,
                                            'action' => 'edit_product_badge',
                                            'product_badge_id' => $badgeId,
                                        ),
                                        admin_url('edit.php')
                                    );
                                ?>

                                <tr>
                                    <td class="name column-name has-row-actions column-primary">
                                        <strong><?php echo esc_html($name); ?></strong>
                                        <div class="row-actions">
                                            <span class="edit">
                                                <a href="<?php echo esc_url($editUrl); ?>"><?php echo esc_html__('Edit', 'j2g-product-badge'); ?></a> |
                                            </span>
                                            <span class="delete">
                                                <a href="<?php echo esc_url($deleteUrl); ?>" onclick="return confirm('<?php echo esc_js(__('Delete this badge?', 'j2g-product-badge')); ?>');">
                                                    <?php echo esc_html__('Delete', 'j2g-product-badge'); ?>
                                                </a>
                                            </span>
                                        </div>
                                    </td>
                                    <td><?php echo esc_html($text); ?></td>
                                    <td><?php echo esc_html($slug); ?></td>
                                    <td>
                                        <?php if ($hexColor !== '') : ?>
                                            <span style="display:inline-block;width:14px;height:14px;border:1px solid #ccd0d4;background:<?php echo esc_attr($hexColor); ?>;vertical-align:middle;margin-right:6px;"></span>
                                        <?php endif; ?>
                                        <?php echo esc_html($hexColor); ?>
                                    </td>
                                    <td><?php echo esc_html($description); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>