<?php

namespace VideoWhisper\VideoCalls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WebcamApp {
	static function webcamAppMediaText() {
		return array(
			'Join a private call' => __( 'Join a private call', 'webcam-2way-videochat' ),
			'Call ended' => __( 'Call ended', 'webcam-2way-videochat' ),
			'Choose how you participate. You can receive the other participant’s media and use text chat.' => __( 'Choose how you participate. You can receive the other participant’s media and use text chat.', 'webcam-2way-videochat' ),
			'Your participation' => __( 'Your participation', 'webcam-2way-videochat' ),
			'Video and microphone + chat' => __( 'Video and microphone + chat', 'webcam-2way-videochat' ),
			'Microphone + chat' => __( 'Microphone + chat', 'webcam-2way-videochat' ),
			'Text chat only' => __( 'Text chat only', 'webcam-2way-videochat' ),
			'No camera or microphone permission is needed.' => __( 'No camera or microphone permission is needed.', 'webcam-2way-videochat' ),
			'Only microphone permission will be requested.' => __( 'Only microphone permission will be requested.', 'webcam-2way-videochat' ),
			'Camera and microphone permission will be requested.' => __( 'Camera and microphone permission will be requested.', 'webcam-2way-videochat' ),
			'Join call' => __( 'Join call', 'webcam-2way-videochat' ),
			'Rejoin call' => __( 'Rejoin call', 'webcam-2way-videochat' ),
			'Enable sound' => __( 'Enable sound', 'webcam-2way-videochat' ),
			'Retry microphone/camera' => __( 'Retry microphone/camera', 'webcam-2way-videochat' ),
			'End call' => __( 'End call', 'webcam-2way-videochat' ),
			'Default microphone' => __( 'Default microphone', 'webcam-2way-videochat' ),
			'Microphone' => __( 'Microphone', 'webcam-2way-videochat' ),
			'Voice call' => __( 'Voice call', 'webcam-2way-videochat' ),
			'Text conversation' => __( 'Text conversation', 'webcam-2way-videochat' ),
			'Video call' => __( 'Video call', 'webcam-2way-videochat' ),
			'Waiting for another participant to join this private room.' => __( 'Waiting for another participant to join this private room.', 'webcam-2way-videochat' ),
			'The other participant is connected. Media may be off; use the conversation below.' => __( 'The other participant is connected. Media may be off; use the conversation below.', 'webcam-2way-videochat' ),
		);
	}

	static function webcamAppSetup() {
		add_action( 'wp_ajax_vw_2w_webcamapp_config', array( 'VWvideoChat', 'webcamAppConfigAjax' ) );
		add_action( 'wp_ajax_nopriv_vw_2w_webcamapp_config', array( 'VWvideoChat', 'webcamAppConfigAjax' ) );
		add_action( 'wp_ajax_vw_2w_webcamapp_login', array( 'VWvideoChat', 'webcamAppLoginAjax' ) );
		add_action( 'wp_ajax_nopriv_vw_2w_webcamapp_login', array( 'VWvideoChat', 'webcamAppLoginAjax' ) );
		add_action( 'wp_ajax_vw_2w_vws_remote_save', array( 'VWvideoChat', 'vw_2w_vws_remote_save' ) );
		add_shortcode( 'videowhisper_webcam_app', array( 'VWvideoChat', 'webcamAppShortcode' ) );
		add_filter( 'script_loader_tag', array( 'VWvideoChat', 'webcamAppModuleScript' ), 10, 3 );
	}

	static function webcamAppModuleScript( $tag, $handle, $src ) {
		if ( 'vw-2w-webcamapp' === $handle && strpos( $tag, 'src=' ) !== false ) {
			$tag = str_replace( '<script ', '<script type="module" ', $tag );
		}

		return $tag;
	}

	static function webcamAppFindAsset( $globPattern, $defaultFile ) {
		$matches = glob( $globPattern );
		if ( $matches ) {
			usort(
				$matches,
				function ( $a, $b ) {
					return filemtime( $b ) <=> filemtime( $a );
				}
			);
			return basename( $matches[0] );
		}

		return $defaultFile;
	}

	static function webcamAppDefaults() {
		return array(
			'videoCallApp'                    => 'html5videochat',
			'webcamAppEnabled'               => 0,
			'webcamAppShowURL'               => 1,
			'webcamAppStreamWidth'           => 640,
			'webcamAppStreamHeight'          => 360,
			'webcamAppStreamFramerate'       => 15,
			'webcamAppStreamVideoBitrate'    => 750,
			'webcamAppStreamAudioBitrate'    => 32,
			'webcamAppDevelopment'           => 0,
			'webcamAppCSS'                   => '',
			'webcamAppWatermarkImage'        => 'watermark.png',
			'webcamAppWatermarkUrl'          => 'https://consult.videowhisper.com',
			'vwsAccount'                     => '',
			'vwsRemoteURL'                   => 'https://consult.videowhisper.com',
			'vwsContactId'                   => 0,
			'vwsContactPin'                  => '',
			'vwsContactEmail'                => '',
			'vwsContactName'                 => '',
			'vwsRemoteToken'                 => '',
			'vwsRemoteTokenExpires'          => 0,
			'vwsLastSyncTime'                => 0,
			'vwsAccountToken'                => '',
			'vwsPlanName'                    => '',
			'vwsPlanProperties'              => '',
			'vwsAccountCreated'              => '',
		);
	}

	static function webcamAppLoginValidationUrl() {
		return admin_url( 'admin-ajax.php?action=vw_2w_webcamapp_login' );
	}


	static function webcamAppHydrateRemoteSettings( $options ) {
		$remote_url = rtrim( sanitize_text_field( $options['vwsRemoteURL'] ?? 'https://consult.videowhisper.com' ), '/' );
		if ( '' === $remote_url ) {
			$remote_url = 'https://consult.videowhisper.com';
		}
		$account_token = sanitize_text_field( $options['vwsAccountToken'] ?? '' );

		if ( ! $remote_url || ! $account_token ) {
			return $options;
		}

		$payload = array(
			'token' => $account_token,
			'client_plugin' => 'webcam-2way-videochat',
			'client_site_url' => home_url(),
			'client_site' => sanitize_text_field( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ),
		);

		$contact_id = intval( $options['vwsContactId'] ?? 0 );
		$remote_token = sanitize_text_field( $options['vwsRemoteToken'] ?? '' );
		if ( $contact_id && $remote_token ) {
			$payload['contact_id'] = $contact_id;
			$payload['remote_token'] = $remote_token;
		}

		$response = wp_remote_post(
			$remote_url . '/wp-json/video-live-support/v1/remote/settings',
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json; charset=UTF-8' ),
				'body' => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) || intval( wp_remote_retrieve_response_code( $response ) ) >= 400 ) {
			return $options;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			return $options;
		}

		$settings = $body['settings'] ?? array();
		if ( is_array( $settings ) ) {
			$mapping = array(
				'vwsSocket' => 'vwsSocket',
				'vwsToken' => 'vwsToken',
				'vwsAccount' => 'vwsAccount',
				'webrtcServer' => 'webrtcServer',
				'webrtcVideoBitrate' => 'webrtcVideoBitrate',
				'webrtcAudioBitrate' => 'webrtcAudioBitrate',
			);

			foreach ( $mapping as $remote_key => $local_key ) {
				if ( isset( $settings[ $remote_key ] ) && '' !== (string) $settings[ $remote_key ] ) {
					$options[ $local_key ] = sanitize_text_field( (string) $settings[ $remote_key ] );
				}
			}

			if ( isset( $settings['webrtcVideoBitrate'] ) ) {
				$options['webcamAppStreamVideoBitrate'] = intval( $settings['webrtcVideoBitrate'] );
			}
			if ( isset( $settings['webrtcAudioBitrate'] ) ) {
				$options['webcamAppStreamAudioBitrate'] = intval( $settings['webrtcAudioBitrate'] );
			}
		}

		$account = $body['account'] ?? array();
		if ( is_array( $account ) ) {
			if ( ! empty( $account['name'] ) ) {
				$options['vwsAccount'] = sanitize_text_field( $account['name'] );
			}
			if ( ! empty( $account['contact_name'] ) ) {
				$options['vwsContactName'] = sanitize_text_field( $account['contact_name'] );
			}
			if ( ! empty( $account['contact_email'] ) ) {
				$options['vwsContactEmail'] = sanitize_email( $account['contact_email'] );
			}
			if ( ! empty( $account['plan_name'] ) ) {
				$options['vwsPlanName'] = sanitize_text_field( $account['plan_name'] );
			}
			if ( ! empty( $account['created'] ) ) {
				$options['vwsAccountCreated'] = sanitize_text_field( $account['created'] );
			}
		}

		if ( ! empty( $body['remote_token_expires'] ) ) {
			$options['vwsRemoteTokenExpires'] = intval( $body['remote_token_expires'] );
		}
		$options['vwsLastSyncTime'] = intval( $body['sync_time'] ?? time() );

		update_option( 'VWvideoChatOptions', $options );

