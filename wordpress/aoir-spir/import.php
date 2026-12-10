<?php
/**
 * Importing SPIR papers: shared by the dashboard importer (Tools → Import SPIR papers)
 * and the WP-CLI command. Safe to re-run: papers are matched by their old OJS ID.
 *
 * @package aoir-spir
 */

defined( 'ABSPATH' ) || exit;

/** The bundled data file (from tools/harvest_spir.py + tools/parse_spir.py). */
function aoir_spir_data_file() {
	return __DIR__ . '/data/spir.json';
}

/** All papers in the data file. Cached for the length of the request. */
function aoir_spir_load_papers( $file = '' ) {
	static $cache = array();
	$file = $file ? $file : aoir_spir_data_file();
	if ( ! isset( $cache[ $file ] ) ) {
		$data           = is_readable( $file ) ? json_decode( file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$cache[ $file ] = is_array( $data ) ? $data : array();
	}
	return $cache[ $file ];
}

/** Get or create a term; returns its ID. */
function aoir_spir_term_id( $name, $taxonomy, $description = '' ) {
	$t = get_term_by( 'name', $name, $taxonomy );
	if ( $t ) {
		return (int) $t->term_id;
	}
	$r = wp_insert_term( $name, $taxonomy, array( 'description' => $description ) );
	if ( is_wp_error( $r ) ) {
		return isset( $r->error_data['term_exists'] ) ? (int) $r->error_data['term_exists'] : 0;
	}
	return (int) $r['term_id'];
}

/**
 * Create or update one paper.
 *
 * @param array $p    One record from spir.json.
 * @param bool  $pdfs Also copy the PDF into the Media Library.
 * @return string|WP_Error 'created' or 'updated'.
 */
function aoir_spir_import_paper( array $p, $pdfs = false ) {
	$existing = get_posts( array( 'post_type' => 'spir_paper', 'post_status' => 'any', 'meta_key' => 'spir_ojs_id', 'meta_value' => (string) $p['id'], 'fields' => 'ids', 'numberposts' => 1 ) );
	$date     = ! empty( $p['published'] ) ? $p['published'] . ' 12:00:00' : ( $p['year'] . '-10-01 12:00:00' );
	$postarr  = array(
		'post_type'    => 'spir_paper',
		'post_status'  => 'publish',
		'post_title'   => $p['title'],
		'post_content' => $p['abstract'] ? "<!-- wp:paragraph -->\n<p>" . esc_html( $p['abstract'] ) . "</p>\n<!-- /wp:paragraph -->" : '',
		'post_date'    => $date,
	);
	if ( $existing ) {
		$postarr['ID'] = $existing[0];
		$id            = wp_update_post( wp_slash( $postarr ), true );
		$result        = 'updated';
	} else {
		$id     = wp_insert_post( wp_slash( $postarr ), true );
		$result = 'created';
	}
	if ( is_wp_error( $id ) ) {
		return $id;
	}

	$author_ids = array();
	foreach ( $p['authors'] as $name ) {
		$author_ids[] = aoir_spir_term_id( $name, 'spir_author' );
	}
	wp_set_object_terms( $id, $author_ids, 'spir_author' );
	update_post_meta( $id, 'spir_author_order', $author_ids );
	$first = $p['authors'] ? explode( ' ', $p['authors'][0] ) : array( '' );
	update_post_meta( $id, 'spir_first_author', remove_accents( mb_strtolower( end( $first ) ) ) );

	$kw_ids = array();
	foreach ( $p['keywords'] as $k ) {
		$kw_ids[] = aoir_spir_term_id( $k, 'spir_keyword' );
	}
	wp_set_object_terms( $id, $kw_ids, 'spir_keyword' );
	if ( $p['year'] ) {
		wp_set_object_terms( $id, array( aoir_spir_term_id( (string) $p['year'], 'spir_year', $p['place'] ) ), 'spir_year' );
	}
	wp_set_object_terms( $id, array( aoir_spir_term_id( $p['type'], 'spir_type' ) ), 'spir_type' );

	update_post_meta( $id, 'spir_ojs_id', (string) $p['id'] );
	update_post_meta( $id, 'spir_ojs_url', $p['ojs_url'] );
	update_post_meta( $id, 'spir_pdf_url', $p['pdf_url'] );
	update_post_meta( $id, 'spir_doi', preg_replace( '#^https?://(dx\.)?doi\.org/#', '', $p['doi'] ) );

	// A PDF that won't copy doesn't undo the paper: it's imported, and the PDF button
	// keeps pointing at spir.aoir.org until the copy succeeds on a later run.
	if ( $pdfs && $p['pdf_url'] && ! get_post_meta( $id, 'spir_pdf_id', true ) ) {
		$pdf = aoir_spir_attach_pdf( $id, $p );
		if ( is_wp_error( $pdf ) ) {
			$GLOBALS['aoir_spir_pdf_errors'][] = $pdf->get_error_message();
		}
	}
	return $result;
}

/**
 * OJS "galley" links (/article/view/ID/GALLEY) open a viewer page; the file itself
 * is at /article/download/ID/GALLEY. Copy it into the Media Library.
 */
function aoir_spir_attach_pdf( $post_id, array $p ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	// spir.aoir.org refuses requests that identify as "WordPress" (403), so name ourselves.
	$url = str_replace( '/article/view/', '/article/download/', $p['pdf_url'] );
	$tmp = wp_tempnam( 'spir-' . $p['id'] . '.pdf' );
	$res = wp_safe_remote_get( $url, array(
		'timeout'    => 120,
		'stream'     => true,
		'filename'   => $tmp,
		'user-agent' => 'AoIR-SPIR-importer/0.1 (+' . home_url( '/spir/' ) . ')',
	) );
	$code = is_wp_error( $res ) ? 0 : wp_remote_retrieve_response_code( $res );
	$type = is_wp_error( $res ) ? '' : (string) wp_remote_retrieve_header( $res, 'content-type' );
	if ( 200 !== $code || false === strpos( $type, 'pdf' ) ) {
		wp_delete_file( $tmp );
		$why = is_wp_error( $res ) ? $res->get_error_message() : ( 200 !== $code ? 'HTTP ' . $code : 'not a PDF (' . $type . ')' );
		return new WP_Error( 'aoir_spir_pdf', 'PDF ' . $p['id'] . ': ' . $why );
	}
	$att = media_handle_sideload( array( 'name' => 'spir-' . $p['year'] . '-' . $p['id'] . '.pdf', 'tmp_name' => $tmp ), $post_id, $p['title'] );
	if ( is_wp_error( $att ) ) {
		wp_delete_file( $tmp );
		return new WP_Error( 'aoir_spir_pdf', 'PDF ' . $p['id'] . ': ' . $att->get_error_message() );
	}
	update_post_meta( $post_id, 'spir_pdf_id', $att );
	return $att;
}

/* ------------------------------------------- dashboard: Tools → Import SPIR papers */

add_action( 'admin_menu', function () {
	add_management_page( __( 'Import SPIR papers', 'aoir-spir' ), __( 'Import SPIR papers', 'aoir-spir' ), 'manage_options', 'aoir-spir-import', 'aoir_spir_import_page' );
} );

function aoir_spir_import_page() {
	$total    = count( aoir_spir_load_papers() );
	$imported = (int) wp_count_posts( 'spir_paper' )->publish;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Import SPIR papers', 'aoir-spir' ); ?></h1>
		<p><?php echo esc_html( sprintf( __( 'This plugin includes %1$s papers from spir.aoir.org. %2$s are on this site so far.', 'aoir-spir' ), number_format_i18n( $total ), number_format_i18n( $imported ) ) ); ?></p>
		<p><?php esc_html_e( 'Importing is safe to repeat: papers already here are updated, not duplicated. Keep this page open until it finishes.', 'aoir-spir' ); ?></p>
		<p><label><input type="checkbox" id="aoir-spir-pdfs"> <?php esc_html_e( 'Also copy every PDF onto this site (about 2,000 files and 1–2 GB; takes an hour or more). You can do this later.', 'aoir-spir' ); ?></label></p>
		<p><button type="button" class="button button-primary" id="aoir-spir-go"><?php esc_html_e( 'Import Papers', 'aoir-spir' ); ?></button></p>
		<p><progress id="aoir-spir-bar" max="<?php echo (int) $total; ?>" value="0" style="width:100%;max-width:520px" hidden></progress></p>
		<p id="aoir-spir-status" role="status" aria-live="polite"></p>
		<ul id="aoir-spir-errors"></ul>
	</div>
	<script>
	(function () {
		var go = document.getElementById('aoir-spir-go'), bar = document.getElementById('aoir-spir-bar'),
			status = document.getElementById('aoir-spir-status'), errs = document.getElementById('aoir-spir-errors');
		var total = <?php echo (int) $total; ?>, nonce = '<?php echo esc_js( wp_create_nonce( 'aoir_spir_import' ) ); ?>';
		var made = 0, updated = 0, failed = 0, pdfFailed = 0;
		function step(offset, pdfs) {
			var body = new FormData();
			body.append('action', 'aoir_spir_import_batch'); body.append('_ajax_nonce', nonce);
			body.append('offset', offset); body.append('pdfs', pdfs ? '1' : '');
			fetch(ajaxurl, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
				if (!r.success) throw new Error(r.data || 'Import failed');
				made += r.data.created; updated += r.data.updated; failed += r.data.errors.length; pdfFailed += r.data.pdf_errors.length;
				r.data.errors.forEach(function (e) { var li = document.createElement('li'); li.textContent = e; errs.appendChild(li); });
				r.data.pdf_errors.forEach(function (e) { var li = document.createElement('li'); li.textContent = e + ' (paper imported; PDF still links to spir.aoir.org)'; errs.appendChild(li); });
				bar.value = r.data.next;
				status.textContent = 'Imported ' + r.data.next + ' of ' + total + ' (' + made + ' new, ' + updated + ' updated' + (failed ? ', ' + failed + ' problems' : '') + (pdfFailed ? ', ' + pdfFailed + ' PDFs not copied' : '') + ').';
				if (r.data.next < total) step(r.data.next, pdfs);
				else { status.textContent += ' Done. Go to Settings → Permalinks and press Save if /spir/ shows "not found".'; go.disabled = false; }
			}).catch(function (e) {
				status.textContent = 'Stopped at ' + offset + ': ' + e.message + '. Press Import Papers to carry on.';
				go.disabled = false;
			});
		}
		go.addEventListener('click', function () {
			go.disabled = true; bar.hidden = false; errs.innerHTML = ''; made = updated = failed = pdfFailed = 0;
			status.textContent = 'Starting…';
			step(0, document.getElementById('aoir-spir-pdfs').checked);
		});
	})();
	</script>
	<?php
}

