<?php
/**
 * WP-CLI: import SPIR papers (the same import as Tools → Import SPIR papers).
 *
 *   wp aoir-spir import                 # the bundled data/spir.json; safe to re-run
 *   wp aoir-spir import --pdfs          # also copy each PDF into the Media Library
 *   wp aoir-spir import --limit=20      # try a few first
 *   wp aoir-spir import other.json      # a different data file
 *
 * @package aoir-spir
 */

defined( 'ABSPATH' ) || exit;

class AoIR_SPIR_CLI {

	/**
	 * Import papers.
	 *
	 * ## OPTIONS
	 *
	 * [<file>]
	 * : A spir.json file. Defaults to the one bundled with the plugin.
	 *
	 * [--pdfs]
	 * : Download each paper's PDF into the Media Library (slow: about 2,000 files).
	 *
	 * [--limit=<n>]
	 * : Only import the first n papers.
	 */
	public function import( $args, $assoc ) {
		$papers = aoir_spir_load_papers( isset( $args[0] ) ? $args[0] : '' );
		if ( ! $papers ) {
			WP_CLI::error( 'No papers found in ' . ( isset( $args[0] ) ? $args[0] : aoir_spir_data_file() ) );
		}
		if ( ! empty( $assoc['limit'] ) ) {
			$papers = array_slice( $papers, 0, (int) $assoc['limit'] );
		}
		$pdfs = ! empty( $assoc['pdfs'] );
		wp_defer_term_counting( true );
		$progress = WP_CLI\Utils\make_progress_bar( 'Importing SPIR papers', count( $papers ) );
		$count    = array( 'created' => 0, 'updated' => 0 );
		$GLOBALS['aoir_spir_pdf_errors'] = array();
		foreach ( $papers as $p ) {
			$r = aoir_spir_import_paper( $p, $pdfs );
			if ( is_wp_error( $r ) ) {
				WP_CLI::warning( $p['id'] . ': ' . $r->get_error_message() );
			} else {
				$count[ $r ]++;
			}
			if ( $pdfs ) {
				sleep( 1 ); // be gentle with the old server
			}
			$progress->tick();
		}
		$progress->finish();
		wp_defer_term_counting( false );
		foreach ( $GLOBALS['aoir_spir_pdf_errors'] as $e ) {
			WP_CLI::warning( $e . ' (paper imported; PDF still links to spir.aoir.org)' );
		}
		WP_CLI::success( sprintf( '%d papers created, %d updated.', $count['created'], $count['updated'] ) );
	}
}

WP_CLI::add_command( 'aoir-spir', 'AoIR_SPIR_CLI' );
