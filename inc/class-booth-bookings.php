<?php
/** Appointment Booking controls in the existing 2Way room workflow. */
declare(strict_types=1);

namespace VideoWhisper\VideoCalls;

use VideoWhisper\AppointmentBooking\Integration;

defined( 'ABSPATH' ) || exit;

final class Booth_Bookings {
	private const METHOD = 'vw2wvc-scheduled-video';
	private const HOST = '2way-booths';
	private const ACTION = 'vw2wvc_save_booking';

	public static function register(): void {
		add_filter( 'videowhisper_appointment_booking_delivery_methods_v1', array( self::class, 'methods' ) );
		add_filter( 'videowhisper_appointment_booking_scheduled_video_room_v1', array( self::class, 'resolve' ), 10, 2 );
		add_filter( 'videowhisper_appointment_booking_scheduled_video_url_v1', array( self::class, 'call_url' ), 10, 2 );
		add_filter( 'videowhisper_appointment_booking_dashboard_context_v1', array( self::class, 'dashboard_context' ), 10, 5 );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'save' ) );
	}

	private static function available(): bool {
		return ( ! is_callable( array( Integration::class, 'companion_enabled_v1' ) ) || Integration::companion_enabled_v1( 'webcam-2way-videochat' ) ) &&
			is_callable( array( Integration::class, 'scheduled_video_v1' ) ) && is_callable( array( Integration::class, 'booking_pages_v1' ) );
	}

	public static function methods( array $methods ): array {
		return self::available() ? $methods + array( self::METHOD => __( '2Way scheduled video call', 'webcam-2way-videochat' ) ) : $methods;
	}

	private static function meta_key(): string {
		global $wpdb;
		return $wpdb->get_blog_prefix() . 'vw2wvc_booking_v1';
	}

	private static function mapping( int $provider ): array {
		return (array) get_user_meta( $provider, self::meta_key(), true );
	}

	private static function room( int $id ): ?object {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- The native booth's current owner and permissions must be read on every admission.
		return $id > 0 ? $wpdb->get_row( $wpdb->prepare( 'SELECT id, name, owner, status, access FROM %i WHERE id=%d AND type=1', $wpdb->prefix . 'vw_2wrooms', $id ) ) : null;
	}

	private static function owns( ?object $room ): bool {
		$user = wp_get_current_user();
		if ( ! $user->ID || ! $room || ( isset( $room->type ) && 1 !== (int) $room->type ) ||
			(int) $room->owner !== $user->ID || ! \VWvideoChat::roomAccessAllowed( $room, $user ) ) {
			return false;
		}
		$options = (array) get_option( 'VWvideoChatOptions' );
		$keys = array_merge( $user->roles, array( $user->user_login, $user->ID, $user->user_email, $user->display_name ) );
		return 'members' === ( $options['canBroadcast'] ?? '' ) ||
			( 'list' === ( $options['canBroadcast'] ?? '' ) && \VWvideoChat::inList( $keys, $options['broadcastList'] ?? '' ) );
	}

	public static function resolve( int $previous, array $context ): int {
		if ( get_current_blog_id() !== $context['site_id'] ) {
			return 0;
		}
		$target = $context['room_id'];
		if ( ! $target ) {
			// Read the owner mapping again after Booking acquires its calendar lock.
			wp_cache_delete( $context['provider_id'], 'user_meta' );
			$mapping = self::mapping( $context['provider_id'] );
			$target = $context['service_id'] === ( $mapping['service'] ?? 0 ) ? $mapping['room'] : 0;
		}
		$room = self::room( $target );
		$provider = get_userdata( $context['provider_id'] );
		$client = get_userdata( $context['client_id'] );
		return $room && $provider && $client && (int) $room->owner === $provider->ID &&
			\VWvideoChat::roomAccessAllowed( $room, $provider ) && \VWvideoChat::roomAccessAllowed( $room, $client )
			? (int) $room->id : 0;
	}

	public static function call_url( string $previous, array $context ): string {
		$room = self::room( $context['room_id'] );
		return $room ? add_query_arg( array( 'vw2wvc_room' => $room->name, 'vw2wvc_booking' => $context['booking_id'],
			'vw2wvc_revision' => $context['revision'] ), home_url( '/' ) ) : '';
	}

	private static function page( ?\WP_Post $page ): bool {
		return $page && 'page' === $page->post_type && 'publish' === $page->post_status &&
			'' === $page->post_password && has_shortcode( $page->post_content, 'videowhisper_videochat_manage' );
	}

	public static function dashboard_context( $previous, \WP_Post $page, string $host, string $view, int $room ): ?array {
		if ( ! self::available() || ! self::page( $page ) ) {
			return $previous;
		}
		if ( '' === $host ) {
			return array();
		}
		if ( self::HOST !== $host || ! is_user_logged_in() ) {
			return $previous;
		}
		if ( 'account' === $view && ! $room ) {
			return array( 'vw2wvc_bookings' => 'appointments' );
		}
		return 'calendar' === $view && self::owns( self::room( $room ) )
			? array( 'vw2wvc_bookings' => 'calendar', 'vw2wvc_schedule' => $room ) : $previous;
	}

	private static function query( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Selects a read-only view; write and media actions have their own checks.
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	}

	public static function dashboard(): void {
		$page = get_post( get_queried_object_id() );
		if ( ! self::available() || ! self::page( $page ) || ! is_user_logged_in() ) {
			return;
		}
		$url = get_permalink( $page );
		$account = add_query_arg( 'vw2wvc_bookings', 'appointments', $url );
		printf( '<p><a class="ui basic button" href="%s">%s</a></p>', esc_url( $account ), esc_html__( 'My Bookings', 'webcam-2way-videochat' ) );
		switch ( self::query( 'vw2wvc_bookings' ) ) {
			case 'appointments':
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The Booking dashboard renders validated form fields and escaped contents.
				echo Integration::dashboard_v1( self::HOST, 'account' );
				break;
			case 'calendar':
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The Booking dashboard checks the registered context and the scoped room.
				echo Integration::dashboard_v1( self::HOST, 'calendar', absint( self::query( 'vw2wvc_schedule' ) ) );
				break;
		}
	}

	public static function setup_link( object $room, string $url ): void {
		if ( self::available() && self::page( get_post( get_queried_object_id() ) ) && self::owns( $room ) ) {
			printf( '<a class="ui button" href="%s">%s</a>',
				esc_url( add_query_arg( 'vw2wvc_schedule', (int) $room->id, remove_query_arg( 'vw2wvc_bookings', $url ) ) ),
				esc_html__( 'Schedule a call', 'webcam-2way-videochat' ) );
		}
	}

	public static function setup(): void {
		$page = get_post( get_queried_object_id() );
		$id = absint( self::query( 'vw2wvc_schedule' ) );
		if ( ! self::available() || ! self::page( $page ) || ! $id || 'calendar' === self::query( 'vw2wvc_bookings' ) ) {
			return;
		}
		$room = self::room( $id );
		if ( ! self::owns( $room ) ) {
			return;
		}
		$provider = (int) $room->owner;
		$mapping = self::mapping( $provider );
		$selected = $id === ( $mapping['room'] ?? 0 ) ? $mapping['service'] : 0;
		$selected_page = $selected ? (int) ( $mapping['page'] ?? 0 ) : 0;
		$services = array_filter( Integration::services_v1( $provider ), static fn( $service ) => self::METHOD === $service['method'] );
		$calendar = add_query_arg( array( 'vw2wvc_bookings' => 'calendar', 'vw2wvc_schedule' => $id ), get_permalink( $page ) );
		$result = self::query( 'vw2wvc_booking_result' );
		?>
		<section class="ui segment">
			<h3><?php esc_html_e( 'Scheduled calls', 'webcam-2way-videochat' ); ?></h3>
			<p><?php echo esc_html( $room->name ); ?></p>
			<?php if ( 'saved' === $result ) : ?>
				<p role="status"><?php esc_html_e( 'Scheduling settings saved.', 'webcam-2way-videochat' ); ?></p>
			<?php elseif ( 'failed' === $result ) : ?>
				<p role="status"><?php esc_html_e( 'Scheduling settings could not be saved. Check that Booking pages are published and the service is active.', 'webcam-2way-videochat' ); ?></p>
			<?php endif; ?>
			<p><?php esc_html_e( 'Choose an active 2Way scheduled video service. Both participants must be allowed in this booth. Keep booked booths open until their appointments end.', 'webcam-2way-videochat' ); ?></p>
			<p><a href="<?php echo esc_url( $calendar ); ?>"><?php esc_html_e( 'Services and availability', 'webcam-2way-videochat' ); ?></a></p>
			<form class="ui form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<input type="hidden" name="vw2wvc_page" value="<?php echo esc_attr( (string) $page->ID ); ?>">
				<input type="hidden" name="vw2wvc_room_id" value="<?php echo esc_attr( (string) $id ); ?>">
				<?php wp_nonce_field( self::ACTION . '_' . $page->ID . '_' . $id ); ?>
				<p><label for="vw2wvc_scheduled_service"><?php esc_html_e( 'Booking service', 'webcam-2way-videochat' ); ?></label>
				<select id="vw2wvc_scheduled_service" name="vw2wvc_scheduled_service">
					<option value="0"><?php esc_html_e( 'Pause new bookings for this booth', 'webcam-2way-videochat' ); ?></option>
					<?php foreach ( $services as $service_id => $service ) : ?>
						<option value="<?php echo esc_attr( (string) $service_id ); ?>" <?php selected( $selected, $service_id ); ?>><?php echo esc_html( $service['title'] ); ?></option>
					<?php endforeach; ?>
				</select></p>
				<p><label for="vw2wvc_booking_page"><?php esc_html_e( 'Booking page', 'webcam-2way-videochat' ); ?></label>
				<select id="vw2wvc_booking_page" name="vw2wvc_booking_page">
					<option value="0"><?php esc_html_e( 'Published default Booking page', 'webcam-2way-videochat' ); ?></option>
					<?php foreach ( Integration::booking_pages_v1() as $page_id => $title ) : ?>
						<option value="<?php echo esc_attr( (string) $page_id ); ?>" <?php selected( $selected_page, $page_id ); ?>><?php echo esc_html( $title ); ?></option>
					<?php endforeach; ?>
				</select></p>
				<button type="submit" class="ui primary button"><?php esc_html_e( 'Save booking service', 'webcam-2way-videochat' ); ?></button>
			</form>
			<?php if ( $selected ) { self::client_link( $room ); } ?>
		</section>
		<?php
	}

	public static function save(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The scoped nonce and booth owner are both checked below.
		$field = static fn( string $key ): string => isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		$id = absint( $field( 'vw2wvc_room_id' ) );
		$page = get_post( absint( $field( 'vw2wvc_page' ) ) ?: -1 );
		$value = $field( 'vw2wvc_scheduled_service' );
		$booking_page = $field( 'vw2wvc_booking_page' ) ?: '0';
		$room = self::room( $id );
		if ( ! self::available() || ! self::page( $page ) || ! self::owns( $room ) || ! ctype_digit( $value ) ||
			! ctype_digit( $booking_page ) ||
			! wp_verify_nonce( $field( '_wpnonce' ), self::ACTION . '_' . $page->ID . '_' . $id ) ) {
			wp_die( esc_html__( 'You cannot edit scheduling for this booth.', 'webcam-2way-videochat' ), '', array( 'response' => 403 ) );
		}
		$provider = (int) $room->owner;
		$service = (int) $value;
		$old = self::mapping( $provider );
		$new = array( 'room' => $id, 'service' => $service, 'page' => (int) $booking_page );
		if ( ! $service ) {
			$ok = $id !== ( $old['room'] ?? 0 ) || delete_user_meta( $provider, self::meta_key(), $old );
		} else {
			$services = Integration::services_v1( $provider );
			$ok = self::METHOD === ( $services[ $service ]['method'] ?? '' ) && self::booking_link( $new, $provider ) &&
				Integration::account_url_v1() && Integration::prepare_scheduled_video_v1() &&
				( $old === $new || update_user_meta( $provider, self::meta_key(), $new ) );
		}
		nocache_headers();
		wp_safe_redirect( add_query_arg( array( 'vw2wvc_schedule' => $id, 'vw2wvc_booking_result' => $ok ? 'saved' : 'failed' ), get_permalink( $page ) ), 303 );
		exit;
	}

	private static function booking_link( array $mapping, int $provider ): string {
		$page = (int) ( $mapping['page'] ?? 0 );
		return $page ? Integration::service_page_url_v1( $mapping['service'], $provider, $page ) : Integration::service_url_v1( $mapping['service'], $provider );
	}

	public static function client_link( object $room ): void {
		if ( ! self::available() || ! \VWvideoChat::roomAccessAllowed( $room, wp_get_current_user() ) ) {
			return;
		}
		$mapping = self::mapping( (int) $room->owner );
		$url = (int) $room->id === ( $mapping['room'] ?? 0 ) ? self::booking_link( $mapping, (int) $room->owner ) : '';
		if ( $url ) {
			printf( '<p><a class="ui basic button" href="%s">%s</a></p>', esc_url( $url ), esc_html__( 'Book a video call', 'webcam-2way-videochat' ) );
		}
	}

	public static function remove( int $room, int $owner, callable $remove ): bool {
		return self::available() ? Integration::remove_scheduled_video_room_v1( $owner, $room, $remove ) : (bool) $remove();
	}

	public static function scheduled_route( object $room ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only route selection; the appointment and authenticated participant authorize access.
		if ( ! isset( $_GET['vw2wvc_booking'] ) && ! isset( $_GET['vw2wvc_revision'] ) ) {
			return;
		}
		$revision = self::query( 'vw2wvc_revision' );
		$screen = self::available() && ctype_digit( $revision )
			? Integration::scheduled_video_v1( self::query( 'vw2wvc_booking' ), (int) $revision, (int) $room->id ) : '';
		if ( ! $screen ) {
			wp_die( esc_html__( 'This scheduled call is unavailable. Check My Bookings for the current appointment.', 'webcam-2way-videochat' ), '', array( 'response' => 403 ) );
		}
		echo '<!doctype html><html ';
		language_attributes();
		echo '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width, initial-scale=1">';
		echo '<title>' . esc_html__( 'Scheduled video call', 'webcam-2way-videochat' ) . '</title>';
		wp_head();
		echo '</head><body><main class="vwabk-booking">';
		printf( '<p><a href="%s">%s</a></p>', esc_url( Integration::account_url_v1() ), esc_html__( 'Back to My Bookings', 'webcam-2way-videochat' ) );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Booking renders escaped participant-only call markup.
		echo $screen;
		echo '</main>';
		wp_footer();
		echo '</body></html>';
		exit;
	}
}
