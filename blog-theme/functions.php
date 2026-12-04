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
		'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Noto+Sans+Mono:wght@400;500;600&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'lab-notes-style',
		get_stylesheet_uri(),
		array( 'lab-notes-fonts' ),
		wp_get_theme()->get( 'Version' )
	);
	wp_add_inline_style( 'lab-notes-style', lab_notes_get_selected_style_css() );

	wp_enqueue_script(
		'lab-notes-style-menu',
		get_theme_file_uri( 'assets/js/style-menu.js' ),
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

function lab_notes_get_style_cookie_name() {
	return 'lab_notes_style';
}

function lab_notes_normalize_style_palette( $palette ) {
	$colors = array();

	foreach ( (array) $palette as $color ) {
		if ( empty( $color['slug'] ) || empty( $color['color'] ) ) {
			continue;
		}

		$colors[ sanitize_key( $color['slug'] ) ] = sanitize_hex_color( $color['color'] );
	}

	return array_filter( $colors );
}

function lab_notes_read_theme_json_file( $file ) {
	if ( ! is_readable( $file ) ) {
		return array();
	}

	$data = json_decode( file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

	return is_array( $data ) ? $data : array();
}

function lab_notes_get_style_variations() {
	static $variations = null;

	if ( null !== $variations ) {
		return $variations;
	}

	$theme_json      = lab_notes_read_theme_json_file( get_theme_file_path( 'theme.json' ) );
	$default_palette = $theme_json['settings']['color']['palette'] ?? array();
	$variations      = array(
		'default' => array(
			'slug'   => 'default',
			'title'  => __( 'Default', 'lab-notes' ),
			'colors' => lab_notes_normalize_style_palette( $default_palette ),
		),
	);

	foreach ( glob( get_theme_file_path( 'styles/*.json' ) ) ?: array() as $file ) {
		$style_data = lab_notes_read_theme_json_file( $file );
		$slug       = sanitize_key( basename( $file, '.json' ) );
		$title      = $style_data['title'] ?? ucwords( str_replace( '-', ' ', $slug ) );
		$palette    = $style_data['settings']['color']['palette'] ?? array();

		$variations[ $slug ] = array(
			'slug'   => $slug,
			'title'  => $title,
			'colors' => lab_notes_normalize_style_palette( $palette ),
		);
	}

	uasort(
		$variations,
		static function ( $first, $second ) {
			if ( 'default' === $first['slug'] ) {
				return -1;
			}

			if ( 'default' === $second['slug'] ) {
				return 1;
			}

			return strcasecmp( $first['title'], $second['title'] );
		}
	);

	return $variations;
}

function lab_notes_get_selected_style_slug() {
	$variations = lab_notes_get_style_variations();
	$cookie     = lab_notes_get_style_cookie_name();
	$slug       = '';

	if ( isset( $_GET['lab_notes_style'] ) ) {
		$requested = sanitize_key( wp_unslash( $_GET['lab_notes_style'] ) );

		if ( 'default' === $requested || isset( $variations[ $requested ] ) ) {
			return $requested;
		}
	}

	if ( ! empty( $_SERVER['HTTP_COOKIE'] ) ) {
		foreach ( explode( ';', wp_unslash( $_SERVER['HTTP_COOKIE'] ) ) as $cookie_pair ) {
			$parts = explode( '=', trim( $cookie_pair ), 2 );

			if ( 2 === count( $parts ) && $cookie === $parts[0] ) {
				$slug = sanitize_key( rawurldecode( $parts[1] ) );
				break;
			}
		}
	}

	if ( ! $slug && ! empty( $_COOKIE[ $cookie ] ) ) {
		$slug = sanitize_key( wp_unslash( $_COOKIE[ $cookie ] ) );
	}

	return isset( $variations[ $slug ] ) ? $slug : 'default';
}

function lab_notes_handle_style_variation_request() {
	if ( ! isset( $_GET['lab_notes_style'] ) ) {
		return;
	}

	$requested  = sanitize_key( wp_unslash( $_GET['lab_notes_style'] ) );
	$variations = lab_notes_get_style_variations();
	$cookie     = lab_notes_get_style_cookie_name();
	$path       = defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/';
	$domain     = defined( 'COOKIE_DOMAIN' ) ? COOKIE_DOMAIN : '';

	if ( 'default' === $requested ) {
		setcookie( $cookie, '', time() - YEAR_IN_SECONDS, $path, $domain, is_ssl(), true );
		unset( $_COOKIE[ $cookie ] );
	} elseif ( isset( $variations[ $requested ] ) ) {
		setcookie( $cookie, $requested, time() + YEAR_IN_SECONDS, $path, $domain, is_ssl(), true );
		$_COOKIE[ $cookie ] = $requested;
	}
}
add_action( 'init', 'lab_notes_handle_style_variation_request' );

function lab_notes_is_light_color( $hex_color ) {
	$hex = ltrim( (string) $hex_color, '#' );

	if ( 6 !== strlen( $hex ) ) {
		return false;
	}

	$red   = hexdec( substr( $hex, 0, 2 ) );
	$green = hexdec( substr( $hex, 2, 2 ) );
	$blue  = hexdec( substr( $hex, 4, 2 ) );

	return ( ( $red * 299 ) + ( $green * 587 ) + ( $blue * 114 ) ) > 186000;
}

function lab_notes_get_selected_style_css() {
	$selected   = lab_notes_get_selected_style_slug();
	$variations = lab_notes_get_style_variations();

	if ( 'default' === $selected || empty( $variations[ $selected ]['colors'] ) ) {
		return '';
	}

	$colors       = $variations[ $selected ]['colors'];
	$declarations = array();

	foreach ( $colors as $slug => $color ) {
		$declarations[] = sprintf( '--wp--preset--color--%s: %s;', sanitize_key( $slug ), $color );
	}

	$color_scheme = lab_notes_is_light_color( $colors['background'] ?? '' ) ? 'light' : 'dark';

	return sprintf(
		":root { color-scheme: %s; %s }\nbody { background: var(--wp--preset--color--background); color: var(--wp--preset--color--text); }",
		$color_scheme,
		implode( ' ', $declarations )
	);
}

/**
 * Adds the selected style variation as a body class so styles can carry their own background texture.
 */
function lab_notes_style_body_class( $classes ) {
	$classes[] = 'style-' . lab_notes_get_selected_style_slug();

	return $classes;
}
add_filter( 'body_class', 'lab_notes_style_body_class' );

function lab_notes_get_style_switch_url( $style_slug ) {
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	$current_url = home_url( $request_uri );

	return add_query_arg( 'lab_notes_style', $style_slug, remove_query_arg( 'lab_notes_style', $current_url ) );
}

function lab_notes_daily_profile_image() {
	$image_dir   = get_theme_file_path( 'assets/profile-pic' );
	$image_paths = array();

	if ( ! is_dir( $image_dir ) ) {
		return '';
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
		return '';
	}

	sort( $image_paths, SORT_NATURAL | SORT_FLAG_CASE );

	$today = (int) current_time( 'Ymd' );
	$index = $today % count( $image_paths );
	$file  = basename( $image_paths[ $index ] );

	return get_theme_file_uri( 'assets/profile-pic/' . $file );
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
		'gear'   => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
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
 * Renders one linked image in the hero collage; duplicates are hidden from assistive tech and keyboard focus.
 */
function lab_notes_render_hero_art_item( $item, $is_duplicate ) {
	return sprintf(
		'<a class="hero-art__item" href="%1$s" %2$s>%3$s</a>',
		esc_url( $item['url'] ),
		$is_duplicate ? 'aria-hidden="true" tabindex="-1"' : 'aria-label="' . esc_attr( $item['title'] ) . '"',
		$item['image']
	);
}

/**
 * Renders two scrolling columns of recent featured images, or the profile portrait when there are none.
 */
function lab_notes_render_hero_art() {
	$query = new WP_Query(
		array(
			'posts_per_page'      => 5,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'meta_key'            => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		)
	);

	ob_start();

	if ( $query->have_posts() ) {
		$items = array();

		while ( $query->have_posts() ) {
			$query->the_post();
			$items[] = array(
				'url'   => get_permalink(),
				'title' => get_the_title(),
				'image' => get_the_post_thumbnail( get_the_ID(), 'medium_large', array( 'alt' => '' ) ),
			);
		}
		wp_reset_postdata();

		echo '<div class="hero-art">';

		foreach ( array( 0, 1 ) as $column ) {
			$column_items = array_values(
				array_filter(
					$items,
					static function ( $index ) use ( $column ) {
						return $index % 2 === $column;
					},
					ARRAY_FILTER_USE_KEY
				)
			);

			if ( ! $column_items ) {
				continue;
			}

			$loop = $column_items;
			while ( count( $loop ) < 4 ) {
				$loop = array_merge( $loop, $column_items );
			}

			echo '<div class="hero-art__column"><div class="hero-art__track">';
			foreach ( array_merge( $loop, $loop ) as $index => $item ) {
				echo lab_notes_render_hero_art_item( $item, $index >= count( $column_items ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</div></div>';
		}
		echo '</div>';
	} else {
		$profile_image = lab_notes_daily_profile_image();

		if ( $profile_image ) {
			printf(
				'<div class="hero-art hero-art--portrait"><img src="%s" alt=""></div>',
				esc_url( $profile_image )
			);
		}
	}

	return ob_get_clean();
}

/**
 * Returns the CSS custom properties that color a style variation's swatch.
 */
function lab_notes_get_style_swatch_properties( $style ) {
	$colors = $style['colors'];

	return sprintf(
		'--style-bg: %s; --style-text: %s; --style-accent: %s;',
		$colors['background'] ?? '#131217',
		$colors['text'] ?? '#f3f2f7',
		$colors['accent'] ?? '#c25cf5'
	);
}

/**
 * Renders the site header with profile, category navigation and style switcher.
 */
function lab_notes_render_header_block() {
	$profile_image = lab_notes_daily_profile_image();
	$categories    = get_categories(
		array(
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	ob_start();
	?>
	<header class="site-header">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span class="brand__portrait" aria-hidden="true">
				<?php if ( $profile_image ) : ?>
					<img src="<?php echo esc_url( $profile_image ); ?>" alt="">
				<?php endif; ?>
			</span>
			<span class="brand__name"><?php echo esc_html( get_theme_mod( 'lab_notes_profile_name', 'Steve D' ) ); ?></span>
		</a>

		<?php if ( $categories ) : ?>
			<nav class="site-nav" aria-label="<?php esc_attr_e( 'Categories', 'lab-notes' ); ?>">
				<?php foreach ( $categories as $category ) : ?>
					<a href="<?php echo esc_url( get_category_link( $category ) ); ?>" <?php echo is_category( $category->term_id ) ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $category->name ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<?php
		$styles         = lab_notes_get_style_variations();
		$selected_style = lab_notes_get_selected_style_slug();
		?>
		<details class="style-menu">
			<summary class="style-menu__toggle" aria-label="<?php esc_attr_e( 'Settings', 'lab-notes' ); ?>">
				<?php echo lab_notes_icon( 'gear' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</summary>
			<div class="style-menu__panel">
				<h2 class="style-menu__label" id="style-menu-label"><?php esc_html_e( 'Style', 'lab-notes' ); ?></h2>
				<nav class="style-list" aria-labelledby="style-menu-label">
					<?php foreach ( $styles as $style ) : ?>
						<a
							class="style-link"
							href="<?php echo esc_url( lab_notes_get_style_switch_url( $style['slug'] ) ); ?>"
							<?php echo $style['slug'] === $selected_style ? 'aria-current="true"' : ''; ?>
						>
							<span class="style-swatch" style="<?php echo esc_attr( lab_notes_get_style_swatch_properties( $style ) ); ?>" aria-hidden="true"></span>
							<span class="style-name"><?php echo esc_html( $style['title'] ); ?></span>
						</a>
					<?php endforeach; ?>
				</nav>
			</div>
		</details>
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
 * Returns the featured post: the newest sticky post, or else the newest post with a featured image.
 */
function lab_notes_get_featured_post_id() {
	$sticky = array_filter( array_map( 'intval', (array) get_option( 'sticky_posts', array() ) ) );
	$args   = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 1,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'fields'              => 'ids',
	);

	if ( $sticky ) {
		$ids = get_posts( $args + array( 'post__in' => $sticky ) );

		if ( $ids ) {
			return (int) $ids[0];
		}
	}

	$ids = get_posts( $args + array( 'meta_key' => '_thumbnail_id' ) );

	return $ids ? (int) $ids[0] : 0;
}

/**
 * Renders the featured post as a large card.
 */
function lab_notes_render_featured_post( $post_id ) {
	$excerpt = wp_trim_words( get_the_excerpt( $post_id ), 32 );

	ob_start();
	?>
	<section class="featured" aria-labelledby="featured-heading">
		<h2 class="section-heading" id="featured-heading"><?php esc_html_e( 'Featured', 'lab-notes' ); ?></h2>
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
	$show_hero   = ! is_paged() && ! is_search();
	$featured_id = $show_hero ? lab_notes_get_featured_post_id() : 0;

	if ( is_search() ) {
		/* translators: %s: search query. */
		$heading = sprintf( __( 'Results for “%s”', 'lab-notes' ), get_search_query() );
	} else {
		$heading = __( 'Latest', 'lab-notes' );
	}

	ob_start();
	?>
	<?php if ( $show_hero ) : ?>
		<section class="hero">
			<div class="hero__copy">
				<h1 class="hero__title"><?php esc_html_e( 'Notes on making the web better.', 'lab-notes' ); ?></h1>
				<form role="search" method="get" class="search-field" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<label class="screen-reader-text" for="hero-search"><?php esc_html_e( 'Search posts', 'lab-notes' ); ?></label>
					<?php echo lab_notes_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input id="hero-search" type="search" name="s" placeholder="<?php esc_attr_e( 'Search posts', 'lab-notes' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>">
				</form>
			</div>
			<?php echo lab_notes_render_hero_art(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</section>
	<?php endif; ?>

	<?php if ( $featured_id ) : ?>
		<?php echo lab_notes_render_featured_post( $featured_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php endif; ?>

	<section class="post-section" aria-labelledby="post-section-title">
		<h2 class="section-heading" id="post-section-title"><?php echo esc_html( $heading ); ?></h2>
		<?php echo lab_notes_render_post_list( ! $show_hero, $featured_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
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
