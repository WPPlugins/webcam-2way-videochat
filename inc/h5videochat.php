<?php

namespace VideoWhisper\VideoCalls;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned realtime session/match/chat tables require direct fresh reads/writes; all external values remain prepared.

trait H5Videochat {
    /** Issue a five-minute socket credential only after application session validation. */
    static function h5SocketAuth( $username, $session_id, $options ) {
        $pin = wp_generate_password( 64, false, false );
        set_transient( 'vw2w_h5_socket_' . hash( 'sha256', $pin ), array(
            'users' => array( (string) $username, $username . '_play' ),
            'session_id' => (int) $session_id,
        ), 5 * MINUTE_IN_SECONDS );
        return array( 'account' => $options['vwsAccount'] ?? '', 'pin' => $pin );
    }

    /** Called only after authenticating the streaming server's private account token. */
    static function h5SocketLoginValid( $user, $pin ) {
        if ( ! is_string( $pin ) || strlen( $pin ) !== 64 || ! is_string( $user ) ) {
            return false;
        }
        $credential = get_transient( 'vw2w_h5_socket_' . hash( 'sha256', $pin ) );
        return is_array( $credential ) && in_array( $user, $credential['users'], true );
    }


	private static function db_table( $suffix ) {
		global $wpdb;

		return esc_sql( $wpdb->prefix . $suffix );
	}

	/**
	 * Return the public AJAX endpoint used by the browser application.
	 *
	 * @param bool $match Whether this is the random-match application.
	 * @return string
	 */
	static function h5v_app_ajax_url( $match = false ) {
		$url = add_query_arg( 'action', 'vw_2w_app', home_url( '/wp-admin/admin-ajax.php' ) );
		return $match ? add_query_arg( 'match', 1, $url ) : $url;
	}

	/** Establish an independent, browser-held proof before page output starts. */
	static function h5v_guest_cookie_init() {
		if ( is_user_logged_in() || is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$name = 'vw2w_guest_' . COOKIEHASH;
		$value = isset( $_COOKIE[ $name ] ) && is_string( $_COOKIE[ $name ] ) ? wp_unslash( $_COOKIE[ $name ] ) : '';
		if ( preg_match( '/^[a-f0-9]{64}$/D', $value ) ) {
			return;
		}
		if ( headers_sent() ) {
			return;
		}
		try {
			$value = bin2hex( random_bytes( 32 ) );
		} catch ( \Exception $exception ) {
			return;
		}
		nocache_headers();
		if ( setcookie( $name, $value, array( 'expires' => 0, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) ) ) {
			$_COOKIE[ $name ] = $value;
		}
	}

	/** Return the current browser proof digest, or an empty value. */
	static function h5v_guest_owner_digest() {
		$name = 'vw2w_guest_' . COOKIEHASH;
		$proof = isset( $_COOKIE[ $name ] ) && is_string( $_COOKIE[ $name ] ) ? wp_unslash( $_COOKIE[ $name ] ) : '';
		return preg_match( '/^[a-f0-9]{64}$/D', $proof ) ? hash( 'sha256', $proof ) : '';
	}

	/** Check the browser secret against the digest attached to this session. */
	static function h5v_guest_owner_valid( $session ) {
		$digest = self::h5v_guest_owner_digest();
		$meta = ! empty( $session->meta ) ? unserialize( $session->meta, array( 'allowed_classes' => false ) ) : array();
		$stored = is_array( $meta ) ? ( $meta['h5v_guest_owner'] ?? '' ) : '';
		return is_string( $stored ) && '' !== $digest && hash_equals( $stored, $digest );
	}

	/**
	 * Create or retrieve the unguessable credential for one application session.
	 *
	 * @param object $session Session database row.
	 * @return string
	 */
	static function h5v_app_session_key( $session ) {
		if ( ! is_object( $session ) || empty( $session->id ) ) {
			return '';
		}
		if ( empty( $session->uid ) && ! self::h5v_guest_owner_valid( $session ) ) return '';

		$meta = ! empty( $session->meta ) ? unserialize( $session->meta, array( 'allowed_classes' => false ) ) : array();
		if ( ! is_array( $meta ) ) {
			$meta = array();
		}

		$key = isset( $meta['h5v_app_session_key'] ) ? $meta['h5v_app_session_key'] : '';
		if ( is_string( $key ) && preg_match( '/^[a-f0-9]{64}$/', $key ) ) {
			return $key;
		}

		try {
			$key = bin2hex( random_bytes( 32 ) );
		} catch ( \Exception $exception ) {
			return '';
		}

		$meta['h5v_app_session_key'] = $key;
		global $wpdb;
		$updated = $wpdb->update(
			self::db_table( 'vw_2w_sessions' ),
			array( 'meta' => serialize( $meta ) ),
			array( 'id' => (int) $session->id ),
			array( '%s' ),
			array( '%d' )
		);

		return false === $updated ? '' : $key;
	}

	/**
	 * Validate an app session independently of client-supplied user IDs.
	 *
	 * @param int    $session_id Session ID.
	 * @param string $session_key Client credential.
	 * @return object|false
	 */
	static function h5v_app_session_valid( $session_id, $session_key ) {
		if ( ! $session_id || ! is_string( $session_key ) || ! preg_match( '/^[a-f0-9]{64}$/', $session_key ) ) {
			return false;
		}

		global $wpdb;
		$session = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE id = %d AND status = %d LIMIT 1',
				self::db_table( 'vw_2w_sessions' ),
				$session_id,
				0
			)
		);
		if ( ! $session || (int) $session->uid && (int) get_current_user_id() !== (int) $session->uid ) {
			return false;
		}
		if ( ! (int) $session->uid && ( get_current_user_id() || ! self::h5v_guest_owner_valid( $session ) ) ) {
			return false;
		}

		$meta       = ! empty( $session->meta ) ? unserialize( $session->meta, array( 'allowed_classes' => false ) ) : array();
		$stored_key = is_array( $meta ) && isset( $meta['h5v_app_session_key'] ) ? $meta['h5v_app_session_key'] : '';

