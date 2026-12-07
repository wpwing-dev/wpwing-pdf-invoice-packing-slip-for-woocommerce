<?php
/**
 * Tests for packing slip shipping address, {order_number} token,
 * header logo alignment, plugin documentation row links, and Playground blueprint.
 *
 * @package WPWing_PDF_Invoice_Packing_Slip
 */

use PHPUnit\Framework\TestCase;
use Brain\Monkey;
use Brain\Monkey\Functions;

/**
 * TemplateCustomizationAndLinksTest Class
 */
class TemplateCustomizationAndLinksTest extends TestCase {

	/**
	 * Load plugin classes before running tests.
	 */
	public static function setUpBeforeClass(): void {
		parent::setUpBeforeClass();
		require_once WPWING_WCPDF_DIR . 'includes/class-wpwing-wcpdf-settings-api.php';
		require_once WPWING_WCPDF_DIR . 'includes/class-wpwing-wcpdf-settings.php';
		require_once WPWING_WCPDF_DIR . 'includes/class-wpwing-wcpdf-document.php';
		require_once WPWING_WCPDF_DIR . 'includes/class-wpwing-wcpdf-invoice.php';
		require_once WPWING_WCPDF_DIR . 'includes/class-wpwing-wcpdf-packing.php';
	}

	/**
	 * Set up each test.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'wp_date' )->alias( 'gmdate' );
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'esc_url' )->returnArg( 1 );
		Functions\when( 'wp_kses' )->returnArg( 1 );
	}

	/**
	 * Tear down each test.
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['wpwing_wcpdf_document'], $GLOBALS['wp_filter'] );
		$this->addToAssertionCount( Mockery::getContainer()->mockery_getExpectationCount() );
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Test packing slip renders shipping address with Ship To label when available.
	 */
	public function test_packing_slip_renders_shipping_address_when_present() {
		$order = $this->createMock( WC_Order::class );
		$order->method( 'get_formatted_shipping_address' )->willReturn( 'Jane Doe<br/>456 Warehouse Way' );
		$order->method( 'get_formatted_billing_address' )->willReturn( 'Jane Doe<br/>123 Billing St' );

		Functions\when( 'wc_get_order' )->justReturn( false );
		$packing        = new WPWing_WcPdf_Packing( 0 );
		$packing->order = $order;

		$GLOBALS['wpwing_wcpdf_document'] = $packing;

		ob_start();
		$packing->render_template_customer_data();
		$output = ob_get_clean();

		$this->assertStringContainsString( 'Ship To', $output );
		$this->assertStringContainsString( '456 Warehouse Way', $output );
		$this->assertStringNotContainsString( '123 Billing St', $output );
	}

	/**
	 * Test packing slip falls back to billing address when shipping address is empty.
	 */
	public function test_packing_slip_falls_back_to_billing_address() {
		$order = $this->createMock( WC_Order::class );
		$order->method( 'get_formatted_shipping_address' )->willReturn( '' );
		$order->method( 'get_formatted_billing_address' )->willReturn( 'Jane Doe<br/>123 Billing St' );

		Functions\when( 'wc_get_order' )->justReturn( false );
		$packing        = new WPWing_WcPdf_Packing( 0 );
		$packing->order = $order;

		$GLOBALS['wpwing_wcpdf_document'] = $packing;

		ob_start();
		$packing->render_template_customer_data();
		$output = ob_get_clean();

		$this->assertStringContainsString( 'Ship To', $output );
		$this->assertStringContainsString( '123 Billing St', $output );
	}

	/**
	 * Test invoice number format supports {order_number} token.
	 */
	public function test_invoice_number_format_resolves_order_number_token() {
		$order = $this->createMock( WC_Order::class );
		$order->method( 'get_order_number' )->willReturn( 'ORD-9042' );

		Functions\when( 'wc_get_order' )->justReturn( false );
		$invoice        = new WPWing_WcPdf_Invoice( 0 );
		$invoice->order = $order;
		$invoice->date  = strtotime( '2026-12-07 10:00:00' );

		$num_prop = new ReflectionProperty( WPWing_WcPdf_Invoice::class, 'number' );
		$num_prop->setAccessible( true );
		$num_prop->setValue( $invoice, 15 );

		$settings = $this->createMock( WPWing_WcPdf_Settings::class );
		$settings->method( 'get_option' )->willReturnMap(
			array(
				array( 'invoice_number_format', 'INV-{order_number}-{year}' ),
			)
		);
		$invoice->settings = $settings;

		$this->assertSame( 'INV-ORD-9042-2026', $invoice->get_formatted_invoice_number() );
	}

