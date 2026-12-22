<?php
/**
 * Blog (user, Nov 13): the Blog page lists the posts published under Dashboard > Posts, and every post opens in the
 * design's own article page (route "article") at its normal WordPress address. Nothing is stored by the plugin:
 * posts are read as they are, on each request.
 */

defined( 'ABSPATH' ) || exit;

/** True on a single post the visitor may see (published, or an editor's preview). */
function rls_is_article() {
	if ( ! is_singular( 'post' ) ) {
		return false;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	return 'publish' === $post->post_status || ( is_preview() && current_user_can( 'edit_post', $post->ID ) );
}

/** Plain text: tags stripped, entities decoded, so the app prints it as text. */
function rls_plain( $html ) {
	return trim( html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
}

/** One post as the blog list and the article page use it. */
function rls_post_card( $post ) {
	$post  = get_post( $post );
	$thumb = get_post_thumbnail_id( $post );
	$cats  = array();
	foreach ( (array) get_the_category( $post->ID ) as $cat ) {
		if ( 'uncategorized' !== $cat->slug ) {
			$cats[] = rls_plain( $cat->name );
		}
	}
	// summary: the post's own excerpt, else the first words of its text (its paragraphs; headings, lists and tables left out)
	$body    = strip_shortcodes( $post->post_content );
	$text    = preg_match_all( '#<p[^>]*>(.*?)</p>#is', $body, $m ) ? implode( ' ', $m[1] ) : $body;
	$excerpt = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( $text, 28, '…' );
	$words   = str_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) );
	return array(
		'id'      => (int) $post->ID,
		'title'   => rls_plain( get_the_title( $post ) ),
		'excerpt' => rls_plain( $excerpt ),
		'date'    => get_the_date( 'M j, Y', $post ),
		'iso'     => get_the_date( 'c', $post ),
		'link'    => get_permalink( $post ),
		'image'   => $thumb ? (string) wp_get_attachment_image_url( $thumb, 'large' ) : '',
		'alt'     => $thumb ? rls_plain( get_post_meta( $thumb, '_wp_attachment_image_alt', true ) ) : '',
		'cats'    => $cats,
		'mins'    => max( 1, (int) round( $words / 220 ) ),
	);
}

/** Blog page data: every published post, newest first, and the categories in use. */
function rls_blog_data() {
	$ids   = get_posts(
		array(
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'numberposts'      => 300,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'fields'           => 'ids',
			'suppress_filters' => false,
		)
	);
	$posts = array_map( 'rls_post_card', $ids );
	$cats  = array();
	foreach ( $posts as $p ) {
		foreach ( $p['cats'] as $c ) {
			$cats[ $c ] = true;
		}
	}
	return array(
		'posts' => $posts,
		'cats'  => array_keys( $cats ),
	);
}

