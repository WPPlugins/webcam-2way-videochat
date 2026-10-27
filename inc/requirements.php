<?php
namespace VideoWhisper\VideoCalls;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

//ini_set('display_errors', 1);

trait Requirements {
	//define and check requirements

	static function requirementsDefinitions()
	{
		
		$adminSettings = 'admin.php?page=videocalls&tab=';

		$options = self::getOptions();

		//ordered
		return array(
			'setup' => array
			(
				'title' => __( 'Start Setup', 'webcam-2way-videochat' ),
				'warning' => __( 'Plugin requires setup to configure and activate features.', 'webcam-2way-videochat' ),
				'info' => __( 'Setting up features. Setup involves multiple steps for configuring and activating videochat features.', 'webcam-2way-videochat' ),
				'fix' => __( 'Start from Setup Overview page: see backend documentation, setup tutorial', 'webcam-2way-videochat' ),
				'url' => $adminSettings .'setup',
			),

			'setup_pages' => array
			(
				'title' => __( 'Setup Pages', 'webcam-2way-videochat' ),
				'warning' => __( 'Pages to access functionality are not setup, yet.', 'webcam-2way-videochat' ),
				'info' => __( 'Accessing main features: broadcast live channels, list channels.', 'webcam-2way-videochat' ),
				'fix' => __( 'Setup feature pages and menu from Pages tab in settings.', 'webcam-2way-videochat' ),
				'url' => $adminSettings . 'pages',
				'type' => 'option_configured',
				'option' => 'p_videowhisper_videochat_manage'
			),

			'vwsSocket' => array(
				'type'    => 'option_configured',
				'option'  => 'vwsSocket',
				'title'   => __( 'Configure P2P WebRTC using VideoWhisper WebRTC', 'webcam-2way-videochat' ),
				'warning' => __( 'P2P was not configured, yet. ', 'webcam-2way-videochat' ),
				'info'    => __( 'P2P in HTML5 Videochat, using VideoWhisper WebRTC', 'webcam-2way-videochat' ),
				'fix'     => sprintf(
					/* translators: 1: URL of WebRTC Host P2P plans, 2: URL of VideoWhisper WebRTC on GitHub */
					__( 'Get a FREE or paid account from <a href="%1$s" target="_blank">WebRTC Host: P2P</a> and configure VideoWhisper WebRTC Adress & Token in settings, or install your own <a href="%2$s">VideoWhisper WebRTC</a> and own STUN/TURN servers. Or skip if you use Wowza SE.', 'webcam-2way-videochat' ),
					'https://webrtchost.com/hosting-plans/#WebRTC-Only',
					'https://github.com/videowhisper/videowhisper-webrtc'
				),
				'url'     => $adminSettings . 'server',

			),
			'wsURLWebRTC_configure' => array(
				'type'    => 'option_configured',
				'option'  => 'wsURLWebRTC',
				'title'   => __( 'Configure WebRTC relay using Wowza SE', 'webcam-2way-videochat' ),
				'warning' => __( 'A WebRTC relay address was not configured, yet.', 'webcam-2way-videochat' ),
				'info'    => __( 'HTML5 Videochat', 'webcam-2way-videochat' ),
				'fix'     => sprintf(
					/* translators: 1: URL of complete turnkey streaming hosting plans, 2: URL of streaming-only hosting plans, 3: URL of requirements page */
					__( 'Deploy solution on <a href="%1$s" target="_blank">Complete Turnkey Streaming Hosting from WebRTChost.com</A> (recommended) for full capabilities or add only WebRTC relay streaming service using <A href="%2$s" target="_blank">remote streaming service with RTMP/WebRTC/HLS/DASH</A>. For more details see <a href="%3$s" target="_vwrequirements">requirements</a>. Skip if you use P2P with VideoWhisper WebRTC. Only 1 WebRTC server type is required.', 'webcam-2way-videochat' ),
					'https://webrtchost.com/hosting-plans/#Complete-Hosting',
					'https://webrtchost.com/hosting-plans/#Streaming-Only',
					'https://videowhisper.com/?p=Requirements'
				),
				'url'     => $adminSettings . 'server',
			),

		'resources' => array
			(
				'title' => __( 'Review Suggested Plugins', 'webcam-2way-videochat' ),
				'warning' => __( 'You did not check suggested plugins and support resources, yet.', 'webcam-2way-videochat' ),
				'info' => __( 'Extend solution functionality and optimize security, reliability.', 'webcam-2way-videochat' ),
				'fix' => __( 'Review suggested plugins and support options on Support Resources section.', 'webcam-2way-videochat' ),
				'url' => $adminSettings .'support#plugins',
			),
						
		'review' => array
			(
				'title' => __( 'Support Developers with a Review', 'webcam-2way-videochat' ),
				'warning' => __( 'You did not review plugin, yet.', 'webcam-2way-videochat' ),
				'info' => __( 'If you have nice ideas, suggestions for further development or just want to share your experience or tips for other website owners, leave a review on WP repository. Skip this if you do not want to support the developers.', 'webcam-2way-videochat' ),
				'fix' => __( 'Leave a good review on WP repository to support plugin developers.', 'webcam-2way-videochat' ),
				'url' => 'https://wordpress.org/plugins/webcam-2way-videochat/reviews/#new-post',
				'manual' => 1,
			),
	
			'brave' => array
			(
				'title' => __( 'Try HTML5 Brave Browser', 'webcam-2way-videochat' ),
				'warning' => __( 'You did not try Brave, yet.', 'webcam-2way-videochat' ),
				'info' => sprintf(
					/* translators: 1: URL of Brave browser, 2: URL of Tips settings section */
					__( 'Test site in a privacy & ad blocking browser, add an extra income source, support developers. <a href="%1$s">Brave</a> is a special build of the popular Chrome browser, focused on privacy & speed & ad blocking and is already used by millions. You can easily test if certain site features are disabled by privacy features, cookie restrictions or common ad blocking rules. Brave users get airdrops and rewards from ads they are willing to watch and content creators (publishers) like site owners get tips and automated revenue from visitors. See the <a href="%2$s">Tips options section</a> for receiving Brave tips on your own site.', 'webcam-2way-videochat' ),
					'https://brave.com/pai553',
					$adminSettings . 'tips#brave'
				),
				'fix' => __( 'Try the Brave Browser. Skip if you do not want to try this option, yet.', 'webcam-2way-videochat' ),
				'url' => 'https://brave.com/pai553',
				'manual' => 1,
			),

		);
	}
		static function requirements_plugins_loaded()
		{
			$remind = get_option( __CLASS__ . '_requirementsRemind');
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin tab routing check; no state is changed.
			$tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

			if ($remind < time() && 'setup' !== $tab)
			{
				add_action( 'admin_notices', array( __CLASS__, 'requirements_admin_notices'));
				add_action( 'wp_ajax_vws_notice', array( __CLASS__, 'vws_notice') );
		}
	}

