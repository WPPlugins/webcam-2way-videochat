<?php
/** Generated streaming account client v1; source wordpress/tools/connect, revision ed9b64de620c. */
namespace VideoWhisper\VideoCalls\StreamingConnect;
defined( 'ABSPATH' ) || exit;

/** Shared CRM transport and native WordPress Connect controls. */
trait ConnectCore {
    private static function provider(): string {
        return 'https://consult.videowhisper.com';
    }

    /** The adapter supplies only its fixed CRM routes. Credentials stay server-side. */
    private static function provider_json( string $route, ?array $payload, int $timeout, array $headers = array() ): array {
        $url = self::provider() . '/wp-json/video-live-support/v1/' . $route;
        $arguments = array(
            'timeout' => $timeout,
            'redirection' => 0,
            'limit_response_size' => 262144,
            'headers' => array( 'Content-Type' => 'application/json' ) + $headers,
        );
        if ( null === $payload ) {
            $response = wp_safe_remote_get( $url, $arguments );
        } else {
            $arguments['body'] = wp_json_encode( $payload );
            if ( ! is_string( $arguments['body'] ) ) throw new \RuntimeException( 'provider' );
            $response = wp_safe_remote_post( $url, $arguments );
        }
        if ( is_wp_error( $response ) ) throw new \RuntimeException( 'network' );

        return array( wp_remote_retrieve_response_code( $response ), json_decode( wp_remote_retrieve_body( $response ), true ) );
    }

    private static function connect_post( string $nonce ): array {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'You cannot manage this connection.', 'webcam-2way-videochat' ), '', array( 'response' => 403 ) );
        $method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
        if ( 'post' !== $method ) wp_die( esc_html__( 'POST is required.', 'webcam-2way-videochat' ), '', array( 'response' => 405 ) );
        check_admin_referer( $nonce );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Workflow handlers validate their fields before use.
        return wp_unslash( $_POST );
    }

    /** Native admin-post form. The contact adapter has a shared legacy action selector. */
    private static function form_start( string $action, string $operation, string $nonce, string $product = '' ): string {
        $plugin = $product ? '<input type="hidden" name="plugin" value="' . esc_attr( $product ) . '">' : '';
        return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( $action ) . '">' . $plugin . '<input type="hidden" name="operation" value="' . esc_attr( $operation ) . '">' . wp_nonce_field( $nonce, '_wpnonce', true, false );
    }

    private static function connect_query( string $key ): string {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Selection of a read-only admin view.
        return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_key( wp_unslash( $_GET[ $key ] ) ) : '';
    }

    private static function connect_styles( string $slug, string $page, string $file ): void {
        add_action( 'admin_enqueue_scripts', static function () use ( $slug, $page, $file ) {
            $query = array();
            wp_parse_str( wp_parse_url( $page, PHP_URL_QUERY ) ?? '', $query );
            if ( current_user_can( 'manage_options' ) && self::connect_query( 'page' ) === ( $query['page'] ?? '' ) ) {
                wp_enqueue_style( $slug . '-connect', plugins_url( $file, __FILE__ ), array(), 'ed9b64de620c' );
            }
        } );
    }

    private static function navigation( string $base, string $key, string $selected, string $title, array $tabs ): void {
        echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr( $title ) . '">';
        foreach ( $tabs as $value => $label ) {
            $active = $value === $selected;
            $url = $value ? add_query_arg( $key, $value, $base ) : $base;
            echo '<a class="nav-tab ' . esc_attr( $active ? 'nav-tab-active' : '' ) . '" href="' . esc_url( $url ) . '"';
            if ( $active ) echo ' aria-current="page"';
            echo '>' . esc_html( $label ) . '</a>';
        }
        echo '</nav>';
    }

    /** Use a short label only. Email confirmation does not need a second copy of the contact address. */
    private static function contact_hint( $email ): string {
        if ( ! is_string( $email ) || ! is_email( $email ) ) {
            return '';
        }
        list( $local, $domain ) = explode( '@', $email, 2 );
        return substr( $local, 0, 1 ) . '•••@' . $domain;
    }

    private static function email_navigation( string $base ): string {
        $choice = self::connect_query( 'contact' );
        if ( ! in_array( $choice, array( 'new', 'existing' ), true ) ) {
            $choice = 'email' === self::connect_query( 'connect_method' ) ? 'existing' : 'new';
        }
        self::navigation( add_query_arg( 'connect_method', 'email', $base ), 'contact', $choice, __( 'Contact options', 'webcam-2way-videochat' ), array(
            'new' => __( 'New contact', 'webcam-2way-videochat' ), 'existing' => __( 'Existing contact', 'webcam-2way-videochat' ),
        ) );
        return $choice;
    }

    private static function code_navigation( string $base ): string {
        $choice = 'code' === self::connect_query( 'email_action' ) ? 'code' : 'request';
        self::navigation( add_query_arg( array( 'connect_method' => 'email', 'contact' => 'existing' ), $base ), 'email_action', $choice, __( 'Email verification', 'webcam-2way-videochat' ), array(
            'request' => __( 'Get Email Code', 'webcam-2way-videochat' ), 'code' => __( 'Already Have a Code', 'webcam-2way-videochat' ),
        ) );
        return 'code' === $choice ? 'code_login' : 'login';
    }

    private static function existing_link( string $base ): void {
        echo '<p>' . esc_html__( 'Already contacted VideoWhisper about a project or created an account? Use the same email address to find your services.', 'webcam-2way-videochat' ) . '</p>';
        echo '<a class="button" href="' . esc_url( add_query_arg( 'connect_method', 'email', $base ) ) . '">' . esc_html__( 'Use existing contact', 'webcam-2way-videochat' ) . '</a>';
    }

    private static function contact_inputs( string $slug, bool $name = false, bool $code = false ): void {
        $prefix = $slug . ( $code ? '-code-' : '-contact-' );
        echo '<table class="form-table" role="presentation"><tbody>';
        if ( $name ) echo '<tr><th scope="row"><label for="' . esc_attr( $prefix . 'name' ) . '">' . esc_html__( 'Name', 'webcam-2way-videochat' ) . '</label></th><td><input class="regular-text" id="' . esc_attr( $prefix . 'name' ) . '" name="name" minlength="3" maxlength="100" autocomplete="name" required></td></tr>';
        echo '<tr><th scope="row"><label for="' . esc_attr( $prefix . 'email' ) . '">' . esc_html__( 'Email', 'webcam-2way-videochat' ) . '</label></th><td><input class="regular-text" id="' . esc_attr( $prefix . 'email' ) . '" type="email" name="email" autocomplete="email" maxlength="200" required></td></tr>';
        if ( $code ) echo '<tr><th scope="row"><label for="' . esc_attr( $prefix . 'pin' ) . '">' . esc_html__( 'PIN or login code', 'webcam-2way-videochat' ) . '</label></th><td><input id="' . esc_attr( $prefix . 'pin' ) . '" name="pin" type="password" autocomplete="one-time-code" maxlength="128" required></td></tr>';
        echo '</tbody></table>';
    }

    private static function policy_links( string $slug ): void {
        $support = add_query_arg( array( 'Website' => home_url( '/' ), 'Plugin' => $slug ), self::provider() . '/' );
        echo '<footer class="vws-connect-footer"><a href="https://www.videowhisper.com/view.php?p=Terms+of+Use" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Provider terms', 'webcam-2way-videochat' ) . '</a><a href="https://www.videowhisper.com/view.php?p=Privacy+Policy" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Provider privacy policy', 'webcam-2way-videochat' ) . '</a><a href="' . esc_url( $support ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Contact support', 'webcam-2way-videochat' ) . '</a></footer>';
    }

    private static function support_fields( string $slug, bool $theme ): void {
        $id = $slug . '-support-message';
        echo '<p>' . esc_html__( 'Review the assigned department, its fields and the details you selected before sending the request in VideoWhisper.', 'webcam-2way-videochat' ) . '</p>';
        echo '<table class="form-table" role="presentation"><tbody><tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html__( 'Message', 'webcam-2way-videochat' ) . '</label></th><td><textarea class="large-text" id="' . esc_attr( $id ) . '" name="message" rows="6" maxlength="10000"></textarea></td></tr>';
        echo '<tr><th scope="row">' . esc_html__( 'Optional site details', 'webcam-2way-videochat' ) . '</th><td><fieldset class="vws-connect-choices"><legend class="screen-reader-text">' . esc_html__( 'Optional site details', 'webcam-2way-videochat' ) . '</legend>';
        echo '<label><input type="checkbox" name="videowhisper_plugins" value="1"> ' . esc_html__( 'VideoWhisper plugins, versions and activation status', 'webcam-2way-videochat' ) . '</label>';
        $all = $theme ? __( 'All installed WordPress plugins and the active theme, including versions and activation status', 'webcam-2way-videochat' ) : __( 'All installed plugins, versions and activation status', 'webcam-2way-videochat' );
        echo '<label><input type="checkbox" name="all_plugins" value="1"> ' . esc_html( $all ) . '</label></fieldset></td></tr></tbody></table>';
        echo '<button type="submit" class="button button-primary">' . esc_html__( 'Review support request on VideoWhisper', 'webcam-2way-videochat' ) . '</button></form>';
    }

    private static function support_payload( array $input, string $slug, bool $include_theme ): array {
        $message = $input['message'] ?? '';
        if ( ! is_string( $message ) || strlen( $message ) > 10000 ) throw new \RuntimeException( 'support_message' );
        $body = array( 'message' => sanitize_textarea_field( $message ) );
        $all = '1' === ( $input['all_plugins'] ?? '' );
        if ( ! $all && '1' !== ( $input['videowhisper_plugins'] ?? '' ) ) return $body;

        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        $inventory = array();
        foreach ( get_plugins() as $file => $plugin ) {
            $directory = dirname( $file );
            $vendor = $directory === $slug || str_starts_with( $directory, 'videowhisper-' ) ||
                false !== stripos( wp_strip_all_tags( $plugin['Author'] ?? '' ) . ' ' . ( $plugin['AuthorURI'] ?? '' ), 'videowhisper' );
            if ( ! $all && ! $vendor ) continue;
            $status = is_plugin_active_for_network( $file ) ? 'network-active' : ( is_plugin_active( $file ) ? 'active' : 'inactive' );
            $inventory[] = self::inventory_row( $plugin['Name'], $plugin['Version'], $status );
        }
        if ( count( $inventory ) > 300 ) throw new \RuntimeException( 'support_inventory_limit' );
        if ( $inventory ) $body[ $all ? 'all_plugins' : 'videowhisper_plugins' ] = $inventory;
        if ( $all && $include_theme ) {
            $theme = wp_get_theme();
            $body['theme'] = array( self::inventory_row( $theme->get( 'Name' ), $theme->get( 'Version' ), 'active' ) );
        }
        if ( strlen( wp_json_encode( $body ) ) > 60000 ) throw new \RuntimeException( 'support_inventory_limit' );
        return $body;
    }

    private static function inventory_row( string $name, string $version, string $status ): array {
        return array(
            'name' => wp_check_invalid_utf8( substr( sanitize_text_field( $name ), 0, 180 ), true ),
            'version' => wp_check_invalid_utf8( substr( sanitize_text_field( $version ), 0, 60 ), true ),
            'status' => $status,
        );
    }

    /** A modern draft is restricted to one fixed origin, path, query and fragment. */
    private static function modern_review_url( $url ): string {
        $prefix = self::provider() . '/?vws_support_review=1#vws-draft=';
        if ( ! is_string( $url ) || ! str_starts_with( $url, $prefix ) ||
            ! preg_match( '/\A[a-f0-9]{64}\z/', substr( $url, strlen( $prefix ) ) ) ) {
            throw new \RuntimeException( 'support_link' );
        }
        return $url;
    }

    /** Call only with a destination already validated by the adapter. */
    private static function redirect_review( string $url ): void {
        nocache_headers();
        header( 'Referrer-Policy: no-referrer' );
        $allow = static fn( $hosts ) => array_merge( $hosts, array( wp_parse_url( self::provider(), PHP_URL_HOST ) ) );
        add_filter( 'allowed_redirect_hosts', $allow );
        try {
            wp_safe_redirect( $url, 303 );
        } finally {
            remove_filter( 'allowed_redirect_hosts', $allow );
        }
        exit;
    }
}


/** Optional CRM onboarding; neither this connection nor a plan label grants meeting access. */
final class Connection {
    use ConnectCore;

