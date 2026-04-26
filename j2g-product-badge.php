<?php

namespace J2GProductBadge;

/*
 * Plugin Name: Product Badge
 * Description: Plugin for product badges in WooCommerce
 * Version: 1.0.0
 * Author: Jozsef Geng<dev@jozsefgeng.com>
 */
if (!class_exists('J2GProductBadgePlugin')) {
    define('J2G_PRODUCT_BADGE_PLUGIN_FILE', __FILE__);

    require(plugin_dir_path(__FILE__) . 'plugin.php');
}