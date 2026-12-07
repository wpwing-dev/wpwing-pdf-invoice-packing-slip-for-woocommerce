<?php
/**
 * Proforma invoice template partial - Modern theme.
 *
 * @package WPWing_PDF_Invoice_Packing_Slip
 */

defined( 'ABSPATH' ) || exit;

global $wpwing_wcpdf_document;
$logo_align = ( isset( $wpwing_wcpdf_document ) && method_exists( $wpwing_wcpdf_document, 'get_company_logo_alignment' ) )
	? $wpwing_wcpdf_document->get_company_logo_alignment()
	: 'right';
?>
<div class="invoice-document proforma-document">
	<div class="proforma-banner"><?php esc_html_e( 'PROFORMA INVOICE', 'wpwing-wcpdf' ); ?></div>

	<div class="company-header logo-align-<?php echo esc_attr( $logo_align ); ?>">
		<table>
			<tr>
				<?php if ( 'left' === $logo_align ) : ?>
					<td class="invoice-logo">
						<?php do_action( 'wpwing_wcpdf_proforma_template_company_logo' ); ?>
					</td>
					<td class="invoice-from-section">
						<?php do_action( 'wpwing_wcpdf_proforma_template_company_data' ); ?>
					</td>
				<?php else : ?>
					<td class="invoice-from-section">
						<?php do_action( 'wpwing_wcpdf_proforma_template_company_data' ); ?>
					</td>
					<td class="invoice-logo">
						<?php do_action( 'wpwing_wcpdf_proforma_template_company_logo' ); ?>
					</td>
				<?php endif; ?>
			</tr>
		</table>
	</div>

	<div class="invoice-header">
		<table>
			<tr>
				<td class="invoice-to-section">
					<?php do_action( 'wpwing_wcpdf_proforma_template_customer_data' ); ?>
				</td>
				<td class="invoice-data">
					<?php do_action( 'wpwing_wcpdf_proforma_template_order_data' ); ?>
				</td>
			</tr>
		</table>
	</div>

	<div class="invoice-content">
		<?php do_action( 'wpwing_wcpdf_proforma_template_product_list' ); ?>
	</div>

	<?php do_action( 'wpwing_wcpdf_proforma_template_footer' ); ?>
</div>

