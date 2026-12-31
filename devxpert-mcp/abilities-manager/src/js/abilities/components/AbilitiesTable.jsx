/**
 * Abilities table.
 *
 * One "Ability" column carries the name, slug and provider; status, source and visibility are words,
 * not pills. The column is sorted by slug, through a real button so the keyboard can reach it.
 *
 * `dispatch` is passed through whole rather than decomposed into onEdit/onDelete/onClearOverrides
 * callbacks: the row actions call dispatch.* inline.
 *
 * @since 0.2.0
 */
import { __ } from '@wordpress/i18n';
import {
	SourceBadge,
	ToolsetCell,
	AbilityCell,
	CategoryCell,
	StatusCell,
	TypeCell,
	McpCell,
	DescriptionCell,
	ShowInRestCell,
} from './cells';

/**
 * AbilitiesTable component.
 *
 * @param {Object}   props                      Component props.
 * @param {Array}    props.abilities            Rows to render.
 * @param {Object}   props.visibleColumns       Column visibility map.
 * @param {Set}      props.selected             Selected ability slugs.
 * @param {boolean}  props.allChecked           Whether every visible row is selected.
 * @param {Function} props.toggleAll            Select-all handler.
 * @param {Function} props.toggleOne            Per-row select handler.
 * @param {string}   props.sortDir              'asc' | 'desc'.
 * @param {Function} props.toggleSort           Slug sort handler.
 * @param {boolean}  props.isLoading            Whether a fetch is in flight.
 * @param {number}   props.tableColSpan         Colspan for the empty/loading rows.
 * @param {Function} props.handleStatusDropdown Inline status change handler.
 * @param {Object}   props.dispatch             Store dispatch, used by the row actions.
 * @return {import('react').ReactElement} Rendered table.
 */
