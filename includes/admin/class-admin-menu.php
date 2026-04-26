<?php

namespace J2G\ProductBadge;

class AdminMenu
{
    /**
     * @var string
     */
    private $optionName = 'j2g_product_badges';

    /**
     * @var string
     */
    private $menuSlug = 'j2g-product-badge';

    /**
     * Constructor
     */
    public function __construct()
    {
        add_action('admin_menu', array($this, 'registerAdminMenu'));
        add_action('admin_init', array($this, 'handleAdminActions'));
    }

    /**
     * @return void
     */
    public function registerAdminMenu(): void
    {
        add_submenu_page(
            'edit.php?post_type=product',
            __('Product Badge', 'j2g-product-badge'),
            __('Badges', 'j2g-product-badge'),
            'manage_woocommerce',
            $this->menuSlug,
            array($this, 'renderBadgeAdminPage')
        );
    }

    /**
     * Process create/update/delete actions from the Badge admin page.
     *
     * @return void
     */
    public function handleAdminActions(): void
    {
        if (! is_admin()) {
            return;
        }

        if (! isset($_GET['page']) || $_GET['page'] !== $this->menuSlug) {
            return;
        }

        if (! current_user_can('manage_woocommerce')) {
            return;
        }

        if (isset($_POST['j2g_product_badge_action']) && $_POST['j2g_product_badge_action'] === 'create') {
            $this->createBadge();
            return;
        }

        if (isset($_POST['j2g_product_badge_action']) && $_POST['j2g_product_badge_action'] === 'update') {
            $this->updateBadge();
            return;
        }

        if (isset($_GET['action']) && $_GET['action'] === 'delete_product_badge' && isset($_GET['product_badge_id'])) {
            $this->deleteBadge(sanitize_text_field(wp_unslash($_GET['product_badge_id'])));
        }
    }

    /**
     * @return void
     */
    private function createBadge(): void
    {
        check_admin_referer('j2g_create_product_badge', 'j2g_product_badge_nonce');

        $name = isset($_POST['product_badge_name']) ? sanitize_text_field(wp_unslash($_POST['product_badge_name'])) : '';
        $text = isset($_POST['product_badge_text']) ? sanitize_text_field(wp_unslash($_POST['product_badge_text'])) : '';
        $slugInput = isset($_POST['product_badge_slug']) ? sanitize_text_field(wp_unslash($_POST['product_badge_slug'])) : '';
        $hexColor = isset($_POST['product_badge_hex_color']) ? sanitize_text_field(wp_unslash($_POST['product_badge_hex_color'])) : '';
        $description = isset($_POST['product_badge_description']) ? sanitize_textarea_field(wp_unslash($_POST['product_badge_description'])) : '';

        if ($name === '') {
            $this->redirectWithMessage('name_required');
        }

        $slug = sanitize_title($slugInput !== '' ? $slugInput : $name);
        if ($slug === '') {
            $this->redirectWithMessage('invalid_slug');
        }

        if ($hexColor !== '' && ! preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $hexColor)) {
            $this->redirectWithMessage('invalid_color');
        }

        $badges = $this->getBadges();

        foreach ($badges as $badge) {
            if (isset($badge['slug']) && $badge['slug'] === $slug) {
                $this->redirectWithMessage('slug_exists');
            }
        }

        $badges[] = array(
            'id' => $this->getNextBadgeId($badges),
            'name' => $name,
            'text' => $text,
            'slug' => $slug,
            'hex_color' => $hexColor,
            'description' => $description,
        );

