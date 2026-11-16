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
	static function videochatEnqueueLegacy( $handle, $instance = '' ) {
		$context = self::videochatContext( 'legacy', $instance );
		$builtin = array( 'scripts' => array(), 'styles' => array(), 'format' => 'classic' );
		$assets = \VWS_Videochat_Host_V1::assets( $context, $builtin );
		if ( 'builtin' === $assets['provider'] ) { return false; }
		\VWS_Videochat_Host_V1::enqueue( $context, $builtin, $handle );
		return true;
	}
	static function videochatEnqueueWebrtc( $css, $js, $handle, $css_version = '1.0.0', $js_version = '1.0.0' ) {
		return \VWS_Videochat_Host_V1::enqueue( self::videochatContext( 'webrtc', 'root' ), array(
			'format' => 'module',
			'styles' => array( array( 'url' => $css, 'version' => $css_version ) ),
			'scripts' => array( array( 'url' => $js, 'version' => $js_version ) ),
		), $handle );
	}
}
add_action( 'plugins_loaded', array( '\VWvideoChat', 'videochatRegister' ), 20 );
