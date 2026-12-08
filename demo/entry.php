<?php
/**
 * Demo entry point: runs the real app with a request injected by the browser harness.
 *
 * @package vizora-clinic
 */

$req = json_decode( (string) file_get_contents( '/app/_req.json' ), true );
$req = is_array( $req ) ? $req : array();

$_GET     = isset( $req['get'] ) && is_array( $req['get'] ) ? $req['get'] : array();
$_POST    = isset( $req['post'] ) && is_array( $req['post'] ) ? $req['post'] : array();
$_SERVER['REQUEST_METHOD'] = ( isset( $req['method'] ) && 'POST' === $req['method'] ) ? 'POST' : 'GET';
$_SERVER['HTTPS']          = '';
$_SERVER['HTTP_HOST']      = 'demo.local';

// Demo only: keep PHP notices out of the page so redirects and headers work.
error_reporting( E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED );
ini_set( 'display_errors', '0' );

if ( PHP_SESSION_NONE === session_status() ) {
	session_start();
}

$sess_file = '/app/demo/_sess.json';
$sess      = is_file( $sess_file ) ? json_decode( (string) file_get_contents( $sess_file ), true ) : array();
$_SESSION  = is_array( $sess ) ? $sess : array();
register_shutdown_function(
	static function () use ( $sess_file ) {
		file_put_contents( $sess_file, json_encode( $_SESSION ) );
	}
);

$script = isset( $req['script'] ) ? ltrim( (string) $req['script'], '/' ) : 'index.php';
require '/app/' . $script;
