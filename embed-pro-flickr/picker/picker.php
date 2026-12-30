<?php

	/*
	 * Flickr photo picker, for the block editor.
	 *
	 * 1. In the editor, the block of picker.js opens a window with the photos.
	 * 2. The window asks this file for them, with the two REST addresses registered below.
	 * 3. This file asks Flickr. The API key stays on the server, browsers never receive it.
	 * 4. The chosen photos are inserted as ordinary Flickr Embed blocks of WordPress, so posts do not depend on this plugin.
	 *
	 * Only public photos are listed: Flickr is asked without signing in, and WordPress can't embed private photos.
	 */

	// Do nothing when the file is opened directly, outside of WordPress
	if ( ! defined( 'ABSPATH' ) ) {
		exit;
	}


/* ###############################################################
	
							BLOCK AND SETTINGS

   ############################################################### */ 


	add_action( 'init', 'flickrembedpro_picker_register_block' );
	// Registers the block described in block.json. It needs WordPress 6.3, the first version with blocks of apiVersion 3
	function flickrembedpro_picker_register_block() {
		if ( version_compare( get_bloginfo( 'version' ), '6.3', '>=' ) ) {
			register_block_type( __DIR__ );
		}
	}


	add_action( 'admin_init', 'flickrembedpro_picker_register_settings' );
	function flickrembedpro_picker_register_settings() {
		$text = array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' );
		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_flickraccount', $text );
		register_setting( 'flickrembedpro_plugin_options', 'flickrembedpro_flickrapikey', $text );
	}


	// Returns the API key of option [12], or the one of the GeoFlickr plugin if it is blank
	function flickrembedpro_picker_api_key() {
		$key = trim( (string) get_option( 'flickrembedpro_flickrapikey' ) );
		return '' !== $key ? $key : trim( (string) get_option( 'geoflickr_flickrapikey' ) );
	}


	// Options [11] and [12], shown in the settings page of the plugin
	function flickrembedpro_picker_settings() {
		$account = trim( (string) get_option( 'flickrembedpro_flickraccount' ) );
		$own_key = trim( (string) get_option( 'flickrembedpro_flickrapikey' ) );
		$user    = '' !== $account ? flickrembedpro_picker_user() : null;
		?>
				<h2 id="flickrembedpro-picker">Flickr photo picker</h2>
				<p>For photographers who write in the block editor. Add the block "Flickr photo picker" to a post, for example by typing <code>/flickr</code>, to browse your photos and albums and insert one or several photos. They become ordinary Flickr Embed blocks. Needs WordPress 6.3 or later.</p>
				<table class="form-table" role="presentation">
					<tr id="setting11">
						<th scope="row"><label for="flickrembedpro_flickraccount">[11] Your Flickr account</label></th>
						<td>
							<input type="text" class="regular-text" id="flickrembedpro_flickraccount" name="flickrembedpro_flickraccount" placeholder="https://www.flickr.com/photos/yourname/" value="<?php echo esc_attr( $account ); ?>" />
							<?php if ( is_wp_error( $user ) ) : ?>
								<p class="flickrembedpro-picker-status"><strong>Not working yet:</strong> <?php echo esc_html( $user->get_error_message() ); ?></p>
							<?php elseif ( $user ) : ?>
								<p class="flickrembedpro-picker-status"><strong>Found on Flickr:</strong> <?php echo esc_html( $user['name'] ); ?></p>
							<?php endif; ?>
							<p class="description">The address of your photos on Flickr, or your user name. Only public photos are shown in the picker, as WordPress can't embed private ones.</p>
						</td>
					</tr>
					<tr id="setting12">
						<th scope="row"><label for="flickrembedpro_flickrapikey">[12] Flickr API key</label></th>
						<td>
							<input type="password" class="regular-text code" id="flickrembedpro_flickrapikey" name="flickrembedpro_flickrapikey" autocomplete="new-password" value="<?php echo esc_attr( $own_key ); ?>" />
							<?php if ( '' === $own_key && '' !== flickrembedpro_picker_api_key() ) : ?>
								<p class="flickrembedpro-picker-status">The key saved in the settings of GeoFlickr is used.</p>
							<?php endif; ?>
							<p class="description">Identifies your website when it asks Flickr for your photos. Find your key, or request one, in the <a target="_blank" rel="noopener" href="https://www.flickr.com/services/apps/by/me">App Garden</a> of Flickr. Enter the key, not the secret. If you use the plugin GeoFlickr, leave this blank to use the same key.</p>
							<p class="description">This product uses the Flickr API but is not endorsed or certified by SmugMug, Inc.</p>
						</td>
					</tr>
				</table>
		<?php
	}


