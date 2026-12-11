<?php
/**
 * E-invoice box on the order screen (HPOS and legacy), and an orders-list column.
 *
 * @package Einvoy
 */

namespace Einvoy;

defined( 'ABSPATH' ) || exit;

/**
 * Admin order.
 */
class Admin_Order {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'box' ), 30 );
		add_action( 'admin_post_einvoy_order_action', array( __CLASS__, 'action' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( __CLASS__, 'column' ) );
		add_filter( 'manage_edit-shop_order_columns', array( __CLASS__, 'column' ) );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( __CLASS__, 'cell' ), 10, 2 );
		add_action( 'manage_shop_order_posts_custom_column', array( __CLASS__, 'cell' ), 10, 2 );
	}

	/**
	 * Order screen id (HPOS or posts).
	 *
	 * @return string
	 */
	private static function screen() {
		return function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
	}

	/**
	 * Register the box.
	 */
	public static function box() {
		add_meta_box( 'einvoy-order', __( 'E-invoice', 'einvoy' ), array( __CLASS__, 'render' ), self::screen(), 'side', 'high' );
	}

	/**
	 * Styles for the box.
	 *
	 * @param string $hook Hook.
	 */
	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || ( self::screen() !== $screen->id && 'edit-shop_order' !== $screen->id && 'woocommerce_page_wc-orders' !== $screen->id ) ) {
			return;
		}
		wp_enqueue_style( 'einvoy-admin', EINVOY_URL . 'assets/admin/order.css', array(), EINVOY_VERSION );
	}

	/**
	 * Box content.
	 *
	 * @param \WP_Post|\WC_Order $post_or_order Post or order.
	 */
	public static function render( $post_or_order ) {
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
		if ( ! $order ) {
			return;
		}
		echo '<div class="einvoy-box">';
		$rec = Documents::get( $order );
		if ( ! $rec ) {
			if ( ! Documents::eligible( $order ) ) {
				echo '<p>' . esc_html__( 'This order does not get an e-invoice.', 'einvoy' ) . '</p></div>';
				return;
			}
			$statuses = array_map( 'wc_get_order_status_name', (array) Settings::get( 'issue_on' ) );
			echo '<p>' . esc_html(
				sprintf(
					/* translators: %s: order statuses, comma separated. */
					__( 'No invoice yet. One is issued when the order becomes %s.', 'einvoy' ),
					implode( ', ', $statuses )
				)
			) . '</p>';
			self::button( $order, 'issue', __( 'Issue invoice now', 'einvoy' ), 'button-primary' );
			echo '</div>';
			return;
		}
		$m = Model::finalize( $rec['model'] );
		echo '<p class="einvoy-num"><strong>' . esc_html( $rec['number'] ) . '</strong> <span>' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( $rec['date'] ) ) ) . '</span></p>';
		echo '<ul class="einvoy-files">';
		$formats = Settings::formats();
		foreach ( Documents::available( $m ) as $f ) {
			echo '<li><a href="' . esc_url( Documents::url( $order, $f ) ) . '">' . esc_html( $formats[ $f ]['short'] ) . '</a>';
			$checks = Model::check( $m, self::check_profile( $f ) );
			$errors = array_filter(
				$checks,
				static function ( $c ) {
					return 'error' === $c['level'];
				}
			);
			if ( $errors ) {
				/* translators: %d: number of problems. */
				echo ' <span class="einvoy-warn">' . esc_html( sprintf( _n( '%d problem', '%d problems', count( $errors ), 'einvoy' ), count( $errors ) ) ) . '</span>';
			}
			echo '</li>';
		}
		echo '</ul>';

		$all = array();
		foreach ( Documents::available( $m ) as $f ) {
			foreach ( Model::check( $m, self::check_profile( $f ) ) as $c ) {
				$all[ $c['rule'] ] = $c;
			}
		}
		if ( $all ) {
			echo '<ul class="einvoy-checks">';
			foreach ( $all as $c ) {
				echo '<li class="einvoy-' . esc_attr( $c['level'] ) . '"><code>' . esc_html( $c['rule'] ) . '</code> ' . esc_html( $c['message'] ) . '</li>';
			}
			echo '</ul>';
		} else {
			echo '<p class="einvoy-ok">' . esc_html__( 'All checks passed.', 'einvoy' ) . '</p>';
		}
		echo '<p class="einvoy-total">' . esc_html__( 'Total', 'einvoy' ) . ' <strong>' . esc_html( Model::money( $m['totals']['inclusive'] ) . ' ' . $m['currency'] ) . '</strong></p>';
		self::button( $order, 'rebuild', __( 'Rebuild from order', 'einvoy' ), '' );
		echo '<p class="description">' . esc_html__( 'Rebuild reads the order and your settings again. The number and date stay the same.', 'einvoy' ) . '</p>';
		/**
		 * Fires at the end of the e-invoice box (Pro adds sending and status here).
		 *
		 * @param \WC_Order $order Order.
		 * @param array     $m     Finalized model.
		 */
		do_action( 'einvoy_order_box', $order, $m );
		echo '</div>';
	}

	/**
	 * The check profile for a format.
	 *
	 * @param string $format Format id.
	 * @return string
	 */
	private static function check_profile( $format ) {
		return 0 === strpos( $format, 'xrechnung' ) ? 'xrechnung' : ( 'peppol' === $format ? 'peppol' : 'facturx' );
	}

	/**
	 * An action link styled as a button.
	 *
	 * @param \WC_Order $order Order.
	 * @param string    $do    Action.
	 * @param string    $label Label.
	 * @param string    $class Extra class.
	 */
	private static function button( $order, $do, $label, $class ) {
		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'einvoy_order_action',
					'do'     => $do,
					'order'  => $order->get_id(),
				),
				admin_url( 'admin-post.php' )
			),
			'einvoy_order_' . $order->get_id()
		);
		echo '<p><a class="button ' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></p>';
	}

	/**
	 * Issue or rebuild.
	 */
	public static function action() {
		$id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
		check_admin_referer( 'einvoy_order_' . $id );
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'You cannot change this order.', 'einvoy' ), '', array( 'response' => 403 ) );
		}
		$order = wc_get_order( $id );
		if ( ! $order ) {
			wp_die( esc_html__( 'Order not found.', 'einvoy' ), '', array( 'response' => 404 ) );
		}
		$do  = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
		$msg = '';
		if ( 'issue' === $do && Documents::eligible( $order ) ) {
			Documents::issue( $order );
			$msg = 'issued';
		} elseif ( 'rebuild' === $do ) {
			Documents::rebuild( $order );
			$msg = 'rebuilt';
		}
		wp_safe_redirect( add_query_arg( 'einvoy_msg', $msg, $order->get_edit_order_url() ) );
		exit;
	}

	/**
	 * Notice after an action.
	 */
	public static function notice() {
		$msg = isset( $_GET['einvoy_msg'] ) ? sanitize_key( $_GET['einvoy_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$map = array(
			'issued'  => __( 'Invoice issued.', 'einvoy' ),
			'rebuilt' => __( 'Invoice rebuilt from the order. The number and date are unchanged.', 'einvoy' ),
		);
		if ( isset( $map[ $msg ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $map[ $msg ] ) . '</p></div>';
		}
	}

	/**
	 * Orders list column.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function column( $cols ) {
		$out = array();
		foreach ( $cols as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'order_total' === $k ) {
				$out['einvoy'] = __( 'Invoice', 'einvoy' );
			}
		}
		if ( ! isset( $out['einvoy'] ) ) {
			$out['einvoy'] = __( 'Invoice', 'einvoy' );
		}
		return $out;
	}

	/**
	 * Orders list cell.
	 *
	 * @param string       $col           Column.
	 * @param int|\WC_Order $post_or_order Post id or order.
	 */
	public static function cell( $col, $post_or_order ) {
		if ( 'einvoy' !== $col ) {
			return;
		}
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : wc_get_order( $post_or_order );
		$rec   = $order ? Documents::get( $order ) : null;
		if ( ! $rec ) {
			echo '<span class="einvoy-none" aria-label="' . esc_attr__( 'No invoice', 'einvoy' ) . '">–</span>';
			return;
		}
		echo '<a href="' . esc_url( Documents::url( $order, 'facturx' ) ) . '">' . esc_html( $rec['number'] ) . '</a>';
	}
}
