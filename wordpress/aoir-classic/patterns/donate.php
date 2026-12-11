<?php
/**
 * Title: Donate page
 * Slug: aoir-classic/donate
 * Categories: aoir
 * Post Types: page
 * Description: Wild Apricot's donation form inside a window. Use on the Donate page (/donate/) with the "Page, full width" template.
 */
?>
<!-- wp:group {"className":"aoir-stage","style":{"spacing":{"blockGap":"26px"}},"layout":{"type":"grid","columnCount":12}} -->
<div class="wp-block-group aoir-stage">
<!-- wp:group {"metadata":{"name":"Donate"},"tagName":"section","className":"is-style-window","style":{"layout":{"columnSpan":5}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window">
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Support the AoIR Community</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"fontSize":"reading"} -->
<p class="has-reading-font-size">Each year AoIR offers conference fee waivers and travel stipends, especially for scholars from South America, Africa, the Asia Pacific and other underrepresented areas, cultures and identities.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>The AoIR Conference Scholarship Fund lets members add to the number of grants. A donation of any size helps researchers attend the conference and enriches it for everyone.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">AoIR is a 501(c)(3) non-profit in the USA, so donations can bring US taxpayers tax benefits. Payment is handled by Wild Apricot, AoIR's membership system, and you'll get a receipt by email.</p>
<!-- /wp:paragraph -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Donation"},"tagName":"section","className":"is-style-window flush","style":{"layout":{"columnSpan":7}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window flush">
<!-- wp:shortcode -->
[aoir_wa_widget name="donate"]
<!-- /wp:shortcode -->
</section>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
