<?php
/**
 * Title: Home page windows
 * Slug: aoir-classic/home
 * Categories: aoir
 * Inserter: yes
 * Description: Welcome, membership, news, AIR-L, a note and SPIR, arranged on a 12-column desktop.
 */
$airl = aoir_services()['airl'];
?>
<!-- wp:group {"className":"aoir-stage","style":{"spacing":{"blockGap":"26px"}},"layout":{"type":"grid","columnCount":12}} -->
<div class="wp-block-group aoir-stage">

<!-- wp:group {"metadata":{"name":"Welcome to AoIR"},"tagName":"section","className":"is-style-window row-2","style":{"layout":{"columnSpan":8}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window row-2">
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Association of Internet Researchers</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">est. 1998 · 27 annual meetings · an international, interdisciplinary community</p>
<!-- /wp:paragraph -->
<!-- wp:group {"className":"is-style-band","style":{"spacing":{"blockGap":"10px"}},"layout":{"type":"flex","flexWrap":"wrap"}} -->
<div class="wp-block-group is-style-band">
<!-- wp:paragraph {"className":"is-style-chip"} -->
<p class="is-style-chip">Next annual meeting · the 28th</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"is-style-slab"} -->
<p class="is-style-slab">AoIR2027 · Rimini, Italy</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:image {"sizeSlug":"full"} -->
<figure class="wp-block-image size-full"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/conferences/rimini-wide.png' ) ); ?>" alt="The Ponte di Tiberio, a Roman bridge over the Marecchia in Rimini"/><figcaption class="wp-element-caption">Ponte di Tiberio, Rimini. Photo: Terragio67, <a href="https://creativecommons.org/licenses/by-sa/4.0">CC BY-SA 4.0</a></figcaption></figure>
<!-- /wp:image -->
<!-- wp:paragraph {"fontSize":"reading"} -->
<p class="has-reading-font-size"><strong>17–20 November 2027.</strong> More information will be available here in the new year. Thank you to everyone who came to #AoIR2026 in Mexico City, 14–17 October 2026.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"right"}} -->
<div class="wp-block-buttons">
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/past-conferences/">Past Conferences…</a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"is-style-default-action"} -->
<div class="wp-block-button is-style-default-action"><a class="wp-block-button__link wp-element-button" href="/conference/">Conference Info</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Membership"},"tagName":"section","className":"is-style-window push-down","style":{"layout":{"columnSpan":4}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window push-down">
<!-- wp:paragraph -->
<p>Membership runs from <strong>$15</strong> (non-OECD) to <strong>$65</strong> (standard) a year.</p>
<!-- /wp:paragraph -->
<!-- wp:group {"className":"is-style-inset","layout":{"type":"default"}} -->
<div class="wp-block-group is-style-inset">
<!-- wp:list {"className":"is-style-ruled","fontSize":"small"} -->
<ul class="wp-block-list is-style-ruled has-small-font-size">
<!-- wp:list-item --><li>Conference discount</li><!-- /wp:list-item -->
<!-- wp:list-item --><li>Members-only talks and recordings</li><!-- /wp:list-item -->
<!-- wp:list-item --><li>aoir.social account</li><!-- /wp:list-item -->
<!-- wp:list-item --><li>Book and journal discounts</li><!-- /wp:list-item -->
<!-- wp:list-item --><li>A vote</li><!-- /wp:list-item -->
</ul>
<!-- /wp:list -->
</div>
<!-- /wp:group -->
<!-- wp:buttons -->
<div class="wp-block-buttons">
<!-- wp:button {"className":"is-style-default-action"} -->
<div class="wp-block-button is-style-default-action"><a class="wp-block-button__link wp-element-button" href="/membership/">Join AoIR</a></div>
<!-- /wp:button -->
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/members/">Members Area</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Scrapbook"},"tagName":"section","className":"is-style-window flush","style":{"layout":{"columnSpan":4}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window flush">
<!-- wp:shortcode -->
[aoir_scrapbook start="0"]
<!-- /wp:shortcode -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"News"},"tagName":"section","className":"is-style-window flush","style":{"layout":{"columnSpan":7}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window flush">
<!-- wp:pattern {"slug":"aoir-classic/news-list"} /-->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"AIR-L"},"tagName":"section","className":"is-style-window flush","style":{"layout":{"columnSpan":5}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window flush">
<!-- wp:group {"className":"infobar","layout":{"type":"default"}} -->
<div class="wp-block-group infobar">
<!-- wp:paragraph -->
<p>Latest on the mailing list</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>7,500+ subscribers</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:rss {"feedURL":"<?php echo esc_url( $airl['feed'] ); ?>","itemsToShow":6,"displayDate":true,"className":"is-style-finder"} /-->
<!-- wp:group {"style":{"spacing":{"padding":{"top":"12px","bottom":"16px","left":"16px","right":"16px"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group" style="padding-top:12px;padding-right:16px;padding-bottom:16px;padding-left:16px">
<!-- wp:shortcode -->
[aoir_search service="airl"]
<!-- /wp:shortcode -->
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size"><a href="/mailing-lists/">Everything AIR-L</a> · <a href="/members/#airl">My settings</a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Note"},"tagName":"section","className":"is-style-note","style":{"layout":{"columnSpan":6}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-note">
<!-- wp:heading {"fontSize":"medium"} -->
<h2 class="wp-block-heading has-medium-font-size">Two calls are open.</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><strong>Host AoIR2029 or AoIR2030:</strong> the 30th and 31st annual meetings are looking for conference committees.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><strong>2027 Flashpoint Symposium:</strong> proposals are open.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"right"}} -->
<div class="wp-block-buttons">
<!-- wp:button {"className":"is-style-default-action"} -->
<div class="wp-block-button is-style-default-action"><a class="wp-block-button__link wp-element-button" href="/aoir2028-expression-of-interest/">Read the Calls</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Conference papers (SPIR)"},"tagName":"section","className":"is-style-window flush","style":{"layout":{"columnSpan":6}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window flush">
<!-- wp:group {"className":"infobar","layout":{"type":"default"}} -->
<div class="wp-block-group infobar">
<!-- wp:paragraph -->
<p>Selected Papers of Internet Research</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Open access</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:query {"queryId":12,"query":{"perPage":4,"pages":0,"offset":0,"postType":"spir_paper","order":"desc","orderBy":"date","inherit":false},"className":"finder"} -->
<div class="wp-block-query finder">
<!-- wp:post-template -->
<!-- wp:group {"className":"aoir-finder-row aoir-finder-row--two","layout":{"type":"default"}} -->
<div class="wp-block-group aoir-finder-row aoir-finder-row--two">
<!-- wp:post-title {"level":3,"isLink":true} /-->
<!-- wp:post-terms {"term":"spir_year"} /-->
</div>
<!-- /wp:group -->
<!-- /wp:post-template -->
</div>
<!-- /wp:query -->
<!-- wp:group {"style":{"spacing":{"padding":{"top":"12px","bottom":"16px","left":"16px","right":"16px"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group" style="padding-top:12px;padding-right:16px;padding-bottom:16px;padding-left:16px">
<!-- wp:shortcode -->
[aoir_search service="spir"]
<!-- /wp:shortcode -->
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size"><a href="/spir/">Browse all 2,021 papers</a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->

</div>
<!-- /wp:group -->
