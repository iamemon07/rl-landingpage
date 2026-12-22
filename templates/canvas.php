<?php
/**
 * Page shell for design pages: mirrors the export's index.html (the design brings its own header and footer).
 */
defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php rls_print_head(); ?>
<?php wp_head(); ?>
</head>
<body <?php body_class( 'rls-design' ); ?>>
<?php wp_body_open(); ?>
<div id="root"></div>
<?php if ( 'article' === rls_current_route() ) : // the article's text for readers and crawlers without JavaScript ?>
<noscript><article><h1><?php echo esc_html( get_the_title() ); ?></h1><?php echo wp_kses_post( apply_filters( 'the_content', get_post_field( 'post_content', get_queried_object_id() ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals ?></article></noscript>
<?php endif; ?>
<?php rls_print_app(); ?>
<?php wp_footer(); ?>
</body>
</html>
