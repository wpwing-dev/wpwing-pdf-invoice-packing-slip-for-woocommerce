<?php
/**
 * Abstract PDF document base class.
 *
 * @package WPWing_PDF_Invoice_Packing_Slip
 */

defined( 'ABSPATH' ) || exit;

use Dompdf\Dompdf;
use Dompdf\Options;

if ( ! class_exists( 'WPWing_WcPdf_Document' ) ) {

	/**
	 * Abstract features related to a PDF document
	 *
	 * @class   WPWing_WcPdf_Document
	 * @package WPWing
	 * @since   1.0.0
	 */
	abstract class WPWing_WcPdf_Document {

		/**
		 * Current document type.
		 *
		 * @var string
		 */
		public $document_type = '';

		/**
		 * Whether a saved document file exists.
		 *
		 * @var bool
		 */
		public $exists = false;

		/**
		 * Relative path to the saved PDF file.
		 *
		 * @var string
		 */
		public $save_path;

		/**
		 * Current WooCommerce order.
		 *
		 * @var WC_Order|false
		 */
		public $order;

		/**
		 * Whether the order_id resolved to a valid WooCommerce order.
		 *
		 * @var bool
		 */
		public $is_valid = false;

		/**
		 * Settings instance, set by child classes.
		 *
		 * @var WPWing_WcPdf_Settings
		 */
		protected $settings;

		/**
		 * Constructor.
		 *
		 * Initialize class with WooCommerce order object.
		 *
		 * @since 1.0.0
		 * @param int $order_id WooCommerce order ID.
		 */
		public function __construct( $order_id ) {

			$this->settings = WPWing_WcPdf_Settings::get_instance();

			// Get the WooCommerce order for this order id.
			$this->order = wc_get_order( $order_id );

			// Check if an order exists for this order id.
			$this->is_valid = $this->order instanceof WC_Order;
		}

		/**
		 * Resolve the theme directory for this document type.
		 * Falls back to 'default/' if the selected template directory is missing.
		 *
		 * @return string Absolute path with trailing slash.
		 * @since 2.0.0
		 */
		public function get_theme_dir() {

			$settings   = WPWing_WcPdf_Settings::get_instance();
			$option_key = $this->document_type . '_template';
			$theme      = $settings->get_option( $option_key );
			$theme_dir  = WPWING_WCPDF_TEMPLATE_DIR . trailingslashit( $theme ? $theme : 'default' );

			if ( ! is_dir( $theme_dir ) ) {
				$theme_dir = WPWING_WCPDF_TEMPLATE_DIR . 'default/';
			}

			return apply_filters( 'wpwing_wcpdf_pdf_theme_dir', $theme_dir, $this->document_type );
		}

		/**
		 * Generate and save PDF invoice file.
		 *
		 * @since 1.0.0
		 * @param string $file_path Absolute path to save the PDF to.
		 */
		public function save_file( $file_path ) {

			$dir = dirname( $file_path );
			if ( ! file_exists( $dir ) ) {
				wp_mkdir_p( $dir );
			}

			try {
				$pdf_content = $this->generate_template();
			} catch ( \Throwable $e ) {
				wc_get_logger()->error(
					sprintf( 'WPWing PDF Invoice: PDF generation failed - %s', $e->getMessage() ),
					array( 'source' => 'wpwing-pdf-invoice' )
				);
				set_transient( 'wpwing_wcpdf_pdf_error_' . get_current_user_id(), sanitize_text_field( $e->getMessage() ), 60 );
				return;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- WP_Filesystem not available in this context.
			$bytes = file_put_contents( $file_path, $pdf_content );

			if ( false === $bytes ) {
				$msg = sprintf( 'Failed to write PDF file: %s', basename( $file_path ) );
				wc_get_logger()->error(
					sprintf( 'WPWing PDF Invoice: %s', $msg ),
					array( 'source' => 'wpwing-pdf-invoice' )
				);
				set_transient( 'wpwing_wcpdf_pdf_error_' . get_current_user_id(), $msg, 60 );
			}
		}

		/**
		 * Generate the template
		 *
		 * @since 1.0.0
		 */
		private function generate_template() {

			$this->init_template();

			$theme_dir = $this->get_theme_dir();

			try {
				do_action( 'wpwing_wcpdf_before_template_generation' );

				ob_start();
				wc_get_template( 'template.php', array(), $theme_dir, $theme_dir );
				$html = ob_get_clean();

				return self::render_pdf_from_html( $html );
			} finally {
				$this->flush_template();
			}
		}

		/**
		 * Render an HTML string to PDF bytes with the shared Dompdf configuration.
		 *
		 * @param string $html Full HTML document.
		 * @return string PDF file contents.
		 * @since 1.10.0
		 */
		public static function render_pdf_from_html( $html ) {

			require_once WPWING_WCPDF_VENDOR_DIR . 'autoload.php';

			// Use a writable font cache so Dompdf generates complete .ufm metrics
			// from the full TTF glyph table, covering all currency symbols (Taka,
			// Bitcoin, etc.) that the bundled vendor .ufm files omit.
			$font_cache = trailingslashit( wp_upload_dir()['basedir'] ) . 'wpwing-pdf-fonts/';
			wp_mkdir_p( $font_cache );

			// Fall back to the bundled vendor fonts when the cache dir is not
			// writable - PDFs still generate, only extended currency glyphs degrade.
			$font_cache_usable = is_dir( $font_cache ) && wp_is_writable( $font_cache );

			// Self-heal: if the registry survived but the registered font copies were
			// deleted (e.g. a partial cleanup of the uploads dir), wipe the cache
			// metadata so registration below re-runs. Without this, generated PDFs
			// reference fonts they never embed and viewers substitute their own.
			if ( $font_cache_usable
				&& file_exists( $font_cache . 'fonts_ready_2' )
				&& ( ! glob( $font_cache . 'dejavu_sans_normal_*.ufm' ) || ! glob( $font_cache . 'dejavu_sans_normal_*.ttf' ) ) ) {
				$stale_files = array_merge(
					array( $font_cache . 'fonts_ready_2', $font_cache . 'installed-fonts.json' ),
					(array) glob( $font_cache . '*.ufm.json' )
				);
				foreach ( $stale_files as $stale_file ) {
					wp_delete_file( $stale_file );
				}
			}

			$options = new Options();
			$options->setIsRemoteEnabled( true );
			if ( $font_cache_usable ) {
				$options->setFontDir( $font_cache );
				$options->setFontCache( $font_cache );
			}

			// registerFont() only accepts file:// paths inside the chroot; cover
			// both the bundled Dompdf fonts and our own currency font.
			$options->setChroot(
				array(
					WPWING_WCPDF_VENDOR_DIR . 'dompdf/dompdf',
					WPWING_WCPDF_DIR . 'assets/fonts',
				)
			);

			$paper_size = WPWing_WcPdf_Settings::get_instance()->get_option( 'paper_size' );
			$dompdf     = new Dompdf( $options );

			// One-time font registration — skipped on every subsequent PDF.
			// Marker renamed (v2) when the WPWing Currency font was added so
			// existing installs register it too.
			if ( $font_cache_usable && ! file_exists( $font_cache . 'fonts_ready_2' ) ) {
				$src     = WPWING_WCPDF_VENDOR_DIR . 'dompdf/dompdf/lib/fonts/';
				$metrics = $dompdf->getFontMetrics();
				$metrics->registerFont(
					array(
						'family' => 'DejaVu Sans',
						'weight' => 'normal',
						'style'  => 'normal',
					),
					'file://' . $src . 'DejaVuSans.ttf'
				);
				$metrics->registerFont(
					array(
						'family' => 'DejaVu Sans',
						'weight' => 'bold',
						'style'  => 'normal',
					),
					'file://' . $src . 'DejaVuSans-Bold.ttf'
				);
				$metrics->registerFont(
					array(
						'family' => 'DejaVu Sans',
						'weight' => 'normal',
						'style'  => 'italic',
					),
					'file://' . $src . 'DejaVuSans-Oblique.ttf'
				);
				$metrics->registerFont(
					array(
						'family' => 'DejaVu Sans',
						'weight' => 'bold',
						'style'  => 'italic',
					),
					'file://' . $src . 'DejaVuSans-BoldOblique.ttf'
				);

				// WPWing Currency: covers every WooCommerce currency symbol
				// (Taka, manat, lari, riel, rial, ...) that DejaVu Sans lacks.
				// Templates apply it to the .woocommerce-Price-currencySymbol span.
				// Registered for all four style variants (same outlines) - otherwise
				// bold contexts like the invoice Total row resolve to DejaVu Bold
				// and the symbol degrades to a missing-glyph box again.
				$currency_font = WPWING_WCPDF_DIR . 'assets/fonts/WPWingCurrency-Regular.ttf';
				if ( file_exists( $currency_font ) ) {
					foreach ( array( 'normal', 'bold' ) as $weight ) {
						foreach ( array( 'normal', 'italic' ) as $font_style ) {
							$metrics->registerFont(
								array(
									'family' => 'WPWing Currency',
									'weight' => $weight,
									'style'  => $font_style,
								),
								'file://' . $currency_font
							);
						}
					}
				}

				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- WP_Filesystem not available in this context.
				file_put_contents( $font_cache . 'fonts_ready_2', '1' );
			}

			$dompdf->setPaper( $paper_size ? strtolower( $paper_size ) : 'a4' );
			$dompdf->loadHtml( $html );
			$dompdf->render();

			return $dompdf->output();
		}

		/**
		 * Get formatted date
		 *
		 * @since 1.0.0
		 */
		public function get_formatted_date() {

			$format = apply_filters( 'wpwing_wcpdf_invoice_date_format', $this->settings->get_option( 'invoice_date_format' ) );
			if ( ! $format ) {
				$format = 'd/m/Y';
			}
			$completed = $this->order->get_meta( '_completed_date' );
			$created   = $this->order->get_date_created();
			if ( $completed ) {
				$date = wp_date( $format, strtotime( $completed ) );
			} elseif ( $created ) {
				$date = wp_date( $format, $created->getTimestamp() );
			} else {
				$date = wp_date( $format );
			}

			return $date;
		}

		/**
		 * Initiate invoice template
		 *
		 * @since 1.0.0
		 */
		public function init_template() {

			add_action( 'wpwing_wcpdf_template_head', array( $this, 'add_template_head' ) );
			add_action( 'wpwing_wcpdf_template_content', array( $this, 'add_template_content' ) );
		}

		/**
		 * Flush template hooks registered by this document instance.
		 * Third-party callbacks on the same hooks are left in place.
		 *
		 * @since 1.0.0
		 */
		public function flush_template() {

			$hooks = array(
				'wpwing_wcpdf_before_template_generation',
				'wpwing_wcpdf_template_head',
				'wpwing_wcpdf_template_content',
			);
			foreach ( array( 'company_data', 'company_logo', 'customer_data', 'order_data', 'product_list', 'footer' ) as $section ) {
				$hooks[] = 'wpwing_wcpdf_' . $this->document_type . '_template_' . $section;
			}

			foreach ( $hooks as $hook ) {
				$this->remove_own_callbacks( $hook );
			}
		}

		/**
		 * Remove every callback on a hook that is a method of this instance, at any priority.
		 *
		 * @param string $hook Hook name.
		 * @since 1.17.0
		 */
		private function remove_own_callbacks( $hook ) {

			global $wp_filter;

			if ( empty( $wp_filter[ $hook ] ) || ! isset( $wp_filter[ $hook ]->callbacks ) ) {
				return;
			}

			foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					if ( is_array( $callback['function'] ) && $callback['function'][0] === $this ) {
						remove_action( $hook, $callback['function'], $priority );
					}
				}
			}
		}

		/**
		 * Build the PDF filename (without extension) from the filename format setting.
		 * Returns the default filename when no format is set. A numeric suffix is added
		 * when the file already exists, so a pattern can never overwrite another document.
		 *
		 * @param string     $default_filename Default filename including its leading slash, e.g. '/invoice_12'.
		 * @param int|string $year             Year subdirectory the file is saved in.
		 * @return string Filename including its leading slash.
		 * @since 1.17.0
		 */
		public function get_formatted_filename( $default_filename, $year ) {

			$format = trim( (string) $this->settings->get_option( 'document_filename_format' ) );
			if ( '' === $format ) {
				return $default_filename;
			}

			// Non-invoice documents use the order's invoice date when one exists.
			$invoice_date = $this->order->get_meta( '_wpwing_wcpdf_invoice_date' );
			if ( ! $invoice_date && isset( $this->date ) ) {
				$invoice_date = $this->date;
			}
			$timestamp = is_numeric( $invoice_date ) ? (int) $invoice_date : strtotime( (string) $invoice_date );

			$filename = str_replace(
				array( '{{doc_type}}', '{{order_number}}', '{{invoice_date}}' ),
				array( $this->document_type, $this->order->get_order_number(), wp_date( 'Y-m-d', $timestamp ? $timestamp : time() ) ),
				$format
			);
			$filename = trim( sanitize_file_name( $filename ), '.-_' );

			if ( '' === $filename ) {
				return $default_filename;
			}

			$unique = wp_unique_filename( WPWING_WCPDF_DOCUMENT_SAVE_DIR . $year, $filename . '.pdf' );

			return '/' . substr( $unique, 0, -4 );
		}

		/**
		 * Add style from css file
		 *
		 * @since 1.0.0
		 */
		public function add_template_head() {

			$theme_dir         = $this->get_theme_dir();
			$template_filename = $this->document_type . '/style.css';
			$template_path     = $theme_dir . $template_filename;
			if ( file_exists( $template_path ) ) {
				ob_start();
				wc_get_template( $template_filename, array(), $theme_dir, $theme_dir );
				$content = ob_get_clean();

				if ( $content ) {
					echo '<style type="text/css">';
					echo esc_html( $content );
					echo '</style>';
				}
			}

			if ( 'left' === $this->get_company_logo_alignment() ) {
				echo '<style type="text/css">';
				echo '.company-header.logo-align-left td.invoice-logo { text-align: left; }';
				echo '.company-header.logo-align-left td.invoice-from-section { text-align: right; }';
				echo '</style>';
			}

			$custom_css = $this->settings->get_option( 'template_custom_css' );
			if ( $custom_css ) {
				echo '<style type="text/css">';
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS cannot be HTML-escaped inside <style>; tags are stripped, matching core's wp_custom_css_cb().
				echo wp_strip_all_tags( (string) $custom_css );
				echo '</style>';
			}
		}

		/**
		 * Add content from order object
		 *
		 * @since 1.0.0
		 */
		public function add_template_content() {

			global $wpwing_wcpdf_document;
			$theme_dir         = $this->get_theme_dir();
			$template_filename = $this->document_type . '/index.php';
			$template_path     = $theme_dir . $template_filename;

			if ( file_exists( $template_path ) ) {
				wc_get_template( $template_filename, array( $wpwing_wcpdf_document ), $theme_dir, $theme_dir );
			}
		}

		// -------------------------------------------------------------------------
		// Template section rendering — shared across all document types
		// -------------------------------------------------------------------------

		/**
		 * Returns the localised "From" heading shown in the company header block.
		 * Each document type provides its own label (e.g. "Invoice From").
		 */
		abstract protected function get_from_label();

		/**
		 * Persist document metadata to order meta.
		 */
		abstract public function save();

		/**
		 * Remove document metadata from order meta.
		 */
		abstract public function reset();

		/**
		 * Registers the six template-section hooks for this document type.
		 * Hook names are built dynamically from $this->document_type so both
		 * 'invoice' and 'packing' resolve correctly without duplication.
		 *
		 * @since 2.0.0
		 */
		public function init_template_generation_actions() {

			$type = $this->document_type;
			add_action( "wpwing_wcpdf_{$type}_template_company_data", array( $this, 'render_template_company_data' ) );
			add_action( "wpwing_wcpdf_{$type}_template_company_logo", array( $this, 'render_template_company_logo' ) );
			add_action( "wpwing_wcpdf_{$type}_template_customer_data", array( $this, 'render_template_customer_data' ) );
			add_action( "wpwing_wcpdf_{$type}_template_order_data", array( $this, 'render_template_order_data' ) );
			add_action( "wpwing_wcpdf_{$type}_template_product_list", array( $this, 'render_template_product_list' ) );
			add_action( "wpwing_wcpdf_{$type}_template_footer", array( $this, 'render_template_footer' ) );
		}

		/**
		 * Render the company sender block (name + contact details).
		 */
		public function render_template_company_data() {

			$company_name = $this->settings->get_option( 'company_name_checkbox' ) ? $this->settings->get_option( 'company_name_text' ) : null;
			$show_details = (bool) $this->settings->get_option( 'company_details_checkbox' );

			if ( ! $company_name && ! $show_details ) {
				return;
			}

			echo '<span class="invoice-from-to">' . esc_html( $this->get_from_label() ) . '</span>';

			if ( $company_name ) {
				echo '<div class="company-name">' . esc_html( $company_name ) . '</div>';
			}

			if ( $show_details ) {
				$address = $this->settings->get_option( 'company_address' );
				$city    = $this->settings->get_option( 'company_city' );
				$zip     = $this->settings->get_option( 'company_zip' );
				$country = $this->settings->get_option( 'company_country' );
				$phone   = $this->settings->get_option( 'company_phone' );
				$email   = $this->settings->get_option( 'company_email' );
				$vat     = $this->settings->get_option( 'company_vat' );

				echo '<div class="company-details">';
				if ( $address ) {
					echo '<div>' . esc_html( $address ) . '</div>'; }
				$city_line = trim( $zip . ' ' . $city );
				if ( $city_line ) {
					echo '<div>' . esc_html( $city_line ) . '</div>'; }
				if ( $country ) {
					echo '<div>' . esc_html( $country ) . '</div>'; }
				if ( $phone ) {
					echo '<div>' . esc_html__( 'Tel:', 'wpwing-wcpdf' ) . ' ' . esc_html( $phone ) . '</div>'; }
				if ( $email ) {
					echo '<div>' . esc_html__( 'Email:', 'wpwing-wcpdf' ) . ' ' . esc_html( $email ) . '</div>'; }
				if ( $vat ) {
					echo '<div>' . esc_html__( 'VAT:', 'wpwing-wcpdf' ) . ' ' . esc_html( $vat ) . '</div>'; }
				echo '</div>';
			}
		}

		/**
		 * Return the configured header logo alignment ('left' or 'right').
		 *
		 * @since 1.21.0
		 * @return string
		 */
		public function get_company_logo_alignment() {
			$alignment = $this->settings->get_option( 'company_logo_alignment' );
			return 'left' === $alignment ? 'left' : 'right';
		}

		/**
		 * Render the company logo.
		 */
		public function render_template_company_logo() {

			$company_logo = $this->settings->get_option( 'company_logo_checkbox' ) ? $this->settings->get_option( 'company_logo_upload' ) : null;

			if ( ! $company_logo ) {
				return;
			}

			$src = $this->resolve_local_image_src( apply_filters( 'wpwing_wcpdf_company_image_path', $company_logo ) );

			// esc_attr(), not esc_url() - esc_url() strips data: URIs by default, and $src may be one.
			echo '<div class="company-logo"><img src="' . esc_attr( $src ) . '"></div>';
		}

		/**
		 * Resolve an uploaded image URL to an inline base64 data URI when the file can be found
		 * on local disk, so Dompdf never has to fetch it over HTTP(S). A self-fetch of the
		 * site's own URL is unreliable across environments (fails outright in this project's
		 * docker dev stack, where the site's local domain resolves to a different loopback
		 * address inside the container than outside it; on real hosts it can fail on
		 * self-signed/internal certs, restrictive firewalls, or outbound requests being
		 * disabled) even though the file sits right there on disk. Falls back to the original
		 * URL when it can't be resolved locally (e.g. a genuinely external image).
		 *
		 * @since 1.14.0
		 * @param string $url Image URL, typically from an uploaded media attachment.
		 * @return string Data URI, or the original URL unchanged if it can't be resolved locally.
		 */
		protected function resolve_local_image_src( $url ) {

			if ( ! $url ) {
				return $url;
			}

			$path = null;

			$attachment_id = attachment_url_to_postid( $url );
			if ( $attachment_id ) {
				$path = get_attached_file( $attachment_id );
			}

			if ( ! $path || ! file_exists( $path ) ) {
				$upload_dir = wp_upload_dir();
				if ( 0 === strpos( $url, $upload_dir['baseurl'] ) ) {
					$candidate = $upload_dir['basedir'] . substr( $url, strlen( $upload_dir['baseurl'] ) );
					if ( file_exists( $candidate ) ) {
						$path = $candidate;
					}
				}
			}

			if ( ! $path || ! file_exists( $path ) ) {
				return $url;
			}

			$filetype = wp_check_filetype( $path );
			$mime     = ! empty( $filetype['type'] ) ? $filetype['type'] : 'image/png';

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file read, not a remote request.
			$contents = file_get_contents( $path );
			if ( false === $contents ) {
				return $url;
			}

			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- embedding image bytes as a data URI, not obfuscation.
			return 'data:' . $mime . ';base64,' . base64_encode( $contents );
		}

		/**
		 * Return a downscaled, base64-encoded thumbnail data URI for a given product.
		 * Resizes images and caches them on disk so Dompdf never handles full-resolution assets.
		 *
		 * @since 1.16.0
		 * @param WC_Product|false|null $product   Product instance.
		 * @param int                   $dimension Target width/height in pixels (32, 48, 64).
		 * @return string Data URI, or empty string when no image is available.
		 */
		public function get_product_thumbnail_data_uri( $product, $dimension = 32 ) {
			if ( ! ( $product instanceof \WC_Product ) ) {
				return '';
			}

			$image_id = $product->get_image_id();
			if ( ! $image_id && $product->get_parent_id() ) {
				$parent   = wc_get_product( $product->get_parent_id() );
				$image_id = $parent instanceof \WC_Product ? $parent->get_image_id() : 0;
			}

			if ( ! $image_id ) {
				return '';
			}

			$image_id  = (int) $image_id;
			$dimension = in_array( (int) $dimension, array( 32, 48, 64 ), true ) ? (int) $dimension : 32;

			$cache_dir = trailingslashit( WPWING_WCPDF_DOCUMENT_SAVE_DIR ) . 'thumbs/';
			if ( ! file_exists( $cache_dir ) ) {
				wp_mkdir_p( $cache_dir );
			}

			$cache_file = $cache_dir . sprintf( 'thumb_%d_%dx%d.png', $image_id, $dimension, $dimension );

			if ( file_exists( $cache_file ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$cached_bytes = file_get_contents( $cache_file );
				if ( false !== $cached_bytes && ! empty( $cached_bytes ) ) {
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
					return 'data:image/png;base64,' . base64_encode( $cached_bytes );
				}
			}

			$source_path = get_attached_file( $image_id );
			if ( ! $source_path || ! file_exists( $source_path ) ) {
				return '';
			}

			if ( function_exists( 'wp_get_image_editor' ) ) {
				$editor = wp_get_image_editor( $source_path );
				if ( ! is_wp_error( $editor ) ) {
					$editor->resize( $dimension, $dimension, true );
					$saved = $editor->save( $cache_file, 'image/png' );
					if ( ! is_wp_error( $saved ) && file_exists( $cache_file ) ) {
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
						$bytes = file_get_contents( $cache_file );
						if ( false !== $bytes ) {
							// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
							return 'data:image/png;base64,' . base64_encode( $bytes );
						}
					}
				}
			}

			$thumb_url = wp_get_attachment_image_url( $image_id, array( $dimension, $dimension ) );
			return $thumb_url ? $this->resolve_local_image_src( $thumb_url ) : '';
		}

		/**
		 * Render the product list for this document type.
		 * Path resolves to templates/{theme}/{document_type}/products.php.
		 */
		public function render_template_product_list() {

			$file = $this->get_theme_dir() . $this->document_type . '/products.php';
			if ( file_exists( $file ) ) {
				include $file;
			}
		}

		/**
		 * Render footer notes and text.
		 * Path resolves to templates/{theme}/{document_type}/footer.php.
		 */
		public function render_template_footer() {

			$theme_dir = $this->get_theme_dir();
			$notes     = $this->settings->get_option( 'company_notes_checkbox' ) ? $this->settings->get_option( 'company_notes_text' ) : null;
			$footer    = $this->settings->get_option( 'company_footer_checkbox' ) ? $this->settings->get_option( 'company_footer_text' ) : null;

			$file = $theme_dir . $this->document_type . '/footer.php';
			if ( file_exists( $file ) ) {
				include $file;
			}
		}

		/**
		 * Build a QR code as a data URI. Uses a GD PNG when available, SVG otherwise.
		 * Shared by any document type that embeds a QR code (invoice, shipping label).
		 *
		 * @param string $data Content to encode.
		 * @return string Data URI, or empty string on failure.
		 * @since 1.15.0
		 */
		protected function generate_qr_data_uri( $data ) {

			if ( ! class_exists( '\chillerlan\QRCode\QRCode' ) && defined( 'WPWING_WCPDF_VENDOR_DIR' ) ) {
				require_once WPWING_WCPDF_VENDOR_DIR . 'autoload.php';
			}

			if ( ! class_exists( '\chillerlan\QRCode\QRCode' ) ) {
				return '';
			}

			$output_type = extension_loaded( 'gd' )
				? \chillerlan\QRCode\QRCode::OUTPUT_IMAGE_PNG
				: \chillerlan\QRCode\QRCode::OUTPUT_MARKUP_SVG;

			try {
				$options = new \chillerlan\QRCode\QROptions(
					array(
						'outputType'  => $output_type,
						'eccLevel'    => \chillerlan\QRCode\QRCode::ECC_M,
						'scale'       => 4,
						'imageBase64' => true,
					)
				);
				return ( new \chillerlan\QRCode\QRCode( $options ) )->render( $data );
			} catch ( \Exception $e ) {
				return '';
			}
		}

		/**
		 * Render the customer/recipient address block.
		 * Implemented differently per document type.
		 */
		abstract public function render_template_customer_data();

		/**
		 * Render the document metadata table (number, date, amounts, etc.).
		 * Implemented differently per document type.
		 */
		abstract public function render_template_order_data();
	}
}
