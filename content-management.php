<?php
 
/**

 * @package ContentManagement

 */

/*

Plugin Name: Content Management

Plugin URI: https://github.com/Ramalj

Description: Managing Guest posts, Content writing and Author access and Permission

Version: 2

Author: ramal Jayaratne

Author URI: https://github.com/Ramalj

License: GPLv2 or later


*/

// Function to enqueue the CSS
function content_management_enqueue_styles() {
    // Path to your CSS file relative to the WordPress installation directory.
    $plugin_css_path = plugin_dir_url( __FILE__ ) . 'assets/css/style.css';

    // Enqueue the CSS file with a handle of 'content-management'
    wp_enqueue_style( 'content-management', $plugin_css_path );
}

// Hook the function to 'wp_enqueue_scripts' action
add_action( 'wp_enqueue_scripts', 'content_management_enqueue_styles' );

function add_inline_script_to_footer() {
    ?>
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const tocHeader = document.querySelector(".wp-block-rank-math-toc-block h2");
        const tocNav = document.querySelector(".wp-block-rank-math-toc-block nav");

        tocHeader.addEventListener("click", function() {
            if (tocNav.style.display === "none" || tocNav.style.display === "") {
                tocNav.style.display = "block";
            } else {
                tocNav.style.display = "none";
            }
        });
    });
    </script>
    <?php
}
add_action('wp_footer', 'add_inline_script_to_footer');




// Author Hide Posts

