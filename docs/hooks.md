# Hooks

- [Filters](#filters)
	- [timmy/sizes](#timmysizes)
	- [timmy/resize/ignore](#timmyresizeignore)
	- [timmy/show_in_rest](#timmyshow_in_rest)
	- [timmy/generate_srcset_sizes](#timmygenerate_srcset_sizes)
	- [timmy/upscale](#timmyupscale)
	- [timmy/use_src_default](#timmyuse_src_default)
	- [timmy/src_default](#timmysrc_default)
	- [timmy/image/class](#timmyimageclass)
	- [timmy/image/url](#timmyimageurl)

## Filters

### timmy/sizes

Filters the image sizes used in Timmy. Read more about this in [Image Configuration](./image-configuration.md).

**Parameters**

- **$sizes**  
	*(array)* Image configuration array. Default `array()`.

---

### timmy/resize/ignore

Filters whether we should resize an image size.

When true is returned in this filter, the function will bailout early and the image will not be processed further.

**Parameters**

- **$ignore**  
	*(bool)* Whether to ignore an image size. Default `false`.
- **$attachment**  
	*(string)* The attachment post.
- **$size**  
	*(string|array)* The requested image size as a string or array.
- **$file_src**  
	*(string)* The file src URL.

**Example**

The following filter is already included in Timmy by default. 

```php
add_filter( 'timmy/resize/ignore', function( $return, $attachment ) {
    // Ignore GIF images
    if ( 'image/gif' === $attachment->post_mime_type ) {
    	return true;
    }
    
    return $return;
}, 10, 2 );
```

---

### timmy/resize/src_image_size

Filters the image size that is used to generate image sizes.

**Parameters**

- **$size**  
	*(string)* Image size to use for resizing. Can be `full` or `original`. In case of `full`, a scaled image size will be used if scaled images are active. Default `original`.
- **$attachment_id**  
	*(int)* The attachment ID.

**Example**

```php
// Don’t generate image sizes from full size images, but from scaled images.
add_filter('timmy/resize/src_image_size', function () {
    return 'full';
});
```

---

### timmy/show_in_rest

Filters whether an image should be shown in the REST API.

This filter only runs then a REST request to an attachment is actually made, so any logic you apply here will only be applied for REST requests to `wp/v2/media` or endpoints that use [media embeds](https://developer.wordpress.org/rest-api/using-the-rest-api/linking-and-embedding/#embedding).

**Parameters**

- **$show_in_rest**  
	*(bool)* Whether to show the image in the REST API. Default `true`.
- **$attachment_id**  
	*(int* The attachment ID.
- **$img_size**  
	*(array)* Configuration values for the image size.

**Example 1**

```php
// Don’t show any image size in REST API calls.
add_filter('timmy/show_in_rest', '__return_false');
```

**Example 2**

```php
// Set `show_in_rest` based on the value in `show_in_ui`.
add_filter('timmy/show_in_rest', static function($show_in_rest, $attachment_id, $img_size) {
    $show_in_rest = $img_size['show_in_ui'] ?? false;

    return $show_in_rest;
}, 10, 3);
```

### timmy/generate_srcset_sizes

Filters whether srcset sizes should be generated when an image is uploaded.

**Parameters**

- **$generate_srcset_sizes**  
    *(bool)* Whether to generate srcset sizes. Passing false will prevent srcset sizes to generated when an image is uploaded. Default `false`.
- **$key**  
	*(string)* The image size key.
- **$img_size**  
    *(array)* The image size configuration array.
- **$attachment**  
    *(WP_Post)* The attachment post.

**Example**

```php
// Generate srcset sizes for all image sizes
add_filter( 'timmy/generate_srcset_sizes', '__return_true' );
```

---

### timmy/upscale

Filters the default upscale parameters used for an image.

An upscale parameter set for an individual image size will always overwrite values set through this filter.

**Parameters**

- **$upscale_defaults**  
	*(array|bool)* Default upscale parameters. Can be a boolean to set all values in the array or an associative array with keys `allow` and `style_attr`. Default `array( 'allow' => false, 'style_attr' => false )`.

**Example**

```php
add_filter( 'timmy/upscale', function( $upscale ) {
    // Add a style attribute with the width of the original image to all images
    $upscale['style_attr'] = 'width';

    return $upscale;
} );

// Shortcut to set all upscale parameters to false
add_filter( 'timmy/upscale', '__return_false' );
```

### timmy/use_src_default

Filters whether a default src attribute should be added as a fallback.
If this filter returns `true` (the default), then a base64 string will be used as a fallback to
prevent double downloading images in older browsers. If this filter returns `false`, then no src
attribute will be added to the image. Use the `timmy/src_default` filter to define what should be
used as the src attribute’s value.

**Parameters**

- **$use_src_default**  
	*(bool)* Whether to apply the fallback. Default `true`.

**Example**

```php
// Disable default src attribute.
add_filter( 'timmy/use_src_default', '__return_false' );
```

### timmy/src_default

Filters the src default.

**Parameters**

- **$src_default**  
    *(string)* Src default. Default `data:image/gif;base64,R0lGODlhAQABAAAAADs=`.
- **$image**  
    *(Timmy\Image)* Timmy image instance.

**Example**

```php
// Use the default src URL as a fallback.
add_filter( 'timmy/src_default', function( $src_default, $image ) {
    return $attributes['default_src'];
}, 10, 2 );
```

### timmy/allowed_file_extensions

Filters the allowed file extensions to be processed with Timmy.
 
**Parameters**

- **$allowed_file_extensions**  
    *(array)* Allowed file extensions. Default `[ 'jpg', 'jpeg', 'jpe', 'png' ]`.

**Example**

```php
// Add support for AVIF and WebP files.
add_filter( 'timmy/allowed_file_extensions', function( $allowed_file_extensions ) {
    $allowed_file_extensions[] = 'avif';
    $allowed_file_extensions[] = 'webp';
    
    return $allowed_file_extensions;
} );
```

### timmy/image/class

Filters the class that is used to build a Timmy image.

The class must extend `Timmy\Image`. See [Extending Timmy](./extending-timmy.md) for a full example.

**Parameters**

- **$class**  
    *(string)* Class name. Default `Timmy\Image::class`.
- **$attachment_id**  
    *(int)* The attachment ID.
- **$size_array**  
    *(array|null)* The image size configuration array. An empty array for the `full` and `original` sizes.
- **$size**  
    *(string|array)* The image size as it was requested. Either an image size key or an image size configuration array.

**Example**

```php
// Use a different image class for images that are served from a CDN.
add_filter( 'timmy/image/class', function( $class, $attachment_id ) {
    if ( get_post_meta( $attachment_id, 'my_cdn_key', true ) ) {
        return CdnImage::class;
    }

    return $class;
}, 10, 2 );
```

### timmy/image/url

Filters the URL for an image size.

Returning a URL short-circuits the resizing of the image. This makes it possible to serve image sizes that are generated somewhere else, for example by a Content Delivery Network (CDN). No image file is read from or written to disk in that case. If you return any other value than a non-empty string, like `null` or `false`, Timmy will build the URL itself.

The filter runs for image sizes that are requested through Timmy’s functions, including sizes where the original image already has the requested width. It doesn’t run for:

- The `full` and `original` sizes. Use WordPress’s `wp_get_attachment_url` filter to change these URLs.
- Images that Timmy ignores. By default, Timmy only processes JPEG and PNG images. Use the [`timmy/allowed_file_extensions`](#timmyallowed_file_extensions) filter to allow other file types, like WebP or AVIF. SVG and GIF images are always ignored.
- Images that are requested through WordPress functions like `wp_get_attachment_image()`.

**Parameters**

- **$url**  
    *(string|null)* The image URL. Default `null`.
- **$width**  
    *(int)* The width the image should be resized to.
- **$height**  
    *(int)* The height the image should be resized to. Can be `0`, which means that the height is calculated from the aspect ratio of the image.
- **$webp**  
    *(bool)* Whether the image should be converted to WebP. If you need the WebP options of the image size, like the quality, you can get them from `$image->size()['webp']`.
- **$image**  
    *(Timmy\Image)* Timmy image instance.

**Example**

```php
// Serve image sizes from a CDN that resizes images on the fly.
add_filter( 'timmy/image/url', function( $url, $width, $height, $webp, $image ) {
    $key = get_post_meta( $image->id, 'my_cdn_key', true );

    if ( ! $key ) {
        return $url;
    }

    return sprintf(
        'https://cdn.example.com/%d/%s/%s',
        $width,
        $webp ? 'webp' : 'jpeg',
        $key
    );
}, 10, 5 );
```

If you need more control than a filter can give you, you can also overwrite the protected `Timmy\Image::build_src()` method in [your own image class](./extending-timmy.md).

**Skip local image files**

When an image is uploaded, Timmy still generates local files for the image sizes. If you don’t need them, you can use the [`timmy/resize/ignore`](#timmyresizeignore) filter. Timmy generates these files through WordPress’s `image_downsize` filter, but doesn’t use it to build the URLs in your templates.

```php
// Don’t generate local files for images that are served from a CDN.
add_filter( 'timmy/resize/ignore', function( $ignore, $attachment ) {
    if ( doing_filter( 'image_downsize' ) && get_post_meta( $attachment->ID, 'my_cdn_key', true ) ) {
        return true;
    }

    return $ignore;
}, 20, 2 );
```

The check needs to work when the image is uploaded. In this example, `my_cdn_key` has to be set before WordPress generates the attachment metadata. WordPress functions like `wp_get_attachment_image()` will then return the original image.
