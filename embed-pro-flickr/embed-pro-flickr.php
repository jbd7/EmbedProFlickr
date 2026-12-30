<?php

	/*
	 * Plugin Name: Embed Pro Flickr
	 * Plugin URI: https://wordpress.org/plugins/embed-pro-flickr/
	 * Description: Embed Pro Flickr helps you customize Flickr photos embedded in your WordPress site, improving user experience, performance and SEO.
	 * Author: jbd7
	 * Author URI: https://github.com/jbd7
	 * License: GPLv3 or later
	 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
	 * Text Domain: embed-pro-flickr
	 * Version: 1.1
	 * Requires at least: 5.0
	 * Requires PHP: 7.3
	 *
	 * Copyright (c) 2023-2026 jbd7. All rights reserved.
	 * 
	 * This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.
	 *
	 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
	 * 
	 * You should have received a copy of the GNU General Public License along with this program. If not, see <https://www.gnu.org/licenses/>.
	 */

	// Do nothing when the file is opened directly, outside of WordPress
	if ( ! defined( 'ABSPATH' ) ) {
		exit;
	}


	// Flickr photo picker of the block editor, options [11] and [12]
	require_once __DIR__ . '/picker/picker.php';


	add_action( 'admin_enqueue_scripts', 'flickrembedpro_admin_enqueue_styles' );
	// Load CSS styles for the admin page
	function flickrembedpro_admin_enqueue_styles($hook) {
		
		if ('settings_page_embed-pro-flickr' !== $hook) {
			return;
		}
		// The version is the date of the file, so that browsers fetch it again each time it changes
		wp_enqueue_style( 'flickrembedpro_style', plugin_dir_url( __FILE__ ) . 'embed-pro-flickr.css', array(), (string) filemtime( __DIR__ . '/embed-pro-flickr.css' ) );
	}


	add_action('admin_init', 'flickrembedpro_admininit' );
	// Registers the settings, each with the function that cleans it before it is saved
	function flickrembedpro_admininit(){

		$checkbox = array( 'type' => 'string', 'sanitize_callback' => 'flickrembedpro_sanitize_checkbox' );
		$text     = array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' );
		$sizes    = array( 'type' => 'string', 'sanitize_callback' => 'flickrembedpro_sanitize_sizes' );
		
		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_addclassestoflickrimg', $text );
		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_replacehyperlinkedflickrpagewithjpg', array( 'type' => 'string', 'sanitize_callback' => 'flickrembedpro_sanitize_jpg_choice' ) );
		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_setflickrtitletoimgtitle', $checkbox );
		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_openphotopageinnewtab', $checkbox );
		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_addsrcsetandsizes', $checkbox );
		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_flickrsizes', $sizes );
		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_insertflickrpagelinkincaption', array( 'type' => 'string', 'sanitize_callback' => 'flickrembedpro_sanitize_caption_choice' ) );

		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_photowidth', array( 'type' => 'string', 'sanitize_callback' => 'flickrembedpro_sanitize_width_choice' ) );

		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_wraploneimgtagsinfiguretags', $checkbox );
		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_responsifycaptionshortcodes', $checkbox );
		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_wordpresssizes', $sizes );

		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_debugmode', $checkbox );
		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_disableoembedcache', $checkbox );
	}


	// A checkbox is saved as '1' when checked and as an empty string otherwise
	function flickrembedpro_sanitize_checkbox( $value ) {
		return ( is_scalar( $value ) && '1' === (string) $value ) ? '1' : '';
	}

	// Option [2] is a choice between 0 and 3
	function flickrembedpro_sanitize_jpg_choice( $value ) {
		return ( is_scalar( $value ) && in_array( (string) $value, array( '1', '2', '3' ), true ) ) ? (string) $value : '0';
	}

	// Option [5] is a choice between 0 and 2
	function flickrembedpro_sanitize_caption_choice( $value ) {
		return ( is_scalar( $value ) && in_array( (string) $value, array( '1', '2' ), true ) ) ? (string) $value : '0';
	}

	// Option [8] is a choice between 0 and 2
	function flickrembedpro_sanitize_width_choice( $value ) {
		return ( is_scalar( $value ) && in_array( (string) $value, array( '1', '2' ), true ) ) ? (string) $value : '0';
	}

	// Cleans a "sizes" attribute. sanitize_text_field() is not used because it breaks valid values such as "(400px <= width) 50vw"
	function flickrembedpro_sanitize_sizes( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = trim( preg_replace( '/[\x00-\x20\x7F]+/', ' ', wp_check_invalid_utf8( (string) $value ) ) );
		// Keeps only the value when the whole attribute was entered, as in sizes="100vw"
		$value = preg_replace( '/^sizes\s*=\s*(["\'])(.*)\1$/i', '$2', $value );
		return trim( str_replace( '"', '', $value ) );
	}


	// Keeps a message for the browser console. Messages are printed together in the footer, as printing them right away would insert them inside the content
	function flickrembedpro_consolelog( $message ) {
		static $messages = array();

		if ( null === $message ) {
			return $messages;
		}
		if ( get_option('flickrembedpro_debugmode') ) {
			$messages[] = 'Embed Pro Flickr: ' . $message;
		}
		return $messages;
	}


	add_action( 'wp_footer', 'flickrembedpro_print_consolelog', 5 );
	// Option [91], prints the messages to the browser console
	function flickrembedpro_print_consolelog() {
		$messages = flickrembedpro_consolelog( null );
		if ( empty( $messages ) ) {
			return;
		}
		// The messages contain photo titles: < > and & are encoded so that they can't close the script tag
		$json = wp_json_encode( $messages, JSON_HEX_TAG | JSON_HEX_AMP );
		wp_register_script( 'flickrembedpro_debug', false, array(), (string) filemtime( __FILE__ ), true );
		wp_enqueue_script( 'flickrembedpro_debug' );
		wp_add_inline_script( 'flickrembedpro_debug', $json . '.forEach( function( message ) { console.log( message ); } );' );
	}


	function flickrembedpro_options_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		/* Options [2], [5] and [8] are shown as "No" as long as they have never been saved */
		$jpg_choice     = flickrembedpro_sanitize_jpg_choice( get_option('flickrembedpro_replacehyperlinkedflickrpagewithjpg') );
		$caption_choice = flickrembedpro_sanitize_caption_choice( get_option('flickrembedpro_insertflickrpagelinkincaption') );
		$width_choice   = flickrembedpro_sanitize_width_choice( get_option('flickrembedpro_photowidth') );
		?>

		<div class="wrap flickrembedpro-settings">
			<h1>Embed Pro Flickr</h1>
			<p>Embed Pro Flickr is aimed at Flickr photographers who are also WordPress bloggers, to showcase their Flickr personal work in the best light on their personal site. By <a href="https://github.com/jbd7/EmbedProFlickr/" target="_blank" rel="noopener">jbd7</a>.</p>
			<p>Always respect the <a target="_blank" rel="noopener" href="https://www.flickr.com/help/guidelines/">Flickr Community guidelines</a>: play nice, respect copyrights, link back to Flickr and expand your horizons!</p>
			<div class="notice notice-info inline">
				<p><strong>Which options do you need?</strong> All options are off after a new installation. Turn on the ones that match your website:</p>
				<ul>
					<li><strong>You add photos with the Flickr Embed block:</strong> see options <a href="#setting01">[1] to [5]</a>. Start with [2] if a click on a photo should open your lightbox instead of Flickr.</li>
					<li><strong>You want to browse your Flickr photos while you write:</strong> set up the <a href="#flickrembedpro-picker">photo picker</a>.</li>
					<li><strong>You want sharp photos on all screens:</strong> turn on option <a href="#setting06">[6]</a>. It works with new and old posts.</li>
					<li><strong>You inserted Flickr images before Gutenberg</strong>, the block editor of WordPress 5.0 (December 2018), or you still use the classic editor: see options <a href="#setting51">[51] and [52]</a>.</li>
				</ul>
			</div>
			<div class="notice notice-info inline">
				<p>These options do not change your posts in the database. They change the content while WordPress serves it, on single posts and pages, so turning off an option or deactivating the plugin reverts everything.</p>
				<p>If you do not see a change, empty the cache of your caching plugin if you use one, then reload the page.</p>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields('flickrembedpro_plugin_options'); ?>

				<h2>Flickr Embed blocks</h2>
				<p>For photos added in the block editor. Options [1] to [5] change photos added with the <a target="_blank" rel="noopener" href="https://wordpress.com/support/images/flickr-photos/">Flickr Embed block</a>, or by pasting the address of a Flickr photo on its own line. They do not change photos added with the embed code of the Flickr website (Embedr).</p>
				<table class="form-table" role="presentation">
					<tr id="setting01">
						<th scope="row"><label for="flickrembedpro_addclassestoflickrimg">[1] Add classes to the image</label></th>
						<td>
							<input type="text" class="large-text code" id="flickrembedpro_addclassestoflickrimg" name="flickrembedpro_addclassestoflickrimg" value="<?php echo esc_attr( get_option('flickrembedpro_addclassestoflickrimg') ); ?>" />
							<p class="description">CSS classes to add to the <code>img</code> element of every Flickr Embed block, separated by spaces. Some lightbox and gallery plugins ask for one. Leave blank if yours does not.</p>
							<p class="description">Classes entered in the "Advanced" section of the block are added to the <code>figure</code> element instead.</p>
						</td>
					</tr>
					<tr id="setting02">
						<th scope="row">[2] Link of the image</th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><span>[2] Link of the image</span></legend>
								<label><input type="radio" name="flickrembedpro_replacehyperlinkedflickrpagewithjpg" value="0" <?php checked( '0', $jpg_choice ); ?> /> Keep the link to the Flickr photo page</label><br>
								<label><input type="radio" name="flickrembedpro_replacehyperlinkedflickrpagewithjpg" value="1" <?php checked( '1', $jpg_choice ); ?> /> Link to the JPG file, in the size shown in the post</label><br>
								<label><input type="radio" name="flickrembedpro_replacehyperlinkedflickrpagewithjpg" value="2" <?php checked( '2', $jpg_choice ); ?> /> Link to the JPG file, in 1024px if available</label><br>
								<label><input type="radio" name="flickrembedpro_replacehyperlinkedflickrpagewithjpg" value="3" <?php checked( '3', $jpg_choice ); ?> /> Remove the link</label>
							</fieldset>
							<p class="description">Link to the JPG file if the Flickr Embed block breaks your lightbox or gallery plugin. If the link takes visitors away from your website, consider simply <a href="#setting04">opening it in a new tab</a>.</p>
							<p class="description"><strong>Remember to link back to Flickr!</strong> See <a target="_blank" rel="noopener" href="https://www.flickrhelp.com/hc/en-us/articles/4404078014356-Share-or-embed-Flickr-photos-albums">Flickr's T&amp;Cs</a>. If this option removes the link to the photo page, add it somewhere else, for example with <a href="#setting05">option [5]</a>.</p>
						</td>
					</tr>
					<tr id="setting03">
						<th scope="row">[3] Title of the image</th>
						<td>
							<label><input type="checkbox" name="flickrembedpro_setflickrtitletoimgtitle" value="1" <?php checked( 1, get_option('flickrembedpro_setflickrtitletoimgtitle') ); ?> /> Use the Flickr photo title as the <code>title</code> of the image</label>
							<p class="description">Browsers show it as a tooltip when the mouse is over the image. WordPress already uses the same text as the <code>alt</code> of the image, for screen readers and search engines.</p>
						</td>
					</tr>
					<tr id="setting04">
						<th scope="row">[4] New tab</th>
						<td>
							<label><input type="checkbox" name="flickrembedpro_openphotopageinnewtab" value="1" <?php checked( 1, get_option('flickrembedpro_openphotopageinnewtab') ); ?> /> Open the link of the image in a new tab</label>
							<p class="description">By default, the link opens in the same tab and visitors leave your website.</p>
						</td>
					</tr>
					<tr id="setting05">
						<th scope="row">[5] Caption with the Flickr title</th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><span>[5] Caption with the Flickr title</span></legend>
								<label><input type="radio" name="flickrembedpro_insertflickrpagelinkincaption" value="0" <?php checked( '0', $caption_choice ); ?> /> No</label><br>
								<label><input type="radio" name="flickrembedpro_insertflickrpagelinkincaption" value="1" <?php checked( '1', $caption_choice ); ?> /> Yes, without link</label><br>
								<label><input type="radio" name="flickrembedpro_insertflickrpagelinkincaption" value="2" <?php checked( '2', $caption_choice ); ?> /> Yes, with a link to the Flickr photo page</label>
							</fieldset>
							<p class="description">Only used when the block has no caption of its own. The caption has the class <code>epf-caption</code>.</p>
							<p class="description">Blocks with the class <code>epf-own-caption</code> are skipped, so that they can have no caption. The <a href="#flickrembedpro-picker">photo picker</a> adds it to its photos, and you can add it to others in the "Advanced" section of the block.</p>
							<p class="description">If you also use <a href="#setting02">option [2]</a>, choose the caption with a link, to respect <a target="_blank" rel="noopener" href="https://www.flickrhelp.com/hc/en-us/articles/4404078014356-Share-or-embed-Flickr-photos-albums">Flickr's T&amp;Cs</a>.</p>
						</td>
					</tr>
				</table>

				<h2>All Flickr images</h2>
				<p>For every blog with Flickr photos. Options [6] and [7] change every Flickr image in the content of posts and pages, whether it is in a block or not. Option [8] changes those in blocks, and in old posts with options [51] and [52].</p>
				<table class="form-table" role="presentation">
					<tr id="setting06">
						<th scope="row">[6] Responsive images</th>
						<td>
							<label><input type="checkbox" name="flickrembedpro_addsrcsetandsizes" value="1" <?php checked( 1, get_option('flickrembedpro_addsrcsetandsizes') ); ?> /> Let browsers choose the best size of Flickr images</label>
							<p class="description">Small screens get a light image, large and high-resolution screens get a sharp one. Without this option, all visitors get the same file.</p>
							<p class="description">Adds the <code>srcset</code> and <code>sizes</code> attributes. <code>srcset</code> lists the images of 240px, 320px, 400px, 500px, 640px, 800px and 1024px, which are <a target="_blank" rel="noopener" href="https://www.flickr.com/services/api/misc.urls.html">sizes offered by Flickr</a>. Larger sizes are not offered in this plugin. <code>sizes</code> comes from <a href="#setting07">option [7]</a>.</p>
							<p class="description">These images have the class <code>epf-responsified</code>, which you can target with custom CSS. <a target="_blank" rel="noopener" href="https://medium.com/@woutervanderzee/responsive-images-with-srcset-and-sizes-fc434845e948">Read more</a> about <code>srcset</code> and <code>sizes</code>, or see the <a target="_blank" rel="noopener" href="https://html.spec.whatwg.org/multipage/images.html#introduction-3">HTML standard</a>.</p>
						</td>
					</tr>
					<tr id="setting07">
						<th scope="row"><label for="flickrembedpro_flickrsizes">[7] <code>sizes</code> of Flickr images</label></th>
						<td>
							<input type="text" class="large-text code" id="flickrembedpro_flickrsizes" name="flickrembedpro_flickrsizes" placeholder="100vw" value="<?php echo esc_attr( get_option('flickrembedpro_flickrsizes') ); ?>" />
							<p class="description">Only used with <a href="#setting06">option [6]</a>. Tells browsers how wide the images are in your layout. If you are not sure, leave it blank: <code>100vw</code>, the full width of the screen, is then used. Images are sharp, but can be heavier than needed.</p>
							<p class="description">Examples: <code>(max-width: 390px) 320px, (max-width: 900px) 500px, (max-width: 1080px) 640px, 800px</code> or <code>(max-width: 30em) 100vw, (max-width: 50em) 50vw, calc(33vw - 100px)</code></p>
						</td>
					</tr>
					<tr id="setting08">
						<th scope="row">[8] Width of the photos</th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><span>[8] Width of the photos</span></legend>
								<label><input type="radio" name="flickrembedpro_photowidth" value="0" <?php checked( '0', $width_choice ); ?> /> Let the theme decide</label><br>
								<label><input type="radio" name="flickrembedpro_photowidth" value="1" <?php checked( '1', $width_choice ); ?> /> As wide as the text, but upright photos fit the window, up to 800px high, and are centered</label><br>
								<label><input type="radio" name="flickrembedpro_photowidth" value="2" <?php checked( '2', $width_choice ); ?> /> As wide as the text, upright photos too</label>
							</fieldset>
							<p class="description">Gives the same look to Flickr photos in Flickr Embed blocks, in Image blocks, and in old posts changed by options <a href="#setting51">[51] and [52]</a>. In old posts, upright photos are always as wide as the text. Photos in a gallery, aligned left or right, or with a size chosen in the editor are not changed.</p>
							<p class="description">Use it with <a href="#setting06">option [6]</a>, so that large photos stay sharp. The editor shows upright photos as wide as the text.</p>
						</td>
					</tr>
				</table>

				<?php flickrembedpro_picker_settings(); ?>

				<h2>Posts from before Gutenberg</h2>
				<p>For blogs that inserted Flickr images before Gutenberg, the block editor of WordPress 5.0 (December 2018), or that still use the classic editor. Options [51] and [52] make these images look like the ones in blocks. If you have always used blocks, you do not need them.</p>
				<p>They also change images that are not from Flickr.</p>
				<table class="form-table" role="presentation">
					<tr id="setting51">
						<th scope="row">[51] Images without a caption</th>
						<td>
							<label><input type="checkbox" name="flickrembedpro_wraploneimgtagsinfiguretags" value="1" <?php checked( 1, get_option('flickrembedpro_wraploneimgtagsinfiguretags') ); ?> /> Display old images without a caption like images in blocks</label>
							<p class="description">Before Gutenberg, WordPress placed images in a paragraph: <code>&lt;p&gt;&lt;a&gt;&lt;img&gt;&lt;/a&gt;&lt;/p&gt;</code>. This option serves them as <code>&lt;figure&gt;&lt;a&gt;&lt;img&gt;&lt;/a&gt;&lt;/figure&gt;</code>, as blocks do. The <code>figure</code> has the class <code>img-epf-legacy</code>.</p>
							<p class="description">Text in the same paragraph is kept, and images in the middle of a sentence are not changed.</p>
						</td>
					</tr>
					<tr id="setting52">
						<th scope="row">[52] Images with a caption</th>
						<td>
							<label><input type="checkbox" name="flickrembedpro_responsifycaptionshortcodes" value="1" <?php checked( 1, get_option('flickrembedpro_responsifycaptionshortcodes') ); ?> /> Display old images with a caption like images in blocks</label>
							<p class="description">Before Gutenberg, WordPress saved captions with a fixed width, such as <code>[caption width="500"]&lt;a ...&gt;&lt;img ...&gt;&lt;/a&gt; Caption [/caption]</code>. This option removes the fixed width and height, so that these images can fill the width of your posts, and you can style them with CSS.</p>
							<p class="description">The <code>figure</code> has the classes <code>wp-block-image wp-caption-epf-legacy aligncenter</code>, and the <code>figcaption</code> the classes <code>wp-element-caption wp-caption-text-epf-legacy</code>.</p>
						</td>
					</tr>
				</table>

				<h2>Images from your media library</h2>
				<p>For advanced users. Option [53] is not about Flickr: it changes the images that you uploaded to WordPress. Most blogs can leave it blank.</p>
				<table class="form-table" role="presentation">
					<tr id="setting53">
						<th scope="row"><label for="flickrembedpro_wordpresssizes">[53] <code>sizes</code> of WordPress images</label></th>
						<td>
							<input type="text" class="large-text code" id="flickrembedpro_wordpresssizes" name="flickrembedpro_wordpresssizes" value="<?php echo esc_attr( get_option('flickrembedpro_wordpresssizes') ); ?>" />
							<p class="description">Replaces the <code>sizes</code> attribute that WordPress <a target="_blank" rel="noopener" href="https://make.wordpress.org/core/2015/11/10/responsive-images-in-wordpress-4-4/">adds to the images of your media library</a>, by default <code>(max-width: [image width]) 100vw, [image width]</code>. Leave blank to keep the default. Flickr images are not changed.</p>
						</td>
					</tr>
				</table>

				<h2>Troubleshooting</h2>
				<p>Only turn on options [91] and [92] while you look for a problem, as they slow down your website.</p>
				<table class="form-table" role="presentation">
					<tr id="setting91">
						<th scope="row">[91] Debug</th>
						<td>
							<label><input type="checkbox" name="flickrembedpro_debugmode" value="1" <?php checked( 1, get_option('flickrembedpro_debugmode') ); ?> /> Show the changes made by the plugin in the browser console</label>
							<p class="description">Uses <code>console.log()</code>. All visitors can see these messages.</p>
						</td>
					</tr>
					<tr id="setting92">
						<th scope="row">[92] oEmbed cache</th>
						<td>
							<label><input type="checkbox" name="flickrembedpro_disableoembedcache" value="1" <?php checked( 1, get_option('flickrembedpro_disableoembedcache') ); ?> /> Ask Flickr again each time a post is viewed</label>
							<p class="description">WordPress keeps the answer of Flickr, and usually never asks again (<a href="#flickrembedpro-under-the-hood">see why</a>). Check this option and view the post once if its photo was renamed on Flickr, or shows as a plain link. Then uncheck it. This also applies to the other embeds of the post, such as videos.</p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Save Changes', 'embed-pro-flickr' ) ); ?>
			</form>

			<details id="flickrembedpro-under-the-hood">
				<summary>How do Flickr Embed blocks work? A peek under the hood</summary>
				<div class="flickrembedpro-details">
					<p>Let's take <a target="_blank" rel="noopener" href="https://www.flickr.com/photos/197789480@N05/52722444862">this Flickr photo</a> as an example.</p>

					<h3>1. The editor saves the address of the photo</h3>
					<p>When you add a Flickr photo in the block editor, WordPress only saves its address in the post, in the table <code>wp_posts</code>:</p>
					<pre>&lt;!-- wp:embed {"url":"https://www.flickr.com/photos/197789480@N05/52722444862","type":"photo","providerNameSlug":"flickr","responsive":true,"className":"myclass"} --&gt;
