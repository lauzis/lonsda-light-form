<?php
/**
 * PHPUnit bootstrap for unit tests: no WordPress, only the functions the
 * classes under test call, stubbed.
 *
 * Runs once per translation plugin (composer test): LANG_BACKEND=wpml,
 * polylang or none loads the shared package's fake WPML or fake Polylang.
 */

require dirname( __DIR__ ) . '/vendor/autoload.php';
require dirname( __DIR__ ) . '/vendor/lauzis/wp-plugin-packages/bootstrap.php';

define( 'ABSPATH', __DIR__ . '/' );
define( 'LLF_SLUG', 'lonsda-light-form' );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'WP_LANG_DIR', sys_get_temp_dir() . '/llf-tests/languages' );

$GLOBALS['__llf_test_filters'] = array();
$GLOBALS['__llf_test_locale']  = array( 'en_US' );
$GLOBALS['__llf_test_gettext'] = array();

function add_filter( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['__llf_test_filters'][ $tag ][] = array( $callback, $accepted_args );
	return true;
}

function add_action( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
	return add_filter( $tag, $callback, $priority, $accepted_args );
}

function has_filter( $tag, $callback = false ) {
	return ! empty( $GLOBALS['__llf_test_filters'][ $tag ] );
}

function has_action( $tag, $callback = false ) {
	return has_filter( $tag, $callback );
}

function apply_filters( $tag, $value, ...$args ) {
	foreach ( $GLOBALS['__llf_test_filters'][ $tag ] ?? array() as list( $callback, $count ) ) {
		$value = $callback( ...array_slice( array_merge( array( $value ), $args ), 0, max( 1, $count ) ) );
	}
	return $value;
}

function do_action( $tag, ...$args ) {
	foreach ( $GLOBALS['__llf_test_filters'][ $tag ] ?? array() as list( $callback, $count ) ) {
		$callback( ...array_slice( $args, 0, $count ) );
	}
}

function __( $text, $domain = 'default' ) {
	return $text;
}

/** Locale switching: a stack, as core keeps one. */
function determine_locale() {
	return end( $GLOBALS['__llf_test_locale'] );
}

function get_locale() {
	return $GLOBALS['__llf_test_locale'][0];
}

function switch_to_locale( $locale ) {
	$GLOBALS['__llf_test_locale'][] = $locale;
	return true;
}

function restore_previous_locale() {
	array_pop( $GLOBALS['__llf_test_locale'] );
	return true;
}

/** Gettext: translations by locale, then key. */
function translate_with_gettext_context( $text, $context, $domain = 'default' ) {
	return $GLOBALS['__llf_test_gettext'][ determine_locale() ][ $context ] ?? $text;
}

function unload_textdomain( $domain, $reloadable = false ) {
	return true;
}

function load_textdomain( $domain, $path ) {
	return true;
}

function wp_mkdir_p( $dir ) {
	return is_dir( $dir ) || mkdir( $dir, 0777, true );
}

// The shared library loads on plugins_loaded, which never fires here.
WpPackages_Registry::boot();

require dirname( __DIR__ ) . '/vendor/lauzis/wp-plugin-packages/testing/load.php';
\Lauzis\WpPackages\Testing\load_language_backend( getenv( 'LANG_BACKEND' ) ?: 'none' );
require dirname( __DIR__ ) . '/vendor/lauzis/wp-plugin-packages/testing/wp-functions.php';
