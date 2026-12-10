<?php
/**
 * WP-CLI: import SPIR papers.
 *
 *   wp aoir-spir import spir.json               # create or update every paper (safe to re-run)
 *   wp aoir-spir import spir.json --pdfs        # also copy each PDF into the Media Library
 *   wp aoir-spir import spir.json --limit=20    # try a few first
 *
 * spir.json comes from tools/harvest_spir.py + tools/parse_spir.py in the mockups repo.
 *
 * @package aoir-spir
 */

defined( 'ABSPATH' ) || exit;

class AoIR_SPIR_CLI {

	/**
	 * Import papers from a spir.json file.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to spir.json.
	 *
	 * [--pdfs]
	 * : Download each paper's PDF into the Media Library (slow: about 2,000 files).
	 *
	 * [--limit=<n>]
	 * : Only import the first n papers.
	 */
	public function import( $args, $assoc ) {
		$papers = json_decode( file_get_contents( $args[0] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $papers ) ) {
			WP_CLI::error( 'Could not read ' . $args[0] );
		}
		if ( ! empty( $assoc['limit'] ) ) {
			$papers = array_slice( $papers, 0, (int) $assoc['limit'] );
		}
		$pdfs = ! empty( $assoc['pdfs'] );
		if ( $pdfs ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		wp_defer_term_counting( true );
		$progress = WP_CLI\Utils\make_progress_bar( 'Importing SPIR papers', count( $papers ) );
		$made = 0;
		$updated = 0;

		foreach ( $papers as $p ) {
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
				$id            = wp_update_post( $postarr, true );
				$updated++;
			} else {
				$id = wp_insert_post( $postarr, true );
				$made++;
			}
			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( $p['id'] . ': ' . $id->get_error_message() );
				$progress->tick();
				continue;
			}

			// Authors, in order.
			$author_ids = array();
			foreach ( $p['authors'] as $name ) {
				$author_ids[] = $this->term( $name, 'spir_author' );
			}
			wp_set_object_terms( $id, $author_ids, 'spir_author' );
			update_post_meta( $id, 'spir_author_order', $author_ids );
			$first = $p['authors'] ? explode( ' ', $p['authors'][0] ) : array( '' );
			update_post_meta( $id, 'spir_first_author', remove_accents( mb_strtolower( end( $first ) ) ) );

			wp_set_object_terms( $id, array_map( function ( $k ) { return $this->term( $k, 'spir_keyword' ); }, $p['keywords'] ), 'spir_keyword' );
			if ( $p['year'] ) {
				wp_set_object_terms( $id, array( $this->term( (string) $p['year'], 'spir_year', $p['place'] ) ), 'spir_year' );
			}
			wp_set_object_terms( $id, array( $this->term( $p['type'], 'spir_type' ) ), 'spir_type' );

			update_post_meta( $id, 'spir_ojs_id', (string) $p['id'] );
			update_post_meta( $id, 'spir_ojs_url', $p['ojs_url'] );
			update_post_meta( $id, 'spir_pdf_url', $p['pdf_url'] );
			update_post_meta( $id, 'spir_doi', preg_replace( '#^https?://(dx\.)?doi\.org/#', '', $p['doi'] ) );

			if ( $pdfs && $p['pdf_url'] && ! get_post_meta( $id, 'spir_pdf_id', true ) ) {
				$this->attach_pdf( $id, $p );
			}
			$progress->tick();
		}
		$progress->finish();
		wp_defer_term_counting( false );
		WP_CLI::success( sprintf( '%d papers created, %d updated.', $made, $updated ) );
	}

	/** Get or create a term; returns its ID. */
	private function term( $name, $taxonomy, $description = '' ) {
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
	 * OJS "galley" links (/article/view/ID/GALLEY) open a viewer page; the file itself
	 * is at /article/download/ID/GALLEY. Copy it into the Media Library.
	 */
	private function attach_pdf( $post_id, $p ) {
		$url = str_replace( '/article/view/', '/article/download/', $p['pdf_url'] );
		$tmp = download_url( $url, 120 );
		if ( is_wp_error( $tmp ) ) {
			WP_CLI::warning( 'PDF ' . $p['id'] . ': ' . $tmp->get_error_message() );
			return;
		}
		$file = array( 'name' => 'spir-' . $p['year'] . '-' . $p['id'] . '.pdf', 'tmp_name' => $tmp );
		$att  = media_handle_sideload( $file, $post_id, $p['title'] );
		if ( is_wp_error( $att ) ) {
			wp_delete_file( $tmp );
			WP_CLI::warning( 'PDF ' . $p['id'] . ': ' . $att->get_error_message() );
			return;
		}
		update_post_meta( $post_id, 'spir_pdf_id', $att );
		sleep( 1 ); // be gentle with the old server
	}
}

WP_CLI::add_command( 'aoir-spir', 'AoIR_SPIR_CLI' );
