<?php
/**
 * Lab Notes theme functions.
 *
 * @package Lab_Notes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lab_notes_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
	add_theme_support(
		'html5',
		array(
			'caption',
			'comment-form',
			'comment-list',
			'gallery',
			'navigation-widgets',
			'search-form',
			'style',
			'script',
		)
	);

	register_nav_menus(
		array(
			'topics' => __( 'Topic Links', 'lab-notes' ),
		)
	);
}
add_action( 'after_setup_theme', 'lab_notes_setup' );

function lab_notes_scripts() {
	wp_enqueue_style(
		'lab-notes-fonts',
		'https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&family=Noto+Sans+Mono:wght@400;500;600&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'lab-notes-style',
		get_stylesheet_uri(),
		array( 'lab-notes-fonts' ),
		wp_get_theme()->get( 'Version' )
	);

	wp_enqueue_script(
		'lab-notes-profile-menu',
		get_theme_file_uri( 'assets/js/profile-menu.js' ),
		array(),
		wp_get_theme()->get( 'Version' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_enqueue_script(
		'lab-notes-profile-rotation',
		get_theme_file_uri( 'assets/js/profile-rotation.js' ),
		array(),
		wp_get_theme()->get( 'Version' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'lab_notes_scripts' );

function lab_notes_block_editor_assets() {
	wp_enqueue_script(
		'lab-notes-editor-blocks',
		get_theme_file_uri( 'assets/js/editor-blocks.js' ),
		array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);
}
add_action( 'enqueue_block_editor_assets', 'lab_notes_block_editor_assets' );

/**
 * Returns the URLs of every profile image, ordered so today's image comes first.
 */
function lab_notes_profile_images() {
	$image_dir   = get_theme_file_path( 'assets/profile-pic' );
	$image_paths = array();

	if ( ! is_dir( $image_dir ) ) {
		return array();
	}

	foreach ( new DirectoryIterator( $image_dir ) as $file ) {
		if ( $file->isDot() || ! $file->isFile() ) {
			continue;
		}

		$extension = strtolower( $file->getExtension() );

		if ( in_array( $extension, array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ), true ) ) {
			$image_paths[] = $file->getPathname();
		}
	}

	if ( empty( $image_paths ) ) {
		return array();
	}

	sort( $image_paths, SORT_NATURAL | SORT_FLAG_CASE );

	$index       = (int) current_time( 'Ymd' ) % count( $image_paths );
	$image_paths = array_merge( array_slice( $image_paths, $index ), array_slice( $image_paths, 0, $index ) );

	return array_map(
		function ( $path ) {
			return get_theme_file_uri( 'assets/profile-pic/' . basename( $path ) );
		},
		$image_paths
	);
}

function lab_notes_get_entry_type( $post_id ) {
	$categories = get_the_category( $post_id );

	if ( empty( $categories ) ) {
		return array(
			'label' => __( 'Note', 'lab-notes' ),
			'class' => 'note',
		);
	}

	$category = $categories[0];
	$slug     = sanitize_html_class( $category->slug );
	$classes  = array(
		'note'     => 'note',
		'notes'    => 'note',
		'project'  => 'project',
		'projects' => 'project',
		'skill'    => 'skill',
		'skills'   => 'skill',
		'long'     => 'long',
		'longform' => 'long',
	);

	return array(
		'label' => $category->name,
		'class' => $classes[ $slug ] ?? 'note',
	);
}

function lab_notes_get_category_names( $post_id ) {
	$categories = get_the_category( $post_id );

	if ( empty( $categories ) ) {
		return __( 'Entry', 'lab-notes' );
	}

	return implode(
		', ',
		wp_list_pluck( $categories, 'name' )
	);
}

