<?php
/**
 * FluentCRM bounces through Amazon SES in the AWS European Sovereign Cloud: confirms the Amazon SNS subscription that
 * FluentCRM refuses.
 *
 * FluentCRM (3.3.5) confirms an SNS subscription only when its SubscribeURL is on an `sns.<region>.amazonaws.com`
 * host (ExternalPages::confirmSesSubscription()). The Sovereign Cloud's SNS hosts end in `.amazonaws.eu`
 * (`sns.eusc-de-east-1.amazonaws.eu`), so FluentCRM answers "success" without confirming, and no bounce or complaint
 * ever arrives. The notifications themselves would be read fine once the subscription exists.
 *
 * This fix runs just before FluentCRM's own handler (init, priority 98; FluentCRM routes on 99), on FluentCRM's bounce
 * address (`?fluentcrm=1&route=bounce_handler&provider=ses&verify_key=...`), for a SubscriptionConfirmation message
 * only: FluentCRM's bounce key must match, the SubscribeURL and the signing certificate must be https on an
 * `sns.<region>.amazonaws.eu` host, and the message signature must verify (SignatureVersion 1 or 2). Then the
 * SubscribeURL is fetched once. It answers nothing itself: FluentCRM goes on and answers as always. Every other
 * message (notifications, `.amazonaws.com` hosts) is left to FluentCRM.
 *
 * No longer needed when FluentCRM accepts `.amazonaws.eu` hosts.
 *
 * @package Ship\Fixes
 */

declare( strict_types=1 );

namespace Ship\Fixes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Confirms SNS subscriptions from the AWS European Sovereign Cloud for FluentCRM.
 */
final class Sns_Eu_Confirmation {

	/** SNS hosts of the AWS European Sovereign Cloud (`sns.eusc-de-east-1.amazonaws.eu`). */
	public const HOST = '/^sns\.[a-z0-9-]+\.amazonaws\.eu\z/';

	/** Fields signed in a SubscriptionConfirmation message, in AWS's order. */
	public const SIGNED = array( 'Message', 'MessageId', 'SubscribeURL', 'Timestamp', 'Token', 'TopicArn', 'Type' );

	/** Transient prefix of a signing certificate (each site keeps its own, a day). */
	public const CERTIFICATE = 'ship_fixes_sns_cert_';

	/**
	 * Hooks (where the fix is on).
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'route' ), 98 );
	}

	/**
	 * On FluentCRM's SES bounce address, confirms a Sovereign Cloud subscription before FluentCRM answers.
	 *
	 * @return void
	 */
	public static function route(): void {
		if ( ! function_exists( 'fluentcrm_get_option' ) ) {
			return;
		}
		$param = defined( 'FLUENTCRM_EXTERNAL_URL_PARAM' ) ? (string) FLUENTCRM_EXTERNAL_URL_PARAM : 'fluentcrm';
		// phpcs:disable WordPress.Security.NonceVerification -- a request from Amazon SNS: checked against FluentCRM's bounce key and the message's signature.
		if ( ! isset( $_GET[ $param ], $_GET['route'], $_GET['provider'] ) ) {
			return;
		}
		$route      = sanitize_text_field( wp_unslash( $_GET['route'] ) );
		$provider   = sanitize_text_field( wp_unslash( $_GET['provider'] ) );
		$verify_key = isset( $_REQUEST['verify_key'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['verify_key'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification
		if ( 'bounce_handler' !== $route || 'ses' !== $provider ) {
			return;
		}
		$body = file_get_contents( 'php://input' ); // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- the request body, as FluentCRM reads it.
		self::handle( is_string( $body ) ? $body : '', $verify_key );
	}

	/**
	 * Confirms the subscription of a SubscriptionConfirmation message from the Sovereign Cloud.
	 *
	 * @param string $body       Request body (JSON from Amazon SNS).
	 * @param string $verify_key The bounce address's `verify_key`.
	 * @return bool Whether the subscription was confirmed.
	 */
	public static function handle( string $body, string $verify_key ): bool {
		$key = fluentcrm_get_option( '_fc_bounce_key', '' );
		if ( ! is_string( $key ) || '' === $key || '' === $verify_key || ! hash_equals( $key, $verify_key ) ) {
			return false;
		}
		$message = json_decode( $body, true );
		if ( ! is_array( $message ) || 'SubscriptionConfirmation' !== ( $message['Type'] ?? null ) ) {
			return false;
		}
		$url = self::field( $message, 'SubscribeURL' );
		if ( ! self::sns_url( $url ) || ! self::verified( $message ) ) {
			return false;
		}
		$response = wp_safe_remote_get(
			$url,
			array(
				'redirection' => 0,
				'timeout'     => 10,
			)
		);
		return ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response );
	}

	/**
	 * Whether an address is https on a Sovereign Cloud SNS host (no user, password or port).
	 *
	 * @param string $url Address.
	 * @return bool
	 */
	public static function sns_url( string $url ): bool {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
			return false;
		}
		return 'https' === strtolower( $parts['scheme'] ?? '' ) && 1 === preg_match( self::HOST, strtolower( $parts['host'] ?? '' ) );
	}

	/**
	 * Whether a SubscriptionConfirmation message is signed by Amazon SNS (SignatureVersion 1: SHA1, 2: SHA256).
	 *
	 * @param array<mixed> $message Decoded message.
	 * @return bool
	 */
	public static function verified( array $message ): bool {
		$version   = self::field( $message, 'SignatureVersion' );
		$algorithm = array(
			'1' => OPENSSL_ALGO_SHA1,
			'2' => OPENSSL_ALGO_SHA256,
		)[ $version ] ?? null;
		$signature = base64_decode( self::field( $message, 'Signature' ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- SNS signatures are base64.
		if ( null === $algorithm || false === $signature || '' === $signature ) {
			return false;
		}
		$text = '';
		foreach ( self::SIGNED as $name ) {
			if ( ! isset( $message[ $name ] ) || ! is_string( $message[ $name ] ) ) {
				return false;
			}
			$text .= $name . "\n" . $message[ $name ] . "\n";
		}
		$certificate = self::certificate( self::field( $message, 'SigningCertURL' ) );
		$public_key  = null === $certificate ? false : openssl_pkey_get_public( $certificate );
		return false !== $public_key && 1 === openssl_verify( $text, $signature, $public_key, $algorithm );
	}

	/**
	 * The signing certificate (PEM), fetched once a day per site from a Sovereign Cloud SNS host.
	 *
	 * @param string $url SigningCertURL.
	 * @return string|null
	 */
	private static function certificate( string $url ): ?string {
		if ( ! self::sns_url( $url ) || ! str_ends_with( strtolower( (string) wp_parse_url( $url, PHP_URL_PATH ) ), '.pem' ) ) {
			return null;
		}
		$name   = self::CERTIFICATE . md5( $url );
		$cached = get_transient( $name );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}
		$response = wp_safe_remote_get(
			$url,
			array(
				'redirection' => 0,
				'timeout'     => 10,
			)
		);
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}
		$pem = wp_remote_retrieve_body( $response );
		if ( ! str_contains( $pem, '-----BEGIN CERTIFICATE-----' ) || false === openssl_pkey_get_public( $pem ) ) {
			return null;
		}
		set_transient( $name, $pem, DAY_IN_SECONDS );
		return $pem;
	}

	/**
	 * A string field of a decoded message.
	 *
	 * @param array<mixed> $values Values.
	 * @param string       $name   Key.
	 * @return string
	 */
	private static function field( array $values, string $name ): string {
		$value = $values[ $name ] ?? '';
		return is_string( $value ) ? $value : '';
	}
}
