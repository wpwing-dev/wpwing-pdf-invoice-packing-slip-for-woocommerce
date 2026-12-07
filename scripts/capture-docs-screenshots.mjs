import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from '@playwright/test';

const __filename = fileURLToPath( import.meta.url );
const __dirname = path.dirname( __filename );

const BASE_URL = process.env.WP_BASE_URL || 'https://pdf-invoice.local';
const ADMIN_USER = process.env.WP_ADMIN_USER || 'admin';
const ADMIN_PASS = process.env.WP_ADMIN_PASS || 'password';
const OUT_DIR = path.join( __dirname, '..', 'docs', 'screenshots' );
const VIEWPORT = { width: 1280, height: 800 };
const DEVICE_SCALE_FACTOR = 2;

function shotPath( file ) {
	return path.join( OUT_DIR, file );
}

async function login( page ) {
	await page.goto( `${ BASE_URL }/wp-login.php`, { waitUntil: 'domcontentloaded' } );
	if ( page.url().includes( 'wp-login.php' ) ) {
		await page.fill( '#user_login', ADMIN_USER );
		await page.fill( '#user_pass', ADMIN_PASS );
		await page.click( '#wp-submit' );
		await page.waitForURL( /wp-admin/ );
	}
}

async function hideAdminNotices( page ) {
	await page.addStyleTag( {
		content:
			'#wpbody-content .notice, #wpbody-content .updated, #wpbody-content .error, .update-nag { display: none !important; }',
	} );
}

async function findSampleOrderEditUrl( page ) {
	await page.goto( `${ BASE_URL }/wp-admin/edit.php?post_type=shop_order`, {
		waitUntil: 'domcontentloaded',
	} );
	const orderLink = page.locator( '.wp-list-table a.order-view' ).first();
	await orderLink.waitFor( { state: 'visible', timeout: 15000 } );
	const href = await orderLink.getAttribute( 'href' );
	if ( ! href ) {
		throw new Error( 'Could not locate a sample WooCommerce order on the orders list.' );
	}
	return href.startsWith( 'http' ) ? href : `${ BASE_URL }${ href.startsWith( '/' ) ? '' : '/' }${ href }`;
}

async function ensureSampleOrderDocuments( page, orderEditUrl ) {
	await page.goto( orderEditUrl, { waitUntil: 'domcontentloaded' } );
	await page.waitForSelector( '#wpwing-pdf-invoice-box' );

	const docTypes = [ 'invoice', 'proforma', 'packing', 'delivery', 'shipping-label' ];
	for ( const type of docTypes ) {
		const createBtn = page.locator( `a[href*="wpwing-create-${ type }"]` );
		if ( ( await createBtn.count() ) > 0 ) {
			await createBtn.first().click();
			await page.waitForLoadState( 'networkidle' );
			await page.waitForSelector( '#wpwing-pdf-invoice-box' );
		}
	}
}

async function getPreviewHref( page, orderEditUrl, type ) {
	await page.goto( orderEditUrl, { waitUntil: 'domcontentloaded' } );
	await page.waitForSelector( '#wpwing-pdf-invoice-box' );
	const link = page.locator( `a[href*="wpwing-preview-html-${ type }"]` ).first();
	await link.waitFor( { state: 'attached' } );
	const href = await link.getAttribute( 'href' );
	return href.startsWith( 'http' ) ? href : `${ BASE_URL }${ href.startsWith( '/' ) ? '' : '/' }${ href }`;
}

async function captureDocumentPreview( page, orderEditUrl, type, filename ) {
	const href = await getPreviewHref( page, orderEditUrl, type );
	await page.goto( href, { waitUntil: 'networkidle' } );
	await page.locator( '.invoice-document' ).first().waitFor( { state: 'visible' } );
	await page.screenshot( { path: shotPath( filename ) } );
}