/* ###############################################################
	
							FLICKR API

   ############################################################### */ 


	/* Asks the Flickr API. Returns its answer as an array, or a WP_Error with a message that can be shown to the author */
	function flickrembedpro_picker_ask_flickr( $method, $arguments = array() ) {
		$key = flickrembedpro_picker_api_key();
		if ( '' === $key ) {
			return new WP_Error( 'flickrembedpro_settings', __( 'The Flickr API key is missing in the settings of Embed Pro Flickr.', 'embed-pro-flickr' ), array( 'status' => 400 ) );
		}

		// The key is sent in the body and not in the address, as addresses often end up in logs
		$response = wp_safe_remote_post(
			'https://api.flickr.com/services/rest/',
			array(
				'timeout' => 15,
				'body'    => array_merge(
					$arguments,
					array(
						'method'         => $method,
						'api_key'        => $key,
						'format'         => 'json',
						'nojsoncallback' => 1,
					)
				),
			)
		);
		$answer = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $answer ) || ! isset( $answer['stat'] ) ) {
			return new WP_Error( 'flickrembedpro_unreachable', __( 'Flickr did not answer. Try again in a moment.', 'embed-pro-flickr' ), array( 'status' => 503 ) );
		}
		if ( 'ok' !== $answer['stat'] ) {
			// 100 is the only code with the same meaning in all methods
			if ( isset( $answer['code'] ) && 100 === (int) $answer['code'] ) {
				return new WP_Error( 'flickrembedpro_settings', __( 'Flickr refuses the API key entered in the settings.', 'embed-pro-flickr' ), array( 'status' => 400 ) );
			}
			$reason = isset( $answer['message'] ) ? sanitize_text_field( $answer['message'] ) : '';
			/* translators: %s: error message of Flickr, in English */
			return new WP_Error( 'flickrembedpro_refused', sprintf( __( 'Flickr answered: %s', 'embed-pro-flickr' ), $reason ), array( 'status' => 400 ) );
		}
		return $answer;
	}


	/* Finds the Flickr account of option [11]. Returns its id, such as 12345678@N00, and its name, or a WP_Error */
	function flickrembedpro_picker_user() {
		$account = trim( (string) get_option( 'flickrembedpro_flickraccount' ) );
		if ( '' === $account ) {
			return new WP_Error( 'flickrembedpro_settings', __( 'Your Flickr account is missing in the settings of Embed Pro Flickr.', 'embed-pro-flickr' ), array( 'status' => 400 ) );
		}

		// The id of an account never changes, so Flickr is only asked once a month
		$cache = 'flickrembedpro_user_' . md5( $account );
		$user  = get_transient( $cache );
		if ( is_array( $user ) ) {
			return $user;
		}

		// The account can be an address, the last part of an address, an id, or a user name, which can have spaces
		$alias = preg_match( '~flickr\.com/(?:photos|people)/([^/?#]+)~i', $account, $found ) ? rawurldecode( $found[1] ) : $account;
		// Flickr does not recognise an id such as 12345678@N00 when its @ is encoded
		$address = 'https://www.flickr.com/photos/' . str_replace( '%40', '@', rawurlencode( $alias ) ) . '/';
		$answer  = flickrembedpro_picker_ask_flickr( 'flickr.urls.lookupUser', array( 'url' => $address ) );
		if ( is_wp_error( $answer ) && 'flickrembedpro_refused' === $answer->get_error_code() ) {
			$answer = flickrembedpro_picker_ask_flickr( 'flickr.people.findByUsername', array( 'username' => $alias ) );
		}
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		if ( empty( $answer['user']['id'] ) ) {
			return new WP_Error( 'flickrembedpro_settings', __( 'Flickr does not know the account entered in the settings.', 'embed-pro-flickr' ), array( 'status' => 400 ) );
		}

		$user = array(
			'id'   => (string) $answer['user']['id'],
			'name' => isset( $answer['user']['username']['_content'] ) ? (string) $answer['user']['username']['_content'] : $alias,
		);
		set_transient( $cache, $user, MONTH_IN_SECONDS );
		return $user;
	}