	static function requirementsStatus()
	{
		return get_option(__CLASS__ . '_requirements');
	}

	static function requirementsGet()
	{
		$defs = self::requirementsDefinitions();
		$status = self::requirementsStatus();

		if (!$status) return $defs;
		if (!is_array($status)) return $defs;

		$merged = array();
		foreach ($defs as $key=>$value)
		{
			if (array_key_exists($key, $status))
			{
				$r_merged = array_merge((array) $value, (array) $status[$key]);
				$merged[$key] = $r_merged;
			} else $merged[$key] = $value;

			$merged[$key]['label'] = $key;

		}

		return $merged;
	}

	static function requirements_admin_notices()
	{

		$adminPage = 'admin.php?page=videocalls&tab=';
		
		$requirement = self::nextRequirement();

		if (!$requirement) return; //nothing to show

			$ajaxurl = get_admin_url() . 'admin-ajax.php';
			$nonce   = wp_create_nonce( 'vw_2w_notice' );
	?>
    <div id="vwNotice" class="notice notice-success is-dismissible">
        <h4><?php echo esc_html__( 'VideoCalls Plugin: What to do next?', 'webcam-2way-videochat' ); ?></h4><?php echo esc_html__( 'Turnkey Site Setup Wizard with Requirement Checkpoints and Suggestions', 'webcam-2way-videochat' ); ?>

        <?php echo wp_kses_post( self::requirementRender($requirement['label'], 'overview', $requirement) ); ?>
        <a href="<?php echo esc_url( $adminPage ); ?>setup" ><?php echo esc_html__( 'Setup Overview', 'webcam-2way-videochat' ); ?></a>
        | <a href="<?php echo esc_url( $adminPage ); ?>setup&skip=<?php echo esc_attr( $requirement['label'] )?>"><?php
		/* translators: %s: requirement title */
		echo esc_html( sprintf( __( 'Skip "%s"', 'webcam-2way-videochat' ), $requirement['title'] ) ); ?></a>

        | <a href="<?php echo esc_url( $adminPage ); ?>support" ><?php echo esc_html__( 'Support Resources', 'webcam-2way-videochat' ); ?></a>
        | <a target="_videowhisper" href="https://videowhisper.com/tickets_submit.php" ><?php echo esc_html__( 'Contact Developers', 'webcam-2way-videochat' ); ?></a>
        | <a  href="#" onclick="noticeAction('remind', '<?php echo esc_attr( $requirement['label'] )?>')" ><?php echo esc_html__( 'Remind me Tomorrow', 'webcam-2way-videochat' ); ?></a>

    </div>

<style>
.vwInfo
{
background-color: #fffffa;
padding: 8px;
margin: 8px;
border-radius: 4px;
display:block;
border: #999 1px solid;
box-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
}
</style>

    <script>

		function noticeAction(task, label)
		    {
			    		var data = {
						'action': 'vws_notice',
						'task': task,
						'label': label,
						'nonce': '<?php echo esc_js( $nonce ); ?>',
						};

		  jQuery.post('<?php echo esc_url($ajaxurl)?>', data, function() {});

		  vwNotice = document.getElementById("vwNotice");
		  if (vwNotice) vwNotice.style.display = "none";
	    }
	</script>
    <?php
	}