&lt;figure class="wp-block-embed is-type-photo is-provider-flickr wp-block-embed-flickr myclass"&gt;&lt;div class="wp-block-embed__wrapper"&gt;
https://www.flickr.com/photos/197789480@N05/52722444862
&lt;/div&gt;&lt;/figure&gt;
&lt;!-- /wp:embed --&gt;</pre>

					<h3>2. WordPress asks Flickr about the photo</h3>
					<p>The first time the post is viewed, WordPress sends this address to Flickr, which is one of its <a target="_blank" rel="noopener" href="https://oembed.com/">oEmbed</a> providers. It asks for an image that fits the content width set by the theme, or 500px if the theme sets none. You can <a target="_blank" rel="noopener" href="https://www.flickr.com/services/oembed/?format=json&amp;maxwidth=500&amp;maxheight=750&amp;url=https://www.flickr.com/photos/197789480@N05/52722444862">see the answer in your browser</a>. Its main parts are:</p>
					<pre>{
  "type": "photo",
  "title": "Preikestolen (pulpit rock), Norway",
  "author_name": "jbd7-wordpress",
  "width": 500,
  "height": 333,
  "url": "https://live.staticflickr.com/65535/52722444862_a5aff24af0.jpg",
  "web_page": "https://www.flickr.com/photos/197789480@N05/52722444862/",
  "license": "All Rights Reserved",
  "provider_name": "Flickr"
}</pre>

					<h3>3. WordPress turns the answer into HTML</h3>
					<p>The function <code>WP_oEmbed::data2html()</code> uses the title, the address and the size of the image:</p>
					<pre>&lt;a href="https://www.flickr.com/photos/197789480@N05/52722444862"&gt;&lt;img src="https://live.staticflickr.com/65535/52722444862_a5aff24af0.jpg" alt="Preikestolen (pulpit rock), Norway" width="500" height="333" /&gt;&lt;/a&gt;</pre>
					<p>The image therefore has a single size, whatever the screen of the visitor. Flickr shows the size at the end of the file name: nothing for 500px, <code>_z</code> for 640px, <code>_b</code> for 1024px (<a target="_blank" rel="noopener" href="https://www.flickr.com/services/api/misc.urls.html">all sizes</a>). <a href="#setting06">Option [6]</a> offers the other sizes.</p>

					<h3>4. WordPress keeps the HTML</h3>
					<p>The HTML is saved in the table <code>wp_postmeta</code> as <code>_oembed_<em>key</em></code>, and the time as <code>_oembed_time_<em>key</em></code>. The key depends on the address and on the size asked. The next visitors get this copy, and Flickr is not asked again, even when the copy is old.</p>
					<p>WordPress asks Flickr again only when there is no copy for this address and size, or, with the classic editor, when you save a post whose copy is more than a day old. <a href="#setting92">Option [92]</a> forces it.</p>

					<h3>5. Embed Pro Flickr changes the HTML before it is served</h3>
					<p>The options of this page are applied to the saved copy each time WordPress prepares the post. The copy itself is not changed.</p>

					<p>The <a target="_blank" rel="noopener" href="https://www.flickrhelp.com/hc/en-us/articles/4404078014356-Share-or-embed-Flickr-photos-albums">Flickr Help Center</a> describes ways to share or embed photos and albums. <strong>Remember to link back to Flickr!</strong> Per Flickr's <a target="_blank" rel="noopener" href="https://www.flickr.com/help/terms">Terms of Use</a>, a photo stored on Flickr and shown on another website must link back to Flickr. Respect also the Attribution term of most <a target="_blank" rel="noopener" href="https://creativecommons.org/licenses/by/2.0/">CC licenses</a>.</p>
				</div>
			</details>
		</div>
	<?php
	}


	add_action('admin_menu', 'flickrembedpro_config_page');
	// Adds the Config page, the only page of the plugin
	function flickrembedpro_config_page() {
		add_options_page( __( 'Embed Pro Flickr', 'embed-pro-flickr' ), __( 'Embed Pro Flickr', 'embed-pro-flickr' ), 'manage_options', 'embed-pro-flickr', 'flickrembedpro_options_page' );
	}


	add_filter( 'plugin_action_links', 'flickrembedpro_plugin_action_links', 10, 2 );
	// Display a Settings link on the main Plugins page
	function flickrembedpro_plugin_action_links( $links, $file ) {
		if ( $file == plugin_basename( __FILE__ ) ) {
			$flickrembedpro_posk_links = '<a href="' . esc_url( admin_url( 'options-general.php?page=embed-pro-flickr' ) ) . '">' . esc_html__( 'Settings', 'embed-pro-flickr' ) . '</a>';
			// make the 'Settings' link appear first
			array_unshift( $links, $flickrembedpro_posk_links );
		}

		return $links;
	}


	
	add_filter( 'plugin_row_meta', 'flickrembedpro_plugin_row_meta', 10, 2 );
	// Display links under plugin name. WordPress adds the link to the plugin page by itself
	function flickrembedpro_plugin_row_meta( $links, $file ) {
		if ( $file == plugin_basename( __FILE__ ) ) {
			$links[] = '<a target="_blank" rel="noopener" href="https://www.buymeacoffee.com/jbd7">' . esc_html__( 'Donate', 'embed-pro-flickr' ) . '</a>';
		}

		return $links;
	}	


