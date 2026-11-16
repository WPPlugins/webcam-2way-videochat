<?php
/** CRM client adapter; localized at runtime. @package VideoWhisper */
defined( 'ABSPATH' ) || exit;
add_action(
	'init',
	static function () {
		VWS_CRM_Client_V1::register(
			array(
				'slug'        => 'webcam-2way-videochat',
				'parent'      => 'videocalls',
				'credentials' => static function () {
					$o = VWvideoChat::getOptions();
					return array(
						'account_token' => ! empty( $o['vwsContactId'] ) && rtrim( $o['vwsRemoteURL'] ?? '', '/' ) === 'https://consult.videowhisper.com' ? ( $o['vwsToken'] ?? $o['vwsAccountToken'] ?? '' ) : '',
						'consent'       => false,
					); },
				'days_label'  => static function ( $days ) {
					/* translators: %d: days until the account's next trial deadline. */
					return sprintf( _n( '%d day remains until the next deadline.', '%d days remain until the next deadline.', $days, 'webcam-2way-videochat' ), $days );
				},
				'labels'      => array(
					'disconnect_info'       => __( 'Disconnected locally. The provider could not confirm revocation; its limited site session will expire automatically. Contact support if you need it revoked sooner.', 'webcam-2way-videochat' ),
					'title'                 => __( 'VideoWhisper account connection', 'webcam-2way-videochat' ),
					'menu'                  => __( 'Account / trial status', 'webcam-2way-videochat' ),
					'intro'                 => __( 'Review the connected account, trial time and support options. Trial pauses are enforced by the service; hiding a notice does not change account access.', 'webcam-2way-videochat' ),
					'active'                => __( 'Active trial', 'webcam-2way-videochat' ),
					'warning'               => __( 'Trial deadline approaching', 'webcam-2way-videochat' ),
					'paused'                => __( 'Account paused', 'webcam-2way-videochat' ),
					'verification_required' => __( 'Verify this website domain', 'webcam-2way-videochat' ),
					'plan_changed'          => __( 'Your plan changed; the previous trial no longer applies', 'webcam-2way-videochat' ),
					'legacy'                => __( 'Existing account; no trial restriction', 'webcam-2way-videochat' ),
					'unavailable'           => __( 'Status needs review', 'webcam-2way-videochat' ),
					/* translators: %s: a localized date or time. */
					'deadline'              => __( 'Next deadline: %s', 'webcam-2way-videochat' ),
					/* translators: %d: remaining trial days. */
					'remaining'             => __( 'Days remaining until the next deadline: %d', 'webcam-2way-videochat' ),
					/* translators: %s: a localized date or time. */
					'checked'               => __( 'Status checked: %s', 'webcam-2way-videochat' ),
					'manage'                => __( 'My Accounts', 'webcam-2way-videochat' ),
					'upgrade'               => __( 'Upgrade', 'webcam-2way-videochat' ),
					'renew'                 => __( 'Renew / account details', 'webcam-2way-videochat' ),
					'support'               => __( 'Contact support', 'webcam-2way-videochat' ),
					'name'                  => __( 'Name', 'webcam-2way-videochat' ),
					'email'                 => __( 'Contact email', 'webcam-2way-videochat' ),
					'pin'                   => __( 'Confirmation or login code', 'webcam-2way-videochat' ),
					'register'              => __( 'Register with VideoWhisper', 'webcam-2way-videochat' ),
					'login'                 => __( 'Email me a login code', 'webcam-2way-videochat' ),
					'confirm'               => __( 'Confirm connection', 'webcam-2way-videochat' ),
					'consent'               => __( 'I agree to connect to VideoWhisper CRM and send this site URL, plugin identity and my submitted contact details to consult.videowhisper.com. Connecting is optional and does not grant paid services automatically.', 'webcam-2way-videochat' ),
					'refresh'               => __( 'Save consent and refresh status', 'webcam-2way-videochat' ),
					'verify'                => __( 'Verify domain', 'webcam-2way-videochat' ),
					'restore'               => __( 'Show notices again', 'webcam-2way-videochat' ),
					'disconnect'            => __( 'Disconnect this plugin', 'webcam-2way-videochat' ),
					'failure'               => __( 'The connection action could not be completed. Check the connection details, code or provider configuration, then retry. Existing credentials were retained.', 'webcam-2way-videochat' ),
					'benefit'               => __( 'Connection can provide support with site and plugin details already filled in. A reviewed organization trial may provide a limited Promptaur Pro service incentive when configured by VideoWhisper. No paid plugin is installed automatically, and this plugin remains usable without connecting.', 'webcam-2way-videochat' ),
					'privacy'               => __( 'Privacy policy', 'webcam-2way-videochat' ),
					'terms'                 => __( 'Terms', 'webcam-2way-videochat' ),
					'stale'                 => __( 'This status may be out of date. Refresh it before relying on the displayed deadline.', 'webcam-2way-videochat' ),
					'snooze'                => __( 'Hide for 24 hours', 'webcam-2way-videochat' ),
					'hide'                  => __( 'Hide notices for this account', 'webcam-2way-videochat' ),
					'proof_error'           => __( 'Connection proof rejected.', 'webcam-2way-videochat' ),
				),
			)
		);
	},
	40
);
