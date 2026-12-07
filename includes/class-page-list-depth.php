<?php
/**
 * Page List levels (fix `page_list_depth`): a "Levels to display" setting on WordPress's Page List block
 * (`core/page-list`). 0, the default, shows every level, as WordPress does; 1 shows the pages right below the block's
 * parent page (or the top-level pages), 2 also their children, and so on.
 *
 * No HTML is read or changed: WordPress's render callback for the block is wrapped, and while it runs for a block with
 * a limit the pages it asks for (`get_pages`) lose those deeper than the limit below the block's parent page, so
 * WordPress's own markup (submenus, `has-child`, toggles) stays as WordPress writes it. Wrapping the callback covers
 * every place the block renders, inside Navigation and Submenu blocks too (they render their inner blocks without
 * `render_block_data`). Editor: `src/admin/page-list-depth` (the attribute and a control in the block's sidebar).
 *
 * @package Ship\Fixes
 */

declare( strict_types=1 );

namespace Ship\Fixes;

use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Levels of the Page List block.
 */
final class Page_List_Depth {

	/** The block. */
	public const BLOCK = 'core/page-list';

	/** The block attribute (declared in the editor; WordPress passes undeclared attributes to the render callback). */
	public const ATTRIBUTE = 'depth';

	/** The editor control's highest value. */
	public const MAX = 10;

	/**
	 * The limit for the Page List block rendering now: [ levels, parent page ID ], or null.
	 *
	 * @var array{int, int}|null
	 */
	private static ?array $current = null;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_filter( 'register_block_type_args', array( __CLASS__, 'wrap' ), 10, 2 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor' ) );
	}

	/**
	 * Wraps WordPress's render callback of the Page List block (register_block_type_args filter).
	 *
	 * @param mixed  $args The block's arguments.
	 * @param string $name The block's name.
	 * @return mixed
	 */
	public static function wrap( mixed $args, string $name ): mixed {
		if ( self::BLOCK !== $name || ! is_array( $args ) || ! isset( $args['render_callback'] ) || ! is_callable( $args['render_callback'] ) ) {
			return $args;
		}
		$render                  = $args['render_callback'];
		$args['render_callback'] = static fn ( mixed $attributes, mixed $content, mixed $block ): mixed => self::render( $render, $attributes, $content, $block );
		return $args;
	}

	/**
	 * Renders the block with WordPress's callback, its pages limited while it runs when the block has a limit.
	 *
	 * @param callable $render     WordPress's render callback.
	 * @param mixed    $attributes The block's attributes.
	 * @param mixed    $content    The block's content.
	 * @param mixed    $block      The block.
	 * @return mixed
	 */
	public static function render( callable $render, mixed $attributes, mixed $content, mixed $block ): mixed {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$levels     = self::levels( $attributes[ self::ATTRIBUTE ] ?? 0 );
		self::stop();
		if ( $levels > 0 ) {
			$top           = $attributes['parentPageID'] ?? 0;
			self::$current = array( $levels, is_scalar( $top ) ? (int) $top : 0 );
			add_filter( 'get_pages', array( __CLASS__, 'pages' ) );
		}
		try {
			return $render( $attributes, $content, $block );
		} finally {
			self::stop();
		}
	}

	/**
	 * Nothing is limited any more.
	 *
	 * @return void
	 */
	public static function stop(): void {
		self::$current = null;
		remove_filter( 'get_pages', array( __CLASS__, 'pages' ) );
	}

	/**
	 * The pages the Page List block asked for, without those deeper than its limit below its parent page (get_pages
	 * filter, only while such a block renders; once, as the block asks once).
	 *
	 * @param mixed $pages The pages.
	 * @return mixed
	 */
	public static function pages( mixed $pages ): mixed {
		$current = self::$current;
		self::stop();
		if ( null === $current || ! is_array( $pages ) ) {
			return $pages;
		}
		[ $levels, $parent ] = $current;
		$parents             = array();
		foreach ( $pages as $page ) {
			if ( $page instanceof WP_Post ) {
				$parents[ $page->ID ] = (int) $page->post_parent;
			}
		}
		return array_values(
			array_filter(
				$pages,
				static fn ( mixed $page ): bool => ! $page instanceof WP_Post || self::level( $page->ID, $parent, $parents ) <= $levels
			)
		);
	}

	/**
	 * How many levels below the parent page (0: the top) a page is: 1 for its children. 0 for pages outside the
	 * parent's pages, which the block does not show anyway.
	 *
	 * @param int             $page    The page.
	 * @param int             $top     The block's parent page, or 0.
	 * @param array<int, int> $parents Page ID => its parent's ID, for every page the block has.
	 * @return int
	 */
	public static function level( int $page, int $top, array $parents ): int {
		$level = 0;
		$seen  = array();
		while ( $page !== $top ) {
			// The top, a page the block does not have (private, a draft) or a loop: outside the parent's pages.
			if ( 0 === $page || isset( $seen[ $page ] ) || ! isset( $parents[ $page ] ) ) {
				return 0;
			}
			$seen[ $page ] = true;
			++$level;
			$page = $parents[ $page ];
		}
		return $level;
	}

	/**
	 * A saved number of levels as an integer from 0 to MAX.
	 *
	 * @param mixed $value The attribute.
	 * @return int
	 */
	public static function levels( mixed $value ): int {
		return is_numeric( $value ) ? max( 0, min( self::MAX, (int) $value ) ) : 0;
	}

	/**
	 * The control in the block editor.
	 *
	 * @return void
	 */
	public static function editor(): void {
		$asset = Admin::asset( 'page-list-depth' );
		wp_enqueue_script( 'ship-fixes-page-list-depth', plugins_url( 'build/admin/page-list-depth.js', SHIP_FIXES_FILE ), $asset['dependencies'], $asset['version'], array( 'in_footer' => true ) );
		wp_set_script_translations( 'ship-fixes-page-list-depth', 'ship-fixes', plugin_dir_path( SHIP_FIXES_FILE ) . 'languages' );
	}
}
