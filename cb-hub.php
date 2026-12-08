<?php
/**
 * Plugin Name: CB Hub
 * Description: Lists, installs and updates the shop's own plugins from their GitHub releases, and links their admin pages under one CB menu.
 * Version: 0.1.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Update URI: https://github.com/adirkuhn/cb-hub
 * Text Domain: cb-hub
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/autoload.php';

add_action('plugins_loaded', static fn() => \CbHub\WordPress\Plugin::boot());
