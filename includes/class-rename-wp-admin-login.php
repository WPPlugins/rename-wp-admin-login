<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Rename_WP_Admin_Login' ) ) {

	/**
	 * Moves the login page to a custom address and hides the default one.
	 */
	class Rename_WP_Admin_Login {

		/**
		 * Whether the current request asked for the default login address.
		 *
		 * @var bool
		 */
		private $wp_login_php = false;

		/**
		 * Whether the current request submits the password of a protected post.
		 *
		 * @var bool
		 */
		private $post_password = false;

		/**
		 * Returns the plugin basename, as WordPress uses it in hook names.
		 *
		 * @return string
		 */
		private function rwalplugindir() {
			return plugin_basename( NS_Rename_WP_Admin_Login_File );
		}

		/**
		 * Tells whether the permalink structure ends with a slash.
		 *
		 * @return bool
		 */
		private function use_trailing_slashes() {
			return '/' === substr( get_option( 'permalink_structure' ), -1, 1 );
		}

		/**
		 * Adds or removes the trailing slash to match the permalink structure.
		 *
		 * @param string $string URL or path.
		 * @return string
		 */
		private function user_trailingslashit( $string ) {
			return $this->use_trailing_slashes() ? trailingslashit( $string ) : untrailingslashit( $string );
		}

		/**
		 * Loads the theme for a hidden address, so that it answers with the normal 404 page.
		 *
		 * @return void
		 */
		private function wp_template_loader() {
			global $pagenow;

			$pagenow = 'index.php';

			if ( ! defined( 'WP_USE_THEMES' ) ) {
				define( 'WP_USE_THEMES', true );
			}

			wp();

			if ( isset( $_SERVER['REQUEST_URI'] ) && $_SERVER['REQUEST_URI'] === $this->user_trailingslashit( str_repeat( '-/', 10 ) ) ) {
				$_SERVER['REQUEST_URI'] = $this->user_trailingslashit( '/wp-login-php/' );
			}

			require_once ABSPATH . WPINC . '/template-loader.php';

			die;
		}

		/**
		 * Registers the hooks.
		 */
		public function __construct() {
			global $wp_version;

			if ( version_compare( $wp_version, '5.0', '<' ) ) {
				add_action( 'admin_notices', array( $this, 'admin_notices_incompatible' ) );
				add_action( 'network_admin_notices', array( $this, 'admin_notices_incompatible' ) );
				return;
			}
			register_activation_hook( NS_Rename_WP_Admin_Login_File, array( $this, 'activate' ) );
			add_action( 'init', array( $this, 'load_textdomain' ) );
			add_action( 'init', array( $this, 'block_signup' ), 11 );
			add_action( 'admin_init', array( $this, 'activation_redirect' ), 1 );
			add_action( 'admin_init', array( $this, 'admin_init' ) );
			add_action( 'admin_notices', array( $this, 'admin_notices' ) );
			add_action( 'network_admin_notices', array( $this, 'admin_notices' ) );
			if ( is_multisite() && ! function_exists( 'is_plugin_active_for_network' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			add_filter( 'plugin_action_links_' . $this->rwalplugindir(), array( $this, 'plugin_action_links' ) );
			if ( is_multisite() && is_plugin_active_for_network( $this->rwalplugindir() ) ) {
				add_filter( 'network_admin_plugin_action_links_' . $this->rwalplugindir(), array( $this, 'plugin_action_links' ) );
				add_action( 'wpmu_options', array( $this, 'wpmu_options' ) );
				add_action( 'update_wpmu_options', array( $this, 'update_wpmu_options' ) );
			}
			add_action( 'plugins_loaded', array( $this, 'plugins_loaded' ), 1 );
			add_action( 'wp_loaded', array( $this, 'wp_loaded' ) );
			add_filter( 'login_url', array( $this, 'login_url' ), PHP_INT_MAX, 3 );
			add_filter( 'site_url', array( $this, 'site_url' ), 10, 4 );
			add_filter( 'network_site_url', array( $this, 'network_site_url' ), 10, 3 );
			add_filter( 'wp_redirect', array( $this, 'wp_redirect' ), 10, 2 );
			add_filter( 'site_option_welcome_email', array( $this, 'welcome_email' ) );
			remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );
		}

		/**
		 * Returns the login slug: the site's own, the network default or "login".
		 *
		 * @return string
		 */
		private function rwal_new_login_slug() {
			$slug = get_option( 'rwal_page' );

			if ( ! $slug && is_multisite() && is_plugin_active_for_network( $this->rwalplugindir() ) ) {
				$slug = get_site_option( 'rwal_page', 'login' );
			}

			return $slug ? (string) $slug : 'login';
		}

		/**
		 * Returns the full address of the login page.
		 *
		 * @param string|null $scheme URL scheme.
		 * @return string
		 */
		public function rwal_new_login_url( $scheme = null ) {
			if ( get_option( 'permalink_structure' ) ) {
				return $this->user_trailingslashit( home_url( '/', $scheme ) . $this->rwal_new_login_slug() );
			} else {
				return home_url( '/', $scheme ) . '?' . $this->rwal_new_login_slug();
			}
		}

		/**
		 * Asks for a WordPress update when the installed version is too old.
		 *
		 * @return void
		 */
		public function admin_notices_incompatible() {
			/* translators: %s: plugin name. */
			echo '<div class="error"><p>' . sprintf( esc_html__( 'Please upgrade to the latest version of WordPress to activate %s.', 'rename-wp-admin-login' ), '<strong>' . esc_html__( 'Rename wp-admin login', 'rename-wp-admin-login' ) . '</strong>' ) . '</p></div>';
		}

		/**
		 * Loads the bundled translations.
		 *
		 * @return void
		 */
		public function load_textdomain() {
			// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- The plugin ships its own translations.
			load_plugin_textdomain( 'rename-wp-admin-login', false, dirname( $this->rwalplugindir() ) . '/languages' );
		}

		/**
		 * Closes the multisite sign-up pages on single sites.
		 *
		 * @return void
		 */
		public function block_signup() {
			$uri = $this->request_uri();

			if ( ! is_multisite() && ( false !== strpos( $uri, 'wp-signup' ) || false !== strpos( $uri, 'wp-activate' ) ) ) {
				wp_die( esc_html__( 'This feature is not enabled.', 'rename-wp-admin-login' ) );
			}
		}

		/**
		 * Runs on activation.
		 *
		 * @return void
		 */
		public function activate() {
			add_option( 'rwal_redirect', '1' );
			delete_option( 'rwal_admin' );
		}

		/**
		 * Shows the login address settings once, right after activation.
		 *
		 * @return void
		 */
		public function activation_redirect() {
			if ( ! get_option( 'rwal_redirect' ) || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
				return;
			}

			delete_option( 'rwal_redirect' );

			// Never interrupt a bulk activation or a form being saved.
			// phpcs:ignore WordPress.Security.NonceVerification -- Only checks which screen was requested.
			if ( isset( $_GET['activate-multi'] ) || ! empty( $_POST ) ) {
				return;
			}

			if ( is_multisite() && is_super_admin() && is_plugin_active_for_network( $this->rwalplugindir() ) ) {
				$redirect = network_admin_url( 'settings.php#rwal-page-input' );
			} else {
				$redirect = admin_url( 'options-permalink.php#rwal-page-input' );
			}

			wp_safe_redirect( $redirect );
			exit;
		}

		/**
		 * Adds the default login address to the network settings.
		 *
		 * @return void
		 */
		public function wpmu_options() {
			?>
			<h3><?php esc_html_e( 'Rename wp-admin login', 'rename-wp-admin-login' ); ?></h3>
			<p><?php esc_html_e( 'This option allows you to set a networkwide default, which can be overridden by individual sites. Simply go to to the site’s permalink settings to change the url.', 'rename-wp-admin-login' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="rwal-page-input"><?php esc_html_e( 'Networkwide default', 'rename-wp-admin-login' ); ?></label></th>
					<td><input id="rwal-page-input" type="text" name="rwal_page" value="<?php echo esc_attr( get_site_option( 'rwal_page', 'login' ) ); ?>"></td>
				</tr>
			</table>
			<?php
		}

		/**
		 * Reads and checks the login slug sent with a settings form.
		 *
		 * The caller must have checked the nonce and the user's capability.
		 *
		 * @return string Valid slug, or an empty string.
		 */
		private function submitted_slug() {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked by both callers.
			$slug = isset( $_POST['rwal_page'] ) && is_string( $_POST['rwal_page'] ) ? sanitize_title_with_dashes( wp_unslash( $_POST['rwal_page'] ) ) : '';

			if ( false !== strpos( $slug, 'wp-login' ) || in_array( $slug, $this->forbidden_slugs(), true ) ) {
				return '';
			}

			return $slug;
		}

		/**
		 * Saves the network default.
		 *
		 * @return void
		 */
		public function update_wpmu_options() {
			if ( ! current_user_can( 'manage_network_options' ) ) {
				return;
			}

			check_admin_referer( 'siteoptions' );

			$rwal_page = $this->submitted_slug();

			if ( '' !== $rwal_page ) {
				update_site_option( 'rwal_page', $rwal_page );
			}
		}

		/**
		 * Adds the fields to Settings > Permalinks and saves them.
		 *
		 * @return void
		 */
		public function admin_init() {
			add_settings_section(
				'rename-wp-admin-login-section',
				__( 'Rename wp-admin login', 'rename-wp-admin-login' ),
				array( $this, 'rwal_section_desc' ),
				'permalink'
			);

			add_settings_field(
				'rwal-page',
				esc_html__( 'Login URL', 'rename-wp-admin-login' ),
				array( $this, 'rwal_page_input' ),
				'permalink',
				'rename-wp-admin-login-section',
				array( 'label_for' => 'rwal-page-input' )
			);

			// Add redirect field
			add_settings_field(
				'rwal_redirect_field',
				esc_html__( 'Redirect URL', 'rename-wp-admin-login' ),
				array( $this, 'rwal_redirect_func' ),
				'permalink',
				'rename-wp-admin-login-section',
				array( 'label_for' => 'rwal_redirect_field' )
			);


			// WordPress saves this screen itself, without the Settings API, so the fields are saved here.
			$nonce = isset( $_POST['_wpnonce'] ) && is_string( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

			if ( ! isset( $_POST['permalink_structure'] ) || ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $nonce, 'update-permalink' ) ) {
				return;
			}

			if ( isset( $_POST['rwal_redirect_field'] ) && is_string( $_POST['rwal_redirect_field'] ) ) {
				update_option( 'rwal_redirect_field', sanitize_title_with_dashes( wp_unslash( $_POST['rwal_redirect_field'] ) ) );
			}

			$rwal_page = $this->submitted_slug();

			if ( '' === $rwal_page ) {
				return;
			}

			if ( is_multisite() && get_site_option( 'rwal_page', 'login' ) === $rwal_page ) {
				delete_option( 'rwal_page' );
			} else {
				update_option( 'rwal_page', $rwal_page );
			}
		}

		/**
		 * Prints the introduction of the settings section.
		 *
		 * @return void
		 */
		public function rwal_section_desc() {
			if ( is_multisite() && is_super_admin() && is_plugin_active_for_network( $this->rwalplugindir() ) ) {
				/* translators: %s: link to the network settings. */
				echo '<p>' . sprintf( esc_html__( 'To set a networkwide default, go to %s.', 'rename-wp-admin-login' ), '<a href="' . esc_url( network_admin_url( 'settings.php#rwal-page-input' ) ) . '">' . esc_html__( 'Network Settings', 'rename-wp-admin-login' ) . '</a>' ) . '</p>';
			}
		}

		/**
		 * Prints the redirect field.
		 *
		 * @return void
		 */
		public function rwal_redirect_func() {
			echo '<code>' . esc_html( trailingslashit( home_url() ) ) . '</code> <input type="text" value="' . esc_attr( get_option( 'rwal_redirect_field' ) ) . '" name="rwal_redirect_field" id="rwal_redirect_field" class="regular-text" /> <code>/</code>';
			echo '<p class="description"><strong>' . esc_html__( 'If you leave the above field empty the plugin will add a redirect to the website homepage.', 'rename-wp-admin-login' ) . '</strong></p>';
		}

		/**
		 * Prints the login address field.
		 *
		 * @return void
		 */
		public function rwal_page_input() {
			$pretty = (bool) get_option( 'permalink_structure' );

			echo '<code>' . esc_html( trailingslashit( home_url() ) . ( $pretty ? '' : '?' ) ) . '</code> <input id="rwal-page-input" type="text" name="rwal_page" value="' . esc_attr( $this->rwal_new_login_slug() ) . '">';

			if ( $pretty && $this->use_trailing_slashes() ) {
				echo ' <code>/</code>';
			}
		}

		/**
		 * Shows the login address after the settings are saved.
		 *
		 * @return void
		 */
		public function admin_notices() {
			global $pagenow;

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
			if ( ! is_network_admin() && 'options-permalink.php' === $pagenow && isset( $_GET['settings-updated'] ) && current_user_can( 'manage_options' ) ) {
				$url = $this->rwal_new_login_url();

				/* translators: %s: login address. */
				echo '<div class="updated"><p>' . sprintf( esc_html__( 'Your login page is now here: %s. Bookmark this page!', 'rename-wp-admin-login' ), '<strong><a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a></strong>' ) . '</p></div>';
			}
		}

		/**
		 * Adds the Settings link to the plugins list.
		 *
		 * @param string[] $links Existing links.
		 * @return string[]
		 */
		public function plugin_action_links( $links ) {
			$label = esc_html__( 'Settings', 'rename-wp-admin-login' );

			if ( ! is_network_admin() ) {
				array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-permalink.php#rwal-page-input' ) ) . '">' . $label . '</a>' );
			} elseif ( is_plugin_active_for_network( $this->rwalplugindir() ) ) {
				array_unshift( $links, '<a href="' . esc_url( network_admin_url( 'settings.php#rwal-page-input' ) ) . '">' . $label . '</a>' );
			}

			return $links;
		}

		/**
		 * Returns the decoded address of the current request.
		 *
		 * It is only compared with known addresses, never printed or stored.
		 *
		 * @return string
		 */
		private function request_uri() {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Compared only; sanitising could hide a match.
			return isset( $_SERVER['REQUEST_URI'] ) ? rawurldecode( $_SERVER['REQUEST_URI'] ) : '';
		}

		/**
		 * Returns the query string of the current request, ready to append to an address.
		 *
		 * @return string
		 */
		private function query_string() {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only used through wp_safe_redirect(), which cleans the address.
			return ! empty( $_SERVER['QUERY_STRING'] ) ? '?' . $_SERVER['QUERY_STRING'] : '';
		}

		/**
		 * Returns where signed-out visitors to the dashboard are sent.
		 *
		 * @return string
		 */
		private function redirect_target() {
			$field = (string) get_option( 'rwal_redirect_field' );

			return '/' . ( 'false' === $field ? '' : $field );
		}

		/**
		 * Decides early what kind of address was requested.
		 *
		 * @return void
		 */
		public function plugins_loaded() {
			global $pagenow;

			$uri = $this->request_uri();

			// phpcs:disable WordPress.Security.NonceVerification -- Public addresses, as in WordPress itself.
			if ( isset( $_GET['rwal_postpass'], $_POST['post_password'] ) && ! is_admin() ) {
				$this->post_password = true;

				return;
			}

			$request = wp_parse_url( $uri );
			$path    = isset( $request['path'] ) ? untrailingslashit( $request['path'] ) : null;
			$slug    = $this->rwal_new_login_slug();

			if ( ! is_admin() && ( false !== strpos( $uri, 'wp-login.php' ) || site_url( 'wp-login', 'relative' ) === $path ) ) {
				$hidden = true;
			} elseif ( home_url( $slug, 'relative' ) === $path || ( ! get_option( 'permalink_structure' ) && isset( $_GET[ $slug ] ) && empty( $_GET[ $slug ] ) ) ) {
				$pagenow = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- This is how the login page moves.

				return;
			} else {
				$hidden = ! is_admin() && ( false !== strpos( $uri, 'wp-register.php' ) || site_url( 'wp-register', 'relative' ) === $path );
			}
			// phpcs:enable

			if ( $hidden ) {
				$this->wp_login_php     = true;
				$_SERVER['REQUEST_URI'] = $this->user_trailingslashit( '/' . str_repeat( '-/', 10 ) );
				$pagenow                = 'index.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Shows the 404 page.
			}
		}

		/**
		 * Serves the login page, the 404 page or the redirect chosen in plugins_loaded().
		 *
		 * @return void
		 */
		public function wp_loaded() {
			global $pagenow;

			if ( $this->post_password ) {
				$this->check_post_password();
			}

			if ( is_admin() && ! is_user_logged_in() && ! defined( 'DOING_AJAX' ) ) {
				wp_safe_redirect( $this->redirect_target() );
				die();
			}

			$request = wp_parse_url( $this->request_uri() );
			$path    = isset( $request['path'] ) ? $request['path'] : '/';

			if (
				'wp-login.php' === $pagenow &&
				$path !== $this->user_trailingslashit( $path ) &&
				get_option( 'permalink_structure' )
			) {
				wp_safe_redirect( $this->user_trailingslashit( $this->rwal_new_login_url() ) . $this->query_string() );
				die;
			} elseif ( $this->wp_login_php ) {
				$referer = (string) wp_get_referer();
				$query   = false !== strpos( $referer, 'wp-activate.php' ) ? (string) wp_parse_url( $referer, PHP_URL_QUERY ) : '';

				parse_str( $query, $args );

				if ( is_multisite() && ! empty( $args['key'] ) && is_string( $args['key'] ) ) {
					$result = wpmu_activate_signup( $args['key'] );

					if ( is_wp_error( $result ) && in_array( $result->get_error_code(), array( 'already_active', 'blog_taken' ), true ) ) {
						wp_safe_redirect( $this->rwal_new_login_url() . $this->query_string() );
						die;
					}
				}

				$this->wp_template_loader();
			} elseif ( 'wp-login.php' === $pagenow ) {
				global $error, $interim_login, $action, $user_login;

				@require_once ABSPATH . 'wp-login.php'; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Core reads globals that are not set when it is loaded from here.

				die;
			}
		}

		/**
		 * Passes the password of a protected post to WordPress.
		 *
		 * The form uses a neutral address, because its page is public and would
		 * give away the login address. The action is fixed here, so this route
		 * can never be used to log in.
		 *
		 * @return void
		 */
		private function check_post_password() {
			global $error, $interim_login, $action, $user_login;

			unset( $_GET['key'], $_GET['checkemail'] );
			$_GET['action']     = 'postpass';
			$_POST['action']    = 'postpass';
			$_REQUEST['action'] = 'postpass';

			@require_once ABSPATH . 'wp-login.php'; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Core reads globals that are not set when it is loaded from here.

			die;
		}

		/**
		 * Keeps the login address out of the redirect for signed-out dashboard requests.
		 *
		 * Some dashboard files, such as customize.php and async-upload.php, ask
		 * WordPress to send visitors to the login page before wp_loaded() can act.
		 *
		 * @param string $login_url    Login address.
		 * @param string $redirect     Where to go after login.
		 * @param bool   $force_reauth Whether WordPress is forcing a new login.
		 * @return string
		 */
		public function login_url( $login_url, $redirect = '', $force_reauth = false ) {
			if ( $force_reauth && is_admin() && ! is_user_logged_in() ) {
				return $this->redirect_target();
			}

			return $login_url;
		}

		/**
		 * Replaces the login address in site URLs.
		 *
		 * @param string      $url     Full URL.
		 * @param string      $path    Path.
		 * @param string|null $scheme  Scheme.
		 * @param int|null    $blog_id Site ID.
		 * @return string
		 */
		public function site_url( $url, $path, $scheme, $blog_id ) {
			return $this->filter_wp_login_php( $url, $scheme );
		}

		/**
		 * Replaces the login address in network URLs.
		 *
		 * @param string      $url    Full URL.
		 * @param string      $path   Path.
		 * @param string|null $scheme Scheme.
		 * @return string
		 */
		public function network_site_url( $url, $path, $scheme ) {
			return $this->filter_wp_login_php( $url, $scheme );
		}

		/**
		 * Replaces the login address in redirects.
		 *
		 * @param string $location Address.
		 * @param int    $status   HTTP status.
		 * @return string
		 */
		public function wp_redirect( $location, $status ) {
			return $this->filter_wp_login_php( $location );
		}

		/**
		 * Replaces wp-login.php in an address with the custom login page.
		 *
		 * @param string      $url    Address.
		 * @param string|null $scheme Scheme.
		 * @return string
		 */
		public function filter_wp_login_php( $url, $scheme = null ) {
			if ( is_string( $url ) && false !== strpos( $url, 'wp-login.php' ) ) {
				if ( is_ssl() ) {
					$scheme = 'https';
				}

				$args = explode( '?', $url );

				if ( isset( $args[1] ) ) {
					parse_str( $args[1], $args );

					if ( isset( $args['action'] ) && 'postpass' === $args['action'] ) {
						return add_query_arg( 'rwal_postpass', '1', home_url( '/', $scheme ) );
					}

					$url = add_query_arg( $args, $this->rwal_new_login_url( $scheme ) );
				} else {
					$url = $this->rwal_new_login_url( $scheme );
				}
			}

			return $url;
		}

		/**
		 * Replaces the login address in the multisite welcome email.
		 *
		 * @param string $value Email text.
		 * @return string
		 */
		public function welcome_email( $value ) {
			return str_replace( 'wp-login.php', trailingslashit( get_site_option( 'rwal_page', 'login' ) ), $value );
		}

		/**
		 * Lists the words WordPress needs for its own addresses.
		 *
		 * @return string[]
		 */
		public function forbidden_slugs() {
			$wp = new WP();

			return array_merge( $wp->public_query_vars, $wp->private_query_vars );
		}
	}

	new Rename_WP_Admin_Login();
}
