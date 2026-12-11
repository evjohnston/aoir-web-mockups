<?php
/**
 * Title: AIR-L hub page
 * Slug: aoir-classic/airl-hub
 * Categories: aoir
 * Post Types: page
 * Description: Everything about the AIR-L mailing list in one page: latest threads, archive search, subscribe and settings. Use on the Mailing List page with the "Page, full width" template.
 */
$a = aoir_services()['airl'];
?>
<!-- wp:group {"className":"aoir-stage","style":{"spacing":{"blockGap":"26px"}},"layout":{"type":"grid","columnCount":12}} -->
<div class="wp-block-group aoir-stage">

<!-- wp:group {"metadata":{"name":"AIR-L"},"tagName":"section","className":"is-style-window","style":{"layout":{"columnSpan":7}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window">
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">AIR-L mailing list</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"fontSize":"reading"} -->
<p class="has-reading-font-size">AIR-L is AoIR's free, open mailing list, with more than 7,500 subscribers. It carries calls for papers, jobs, events and discussion across internet research. You don't need to be an AoIR member to join.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons">
<!-- wp:button {"className":"is-style-default-action"} -->
<div class="wp-block-button is-style-default-action"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $a['info'] ); ?>">Subscribe</a></div>
<!-- /wp:button -->
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $a['subscriptions'] ); ?>">Change My Settings</a></div>
<!-- /wp:button -->
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $a['post'] ); ?>">Post to the List</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
<!-- wp:paragraph {"className":"aoir-elsewhere"} -->
<p class="aoir-elsewhere">Subscribing and settings open on lists.aoir.org, which has its own login for now.</p>
<!-- /wp:paragraph -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Search the archive"},"tagName":"section","className":"is-style-window push-down","style":{"layout":{"columnSpan":5}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window push-down">
<!-- wp:shortcode -->
[aoir_search service="airl" label="Search the whole AIR-L archive"]
<!-- /wp:shortcode -->
<!-- wp:list {"className":"is-style-ruled","fontSize":"small"} -->
<ul class="wp-block-list is-style-ruled has-small-font-size">
<!-- wp:list-item --><li><a href="<?php echo esc_url( $a['archive'] ); ?>">Browse the archive by month</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="<?php echo esc_url( $a['latest'] ); ?>">Most recent threads</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="<?php echo esc_url( $a['feed'] ); ?>">RSS feed</a></li><!-- /wp:list-item -->
</ul>
<!-- /wp:list -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Latest threads"},"tagName":"section","className":"is-style-window flush row-2","style":{"layout":{"columnSpan":8}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window flush row-2">
<!-- wp:rss {"feedURL":"<?php echo esc_url( $a['feed'] ); ?>","itemsToShow":15,"displayDate":true,"displayAuthor":true,"className":"is-style-finder"} /-->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Your subscription"},"tagName":"section","className":"is-style-window","style":{"layout":{"columnSpan":4}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window">
<!-- wp:list {"className":"is-style-ruled","fontSize":"small"} -->
<ul class="wp-block-list is-style-ruled has-small-font-size">
<!-- wp:list-item --><li><a href="<?php echo esc_url( $a['subscriptions'] ); ?>">Digest or every message</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="<?php echo esc_url( $a['subscriptions'] ); ?>">Pause mail or unsubscribe</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="<?php echo esc_url( $a['profile'] ); ?>">Change your email address</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="<?php echo esc_url( $a['signup'] ); ?>">Create a lists.aoir.org account</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="/mailing-list-rules-and-etiquette/">Rules and etiquette</a></li><!-- /wp:list-item -->
</ul>
<!-- /wp:list -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Scrapbook"},"tagName":"section","className":"is-style-window flush","style":{"layout":{"columnSpan":4}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window flush">
<!-- wp:shortcode -->
[aoir_scrapbook start="5"]
<!-- /wp:shortcode -->
</section>
<!-- /wp:group -->


</div>
<!-- /wp:group -->
