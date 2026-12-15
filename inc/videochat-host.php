<?php
namespace VideoWhisper\VideoCalls;
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/class-videochat-host-v1.php';

trait VideochatHost {
	static function videochatContext( $family = 'host', $instance = '' ) {
		$file = dirname( __DIR__ ) . '/webcam-2way-videochat.php';
		static $header;
		if ( null === $header ) { $header = get_file_data( $file, array( 'version' => 'Version' ) ); }
		return array(
			'schema' => 'videowhisper.videochat-host/1', 'contract' => 1,
			'host_slug' => 'webcam-2way-videochat', 'host_version' => $header['version'],
			'app_family' => $family, 'instance' => $instance,
			'root_id' => 'webrtc' === $family ? 'root' : 'videowhisperVideochat',
			'settings_page' => 'videocalls',
			'settings_tabs' => array( 'app', 'calls', 'import', 'integration', 'pages', 'random', 'search', 'server', 'setup', 'support', 'videowhisper', 'webcamapp' ),
			'labels_callback' => array( static::class, 'videochatLabels' ),
		);
	}
	static function videochatLabels() {
		return array(
				'settings' => __( 'Additional application settings', 'webcam-2way-videochat' ),
				'denied' => __( 'You cannot save these application settings.', 'webcam-2way-videochat' ),
				'invalid' => __( 'Check the application setting values and try again.', 'webcam-2way-videochat' ),
				'yes' => __( 'Yes', 'webcam-2way-videochat' ),
				'no' => __( 'No', 'webcam-2way-videochat' ),
			);
	}

	static function videochatRegister() {
		\VWS_Videochat_Host_V1::register( self::videochatContext() );
	}
	/** Use one verified entry even when an older release left scripts in static/js. */
	static function videochatEnqueueLegacy( $handle, $instance = '' ) {
		$context = self::videochatContext( 'legacy', $instance );
		$builtin = array( 'scripts' => array(), 'styles' => array(), 'format' => 'classic' );
		$assets  = \VWS_Videochat_Host_V1::assets( $context, $builtin );
		if ( 'builtin' !== $assets['provider'] ) {
			\VWS_Videochat_Host_V1::enqueue( $context, $builtin, $handle );
			return true;
		}

		$root     = dirname( __DIR__ ) . '/';
		$url      = dirname( plugin_dir_url( __FILE__ ) ) . '/';
		$file     = $root . 'static/legacy-asset-manifest.json';
		$manifest = is_readable( $file ) ? wp_json_file_decode( $file, array( 'associative' => true ) ) : null;
		if ( 'classic-iife' !== ( $manifest['format'] ?? '' ) || ! is_array( $manifest['files'] ?? null ) ) {
			return false;
		}

		$entries = array();
		foreach ( $manifest['files'] as $relative => $digest ) {
			if ( ! preg_match( '~\Astatic/(css|js)/main\.[A-Za-z0-9_-]+\.chunk\.\1\z~', $relative, $match ) ) {
				continue;
			}
			$type = $match[1];
			if ( isset( $entries[ $type ] ) || ! is_string( $digest ) || ! preg_match( '/^[a-f0-9]{64}$/D', $digest )
				|| ! is_readable( $root . $relative ) || ! hash_equals( $digest, hash_file( 'sha256', $root . $relative ) ) ) {
				return false;
			}
			$entries[ $type ] = $relative;
		}
		if ( empty( $entries['js'] ) || empty( $entries['css'] ) ) {
			return false;
		}

		wp_enqueue_style( $handle, $url . $entries['css'], array(), null );
		wp_enqueue_script( $handle, $url . $entries['js'], array( 'react', 'react-dom', 'wp-element' ), null, true );
		do_action( 'videowhisper_videochat_app_enqueued_v1', $context, $assets['provider'], $handle );
		return true;
	}
	static function videochatEnqueueWebrtc( $handle ) {
		$context = self::videochatContext( 'webrtc', 'root' );
		$builtin = array( 'format' => 'module', 'scripts' => array(), 'styles' => array() );
		$root    = dirname( __DIR__ ) . '/static/webcamapp/';
		$url     = dirname( plugin_dir_url( __FILE__ ) ) . '/static/webcamapp/';

		if ( is_readable( $root . 'app-assets.json' ) ) {
			$manifest = wp_json_file_decode( $root . 'app-assets.json', array( 'associative' => true ) );
			$entry    = $manifest['index.html'] ?? array();
			$scripts  = array( $entry['file'] ?? '' );
			$styles   = $entry['css'] ?? array();
			foreach ( array( 'scripts' => $scripts, 'styles' => $styles ) as $kind => $files ) {
				$extension = 'scripts' === $kind ? 'js' : 'css';
				foreach ( (array) $files as $file ) {
					if ( ! is_string( $file ) || ! preg_match( '~\Aassets/[A-Za-z0-9_-]+\.' . $extension . '\z~', $file ) || ! is_file( $root . $file ) ) {
						$builtin['scripts'] = array();
						$builtin['styles']  = array();
						break 2;
					}
					$builtin[ $kind ][] = array( 'url' => $url . $file, 'version' => null );
				}
			}
		}

		$assets = \VWS_Videochat_Host_V1::assets( $context, $builtin );
		if ( 'builtin' !== $assets['provider'] ) {
			\VWS_Videochat_Host_V1::enqueue( $context, $builtin, $handle );
			return true;
		}
		if ( empty( $assets['scripts'] ) ) {
			return false;
		}

		// The built-in app uses core React. A selected local provider owns its own dependencies.
		foreach ( $assets['styles'] as $index => $style ) {
			$name = $index === count( $assets['styles'] ) - 1 ? $handle : $handle . '-styles-' . $index;
			wp_enqueue_style( $name, $style['url'], array(), $style['version'] );
		}
		wp_enqueue_script( $handle, $assets['scripts'][0]['url'], array( 'wp-element', 'react-jsx-runtime' ), $assets['scripts'][0]['version'], true );
		do_action( 'videowhisper_videochat_app_enqueued_v1', $context, $assets['provider'], $handle );
		return true;
	}
}
add_action( 'plugins_loaded', array( '\VWvideoChat', 'videochatRegister' ), 20 );
