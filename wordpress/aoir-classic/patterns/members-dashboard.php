<?php
/**
 * Title: Members area dashboard
 * Slug: aoir-classic/members-dashboard
 * Categories: aoir-members
 * Post Types: page
 * Description: The members' home page. Put it on the Members page and give that page the "Members area" template, so only members see it.
 */
$a = aoir_services()['airl'];
$m = aoir_members_settings();
?>
<!-- wp:group {"className":"aoir-stage","style":{"spacing":{"blockGap":"26px"}},"layout":{"type":"grid","columnCount":12}} -->
<div class="wp-block-group aoir-stage">

<!-- wp:group {"metadata":{"name":"Members area"},"tagName":"section","className":"is-style-window","style":{"layout":{"columnSpan":8}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window">
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Welcome back, [aoir_member]</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"fontSize":"reading"} -->
<p class="has-reading-font-size">Everything that comes with your AoIR membership, in one place: recordings, conference registration, the member directory, your aoir.social account and your AIR-L settings.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons">
<!-- wp:button {"className":"is-style-default-action"} -->
<div class="wp-block-button is-style-default-action"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $m['profile_url'] ); ?>">My Membership</a></div>
<!-- /wp:button -->
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $m['renew_url'] ); ?>">Renew</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"At a glance"},"tagName":"section","className":"is-style-window push-down","style":{"layout":{"columnSpan":4}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window push-down">
<!-- wp:list {"className":"is-style-ruled","fontSize":"small"} -->
<ul class="wp-block-list is-style-ruled has-small-font-size">
<!-- wp:list-item --><li>Membership year renews <strong>15 January</strong></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="<?php echo esc_url( $m['profile_url'] ); ?>">Update your details</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="<?php echo esc_url( $m['profile_url'] ); ?>">Receipts and invoices</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="/contact/">Contact the office</a></li><!-- /wp:list-item -->
</ul>
<!-- /wp:list -->
<!-- wp:loginout /-->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Lecture recordings"},"tagName":"section","className":"is-style-window flush","style":{"layout":{"columnSpan":7}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window flush">
<!-- wp:table {"hasFixedLayout":false,"className":"is-style-finder"} -->
<figure class="wp-block-table is-style-finder"><table><thead><tr><th>Name</th><th>Date</th><th>Type</th></tr></thead><tbody><tr><td><a href="/2026-aoir-lecture-series/">Alternative platforms roundtable</a></td><td>1 Sep 2026</td><td>video</td></tr><tr><td><a href="/next-up-in-the-aoir-legacy-lecture-series-a-roundtable-on-ethics-in-internet-research/">Ethics in internet research roundtable</a></td><td>21 Aug 2026</td><td>video</td></tr><tr><td><a href="/2026-aoir-lecture-series/">2026 Lecture Series: all recordings</a></td><td>19 Jul 2026</td><td>folder</td></tr><tr><td><a href="/category/lecture-series/">Legacy Talk Series archive</a></td><td>2020–2025</td><td>folder</td></tr></tbody></table></figure>
<!-- /wp:table -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Conference"},"tagName":"section","className":"is-style-window","style":{"layout":{"columnSpan":5}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window">
<!-- wp:paragraph -->
<p><strong>AoIR2027 · Rimini.</strong> Members register at the member rate. Registration opens in 2027.</p>
<!-- /wp:paragraph -->
<!-- wp:list {"className":"is-style-ruled","fontSize":"small"} -->
<ul class="wp-block-list is-style-ruled has-small-font-size">
<!-- wp:list-item --><li><a href="/conference/">My conference registration</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="/sub_review_info_aoir/">Submission and review information</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="/awards/">Awards and travel scholarships</a></li><!-- /wp:list-item -->
</ul>
<!-- /wp:list -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Member directory"},"tagName":"section","className":"is-style-window","style":{"layout":{"columnSpan":6}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window">
<!-- wp:paragraph -->
<p>Find other members by name, institution or research area.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"aoir-elsewhere"} -->
<p class="aoir-elsewhere">Members choose whether they appear in the directory from their account page.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons">
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/directory/">Open the Directory</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"aoir.social"},"tagName":"section","className":"is-style-window","style":{"layout":{"columnSpan":6}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window">
<!-- wp:paragraph -->
<p>Members get a free account on <strong>aoir.social</strong>, AoIR's Mastodon server.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons">
<!-- wp:button {"className":"is-style-default-action"} -->
<div class="wp-block-button is-style-default-action"><a class="wp-block-button__link wp-element-button" href="https://aoir.social/auth/sign_up">Request an Account</a></div>
<!-- /wp:button -->
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="https://aoir.social/">Go to aoir.social</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"AIR-L settings"},"tagName":"section","className":"is-style-window","style":{"layout":{"columnSpan":6}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-window">
<!-- wp:list {"className":"is-style-ruled","fontSize":"small"} -->
<ul class="wp-block-list is-style-ruled has-small-font-size">
<!-- wp:list-item --><li><a href="<?php echo esc_url( $a['subscriptions'] ); ?>">Digest, pause or unsubscribe</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="<?php echo esc_url( $a['profile'] ); ?>">Change your list email address</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="/mailing-lists/">Read and search the archive</a></li><!-- /wp:list-item -->
</ul>
<!-- /wp:list -->
<!-- wp:paragraph {"className":"aoir-elsewhere"} -->
<p class="aoir-elsewhere">Opens on lists.aoir.org, which has a separate login for now.</p>
<!-- /wp:paragraph -->
</section>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Elections"},"tagName":"section","className":"is-style-note","style":{"layout":{"columnSpan":6}},"layout":{"type":"default"}} -->
<section class="wp-block-group is-style-note">
<!-- wp:heading {"fontSize":"medium"} -->
<h2 class="wp-block-heading has-medium-font-size">Your vote</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Current members vote in executive committee elections. Ballots go out by email; results are posted in <a href="/category/elections/">News</a>.</p>
<!-- /wp:paragraph -->
</section>
<!-- /wp:group -->

</div>
<!-- /wp:group -->
