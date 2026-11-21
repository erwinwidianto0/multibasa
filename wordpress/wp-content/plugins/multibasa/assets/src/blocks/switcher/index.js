import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl, ToggleControl } from '@wordpress/components';
import metadata from './block.json';

function Edit({ attributes, setAttributes }) {
	const { style, showFlags, showNative } = attributes;
	const blockProps = useBlockProps({
		style: {
			display: 'inline-flex',
			alignItems: 'center',
			gap: '8px',
			padding: '8px 14px',
			borderRadius: '999px',
			border: '1px solid #cbd5e1',
			background: '#ffffff',
			color: '#0f172a',
			fontSize: '13px',
			fontWeight: 500,
		},
	});

	return (
		<>
			<InspectorControls>
				<PanelBody title="Pengaturan Language Switcher" initialOpen={true}>
					<SelectControl
						label="Gaya Tampilan"
						value={style}
						options={[
							{ label: 'Dropdown Pill', value: 'dropdown' },
							{ label: 'Inline Horizontal', value: 'inline' },
							{ label: 'Bendera Saja', value: 'flags' },
						]}
						onChange={(val) => setAttributes({ style: val })}
					/>
					<ToggleControl
						label="Tampilkan Bendera SVG Lokal"
						checked={showFlags}
						onChange={(val) => setAttributes({ showFlags: val })}
					/>
					<ToggleControl
						label="Tampilkan Nama Asli Bahasa"
						checked={showNative}
						onChange={(val) => setAttributes({ showNative: val })}
					/>
				</PanelBody>
			</InspectorControls>

			<div {...blockProps}>
				{showFlags && (
					<span
						style={{
							display: 'inline-block',
							width: '18px',
							height: '12px',
							borderRadius: '2px',
							background: 'linear-gradient(to bottom, #dc2626 50%, #ffffff 50%)',
							border: '1px solid #cbd5e1',
						}}
						aria-hidden="true"
					/>
				)}
				{style !== 'flags' && <span>{showNative ? 'Bahasa Indonesia' : 'ID'}</span>}
				{style === 'dropdown' && <span style={{ color: '#64748b', fontSize: '11px' }}>▾</span>}
				{style !== 'dropdown' && (
					<span style={{ color: '#64748b', fontSize: '12px' }}>
						· {showNative ? 'English' : 'EN'}
					</span>
				)}
			</div>
		</>
	);
}

registerBlockType(metadata.name, {
	edit: Edit,
	save: () => null,
});
