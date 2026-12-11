<?php
/**
 * Test bootstrap: loads the pure classes (model, writers, PDF) with the few WordPress functions they use stubbed.
 *
 * @package Einvoy
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! defined( 'EINVOY_DIR' ) ) {
	define( 'EINVOY_DIR', dirname( __DIR__ ) . '/' );
}
if ( ! function_exists( '__' ) ) {
	function __( $text ) { return $text; }
	function esc_html__( $text ) { return $text; }
	function wp_list_pluck( $list, $field ) { return array_map( function ( $r ) use ( $field ) { return $r[ $field ]; }, $list ); }
	function apply_filters( $hook, $value ) { return $value; }
}

require_once EINVOY_DIR . 'includes/class-model.php';
require_once EINVOY_DIR . 'includes/class-xml.php';
require_once EINVOY_DIR . 'includes/class-ubl.php';
require_once EINVOY_DIR . 'includes/class-endpoint.php';
require_once EINVOY_DIR . 'includes/class-cii.php';
foreach ( array( 'class-font.php', 'class-pdf.php', 'class-invoice-pdf.php' ) as $f ) {
	if ( file_exists( EINVOY_DIR . 'includes/' . $f ) ) {
		require_once EINVOY_DIR . 'includes/' . $f;
	}
}
require_once __DIR__ . '/fixtures.php';
