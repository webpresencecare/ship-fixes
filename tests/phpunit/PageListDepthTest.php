<?php
/**
 * Levels in the Page List block: WordPress's render callback wrapped only where the fix is on, the pages limited only
 * while a block with a limit renders (standalone or in a Navigation block), WordPress's markup otherwise unchanged.
 *
 * @package Ship\Fixes
 */

use Ship\Fixes\Fixes;
use Ship\Fixes\Page_List_Depth;

/**
 * @covers \Ship\Fixes\Page_List_Depth
 */
class PageListDepthTest extends Ship_Fixes_TestCase {

	/**
	 * Pages by title: Alpha > Alpha one > Alpha one deep > Alpha one deeper; Alpha > Alpha two; Beta.
	 *
	 * @var array<string, int>
	 */
	private array $pages = array();

	public function set_up(): void {
		parent::set_up();
		$page                            = fn ( string $title, int $above = 0, int $order = 0 ): int => self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_title'  => $title,
				'post_parent' => $above,
				'menu_order'  => $order,
			)
		);
		$this->pages['Alpha']            = $page( 'Alpha', 0, 1 );
		$this->pages['Alpha one']        = $page( 'Alpha one', $this->pages['Alpha'], 1 );
		$this->pages['Alpha one deep']   = $page( 'Alpha one deep', $this->pages['Alpha one'] );
		$this->pages['Alpha one deeper'] = $page( 'Alpha one deeper', $this->pages['Alpha one deep'] );
		$this->pages['Alpha two']        = $page( 'Alpha two', $this->pages['Alpha'], 2 );
		$this->pages['Beta']             = $page( 'Beta', 0, 2 );
		Page_List_Depth::init();
		$this->register_page_list();
	}

	public function tear_down(): void {
		remove_filter( 'register_block_type_args', array( Page_List_Depth::class, 'wrap' ) );
		remove_action( 'enqueue_block_editor_assets', array( Page_List_Depth::class, 'editor' ) );
		Page_List_Depth::stop();
		$this->register_page_list();
		parent::tear_down();
	}

	/**
	 * Registers WordPress's Page List block again, so the filters of the moment apply to it.
	 *
	 * @return void
	 */
	private function register_page_list(): void {
		$registry = WP_Block_Type_Registry::get_instance();
		if ( $registry->is_registered( Page_List_Depth::BLOCK ) ) {
			$registry->unregister( Page_List_Depth::BLOCK );
		}
		register_block_core_page_list();
	}

	/**
	 * The titles of the pages a list shows, in order, and how many lists it has (submenus included).
	 *
	 * @param string $html The rendered blocks.
	 * @return array{titles: string[], lists: int}
	 */
	private function shown( string $html ): array {
		$titles    = array();
		$lists     = 0;
		$processor = new WP_HTML_Tag_Processor( $html );
		while ( $processor->next_tag() ) {
			if ( 'UL' === $processor->get_tag() ) {
				++$lists;
			}
			if ( 'A' === $processor->get_tag() && $processor->has_class( 'wp-block-pages-list__item__link' ) ) {
				$titles[] = array_search( url_to_postid( (string) $processor->get_attribute( 'href' ) ), $this->pages, true );
			}
		}
		return array(
			'titles' => $titles,
			'lists'  => $lists,
		);
	}

	/**
	 * Renders a Page List block.
	 *
	 * @param array<string, int> $attrs The block's attributes.
	 * @return string
	 */
	private function page_list( array $attrs = array() ): string {
		return do_blocks(
			serialize_block(
				array(
					'blockName'    => Page_List_Depth::BLOCK,
					'attrs'        => $attrs,
					'innerBlocks'  => array(),
					'innerHTML'    => '',
					'innerContent' => array(),
				)
			)
		);
	}

	public function test_off_by_default_and_listed(): void {
		$this->assertFalse( Fixes::FIXES['page_list_depth']['default'] );
		$this->assertContains( 'page_list_depth', array_column( Fixes::texts(), 'id' ) );
	}

	public function test_the_render_callback_is_wrapped_only_with_the_fix(): void {
		remove_filter( 'register_block_type_args', array( Page_List_Depth::class, 'wrap' ) );
		$this->register_page_list();
		$this->assertSame( 'render_block_core_page_list', WP_Block_Type_Registry::get_instance()->get_registered( Page_List_Depth::BLOCK )->render_callback, 'Without the fix.' );
		$this->assertSame( 6, count( $this->shown( $this->page_list( array( 'depth' => 1 ) ) )['titles'] ), 'Without the fix, no limit.' );

		Page_List_Depth::init();
		$this->register_page_list();
		$this->assertInstanceOf( Closure::class, WP_Block_Type_Registry::get_instance()->get_registered( Page_List_Depth::BLOCK )->render_callback );
		$this->assertSame( array( 'render_callback' => 'x' ), Page_List_Depth::wrap( array( 'render_callback' => 'x' ), 'core/paragraph' ), 'Other blocks unchanged.' );
	}

	public function test_inside_a_navigation_block(): void {
		$html = do_blocks( '<!-- wp:navigation --><!-- wp:page-list {"depth":1} /--><!-- /wp:navigation -->' );
		$this->assertSame( array( 'Alpha', 'Beta' ), $this->shown( $html )['titles'] );
		$this->assertFalse( has_filter( 'get_pages', array( Page_List_Depth::class, 'pages' ) ) );
	}

	public function test_no_limit_is_wordpress_own_list(): void {
		$expected = $this->page_list();
		$this->assertSame( $expected, $this->page_list( array( 'depth' => 0 ) ) );
		$this->assertSame( array( 'Alpha', 'Alpha one', 'Alpha one deep', 'Alpha one deeper', 'Alpha two', 'Beta' ), $this->shown( $expected )['titles'] );
	}

	public function test_one_and_two_levels_from_the_top(): void {
		$this->assertSame(
			array(
				'titles' => array( 'Alpha', 'Beta' ),
				'lists'  => 1,
			),
			$this->shown( $this->page_list( array( 'depth' => 1 ) ) )
		);
		$two = $this->page_list( array( 'depth' => 2 ) );
		$this->assertSame(
			array(
				'titles' => array( 'Alpha', 'Alpha one', 'Alpha two', 'Beta' ),
				'lists'  => 2,
			),
			$this->shown( $two )
		);
		$this->assertStringContainsString( 'has-child', $two, "WordPress's own submenu markup." );
	}

	public function test_levels_below_a_parent_page(): void {
		$parent = $this->pages['Alpha'];
		$this->assertSame(
			array( 'Alpha one', 'Alpha two' ),
			$this->shown(
				$this->page_list(
					array(
						'parentPageID' => $parent,
						'depth'        => 1,
					)
				)
			)['titles']
		);
		$this->assertSame(
			array( 'Alpha one', 'Alpha one deep', 'Alpha two' ),
			$this->shown(
				$this->page_list(
					array(
						'parentPageID' => $parent,
						'depth'        => 2,
					)
				)
			)['titles']
		);
		$this->assertSame( array( 'Alpha one', 'Alpha one deep', 'Alpha one deeper', 'Alpha two' ), $this->shown( $this->page_list( array( 'parentPageID' => $parent ) ) )['titles'] );
	}

	public function test_other_lists_on_the_page_are_not_limited(): void {
		$html = do_blocks(
			serialize_block(
				array(
					'blockName'    => Page_List_Depth::BLOCK,
					'attrs'        => array( 'depth' => 1 ),
					'innerBlocks'  => array(),
					'innerHTML'    => '',
					'innerContent' => array(),
				)
			)
			. '<!-- wp:paragraph --><p>Between</p><!-- /wp:paragraph -->'
			. serialize_block(
				array(
					'blockName'    => Page_List_Depth::BLOCK,
					'attrs'        => array(),
					'innerBlocks'  => array(),
					'innerHTML'    => '',
					'innerContent' => array(),
				)
			)
		);
		$this->assertSame( array( 'Alpha', 'Beta', 'Alpha', 'Alpha one', 'Alpha one deep', 'Alpha one deeper', 'Alpha two', 'Beta' ), $this->shown( $html )['titles'] );
	}

	public function test_nothing_is_limited_after_the_block(): void {
		$this->page_list( array( 'depth' => 1 ) );
		$this->assertFalse( has_filter( 'get_pages', array( Page_List_Depth::class, 'pages' ) ) );
		$this->assertCount( 6, get_pages(), 'get_pages() elsewhere sees every page.' );

		// A block that renders nothing (no pages under its parent) leaves nothing behind either.
		$this->page_list(
			array(
				'parentPageID' => $this->pages['Beta'],
				'depth'        => 1,
			)
		);
		$this->assertFalse( has_filter( 'get_pages', array( Page_List_Depth::class, 'pages' ) ) );
	}

	public function test_saved_values_are_kept_in_range(): void {
		$this->assertSame( 0, Page_List_Depth::levels( 'x' ) );
		$this->assertSame( 0, Page_List_Depth::levels( -3 ) );
		$this->assertSame( 2, Page_List_Depth::levels( '2' ) );
		$this->assertSame( Page_List_Depth::MAX, Page_List_Depth::levels( 99 ) );
	}

	public function test_level_of_pages_outside_the_parent_or_in_a_loop(): void {
		$parents = array(
			10 => 0,
			11 => 10,
			20 => 21,
			21 => 20,
			30 => 99,
		);
		$this->assertSame( 1, Page_List_Depth::level( 10, 0, $parents ) );
		$this->assertSame( 2, Page_List_Depth::level( 11, 0, $parents ) );
		$this->assertSame( 1, Page_List_Depth::level( 11, 10, $parents ) );
		$this->assertSame( 0, Page_List_Depth::level( 10, 11, $parents ), 'Outside the parent page.' );
		$this->assertSame( 0, Page_List_Depth::level( 20, 0, $parents ), 'A loop ends.' );
		$this->assertSame( 0, Page_List_Depth::level( 30, 0, $parents ), 'A parent the block does not have.' );
	}
}
