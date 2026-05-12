/**
 * Block Editor sidebar panel for AI Featured Image Generator.
 *
 * @license GPL-2.0-or-later
 */

import { __ } from '@wordpress/i18n';
import { registerPlugin } from '@wordpress/plugins';
import { PluginDocumentSettingPanel } from '@wordpress/edit-post';
import { useState } from '@wordpress/element';
import {
	Button,
	SelectControl,
	TextareaControl,
	Spinner,
	Notice,
} from '@wordpress/components';
import { useSelect, useDispatch } from '@wordpress/data';
import apiFetch from '@wordpress/api-fetch';

const { fiaiData } = window;

const STYLES = [
	{ label: __( 'Realistic', 'jharm-ai-featured-image' ), value: 'realistic' },
	{ label: __( 'Illustration', 'jharm-ai-featured-image' ), value: 'illustration' },
	{ label: __( 'Minimal', 'jharm-ai-featured-image' ), value: 'minimal' },
];

function FiaiPanel() {
	const defaultStyle = fiaiData?.defaultStyle ?? 'realistic';

	const [ style, setStyle ]               = useState( defaultStyle );
	const [ customPrompt, setCustomPrompt ] = useState( '' );
	const [ showPrompt, setShowPrompt ]     = useState( false );
	const [ loading, setLoading ]           = useState( false );
	const [ error, setError ]               = useState( '' );
	const [ generated, setGenerated ]       = useState( false );

	const postId = useSelect( ( select ) =>
		select( 'core/editor' ).getCurrentPostId()
	);

	const { editPost } = useDispatch( 'core/editor' );

	async function generate() {
		setLoading( true );
		setError( '' );

		try {
			const response = await apiFetch( {
				path:   '/fiai/v1/generate',
				method: 'POST',
				data:   {
					post_id:       postId,
					style,
					custom_prompt: customPrompt,
				},
			} );

			editPost( { featured_media: response.attachment_id } );
			setGenerated( true );
		} catch ( err ) {
			const message = err?.message ?? __( 'Generation failed. Please try again.', 'jharm-ai-featured-image' );
			setError( message );
		} finally {
			setLoading( false );
		}
	}

	return (
		<PluginDocumentSettingPanel
			name="fiai-panel"
			title={ __( 'AI Featured Image', 'jharm-ai-featured-image' ) }
			className="fiai-panel"
		>
			<SelectControl
				label={ __( 'Style', 'jharm-ai-featured-image' ) }
				value={ style }
				options={ STYLES }
				onChange={ setStyle }
				disabled={ loading }
			/>

			<Button
				variant="link"
				onClick={ () => setShowPrompt( ( v ) => ! v ) }
				style={ { marginBottom: '8px', fontSize: '12px' } }
			>
				{ showPrompt
					? __( '▲ Hide custom prompt', 'jharm-ai-featured-image' )
					: __( '▼ Custom prompt (optional)', 'jharm-ai-featured-image' ) }
			</Button>

			{ showPrompt && (
				<TextareaControl
					label={ __( 'Custom prompt', 'jharm-ai-featured-image' ) }
					value={ customPrompt }
					onChange={ setCustomPrompt }
					rows={ 3 }
					disabled={ loading }
					placeholder={ __( 'Leave empty to auto-generate from title & content.', 'jharm-ai-featured-image' ) }
				/>
			) }

			{ error && (
				<Notice status="error" isDismissible={ false } style={ { marginBottom: '8px' } }>
					{ error }
				</Notice>
			) }

			{ loading && <Spinner /> }

			{ ! loading && ! generated && (
				<Button variant="primary" onClick={ generate } style={ { width: '100%' } }>
					{ __( 'Generate Featured Image', 'jharm-ai-featured-image' ) }
				</Button>
			) }

			{ ! loading && generated && (
				<Button variant="secondary" onClick={ generate } style={ { width: '100%' } }>
					{ __( 'Regenerate', 'jharm-ai-featured-image' ) }
				</Button>
			) }
		</PluginDocumentSettingPanel>
	);
}

registerPlugin( 'jharm-ai-featured-image', { render: FiaiPanel } );
