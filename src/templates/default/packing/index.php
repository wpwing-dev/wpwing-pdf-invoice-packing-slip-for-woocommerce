<?php
/**
 * Packing slip template partial.
 *
 * @package WPWing_PDF_Invoice_Packing_Slip
 */

?>
<?php
global $wpwing_wcpdf_document;
$logo_align = ( isset( $wpwing_wcpdf_document ) && method_exists( $wpwing_wcpdf_document, 'get_company_logo_alignment' ) )
	? $wpwing_wcpdf_document->get_company_logo_alignment()
	: 'right';
?>
<div class="invoice-document">
	<div class="company-header logo-align-<?php echo esc_attr( $logo_align ); ?>">
		<table>
			<tr>
				<?php if ( 'left' === $logo_align ) : ?>
					<td class="invoice-logo">
						<?php do_action( 'wpwing_wcpdf_packing_template_company_logo' ); ?>
					</td>
					<td class="invoice-from-section">
						<?php do_action( 'wpwing_wcpdf_packing_template_company_data' ); ?>
					</td>
				<?php else : ?>
					<td class="invoice-from-section">
						<?php do_action( 'wpwing_wcpdf_packing_template_company_data' ); ?>
					</td>
					<td class="invoice-logo">
						<?php do_action( 'wpwing_wcpdf_packing_template_company_logo' ); ?>
					</td>
				<?php endif; ?>
			</tr>
		</table>
	</div>

	<div class="invoice-header">
		<table>
			<tr>
				<td class="invoice-to-section">
					<?php
					/*
					 * wpwing_wcpdf_packing_template_customer_data hook
					 *
					 * @hooked show_packing_template_customer_data - 10 (Render and show customer data)
					 */
					do_action( 'wpwing_wcpdf_packing_template_customer_data' );
					?>
				</td>
				<td class="invoice-data">
					<?php
					/*
					 * wpwing_wcpdf_packing_template_order_data hook
					 *
					 * @hooked show_packing_template_order_data - 10 (Render and show order data)
					 */
					do_action( 'wpwing_wcpdf_packing_template_order_data' );
					?>
				</td>
			</tr>
		</table>
	</div>


	<div class="invoice-content">
		<?php
		/*
		 * wpwing_wcpdf_packing_template_product_list hook
		 *
		 * @hooked show_packing_template_product_list - 10 (Show product list for current order)
		 */
		do_action( 'wpwing_wcpdf_packing_template_product_list' );
		?>
	</div>

	<?php
	/*
	 * wpwing_wcpdf_packing_template_footer hook
	 *
	 * @hooked show_packing_template_footer - 10 (Show footer information)
	 */
	do_action( 'wpwing_wcpdf_packing_template_footer' );
	?>
</div>
