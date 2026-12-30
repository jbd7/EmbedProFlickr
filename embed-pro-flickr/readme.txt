=== Embed Pro Flickr ===
Contributors: jbd7
Tags: flickr, embed, oembed, responsive, srcset
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.3
Stable tag: 1.1
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html
Donate link: https://www.buymeacoffee.com/jbd7

Embed Pro Flickr helps you customize Flickr photos embedded in your WordPress site, improving user experience, performance and SEO.

== Description ==

Embed Pro Flickr is a WordPress plugin designed to help you customize the Flickr images embedded on your website, especially when working with the Flickr Embed block inside the Gutenberg editor.
It also takes cares of Flickr images embedded manually, especially before WordPress 5.0, ensuring consistency in the visitor experience, and without modifying the database.

It is aimed at Flickr photographers who are also WordPress bloggers, and particularly to those who have been using this combo over the years and seen breaking changes. 

Expected impact:

*  Faster page load: visitors are only served the smallest image size necessary for their screen  
*  More visually appealing: higher resolution images are made available to the browser, for example to visitors with Retina screens, thanks to the image sizes already processed by Flickr 
*  Ensures visual consistency between images embedded manually from Flickr, images embedded using the Caption shortcode and images embedded using the Flickr Embed block
*  Increased SEO by automatically using Flickr metadata to set titles and captions


Plugin features:

*  Systematically add classes to Flickr Embed blocks
*  Customize what happens when clicking on an image embedded with the Flickr Embed block 
*  Assign the Flickr photo title to the <img> tag
*  Make the Flickr photo page URL open in a new window
*  Automatically add a caption with the Flickr image title, and optionally hyperlink it
*  Make Flickr images responsive with `srcset` and `sizes` attributes, just like native WordPress images, improving the website loading time while serving better images to visitors. 
*  Replace the hyperlinked Flickr page with the JPG image
*  Wrap lone `<img>` tags inside `<figure>` tags
*  Make Flickr photos as wide as your text, in new and old posts, whatever the theme
*  Responsify caption shortcodes with fixed width, used in older version of WordPress
*  Browse your Flickr photos and albums in the block editor, and insert one or several photos (WordPress 6.3 or later)


Plugin characteristics:

*  Does NOT create new image sizes
*  Does NOT modify your posts. Besides its settings, it only saves, for up to a month, whether Flickr has the 1024px version of a photo and the id of your Flickr account (transients). For debugging purposes, it can refresh the cached oEmbed meta_keys in `wp_postmeta`, which WordPress usually keeps without limit
*  Lightweight (two PHP files, and no file to load for your visitors)
*  Has no visible component on the front end
*  Does not increase the site response time, provided a caching plugin is used



== Installation ==

1. Install from your WordPress site by adding a new plugin, search for Embed Pro Flickr

or

1. Upload the file Embed-Pro-Flickr.zip into the '/wp-content/plugins/' folder of your WordPress installation
1. Unzip the plugin to create the Embed Pro Flickr folder
1. Activate the plugin through the 'Plugins' menu in WordPress


== Configuration ==

To configure plugin, go to 'Settings' -> 'Embed Pro Flickr' from the WordPress dashboard

To use the photo picker, enter your Flickr account in option [11] and your Flickr API key in option [12]. Then add the block "Flickr photo picker" to a post, for example by typing `/flickr`. The photos become ordinary Flickr Embed blocks, which stay in your posts if you remove the plugin.


== External services ==

This plugin works with photos hosted on Flickr.

*  When WordPress displays a Flickr Embed block, WordPress itself asks Flickr for the photo, with or without this plugin.
*  If option [2] is set to link to the 1024px version, your server also asks Flickr (live.staticflickr.com) whether that version of the photo exists. Only the address of the photo is sent, and the answer is kept for up to a month.
*  If you use the photo picker, your server asks the Flickr API (api.flickr.com) for your albums and photos while the picker is open, and for the name of your account in the settings page. It sends your API key, your Flickr account and what you search for. Your browser loads the previews from Flickr (live.staticflickr.com). Nothing is asked before you fill in options [11] and [12].
*  Visitors' browsers load the photos directly from Flickr, which receives their IP address and browser details, as with any embedded photo.

[Flickr terms of use](https://www.flickr.com/help/terms), [Flickr privacy policy](https://www.flickr.com/help/privacy)


== Screenshots ==

1. Example of visible changes when using Embed Pro Flickr
2. Example of an image HTML code, with srcset multiple sizes, after when using the Responsify Flickr feature 
3. Plugin settings page


== Changelog ==

= Unreleased =
* New: Flickr photo picker, a block to browse your public Flickr photos and albums and insert one or several photos, with their Flickr title as a caption that you can edit or remove
* Option [5] skips blocks with the class `epf-own-caption`, which the photo picker adds, so that a photo can have no caption
* New options [11] and [12]: your Flickr account and API key, for the photo picker
* Changed: the CSS classes and `data-` attributes of this plugin now contain `epf` instead of `fep`. If your custom CSS uses `fep-caption`, `fep-responsified`, `img-fep-legacy`, `wp-caption-fep-legacy` or `wp-caption-text-fep-legacy`, replace `fep` with `epf` in it
* New option [8]: Flickr photos as wide as the text, with a choice for upright photos. Off by default
* Fixed upright photos looking soft with option [6]: their widths in `srcset` were too large, so browsers chose a file that was too small
* Fixed old photos shown 1500px high with option [6] in block themes, when options [51] or [52] had removed their height

= 1.1 (20261227) =
* Tested with WordPress 7.2
* Fixed text and photos disappearing from old posts with option [51], when a paragraph had a photo and text, or several photos
* Fixed empty captions with option [5] when the photo title contains "&"
* Fixed an `<?xml ...>` tag left in the content of posts
* Fixed PHP 8 warnings
* Option [2]: the link to the 1024px version is only used if Flickr has it, and Flickr is no longer asked at each page view
* Options [7] and [53]: also work when the value is entered as `sizes="..."`
* Option [91]: debug messages no longer appear inside the content or on admin pages
* Security: settings are sanitized when saved, and the plugin file can't be opened directly
* Clearer settings page, also on phones, which says who each option is for, with corrected explanations on how Flickr Embed blocks work

= 1.0 (20230401) = 
* Initial release, tested with WordPress 6.2
