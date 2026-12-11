<?php
/**
 * Title: News list (Finder style)
 * Slug: aoir-classic/news-list
 * Categories: aoir, query
 * Description: Latest posts as a Finder list. Put it inside a Window with the class "flush".
 */
?>
<!-- wp:query {"queryId":11,"query":{"perPage":15,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"finder"} -->
<div class="wp-block-query finder">
<!-- wp:group {"className":"aoir-finder-head","layout":{"type":"default"}} -->
<div class="wp-block-group aoir-finder-head">
<!-- wp:paragraph -->
<p>Name</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Date</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Type</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:post-template -->
<!-- wp:group {"className":"aoir-finder-row","layout":{"type":"default"}} -->
<div class="wp-block-group aoir-finder-row">
<!-- wp:post-title {"level":3,"isLink":true} /-->
<!-- wp:post-date {"format":"j M Y"} /-->
<!-- wp:post-terms {"term":"category"} /-->
</div>
<!-- /wp:group -->
<!-- /wp:post-template -->
</div>
<!-- /wp:query -->
<!-- wp:buttons {"style":{"spacing":{"padding":{"top":"14px","bottom":"16px","left":"16px","right":"16px"}}},"layout":{"type":"flex","justifyContent":"right"}} -->
<div class="wp-block-buttons" style="padding-top:14px;padding-right:16px;padding-bottom:16px;padding-left:16px">
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/news/">All News…</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
