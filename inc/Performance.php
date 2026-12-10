<?php
/** Performance adaptations for public pages and previously saved FSE blocks. */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class FS_LMS_Theme_Performance {

	public function register(): void {
		add_filter( 'render_block', array( $this, 'responsive_images' ), 20 );
		add_filter( 'render_block_core/html', array( $this, 'delay_map' ), 20 );
		add_filter( 'wp_preload_resources', array( $this, 'preload_fonts' ) );
	}

	/** Keep the complete style bundle on shop, unknown and editor routes. */
	public static function is_public_content_without_shop(): bool {
		if ( is_admin() || ! class_exists( \Inc\Core\Assets\PublicContentAssets::class ) ) {
			return false;
		}
		$assets = new \Inc\Core\Assets\PublicContentAssets();
		$html   = $assets->renderedContent();
		if ( null === $html ) {
			$section = get_query_var( 'fs_subject_section' );
			$html = is_string( $section ) && '' !== $section ? $section : null;
		}
		if ( null === $html || $assets->isPrivateRoute() || $assets->needsWooCommerce( $html ) ) {
			return false;
		}
		// A customized header/footer may add a WooCommerce block or shortcode.
		foreach ( array( 'header', 'footer' ) as $part ) {
			$template = get_block_template( get_stylesheet() . '//' . $part, 'wp_template_part' );
			if ( $template && $assets->needsWooCommerce( $template->content ) ) {
				return false;
			}
		}
		return true;
	}

	/** Preload only the body font subsets confirmed in the PageSpeed CLS audit. */
	public function preload_fonts( array $resources ): array {
		if ( ! wp_style_is( 'fs-lms-theme-fonts', 'enqueued' ) || ! self::is_public_content_without_shop() ) {
			return $resources;
		}
		foreach ( array( 'cyrillic', 'latin' ) as $subset ) {
			$file = 'assets/fonts/ubuntu-400-' . $subset . '.woff2';
			if ( is_file( get_theme_file_path( $file ) ) ) {
				$resources[] = array(
					'href'        => get_theme_file_uri( $file ),
					'as'          => 'font',
					'type'        => 'font/woff2',
					'crossorigin' => 'anonymous',
				);
			}
		}
		return $resources;
	}

	/** Only rewrite theme-owned static files; WordPress/TheDock handle uploads. */
	public function responsive_images( string $html ): string {
		if ( ! class_exists( 'WP_HTML_Tag_Processor' ) || ! str_contains( $html, '/img/' ) ) {
			return $html;
		}
		$tag = new WP_HTML_Tag_Processor( $html );
		$base = trailingslashit( (string) wp_parse_url( get_theme_file_uri( 'img' ), PHP_URL_PATH ) );

		while ( $tag->next_tag( 'IMG' ) ) {
			$src = $tag->get_attribute( 'src' );
			if ( ! is_string( $src ) || $tag->get_attribute( 'srcset' ) ) {
				continue;
			}
			$path = (string) wp_parse_url( $src, PHP_URL_PATH );
			if ( ! str_starts_with( $path, $base ) ) {
				continue;
			}
			$name = pathinfo( substr( $path, strlen( $base ) ), PATHINFO_FILENAME );
			$ext = 'png';
			if ( 'logo-header' === $name ) {
				$widths = array( 240, 480 );
				$sizes = '(max-width: 400px) 110px, (max-width: 600px) 138px, 220px';
			} elseif ( 'logo-footer' === $name ) {
				$widths = array( 240, 480 );
				$sizes = '200px';
			} elseif ( in_array( $name, array( 'max-messenger-sign-logo', 'vk-logo', 'yandex-maps-logo', '2gis-icon-logo' ), true ) ) {
				$widths = array( 48, 96 );
				$sizes = '44px';
			} elseif ( 'photo' === $name ) {
				$widths = array( 640, 1280 );
				$ext = 'avif';
				$sizes = '(max-width: 960px) 75vw, 600px';
			} elseif ( preg_match( '/^(dir|shop|courses)-(ege|oge|py|robo)$/D', $name ) ) {
				$widths = array( 480, 960 );
				$ext = 'avif';
				// Cards are one column on phones, two on tablets, four on desktop.
				$sizes = str_starts_with( $name, 'dir-' )
					? '(max-width: 767px) 100vw, (max-width: 1279px) 50vw, 300px'
					: '(max-width: 960px) 100vw, 600px';
			} else {
				continue;
			}

			$small = "img/{$name}-{$widths[0]}.{$ext}";
			$large = "img/{$name}-{$widths[1]}.{$ext}";
			if ( ! is_file( get_theme_file_path( $small ) ) || ! is_file( get_theme_file_path( $large ) ) ) {
				continue;
			}
			$dimensions = wp_getimagesize( get_theme_file_path( $small ) );
			if ( ! $dimensions ) {
				continue;
			}
			$small_url = get_theme_file_uri( $small );
			$large_url = get_theme_file_uri( $large );
			$tag->set_attribute( 'src', $small_url );
			$tag->set_attribute( 'srcset', "$small_url {$widths[0]}w, $large_url {$widths[1]}w" );
			$tag->set_attribute( 'sizes', $sizes );
			$tag->set_attribute( 'width', (string) $dimensions[0] );
			$tag->set_attribute( 'height', (string) $dimensions[1] );
			$tag->set_attribute( 'decoding', 'async' );
			if ( 'logo-header' === $name ) {
				$tag->set_attribute( 'loading', 'eager' );
			} elseif ( 'logo-footer' === $name ) {
				$tag->set_attribute( 'loading', 'lazy' );
			}
		}
		return $tag->get_updated_html();
	}

	/** Native iframe lazy loading starts well before the footer is visible. */
	public function delay_map( string $html ): string {
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! class_exists( 'WP_HTML_Tag_Processor' ) || ! is_file( get_theme_file_path( 'assets/js/theme.min.js' ) ) || ! str_contains( $html, 'yandex.ru/map-widget/v1/' ) ) {
			return $html;
		}
		$tag = new WP_HTML_Tag_Processor( $html );
		if ( ! $tag->next_tag( array( 'tag_name' => 'IFRAME', 'class_name' => 'fs-aspect-16-9' ) ) ) {
			return $html;
		}
		$src = $tag->get_attribute( 'src' );
		if ( ! is_string( $src ) || ! str_starts_with( $src, 'https://yandex.ru/map-widget/v1/' ) ) {
			return $html;
		}
		$tag->set_attribute( 'data-fs-map-src', $src );
		$tag->remove_attribute( 'src' );
		return $tag->get_updated_html() . '<noscript><a href="' . esc_url( $src ) . '">Открыть карту</a></noscript>';
	}
}

( new FS_LMS_Theme_Performance() )->register();
