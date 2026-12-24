<?php

namespace GOFRM\GravityOps\Core\SuiteCore\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Renders cross-form console, inventory, and analytics views inside the admin shell.
 *
 * Emits the shared `gops-*` table / stat-tile / empty-state markup so the "aggregate data
 * across forms/steps" tabs added to several suite plugins read as one system. Data gathering
 * and any inline action forms remain the responsibility of the calling plugin.
 */
class GridRenderer {

	/**
	 * Number of filterable tables rendered during the current request.
	 *
	 * @var int
	 */
	private static int $table_count = 0;

	/**
	 * Render a data table inside a card, or an empty state when there are no rows.
	 *
	 * Each cell is either a scalar (escaped as text) or an array with an `html` key
	 * (rendered raw — the caller must pre-escape it, e.g. badges, links, action forms).
	 * A column may be `['label' => '…', 'align' => 'right']`.
	 *
	 * @param array<string,mixed> $config `title`, `intro`, `columns` (list of strings or
	 *                                     arrays), `rows` (list of cell lists or filtered-row
	 *                                     configs), `filters`, `item_label`, and `empty`
	 *                                     (args for empty_state()).
	 * @return void
	 */
	public static function table( array $config ): void {
		$title   = isset( $config['title'] ) ? (string) $config['title'] : '';
		$intro   = isset( $config['intro'] ) ? (string) $config['intro'] : '';
		$columns = isset( $config['columns'] ) && is_array( $config['columns'] ) ? $config['columns'] : [];
		$rows    = isset( $config['rows'] ) && is_array( $config['rows'] ) ? $config['rows'] : [];
		$filters = isset( $config['filters'] ) && is_array( $config['filters'] ) ? $config['filters'] : [];

		echo '<div class="gops-card">';
		if ( '' !== $title ) {
			echo '<h2 class="gops-title" style="margin:0 0 10px;">' . esc_html( $title ) . '</h2>';
		}
		if ( '' !== $intro ) {
			echo '<p>' . esc_html( $intro ) . '</p>';
		}

		if ( empty( $rows ) ) {
			$empty = isset( $config['empty'] ) && is_array( $config['empty'] ) ? $config['empty'] : [];
			self::empty_state( $empty );
			echo '</div>';
			return;
		}

		if ( ! empty( $filters ) ) {
			self::open_filters( $filters, $config, count( $rows ) );
		}

		echo '<table class="gops-table"><thead><tr>';
		foreach ( $columns as $column ) {
			$label = is_array( $column ) ? (string) ( $column['label'] ?? '' ) : (string) $column;
			$align = is_array( $column ) && 'right' === ( $column['align'] ?? '' ) ? ' class="gops-table__num"' : '';
			echo '<th' . $align . '>' . esc_html( $label ) . '</th>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $align is a fixed literal.
		}
		echo '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			$cells       = is_array( $row ) && isset( $row['cells'] ) && is_array( $row['cells'] ) ? $row['cells'] : (array) $row;
			$row_filters = is_array( $row ) && isset( $row['filters'] ) && is_array( $row['filters'] ) ? $row['filters'] : [];
			$attributes  = ! empty( $filters ) ? ' data-gops-filter-row' : '';
			foreach ( $row_filters as $key => $value ) {
				$key = sanitize_key( (string) $key );
				if ( '' !== $key ) {
					$attributes .= ' data-gops-filter-' . esc_attr( $key ) . '="' . esc_attr( (string) $value ) . '"';
				}
			}
			echo '<tr' . $attributes . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribute names are sanitized and values escaped above.
			foreach ( $cells as $index => $cell ) {
				$column = $columns[ $index ] ?? '';
				$align  = is_array( $column ) && 'right' === ( $column['align'] ?? '' ) ? ' class="gops-table__num"' : '';
				if ( is_array( $cell ) && isset( $cell['html'] ) ) {
					echo '<td' . $align . '>' . $cell['html'] . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Caller-supplied pre-escaped markup.
				} else {
					echo '<td' . $align . '>' . esc_html( (string) $cell ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $align is a fixed literal.
				}
			}
			echo '</tr>';
		}

		echo '</tbody></table>';
		if ( ! empty( $filters ) ) {
			$no_results = isset( $filters['no_results'] ) ? (string) $filters['no_results'] : 'No matching items found.';
			echo '<div class="gops-table-filter__empty" data-gops-filter-empty hidden>' . esc_html( $no_results ) . '</div>';
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Open a filterable-table wrapper and render its controls.
	 *
	 * @param array<string,mixed> $filters Filter configuration.
	 * @param array<string,mixed> $config  Table configuration.
	 * @param int                 $count   Initial row count.
	 * @return void
	 */
	private static function open_filters( array $filters, array $config, int $count ): void {
		++self::$table_count;
		$base_id    = 'gops-table-filter-' . self::$table_count;
		$item_label = isset( $config['item_label'] ) ? sanitize_text_field( (string) $config['item_label'] ) : 'item';
		$item_label = '' !== $item_label ? $item_label : 'item';

		echo '<div class="gops-table-filter" data-gops-table-filter data-gops-item-label="' . esc_attr( $item_label ) . '">';
		echo '<div class="gops-table-filter__toolbar">';

		if ( ! empty( $filters['search'] ) ) {
			$search      = is_array( $filters['search'] ) ? $filters['search'] : [];
			$label       = isset( $search['label'] ) ? (string) $search['label'] : 'Search';
			$placeholder = isset( $search['placeholder'] ) ? (string) $search['placeholder'] : $label;
			$id          = $base_id . '-search';
			echo '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
			echo '<input class="gops-table-filter__search" id="' . esc_attr( $id ) . '" type="search" placeholder="' . esc_attr( $placeholder ) . '" data-gops-filter-search>';
		}

		$selects = isset( $filters['selects'] ) && is_array( $filters['selects'] ) ? $filters['selects'] : [];
		foreach ( $selects as $index => $select ) {
			if ( ! is_array( $select ) ) {
				continue;
			}
			$key = sanitize_key( (string) ( $select['key'] ?? '' ) );
			if ( '' === $key ) {
				continue;
			}
			$label   = isset( $select['label'] ) ? (string) $select['label'] : 'Filter';
			$all     = isset( $select['all_label'] ) ? (string) $select['all_label'] : 'All';
			$options = isset( $select['options'] ) && is_array( $select['options'] ) ? $select['options'] : [];
			$id      = $base_id . '-' . $key . '-' . $index;
			echo '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
			echo '<select class="gops-table-filter__select" id="' . esc_attr( $id ) . '" data-gops-filter-select="' . esc_attr( $key ) . '">';
			echo '<option value="">' . esc_html( $all ) . '</option>';
			foreach ( $options as $value => $option_label ) {
				echo '<option value="' . esc_attr( (string) $value ) . '">' . esc_html( (string) $option_label ) . '</option>';
			}
			echo '</select>';
		}

		$label = 1 === $count ? $item_label : $item_label . 's';
		echo '<span class="gops-table-filter__count" data-gops-filter-count aria-live="polite">' . esc_html( $count . ' ' . $label ) . '</span>';
		echo '</div>';
	}

	/**
	 * Render a row of compact summary stat tiles.
	 *
	 * @param array<int,array{label:string,value:string}> $stats Stat tiles (label + value).
	 * @return void
	 */
	public static function stat_cards( array $stats ): void {
		if ( empty( $stats ) ) {
			return;
		}

		echo '<div class="gops-stats">';
		foreach ( $stats as $stat ) {
			echo '<div class="gops-stat">';
			echo '<div class="gops-stat__value">' . esc_html( (string) ( $stat['value'] ?? '' ) ) . '</div>';
			echo '<div class="gops-stat__label">' . esc_html( (string) ( $stat['label'] ?? '' ) ) . '</div>';
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Attributes that open a link in a new tab, unless it stays within this site's admin.
	 *
	 * For links between a plugin's own screens and from the dashboard into a plugin, whose
	 * destination can also be an external page. Links that deliberately leave the plugin for
	 * another admin screen (a form, an entry) set their own target instead.
	 *
	 * @param string $url Link destination.
	 * @return string Leading-space attribute markup, or an empty string to stay in the same tab.
	 */
	public static function link_target( $url ): string {
		$url = (string) $url;
		foreach ( [ admin_url(), network_admin_url() ] as $admin ) {
			if ( 0 === strpos( $url, $admin ) ) {
				return '';
			}
		}

		return ' target="_blank" rel="noopener noreferrer"';
	}

	/**
	 * Render an empty-state message, optionally with a docs link/button.
	 *
	 * @param array<string,mixed> $args `title`, `message`, `docs_url`, `button_label`.
	 * @return void
	 */
	public static function empty_state( array $args = [] ): void {
		$title   = isset( $args['title'] ) ? (string) $args['title'] : '';
		$message = isset( $args['message'] ) ? (string) $args['message'] : 'Nothing to show here yet.';
		$url     = isset( $args['docs_url'] ) ? (string) $args['docs_url'] : '';
		$button  = isset( $args['button_label'] ) ? (string) $args['button_label'] : 'View the docs';

		echo '<div class="gops-empty">';
		if ( '' !== $title ) {
			echo '<p class="gops-empty__title">' . esc_html( $title ) . '</p>';
		}
		echo '<p class="gops-empty__msg">' . esc_html( $message ) . '</p>';
		if ( '' !== $url ) {
			echo '<a class="button button-primary"' . self::link_target( $url ) . ' href="' . esc_url( $url ) . '">' . esc_html( $button ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- link_target() returns fixed attribute markup.
		}
		echo '</div>';
	}

	/**
	 * Build a column definition for table().
	 *
	 * @param string $label Column header label.
	 * @param string $align '' (left) or 'right' (numeric).
	 * @return array{label:string,align:string}
	 */
	public static function col( string $label, string $align = '' ): array {
		return [
			'label' => $label,
			'align' => $align,
		];
	}

	/**
	 * Build a status badge span.
	 *
	 * @param string $text  Badge text.
	 * @param string $state '' (neutral), 'ok', or 'warn'.
	 * @return string
	 */
	public static function badge( string $text, string $state = '' ): string {
		$class = 'gops-badge';
		if ( 'ok' === $state ) {
			$class .= ' gops-badge--ok';
		} elseif ( 'warn' === $state ) {
			$class .= ' gops-badge--warn';
		}

		return '<span class="' . esc_attr( $class ) . '">' . esc_html( $text ) . '</span>';
	}
}
