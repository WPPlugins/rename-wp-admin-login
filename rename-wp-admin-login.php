<?php
/**
 * Plugin Name:       Rename wp-admin login
 * Plugin URI:        https://wordpress.org/plugins/rename-wp-admin-login/
 * Description:       Rename wp-admin login URL to your own URL. Example: http://www.example.com/secure-login. You just need to go to your WordPress admin menu and under Settings click on "Permalinks" and change your URL under "Rename wp-admin login" area.
 * Version:           1.1.0
 * Requires at least: 5.0
 * Requires PHP:      5.6
 * Author:            Nuno Sarmento
 * Author URI:        https://nuno-sarmento.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rename-wp-admin-login
 * Domain Path:       /languages
 *
 * Copyright 2022-2026 Nuno Sarmento.
 *
 * Uses some code from Rename wp-login.php by Ella van Durpe
 * (https://wordpress.org/plugins/rename-wp-login/).
 *
 * @package RenameWPAdminLogin
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'NS_Rename_WP_Admin_Login_Version' ) ) {
	define( 'NS_Rename_WP_Admin_Login_Version', '1.1.0' );
}
if ( ! defined( 'NS_Rename_WP_Admin_Login_Name' ) ) {
	define( 'NS_Rename_WP_Admin_Login_Name', 'Rename wp-admin login' );
}
if ( ! defined( 'NS_Rename_WP_Admin_Login_File' ) ) {
	define( 'NS_Rename_WP_Admin_Login_File', __FILE__ );
}
if ( ! defined( 'NS_Rename_WP_Admin_Login_Path' ) ) {
	define( 'NS_Rename_WP_Admin_Login_Path', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'NS_Rename_WP_Admin_Login_Base_Uri' ) ) {
	define( 'NS_Rename_WP_Admin_Login_Base_Uri', plugin_dir_url( __FILE__ ) );
}

require_once NS_Rename_WP_Admin_Login_Path . 'includes/class-rename-wp-admin-login.php';
