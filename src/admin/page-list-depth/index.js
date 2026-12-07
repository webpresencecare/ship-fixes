/**
 * Levels in the Page List block (fix `page_list_depth`), in the block editor: the `depth` attribute of
 * WordPress's Page List block and a "Levels to display" control in its sidebar, below WordPress's own settings.
 * 0, the default, shows every level, as WordPress does. The limit applies on the site (`Page_List_Depth`); the
 * editor's own list of pages is drawn by WordPress in the browser and keeps showing every level.
 */
import { InspectorControls } from '@wordpress/block-editor';
// The settings panel of WordPress's own blocks, Page List's included (no stable name yet).
/* eslint-disable @wordpress/no-unsafe-wp-apis */
import {
	RangeControl,
	__experimentalToolsPanel as ToolsPanel,
	__experimentalToolsPanelItem as ToolsPanelItem,
} from '@wordpress/components';
/* eslint-enable @wordpress/no-unsafe-wp-apis */
import { createHigherOrderComponent } from '@wordpress/compose';
import { addFilter } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';

const BLOCK = 'core/page-list';
const MAX = 10;

addFilter(
	'blocks.registerBlockType',
	'ship-fixes/page-list-depth/attribute',
	( settings, name ) =>
		BLOCK !== name
			? settings
			: {
					...settings,
					attributes: {
						...settings.attributes,
						depth: { type: 'number', default: 0 },
					},
				}
);

const withDepth = createHigherOrderComponent(
	( BlockEdit ) => ( props ) => {
		if ( BLOCK !== props.name ) {
			return <BlockEdit { ...props } />;
		}
		const depth = props.attributes.depth ?? 0;
		const setDepth = ( value ) =>
			props.setAttributes( { depth: value ?? 0 } );
		return (
			<>
				<BlockEdit { ...props } />
				<InspectorControls>
					<ToolsPanel
						label={ __( 'Levels', 'ship-fixes' ) }
						resetAll={ () => setDepth( 0 ) }
					>
						<ToolsPanelItem
							label={ __( 'Levels to display', 'ship-fixes' ) }
							hasValue={ () => depth > 0 }
							onDeselect={ () => setDepth( 0 ) }
							isShownByDefault
						>
							<RangeControl
								__next40pxDefaultSize
								label={ __(
									'Levels to display',
									'ship-fixes'
								) }
								help={ __(
									'How many levels of subpages the list shows below its parent page, on the site. 0 shows them all.',
									'ship-fixes'
								) }
								value={ depth }
								onChange={ setDepth }
								min={ 0 }
								max={ MAX }
							/>
						</ToolsPanelItem>
					</ToolsPanel>
				</InspectorControls>
			</>
		);
	},
	'withShipFixesPageListDepth'
);

addFilter(
	'editor.BlockEdit',
	'ship-fixes/page-list-depth/control',
	withDepth
);
