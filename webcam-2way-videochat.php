<?php
/*
Plugin Name: 2Way VideoCalls and Random Chat - HTML5 Webcam Videochat
Plugin URI: https://2wayvideochat.com/
Description: <strong>2Way VideoCalls and Random Chat - HTML5 Webcam Videochat</strong> provides instant web based 1 on 1 private video call rooms using HTML5 Videochat.  <a href='https://videowhisper.com/tickets_submit.php?topic=2Way+VideoCalls+Plugin'>Contact Support</a> | <a href='admin.php?page=videocalls&tab=setup'>Setup</a>
Version: 7.0.0.10
Requires at least: 6.9
Requires PHP: 8.2
Author: VideoWhisper.com
Author URI: https://videowhisper.com/
Contributors: videowhisper, VideoWhisper.com
Text Domain: webcam-2way-videochat
Domain Path: /languages/
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

defined( 'ABSPATH' ) or exit;

// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned realtime room/session tables require direct fresh reads/writes; all external values remain prepared.

require_once __DIR__ . '/inc/class-videowhisper-streaming-properties-v1.php';
require_once __DIR__ . '/inc/videochat-host.php';
require_once __DIR__ . '/inc/class-booth-bookings.php';
require_once plugin_dir_path( __FILE__ ) .'/inc/options.php';
require_once plugin_dir_path( __FILE__ ) .'/inc/h5videochat.php';
require_once plugin_dir_path( __FILE__ ) .'/inc/webcamapp.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/streaming-security.php';
require_once __DIR__ . '/inc/class-vws-crm-client-v1.php';
require_once __DIR__ . '/inc/crm-client-adapter.php';
require_once __DIR__ . '/inc/class-streaming-connect.php';
\VideoWhisper\VideoCalls\StreamingConnect\Connection::boot_legacy( 'admin.php?page=videocalls&tab=videowhisper', 'VWvideoChatOptions', 'VWvideoChat' );
require_once plugin_dir_path( __FILE__ ) .'/inc/requirements.php';

use VideoWhisper\VideoCalls;

if (!class_exists("VWvideoChat"))
{

	class VWvideoChat
	{

		use VideoWhisper\VideoCalls\Options;
		use VideoWhisper\VideoCalls\VideochatHost;
		use VideoWhisper\VideoCalls\H5Videochat;
		use VideoWhisper\VideoCalls\WebcamApp;
		use VideoWhisper\VideoCalls\StreamingSecurity;
		use VideoWhisper\VideoCalls\Requirements;

		public function __construct()
		{
            self::streamingSecurityHooks();
		}

		function VWvideoChat()
		{ 
				//constructor
				self::__construct();
		}

		//


			static function varSave($path, $var)
			{
				$wp_filesystem = self::filesystem();
				$contents      = maybe_serialize( $var );
				if ( $wp_filesystem && $wp_filesystem->put_contents( $path, $contents, FS_CHMOD_FILE ) ) {
					return;
				}

				// phpcs:ignore WordPress.WP.AlternativeFunctions -- Fallback preserves existing local cache behavior when WP_Filesystem is unavailable.
				file_put_contents( $path, $contents );
			}


			static function varLoad($path)
			{
				if (!file_exists($path)) return false;

				$wp_filesystem = self::filesystem();
				if ( $wp_filesystem ) {
					$contents = $wp_filesystem->get_contents( $path );
					if ( false !== $contents ) {
						return maybe_unserialize( $contents );
					}
				}

				// phpcs:ignore WordPress.WP.AlternativeFunctions -- Fallback preserves existing local cache behavior when WP_Filesystem is unavailable.
				$contents = file_get_contents( $path );
				if ( false === $contents ) {
					return false;
				}
				return maybe_unserialize( $contents );
			}


			static function stringSave($path, $var)
			{
				$wp_filesystem = self::filesystem();
				if ( $wp_filesystem && $wp_filesystem->put_contents( $path, $var, FS_CHMOD_FILE ) ) {
					return;
				}

				// phpcs:ignore WordPress.WP.AlternativeFunctions -- Fallback preserves existing local cache behavior when WP_Filesystem is unavailable.
				file_put_contents( $path, $var );
			}


			static function stringLoad($path)
			{
				if (!file_exists($path)) return false;

				$wp_filesystem = self::filesystem();
				if ( $wp_filesystem ) {
					$contents = $wp_filesystem->get_contents( $path );
					if ( false !== $contents ) {
						return $contents;
					}
				}

				// phpcs:ignore WordPress.WP.AlternativeFunctions -- Fallback preserves existing local cache behavior when WP_Filesystem is unavailable.
				return file_get_contents( $path );
			}


		static function plugins_loaded()
		{
			$plugin = plugin_basename(__FILE__);
			add_filter("plugin_action_links_$plugin",  array('VWvideoChat', 'settings_link') );


			//notify admin about requirements
			if ( current_user_can( 'administrator' ) ) self::requirements_plugins_loaded();

			//wp_register_sidebar_widget('videoChatWidget', 'VideoWhisper Videochat', array('VWvideoChat', 'widget') );

			//shortcodes
			add_shortcode('videowhisper_videochat_manage', array( 'VWvideoChat', 'videowhisper_videochat_manage'));
			add_shortcode('videowhisper_videochat_random', array( 'VWvideoChat', 'videowhisper_videochat_random'));
			add_shortcode('videowhisper_videochat_filters', array( 'VWvideoChat', 'videowhisper_videochat_filters'));
			VideoCalls\Booth_Bookings::register();

			$options = self::getAdminOptions();
			self::webcamAppSetup();

			//only if flash enabled
			if ($options['flash'])
			{
			//add_action( 'wp_ajax_v2wvc', array('VWvideoChat','v2wvc_callback') );
			//add_action( 'wp_ajax_nopriv_v2wvc', array('VWvideoChat','v2wvc_callback') );
			}

			//filters ajax calls
			add_action( 'wp_ajax_vw_2w_filters', array('VWvideoChat','vw_2w_filters') );
			add_action( 'wp_ajax_nopriv_vw_2w_filters', array('VWvideoChat','vw_2w_filters') );

					
			//web app ajax calls
			add_action( 'wp_ajax_vw_2w_app', array('VWvideoChat','vw_2w_app') );
			add_action( 'wp_ajax_nopriv_vw_2w_app', array('VWvideoChat','vw_2w_app') );


			//check db
			$vw2vc_db_version = "5.3.2c";

			global $wpdb;
			$table_name = $wpdb->prefix . "vw_2wsessions";
			$table_videocalls = $wpdb->prefix . "vw_2wrooms";
			$table_match = $wpdb->prefix . "vw_2wmatch";

			$table_sessions = $wpdb->prefix . "vw_2w_sessions";
			$table_chatlog = $wpdb->prefix . "vw_2w_chatlog";

			$installed_ver = get_option( "vw2vc_db_version" );

			if
			( $installed_ver != $vw2vc_db_version )
			{
				//$wpdb->flush();

		$sql = "DROP TABLE IF EXISTS `$table_match`;
		CREATE TABLE `$table_match` (
		  `id` int(11) NOT NULL auto_increment,
		  `s1` int(11) NOT NULL,
		  `s1u` varchar(64) NOT NULL,		  
		  `s2` int(11) NOT NULL,	  		  	  
		  `sdate` int(11) NOT NULL,
		  `edate` int(11) NOT NULL,
		  `status` tinyint(4) NOT NULL,
		  `s1_gender` varchar(16) NOT NULL,
		  `s1_country` varchar(32) NOT NULL,
		  `s1_gender2` varchar(16) NOT NULL,
		  `s1_country2` varchar(32) NOT NULL,
		  PRIMARY KEY  (`id`),
		  KEY `status` (`status`),
		  KEY `s1` (`s1`),
		  KEY `s2` (`s2`),
		  KEY `s1_gender` (`s1_gender`),
		  KEY `s1_country` (`s1_country`),
		  KEY `s1_gender2` (`s1_gender2`),
		  KEY `s1_country2` (`s1_country2`),
		  KEY `edate` (`edate`)		  
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT='VideoWhisper: Sessions 2015-2021@videowhisper.com' AUTO_INCREMENT=1;
				
		DROP TABLE IF EXISTS `$table_name`;
		CREATE TABLE `$table_name` (
		  `id` int(11) NOT NULL auto_increment,
		  `session` varchar(64) NOT NULL,
		  `username` varchar(64) NOT NULL,
		  `room` varchar(64) NOT NULL,
		  `message` text NOT NULL,
		  `sdate` int(11) NOT NULL,
		  `edate` int(11) NOT NULL,
		  `status` tinyint(4) NOT NULL,
		  `type` tinyint(4) NOT NULL,
		  PRIMARY KEY  (`id`),
		  KEY `status` (`status`),
		  KEY `type` (`type`),
		  KEY `room` (`room`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT='Video Whisper: Sessions - 2009-2021@videowhisper.com' AUTO_INCREMENT=1 ;

		DROP TABLE IF EXISTS `$table_videocalls`;
		CREATE TABLE `$table_videocalls` (
		  `id` int(11) NOT NULL auto_increment,
		  `name` varchar(64) NOT NULL,
		  `owner` int(11) NOT NULL,
		  `client` int(11) NOT NULL,	  		  	  
		  `access` varchar(255) NOT NULL,
		  `sdate` int(11) NOT NULL,
		  `edate` int(11) NOT NULL,
		  `status` tinyint(4) NOT NULL,
		  `type` tinyint(4) NOT NULL,
		  PRIMARY KEY  (`id`),
		  KEY `name` (`name`),
		  KEY `status` (`status`),
		  KEY `type` (`type`),
		  KEY `owner` (`owner`),
		  KEY `client` (`client`)		  
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT='Video Whisper: Rooms - 2009-2021@videowhisper.com' AUTO_INCREMENT=1;
		
		DROP TABLE IF EXISTS `$table_sessions`;
		CREATE TABLE `$table_sessions` (
		  `id` int(11) NOT NULL auto_increment,
		  `session` varchar(64) NOT NULL,
		  `username` varchar(64) NOT NULL,
		  `uid` int(11) NOT NULL,
		  `broadcaster` tinyint(4) NOT NULL,
		  `room` varchar(64) NOT NULL,
		  `rid` int(11) NOT NULL,
		  `rsdate` int(11) NOT NULL,
		  `redate` int(11) NOT NULL,
		  `roptions` text NOT NULL,
		  `meta` text NOT NULL,
		  `rmode` tinyint(4) NOT NULL,
		  `message` text NOT NULL,
		  `ip` text NOT NULL,
		  `sdate` int(11) NOT NULL,
		  `edate` int(11) NOT NULL,
		  `status` tinyint(4) NOT NULL,
		  `type` tinyint(4) NOT NULL,
		  PRIMARY KEY  (`id`),
		  KEY `status` (`status`),
		  KEY `broadcaster` (`broadcaster`),
		  KEY `type` (`type`),
		  KEY `rid` (`rid`),
		  KEY `uid` (`uid`),
		  KEY `rmode` (`rmode`),
		  KEY `rsdate` (`rsdate`),
		  KEY `redate` (`redate`),
		  KEY `sdate` (`sdate`),
		  KEY `edate` (`edate`),
		  KEY `room` (`room`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT='VideoWhisper: Sessions 2015-2019@videowhisper.com' AUTO_INCREMENT=1 ;
		
		DROP TABLE IF EXISTS `$table_chatlog`;
		CREATE TABLE `$table_chatlog` (
		  `id` int(11) unsigned NOT NULL auto_increment,
		  `username` varchar(64) NOT NULL,
		  `user_id` int(11) unsigned NOT NULL,
		  `room` varchar(64) NOT NULL,
		  `room_id` int(11) unsigned NOT NULL,
		  `message` text NOT NULL,
		  `mdate` int(11) NOT NULL,
		  `type` tinyint(4) NOT NULL,
		  `private_uid` int(11) unsigned NOT NULL,
		  `meta` TEXT,
		  PRIMARY KEY  (`id`),
		  KEY `room` (`room`),
		  KEY `mdate` (`mdate`),
		  KEY `type` (`type`),
		  KEY `private_uid` (`private_uid`),
		  KEY `user_id` (`user_id`),
		  KEY `room_id` (`room_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT='VideoWhisper: Chat Logs 2018-2019@videowhisper.com' AUTO_INCREMENT=1;
		
		";
				require_once ABSPATH . 'wp-admin/includes/upgrade.php';
				dbDelta($sql);

				if($wpdb->last_error !== '') echo 'Webcam 2 Way Videochat SQL setup error: ' . esc_html( $wpdb->last_error );

				if (!$installed_ver) add_option("vw2vc_db_version", $vw2vc_db_version);
				else update_option( "vw2vc_db_version", $vw2vc_db_version );

				$wpdb->flush();

				//update permalinks
				flush_rewrite_rules();
			}

		}


		//rewrite eula.txt

		static function init()
		{
			load_plugin_textdomain( 'webcam-2way-videochat', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

			add_rewrite_rule( 'eula.txt$', 'index.php?vw2wvc_eula=1', 'top' );
			add_rewrite_rule( 'crossdomain.xml$', 'index.php?vw2wvc_crossdomain=1', 'top' );
			add_rewrite_rule('^videochat/([0-9a-zA-Z\.\-\s_]+)/?', 'index.php?vw2wvc_room=$matches[1]', 'top');

		}


		static function query_vars( $query_vars )
		{
			$query_vars[] = 'vw2wvc_eula';
			$query_vars[] = 'vw2wvc_crossdomain';
			$query_vars[] = 'vw2wvc_room';
			return $query_vars;
		}


		static function login_redirect( $redirect_to, $request, $user )
		{

			global $user;

			//wp_users & wp_usermeta
			//$user = get_userdata(get_current_user_id());

			if ( isset( $user->roles ) && is_array( $user->roles ) )
			{
				//check for admins
				if ( in_array( 'administrator', $user->roles ) )
				{
					// redirect them to the default place
					return $redirect_to;
				} else
				{

					$options = get_option('VWvideoChatOptions');

					if (!$options['loginRedirect']) return $redirect_to;
					if ($redirectPage = get_permalink($options['loginRedirect'])) return $redirectPage;
					return $redirect_to;


				}
			} else
			{
				return $redirect_to;
			}
		}


		private static function usesWebcamCallApp( $options ) {
			return 'webcamapp' === ( $options['videoCallApp'] ?? 'html5videochat' ) && ! empty( $options['webcamAppEnabled'] );
		}

		static function parse_request( &$wp )
		{
			$error = '';

			if ( array_key_exists( 'vw2wvc_eula', $wp->query_vars ) )
			{
				$options = get_option('VWvideoChatOptions');
				echo wp_kses_post( html_entity_decode(stripslashes($options['eula_txt'])) );
				exit();
			}

			if ( array_key_exists( 'vw2wvc_crossdomain', $wp->query_vars ) )
			{
				$options = get_option('VWvideoChatOptions');
				echo esc_xml(html_entity_decode(stripslashes($options['crossdomain_xml'])));
				exit();
			}

			if ( array_key_exists( 'vw2wvc_room', $wp->query_vars ) )
			{
				// The rendered app contains a per-session credential and must not be
				// reused by a shared page cache.
				if ( ! defined( 'DONOTCACHEPAGE' ) ) {
					define( 'DONOTCACHEPAGE', true );
				}
				nocache_headers();

				$options = get_option('VWvideoChatOptions');

				$r = sanitize_file_name($wp->query_vars['vw2wvc_room']);


				//HLS if iOS detected
					$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
				$Android = stripos($agent,"Android");
				$iOS = ( strstr($agent,'iPhone') || strstr($agent,'iPod') || strstr($agent,'iPad'));

			//current user	
			$current_user = wp_get_current_user();
			
			$userID = intval($current_user->ID);
			
			if ( $userID ) {
				$userName = urlencode( $current_user->user_nicename );
			}
			
		//room	
		$room = $r;
			
				global $wpdb;
						$table_videocalls = self::db_table( "vw_2wrooms" );


					$rm = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_videocalls` where status = %d AND name = %s", 1, $room ) );
				

					if (!$rm)
					{
						/* translators: %s: Room name. */
						$error = sprintf( __( 'Room %s is not available!', 'webcam-2way-videochat' ), $room );
					}
					else if ( ! self::roomAccessAllowed( $rm, $current_user ) )
						{
							$loggedin=0;
							/* translators: %s: Room name. */
							$error = sprintf( __( 'Access is not permitted in this room (%s)!', 'webcam-2way-videochat' ), $room );
						}				
					
					if ($error)
					{
					 echo esc_html( $error );
					 exit();	
					}

			VideoCalls\Booth_Bookings::scheduled_route( $rm );

			// Webcam App owns call admission and presence on its signaling server.
			if ( self::usesWebcamCallApp( $options ) ) {
				$markup = self::webcamAppRender(
					array(
						'room' => $rm->name,
						'view' => 'CallChat',
					)
				);
				echo '<head>';
				wp_head();
				echo '</head><body>';
				VideoCalls\Booth_Bookings::client_link( $rm );
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The app renderer escapes dynamic values.
				echo $markup;
				wp_footer();
				echo '</body>';
				exit();
			}

			if ( ! $userID ) {
				// Persist the legacy display name for this browser.
				$userName = isset( $_COOKIE['htmlchat_username'] ) ? sanitize_file_name( wp_unslash( $_COOKIE['htmlchat_username'] ) ) : '';
				if ( ! $userName ) {
					$userName = 'G_' . base_convert( time() % 36 * wp_rand( 0, 36 * 36 ), 10, 36 );
					setcookie( 'htmlchat_username', $userName );
				}
			}

			$table_sessions = self::db_table( 'vw_2w_sessions' );
			//session		
				$isPerformer = $owner = ( $rm->owner == $userID ? 1 : 0 ) ;
				$roomID = $postID = intval($rm->id);
				$ztime=time();
	
					//clean old sessions
					$exptime=$ztime-$options['sessionExpire'];
					$wpdb->query( $wpdb->prepare( "DELETE FROM `$table_sessions` WHERE edate < %d", $exptime ) );


				//clientSession in this room
					$clientSession = 0;
					if ($rm->client)
					{
					$clientSession = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d AND rid = %d AND type = 1 AND status = 0 AND edate >= %d", $rm->client, $roomID, $exptime ) );
					}
	

				$ztime=time();

				$ip = self::get_ip_address();

					//online session
						$session = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE session = %s AND rid = %d AND type = 1 AND status = 0 AND ip = %s AND edate >= %d ORDER BY edate DESC LIMIT 1", $userName, $roomID, $ip, $exptime ) );
						if ( $session && ( (int) $session->uid !== $userID || ( ! $userID && ! self::h5v_guest_owner_valid( $session ) ) ) ) {
							$session = null;
						}

				$sessionID = 0;
			
			
				$userMeta = array();
				if (!$owner) $userMeta['watch'] = $rm->owner;
				else $userMeta['watch'] = $rm->client;
							
				if (!$session)
				{
					
					if ($clientSession && !$owner) if ($clientSession->ip != $ip || $clientSession->uid != $userID || ( ! $userID && ! self::h5v_guest_owner_valid( $clientSession ) ))
					{
						/* translators: 1: Username of the client already present, 2: Date and time of last activity. */
						echo esc_html( sprintf( __( 'Call is Busy. Another client is already present: %1$s Last: %2$s', 'webcam-2way-videochat' ), $clientSession->username, wp_date(DATE_RFC2822, $clientSession->edate ) ) );
						/* translators: %s: Current username. */
						echo '<br>' . esc_html( sprintf( __( 'Your username: %s', 'webcam-2way-videochat' ), $userName ) );
						exit();
					}			
						
					$userMeta['createdBy'] = 'parse_request';
					if ( ! $userID ) {
						$userMeta['h5v_guest_owner'] = self::h5v_guest_owner_digest();
						if ( ! $userMeta['h5v_guest_owner'] ) {
							echo '<div class="ui segment red">' . esc_html__( 'Unable to create a secure application session. Please reload the page.', 'webcam-2way-videochat' ) . '</div>';
							exit;
						}
					}
						if ($options['debugMode']) $userMeta['notFound'] = 'No active session for same user, room and IP.';
					

					$userMetaS = serialize($userMeta);
					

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
							'type'        => 1,
							'uid'         => $userID,
							'rid'         => $roomID,
							'ip'          => $ip,
							'broadcaster' => $owner,
							'meta'        => $userMetaS,
						),
						array( '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%d', '%s' )
					);


					$sessionID = $wpdb->insert_id;

						$session = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d", $sessionID ) );
				}
				else 
					{
						$sessionID = intval($session->id);
						
						$existingMeta = ! empty( $session->meta ) ? unserialize( $session->meta, array( 'allowed_classes' => false ) ) : array();
						$userMetaS = serialize( array_merge( is_array( $existingMeta ) ? $existingMeta : array(), $userMeta ) );

						$wpdb->update(
							$table_sessions,
							array( 'edate' => $ztime, 'meta' => $userMetaS ),
							array( 'id' => $sessionID ),
							array( '%d', '%s' ),
							array( '%d' )
						);

						$session = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table_sessions` WHERE id = %d", $sessionID ) );
				}
				
				
					//current client
					if (!$owner) {
						$wpdb->update(
							$table_videocalls,
							array( 'client' => $sessionID ),
							array( 'id' => $roomID ),
							array( '%d' ),
							array( '%d' )
						);
					}

				self::autoMessage("👤$userName #$userID/$sessionID entered", $session);


//


	$k = 0;
	$htmlCode = '';
	$dataCode = '';
	$cssCode = '';

	if ( ! self::videochatEnqueueLegacy( 'vw-videochat-webcam-2way-videochat' ) ) {
$CSSfiles = scandir(dirname(  __FILE__ ) . '/static/css/');
		foreach
		($CSSfiles as $filename)
			if (preg_match( '/\.css$/', $filename ))
				wp_enqueue_style( 'vw-call-app' . ++$k, plugin_dir_url(  __FILE__ ) . '/static/css/' . $filename, array(), (string) filemtime( dirname(  __FILE__ ) . '/static/css/' . $filename ) );

			$countMain = 0;
		$countRuntime = 0;
		$JSfiles = scandir(dirname(  __FILE__ ) . '/static/js/');
		foreach ($JSfiles as $filename)
			if ( preg_match( '/\.js$/', $filename )) // && !strstr($filename,'runtime~')
				{
				wp_enqueue_script('vw-call-app'. ++$k , plugin_dir_url(  __FILE__ ) . '/static/js/' . $filename, array(), (string) filemtime( dirname(  __FILE__ ) . '/static/js/' . $filename ), true);

				if (!strstr($filename, 'LICENSE.txt')) if (substr($filename,0,5) == 'main.') $countMain++;
					if (!strstr($filename, 'LICENSE.txt')) if (substr($filename,0,7) =='runtime') $countRuntime++;
			}






			if ($countMain>1 || $countRuntime>1) $htmlCode .=   '<div class="ui segment red">' . esc_html__( 'Warning: Possible duplicate JS files in application folder! Only latest versions should be deployed.', 'webcam-2way-videochat' ) . '</div>';
}
			echo '<head>';
			wp_head();
			
			echo '</head>';
	
			echo '<body>';
			VideoCalls\Booth_Bookings::client_link( $rm );

		$ajaxurl    = self::h5v_app_ajax_url();
		$sessionKey = self::h5v_app_session_key( $session );
		if ( ! $sessionKey ) {
			echo '<div class="ui segment red">' . esc_html__( 'Unable to create a secure application session. Please reload the page.', 'webcam-2way-videochat' ) . '</div>';
			exit;
		}
			
			$app_data = array(
				'userID'     => intval( $userID ),
				'sessionID' => intval( $sessionID ),
				'sessionKey'=> $sessionKey,
				'roomID'    => intval( $roomID ),
				'performer' => intval( $isPerformer ),
				'serverURL' => esc_url_raw( $ajaxurl ),
			);
			if ($options['whitelabel']) {
				$app_data['checkWait'] = true;
				$app_data['whitelabel'] = self::is_true( $options['whitelabel'] );
			}
			$app_data['extensions'] = \VWS_Videochat_Host_V1::config( self::videochatContext( 'legacy', 'videowhisperVideochat' ) );
$dataCode .= 'window.VideoWhisper = ' . wp_json_encode( $app_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); // each element sanitized previously

			
			$cssCode .= wp_strip_all_tags( html_entity_decode(stripslashes( sanitize_textarea_field( $options['appCSS'] ) )) );

		echo '<!--VideoWhisper.com - HTML5 Videochat web app -->'
			. '<noscript>' . wp_kses_post( sprintf(
				/* translators: 1: URL of HTML5 Videochat page, 2: URL of VideoWhisper website */
				__( 'You need to enable JavaScript to run this app. For more details see <a href="%1$s">HTML5 Videochat</a> or <a href="%2$s">contact HTML5 videochat developers</a>.', 'webcam-2way-videochat' ),
				'https://paidvideochat.com/html5-videochat/',
				'https://videowhisper.com'
			) ) . '</noscript>'
			. '<div id="videowhisperAppContainer"><div id="videowhisperVideochat"></div></div>';
		wp_print_inline_script_tag( $dataCode . ';' );
		echo '<style>#videowhisperAppContainer{display:block;min-height:725px;height:inherit;background-color:#eee;position:relative;z-index:102 !important;}#videowhisperVideochat{display:block;width:100%;height:100%;position:absolute;z-index:102 !important;}' . esc_html( $cssCode ) . '</style>';


			//room link
				$roomURL = self::roomLink( $rm->name );
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only room parameter controls whether to display the current call URL.
				$room_arg     = isset( $_GET['r'] ) ? sanitize_text_field( wp_unslash( $_GET['r'] ) ) : '';
				if ( ! $room_arg ) echo '<div class="ui segment"><h4 class="ui header">' . esc_html__( 'Call URL', 'webcam-2way-videochat' ) . '</h4>' . esc_url( $roomURL ) .'</div>';


			$state = 'block' ;
			if (!$options['videowhisper']) $state = 'none';
			if ($options['videowhisper']) echo'<div id="VideoWhisper" style="display: ' . esc_attr( $state ) . ';"><p>' . wp_kses_post( sprintf(
				/* translators: 1: URL of VideoWhisper website, 2: URL of HTML5 Videochat page */
				__( 'Powered by <a href="%1$s">VideoWhisper Live Video Site Builder</a> / <a href="%2$s">HTML5 Videochat</a>.', 'webcam-2way-videochat' ),
				'https://videowhisper.com',
				'https://paidvideochat.com/html5-videochat/'
			) ) . '</p></div>';
		
			echo '</body>';

			wp_footer();
			echo '</body>';

				exit;
				}			

			return;
		}



		static function roomAccessAllowed( $room, $user ) {
			$keys = $user->ID ? array_merge( $user->roles, array( urlencode( $user->user_nicename ), $user->user_login, $user->ID, $user->user_email, $user->display_name ) ) : array( 'Guest', 0 );
			return 1 === (int) $room->status && self::inList( $keys, $room->access );
		}

		//if any key matches any listing
		static function inList($keys, $data)
		{
			if (!$keys) return 0;
			if (!trim($data)) return 0;
			if (strtolower(trim($data)) == 'all') return 1;
			if (strtolower(trim($data)) == 'none') return 0;

			$list=explode(",", strtolower(trim($data)));
			if (in_array('all', $list)) return 1;

			foreach ($keys as $key)
				foreach ($list as $listing)
					if (strtolower(trim($key)) == trim($listing) ) return 1;

					return 0;
		}


			static function path2url($file, $Protocol='http://')
			{
				$home_host = wp_parse_url( home_url(), PHP_URL_HOST );
				$url = $Protocol . $home_host;


			//on godaddy hosting uploads is in different folder like /var/www/clients/ ..
			$upload_dir = wp_upload_dir();
			if (strstr($file, $upload_dir['basedir']))
				return  $upload_dir['baseurl'] . str_replace($upload_dir['basedir'], '', $file);

				$document_root = isset( $_SERVER['DOCUMENT_ROOT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ) : '';
				if ($document_root && strstr($file, $document_root))
					return  $url . str_replace($document_root, '', $file);

			return $url . $file;
		}



		static function roomLink($room)
		{
			$options = get_option('VWvideoChatOptions');

			switch ($options['roomLink'])
			{
			case 'rewrite':
				global $wp_rewrite;
				$name = sanitize_file_name( $room );
				if ( ! $wp_rewrite->using_permalinks() || ! preg_match( '/^[A-Za-z0-9._-]+$/D', $name ) ) {
					return add_query_arg( 'vw2wvc_room', rawurlencode( $name ), home_url( '/' ) );
				}
				return home_url( '/' . $wp_rewrite->root . 'videochat/' . rawurlencode( $name ) );

			case 'plugin':
				return plugin_dir_url( __FILE__ ) . '2wvc/?r=' . urlencode($room);
				break;
			}
		}

		static function fomanticVersion()
		{
			return '2.9.4';
		}

		static function fomanticComponentAssets( $components )
		{
			$component_map = array(
				'button'     => array( 'css' => array( 'button' ), 'js' => array() ),
				'card'       => array( 'css' => array( 'card' ), 'js' => array() ),
				'container'  => array( 'css' => array( 'container' ), 'js' => array() ),
				'divider'    => array( 'css' => array( 'divider' ), 'js' => array() ),
				'dropdown'   => array( 'css' => array( 'dropdown', 'icon', 'input', 'label', 'menu', 'transition' ), 'js' => array( 'api', 'transition', 'dropdown' ) ),
				'flag'       => array( 'css' => array( 'flag' ), 'js' => array() ),
				'form'       => array( 'css' => array( 'form', 'input' ), 'js' => array() ),
				'grid'       => array( 'css' => array( 'grid' ), 'js' => array() ),
				'header'     => array( 'css' => array( 'header', 'icon' ), 'js' => array() ),
				'icon'       => array( 'css' => array( 'icon' ), 'js' => array() ),
				'input'      => array( 'css' => array( 'input' ), 'js' => array() ),
				'label'      => array( 'css' => array( 'label' ), 'js' => array() ),
				'list'       => array( 'css' => array( 'list' ), 'js' => array() ),
				'menu'       => array( 'css' => array( 'menu' ), 'js' => array() ),
				'message'    => array( 'css' => array( 'message', 'icon' ), 'js' => array() ),
				'segment'    => array( 'css' => array( 'segment' ), 'js' => array() ),
				'table'      => array( 'css' => array( 'table' ), 'js' => array() ),
				'transition' => array( 'css' => array( 'transition' ), 'js' => array( 'transition' ) ),
			);

			$assets = array(
				'all' => false,
				'css' => array( 'reset', 'site' ),
				'js'  => array(),
			);

			foreach ( $components as $component ) {
				if ( 'all' === $component ) {
					$assets['all'] = true;
					$assets['css'] = array();
					$assets['js']  = array();
					return $assets;
				}

				$definition = $component_map[ $component ] ?? array(
					'css' => array( $component ),
					'js'  => array(),
				);

				$assets['css'] = array_merge( $assets['css'], $definition['css'] );
				$assets['js']  = array_merge( $assets['js'], $definition['js'] );
			}

			$assets['css'] = array_values( array_unique( $assets['css'] ) );
			$assets['js']  = array_values( array_unique( $assets['js'] ) );

			if ( ! empty( $assets['js'] ) ) {
				array_unshift( $assets['js'], 'site' );
				$assets['js'] = array_values( array_unique( $assets['js'] ) );
			}

			return $assets;
		}


		static function enqueueUI( $components = array( 'all' ), $args = array() )
		{
			$args = wp_parse_args(
				$args,
				array(
					'load_css'    => true,
					'load_script' => true,
				)
			);

			if ( empty( $components ) ) {
				$components = array( 'all' );
			}

			if ( ! is_array( $components ) ) {
				$components = array( $components );
			}

			$normalized_components = array();
			foreach ( $components as $component ) {
				$component = sanitize_key( (string) $component );
				if ( '' !== $component ) {
					$normalized_components[ $component ] = true;
				}
			}

			if ( empty( $normalized_components ) ) {
				$normalized_components['all'] = true;
			}

			$version = self::fomanticVersion();
			$base_url = untrailingslashit( plugin_dir_url( __FILE__ ) ) . '/js/semantic';

			$assets = self::fomanticComponentAssets( array_keys( $normalized_components ) );
			$all_style_handle = 'vw2wvc-fomantic-css-all';
			$all_script_handle = 'vw2wvc-fomantic-js-all';

			if ( $args['load_script'] ) {
				wp_enqueue_script( 'jquery' );
			}

			if ( ! empty( $assets['all'] ) ) {
				if ( $args['load_css'] ) {
					wp_enqueue_style( $all_style_handle, $base_url . '/semantic.min.css', array(), $version );
				}

				if ( $args['load_script'] ) {
					wp_enqueue_script( $all_script_handle, $base_url . '/semantic.min.js', array( 'jquery' ), $version, true );
				}

				return;
			}

			$all_style_loaded = wp_style_is( $all_style_handle, 'queue' ) || wp_style_is( $all_style_handle, 'done' );
			$all_script_loaded = wp_script_is( $all_script_handle, 'queue' ) || wp_script_is( $all_script_handle, 'done' );

			if ( $args['load_css'] && ! $all_style_loaded ) {
				foreach ( $assets['css'] as $component ) {
					wp_enqueue_style( 'vw2wvc-fomantic-css-' . $component, $base_url . '/components/' . $component . '.min.css', array(), $version );
				}
			}

			if ( $args['load_script'] && ! $all_script_loaded ) {
				$dependencies = array( 'jquery' );

				foreach ( $assets['js'] as $component ) {
					$handle = 'vw2wvc-fomantic-js-' . $component;
					wp_enqueue_script( $handle, $base_url . '/components/' . $component . '.min.js', $dependencies, $version, true );
					$dependencies[] = $handle;
				}
			}
		}

		static function currentPageURL()
		{
			$page_url = '';

			if ( function_exists( 'get_queried_object_id' ) ) {
				$page_id = absint( get_queried_object_id() );

				if ( $page_id ) {
					$page_url = get_permalink( $page_id );
				}
			}

			if ( ! $page_url && ! empty( $_SERVER['REQUEST_URI'] ) ) {
				$request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
				$request_uri = strtok( $request_uri, '?' );
				$page_url    = home_url( user_trailingslashit( $request_uri ) );
			}

			return remove_query_arg( array( 'delete', '_wpnonce' ), $page_url );
		}


		static function videowhisper_videochat_manage()
		{

			self::enqueueUI(
				array(
					'button',
					'card',
					'divider',
					'form',
					'grid',
					'header',
					'icon',
					'input',
					'label',
					'message',
					'segment',
					'table',
				)
			);
			ob_start();
?>

		<script language="JavaScript">
		function censorName()
			{
				document.adminForm.room.value = document.adminForm.room.value.replace(/^[\s]+|[\s]+$/g, '');
				document.adminForm.room.value = document.adminForm.room.value.replace(/[^0-9a-zA-Z_\-]+/g, '-');
				document.adminForm.room.value = document.adminForm.room.value.replace(/\-+/g, '-');
				document.adminForm.room.value = document.adminForm.room.value.replace(/^\-+|\-+$/g, '');
				if (document.adminForm.room.value.length>0) return true;
				else
				{
				alert("A room name is required!");
				document.adminForm.button.disabled=false;
				document.adminForm.button.value="Create";
				return false;
				}
			}

		function copyRoomLink(button, roomLink)
			{
			if (!navigator.clipboard) return;
			navigator.clipboard.writeText(roomLink).then(function(){
				button.classList.add('positive');
				button.innerText = 'Copied';
				window.setTimeout(function(){
					button.classList.remove('positive');
					button.innerText = 'Copy';
				}, 1600);
			});
			}
			</script>

		<?php

			global $wpdb;

			$this_page    = self::currentPageURL();

			//can user create room?
			$options = get_option('VWvideoChatOptions');
			$canBroadcast = $options['canBroadcast'];
			$broadcastList = $options['broadcastList'];
			$userName =  $options['userName']; if (!$userName) $userName='user_nicename';

			$loggedin=0;
			$msg = '';
			$username = '';

			$current_user = wp_get_current_user();
			if ($current_user->$userName) $username=$current_user->$userName;

			//access keys
			$userkeys = $current_user->roles;
			$userkeys[] = $current_user->user_login;
			$userkeys[] = $current_user->ID;
			$userkeys[] = $current_user->user_email;
			$userkeys[] = $current_user->display_name;

			switch ($canBroadcast)
			{

			case "members":
				if ($username) $loggedin=1;
				else $msg = __('Please login first or register an account if you do not have one!', 'webcam-2way-videochat');
				break;
			case "list":
				if ($username)
					if (VWvideoChat::inList($userkeys, $broadcastList)) $loggedin=1;
					else $msg = __('You are not allowed to setup rooms!', 'webcam-2way-videochat');
					else $msg =  __('Please login first or register an username if you do not have one!', 'webcam-2way-videochat');
					break;
			}


			VideoCalls\Booth_Bookings::dashboard();

			if (!$loggedin)
			{
				echo '<div class="ui warning message">';
				echo '<div class="header">' . esc_html__( 'Room management is restricted.', 'webcam-2way-videochat' ) . '</div>';
				echo '<p>' . esc_html( $msg ) . '</p>';
				echo '<p>' . esc_html__( 'This page allows creating and managing video chat rooms for registered members that have broadcasting enabled.', 'webcam-2way-videochat' ) . '</p>';
				echo '</div>';
			}

				if ($loggedin)
				{
					$table_videocalls = esc_sql( $wpdb->prefix . "vw_2wrooms" );
					$table_sessions = esc_sql( $wpdb->prefix . "vw_2w_sessions" );
				$edit_access_id = intval( $_GET['edit_access'] ?? 0 );

				//delete
					if ($delid=intval($_GET['delete'] ?? 0 ))
					{
						if ( isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'vw2wvc_delete_room_' . $delid ) ) {
							$removed = VideoCalls\Booth_Bookings::remove( (int) $delid, $current_user->ID, static function () use ( $wpdb, $table_videocalls, $current_user, $delid ): bool {
								return 1 === $wpdb->delete( $table_videocalls, array( 'owner' => $current_user->ID, 'id' => $delid ), array( '%d', '%d' ) );
							} );
							if ( $removed ) {
								/* translators: %d: Deleted room ID. */
								echo '<div class="ui positive message">' . sprintf( esc_html__( 'Room #%d was deleted.', 'webcam-2way-videochat' ), intval( $delid ) ) . '</div>';
							} else {
								echo '<div class="ui warning message">' . esc_html__( 'The room could not be deleted. Keep rooms with confirmed appointments until those appointments end or are canceled.', 'webcam-2way-videochat' ) . '</div>';
							}
						}
					}

				if ( isset( $_POST['vw2wvc_edit_access_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vw2wvc_edit_access_nonce'] ) ), 'vw2wvc_edit_access' ) ) {
					$room_id = intval( $_POST['room_id'] ?? 0 );
					$access = sanitize_text_field( wp_unslash( $_POST['access'] ?? 'all' ) );

					if ( $room_id ) {
						$wpdb->update(
							$table_videocalls,
							array( 'access' => $access ? $access : 'all' ),
							array(
								'id' => $room_id,
								'owner' => $current_user->ID,
							),
							array( '%s' ),
							array( '%d', '%d' )
						);
						$wpdb->flush();
						echo '<div class="ui positive message">' . esc_html__( 'Room access updated.', 'webcam-2way-videochat' ) . '</div>';
						$edit_access_id = $room_id;
					}
				}

				//! create room
					$room = sanitize_file_name( wp_unslash( $_POST['room'] ?? '' ) );
					if ( $room && isset( $_POST['vw2wvc_room_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vw2wvc_room_nonce'] ) ), 'vw2wvc_create_room' ) ) {
						echo wp_kses_post( VWvideoChat::createRoom($room, $current_user, sanitize_text_field( wp_unslash( $_POST['access'] ?? 'all' ) ) ) );
					}

				//! auto room
				if (in_array($options['autoRoom'], array('manage','always') ) ) VWvideoChat::createRoom($username, $current_user);

				//! list rooms
				$wpdb->flush();

						$rooms=$wpdb->get_results( $wpdb->prepare( "SELECT * FROM `$table_videocalls` where owner = %d", $current_user->ID ) );

				$roomsNo = count($rooms);
				$roomLimit = intval( $options['maxRooms'] );
				$uses_webcam_app = self::usesWebcamCallApp( $options );
				$activeParticipants = 0;
				$room_participants = array();
				if ( ! $uses_webcam_app ) {
					$expires_before = time() - (int) $options['sessionExpire'];
					foreach ( $rooms as $listed_room ) {
						$participants = $wpdb->get_col( $wpdb->prepare(
							"SELECT username FROM `$table_sessions` WHERE rid = %d AND type = 1 AND status = 0 AND edate >= %d",
							$listed_room->id,
							$expires_before
						) );
						$room_participants[ $listed_room->id ] = $participants;
						$activeParticipants += count( $participants );
					}
				}

				echo '<div class="ui stackable grid">';
				echo '<div class="ten wide column">';
				echo '<div class="ui basic segment" style="padding-left:0;">';
				echo '<h2 class="ui header"><i class="video icon"></i><div class="content">' . esc_html__( 'My Video Calls', 'webcam-2way-videochat' ) . '<div class="sub header">' . esc_html__( 'Create rooms, share links, and enter the selected call interface from one place.', 'webcam-2way-videochat' ) . '</div></div></h2>';
				echo '</div>';
				echo '</div>';
				echo '<div class="six wide column">';
				echo $uses_webcam_app ? '<div class="ui two mini cards">' : '<div class="ui three mini cards">';
				echo '<div class="card"><div class="content"><div class="ui tiny header">' . esc_html__( 'Rooms', 'webcam-2way-videochat' ) . '</div><div class="description"><strong>' . esc_html( $roomsNo ) . '</strong>' . ( $roomLimit ? ' / ' . esc_html( $roomLimit ) : '' ) . '</div></div></div>';
				if ( ! $uses_webcam_app ) {
					echo '<div class="card"><div class="content"><div class="ui tiny header">' . esc_html__( 'Online', 'webcam-2way-videochat' ) . '</div><div class="description"><strong>' . esc_html( $activeParticipants ) . '</strong></div></div></div>';
				}
				echo '<div class="card"><div class="content"><div class="ui tiny header">' . esc_html__( 'Interface', 'webcam-2way-videochat' ) . '</div><div class="description"><strong>' . ( $uses_webcam_app ? esc_html__( 'Webcam App', 'webcam-2way-videochat' ) : esc_html__( 'HTML5 Videochat', 'webcam-2way-videochat' ) ) . '</strong></div></div></div>';
				echo '</div>';
				echo '</div>';
				echo '</div>';

				echo '<div class="ui segments">';
				echo '<div class="ui secondary segment">';
				echo '<div class="ui stackable grid">';
				echo '<div class="ten wide column"><h3 class="ui header" style="margin:0;">' . esc_html__( 'Existing Rooms', 'webcam-2way-videochat' ) . '</h3></div>';
				echo '<div class="six wide right aligned column"><span class="ui basic label">' . esc_html__( 'Room links follow the URL mode selected on the Integration tab.', 'webcam-2way-videochat' ) . '</span></div>';
				echo '</div>';
				echo '</div>';
				echo '<div class="ui segment">';
				if (count($rooms))
				{
					$edit_room = null;
					foreach ( $rooms as $listed_room ) {
						if ( intval( $listed_room->id ) === $edit_access_id ) {
							$edit_room = $listed_room;
							break;
						}
					}

					echo '<table class="ui very basic celled table">';
					echo '<thead><tr><th>' . esc_html__( 'Call Booth', 'webcam-2way-videochat' ) . '</th><th>' . esc_html__( 'Share Link', 'webcam-2way-videochat' ) . '</th><th>' . esc_html__( 'Online', 'webcam-2way-videochat' ) . '</th><th>' . esc_html__( 'Access', 'webcam-2way-videochat' ) . '</th><th class="right aligned">' . esc_html__( 'Actions', 'webcam-2way-videochat' ) . '</th></tr></thead><tbody>';
					foreach ($rooms as $rd)
					{
						$delete_url = wp_nonce_url( add_query_arg( 'delete', absint( $rd->id ), $this_page ), 'vw2wvc_delete_room_' . absint( $rd->id ) );
						$edit_access_url = add_query_arg( 'edit_access', absint( $rd->id ), $this_page );
						$room_url = VWvideoChat::roomLink( $rd->name );
						$participants = $room_participants[ $rd->id ] ?? array();
						$online_count = count( $participants );
						$access_label = trim( (string) $rd->access ) ? $rd->access : 'all';

						echo '<tr>';
						echo '<td><h4 class="ui header" style="margin:0;"><i class="desktop icon"></i><div class="content"><a href="' . esc_url( $room_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $rd->name ) . '</a><div class="sub header">#' . esc_html( $rd->id ) . '</div></div></h4></td>';
						echo '<td>';
						echo '<div class="ui small action input" style="max-width:100%;"><input type="text" readonly value="' . esc_attr( $room_url ) . '" style="text-align:right;" onfocus="this.setSelectionRange(this.value.length, this.value.length);" /><button type="button" class="ui button" onclick="copyRoomLink(this, ' . esc_attr( wp_json_encode( $room_url ) ) . ')">' . esc_html__( 'Copy', 'webcam-2way-videochat' ) . '</button></div>';
						if ($options['appEnabled'] && $options['appSchema']) {
							echo '<div style="margin-top:8px;"><span class="ui basic label">' . esc_html( $options['appSchema'] ) . '://call?room=' . esc_html( rawurlencode( $rd->name ) ) . '</span></div>';
						}
						echo '</td>';
						echo '<td>';
						if ( $uses_webcam_app ) {
							echo esc_html__( 'Shown in the call', 'webcam-2way-videochat' );
						} else {
							echo '<span class="ui ' . ( $online_count ? 'green' : 'grey' ) . ' basic label">' . esc_html( $online_count ) . ' ' . esc_html__( 'online', 'webcam-2way-videochat' ) . '</span>';
							if ( $participants ) {
								echo '<div style="margin-top:8px;">' . implode( '<br>', array_map( 'esc_html', $participants ) ) . '</div>';
							}
						}
						echo '</td>';
						echo '<td><span class="ui basic label">' . esc_html( $access_label ) . '</span></td>';
						echo '<td class="right aligned"><div class="ui mini buttons"><a class="ui primary button" href="' . esc_url( $room_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Enter', 'webcam-2way-videochat' ) . '</a><button type="button" class="ui button" onclick="copyRoomLink(this, ' . esc_attr( wp_json_encode( $room_url ) ) . ')">' . esc_html__( 'Copy Link', 'webcam-2way-videochat' ) . '</button><a class="ui button" href="' . esc_url( $edit_access_url ) . '">' . esc_html__( 'Edit Access', 'webcam-2way-videochat' ) . '</a>';
						VideoCalls\Booth_Bookings::setup_link( $rd, $this_page );
						echo '<a class="ui basic red button" href="' . esc_url( $delete_url ) . '">' . esc_html__( 'Delete', 'webcam-2way-videochat' ) . '</a></div></td>';
						echo '</tr>';
					}
					echo '</tbody></table>';

					if ( $edit_room ) {
						echo '<div class="ui divider"></div>';
						echo '<form class="ui form" method="post" action="' . esc_attr( remove_query_arg( 'edit_access', $this_page ) ) . '">';
						/* translators: %s: Room name. */
						echo '<h4 class="ui header">' . sprintf( esc_html__( 'Edit Access for %s', 'webcam-2way-videochat' ), esc_html( $edit_room->name ) ) . '</h4>';
						echo '<div class="field"><label for="edit-room-access">' . esc_html__( 'Access List', 'webcam-2way-videochat' ) . '</label><input name="access" type="text" id="edit-room-access" value="' . esc_attr( trim( (string) $edit_room->access ) ? $edit_room->access : 'all' ) . '" size="64" maxlength="255" /></div>';
						echo '<div class="ui basic label">' . esc_html__( 'Use comma separated usernames, roles, emails, or IDs to restrict access. Leave as all for an open room.', 'webcam-2way-videochat' ) . '</div>';
						echo '<input type="hidden" name="room_id" value="' . esc_attr( intval( $edit_room->id ) ) . '" />';
						wp_nonce_field( 'vw2wvc_edit_access', 'vw2wvc_edit_access_nonce' );
						echo '<div style="margin-top:16px;"><button type="submit" class="ui mini primary button">' . esc_html__( 'Save Access', 'webcam-2way-videochat' ) . '</button> <a class="ui mini button" href="' . esc_url( remove_query_arg( 'edit_access', $this_page ) ) . '">' . esc_html__( 'Cancel', 'webcam-2way-videochat' ) . '</a></div>';
						echo '</form>';
					}

				}
				else {
					echo '<div class="ui icon message"><i class="video slash icon"></i><div class="content"><div class="header">' . esc_html__( 'No rooms yet', 'webcam-2way-videochat' ) . '</div><p>' . esc_html__( 'Create your first call room below. A share link will be generated automatically.', 'webcam-2way-videochat' ) . '</p></div></div>';
				}
				echo '</div>';
				echo '</div>';


				VideoCalls\Booth_Bookings::setup();

					//! create room form
					if (!$room && (!$roomLimit || $roomsNo < $roomLimit) ) {
						$new_room_name = $current_user->user_nicename . '_' . base_convert((time()-1225000000).wp_rand(0,10),10,36);
						echo '<div class="ui segments" style="margin-top:20px;">';
					echo '<div class="ui secondary segment"><h3 class="ui header" style="margin:0;">' . esc_html__( 'Create a New Call', 'webcam-2way-videochat' ) . '</h3></div>';
					echo '<div class="ui segment">';
					echo '<form class="ui form" method="post" action="' . esc_attr( $this_page ) .'" name="adminForm">';
					echo '<div class="two stackable fields">';
						echo '<div class="field"><label for="room">' . esc_html__( 'Room Name', 'webcam-2way-videochat' ) . '</label><input name="room" type="text" id="room" value="' . esc_attr( $new_room_name ).'" size="20" maxlength="64" onchange="censorName()"/></div>';
					echo '<div class="field"><label for="access">' . esc_html__( 'Access List', 'webcam-2way-videochat' ) . '</label><input name="access" type="text" id="access" value="all" size="64" maxlength="255" /></div>';
					echo '</div>';
					echo '<div class="ui basic label">' . esc_html__( 'Use comma separated usernames, roles, emails, or IDs to restrict access. Leave as all for an open room.', 'webcam-2way-videochat' ) . '</div>';
					wp_nonce_field( 'vw2wvc_create_room', 'vw2wvc_room_nonce' );
					echo '<div style="margin-top:16px;"><button type="submit" class="ui primary button" name="button" id="button" onclick="return censorName();">' . esc_html__( 'Create Room', 'webcam-2way-videochat' ) . '</button></div>';
					echo '</form>';
					echo '</div>';
					echo '</div>';
				} elseif ( $roomLimit ) {
					echo '<div class="ui info message"><p>' . esc_html__( 'The maximum number of rooms has been reached for this account.', 'webcam-2way-videochat' ) . '</p></div>';
				}
		
			$state = 'block' ;
			if (!$options['videowhisper']) $state = 'none';
			if ($options['videowhisper']) echo '<div id="VideoWhisper" class="ui basic segment" style="display: ' . esc_attr( $state ) . '; padding-left:0;"><p>' . wp_kses_post( sprintf(
				/* translators: %s: URL of VideoWhisper website */
				__( 'Powered by <a href="%s">VideoWhisper - Turnkey Live Video Sites</a>.', 'webcam-2way-videochat' ),
				'https://videowhisper.com'
			) ) . '</p></div>';
			
			}

			return ob_get_clean();

		}

		static function createRoom($room, $user, $access = 'all')
		{

			$room = sanitize_file_name($room);

			if (!$room) return  '<div class="error">' . esc_html__( 'No room name. Use valid characters!', 'webcam-2way-videochat' ) . '</div>';

			$access = sanitize_text_field($access);

			global $wpdb;
				$table_videocalls = esc_sql( $wpdb->prefix . "vw_2wrooms" );

				$wpdb->flush();
				$ztime=time();

				$rdata = $wpdb->get_row( $wpdb->prepare("SELECT owner FROM `$table_videocalls` where name = %s", $room) );
				if (!$rdata)
				{
					$wpdb->insert(
						$table_videocalls,
						array(
							'name'   => $room,
							'access' => $access,
							'owner'  => $user->ID,
							'sdate'  => $ztime,
							'edate'  => 0,
							'status' => 1,
							'type'   => 1,
							'client' => 0,
						),
						array( '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d' )
					);
					
					if ($wpdb->last_error !== '') return  '<div class="ui message error">' . esc_html( $wpdb->last_error ). '</div>';
					
					/* translators: %s: Room name. */
					return '<div class="ui message update">' . sprintf(esc_html__('Room "%s" was created.', 'webcam-2way-videochat'), esc_html( $room )) . '</div>';
				}
				else
				{
					/* translators: %s: Room name. */
					return '<div class="ui message error">' .sprintf( esc_html__( 'Room name "%s" is already in use. Please choose another name!', 'webcam-2way-videochat' ), esc_html( $room )) . '</div>';
				$room="";
			}

		}


		static function user_register($user_id)
		{

			//create room when user registers

			$options = get_option('VWvideoChatOptions');

			if (!in_array($options['autoRoom'], array('register','always') ) ) return; //not enabled

			//can user create room?
			$canBroadcast = $options['canBroadcast'];
			$broadcastList = $options['broadcastList'];
			$userName =  $options['userName']; if (!$userName) $userName='user_nicename';

			$loggedin=0;

			$current_user = get_userdata($user_id);

			if ($current_user->$userName) $username=urlencode($current_user->$userName);

			//access keys
			$userkeys = $current_user->roles;
			$userkeys[] = $current_user->user_login;
			$userkeys[] = $current_user->ID;
			$userkeys[] = $current_user->user_email;
			$userkeys[] = $current_user->display_name;

			switch ($canBroadcast)
			{

			case "members":
				if ($username) $loggedin=1;
				else $msg=urlencode(__('Please login first or register an account if you do not have one!', 'webcam-2way-videochat'));
				break;
			case "list":
				if ($username)
					if (VWvideoChat::inList($userkeys, $broadcastList)) $loggedin=1;
					else $msg=urlencode(__('You are not allowed to setup rooms!', 'webcam-2way-videochat'));
					else $msg=urlencode( __('Please login first or register an username if you do not have one!', 'webcam-2way-videochat') );
					break;
			}

			if ($loggedin) if (in_array($options['autoRoom'], array('register','always') ) ) VWvideoChat::createRoom($username, $current_user);

		}


	}


}

	// Instantiate and register hooks without creating a file-scope global.
	if ( class_exists( 'VWvideoChat' ) ) {
		( static function () {
			$plugin = new VWvideoChat();

			add_action( 'plugins_loaded', array( $plugin, 'plugins_loaded' ) );

			// Backend menus.
			add_action( 'admin_menu', array( $plugin, 'admin_menu' ) );
			add_action( 'admin_bar_menu', array( $plugin, 'admin_bar_menu' ), 90 );

			add_action( 'init', array( $plugin, 'init' ) );
			add_action( 'init', array( $plugin, 'h5v_guest_cookie_init' ), 1 );
			add_filter( 'query_vars', array( $plugin, 'query_vars' ) );
			add_action( 'parse_request', array( $plugin, 'parse_request' ) );

			add_filter( 'login_redirect', array( 'VWvideoChat', 'login_redirect' ), 10, 3 );

			add_action( 'user_register', array( 'VWvideoChat', 'user_register' ), 10, 1 );

			register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
		} )();
	}

?>
