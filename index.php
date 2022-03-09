<?php
/**
 * Plugin Name: Image Gallery
 * Description: Create and display photo gallery/photo album
 * Version: 1.0.1
 * Author: bPlugins LLC
 * Author URI: http://bplugins.com
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.txt
 * Text Domain: image-gallery
 */

// ABS PATH
if ( !defined( 'ABSPATH' ) ) { exit; }

// Constant
define( 'BIGB_PLUGIN_VERSION', 'localhost' === $_SERVER['HTTP_HOST'] ? time() : '1.0.1' );
define( 'BIGB_ASSETS_DIR', plugin_dir_url( __FILE__ ) . 'assets/' );

// Generate Styles
class BIGBStyleGenerator {
	public static $styles = [];
	public static function addStyle( $selector, $styles ){
		if( array_key_exists( $selector, self::$styles ) ){
			self::$styles[$selector] = wp_parse_args( self::$styles[$selector], $styles );
		}else { self::$styles[$selector] = $styles; }
	}
	public static function renderStyle(){
		$output = '';
		foreach( self::$styles as $selector => $style ){
			$new = '';
			foreach( $style as $property => $value ){
				if( $value == '' ){ $new .= $property; }else { $new .= " $property: $value;"; }
			}
			$output .= "$selector { $new }";
		}
		return $output;
	}
}

// Image Gallery
class BIGBImageGallery{
	function __construct(){
		add_action( 'init', [$this, 'onInit'] );
	}

	function onInit() {
		wp_register_style( 'bigb-image-gallery-editor-style', plugins_url( 'dist/editor.css', __FILE__ ), [ 'wp-edit-blocks' ], BIGB_PLUGIN_VERSION ); // Backend Style
		wp_register_style( 'bigb-image-gallery-style', plugins_url( 'dist/style.css', __FILE__ ), [ 'wp-editor' ], BIGB_PLUGIN_VERSION ); // Both Style

		register_block_type( __DIR__, [
			'editor_style'		=> 'bigb-image-gallery-editor-style',
			'style'				=> 'bigb-image-gallery-style',
			'render_callback'	=> [$this, 'render']
		] ); // Register Block

		wp_set_script_translations( 'bigb-image-gallery-editor-script', 'image-gallery', plugin_dir_path( __FILE__ ) . 'languages' ); // Translate
	}

	function render( $attributes ){
		extract( $attributes );

		$imageGalleryStyle = new BIGBStyleGenerator(); // Generate Styles
		$imageGalleryStyle::addStyle( "#bigbImageGallery-$cId .bigbImageGallery .galleryItems", [
			'grid-gap' => "$rowGap $columnGap"
		] );
		$imageGalleryStyle::addStyle( "#bigbImageGallery-$cId .bigbImageGallery .galleryItem", [
			'height' => $itemHeight,
			$background['styles'] ?? 'background: linear-gradient(#ff5f6d, #ffc371)' => '',
			'box-shadow' => $shadow['styles'] ?? '0 4px 4px 0 #000a1459'
		] );
		$imageGalleryStyle::addStyle( "#bigbImageGallery-$cId .bigbImageGallery .galleryItem:hover", [
			'box-shadow' => $hoverShadow['styles'] ?? '0 12px 20px -12px #000a14cc'
		] );
		$imageGalleryStyle::addStyle( "#bigbImageGallery-$cId .bigbImageGallery .galleryHeader h3", [
			$titleTypo['styles'] ?? 'font-size: 48px;' => ''
		] );
		$imageGalleryStyle::addStyle( "#bigbImageGallery-$cId .bigbImageGallery .galleryHeader h5", [
			$subtitleTypo['styles'] ?? 'font-size: 20px;' => ''
		] );

		ob_start(); ?>
		<div class='wp-block-bigb-image-gallery align<?php echo esc_attr( $align ); ?>' id='bigbImageGallery-<?php echo esc_attr( $cId ) ?>' data-gallery='<?php echo wp_json_encode( [ 'gallery' => $gallery, 'slideSpeed' => $slideSpeed, 'columns' => $columns ] ); ?>'>
			<style>
				<?php echo !empty( $titleTypo['googleFontLink'] ) ? "@import url(". esc_url( $titleTypo['googleFontLink'] ) .");" : ''; ?>
				<?php echo !empty( $subtitleTypo['googleFontLink'] ) ? "@import url(". esc_url( $subtitleTypo['googleFontLink'] ) .");" : ''; ?>
				<?php echo wp_kses( $imageGalleryStyle::renderStyle(), [] ); ?>

				<?php foreach ( $gallery as $index => $item ) {
					extract( $item );
					$galleryItemHeader = "#bigbImageGallery-$cId .bigbImageGallery #galleryItem-$index .galleryHeader";
					$galleryItemFooter = "#bigbImageGallery-$cId .bigbImageGallery #galleryItem-$index .galleryFooter";

					$itemColor = $colors['color'];
					$itemBG = 'gradient' === $colors['bgType'] ? $colors['gradient'] : $colors['bg'];
					$itemBtnColor = $btnColors['color'];
					$itemBtnBG = 'gradient' === $btnColors['bgType'] ? $btnColors['gradient'] : $btnColors['bg'];

					$galleryItemStyle = "\n$galleryItemHeader::before, $galleryItemFooter::before{ background: $itemBG; }
					$galleryItemHeader h3, $galleryItemHeader h5{ color: $itemColor; }
					$galleryItemHeader .btnClose{ color: $itemBtnColor; background: $itemBtnBG; }
					$galleryItemFooter nav.controls .control{ background: $itemBtnBG; }
					$galleryItemFooter nav.controls .controlDot{ background: $itemBtnBG; }
					$galleryItemFooter nav.controls .controlDot::after{ background-color: $itemBtnColor; }
					$galleryItemFooter nav.controls .controlArrow{ color: $itemBtnColor; }\n";
					echo wp_kses( $galleryItemStyle, [] );
				} ?>
			</style>

			<div class='bigbImageGallery'></div> <!-- Image Gallery -->
		</div>

		<?php $imageGalleryStyle::$styles = []; // Empty styles
		return ob_get_clean();
	} // Render
}
new BIGBImageGallery;