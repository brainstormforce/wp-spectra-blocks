/**
 * Post No Results Block - Edit Component
 *
 * Renders a customizable no results message when the parent Post block query
 * returns no posts.
 *
 * @since x.x.x
 */

/**
 * WordPress dependencies
 */
import { useInnerBlocksProps, useBlockProps } from '@wordpress/block-editor';

/**
 * Internal dependencies
 */
import RenderBlockPreview from '@spectra-components/render-block-preview';
import { innerBlockTemplateProps } from '@spectra-helpers/inner-block-template';
import TEMPLATE from './template';

/**
 * Edit component for the Post No Results block.
 *
 * @param {Object} props Component props.
 * @return {Element} The edit component.
 */
const Edit = ( props ) => {
	const { attributes } = props;
	const { isPreview } = attributes;

	const blockProps = useBlockProps();
	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		...innerBlockTemplateProps( TEMPLATE ),
	} );

	if ( isPreview ) {
		return <RenderBlockPreview blockName="no-results" childPath="post-children" />;
	}

	return <div { ...innerBlocksProps } />;
};

export default Edit;
