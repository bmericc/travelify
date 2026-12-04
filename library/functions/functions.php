<?php
/**
 * Travelify functions and definitions
 *
 * This file contains all the functions and it's definition that particularly can't be
 * in other files.
 *
 */

/****************************************************************************************/

add_action( 'wp_enqueue_scripts', 'travelify_scripts_styles_method' );
/**
 * Register jquery scripts
 */
function travelify_scripts_styles_method() {

	global $travelify_theme_options_settings;
	$options = $travelify_theme_options_settings;

	$theme_ver = wp_get_theme()->get( 'Version' );

   /**
	 * Loads our main stylesheet.
	 */
	wp_enqueue_style( 'travelify_style', get_stylesheet_uri(), array(), $theme_ver );

	if( is_rtl() ) {
		wp_enqueue_style( 'travelify-rtl-style', get_template_directory_uri() . '/rtl.css', false, $theme_ver );
	}

	/**
	 * Adds JavaScript to pages with the comment form to support
	 * sites with threaded comments (when in use).
	 */
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) )
		wp_enqueue_script( 'comment-reply' );

	/**
	 * Register JQuery cycle js file for slider.
	 * Register Jquery fancybox js and css file for fancybox effect.
	 */
	wp_register_script( 'jquery_cycle', get_template_directory_uri() . '/library/js/jquery.cycle.all.min.js', array( 'jquery' ), '2.9999.5', true );

	wp_register_style( 'travelify_google_font_ubuntu', '//fonts.googleapis.com/css?family=Ubuntu' );


	/**
	 * Enqueue Slider setup js file.
	 * Enqueue Fancy Box setup js and css file.
	 */
	if( ( is_home() || is_front_page() ) && "0" == $options[ 'disable_slider' ] ) {
		wp_enqueue_script( 'travelify_slider', get_template_directory_uri() . '/library/js/slider-settings.min.js', array( 'jquery_cycle' ), $theme_ver, true );
	}

	wp_enqueue_script( 'travelify_functions', get_template_directory_uri() . '/library/js/functions.min.js', array( 'jquery' ), $theme_ver );

	wp_enqueue_style( 'travelify_google_font_ubuntu' );

	wp_enqueue_script('html5', get_template_directory_uri() . '/library/js/html5.min.js', array(), null, true, array('strategy' => 'defer'));

}

// JS defer: jquery + tema scriptleri render-blocking azaltma
add_action( 'wp_enqueue_scripts', function() {
	foreach ( [ 'jquery-core', 'jquery-migrate', 'jquery',
	             'travelify_functions', 'jquery_cycle', 'travelify_slider' ] as $handle ) {
		wp_script_add_data( $handle, 'strategy', 'defer' );
	}
}, 99 );

// Google Fonts render-blocking kaldırma: preload + async swap
add_filter( 'style_loader_tag', function( $tag, $handle ) {
	if ( $handle === 'travelify_google_font_ubuntu' ) {
		$href = "//fonts.googleapis.com/css?family=Ubuntu&display=swap";
		return '<link rel="preconnect" href="https://fonts.googleapis.com" crossorigin />' .
		       '<link rel="preload" href="' . $href . '" as="style" onload="this.onload=null;this.rel=\'stylesheet\'" />' .
		       '<noscript><link rel="stylesheet" href="' . $href . '" /></noscript>';
	}
	return $tag;
}, 10, 2 );

/****************************************************************************************/

add_filter( 'wp_page_menu', 'travelify_wp_page_menu' );
/**
 * Remove div from wp_page_menu() and replace with ul.
 * @uses wp_page_menu filter
 */
function travelify_wp_page_menu ( $page_markup ) {
	preg_match('/^<div class=\"([a-z0-9-_]+)\">/i', $page_markup, $matches);
	$divclass = $matches[1];
	$replace = array('<div class="'.$divclass.'">', '</div>');
	$new_markup = str_replace($replace, '', $page_markup);
	$new_markup = preg_replace('/^<ul>/i', '<ul class="'.$divclass.'">', $new_markup);
	return $new_markup;
}

/****************************************************************************************/