export default function AbilitiesTable({
	abilities,
	visibleColumns,
	selected,
	allChecked,
	toggleAll,
	toggleOne,
	sortDir,
	toggleSort,
	isLoading,
	tableColSpan,
	handleStatusDropdown,
	dispatch,
}) {
	return (
		<table className="wptable">
			<colgroup>
				<col style={{ width: '32px' }} />
				<col className="col-ability" />
				{!!visibleColumns.category && <col className="col-cat" />}
				{!!visibleColumns.toolset && <col className="col-tls" />}
				{!!visibleColumns.source && <col className="col-src" />}
				{!!visibleColumns.status && <col className="col-sta" />}
				{!!visibleColumns.type && <col className="col-typ" />}
				{!!visibleColumns.description && <col className="col-desc" />}
				{!!visibleColumns.show_in_rest && <col className="col-rest" />}
				{!!visibleColumns.mcp && <col className="col-mcp" />}
				<col className="col-act" />
			</colgroup>
			<thead>
				<tr>
					<th className="chk-col">
						<input
							type="checkbox"
							checked={allChecked}
							onChange={toggleAll}
							aria-label={__(
								'Select all',
								'devxpert-mcp'
							)}
						/>
					</th>
					<th
						className="sorted"
						aria-sort={'asc' === sortDir ? 'ascending' : 'descending'}
					>
						<button
							type="button"
							className="sort-button"
							onClick={toggleSort}
						>
							{__('Ability', 'devxpert-mcp')}
							<span aria-hidden="true">
								{'asc' === sortDir ? ' ↑' : ' ↓'}
							</span>
						</button>
					</th>
					{!!visibleColumns.category && (
						<th>{__('Category', 'devxpert-mcp')}</th>
					)}
					{!!visibleColumns.toolset && (
						<th>{__('Toolset', 'devxpert-mcp')}</th>
					)}
					{!!visibleColumns.source && (
						<th>{__('Source', 'devxpert-mcp')}</th>
					)}
					{!!visibleColumns.status && (
						<th>{__('Status', 'devxpert-mcp')}</th>
					)}
					{!!visibleColumns.type && (
						<th>{__('Type', 'devxpert-mcp')}</th>
					)}
					{!!visibleColumns.description && (
						<th>
							{__('Description', 'devxpert-mcp')}
						</th>
					)}
					{!!visibleColumns.show_in_rest && (
						<th>
							{__('Show in REST', 'devxpert-mcp')}
						</th>
					)}
					{!!visibleColumns.mcp && (
						<th>{__('MCP', 'devxpert-mcp')}</th>
					)}
					<th>{__('Actions', 'devxpert-mcp')}</th>
				</tr>
			</thead>
			<tbody>
				{isLoading && (
					<tr>
						<td
							colSpan={tableColSpan}
							style={{
								textAlign: 'center',
								padding: '20px',
								color: '#646970',
							}}
						>
							{__('Loading…', 'devxpert-mcp')}
						</td>
					</tr>
				)}
				{!isLoading && 0 === abilities.length && (
					<tr>
						<td
							colSpan={tableColSpan}
							style={{
								textAlign: 'center',
								padding: '20px',
								color: '#646970',
							}}
						>
							{__(
								'No abilities found.',
								'devxpert-mcp'
							)}
						</td>
					</tr>
				)}
				{abilities.map((item) => {
					const isCustom = 'db' === (item.source || 'db');
					const itemSlug = item.ability_slug;
					const isChecked = selected.has(itemSlug);
					const statusCls = 'publish' === item.status ? 'e' : 'd';

					return (
						<tr
							key={item.ability_slug}
							className={isCustom ? '' : 'inh-row'}
						>
							<td className="chk-col">
								<input
									type="checkbox"
									checked={isChecked}
									onChange={() => toggleOne(itemSlug)}
									aria-label={`${__('Select', 'devxpert-mcp')} ${item.ability_slug}`}
								/>
							</td>
							<td>
								<AbilityCell
									item={item}
									showLabel={!!visibleColumns.label}
								/>
							</td>
							{!!visibleColumns.category && (
								<td>
									<CategoryCell item={item} />
								</td>
							)}
							{!!visibleColumns.toolset && (
								<td>
									<ToolsetCell item={item} />
								</td>
							)}
							{!!visibleColumns.source && (
								<td>
									<SourceBadge source={item.source || 'db'} />
								</td>
							)}
							{!!visibleColumns.status && (
								<td>
									<StatusCell item={item} />
								</td>
							)}
							{!!visibleColumns.type && (
								<td>
									<TypeCell item={item} />
								</td>
							)}
							{!!visibleColumns.description && (
								<td>
									<DescriptionCell item={item} />
								</td>
							)}
							{!!visibleColumns.show_in_rest && (
								<td>
									<ShowInRestCell item={item} />
								</td>
							)}
							{!!visibleColumns.mcp && (
								<td>
									<McpCell item={item} />
								</td>
							)}
							<td>
								<div className="racts">
									{isCustom ? (
										<>
											<button
												type="button"
												className="ra"
												onClick={() =>
													dispatch.setView({
														mode: 'edit',
														slug: item.ability_slug,
														ability: item,
													})
												}
											>
												{__(
													'Edit',
													'devxpert-mcp'
												)}
											</button>
											<span className="ra-sep">|</span>
											<select
												className={`sdd ${statusCls}`}
												value={statusCls}
												onChange={(e) =>
													handleStatusDropdown(
														item,
														e.target.value
													)
												}
												aria-label={__(
													'Change status',
													'devxpert-mcp'
												)}
											>
												<option value="e">
													{__(
														'Enabled',
														'devxpert-mcp'
													)}
												</option>
												<option value="d">
													{__(
														'Disabled',
														'devxpert-mcp'
													)}
												</option>
											</select>
											<span className="ra-sep">|</span>
											<button
												type="button"
												className="ra del"
												onClick={() => {
													if (
														// eslint-disable-next-line no-alert
														window.confirm(
															__(
																'Delete this ability? This cannot be undone.',
																'devxpert-mcp'
															)
														)
													) {
														dispatch.deleteAbility(
															item.ability_slug
														);
													}
												}}
											>
												{__(
													'Delete',
													'devxpert-mcp'
												)}
											</button>
										</>
									) : (
										<>
											<button
												type="button"
												className="ra"
												onClick={() =>
													dispatch.setView({
														mode: 'edit',
														slug: item.ability_slug,
														ability: item,
													})
												}
											>
												{__(
													'Edit',
													'devxpert-mcp'
												)}
											</button>
											{item.has_override && (
												<>
													<span className="ra-sep">
														|
													</span>
													<button
														type="button"
														className="ra"
														onClick={() => {
															if (
																// eslint-disable-next-line no-alert
																window.confirm(
																	__(
																		'Clear all overrides for this ability? This cannot be undone.',
																		'devxpert-mcp'
																	)
																)
															) {
																dispatch.clearOverrides(
																	item.ability_slug
																);
															}
														}}
													>
														{__(
															'Clear All Overrides',
															'devxpert-mcp'
														)}
													</button>
												</>
											)}
										</>
									)}
								</div>
							</td>
						</tr>
					);
				})}
			</tbody>
		</table>
	);
}
