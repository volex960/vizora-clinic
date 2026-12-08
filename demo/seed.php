<?php
/**
 * Demo data for the browser demo only: a few appointments so the dashboard is not empty.
 *
 * @package vizora-clinic
 */

require '/app/inc/db.php';

date_default_timezone_set( 'Africa/Cairo' );
$pdo = db();

if ( (int) $pdo->query( 'SELECT COUNT(*) FROM appointments' )->fetchColumn() > 0 ) {
	echo 'ok';
	return;
}

$today    = date( 'Y-m-d' );
$tomorrow = date( 'Y-m-d', strtotime( '+1 day' ) );
$now      = date( 'Y-m-d H:i:s' );

$rows = array(
	array( 'VZ-DEMO-1', 'منى عبد الرحمن', '01001234567', 1, $today, '09:30', 'done', 'كشف ومتابعة ضغط' ),
	array( 'VZ-DEMO-2', 'خالد السيد', '01112223334', 2, $today, '11:00', 'confirmed', '' ),
	array( 'VZ-DEMO-3', 'هدى فتحي', '01223334445', 3, $today, '15:30', 'pending', '' ),
	array( 'VZ-DEMO-4', 'أحمد سمير', '01098765432', 1, $tomorrow, '12:00', 'confirmed', 'متابعة تحاليل' ),
);

$st = $pdo->prepare( 'INSERT INTO appointments ( ref, name, phone, service_id, date, time, status, notes, created_at ) VALUES ( ?,?,?,?,?,?,?,?,? )' );
foreach ( $rows as $r ) {
	$st->execute( array_merge( $r, array( $now ) ) );
}

echo 'ok';