if ( ! function_exists( 'travelify_pass_cycle_parameters' ) ) :
/**
 * Function to pass the slider effectr parameters from php file to js file.
 */
function travelify_pass_cycle_parameters() {

    global $travelify_theme_options_settings;
    $options = $travelify_theme_options_settings;

		$transition_effect   = $options[ 'transition_effect' ];
		// Cast before multiplying: an empty value is a TypeError in PHP 8
		// arithmetic and took the whole home page down. jQuery Cycle treats a
		// zero timeout as "never advance", so fall back to the 4s / 1s defaults.
		$transition_delay    = (float) $options[ 'transition_delay' ] * 1000;
		$transition_duration = (float) $options[ 'transition_duration' ] * 1000;
		if ( $transition_delay <= 0 ) {
			$transition_delay = 4000;
		}
		if ( $transition_duration <= 0 ) {
			$transition_duration = 1000;
		}
    wp_localize_script(
        'travelify_slider',
        'travelify_slider_value',
        array(
						'transition_effect'   => $transition_effect,
						'transition_delay'    => $transition_delay,
						'transition_duration' => $transition_duration
        )
    );

}
endif;

/****************************************************************************************/

add_filter( 'excerpt_length', 'travelify_excerpt_length' );
/**
 * Sets the post excerpt length to 30 words.
 *
 * function tied to the excerpt_length filter hook.
 *
 * @uses filter excerpt_length
 */
function travelify_excerpt_length( $length ) {
	return 40;
}

add_filter( 'excerpt_more', 'travelify_continue_reading' );
/**
 * Returns a "Continue Reading" link for excerpts
 */
function travelify_continue_reading() {
	return '&hellip; ';
}

/****************************************************************************************/

add_filter( 'body_class', 'travelify_body_class' );
/**
 * Filter the body_class
 *
 * Throwing different body class for the different layouts in the body tag
 */
function travelify_body_class( $classes ) {
	global $post;
	global $travelify_theme_options_settings;
	$options = $travelify_theme_options_settings;

	if( $post ) {
		$layout = get_post_meta( $post->ID,'travelify_sidebarlayout', true );
	}
	if( empty( $layout ) || is_archive() || is_search() || is_home() ) {
		$layout = 'default';
	}
	if( 'default' == $layout ) {

		$themeoption_layout = $options[ 'default_layout' ];

		if( 'left-sidebar' == $themeoption_layout ) {
			$classes[] = 'left-sidebar-template';
		}
		elseif( 'right-sidebar' == $themeoption_layout  ) {
			$classes[] = '';
		}
		elseif( 'no-sidebar-full-width' == $themeoption_layout ) {
			$classes[] = '';
		}
		elseif( 'no-sidebar-one-column' == $themeoption_layout ) {
			$classes[] = 'one-column-template';
		}
		elseif( 'no-sidebar' == $themeoption_layout ) {
			$classes[] = 'no-sidebar-template';
		}
	}
	elseif( 'left-sidebar' == $layout ) {
      $classes[] = 'left-sidebar-template';
   }
   elseif( 'right-sidebar' == $layout ) {
		$classes[] = '';
	}
	elseif( 'no-sidebar-full-width' == $layout ) {
		$classes[] = '';
	}
	elseif( 'no-sidebar-one-column' == $layout ) {
		$classes[] = 'one-column-template';
	}
	elseif( 'no-sidebar' == $layout ) {
		$classes[] = 'no-sidebar-template';
	}

	if( is_page_template( 'page-blog-medium-image.php' ) ) {
		$classes[] = 'blog-medium';
	}

	return $classes;
}

/****************************************************************************************/

add_action('wp_head', 'travelify_internal_css');
/**
 * Hooks the Custom Internal CSS to head section
 */
function travelify_internal_css() {
	global $travelify_theme_options_settings;
	$options = $travelify_theme_options_settings;

	// Built on every request: the old one-day transient cost a database query
	// per page view and kept serving the CSS after it had been changed.
	if ( empty( $options['custom_css'] ) ) {
		return;
	}

	echo '<!-- ' . esc_html( get_bloginfo( 'name' ) ) . ' Custom CSS Styles -->' . "\n";
	echo '<style type="text/css" media="screen">' . "\n" . wp_strip_all_tags( $options['custom_css'] ) . "\n" . '</style>' . "\n";
}


