<?php
/**
 * Title: Photo Archive page
 * Slug: aoir-classic/photo-archive
 * Categories: aoir
 * Post Types: page
 * Description: AoIR in pictures: every approved community photo, the upload form for members, and a Scrapbook. Use on the Photo Archive page (/photos/) with the "Page, full width" template. Approve photos under Media → Community photos.
 */
?>
<!-- wp:group {"className":"aoir-stage","style":{"spacing":{"blockGap":"26px"}},"layout":{"type":"grid","columnCount":12}} -->
<div class="wp-block-group aoir-stage">
<!-- wp:group {"metadata":{"name":"Photo Archive"},"tagName":"section","className":"is-style-window","style":{"layout":{"columnSpan":8}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window">
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">AoIR in pictures</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"fontSize":"reading"} -->
<p class="has-reading-font-size">Panels, poster sessions, coffee breaks and conference dinners from 27 years of annual meetings. Members can add their own photos; an editor looks at each one before it appears here and in the Scrapbook windows around the site.</p>
<!-- /wp:paragraph -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Add Your Photos"},"tagName":"section","className":"is-style-window push-down","style":{"layout":{"columnSpan":4}},"layout":{"type":"default"},"anchor":"add"} -->
<section id="add" class="wp-block-group is-style-window push-down">
<!-- wp:shortcode -->
[aoir_photo_upload]
<!-- /wp:shortcode -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"All Photos"},"tagName":"section","className":"is-style-window","style":{"layout":{"columnSpan":8}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window">
<!-- wp:shortcode -->
[aoir_photo_archive]
<!-- /wp:shortcode -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Scrapbook"},"tagName":"section","className":"is-style-window flush","style":{"layout":{"columnSpan":4}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window flush">
<!-- wp:shortcode -->
[aoir_scrapbook start="2"]
<!-- /wp:shortcode -->
</section>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
