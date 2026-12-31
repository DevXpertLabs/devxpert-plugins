/**
 * Source cell: where an ability comes from, as a plain word.
 *
 * Custom abilities (made on this site) are set in ink so they stand out; abilities a plugin, theme
 * or core registers are grey. No filled background: status and origin are words here.
 *
 * @since 0.2.0
 */
import { __ } from '@wordpress/i18n';

const SOURCE_LABELS = {
	db: __('Custom', 'devxpert-mcp'),
	plugin: __('Plugin', 'devxpert-mcp'),
	core: __('Core', 'devxpert-mcp'),
	theme: __('Theme', 'devxpert-mcp'),
};

/**
 * SourceBadge component.
 *
 * @param {Object} props
 * @param {string} props.source Ability source value.
 * @return {JSX.Element}
 */
export default function SourceBadge({ source }) {
	const key = source in SOURCE_LABELS ? source : 'db';
	return (
		<span className={`source-word source-word--${key}`}>
			{SOURCE_LABELS[key]}
		</span>
	);
}