    /** Bridge the shared connection to the product's existing streaming options. */
    public static function boot_legacy( string $page, string $option, string $host ): void {
        self::boot( array(
            'slug' => 'webcam-2way-videochat',
            'provider_slug' => 'VWliveStreamingOptions' === $option ? 'videowhisper-live-streaming' : 'webcam-2way-videochat',
            'option' => 'webcam_2way_videochat_streaming_connect',
            'action' => 'webcam_2way_videochat_streaming_connect',
            'page' => $page,
            'legacy_callbacks' => true,
            'sync_callbacks' => static function () use ( $host ) {
                return $host::streamingSecuritySync( true, false );
            },
            'callback_status' => static function () use ( $host ) {
                return $host::streamingSecurityState()['status'] ?? 'unavailable';
            },
            'uses_provider' => static function () use ( $option ): bool {
                $settings = (array) get_option( $option, array() );
                $origin = $settings['vwsRemoteURL'] ?? '';
                return is_string( $origin ) && ( '' === $origin || self::provider() === untrailingslashit( $origin ) );
            },
            'properties' => static function () use ( $host ): array {
                return array_intersect_key( $host::streamingSecurityProperties(), array( 'loginURL' => true ) );
            },
            'previous' => static function () use ( $option ): array {
                $settings = (array) get_option( $option, array() );
                $id = absint( $settings['vwsContactId'] ?? 0 );
                $token = $settings['vwsRemoteToken'] ?? '';
                if ( ! $id || ! is_string( $token ) || ! preg_match( '/\A[A-Za-z0-9_.-]{20,512}\z/', $token ) ) return array();
                return array(
                    'consent' => true,
                    'contact_id' => $id,
                    'remote_token' => $token,
                    'expires' => (int) ( $settings['vwsRemoteTokenExpires'] ?? 0 ),
                );
            },
            'current_account' => static function () use ( $option ): string {
                $settings = (array) get_option( $option, array() );
                return empty( $settings['vwsAccountToken'] ) ? '' : self::label( $settings['vwsAccount'] ?? '' );
            },
            'import_account' => static function ( array $settings, array $account, array $state, array $details ) use ( $option ): void {
                self::legacy_import( $option, $settings, $account, $state, $details );
            },
        ) );
    }

    public static function uses_shared_admin(): bool {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preserve the existing custom-provider view and confirmation callback.
        return ( self::$adapter['uses_provider'] )() && ! self::connect_query( 'legacy_connection' ) &&
            ! isset( $_GET['confirmation'] ) && ! isset( $_GET['email'] );
    }

    public static function render_legacy_link( bool $shared ): void {
        $url = admin_url( self::$adapter['page'] );
        if ( $shared ) $url = add_query_arg( 'legacy_connection', '1', $url );
        $label = $shared ? __( 'Previous connection and custom provider settings', 'webcam-2way-videochat' ) : __( 'Open VideoWhisper account setup', 'webcam-2way-videochat' );
        if ( $shared || ( self::$adapter['uses_provider'] )() ) echo '<p><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></p>';
    }

    /** Import only fields used by the existing product. Keep unrelated WordPress options. */
    private static function legacy_import( string $option, array $settings, array $account, array $state, array $details ): void {
        if ( ! ( self::$adapter['uses_provider'] )() ) throw self::failure();
        $before = get_option( $option, array() );
        if ( ! is_array( $before ) ) throw self::failure();
        $socket = is_string( $settings['vwsSocket'] ?? null ) ? wp_parse_url( $settings['vwsSocket'] ) : false;
        if ( ! $socket || empty( $socket['host'] ) || ! in_array( $socket['scheme'] ?? '', array( 'https', 'wss' ), true ) || isset( $socket['user'] ) || isset( $socket['pass'] ) ) throw self::failure();
        foreach ( array( 'maxWidth' => 'webrtcVideoWidth', 'maxHeight' => 'webrtcVideoHeight', 'maxFramerate' => 'webrtcVideoFramerate', 'totalConnections' => 'maxConnections' ) as $source => $alias ) {
            if ( isset( $settings[ $source ] ) && ! isset( $settings[ $alias ] ) ) $settings[ $alias ] = $settings[ $source ];
        }
        $fields = array( 'vwsSocket', 'vwsToken', 'vwsAccount', 'webrtcServer', 'webrtcVideoBitrate', 'webrtcAudioBitrate', 'webrtcVideoWidth', 'webrtcVideoHeight', 'webrtcVideoFramerate', 'maxConnections',
            'maxVideoBitrate', 'maxAudioBitrate', 'maxWidth', 'maxHeight', 'maxFramerate', 'totalConnections', 'totalBitrate' );
        if ( 'VWvideoChatOptions' !== $option ) $fields = array_merge( $fields, array( 'rtmpServer', 'videowhisperRTMP', 'videowhisperHLS', 'broadcastPin', 'playbackPin' ) );
        if ( 'VWliveStreamingOptions' === $option ) $fields = array_merge( $fields, array( 'videowhisperDASH', 'vwsURL' ) );
        $next = $before;
        $switching = ( $before['vwsAccount'] ?? '' ) !== $account['name'];
        foreach ( $fields as $key ) {
            if ( is_scalar( $settings[ $key ] ?? null ) ) $next[ $key ] = sanitize_text_field( (string) $settings[ $key ] );
            elseif ( $switching ) unset( $next[ $key ] );
        }
        if ( 'VWliveStreamingOptions' === $option ) {
            if ( isset( $next['vwsURL'] ) ) $next['serverAPI'] = $next['vwsURL'];
            elseif ( $switching ) unset( $next['serverAPI'] );
        }
        if ( 'VWvideoChatOptions' === $option ) {
            if ( ! empty( $next['webrtcServer'] ) ) $next['serverType'] = $next['webrtcServer'];
            foreach ( array( 'Video', 'Audio' ) as $track ) {
                if ( isset( $next[ 'webrtc' . $track . 'Bitrate' ] ) ) $next[ 'webcamAppStream' . $track . 'Bitrate' ] = absint( $next[ 'webrtc' . $track . 'Bitrate' ] );
                elseif ( $switching ) unset( $next[ 'webcamAppStream' . $track . 'Bitrate' ] );
            }
        }
        $info = is_array( $details['account'] ?? null ) ? $details['account'] : array();
        $next['vwsRemoteURL'] = self::provider();
        $next['vwsContactId'] = $state['contact_id'];
        // Managed sessions are stored by the shared connection. The old browser wizard never receives them.
        $next['vwsRemoteToken'] = '';
        $next['vwsRemoteTokenExpires'] = 0;
        $next['vwsContactPin'] = '';
        $next['vwsAccountToken'] = $account['token'];
        $next['vwsContactName'] = self::label( $info['contact_name'] ?? '' );
        $next['vwsContactEmail'] = is_string( $info['contact_email'] ?? null ) ? sanitize_email( $info['contact_email'] ) : '';
        $next['vwsAccountCreated'] = is_numeric( $account['created'] ?? null ) ? gmdate( 'Y-m-d', (int) $account['created'] ) : self::label( $info['created'] ?? '' );
        $next['vwsPlanName'] = self::label( $settings['planName'] ?? $info['plan_name'] ?? $account['plan_name'] ?? '' );
        $next['vwsPlanProperties'] = is_string( $settings['planProperties'] ?? null ) ? sanitize_text_field( $settings['planProperties'] ) : '';
        $next['vwsLastSyncTime'] = time();
        if ( ! update_option( $option, $next ) && get_option( $option ) !== $next ) throw self::failure();
    }
    private static array $adapter = array();
    public static function boot( array $adapter ): void {
        self::$adapter = $adapter;
        self::connect_styles( $adapter['slug'], $adapter['page'], 'class-streaming-connect.css' );
        add_action( 'admin_post_' . $adapter['action'], array( __CLASS__, 'post' ) );
        if ( ! empty( $adapter['legacy_callbacks'] ) ) return;
        add_action( 'rest_api_init', array( __CLASS__, 'register_proof' ), 20 );
        add_filter( 'rest_dispatch_request', static function ( $result, $request, $route ) {
            return null === $result && '/videowhisper-streaming-connect/v1/proof' === $route && 'POST' === $request->get_method() && self::$adapter['slug'] === $request->get_param('plugin') ? self::proof( $request ) : $result;
        }, 10, 3 );
    }
    private static function key(): string { return self::$adapter['option'] . '_' . get_current_blog_id() . '_' . get_current_user_id(); }
    private static function state(): array {
        $value = get_option( self::key(), null );
        if ( null === $value && isset( self::$adapter['previous'] ) ) $value = ( self::$adapter['previous'] )();
        $state = is_array( $value ) && empty( $value['ignore_previous'] ) ? $value : array();
        if ( isset( self::$adapter['current_account'], $state['selected_name'] ) && $state['selected_name'] !== ( self::$adapter['current_account'] )() ) {
            unset( $state['selected_name'], $state['selected_id'], $state['account_details'], $state['callback_required'] );
        }
        return $state;
    }
    private static function save( array $state ): void { update_option( self::key(), $state, false ); }
    private static function failure(): \RuntimeException { return new \RuntimeException( 'connection_request_failed' ); }
    private static function text( array $input, string $key, int $max = 200 ): string {
        $value = $input[ $key ] ?? '';
        if ( ! is_string( $value ) || strlen( $value ) > $max ) throw self::failure();
        return sanitize_text_field( $value );
    }
    /** Credentials remain server-side and may only be sent to the fixed HTTPS CRM origin. */
    private static function request( string $operation, array $body = array() ): array {
        if ( ! in_array( $operation, array( 'config', 'register', 'login', 'confirm', 'accounts', 'account_new', 'settings', 'callback-capabilities', 'callback-provision', 'support-intake' ), true ) ) throw self::failure();
        $payload = null;
        if ( ! in_array( $operation, array( 'config', 'callback-capabilities' ), true ) ) {
            $body['client_plugin'] = self::$adapter['provider_slug'] ?? self::$adapter['slug'];
            $body['client_site_url'] = home_url( '/' );
            $payload = $body;
        }
        list( $status, $data ) = self::provider_json( 'remote/' . $operation, $payload, 20, array( 'Referer' => home_url( '/' ) ) );
        if ( 'register' === $operation && 200 !== $status ) {
            // Older Consult versions return prose containing contact details. Only pass local outcome codes to the browser.
            $reason = is_string( $data['error'] ?? null ) ? $data['error'] : '';
            if ( 400 === $status && preg_match( '/^(?:Invalid Name\b|Username is already in use\b|Name is required\b)/i', $reason ) ) {
                throw new \RuntimeException( 'registration_name' );
            }
            if ( 409 === $status && true === ( $data['confirmed'] ?? false ) ) throw new \RuntimeException( 'registration_login' );
            if ( 429 === $status ) throw new \RuntimeException( 'registration_wait' );
        }
        if ( 200 !== $status ) throw self::failure();
        if ( ! is_array( $data ) || isset( $data['error'] ) || isset( $data['code'] ) ) throw self::failure();
        return $data;
    }
    private static function credentials( array $state ): array {
        if ( ! empty( $state['shared_contact'] ) ) {
            $contact = self::shared_contact();
            if ( ! $contact || ( $state['contact_id'] ?? null ) !== $contact['contact_id'] ) throw new \RuntimeException( 'shared_contact_changed' );
            $state = $contact + $state;
        }
        if ( empty( $state['consent'] ) || ! is_int( $state['contact_id'] ?? null ) || $state['contact_id'] < 1 ||
            ! is_string( $state['remote_token'] ?? null ) || ! preg_match( '/\A[A-Za-z0-9_.-]{20,512}\z/', $state['remote_token'] ) ||
            ! is_int( $state['expires'] ?? null ) || ( 0 !== $state['expires'] && $state['expires'] <= time() ) ) throw self::failure();
        return array( 'contact_id' => $state['contact_id'], 'remote_token' => $state['remote_token'] );
    }