function lab_notes_remove_duplicate_feature_image( $content, $post_id ) {
	if ( ! has_post_thumbnail( $post_id ) ) {
		return $content;
	}

	$thumbnail_id = (int) get_post_thumbnail_id( $post_id );

	if ( ! $thumbnail_id ) {
		return $content;
	}

	$thumbnail_class = preg_quote( 'wp-image-' . $thumbnail_id, '/' );
	$pattern         = '/\s*(?:<figure\b[^>]*>\s*)?(?:<a\b[^>]*>\s*)?<img\b[^>]*\bclass=(["\'][^"\']*' . $thumbnail_class . '[^"\']*["\'])[^>]*>\s*(?:<\/a>\s*)?(?:<figcaption\b[^>]*>.*?<\/figcaption>\s*)?(?:<\/figure>\s*)?/is';
	$content         = preg_replace( $pattern, '', $content, 1 );

	return null === $content ? '' : $content;
}


/**
 * Returns the estimated reading time of a post in minutes.
 */
function lab_notes_reading_minutes( $post_id ) {
	$words = str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) );

	return max( 1, (int) ceil( $words / 230 ) );
}

/**
 * Returns the inline SVG markup for a theme icon.
 */
function lab_notes_icon( $name ) {
	$paths = array(
		'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'arrow'  => '<path d="M7 17 17 7M8 7h9v9"/>',
	);

	if ( empty( $paths[ $name ] ) ) {
		return '';
	}

	return '<svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Renders a post's square thumbnail, or a lettered tile when it has no featured image.
 */
function lab_notes_render_post_thumb( $post_id, $size = 'thumbnail' ) {
	if ( has_post_thumbnail( $post_id ) ) {
		return get_the_post_thumbnail(
			$post_id,
			$size,
			array(
				'alt'     => '',
				'loading' => 'lazy',
			)
		);
	}

	$entry_type = lab_notes_get_entry_type( $post_id );

	return sprintf(
		'<span class="post-thumb-fallback type-%1$s">%2$s</span>',
		esc_attr( $entry_type['class'] ),
		esc_html( mb_substr( $entry_type['label'], 0, 1 ) )
	);
}

/**
 * Renders one row of the post list for the current post in the loop.
 */
function lab_notes_render_post_row() {
	$post_id = get_the_ID();

	ob_start();
	?>
	<li class="post-row">
		<div class="post-row__thumb" aria-hidden="true"><?php echo lab_notes_render_post_thumb( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<div class="post-row__heading">
			<h3 class="post-row__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
			<span class="post-row__meta"><?php echo esc_html( lab_notes_get_category_names( $post_id ) ); ?> · <?php echo esc_html( get_the_date( 'M j, Y' ) ); ?></span>
		</div>
		<span class="post-row__time">
			<?php
			/* translators: %d: estimated reading time in minutes. */
			printf( esc_html__( '%d min', 'lab-notes' ), (int) lab_notes_reading_minutes( $post_id ) );
			?>
		</span>
		<span class="post-row__open"><?php echo lab_notes_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
	</li>
	<?php

	return ob_get_clean();
}

/**
 * Renders the main query as a post list with pagination.
 */
function lab_notes_render_post_list( $paginate = true, $exclude_id = 0 ) {
	if ( ! have_posts() ) {
		return '<p class="post-list__empty">' . esc_html__( 'Nothing here yet. Publish a post and it will show up in this list.', 'lab-notes' ) . '</p>';
	}

	$rows = '';

	while ( have_posts() ) {
		the_post();

		if ( get_the_ID() !== $exclude_id ) {
			$rows .= lab_notes_render_post_row();
		}
	}

	rewind_posts();

	if ( ! $paginate ) {
		return '<ol class="post-list">' . $rows . '</ol>';
	}

	$pagination = get_the_posts_pagination(
		array(
			'mid_size'  => 1,
			'prev_text' => __( 'Newer', 'lab-notes' ),
			'next_text' => __( 'Older', 'lab-notes' ),
		)
	);

	return '<ol class="post-list">' . $rows . '</ol>' . $pagination;
}

/**
 * Renders the site header: a centered profile button that opens the site menu.
 */
function lab_notes_render_header_block() {
	$profile_images = lab_notes_profile_images();
	$categories     = get_categories(
		array(
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	ob_start();
	?>
	<header class="site-header">
		<div class="profile-menu">
			<button class="profile-menu__toggle" type="button" aria-expanded="false" aria-controls="profile-menu-panel">
				<span class="profile-menu__avatar" aria-hidden="true" data-images="<?php echo esc_attr( wp_json_encode( $profile_images ) ); ?>">
					<?php if ( $profile_images ) : ?>
						<img class="is-current" src="<?php echo esc_url( $profile_images[0] ); ?>" alt="">
					<?php endif; ?>
				</span>
				<span class="screen-reader-text"><?php echo esc_html( get_theme_mod( 'lab_notes_profile_name', 'Steve D' ) ); ?></span>
			</button>
			<nav class="profile-menu__panel" id="profile-menu-panel" aria-label="<?php esc_attr_e( 'Site', 'lab-notes' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" <?php echo is_front_page() && ! is_paged() ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Home', 'lab-notes' ); ?></a>
				<?php foreach ( $categories as $category ) : ?>
					<a href="<?php echo esc_url( get_category_link( $category ) ); ?>" <?php echo is_category( $category->term_id ) ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $category->name ); ?></a>
				<?php endforeach; ?>
			</nav>
		</div>
	</header>
	<?php

	return ob_get_clean();
}

/**
 * Registers the /archive/ route that lists every post.
 */
function lab_notes_register_archive_route() {
	add_rewrite_tag( '%lab_notes_archive%', '1' );
	add_rewrite_rule( '^archive/?$', 'index.php?lab_notes_archive=1', 'top' );
	add_rewrite_rule( '^archive/page/([0-9]+)/?$', 'index.php?lab_notes_archive=1&paged=$matches[1]', 'top' );

	if ( get_option( 'lab_notes_archive_route' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'lab_notes_archive_route', '1' );
	}
}
add_action( 'init', 'lab_notes_register_archive_route' );

/**
 * Returns whether the current request is the all-posts archive.
 */
function lab_notes_is_all_posts_archive() {
	return (bool) get_query_var( 'lab_notes_archive' );
}

/**
 * Returns the URL of the all-posts archive.
 */
function lab_notes_archive_url() {
	return get_option( 'permalink_structure' ) ? home_url( '/archive/' ) : add_query_arg( 'lab_notes_archive', '1', home_url( '/' ) );
}

/**
 * Treats the all-posts archive as an archive of posts, 30 to a page.
 */
function lab_notes_prepare_archive_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->get( 'lab_notes_archive' ) ) {
		return;
	}

	$query->is_home    = false;
	$query->is_archive = true;
	$query->set( 'post_type', 'post' );
	$query->set( 'posts_per_page', 30 );
}
add_action( 'pre_get_posts', 'lab_notes_prepare_archive_query' );

/**
 * Titles the all-posts archive in the browser tab.
 */
function lab_notes_archive_document_title( $parts ) {
	if ( lab_notes_is_all_posts_archive() ) {
		$parts['title'] = __( 'All posts', 'lab-notes' );
	}

	return $parts;
}
add_filter( 'document_title_parts', 'lab_notes_archive_document_title' );

/**
 * Returns the newest published post.
 */
function lab_notes_get_latest_post_id() {
	$ids = get_posts(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 1,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'fields'              => 'ids',
		)
	);

	return $ids ? (int) $ids[0] : 0;
}

