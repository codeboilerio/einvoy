<?php
// Write every available format of every issued invoice, in the layout bin/validate.sh reads.
$dir = $args[0];
$map = array( 'facturx' => 'facturx', 'peppol' => 'peppol', 'xrechnung_ubl' => 'xrechnung-ubl', 'xrechnung_cii' => 'xrechnung-cii' );
foreach ( wc_get_orders( array( 'limit' => -1, 'meta_key' => '_einvoy_number' ) ) as $order ) {
	$m = \Einvoy\Documents::model( $order );
	$name = 'order-' . $order->get_id();
	foreach ( \Einvoy\Documents::available( $m ) as $f ) {
		$sub = $dir . '/' . $map[ $f ];
		if ( 0 === strpos( $f, 'xrechnung' ) && 'DE' !== $m['buyer']['address']['country'] ) { continue; }
		wp_mkdir_p( $sub );
		file_put_contents( $sub . '/' . $name . ( 'facturx' === $f ? '.pdf' : '.xml' ), \Einvoy\Documents::render( $m, $f ) );
	}
	$errs = array();
	foreach ( array( 'facturx', 'peppol', 'xrechnung' ) as $p ) { foreach ( \Einvoy\Model::check( $m, $p ) as $c ) { $errs[ $c['rule'] ] = $c['level']; } }
	echo $name . ' ' . $m['number'] . ' ' . implode( ',', \Einvoy\Documents::available( $m ) ) . ' checks:' . json_encode( $errs ) . ' rounding:' . $m['totals']['rounding'] . "\n";
}
