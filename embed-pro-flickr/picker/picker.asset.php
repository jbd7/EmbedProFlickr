<?php
// Read by WordPress with block.json: the scripts that picker.js needs, and its version.
// The version is the date of the file, so that browsers fetch it again each time it changes.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'dependencies' => array( 'wp-api-fetch', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-data', 'wp-element', 'wp-escape-html', 'wp-i18n', 'wp-url' ),
	'version'      => (string) filemtime( __DIR__ . '/picker.js' ),
);