/* ###############################################################
	
							REST ADDRESSES USED BY THE EDITOR

   ############################################################### */ 


	add_action( 'rest_api_init', 'flickrembedpro_picker_register_routes' );
	function flickrembedpro_picker_register_routes() {
		register_rest_route( 'embed-pro-flickr/v1', '/albums', array(
			'methods'             => 'GET',
			'callback'            => 'flickrembedpro_picker_get_albums',
			'permission_callback' => 'flickrembedpro_picker_can_use',
		) );
		register_rest_route( 'embed-pro-flickr/v1', '/photos', array(
			'methods'             => 'GET',
			'callback'            => 'flickrembedpro_picker_get_photos',
			'permission_callback' => 'flickrembedpro_picker_can_use',
			'args'                => array(
				'album' => array( 'type' => 'string', 'default' => '', 'pattern' => '^[0-9]*$' ),
				'text'  => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
				'sort'  => array( 'type' => 'string', 'default' => 'date-posted-desc', 'enum' => array( 'date-posted-desc', 'date-taken-desc', 'date-taken-asc', 'relevance' ) ),
				'page'  => array( 'type' => 'integer', 'default' => 1, 'minimum' => 1 ),
			),
		) );
	}


	// Only people who can write posts can use the picker. Visitors can't make this website send requests to Flickr
	function flickrembedpro_picker_can_use() {
		return current_user_can( 'edit_posts' );
	}


	/* Returns all the albums, in the order chosen on Flickr */
	function flickrembedpro_picker_get_albums() {
		$user = flickrembedpro_picker_user();
		if ( is_wp_error( $user ) ) {
			return $user;
		}

		$albums = array();
		$page   = 1;
		do {
			$answer = flickrembedpro_picker_ask_flickr( 'flickr.photosets.getList', array( 'user_id' => $user['id'], 'per_page' => 500, 'page' => $page ) );
			if ( is_wp_error( $answer ) ) {
				return $answer;
			}
			$list = isset( $answer['photosets']['photoset'] ) ? $answer['photosets']['photoset'] : array();
			foreach ( $list as $album ) {
				$albums[] = array(
					'id'    => (string) $album['id'],
					'title' => (string) $album['title']['_content'],
					'count' => (int) $album['photos'],
				);
			}
			$pages = isset( $answer['photosets']['pages'] ) ? (int) $answer['photosets']['pages'] : 1;
			$page++;
		} while ( $page <= $pages && $page <= 10 ); // Up to 5000 albums, so that a wrong answer can't make this endless

		return rest_ensure_response( $albums );
	}


	/* Returns a page of photos: those of an album, or those found by a search. Without text, the search finds all photos */
	function flickrembedpro_picker_get_photos( $request ) {
		$user = flickrembedpro_picker_user();
		if ( is_wp_error( $user ) ) {
			return $user;
		}

		$arguments = array(
			'user_id'  => $user['id'],
			'media'    => 'photos',
			'per_page' => 30, // The API terms of Flickr do not allow more than 30 photos per page
			'page'     => $request['page'],
		);
		if ( '' !== $request['album'] ) {
			$arguments['photoset_id'] = $request['album'];
			$answer = flickrembedpro_picker_ask_flickr( 'flickr.photosets.getPhotos', $arguments );
			$list   = 'photoset';
		} else {
			$arguments['sort'] = $request['sort'];
			if ( '' !== $request['text'] ) {
				$arguments['text'] = $request['text'];
			}
			$answer = flickrembedpro_picker_ask_flickr( 'flickr.photos.search', $arguments );
			$list   = 'photos';
		}
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		$photos = array();
		foreach ( isset( $answer[ $list ]['photo'] ) ? $answer[ $list ]['photo'] : array() as $photo ) {
			$photos[] = array(
				'id'        => (string) $photo['id'],
				'title'     => (string) $photo['title'],
				'url'       => 'https://www.flickr.com/photos/' . $user['id'] . '/' . $photo['id'] . '/',
				// "q" is the square of 150px, see https://www.flickr.com/services/api/misc.urls.html
				'thumbnail' => 'https://live.staticflickr.com/' . $photo['server'] . '/' . $photo['id'] . '_' . $photo['secret'] . '_q.jpg',
			);
		}
		return rest_ensure_response( array(
			'photos' => $photos,
			'pages'  => isset( $answer[ $list ]['pages'] ) ? (int) $answer[ $list ]['pages'] : 1,
			'total'  => isset( $answer[ $list ]['total'] ) ? (int) $answer[ $list ]['total'] : count( $photos ),
		) );
	}