		return is_string( $stored_key ) && hash_equals( $stored_key, $session_key ) ? $session : false;
	}

	private static function filesystem() {
		global $wp_filesystem;

		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		if ( ! $wp_filesystem ) {
			WP_Filesystem();
		}

		return $wp_filesystem;
	}

	private static function append_log_line( $path, $line ) {
		$wp_filesystem = self::filesystem();
		if ( ! $wp_filesystem ) {
			return false;
		}

		$current = $wp_filesystem->exists( $path ) ? $wp_filesystem->get_contents( $path ) : '';
		if ( false === $current ) {
			$current = '';
		}

		return $wp_filesystem->put_contents( $path, $current . $line, FS_CHMOD_FILE );
	}

	private static function move_file( $source, $destination ) {
		$wp_filesystem = self::filesystem();
		if ( ! $wp_filesystem ) {
			return false;
		}

		return $wp_filesystem->move( $source, $destination, true );
	}
	
	static function videowhisper_videochat_filters($atts)
	{
			//Shortcode: Load Filters Form by AJAX
			$options = self::getOptions();

			// shortocode attributes
			$atts = shortcode_atts(
				array(
				'id'              => '',
				),
				$atts,
				'videowhisper_videochat_fiters'
			);

			$id = sanitize_text_field( $atts['id'] );
			if ( ! $id ) {
				$id = 1; // uniqid();
			}

		self::enqueueUI(
			array(
				'dropdown',
				'flag',
				'form',
				'icon',
				'input',
				'label',
				'menu',
				'segment',
				'transition',
			)
		);

		$genderOptions = $options['genders'];
		if (!count($genderOptions)) $genderOptions =[ 'Male', 'Female', 'Other' ]; //default

		[$gender, $country, $gender2, $country2] = self::getFilters();

		$countryOptions = self::countryOptions();

		// ajax url
		$ajaxurl = admin_url() . 'admin-ajax.php?action=vw_2w_filters' . '&id=' . esc_attr( $id ) ;

		$htmlCode = '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' tiny form" style="z-index: 150;"><div class="fields">';

		//$htmlCode .= "[$gender, $country, $gender2, $country2]";

		$htmlCode .= '<div class="field"> ' . esc_html__( 'I am', 'webcam-2way-videochat' ) . ' <select class="ui dropdown selection v-select vw2wfilter" id="gender" name="gender">';
		foreach ($genderOptions as $option) $htmlCode .= '<option value="' . esc_attr( $option ) . '" ' . ($option == $gender ? 'selected' : '' ) . '>' . esc_html( $option ) . '</option>';
		$htmlCode .=  '</select></div>';

		$htmlCode .= '<div class="field"> ' . esc_html__( 'From', 'webcam-2way-videochat' ) . ' <div class="ui dropdown selection v-select">';
		$htmlCode .= '<input class="vw2wfilter" type="hidden" id="country" name="country" value="' . esc_attr( $country ) . '">
  <i class="dropdown icon"></i>
  <div class="default text">' . esc_html__( 'Select Country', 'webcam-2way-videochat' ) . '</div>
  <div class="menu" >';
		foreach ($countryOptions as $flag => $option) $htmlCode .= '<div class="item" data-value="' . esc_attr( $option ) . '"><i class="' . strtolower( $flag ) . ' flag"></i> ' . esc_html( $option ) . '</div>';
		$htmlCode .=  '</div></div></div>';

		$htmlCode .= '<div class="field"> ' . esc_html__( 'Looking for', 'webcam-2way-videochat' ) . ' <div class="ui dropdown selection v-select" id="gender2" name="gender2">';
		$htmlCode .= '<input class="vw2wfilter" type="hidden" id="gender2" name="gender2" value="' . esc_attr( $gender2 ) . '">
		<i class="dropdown icon"></i>
		<div class="default text">' . esc_html__( 'Select Gender', 'webcam-2way-videochat' ) . '</div>
		<div class="menu">';
		$htmlCode .= '<div class="item" data-value="">' . esc_html__( 'Any', 'webcam-2way-videochat' ) . '</div>';
		foreach ($genderOptions as $option) $htmlCode .= '<div class="item" data-value="' . esc_attr( $option ) . '">' . esc_html( $option ) . '</div>';
		$htmlCode .=  '</div></div></div>';

		$htmlCode .= '<div class="field">' . esc_html__( 'In', 'webcam-2way-videochat' ) . ' <div class="ui dropdown selection v-select">';
		$htmlCode .= '<input class="vw2wfilter" type="hidden" id="country2" name="country2" value="' . esc_attr( $country2 ) . '">
  <i class="dropdown icon"></i>
  <div class="default text">' . esc_html__( 'Select Country', 'webcam-2way-videochat' ) . '</div>
  <div class="menu">';
  		$htmlCode .= '<div class="item" data-value="">' . esc_html__( 'Any Country', 'webcam-2way-videochat' ) . '</div>';

		foreach ($countryOptions as $flag => $option) $htmlCode .= '<div class="item" data-value="' . esc_attr( $option ) . '"><i class="' . strtolower( $flag ) . ' flag"></i> ' . esc_html( $option ) . '</div>';
		$htmlCode .=  '</div></div></div>';

		$htmlCode .=  '</div></div>';

		$nonce = wp_create_nonce('vws') ;

		$htmlCode .= '<PRE style="display: none"><SCRIPT language="JavaScript">
		jQuery(document).ready(function() {
			jQuery(".ui.dropdown").dropdown();
			const select = jQuery(".vw2wfilter");
			select.on("change", function() {
				const data = {
					nonce: ' . wp_json_encode( $nonce ) . ',
					name: typeof this.name != "undefined" ? this.name : this.firstChild.name,
					id: typeof this.id != "undefined" ? this.id : this.firstChild.id,
					value: typeof this.value != "undefined" ? this.value : this.firstChild.value
				};
				jQuery.ajax({
					url: ' . wp_json_encode( esc_url_raw( $ajaxurl ) ) . ',
					type: "POST",
					contentType: "application/x-www-form-urlencoded",
					data: data,
					success: function(response) {
						console.log("2W Filter AJAX:", response);
					}
				});
			});
		});
		</SCRIPT><STYLE>.vw2wfilter{min-width: 150px;}</STYLE></PRE>';

		return $htmlCode;
	}

	static function vw_2w_filters()
	{
		
		$options = self::getOptions();
		if ( ob_get_level() > 0 ) ob_clean();

		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'vws') )
		{
			echo wp_json_encode(['error' => __( 'Invalid nonce.', 'webcam-2way-videochat' )]);
			die;
		}

		if ( isset($_POST['name']) )
		{
			$name = sanitize_text_field( wp_unslash( $_POST['name'] ) );
			if ( in_array($name, ['gender', 'country', 'gender2', 'country2']) ) 
			{

			$value = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : '';

			//update user meta
			$current_user = wp_get_current_user();
			if ($current_user->ID) 
			{   
				//persistent meta for users
				update_user_meta($current_user->ID, 'v2w_' . $name, $value);
			} else 
			{
				//session for visitors
				session_start();
				$_SESSION['v2w_' . $name] = $value;
			};
			$result = [ 'updated' => $name, 'value'	=> $value ];
			} else $result = [ 'error'=>__( 'Invalid filter!', 'webcam-2way-videochat' ) ];

		}else $result = [ 'error'=>__( 'Missing parameters!', 'webcam-2way-videochat' ) ];

		echo wp_json_encode($result);

		die();
	}

	static function getFilters()
	{
		$current_user = wp_get_current_user();
		if ($current_user->ID) 
		{   
			//meta for users
			$gender = get_user_meta($current_user->ID, 'v2w_gender', true);
			$gender2 = get_user_meta($current_user->ID, 'v2w_gender2', true);
			$country = get_user_meta($current_user->ID, 'v2w_country', true);
			$country2 = get_user_meta($current_user->ID, 'v2w_country2', true);

		} else 
		{
			//session for visitors
			session_start();
			$gender = isset( $_SESSION['v2w_gender'] ) ? sanitize_text_field( wp_unslash( $_SESSION['v2w_gender'] ) ) : '';
			$gender2 = isset( $_SESSION['v2w_gender2'] ) ? sanitize_text_field( wp_unslash( $_SESSION['v2w_gender2'] ) ) : '';
			$country = isset( $_SESSION['v2w_country'] ) ? sanitize_text_field( wp_unslash( $_SESSION['v2w_country'] ) ) : '';
			$country2 = isset( $_SESSION['v2w_country2'] ) ? sanitize_text_field( wp_unslash( $_SESSION['v2w_country2'] ) ) : '';
		};

		if (!$gender) $gender = 'Male';
		if (!$country) $country = self::detectCountry();
		if (!$country) $country = 'United States';
		
		return [ $gender, $country, $gender2, $country2 ];
	}

	static function detectCountry($ip = null)
	{
		if ( ! $ip ) $ip = self::get_ip_address();

		if ( function_exists( 'geoip_country_name_by_name' ) ) {
			return sanitize_text_field( geoip_country_name_by_name( $ip ) );
		}

		$country = sanitize_text_field( getenv( 'GEOIP_COUNTRY_NAME' ) ?? '' );

		return $country;
	}

	static function videowhisper_videochat_random($atts)
	{
		// Every render contains an application credential, so shared page caches
		// must not replay this response to another visitor.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();

			//Shortcode: Random Cam Videochat
			$options = self::getOptions();

			if ( ( $options['videoCallApp'] ?? 'html5videochat' ) === 'webcamapp' && ! empty( $options['webcamAppEnabled'] ) ) {
				return self::webcamAppRender(
					array(
						'view' => 'RandomChat',
						'match' => 1,
					)
				);
			}

			//current user	
			$current_user = wp_get_current_user();

			self::enqueueUI(
				array( 'all' ),
				array(
					'load_script' => false,
				)
			);
			
				//access keys
				$userkeys = $current_user->roles;
				$userkeys[] = $current_user->user_login;
				$userkeys[] = $current_user->ID;
				$userkeys[] = $current_user->user_email;
				$userkeys[] = $current_user->display_name;

				switch ($options['canWatch'])
				{
				case "all":
					$loggedin=1;
					break;
				case "members":
					if (!$current_user->ID) return '<div class="ui message">' . esc_html__( 'Restricted to registered users, from backend settings!', 'webcam-2way-videochat' ) . '</div>';
					break;
				case "list":
						if ($current_user->ID) 
							if (self::inList($userkeys, $options['watchList'])) $loggedin=1;
							else return '<div class="ui message">' . esc_html__( 'You are not in the allowed users list!', 'webcam-2way-videochat' ) . '</div>';
						else return '<div class="ui message">' . esc_html__( 'Please login first or register an account if you do not have one!', 'webcam-2way-videochat' ) . '</div>';
				break;
				}
			
			$userID = $current_user->ID;
				if ($userID == 0 )
				{
					//use a cookie for visitor username persistence, if possible
					$cookie_username = isset( $_COOKIE['htmlchat_username'] ) ? sanitize_file_name( wp_unslash( $_COOKIE['htmlchat_username'] ) ) : '';
					if ( $cookie_username ) $userName = $cookie_username;
					else
					{
						$userName =  'G_' . base_convert(time()%36 * wp_rand(0, 36*36), 10, 36);
					@setcookie('htmlchat_username', $userName);
				}
				
			}
			else $userName = $current_user->user_nicename;
			
				global $wpdb;
				$table_sessions = self::db_table( "vw_2w_sessions" );

				//clean old sessions
					$exptime=time()-$options['sessionExpire'];
					$wpdb->query( $wpdb->prepare( "DELETE FROM `$table_sessions` WHERE edate < %d", $exptime ) );
				
					
					$userMeta = array();
					$userMeta['createdBy'] = 'videochat_random';
					if ( ! $userID ) {
						$userMeta['h5v_guest_owner'] = self::h5v_guest_owner_digest();
						if ( ! $userMeta['h5v_guest_owner'] ) return '<div class="ui segment red">' . esc_html__( 'Unable to create a secure application session. Please reload the page.', 'webcam-2way-videochat' ) . '</div>';
					}
					$userMetaS = serialize($userMeta);
					
					$ztime = time();
					$room = 'M' . $ztime;

					$ip =  self::get_ip_address();
					$wpdb->insert(
						$table_sessions,
						array(
							'session'     => $userName,
							'username'    => $userName,
							'room'        => $room,
							'message'     => '',
							'sdate'       => $ztime,
							'edate'       => $ztime,
							'status'      => 0,
							'type'        => 2,
							'uid'         => $userID,
							'rid'         => 0,
							'ip'          => $ip,
							'broadcaster' => 0,
							'meta'        => $userMetaS,
						),
						array( '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%d', '%s' )
					); //rid 0 until finding next

					$sessionID = $wpdb->insert_id;


		$nextRoom = self::nextRoomID($sessionID, $userName, $options);
		$nextRoomID = intval($nextRoom);

		if ($nextRoomID)
		{
		
		//update session room id	
		$wpdb->update(
			$table_sessions,
			array( 'rid' => $nextRoomID ),
			array( 'id' => $sessionID ),
			array( '%d' ),
			array( '%d' )
		);
		
		//self::autoMessage("👤$userName #$userID/$sessionID entered", $session);

		$session = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d", $sessionID ) );
		$sessionKey = self::h5v_app_session_key( $session );
		if ( ! $sessionKey ) {
			return '<div class="ui segment red">' . esc_html__( 'Unable to create a secure application session. Please reload the page.', 'webcam-2way-videochat' ) . '</div>';
		}

		$ajaxurl = self::h5v_app_ajax_url( true );

		$modeVersion = trim($options['modeVersion'] ?? '');

//embed the app: all integrations should contain this part
$appData = array(
	'userID'      => intval( $sessionID ),
	'sessionID'  => intval( $sessionID ),
	'sessionKey' => $sessionKey,
	'roomID'     => intval( $nextRoomID ),
	'performer'  => 0,
	'serverURL'  => esc_url_raw( $ajaxurl ),
	'modeVersion'=> sanitize_text_field( $modeVersion ),
);
if ($options['whitelabel']) {
	$appData['checkWait'] = true;
	$appData['whitelabel'] = self::is_true( $options['whitelabel'] );
}
$appData['extensions'] = \VWS_Videochat_Host_V1::config( self::videochatContext( 'legacy', 'videowhisperVideochat' ) );
$dataCode = 'window.VideoWhisper = ' . wp_json_encode( $appData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );

$cssCode = wp_strip_all_tags( html_entity_decode( stripslashes( $options['appCSS'] ) ) );

$bodyCode = '<!--VideoWhisper.com - HTML5 Videochat web app / Random Match - username:' . esc_html( $userName ) . ' uid:' . intval( $sessionID ) . ' r:' . intval( $nextRoomID ) . ' s:' . intval( $sessionID ) . '-->'
	. '<noscript>' . wp_kses_post( sprintf(
				/* translators: 1: URL of HTML5 Videochat page, 2: URL of VideoWhisper website */
				__( 'You need to enable JavaScript to run this app. For more details see <a href="%1$s">HTML5 Videochat</a> or <a href="%2$s">contact HTML5 videochat developers</a>.', 'webcam-2way-videochat' ),
				'https://paidvideochat.com/html5-videochat/',
				'https://videowhisper.com'
			) ) . '</noscript>'
	. '<div id="videowhisperAppContainer"><div id="videowhisperVideochat"></div></div>'
	. '<script>' . $dataCode . ';document.cookie = "html5videochat=DoNotCache";</script>'
	. '<style>#videowhisperAppContainer{display:block;min-height:725px;height:inherit;background-color:#eee;position:relative;z-index:102 !important;}#videowhisperVideochat{display:block;width:100%;height:100%;position:absolute;z-index:102 !important;}' . $cssCode . '</style>';


		if ( ! self::videochatEnqueueLegacy( 'vw-videochat-webcam-2way-videochat' ) ) {
			return '<div class="ui error message">' . esc_html__( 'The Webcam App assets could not be loaded. Reinstall the plugin and try again.', 'webcam-2way-videochat' ) . '</div>';
		}

		

		if ($options['matchmaking']) $bodyCode .= '<div class="ui segment fluid">' . do_shortcode('[videowhisper_videochat_filters]') . '<small>' . esc_html__( 'Select filters for next match.', 'webcam-2way-videochat' ) . '</small></div>';

		return $bodyCode;

		}
		else return esc_html( sprintf(
			/* translators: %s: Error details. */
			__( 'Error: %s', 'webcam-2way-videochat' ), $nextRoom ) );
	}
	
	static function nextRoomID($sessionID, $userName, $options = null)
	{
				
		if (!$options) $options = self::getOptions();
		$nextRoomID = 0; //no room found

		global $wpdb;
		$table_sessions = self::db_table( "vw_2w_sessions" );
		$table_match = self::db_table( "vw_2wmatch" ); //status: 0 waiting, 1 matched, 2 left
		
		$ztime = time();

		//clean old matches
		$exptime=$ztime-$options['sessionExpire'];
		$wpdb->query( $wpdb->prepare( "DELETE FROM `$table_match` WHERE edate < %d", $exptime ) );
				
		//waiting rooms
		$matchingCoditions = '';
		[$gender, $country, $gender2, $country2] = ['', '', '', ''];
		
		if ( $options['matchmaking'] )
		{
			[$gender, $country, $gender2, $country2] = self::getFilters();
			$matchingCoditions = $wpdb->prepare( " AND ( `s1_gender2` = %s OR `s1_gender2` = '' ) AND ( `s1_country2` = %s OR `s1_country2` = '' )", $gender, $country ); //s2 matches s1 filters
			if ($gender2) $matchingCoditions .= $wpdb->prepare( " AND `s1_gender` = %s", $gender2 ); //current (s2) has gender filter
			if ($country2) $matchingCoditions .= $wpdb->prepare( " AND `s1_country` = %s", $country2 ); //current (s2) has country filter
		}

		//select room where s1 is waiting
		$room = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_match` WHERE status = 0 AND s2 = 0 AND s1 <> %d AND s1u <> %s $matchingCoditions ORDER BY edate DESC LIMIT 1", $sessionID, $userName ) );
		if ($wpdb->last_error !== '') return $wpdb->last_error;

		if ($room)	//match
		{
			$rid = $room->id;
			$rn = 'M' . $rid;
			
				//update watching and room for s1
				$session = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d ORDER BY edate DESC LIMIT 0,1", $room->s1 ) );
				if (!$session) return __( 'Error, session not found.', 'webcam-2way-videochat' );
				$userMeta = unserialize( $session->meta, array( 'allowed_classes' => false ) );
				if (!is_array($userMeta)) $userMeta = [];
				$userMeta['watch'] = $sessionID;
				$userMeta['watchConfirm'] = 0;
				$userMetaS = serialize($userMeta);
				$wpdb->update(
					$table_sessions,
					array( 'meta' => $userMetaS, 'rid' => $rid, 'room' => $rn ),
					array( 'id' => $room->s1 ),
					array( '%s', '%d', '%s' ),
					array( '%d' )
				);
	
				//update watching and room for s2
				$session = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d ORDER BY edate DESC LIMIT 0,1", $sessionID ) );
				if (!$session) return __( 'Error, session not found.', 'webcam-2way-videochat' );
				$userMeta = unserialize( $session->meta, array( 'allowed_classes' => false ) );
				if (!is_array($userMeta)) $userMeta = [];
				$userMeta['watch'] = $room->s1;
				$userMeta['watchConfirm'] = 0;				
				$userMetaS = serialize($userMeta);
				$wpdb->update(
					$table_sessions,
					array( 'meta' => $userMetaS, 'rid' => $rid, 'room' => $rn ),
					array( 'id' => $sessionID ),
					array( '%s', '%d', '%s' ),
					array( '%d' )
				);
				
				//update match room
				$wpdb->update(
					$table_match,
					array( 's2' => $sessionID, 'status' => 1, 'edate' => $ztime ),
					array( 'id' => $room->id ),
					array( '%d', '%d', '%d' ),
					array( '%d' )
				);

				return $room->id;			
		};
		
		//no waiting room, create one
		$wpdb->insert(
			$table_match,
			array(
				's1'          => $sessionID,
				's1u'         => $userName,
				's2'          => 0,
				'sdate'       => $ztime,
				'edate'       => $ztime,
				'status'      => 0,
				's1_gender'   => $gender,
				's1_country'  => $country,
				's1_gender2'  => $gender2,
				's1_country2' => $country2,
			),
			array( '%d', '%s', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s' )
		);
		$rid = $wpdb->insert_id;
		$rn = 'M' . $rid;
		
		if ($wpdb->last_error !== '') return $wpdb->last_error;
		
		//update session with new room
		$wpdb->update(
			$table_sessions,
			array( 'rid' => $rid, 'room' => $rn ),
			array( 'id' => $sessionID ),
			array( '%d', '%s' ),
			array( '%d' )
		);


		//room id
		return $rid;
	}
		
	/**
		 * Retrieves the best guess of the client's actual IP address.
		 * Takes into account numerous HTTP proxy headers due to variations
		 * in how different ISPs handle IP addresses in headers between hops.
		 */
			static function get_ip_address() {
				$ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR');
				foreach ($ip_keys as $key) {
					if (array_key_exists($key, $_SERVER) === true) {
						$server_value = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
						foreach (explode(',', $server_value) as $ip) {
							// trim for safety measures
							$ip = trim($ip);
							// attempt to validate IP
						if (self::validate_ip($ip)) {
							return $ip;
						}
					}
					}
				}

				return isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : false;
			}

		/**
		 * Ensures an ip address is both a valid IP and does not fall within
		 * a private network range.
		 */
		static function validate_ip($ip)
		{
			if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
				return false;
			}
			return true;
		}
	
	
	
		static function appSfx()
	{
		//sound effects sources

		$base = dirname(plugin_dir_url(__FILE__)) . '/sounds/';


		return array(
			'message' => $base . 'message.mp3',
			'hello' => $base . 'hello.mp3',
			'leave' => $base . 'leave.mp3',
			'call' => $base . 'call.mp3',
			'warning' => $base . 'warning.mp3',
			'error' => $base . 'error.mp3',
			'buzz' => $base . 'buzz.mp3',
		);
	}


	static function appText()
	{
		//implement translations

		//returns texts
		return array(
            'Please wait for the current request, then try again.' => __( 'Please wait for the current request, then try again.', 'webcam-2way-videochat' ),
            'The request could not be confirmed. Check the connection before trying again.' => __( 'The request could not be confirmed. Check the connection before trying again.', 'webcam-2way-videochat' ),
            'Voice consultation request' => __( 'Voice consultation request', 'webcam-2way-videochat' ),
            'Private call request' => __( 'Private call request', 'webcam-2way-videochat' ),
            'Cancel' => __( 'Cancel', 'webcam-2way-videochat' ),
            'Microphone level' => __( 'Microphone level', 'webcam-2way-videochat' ),

            'End call' => __( 'End call', 'webcam-2way-videochat' ),
            'Start microphone' => __( 'Start microphone', 'webcam-2way-videochat' ),
            'Stop microphone' => __( 'Stop microphone', 'webcam-2way-videochat' ),
            'Mute microphone' => __( 'Mute microphone', 'webcam-2way-videochat' ),
            'Unmute microphone' => __( 'Unmute microphone', 'webcam-2way-videochat' ),
            'Billing connection delayed. End the call if this continues.' => __( 'Billing connection delayed. End the call if this continues.', 'webcam-2way-videochat' ),
            'Please wait for the current request, then try again.' => __( 'Please wait for the current request, then try again.', 'webcam-2way-videochat' ),
            'The request could not be confirmed. Check the connection before trying again.' => __( 'The request could not be confirmed. Check the connection before trying again.', 'webcam-2way-videochat' ),

			'Send' => __('Send', 'webcam-2way-videochat'),
			'Type your message' => __('Type your message', 'webcam-2way-videochat'),

			'Chat' => __('Chat', 'webcam-2way-videochat'),
			'Camera' => __('Camera', 'webcam-2way-videochat'),
			'Users' => __('Users', 'webcam-2way-videochat'),
			'Options' => __('Options', 'webcam-2way-videochat'),
			'Files' => __('Files', 'webcam-2way-videochat'),
			'Presentation' => __('Presentation', 'webcam-2way-videochat'),

			'Tap for Sound' => __('Tap for Sound', 'webcam-2way-videochat'),
			'Enable Audio' => __('Enable Audio', 'webcam-2way-videochat'),
			'Mute' => __('Mute', 'webcam-2way-videochat'),
			'Reload' => __('Reload', 'webcam-2way-videochat'),

			'Packet Loss: Download Connection Issue' => __('Packet Loss: Download Connection Issue', 'webcam-2way-videochat'),
			'Packet Loss: Upload Connection Issue'  => __('Packet Loss: Upload Connection Issue', 'webcam-2way-videochat'),

			'Broadcast' => __('Broadcast', 'webcam-2way-videochat'),
			'Stop Broadcast' => __('Stop Broadcast', 'webcam-2way-videochat'),
			'Make a selection to start!' => __('Make a selection to start!', 'webcam-2way-videochat'),

			'Gift' => __('Gift', 'webcam-2way-videochat'),
			'Gifts' => __('Gifts', 'webcam-2way-videochat'),

			'Lights On' => __('Lights On', 'webcam-2way-videochat'),
			'Dark Mode' => __('Dark Mode', 'webcam-2way-videochat'),
			'Enter Fullscreen' => __('Enter Fullscreen', 'webcam-2way-videochat'),
			'Exit Fullscreen' => __('Exit Fullscreen', 'webcam-2way-videochat'),

			'Site Menu' => __('Site Menu', 'webcam-2way-videochat'),

			'Next' => __('Next', 'webcam-2way-videochat'),
			'Next: Random Videochat Room' => __('Next: Random Videochat Room', 'webcam-2way-videochat'),

			'Profile' => __('Profile', 'webcam-2way-videochat'),
			'Show' => __('Show', 'webcam-2way-videochat'),

			'Private Call' => __('Private Call', 'webcam-2way-videochat'),
			'Exit' => __('Exit', 'webcam-2way-videochat'),

		);
	}


	static function is_true($val, $return_null=false)
	{
		$boolval = ( is_string($val) ? filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : (bool) $val );
		return $boolval===null && !$return_null ? false : $boolval;
	}


	static function notificationMessage($message, $session, $privateUID = 0, $meta = null)
	{
		//adds a notification from server, only visible to user

		$ztime = time();

		global $wpdb;
		$table_chatlog = self::db_table( "vw_2w_chatlog" );

		if (!$meta) $meta = array();
		$metaS = serialize($meta);

		$wpdb->insert(
			$table_chatlog,
			array(
				'username'    => $session->username,
				'room'        => $session->room,
				'room_id'     => $session->rid,
				'message'     => $message,
				'mdate'       => $ztime,
				'type'        => 3,
				'user_id'     => $session->uid,
				'meta'        => $metaS,
				'private_uid' => $privateUID,
			),
			array( '%s', '%s', '%d', '%s', '%d', '%d', '%d', '%s', '%d' )
		);

		//todo maybe: also update chat log file

		return $wpdb->insert_id;
	}


	static function autoMessage($message, $session, $privateUID = 0, $meta = null)
	{
		//adds automated user message from server, automatically generated by user action

		$ztime = time();

		global $wpdb;
		$table_chatlog = self::db_table( "vw_2w_chatlog" );

		if (!$meta) $meta = array();
		$meta['automated'] = true;
		$metaS = serialize($meta);

		if (!$session) $session = (object) array('username' => 'System', 'room' => 'System', 'rid' => 0, 'uid' => get_current_user_id() );

		$wpdb->insert(
			$table_chatlog,
			array(
				'username'    => $session->username,
				'room'        => $session->room,
				'room_id'     => $session->rid,
				'message'     => $message,
				'mdate'       => $ztime,
				'type'        => 2,
				'user_id'     => $session->uid,
				'meta'        => $metaS,
				'private_uid' => $privateUID,
			),
			array( '%s', '%s', '%d', '%s', '%d', '%d', '%d', '%s', '%d' )
		);

		return $wpdb->insert_id;
	}


	//! WebRTC
		static function webrtcStreamQuery($userID, $postID, $broadcaster, $stream_webrtc, $options = null, $transcoding = 0, $room ='', $privateUID = 0)
		{
			// TODO: Verify the migrated web key with the external Wowza module and configuration.

			if ( ! is_array( $options ) || empty( $options['webKey'] ) || 'VideoWhisper' === $options['webKey'] ) $options = self::getOptions();
			$clientIP = self::get_ip_address();

			if (!$room) $room = $stream_webrtc; //same as stream name

			if ($broadcaster)
			{
				$key = md5('vw' . $options['webKey'] . $userID . $postID);

			}
			else
			{
				$key = md5('vw' . $options['webKey']. $postID );
			}

			$streamQuery = sanitize_file_name($stream_webrtc) . '?channel_id=' . intval($postID) . '&userID=' . urlencode(intval($userID)) . '&key=' . urlencode($key) . '&ip=' . urlencode($clientIP) . '&transcoding=' . $transcoding . '&room=' . urlencode(sanitize_file_name($room)). '&privateUID=' . intval($privateUID);
			return $streamQuery;

		}


	static function appRoom($rm, $session, $options, $match = 0,  $welcome = '')
	{
		//private call room parameters, specific for this user

		$room = array();

		
		$room['ID'] = $rm->id;

		if (!$options) $options = self::getOptions();
		
		$room['serverType'] = $options['serverType'] ?? 'videowhisper'; //wowza/videowhisper

		$userMeta = array();
		if ($session->meta) $userMeta = unserialize( $session->meta, array( 'allowed_classes' => false ) );
		if (!is_array($userMeta)) $userMeta = array();

		if (!array_key_exists('watch', $userMeta)) 
		{
		  if ($match) $watch = 0;
		  if ($session->broadcaster) $watch = $rm->client;
		  else $watch = $rm->owner ?? 0;	  
		}
		else $watch = $userMeta['watch'];
		
		$room['screen'] = 'Way2Screen'; //private 2 way video screen
		if ($room['audioOnly'] ?? false ) $room['screen'] = 'Way2AudioScreen'; //2 way audio only mode
		if ($room['textOnly'] ?? false ) $room['screen'] = 'TextScreen'; //text only mode

		$room['privateUID'] = 0;

		$room['welcomeImage'] = dirname(plugin_dir_url(__FILE__)) . '/images/users2.png';

		if (!$match)
		{
		/* translators: 1: Booth name, 2: Username. */
		$room['welcome'] = sprintf( __( 'Welcome to private booth "%1$s", %2$s!', 'webcam-2way-videochat' ), sanitize_file_name($rm->name), $session->username) ;
		if ($session->broadcaster) $room['welcome'] .= "\n".__('You are room owner.', 'webcam-2way-videochat');
		if ( ! empty( $room['audioOnly'] ) ) $room['welcome'] .= "\n" . sprintf(
			/* translators: %s: Chat type, e.g. Audio chat. */
			__( 'Chat Type: %s', 'webcam-2way-videochat' ), __( 'Audio chat', 'webcam-2way-videochat' ) );
		if ( ! empty( $room['textOnly'] ) ) $room['welcome'] .= "\n" . sprintf(
			/* translators: %s: Chat type, e.g. Text chat. */
			__( 'Chat Type: %s', 'webcam-2way-videochat' ), __( 'Text chat', 'webcam-2way-videochat' ) );
		}
		else 
		{
					global $wpdb;
					$table_sessions = $wpdb->prefix . "vw_2w_sessions";
					
			/* translators: 1: Match booth ID, 2: First session ID, 3: Second session ID, 4: Username, 5: Session ID. */
			$room['welcome'] = sprintf( __( 'Welcome to this random match booth %1$d:%2$d-%3$d, %4$s #%5$d!', 'webcam-2way-videochat' ), $rm->id, $rm->s1, $rm->s2, $session->username, $session->id);
			
			if ( $options['matchmaking'] )
			{
				[ $gender, $country, $gender2, $country2 ] = self::getFilters();
				if ($gender || $country) $room['welcome'] .= "\n" . sprintf(
					/* translators: 1: Own gender, 2: Own country, 3: Gender looked for (or "any user"), 4: Country looked for (or "any location"). */
					__( 'Matchmaking: You are %1$s from %2$s looking for %3$s from %4$s.', 'webcam-2way-videochat' ), $gender, $country, $gender2 ? $gender2 : __( 'any user', 'webcam-2way-videochat' ), $country2 ? $country2 : __( 'any location', 'webcam-2way-videochat' ) );
			}

			if ($rm->s1 == $session->id && !$rm->s2 ) $room['welcome'] .= "\n " .  __('⏳ No waiting user was found. You are waiting for a new user to enter.', 'webcam-2way-videochat');
			//otherwise it can be s1 or s2 in match

		}
		//$room['welcome'] .= "\n Meta: " . $pSession->meta;

		if ($match)
		{
			$streamBroadcast = 'M' . $rm->id . '_' . $session->id;
			$streamPlayback = 'M' . $rm->id  . '_' . $watch;
			
			
			$room['streamBroadcast'] = self::webrtcStreamQuery($session->id, $rm->id, 1, $streamBroadcast, $options, 0, 'M' . $rm->id);
			$room['streamPlayback'] = self::webrtcStreamQuery($session->id, $rm->id, 0, $streamPlayback, $options, 0, 'M' . $rm->id);
			
			//	$room['welcome'] .= "\n out:$streamBroadcast in:$streamPlayback";
			//	$room['welcome'] .= "\n StreamPlayback: " . $room['streamPlayback'];

		}
		else
		{
		//special private streams based on user id
		$streamBroadcast = sanitize_file_name($rm->name) . '_' . ($session->broadcaster ? $session->uid : $session->id);
		$streamPlayback = sanitize_file_name($rm->name) . '_' . $watch;
		
		$room['streamBroadcast'] = self::webrtcStreamQuery($session->uid, $rm->id, 1, $streamBroadcast, $options, 0, $rm->name);
		$room['streamPlayback'] = self::webrtcStreamQuery($session->uid, $rm->id, 0, $streamPlayback, $options, 0, $rm->name);
		}

		//in 2w always receive broadcast keys

		$room['streamUID'] = intval($watch);
		
		$room['actionPrivate'] = false;
		$room['actionPrivateClose'] = false;

		$room['actionID'] = $actionID ?? 0;
		//$room['welcome'] .= "\n--- " . serialize($room);

		//$other = get_userdata($privateUID);

		//custom buttons
		$actionButtons = array();

		//exit
		$pid = absint( $options['p_videowhisper_videochat_manage'] ?? 0 );
		$url = $pid ? get_permalink( $pid ) : home_url( '/' );
		//_ will be added to target
		$actionButtons['exitDashboard'] = array('name'=> 'exitDashboard', 'icon'=>'close', 'color'=> 'red', 'floated'=>'right', 'target' => 'top', 'url'=> $url,'text'=>'', 'tooltip'=> __('Exit', 'webcam-2way-videochat'));
		$room['actionButtons'] = $actionButtons;

		if ($match) 
		{
			$room['next'] = true;
			$room['welcome'] .= "\n ➡️ " .  __('Use Next button to find a different match.', 'webcam-2way-videochat');

		}
	
		$room['welcome'] .= $welcome;
	
		return $room;

	}
	
	
	static function appRoomUsers($roomID, $options, $match = 0)
	{
		
		global $wpdb;
		$table_sessions = self::db_table( "vw_2w_sessions" );
	

		//clean old sessions
		$exptime=time()-$options['sessionExpire'];
		$wpdb->query( $wpdb->prepare( "DELETE FROM `$table_sessions` WHERE edate < %d", $exptime ) );
				
				

		$webStatusInterval = $options['webStatusInterval'] ?? 60;
		if ($webStatusInterval < 10) $webStatusInterval = 60;

		global $wpdb;
		$table_sessions = self::db_table( "vw_2w_sessions" );

		$ztime = time();

		//update room user list

		$items = array();
		

		//list current
		$sqlRows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE rid = %d AND status = 0 ORDER BY broadcaster DESC, username ASC, edate DESC", $roomID ) );

		$no = 0;
		if ($wpdb->num_rows>0)
			foreach ($sqlRows as $sqlRow)
			{
				$userMeta = array();
				if ($sqlRow->meta) $userMeta = unserialize( $sqlRow->meta, array( 'allowed_classes' => false ) );
				if (!is_array($userMeta)) $userMeta = array();

				$roomMeta = unserialize( $sqlRow->roptions, array( 'allowed_classes' => false ) );
				if (!is_array($roomMeta)) $roomMeta = array();

				$item = [];
				if (!$match) $item['userID'] = intval($sqlRow->uid);
				else $item['userID'] = intval($sqlRow->id);
				
				$item['userName'] = sanitize_file_name($sqlRow->username);
				if (!$item['userName']) $item['userName'] = '#' . $sqlRow->id;

				$item['sdate'] = intval($sqlRow->sdate);
				$item['updated'] = intval($sqlRow->edate);
				$item['avatar'] = get_avatar_url($sqlRow->uid, array('default'=> dirname(plugin_dir_url(__FILE__)).'/images/avatar.png'));
				$item['rid'] = intval($sqlRow->rid);

				//buddyPress profile url
				$bp_url = '';
				if (function_exists('bp_core_get_user_domain')) $bp_url = bp_core_get_user_domain($sqlRow->uid);


				if ($sqlRow->broadcaster) $url = $options['performerProfile'] ? $options['performerProfile'] .  urlencode($sqlRow->username) : ( $bp_url ? $bp_url : get_author_posts_url($sqlRow->uid));
				else $url = ( $options['clientProfile'] ?? false ) ? $options['clientProfile'] .  urlencode($sqlRow->username) : $bp_url;



				$item['url'] = $url;

/*
				if (array_key_exists('privateUpdate', $userMeta)) if ($ztime - intval($userMeta['privateUpdate']) < $options['onlineTimeout']) $item['hide'] = true; //in private
					//if ($ztime - intval($sqlRow->edate) < $options['onlineTimeout']) $item['hide'] = true; //offline

					if (array_key_exists('userMode', $roomMeta)) if ($roomMeta['userMode'] == 'voyeur') $item['hide'] = true; //voyeur

						if ($sqlRow->broadcaster) //HLS for broadcaster
							{

							//updated external broadcast info
							if (array_key_exists('externalUpdate', $userMeta))
								if ($userMeta['externalUpdate'] < time() - $webStatusInterval) $userMeta['external'] = false; //went offline?

								if (array_key_exists('external', $userMeta)) if ($userMeta['external'])
										$item['hls'] = self::appUserHLS($sqlRow->username, $options);
						}
*/

					//include updated user meta
					$item['meta'] = array_intersect_key( $userMeta, array_flip( array( 'connected', 'connectedUpdate', 'external', 'externalUpdate', 'externalTimeout' ) ) );


				$item['order'] = ++$no;
				
				//user id for owner and session id for client (can be visitor with user id 0)
				if ($sqlRow->broadcaster) $ix = $sqlRow->uid;
				else $ix = $sqlRow->id;
				
				if ($match) $ix = $sqlRow->id;
						
				$items[$ix] = $item;
			}
		else
		{
			$item['userID'] = 0;
			$item['userName'] = 'ERROR_empty';
				$item['sql'] = '';
			$item['wpdb-last_error'] = $wpdb->last_error;
			$item['sdate'] = 0;
			$item['updated'] = 0;
			$item['meta']  = array();
			$items[0] = $item;
		}

		return $items;
	}
	
	
		static function appFail($message = null, $response = null)
	{
		if ( null === $message ) $message = __( 'Request Failed', 'webcam-2way-videochat' );

		//bad request: fail

		if (!$response) $response = array();

		$response['error'] = $message;

		$response['VideoWhisper'] = 'https://videowhisper.com';

		echo wp_json_encode($response);

		die();
	}
	
		//! user sessions vw_2w_sessions
		static function sessionValid($sessionID, $userID)
		{
			//returns true if session is valid

			global $wpdb;
			$table_sessions = self::db_table( "vw_2w_sessions" );

			$session = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d AND uid = %d AND status = 0 LIMIT 0,1", $sessionID, $userID ) );

			if ($session) return $session;
			else return false;
		}
		
	static function appUserOptions($session, $options)
	{
		return [
		'h5v_sfx' =>  self::is_true(get_user_meta($session->uid, 'h5v_sfx', true )),
		'h5v_audio' =>  self::is_true(get_user_meta($session->uid, 'h5v_audio', true )),
		'h5v_dark' => self::is_true(get_user_meta($session->uid, 'h5v_dark', true )) ,
		'h5v_reveal' => self::is_true(get_user_meta($session->uid, 'h5v_reveal', true )) ,
		'h5v_reveal_warmup' => intval(get_user_meta($session->uid, 'h5v_reveal_warmup', true )),
		];
	}
	
	private static function recordingDirectory( string $base, string $room ): string|false {
		$base = $base && wp_mkdir_p( $base ) ? wp_normalize_path( (string) realpath( $base ) ) : '';
		return $base ? self::recordingSubdirectory( $base, sanitize_file_name( $room ) ) : false;
	}

	private static function recordingSubdirectory( string $parent, string $segment ): string|false {
		if ( '' === $segment || '.' === $segment || '..' === $segment || basename( $segment ) !== $segment || str_contains( $segment, '\\' ) ) {
			return false;
		}
		$directory = $parent . '/' . $segment;
		return wp_mkdir_p( $directory ) && wp_normalize_path( (string) realpath( $directory ) ) === $directory ? $directory : false;
	}

	/** Store a native WordPress upload under an exclusively reserved room filename. */
	private static function appStoreRoomUpload( $file, string $directory, array $allowed ): string|\WP_Error {
		$filename = is_array( $file ) && is_string( $file['name'] ?? null ) ? sanitize_file_name( $file['name'] ) : '';
		$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		if ( ! $filename || stripos( $filename, '.php' ) !== false || ! in_array( $ext, $allowed, true ) ) {
			return new \WP_Error( 'vw_recording_invalid_upload', __( 'Invalid file upload.', 'webcam-2way-videochat' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( ! is_string( $file['tmp_name'] ?? null ) || ! is_int( $file['error'] ?? null ) || UPLOAD_ERR_OK !== $file['error'] ) {
			return new \WP_Error( 'vw_recording_invalid_upload', __( 'Invalid file upload.', 'webcam-2way-videochat' ) );
		}
		$file['name'] = $filename;
		$upload = wp_handle_upload( $file, array( 'test_form' => false ) );
		if ( isset( $upload['error'] ) ) {
			return new \WP_Error( 'vw_recording_invalid_upload', $upload['error'] );
		}

		$source = $upload['file'];
		$stored_name = basename( $source );
		if ( stripos( $stored_name, '.php' ) !== false || ! in_array( strtolower( pathinfo( $stored_name, PATHINFO_EXTENSION ) ), $allowed, true ) ) {
			wp_delete_file( $source );
			return new \WP_Error( 'vw_recording_invalid_upload', __( 'Invalid file upload.', 'webcam-2way-videochat' ) );
		}

		$path = $directory . '/' . wp_unique_filename( $directory, $stored_name );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen,WordPress.PHP.NoSilencedErrors.Discouraged -- A disappearing staged file is reported as an upload failure.
		$input = @fopen( $source, 'rb' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen,WordPress.PHP.NoSilencedErrors.Discouraged -- Exclusive creation prevents concurrent writes from replacing a room file.
		$output = $input ? @fopen( $path, 'xb' ) : false;
		$complete = false;
		if ( $output ) {
			$size = fstat( $input );
			$copied = stream_copy_to_stream( $input, $output );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the exclusive file before publishing or removing it.
			$closed = fclose( $output );
			$complete = $size && $copied === $size['size'] && $closed;
			if ( ! $complete ) {
				wp_delete_file( $path );
			}
		}
		if ( $input ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Release the temporary upload stream.
			fclose( $input );
		}
		wp_delete_file( $source );

		return $complete ? $path : new \WP_Error( 'vw_recording_room_storage', __( 'The uploaded file could not be saved.', 'webcam-2way-videochat' ) );
	}

	static function handle_upload($file, $destination)
	{
		//ex $_FILE['myfile']
		
		$movefile = wp_handle_upload( $file, [ 'test_form' => false ] ); 
		
		if ( $movefile && ! isset( $movefile['error'] ) ) 
		{
		if (!$destination) return 0; 		
		if ( self::move_file( $movefile['file'], $destination ) ) {
			return 0;
		}
		return __( 'Could not move uploaded file.', 'webcam-2way-videochat' );
		} 
		else 
		{
		    /*
		     * Error generated by _wp_handle_upload()
		     * @see _wp_handle_upload() in wp-admin/includes/file.php
		     */
		    return $movefile['error']; //return error
		}

	}


	//!App Ajax handlers
		static function vw_2w_app()
		{
		$options = get_option('VWvideoChatOptions');
		//output clean
		if ( ob_get_level() > 0 ) ob_clean();

		//D: login, public room (1 w broadcaster/viewer), 2w private vc, status
		//TD: tips


		global $wpdb;
		$table_videocalls = self::db_table( "vw_2wrooms" );
		$table_match = self::db_table( "vw_2wmatch" ); //status: 0 waiting, 1 matched, 2 left
						
		$table_sessions = self::db_table( "vw_2w_sessions" );
		$table_chatlog = self::db_table( "vw_2w_chatlog" );

		$http_origin = get_http_origin();
		$response['http_origin'] = $http_origin;
		$response['VideoWhisper'] = 'https://videowhisper.com';


		$task = isset( $_POST['task'] ) ? sanitize_file_name( wp_unslash( $_POST['task'] ) ) : '';
		$devMode = self::is_true( isset( $_POST['devMode'] ) ? sanitize_text_field( wp_unslash( $_POST['devMode'] ) ) : false ); //app in devMode
		
		$match = boolval( isset( $_GET['match'] ) ? sanitize_text_field( wp_unslash( $_GET['match'] ) ) : false ); //random match mode

			$requestUID = intval( wp_unslash( $_POST['requestUID'] ?? 0 ) ); //directly requested private call

		//originally passed trough window after creating session
		//urlvar user_id > php var $userID

		$VideoWhisper = isset( $_POST['VideoWhisper'] ) ? (array) wp_unslash( $_POST['VideoWhisper'] ) : array();
		
		$isPerformer = 0;

		if ($VideoWhisper)
		{
			$userID = intval($VideoWhisper['userID'] ?? 0);
			$sessionID = intval($VideoWhisper['sessionID'] ?? 0);
			$roomID = intval($VideoWhisper['roomID'] ?? 0);
			$sessionKey = isset( $VideoWhisper['sessionKey'] ) ? sanitize_text_field( $VideoWhisper['sessionKey'] ) : '';

			$privateUID = intval($VideoWhisper['privateUID'] ?? 0 ); //in private call
			$roomActionID = intval($VideoWhisper['roomActionID'] ?? 0 );
		} else {
			$userID = $sessionID = $roomID = 0;
			$sessionKey = '';
			$privateUID = $roomActionID = 0;
		}

		$session = self::h5v_app_session_valid( $sessionID, $sessionKey );
		if ( ! $session ) {
			self::appFail( __( 'Invalid session. Reload the page and try again.', 'webcam-2way-videochat' ) );
		}
		// The row, rather than the client request, is the source of user identity.
		$userID = (int) $session->uid;

		if (!$match)
		{
			$rm = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_videocalls` where status = %d AND id = %d", 1, $roomID ) );				
			if (!$rm || (int) $session->rid !== (int) $roomID) self::appFail( __( 'Invalid session. Reload the page and try again.', 'webcam-2way-videochat' ) );
			$room = $roomName = $rm->name;
			$isPerfomer = ($userID == $rm->owner);

		}else
		{
			$rm = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_match` WHERE id = %d", $roomID ) );				
			if (!$rm || (int) $session->id !== (int) $rm->s1 && (int) $session->id !== (int) $rm->s2) self::appFail( __( 'Invalid session. Reload the page and try again.', 'webcam-2way-videochat' ) );
			$room = $roomName = 'M' . $roomID;
			$isPerfomer = ($sessionID == $rm->s1); //waiting
			
								
		}
		
		$postID = $roomID;
		$public_room = array();

		$ztime = time();
		

		// Handling the supported tasks:

		$response['task'] = $task;

        // Renew only for the authenticated app session and its current room.
        if ( 'socket_auth' === $task ) {
            if ( ! $match && (int) $session->rid !== $roomID ) {
                self::appFail( __( 'Invalid session. Reload the page and try again.', 'webcam-2way-videochat' ) );
            }
            wp_send_json( array( 'vwsAuth' => self::h5SocketAuth( sanitize_file_name( $session->username ), $sessionID, $options ) ) );
            return;
        }


		//handle auth / session

		if ($task != 'login')
		{
			// The app credential and server-side session were verified before room lookup.

			$userName = sanitize_file_name($session->username);	
			//update session
			$wpdb->update(
				$table_sessions,
				array( 'edate' => $ztime ),
				array( 'id' => $sessionID ),
				array( '%d' ),
				array( '%d' )
			);
			if ($match)	$wpdb->update(
				$table_match,
				array( 'edate' => $ztime ),
				array( 'id' => $roomID ),
				array( '%d' ),
				array( '%d' )
			);

		}


		if ($task == 'login')
		{
			//retrieve wp info
			//$user = get_userdata($userID);
			
			/*
			if (!$user)
			{
				//
				$isVisitor =1;
				//self::appFail('User not found: ' . $userID);

				if ($_COOKIE['htmlchat_username']) $userName = sanitize_file_name($_COOKIE['htmlchat_username']);
				else
				{
					$userName =  'G_' . base_convert(time()%36 * wp_rand(0,36*36),10,36);
					setcookie('htmlchat_username', $userName);
				}

				$isPerformer = 0;
			}*/

		$userName = sanitize_file_name($session->username);	
		
			//reset user preferences
			if ($userID)
				if (is_array($options['appSetup']))
					if (array_key_exists('User', $options['appSetup']))
						if (is_array($options['appSetup']['User']))
							foreach ($options['appSetup']['User'] as $key => $value)
							{
								$optionCurrent = get_user_meta( $userID, $key, true );

								if (empty($optionCurrent) || $options['appOptionsReset'])
								{
									update_user_meta($userID, $key, $value);
								}
							}

					//	$balance = floatval(self::balance($userID, false, $options)); //final only, not temp

					//user session parameters and info, updates
					$response['user'] = [
					'ID'=> intval($userID),
					'name'=> $userName,
					'sessionID'=> intval($sessionID),
					'sessionKey'=> self::h5v_app_session_key( $session ),
					'loggedIn'=> true,
					'balance' => 0,
					'avatar' => get_avatar_url($userID, array('default'=> dirname(plugin_dir_url(__FILE__)).'/images/avatar.png'))
					];
					
					if ($match) $response['user']['ID'] = intval($sessionID);



			//if ($userID != $rm->owner) $privateUID = $rm->owner; //the other user is room owner
			
			$response['room'] = self::appRoom($rm, $session, $options, $match);

			$response['user']['options'] = self::appUserOptions($session, $options);

		
			//config params, const
			$response['config'] = [

			'serverType' => $options['serverType'] ?? ( $options['webrtcServer'] ?? 'videowhisper' ),
			'vwsSocket' => $options['vwsSocket'],
			'vwsAuth' => self::h5SocketAuth( $userName, $sessionID, $options ),

			'wss' => $options['wsURLWebRTC'],
			'application' => $options['applicationWebRTC'],

			'videoCodec' =>  $options['webrtcVideoCodec'],
			'videoBitrate' =>  $options['webrtcVideoBitrate'],
			'audioBitrate' =>  $options['webrtcAudioBitrate'],
			'audioCodec' =>  $options['webrtcAudioCodec'],

			'snapshotInterval' => 180,
			'snapshotDisable' => true,
			
			'autoBroadcast' => false,
			'actionFullscreen' => true,
			'actionFullpage' => false,

			'serverURL' => self::h5v_app_ajax_url( $match ),
			];

			//appMenu
			if ($options['appSiteMenu']>0)
			{
				$menus = wp_get_nav_menu_items($options['appSiteMenu']);
				//https://developer.wordpress.org/reference/functions/wp_get_nav_menu_items/

				$appMenu = array();
				if (is_array($menus)) if (count($menus))
					{
						foreach ( (array) $menus as $key => $menu_item )
						{
							$appMenuItem = array();
							$appMenuItem['title'] =  $menu_item->title;
							$appMenuItem['url'] =  $menu_item->url;
							$appMenuItem['ID'] =  intval($menu_item->ID);
							$appMenuItem['parentID'] =  intval($menu_item->menu_item_parent);
							$appMenu[] = $appMenuItem;
						}

						$appMenu[] = ['title'=>'END']; // menu end (last item ignored by app)

						$response['config']['siteMenu'] = $appMenu;
					}
			}

			//translations
			$response['config']['text'] = self::appText();


			$response['config']['sfx'] = self::appSfx();


			$dashboard_id = absint( $options['p_videowhisper_videochat_manage'] ?? 0 );
			$response['config']['exitURL'] = $dashboard_id && ( $url = get_permalink( $dashboard_id ) ) ? $url : home_url( '/' );
			//$response['config']['balanceURL'] =  ( $url = get_permalink( $options['balancePage'] ) ) ? $url : get_site_url() ;

			//pass app setup config parameters
			if (is_array($options['appSetup']))
				if (array_key_exists('Config', $options['appSetup']))
					if (is_array($options['appSetup']['Config']))
						foreach ($options['appSetup']['Config'] as $key => $value)
							$response['config'][$key] = $value;


					if (!$isPerformer)
						if (array_key_exists('cameraAutoBroadcastAll', $response['config'])) $response['config']['cameraAutoBroadcast'] = $response['config']['cameraAutoBroadcastAll'];
						else $response['config']['cameraAutoBroadcast'] = '0';

						$response['config']['loaded'] = true;



		}

		$userMeta = array();
		if ($session->meta) $userMeta = unserialize( $session->meta, array( 'allowed_classes' => false ) );
		if (!is_array($userMeta)) $userMeta = array();

		$ztime = time();

		
		//check if other left
		if ($match)
		{
			//detect if other user left
			if ($rm->status == '1') //marked as matched and online?
				{
					//clean old sessions
					$exptime=$ztime-$options['sessionExpire'];
					$wpdb->query( $wpdb->prepare( "DELETE FROM `$table_sessions` WHERE edate < %d", $exptime ) );
				
				//other session ID
				if ($rm->s1 == $sessionID) $otherID = $rm->s2;
				else $otherID = $rm->s1;
				
				$otherSession = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d", $otherID ) );
				
				if (!$otherSession) 
				{
							
				//mark old session as closed
				$userMeta = ['closedBy'=>'next'];
				$userMeta['connected'] = false;
				$userMeta['connectedUpdate'] = time();
				$userMetaS = serialize($userMeta);
				$wpdb->update(
					$table_sessions,
					array( 'meta' => $userMetaS, 'status' => 3 ),
					array( 'id' => $sessionID ),
					array( '%s', '%d' ),
					array( '%d' )
				);

		
				//create new session 			
				$ztime = time();
				$ip =  self::get_ip_address();
				
				$userMeta = ['createdBy'=>'matchLeft'];
				if ( ! $session->uid ) $userMeta['h5v_guest_owner'] = self::h5v_guest_owner_digest();
				$userMetaS = serialize($userMeta);


				$wpdb->insert(
					$table_sessions,
					array(
						'session'     => $userName,
						'username'    => $userName,
						'room'        => 'M0',
						'message'     => '',
						'sdate'       => $ztime,
						'edate'       => $ztime,
						'status'      => 0,
						'type'        => 2,
						'uid'         => $session->uid,
						'rid'         => 0,
						'ip'          => $ip,
						'broadcaster' => 0,
						'meta'        => $userMetaS,
					),
					array( '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%d', '%s' )
				);
				$sessionID = $nextSessionID = $wpdb->insert_id;
				$sesson = $nextSession = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d", $sessionID ) );

	
				$nextRoom = self::nextRoomID($nextSessionID, $userName, $options);
				$nextRoomID = intval($nextRoom);
			
			if ($nextRoomID)
			{

			//updated session with new meta from nextRoomID
			$session = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d", $sessionID ) );
		
				//next room
				$response['nextRoomID'] = $nextRoomID;
				$nextRm = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_match` WHERE id = %d", $nextRoomID ) );				
				if (!$nextRm) $response['warning'] = __( 'Match room failed!', 'webcam-2way-videochat' );
				
				/* translators: 1: ID of the user that left, 2: Match booth ID, 3: First session ID, 4: Second session ID. */
				$response['warning'] = sprintf( __( 'User #%1$d left: Moving to a new match booth #%2$d:%3$d-%4$d', 'webcam-2way-videochat' ), $otherID, $nextRoomID, $nextRm->s1, $nextRm->s2 );

					
				//$wpdb->query("UPDATE `$table_sessions` SET uid='$nextSessionID WHERE id = $nextSessionID");
				

				//update match room
				//$wpdb->query("UPDATE `$table_match` SET s1='$nextSessionID', edate='$ztime' WHERE id ='$nextRoomID' AND s1='$sessionID'");				
				//$wpdb->query("UPDATE `$table_match` SET s2='$nextSessionID', edate='$ztime' WHERE id ='$nextRoomID' AND s2='$sessionID'");

				// nextRoomID updates the row metadata; keep those updates when issuing credentials.
				$nextSession = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d", $nextSessionID ) );
				//update user
				$response['user'] = [
				'ID'=> intval($nextSessionID),
				'name'=>$userName,
				'sessionID'=> intval($nextSessionID),
				'sessionKey'=> self::h5v_app_session_key( $nextSession ),
				'loggedIn'=> true,
				'balance' => 0,
				'cost' => 0,
				'avatar' => get_avatar_url($userID, array('default'=> dirname(plugin_dir_url(__FILE__)).'/images/avatar.png'))
				];
				
				//move to next room
				$response['room'] = self::appRoom($nextRm, $nextSession, $options, 1);

				$session = $nextSession;
				$rm = $nextRm;
				$changedRoom = 1;
			}
			else $response['warning'] = sprintf(
				/* translators: %s: Error details. */
				__( 'Next match error: %s', 'webcam-2way-videochat' ), $nextRoom );

					
				}
			
			}
			
			//update room		
			$wpdb->update(
				$table_match,
				array( 'edate' => $ztime ),
				array( 'id' => $roomID ),
				array( '%d' ),
				array( '%d' )
			);
		}


		$needUpdate = array();

		//process app task (other than login)
		switch ($task)
		{
			case 'login':
			case 'tick':
			break;
			
		
			case 'next':
			
				//mark old session as closed
				$userMeta = ['closedBy'=>'next'];
				$userMeta['connected'] = false;
				$userMeta['connectedUpdate'] = time();
				$userMetaS = serialize($userMeta);
				$wpdb->update(
					$table_sessions,
					array( 'meta' => $userMetaS, 'status' => 3 ),
					array( 'id' => $sessionID ),
					array( '%s', '%d' ),
					array( '%d' )
				);
				
				//create next session first				
				$ztime = time();
				$ip =  self::get_ip_address();
				$userMeta = ['createdBy'=>'next'];
				if ( ! $session->uid ) $userMeta['h5v_guest_owner'] = self::h5v_guest_owner_digest();
				$userMetaS = serialize($userMeta);
				$wpdb->insert(
					$table_sessions,
					array(
						'session'     => $userName,
						'username'    => $userName,
						'room'        => 'M0',
						'message'     => '',
						'sdate'       => $ztime,
						'edate'       => $ztime,
						'status'      => 0,
						'type'        => 2,
						'uid'         => $session->uid,
						'rid'         => 0,
						'ip'          => $ip,
						'broadcaster' => 0,
						'meta'        => $userMetaS,
					),
					array( '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%d', '%s' )
				);
				$nextSessionID = $wpdb->insert_id;
				$nextSession = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d", $nextSessionID ) );

				$session = $nextSession;

			
			$nextRoom = self::nextRoomID($nextSessionID, $userName, $options);
			$nextRoomID = intval($nextRoom);
				
			if ($nextRoomID)
			{
				//next room
				$response['nextRoomID'] = $nextRoomID;
				$nextRm = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_match` WHERE id = %d", $nextRoomID ) );				
				if (!$nextRm) $response['warning'] = __( 'Match room failed!', 'webcam-2way-videochat' );
				
				//update match room
				//$wpdb->query("UPDATE `$table_match` SET s1='$nextSessionID', edate='$ztime' WHERE id ='$nextRoomID' AND s1='$sessionID'");				
				//$wpdb->query("UPDATE `$table_match` SET s2='$nextSessionID', edate='$ztime' WHERE id ='$nextRoomID' AND s2='$sessionID'");

				$nextSession = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d", $nextSessionID ) );
				//update user
				$response['user'] = [
				'ID'=> intval($nextSessionID),
				'name'=>$userName,
				'sessionID'=> intval($nextSessionID),
				'sessionKey'=> self::h5v_app_session_key( $nextSession ),
				'loggedIn'=> true,
				'balance' => 0,
				'cost' => 0,
				'avatar' => get_avatar_url($userID, array('default'=> dirname(plugin_dir_url(__FILE__)).'/images/avatar.png'))
				];

				//move to next room
				$response['room'] = self::appRoom($nextRm, $nextSession, $options, 1, " \n 🎲" . __('You requested a new match.', 'webcam-2way-videochat'));

				$rm = $nextRm;
				$changedRoom = 1;
			}
			else $response['warning'] = sprintf(
				/* translators: %s: Error details. */
				__( 'Next match error: %s', 'webcam-2way-videochat' ), $nextRoom );
			break;
			

			case 'recorder_upload':

			$destination = self::recordingDirectory( (string) $options['uploadsPath'], $roomName );
			if ( ! $destination ) {
				self::appFail( __( 'No room for recording.', 'webcam-2way-videochat' ) );
			}
			$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
			$scenario = isset( $_POST['scenario'] ) ? sanitize_key( wp_unslash( $_POST['scenario'] ) ) : '';
			// Recordings belong to this verified two-person room, including guest rooms.
			$privateUID = 0;
			$allowed = array( 'mp3', 'ogg', 'opus', 'mp4', 'webm', 'mkv' );
			$filepath = '';
			$response['uploadCount'] = 0;
			foreach ( $_FILES as $file ) {
				$saved = self::appStoreRoomUpload( $file, $destination, $allowed );
				if ( is_wp_error( $saved ) ) {
					$response['warning'] = $saved->get_error_message();
					continue;
				}
				$filepath = $saved;
				$response['uploadRecLastF'] = wp_basename( $filepath );
				$response['uploadRecLastExt'] = strtolower( pathinfo( $filepath, PATHINFO_EXTENSION ) );
				++$response['uploadCount'];
			}
			if ( ! $filepath ) {
				$response['warning'] = __( 'Recording upload failed: file missing!', 'webcam-2way-videochat' );
			}

			if ( $filepath && empty( $response['warning'] ) && 'chat' === $scenario )
			{
				$url = self::path2url($filepath);

				$response['recordingUploadSize'] = filesize($filepath);
				$response['recordingUploadURL'] = $url;

				$messageText = '';
				$messageUser = $userName;
				$userAvatar = get_avatar_url($userID, array('default'=> dirname(plugin_dir_url(__FILE__)).'/images/avatar.png'));
				$messageUserAvatar = esc_url_raw($userAvatar);

				$meta = array(
					'userAvatar' => $messageUserAvatar,
				);

				if ($mode == 'video') $meta['video']= $url;
				else $meta['audio']= $url;

					$metaS = serialize($meta);

					//msg type: 2 web, 1 flash, 3 own notification
					$wpdb->insert(
						$table_chatlog,
						array(
							'username'    => $messageUser,
							'room'        => $roomName,
							'room_id'     => $roomID,
							'message'     => $messageText,
							'mdate'       => $ztime,
							'type'        => 2,
							'user_id'     => $userID,
							'meta'        => $metaS,
							'private_uid' => $privateUID,
						),
						array( '%s', '%s', '%d', '%s', '%d', '%d', '%d', '%s', '%d' )
					);

					$response['insertID'] =  $wpdb->insert_id;

				//also update chat log file
				if ($roomName) if ($messageText)
					{

						$messageText = strip_tags($messageText,'<p><a><img><font><b><i><u>');

						$messageText = wp_date("F j, Y, g:i a", $ztime) . " <b>$userName</b>: $messageText <audio controls src='$url'></audio>";


						$day=wp_date("y-M-j",time());

						self::append_log_line($destination . "/Log$day.html", $messageText."<BR>");
					}
			}

			break;

		case 'options':

			$name = isset( $_POST['name'] ) ? sanitize_file_name( wp_unslash( $_POST['name'] ) ) : '';
			$value = isset( $_POST['value'] ) ? sanitize_file_name( wp_unslash( $_POST['value'] ) ) : '';

			if (!in_array($name, ['requests_disable', 'room_private', 'calls_only', 'group_disabled', 'room_slots', 'room_conference', 'conference_auto', 'room_audio', 'room_text','vw_presentationMode', 'h5v_audio', 'h5v_sfx', 'h5v_dark', 'h5v_reveal', 'h5v_reveal_warmup', 'party', 'party_reserved', 'stream_record', 'stream_record_all', 'stream_record_private'])) self::appFail('Preference not supported!');

			if (substr($name,0,3) == 'h5v') $userOption = 1;
			else $userOption = 0;

			if (!is_user_logged_in()) break; //visitors don't edit any preferences

			if (!$session->broadcaster && !$userOption)
			{
				$response['warning'] = __('Only room owner can edit room options.', 'webcam-2way-videochat') ;
				break;
			}

			if ($userOption)
			{
				update_user_meta($userID, $name, $value);
				update_user_meta($userID, 'updated_options', time());
				$needUpdate['user'] = 1;
			}
			else
			{
				
				$response['warning'] = __( 'Not implemented.', 'webcam-2way-videochat' ) ;
				//update_post_meta($postID, $name, $value);
				//update_post_meta($postID, 'updated_options', time());
			}

			$needUpdate['options'] = 1;



			break;

			case 'update':
				//something changed - let everybody know (later implementation - selective updates, triggers)
				$update = isset( $_POST['update'] ) ? sanitize_file_name( wp_unslash( $_POST['update'] ) ) : '';
			// update_post_meta($postID, 'updated_' . $update, time());
			$needUpdate[$update] = 1;

			break;

		case 'media':
			//notify user media (streaming) updates

			$connected = ( isset( $_POST['connected'] ) && 'true' === sanitize_text_field( wp_unslash( $_POST['connected'] ) ) );

			$userMeta = array();
		if ($session->meta) $userMeta = unserialize( $session->meta, array( 'allowed_classes' => false ) );
			if (!is_array($userMeta)) $userMeta = array();

			//if ($options['debugMode']) $userMeta['updateMediaMeta'] = $session->meta;

			$userMeta['connected'] = $connected;
			// The player requires the first connected update to follow the session start.
			$userMeta['connectedUpdate'] = $connected ? max( time(), (int) $session->sdate + 1 ) : time();

			//also update external broadcast info on web media publishing
			$webStatusInterval = $options['webStatusInterval'] ?? 60;
			if ($webStatusInterval < 10) $webStatusInterval = 60;

			if (array_key_exists('externalUpdate', $userMeta))
				if ($userMeta['externalUpdate'] < time() - $webStatusInterval) $userMeta['external'] = false;

				$userMetaS = serialize($userMeta);

				$wpdb->update(
					$table_sessions,
					array( 'meta' => $userMetaS ),
					array( 'id' => $session->id ),
					array( '%s' ),
					array( '%d' )
				);
		
			break;

	case 'message':

				$message = isset( $_POST['message'] ) ? (array) map_deep( wp_unslash( $_POST['message'] ), 'sanitize_text_field' ) : array(); //array

			$messageText = wp_encode_emoji( sanitize_textarea_field( $message['text'] ?? '' ) );
			$messageUser = sanitize_text_field( $message['userName'] ?? '' );
			$messageUserAvatar = esc_url_raw( $message['userAvatar'] ?? '' );

			$meta = array(
				'notification'=>sanitize_text_field( $message['notification'] ?? '' ),
				'userAvatar' => $messageUserAvatar,
				'mentionMessage' => intval($message['mentionMessage'] ?? 0),
				'mentionUser'=> sanitize_text_field($message['mentionUser'] ?? '')
			);
			
			$metaS = serialize($meta);

			if (!$privateUID)  $privateUID = 0; //public room

			//msg type: 2 web, 1 flash, 3 own notification
			$wpdb->insert(
				$table_chatlog,
				array(
					'username'    => $messageUser,
					'room'        => $roomName,
					'room_id'     => $roomID,
					'message'     => $messageText,
					'mdate'       => $ztime,
					'type'        => 2,
					'user_id'     => $userID,
					'meta'        => $metaS,
					'private_uid' => $privateUID,
				),
				array( '%s', '%s', '%d', '%s', '%d', '%d', '%d', '%s', '%d' )
			);

			$response['insertID'] =  $wpdb->insert_id;

			//also update chat log file
			if ($roomName) if ($messageText)
				{

					$messageText = strip_tags($messageText,'<p><a><img><font><b><i><u>');

					$messageText = wp_date("F j, Y, g:i a", $ztime) . " <b>$userName</b>: $messageText";

					//generate same private room folder for both users
					if ($privateUID)
					{
						if ($isPerformer) $proom = $userID . "_" . $privateUID; //performer id first
						else $proom = $privateUID ."_". $userID;
					}

					$dir = sanitize_text_field( $options['uploadsPath'] );
					if (!file_exists($dir)) wp_mkdir_p($dir);

					$dir.="/$roomName";
					if (!file_exists($dir)) wp_mkdir_p($dir);

/*
					if ($proom)
					{
						$dir.="/$proom";
							if (!file_exists($dir)) wp_mkdir_p($dir);
					}
*/
					$day=wp_date("y-M-j",time());

					self::append_log_line($dir."/Log$day.html", $messageText."<BR>");
				}



			break;
			
	
			default:
			/* translators: %s: Task name. */
			$response['warning'] = sprintf( __( 'Not implemented in this integration: %s', 'webcam-2way-videochat' ), esc_html( $task ) );
		}
		
		
		//update room and users
		$users = self::appRoomUsers($roomID, $options, $match);
		
		//is watching correct client?
		if ($isPerfomer && !$match) 
		{
			$watching = 1;
		
			if (!array_key_exists('watch', $userMeta)) $watching = 0;
			else if ($userMeta['watch'] != $rm->client) $watching = 0;
			
			$clientSession = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE status = %d AND id = %d", 0, $rm->client ) );

			if (!$watching && $clientSession)
			{
				$userMeta['watch'] = $rm->client;
			
				$userMetaS = serialize($userMeta);
	
				//update session
				$wpdb->update(
					$table_sessions,
					array( 'meta' => $userMetaS ),
					array( 'id' => $sessionID ),
					array( '%s' ),
					array( '%d' )
				);
				$session = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d", $sessionID ) );

				$response['room'] = self::appRoom($rm, $session, $options, $match, "\n 👤 Client Entered:" . $clientSession->username . ' #' . $clientSession->uid . '/' . $clientSession->id );
			}	
		}
		
		if ($match)
		{
			//watch available and not applied
			if (!( $userMeta['watchConfirm'] ?? false ) && ( $userMeta['watch'] ?? false ) )
			{
				$userMeta['watchConfirm'] = 1;
				$userMetaS = serialize($userMeta);
				//update session
				$wpdb->update(
					$table_sessions,
					array( 'meta' => $userMetaS ),
					array( 'id' => $sessionID ),
					array( '%s' ),
					array( '%d' )
				);
				$session = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d", $sessionID ) );

				$clientSession = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d", $userMeta['watch'] ) );
				$response['room'] = self::appRoom($rm, $session, $options, $match, "\n 👤 User Matched: " . $clientSession->username . ' #' . $clientSession->id );
			}
		}

		$response['roomUpdate']['users'] = $users; //always update online users list
		$response['roomUpdate']['updated'] = $ztime;

		//update time
		$lastMessage = intval($_POST['lastMessage'] ?? 0 );
		$lastMessageID = intval($_POST['lastMessageID'] ?? 0 );


		//retrieve only messages since user came online / updated
		$sdate = 0;
		if ($session) $sdate = $session->sdate;
		$startTime = max($sdate, $lastMessage);

		$response['startTime'] = $startTime;


		//!messages

		//clean old chat logs
		$closeTime = time() - 900; //only keep for 15min
		$wpdb->query( $wpdb->prepare( "DELETE FROM `$table_chatlog` WHERE mdate < %d", $closeTime ) );


		$items = array();

		if ($privateUID) {
			$sqlRows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM (SELECT * FROM `$table_chatlog` WHERE room = %s AND (type < 3 OR (type=3 AND user_id = %d AND username = %s)) AND ( (private_uid = %d AND user_id = %d) OR (private_uid = %d AND user_id = %d) ) AND mdate >= %d AND mdate <= %d AND id > %d ORDER BY mdate DESC LIMIT 0,100) items ORDER BY mdate ASC",
					$roomName,
					$userID,
					$userName,
					$privateUID,
					$userID,
					$userID,
					$privateUID,
					$startTime,
					$ztime,
					$lastMessageID
				)
			);
		} else {
			$sqlRows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM (SELECT * FROM `$table_chatlog` WHERE room = %s AND (type < 3 OR (type=3 AND user_id = %d AND username = %s)) AND private_uid = 0 AND mdate >= %d AND mdate <= %d AND id > %d ORDER BY mdate DESC LIMIT 0,100) items ORDER BY mdate ASC",
					$roomName,
					$userID,
					$userName,
					$startTime,
					$ztime,
					$lastMessageID
				)
			);
		}

		$idMax = 0;
		if ($wpdb->num_rows>0) foreach ($sqlRows as $sqlRow)
			{
				$item = [];

				$item['ID'] = intval($sqlRow->id);

				if ($item['ID']>$idMax) $idMax = $item['ID'];

				$item['userName'] = $sqlRow->username;
				$item['userID'] = intval($sqlRow->user_id);

				$item['text'] = html_entity_decode($sqlRow->message);
				$item['time'] = intval($sqlRow->mdate * 1000); //time in ms for js

				//avatar
				$uid  = $sqlRow->user_id;
				if (!$uid)
				{
					$wpUser = get_user_by($userName, $sqlRow->username);
					if (!$wpUser) $wpUser = get_user_by('login', $sqlRow->username);
					$uid = $wpUser->ID;
				}

				$item['userAvatar'] = get_avatar_url($uid);

				//meta
				if ($sqlRow->meta)
				{
					$meta = unserialize( $sqlRow->meta, array( 'allowed_classes' => false ) );
					foreach ($meta as $key=>$value) $item[$key] = $value;

					$item['notification'] =  ($meta['notification'] == 'true'?true:false);
				}

				if ($sqlRow->type == 3) $item['notification'] = true;

				$items[] = $item;
			}

		$response['messages'] = $items; //messages list

		$response['timestamp'] = $ztime; //update time

		$response['lastMessageID'] = $idMax;

		///update message
	
			echo wp_json_encode($response);
			die();

			// phpcs:enable WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
			}

		static function countryOptions()
		{
			return array(
				"AF" => "Afghanistan",
				"AL" => "Albania",
				"DZ" => "Algeria",
				"AS" => "American Samoa",
				"AD" => "Andorra",
				"AO" => "Angola",
				"AI" => "Anguilla",
				"AQ" => "Antarctica",
				"AG" => "Antigua and Barbuda",
				"AR" => "Argentina",
				"AM" => "Armenia",
				"AW" => "Aruba",
				"AU" => "Australia",
				"AT" => "Austria",
				"AZ" => "Azerbaijan",
				"BS" => "Bahamas",
				"BH" => "Bahrain",
				"BD" => "Bangladesh",
				"BB" => "Barbados",
				"BY" => "Belarus",
				"BE" => "Belgium",
				"BZ" => "Belize",
				"BJ" => "Benin",
				"BM" => "Bermuda",
				"BT" => "Bhutan",
				"BO" => "Bolivia",
				"BA" => "Bosnia and Herzegovina",
				"BW" => "Botswana",
				"BV" => "Bouvet Island",
				"BR" => "Brazil",
				"IO" => "British Indian Ocean Territory",
				"BN" => "Brunei Darussalam",
				"BG" => "Bulgaria",
				"BF" => "Burkina Faso",
				"BI" => "Burundi",
				"KH" => "Cambodia",
				"CM" => "Cameroon",
				"CA" => "Canada",
				"CV" => "Cape Verde",
				"KY" => "Cayman Islands",
				"CF" => "Central African Republic",
				"TD" => "Chad",
				"CL" => "Chile",
				"CN" => "China",
				"CX" => "Christmas Island",
				"CC" => "Cocos (Keeling) Islands",
				"CO" => "Colombia",
				"KM" => "Comoros",
				"CG" => "Congo",
				"CD" => "Congo, the Democratic Republic of the",
				"CK" => "Cook Islands",
				"CR" => "Costa Rica",
				"CI" => "Cote D'Ivoire",
				"HR" => "Croatia",
				"CU" => "Cuba",
				"CY" => "Cyprus",
				"CZ" => "Czech Republic",
				"DK" => "Denmark",
				"DJ" => "Djibouti",
				"DM" => "Dominica",
				"DO" => "Dominican Republic",
				"EC" => "Ecuador",
				"EG" => "Egypt",
				"SV" => "El Salvador",
				"GQ" => "Equatorial Guinea",
				"ER" => "Eritrea",
				"EE" => "Estonia",
				"ET" => "Ethiopia",
				"FK" => "Falkland Islands (Malvinas)",
				"FO" => "Faroe Islands",
				"FJ" => "Fiji",
				"FI" => "Finland",
				"FR" => "France",
				"GF" => "French Guiana",
				"PF" => "French Polynesia",
				"TF" => "French Southern Territories",
				"GA" => "Gabon",
				"GM" => "Gambia",
				"GE" => "Georgia",
				"DE" => "Germany",
				"GH" => "Ghana",
				"GI" => "Gibraltar",
				"GR" => "Greece",
				"GL" => "Greenland",
				"GD" => "Grenada",
				"GP" => "Guadeloupe",
				"GU" => "Guam",
				"GT" => "Guatemala",
				"GN" => "Guinea",
				"GW" => "Guinea-Bissau",
				"GY" => "Guyana",
				"HT" => "Haiti",
				"HM" => "Heard Island and Mcdonald Islands",
				"VA" => "Holy See (Vatican City State)",
				"HN" => "Honduras",
				"HK" => "Hong Kong",
				"HU" => "Hungary",
				"IS" => "Iceland",
				"IN" => "India",
				"ID" => "Indonesia",
				"IR" => "Iran, Islamic Republic of",
				"IQ" => "Iraq",
				"IE" => "Ireland",
				"IL" => "Israel",
				"IT" => "Italy",
				"JM" => "Jamaica",
				"JP" => "Japan",
				"JO" => "Jordan",
				"KZ" => "Kazakhstan",
				"KE" => "Kenya",
				"KI" => "Kiribati",
				"KP" => "Korea, Democratic People's Republic of",
				"KR" => "Korea, Republic of",
				"KW" => "Kuwait",
				"KG" => "Kyrgyzstan",
				"LA" => "Lao People's Democratic Republic",
				"LV" => "Latvia",
				"LB" => "Lebanon",
				"LS" => "Lesotho",
				"LR" => "Liberia",
				"LY" => "Libyan Arab Jamahiriya",
				"LI" => "Liechtenstein",
				"LT" => "Lithuania",
				"LU" => "Luxembourg",
				"MO" => "Macao",
				"MK" => "Macedonia, the Former Yugoslav Republic of",
				"MG" => "Madagascar",
				"MW" => "Malawi",
				"MY" => "Malaysia",
				"MV" => "Maldives",
				"ML" => "Mali",
				"MT" => "Malta",
				"MH" => "Marshall Islands",
				"MQ" => "Martinique",
				"MR" => "Mauritania",
				"MU" => "Mauritius",
				"YT" => "Mayotte",
				"MX" => "Mexico",
				"FM" => "Micronesia, Federated States of",
				"MD" => "Moldova, Republic of",
				"MC" => "Monaco",
				"MN" => "Mongolia",
				"MS" => "Montserrat",
				"MA" => "Morocco",
				"MZ" => "Mozambique",
				"MM" => "Myanmar",
				"NA" => "Namibia",
				"NR" => "Nauru",
				"NP" => "Nepal",
				"NL" => "Netherlands",
				"AN" => "Netherlands Antilles",
				"NC" => "New Caledonia",
				"NZ" => "New Zealand",
				"NI" => "Nicaragua",
				"NE" => "Niger",
				"NG" => "Nigeria",
				"NU" => "Niue",
				"NF" => "Norfolk Island",
				"MP" => "Northern Mariana Islands",
				"NO" => "Norway",
				"OM" => "Oman",
				"PK" => "Pakistan",
				"PW" => "Palau",
				"PS" => "Palestinian Territory, Occupied",
				"PA" => "Panama",
				"PG" => "Papua New Guinea",
				"PY" => "Paraguay",
				"PE" => "Peru",
				"PH" => "Philippines",
				"PN" => "Pitcairn",
				"PL" => "Poland",
				"PT" => "Portugal",
				"PR" => "Puerto Rico",
				"QA" => "Qatar",
				"RE" => "Reunion",
				"RO" => "Romania",
				"RU" => "Russian Federation",
				"RW" => "Rwanda",
				"SH" => "Saint Helena",
				"KN" => "Saint Kitts and Nevis",
				"LC" => "Saint Lucia",
				"PM" => "Saint Pierre and Miquelon",
				"VC" => "Saint Vincent and the Grenadines",
				"WS" => "Samoa",
				"SM" => "San Marino",
				"ST" => "Sao Tome and Principe",
				"SA" => "Saudi Arabia",
				"SN" => "Senegal",
				"CS" => "Serbia and Montenegro",
				"SC" => "Seychelles",
				"SL" => "Sierra Leone",
				"SG" => "Singapore",
				"SK" => "Slovakia",
				"SI" => "Slovenia",
				"SB" => "Solomon Islands",
				"SO" => "Somalia",
				"ZA" => "South Africa",
				"GS" => "South Georgia and the South Sandwich Islands",
				"ES" => "Spain",
				"LK" => "Sri Lanka",
				"SD" => "Sudan",
				"SR" => "Suriname",
				"SJ" => "Svalbard and Jan Mayen",
				"SZ" => "Swaziland",
				"SE" => "Sweden",
				"CH" => "Switzerland",
				"SY" => "Syrian Arab Republic",
				"TW" => "Taiwan, Province of China",
				"TJ" => "Tajikistan",
				"TZ" => "Tanzania, United Republic of",
				"TH" => "Thailand",
				"TL" => "Timor-Leste",
				"TG" => "Togo",
				"TK" => "Tokelau",
				"TO" => "Tonga",
				"TT" => "Trinidad and Tobago",
				"TN" => "Tunisia",
				"TR" => "Turkey",
				"TM" => "Turkmenistan",
				"TC" => "Turks and Caicos Islands",
				"TV" => "Tuvalu",
				"UG" => "Uganda",
				"UA" => "Ukraine",
				"AE" => "United Arab Emirates",
				"GB" => "United Kingdom",
				"US" => "United States",
				"UM" => "United States Minor Outlying Islands",
				"UY" => "Uruguay",
				"UZ" => "Uzbekistan",
				"VU" => "Vanuatu",
				"VE" => "Venezuela",
				"VN" => "Viet Nam",
				"VG" => "Virgin Islands, British",
				"VI" => "Virgin Islands, U.s.",
				"WF" => "Wallis and Futuna",
				"EH" => "Western Sahara",
				"YE" => "Yemen",
				"ZM" => "Zambia",
				"ZW" => "Zimbabwe"
				);
		}

	}