// Show author - only posts and media related
add_action('pre_get_posts', 'query_set_only_author' );
function query_set_only_author( $wp_query ) {
global $current_user;
if( is_admin() && !current_user_can('edit_others_posts') ) {
$wp_query->set( 'author', $current_user->ID );
add_filter('views_edit-post', 'fix_post_counts');
add_filter('views_upload', 'fix_media_counts');
}
}
// re counts for authors
function fix_post_counts($views) {
global $current_user, $wp_query;
unset($views['mine']);
$types = array(
array( 'status' => NULL ),
array( 'status' => 'publish' ),
array( 'status' => 'draft' ),
array( 'status' => 'pending' ),
array( 'status' => 'trash' )
);
foreach( $types as $type ) {
$query = array(
'author' => $current_user->ID,
'post_type' => 'post',
'post_status' => $type['status']
);
$result = new WP_Query($query);
if( $type['status'] == NULL ):
$class = ($wp_query->query_vars['post_status'] == NULL) ? ' class="current"' : '';
$views['all'] = sprintf(__('<a href="%s"'. $class .'>All <span class="count">(%d)</span></a>', 'all'),
admin_url('edit.php?post_type=post'),
$result->found_posts);
elseif( $type['status'] == 'publish' ):
$class = ($wp_query->query_vars['post_status'] == 'publish') ? ' class="current"' : '';
$views['publish'] = sprintf(__('<a href="%s"'. $class .'>Published <span class="count">(%d)</span></a>', 'publish'),
admin_url('edit.php?post_status=publish&post_type=post'),
$result->found_posts);
elseif( $type['status'] == 'draft' ):
$class = ($wp_query->query_vars['post_status'] == 'draft') ? ' class="current"' : '';
$views['draft'] = sprintf(__('<a href="%s"'. $class .'>Draft'. ((sizeof($result->posts) > 1) ? "s" : "") .' <span class="count">(%d)</span></a>', 'draft'),
admin_url('edit.php?post_status=draft&post_type=post'),
$result->found_posts);
elseif( $type['status'] == 'pending' ):
$class = ($wp_query->query_vars['post_status'] == 'pending') ? ' class="current"' : '';
$views['pending'] = sprintf(__('<a href="%s"'. $class .'>Pending <span class="count">(%d)</span></a>', 'pending'),
admin_url('edit.php?post_status=pending&post_type=post'),
$result->found_posts);
elseif( $type['status'] == 'trash' ):
$class = ($wp_query->query_vars['post_status'] == 'trash') ? ' class="current"' : '';
$views['trash'] = sprintf(__('<a href="%s"'. $class .'>Trash <span class="count">(%d)</span></a>', 'trash'),
admin_url('edit.php?post_status=trash&post_type=post'),
$result->found_posts);
endif;
}
return $views;
}
// Fix media counts
function fix_media_counts($views) {
global $wpdb, $current_user, $post_mime_types, $avail_post_mime_types;
$views = array();
$count = $wpdb->get_results( "
SELECT post_mime_type, COUNT( * ) AS num_posts
FROM $wpdb->posts
WHERE post_type = 'attachment'
AND post_author = $current_user->ID
AND post_status != 'trash'
GROUP BY post_mime_type
", ARRAY_A );
foreach( $count as $row )
$_num_posts[$row['post_mime_type']] = $row['num_posts'];
$_total_posts = array_sum($_num_posts);
$detached = isset( $_REQUEST['detached'] ) || isset( $_REQUEST['find_detached'] );
if ( !isset( $total_orphans ) )
$total_orphans = $wpdb->get_var("
SELECT COUNT( * )
FROM $wpdb->posts
WHERE post_type = 'attachment'
AND post_author = $current_user->ID
AND post_status != 'trash'
AND post_parent < 1
");
$matches = wp_match_mime_types(array_keys($post_mime_types), array_keys($_num_posts));
foreach ( $matches as $type => $reals )
foreach ( $reals as $real )
$num_posts[$type] = ( isset( $num_posts[$type] ) ) ? $num_posts[$type] + $_num_posts[$real] : $_num_posts[$real];
$class = ( empty($_GET['post_mime_type']) && !$detached && !isset($_GET['status']) ) ? ' class="current"' : '';
$views['all'] = "<a href='upload.php'$class>" . sprintf( __('All <span class="count">(%s)</span>', 'uploaded files' ), number_format_i18n( $_total_posts )) . '</a>';
foreach ( $post_mime_types as $mime_type => $label ) {
$class = '';
if ( !wp_match_mime_types($mime_type, $avail_post_mime_types) )
continue;
if ( !empty($_GET['post_mime_type']) && wp_match_mime_types($mime_type, $_GET['post_mime_type']) )
$class = ' class="current"';
if ( !empty( $num_posts[$mime_type] ) )
$views[$mime_type] = "<a href='upload.php?post_mime_type=$mime_type'$class>" . sprintf( translate_nooped_plural( $label[2], $num_posts[$mime_type] ), $num_posts[$mime_type] ) . '</a>';
}
$views['detached'] = '<a href="upload.php?detached=1"' . ( $detached ? ' class="current"' : '' ) . '>' . sprintf( __( 'Unattached <span class="count">(%s)</span>', 'detached files' ), $total_orphans ) . '</a>';
return $views;
}












// Content Status Start 
function cptui_register_my_taxes() {

	/**
	 * Taxonomy: Content Status.
	 */

	$labels = [
		"name" => __( "Content Status", "feminine-lite-max" ),
		"singular_name" => __( "Content Status", "feminine-lite-max" ),
	];

	
	$args = [
		"label" => __( "Content Status", "feminine-lite-max" ),
		"labels" => $labels,
		"public" => false,
		"publicly_queryable" => false,
		"hierarchical" => true,
		"show_ui" => true,
		"show_in_menu" => true,
		"show_in_nav_menus" => true,
		"query_var" => true,
		"rewrite" => [ 'slug' => 'content_status', 'with_front' => true, ],
		"show_admin_column" => true,
		"show_in_rest" => true,
		"show_tagcloud" => true,
		"rest_base" => "content_status",
		"rest_controller_class" => "WP_REST_Terms_Controller",
		"show_in_quick_edit" => true,
		"show_in_graphql" => false,

	];
	register_taxonomy( "content_status", [ "post" ], $args );
}
add_action( 'init', 'cptui_register_my_taxes' );


function cptui_register_my_taxes_content_status() {

	/**
	 * Taxonomy: Content Status.
	 */

	$labels = [
		"name" => __( "Content Status", "feminine-lite-max" ),
		"singular_name" => __( "Content Status", "feminine-lite-max" ),
	];

	
	$args = [
		"label" => __( "Content Status", "feminine-lite-max" ),
		"labels" => $labels,
		"public" => false,
		"publicly_queryable" => false,
		"hierarchical" => true,
		"show_ui" => true,
		"show_in_menu" => true,
		"show_in_nav_menus" => true,
		"query_var" => true,
		"rewrite" => [ 'slug' => 'content_status', 'with_front' => true, ],
		"show_admin_column" => true,
		"show_in_rest" => true,
		"show_tagcloud" => true,
		"rest_base" => "content_status",
		"rest_controller_class" => "WP_REST_Terms_Controller",
		"show_in_quick_edit" => true,
		"show_in_graphql" => false,
	    "capabilities"    => array(
'manage_terms'  => 'manage_options',
              'edit_terms'    => 'manage_options',
              'delete_terms'  => 'manage_options',
              'assign_terms'  => 'manage_categories'
         ),

	];
	register_taxonomy( "content_status", [ "post" ], $args );
}
add_action( 'init', 'cptui_register_my_taxes_content_status' );



// ---------------- table walata table-container damma -----------  //
function wrap_tables_with_div( $content ) {
    // Wrap tables inside a figure tag
    $pattern1 = '/<figure(.*?)><table(.*?)>(.*?)<\/table><\/figure>/is';
    $replacement1 = '<div class="table-container"><figure$1><table$2>$3</table></figure></div>';
    $content = preg_replace( $pattern1, $replacement1, $content );

    // Wrap tables not inside a figure tag
    $pattern2 = '/<table(.*?)>(.*?)<\/table>/is';
    $replacement2 = '<div class="table-container"><table$1>$2</table></div>';
    $content = preg_replace( $pattern2, $replacement2, $content );

    return $content;
}
add_filter( 'the_content', 'wrap_tables_with_div' );
     	



// ---------------- amazon affiliate disclosure text -----------  //
function insert_disclaimer_after_title($content) {
    // Only modify the content for single post views in the 'product-review' category.
    if (is_single() && in_category('product-review')) {
        $disclaimer = '<div class="disclaimer_content"><p>We independently select all products and services. If you buy through links we provide, we may earn a commission.</p></div>';
        $content = $disclaimer . $content;
    }
    return $content;
}

add_filter('the_content', 'insert_disclaimer_after_title');



/**
 * Filter to disable Content AI test.
 */
add_filter('rank_math/researches/tests', function ($tests, $type) {
	unset($tests['hasContentAI']);
	return $tests;
}, 10, 2);

/**
 * Filter to disable Number in Title test
 */
add_filter('rank_math/researches/tests', function ($tests, $type) {
	unset($tests['titleHasNumber']);
	return $tests;
}, 10, 2 );

/**
 * Filter to disable Title has Power Words test
 */
add_filter('rank_math/researches/tests', function ($tests, $type) {
	unset($tests['titleHasPowerWords']);
	return $tests;
}, 10, 2 );https://safemodewiki.com/wp-admin/plugin-editor.php?file=Content-Management%2FContent-Management.php&plugin=Content-Management%2FContent-Management.php

/**
 * Filter to disable Title Sentiment test
 */
add_filter('rank_math/researches/tests', function ($tests, $type) {
	unset($tests['titleSentiment']);
	return $tests;
}, 10, 2 );


// Content Manager Can assign User Role when adding new User
function filter_roles_for_content_manager($all_roles) {
    $current_user = wp_get_current_user();
    if (in_array('internal-level-1', $current_user->roles)) {
        // If the current user is a "content manager", only return 'author' role.
        return array('author' => $all_roles['author']);
    }
    return $all_roles;
}
add_filter('editable_roles', 'filter_roles_for_content_manager');


// add an author dropdown menu to the WordPress "All Posts" dashboard using custom code

function add_author_dropdown_filter() {
    global $typenow;

    // Check if we are on the 'post' post type edit screen
    if ($typenow == 'post') {
        $author_args = array(
            'show_option_all' => 'All Authors',
            'name' => 'author_filter',
            'selected' => isset($_GET['author_filter']) ? $_GET['author_filter'] : '',
            'who' => 'authors'
        );

        wp_dropdown_users($author_args);
    }
}

function filter_posts_by_author($query) {
    global $pagenow;

    // Check if we are on the 'edit.php' page and 'post' post type
    if (is_admin() && $pagenow == 'edit.php' && isset($_GET['author_filter']) && $_GET['author_filter'] > 0) {
        $query->set('author', $_GET['author_filter']);
    }
}

add_action('restrict_manage_posts', 'add_author_dropdown_filter');
add_filter('parse_query', 'filter_posts_by_author');









// =================================================================================
function buffer_start() { 
    ob_start("insert_reviewed_by_after_title"); 
}

function buffer_end() { 
    ob_end_flush(); 
}

function insert_reviewed_by_after_title($content) {
    if (is_single()) {
        $post_author_id = get_post_field('post_author', get_the_ID());

        // Retrieve the last revision of the post
        $last_revision = wp_get_post_revisions(get_the_ID(), array('posts_per_page' => 1));
        $last_revision = reset($last_revision); // Get the first (latest) item
        $last_modified_author_id = $last_revision->post_author;

        // Check if the last modified user is different from the post author
        if ((string)$last_modified_author_id !== (string)$post_author_id) {
            $last_modified_author_name = get_the_author_meta('display_name', $last_modified_author_id);
            $author_url = get_author_posts_url($last_modified_author_id);

            if ($author_url === false) {
                // Log error or handle case when URL cannot be retrieved
            }

            $reviewed_by_content = '<div class="reviewed-by-container"><p class="reviewed-by"> <i class="fas fa-check-circle"></i> Reviewed By Expert :  <i class="far fa-user-circle"></i> <a href="' . esc_url($author_url) . '">' . esc_html($last_modified_author_name) . '</a></p></div>';

            // Insert after the first closing </h1> tag
            $content = preg_replace("/(<\/h1>)/", "$1" . $reviewed_by_content, $content, 1);
        }
    }
    return $content;
}

add_action('wp_head', 'buffer_start');
add_action('wp_footer', 'buffer_end');


// ===============================================================================
// Show updated / published date on post
