<?php

namespace J2G\ProductBadge;

class Product
{
	/**
	 * @var array<int, array<string, string>>
	 */
	private static $loadedBadgeData = array();

	/**
	 * @var array<int, array<string, string>>|null
	 */
	private static $badgeMap = null;

	/**
	 * @var string
	 */
	private $metaKey = '_j2g_product_badge_id';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
	}

	/**
	 * @param \WC_Product $product
	 *
	 * @return array<string, string>
	 */
	public static function getProductBadge(\WC_Product $product): array
	{
		$productId = (int) $product->get_id();

		if (isset(self::$loadedBadgeData[$productId])) {
			return self::$loadedBadgeData[$productId];
		}

		$badgeId = (string) get_post_meta($productId, '_j2g_product_badge_id', true);
		if ($badgeId === '' || ! ctype_digit($badgeId)) {
			self::$loadedBadgeData[$productId] = array();
			return self::$loadedBadgeData[$productId];
		}

		self::$loadedBadgeData[$productId] = self::getBadgeFromMap((int) $badgeId);
		return self::$loadedBadgeData[$productId];
	}

	/**
	 * @param int $badgeId
	 *
	 * @return array<string, string>
	 */
	private static function getBadgeFromMap(int $badgeId): array
	{
		$map = self::getBadgeMap();

		if (! isset($map[$badgeId])) {
			return array();
		}

		return $map[$badgeId];
	}

	/**
	 * @return array<int, array<string, string>>
	 */
	private static function getBadgeMap(): array
	{
		if (is_array(self::$badgeMap)) {
			return self::$badgeMap;
		}

		$map = array();
		$badges = get_option('j2g_product_badges', array());

		if (! is_array($badges)) {
			self::$badgeMap = $map;
			return self::$badgeMap;
		}

		foreach ($badges as $badge) {
			if (! is_array($badge) || ! isset($badge['id'])) {
				continue;
			}

			$id = (string) $badge['id'];
			if (! ctype_digit($id)) {
				continue;
			}

			$map[(int) $id] = $badge;
		}

		self::$badgeMap = $map;
		return self::$badgeMap;
	}
}