		return $options;
	}

		static function webcamAppConfigAjax() {
			$options = self::getOptions();
			nocache_headers();
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public app config request; no privileged state is changed.
			$selected_app = isset( $_POST['selected_app'] ) ? sanitize_text_field( wp_unslash( $_POST['selected_app'] ) ) : ( $options['videoCallApp'] ?? 'html5videochat' );

		if ( empty( $options['webcamAppEnabled'] ) ) {
			wp_send_json(
				array(
					'deny' => __( 'Webcam App is disabled in VideoCalls settings.', 'webcam-2way-videochat' ),
				)
			);
			return;
		}

		if (
			( empty( $options['vwsSocket'] ) || empty( $options['vwsAccount'] ) )
			&& ! empty( $options['vwsAccountToken'] )
		) {
			$options = self::webcamAppHydrateRemoteSettings( $options );
		}

		if ( empty( $options['vwsSocket'] ) || empty( $options['vwsAccount'] ) ) {
			wp_send_json(
				array(
					'deny' => __( 'VideoWhisper WebRTC server address and account are required for Webcam App.', 'webcam-2way-videochat' ),
				)
			);
			return;
		}

			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public app config routing parameters; no privileged state is changed.
			$room = sanitize_file_name( wp_unslash( $_REQUEST['room'] ?? '' ) );
			$view = sanitize_text_field( wp_unslash( $_REQUEST['view'] ?? '' ) );
			$match = intval( wp_unslash( $_REQUEST['match'] ?? 0 ) );
			// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! $view ) {
			$view = $match ? 'RandomChat' : ( $room ? 'CallChat' : 'RandomChat' );
		}

		$current_user = wp_get_current_user();
		if ( $room ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Admission uses the current managed booth rules.
			$booth = $wpdb->get_row( $wpdb->prepare( 'SELECT status, access FROM %i WHERE name = %s LIMIT 1', self::db_table( 'vw_2wrooms' ), $room ) );
			if ( $booth && ! self::roomAccessAllowed( $booth, $current_user ) ) {
				/* translators: %s: Room name. */
				wp_send_json( array( 'deny' => sprintf( __( 'Access is not permitted in this room (%s)!', 'webcam-2way-videochat' ), $room ) ) );
			}
		}
		if ( $current_user && $current_user->ID ) {
			$username = self::webcamAppResolveCurrentUsername( $current_user, $options );
			$pin = self::webcamAppGetUserCredential( $current_user->ID );
		} else {
			$cookie_username = sanitize_text_field( wp_unslash( $_COOKIE['vw_2w_webcam_user'] ?? '' ) );
			if ( ! preg_match( '/^Guest[A-Za-z0-9]{20}$/', $cookie_username ) ) {
				$cookie_username = 'Guest' . wp_generate_password( 20, false, false );
				setcookie( 'vw_2w_webcam_user', $cookie_username, time() + DAY_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
			}
			$username = self::webcamAppNormalizeIdentifier( $cookie_username );
			$pin = self::webcamAppGetGuestCredential( $username );
		}

		$genders = $options['genders'] ?? array( 'Male', 'Female', 'Other' );
		if ( ! is_array( $genders ) || ! count( $genders ) ) {
			$genders = array( 'Male', 'Female', 'Other' );
		}

		$countries = array_values( self::countryOptions() );

		$mediaMode = sanitize_key( wp_unslash( $_REQUEST['media'] ?? 'video' ) );
		if ( ! in_array( $mediaMode, array( 'video', 'audio', 'text' ), true ) ) { $mediaMode = 'video'; }
		$config = array(
			'media' => array( 'mode' => $mediaMode, 'allowedModes' => array( 'video', 'audio', 'text' ) ),
			'text' => self::webcamAppMediaText(),
			'channel' => $room ?: '{generate}',
			'username' => $username ? $username : '{generate}',
			'view' => $view,
			'enableGET' => true,
			'configLock' => array( 'channel', 'view' ),
			'showURL' => ! empty( $options['webcamAppShowURL'] ),
			'videowhisperServer' => array(
				'socket' => sanitize_text_field( $options['vwsSocket'] ?? '' ),
				'authentication' => 'pin',
				'account' => sanitize_text_field( $options['vwsAccount'] ?? '' ),
				'user' => $username,
				'pin' => $pin,
			),
			'stream' => array(
				'width' => intval( $options['webcamAppStreamWidth'] ?? 640 ),
				'height' => intval( $options['webcamAppStreamHeight'] ?? 360 ),
				'frameRate' => intval( $options['webcamAppStreamFramerate'] ?? 15 ),
				'videoBitrate' => intval( $options['webcamAppStreamVideoBitrate'] ?? 750 ),
				'audioBitrate' => intval( $options['webcamAppStreamAudioBitrate'] ?? 32 ),
			),
			'watermarkImage' => dirname( plugin_dir_url( __FILE__ ) ) . '/static/webcamapp/' . ( $options['webcamAppWatermarkImage'] ?? 'watermark.png' ),
			'watermarkUrl' => sanitize_text_field( $options['webcamAppWatermarkUrl'] ?? 'https://consult.videowhisper.com' ),
			'customCSS' => wp_strip_all_tags( html_entity_decode( stripslashes( $options['webcamAppCSS'] ?? '' ) ) ),
			'development' => ! empty( $options['webcamAppDevelopment'] ),
		);

		if ( ! empty( $options['matchmaking'] ) ) {
			$config['randomChat'] = array(
				'includeAnyOption' => true,
				'collapseAfterMs' => 10000,
				'roomPrefix' => 'Call',
				'filters' => array(
					array(
						'label' => __( 'I am', 'webcam-2way-videochat' ),
						'key' => 'gender',
						'options' => implode( '|', $genders ),
						'mirror' => 'looking_for',
					),
					array(
						'label' => __( 'Looking for', 'webcam-2way-videochat' ),
						'key' => 'looking_for',
						'options' => implode( '|', $genders ),
					),
					array(
						'label' => __( 'From', 'webcam-2way-videochat' ),
						'key' => 'country',
						'options' => implode( '|', $countries ),
						'mirror' => 'in_country',
					),
					array(
						'label' => __( 'In', 'webcam-2way-videochat' ),
						'key' => 'in_country',
						'options' => implode( '|', $countries ),
					),
				),
			);
		}

		// The current bundled mixed app still reads the old spelling. New app inputs normalize this mirror.
		$config['stream'] = \VideoWhisper_Streaming_Properties_V1::for_legacy_client( $config['stream'] );
		wp_send_json( $config );
	}

	static function webcamAppLoginAjax() {
		$options = self::getOptions();

		$token = self::webcamAppRequestParam( 'token' );
		$user = self::webcamAppRequestParam( 'user' );
		$pin = self::webcamAppRequestParam( 'pin' );
		$expected_token = sanitize_text_field( $options['vwsToken'] ?? '' );

		if (
			'' === $expected_token
			|| ! hash_equals( $expected_token, $token )
		) {
			self::webcamAppSendLoginFailure( __( 'Authentication failed', 'webcam-2way-videochat' ), 403 );
			return;
		}

		if ( self::h5SocketLoginValid( $user, $pin ) ) {
			wp_send_json( array( 'login' => true, 'site' => trailingslashit( home_url() ) ) );
			return;
		}

		if ( empty( $options['webcamAppEnabled'] ) ) {
			wp_send_json( array( 'login' => false, 'error' => __( 'Webcam App is disabled', 'webcam-2way-videochat' ), 'message' => __( 'Webcam App is disabled', 'webcam-2way-videochat' ) ) );
			return;
		}

		if ( '' === $user || '' === $pin ) {
			self::webcamAppSendLoginFailure();
			return;
		}

		$attempt_keys = self::webcamAppLoginAttemptKeys( $user );
		foreach ( $attempt_keys as $attempt_key ) {
			if ( get_transient( self::webcamAppLoginLockKey( $attempt_key ) ) ) {
				self::webcamAppSendLoginFailure();
				return;
			}
		}

		$login_valid = self::webcamAppValidateUserCredential( $user, $pin );

		if ( $login_valid ) {
			foreach ( array( $attempt_keys['user'], $attempt_keys['pair'] ) as $attempt_key ) {
				delete_transient( self::webcamAppLoginFailureKey( $attempt_key ) );
				delete_transient( self::webcamAppLoginLockKey( $attempt_key ) );
			}
		} else {
			foreach ( $attempt_keys as $attempt_key ) {
				self::webcamAppRecordLoginFailure( $attempt_key );
			}
		}

		wp_send_json(
			array(
				'login' => $login_valid,
				'site' => $login_valid ? trailingslashit( home_url() ) : '',
				'message' => $login_valid ? __( 'Login accepted', 'webcam-2way-videochat' ) : __( 'Authentication failed', 'webcam-2way-videochat' ),
				'error' => $login_valid ? '' : __( 'Authentication failed', 'webcam-2way-videochat' ),
			)
		);
	}

	static function webcamAppSendLoginFailure( $message = null, $status_code = 200 ) {
		if ( null === $message ) {
			$message = __( 'Authentication failed', 'webcam-2way-videochat' );
		}
		wp_send_json(
			array(
				'login'   => false,
				'message' => $message,
				'error'   => $message,
			),
			$status_code
		);
	}

	static function webcamAppLoginAttemptKeys( $username ) {
		$remote_address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$normalized_username = self::webcamAppNormalizeIdentifier( $username );

		return array(
			'user' => hash( 'sha256', 'user|' . $normalized_username ),
			'ip'   => hash( 'sha256', 'ip|' . $remote_address ),
			'pair' => hash( 'sha256', 'pair|' . $normalized_username . '|' . $remote_address ),
		);
	}

	static function webcamAppLoginLockKey( $attempt_key ) {
		return 'vw_2w_webcamapp_login_lock_' . $attempt_key;
	}

	static function webcamAppLoginFailureKey( $attempt_key ) {
		return 'vw_2w_webcamapp_login_failures_' . $attempt_key;
	}

	static function webcamAppRecordLoginFailure( $attempt_key ) {
		$failure_key = self::webcamAppLoginFailureKey( $attempt_key );
		$failures = absint( get_transient( $failure_key ) ) + 1;
		set_transient( $failure_key, $failures, 15 * MINUTE_IN_SECONDS );

		if ( $failures >= 5 ) {
			delete_transient( $failure_key );
			set_transient( self::webcamAppLoginLockKey( $attempt_key ), 1, 15 * MINUTE_IN_SECONDS );
		}
	}

		static function webcamAppRequestParam( $key, $default = '' ) {
			// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Shared frontend/webhook request helper; callers validate app-level session, PIN, or bearer context.
			if ( isset( $_POST[ $key ] ) ) {
				return sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
			}

		if ( isset( $_GET[ $key ] ) ) {
			return sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
		}

		if ( isset( $_REQUEST[ $key ] ) ) {
			return sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) );
		}

		$payload = self::webcamAppRequestJson();
		if ( is_array( $payload ) && array_key_exists( $key, $payload ) ) {
			return sanitize_text_field( (string) $payload[ $key ] );
		}

			// phpcs:enable WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
			return $default;
		}

	static function webcamAppRequestJson() {
		static $payload = null;
		static $parsed = false;

		if ( $parsed ) {
			return $payload;
		}

		$parsed = true;
		$raw = file_get_contents( 'php://input' );
		if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
			$payload = array();
			return $payload;
		}

		$decoded = json_decode( wp_unslash( $raw ), true );
		$payload = is_array( $decoded ) ? $decoded : array();

		return $payload;
	}

	static function webcamAppGetUserCredential( $user_id ) {
		$credentials = self::webcamAppGetActiveCredentials( get_user_meta( $user_id, 'vw_2w_webcamapp_credentials', true ) );
		$credential = wp_generate_password( 32, false, false );
		$credentials[ hash( 'sha256', $credential ) ] = time() + ( 30 * MINUTE_IN_SECONDS );

		while ( count( $credentials ) > 5 ) {
			asort( $credentials, SORT_NUMERIC );
			array_shift( $credentials );
		}

		update_user_meta( $user_id, 'vw_2w_webcamapp_credentials', $credentials );
		// Legacy five-digit PINs are never accepted after this release.
		delete_user_meta( $user_id, 'vw_2w_webcamapp_pin' );

		return $credential;
	}

	static function webcamAppGetGuestCredential( $username ) {
		$transient_key = 'vw_2w_webcamapp_guest_credentials_' . hash( 'sha256', $username );
		$credentials = self::webcamAppGetActiveCredentials( get_transient( $transient_key ) );
		$credential = wp_generate_password( 32, false, false );
		$credentials[ hash( 'sha256', $credential ) ] = time() + ( 30 * MINUTE_IN_SECONDS );

		while ( count( $credentials ) > 5 ) {
			asort( $credentials, SORT_NUMERIC );
			array_shift( $credentials );
		}

		set_transient( $transient_key, $credentials, 30 * MINUTE_IN_SECONDS );

		return $credential;
	}

	static function webcamAppGetActiveCredentials( $credentials ) {
		if ( ! is_array( $credentials ) ) {
			return array();
		}

		$now = time();
		foreach ( $credentials as $credential_hash => $expires ) {
			if ( ! is_string( $credential_hash ) || ! ctype_xdigit( $credential_hash ) || strlen( $credential_hash ) !== 64 || intval( $expires ) <= $now ) {
				unset( $credentials[ $credential_hash ] );
			}
		}

		return $credentials;
	}

	static function webcamAppNormalizeIdentifier( $value ) {
		return sanitize_file_name( (string) $value );
	}

	static function webcamAppResolveCurrentUsername( $user, $options = null ) {
		if ( ! $user || empty( $user->ID ) ) {
			return '';
		}

		if ( ! $options ) {
			$options = self::getOptions();
		}

		$user_field = sanitize_key( $options['userName'] ?? 'user_nicename' );
		if ( ! in_array( $user_field, array( 'display_name', 'user_login', 'user_nicename' ), true ) ) {
			$user_field = 'user_nicename';
		}

		$candidates = array(
			$user->$user_field ?? '',
			$user->user_nicename ?? '',
			$user->user_login ?? '',
			$user->display_name ?? '',
		);

		foreach ( $candidates as $candidate ) {
			$normalized = self::webcamAppNormalizeIdentifier( $candidate );
			if ( '' !== $normalized ) {
				return $normalized;
			}
		}

		return '';
	}

	static function webcamAppFindUserByIdentifier( $username ) {
		$normalized_username = self::webcamAppNormalizeIdentifier( $username );
		if ( '' === $normalized_username ) {
			return false;
		}

		$user = get_user_by( 'login', $normalized_username );
		if ( $user ) {
			return $user;
		}

		$user = get_user_by( 'slug', $normalized_username );
		if ( $user ) {
			return $user;
		}

			$candidates = get_users(
				array(
					'number'         => 10,
					'search'         => $username,
					'search_columns' => array( 'user_login', 'user_nicename', 'display_name' ),
				)
			);

			foreach ( (array) $candidates as $candidate ) {
				$candidate_values = array(
					self::webcamAppNormalizeIdentifier( $candidate->user_login ?? '' ),
					self::webcamAppNormalizeIdentifier( $candidate->user_nicename ?? '' ),
				self::webcamAppNormalizeIdentifier( $candidate->display_name ?? '' ),
			);

			if ( in_array( $normalized_username, $candidate_values, true ) ) {
				return $candidate;
			}
		}

		return false;
	}

	static function webcamAppValidateUserCredential( $username, $credential ) {
		$credential_hash = hash( 'sha256', (string) $credential );
		$user = self::webcamAppFindUserByIdentifier( $username );
		if ( $user ) {
			$credentials = self::webcamAppGetActiveCredentials( get_user_meta( $user->ID, 'vw_2w_webcamapp_credentials', true ) );
			foreach ( $credentials as $stored_hash => $expires ) {
				if ( hash_equals( $stored_hash, $credential_hash ) ) {
					return true;
				}
			}
			return false;
		}

		if ( ! preg_match( '/^Guest[A-Za-z0-9]{20}$/', (string) $username ) ) {
			return false;
		}

		$credentials = self::webcamAppGetActiveCredentials( get_transient( 'vw_2w_webcamapp_guest_credentials_' . hash( 'sha256', $username ) ) );
		foreach ( $credentials as $stored_hash => $expires ) {
			if ( hash_equals( $stored_hash, $credential_hash ) ) {
				return true;
			}
		}

		return false;
	}

	static function renderRemoteConnectWizard() {
		$options = self::getOptions();
        self::streamingSecuritySettings( 'connection' );
		$vws_connected = ! empty( $options['vwsAccountToken'] ) && ! empty( $options['vwsContactId'] );
		$vws_remote_url = rtrim( trim( $options['vwsRemoteURL'] ?? 'https://consult.videowhisper.com' ), '/' );
		if ( '' === $vws_remote_url ) {
			$vws_remote_url = 'https://consult.videowhisper.com';
		}
		$client_return_url = admin_url( 'admin.php?page=videocalls&tab=videowhisper' );
		$vws_plan_properties = $options['vwsPlanProperties'] ?? '';
		$vws_plan_items = $vws_plan_properties ? json_decode( $vws_plan_properties, true ) : null;
		$vws_token_expires = intval( $options['vwsRemoteTokenExpires'] ?? 0 );
		$vws_token_expired = $vws_token_expires > 0 && time() > $vws_token_expires;
		$vws_i18n = array(
			'connect'          => __( 'Connect', 'webcam-2way-videochat' ),
			'connecting'       => __( 'Connecting...', 'webcam-2way-videochat' ),
			/* translators: %1$s: URL of the Remote Connect service */
			'apiUnavailable'   => __( '<strong>Remote Connect API is not available</strong> at <code>%1$s</code>.', 'webcam-2way-videochat' ),
			/* translators: %1$s: error detail returned by the server */
			'serverDetail'     => __( 'Server: %1$s', 'webcam-2way-videochat' ),
			'holdMulti'        => __( 'Hold Ctrl/Cmd to select multiple.', 'webcam-2way-videochat' ),
			/* translators: %1$s: URL of the terms of service */
			'agreeTermsLink'   => __( 'I agree to the <a href="%1$s" target="_blank">terms of service</a>', 'webcam-2way-videochat' ),
			'enterPin'         => __( 'Enter the PIN from your email and click <strong>Login</strong>.', 'webcam-2way-videochat' ),
			'agreeTerms'       => __( 'Please agree to the terms of service.', 'webcam-2way-videochat' ),
			'requestFailed'    => __( 'Request failed', 'webcam-2way-videochat' ),
			/* translators: %1$s: website domain name */
			'requestReminderFor' => __( 'Request Reminder for %1$s', 'webcam-2way-videochat' ),
			'reminderInfo'     => __( 'This sends a login PIN to the original email used for this domain.', 'webcam-2way-videochat' ),
			'sending'          => __( 'Sending...', 'webcam-2way-videochat' ),
			'reminderSent'     => __( 'Reminder sent.', 'webcam-2way-videochat' ),
			'reminderLogin'    => __( 'Login with the original email to access the account for this domain.', 'webcam-2way-videochat' ),
			'loginNow'         => __( 'Login Now', 'webcam-2way-videochat' ),
			'reminderFailed'   => __( 'Reminder request failed.', 'webcam-2way-videochat' ),
			'enterEmail'       => __( 'Please enter your email address.', 'webcam-2way-videochat' ),
			'pinSent'          => __( 'PIN sent! Check your email.', 'webcam-2way-videochat' ),
			'sendPin'          => __( 'Send PIN', 'webcam-2way-videochat' ),
			'enterEmailPin'    => __( 'Please enter your email and PIN.', 'webcam-2way-videochat' ),
			'loggingIn'        => __( 'Logging in...', 'webcam-2way-videochat' ),
			'login'            => __( 'Login', 'webcam-2way-videochat' ),
			'pinFailed'        => __( 'PIN verification failed', 'webcam-2way-videochat' ),
			/* translators: %1$s: website domain name */
			'accountExists'    => __( 'An account for <strong>%1$s</strong> already exists under a different contact.', 'webcam-2way-videochat' ),
			'requestReminder'  => __( 'Request Reminder', 'webcam-2way-videochat' ),
			'connectOther'     => __( 'Connect Other Email', 'webcam-2way-videochat' ),
			'confirmFailed'    => __( 'Confirmation failed', 'webcam-2way-videochat' ),
			'account'          => __( 'Account', 'webcam-2way-videochat' ),
			'token'            => __( 'Token', 'webcam-2way-videochat' ),
			'action'           => __( 'Action', 'webcam-2way-videochat' ),
			'recommended'      => __( 'Recommended', 'webcam-2way-videochat' ),
			'useAccountRec'    => __( 'Use This Account (Recommended)', 'webcam-2way-videochat' ),
			'useAccount'       => __( 'Use This Account', 'webcam-2way-videochat' ),
			'noAccounts'       => __( 'No accounts found for this contact. Create a new account below.', 'webcam-2way-videochat' ),
			/* translators: 1: number of accounts in use, 2: maximum number of accounts allowed */
			'accountLimit'     => __( '<strong>Account limit reached</strong> (%1$s/%2$s).', 'webcam-2way-videochat' ),
			'createNewAccount' => __( 'Create New Account', 'webcam-2way-videochat' ),
			'websiteDomain'    => __( 'Website / Domain:', 'webcam-2way-videochat' ),
			'createAccount'    => __( 'Create Account', 'webcam-2way-videochat' ),
			'cancel'           => __( 'Cancel', 'webcam-2way-videochat' ),
			'loading'          => __( 'Loading...', 'webcam-2way-videochat' ),
			'settingsFailed'   => __( 'Failed to retrieve settings.', 'webcam-2way-videochat' ),
			'enterWebsite'     => __( 'Please enter a website / domain.', 'webcam-2way-videochat' ),
			'creating'         => __( 'Creating...', 'webcam-2way-videochat' ),
			'accountCreated'   => __( 'Account created!', 'webcam-2way-videochat' ),
			'accountCreateFailed' => __( 'Account creation failed', 'webcam-2way-videochat' ),
			'connectedOk'      => __( 'Connected successfully.', 'webcam-2way-videochat' ),
			'importedInfo'     => __( 'Streaming settings have been imported and the linked account details have been updated on VideoWhisper.', 'webcam-2way-videochat' ),
			'connectedWarn'    => __( 'Connected with warning.', 'webcam-2way-videochat' ),
			'useSyncAfter'     => __( 'Use Sync Account after correcting the CRM allow-list or endpoint settings.', 'webcam-2way-videochat' ),
			'saveFailed'       => __( 'Failed to save settings locally.', 'webcam-2way-videochat' ),
			'confirmDisconnect' => __( 'Disconnect from VideoWhisper? Server settings will be kept but connection state will be cleared.', 'webcam-2way-videochat' ),
		);
		?>
<h4><?php esc_html_e( 'VideoWhisper Account Services', 'webcam-2way-videochat' ); ?></h4>
<p><?php
	echo wp_kses_post(
		sprintf(
			/* translators: %s: URL of the VideoWhisper account service */
			__( 'Connect to <a href="%s" target="_blank">VideoWhisper</a> to register for a free streaming account, import server settings, and sync the linked account details from this page.', 'webcam-2way-videochat' ),
			esc_url( 'https://consult.videowhisper.com' )
		)
	);
?></p>

<div class="notice notice-info inline">
	<p><strong><?php esc_html_e( 'Webcam App connection checks', 'webcam-2way-videochat' ); ?></strong></p>
	<p><?php esc_html_e( 'A connected account does not confirm that the streaming server can authenticate calls. These checks describe the saved settings and the last callback setup result; they do not test a live call.', 'webcam-2way-videochat' ); ?></p>
	<ul style="list-style: disc; margin-left: 20px;">
		<?php if ( empty( $options['webcamAppEnabled'] ) ) : ?>
		<li><?php esc_html_e( 'Webcam App is disabled. Select and enable it in VideoCalls settings before testing.', 'webcam-2way-videochat' ); ?></li>
		<?php endif; ?>
		<?php if ( empty( $options['vwsAccount'] ) ) : ?>
		<li><?php esc_html_e( 'The streaming account name is missing. Sync the account or ask the provider for the correct settings.', 'webcam-2way-videochat' ); ?></li>
		<?php endif; ?>
		<?php if ( empty( $options['vwsSocket'] ) ) : ?>
		<li><?php esc_html_e( 'The WebRTC server address is missing. Sync the account or ask the provider for the correct settings.', 'webcam-2way-videochat' ); ?></li>
		<?php endif; ?>
		<?php if ( empty( $options['vwsToken'] ) ) : ?>
		<li><?php esc_html_e( 'The streaming callback token is missing. Sync the account or ask the provider to configure it.', 'webcam-2way-videochat' ); ?></li>
		<?php elseif ( $vws_connected && ! hash_equals( (string) $options['vwsToken'], (string) $options['vwsAccountToken'] ) ) : ?>
		<li><?php esc_html_e( 'The streaming callback token differs from the connected-account token. Reconnect or reselect the account and sync its settings.', 'webcam-2way-videochat' ); ?></li>
		<?php endif; ?>
		<li><?php echo esc_html( self::streamingSecurityMessage( self::streamingSecurityState() ) ); ?></li>
	</ul>
	<p><?php esc_html_e( 'If a call still fails, ask the provider to verify the account is loaded on the selected WebRTC server, the login callback is reachable from that server, and the server has reloaded the current account settings. Do not send tokens or user PINs in a support request.', 'webcam-2way-videochat' ); ?></p>
</div>

<?php if ( $vws_connected ) : ?>
<div id="vws-account-info" style="margin: 15px 0; padding: 16px 20px; border-left: 4px solid #00a32a; background: #f0f6f0; border-radius: 0 4px 4px 0;">
	<h4 style="margin: 0 0 12px 0; color: #1d2327;"><?php esc_html_e( 'Connected Account', 'webcam-2way-videochat' ); ?></h4>
	<table class="widefat fixed" style="max-width: 600px; background: transparent; border: none;">
		<tbody>
			<tr><th style="width: 140px; padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><?php echo esc_html__( 'Account Name', 'webcam-2way-videochat' ); ?></th><td style="padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><code><?php echo esc_html( $options['vwsAccount'] ?? '—' ); ?></code></td></tr>
			<tr><th style="padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><?php echo esc_html__( 'Account Token', 'webcam-2way-videochat' ); ?></th><td style="padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><code><?php echo esc_html( substr( $options['vwsAccountToken'] ?? '', 0, 20 ) . '...' ); ?></code></td></tr>
			<?php if ( ! empty( $options['vwsContactName'] ) || ! empty( $options['vwsContactEmail'] ) ) : ?>
			<tr><th style="padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><?php echo esc_html__( 'Contact', 'webcam-2way-videochat' ); ?></th><td style="padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><?php echo esc_html( trim( ( $options['vwsContactName'] ?? '' ) . ( ! empty( $options['vwsContactName'] ) && ! empty( $options['vwsContactEmail'] ) ? ' — ' : '' ) . ( $options['vwsContactEmail'] ?? '' ) ) ); ?></td></tr>
			<?php endif; ?>
			<?php if ( ! empty( $options['vwsPlanName'] ) ) : ?>
			<tr><th style="padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><?php echo esc_html__( 'Plan', 'webcam-2way-videochat' ); ?></th><td style="padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><strong><?php echo esc_html( $options['vwsPlanName'] ); ?></strong></td></tr>
			<?php endif; ?>
			<?php if ( is_array( $vws_plan_items ) && ! empty( $vws_plan_items ) ) : ?>
			<tr><th style="padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><?php echo esc_html__( 'Plan Properties', 'webcam-2way-videochat' ); ?></th><td style="padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><?php
				$plan_bits = array();
				foreach ( $vws_plan_items as $plan_key => $plan_value ) {
					$plan_bits[] = '<strong>' . esc_html( $plan_key ) . ':</strong> ' . esc_html( $plan_value );
				}
					echo wp_kses( implode( ' | ', $plan_bits ), array( 'strong' => array() ) );
			?></td></tr>
			<?php endif; ?>
			<?php if ( ! empty( $options['vwsAccountCreated'] ) ) : ?>
			<tr><th style="padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><?php echo esc_html__( 'Created', 'webcam-2way-videochat' ); ?></th><td style="padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><?php echo esc_html( $options['vwsAccountCreated'] ); ?></td></tr>
			<?php endif; ?>
			<?php if ( ! empty( $options['vwsLastSyncTime'] ) ) : ?>
			<tr><th style="padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><?php echo esc_html__( 'Last Sync', 'webcam-2way-videochat' ); ?></th><td style="padding: 6px 10px; border-bottom: 1px solid #c3c4c7;"><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), intval( $options['vwsLastSyncTime'] ) + ( get_option( 'gmt_offset', 0 ) * HOUR_IN_SECONDS ) ) ); ?></td></tr>
			<?php endif; ?>
			<?php if ( $vws_token_expires > 0 ) : ?>
			<tr><th style="padding: 6px 10px;"><?php echo esc_html__( 'Session Expires', 'webcam-2way-videochat' ); ?></th><td style="padding: 6px 10px;"><?php
				echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $vws_token_expires + ( get_option( 'gmt_offset', 0 ) * HOUR_IN_SECONDS ) ) );
				if ( $vws_token_expired ) {
					echo ' <span style="color:#b32d2e;font-weight:bold;">- ' . esc_html__( 'Expired', 'webcam-2way-videochat' ) . '</span>';
				}
			?></td></tr>
			<?php elseif ( ! empty( $options['vwsRemoteToken'] ) ) : ?>
			<tr><th style="padding: 6px 10px;"><?php echo esc_html__( 'Session Expires', 'webcam-2way-videochat' ); ?></th><td style="padding: 6px 10px;"><?php echo esc_html__( 'Never', 'webcam-2way-videochat' ); ?></td></tr>
			<?php endif; ?>
		</tbody>
	</table>
		<p id="vws-account-actions" class="description"><?php esc_html_e( 'Update Settings pushes this plugin’s callback URLs to the connected account without importing local server settings. Sync Account retrieves/imports the latest account, server and plan settings, then pushes this plugin’s callbacks. Both actions intentionally replace another plugin/site’s callback selection for this account; other apps sharing it may need reconfiguration when reused.', 'webcam-2way-videochat' ); ?></p>
