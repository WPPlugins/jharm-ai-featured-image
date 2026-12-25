/**
 * AI Featured Image panel for the WordPress post editor.
 *
 * @license GPL-2.0-or-later
 */
( function ( wp ) {
	'use strict';

	const { createElement: el, useState } = wp.element;
	const { Button, TextareaControl, Spinner, Notice } = wp.components;
	const { useSelect, useDispatch } = wp.data;
	const { __, sprintf } = wp.i18n;

	// WordPress 6.6 moved the document panel from editPost to editor.
	const DocumentPanel = wp.editor?.PluginDocumentSettingPanel ??
		wp.editPost?.PluginDocumentSettingPanel;

	if ( ! DocumentPanel ) {
		return;
	}

	function FeaturedImagePanel() {
		const [ customPrompt, setCustomPrompt ] = useState( '' );
		const [ showPrompt, setShowPrompt ] = useState( false );
		const [ loading, setLoading ] = useState( false );
		const [ error, setError ] = useState( '' );
		const [ generated, setGenerated ] = useState( false );
		const postId = useSelect(
			( select ) => select( 'core/editor' ).getCurrentPostId(),
			[]
		);
		const { editPost } = useDispatch( 'core/editor' );

		async function generate() {
			setLoading( true );
			setError( '' );
			try {
				const response = await wp.apiFetch( {
					path: '/fiai/v1/generate',
					method: 'POST',
					data: {
						post_id: postId,
						custom_prompt: customPrompt,
					},
				} );
				editPost( { featured_media: response.attachment_id } );
				setGenerated( true );
			} catch ( err ) {
				setError( err?.message ?? __( 'Generation failed. Please try again.', 'jharm-ai-featured-image' ) );
			} finally {
				setLoading( false );
			}
		}

		return el(
			DocumentPanel,
			{
				name: 'fiai-panel',
				title: __( 'AI Featured Image', 'jharm-ai-featured-image' ),
				className: 'fiai-panel',
			},
			el(
				Button,
				{
					variant: 'link',
					onClick: () => setShowPrompt( ( visible ) => ! visible ),
					'aria-expanded': showPrompt,
					style: { marginBottom: '8px', fontSize: '12px' },
				},
				showPrompt
					? __( '▲ Hide custom prompt', 'jharm-ai-featured-image' )
					: __( '▼ Custom prompt (optional)', 'jharm-ai-featured-image' )
			),
			showPrompt && el( TextareaControl, {
				label: __( 'Custom prompt', 'jharm-ai-featured-image' ),
				value: customPrompt,
				onChange: setCustomPrompt,
				rows: 3,
				disabled: loading,
				placeholder: __( 'Leave empty to use the saved title and first paragraph block.', 'jharm-ai-featured-image' ),
			} ),
			el(
				'p',
				{ className: 'fiai-data-notice' },
				sprintf(
					/* translators: %s: Name of the selected image provider. */
					__( 'When you generate an image, %s receives your custom prompt. If it is empty, the saved title and first paragraph block are sent instead (up to 200 characters total), even for drafts.', 'jharm-ai-featured-image' ),
					window.fiaiProviderName || __( 'the selected provider (OpenAI or Ideogram)', 'jharm-ai-featured-image' )
				)
			),
			error && el(
				Notice,
				{ status: 'error', isDismissible: false, style: { marginBottom: '8px' } },
				error
			),
			loading ? el( Spinner ) : el(
				Button,
				{
					variant: generated ? 'secondary' : 'primary',
					onClick: generate,
					style: { width: '100%' },
				},
				generated
					? __( 'Regenerate', 'jharm-ai-featured-image' )
					: __( 'Generate Featured Image', 'jharm-ai-featured-image' )
			)
		);
	}

	wp.plugins.registerPlugin( 'jharm-ai-featured-image', { render: FeaturedImagePanel } );
} )( window.wp );