/**
 * Renders the newest post as a large card.
 */
function lab_notes_render_latest_post( $post_id ) {
	$excerpt = wp_trim_words( get_the_excerpt( $post_id ), 32 );

	ob_start();
	?>
	<section class="featured" aria-labelledby="latest-heading">
		<h2 class="section-heading" id="latest-heading"><?php esc_html_e( 'Latest', 'lab-notes' ); ?></h2>
		<article class="featured-card">
			<div class="featured-card__media" aria-hidden="true"><?php echo lab_notes_render_post_thumb( $post_id, 'large' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<div class="featured-card__body">
				<span class="featured-card__meta">
					<?php
					echo esc_html( lab_notes_get_category_names( $post_id ) . ' · ' . get_the_date( 'M j, Y', $post_id ) . ' · ' );
					/* translators: %d: estimated reading time in minutes. */
					printf( esc_html__( '%d min read', 'lab-notes' ), (int) lab_notes_reading_minutes( $post_id ) );
					?>
				</span>
				<h3 class="featured-card__title"><a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a></h3>
				<?php if ( $excerpt ) : ?>
					<p class="featured-card__excerpt"><?php echo esc_html( $excerpt ); ?></p>
				<?php endif; ?>
				<span class="featured-card__cta"><?php esc_html_e( 'Read post', 'lab-notes' ); ?> <?php echo lab_notes_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			</div>
		</article>
	</section>
	<?php

	return ob_get_clean();
}

/**
 * Renders the home and search view: the hero on the first page, then the post list.
 */
function lab_notes_render_index_content_block() {
	$show_hero = ! is_paged() && ! is_search();
	$latest_id = $show_hero ? lab_notes_get_latest_post_id() : 0;

	if ( is_search() ) {
		/* translators: %s: search query. */
		$heading = sprintf( __( 'Results for “%s”', 'lab-notes' ), get_search_query() );
	} else {
		$heading = $show_hero ? __( 'More posts', 'lab-notes' ) : __( 'Latest', 'lab-notes' );
	}

	ob_start();
	?>
	<?php if ( $show_hero ) : ?>
		<section class="hero">
			<p class="hero__tagline"><?php esc_html_e( 'Notes on making the web better.', 'lab-notes' ); ?></p>
			<h1 class="hero__title"><?php esc_html_e( 'Abstracting', 'lab-notes' ); ?></h1>
			<img class="hero__mountain" src="<?php echo esc_url( get_theme_file_uri( 'assets/hero-mountain.png' ) ); ?>" alt="" width="2048" height="768" fetchpriority="high">
			<form role="search" method="get" class="search-field" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="screen-reader-text" for="hero-search"><?php esc_html_e( 'Search posts', 'lab-notes' ); ?></label>
				<?php echo lab_notes_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input id="hero-search" type="search" name="s" placeholder="<?php esc_attr_e( 'Search posts', 'lab-notes' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>">
			</form>
		</section>
	<?php endif; ?>

	<?php if ( $latest_id ) : ?>
		<?php echo lab_notes_render_latest_post( $latest_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php endif; ?>

	<section class="post-section" aria-labelledby="post-section-title">
		<h2 class="section-heading" id="post-section-title"><?php echo esc_html( $heading ); ?></h2>
		<?php echo lab_notes_render_post_list( ! $show_hero, $latest_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( $show_hero ) : ?>
			<a class="see-all" href="<?php echo esc_url( lab_notes_archive_url() ); ?>"><?php esc_html_e( 'See all posts', 'lab-notes' ); ?> <?php echo lab_notes_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		<?php endif; ?>
	</section>
	<?php

	return ob_get_clean();
}

/**
 * Renders a category or archive view: its title and description, then the post list.
 */
function lab_notes_render_archive_content_block() {
	$is_category = is_category();

	if ( $is_category ) {
		$title = single_cat_title( '', false );
	} elseif ( lab_notes_is_all_posts_archive() ) {
		$title = __( 'All posts', 'lab-notes' );
	} else {
		$title = get_the_archive_title();
	}

	ob_start();
	?>
	<header class="archive-header">
		<span class="eyebrow"><?php echo esc_html( $is_category ? __( 'Category', 'lab-notes' ) : __( 'Archive', 'lab-notes' ) ); ?></span>
		<h1 class="archive-title"><?php echo esc_html( $title ); ?></h1>
		<?php if ( $is_category && category_description() ) : ?>
			<div class="archive-description"><?php echo wp_kses_post( category_description() ); ?></div>
		<?php endif; ?>
	</header>

	<section class="post-section" aria-label="<?php esc_attr_e( 'Posts', 'lab-notes' ); ?>">
		<?php echo lab_notes_render_post_list(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</section>
	<?php

	return ob_get_clean();
}

/**
 * Renders a single post or page.
 */
function lab_notes_render_single_content_block() {
	$post_id      = get_queried_object_id();
	$current_post = $post_id ? get_post( $post_id ) : null;

	ob_start();

	if ( ! $current_post instanceof WP_Post ) {
		?>
		<article class="post-shell">
			<h1 class="post-title"><?php esc_html_e( 'No content found', 'lab-notes' ); ?></h1>
			<p class="post-dek"><?php esc_html_e( 'WordPress did not provide a post or page for this view.', 'lab-notes' ); ?></p>
		</article>
		<?php
		return ob_get_clean();
	}

	setup_postdata( $current_post );
	$entry_type   = lab_notes_get_entry_type( $current_post->ID );
	$reading_time = sprintf(
		/* translators: %d: estimated reading time in minutes. */
		__( '%d min read', 'lab-notes' ),
		lab_notes_reading_minutes( $current_post->ID )
	);
	?>
	<article class="post-shell">
		<a class="back-link" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( '← All posts', 'lab-notes' ); ?></a>
		<header class="post-header">
			<div class="post-meta">
				<span class="post-meta__type type-<?php echo esc_attr( $entry_type['class'] ); ?>"><?php echo esc_html( lab_notes_get_category_names( $current_post->ID ) ); ?></span>
				<span><?php echo esc_html( get_the_date( 'M j, Y', $current_post ) ); ?></span>
				<span><?php echo esc_html( $reading_time ); ?></span>
			</div>
			<h1 class="post-title"><?php echo esc_html( get_the_title( $current_post ) ); ?></h1>
			<?php if ( has_excerpt( $current_post ) ) : ?>
				<p class="post-dek"><?php echo esc_html( get_the_excerpt( $current_post ) ); ?></p>
			<?php endif; ?>
			<?php if ( has_post_thumbnail( $current_post ) ) : ?>
				<figure class="post-feature-image">
					<?php echo get_the_post_thumbnail( $current_post, 'large' ); ?>
				</figure>
			<?php endif; ?>
		</header>

		<div class="post-body">
			<?php echo lab_notes_remove_duplicate_feature_image( apply_filters( 'the_content', $current_post->post_content ), $current_post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</article>
	<?php
	wp_reset_postdata();

	return ob_get_clean();
}

/**
 * Registers the theme's server-rendered blocks.
 */
function lab_notes_register_dynamic_blocks() {
	$blocks = array(
		'lab-notes/header'          => array( __( 'Lab Notes Header', 'lab-notes' ), 'lab_notes_render_header_block' ),
		'lab-notes/index-content'   => array( __( 'Lab Notes Index Content', 'lab-notes' ), 'lab_notes_render_index_content_block' ),
		'lab-notes/single-content'  => array( __( 'Lab Notes Single Content', 'lab-notes' ), 'lab_notes_render_single_content_block' ),
		'lab-notes/archive-content' => array( __( 'Lab Notes Archive Content', 'lab-notes' ), 'lab_notes_render_archive_content_block' ),
	);

	foreach ( $blocks as $name => list( $title, $callback ) ) {
		register_block_type(
			$name,
			array(
				'api_version'     => 3,
				'title'           => $title,
				'category'        => 'theme',
				'render_callback' => $callback,
			)
		);
	}
}
add_action( 'init', 'lab_notes_register_dynamic_blocks' );
