<?php
/**
 * Title: Shop page
 * Slug: aoir-classic/shop
 * Categories: aoir
 * Post Types: page
 * Description: AoIR merch from Fourthwall. Needs the storefront token in Settings → AoIR shop. Use on a "Shop" page with the "Page, full width" template.
 */
?>
<!-- wp:group {"className":"aoir-stage","style":{"spacing":{"blockGap":"26px"}},"layout":{"type":"grid","columnCount":12}} -->
<div class="wp-block-group aoir-stage">
<!-- wp:group {"metadata":{"name":"Shop"},"tagName":"section","className":"is-style-window","style":{"layout":{"columnSpan":12}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window">
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Shop AoIR merch</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"fontSize":"reading"} -->
<p class="has-reading-font-size">Shirts, mugs, stickers and conference patches, designed by and for internet researchers. Payment, printing and shipping are handled by Fourthwall, AoIR's merch partner.</p>
<!-- /wp:paragraph -->
</section>
<!-- /wp:group -->
<!-- wp:group {"metadata":{"name":"AoIR2026 Regenerations"},"tagName":"section","className":"is-style-window","style":{"layout":{"columnSpan":12}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window">
<!-- wp:shortcode -->
[aoir_shop collection="aoir2026" limit="8"]
<!-- /wp:shortcode -->
</section>
<!-- /wp:group -->
<!-- wp:group {"metadata":{"name":"Everything"},"tagName":"section","className":"is-style-window","style":{"layout":{"columnSpan":12}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window">
<!-- wp:shortcode -->
[aoir_shop collection="all" limit="24"]
<!-- /wp:shortcode -->
</section>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
