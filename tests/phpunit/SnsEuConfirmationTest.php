<?php
/**
 * The Amazon SNS fix for FluentCRM: a SubscriptionConfirmation from the AWS European Sovereign Cloud is confirmed only
 * with FluentCRM's bounce key, https Sovereign Cloud hosts and a valid signature; everything else is left to FluentCRM.
 * Amazon is played here: a self-made certificate signs the messages, and every request is answered by the test.
 *
 * @package Ship\Fixes
 */

use Ship\Fixes\Fixes;
use Ship\Fixes\Settings;
use Ship\Fixes\Sns_Eu_Confirmation;

require_once __DIR__ . '/fixtures/fluentcrm.php';

/**
 * @covers \Ship\Fixes\Sns_Eu_Confirmation
 */
class SnsEuConfirmationTest extends Ship_Fixes_TestCase {

	private const KEY        = 'fcrm_test0123456789';
	private const CERT_URL   = 'https://sns.eusc-de-east-1.amazonaws.eu/SimpleNotificationService-0123456789abcdef.pem';
	private const SUBSCRIBE  = 'https://sns.eusc-de-east-1.amazonaws.eu/?Action=ConfirmSubscription&TopicArn=arn:aws-eusc:sns:eusc-de-east-1:123456789012:bounces&Token=abc';
	private const OPTION_KEY = 'ship_fixes_test_fc__fc_bounce_key';

	/**
	 * Private key that signs the messages.
	 *
	 * @var OpenSSLAsymmetricKey|null
	 */
	private static $private_key = null;

	/**
	 * Its certificate (PEM).
	 *
	 * @var string
	 */
	private static string $certificate = '';

	/**
	 * Every address requested.
	 *
	 * @var array<int, string>
	 */
	private array $requests = array();

	public static function set_up_before_class(): void {
		parent::set_up_before_class();
		$key = openssl_pkey_new(
			array(
				'private_key_bits' => 2048,
				'private_key_type' => OPENSSL_KEYTYPE_RSA,
			)
		);
		$csr = openssl_csr_new( array( 'commonName' => 'sns.eusc-de-east-1.amazonaws.eu' ), $key );
		$x   = openssl_csr_sign( $csr, null, $key, 1 );
		openssl_x509_export( $x, $pem );
		self::$private_key = $key;
		self::$certificate = $pem;
	}

	public function set_up(): void {
		parent::set_up();
		update_option( self::OPTION_KEY, self::KEY );
		add_filter( 'pre_http_request', array( $this, 'answer' ), 10, 3 );
	}

	/**
	 * Plays Amazon: the certificate at its address, 200 for the subscription address, nothing else.
	 *
	 * @param mixed  $pre  Short-circuit value.
	 * @param array  $args Request arguments.
	 * @param string $url  Address.
	 * @return array<string, mixed>|WP_Error
	 */
	public function answer( $pre, $args, $url ) {
		$this->requests[] = $url;
		$this->assertSame( 0, $args['redirection'], 'Never follows a redirect.' );
		if ( self::CERT_URL === $url ) {
			return $this->response( self::$certificate );
		}
		if ( self::SUBSCRIBE === $url ) {
			return $this->response( '<ConfirmSubscriptionResponse/>' );
		}
		return new WP_Error( 'http_request_blocked', 'No other requests in these tests.' );
	}