async function main() {
	fs.mkdirSync( OUT_DIR, { recursive: true } );

	const browser = await chromium.launch( { headless: true } );
	const context = await browser.newContext( {
		viewport: VIEWPORT,
		deviceScaleFactor: DEVICE_SCALE_FACTOR,
		ignoreHTTPSErrors: true,
	} );
	const page = await context.newPage();

	await login( page );
	const orderEditUrl = await findSampleOrderEditUrl( page );
	await ensureSampleOrderDocuments( page, orderEditUrl );

	const settingsUrl = `${ BASE_URL }/wp-admin/admin.php?page=wpwing-pdf-invoice-packing-slip-for-woocommerce-settings`;

	const shots = [
		{
			file: 'setup-wizard-shop-info.png',
			label: 'Setup Wizard - Shop Info step',
			run: async () => {
				await page.goto( `${ BASE_URL }/wp-admin/admin.php?page=wpwing-wcpdf-wizard&step=shop_info`, {
					waitUntil: 'networkidle',
				} );
				await page.locator( '.wpwing-wizard-card' ).waitFor( { state: 'visible' } );
				await hideAdminNotices( page );
				await page.screenshot( { path: shotPath( 'setup-wizard-shop-info.png' ) } );
			},
		},
		{
			file: 'admin-settings-general.png',
			label: 'Admin Settings - General tab',
			run: async () => {
				await page.goto( settingsUrl, { waitUntil: 'networkidle' } );
				const tab = page.locator( '.wpwing-wcpdf-setting-nav-tab[data-target="wpwing_pdf_general"]' );
				await tab.waitFor( { state: 'visible' } );
				await tab.click();
				await page.locator( '#wpwing_pdf_general' ).waitFor( { state: 'visible' } );
				await hideAdminNotices( page );
				await page.screenshot( { path: shotPath( 'admin-settings-general.png' ) } );
			},
		},
		{
			file: 'admin-settings-template.png',
			label: 'Admin Settings - Template tab with live preview',
			run: async () => {
				await page.goto( settingsUrl, { waitUntil: 'networkidle' } );
				const tab = page.locator( '.wpwing-wcpdf-setting-nav-tab[data-target="wpwing_pdf_template"]' );
				await tab.waitFor( { state: 'visible' } );
				await tab.click();
				await page.locator( '#invoice_preview_btn-field' ).waitFor( { state: 'visible' } );
				await hideAdminNotices( page );
				await page.click( '#invoice_preview_btn-field' );
				const frame = page.frameLocator( '#wpwing-preview-frame' );
				await frame.locator( '.invoice-document' ).first().waitFor( { state: 'visible' } );
				await page.waitForTimeout( 400 );
				await page.screenshot( { path: shotPath( 'admin-settings-template.png' ) } );
			},
		},
		{
			file: 'admin-settings-system-status.png',
			label: 'Admin Settings - System Status tab',
			run: async () => {
				await page.goto( settingsUrl, { waitUntil: 'networkidle' } );
				const tab = page.locator( '.wpwing-wcpdf-setting-nav-tab[data-target="wpwing_pdf_status"]' );
				await tab.waitFor( { state: 'visible' } );
				await tab.click();
				await page.locator( '.wpwing-status-table' ).waitFor( { state: 'visible' } );
				await hideAdminNotices( page );
				await page.screenshot( { path: shotPath( 'admin-settings-system-status.png' ) } );
			},
		},
		{
			file: 'admin-order-metabox.png',
			label: 'Order edit screen - PDF Invoice metabox',
			run: async () => {
				await page.goto( orderEditUrl, { waitUntil: 'networkidle' } );
				await page.waitForSelector( '#wpwing-pdf-invoice-box' );
				await hideAdminNotices( page );
				await page.screenshot( { path: shotPath( 'admin-order-metabox.png' ) } );
			},
		},
		{
			file: 'admin-orders-list-bulk-actions.png',
			label: 'WooCommerce Orders list - Invoice column and bulk actions',
			run: async () => {
				await page.goto( `${ BASE_URL }/wp-admin/edit.php?post_type=shop_order`, {
					waitUntil: 'networkidle',
				} );
				await page.locator( '.wp-list-table' ).waitFor( { state: 'visible' } );
				await hideAdminNotices( page );

				const checkboxes = page.locator( 'input[name="post[]"], input[name="id[]"]' );
				if ( ( await checkboxes.count() ) >= 2 ) {
					await checkboxes.nth( 0 ).check();
					await checkboxes.nth( 1 ).check();
				}

				await page.evaluate( () => {
					const select = document.querySelector( '#bulk-action-selector-top' );
					if ( ! select ) return;
					const rect = select.getBoundingClientRect();

					select.style.borderColor = '#2271b1';
					select.style.boxShadow = '0 0 0 1px #2271b1';

					const menu = document.createElement( 'div' );
					menu.id = 'wpwing-bulk-preview-dropdown';
					menu.style.position = 'absolute';
					menu.style.left = `${ rect.left + window.scrollX }px`;
					menu.style.top = `${ rect.bottom + window.scrollY + 1 }px`;
					menu.style.width = '290px';
					menu.style.background = '#ffffff';
					menu.style.border = '1px solid #8c8f94';
					menu.style.borderRadius = '4px';
					menu.style.boxShadow = '0 4px 12px rgba(0,0,0,0.18)';
					menu.style.zIndex = '999999';
					menu.style.padding = '4px 0';
					menu.style.fontFamily =
						'-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
					menu.style.fontSize = '13px';
					menu.style.lineHeight = '1.35';

					Array.from( select.options ).forEach( ( opt, idx ) => {
						if ( idx === 0 ) return;
						const item = document.createElement( 'div' );
						item.textContent = opt.textContent;
						item.style.padding = '4px 12px';
						item.style.color = '#2c3338';
						if ( opt.value === 'wpwing_download_invoices_pdf' ) {
							item.style.background = '#2271b1';
							item.style.color = '#ffffff';
						}
						menu.appendChild( item );
					} );
					document.body.appendChild( menu );
				} );

				await page.screenshot( { path: shotPath( 'admin-orders-list-bulk-actions.png' ) } );
			},
		},
		{
			file: 'document-invoice-preview.png',
			label: 'Document preview - Invoice',
			run: () => captureDocumentPreview( page, orderEditUrl, 'invoice', 'document-invoice-preview.png' ),
		},
		{
			file: 'document-proforma-preview.png',
			label: 'Document preview - Proforma Invoice',
			run: () => captureDocumentPreview( page, orderEditUrl, 'proforma', 'document-proforma-preview.png' ),
		},
		{
			file: 'document-packing-slip-preview.png',
			label: 'Document preview - Packing Slip',
			run: () => captureDocumentPreview( page, orderEditUrl, 'packing', 'document-packing-slip-preview.png' ),
		},
		{
			file: 'document-delivery-note-preview.png',
			label: 'Document preview - Delivery Note',
			run: () => captureDocumentPreview( page, orderEditUrl, 'delivery', 'document-delivery-note-preview.png' ),
		},
		{
			file: 'document-shipping-label-preview.png',
			label: 'Document preview - Shipping Label',
			run: () =>
				captureDocumentPreview( page, orderEditUrl, 'shipping-label', 'document-shipping-label-preview.png' ),
		},
		{
			file: 'frontend-my-account-orders.png',
			label: 'Frontend - My Account Orders page with Invoice button',
			run: async () => {
				await page.goto( BASE_URL, { waitUntil: 'networkidle' } );
				const myAccountLink = page.getByRole( 'link', { name: /my account/i } ).first();
				await myAccountLink.waitFor( { state: 'visible', timeout: 10000 } );
				await myAccountLink.click();
				await page.waitForLoadState( 'networkidle' );
				const ordersTab = page.locator( '.woocommerce-MyAccount-navigation-link--orders a' ).first();
				await ordersTab.waitFor( { state: 'visible', timeout: 10000 } );
				await ordersTab.click();
				await page.waitForLoadState( 'networkidle' );
				await page.locator( '.woocommerce-orders-table' ).first().waitFor( { state: 'visible', timeout: 10000 } );
				await page.addStyleTag( {
					content: '.wc-block-components-notice-banner, .woocommerce-info { display: none !important; }',
				} );
				await page.screenshot( { path: shotPath( 'frontend-my-account-orders.png' ) } );
			},
		},
	];

	for ( const shot of shots ) {
		process.stdout.write( `Capturing ${ shot.file } (${ shot.label })... ` );
		try {
			await shot.run();
		} catch {
			process.stdout.write( 'retrying... ' );
			await shot.run();
		}
		console.log( 'done' );
	}

	await browser.close();
	console.log( `\nSaved ${ shots.length } screenshots to docs/screenshots/.` );
}

main().catch( ( err ) => {
	console.error( '\nDocumentation screenshot capture failed:', err );
	process.exit( 1 );
} );