    /** A product uses the trusted site's contact only after a native administrator opts in. */
    private static function shared_contact(): array {
        if ( ! current_user_can( 'manage_options' ) ) return array();
        /** @var array $source Trusted local provider. Credentials are consumed only in PHP. */
        $source = apply_filters( 'videowhisper_connect_contact_source_v1', array(), self::$adapter['slug'] );
        if ( ! $source ) $source = apply_filters( 'vwsm_onboarding_contact_source_v1', array() );
        if ( ! is_array( $source ) || self::provider() !== ( $source['origin'] ?? null ) ||
            ! is_scalar( $source['contact_id'] ?? null ) || absint( $source['contact_id'] ) < 1 ||
            ! is_scalar( $source['expires'] ?? null ) || ( 0 !== (int) $source['expires'] && (int) $source['expires'] <= time() ) ||
            ! is_string( $source['remote_token'] ?? null ) || ! preg_match( '/\A[A-Za-z0-9_.-]{20,512}\z/', $source['remote_token'] ) ) return array();
        return array(
            'contact_id' => absint( $source['contact_id'] ),
            'remote_token' => $source['remote_token'],
            'expires' => (int) $source['expires'],
            'account_token' => is_string( $source['account_token'] ?? null ) ? $source['account_token'] : '',
            'contact_hint' => self::contact_hint( $source['email'] ?? '' ),
            'account_name' => self::label( $source['account_name'] ?? '' ),
            'label' => self::label( $source['label'] ?? '' ),
        );
    }

    private static function contact_revision( array $contact ): string {
        return hash_hmac( 'sha256', wp_json_encode( array( $contact, self::key(), wp_get_session_token() ) ), wp_salt( 'auth' ) );
    }