		static function vws_notice() {
			//update_option( 'my_dismiss_notice', true );

			check_ajax_referer( 'vw_2w_notice', 'nonce' );

			$task = isset( $_POST['task'] ) ? sanitize_file_name( wp_unslash( $_POST['task'] ) ) : '';

		switch ($task)
		{
		case 'remind':
			update_option( __CLASS__ . '_requirementsRemind',  time() + 86400);
			break;

			case 'skip':
				$label = isset( $_POST['label'] ) ? sanitize_file_name( wp_unslash( $_POST['label'] ) ) : '';
				self::requirementUpdate($label, 1, 'skip');
				break;
		}

		ob_clean();

		exit;
	}


	//item handling

	static function requirementStatus($requirement, $meta = 'status')
	{
		if (!$requirement) return 0;
		if (!is_array($requirement)) return 0;
		if (!array_key_exists($meta, $requirement)) return 0;

		return $requirement[$meta];
	}


	static function requirementUpdate($label, $value, $meta = 'status')
	{
		//echo "requirementUpdate($label, $value, $meta = 'status')";

		$status = self::requirementsStatus();
		if (!is_array($status)) $status = array();

		if (array_key_exists($label, $status)) $metas = $status[$label];
		else $metas = array();

		if ($meta == 'status' && (!isset($metas['status']) || $metas['status'] != $value)) $metas['updated'] = time(); //mark as update only if changed
		$metas[$meta] = $value;

		$status[$label] = $metas;
		update_option( __CLASS__ . '_requirements',  $status);
	}

	static function requirementMet($label)
	{
		if (!self::requirementStatus($label))
			self::requirementUpdate($label, 1);
	}


	static function nextRequirement()
	{

		$requirements = self::requirementsGet();

		foreach ($requirements as $label => $requirement)
			if (!self::requirementStatus($requirement) && !self::requirementStatus($requirement, 'skip'))
			{
				$requirement['label'] = $label;
				return $requirement;
			}

	}


	static function requirementDisabled($label)
	{

		if (self::requirementCheck($label)) return '';
		else return 'disabled';
	}

	static function requirementCheck($label, $force = false)
	{
		$requirements = self::requirementsGet();

		if (!array_key_exists($label, $requirements)) return 0; //not defined

		$requirement = $requirements[$label];

		//already checked and valid
		if (!$force || !in_array($requirement['type'], array('option_configured') )) //force only for possible checks
			if ($requirement['updated'] ?? false)
				if ($requirement['status']) return $requirement['status'];

				//check now if possible
				switch ($requirement['type'] ?? '' )
				{
				case 'option_configured':
					//not configured
					$options = self::getOptions();
					$optionsDefault = self::adminOptionsDefault();

					$requirementOption = $requirement['option'] ?? 0;

					$status = ( ( $options[$requirementOption] ?? '')  != ( $optionsDefault[$requirementOption] ?? '' ) );

					self::requirementUpdate($label, $status);
					
					return $status;

				case 'option_defined':

					$option = get_option($requirement['option']);
					if ($option) $status = 1; else $status = 0;
					self::requirementUpdate($label, $status);
					return $status;

					break;
				}

			//otherwise manual
			return 0;
	}

