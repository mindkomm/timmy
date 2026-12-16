<?php

use Timber\ImageHelper;
use Timber\Timber;

/**
 * Class TestTimmy
 */
class TestTimmy extends TimmyUnitTestCase {
	public function test_create_image() {
		$attachment = $this->create_image();

		$src  = Timber::compile_string( '{{ img.src }}', [ 'img' => $attachment ] );
		$path = ImageHelper::get_server_location( $src );

		$this->assertFileExists( $path );
	}

	public function test_twig_lazy_filter() {
		$attachment = $this->create_image();
		$context    = [
			'size'  => 'large',
			'image' => $attachment,
		];

		// Default, srcset only.
		$result   = Timber::compile_string(
			'{{ image|get_timber_image_responsive(size)|lazy }}',
			$context
		);
		$expected = sprintf(
			' data-srcset="%1$s/test-560x0-c-default.jpg 560w, %1$s/test-1400x0-c-default.jpg 1400w" sizes="100vw" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" width="1400" height="933" loading="lazy" alt=""',
			$this->get_upload_url()
		);

		$this->assertEquals( $expected, $result );

		// Srcset and src.
		$result   = Timber::compile_string(
			"{{ image|get_timber_image_responsive(size)|lazy(['srcset', 'src']) }}",
			$context
		);
		$expected = sprintf(
			' data-srcset="%1$s/test-560x0-c-default.jpg 560w, %1$s/test-1400x0-c-default.jpg 1400w" sizes="100vw" data-src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" width="1400" height="933" loading="lazy" alt=""',
			$this->get_upload_url()
		);

		$this->assertEquals( $expected, $result );

		// Srcset, src and sizes.
		$result   = Timber::compile_string(
			"{{ image|get_timber_image_responsive(size)|lazy(['srcset', 'src', 'sizes']) }}",
			$context
		);
		$expected = sprintf(
			' data-srcset="%1$s/test-560x0-c-default.jpg 560w, %1$s/test-1400x0-c-default.jpg 1400w" data-sizes="100vw" data-src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" width="1400" height="933" loading="lazy" alt=""',
			$this->get_upload_url()
		);

		$this->assertEquals( $expected, $result );
	}

	/**
	 * Tests when an image has only one size.
	 *
	 * No 'sizes' attribute should be present when an image has only one size.
	 *
	 * @ticket https://github.com/mindkomm/timmy/issues/32
	 */
	function test_one_size_without_srcset() {
		$attachment = $this->create_image();
		$result     = get_timber_image_responsive_src( $attachment, 'one-size' );

		$expected = ' src="' . $this->get_upload_url() . '/test-768x0-c-default.jpg" width="768" height="512" loading="lazy"';

		$this->assertEquals( $expected, $result );
	}

	/**
	 * Test with when an attachment is assigned to a post that was already delete.
	 *
	 * @link https://github.com/mindkomm/timmy/issues/39
	 */
	function test_attached_image_with_missing_post() {
		$post_id = $this->factory()->post->create();
		wp_delete_post( $post_id, true );

		$attachment = $this->create_image( [
			'post_parent' => $post_id,
		] );

		$expected = sprintf(
			' srcset="%1$s/test-560x0-c-default.jpg 560w, %1$s/test-1400x0-c-default.jpg 1400w" sizes="100vw" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" width="1400" height="933" loading="lazy" alt=""',
			$this->get_upload_url()
		);

		$result = get_timber_image_responsive( $attachment, 'large' );

		$this->assertEquals( $expected, $result );
	}

	public function test_timmy_ignores_pdf() {
		$attachment_id = $this->create_image_attachment( 0, 'example.pdf' );
		$result = image_downsize( $attachment_id );

		$this->assertFalse( $result );
	}

	public function test_timmy_ignores_svg() {
		$filter = function( $ignore) {
			$this->assertEquals( true, $ignore );

			return $ignore;
		};

		$this->add_filter_temporarily( 'timmy/resize/ignore', $filter, 99 );

		$attachment = $this->create_image( [ 'file' => 'sveegee.svg' ] );
		image_downsize( $attachment->ID );
	}

	public function test_timmy_ignores_video() {
		$attachment_id = $this->create_image_attachment( 0, 'video.mp4' );
		$result = image_downsize( $attachment_id );

		$this->assertFalse( $result );
	}