	/**
	 * Test header logo alignment defaults to right and respects left.
	 */
	public function test_company_logo_alignment_defaults_and_left_option() {
		Functions\when( 'wc_get_order' )->justReturn( false );

		$document = new class( 0 ) extends WPWing_WcPdf_Document {
			public function render_template_customer_data() {}
			public function render_template_order_data() {}
			protected function get_from_label() {
				return 'From';
			}
			public function save() {}
			public function reset() {}
		};

		$prop = new ReflectionProperty( WPWing_WcPdf_Document::class, 'settings' );
		$prop->setAccessible( true );

		// Default / empty => right.
		$settings_default = $this->createMock( WPWing_WcPdf_Settings::class );
		$settings_default->method( 'get_option' )->willReturn( '' );
		$prop->setValue( $document, $settings_default );
		$this->assertSame( 'right', $document->get_company_logo_alignment() );

		// Configured left => left.
		$settings_left = $this->createMock( WPWing_WcPdf_Settings::class );
		$settings_left->method( 'get_option' )->willReturn( 'left' );
		$prop->setValue( $document, $settings_left );
		$this->assertSame( 'left', $document->get_company_logo_alignment() );

		// Invalid value => falls back to right.
		$settings_invalid = $this->createMock( WPWing_WcPdf_Settings::class );
		$settings_invalid->method( 'get_option' )->willReturn( 'center' );
		$prop->setValue( $document, $settings_invalid );
		$this->assertSame( 'right', $document->get_company_logo_alignment() );
	}

	/**
	 * Test plugin_row_meta adds both User Manual and Developer Docs links.
	 */
	public function test_plugin_row_meta_adds_user_manual_and_developer_docs_links() {
		$ref = new ReflectionClass( WPWing_WcPdf_Settings_API::class );
		$api = $ref->newInstanceWithoutConstructor();

		$links = $api->plugin_row_meta( array( 'existing' ), WPWING_WCPDF_BASE_NAME );

		$this->assertCount( 3, $links );
		$this->assertStringContainsString( 'https://wpwing.com/docs/pdf-invoice-packing-slip/', $links[1] );
		$this->assertStringContainsString( 'User Manual', $links[1] );
		$this->assertStringContainsString( 'https://wpwing.com/docs/pdf-invoice-packing-slip/developer/', $links[2] );
		$this->assertStringContainsString( 'Developer Docs', $links[2] );

		// Unrelated plugin should not be modified.
		$other_links = $api->plugin_row_meta( array( 'existing' ), 'other-plugin/other.php' );
		$this->assertSame( array( 'existing' ), $other_links );
	}

	/**
	 * Test WordPress.org Live Preview blueprint is valid and properly ordered.
	 */
	public function test_playground_blueprint_is_valid_and_activates_woocommerce_first() {
		$path = dirname( __DIR__, 2 ) . '/wporg-assets/blueprints/blueprint.json';
		$this->assertFileExists( $path );

		$decoded = json_decode( (string) file_get_contents( $path ), true );
		$this->assertIsArray( $decoded );
		$this->assertStringContainsString( 'wpwing-pdf-invoice-packing-slip-for-woocommerce-settings', $decoded['landingPage'] );

		$slugs = array();
		foreach ( $decoded['steps'] as $step ) {
			if ( isset( $step['step'], $step['pluginData']['slug'] ) && 'installPlugin' === $step['step'] ) {
				$slugs[] = $step['pluginData']['slug'];
			}
		}

		$this->assertSame(
			array( 'woocommerce', 'wpwing-pdf-invoice-packing-slip-for-woocommerce' ),
			$slugs
		);
	}
}