/****************************************************************************************/

add_action('template_redirect', 'travelify_feed_redirect');
/**
 * Redirect WordPress Feeds To FeedBurner
 */
function travelify_feed_redirect() {
	if ( ! is_feed() ) {
		return;
	}

	global $travelify_theme_options_settings;
	$options = $travelify_theme_options_settings;

	if ( empty( $options['feed_url'] ) ) {
		return;
	}

	// esc_url_raw() strips CR/LF so a stored value cannot inject extra
	// response headers, and rejects anything that is not an http(s) URL.
	$feed_url = esc_url_raw( $options['feed_url'], array( 'http', 'https' ) );

	if ( empty( $feed_url ) ) {
		return;
	}

	$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

	// Never redirect the services that are fetching the feed on our behalf.
	if ( preg_match( '/feedburner|feedvalidator/i', $user_agent ) ) {
		return;
	}

	wp_redirect( $feed_url, 302 );
	exit;
}

/****************************************************************************************/

add_filter( 'the_excerpt_rss', 'travelify_feed_featured_image' );
add_filter( 'the_content_feed', 'travelify_feed_featured_image' );
/**
 * Prepend the featured image to feed item bodies.
 *
 * Both filters are needed: Settings > Reading decides whether the feed carries
 * the full text or the summary.
 */
function travelify_feed_featured_image( $content ) {
	if ( ! has_post_thumbnail() ) {
		return $content;
	}

	return '<p>' . get_the_post_thumbnail( null, 'large' ) . '</p>' . $content;
}

// Feeds carry only the excerpt, whatever Settings > Reading says.
add_filter( 'pre_option_rss_use_excerpt', '__return_true' );

add_action( 'rss2_item', 'travelify_feed_media_content' );
/**
 * Add the post image as <media:content>. Pinterest and other importers read the
 * image from here rather than from the item body.
 */
function travelify_feed_media_content() {
	$image = travelify_feed_item_image();

	if ( ! $image ) {
		return;
	}

	$image = travelify_feed_jpeg_sibling( $image );

	$size = '';
	if ( $image['width'] && $image['height'] ) {
		$size = sprintf( ' width="%d" height="%d"', $image['width'], $image['height'] );
	}

	$mime = wp_check_filetype( (string) wp_parse_url( $image['url'], PHP_URL_PATH ) );
	$type = $mime['type'] ? sprintf( ' type="%s"', esc_attr( $mime['type'] ) ) : '';

	// The namespace is declared on the element itself, so it cannot collide with
	// a plugin that declares xmlns:media on the feed root.
	echo '<media:content xmlns:media="http://search.yahoo.com/mrss/" url="' . esc_url( $image['url'] ) . '"' . $size . $type . ' medium="image" />' . "\n";
}

/**
 * Swap an AVIF upload for the JPEG saved next to it, since Pinterest and other
 * importers do not read AVIF. Left unchanged when there is no such file.
 */
function travelify_feed_jpeg_sibling( $image ) {
	$uploads = wp_get_upload_dir();
	$base    = set_url_scheme( $uploads['baseurl'], 'https' );
	$url     = set_url_scheme( $image['url'], 'https' );

	if ( '.avif' !== strtolower( substr( $url, -5 ) ) || 0 !== strpos( $url, $base . '/' ) || false !== strpos( $url, '..' ) ) {
		return $image;
	}

	$stem = substr( $url, strlen( $base ), -5 );

	// A scaled AVIF may only have the JPEG of the unscaled original next to it.
	$stems = array_unique( array( $stem, preg_replace( '/-scaled$/', '', $stem ) ) );

	foreach ( $stems as $candidate ) {
		foreach ( array( '.jpg', '.jpeg' ) as $extension ) {
			$file = $uploads['basedir'] . rawurldecode( $candidate ) . $extension;

			if ( file_exists( $file ) ) {
				$size = wp_getimagesize( $file );

				return array(
					'url'    => $base . $candidate . $extension,
					'width'  => $size ? $size[0] : 0,
					'height' => $size ? $size[1] : 0,
				);
			}
		}
	}

	return $image;
}

