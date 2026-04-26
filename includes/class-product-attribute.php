<?php

namespace J2G\ProductBadge;

class ProductAttribute
{
	/**
	 * @var string
	 */
	private $optionName = 'j2g_product_badges';

	/**
	 * @var string
	 */
	private $metaKey = '_j2g_product_badge_id';

	/**
	 * Constructor
	 */
	public function __construct()
	{
		add_filter('woocommerce_product_data_tabs', array($this, 'addBadgeTab'));
		add_action('woocommerce_product_data_panels', array($this, 'renderBadgePanel'));
		add_action('woocommerce_process_product_meta', array($this, 'saveBadge'));
	}

	/**
	 * @param array<string, mixed> $tabs
	 *
	 * @return array<string, mixed>
	 */
	public function addBadgeTab(array $tabs): array
	{
		$tabs['j2g_product_badge'] = array(
			'label' => __('Badge', 'j2g-product-badge'),
			'target' => 'j2g_product_badge_data',
			'class' => array('show_if_simple', 'show_if_variable', 'show_if_grouped', 'show_if_external'),
			'priority' => 100,
		);

		return $tabs;
	}

	/**
	 * @return void
	 */
	public function renderBadgePanel(): void
	{
		global $post;

		if (! $post || ! isset($post->ID)) {
			return;
		}

		$savedBadgeId = get_post_meta((int) $post->ID, $this->metaKey, true);
		$badges = $this->getBadges();

		$options = array('' => __('No badge', 'j2g-product-badge'));
		foreach ($badges as $badge) {
			if (! isset($badge['id']) || ! isset($badge['name'])) {
				continue;
			}

			$label = $badge['name'];
			if (! empty($badge['text'])) {
				$label .= ' (' . $badge['text'] . ')';
			}

			$options[$badge['id']] = $label;
		}

		echo '<div id="j2g_product_badge_data" class="panel woocommerce_options_panel hidden">';

		woocommerce_wp_select(
			array(
				'id' => 'j2g_product_badge_id',
				'label' => __('Badge', 'j2g-product-badge'),
				'description' => __('Select a badge to be associated with this product.', 'j2g-product-badge'),
				'desc_tip' => true,
				'value' => is_string($savedBadgeId) ? $savedBadgeId : '',
				'options' => $options,
			)
		);

		echo '</div>';
	}

	/**
	 * @return void
	 */
	public function saveBadge(int $postId): void
	{
		if (! isset($_POST['j2g_product_badge_id'])) {
			delete_post_meta($postId, $this->metaKey);
			return;
		}

		$badgeId = sanitize_text_field(wp_unslash($_POST['j2g_product_badge_id']));
		if ($badgeId === '' || ! ctype_digit($badgeId)) {
			delete_post_meta($postId, $this->metaKey);
			return;
		}

		if (! $this->badgeExists($badgeId)) {
			delete_post_meta($postId, $this->metaKey);
			return;
		}

		update_post_meta($postId, $this->metaKey, $badgeId);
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
	 * @return bool
	 */
	private function badgeExists(string $badgeId): bool
	{
		$badgeIdInt = (int) $badgeId;

		foreach ($this->getBadges() as $badge) {
			if (isset($badge['id']) && (int) $badge['id'] === $badgeIdInt) {
				return true;
			}
		}

		return false;
	}
}
