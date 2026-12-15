<?php

/*
Elementor Categories Group
*/
function register_eyeon_elementor_categories( $elements_manager ) {
  $elements_manager->add_category(
    'eyeon',
    [
      'title' => esc_html__( 'EyeOn Portal', EYEON_NAMESPACE ),
      'icon' => 'fa fa-plug',
    ]
  );
}
add_action( 'elementor/elements/categories_registered', 'register_eyeon_elementor_categories' );

/*
Include Scripts & Styles
*/
function eyeon_elementor_scripts() {
  // mcd_include_css('fontawesome', 'assets/plugins/fontawesome/css/fontawesome-all.min.css');
  wp_register_style( 'eyeon-elementor-style', mcd_version_url( 'assets/css/elementor.min.css' ) );

  wp_register_script( 'eyeon-moment', mcd_version_url( 'assets/plugins/calendar/moment.min.js' ) );
  wp_register_script( 'eyeon-elementor-utils', mcd_version_url( 'elementor/js/utils.js' ) );
  wp_register_script( 'eyeon-elementor-center-website', mcd_version_url( 'elementor/js/center-website.js' ) );

  wp_register_script( 'eyeon-owl-carousel', mcd_version_url( 'assets/plugins/owl/owl.carousel.min.js' ) );
  wp_register_style( 'eyeon-owl-carousel', mcd_version_url( 'assets/plugins/owl/assets/owl.carousel.min.css' ) );
  wp_register_style( 'eyeon-owl-carousel-theme', mcd_version_url( 'assets/plugins/owl/assets/owl.theme.default.min.css' ) );
  
  wp_register_script( 'eyeon-rrule', mcd_version_url( 'assets/plugins/rrule/rrule.min.js' ), array('jquery'), null, array('strategy'  => 'defer'));
  
  wp_register_script( 'eyeon-date-fns', mcd_version_url( 'assets/plugins/date-fns.min.js' ) );

  wp_register_script( 'eyeon-map', mcd_version_url( 'assets/map-releases/'.THREEJS_MAP_V1_VERSION.'/main.js' ), array(), null, true );
  wp_register_style( 'eyeon-map', mcd_version_url( 'assets/map-releases/'.THREEJS_MAP_V1_VERSION.'/main.css' ) );

  wp_register_script( 'eyeon-map-v2', mcd_version_url( 'assets/map-v2-releases/'.THREEJS_MAP_V2_VERSION.'/main.js' ), array(), null, true );
  wp_register_style( 'eyeon-map-v2', mcd_version_url( 'assets/map-v2-releases/'.THREEJS_MAP_V2_VERSION.'/main.css' ) );
}
add_action( 'wp_enqueue_scripts', 'eyeon_elementor_scripts' );

/*
Map bundle handling

The map widget no longer declares its bundle in get_script_depends() /
get_style_depends() (Elementor pins those per page in `_elementor_page_assets`),
so:
 - the Elementor editor preview (which enqueues every widget's dependencies)
   gets the bundle through the hooks below, and
 - pages whose saved Elementor snapshot still lists the wrong bundle (e.g. a
   page saved while the center was on V1) have the stale bundle dequeued.
render.php enqueues the correct bundle for the widget itself.
*/
function eyeon_elementor_preview_map_assets() {
  $handle = ( eyeon_get_map_version() === 2 ) ? 'eyeon-map-v2' : 'eyeon-map';
  wp_enqueue_script( $handle );
}
add_action( 'elementor/preview/enqueue_scripts', 'eyeon_elementor_preview_map_assets' );

function eyeon_elementor_preview_map_styles() {
  $handle = ( eyeon_get_map_version() === 2 ) ? 'eyeon-map-v2' : 'eyeon-map';
  wp_enqueue_style( $handle );
}
add_action( 'elementor/preview/enqueue_styles', 'eyeon_elementor_preview_map_styles' );

/**
 * Dequeue the map bundle that does not match the center's map version.
 * Runs at several late points because Elementor can enqueue a page's saved
 * assets while the content renders (after wp_enqueue_scripts).
 */