/* ###############################################################
	
							ACTIVATION

   ############################################################### */ 


	if ( ! function_exists('flickrembedpro_activate_modules') ) {
		function flickrembedpro_activate_modules() {

			// Do not run the plugin if not a post or page
			if ( ! is_singular() ) {
				return;
			}
			flickrembedpro_consolelog("Activating plugin on detected post/page");

			/* Options [1] to [5] change the oEmbed html loaded from postmeta */
			if ( trim( get_option('flickrembedpro_addclassestoflickrimg') )
				|| get_option('flickrembedpro_replacehyperlinkedflickrpagewithjpg')
				|| get_option('flickrembedpro_setflickrtitletoimgtitle')
				|| get_option('flickrembedpro_openphotopageinnewtab')
				|| get_option('flickrembedpro_insertflickrpagelinkincaption') ) {
				flickrembedpro_consolelog("Activating changes to Flickr Embed blocks");
				add_filter( 'embed_oembed_html', 'flickrembedpro_flickr_oembed_load', 24, 4 );
			}

			/* Options [5], [6] (using option [7]), [8] and [51] change the_content */
			$photowidth = flickrembedpro_sanitize_width_choice( get_option('flickrembedpro_photowidth') );
			if ( get_option('flickrembedpro_insertflickrpagelinkincaption')
				|| '0' !== $photowidth
				|| get_option('flickrembedpro_addsrcsetandsizes')
				|| get_option('flickrembedpro_wraploneimgtagsinfiguretags') ) {
				flickrembedpro_consolelog("Activating changes to images in the content");
				add_filter( 'the_content', 'flickrembedpro_parse_img_thecontent', 24 );
			}
			
			/* Option [8] also needs styles. Printed after those of the theme */
			if ( '0' !== $photowidth ) {
				add_action( 'wp_enqueue_scripts', 'flickrembedpro_enqueue_width_styles', 99 );
			}

			/* Option [6] needs a protection against a change made later by WordPress */
			if ( get_option('flickrembedpro_addsrcsetandsizes') ) {
				add_filter( 'wp_content_img_tag', 'flickrembedpro_remove_auto_sizes' );
			}

			/* Activates option [52] */				
			if ( get_option('flickrembedpro_responsifycaptionshortcodes') ) {
				flickrembedpro_consolelog("Activating Responsify Caption shortcodes");
				add_filter('img_caption_shortcode', 'flickrembedpro_responsifycaptionshortcodes',10,3);
			}

			/* Activates option [53] */
			if ( flickrembedpro_sanitize_sizes( get_option('flickrembedpro_wordpresssizes') ) ) {
				flickrembedpro_consolelog("Activating Replacing WordPress sizes attribute");
				add_filter('wp_calculate_image_sizes', 'flickrembedpro_content_image_sizes_attr', 10 , 2);
			}

			/* Activates option [92] */			
			if ( get_option('flickrembedpro_disableoembedcache') ) {
				flickrembedpro_consolelog("Activating Disable oEmbed cache");
				flickrembedpro_disable_oembed_cache();
			}
		}
		add_action('wp', 'flickrembedpro_activate_modules', 99);
		// is_singular() is known right after 'wp' is fully loaded
	}




