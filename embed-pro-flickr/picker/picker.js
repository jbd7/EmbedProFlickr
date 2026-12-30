/*
 * Flickr photo picker: the window that shows the photos in the block editor.
 *
 * The block is only a helper. As soon as photos are chosen, it replaces itself with one
 * Flickr Embed block of WordPress per photo, so nothing of this file stays in the post.
 *
 * This file is used as it is, without a build step. createElement(), called "el" below, does
 * what JSX does in other projects: el( type, properties, ...children ).
 */
( function ( wp ) {
	const { createElement: el, useState, useEffect, useRef } = wp.element;
	const { Button, ComboboxControl, Modal, Notice, Placeholder, SearchControl, SelectControl, Spinner } = wp.components;
	const { __, _n, sprintf } = wp.i18n;
	const { addQueryArgs } = wp.url;
	const apiFetch = wp.apiFetch;

	/* A photo of the grid. "number" is its place among the chosen photos, or 0 */
	function Photo( { photo, number, onToggle } ) {
		return el( 'li', null,
			el( 'button', {
				type: 'button',
				className: 'flickrembedpro-picker-photo',
				'aria-pressed': number > 0,
				title: photo.title,
				onClick: onToggle,
			},
				el( 'img', { src: photo.thumbnail, alt: photo.title || __( 'Untitled photo', 'embed-pro-flickr' ), loading: 'lazy' } ),
				number > 0 && el( 'span', { className: 'flickrembedpro-picker-number' }, number )
			)
		);
	}

	/* The window. Calls onInsert( photos ) or onClose() */
	function PickerWindow( { onInsert, onClose } ) {
		const [ albums, setAlbums ] = useState( [] );
		const [ album, setAlbum ] = useState( '' );
		const [ typed, setTyped ] = useState( '' ); // What is in the search field
		const [ text, setText ] = useState( '' ); // What is searched, once the typing has stopped
		const [ sort, setSort ] = useState( 'date-posted-desc' );
		const [ page, setPage ] = useState( 1 );
		const [ result, setResult ] = useState( null );
		const [ isLoading, setIsLoading ] = useState( true );
		const [ error, setError ] = useState( null );
		const [ chosen, setChosen ] = useState( [] ); // Kept when the page, the album or the search changes
		const top = useRef();

		// Loads the list of albums once. If it fails, loading the photos fails too and shows the reason
		useEffect( () => {
			apiFetch( { path: '/embed-pro-flickr/v1/albums' } ).then( setAlbums, () => {} );
		}, [] );

		// Waits until the typing stops, to avoid one request per letter
		useEffect( () => {
			const timer = setTimeout( () => {
				if ( typed.trim() !== text ) {
					setText( typed.trim() );
					setPage( 1 );
				}
			}, 500 );
			return () => clearTimeout( timer );
		}, [ typed ] );

		// Loads the photos each time a filter or the page changes
		useEffect( () => {
			let isCurrent = true; // Becomes false when another request replaces this one, so a late answer is ignored
			setIsLoading( true );
			setError( null );
			apiFetch( { path: addQueryArgs( '/embed-pro-flickr/v1/photos', { album, text: album ? '' : text, sort, page } ) } )
				.then( ( answer ) => isCurrent && setResult( answer ) )
				.catch( ( reason ) => {
					if ( isCurrent ) {
						setResult( null );
						setError( reason );
					}
				} )
				.finally( () => isCurrent && setIsLoading( false ) );
			return () => {
				isCurrent = false;
			};
		}, [ album, text, sort, page ] );

		// Flickr can't search inside an album, so choosing an album empties the search, and the other way round
		function changeAlbum( id ) {
			setAlbum( id || '' );
			setTyped( '' );
			setText( '' );
			setPage( 1 );
		}
		function changeSearch( value ) {
			setTyped( value );
			if ( value && album ) {
				setAlbum( '' );
				setPage( 1 );
			}
		}

		// Goes to another page, and back to the top of the window
		function changePage( number ) {
			setPage( number );
			top.current.scrollIntoView( { block: 'nearest' } );
		}

		function togglePhoto( photo ) {
			const others = chosen.filter( ( other ) => other.id !== photo.id );
			setChosen( others.length < chosen.length ? others : [ ...chosen, photo ] );
		}

		const photos = result ? result.photos : [];

		return el( Modal, {
			title: __( 'Flickr photo picker', 'embed-pro-flickr' ),
			onRequestClose: onClose,
			shouldCloseOnClickOutside: false, // A click beside the window would lose the chosen photos
			size: 'large',
		},
			el( 'div', { className: 'flickrembedpro-picker-filters', ref: top },
				el( SearchControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Search your photos', 'embed-pro-flickr' ),
					placeholder: __( 'Search your photos', 'embed-pro-flickr' ),
					hideLabelFromVision: false,
					value: typed,
					onChange: changeSearch,
				} ),
				el( ComboboxControl, {
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					label: __( 'Album', 'embed-pro-flickr' ),
					placeholder: __( 'All photos', 'embed-pro-flickr' ),
					value: album || null,
					options: albums.map( ( { id, title, count } ) => ( { value: id, label: title + ' (' + count + ')' } ) ),
					onChange: changeAlbum,
				} ),
				! album && el( SelectControl, {
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					label: __( 'Sort by', 'embed-pro-flickr' ),
					value: sort,
					options: [
						{ value: 'date-posted-desc', label: __( 'Newest upload', 'embed-pro-flickr' ) },
						{ value: 'date-taken-desc', label: __( 'Date taken, newest first', 'embed-pro-flickr' ) },
						{ value: 'date-taken-asc', label: __( 'Date taken, oldest first', 'embed-pro-flickr' ) },
						{ value: 'relevance', label: __( 'Best match', 'embed-pro-flickr' ) },
					],
					onChange: ( value ) => {
						setSort( value );
						setPage( 1 );
					},
				} )
			),

			error && el( Notice, { status: 'error', isDismissible: false },
				error.message,
				error.code === 'flickrembedpro_settings' && el( 'span', null, ' ',
					el( 'a', { href: 'options-general.php?page=embed-pro-flickr#flickrembedpro-picker', target: '_blank', rel: 'noopener' }, __( 'Open the settings', 'embed-pro-flickr' ) )
				)
			),
			isLoading && ! photos.length && el( Spinner ),
			! isLoading && result && ! photos.length && el( 'p', null, __( 'No photos found.', 'embed-pro-flickr' ) ),

			el( 'ul', { className: 'flickrembedpro-picker-photos' + ( isLoading ? ' is-loading' : '' ) },
				photos.map( ( photo ) => el( Photo, {
					key: photo.id,
					photo,
					number: chosen.findIndex( ( other ) => other.id === photo.id ) + 1,
					onToggle: () => togglePhoto( photo ),
				} ) )
			),

			result && result.pages > 1 && el( 'div', { className: 'flickrembedpro-picker-pages' },
				el( Button, { variant: 'tertiary', disabled: isLoading || page <= 1, onClick: () => changePage( page - 1 ) }, __( 'Previous', 'embed-pro-flickr' ) ),
				el( 'span', null,
					/* translators: 1: page number, 2: number of pages, 3: number of photos */
					sprintf( __( 'Page %1$d of %2$d (%3$d photos)', 'embed-pro-flickr' ), page, result.pages, result.total )
				),
				el( Button, { variant: 'tertiary', disabled: isLoading || page >= result.pages, onClick: () => changePage( page + 1 ) }, __( 'Next', 'embed-pro-flickr' ) )
			),

			el( 'p', { className: 'flickrembedpro-picker-notice' }, 'This product uses the Flickr API but is not endorsed or certified by SmugMug, Inc.' ),

			el( 'div', { className: 'flickrembedpro-picker-actions' },
				el( 'span', { 'aria-live': 'polite' },
					/* translators: %d: number of chosen photos */
					sprintf( _n( '%d photo chosen', '%d photos chosen', chosen.length, 'embed-pro-flickr' ), chosen.length )
				),
				chosen.length > 0 && el( Button, { variant: 'tertiary', onClick: () => setChosen( [] ) }, __( 'Clear', 'embed-pro-flickr' ) ),
				el( Button, { variant: 'secondary', onClick: onClose }, __( 'Cancel', 'embed-pro-flickr' ) ),
				el( Button, { variant: 'primary', disabled: ! chosen.length, onClick: () => onInsert( chosen ) }, __( 'Insert', 'embed-pro-flickr' ) )
			)
		);
	}

	/* The block. The window opens by itself when the block has just been added, which is when it is selected */
	function Edit( { clientId } ) {
		const blockProps = wp.blockEditor.useBlockProps();
		const { replaceBlocks, removeBlock } = wp.data.useDispatch( 'core/block-editor' );
		const [ isOpen, setIsOpen ] = useState( false );

		// The editor first moves the keyboard focus into the new block. Opening the window just after gives the focus
		// to the window, so that the Escape and Tab keys work in it
		useEffect( () => {
			const timer = setTimeout( () => {
				if ( wp.data.select( 'core/block-editor' ).isBlockSelected( clientId ) ) {
					setIsOpen( true );
				}
			}, 50 );
			return () => clearTimeout( timer );
		}, [] );

		function insertPhotos( photos ) {
			// The same block as when the address of a photo is pasted in the editor, with the Flickr title as its caption
			replaceBlocks( clientId, photos.map( ( photo ) => wp.blocks.createBlock( 'core/embed', {
				url: photo.url,
				type: 'photo',
				providerNameSlug: 'flickr',
				responsive: true,
				// The author can see, change or remove it. Captions are HTML, so the characters & and < of a title are encoded
				// The class tells option [5] to leave the caption alone, so that a removed caption stays removed
				className: 'epf-own-caption',
				caption: wp.escapeHtml.escapeHTML( photo.title.trim() ),
			} ) ) );
		}

		return el( 'div', blockProps,
			el( Placeholder, {
				icon: 'images-alt2',
				label: __( 'Flickr photo picker', 'embed-pro-flickr' ),
				instructions: __( 'Browse your Flickr photos and albums, and insert one or several photos.', 'embed-pro-flickr' ),
			},
				el( Button, { variant: 'primary', onClick: () => setIsOpen( true ) }, __( 'Choose photos', 'embed-pro-flickr' ) )
			),
			isOpen && el( PickerWindow, {
				onInsert: insertPhotos,
				onClose: () => removeBlock( clientId ),
			} )
		);
	}

	// The title, the icon and the other details are in block.json. Without a "save" function, nothing is shown to visitors
	wp.blocks.registerBlockType( 'embed-pro-flickr/picker', { edit: Edit } );
} )( window.wp );