function eyeon_elementor_dequeue_stale_map_bundle() {
  if ( is_admin() ) {
    return;
  }

  // Only act when one of our map handles is actually queued, so pages without
  // a map never trigger the center API lookup.
  $v1_queued = wp_script_is( 'eyeon-map', 'enqueued' ) || wp_style_is( 'eyeon-map', 'enqueued' );
  $v2_queued = wp_script_is( 'eyeon-map-v2', 'enqueued' ) || wp_style_is( 'eyeon-map-v2', 'enqueued' );
  if ( ! $v1_queued && ! $v2_queued ) {
    return;
  }

  // Leave the Elementor editor preview alone; it is handled by the hooks above.
  if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
    return;
  }

  $map_version = eyeon_get_map_version();
  if ( $map_version === null ) {
    return; // Center unavailable: don't guess.
  }

  $stale = ( $map_version === 2 ) ? 'eyeon-map' : 'eyeon-map-v2';
  $marker = ( $map_version === 2 ) ? '/assets/map-releases/' : '/assets/map-v2-releases/';

  // Only touch handles registered by this plugin.
  $script = wp_scripts()->registered[ $stale ] ?? null;
  if ( $script && is_string( $script->src ) && strpos( $script->src, $marker ) !== false ) {
    wp_dequeue_script( $stale );
  }
  $style = wp_styles()->registered[ $stale ] ?? null;
  if ( $style && is_string( $style->src ) && strpos( $style->src, $marker ) !== false ) {
    wp_dequeue_style( $stale );
  }
}
add_action( 'wp_enqueue_scripts', 'eyeon_elementor_dequeue_stale_map_bundle', PHP_INT_MAX );
add_action( 'wp_print_styles', 'eyeon_elementor_dequeue_stale_map_bundle', 0 );
add_action( 'wp_print_footer_scripts', 'eyeon_elementor_dequeue_stale_map_bundle', 1 );

/*
Scripts & Styles for Elementor widget editor
*/
function eyeon_elementor_editor_scripts() {
  global $mcd_settings;

  // Shared loading / empty / error messages for async-filled select2 controls
  wp_register_script( 'eyeon-async-select-state-script', mcd_version_url( 'elementor/controls/async-select-state.js' ), array('jquery') );

  // Retailers Categories Select2
  wp_register_script( 'eyeon-retailers-categories-script', mcd_version_url( 'elementor/controls/retailer-categories.js' ), array('jquery', 'eyeon-async-select-state-script') );
  $categoriesCustomData = array(
    'ajaxurl' => admin_url('admin-ajax.php'),
    'api_endpoint' => MCD_API_STORES.'/categories',
    'nonce' => wp_create_nonce('eyeon_api_nonce')
  );
  wp_localize_script('eyeon-retailers-categories-script', 'categoriesCustomData', $categoriesCustomData);
  wp_enqueue_script( 'eyeon-retailers-categories-script' );

  // Retailers Tags Select2
  wp_register_script( 'eyeon-retailers-tags-script', mcd_version_url( 'elementor/controls/retailer-tags.js' ), array('jquery', 'eyeon-async-select-state-script') );
  $tagsCustomData = array(
    'ajaxurl' => admin_url('admin-ajax.php'),
    'api_endpoint' => MCD_API_STORES.'/tags',
    'nonce' => wp_create_nonce('eyeon_api_nonce')
  );
  wp_localize_script('eyeon-retailers-tags-script', 'tagsCustomData', $tagsCustomData);
  wp_enqueue_script( 'eyeon-retailers-tags-script' );

  // Events Categories Select2
  // wp_register_script( 'eyeon-events-categories-script', mcd_version_url( 'elementor/controls/event-categories.js' ) );
  // $categoriesCustomData = array(
  //   'center_id' => $mcd_settings['center_id'],
  //   'api_endpoint' => MCD_API_EVENTS.'/categories'
  // );
  // wp_localize_script('eyeon-events-categories-script', 'categoriesCustomData', $categoriesCustomData);
  // wp_enqueue_script( 'eyeon-events-categories-script' );
}
add_action('elementor/editor/after_enqueue_scripts', 'eyeon_elementor_editor_scripts');

/*
Register Elementor Widgets
*/
function register_eyeon_widgets( $widgets_manager ) {
  require_once plugin_dir_path( __FILE__).'widgets/stores/index.php';
  $widgets_manager->register( new \EyeOn_Stores_Widget() );

  require_once plugin_dir_path( __FILE__).'widgets/events/index.php';
  $widgets_manager->register( new \EyeOn_Events_Widget() );

  require_once plugin_dir_path( __FILE__).'widgets/deals/index.php';
  $widgets_manager->register( new \EyeOn_Deals_Widget() );

  require_once plugin_dir_path( __FILE__).'widgets/careers/index.php';
  $widgets_manager->register( new \EyeOn_Careers_Widget() );

  require_once plugin_dir_path( __FILE__).'widgets/map/index.php';
  $widgets_manager->register( new \EyeOn_Map_Widget() );

  require_once plugin_dir_path( __FILE__).'widgets/news/index.php';
  $widgets_manager->register( new \EyeOn_News_Widget() );

  require_once plugin_dir_path( __FILE__).'widgets/center-hours/index.php';
  $widgets_manager->register( new \EyeOn_Center_Hours_Widget() );

  require_once plugin_dir_path( __FILE__).'widgets/alert-bar/index.php';
  $widgets_manager->register( new \EyeOn_Alert_Bar_Widget() );

  require_once plugin_dir_path( __FILE__).'widgets/banners/index.php';
  $widgets_manager->register( new \EyeOn_Banner_Widget() );

  require_once plugin_dir_path( __FILE__).'widgets/search/index.php';
  $widgets_manager->register( new \EyeOn_Search_Widget() );
}  
add_action('elementor/widgets/register', 'register_eyeon_widgets');