/* ###############################################################
	
							HTML HELPERS

   ############################################################### */ 


	/* Loads a piece of HTML. Returns false if it can't be read */
	function flickrembedpro_load_html( $html ) {
		// HTML5 tags are unknown to libxml: keep its errors away from the page and from the logs
		$previous = libxml_use_internal_errors(true);

		$dom = new DOMDocument();
		// Without the xml tag, the text is not read as UTF-8 and "5°" becomes "5Â°"
		$loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

		libxml_clear_errors();
		libxml_use_internal_errors($previous);

		return $loaded ? $dom : false;
	}


	/* Returns the HTML of a document, without the xml tag added to load it */
	function flickrembedpro_save_html( $dom ) {
		foreach ( iterator_to_array( $dom->childNodes ) as $node ) {
			if ( XML_PI_NODE === $node->nodeType && 'xml' === $node->nodeName ) {
				$dom->removeChild( $node );
			}
		}
		return $dom->saveHTML();
	}


	/* Tells if a node is an element with this tag. The parent of a node can be the document itself, and its children can be text */
	function flickrembedpro_is_tag( $node, $tag ) {
		return $node instanceof DOMElement && $tag === $node->tagName;
	}


	/* Tells if a node shows nothing: spaces, a comment, or an empty link or style tag, which old editors often left behind.
	   An empty tag with an id or a name is not blank, as links can point to it */
	function flickrembedpro_is_blank( $node ) {
		if ( XML_COMMENT_NODE === $node->nodeType ) {
			return true;
		}
		if ( XML_TEXT_NODE === $node->nodeType ) {
			return '' === trim( str_replace( "\u{A0}", ' ', $node->nodeValue ) );
		}
		if ( ! $node instanceof DOMElement || ! in_array( $node->tagName, array( 'a', 'span', 'strong', 'em', 'b', 'i', 'u', 'br' ), true ) || $node->hasAttribute('id') || $node->hasAttribute('name') ) {
			return false;
		}
		foreach ( $node->childNodes as $child ) {
			if ( ! flickrembedpro_is_blank( $child ) ) {
				return false;
			}
		}
		return true;
	}


	/* Returns the image when a node is an image, or a link around a single image and nothing else. Returns null otherwise */
	function flickrembedpro_get_lone_image( $node ) {
		if ( flickrembedpro_is_tag( $node, 'img' ) ) {
			return $node;
		}
		if ( ! flickrembedpro_is_tag( $node, 'a' ) ) {
			return null;
		}
		$image = null;
		foreach ( $node->childNodes as $child ) {
			if ( flickrembedpro_is_blank( $child ) ) {
				continue;
			}
			if ( null !== $image || ! flickrembedpro_is_tag( $child, 'img' ) ) {
				return null;
			}
			$image = $child;
		}
		return $image;
	}


	/* Returns how wide an image is compared to its longest side: 1 for landscape and square images, less for upright ones.
	   For example, 0.45 for 361 x 800. Returns 1 when the size is unknown */
	function flickrembedpro_get_width_ratio( $image ) {
		// Option [52] removes the width and height, and keeps them in this attribute
		$size   = explode( 'x', $image->getAttribute('data-epf-size') );
		$width  = 2 === count( $size ) ? $size[0] : $image->getAttribute('width');
		$height = 2 === count( $size ) ? $size[1] : $image->getAttribute('height');
		$image->removeAttribute('data-epf-size');

		// Only pixels can be compared, unlike "100%" or "auto"
		if ( ! preg_match( '/^\s*\d+(px)?\s*$/i', $width ) || ! preg_match( '/^\s*\d+(px)?\s*$/i', $height ) || (int) $width < 1 ) {
			return 1;
		}
		return min( 1, (int) $width / max( 1, (int) $height ) );
	}


	/* Returns the URL of the 1024px version of a Flickr photo, or the same URL if Flickr doesn't have it */
	function flickrembedpro_get_large_url( $src ) {
		$host = wp_parse_url( $src, PHP_URL_HOST );
		$info = pathinfo( (string) wp_parse_url( $src, PHP_URL_PATH ) );
		if ( ! is_string( $host ) || ! preg_match( '/(^|\.)(staticflickr|static\.flickr)\.com$/i', $host ) || empty( $info['extension'] ) ) {
			return $src;
		}
		
		// Replaces the suffix of the size, if there is one: photos of 500px have none
		$large = 'https://' . $host . $info['dirname'] . '/' . preg_replace( '/_[a-z]$/i', '', $info['filename'] ) . '_b.' . $info['extension'];
		if ( $large === $src ) {
			return $src;
		}

		// The answer is kept, to avoid asking Flickr each time a visitor opens the page
		$key    = 'flickrembedpro_large_' . md5( $large );
		$exists = get_transient( $key );
		if ( false === $exists ) {
			flickrembedpro_consolelog( "Checking if exists: " . $large );
			$response = wp_safe_remote_head( $large, array( 'timeout' => 3, 'redirection' => 0 ) );
			$status   = (int) wp_remote_retrieve_response_code( $response );
			$is_image = 0 === strpos( (string) wp_remote_retrieve_header( $response, 'content-type' ), 'image/' );
			// Old addresses redirect to the new ones, and missing photos to a "photo unavailable" image
			$is_moved = $status >= 300 && $status < 400 && false === stripos( (string) wp_remote_retrieve_header( $response, 'location' ), 'unavailable' );
			if ( ( 200 === $status && $is_image ) || $is_moved ) {
				$exists = 'yes';
				set_transient( $key, $exists, MONTH_IN_SECONDS );
			} elseif ( $status >= 200 && $status < 500 && 429 !== $status ) {
				$exists = 'no';
				set_transient( $key, $exists, WEEK_IN_SECONDS );
			} else {
				// Flickr is busy or can't be reached. Most photos have this size, so use it, and ask again later
				$exists = 'unknown';
				set_transient( $key, $exists, HOUR_IN_SECONDS );
			}
		}

		return 'no' === $exists ? $src : $large;
	}




