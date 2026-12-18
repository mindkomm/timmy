<?php

use Timmy\Helper;
use Timmy\Timmy;

/**
 * Tests images that WordPress rotates on upload based on their EXIF orientation.
 *
 * The test image has 400×300 pixels and an EXIF orientation of 6 (rotate 90° clockwise), which
 * WordPress saves as a rotated 300×400 image with a `-rotated` suffix.
 */
class TestRotatedImages extends TimmyUnitTestCase {
	public function set_up() {
		parent::set_up();

		if ( ! function_exists( 'exif_read_data' ) ) {
			$this->markTestSkipped( 'The exif extension is not available.' );
		}
	}

	public function test_wordpress_rotates_image_on_upload() {
		$attachment = $this->create_image( [ 'file' => 'exif-orientation-6.jpg' ] );

		$this->assertSame(
			'exif-orientation-6-rotated.jpg',
			wp_basename( get_attached_file( $attachment->ID, true ) )
		);
	}

	public function test_is_exif_rotated_image() {
		$attachment = $this->create_image( [ 'file' => 'exif-orientation-6.jpg' ] );

		$this->assertTrue( Helper::is_exif_rotated_image( $attachment->ID ) );
	}

	public function test_is_exif_rotated_image_with_unrotated_image() {
		$attachment = $this->create_image();

		$this->assertFalse( Helper::is_exif_rotated_image( $attachment->ID ) );
	}

	public function test_is_exif_rotated_image_with_scaled_image() {
		$attachment = $this->create_image( [ 'file' => 'huge.jpg' ] );

		$this->assertFalse( Helper::is_exif_rotated_image( $attachment->ID ) );
	}

	public function test_image_sizes_are_generated_from_rotated_image() {
		$attachment = $this->create_image( [ 'file' => 'exif-orientation-6.jpg' ] );

		$this->assertSame(
			$this->get_upload_url() . '/exif-orientation-6-rotated-150x150-c-default.jpg',
			get_timber_image_src( $attachment, 'thumbnail' )
		);
	}

	public function test_image_sizes_from_rotated_image_have_correct_orientation() {
		$attachment = $this->create_image( [ 'file' => 'exif-orientation-6.jpg' ] );

		$src = Timmy::resize(
			Helper::get_image_size( 'thumbnail' ),
			wp_get_attachment_image_src( $attachment->ID, 'full' )[0],
			0,
			150,
			'default',
			false
		);

		[ $width, $height ] = getimagesize( \Timber\ImageHelper::get_server_location( $src ) );

		$this->assertStringContainsString( 'exif-orientation-6-rotated-', $src );
		$this->assertLessThan( $height, $width );
	}

	public function test_src_image_size_filter_overrides_rotated_default() {
		$this->add_filter_temporarily( 'timmy/resize/src_image_size', function () {
			return 'original';
		} );

		$attachment = $this->create_image( [ 'file' => 'exif-orientation-6.jpg' ] );

		$this->assertSame(
			$this->get_upload_url() . '/exif-orientation-6-150x150-c-default.jpg',
			get_timber_image_src( $attachment, 'thumbnail' )
		);
	}
}