    /** One active streaming product owns an account's login callback on this site. */
    private static function account_in_use( string $token ): bool {
        $products = array(
            'ppv-live-webcams' => array( 'VWliveWebcams', 'VWliveWebcamsOptions', 'vwsToken' ),
            'videowhisper-live-streaming-integration' => array( 'VWliveStreaming', 'VWliveStreamingOptions', 'vwsToken' ),
            'webcam-2way-videochat' => array( 'VWvideoChat', 'VWvideoChatOptions', 'vwsToken' ),
            'videowhisper-video-conference' => array( null, 'vwconf_settings', 'token' ),
        );
        foreach ( $products as $slug => list( $host, $option, $key ) ) {
            if ( self::$adapter['slug'] === $slug || ( $host ? ! class_exists( $host, false ) : ! function_exists( 'vwconf_settings' ) ) ) continue;
            $existing = get_option( $option, array() );
            if ( is_array( $existing ) && is_string( $existing[ $key ] ?? null ) && hash_equals( $token, $existing[ $key ] ) ) return true;
        }
        return false;
    }
    private static function form_config( $data ): array {
        if ( ! is_array( $data ) || ! is_array( $data['form'] ?? null ) || ! is_array( $data['fields'] ?? null ) || count( $data['fields'] ) > 60 ) throw self::failure();
        $form = array( 'fields' => array() );
        foreach ( array( 'name', 'instructions', 'terms', 'termsUrl' ) as $key ) {
            $v = $data['form'][ $key ] ?? '';
            if ( ! is_string( $v ) || strlen( $v ) > 8000 ) throw self::failure();
            $form[ $key ] = 'termsUrl' === $key ? esc_url_raw( $v, array( 'https' ) ) : wp_strip_all_tags( $v );
        }
        foreach ( $data['fields'] as $field ) {
            if ( ! is_array( $field ) || ! is_string( $field['name'] ?? null ) || strlen( $field['name'] ) > 100 || '' === $field['name'] || preg_match( '/[\x00-\x1f\x7f\[\]]/', $field['name'] ) ||
                isset( $form['fields'][ $field['name'] ] ) || ! in_array( $field['type'] ?? 'text', array( 'text', 'textarea', 'select', 'multiselect', 'toggle', 'email', 'url' ), true ) ) throw self::failure();
            $options = $field['options'] ?? array();
            if ( ! is_array( $options ) || count( $options ) > 100 ) throw self::failure();
            foreach ( $options as $option ) if ( ! is_string( $option ) || strlen( $option ) > 500 ) throw self::failure();
            $instructions = $field['instructions'] ?? '';
            $placeholder = $field['placeholder'] ?? '';
            if ( ! is_string( $instructions ) || strlen( $instructions ) > 2000 || ! is_string( $placeholder ) || strlen( $placeholder ) > 500 ) throw self::failure();
            $form['fields'][ $field['name'] ] = array( 'type' => $field['type'] ?? 'text', 'options' => array_values( $options ), 'required' => ! empty( $field['required'] ), 'instructions' => wp_strip_all_tags( $instructions ), 'placeholder' => wp_strip_all_tags( $placeholder ) );
        }
        return $form;
    }
    private static function saved_form(): array {
        $value = get_transient( self::key() . '_form' );
        if ( ! is_array( $value ) || ! is_array( $value['fields'] ?? null ) || count( $value['fields'] ) > 60 ) return array();
        $fields = array();
        foreach ( $value['fields'] as $name => $field ) {
            if ( ! is_string( $name ) || ! is_array( $field ) ) return array();
            $fields[] = array_merge( $field, array( 'name' => $name ) );
        }
        try { return self::form_config( array( 'form' => $value, 'fields' => $fields ) ); }
        catch ( \Throwable $error ) { return array(); }
    }
    private static function accounts( array $response ): array {
        if ( ! is_array( $response['accounts'] ?? null ) || count( $response['accounts'] ) > 200 ) throw self::failure();
        $out = array();
        foreach ( $response['accounts'] as $row ) {
            if ( ! is_array( $row ) || ! is_numeric( $row['id'] ?? null ) || (int) $row['id'] < 1 || ! is_string( $row['name'] ?? null ) ||
                ! preg_match( '/\A[A-Za-z0-9_.-]{1,96}\z/', $row['name'] ) || ! is_string( $row['token'] ?? null ) || strlen( $row['token'] ) < 8 || strlen( $row['token'] ) > 512 ) throw self::failure();
            $out[ (int) $row['id'] ] = $row;
        }
        return $out;
    }
    private static function site_host( string $value ): string {
        $url = str_contains( $value, '://' ) ? $value : 'https://' . $value;
        return preg_replace( '/^www\./', '', strtolower( rtrim( (string) wp_parse_url( $url, PHP_URL_HOST ), '.' ) ) );
    }
    private static function name_matches_site( string $name, string $host ): bool {
        if ( '' === $host ) return false;
        return (bool) preg_match( '/(?:^|[^a-z0-9.])' . preg_quote( $host, '/' ) . '(?:$|[^a-z0-9.])/i', $name )
            || str_ends_with( strtolower( $name ), '.' . $host );
    }
    private static function project_accounts( array $state, array $response, array $accounts ): array {
        $host = self::site_host( home_url( '/' ) );
        $state['accounts'] = array();
        $state['plans'] = array();
        $state['in_use'] = array();
        $state['site_accounts'] = array();
        unset( $state['suggested_account_name'] );
        $suggestion = $response['suggested_account_name'] ?? null;
        if ( is_string( $suggestion ) && preg_match( '/\A[a-z0-9.-]{1,96}\z/', $suggestion ) ) $state['suggested_account_name'] = $suggestion;
        unset( $state['updater_account_id'] );
        $shared = empty( $state['shared_contact'] ) ? array() : self::shared_contact();
        $current = isset( self::$adapter['current_account'] ) ? ( self::$adapter['current_account'] )() : '';
        foreach ( $accounts as $id => $account ) {
            $state['accounts'][ $id ] = $account['name'];
            $state['plans'][ $id ] = self::label( $account['plan_name'] ?? '' );
            if ( self::account_in_use( $account['token'] ) ) $state['in_use'][ $id ] = true;
            if ( $current !== '' && $account['name'] === $current && empty( $state['selected_name'] ) ) {
                $state['selected_id'] = $id;
                $state['selected_name'] = $current;
            }
            if ( ( $shared['contact_id'] ?? 0 ) === ( $state['contact_id'] ?? null ) && ! empty( $shared['account_token'] ) &&
                hash_equals( $shared['account_token'], $account['token'] ) ) $state['updater_account_id'] = $id;
            $associations = array( $account['lifecycle']['domain'] ?? null, $account['website'] ?? null, $account['domain'] ?? null, $account['site_url'] ?? null );
            foreach ( $associations as $association ) {
                if ( '' !== $host && is_string( $association ) && strlen( $association ) <= 2048 && self::site_host( $association ) === $host ) {
                    $state['site_accounts'][ $id ] = $host;
                    break;
                }
            }
        }

        if ( ! empty( $state['selected_id'] ) && ( $state['accounts'][ $state['selected_id'] ] ?? null ) !== ( $state['selected_name'] ?? null ) ) {
            unset( $state['selected_name'], $state['selected_id'], $state['account_details'], $state['callback_required'] );
        }
        $quota = $response['accounts_quota'] ?? null;
        foreach ( array( 'organization_name', 'organization_plan_name' ) as $field ) {
            if ( array_key_exists( $field, $response ) ) $state[ $field ] = self::label( $response[ $field ] );
            elseif ( is_array( $quota ) && array_key_exists( $field, $quota ) ) $state[ $field ] = self::label( $quota[ $field ] );
        }
        // Use provider counts. Listed accounts may exclude other members' accounts, paused projects and paid exemptions.
        unset( $state['quota'] );
        if ( is_array( $quota ) && in_array( $quota['scope'] ?? null, array( 'organization', 'contact', 'unavailable' ), true ) ) {
            $value = array( 'scope' => $quota['scope'] );
            foreach ( array( 'used', 'remaining', 'limit' ) as $field ) {
                if ( array_key_exists( $field, $quota ) && ( null === $quota[ $field ] || ( is_int( $quota[ $field ] ) && $quota[ $field ] >= 0 ) ) ) $value[ $field ] = $quota[ $field ];
            }
            if ( is_bool( $quota['can_create'] ?? null ) ) $value['can_create'] = $quota['can_create'];
            $value['new_account_plan_name'] = self::label( $quota['new_account_plan_name'] ?? $response['new_account_plan_name'] ?? '' );
            $state['quota'] = $value;
        }
        return $state;
    }
    private static function label( $value ): string {
        return is_string( $value ) && strlen( $value ) <= 200 ? sanitize_text_field( $value ) : '';
    }
    private static function selected_id( array $state ): int {
        $id = $state['selected_id'] ?? 0;
        if ( is_int( $id ) && $id > 0 ) return $id;
        if ( ! is_string( $state['selected_name'] ?? null ) || ! is_array( $state['accounts'] ?? null ) ) return 0;
        $matches = array_keys( $state['accounts'], $state['selected_name'], true );
        return 1 === count( $matches ) ? absint( $matches[0] ) : 0;
    }
    private static function account_details( array $account, array $response, array $inspection ): array {
        $info = is_array( $response['account'] ?? null ) ? $response['account'] : array();
        $limits = array();
        foreach ( array(
            'bitrate' => 'Video Bitrate (kbps)', 'audioBitrate' => 'Audio Bitrate (kbps)',
            'width' => 'Max Width', 'height' => 'Max Height', 'frameRate' => 'Max Framerate',
            'connections' => 'Max Connections', 'totalBitrate' => 'Total Bitrate (kbps)',
        ) as $key => $provider_label ) {
            $value = $info['plan'][ $provider_label ] ?? $account['plan_properties'][ $key ] ?? null;
            if ( is_numeric( $value ) && is_finite( (float) $value ) && (float) $value >= 0 && (float) $value <= 1000000000 ) $limits[ $key ] = (float) $value;
        }
        return array(
            'plan_name' => self::label( $response['settings']['planName'] ?? $info['plan_name'] ?? $account['plan_name'] ?? '' ),
            'service' => self::service_info( $response['settings']['lifecycle'] ?? $account['lifecycle'] ?? array() ),
            'binding' => hash( 'sha256', $account['token'] ),
            'limits' => $limits,
            'missing' => $inspection['missing'],
            'different' => $inspection['different'],
            'hosts' => $inspection['hosts'],
            'refreshed' => time(),
        );
    }
    private static function sorted_accounts( array $state ): array {
        $host = self::site_host( home_url( '/' ) );
        $accounts = is_array( $state['accounts'] ?? null ) ? $state['accounts'] : array();
        $local = array(); $other = array();
        foreach ( $accounts as $id => $name ) {
            if ( ! is_string( $name ) ) continue;
            if ( self::site_account( $state, (int) $id, $name, $host ) ) $local[ $id ] = $name;
            else $other[ $id ] = $name;
        }
        $current = self::selected_id( $state );
        $preferred = $current ?: ( $state['updater_account_id'] ?? 0 );
        return array_intersect_key( $accounts, array( $preferred => true ) ) + $local + $other;
    }
    private static function quota_summary( array $state ): bool {
        $quota = is_array( $state['quota'] ?? null ) ? $state['quota'] : array();
        echo '<h3>' . esc_html__( 'Create a testing account', 'webcam-2way-videochat' ) . '</h3>';
        if ( ! empty( $state['organization_name'] ) ) {
            /* translators: 1: organization name, 2: organization plan name. */
            echo '<p>' . esc_html( sprintf( __( 'Organization: %1$s. Organization plan: %2$s.', 'webcam-2way-videochat' ), $state['organization_name'], ( $state['organization_plan_name'] ?? '' ) ?: __( 'Not reported', 'webcam-2way-videochat' ) ) ) . '</p>';
        }
        if ( isset( $quota['used'] ) && array_key_exists( 'remaining', $quota ) ) {
            $remaining = null === $quota['remaining'] ? __( 'Unlimited', 'webcam-2way-videochat' ) : number_format_i18n( $quota['remaining'] );
            /* translators: 1: accounts counted toward the provider’s creation quota, 2: available new slots. */
            $format = 'organization' === $quota['scope'] ? __( 'Shared organization accounts in use: %1$s. Slots available to you: %2$s.', 'webcam-2way-videochat' ) : __( 'Accounts in use under your allowance: %1$s. Slots available: %2$s.', 'webcam-2way-videochat' );
            echo '<p>' . esc_html( sprintf( $format, number_format_i18n( $quota['used'] ), $remaining ) ) . '</p>';
        } else {
            echo '<p>' . esc_html__( 'The provider has not reported account availability. Refresh the account list to check again.', 'webcam-2way-videochat' ) . '</p>';
        }
        /* translators: %s: account plan name provided by the CRM. */
        echo '<p>' . esc_html( sprintf( __( 'New account plan: %s', 'webcam-2way-videochat' ), ( $quota['new_account_plan_name'] ?? '' ) ?: __( 'Confirmed by the provider when the account is created', 'webcam-2way-videochat' ) ) ) . '</p>';
        return false !== ( $quota['can_create'] ?? true );
    }
    private static function site_account( array $state, int $id, string $name, string $host ): bool {
        return self::name_matches_site( $name, $host ) || ( '' !== $host && ( $state['site_accounts'][ $id ] ?? null ) === $host );
    }
    /** Validate the adapter settings and project only its callback fields. */
    private static function inspect_account( array $account, array $response ): array {
        $settings = $response['settings'] ?? null;
        if ( ! is_array( $settings ) || ! is_string( $settings['vwsToken'] ?? null ) || ! hash_equals( $account['token'], $settings['vwsToken'] ) || $account['name'] !== ( $settings['vwsAccount'] ?? null ) ) throw self::failure();
        $fingerprints = $response['callback_fingerprints'] ?? array();
        if ( ! is_array( $fingerprints ) ) throw self::failure();
        $desired = call_user_func( self::$adapter['properties'] );
        $expected = array(); $missing = array(); $different = array(); $hosts = array();
        foreach ( $desired as $key => $url ) {
            $found = $fingerprints[ $key ] ?? null;
            $exposed = $settings[ $key ] ?? '';
            if ( ! is_string( $exposed ) || ( null !== $found && ( ! is_string( $found ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $found ) ) ) ) throw self::failure();
            if ( '' !== $exposed ) {
                $value_hash = hash( 'sha256', $exposed );
                if ( null !== $found && ! hash_equals( $found, $value_hash ) ) throw self::failure();
                $found = $value_hash;
            }
            $expected[ $key ] = $found;
            if ( null === $found ) $missing[] = $key;
            elseif ( ! hash_equals( hash( 'sha256', $url ), $found ) ) {
                $different[] = $key;
                $host = wp_parse_url( $exposed, PHP_URL_HOST ) ?: ( $response['callback_hosts'][ $key ] ?? '' );
                $hosts[ $key ] = is_string( $host ) && filter_var( $host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME ) ? $host : '';
            }
        }
        if ( isset( self::$adapter['validate'] ) ) call_user_func( self::$adapter['validate'], $settings );
        return compact( 'settings', 'desired', 'expected', 'missing', 'different', 'hosts' );
    }
    private static function capabilities(): array {
        try { $caps = self::request( 'callback-capabilities' ); }
        catch ( \Throwable $error ) { return array(); }
        return 1 === ( $caps['version'] ?? null ) && true === ( $caps['atomic'] ?? null ) && true === ( $caps['site_proof'] ?? null ) && is_array( $caps['products'] ?? null ) && in_array( self::$adapter['slug'], $caps['products'], true ) ? $caps : array();
    }
    private static function review_key(): string { return self::key() . '_callback_review'; }
    private static function review_session( array $credentials ): string {
        return hash_hmac( 'sha256', wp_json_encode( array( $credentials, home_url( '/' ), self::$adapter['slug'] ) ), wp_salt( 'auth' ) );
    }
    /** Serialize the account binding and any reviewed callback change on this WordPress site. */
    private static function apply_account( string $operation, array $state, array $credentials, array $account, array $details, array $inspection, ?array $review ): void {
        global $wpdb;
        $lock = 'vws_stream_account_' . md5( $wpdb->options );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Database session lock spans the binding and readback.
        if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock ) ) ) throw new \RuntimeException( 'account_busy' );
        try {
            wp_cache_delete( 'alloptions', 'options' );
            if ( self::account_in_use( $account['token'] ) ) throw new \RuntimeException( 'account_in_use' );
            if ( 'confirm_callback' === $operation ) {
                if ( $review['expected'] !== $inspection['expected'] || $review['desired'] !== $inspection['desired'] ||
                    $review['account_name'] !== $account['name'] || ! hash_equals( $review['account_hash'], hash( 'sha256', $account['token'] ) ) ) throw new \RuntimeException( 'callback_changed' );
                list( $inspection, $details ) = self::provision( $credentials, $account, $inspection, true );
            } elseif ( $inspection['different'] && ! empty( self::$adapter['legacy_callbacks'] ) ) {
                throw new \RuntimeException( 'account_callback_conflict' );
            } elseif ( $inspection['different'] ) {
                $caps = self::capabilities();
                $next = array(
                    'id' => bin2hex( random_bytes( 24 ) ), 'session' => self::review_session( $credentials ),
                    'account_id' => (int) $account['id'], 'account_name' => $account['name'], 'account_hash' => hash( 'sha256', $account['token'] ),
                    'expected' => $inspection['expected'], 'desired' => $inspection['desired'],
                    'hosts' => $inspection['hosts'], 'different' => $inspection['different'], 'missing' => $inspection['missing'],
                    'available' => true === ( $caps['reviewed_replacement'] ?? null ),
                );
                if ( ! set_transient( self::review_key(), $next, 10 * MINUTE_IN_SECONDS ) ) throw self::failure();
                return; // A callback conflict always pauses for review, including ordinary import.
            } elseif ( in_array( $operation, array( 'provision', 'callback_selected' ), true ) && $inspection['missing'] ) {
                list( $inspection, $details ) = self::provision( $credentials, $account, $inspection, false );
            }
            if ( isset( self::$adapter['import_account'] ) ) {
                ( self::$adapter['import_account'] )( $inspection['settings'], $account, $state, $details );
            } else {
                call_user_func( self::$adapter['import'], $inspection['settings'] );
            }
            if ( isset( self::$adapter['sync_callbacks'] ) ) {
                // Use the product's guarded callback writer, then verify the provider's actual saved state.
                $sync = ( self::$adapter['sync_callbacks'] )();
                try {
                    $readback = self::request( 'settings', $credentials + array( 'token' => $account['token'] ) );
                    $inspection = self::inspect_account( $account, $readback );
                    $details = $readback;
                } catch ( \Throwable $error ) {
                    $sync = array();
                }
                $state['callback_status'] = self::label( $sync['status'] ?? 'unavailable' );
            }
            $state['callback_required'] = $inspection['missing'];
            $state['selected_id'] = (int) $account['id'];
            $state['selected_name'] = $account['name'];
            $state['account_details'] = self::account_details( $account, $details, $inspection );
            self::save( $state );
            delete_transient( self::review_key() );
        } finally {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Release the database session lock.
            $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
        }
    }

    private static function provision( array $credentials, array $account, array $inspection, bool $replace ): array {
        if ( ! is_callable( self::$adapter['validate'] ?? null ) ) throw self::failure();
        $capabilities = self::capabilities();
        if ( ! $capabilities || ( $replace && true !== ( $capabilities['reviewed_replacement'] ?? null ) ) ) throw new \RuntimeException( 'provider_update' );
        $properties = $inspection['desired']; $expected = $inspection['expected'];
        $nonce = bin2hex( random_bytes( 24 ) ); $proof_key = bin2hex( random_bytes( 32 ) ); $expires = time() + 90;
        $pending = array( 'nonce' => $nonce, 'expires' => $expires, 'site' => home_url( '/' ), 'provider' => self::provider(), 'plugin' => self::$adapter['slug'], 'account_id' => (int) $account['id'], 'properties_hash' => hash( 'sha256', wp_json_encode( $properties ) ), 'key' => $proof_key, 'user_id' => get_current_user_id() );
        $body = $credentials + array( 'token' => $account['token'], 'plugin' => $pending['plugin'], 'site' => $pending['site'], 'account_id' => $pending['account_id'], 'properties' => $properties, 'expected' => $expected, 'nonce' => $nonce, 'expires' => $expires, 'proof_key' => $proof_key );
        if ( $replace ) {
            $body['replace'] = true;
            $pending['replacement_hash'] = hash( 'sha256', wp_json_encode( $expected ) );
        }
        $proof_name = self::$adapter['option'] . '_proof_' . hash( 'sha256', $nonce );
        if ( ! set_transient( $proof_name, $pending, 90 ) ) throw self::failure();
        try {
            $configured = self::request( 'callback-provision', $body );
            if ( 1 !== ( $configured['version'] ?? null ) || $pending['account_id'] !== ( $configured['account_id'] ?? null ) || $nonce !== ( $configured['nonce'] ?? null ) || ! is_array( $configured['configured'] ?? null ) ) throw self::failure();
            foreach ( $properties as $name => $value ) if ( hash( 'sha256', $value ) !== ( $configured['configured'][ $name ] ?? null ) ) throw self::failure();
            $response = self::request( 'settings', $credentials + array( 'token' => $account['token'] ) );
            $verified = self::inspect_account( $account, $response );
            if ( $verified['missing'] || $verified['different'] ) throw self::failure();
            return array( $verified, $response );
        } finally { delete_transient( $proof_name ); }
    }
    /** Public for owned native regression fixtures; native post() owns capability/nonce handling. */
    public static function perform( string $operation, array $input ): void {
        if ( ! current_user_can( 'manage_options' ) ) throw self::failure();
        $state = self::state();
        if ( 'resend' === $operation ) {
            self::resend_code( $state, $input );
            return;
        }
        if ( 'disconnect' === $operation ) {
            delete_transient( self::retry_key() );
            delete_transient( self::key() . '_form' );
            if ( isset( self::$adapter['previous'] ) ) self::save( array( 'ignore_previous' => true ) );
            else delete_option( self::key() );
            delete_transient( self::review_key() );
            return;
        }
        if ( 'use_shared_contact' === $operation ) {
            if ( '1' !== ( $input['consent'] ?? '' ) ) throw self::failure();
            $contact = self::shared_contact();
            $revision = self::text( $input, 'contact_revision', 64 );
            if ( ! $contact || ! hash_equals( self::contact_revision( $contact ), $revision ) ) throw new \RuntimeException( 'shared_contact_changed' );
            $next = array( 'contact_id' => $contact['contact_id'], 'shared_contact' => true, 'consent' => time() );
            $response = self::request( 'accounts', self::credentials( $next ) );
            if ( ! hash_equals( $revision, self::contact_revision( self::shared_contact() ) ) ) throw new \RuntimeException( 'shared_contact_changed' );
            self::save( self::project_accounts( $next, $response, self::accounts( $response ) ) );
            delete_transient( self::retry_key() );
            delete_transient( self::key() . '_form' );
            delete_transient( self::review_key() );
            return;
        }
        if ( in_array( $operation, array( 'load', 'login', 'register' ), true ) ) {
            if ( '1' !== ( $input['consent'] ?? '' ) ) throw self::failure();
            if ( 'load' === $operation ) {
                $form = self::form_config( self::request( 'config' ) );
                set_transient( self::key() . '_form', $form, 15 * MINUTE_IN_SECONDS );
                return;
            }
            $email = self::text( $input, 'email' );
            if ( ! is_email( $email ) ) throw self::failure();
            $body = array( 'email' => $email );
            if ( 'register' === $operation ) {
                $form = self::saved_form();
                if ( ! $form || '1' !== ( $input['terms'] ?? '' ) ) throw self::failure();
                $body['name'] = self::text( $input, 'name', 100 );
                if ( strlen( $body['name'] ) < 3 ) throw new \RuntimeException( 'registration_name' );
                $fields = $input['fields'] ?? array();
                if ( ! is_array( $fields ) || array_diff_key( $fields, $form['fields'] ) ) throw self::failure();
                $body['fields'] = array();
                if ( isset( $form['fields']['Website'] ) ) {
                    $body['fields']['Website'] = home_url( '/' );
                }
                foreach ( $form['fields'] as $key => $field ) {
                    if ( 'Website' === $key ) continue;
                    $value = $fields[ $key ] ?? ( 'multiselect' === $field['type'] ? array() : '' );
                    if ( 'multiselect' === $field['type'] ) {
                        if ( ! is_array( $value ) || count( $value ) > 100 ) throw self::failure();
                        foreach ( $value as $choice ) if ( ! is_string( $choice ) || ! in_array( $choice, $field['options'], true ) ) throw self::failure();
                    } elseif ( ! is_string( $value ) || strlen( $value ) > 2000 || ( 'select' === $field['type'] && '' !== $value && ! in_array( $value, $field['options'], true ) ) ) throw self::failure();
                    if ( $field['required'] && ( '' === $value || array() === $value ) ) throw self::failure();
                    $body['fields'][ $key ] = is_array( $value ) ? array_map( 'sanitize_text_field', $value ) : sanitize_textarea_field( $value );
                }
                $current_form = self::form_config( self::request( 'config' ) );
                if ( ! hash_equals( hash( 'sha256', wp_json_encode( $form ) ), hash( 'sha256', wp_json_encode( $current_form ) ) ) ) throw self::failure();
            }
            self::request( $operation, $body );
            $pending = array( 'pending_email' => $email, 'consent' => time() );
            self::remember_request( $operation, $body, $pending );
            self::save( $pending );
            return;
        }
        if ( in_array( $operation, array( 'confirm', 'code_login' ), true ) ) {
            // A supplied code goes directly to confirm and never requests a replacement email.
            $email = 'code_login' === $operation ? self::text( $input, 'email' ) : ( $state['pending_email'] ?? '' );
            $consented = 'code_login' === $operation ? '1' === ( $input['consent'] ?? null ) : ! empty( $state['consent'] );
            $pin = self::text( $input, 'pin', 128 );
            if ( ! $consented || ! is_string( $email ) || ! is_email( $email ) || '' === $pin ) throw self::failure();
            $data = self::request( 'confirm', array( 'email' => $email, 'pin' => $pin ) );
            if ( true !== ( $data['confirmed'] ?? false ) ) throw self::failure();
            delete_transient( self::retry_key() );
            $next = array( 'contact_hint' => self::contact_hint( $email ), 'contact_id' => $data['contact_id'] ?? null, 'remote_token' => $data['remote_token'] ?? null, 'expires' => $data['remote_token_expires'] ?? null, 'consent' => time() );
            if ( ! is_int( $next['expires'] ) || $next['expires'] < 0 ) throw self::failure();
            $next['expires'] = min( $next['expires'] ?: time() + 30 * DAY_IN_SECONDS, time() + 30 * DAY_IN_SECONDS );
            self::credentials( $next );
            $next = self::project_accounts( $next, $data, self::accounts( $data ) );
            self::save( $next );
            delete_transient( self::review_key() );
            delete_transient( self::key() . '_form' );
            return;
        }
        if ( 'cancel_callback' === $operation ) { delete_transient( self::review_key() ); return; }
        $credentials = self::credentials( $state );
        $selected_actions = array( 'refresh_selected', 'sync_selected', 'callback_selected' );
        if ( ! in_array( $operation, array_merge( array( 'accounts', 'create', 'import', 'provision', 'confirm_callback' ), $selected_actions ), true ) ) throw self::failure();
        $on_selected = in_array( $operation, $selected_actions, true );
        if ( ! empty( self::$adapter['legacy_callbacks'] ) && in_array( $operation, array( 'provision', 'confirm_callback', 'callback_selected' ), true ) ) throw self::failure();
        $selected_id = self::selected_id( $state );
        $creation = array();
        if ( 'create' === $operation ) {
            if ( '1' !== ( $input['create_approved'] ?? '' ) ) throw self::failure();
            $creation['website'] = home_url( '/' );
            $request = self::text( $input, 'creation_request', 36 );
            if ( ! wp_is_uuid( $request, 4 ) ) throw self::failure();
            $creation['creation_request'] = $request;
        }
        $review = null;
        if ( 'confirm_callback' === $operation ) {
            $review = get_transient( self::review_key() );
            $review_id = self::text( $input, 'review_id', 48 );
            if ( ! is_array( $review ) || '' === $review_id || ! hash_equals( $review['id'], $review_id ) ||
                ! hash_equals( $review['session'], self::review_session( $credentials ) ) ) throw new \RuntimeException( 'callback_changed' );
            delete_transient( self::review_key() );
        }
        $response = self::request( 'create' === $operation ? 'account_new' : 'accounts', $credentials + $creation );
        $accounts = self::accounts( $response );
        $state = self::project_accounts( $state, $response, $accounts );
        if ( $on_selected || in_array( $operation, array( 'import', 'provision', 'confirm_callback' ), true ) ) {
            $id = $review ? (string) $review['account_id'] : ( $on_selected ? (string) $selected_id : self::text( $input, 'account_id', 12 ) );
            if ( ! ctype_digit( $id ) || ! isset( $accounts[ (int) $id ] ) ) throw self::failure();
            $account = $accounts[ (int) $id ];
            $details = self::request( 'settings', $credentials + array( 'token' => $account['token'] ) );
            $inspection = self::inspect_account( $account, $details );
            if ( ! empty( $state['shared_contact'] ) && ! hash_equals( $credentials['remote_token'], self::credentials( $state )['remote_token'] ) ) throw new \RuntimeException( 'shared_contact_changed' );
            if ( 'refresh_selected' === $operation ) {
                if ( isset( self::$adapter['callback_status'] ) ) $state['callback_status'] = ( self::$adapter['callback_status'] )();
                $state['selected_id'] = (int) $id;
                $state['selected_name'] = $account['name'];
                $state['account_details'] = self::account_details( $account, $details, $inspection );
                self::save( $state );
                return;
            }
            self::apply_account( $operation, $state, $credentials, $account, $details, $inspection, $review );
            return;
        }
        if ( 'create' === $operation ) {
            unset( $state['created_name'] );
            $created = $response['account']['id'] ?? 0;
            if ( is_int( $created ) && isset( $accounts[ $created ] ) ) $state['created_name'] = $accounts[ $created ]['name'];
        }
        self::save( $state );
    }
    public static function support_review_url( array $input ): string {
        $state = self::state();
        $result = self::request( 'support-intake', self::credentials( $state ) + array(
            'account_id' => self::selected_id( $state ),
        ) + self::support_payload( $input, self::$adapter['slug'], false ) );
        return self::modern_review_url( $result['review_url'] ?? null );
    }

    public static function post(): void {
        $input = self::connect_post( self::$adapter['action'] );
        if ( get_current_user_id() !== wp_validate_auth_cookie( '', 'logged_in' ) ||
            ( isset( self::$adapter['uses_provider'] ) && ! ( self::$adapter['uses_provider'] )() ) ) {
            wp_die( esc_html__( 'Open this connection screen in a signed-in WordPress administrator session.', 'webcam-2way-videochat' ), '', array( 'response' => 403 ) );
        }
        $message = 'success'; $operation = '';
        try {
            $operation = self::text( $input, 'operation', 30 );
            if ( 'support' === $operation ) {
                self::redirect_review( self::support_review_url( $input ) );
            }
            if ( 'import' === $operation && '1' === ( $input['configure_callback'] ?? '' ) ) $operation = 'provision';
            self::perform( $operation, $input );
        } catch ( \Throwable $error ) {
            $known = array( 'provider_update', 'callback_changed', 'shared_contact_changed', 'account_callback_conflict', 'account_in_use', 'account_busy' );
            $message = in_array( $error->getMessage(), $known, true ) ? $error->getMessage() : 'failed';
            if ( 'register' === $operation ) {
                $known = array( 'registration_name', 'registration_login', 'registration_wait' );
                $message = in_array( $error->getMessage(), $known, true ) ? $error->getMessage() : 'registration_failed';
            }
        }
        $query = array( 'connection_result' => $message, 'contact' => in_array( $operation, array( 'load', 'register' ), true ) ? 'new' : 'existing' );
        if ( 'disconnect' === $operation ) unset( $query['contact'] );
        if ( 'code_login' === $operation ) $query['email_action'] = 'code';
        if ( 'use_shared_contact' === $operation && 'success' !== $message ) $query['connect_method'] = 'updater';
        if ( 'registration_login' === $message ) $query['contact'] = 'existing';
        if ( 'support' === $operation ) $query = array( 'connect_view' => 'support', 'connection_result' => 'support_failed' );
        if ( in_array( $operation, array( 'accounts', 'create', 'use_shared_contact' ), true ) || ( 'success' !== $message && in_array( $operation, array( 'import', 'provision' ), true ) ) ) $query['accounts'] = '1';
        wp_safe_redirect( add_query_arg( $query, admin_url( self::$adapter['page'] ) ) );
        exit;
    }
    public static function register_proof(): void {
        if ( ! isset( rest_get_server()->get_routes()['/videowhisper-streaming-connect/v1/proof'] ) ) register_rest_route( 'videowhisper-streaming-connect/v1', '/proof', array( 'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'proof' ) ) );
    }
    public static function proof( \WP_REST_Request $request ) {
        $data = $request->get_json_params();
        $deny = new \WP_Error( 'vwconf_callback_proof', __( 'Callback website proof rejected.', 'webcam-2way-videochat' ), array( 'status' => 403 ) );
        if ( strlen($request->get_body()) > 8192 || ! is_array($data) || 1 !== ($data['version'] ?? null) || ! is_string($data['nonce'] ?? null) || ! preg_match('/\A[a-f0-9]{48}\z/', $data['nonce']) ) return $deny;
        $pending = get_transient( self::$adapter['option'] . '_proof_' . hash('sha256', $data['nonce']) );
        if ( ! is_array($pending) || ! user_can($pending['user_id'] ?? 0, 'manage_options') || ! is_int($data['expires'] ?? null) || $data['expires'] < time() || $data['expires'] > time() + 120 ) return $deny;
        foreach (array('nonce','expires','site','provider','plugin','account_id','properties_hash') as $field) if (($data[$field] ?? null) !== ($pending[$field] ?? null)) return $deny;
        if ($pending['site'] !== home_url('/') || $pending['provider'] !== self::provider() || $pending['plugin'] !== self::$adapter['slug']) return $deny;
        if ( ( $data['replacement_hash'] ?? null ) !== ( $pending['replacement_hash'] ?? null ) ) return $deny;
        $text = implode("\n", array('vws-streaming-callback-v1',$data['nonce'],$data['expires'],$data['site'],$data['provider'],$data['plugin'],$data['account_id'],$data['properties_hash']));
        if ( isset( $pending['replacement_hash'] ) ) $text .= "\n" . $pending['replacement_hash'];
        return new \WP_REST_Response(array('proof'=>hash_hmac('sha256',$text,$pending['key'])),200,array('Cache-Control'=>'private, no-store'));
    }
    private static function form( string $operation ): void {
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The shared form renderer escapes each attribute.
        echo self::form_start( self::$adapter['action'], $operation, self::$adapter['action'] );
    }
    private static function consent(): void {
        echo '<p><label><input type="checkbox" name="consent" value="1" required> ' . esc_html__( 'I agree to send this website and plugin identifier, my contact details and selected registration answers to VideoWhisper CRM for account setup and support.', 'webcam-2way-videochat' ) . '</label></p>';
    }
    private static function render_callback_review( array $state ): void {
        $review = get_transient( self::review_key() );
        try { $credentials = self::credentials( $state ); }
        catch ( \Throwable $error ) { return; }
        if ( ! is_array( $review ) || ! hash_equals( $review['session'], self::review_session( $credentials ) ) ) return;
        echo '<div class="vws-connect-card" id="vws-callback-review"><h3>' . esc_html__( 'Review callback changes', 'webcam-2way-videochat' ) . '</h3>';
        /* translators: %s: streaming account name. */
        echo '<p>' . esc_html( sprintf( __( 'Streaming account: %s', 'webcam-2way-videochat' ), $review['account_name'] ) ) . '</p>';
        echo '<p>' . esc_html__( 'Replacing a callback can interrupt applications that use the previous address. Confirm this streaming account is ready to use with this installation.', 'webcam-2way-videochat' ) . '</p><dl>';
        foreach ( array_merge( $review['different'], $review['missing'] ) as $property ) {
            $host = $review['hosts'][ $property ] ?? '';
            if ( $host ) {
                /* translators: %s: hostname of the provider account's current callback. */
                $current = sprintf( __( 'Currently configured on %s', 'webcam-2way-videochat' ), $host );
            } else {
                $current = in_array( $property, $review['missing'], true ) ? __( 'Currently empty', 'webcam-2way-videochat' ) : __( 'A different address is configured', 'webcam-2way-videochat' );
            }
            echo '<dt><strong>' . esc_html( $property ) . '</strong></dt><dd>' . esc_html( $current ) . '<br>' . esc_html__( 'Proposed callback', 'webcam-2way-videochat' ) . ' <code>' . esc_html( $review['desired'][ $property ] ) . '</code></dd>';
        }
        echo '</dl>';
        if ( $review['available'] ) {
            self::form( 'confirm_callback' );
            echo '<input type="hidden" name="review_id" value="' . esc_attr( $review['id'] ) . '"><p><button class="button button-primary">' . esc_html__( 'Confirm and replace callback', 'webcam-2way-videochat' ) . '</button></p></form>';
        } else {
            echo '<p>' . esc_html__( 'The provider needs an update before this change can be confirmed here. Contact support to review the callback on your account.', 'webcam-2way-videochat' ) . '</p>';
        }
        self::form( 'cancel_callback' );
        echo '<button class="button">' . esc_html__( 'Dismiss callback review', 'webcam-2way-videochat' ) . '</button></form></div>';
    }
    private static function render_selected_account( array $state ): void {
        $details = is_array( $state['account_details'] ?? null ) ? $state['account_details'] : array();
        self::service_panel( $state );
        $limits = array(
            'bitrate' => __( 'Video bitrate limit (kbps)', 'webcam-2way-videochat' ),
            'audioBitrate' => __( 'Audio bitrate limit (kbps)', 'webcam-2way-videochat' ),
            'width' => __( 'Maximum video width', 'webcam-2way-videochat' ),
            'height' => __( 'Maximum video height', 'webcam-2way-videochat' ),
            'frameRate' => __( 'Maximum frame rate', 'webcam-2way-videochat' ),
            'connections' => __( 'Maximum connections', 'webcam-2way-videochat' ),
            'totalBitrate' => __( 'Total bitrate limit (kbps)', 'webcam-2way-videochat' ),
        );
        echo '<div class="vws-connect-card"><h3>' . esc_html__( 'Connected streaming account', 'webcam-2way-videochat' ) . '</h3><dl class="vws-connect-detail">';
        echo '<dt>' . esc_html__( 'Account name', 'webcam-2way-videochat' ) . '</dt><dd><strong>' . esc_html( $state['selected_name'] ) . '</strong></dd>';
        echo '<dt>' . esc_html__( 'Streaming plan', 'webcam-2way-videochat' ) . '</dt><dd>' . esc_html( ( $details['plan_name'] ?? '' ) ?: __( 'Refresh account details to retrieve the current plan.', 'webcam-2way-videochat' ) ) . '</dd>';
        foreach ( $limits as $key => $label ) {
            if ( isset( $details['limits'][ $key ] ) && is_numeric( $details['limits'][ $key ] ) ) {
                $number = (float) $details['limits'][ $key ];
                echo '<dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( number_format_i18n( $number, floor( $number ) === $number ? 0 : 2 ) ) . '</dd>';
            }
        }
        foreach ( call_user_func( self::$adapter['properties'] ) as $key => $url ) {
            $status = __( 'Refresh account details to check the provider callback.', 'webcam-2way-videochat' );
            if ( $details ) {
                $status = __( 'Configured for this site', 'webcam-2way-videochat' );
                if ( in_array( $key, $details['missing'], true ) ) $status = __( 'Callback setup required', 'webcam-2way-videochat' );
                elseif ( in_array( $key, $details['different'], true ) ) {
                    $host = $details['hosts'][ $key ] ?? '';
                    /* translators: %s: hostname of the currently configured callback. */
                    $status = $host ? sprintf( __( 'A different callback is configured on %s', 'webcam-2way-videochat' ), $host ) : __( 'A different callback is configured', 'webcam-2way-videochat' );
                }
            }
            echo '<dt>' . esc_html( $key ) . '</dt><dd>' . esc_html( $status ) . '<br><code>' . esc_html( $url ) . '</code></dd>';
        }
        if ( ! empty( $details['refreshed'] ) ) echo '<dt>' . esc_html__( 'Last refreshed', 'webcam-2way-videochat' ) . '</dt><dd>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $details['refreshed'] ) ) . '</dd>';
        echo '</dl><div class="vws-connect-actions">';
        $actions = array(
            'refresh_selected' => __( 'Refresh account details', 'webcam-2way-videochat' ),
            'sync_selected' => __( 'Sync streaming settings', 'webcam-2way-videochat' ),
            'callback_selected' => __( 'Review or configure callback', 'webcam-2way-videochat' ),
        );
        if ( ! empty( self::$adapter['legacy_callbacks'] ) ) unset( $actions['callback_selected'] );
        foreach ( $actions as $operation => $label ) {
            self::form( $operation );
            echo '<button class="button">' . esc_html( $label ) . '</button></form>';
        }
        echo '</div><p><a href="' . esc_url( add_query_arg( 'accounts', '1', admin_url( self::$adapter['page'] ) ) ) . '">' . esc_html__( 'Switch or create an account', 'webcam-2way-videochat' ) . '</a></p></div>';
    }
    private static function updater_panel( array $contact ): void {
        echo '<div class="vws-connect-card">';
        if ( $contact ) {
            echo '<h3>' . esc_html__( 'Use the connected Updater contact', 'webcam-2way-videochat' ) . '</h3>';
            echo '<p>' . esc_html( $contact['contact_hint'] ?: __( 'Verified contact', 'webcam-2way-videochat' ) ) . ' ' . esc_html( $contact['account_name'] ) . '</p>';
            echo '<p>' . esc_html__( 'Choose the streaming account separately. You can switch accounts later without signing in again while your contact session is valid.', 'webcam-2way-videochat' ) . '</p>';
            self::form( 'use_shared_contact' );
            echo '<input type="hidden" name="contact_revision" value="' . esc_attr( self::contact_revision( $contact ) ) . '">';
            echo '<p><label><input type="checkbox" name="consent" value="1" required> ' . esc_html__( 'Use this contact to send the site URL and plugin identity to VideoWhisper and load my accounts.', 'webcam-2way-videochat' ) . '</label></p>';
            echo '<button class="button button-primary">' . esc_html__( 'Use this contact', 'webcam-2way-videochat' ) . '</button></form>';
        } else {
            echo '<h3>' . esc_html__( 'Set up VideoWhisper Updater', 'webcam-2way-videochat' ) . '</h3>';
            echo '<p>' . esc_html__( 'You can use Email without installing anything else. To reuse a verified contact across plugins, install and activate VideoWhisper Updater, open its Connect tab and verify your email. Then return here.', 'webcam-2way-videochat' ) . '</p>';
            self::updater_link();
        }
        echo '</div>';
    }

    private static function updater_link(): void {
        if ( class_exists( 'VW_Updater_Settings' ) ) {
            echo '<a class="button" href="' . esc_url( admin_url( 'index.php?page=vw-updater&tab=connect' ) ) . '">' . esc_html__( 'Open Updater settings', 'webcam-2way-videochat' ) . '</a>';
        } else {
            echo '<a class="button" href="https://consult.videowhisper.com/downloads/">' . esc_html__( 'Get VideoWhisper Updater', 'webcam-2way-videochat' ) . '</a>';
        }
    }

    private static function service_info( $raw ): array {
        if ( ! is_array( $raw ) ) return array();
        $due = $raw['due_at'] ?? $raw['expires_at'] ?? 0;
        return array(
            'state' => self::label( $raw['state'] ?? '' ),
            'due' => is_int( $due ) && $due > 0 && $due < 253402300800 ? $due : 0,
        );
    }

    private static function service_panel( array $state ): void {
        $details = $state['account_details'] ?? array();
        $service = $details['service'] ?? array();
        $saved = get_option( 'vws_crm_client_webcam_2way_videochat', array() );
        if ( ! empty( $details['binding'] ) && ( $saved['fingerprint'] ?? null ) === $details['binding'] &&
            ( $saved['checked'] ?? 0 ) > ( $details['refreshed'] ?? 0 ) && ! empty( $saved['status'] ) ) {
            $service = self::service_info( $saved['status'] );
        }
        $labels = array(
            'active' => __( 'Service active', 'webcam-2way-videochat' ),
            'warning' => __( 'Service deadline approaching. Check renewal options before the deadline.', 'webcam-2way-videochat' ),
            'paused' => __( 'Service paused. Check the account before trying to publish.', 'webcam-2way-videochat' ),
            'trial_ended' => __( 'Trial ended. Refresh the account and sync the current plan.', 'webcam-2way-videochat' ),
            'verification_required' => __( 'Verify your website before publishing.', 'webcam-2way-videochat' ),
            'legacy' => __( 'Existing account without a trial deadline', 'webcam-2way-videochat' ),
            'plan_changed' => __( 'Plan changed. Sync streaming settings to apply the new limits.', 'webcam-2way-videochat' ),
        );
        $phase = $service['state'] ?? '';
        $due = $service['due'] ?? 0;
        $over = $due && $due <= time() && in_array( $phase, array( 'active', 'warning', 'verification_required' ), true );
        $message = $over ? __( 'The last reported deadline has passed. Refresh the account before going live.', 'webcam-2way-videochat' ) : ( $labels[ $phase ] ?? __( 'Refresh account details to check service availability.', 'webcam-2way-videochat' ) );
        echo '<div class="vws-connect-steps"><strong class="' . esc_attr( $over || ! in_array( $phase, array( 'active', 'legacy' ), true ) ? 'vws-connect-expired' : '' ) . '">' . esc_html( $message ) . '</strong>';
        if ( $due ) echo '<p>' . esc_html__( 'Service deadline', 'webcam-2way-videochat' ) . ' · ' . esc_html( wp_date( 'M j, Y H:i T', (int) $due ) ) . '</p>';
        if ( ! empty( $state['callback_status'] ) && 'confirmed' !== $state['callback_status'] ) {
            echo '<p>' . esc_html__( 'Some streaming callbacks still need review. Check the callback panel and sync again.', 'webcam-2way-videochat' ) . '</p>';
        }
        echo '<p>' . esc_html__( 'Refresh checks the provider without replacing your local settings. Sync imports the latest settings for this account.', 'webcam-2way-videochat' ) . '</p>';
        self::status_link();
        echo ' <a class="button" href="' . esc_url( add_query_arg( 'connect_view', 'setup', admin_url( self::$adapter['page'] ) ) ) . '">' . esc_html__( 'First live test', 'webcam-2way-videochat' ) . '</a></div>';
    }

    private static function status_link(): void {
        $path = empty( self::$adapter['legacy_callbacks'] ) ? 'edit.php?post_type=vwconf_meeting&page=' : 'admin.php?page=';
        echo '<a class="button" href="' . esc_url( admin_url( $path . 'vws-crm-' . self::$adapter['slug'] ) ) . '">' . esc_html__( 'Service status and domain verification', 'webcam-2way-videochat' ) . '</a>';
    }

    private static function secondary_panel( string $view, array $state, string $base ): void {
        if ( 'support' === $view ) {
            self::render_support();
            return;
        }
        echo '<div class="vws-connect-card">';
        if ( 'downloads' === $view ) {
            echo '<h3>' . esc_html__( 'Downloads', 'webcam-2way-videochat' ) . '</h3><p>' . esc_html__( 'Use Updater to check the plugins included with your plan. Streaming settings are managed under Account.', 'webcam-2way-videochat' ) . '</p>';
            self::updater_link();
        } elseif ( 'bonus' === $view ) {
            echo '<h3>' . esc_html__( 'Check for an optional plan bonus', 'webcam-2way-videochat' ) . '</h3><p>' . esc_html__( 'If you also use a participating plugin such as Picture Gallery, connect it with the same contact on this site. Check its Bonus tab and review the target account, duration and return plan before approving an offer. If several accounts use this domain, choose the one you want to test. Contact support if it is missing. A bonus is never applied automatically.', 'webcam-2way-videochat' ) . '</p>';
            echo '<p>' . esc_html__( 'After activation or expiry, return to Account and sync streaming settings to pick up the current plan limits.', 'webcam-2way-videochat' ) . '</p>';
        } else {
            echo '<h3><span class="dashicons dashicons-video-alt2" aria-hidden="true"></span> ' . esc_html__( 'First live test', 'webcam-2way-videochat' ) . '</h3><ol>';
            echo '<li><a href="' . esc_url( $base ) . '">' . esc_html__( 'Select your account and check the streaming callbacks.', 'webcam-2way-videochat' ) . '</a></li>';
            if ( self::selected_id( $state ) ) {
                echo '<li>'; self::status_link(); echo '</li>';
            }
            echo '<li>' . esc_html( is_ssl() ? __( 'HTTPS detected. Allow camera and microphone access when prompted.', 'webcam-2way-videochat' ) : __( 'Use an HTTPS site for camera and microphone access. Localhost is suitable for development.', 'webcam-2way-videochat' ) ) . '</li>';
            echo '<li>' . esc_html__( 'Create a two-way room. Start the call and join with a second authorized user in another browser. Check both cameras.', 'webcam-2way-videochat' ) . '</li></ol>';
            echo '<a class="button button-primary" href="' . esc_url( add_query_arg( 'tab', 'setup', $base ) ) . '">' . esc_html__( 'Open the setup checklist', 'webcam-2way-videochat' ) . '</a>';
            echo '<p>' . esc_html__( 'Check that the second browser receives moving video and audio. If it fails, check site verification, permissions and the selected server before retrying.', 'webcam-2way-videochat' ) . '</p>';
        }
        echo '</div>';
    }
    private static function render_support(): void {
        echo '<div class="vws-connect-card"><h3>' . esc_html__( 'Request setup or account support', 'webcam-2way-videochat' ) . '</h3>';
        self::form( 'support' );
        self::support_fields( self::$adapter['slug'], false );
        echo '</div>';
    }

    /** Scope the short-lived retry to the consenting admin, site, product and pending request. */
    private static function retry_key(): string {
        return 'vw_code_webcam-2way-videochat_' . get_current_blog_id() . '_' . get_current_user_id();
    }

    private static function remember_request( string $operation, array $body, array &$pending ): void {
        $pending['request_id'] = wp_generate_uuid4();
        set_transient(
            self::retry_key(),
            array(
                'id'     => $pending['request_id'],
                'email'  => $body['email'],
                'route'  => $operation,
                'name'   => 'register' === $operation ? $body['name'] : '',
                'last'   => time(),
                'until'  => time() + 15 * MINUTE_IN_SECONDS,
            ),
            15 * MINUTE_IN_SECONDS
        );
    }

    private static function pending_request( array $pending ): array {
        $retry = get_transient( self::retry_key() );
        if ( empty( $pending['consent'] ) || empty( $pending['request_id'] ) || ! is_array( $retry ) ||
            $pending['request_id'] !== ( $retry['id'] ?? '' ) || empty( $retry['email'] ) ||
            $retry['email'] !== ( $pending['pending_email'] ?? '' ) || ! is_email( $retry['email'] ) ||
            ! in_array( $retry['route'] ?? '', array( 'register', 'login' ), true ) || ( $retry['until'] ?? 0 ) <= time() ) {
            return array();
        }
        return $retry;
    }

    private static function resend_code( array $pending, array $input ): void {
        $retry = self::pending_request( $pending );
        if ( ! $retry || $retry['id'] !== ( $input['request_id'] ?? '' ) ) {
            return;
        }
        if ( $retry['last'] + MINUTE_IN_SECONDS > time() ) {
            $retry['result'] = 'wait';
        } else {
            $retry['last'] = time();
            $retry['result'] = 'failed';
            if ( ! set_transient( self::retry_key(), $retry, $retry['until'] - time() ) ) {
                return;
            }
            $body = array( 'email' => $retry['email'] );
            if ( 'register' === $retry['route'] ) {
                $body['name'] = $retry['name'];
            }
            try {
                self::request( $retry['route'], $body );
                $retry['result'] = 'sent';
            } catch ( \Throwable $error ) {
                // Leave the code form usable and never display provider errors containing contact details.
                return;
            }
        }
        set_transient( self::retry_key(), $retry, max( 1, $retry['until'] - time() ) );
    }

    private static function resend_form( array $pending, array $adapter = array() ): void {
        $retry = self::pending_request( $pending );
        if ( ! $retry ) {
            echo '<p>' . esc_html__( 'To request a new email, start again with your address.', 'webcam-2way-videochat' ) . '</p>';
            return;
        }
        $messages = array(
            'wait'   => __( 'Please wait a full minute between requests, then try again.', 'webcam-2way-videochat' ),
            'failed' => __( 'We could not confirm delivery. Check your inbox or try again in a minute.', 'webcam-2way-videochat' ),
            'sent'   => __( 'Another email was requested. Use the code from the latest message.', 'webcam-2way-videochat' ),
        );
        if ( isset( $retry['result'] ) ) {
            echo '<p role="status">' . esc_html( $messages[ $retry['result'] ] ) . '</p>';
            unset( $retry['result'] );
            set_transient( self::retry_key(), $retry, max( 1, $retry['until'] - time() ) );
        }
        self::form( 'resend' );
        echo '<input type="hidden" name="request_id" value="' . esc_attr( $retry['id'] ) . '">';
        echo '<p><button class="button button-secondary" type="submit">' . esc_html__( 'Resend code', 'webcam-2way-videochat' ) . '</button> ' . esc_html__( 'Available once a minute for 15 minutes.', 'webcam-2way-videochat' ) . '</p></form>';
    }

    public static function render(): void {
        if ( ! current_user_can( 'manage_options' ) ) return;
        $state = self::state();
        echo '<section class="vws-streaming-connect vws-connect-shell"><h2>' . esc_html__( 'Connect to VideoWhisper', 'webcam-2way-videochat' ) . '</h2><p>' . esc_html__( 'Connecting is free and optional. For live video, enter your own compatible server settings or connect to import settings from a VideoWhisper account.', 'webcam-2way-videochat' ) . '</p>';
        echo '<details><summary>' . esc_html__( 'What does a free connection include?', 'webcam-2way-videochat' ) . '</summary><p>' . esc_html__( 'Get help with your site and find earlier support requests. Connecting does not unlock plugin features or buy a plan.', 'webcam-2way-videochat' ) . '</p><p>' . esc_html__( 'Where available, you can separately choose a free streaming trial or free relay hosting for managing multiple sites. Check the service limits and duration before signing up. Premium tools for AI-assisted WordPress management, optimization and security are separate products.', 'webcam-2way-videochat' ) . '</p></details>';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only allowlisted status message, no state change.
        $result = isset( $_GET['connection_result'] ) && is_string( $_GET['connection_result'] ) ? sanitize_key( wp_unslash( $_GET['connection_result'] ) ) : '';
        $registration_errors = array(
            'registration_name'   => __( 'Choose a different contact name with at least three characters. Use your own name and avoid reserved names such as Admin.', 'webcam-2way-videochat' ),
            'registration_login'  => __( 'This email is already registered. Request a login code under Existing contact.', 'webcam-2way-videochat' ),
            'registration_wait'   => __( 'Too many registration attempts. Wait before trying again. If a code has arrived, use the existing contact form.', 'webcam-2way-videochat' ),
            'registration_failed' => __( 'Registration could not be confirmed. Check your email address and the required fields. If a code has arrived, use the existing contact form.', 'webcam-2way-videochat' ),
        );
        if ( isset( $registration_errors[ $result ] ) ) echo '<div class="notice notice-error inline" role="alert"><p>' . esc_html( $registration_errors[ $result ] ) . '</p></div>';
        if ( 'provider_update' === $result ) echo '<div class="notice notice-warning inline"><p><strong>' . esc_html( self::$adapter['name'] ?? self::$adapter['slug'] ) . ': </strong>' . esc_html__( 'This provider needs the safe callback provisioning update. No callback or manual setting was changed. Use manual setup or ask the provider to enable the atomic callback API.', 'webcam-2way-videochat' ) . '</p></div>';
        if ( 'failed' === $result ) echo '<div class="notice notice-error inline"><p><strong>' . esc_html( self::$adapter['name'] ?? self::$adapter['slug'] ) . ': </strong>' . esc_html__( 'The request failed. Check the email code, selected account and provider availability. If you were configuring a callback, start a new review to verify the current value. Existing streaming settings were retained.', 'webcam-2way-videochat' ) . '</p></div>';
        if ( 'support_failed' === $result ) echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The support draft could not be prepared. Check the connection and try again.', 'webcam-2way-videochat' ) . '</p></div>';
        if ( 'callback_changed' === $result ) echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The callback review expired or the account changed. Select the account again to review its current callback.', 'webcam-2way-videochat' ) . '</p></div>';
        if ( 'shared_contact_changed' === $result ) echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The shared contact changed or expired. Refresh the Updater connection and choose the contact again.', 'webcam-2way-videochat' ) . '</p></div>';
        if ( 'account_callback_conflict' === $result ) echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'This account has a login callback for another plugin or site. Choose a separate account for this plugin.', 'webcam-2way-videochat' ) . '</p></div>';
        if ( 'account_in_use' === $result ) echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Another active streaming plugin already uses this account. Choose a different account.', 'webcam-2way-videochat' ) . '</p></div>';
        if ( 'account_busy' === $result ) echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Another streaming account change is in progress. Try again shortly.', 'webcam-2way-videochat' ) . '</p></div>';
        $shared = self::shared_contact();
        $shared_active = ! empty( $state['shared_contact'] ) && $shared && $shared['contact_id'] === ( $state['contact_id'] ?? null );
        $base = admin_url( self::$adapter['page'] );
        if ( ! isset( $state['pending_email'] ) && ! isset( $state['remote_token'] ) && ! $shared_active ) {
            if ( ! empty( $state['shared_contact'] ) ) echo '<p role="alert">' . esc_html__( 'The Updater contact changed or expired. Confirm the new contact or use email. Your imported streaming settings are retained.', 'webcam-2way-videochat' ) . '</p>';
            $method = self::connect_query( 'connect_method' );
            if ( ! in_array( $method, array( 'email', 'updater' ), true ) ) {
                $method = $shared && ! self::connect_query( 'contact' ) && ! self::saved_form() ? 'updater' : 'email';
            }
            self::navigation( $base, 'connect_method', $method, __( 'Connection method', 'webcam-2way-videochat' ), array(
                'email' => __( 'Email', 'webcam-2way-videochat' ), 'updater' => __( 'Updater', 'webcam-2way-videochat' ),
            ) );
            if ( 'updater' === $method ) {
                self::updater_panel( $shared );
                self::policy_links( self::$adapter['slug'] );
                echo '</section>';
                return;
            }
        }
        if ( isset( $state['pending_email'] ) ) {
            echo '<div class="vws-connect-card"><h3>' . esc_html__( 'Confirm your email', 'webcam-2way-videochat' ) . '</h3>';
            self::form( 'confirm' );
            echo '<p>' . esc_html__( 'Allow a minute or two for delivery. Check your spam or junk folder and use the latest code. Confirmation may finish creating the account requested during registration.', 'webcam-2way-videochat' ) . '</p><table class="form-table" role="presentation"><tbody><tr><th scope="row"><label for="vws-connect-pin">' . esc_html__( 'Email confirmation or login code', 'webcam-2way-videochat' ) . '</label></th><td><input id="vws-connect-pin" name="pin" type="password" autocomplete="one-time-code" maxlength="128" required></td></tr></tbody></table><button class="button button-primary">' . esc_html__( 'Confirm email and finish account setup', 'webcam-2way-videochat' ) . '</button></form></div>';
            self::resend_form( $state );
        } elseif ( isset( $state['remote_token'] ) || $shared_active ) {
            if ( ! $shared_active && ( ! is_int( $state['expires'] ?? null ) || ( 0 !== $state['expires'] && $state['expires'] <= time() ) ) ) echo '<div class="notice notice-warning inline"><p><strong>' . esc_html( self::$adapter['name'] ?? self::$adapter['slug'] ) . ': </strong>' . esc_html__( 'This CRM login session expired. Disconnect it below, then request a new email code. Imported manual settings continue to work.', 'webcam-2way-videochat' ) . '</p></div>';
            $tabs = array(
                'account' => __( 'Account', 'webcam-2way-videochat' ),
                'setup' => __( 'First live test', 'webcam-2way-videochat' ),
                'support' => __( 'Support', 'webcam-2way-videochat' ),
                'bonus' => __( 'Bonus', 'webcam-2way-videochat' ),
                'downloads' => __( 'Downloads', 'webcam-2way-videochat' ),
            );
            $view = self::connect_query( 'connect_view' );
            if ( ! isset( $tabs[ $view ] ) ) $view = 'account';
            self::navigation( $base, 'connect_view', $view, __( 'VideoWhisper connection', 'webcam-2way-videochat' ), $tabs );
            if ( 'account' !== $view ) {
                self::secondary_panel( $view, $state, $base );
                self::policy_links( self::$adapter['slug'] );
                echo '</section>';
                return;
            }
            $hint = $shared_active ? $shared['contact_hint'] : ( $state['contact_hint'] ?? '' );
            echo '<p><strong>' . esc_html( $shared_active ? __( 'Updater contact', 'webcam-2way-videochat' ) : __( 'Email contact', 'webcam-2way-videochat' ) ) . '</strong> ' . esc_html( $hint ?: __( 'Connected before contact labels were available.', 'webcam-2way-videochat' ) ) . '</p>';
            self::render_callback_review( $state );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This flag only changes the rendered panel.
            $picker = isset( $_GET['accounts'] ) && '1' === $_GET['accounts'];
            $has_selection = ! empty( $state['selected_name'] ) && self::selected_id( $state );
            if ( $has_selection && ! $picker ) {
                self::render_selected_account( $state );
            } else {
            if ( $has_selection ) echo '<p><a href="' . esc_url( admin_url( self::$adapter['page'] ) ) . '">' . esc_html__( 'Back to connected account', 'webcam-2way-videochat' ) . '</a></p>';
            echo '<p>' . esc_html__( 'Choose one account for this plugin. Importing updates its streaming settings and checks the site callbacks. Use a separate account for each streaming plugin so that sign-in reaches the right room.', 'webcam-2way-videochat' ) . '</p>';
            echo '<div class="vws-connect-card"><h3>' . esc_html__( 'Your streaming accounts', 'webcam-2way-videochat' ) . '</h3><table class="widefat striped vws-connect-accounts"><thead><tr><th scope="col">' . esc_html__( 'Streaming account', 'webcam-2way-videochat' ) . '</th><th scope="col">' . esc_html__( 'Setup', 'webcam-2way-videochat' ) . '</th></tr></thead><tbody>';
            $host = self::site_host( home_url( '/' ) );
            foreach ( self::sorted_accounts( $state ) as $id => $name ) {
                $match = self::site_account( $state, (int) $id, $name, $host );
                echo '<tr class="' . esc_attr( $match ? 'vws-connect-site-account' : '' ) . '"><td><strong>' . esc_html( $name ) . '</strong>';
                if ( $match ) echo ' <span class="vws-connect-site-label">' . esc_html__( 'Related to this site', 'webcam-2way-videochat' ) . '</span>';
                if ( self::selected_id( $state ) === (int) $id ) echo ' <span class="vws-connect-site-label">' . esc_html__( 'Current account for this plugin', 'webcam-2way-videochat' ) . '</span>';
                elseif ( ( $state['updater_account_id'] ?? null ) === (int) $id ) echo ' <span class="vws-connect-site-label">' . esc_html__( 'Updater account', 'webcam-2way-videochat' ) . '</span>';
                if ( ! empty( $state['plans'][ $id ] ) ) echo '<br>' . esc_html( $state['plans'][ $id ] );
                if ( ! empty( $state['in_use'][ $id ] ) ) {
                    echo '</td><td>' . esc_html__( 'Used by another active streaming plugin. Select a different account or create one below if available.', 'webcam-2way-videochat' ) . '</td></tr>';
                    continue;
                }
                echo '</td><td>'; self::form( 'import' );
                echo '<input type="hidden" name="account_id" value="' . absint( $id ) . '"><p class="vws-connect-actions"><button class="button">' . esc_html__( 'Use this account', 'webcam-2way-videochat' ) . '</button>';
                if ( empty( self::$adapter['legacy_callbacks'] ) ) echo '<button class="button button-primary" name="configure_callback" value="1">' . esc_html__( 'Use account and configure callback', 'webcam-2way-videochat' ) . '</button>';
                echo '</p></form></td></tr>';
            }
            echo '</tbody></table>'; self::form( 'accounts' ); echo '<p><button class="button">' . esc_html__( 'Refresh account list', 'webcam-2way-videochat' ) . '</button></p></form>';
            if ( self::quota_summary( $state ) ) {
                if ( ! empty( $state['suggested_account_name'] ) ) {
                    echo '<p><strong>' . esc_html__( 'Suggested by the provider', 'webcam-2way-videochat' ) . '</strong> <code>' . esc_html( $state['suggested_account_name'] ) . '</code></p>';
                }
                echo '<p>' . esc_html__( 'The provider checks availability when you create the account. It uses your site domain first, then adds the plugin name and a number if needed.', 'webcam-2way-videochat' ) . '</p>';
                if ( isset( $state['created_name'] ) ) {
                    /* translators: %s: account name returned after an account creation request. */
                    echo '<p>' . esc_html( sprintf( __( 'Account returned by the provider: %s', 'webcam-2way-videochat' ), $state['created_name'] ) ) . '</p>';
                }
                self::form( 'create' );
                echo '<input type="hidden" name="creation_request" value="' . esc_attr( wp_generate_uuid4() ) . '">';
                echo '<p><label><input type="checkbox" name="create_approved" value="1" required> ' . esc_html__( 'Create a testing account for this website under the provider’s current account terms and quota. This may send an account email. Existing domain accounts are not replaced.', 'webcam-2way-videochat' ) . '</label></p><button class="button">' . esc_html__( 'Create testing account', 'webcam-2way-videochat' ) . '</button></form>';
            } else {
                echo '<p>' . esc_html__( 'The provider is not offering another testing account for this contact right now.', 'webcam-2way-videochat' ) . '</p>';
            }
            echo '</div>';
            }
        } else {
            $selected = self::email_navigation( $base ); echo '<div class="vws-connect-card">';
            if ( 'existing' === $selected ) {
                $operation = self::code_navigation( $base );
                self::form( $operation );
                self::contact_inputs( self::$adapter['slug'], false, 'code_login' === $operation );
                self::consent();
                echo '<button class="button button-primary">' . esc_html( 'login' === $operation ? __( 'Email a login code', 'webcam-2way-videochat' ) : __( 'Connect with this code', 'webcam-2way-videochat' ) ) . '</button></form>';
            } else {
                echo '<h3>' . esc_html__( 'New contact', 'webcam-2way-videochat' ) . '</h3>'; $form = self::saved_form();
                if ( ! $form ) {
                    echo '<p>' . esc_html__( 'Load the questions first. Registering and confirming your email can create a Free Trial streaming account, subject to availability. No purchase is required.', 'webcam-2way-videochat' ) . '</p>';
                    self::form( 'load' ); self::consent(); echo '<button class="button button-primary">' . esc_html__( 'Load registration form', 'webcam-2way-videochat' ) . '</button></form>';
                } else {
                    echo '<h4>' . esc_html( $form['name'] ) . '</h4><p>' . esc_html( $form['instructions'] ) . '</p>'; self::form( 'register' ); self::contact_inputs( self::$adapter['slug'],  true );
                    echo '<table class="form-table" role="presentation"><tbody>';
                    foreach ( $form['fields'] as $name => $field ) {
                        $id = self::$adapter['slug'] . '-field-' . substr( hash( 'sha256', $name ), 0, 12 );
                        if ( 'Website' === $name ) { echo '<tr><th scope="row">' . esc_html__( 'Website', 'webcam-2way-videochat' ) . '</th><td><code>' . esc_html( home_url( '/' ) ) . '</code></td></tr>'; continue; }
                        if ( 'multiselect' === $field['type'] ) {
                            echo '<tr><th scope="row" id="' . esc_attr( $id ) . '">' . esc_html( $name ) . '</th><td><fieldset class="vws-connect-choices" aria-labelledby="' . esc_attr( $id ) . '">';
                            foreach ( $field['options'] as $option ) {
                                echo '<label><input type="checkbox" name="fields[' . esc_attr( $name ) . '][]" value="' . esc_attr( $option ) . '"> ' . esc_html( $option ) . '</label>';
                            }
                            if ( $field['required'] ) echo '<p class="description">' . esc_html__( 'Select at least one option.', 'webcam-2way-videochat' ) . '</p>';
                            if ( $field['instructions'] ) echo '<p class="description">' . esc_html( $field['instructions'] ) . '</p>';
                            echo '</fieldset></td></tr>';
                            continue;
                        }
                        echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $name ) . '</label></th><td>';
                        if ( 'select' === $field['type'] ) {
                            echo '<select id="' . esc_attr( $id ) . '" name="fields[' . esc_attr( $name ) . ']"' . ( $field['required'] ? ' required' : '' ) . ( $field['instructions'] ? ' aria-describedby="' . esc_attr( $id . '-help' ) . '"' : '' ) . '>';
                            echo '<option value="">' . esc_html__( 'Select an option', 'webcam-2way-videochat' ) . '</option>';
                            foreach ( $field['options'] as $option ) echo '<option value="' . esc_attr( $option ) . '">' . esc_html( $option ) . '</option>';
                            echo '</select>';
                        } elseif ( 'textarea' === $field['type'] ) echo '<textarea id="' . esc_attr( $id ) . '" name="fields[' . esc_attr( $name ) . ']" maxlength="2000"' . ( $field['instructions'] ? ' aria-describedby="' . esc_attr( $id . '-help' ) . '"' : '' ) . '></textarea>';
                        else echo '<input id="' . esc_attr( $id ) . '" name="fields[' . esc_attr( $name ) . ']" type="' . ( 'toggle' === $field['type'] ? 'checkbox' : 'text' ) . '" ' . ( 'toggle' === $field['type'] ? 'value="1"' : '' ) . ' maxlength="2000"' . ( $field['instructions'] ? ' aria-describedby="' . esc_attr( $id . '-help' ) . '"' : '' ) . '>';
                        if ( $field['instructions'] ) echo '<p class="description" id="' . esc_attr( $id . '-help' ) . '">' . esc_html( $field['instructions'] ) . '</p>';
                        echo '</td></tr>';
                    }
                    echo '</tbody></table>'; self::consent();
                    echo '<p>' . esc_html( $form['terms'] ?? '' ) . '</p><p><label><input type="checkbox" name="terms" value="1" required> ' . esc_html__( 'I accept the displayed registration terms and request a streaming account for this website where offered.', 'webcam-2way-videochat' ) . '</label></p><button class="button button-primary">' . esc_html__( 'Register with VideoWhisper', 'webcam-2way-videochat' ) . '</button>';
                    if ( ! empty( $form['termsUrl'] ) ) echo '<p><a href="' . esc_url( $form['termsUrl'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Registration terms', 'webcam-2way-videochat' ) . '</a></p>';
                    echo '</form>';
                }
                self::existing_link( $base );
            }
            echo '</div>';
        }
        if ( isset( $state['pending_email'] ) ) {
            self::form( 'disconnect' );
            echo '<p><button class="button-link">' . esc_html__( 'Start again or change email', 'webcam-2way-videochat' ) . '</button></p></form>';
        } elseif ( $state && ( empty( $state['shared_contact'] ) || $shared_active ) ) {
            self::form( 'disconnect' );
            echo '<p><button class="button">' . esc_html__( 'Disconnect CRM session', 'webcam-2way-videochat' ) . '</button></p><p>' . esc_html__( 'Disconnecting removes this administrator’s local CRM session only. Imported manual settings, meetings and provider accounts are retained; remote session retention and revocation follow provider policy.', 'webcam-2way-videochat' ) . '</p></form>';
        }
        self::policy_links( self::$adapter['slug'] ); echo '</section>';
    }
}