	/**
	 * A 200 answer.
	 *
	 * @param string $body Body.
	 * @return array<string, mixed>
	 */
	private function response( string $body ): array {
		return array(
			'headers'  => array(),
			'body'     => $body,
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * A SubscriptionConfirmation message, signed as Amazon SNS signs it, with changes applied before or after signing.
	 *
	 * @param string               $version      SignatureVersion.
	 * @param array<string, mixed> $before       Fields changed before signing.
	 * @param array<string, mixed> $after        Fields changed after signing (tampering).
	 * @return string JSON.
	 */
	private function message( string $version = '2', array $before = array(), array $after = array() ): string {
		$message = array_merge(
			array(
				'Type'             => 'SubscriptionConfirmation',
				'MessageId'        => '165545c9-2a5c-472c-8df2-7ff2be2b3b1b',
				'Token'            => 'abc',
				'TopicArn'         => 'arn:aws-eusc:sns:eusc-de-east-1:123456789012:bounces',
				'Message'          => 'You have chosen to subscribe to the topic. To confirm the subscription, visit the SubscribeURL included in this message.',
				'SubscribeURL'     => self::SUBSCRIBE,
				'Timestamp'        => '2026-12-07T12:00:00.000Z',
				'SignatureVersion' => $version,
				'SigningCertURL'   => self::CERT_URL,
			),
			$before
		);
		$text    = '';
		foreach ( Sns_Eu_Confirmation::SIGNED as $name ) {
			$text .= $name . "\n" . $message[ $name ] . "\n";
		}
		openssl_sign( $text, $signature, self::$private_key, '1' === $version ? OPENSSL_ALGO_SHA1 : OPENSSL_ALGO_SHA256 );
		$message['Signature'] = base64_encode( $signature ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- as SNS sends it.
		return (string) wp_json_encode( array_merge( $message, $after ) );
	}

	public function test_off_by_default_and_on_only_where_switched_on(): void {
		$this->assertFalse( Fixes::FIXES['fluentcrm_sns_eu']['default'] );
		$this->assertFalse( Settings::get()['fluentcrm_sns_eu'] );
		$this->assertFalse( has_action( 'init', array( Sns_Eu_Confirmation::class, 'route' ) ), 'Off: not hooked.' );

		Settings::update_site( array( 'fluentcrm_sns_eu' => true ) );
		Fixes::init();
		$this->assertSame( 98, has_action( 'init', array( Sns_Eu_Confirmation::class, 'route' ) ), 'On: just before FluentCRM (99).' );
		remove_action( 'init', array( Sns_Eu_Confirmation::class, 'route' ), 98 );
	}

	public function test_a_signed_confirmation_is_confirmed_once_and_the_certificate_kept(): void {
		$this->assertTrue( Sns_Eu_Confirmation::handle( $this->message(), self::KEY ) );
		$this->assertSame( array( self::CERT_URL, self::SUBSCRIBE ), $this->requests );

		$this->requests = array();
		$this->assertTrue( Sns_Eu_Confirmation::handle( $this->message(), self::KEY ) );
		$this->assertSame( array( self::SUBSCRIBE ), $this->requests, 'The certificate comes from the transient.' );
	}

	public function test_signature_version_1_uses_sha1(): void {
		$this->assertTrue( Sns_Eu_Confirmation::handle( $this->message( '1' ), self::KEY ) );
		$this->assertSame( array( self::CERT_URL, self::SUBSCRIBE ), $this->requests );
	}

	public function test_without_the_bounce_key_nothing_is_requested(): void {
		$this->assertFalse( Sns_Eu_Confirmation::handle( $this->message(), 'fcrm_wrong' ) );
		$this->assertFalse( Sns_Eu_Confirmation::handle( $this->message(), '' ) );
		delete_option( self::OPTION_KEY );
		$this->assertFalse( Sns_Eu_Confirmation::handle( $this->message(), '' ), 'No key in FluentCRM: nothing matches.' );
		$this->assertSame( array(), $this->requests );
	}

	/**
	 * @dataProvider other_hosts
	 */
	public function test_other_subscription_addresses_are_left_to_fluentcrm( string $url ): void {
		$this->assertFalse( Sns_Eu_Confirmation::handle( $this->message( '2', array( 'SubscribeURL' => $url ) ), self::KEY ) );
		$this->assertSame( array(), $this->requests );
	}

	/**
	 * Addresses that are not https on a Sovereign Cloud SNS host.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function other_hosts(): array {
		return array(
			'amazonaws.com (FluentCRM confirms it)' => array( 'https://sns.eu-central-1.amazonaws.com/?Action=ConfirmSubscription&Token=abc' ),
			'http'                                  => array( 'http://sns.eusc-de-east-1.amazonaws.eu/?Action=ConfirmSubscription&Token=abc' ),
			'look-alike suffix'                     => array( 'https://sns.eusc-de-east-1.amazonaws.eu.example.com/?Token=abc' ),
			'not sns'                               => array( 'https://s3.eusc-de-east-1.amazonaws.eu/?Token=abc' ),
			'port'                                  => array( 'https://sns.eusc-de-east-1.amazonaws.eu:8443/?Token=abc' ),
			'user'                                  => array( 'https://user@sns.eusc-de-east-1.amazonaws.eu/?Token=abc' ),
			'empty'                                 => array( '' ),
		);
	}

	public function test_a_wrong_signature_confirms_nothing(): void {
		$tampered = $this->message( '2', array(), array( 'Token' => 'other' ) );
		$this->assertFalse( Sns_Eu_Confirmation::handle( $tampered, self::KEY ) );
		$this->assertSame( array( self::CERT_URL ), $this->requests, 'Only the certificate was fetched.' );

		$this->requests = array();
		$this->assertFalse( Sns_Eu_Confirmation::handle( $this->message( '3' ), self::KEY ), 'Unknown signature version.' );
		$this->assertFalse( Sns_Eu_Confirmation::handle( $this->message( '2', array(), array( 'Signature' => '%%%' ) ), self::KEY ) );
		$this->assertSame( array(), $this->requests );
	}

	public function test_the_certificate_must_come_from_a_sovereign_cloud_sns_host(): void {
		foreach ( array( 'https://sns.eu-central-1.amazonaws.com/cert.pem', 'https://example.com/cert.pem', 'https://sns.eusc-de-east-1.amazonaws.eu/cert.txt' ) as $url ) {
			$this->assertFalse( Sns_Eu_Confirmation::handle( $this->message( '2', array( 'SigningCertURL' => $url ) ), self::KEY ), $url );
		}
		$this->assertSame( array(), $this->requests );
	}

	public function test_other_messages_are_left_to_fluentcrm(): void {
		$notification = (string) wp_json_encode(
			array(
				'Type'           => 'Notification',
				'Message'        => '{"notificationType":"Bounce"}',
				'SigningCertURL' => self::CERT_URL,
				'SubscribeURL'   => self::SUBSCRIBE,
			)
		);
		$this->assertFalse( Sns_Eu_Confirmation::handle( $notification, self::KEY ) );
		$this->assertFalse( Sns_Eu_Confirmation::handle( 'not json', self::KEY ) );
		$this->assertSame( array(), $this->requests );
	}

	public function test_route_reads_only_fluentcrms_ses_bounce_address(): void {
		$reads = 0;
		add_filter(
			'pre_option_' . self::OPTION_KEY,
			static function ( $pre ) use ( &$reads ) {
				++$reads;
				return $pre;
			}
		);
		$_GET     = array(
			'fluentcrm' => '1',
			'route'     => 'unsubscribe',
			'provider'  => 'ses',
		);
		$_REQUEST = array( 'verify_key' => self::KEY );
		Sns_Eu_Confirmation::route();
		$this->assertSame( 0, $reads, 'Another FluentCRM address: nothing read.' );

		$_GET['route']    = 'bounce_handler';
		$_GET['provider'] = 'mailgun';
		Sns_Eu_Confirmation::route();
		$this->assertSame( 0, $reads, 'Another provider: nothing read.' );

		$_GET['provider'] = 'ses';
		Sns_Eu_Confirmation::route(); // Empty request body here: the key is read, nothing to confirm.
		$this->assertSame( 1, $reads, 'The SES bounce address is handled.' );

		$_GET     = array();
		$_REQUEST = array();
		$this->assertSame( array(), $this->requests );
	}
}
