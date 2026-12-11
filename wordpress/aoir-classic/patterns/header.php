<?php
/**
 * Title: Menu bar
 * Slug: aoir-classic/header
 * Categories: header
 * Block Types: core/template-part/header
 * Inserter: no
 */
?>
<!-- wp:group {"className":"aoir-menubar","backgroundColor":"paper","style":{"spacing":{"padding":{"top":"3px","bottom":"3px","left":"10px","right":"10px"},"blockGap":"0"}},"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group aoir-menubar has-paper-background-color has-background" style="padding-top:3px;padding-right:10px;padding-bottom:3px;padding-left:10px">
<!-- wp:group {"style":{"spacing":{"blockGap":"6px"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group">
<!-- wp:image {"sizeSlug":"full","linkDestination":"custom","className":"aoir-logo is-style-plain"} -->
<figure class="wp-block-image size-full aoir-logo is-style-plain"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/aoir-mark.svg' ) ); ?>" alt="AoIR home"/></a></figure>
<!-- /wp:image -->
<!-- wp:navigation {"overlayMenu":"mobile","layout":{"type":"flex","flexWrap":"nowrap"},"style":{"spacing":{"blockGap":"0"}}} -->
<!-- wp:navigation-link {"label":"About","url":"/about/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"News","url":"/news/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Conference","url":"/conference/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Events","url":"/events/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Publications","url":"/publications/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"AIR-L","url":"/mailing-lists/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Membership","url":"/membership/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Awards","url":"/awards/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Ethics","url":"/ethics/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Shop","url":"/shop/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Members","url":"/members/","kind":"custom"} /-->
<!-- /wp:navigation -->
</div>
<!-- /wp:group -->
<!-- wp:loginout /-->
</div>
<!-- /wp:group -->