        $this->saveBadges($badges);
        $this->redirectWithMessage('created');
    }

    /**
     * @return void
     */
    private function updateBadge(): void
    {
        check_admin_referer('j2g_update_product_badge', 'j2g_product_badge_nonce');

        $badgeId = isset($_POST['product_badge_id']) ? sanitize_text_field(wp_unslash($_POST['product_badge_id'])) : '';
        if (! ctype_digit($badgeId)) {
            $this->redirectWithMessage('not_found');
        }

        $badgeIdInt = (int) $badgeId;

        $name = isset($_POST['product_badge_name']) ? sanitize_text_field(wp_unslash($_POST['product_badge_name'])) : '';
        $text = isset($_POST['product_badge_text']) ? sanitize_text_field(wp_unslash($_POST['product_badge_text'])) : '';
        $slugInput = isset($_POST['product_badge_slug']) ? sanitize_text_field(wp_unslash($_POST['product_badge_slug'])) : '';
        $hexColor = isset($_POST['product_badge_hex_color']) ? sanitize_text_field(wp_unslash($_POST['product_badge_hex_color'])) : '';
        $description = isset($_POST['product_badge_description']) ? sanitize_textarea_field(wp_unslash($_POST['product_badge_description'])) : '';

        if ($name === '') {
            $this->redirectWithMessage('name_required');
        }

        $slug = sanitize_title($slugInput !== '' ? $slugInput : $name);
        if ($slug === '') {
            $this->redirectWithMessage('invalid_slug');
        }

        if ($hexColor !== '' && ! preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $hexColor)) {
            $this->redirectWithMessage('invalid_color');
        }

        $badges = $this->getBadges();
        $found = false;

        foreach ($badges as $badge) {
            if (
                isset($badge['slug'])
                && $badge['slug'] === $slug
                && isset($badge['id'])
                && (int) $badge['id'] !== $badgeIdInt
            ) {
                $this->redirectWithMessage('slug_exists');
            }
        }

        foreach ($badges as $index => $badge) {
            if (! isset($badge['id']) || (int) $badge['id'] !== $badgeIdInt) {
                continue;
            }

            $badges[$index] = array(
                'id' => $badgeIdInt,
                'name' => $name,
                'text' => $text,
                'slug' => $slug,
                'hex_color' => $hexColor,
                'description' => $description,
            );
            $found = true;
            break;
        }

        if (! $found) {
            $this->redirectWithMessage('not_found');
        }

        $this->saveBadges($badges);
        $this->redirectWithMessage('updated');
    }

    /**
     * @param string $badgeId
     *
     * @return void
     */
    private function deleteBadge(string $badgeId): void
    {
        if (! ctype_digit($badgeId)) {
            $this->redirectWithMessage('not_found');
        }

        check_admin_referer('j2g_delete_product_badge_' . $badgeId);

        $badgeIdInt = (int) $badgeId;

        $badges = $this->getBadges();
        $filtered = array();
        $deleted = false;

        foreach ($badges as $badge) {
            if (isset($badge['id']) && (int) $badge['id'] === $badgeIdInt) {
                $deleted = true;
                continue;
            }
            $filtered[] = $badge;
        }

        if ($deleted) {
            $this->saveBadges($filtered);
            $this->redirectWithMessage('deleted');
        }

        $this->redirectWithMessage('not_found');
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function getBadges(): array
    {
        $badges = get_option($this->optionName, array());

        if (! is_array($badges)) {
            return array();
        }

        return array_values($badges);
    }

    /**
     * @param array<int, array<string, string>> $badges
     *
     * @return void
     */
    private function saveBadges(array $badges): void
    {
        update_option($this->optionName, $badges, false);
    }

    /**
     * @param array<int, array<string, string>> $badges
     *
     * @return int
     */
    private function getNextBadgeId(array $badges): int
    {
        $maxId = 0;

        foreach ($badges as $badge) {
            if (! isset($badge['id'])) {
                continue;
            }

            if (! is_int($badge['id']) && ! ctype_digit((string) $badge['id'])) {
                continue;
            }

            $numericId = (int) $badge['id'];
            if ($numericId > $maxId) {
                $maxId = $numericId;
            }
        }

        return $maxId + 1;
    }

    /**
     * @param string $message
     *
     * @return void
     */
    private function redirectWithMessage(string $message): void
    {
        $url = add_query_arg(
            array(
                'post_type' => 'product',
                'page' => $this->menuSlug,
                'j2g_product_badge_message' => $message,
            ),
            admin_url('edit.php')
        );

        wp_safe_redirect($url);
        exit;
    }

    /**
     * @return string
     */
    private function getPageUrl(): string
    {
        return add_query_arg(
            array(
                'post_type' => 'product',
                'page' => $this->menuSlug,
            ),
            admin_url('edit.php')
        );
    }

    /**
     * @return void
     */
    private function renderAdminNotices(): void
    {
        if (! isset($_GET['j2g_product_badge_message'])) {
            return;
        }

        $message = sanitize_text_field(wp_unslash($_GET['j2g_product_badge_message']));
        $messages = array(
            'created' => array('success', __('Badge created.', 'j2g-product-badge')),
            'updated' => array('success', __('Badge updated.', 'j2g-product-badge')),
            'deleted' => array('success', __('Badge deleted.', 'j2g-product-badge')),
            'name_required' => array('error', __('Name is required.', 'j2g-product-badge')),
            'invalid_slug' => array('error', __('Slug is invalid.', 'j2g-product-badge')),
            'invalid_color' => array('error', __('Hex Color must be in #RGB or #RRGGBB format.', 'j2g-product-badge')),
            'slug_exists' => array('error', __('Slug already exists. Please choose another one.', 'j2g-product-badge')),
            'not_found' => array('error', __('Badge not found.', 'j2g-product-badge')),
        );

        if (! isset($messages[$message])) {
            return;
        }

        $type = $messages[$message][0];
        $text = $messages[$message][1];

        echo '<div class="notice notice-' . esc_attr($type) . ' is-dismissible"><p>' . esc_html($text) . '</p></div>';
    }

    /**
     * @return void
     */
    public function renderBadgeAdminPage(): void
    {
        $this->renderAdminNotices();
        $badges = $this->getBadges();

        include J2GPBP()->getPluginPath('includes/admin/views/html-admin-page-product-badge.php');
    }

}