	public function test_timmy_ignores_svg_when_generating_metadata() {
		$attachment = $this->create_image( [ 'file' => 'sveegee.svg' ] );
		$file_src   = get_attached_file( $attachment->ID );
		$meta       = wp_generate_attachment_metadata( $attachment->ID, $file_src );

		$this->assertArrayNotHasKey( 'sizes', $meta );
	}

	public function test_timmy_ignores_gif_when_generating_metadata() {
		$attachment = $this->create_image( [ 'file' => 'large.gif' ] );
		$file_src   = get_attached_file( $attachment->ID );
		$meta       = wp_generate_attachment_metadata( $attachment->ID, $file_src );

		$this->assertEmpty( $meta['sizes'] );
	}

	public function test_timmy_ignores_video_when_generating_metadata() {
		$attachment_id = $this->create_image_attachment( 0, 'video.mp4' );
		$file_src   = get_attached_file( $attachment_id );
		$meta       = wp_generate_attachment_metadata( $attachment_id, $file_src );

		$this->assertArrayNotHasKey( 'sizes', $meta );
	}

	/**
	 * Test whether an invalid attachment id does not throw a fatal error in Timmy.
	 *
	 * @return void
	 */
	public function test_invalid_attachment_id() {
		$url = wp_get_attachment_image_url('');
		$this->assertFalse($url);
	}

	/**
	 * Adds an image_downsize filter that runs before Timmy and returns external URLs for all sizes.
	 */
	private function add_external_downsize_filter() {
		$this->add_filter_temporarily( 'image_downsize', function( $return, $attachment_id, $size ) {
			$name = is_array( $size ) ? implode( 'x', $size ) : $size;

			return [ "https://cdn.example.com/{$name}/test.jpg?quality=80", 1400, 933, true ];
		}, 5, 3 );
	}

	public function test_image_downsize_respects_earlier_filter() {
		$attachment = $this->create_image();
		$file       = $this->get_upload_path() . '/test-1400x0-c-default.jpg';

		unlink( $file );

		$this->add_external_downsize_filter();

		$this->assertSame(
			[ 'https://cdn.example.com/large/test.jpg?quality=80', 1400, 933, true ],
			image_downsize( $attachment->ID, 'large' )
		);
		$this->assertSame(
			'https://cdn.example.com/300x300/test.jpg?quality=80',
			image_downsize( $attachment->ID, [ 300, 300 ] )[0]
		);
		$this->assertFileDoesNotExist( $file );
	}

	/**
	 * WordPress only short-circuits for truthy values.
	 *
	 * @dataProvider provide_falsy_values
	 */
	public function test_image_downsize_ignores_falsy_values_from_earlier_filter( $value ) {
		$attachment = $this->create_image();

		$this->add_filter_temporarily( 'image_downsize', function() use ( $value ) {
			return $value;
		}, 5 );

		$this->assertSame(
			[ $this->get_upload_url() . '/test-1400x0-c-default.jpg', 1400, 933, true ],
			image_downsize( $attachment->ID, 'large' )
		);
	}

	public function provide_falsy_values() {
		return [
			'false'       => [ false ],
			'null'        => [ null ],
			'empty array' => [ [] ],
		];
	}

	/**
	 * Timmy uses the full size as the source for resizing, so it must not be an external URL.
	 */
	public function test_earlier_downsize_filter_is_not_used_as_source_for_resizing() {
		$attachment = $this->create_image();
		$requests   = [];

		$this->add_external_downsize_filter();
		$this->add_filter_temporarily( 'pre_http_request', function( $response, $args, $url ) use ( &$requests ) {
			$requests[] = $url;

			return new WP_Error( 'http_request_failed', 'Not available.' );
		}, 10, 3 );

		$this->assertSame(
			sprintf(
				'%1$s/test-560x0-c-default.jpg 560w, %1$s/test-1400x0-c-default.jpg 1400w',
				$this->get_upload_url()
			),
			get_timber_image_srcset( $attachment, 'large' )
		);
		$this->assertSame( [], $requests );
	}

	/**
	 * Makes sure that no external file names are saved in the attachment metadata.
	 */
	public function test_earlier_downsize_filter_is_not_used_for_metadata() {
		$this->add_external_downsize_filter();

		$attachment = $this->create_image();
		$meta       = wp_get_attachment_metadata( $attachment->ID, true );

		$this->assertSame( 'test-1400x0-c-default.jpg', $meta['sizes']['large']['file'] );
		$this->assertSame( 'image/jpeg', $meta['sizes']['large']['mime-type'] );
		$this->assertFileExists( $this->get_upload_path() . '/test-1400x0-c-default.jpg' );
	}
}