/** Article page data: the post itself with its rendered content, and three more recent posts. */
function rls_article_data() {
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return null;
	}
	$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	setup_postdata( $post );
	$html = apply_filters( 'the_content', get_the_content( null, false, $post ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
	wp_reset_postdata();
	$data             = rls_post_card( $post );
	$data['html']     = str_replace( ']]>', ']]&gt;', $html );
	$data['modified'] = get_the_modified_date( 'M j, Y', $post );
	$thumb            = get_post_thumbnail_id( $post );
	$data['cover']    = $thumb ? (string) wp_get_attachment_image_url( $thumb, 'full' ) : '';
	$data['caption']  = $thumb ? rls_plain( wp_get_attachment_caption( $thumb ) ) : '';
	$more             = get_posts(
		array(
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'numberposts'      => 3,
			'post__not_in'     => array( $post->ID ),
			'fields'           => 'ids',
			'suppress_filters' => false,
		)
	);
	$data['related'] = array_map( 'rls_post_card', $more );
	$data['comments'] = rls_article_comments( $post );
	return $data;
}

/**
 * Comments (user, Nov 14): the article page shows approved comments and a form, following WordPress's own settings
 * exactly: each post's "Allow comments" box, Settings → Discussion (moderation, name and email required, must be
 * logged in, threading) and any anti-spam plugin. Nothing here overrides them.
 */
function rls_comment_item( WP_Comment $c ) {
	return array(
		'id'     => (int) $c->comment_ID,
		'parent' => (int) $c->comment_parent,
		'author' => rls_plain( get_comment_author( $c ) ),
		'date'   => get_comment_date( 'M j, Y', $c ),
		'iso'    => get_comment_date( 'c', $c ),
		'html'   => wp_kses_post( apply_filters( 'comment_text', get_comment_text( $c ), $c, array() ) ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		// RemitLand staff (user, Nov 14): written while logged in by someone who can moderate comments (Administrators,
		// Editors). Based on the account, never on the name typed, so visitors can't borrow the RemitLand avatar.
		'staff'  => $c->user_id > 0 && user_can( (int) $c->user_id, 'moderate_comments' ),
	);
}

function rls_article_comments( WP_Post $post ) {
	$list = get_comments(
		array(
			'post_id' => $post->ID,
			'status'  => 'approve',
			'type'    => 'comment',
			'order'   => 'ASC',
			'number'  => 500,
		)
	);
	$user = wp_get_current_user();
	return array(
		'open'      => comments_open( $post ),
		'items'     => array_map( 'rls_comment_item', $list ),
		'nameEmail' => (bool) get_option( 'require_name_email' ),
		'mustLogIn' => (bool) get_option( 'comment_registration' ) && ! is_user_logged_in(),
		'loginUrl'  => wp_login_url( get_permalink( $post ) ),
		'user'      => $user->exists() ? $user->display_name : '',
		'nonce'     => $user->exists() ? wp_create_nonce( 'wp_rest' ) : '',
		'depth'     => get_option( 'thread_comments' ) ? max( 2, (int) get_option( 'thread_comments_depth', 5 ) ) : 1,
		'endpoint'  => rest_url( 'remitland/v1/comment' ),
	);
}

add_action( 'rest_api_init', 'rls_register_comment_route' );
function rls_register_comment_route() {
	register_rest_route(
		'remitland/v1',
		'/comment',
		array(
			'methods'             => 'POST',
			'callback'            => 'rls_handle_comment',
			'permission_callback' => '__return_true',
		)
	);
}

/** One comment from the article page, through WordPress's own wp_handle_comment_submission(). */
function rls_handle_comment( WP_REST_Request $req ) {
	// same spam trap as the contact form: bots fill the hidden field or submit instantly; they get a normal reply
	if ( '' !== trim( (string) $req->get_param( 'website' ) ) || (int) $req->get_param( 'elapsed' ) < 2500 ) {
		return new WP_REST_Response( array( 'ok' => true, 'status' => 'pending' ), 200 );
	}
	$comment = wp_handle_comment_submission(
		array(
			'comment_post_ID' => (int) $req->get_param( 'post' ),
			'author'          => mb_substr( (string) $req->get_param( 'author' ), 0, 120 ),
			'email'           => mb_substr( (string) $req->get_param( 'email' ), 0, 254 ),
			'url'             => '',
			'comment'         => (string) $req->get_param( 'comment' ),
			'comment_parent'  => (int) $req->get_param( 'parent' ),
		)
	);
	if ( is_wp_error( $comment ) ) {
		$data = $comment->get_error_data();
		$code = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : ( is_int( $data ) ? $data : 400 );
		return new WP_REST_Response( array( 'ok' => false, 'message' => wp_strip_all_tags( $comment->get_error_message() ) ), $code >= 400 ? $code : 400 );
	}
	$approved = '1' === (string) $comment->comment_approved;
	return new WP_REST_Response(
		array(
			'ok'      => true,
			'status'  => $approved ? 'approved' : 'pending',
			'comment' => $approved ? rls_comment_item( $comment ) : null,
		),
		200
	);
}

/** Search engines and link previews: the post's own summary and image (skipped when an SEO plugin handles it). */
function rls_article_head() {
	if ( rls_seo_plugin_active() ) {
		return;
	}
	$card = rls_post_card( get_queried_object() );
	echo '<meta name="description" content="' . esc_attr( $card['excerpt'] ) . '">' . "\n";
	echo '<meta property="og:type" content="article">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $card['title'] ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $card['excerpt'] ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $card['link'] ) . '">' . "\n";
	if ( $card['image'] ) {
		echo '<meta property="og:image" content="' . esc_url( $card['image'] ) . '">' . "\n";
	}
}
