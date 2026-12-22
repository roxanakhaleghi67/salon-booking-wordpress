<?php
/**
 * ساخت آیکون‌های اپلیکیشن (PWA) با GD.
 *
 * استفاده: php app/icons/generate-icons.php
 *
 * @package Salon_Beauty
 */

$dir = __DIR__;
if ( ! function_exists( 'imagecreatetruecolor' ) ) {
	fwrite( STDERR, "GD نصب نیست.\n" );
	exit( 1 );
}

$deep   = array( 0xc4, 0x3a, 0x56 );
$accent = array( 0xf3, 0xc9, 0x6b );

foreach ( array( 192, 512 ) as $size ) {
	$img = imagecreatetruecolor( $size, $size );
	$bg  = imagecolorallocate( $img, $deep[0], $deep[1], $deep[2] );
	imagefilledrectangle( $img, 0, 0, $size, $size, $bg );

	$fg = imagecolorallocate( $img, $accent[0], $accent[1], $accent[2] );
	imagefilledellipse( $img, (int) ( $size / 2 ), (int) ( $size * 0.42 ), (int) ( $size * 0.30 ), (int) ( $size * 0.30 ), $fg );
	imagesetthickness( $img, max( 2, (int) ( $size * 0.02 ) ) );
	imageellipse( $img, (int) ( $size / 2 ), (int) ( $size / 2 ), (int) ( $size * 0.56 ), (int) ( $size * 0.56 ), $fg );

	imagepng( $img, $dir . '/icon-' . $size . '.png' );
	imagedestroy( $img );
	echo "ساخته شد: icon-{$size}.png\n";
}
