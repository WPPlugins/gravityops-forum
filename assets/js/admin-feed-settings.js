/* global jQuery, gofrmConfig */
jQuery(document).ready(function ($) {
	const $actionType = $('#actionType');
	const $additionalFields = $('#additional_fields');
	const $entityType = $('#entity_type');
	const $entityId = $('#entity_id');

	function getSettingsForm() {
		return $actionType.closest('form');
	}

	function getSettingContainer($field) {
		return $field.closest(
			'tr, li, .gform-settings-field, .gaddon-setting-row'
		);
	}

	function ensureSubmittedValue(name, value) {
		const id = `gofrm-forced-${name}`;
		let $input = $(`#${id}`);

		if (!$input.length) {
			$input = $('<input>', {
				type: 'hidden',
				id,
				name,
			}).appendTo(getSettingsForm());
		}

		$input.val(value);
	}

	function removeSubmittedValue(name) {
		$(`#gofrm-forced-${name}`).remove();
	}

	function clearMappingErrors() {
		$('.gofrm-feed-validation-summary').remove();
		$('.gofrm-feed-mapping-error').remove();
		$('.gofrm-feed-field-error').removeClass('gofrm-feed-field-error');
	}

	function getActiveMappingFields() {
		const type = $actionType.val();
		const config = gofrmConfig[type];
		if (!config) {
			return [];
		}

		const fields = [];
		for (const key in config.mappings) {
			const mapping = config.mappings[key];
			if (mapping.is_multi || mapping.is_setting) {
				continue;
			}
			const $field = $(`#${mapping.feed_setting}`);
			if ($field.length) {
				fields.push($field);
			}
		}
		return fields;
	}

	function syncEntityContext() {
		const type = $actionType.val();
		const config = gofrmConfig[type];
		const isGlobalOnly = config ? config.is_global_only : false;
		const $entityIdContainer = getSettingContainer($entityId);

		if (!$entityType.length) {
			return;
		}

		if (isGlobalOnly) {
			$entityType.val('global').prop('disabled', false);
			$entityType.find('option').each(function () {
				const $option = $(this);
				const isGlobal = $option.val() === 'global';
				$option.prop('disabled', !isGlobal);
				if (!isGlobal) {
					$option.prop('selected', false);
				}
			});

			if ($entityId.length) {
				$entityId.val('0').prop('disabled', true);
			}

			removeSubmittedValue('entity_type');
			ensureSubmittedValue('entity_id', '0');
			$entityIdContainer.hide();
			return;
		}

		$entityType.prop('disabled', false);
		$entityType.find('option').prop('disabled', false);

		if ($entityId.length) {
			$entityId.prop('disabled', false);
		}

		removeSubmittedValue('entity_type');
		removeSubmittedValue('entity_id');
		$entityIdContainer.toggle($entityType.val() !== 'global');
	}

	if ($additionalFields.length) {
		const $container = $(
			'<div class="gofrm-select-all-container" style="margin-bottom: 5px;">' +
				'<label style="margin-right: 10px; cursor: pointer;"><input type="checkbox" class="gofrm-select-all-fields"> Select All</label>' +
				'</div>'
		);
		$additionalFields.before($container);

		$('.gofrm-select-all-fields').on('change', function () {
			const isChecked = $(this).prop('checked');
			$additionalFields
				.find('option:not(:disabled)')
				.prop('selected', isChecked);
			$additionalFields.trigger('change');
		});
	}

	function syncFields() {
		const activeFields = getActiveMappingFields();

		activeFields.forEach(($field) => {
			const currentValue = String($field.val() || '');
			const otherValues = activeFields
				.filter(($otherField) => $otherField[0] !== $field[0])
				.map(($otherField) => String($otherField.val() || ''))
				.filter(Boolean);

			$field.find('option').each(function () {
				const $option = $(this);
				const value = String($option.val() || '');
				const shouldDisable =
					value &&
					value !== currentValue &&
					otherValues.includes(value);
				$option.prop('disabled', shouldDisable);
			});
		});

		if ($additionalFields.length) {
			const type = $actionType.val();
			const config = gofrmConfig[type];
			const hasAdditional = config && config.mappings.additional_fields;

			const excludedValues = hasAdditional
				? activeFields
						.map(($field) => String($field.val() || ''))
						.filter(Boolean)
				: [];

			$additionalFields.find('option').each(function () {
				const $option = $(this);
				const value = String($option.val() || '');
				const shouldDisable = value && excludedValues.includes(value);
				$option.prop('disabled', shouldDisable);
				if (shouldDisable) {
					$option.prop('selected', false);
				}
			});
		}

		updateSelectAllState();
		syncEntityContext();
	}

	function updateSelectAllState() {
		const $options = $additionalFields.find('option:not(:disabled)');
		const allSelected =
			$options.length > 0 &&
			$options.filter(':not(:selected)').length === 0;
		$('.gofrm-select-all-fields').prop('checked', allSelected);
	}

	// Attach events to all potential mapping fields defined in config
	for (const type in gofrmConfig) {
		for (const key in gofrmConfig[type].mappings) {
			const mapping = gofrmConfig[type].mappings[key];
			if (mapping.is_multi || mapping.is_setting) {
				continue;
			}
			$(`#${mapping.feed_setting}`).on('change', function () {
				clearMappingErrors();
				syncFields();
			});
		}
	}

	$actionType.on('change', function () {
		clearMappingErrors();
		syncFields();
	});

	$additionalFields.on('change', function () {
		clearMappingErrors();
		updateSelectAllState();
	});

	syncFields();
});