<div style="margin-top: 12px;">
			<button type="button" class="button button-primary" id="vws-sync-btn"><?php echo esc_html__( 'Sync Account', 'webcam-2way-videochat' ); ?></button>
			<button type="button" class="button" id="vws-update-settings-btn" style="margin-left: 8px;"><?php echo esc_html__( 'Update Settings', 'webcam-2way-videochat' ); ?></button>
			<button type="button" class="button" id="vws-disconnect-btn" style="margin-left: 8px;"><?php echo esc_html__( 'Disconnect', 'webcam-2way-videochat' ); ?></button>
		</div>
	
<div id="vws-sync-result" style="margin-top: 10px;"></div>
</div>
<?php else : ?>
<div style="margin: 15px 0; padding: 12px 16px; border-left: 4px solid #dba617; background: #fff8e5;">
	<strong><?php esc_html_e( 'Not connected.', 'webcam-2way-videochat' ); ?></strong> <?php esc_html_e( 'Register or login below to connect your VideoWhisper account.', 'webcam-2way-videochat' ); ?>
</div>
<?php endif; ?>

<div id="vws-wizard" style="max-width: 700px; margin-top: 16px;">
	<h4 id="vws-wizard-title"><?php echo $vws_connected ? esc_html__( 'Reconnect or Change Account', 'webcam-2way-videochat' ) : esc_html__( 'Connect to VideoWhisper', 'webcam-2way-videochat' ); ?></h4>
	<div id="vws-step-connect">
		<button type="button" class="button button-primary" id="vws-connect-btn"><?php echo esc_html__( 'Connect', 'webcam-2way-videochat' ); ?></button>
		<span class="description" style="margin-left: 8px;"><?php esc_html_e( 'Show the registration and login form provided by the Remote Connect service.', 'webcam-2way-videochat' ); ?></span>
		<div id="vws-connect-result" style="margin-top: 8px;"></div>
	</div>

	<div id="vws-wizard-steps" style="display:none;">
		<div style="margin-bottom: 12px;">
			<label><input type="radio" name="vws_mode" value="register" checked> <?php echo esc_html__( 'New Contact (Register)', 'webcam-2way-videochat' ); ?></label>&nbsp;&nbsp;
			<label><input type="radio" name="vws_mode" value="login"> <?php echo esc_html__( 'Existing Contact (Login)', 'webcam-2way-videochat' ); ?></label>
		</div>

		<div id="vws-step-register">
			<h5><?php esc_html_e( 'Step 1: Register', 'webcam-2way-videochat' ); ?></h5>
			<table class="form-table">
				<tr><th><?php echo esc_html__( 'Name', 'webcam-2way-videochat' ); ?></th><td><input type="text" id="vws-name" size="40" value="<?php echo esc_attr( wp_get_current_user()->display_name ); ?>"/></td></tr>
				<tr><th><?php echo esc_html__( 'Email', 'webcam-2way-videochat' ); ?></th><td><input type="email" id="vws-email" size="40" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>"/><br><small><?php echo esc_html__( 'A confirmation code will be sent to this email address — it is required to complete registration.', 'webcam-2way-videochat' ); ?></small></td></tr>
			</table>
			<div id="vws-form-fields"></div>
			<div id="vws-form-terms" style="margin: 8px 0;"></div>
			<button type="button" class="button button-primary" id="vws-register-btn"><?php echo esc_html__( 'Register', 'webcam-2way-videochat' ); ?></button>
			<div id="vws-register-result" style="margin-top: 8px;"></div>
		</div>

		<div id="vws-step-login" style="display:none;">
			<h5><?php esc_html_e( 'Step 1: Login', 'webcam-2way-videochat' ); ?></h5>
			<p><?php echo wp_kses_post( __( 'Enter your email and request a login PIN. If you already have a PIN, enter it directly and click <strong>Login</strong>.', 'webcam-2way-videochat' ) ); ?></p>
			<table class="form-table">
				<tr><th><?php echo esc_html__( 'Email', 'webcam-2way-videochat' ); ?></th><td><input type="email" id="vws-login-email" size="40" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>"/></td></tr>
				<tr><th><?php echo esc_html__( 'PIN', 'webcam-2way-videochat' ); ?></th><td>
					<input type="text" id="vws-login-pin" size="10" maxlength="6" style="font-size:16px; letter-spacing:3px;" placeholder="______"/>
					<button type="button" class="button" id="vws-login-sendpin-btn" style="margin-left: 8px;"><?php echo esc_html__( 'Send PIN', 'webcam-2way-videochat' ); ?></button>
				</td></tr>
			</table>
			<button type="button" class="button button-primary" id="vws-login-btn"><?php echo esc_html__( 'Login', 'webcam-2way-videochat' ); ?></button>
			<div id="vws-login-result" style="margin-top: 8px;"></div>
		</div>

		<div id="vws-step-confirm" style="display:none;">
			<h5><?php esc_html_e( 'Step 2: Confirm Email', 'webcam-2way-videochat' ); ?></h5>
			<p><?php esc_html_e( 'A confirmation PIN has been sent to your email. Check your inbox (and spam folder).', 'webcam-2way-videochat' ); ?></p>
			<p><small><?php echo wp_kses_post( __( "Can't find it? Also check other categories like <em>Updates</em> in your email client. Confirmation emails can sometimes take a while to arrive, especially when using email forwarders.", 'webcam-2way-videochat' ) ); ?></small></p>
			<table class="form-table">
				<tr><th><?php echo esc_html__( 'Confirmation PIN', 'webcam-2way-videochat' ); ?></th><td><input type="text" id="vws-pin" size="10" maxlength="6" style="font-size:16px; letter-spacing:3px;"/></td></tr>
			</table>
			<button type="button" class="button button-primary" id="vws-confirm-btn"><?php echo esc_html__( 'Confirm', 'webcam-2way-videochat' ); ?></button>
			<div id="vws-confirm-result" style="margin-top: 8px;"></div>
		</div>

		<div id="vws-step-accounts" style="display:none;">
			<h5><?php esc_html_e( 'Step 3: Select Account', 'webcam-2way-videochat' ); ?></h5>
			<div id="vws-accounts-list"></div>
			<div id="vws-accounts-result" style="margin-top: 8px;"></div>
		</div>

		<div id="vws-step-done" style="display:none;">
			<div style="padding: 16px; background: #f0f6f0; border-left: 4px solid #00a32a; margin: 10px 0;">
				<strong><?php esc_html_e( 'Connected successfully.', 'webcam-2way-videochat' ); ?></strong>
				<p><?php esc_html_e( 'Streaming settings have been imported and the linked account details have been updated on VideoWhisper.', 'webcam-2way-videochat' ); ?></p>
			</div>
		</div>
	</div>