/**
 * Full size image of the current feed item: the featured image, otherwise the
 * first image in the post content, otherwise the first attached image.
 *
 * @return array|false Keys url, width, height. Width and height are 0 if unknown.
 */
function travelify_feed_item_image() {
	$image_id = get_post_thumbnail_id();

	if ( ! $image_id ) {
		if ( preg_match( '/<img\b[^>]*?\ssrc=["\'](https?:\/\/[^"\']+)["\']/i', (string) get_post_field( 'post_content', get_the_ID() ), $match ) ) {
			$url      = html_entity_decode( $match[1] );
			$image_id = attachment_url_to_postid( $url );

			// External or resized copy that maps to no attachment: use it as is.
			if ( ! $image_id ) {
				return array( 'url' => $url, 'width' => 0, 'height' => 0 );
			}
		} else {
			$attached = get_attached_media( 'image', get_the_ID() );
			$image_id = $attached ? reset( $attached )->ID : 0;
		}
	}

	$source = $image_id ? wp_get_attachment_image_src( $image_id, 'full' ) : false;

	if ( ! $source ) {
		return false;
	}

	return array( 'url' => $source[0], 'width' => $source[1], 'height' => $source[2] );
}

/****************************************************************************************/

add_action( 'pre_get_posts','travelify_alter_home' );
/**
 * Alter the query for the main loop in home page
 *
 * @uses pre_get_posts hook
 */
function travelify_alter_home( $query ){
	global $travelify_theme_options_settings;
	$options = $travelify_theme_options_settings;
	$cats = $options[ 'front_page_category' ];

	if ( $options[ 'exclude_slider_post'] != "0" && !empty( $options[ 'featured_post_slider' ] ) ) {
		if( $query->is_main_query() && $query->is_home() ) {
			$query->query_vars['post__not_in'] = $options[ 'featured_post_slider' ];
		}
	}

	if ( !in_array( '0', $cats ) ) {
		if( $query->is_main_query() && $query->is_home() ) {
			$query->query_vars['category__in'] = $options[ 'front_page_category' ];
		}
	}
}


/****************************************************************************************/

add_filter('wp_page_menu', 'travelify_wp_page_menu_filter');
/**
 * @uses wp_page_menu filter hook
 */
if ( !function_exists('travelify_wp_page_menu_filter') ) {
	function travelify_wp_page_menu_filter( $text ) {
		$replace = array(
			'current_page_item' => 'current-menu-item'
	 	);

	  $text = str_replace(array_keys($replace), $replace, $text);
	  return $text;
	}
}

/**************************************************************************************/

/**
 * WooCommerce
 *
 * Unhook/Hook the WooCommerce Wrappers
 */
remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);

add_action('woocommerce_before_main_content', 'travelify_responsive_woocommerce_wrapper', 10);
add_action('woocommerce_after_main_content', 'travelify_responsive_woocommerce_wrapper_end', 10);

function travelify_responsive_woocommerce_wrapper() {
  echo '<div id="content-woocommerce" class="main">';
}

function travelify_responsive_woocommerce_wrapper_end() {
  echo '</div><!-- end of #content-woocommerce -->';
}

/**************************************************************************************/

/**
 * Function to register the widget areas(sidebar) and widgets.
 */