add_action( 'wp_ajax_aoir_spir_import_batch', function () {
	check_ajax_referer( 'aoir_spir_import' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Not allowed' );
	}
	$offset = isset( $_POST['offset'] ) ? max( 0, (int) $_POST['offset'] ) : 0;
	$pdfs   = ! empty( $_POST['pdfs'] );
	$size   = $pdfs ? 5 : 40;
	$papers = array_slice( aoir_spir_load_papers(), $offset, $size );
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions
	}
	wp_defer_term_counting( true );
	$out = array( 'created' => 0, 'updated' => 0, 'errors' => array(), 'pdf_errors' => array(), 'next' => $offset + count( $papers ) );
	$GLOBALS['aoir_spir_pdf_errors'] = array();
	foreach ( $papers as $p ) {
		$r = aoir_spir_import_paper( $p, $pdfs );
		if ( is_wp_error( $r ) ) {
			$out['errors'][] = $p['id'] . ': ' . $r->get_error_message();
		} else {
			$out[ $r ]++;
		}
	}
	wp_defer_term_counting( false );
	$out['pdf_errors'] = $GLOBALS['aoir_spir_pdf_errors'];
	if ( ! $papers ) {
		$out['next'] = count( aoir_spir_load_papers() );
	}
	wp_send_json_success( $out );
} );
