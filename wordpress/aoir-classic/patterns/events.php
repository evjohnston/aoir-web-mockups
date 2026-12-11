<?php
/**
 * Title: Events page
 * Slug: aoir-classic/events
 * Categories: aoir
 * Post Types: page
 * Description: Upcoming AoIR events from Wild Apricot, with each event's registration form embedded below. Use on the Events page (/events/) with the "Page, full width" template.
 */
?>
<!-- wp:group {"className":"aoir-stage","style":{"spacing":{"blockGap":"26px"}},"layout":{"type":"grid","columnCount":12}} -->
<div class="wp-block-group aoir-stage">
<!-- wp:group {"metadata":{"name":"Events"},"tagName":"section","className":"is-style-window flush","style":{"layout":{"columnSpan":12}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window flush">
<!-- wp:shortcode -->
[aoir_wa_events limit="20"]
<!-- /wp:shortcode -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Registration"},"tagName":"section","className":"is-style-window flush","style":{"layout":{"columnSpan":12}},"layout":{"type":"default"},"anchor":"register"} -->
<section id="register" class="wp-block-group is-style-window flush">
<!-- wp:shortcode -->
[aoir_wa_widget name="events"]
<!-- /wp:shortcode -->
</section>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