function travelify_widgets_init() {

	// Registering main left sidebar
	register_sidebar( array(
		'name'          => esc_html__( 'Left Sidebar', 'travelify' ),
		'id'            => 'travelify_left_sidebar',
		'description'   => esc_html__( 'Shows widgets at Left side.', 'travelify' ),
		'before_widget' => '<aside id="%1$s" class="widget %2$s">',
		'after_widget'  => '</aside>',
		'before_title'  => '<h3 class="widget-title">',
		'after_title'   => '</h3>'
	) );

	// Registering main right sidebar
	register_sidebar( array(
		'name'          => esc_html__( 'Right Sidebar', 'travelify' ),
		'id'            => 'travelify_right_sidebar',
		'description'   => esc_html__( 'Shows widgets at Right side.', 'travelify' ),
		'before_widget' => '<aside id="%1$s" class="widget %2$s">',
		'after_widget'  => '</aside>',
		'before_title'  => '<h3 class="widget-title">',
		'after_title'   => '</h3>'
	) );

	// Registering footer widgets
	register_sidebar( array(
		'name'          => esc_html__( 'Footer', 'travelify' ),
		'id'            => 'travelify_footer_widget',
		'description'   => esc_html__( 'Shows widgets at footer.', 'travelify' ),
		'before_widget' => '<div class="col-3"><aside id="%1$s" class="widget %2$s">',
		'after_widget'  => '</aside></div>',
		'before_title'  => '<h3 class="widget-title">',
		'after_title'   => '</h3>'
		)
	);
}
add_action( 'widgets_init', 'travelify_widgets_init' );

/**
 * Sets up the WordPress core custom header arguments and settings.
 *
 * @uses add_theme_support() to register support for 3.4 and up.
 * @uses travelify_header_style() to style front-end.
 * @uses travelify_admin_header_style() to style wp-admin form.
 * @uses travelify_admin_header_image() to add custom markup to wp-admin form.
 *
 */
	$args = array(
		// Text color and image (empty to use none).
		'default-text-color'     => '',
		'default-image'          => '',

		// Set height and width, with a maximum value for the width.
		'height'                 => apply_filters( 'travelify_header_image_height', 250 ),
		'width'                  => apply_filters( 'travelify_header_image_width', 1018 ),
		'max-width'              => 1018,

		// Support flexible height and width.
		'flex-height'            => true,
		'flex-width'             => true,

		// Random image rotation off by default.
		'random-default'         => false,

		// No Header Text Feature
		'header-text'            => false,

		// Callbacks for styling the header and the admin preview.
		'wp-head-callback'       => '',
		'admin-head-callback'    => 'travelify_admin_header_style',
		'admin-preview-callback' => 'travelify_admin_header_image',
	);

	add_theme_support( 'custom-header', $args );

/**
 * Styles the header image displayed on the Appearance > Header admin panel.
 */

function travelify_admin_header_style() {
?>
	<style type="text/css">
	.appearance_page_custom-header #headimg {
		border: none;
	}
	#headimg img {
		max-width: <?php echo esc_attr( get_theme_support( 'custom-header', 'max-width' ) ); ?>px;
	}
	</style>
<?php
}

/**
 * Outputs markup to be displayed on the Appearance > Header admin panel.
 * This callback overrides the default markup displayed there.
 */

function travelify_admin_header_image() {
	?>
	<div id="headimg">
		<?php $header_image = get_header_image();
		if ( ! empty( $header_image ) ) : ?>
			<img src="<?php echo esc_url( $header_image ); ?>" class="header-image" width="<?php echo esc_attr( get_custom_header()->width ); ?>" height="<?php echo esc_attr( get_custom_header()->height ); ?>" alt="" />
		<?php endif; ?>
	</div>

<?php }


if ( ! function_exists( 'travelify_posted_on' ) ) :
/**
 * Prints HTML with meta information for the current post-date/time and author.
 */
function travelify_posted_on() {
	$time_string = '<time class="entry-date published updated" datetime="%1$s">%2$s</time>';
	if ( get_the_time( 'U' ) !== get_the_modified_time( 'U' ) ) {
		$time_string = '<time class="entry-date published" datetime="%1$s">%2$s</time><time class="updated" datetime="%3$s">%4$s</time>';
	}
	$time_string = sprintf( $time_string,
		esc_attr( get_the_date( 'c' ) ),
		esc_html( get_the_date() ),
		esc_attr( get_the_modified_date( 'c' ) ),
		esc_html( get_the_modified_date() )
	);
	$byline = sprintf(
		'<span class="author vcard"><a class="url fn n" href="' . esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ) . '">' . esc_html( get_the_author() ) . '</a></span>'
	);
	echo '<span class="byline"> ' . $byline . '</span><span class="posted-on">' . '<a href="' . esc_url( get_permalink() ) . '" rel="bookmark">' . $time_string . '</a>' . '</span>';
}
endif;

?>