</div>

<details style="max-width:700px; margin-top:18px;">
	<summary style="cursor:pointer; font-weight:600;"><?php echo esc_html__( 'Advanced Settings: Custom Connect CRM', 'webcam-2way-videochat' ); ?></summary>
	<h4><?php esc_html_e( 'Remote Connect URL', 'webcam-2way-videochat' ); ?></h4>
	<input name="vwsRemoteURL" type="text" id="vwsRemoteURL" size="80" maxlength="256" value="<?php echo esc_attr( $vws_remote_url ); ?>"/>
	<br><?php esc_html_e( 'The VideoWhisper CRM site that provides free accounts and streaming services. Change this only when deploying a separate CRM and streaming server to share accounts.', 'webcam-2way-videochat' ); ?>
	<?php submit_button( __( 'Save Changes', 'webcam-2way-videochat' ) ); ?>
</details>

<script>
(function($) {
	var remoteURL = <?php echo wp_json_encode( $vws_remote_url ); ?>;
	var defaultRemoteURL = 'https://consult.videowhisper.com';
	var L = <?php echo wp_json_encode( $vws_i18n ); ?>;
	function fmt(str) { var args = Array.prototype.slice.call(arguments, 1); return String(str).replace(/%(\d+)\$s/g, function(m, i) { return args[i - 1]; }); }
	var apiBase = remoteURL + '/wp-json/video-live-support/v1/remote/';
	var ajaxURL = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
	var nonce = <?php echo wp_json_encode( wp_create_nonce( 'vws_remote_connect' ) ); ?>;
	var loginURL = <?php echo wp_json_encode( self::webcamAppLoginValidationUrl() ); ?>;
	var siteUrl = <?php echo wp_json_encode( home_url() ); ?>;
	var clientReturnUrl = <?php echo wp_json_encode( $client_return_url ); ?>;
	var confirmationParam = new URLSearchParams(window.location.search).get('confirmation') || '';
	var state = { contact_id: 0, pin: '', token: '', remote_token: '', remote_token_expires: 0 };
	var formFields = [];
	var registrationReady = false;
	var enforceReferrerMatch = false;

	function getClientSiteDomain() {
		return (siteUrl || '').replace(/^https?:\/\//i, '').replace(/^www\./i, '').replace(/\/.*$/, '').toLowerCase();
	}

	function withRemoteContext(payload) {
		payload = payload || {};
		payload.client_plugin = 'webcam-2way-videochat';
		payload.client_site_url = siteUrl;
		payload.client_site = getClientSiteDomain();
		return payload;
	}

	function remotePost(endpoint, payload) {
		return $.ajax({
			url: apiBase + endpoint,
			method: 'POST',
			data: JSON.stringify(withRemoteContext(payload || {})),
			contentType: 'application/json; charset=UTF-8',
			dataType: 'json'
		});
	}

	function escHtml(s) { return $('<span>').text(s || '').html(); }
	function escAttr(s) { return (s || '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
	function normalizeAccountName(value) {
		return (value || '').toString().replace(/^https?:\/\//i, '').replace(/^www\./i, '').replace(/\/.*$/, '').toLowerCase();
	}

	function loadConfig() {
		registrationReady = false;
		formFields = [];
		$('#vws-form-fields, #vws-form-terms').empty();
		var btn = $('#vws-connect-btn');
		btn.prop('disabled', true).text(L.connecting);
		$('#vws-connect-result').html('');
		remoteURL = ($('#vwsRemoteURL').val() || defaultRemoteURL).replace(/\/+$/, '') || defaultRemoteURL;
		$('#vwsRemoteURL').val(remoteURL);
		apiBase = remoteURL + '/wp-json/video-live-support/v1/remote/';

		$.get(apiBase + 'config').done(function(data) {
			if (data.error) {
				$('#vws-connect-result').html('<div style="padding:12px 16px; border-left:4px solid #b32d2e; background:#fef0f0; margin-top:8px;">' + fmt(L.apiUnavailable, escHtml(remoteURL)) + '</div>');
				btn.prop('disabled', false).text(L.connect);
				return;
			}
			enforceReferrerMatch = !!data.enforce_referrer_match;
			registrationReady = !!(data.form && Array.isArray(data.fields));
			if (registrationReady) {
				var html = '<table class="form-table">';
				data.fields.forEach(function(f) {
					formFields.push(f.name);
					html += '<tr><th>' + escHtml(f.name) + '</th><td>';
					if ((f.type === 'select' || f.type === 'multiselect') && f.options) {
						var isMulti = (f.type === 'multiselect');
						var useCheckboxes = isMulti && f.options.length <= 15;
						if (useCheckboxes) {
							html += '<div id="vws-field-' + escAttr(f.name) + '" class="vws-checkbox-group">';
							f.options.forEach(function(o) {
								html += '<label style="display:inline-block; margin:0 14px 6px 0;"><input type="checkbox" value="' + escAttr(o) + '"> ' + escHtml(o) + '</label>';
							});
							html += '</div>';
						} else {
							html += '<select id="vws-field-' + escAttr(f.name) + '"' + (isMulti ? ' multiple size="' + Math.min(f.options.length, 6) + '"' : '') + '>';
							if (!isMulti) html += '<option value="">-</option>';
							f.options.forEach(function(o) { html += '<option value="' + escAttr(o) + '">' + escHtml(o) + '</option>'; });
							html += '</select>';
							if (isMulti) html += '<br><small>' + escHtml(L.holdMulti) + '</small>';
						}
					} else if (f.type === 'textarea') {
						html += '<textarea id="vws-field-' + escAttr(f.name) + '" rows="3" cols="40"></textarea>';
					} else if (f.type === 'toggle') {
						html += '<input type="checkbox" id="vws-field-' + escAttr(f.name) + '" value="1">';
					} else {
						var val = f.name === 'Website' ? siteUrl : '';
						html += '<input type="text" id="vws-field-' + escAttr(f.name) + '" size="40" value="' + escAttr(val) + '"' + (f.name === 'Website' && enforceReferrerMatch ? ' readonly' : '') + '>';
					}
					if (f.instructions) html += '<br><small>' + escHtml(f.instructions) + '</small>';
					html += '</td></tr>';
				});
				html += '</table>';
				$('#vws-form-fields').html(html);

				if (data.form.terms) {
					var termsHtml = '<label><input type="checkbox" id="vws-agree-terms"> ';
					termsHtml += data.form.termsUrl ? fmt(L.agreeTermsLink, escAttr(data.form.termsUrl)) : escHtml(data.form.terms);
					termsHtml += '</label>';
					$('#vws-form-terms').html(termsHtml);
				}
			}
			$('#vws-step-connect').hide();
			$('#vws-wizard-steps').show();
		}).fail(function(xhr) {
			var detail = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : '';
			$('#vws-connect-result').html('<div style="padding:12px 16px; border-left:4px solid #b32d2e; background:#fef0f0; margin-top:8px;">' + fmt(L.apiUnavailable, escHtml(remoteURL)) + (detail ? ' ' + fmt(L.serverDetail, escHtml(detail)) : '') + '</div>');
			btn.prop('disabled', false).text(L.connect);
		});
	}

	$('#vws-connect-btn').on('click', loadConfig);

	$('input[name=vws_mode]').on('change', function() {
		if ($(this).val() === 'login') {
			$('#vws-step-register').hide();
			$('#vws-step-login').show();
		} else {
			$('#vws-step-register').show();
			$('#vws-step-login').hide();
		}
	});

	function resetWizard() {
		$('#vws-step-confirm').hide();
		$('#vws-step-accounts').hide();
		$('#vws-step-done').hide();
		$('#vws-register-result').html('');
		$('#vws-login-result').html('');
		$('#vws-confirm-result').html('');
		$('#vws-accounts-result').html('');
		$('#vws-pin').val('');
		$('#vws-login-pin').val('');
		$('input[name=vws_mode][value=login]').prop('checked', true).trigger('change');
		state = { contact_id: 0, pin: '', token: '', remote_token: '', remote_token_expires: 0 };
	}

	function switchToLogin(email) {
		resetWizard();
		if (email) {
			$('#vws-login-email').val(email);
		}
		$('#vws-login-result').html('<span style="color:#00a32a;">' + L.enterPin + '</span>');
	}

	$('#vws-register-btn').on('click', function() {
		if (!registrationReady) {
			$('#vws-register-result').text(<?php echo wp_json_encode( __( 'Load the registration form before registering.', 'webcam-2way-videochat' ) ); ?>);
			return;
		}
		var btn = $(this);
		btn.prop('disabled', true);
		var fields = {};
		formFields.forEach(function(name) {
			var el = $(document.getElementById('vws-field-' + name));
			if (!el.length) return;
			if (el.hasClass('vws-checkbox-group')) {
				var checked = [];
				el.find('input:checked').each(function() {
					checked.push($(this).val());
				});
				fields[name] = checked;
			} else if (el.is(':checkbox')) {
				fields[name] = el.is(':checked') ? '1' : '0';
			} else if (el.is('select[multiple]')) {
				var selected = el.val();
				fields[name] = selected || [];
			} else {
				fields[name] = el.val();
			}
		});

		if ($('#vws-agree-terms').length && !$('#vws-agree-terms').is(':checked')) {
			$('#vws-register-result').html('<span style="color:#b32d2e;">' + escHtml(L.agreeTerms) + '</span>');
			btn.prop('disabled', false);
			return;
		}

			remotePost('register', {
				name: $('#vws-name').val(),
				email: $('#vws-email').val(),
				fields: fields,
				client_return_url: clientReturnUrl
			}).done(function(data) {
			if (data.error) {
				if (data.confirmed) {
					$('#vws-register-result').html('<span style="color:#dba617;">' + escHtml(data.error) + '</span>');
					$('input[name=vws_mode][value=login]').prop('checked', true).trigger('change');
					$('#vws-login-email').val($('#vws-email').val());
				} else {
					$('#vws-register-result').html('<span style="color:#b32d2e;">' + escHtml(data.error) + '</span>');
				}
			} else {
				state.contact_id = data.contact_id;
				$('#vws-step-confirm').show();
				$('#vws-register-result').html('<span style="color:#00a32a;">' + escHtml(data.message) + '</span>');
			}
			btn.prop('disabled', false);
		}).fail(function(xhr) {
			var msg = xhr.responseJSON ? xhr.responseJSON.error || L.requestFailed : L.requestFailed;
			var resultHtml = '<span style="color:#b32d2e;">' + escHtml(msg) + '</span>';

			if (xhr.status === 409 && msg.indexOf('already exists for domain') !== -1) {
				var domainForReminder = siteUrl.replace(/^https?:\/\//, '').replace(/^www\./, '').replace(/\/.*$/, '');
				resultHtml += '<br><button type="button" class="button" id="vws-register-reminder" style="margin-top:8px;">' + escHtml(fmt(L.requestReminderFor, domainForReminder)) + '</button>';
				resultHtml += '<br><small style="color:#666;">' + escHtml(L.reminderInfo) + '</small>';
			}

			$('#vws-register-result').html(resultHtml);

			$('#vws-register-reminder').on('click', function() {
				var reminderButton = $(this);
				var domainForReminder = siteUrl.replace(/^https?:\/\//, '').replace(/^www\./, '').replace(/\/.*$/, '');
				reminderButton.prop('disabled', true).text(L.sending);
					remotePost('reminder', {
						account_name: domainForReminder,
						client_return_url: clientReturnUrl
					}).done(function(reminderData) {
					$('#vws-register-result').html('<span style="color:#00a32a;">' + escHtml(reminderData.message || L.reminderSent) + '</span>' +
						'<br><small>' + escHtml(L.reminderLogin) + '</small>' +
						'<br><button type="button" class="button button-primary" id="vws-goto-login-from-register" style="margin-top:8px;">' + escHtml(L.loginNow) + '</button>');
					$('#vws-goto-login-from-register').on('click', function() { switchToLogin(''); });
				}).fail(function(reminderXhr) {
					var reminderMsg = reminderXhr.responseJSON ? reminderXhr.responseJSON.error || L.reminderFailed : L.reminderFailed;
					$('#vws-register-result').html('<span style="color:#b32d2e;">' + escHtml(reminderMsg) + '</span>');
				});
			});

			if (xhr.responseJSON && xhr.responseJSON.contact_id) {
				state.contact_id = xhr.responseJSON.contact_id;
				$('#vws-step-confirm').show();
			}
			btn.prop('disabled', false);
		});
	});

	$('#vws-login-sendpin-btn').on('click', function() {
		var btn = $(this);
		var email = $('#vws-login-email').val().trim();
		if (!email) {
			$('#vws-login-result').html('<span style="color:#b32d2e;">' + escHtml(L.enterEmail) + '</span>');
			return;
		}
		btn.prop('disabled', true).text(L.sending);
			remotePost('login', {
				email: email,
				client_return_url: clientReturnUrl
			}).done(function(data) {
			state.contact_id = data.contact_id || 0;
			$('#vws-login-result').html('<span style="color:#00a32a;">' + escHtml(data.message || L.pinSent) + '</span>');
			btn.prop('disabled', false).text(L.sendPin);
		}).fail(function(xhr) {
			var msg = xhr.responseJSON ? xhr.responseJSON.error || L.requestFailed : L.requestFailed;
			$('#vws-login-result').html('<span style="color:#b32d2e;">' + escHtml(msg) + '</span>');
			btn.prop('disabled', false).text(L.sendPin);
		});
	});

	$('#vws-login-btn').on('click', function() {
		var btn = $(this);
		var email = $('#vws-login-email').val().trim();
		var pin = $('#vws-login-pin').val().trim();
		if (!email || !pin) {
			$('#vws-login-result').html('<span style="color:#b32d2e;">' + escHtml(L.enterEmailPin) + '</span>');
			return;
		}
		btn.prop('disabled', true).text(L.loggingIn);
			remotePost('confirm', { email: email, pin: pin }).done(function(data) {
			if (data.error) {
				$('#vws-login-result').html('<span style="color:#b32d2e;">' + escHtml(data.error) + '</span>');
				btn.prop('disabled', false).text(L.login);
				return;
			}
			state.contact_id = data.contact_id || 0;
			state.pin = data.contact_pin || pin;
			state.remote_token = data.remote_token || '';
			state.remote_token_expires = data.remote_token_expires || 0;
			$('#vws-step-login').hide();
			showAccounts(data.accounts || [], data.accounts_limit || 0);
			if (data.settings && data.accounts && data.accounts.length === 1) {
				importSettings(data.accounts[0].token, data.settings, data.account || null);
			}
			btn.prop('disabled', false).text(L.login);
		}).fail(function(xhr) {
			var msg = xhr.responseJSON ? xhr.responseJSON.error || L.pinFailed : L.pinFailed;
			$('#vws-login-result').html('<span style="color:#b32d2e;">' + escHtml(msg) + '</span>');
			btn.prop('disabled', false).text(L.login);
		});
	});

	$('#vws-confirm-btn').on('click', function() {
		var btn = $(this);
		btn.prop('disabled', true);
			remotePost('confirm', {
				contact_id: state.contact_id,
				pin: $('#vws-pin').val().trim()
			}).done(function(data) {
			if (data.error) {
				$('#vws-confirm-result').html('<span style="color:#b32d2e;">' + escHtml(data.error) + '</span>');
			} else {
				state.pin = data.contact_pin || $('#vws-pin').val().trim();
				state.remote_token = data.remote_token || '';
				state.remote_token_expires = data.remote_token_expires || 0;
				showAccounts(data.accounts || [], data.accounts_limit || 0);
				if (data.settings && data.accounts && data.accounts.length === 1) {
					importSettings(data.accounts[0].token, data.settings, data.account || null);
				} else if ((!data.accounts || !data.accounts.length) && data.account_exists_domain) {
					var reminderHtml = '<span style="color:#dba617;">' + fmt(L.accountExists, escHtml(data.account_exists_domain)) + '</span>';
					reminderHtml += ' <button type="button" class="button" id="vws-request-reminder" style="margin-top:8px;">' + escHtml(L.requestReminder) + '</button>';
					reminderHtml += ' <button type="button" class="button" id="vws-connect-other-email" style="margin-top:8px;">' + escHtml(L.connectOther) + '</button>';
					$('#vws-confirm-result').html(reminderHtml);

					$('#vws-connect-other-email').on('click', function() { switchToLogin(''); });

					$('#vws-request-reminder').on('click', function() {
						var reminderButton = $(this);
						reminderButton.prop('disabled', true).text(L.sending);
							remotePost('reminder', {
								account_name: data.account_exists_domain,
								client_return_url: clientReturnUrl
							}).done(function(reminderData) {
							$('#vws-confirm-result').html('<span style="color:#00a32a;">' + escHtml(reminderData.message || L.reminderSent) + '</span>' +
								'<br><small>' + escHtml(L.reminderLogin) + '</small>' +
								'<br><button type="button" class="button button-primary" id="vws-goto-login-from-confirm" style="margin-top:8px;">' + escHtml(L.loginNow) + '</button>');
							$('#vws-goto-login-from-confirm').on('click', function() { switchToLogin(''); });
						}).fail(function(reminderXhr) {
							var reminderMsg = reminderXhr.responseJSON ? reminderXhr.responseJSON.error || L.reminderFailed : L.reminderFailed;
							$('#vws-confirm-result').html('<span style="color:#b32d2e;">' + escHtml(reminderMsg) + '</span>');
						});
					});
				}
			}
			btn.prop('disabled', false);
		}).fail(function(xhr) {
			var msg = xhr.responseJSON ? xhr.responseJSON.error || L.confirmFailed : L.confirmFailed;
			$('#vws-confirm-result').html('<span style="color:#b32d2e;">' + escHtml(msg) + '</span>');
			btn.prop('disabled', false);
		});
	});

	function showAccounts(accounts, accountsLimit) {
		$('#vws-step-accounts').show();
		var siteDomain = getClientSiteDomain();
		var orderedAccounts = (accounts || []).slice().sort(function(left, right) {
			var leftRecommended = ((left.lifecycle && left.lifecycle.domain === siteDomain) || normalizeAccountName(left.name) === siteDomain) ? 1 : 0;
			var rightRecommended = ((right.lifecycle && right.lifecycle.domain === siteDomain) || normalizeAccountName(right.name) === siteDomain) ? 1 : 0;
			if (leftRecommended !== rightRecommended) {
				return rightRecommended - leftRecommended;
			}
			return normalizeAccountName(left.name).localeCompare(normalizeAccountName(right.name));
		});
		var html = '';
		if (orderedAccounts.length > 0) {
			html += '<table class="widefat fixed striped"><thead><tr><th>' + escHtml(L.account) + '</th><th>' + escHtml(L.token) + '</th><th>' + escHtml(L.action) + '</th></tr></thead><tbody>';
			orderedAccounts.forEach(function(a) {
				var recommended = (a.lifecycle && a.lifecycle.domain === siteDomain) || normalizeAccountName(a.name) === siteDomain;
				html += '<tr><td>' + escHtml(a.name);
				if (recommended) {
					html += ' <strong style="color:#00a32a;">' + escHtml(L.recommended) + '</strong>';
				}
				html += '</td><td><code>' + escHtml((a.token || '').substring(0, 20)) + '...</code></td>';
				html += '<td><button type="button" class="button button-primary vws-select-account" data-token="' + escAttr(a.token) + '">' + escHtml(recommended ? L.useAccountRec : L.useAccount) + '</button></td></tr>';
			});
			html += '</tbody></table>';
		} else {
			html += '<p style="color:#dba617;">' + escHtml(L.noAccounts) + '</p>';
		}

		var limit = parseInt(accountsLimit, 10) || 0;
		var trialAware = (accounts || []).some(function(a) { return a.lifecycle && a.lifecycle.contract === 1 && a.lifecycle.quota_policy_active === true; });
		var freeUsed = (accounts || []).filter(function(a) { return a.lifecycle && a.lifecycle.quota_counted === true; }).length;

		if ((trialAware && limit === 0) || (limit > 0 && (trialAware ? freeUsed : orderedAccounts.length) >= limit)) {
			html += '<p style="color:#b32d2e; margin-top:10px;">' + fmt(L.accountLimit, trialAware ? freeUsed : orderedAccounts.length, limit) + '</p>';
		} else {
			html += '<div id="vws-new-account-section" style="margin-top:12px;">';
			html += '<button type="button" class="button" id="vws-show-new-account">' + escHtml(L.createNewAccount) + '</button>';
			html += '<div id="vws-new-account-form" style="display:none; margin-top:10px; padding:12px; background:#f6f7f7; border:1px solid #c3c4c7; border-radius:4px;">';
			html += '<h5 style="margin:0 0 8px;">' + escHtml(L.createNewAccount) + '</h5>';
			html += '<label>' + escHtml(L.websiteDomain) + ' <input type="text" id="vws-new-account-website" size="40" value="' + escAttr(siteUrl) + '"' + (enforceReferrerMatch ? ' readonly' : '') + '></label>';
			html += '<br><button type="button" class="button button-primary" id="vws-create-account-btn" style="margin-top:8px;">' + escHtml(L.createAccount) + '</button>';
			html += ' <button type="button" class="button" id="vws-cancel-new-account" style="margin-top:8px;">' + escHtml(L.cancel) + '</button>';
			html += '<div id="vws-new-account-result" style="margin-top:8px;"></div></div></div>';
		}

		$('#vws-accounts-list').html(html);

		if (orderedAccounts.length === 0) {
			$('#vws-show-new-account').hide();
			$('#vws-new-account-form').show();
		}

			$('.vws-select-account').on('click', function() {
				var token = $(this).data('token');
				$(this).prop('disabled', true).text(L.loading);
				remotePost('settings', { token: token }).done(function(data) {
				if (data.settings) {
					importSettings(token, data.settings, data.account || null);
				}
			}).fail(function() {
				$('#vws-accounts-result').html('<span style="color:#b32d2e;">' + escHtml(L.settingsFailed) + '</span>');
			});
		});

		$('#vws-show-new-account').on('click', function() {
			$(this).hide();
			$('#vws-new-account-form').show();
		});

		$('#vws-cancel-new-account').on('click', function() {
			$('#vws-new-account-form').hide();
			$('#vws-show-new-account').show();
		});

		$('#vws-create-account-btn').on('click', function() {
			var btn = $(this);
			var website = $('#vws-new-account-website').val().trim();
			if (!website) {
				$('#vws-new-account-result').html('<span style="color:#b32d2e;">' + escHtml(L.enterWebsite) + '</span>');
				return;
			}
			btn.prop('disabled', true).text(L.creating);
			var payload = { contact_id: state.contact_id, website: website };
			if (state.remote_token) payload.remote_token = state.remote_token;
			else payload.pin = state.pin;
				remotePost('account_new', payload).done(function(data) {
					if (data.error) {
						$('#vws-new-account-result').html('<span style="color:#b32d2e;">' + escHtml(data.error) + '</span>');
						btn.prop('disabled', false).text(L.createAccount);
					} else {
						$('#vws-new-account-result').html('<span style="color:#00a32a;">' + escHtml(data.message || L.accountCreated) + '</span>');
						if (data.account && data.account.token && data.settings) {
							importSettings(data.account.token, data.settings, data.account);
						} else if (data.account && data.account.token) {
							remotePost('settings', { token: data.account.token }).done(function(settingsData) {
								if (settingsData.settings) {
									importSettings(data.account.token, settingsData.settings, settingsData.account || data.account);
								} else {
									showAccounts(data.accounts || [], data.accounts_limit || accountsLimit);
								}
							}).fail(function() {
								showAccounts(data.accounts || [], data.accounts_limit || accountsLimit);
							});
						} else {
							showAccounts(data.accounts || [], data.accounts_limit || accountsLimit);
						}
					}
				}).fail(function(xhr) {
				var msg = xhr.responseJSON ? xhr.responseJSON.error || L.accountCreateFailed : L.accountCreateFailed;
				var errHtml = '<span style="color:#b32d2e;">' + escHtml(msg) + '</span>';
				if (xhr.responseJSON && xhr.responseJSON.account_exists_domain) {
					errHtml += '<br><button type="button" class="button" id="vws-acct-request-reminder" style="margin-top:8px;">' + escHtml(fmt(L.requestReminderFor, xhr.responseJSON.account_exists_domain)) + '</button>';
					errHtml += ' <button type="button" class="button" id="vws-acct-connect-other" style="margin-top:8px;">' + escHtml(L.connectOther) + '</button>';
				}
				$('#vws-new-account-result').html(errHtml);
				$('#vws-acct-request-reminder').on('click', function() {
					var reminderButton = $(this);
					reminderButton.prop('disabled', true).text(L.sending);
					remotePost('reminder', {
						account_name: xhr.responseJSON.account_exists_domain,
						client_return_url: clientReturnUrl
					}).done(function(reminderData) {
						$('#vws-new-account-result').html('<span style="color:#00a32a;">' + escHtml(reminderData.message || L.reminderSent) + '</span><br><small>' + escHtml(L.reminderLogin) + '</small>');
					}).fail(function(reminderXhr) {
						var reminderMsg = reminderXhr.responseJSON ? reminderXhr.responseJSON.error || L.reminderFailed : L.reminderFailed;
						$('#vws-new-account-result').html('<span style="color:#b32d2e;">' + escHtml(reminderMsg) + '</span>');
					});
				});
				$('#vws-acct-connect-other').on('click', function() { switchToLogin(''); });
				btn.prop('disabled', false).text(L.createAccount);
			});
		});
	}

	function importSettings(token, settings, account) {
		state.token = token;
		var saveData = {
			action: 'vw_2w_vws_remote_save',
			_wpnonce: nonce,
			token: token,
			contact_id: state.contact_id,
			contact_pin: state.pin,
			remote_token: state.remote_token || '',
			remote_token_expires: state.remote_token_expires || 0,
			remote_url: remoteURL,
			settings: JSON.stringify(settings),
			selected_app: $('#videoCallApp').val() || 'webcamapp',
			login_url: loginURL
		};
		if (account) saveData.account_info = JSON.stringify(account);
		$.post(ajaxURL, saveData).done(function(resp) {
			if (!resp || !resp.success) {
				$('#vws-accounts-result').text(L.saveFailed);
				return;
			}
			var doneHtml = '<div style="padding: 16px; background: #f0f6f0; border-left: 4px solid #00a32a; margin: 10px 0;"><strong>' + escHtml(L.connectedOk) + '</strong><p>' + escHtml(L.importedInfo) + '</p></div>';
			if (resp && resp.success && resp.data && resp.data.push_warning) {
				$('#vws-accounts-result').html('<span style="color:#dba617;">' + escHtml(resp.data.push_warning) + '</span>');
				doneHtml = '<div style="padding: 16px; background: #fff8e5; border-left: 4px solid #dba617; margin: 10px 0;"><strong>' + escHtml(L.connectedWarn) + '</strong><p>' + escHtml(resp.data.push_warning) + '</p><p>' + escHtml(L.useSyncAfter) + '</p></div>';
			}
			$('#vws-step-done').html(doneHtml).show();
			$('#vws-step-accounts').hide();
			$('#vws-step-confirm').hide();
		}).fail(function() {
			$('#vws-accounts-result').html('<span style="color:#b32d2e;">' + escHtml(L.saveFailed) + '</span>');
		});
	}

	$('#vws-disconnect-btn').on('click', function() {
		if (!confirm(L.confirmDisconnect)) return;
		$.post(ajaxURL, { action: 'vw_2w_vws_remote_save', _wpnonce: nonce, disconnect: 1 }).done(function() {
			location.reload();
		});
	});

	if (confirmationParam) {
		$('#vws-pin').val(confirmationParam);
		loadConfig();
	}
})(jQuery);
</script>
		<?php
	}

	static function vw_2w_vws_remote_save() {
        if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_send_json_error( __( 'POST required.', 'webcam-2way-videochat' ), 405 ); }
		check_ajax_referer( 'vws_remote_connect', '_wpnonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'webcam-2way-videochat' ), 403 );
		}

		$options = self::getOptions();

		if ( ! empty( $_POST['disconnect'] ) ) {
			$options['vwsContactId'] = 0;
			$options['vwsContactPin'] = '';
			$options['vwsRemoteToken'] = '';
			$options['vwsRemoteTokenExpires'] = 0;
			$options['vwsLastSyncTime'] = 0;
			$options['vwsAccountToken'] = '';
			$options['vwsContactName'] = '';
			$options['vwsContactEmail'] = '';
			$options['vwsPlanName'] = '';
			$options['vwsPlanProperties'] = '';
			$options['vwsAccountCreated'] = '';
			update_option( 'VWvideoChatOptions', $options );
			wp_send_json_success( array( 'message' => __( 'Disconnected.', 'webcam-2way-videochat' ) ) );
		}

		if ( isset( $_POST['contact_id'] ) ) {
			$options['vwsContactId'] = intval( $_POST['contact_id'] );
		}
		if ( isset( $_POST['remote_url'] ) ) {
			$options['vwsRemoteURL'] = esc_url_raw( wp_unslash( $_POST['remote_url'] ) );
			if ( '' === $options['vwsRemoteURL'] ) {
				$options['vwsRemoteURL'] = 'https://consult.videowhisper.com';
			}
		}
		if ( isset( $_POST['contact_pin'] ) ) {
			$options['vwsContactPin'] = sanitize_text_field( wp_unslash( $_POST['contact_pin'] ) );
		}
		if ( isset( $_POST['token'] ) ) {
			$options['vwsAccountToken'] = sanitize_text_field( wp_unslash( $_POST['token'] ) );
		}
		if ( isset( $_POST['remote_token'] ) && '' !== $_POST['remote_token'] ) {
			$options['vwsRemoteToken'] = sanitize_text_field( wp_unslash( $_POST['remote_token'] ) );
		}
		if ( isset( $_POST['remote_token_expires'] ) ) {
			$options['vwsRemoteTokenExpires'] = intval( $_POST['remote_token_expires'] );
		}
		if ( isset( $_POST['sync_time'] ) && intval( $_POST['sync_time'] ) > 0 ) {
			$options['vwsLastSyncTime'] = intval( $_POST['sync_time'] );
		}

			$selected_app  = isset( $_POST['selected_app'] ) ? sanitize_text_field( wp_unslash( $_POST['selected_app'] ) ) : ( $options['videoCallApp'] ?? 'webcamapp' );
			$imported_keys = array();
            $retrieved_keys = array();

			if ( ! empty( $_POST['settings'] ) ) {
				$settings = json_decode( sanitize_textarea_field( wp_unslash( $_POST['settings'] ) ), true );
				if ( is_array( $settings ) ) {
                    $retrieved_keys = array_values( array_filter( array_keys( $settings ), static function ( $key ) { return is_string( $key ) && preg_match( '/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $key ); } ) );
				$mapping = array(
					'vwsSocket' => 'vwsSocket',
					'vwsToken' => 'vwsToken',
					'vwsAccount' => 'vwsAccount',
					'webrtcServer' => 'webrtcServer',
					'webrtcVideoBitrate' => 'webrtcVideoBitrate',
					'webrtcAudioBitrate' => 'webrtcAudioBitrate',
				);

					foreach ( $mapping as $remote_key => $local_key ) {
						if ( isset( $settings[ $remote_key ] ) ) {
							$options[ $local_key ] = sanitize_text_field( $settings[ $remote_key ] );
							$imported_keys[] = $remote_key;
						}
					}

					if ( isset( $settings['webrtcVideoBitrate'] ) ) {
						$options['webcamAppStreamVideoBitrate'] = intval( $settings['webrtcVideoBitrate'] );
				}
				if ( isset( $settings['webrtcAudioBitrate'] ) ) {
					$options['webcamAppStreamAudioBitrate'] = intval( $settings['webrtcAudioBitrate'] );
				}

				$optional_keys = array( 'maxVideoBitrate', 'maxAudioBitrate', 'maxWidth', 'maxHeight', 'maxFramerate', 'totalConnections', 'totalBitrate' );
					foreach ( $optional_keys as $optional_key ) {
						if ( isset( $settings[ $optional_key ] ) ) {
							$options[ $optional_key ] = sanitize_text_field( $settings[ $optional_key ] );
							$imported_keys[] = $optional_key;
						}
					}

				if ( ! empty( $settings['webrtcServer'] ) ) {
					$options['serverType'] = sanitize_text_field( $settings['webrtcServer'] );
					$options['webrtcServer'] = sanitize_text_field( $settings['webrtcServer'] );
				}

					if ( isset( $settings['planName'] ) ) {
						$options['vwsPlanName'] = sanitize_text_field( $settings['planName'] );
						$imported_keys[] = 'planName';
					}
					if ( isset( $settings['planProperties'] ) ) {
						$options['vwsPlanProperties'] = sanitize_text_field( $settings['planProperties'] );
						$imported_keys[] = 'planProperties';
					}
				}
			}

		if ( $selected_app ) {
			$options['videoCallApp'] = $selected_app;
		}

		if ( 'webcamapp' === $selected_app ) {
			$options['serverType'] = 'videowhisper';
			$options['webrtcServer'] = 'videowhisper';
			$options['webcamAppEnabled'] = 1;
		} elseif ( 'wowza' === ( $options['serverType'] ?? '' ) ) {
			$options['videoCallApp'] = 'html5videochat';
		} elseif ( empty( $options['webrtcServer'] ) && ! empty( $options['serverType'] ) ) {
			$options['webrtcServer'] = $options['serverType'];
		}

		if ( ! empty( $_POST['account_info'] ) ) {
			$account = json_decode( sanitize_textarea_field( wp_unslash( $_POST['account_info'] ) ), true );
			if ( is_array( $account ) ) {
				if ( ! empty( $account['name'] ) ) {
					$options['vwsAccount'] = sanitize_text_field( $account['name'] );
				}
				if ( ! empty( $account['contact_name'] ) ) {
					$options['vwsContactName'] = sanitize_text_field( $account['contact_name'] );
				}
				if ( ! empty( $account['contact_email'] ) ) {
					$options['vwsContactEmail'] = sanitize_email( $account['contact_email'] );
				}
				if ( ! empty( $account['plan_name'] ) ) {
					$options['vwsPlanName'] = sanitize_text_field( $account['plan_name'] );
				}
				if ( ! empty( $account['created'] ) ) {
					$options['vwsAccountCreated'] = sanitize_text_field( $account['created'] );
				}
			}
		}


        update_option( 'VWvideoChatOptions', $options );
        $sync = self::streamingSecuritySync( true, true );
        $response = array(
            'message' => __( 'Settings saved.', 'webcam-2way-videochat' ),
            'imported_keys' => array_values( array_unique( $imported_keys ) ), 'retrieved_keys' => $retrieved_keys,
            'pushed_properties' => $sync['pushed'] ?? array(),
            'needs_action' => self::streamingSecurityNeedsAction( $sync ),
            'callback_message' => self::streamingSecurityMessage( $sync ),
        );
        if ( self::streamingSecurityNeedsAction( $sync ) ) {
            $response['push_warning'] = self::streamingSecurityMessage( $sync );
        }
		wp_send_json_success( $response );
	}

	static function webcamAppRender( $args = array() ) {
		$options = self::getOptions();

		if ( empty( $options['webcamAppEnabled'] ) ) {
			return '<div class="ui segment red">' . esc_html__( 'Webcam App is disabled in VideoCalls settings.', 'webcam-2way-videochat' ) . '</div>';
		}

		$args = shortcode_atts(
			array(
				'room' => '',
				'view' => '',
				'match' => 0,
				'media' => 'video',
			),
			$args
		);

		$room = sanitize_text_field( $args['room'] );
		$view = sanitize_text_field( $args['view'] );
		$match = intval( $args['match'] );

		$config_url = add_query_arg(
			array(
				'action' => 'vw_2w_webcamapp_config',
				'room' => $room,
				'view' => $view,
				'match' => $match,
				'media' => sanitize_key( $args['media'] ),
			),
			admin_url( 'admin-ajax.php' )
		);

		$plugin_url = dirname( plugin_dir_url( __FILE__ ) );
		$plugin_path = dirname( plugin_dir_path( __FILE__ ) );

		$css_file = self::webcamAppFindAsset( $plugin_path . '/static/webcamapp/index-*.css', 'webcamapp.css' );
		$js_file = self::webcamAppFindAsset( $plugin_path . '/static/webcamapp/index-*.js', 'webcamapp.js' );

		$css_version = file_exists( $plugin_path . '/static/webcamapp/' . $css_file ) ? (string) filemtime( $plugin_path . '/static/webcamapp/' . $css_file ) : '1.0.0';
		$js_version  = file_exists( $plugin_path . '/static/webcamapp/' . $js_file ) ? (string) filemtime( $plugin_path . '/static/webcamapp/' . $js_file ) : '1.0.0';

		self::videochatEnqueueWebrtc( $plugin_url . '/static/webcamapp/' . $css_file, $plugin_url . '/static/webcamapp/' . $js_file, 'vw-2w-webcamapp', $css_version, $js_version );
		wp_add_inline_script(
			'vw-2w-webcamapp',
			'window.videowhisperConfig = { configUrl: ' . wp_json_encode( $config_url ) . ' }; window.videowhisperConfig.extensions = ' . wp_json_encode( \VWS_Videochat_Host_V1::config( self::videochatContext( 'webrtc', 'root' ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '; document.cookie = "webcamapp=DoNotCache";',
			'before'
		);

		$custom_css = wp_strip_all_tags( html_entity_decode( stripslashes( $options['webcamAppCSS'] ?? '' ) ) );
		$is_embedded_random = ! empty( $match ) || 'RandomChat' === $view;
		$root_style = '#root{position:relative;display:block;width:100%;background:#000;z-index:102 !important;overflow:hidden;';

		if ( $is_embedded_random ) {
			$root_style .= 'height:min(78vh,46rem);max-height:calc(100vh - 2rem);min-height:min(32rem,calc(100vh - 2rem));margin:0 auto 1.5rem;';
		} else {
			$root_style .= 'min-height:100vh;';
		}

		$root_style .= '}';
		$body_style = $is_embedded_random ? 'body.webcamapp-active{overflow-y:auto !important;}' : 'body.webcamapp-active{overflow:hidden !important;}';
		$body_script = '<script>document.body.classList.add("webcamapp-active");</script>';

		return '<div id="root"></div><style>' . $root_style . $body_style . $custom_css . '</style>' . $body_script;
	}

	static function webcamAppShortcode( $atts ) {
		return self::webcamAppRender( $atts );
	}

	static function webcamAppOptions( $active_tab ) {
        self::streamingSecuritySettings( 'login' );
		if ( 'webcamapp' !== $active_tab ) {
			return;
		}

			$options = self::getOptions();
			$plan_props = \VideoWhisper_Streaming_Properties_V1::normalize( ! empty( $options['vwsPlanProperties'] ) ? json_decode( $options['vwsPlanProperties'], true ) : array() );
			$has_plan_limits = is_array( $plan_props ) && ! empty( $options['vwsAccountToken'] );
			$stream_limits = array(
				'width' => $has_plan_limits && ! empty( $plan_props['width'] ) ? intval( $plan_props['width'] ) : 1920,
				'height' => $has_plan_limits && ! empty( $plan_props['height'] ) ? intval( $plan_props['height'] ) : 1080,
				'frameRate' => $has_plan_limits && ! empty( $plan_props['frameRate'] ) ? intval( $plan_props['frameRate'] ) : 60,
				'bitrate' => $has_plan_limits && ! empty( $plan_props['bitrate'] ) ? intval( $plan_props['bitrate'] ) : 4000,
				'audioBitrate' => $has_plan_limits && ! empty( $plan_props['audioBitrate'] ) ? intval( $plan_props['audioBitrate'] ) : 320,
			);
			?>
<h3>Webcam App</h3>
<p><?php esc_html_e( 'Direct calls let each participant choose video with chat, microphone with chat, or text only before joining. Text participation requests no devices. Use media=audio or media=text in the app shortcode to select a starting mode. For pay-per-minute consultations, use PPV Live Webcams with the HTML5 app.', 'webcam-2way-videochat' ); ?></p>
<p>Use the Webcam Streaming WebRTC app for private 2-way calls and random matching powered by the VideoWhisper WebRTC server.</p>

<h4>Enable Webcam App</h4>
<select name="webcamAppEnabled" id="webcamAppEnabled">
	<option value="1" <?php selected( $options['webcamAppEnabled'] ?? 0, 1 ); ?>>Enabled</option>
	<option value="0" <?php selected( $options['webcamAppEnabled'] ?? 0, 0 ); ?>>Disabled</option>
</select>

<h4>Show Invite URL Buttons</h4>
<select name="webcamAppShowURL" id="webcamAppShowURL">
	<option value="1" <?php selected( $options['webcamAppShowURL'] ?? 1, 1 ); ?>>Yes</option>
	<option value="0" <?php selected( $options['webcamAppShowURL'] ?? 1, 0 ); ?>>No</option>
</select>

	<h4>Stream Width</h4>
	<input type="number" name="webcamAppStreamWidth" value="<?php echo esc_attr( $options['webcamAppStreamWidth'] ?? 640 ); ?>" min="320" max="<?php echo esc_attr( $stream_limits['width'] ); ?>" />
	<br>Default: 640. <?php echo $has_plan_limits ? 'Connected plan maximum: ' . esc_html( $stream_limits['width'] ) . '.' : 'Connect a VideoWhisper account to show plan maximums.'; ?>

	<h4>Stream Height</h4>
	<input type="number" name="webcamAppStreamHeight" value="<?php echo esc_attr( $options['webcamAppStreamHeight'] ?? 360 ); ?>" min="240" max="<?php echo esc_attr( $stream_limits['height'] ); ?>" />
	<br>Default: 360. <?php echo $has_plan_limits ? 'Connected plan maximum: ' . esc_html( $stream_limits['height'] ) . '.' : 'Connect a VideoWhisper account to show plan maximums.'; ?>

	<h4>Frame Rate</h4>
	<input type="number" name="webcamAppStreamFramerate" value="<?php echo esc_attr( $options['webcamAppStreamFramerate'] ?? 15 ); ?>" min="10" max="<?php echo esc_attr( $stream_limits['frameRate'] ); ?>" />
	<br>Default: 15 fps. <?php echo $has_plan_limits ? 'Connected plan maximum: ' . esc_html( $stream_limits['frameRate'] ) . ' fps.' : 'Connect a VideoWhisper account to show plan maximums.'; ?>

	<h4>Video Bitrate</h4>
	<input type="number" name="webcamAppStreamVideoBitrate" value="<?php echo esc_attr( $options['webcamAppStreamVideoBitrate'] ?? 750 ); ?>" min="100" max="<?php echo esc_attr( $stream_limits['bitrate'] ); ?>" /> kbps
	<br>Default: 750 kbps. <?php echo $has_plan_limits ? 'Connected plan maximum: ' . esc_html( $stream_limits['bitrate'] ) . ' kbps.' : 'Connect a VideoWhisper account to show plan maximums.'; ?>

	<h4>Audio Bitrate</h4>
	<input type="number" name="webcamAppStreamAudioBitrate" value="<?php echo esc_attr( $options['webcamAppStreamAudioBitrate'] ?? 32 ); ?>" min="16" max="<?php echo esc_attr( $stream_limits['audioBitrate'] ); ?>" /> kbps
	<br>Default: 32 kbps. <?php echo $has_plan_limits ? 'Connected plan maximum: ' . esc_html( $stream_limits['audioBitrate'] ) . ' kbps.' : 'Connect a VideoWhisper account to show plan maximums.'; ?>

<h4>Watermark Image</h4>
<input type="text" name="webcamAppWatermarkImage" size="80" maxlength="256" value="<?php echo esc_attr( $options['webcamAppWatermarkImage'] ?? 'watermark.png' ); ?>" />

<h4>Watermark Link</h4>
<input type="text" name="webcamAppWatermarkUrl" size="80" maxlength="256" value="<?php echo esc_attr( $options['webcamAppWatermarkUrl'] ?? 'https://consult.videowhisper.com' ); ?>" />

<h4>Development Mode</h4>
<select name="webcamAppDevelopment" id="webcamAppDevelopment">
	<option value="1" <?php selected( $options['webcamAppDevelopment'] ?? 0, 1 ); ?>>Enabled</option>
	<option value="0" <?php selected( $options['webcamAppDevelopment'] ?? 0, 0 ); ?>>Disabled</option>
</select>

<h4>Custom CSS</h4>
<textarea name="webcamAppCSS" rows="6" cols="80" style="width:100%;max-width:720px;"><?php echo esc_textarea( $options['webcamAppCSS'] ?? '' ); ?></textarea>

<h4>Config Endpoint</h4>
<code><?php echo esc_html( admin_url( 'admin-ajax.php?action=vw_2w_webcamapp_config' ) ); ?></code>

<h4>Shortcode</h4>
<code>[videowhisper_webcam_app room="my-room" view="CallChat"]</code>
		<?php
	}
}