/* ###############################################################
	
							MODULES

   ############################################################### */ 


	/* Module for options [1], [2], [3], [4] and [5] */	
	if ( ! function_exists('flickrembedpro_flickr_oembed_load') ) {
		function flickrembedpro_flickr_oembed_load( $html, $url, $args = array(), $postid = null ) {
			
			if ( ! is_string($html) || ( false === stripos($url, 'flickr.com') && false === stripos($url, 'flic.kr') ) ) {
				return $html;
			}
			
			/* Create a DOM for the oEmbed response. Most time-consuming step, worth between ~4X and ~10X the time of preg_replace(), needing 10ms at most */
			$newhtml = flickrembedpro_load_html($html);
			if ( ! $newhtml ) {
				return $html;
			}
			$flickrimg = $newhtml->getElementsByTagName('img')->item(0);
			$flickra = $newhtml->getElementsByTagName('a')->item(0);
			
			/* Process option [1], Add classes to img tag */ 
			$newclasses = trim(get_option('flickrembedpro_addclassestoflickrimg'));
			if ( $newclasses && $flickrimg ) {
				$flickrimg->setAttribute('class', trim($flickrimg->getAttribute('class') . ' ' . $newclasses));
				flickrembedpro_consolelog("Setting up classes for URL " . $url . " with new class(es): " . $newclasses);
			}

			/* Process option [2], Replace URL in a href with JPG */
			$replacewithjpg = strval(get_option('flickrembedpro_replacehyperlinkedflickrpagewithjpg'));
			if ( $replacewithjpg && $flickra && $flickrimg ) {
				if ( '3' === $replacewithjpg ) {
					if ($flickra->hasAttribute('href') ) {
						$flickra->removeAttribute('href');
						$flickra->setAttribute('data-epf-removed', '');
					}
					flickrembedpro_consolelog("Removing a href for URL " . $url);
				} else {
					$newhref = $flickrimg->getAttribute('src');
					if ( '2' === $replacewithjpg ) {
						$newhref = flickrembedpro_get_large_url($newhref);
					}
					$flickra->setAttribute('href', $newhref);
					$flickra->setAttribute('data-epf-replaced', '');
					flickrembedpro_consolelog("Replacing a href for URL " . $url . " with href ". $newhref);
				}
			
				// Keeping the Flickr photo URL for linking it somewhere else. Implying the option [5] code has to test this attribute too
				$flickra->setAttribute('data-flickrphotopage', $url);
			}
			
			/* Process option [3], Set Flickr photo title to IMG title */ 
			if ( get_option('flickrembedpro_setflickrtitletoimgtitle') && $flickrimg ) {
				$newtitle = $flickrimg->getAttribute('alt');
				$flickrimg->setAttribute('title', $newtitle);
				flickrembedpro_consolelog("Setting up title for URL " . $url . " with title ". $newtitle);
			}
			
			/* Process option [4], Open the Flickr photo page in a new tab */
			if ( get_option('flickrembedpro_openphotopageinnewtab' ) && $flickra ) {
				$flickra->setAttribute('target', '_blank');
				$flickra->setAttribute('data-epf-newtab', '');
				flickrembedpro_consolelog("Making URL open in a new tab for URL " . $url);
			}
			
			/* Prepares data for option [5], Add caption with Flickr title */
			if ( get_option('flickrembedpro_insertflickrpagelinkincaption' ) && $flickra && $flickrimg ) {
				$flickra->setAttribute('data-flickrphotopage', $url);
				$flickra->setAttribute('data-flickrtitle', $flickrimg->getAttribute('alt'));
			}
			
			return flickrembedpro_save_html($newhtml);
		}
	}
	



	/* Module for option [51]. Wraps in <figure> the images alone on their line in a paragraph. Everything else in the paragraph is kept.
	   An image in the middle of a sentence, such as an icon, is not changed. Returns the number of images wrapped */
	function flickrembedpro_wrap_lone_images( $paragraph ) {

		// Splits the paragraph in lines, and finds those that only have images
		$lines = array( array() );
		foreach ( iterator_to_array( $paragraph->childNodes ) as $node ) {
			if ( flickrembedpro_is_tag( $node, 'br' ) ) {
				$lines[] = array();
			} else {
				$lines[ count( $lines ) - 1 ][] = $node;
			}
		}
		$imagelines = array();
		foreach ( $lines as $number => $line ) {
			$images = 0;
			foreach ( $line as $node ) {
				if ( flickrembedpro_get_lone_image( $node ) ) {
					$images++;
				} elseif ( ! flickrembedpro_is_blank( $node ) ) {
					$images = 0;
					break;
				}
			}
			if ( $images ) {
				$imagelines[ $number ] = true;
			}
		}
		if ( ! $imagelines ) {
			return 0;
		}

		$dom = $paragraph->ownerDocument;
		$parent = $paragraph->parentNode;
		$wrapped = 0;
		$text = null; # Paragraph receiving the lines of text that follow each other
		$has_id = $paragraph->hasAttribute('id');

		foreach ( $lines as $number => $line ) {

			if ( isset( $imagelines[ $number ] ) ) {
				$text = null;
				foreach ( $line as $node ) {
					$image = flickrembedpro_get_lone_image( $node );
					if ( ! $image ) {
						// Keeps comments, but not the spaces and empty tags around images
						if ( XML_COMMENT_NODE === $node->nodeType ) {
							$parent->insertBefore( $node, $paragraph );
						}
						continue;
					}
					$figure = $dom->createElement('figure');
					$figure->setAttribute('class', trim($image->getAttribute('class') . ' img-epf-legacy')); # Give figure same class as img
					$image->setAttribute('class', ''); # Remove img class
					$image->setAttribute('height', ''); # Remove img height
					$image->setAttribute('width', '100%'); # Remove img width
					$figure->appendChild($node); # Add img, or the link around it, to figure
					$parent->insertBefore($figure, $paragraph);
					
					flickrembedpro_consolelog("Wrap IMG tags in Figure tags for " . $image->getAttribute('src'));
					$wrapped++;
				}
				continue;
			}

			$blank = true;
			foreach ( $line as $node ) {
				$blank = $blank && flickrembedpro_is_blank( $node );
			}
			if ( null === $text ) {
				if ( $blank ) {
					// An empty line next to an image: the figure already has its own margins
					foreach ( $line as $node ) {
						if ( XML_COMMENT_NODE === $node->nodeType ) {
							$parent->insertBefore( $node, $paragraph );
						}
					}
					continue;
				}
				$text = $paragraph->cloneNode(false);
				if ( $has_id ) {
					$has_id = false; # An id can only be used once in a page
				} else {
					$text->removeAttribute('id');
				}
				$parent->insertBefore($text, $paragraph);
			} else {
				$text->appendChild($dom->createElement('br'));
			}
			foreach ( $line as $node ) {
				$text->appendChild($node);
			}
		}

		$parent->removeChild($paragraph);
		return $wrapped;
	}


	/* Module for option [6]. With block themes, WordPress adds "auto" to the "sizes" of images loaded late, after this plugin has run.
	   Browsers then show images without a height, such as those of options [51] and [52], with a height of 1500px */
	function flickrembedpro_remove_auto_sizes( $img ) {
		if ( false === strpos( $img, 'epf-responsified' ) ) {
			return $img;
		}
		return preg_replace( '/(\ssizes=["\'])auto\s*,\s*/i', '$1', $img );
	}


	/* Module for option [8]. Prints the only styles of the plugin that visitors receive, inside the page to avoid loading a file.
	   This is the single place that decides how Flickr photos fill the text column. The theme decides the width of the column */
	function flickrembedpro_enqueue_width_styles() {
		$css = '
			figure.epf-fill, figure.epf-fill > figcaption, figure.epf-fill a:has(> img), figure.epf-fill img { display: block; }
			figure.epf-fill img { width: 100%; max-width: 100%; height: auto; }
			/* Upright photos fit the window: 140px are kept for the header of the theme and the caption, and a theme can set --epf-max-height.
			   The width is this height multiplied by the shape of the photo. The figure gets it, so that the caption is as wide as the photo */
			figure.epf-upright { width: min(100%, calc(var(--epf-max-height, min(800px, 100vh - 140px)) * var(--epf-ratio))); margin-left: auto; margin-right: auto; }
		';
		wp_register_style( 'flickrembedpro_width', false, array(), (string) filemtime( __FILE__ ) );
		wp_enqueue_style( 'flickrembedpro_width' );
		wp_add_inline_style( 'flickrembedpro_width', $css );
	}


	add_action( 'enqueue_block_assets', 'flickrembedpro_enqueue_editor_width_styles' );
	/* Module for option [8], in the editor. It already shows Flickr Embed blocks as wide as the text, so only Image blocks need this.
	   The classes above don't exist there, as they are added when a post is served */
	function flickrembedpro_enqueue_editor_width_styles() {
		if ( ! is_admin() || '0' === flickrembedpro_sanitize_width_choice( get_option('flickrembedpro_photowidth') ) ) {
			return;
		}
		wp_register_style( 'flickrembedpro_editor_width', false, array(), (string) filemtime( __FILE__ ) );
		wp_enqueue_style( 'flickrembedpro_editor_width' );
		wp_add_inline_style( 'flickrembedpro_editor_width', '.wp-block-image:not(.is-resized, .alignleft, .alignright, .wp-block-gallery *) img[src*="flickr.com"] { width: 100%; height: auto; }' );
	}


	/* Module for option [8]. Marks the figure around a photo with the classes used by the styles above. Returns true if it did */
	function flickrembedpro_mark_width( $image, $ratio ) {
		$figure = $image->parentNode;
		while ( $figure && ! flickrembedpro_is_tag( $figure, 'figure' ) ) {
			$figure = $figure->parentNode;
		}
		if ( ! $figure ) {
			return false;
		}
		// A gallery places its photos itself, and a size or a side chosen in the editor is kept
		$classes = preg_split( '/\s+/', $figure->getAttribute('class') );
		if ( array_intersect( $classes, array( 'wp-block-gallery', 'alignleft', 'alignright', 'is-resized' ) ) ) {
			return false;
		}
		for ( $parent = $figure->parentNode; $parent; $parent = $parent->parentNode ) {
			if ( $parent instanceof DOMElement && preg_match( '/(^|\s)(wp-block-)?gallery(\s|$)/', $parent->getAttribute('class') ) ) {
				return false;
			}
		}

		$classes[] = 'epf-fill';
		// Upright photos of old posts, wrapped by options [51] and [52], stay as wide as the text
		$is_legacy = array_intersect( $classes, array( 'img-epf-legacy', 'wp-caption-epf-legacy' ) );
		if ( $ratio < 1 && ! $is_legacy && '1' === flickrembedpro_sanitize_width_choice( get_option('flickrembedpro_photowidth') ) ) {
			$classes[] = 'epf-upright';
			// number_format() always writes a dot, unlike a conversion to text in old PHP versions with some languages
			$figure->setAttribute( 'style', '--epf-ratio: ' . number_format( $ratio, 4, '.', '' ) . '; ' . $figure->getAttribute('style') );
		}
		$figure->setAttribute( 'class', trim( implode( ' ', $classes ) ) );
		return true;
	}


	/* Module for options [5], [6], [7], [8], [51] */
	if ( ! function_exists('flickrembedpro_parse_img_thecontent') ) {
		function flickrembedpro_parse_img_thecontent( $content ) {
			// Source: https://wordpress.stackexchange.com/questions/174582/always-use-figure-for-post-images			

			// Nothing to do without images
			if ( ! is_string($content) || false === stripos($content, '<img') ) {
				return $content;
			}

			# Load the content
			$dom = flickrembedpro_load_html($content);
			if ( ! $dom ) {
				return $content;
			}

			# Find all images. This is a copy, as the live list could skip images while they are moved
			$images = iterator_to_array($dom->getElementsByTagName('img'), false);

			# Read the shape of the images now, as option [51] removes their width and height
			$ratios = array_map('flickrembedpro_get_width_ratio', $images);

			/* Process option [51], Wrap lone img tags in figure tags */ 
			if ( get_option('flickrembedpro_wraploneimgtagsinfiguretags') ) {
				$imageswrapped = 0;
				foreach (iterator_to_array($dom->getElementsByTagName('p'), false) as $paragraph) {
					$imageswrapped += flickrembedpro_wrap_lone_images($paragraph);
				}
				flickrembedpro_consolelog("Wrap IMG tags in Figure tags completed, performed " . $imageswrapped . " replacements");
			}


			/* Process option [5], Add caption with Flickr Title */    
			$insertcaption = strval(get_option('flickrembedpro_insertflickrpagelinkincaption'));
			if ( $insertcaption ) {
				$imagestitled = 0;
				# Go through all the images
				foreach ($images as $image) {
					
					if ( false === stripos($image->getAttribute('src'), 'flickr.com') ) {
						// Not a flickr image
						continue;
					}
					
					$wrapper = $image->parentNode; # The wrapping element
					$flickrphotopage = '';
					$flickrtitle = '';

					# If the image is linked, fetch metadata
					if (flickrembedpro_is_tag($wrapper, 'a')) {
						$flickrphotopage = $wrapper->getAttribute('data-flickrphotopage');
						$flickrtitle = $wrapper->getAttribute('data-flickrtitle');
						$wrapper = $wrapper->parentNode;
					}
					
					# If there is a wrapping div, as is the case with Gutenberg Embed blocks, we go one level up
					if (flickrembedpro_is_tag($wrapper, 'div')) {
						if ( '' == $flickrphotopage ) {
							$flickrphotopage = $wrapper->getAttribute('data-flickrphotopage');
						}
						if ( '' == $flickrtitle ) {
							$flickrtitle = $wrapper->getAttribute('data-flickrtitle');
						}
						$wrapper = $wrapper->parentNode;
					}
					
					# Only continue if the parent is a <figure> and we have a valid URL and Title
					if ( ! flickrembedpro_is_tag($wrapper, 'figure') || '' == $flickrphotopage || '' == $flickrtitle ) {
						continue;
					}

					// Photos added with the photo picker only have the caption written in the editor, or none
					if ( in_array( 'epf-own-caption', preg_split( '/\s+/', $wrapper->getAttribute('class') ), true ) ) {
						continue;
					}

					// Check if the figure element has a figcaption
					foreach ($wrapper->childNodes as $childnode) {
						if ( flickrembedpro_is_tag($childnode, 'figcaption') ) {
							flickrembedpro_consolelog("Cannot add caption (already present) with Flickr title for " . $image->getAttribute('src'));
							continue 2;
						}
					}

					// The figure element does not have a figcaption, create one. The title is added as text, as createElement() fails with characters such as &
					$caption = $dom->createElement('figcaption');
					$caption->setAttribute('class', 'wp-element-caption epf-caption');
					$title = $dom->createTextNode($flickrtitle);
					if ( '2' === $insertcaption ) {
						// Add hyperlink to Flickr photo page on caption 
						$link = $dom->createElement('a');
						$link->setAttribute('href', $flickrphotopage);
						$link->setAttribute('target', '_blank');
						$link->appendChild($title);
						$caption->appendChild($link);	
					} else {
						$caption->appendChild($title);
					}
					$wrapper->appendChild($caption);
					
					flickrembedpro_consolelog("Add caption with Flickr title for " . $image->getAttribute('src'));
					$imagestitled++;
				}
				
				flickrembedpro_consolelog("Add caption with Flickr title completed, performed " . $imagestitled . " replacements");
			} 


			/* Process option [6] with [7], Responsify Flickr */ 
			if ( get_option('flickrembedpro_addsrcsetandsizes') ) {

				$srcsizes = flickrembedpro_sanitize_sizes( get_option('flickrembedpro_flickrsizes') );
				if ( empty($srcsizes) ) {
					$srcsizes = "100vw";
				}

				$imagessrcset = 0;
				# Go through all the images
				foreach ($images as $number => $image) {
					
					$src = $image->getAttribute('src');
					$info = pathinfo($src);
					if ( false === stripos($src, 'flickr.com') || empty($info['extension']) || false === stripos($info['extension'], 'jp') ) {
						// Not a flickr image, or not a JPEG
						continue;
					}
					
					// Checks which suffix is present 
					$parts = explode('_', $info['filename']);
					$last_part = end($parts);
					// Suffixes for which staticFlickr URL has a secret
					// All flickr sizes and suffixes on https://www.flickr.com/services/api/misc.urls.html
					$suffix_escape = array('h', 'k', '3k', '4k', 'f', '5k', '6k', '7k', '8k', '9k', 'o');

					if (in_array($last_part, $suffix_escape, true)) {
						continue;
					}
					
					// Removes suffix if exists
					$stem = $info['dirname'] . "/" . preg_replace('/_[a-zA-Z]$/', '', $info['filename']);
					
					// Flickr names its sizes after the longest side, but srcset needs the width: an upright photo of "800px" is narrower
					$srcset = array();
					foreach ( array( '_m' => 240, '_n' => 320, '_w' => 400, '' => 500, '_z' => 640, '_c' => 800, '_b' => 1024 ) as $suffix => $longest ) {
						$srcset[] = $stem . $suffix . '.jpg ' . max( 1, (int) round( $longest * $ratios[ $number ] ) ) . 'w';
					}
					$srcset = implode( ', ', $srcset );

					$image->setAttribute('sizes', $srcsizes);
					$image->setAttribute('srcset', $srcset);
					$image->setAttribute('class', trim($image->getAttribute('class') . ' epf-responsified'));
					
					flickrembedpro_consolelog("Attached srcset and sizes for " . $src);
					$imagessrcset++;
				}
				
				flickrembedpro_consolelog("Responsify Flickr completed, performed " . $imagessrcset . " replacements");
			}


			/* Process option [8], Width of the photos */
			if ( '0' !== flickrembedpro_sanitize_width_choice( get_option('flickrembedpro_photowidth') ) ) {
				$imagesmarked = 0;
				foreach ( $images as $number => $image ) {
					if ( false !== stripos( $image->getAttribute('src'), 'flickr.com' ) && flickrembedpro_mark_width( $image, $ratios[ $number ] ) ) {
						$imagesmarked++;
					}
				}
				flickrembedpro_consolelog("Width of the photos completed, performed " . $imagesmarked . " replacements");
			}

			return flickrembedpro_save_html($dom);
		}
	}
	

	
	
	/* Module for option [52] */
	if ( ! function_exists('flickrembedpro_responsifycaptionshortcodes') ) {		
		function flickrembedpro_responsifycaptionshortcodes($val, $attr, $content = null)
		{

			$atts = shortcode_atts(array(
				'id'    => '',
				'width' => '',
				'caption' => ''
			), $attr);

			if ( 1 > (int) $atts['width'] || empty($atts['caption']) )
				return $val;


			$id = '';
			$capid = '';
			if ( $atts['id'] ) {
				$escaped = esc_attr($atts['id']);
				$capid = 'id="figcaption_'. $escaped . '" ';
				$id = 'id="' . $escaped . '" aria-labelledby="figcaption_' . $escaped . '" ';
			}

			// Option [6] needs the shape of the image, so keep its width and height before they are removed. Option [8] always
			// makes these photos as wide as the text, and does not need it
			if ( get_option('flickrembedpro_addsrcsetandsizes') ) {
				$content = preg_replace_callback('/<img(?=\s)[^>]*>/i', function( $img ) {
					if ( preg_match('/\swidth\s*=\s*[\'"]?\s*(\d+)(?:px)?\s*[\'"\s\/>]/i', $img[0], $width) && preg_match('/\sheight\s*=\s*[\'"]?\s*(\d+)(?:px)?\s*[\'"\s\/>]/i', $img[0], $height) ) {
						return '<img data-epf-size="' . $width[1] . 'x' . $height[1] . '"' . substr($img[0], 4);
					}
					return $img[0];
				}, $content);
			}

			// Replace width with width 100%
			/* An alternative could be better in the long term, see https://www.ltvco.com/engineering/height-width-attributes-img-tag/ */
			$content = preg_replace('/(<img\s[^>]*)\bwidth\s*=\s*[\'"]?\s*(\d+(?:px|%)?)(\s*[\'"]?[^>]*>)/ui', '$1 width="100%" $3', $content);
			// Remove height if any
			$content = preg_replace('/(<img\s[^>]*)\bheight\s*=\s*[\'"]?\s*(\d+(?:px|%)?)(\s*[\'"]?[^>]*>)/ui', '$1 $3', $content);

			flickrembedpro_consolelog("Responsified caption shortcode for id (" . $atts['id'] . ") and caption (" . $atts['caption'] . ")");

			// WordPress has already cleaned the caption, in img_caption_shortcode()
			return '<figure ' . $id . 'class="wp-block-image wp-caption-epf-legacy aligncenter">'
			. do_shortcode( $content ) . '<figcaption ' . $capid 
			. 'class="wp-element-caption wp-caption-text-epf-legacy">' . $atts['caption'] . '</figcaption></figure>';
			/* aligncenter as a class ensures that the margin-top of photos is 10px consistent with Gutenberg blocks*/
			
		}
	}
	

	
	/* Module for option [53] */
	if ( ! function_exists('flickrembedpro_content_image_sizes_attr') ) {		
		function flickrembedpro_content_image_sizes_attr($sizes, $size) {
		
			$customsizes = flickrembedpro_sanitize_sizes( get_option('flickrembedpro_wordpresssizes') );
			flickrembedpro_consolelog("WordPress media images sizes attribute replaced with " . $customsizes);

			return $customsizes;
		}
	}		



	/* Module for option [92] */	
	if ( ! function_exists('flickrembedpro_disable_oembed_cache') ) {
		function flickrembedpro_disable_oembed_cache() {	
			// WordPress asks the provider again when the cache is off and the saved html is older than this duration
			add_filter( 'oembed_ttl', function( $ttl ) {
				$GLOBALS['wp_embed']->usecache = false;
				return 0;
			} );
		}
	}