	static function requirementRender($label, $view = 'check', $requirement = null)
	{
		$isPresent = self::requirementCheck($label, $view == 'check'); //force when check

		switch ($view)
		{
		case 'check':

			if (!$requirement)
			{
				$requirements = self::requirementsDefinitions();
				$requirement = $requirements[$label];
			}


			/* translators: %s: requirement title */
			$htmlCode = sprintf( __( 'Requirement check: %s', 'webcam-2way-videochat' ), $requirement['title'] );

			if ($isPresent) $htmlCode .= ' ' . __( '= Checked.', 'webcam-2way-videochat' );
			else
			{

				$htmlCode .= '<div class="vwInfo"><b>' . $requirement['warning'] . '</b> ' .
					/* translators: %s: what the requirement is needed for */
					sprintf( __( 'Required for: %s', 'webcam-2way-videochat' ), $requirement['info'] ) .
					'<br>' .
					/* translators: %s: suggested fix */
					sprintf( __( 'Quick Fix: %s', 'webcam-2way-videochat' ), $requirement['fix'] ) . '</div>';
			}
			break;

		case 'overview':

			$htmlButton = '<br><a class="button" href="' . $requirement['url'] . '">' .($isPresent ? esc_html__( 'Review', 'webcam-2way-videochat' ) : esc_html__( 'Proceed', 'webcam-2way-videochat' )). '</a>';
			
			$adminPage = 'admin.php?page=videocalls&tab=';


			if (self::requirementStatus($requirement, 'skip')) $htmlButton .=  ' <a class="button" href="' . esc_url( $adminPage . 'setup&unskip=' . rawurlencode( $requirement['label'] ) ) . '">' . esc_html__( 'UnSkip', 'webcam-2way-videochat' ) . '</a>';
			//elseif (!$isPresent) $htmlButton .=  ' <a class="button" href="' . $adminPage . 'setup&skip=' . $requirement['label'] . '">Skip</a>';
			
			if (!$isPresent && ( $requirement['manual'] ?? false ) ) $htmlButton .=  ' <a class="button" href="' . esc_url( $adminPage . 'setup&done=' . rawurlencode( $requirement['label'] ) ) . '">' . esc_html__( 'Done', 'webcam-2way-videochat' ) . '</a>';
			
			if ($isPresent) $htmlButton .=  ' <a class="button" href="' . esc_url( $adminPage . 'setup&check=' . rawurlencode( $requirement['label'] ) ) . '">' . esc_html__( 'Check Again', 'webcam-2way-videochat' ) . '</a>';

			if ($requirement['updated'] ?? false)  $htmlButton .=  ' <small style="float:right"> ' .
				/* translators: 1: requirement status (Done or Required), 2: date and time of last update */
				esc_html( sprintf( __( 'Status: %1$s Updated: %2$s', 'webcam-2way-videochat' ), ($requirement['status'] ? __( 'Done', 'webcam-2way-videochat' ) : __( 'Required', 'webcam-2way-videochat' )), wp_date("F j, Y, g:i a", $requirement['updated']) ) ) . '</small>';

			$htmlCode = '<div class="vwInfo"><b>' . esc_html( $requirement['title'] ) . '</b>: ' . ($isPresent ? esc_html__( 'Checked.', 'webcam-2way-videochat' ) . ' ' : '<b>' . esc_html( $requirement['warning'] ) . '</b> ') .
				/* translators: %s: what the requirement is needed for */
				esc_html( sprintf( __( 'Required for: %s', 'webcam-2way-videochat' ), $requirement['info'] ) ) .
				'<br>' .
				/* translators: %s: suggested fix, may contain links */
				wp_kses_post( sprintf( __( 'Quick Fix: %s', 'webcam-2way-videochat' ), $requirement['fix'] ) ) . $htmlButton . '</div>';

			break;
		}
		
		return $htmlCode;
	}

}
