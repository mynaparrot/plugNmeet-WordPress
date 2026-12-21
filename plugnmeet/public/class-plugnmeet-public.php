<?php
/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two hooks to
 * enqueue the public-facing stylesheet and JavaScript.
 * As you add hooks and methods, update this description.
 *
 * @package    Plugnmeet
 * @subpackage Plugnmeet/public
 * @author     Jibon Costa <jibon@mynaparrot.com>
 */
if ( ! defined( 'PLUGNMEET_BASE_NAME' ) ) {
	die;
}

class Plugnmeet_Public {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string $plugin_name The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The unique prefix of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string $plugin_prefix The string used to uniquely prefix technical functions of this plugin.
	 */
	private $plugin_prefix;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string $version The current version of this plugin.
	 */
	private $version;

	/**
	 * @var object
	 */
	private $setting_params;

	/**
	 * @var object|null
	 */
	private $current_room_info = null;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @param string $plugin_name The name of the plugin.
	 * @param string $plugin_prefix The unique prefix of this plugin.
	 * @param string $version The version of this plugin.
	 *
	 * @since    1.0.0
	 */
	public function __construct( $plugin_name, $plugin_prefix, $version ) {

		$this->plugin_name    = $plugin_name;
		$this->plugin_prefix  = $plugin_prefix;
		$this->version        = $version;
		$this->setting_params = (object) get_option( "plugnmeet_settings" );

	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {
		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/plugnmeet-public.css', [], $this->version );

	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {
		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/plugnmeet-public.js', array(), $this->version );
		add_thickbox();

		$script = array(
			'ajaxurl' => admin_url( 'admin-ajax.php' ),
			'i18n'    => array(
				'checking'    => __( 'Checking...', 'plugnmeet' ),
				'redirecting' => __( 'Redirecting...', 'plugnmeet' ),
			)
		);
		wp_localize_script( $this->plugin_name, 'plugnmeet_frontend', $script );
	}

	public function start_session() {
		// Don't start a session for WP-CLI or REST API requests.
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_is_serving_rest_request() ) {
			return;
		}

		// Don't start a session on "true" admin pages, but DO allow it for AJAX requests.
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		if ( ! session_id() ) {
			session_start();
		}
	}

	public function setQueryVar( $vars ) {
		$vars[] = 'Plug-N-Meet-Conference';
		$vars[] = 'plugnmeet_room';

		return $vars;
	}

	public function custom_add_rewrite_rule() {
		add_rewrite_rule( '^Plug-N-Meet-conference$', 'index.php?Plug-N-Meet-Conference=1', 'top' );

		$slug = ! empty( $this->setting_params->room_slug_path ) ? rtrim( $this->setting_params->room_slug_path, "/" ) : "plugnmeet/room";
		add_rewrite_rule( $slug . '/([^/]+)/?$', 'index.php?plugnmeet_room=$matches[1]', 'top' );
	}

	public function pre_get_posts( $query ) {
		if ( ! $query->is_main_query() || is_admin() ) {
			return;
		}

		$room_uuid = get_query_var( 'plugnmeet_room' );
		if ( ! empty( $room_uuid ) ) {
			$host_page_id = $this->setting_params->room_host_page ?? 0;
			if ( ! empty( $host_page_id ) ) {
				$query->set( 'page_id', $host_page_id );
				$query->set( 'post_type', 'page' );
				$query->is_page     = true;
				$query->is_singular = true;
				$query->is_home     = false;
				$query->is_archive  = false;

				// Fetch and store room info. Only administrators may preview unpublished rooms.
				global $wpdb;
				$sql  = "SELECT * FROM " . $wpdb->prefix . "plugnmeet_rooms WHERE room_id = %s";
				$args = array( $room_uuid );
				if ( ! current_user_can( 'manage_options' ) ) {
					$sql    .= " AND published = %s";
					$args[] = '1';
				}
				$this->current_room_info = $wpdb->get_row( $wpdb->prepare( $sql, $args ) );
			}
		}
	}

	public function filter_page_title( $title, $id = null ) {
		$host_page_id = $this->setting_params->room_host_page ?? 0;
		if ( $this->current_room_info && $id == $host_page_id ) {
			return $this->current_room_info->room_title;
		}

		return $title;
	}

	public function filter_browser_title( $title_parts ) {
		if ( $this->current_room_info ) {
			$title_parts['title'] = $this->current_room_info->room_title;
		}

		return $title_parts;
	}

	public function filter_page_content( $content ) {
		if ( in_the_loop() && $this->current_room_info ) {
			return $this->formatRoomViewForShortCode( $this->current_room_info->id );
		}

		return $content;
	}

	public function on_display_plugnmeet_conference( $template ) {
		if ( is_admin() || ! is_main_query() ) {
			return $template;
		}

		if ( ! get_query_var( 'Plug-N-Meet-Conference' ) ) {
			return $template;
		}
		$id = isset( $_GET['id'] ) ? sanitize_text_field( $_GET['id'] ) : 0;
		if ( empty( $id ) ) {
			die( __( "room Id is missing", 'plugnmeet' ) );
		}

		if ( ! class_exists( 'Plugnmeet_RoomPage' ) ) {
			require PLUGNMEET_ROOT_PATH . "/admin/class-plugnmeet-room-page.php";
		}

		$class    = new Plugnmeet_RoomPage();
		$roomInfo = $class->getRoomById( $id, ! current_user_can( 'manage_options' ) );
		if ( ! $roomInfo ) {
			wp_die( __( 'no room found', 'plugnmeet' ), '', array( 'response' => 404 ) );
		}

		$room_metadata = json_decode( $roomInfo->room_metadata, true );
		[ $jsFiles, $cssFiles, $assetsPath, $serverUrl, $client_error ] = $this->getClientFiles();

		$custom_design_params = isset( $room_metadata['custom_design'] ) ? $room_metadata['custom_design'] : [];
		$jsOptions            = $this->getJsOptions( $custom_design_params, $assetsPath, $serverUrl );

		require plugin_dir_path( dirname( __FILE__ ) ) . 'public/partials/plugnmeet-public-display-client.php';

		exit();
	}

	private function getClientFiles() {
		$setting_params = $this->setting_params;
		$client_error   = '';
		// 1. Define the assets your app needs.
		if ( ! isset( $setting_params->client_load ) || $setting_params->client_load === "remote" ) {
			if ( ! class_exists( "plugNmeetConnect" ) ) {
				require PLUGNMEET_ROOT_PATH . '/helpers/plugNmeetConnect.php';
			}
			$connect = new plugNmeetConnect( $setting_params );
			$files   = $connect->getClientFiles();

			if ( $files->getStatus() ) {
				$jsFiles  = $files->getJSFiles() ?? [];
				$cssFiles = $files->getCSSFiles() ?? [];

				// Prefer the values returned by the API; fall back to the configured server URL.
				$apiServerUrl = trim( (string) $files->getServerUrl() );
				$serverUrl    = '' !== $apiServerUrl ? $apiServerUrl : rtrim( trim( (string) $setting_params->plugnmeet_server_url ), "/" );

				$apiAssetsPath = trim( (string) $files->getStaticAssetsPath() );
				$assetsPath    = '' !== $apiAssetsPath ? $apiAssetsPath : rtrim( $serverUrl, "/" ) . "/assets";
			} else {
				// The server rejected the request: surface its reason instead of a blank client page.
				$client_error = PlugnmeetHelper::get_response_message( $files );
				$jsFiles      = [];
				$cssFiles     = [];
				$serverUrl    = rtrim( trim( (string) $setting_params->plugnmeet_server_url ), "/" );
				$assetsPath   = '' !== $serverUrl ? rtrim( $serverUrl, "/" ) . "/assets" : '';
			}
		} else {
			$clientPath = PLUGNMEET_ROOT_PATH . "/public/client/dist/assets";
			$js_dir     = $clientPath . "/js";
			$css_dir    = $clientPath . "/css";

			$js_scan  = is_dir( $js_dir ) ? scandir( $js_dir, SCANDIR_SORT_DESCENDING ) : [];
			$css_scan = is_dir( $css_dir ) ? scandir( $css_dir, SCANDIR_SORT_DESCENDING ) : [];

			$jsFiles    = $js_scan ? array_values( preg_grep( '~\.(js)$~', $js_scan ) ) : [];
			$cssFiles   = $css_scan ? array_values( preg_grep( '~\.(css)$~', $css_scan ) ) : [];
			$assetsPath = plugins_url( 'public/client/dist/assets', PLUGNMEET_BASE_NAME );
			$serverUrl  = rtrim( trim( (string) $setting_params->plugnmeet_server_url ), "/" );
		}

		return [ $jsFiles, $cssFiles, $assetsPath, $serverUrl, $client_error ];
	}

	private function getJsOptions( $custom_design_params, $assetsPath, $serverUrl ) {
		$config = $this->setting_params;

		$plugNmeetConfig = [
			'serverUrl'                    => esc_url_raw( $serverUrl ),
			'staticAssetsPath'             => esc_url_raw( $assetsPath ),
			'enableDynacast'               => filter_var( $config->enable_dynacast, FILTER_VALIDATE_BOOLEAN ),
			'enableSimulcast'              => filter_var( $config->enable_simulcast, FILTER_VALIDATE_BOOLEAN ),
			'videoCodec'                   => esc_attr( $config->video_codec ),
			'defaultWebcamResolution'      => esc_attr( $config->default_webcam_resolution ),
			'defaultScreenShareResolution' => esc_attr( $config->default_screen_share_resolution ),
			'defaultAudioPreset'           => isset( $config->default_audio_preset ) ? esc_attr( $config->default_audio_preset ) : 'music',
			'stopMicTrackOnMute'           => filter_var( $config->stop_mic_track_on_mute, FILTER_VALIDATE_BOOLEAN ),
		];

		$custom_designs = [];
		foreach ( $custom_design_params as $key => $val ) {
			if ( empty( $val ) ) {
				$custom_designs[ $key ] = isset( $config->$key ) ? $config->$key : '';
			} else {
				$custom_designs[ $key ] = $val;
			}
		}

		$designCustomization = [];
		if ( ! empty( $custom_designs['primary_color'] ) ) {
			$designCustomization['primary_color'] = esc_attr( $custom_designs['primary_color'] );
		}
		if ( ! empty( $custom_designs['secondary_color'] ) ) {
			$designCustomization['secondary_color'] = esc_attr( $custom_designs['secondary_color'] );
		}
		if ( ! empty( $custom_designs['background_color'] ) ) {
			$designCustomization['background_color'] = esc_attr( $custom_designs['background_color'] );
		}
		if ( ! empty( $custom_designs['background_image'] ) ) {
			$designCustomization['background_image'] = esc_url_raw( $custom_designs['background_image'] );
		}
		if ( ! empty( $custom_designs['header_color'] ) ) {
			$designCustomization['header_bg_color'] = esc_attr( $custom_designs['header_color'] );
		}
		if ( ! empty( $custom_designs['footer_color'] ) ) {
			$designCustomization['footer_bg_color'] = esc_attr( $custom_designs['footer_color'] );
		}
		if ( ! empty( $custom_designs['side_panel_bg_color'] ) ) {
			$designCustomization['side_panel_bg_color'] = esc_attr( $custom_designs['side_panel_bg_color'] );
		}
		if ( ! empty( $custom_designs['custom_css_url'] ) ) {
			$designCustomization['custom_css_url'] = esc_url_raw( $custom_designs['custom_css_url'] );
		}

		if ( ! empty( $custom_design_params['logo'] ) ) {
			$designCustomization['custom_logo'] = esc_url_raw( $custom_design_params['logo'] );
		} else if ( ! empty( $config->logo ) ) {
			$designCustomization['custom_logo'] = esc_url_raw( $config->logo );
		}

		if ( ! empty( $designCustomization ) ) {
			$plugNmeetConfig['designCustomization'] = $designCustomization;
		}

		$jsonConfig = json_encode( $plugNmeetConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );

		return "window.plugNmeetConfig = JSON.parse(`" . addslashes( $jsonConfig ) . "`);";
	}

	/**
	 * Example of Shortcode processing function.
	 *
	 * Shortcode can take attributes like [plugnmeet_room_view id='123']
	 * Shortcodes can be enclosing content [plugnmeet_room_view id='123']custom content[/plugnmeet_room_view].
	 *
	 * @see https://developer.wordpress.org/plugins/shortcodes/enclosing-shortcodes/
	 *
	 * @since    1.0.0
	 *
	 * @param array $atts ShortCode Attributes.
	 * @param mixed $content ShortCode enclosed content.
	 * @param string $tag The Shortcode tag.
	 */
	public function plugnmeet_shortcode_room_view( $atts, $content = null, $tag = "" ) {

		$atts = shortcode_atts(
			array(
				'id' => 0, // Default to 0 to better handle cases where no ID is provided.
			),
			$atts,
			$this->plugin_prefix . 'room_view'
		);

		$id = intval( $atts['id'] );

		/**
		 * If the shortcode is enclosing, the content will be used as the ID,
		 * overriding the 'id' attribute.
		 * e.g. [plugnmeet_room_view]123[/plugnmeet_room_view]
		 */
		if ( ! empty( $content ) ) {
			$id = intval( do_shortcode( $content ) );
		}

		if ( ! $id ) {
			// If no ID is provided via attribute or content, there's nothing to show.
			return __( 'Room ID not provided for the shortcode.', 'plugnmeet' );
		}

		// ShortCodes are filters and should always return, never echo.
		return $this->formatRoomViewForShortCode( $id );

	}

	private function formatRoomViewForShortCode( $roomId ) {
		if ( ! class_exists( 'Plugnmeet_RoomPage' ) ) {
			require PLUGNMEET_ROOT_PATH . "/admin/class-plugnmeet-room-page.php";
		}

		$class    = new Plugnmeet_RoomPage();
		$roomInfo = $class->getRoomById( $roomId, ! current_user_can( 'manage_options' ) );

		if ( ! $roomInfo ) {
			return __( 'no room found', 'plugnmeet' );
		}

		$user = wp_get_current_user();
		$role = array(
			'require_password' => "on",
			'join_as'          => 'attendee',
			'can_download'     => "off",
			'can_delete'       => "off"
		);

		if ( ! empty( $roomInfo->roles ) ) {
			$roles    = json_decode( $roomInfo->roles, true );
			$userRole = 'guest';

			if ( $user->ID ) {
				$userRole = $user->roles[0]; // at present let's consider the first one only
			}

			if ( isset( $roles[ $userRole ] ) ) {
				$role = $roles[ $userRole ];
			}
		}

		// Room page frontend design preset (Clean/Modern). "Theme default" adds no plugin CSS.
		$frontend_theme = isset( $this->setting_params->frontend_theme ) ? $this->setting_params->frontend_theme : 'theme';
		if ( $frontend_theme === 'clean' || $frontend_theme === 'modern' ) {
			$css_file = 'plugnmeet-public-' . $frontend_theme . '.css';
			$handle   = $this->plugin_name . '-frontend-' . $frontend_theme;
			$css_path = plugin_dir_path( __FILE__ ) . 'css/' . $css_file;
			wp_enqueue_style( $handle, plugin_dir_url( __FILE__ ) . 'css/' . $css_file, array(), (string) ( @filemtime( $css_path ) ?: $this->version ) );

			// Color overrides (only when set; values are validated #hex at save — re-check defensively).
			$primary   = isset( $this->setting_params->frontend_primary_color ) && preg_match( '/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $this->setting_params->frontend_primary_color ) ? $this->setting_params->frontend_primary_color : '';
			$secondary = isset( $this->setting_params->frontend_secondary_color ) && preg_match( '/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $this->setting_params->frontend_secondary_color ) ? $this->setting_params->frontend_secondary_color : '';

			if ( $primary || $secondary ) {
				$vars = array();
				if ( $primary ) {
					$vars[] = '--pnm-primary: ' . $primary . ';';
				}
				if ( $secondary ) {
					$vars[] = '--pnm-secondary: ' . $secondary . ';';
				}
				wp_add_inline_style( $handle, '.pnm-container{ ' . implode( ' ', $vars ) . ' }' );
			}
		}

		if ( ! class_exists( 'PlugnmeetHelper' ) ) {
			require_once PLUGNMEET_ROOT_PATH . '/helpers/helper.php';
		}
		$room_metadata    = json_decode( $roomInfo->room_metadata, true );
		$room_metadata    = is_array( $room_metadata ) ? $room_metadata : array();
		$is_ai_agent_mode = PlugnmeetHelper::isAiAgentEnabled() && 'ai_agent' === PlugnmeetHelper::getRoomMode( $room_metadata );

		if ( ! $is_ai_agent_mode && isset( $role['can_view_recording'] ) && $role['can_view_recording'] === "on" ) {
			wp_enqueue_script( $this->plugin_name . '-recordings', plugin_dir_url( __FILE__ ) . 'js/plugnmeet-public-recordings.js', array(), $this->version );
			wp_localize_script( $this->plugin_name . '-recordings', 'plugnmeet_recordings', array(
				'room_id'      => $roomInfo->room_id,
				'can_play'     => isset( $role['can_play'] ) && $role['can_play'] === "on",
				'can_download' => isset( $role['can_download'] ) && $role['can_download'] === "on",
				'can_delete'   => isset( $role['can_delete'] ) && $role['can_delete'] === "on",
				'nonce'        => array(
					'get_recordings'     => wp_create_nonce( 'plugnmeet_get_recordings' ),
					'download_recording' => wp_create_nonce( 'plugnmeet_download_recording' ),
					'delete_recording'   => wp_create_nonce( 'plugnmeet_delete_recording' ),
				),
				'i18n'         => array(
					'no_recordings'  => __( 'No recordings found', 'plugnmeet' ),
					'confirm_delete' => __( 'Are you sure to delete?', 'plugnmeet' ),
					'play'           => __( 'Play', 'plugnmeet' ),
					'download'       => __( 'Download', 'plugnmeet' ),
					'delete'         => __( 'Delete', 'plugnmeet' ),
					'loading'        => __( 'Loading...', 'plugnmeet' ),
				),
			) );
		}

		ob_start();
		$template_file = $this->pnm_locate_template( 'plugnmeet-public-display.php' );
		extract( array(
			'roomInfo' => $roomInfo,
			'user'     => $user,
			'role'     => $role,
		) );
		require $template_file;

		return ob_get_clean();
	}

	/**
	 * Locate a template file.
	 *
	 * This is a custom template locator for this plugin.
	 * It will check for the file in the child theme, then the parent theme,
	 * and finally fall back to the plugin's default template directory.
	 *
	 * @param string $template_name The name of the template file (e.g., 'my-template.php').
	 *
	 * @return string The path to the template file.
	 */
	public function pnm_locate_template( $template_name ) {
		// Check the child theme for an override.
		$template_path = get_stylesheet_directory() . '/plugnmeet/' . $template_name;
		if ( file_exists( $template_path ) ) {
			return $template_path;
		}

		// Check the parent theme for an override.
		$template_path = get_template_directory() . '/plugnmeet/' . $template_name;
		if ( file_exists( $template_path ) ) {
			return $template_path;
		}

		// If no override is found, return the default plugin template.
		return plugin_dir_path( __FILE__ ) . 'partials/' . $template_name;
	}
}
