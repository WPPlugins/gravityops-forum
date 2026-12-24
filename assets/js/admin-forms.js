/* global gofrmAdmin, gofrmConfig */
jQuery(document).ready(function ($) {
	const $addAssignmentForm = $('#gofrm-add-assignment-form');
	const $assignmentForm = $addAssignmentForm.find('form');
	const $assignmentId = $('#gofrm_assignment_id');
	const $entityType = $('#gofrm_entity_type');
	const $entityTypeContainer = $('#gofrm_entity_type_container');
	const $entityId = $('#gofrm_entity_id');
	const $selectFormId = $('#gofrm_select_form_id');
	const $selectFormType = $('#gofrm_select_form_type');
	const $entityIdContainer = $('#gofrm_entity_id_container');

	const $titleField = $('#gofrm_title_field_id');
	const $contentField = $('#gofrm_content_field_id');
	const $tagsField = $('#gofrm_tags_field_id');
	const $additionalFields = $('#gofrm_additional_fields_id');
	const $loginUsernameField = $('#gofrm_login_username_field_id');
	const $passwordField = $('#gofrm_password_field_id');
	const $regUsernameField = $('#gofrm_reg_username_field_id');
	const $regEmailField = $('#gofrm_reg_email_field_id');
	const $regNicknameField = $('#gofrm_reg_nickname_field_id');
	const $regDisplayNameField = $('#gofrm_reg_display_name_field_id');
	const $regDefaultRole = $('#gofrm_reg_default_role');

	const $selectAllFields = $('.gofrm-select-all-fields');

	const mappingSelectors = [
		'#gofrm_title_field_id',
		'#gofrm_content_field_id',
		'#gofrm_tags_field_id',
		'#gofrm_additional_fields_id',
		'#gofrm_login_username_field_id',
		'#gofrm_password_field_id',
		'#gofrm_reg_username_field_id',
		'#gofrm_reg_email_field_id',
		'#gofrm_reg_nickname_field_id',
		'#gofrm_reg_display_name_field_id',
	];

	const $mappingSelects = $(mappingSelectors.join(', '));

	function ensureSubmittedValue(name, value) {
		const id = `gofrm-forced-${name}`;
		let $input = $(`#${id}`);

		if (!$input.length) {
			$input = $('<input>', {
				type: 'hidden',
				id,
				name,
			}).appendTo($assignmentForm);
		}

		$input.val(value);
	}

	function removeSubmittedValue(name) {
		$(`#gofrm-forced-${name}`).remove();
	}

	function clearErrors() {
		$('.gofrm-error-message').remove();
		$('.gofrm-field-error').removeClass('gofrm-field-error');
	}

	function clearAllCurrentData() {
		$mappingSelects.data('current', '').prop('disabled', false);
		$regDefaultRole.prop('disabled', false);
		clearErrors();
	}
	function getActiveMappingFields(type) {
		const config = gofrmConfig[type];
		if (!config) {
			return [];
		}

		const active = [];
		for (const key in config.mappings) {
			const m = config.mappings[key];
			if (m.is_setting || m.is_multi) {
				continue;
			}

			let $field;
			switch (key) {
				case 'title_field':
					$field = $titleField;
					break;
				case 'content_field':
					$field = $contentField;
					break;
				case 'tags_field':
					$field = $tagsField;
					break;
				case 'additional_fields':
					$field = $additionalFields;
					break;
				case 'login_username_field':
					$field = $loginUsernameField;
					break;
				case 'password_field':
					$field = $passwordField;
					break;
				case 'reg_username_field':
					$field = $regUsernameField;
					break;
				case 'reg_email_field':
					$field = $regEmailField;
					break;
				case 'reg_nickname_field':
					$field = $regNicknameField;
					break;
				case 'reg_display_name_field':
					$field = $regDisplayNameField;
					break;
			}

			if ($field && $field.length) {
				active.push({
					field: $field,
					required: m.required || false,
					message: m.label + ' is required.',
				});
			}
		}

		return active;
	}
	function populateEntityOptions() {
		const type = $entityType.val();

		if (type === 'global') {
			$entityIdContainer.hide();
			return;
		}

		$entityIdContainer.show();
		$entityId.empty();

		let data = [];
		if (type === 'board') {
			data = window.gofrmBoards || [];
		} else if (type === 'forum') {
			data = window.gofrmForums || [];
		}

		data.forEach(function (item) {
			$entityId.append(
				$('<option>', {
					value: item.id,
					text: item.name,
				})
			);
		});
	}

	function syncAssignmentContext() {
		const type = $selectFormType.val();
		const config = gofrmConfig[type];
		const isGlobalOnly = config ? config.is_global_only : false;

		if (isGlobalOnly) {
			$entityType.val('global').prop('disabled', true);
			$entityId.val('0').prop('disabled', true);
			ensureSubmittedValue('entity_type', 'global');
			ensureSubmittedValue('entity_id', '0');
			$entityTypeContainer.hide();
			$entityIdContainer.hide();
			return;
		}

		$entityType.prop('disabled', false);
		$entityId.prop('disabled', false);
		removeSubmittedValue('entity_type');
		removeSubmittedValue('entity_id');
		$entityTypeContainer.show();
		populateEntityOptions();
	}

	$('.gofrm-button-add-assignment').on('click', function (e) {
		e.preventDefault();
		$assignmentForm[0].reset();
		$assignmentId.val('0');
		clearAllCurrentData();
		removeSubmittedValue('entity_type');
		removeSubmittedValue('entity_id');
		$entityType.prop('disabled', false);
		$entityId.prop('disabled', false);
		$entityType.trigger('change');
		$selectFormType.trigger('change');
		$selectFormId.trigger('change');
		$addAssignmentForm.show();
	});

	$('.gofrm-edit-assignment').on('click', function (e) {
		e.preventDefault();
		clearErrors();
		const $this = $(this);
		const id = $this.data('id');
		const entityType = $this.data('entity_type');
		const entityId = $this.data('entity_id');
		const formType = $this.data('form_type');
		const formId = $this.data('form_id');
		const meta = $this.data('meta') || {};

		$assignmentId.val(id);
		$entityType.val(entityType).trigger('change');
		if (entityType !== 'global') {
			$entityId.val(entityId);
		}
		$selectFormType.val(formType).trigger('change');
		$selectFormId.val(formId);

		$titleField.data('current', meta.title_field);
		$contentField.data('current', meta.content_field);
		$tagsField.data('current', meta.tags_field);
		$additionalFields.data('current', meta.additional_fields);
		$loginUsernameField.data('current', meta.login_username_field);
		$passwordField.data('current', meta.password_field);
		$regUsernameField.data('current', meta.reg_username_field);
		$regEmailField.data('current', meta.reg_email_field);
		$regNicknameField.data('current', meta.reg_nickname_field);
		$regDisplayNameField.data('current', meta.reg_display_name_field);
		$regDefaultRole.val(meta.reg_default_role || 'subscriber');

		fetchFields(formId);

		$addAssignmentForm.show();
		$('html, body').animate(
			{
				scrollTop: $addAssignmentForm.offset().top - 50,
			},
			500
		);
	});

	// A disabled select is not submitted, and the server needs the locked mapping too.
	$assignmentForm.on('submit', function () {
		$mappingSelects.prop('disabled', false);
		$regDefaultRole.prop('disabled', false);
	});

	$('.gofrm-cancel-assignment').on('click', function (e) {
		e.preventDefault();
		$addAssignmentForm.hide();
	});

	$selectAllFields.on('change', function () {
		const isChecked = $(this).prop('checked');
		const $options = $additionalFields.find('option:not(:disabled)');
		$options.prop('selected', isChecked);
		$additionalFields.trigger('change');
	});

	$entityType.on('change', function () {
		if (
			$selectFormType.val() === 'login' ||
			$selectFormType.val() === 'register'
		) {
			return;
		}
		populateEntityOptions();
	});

	$selectFormId.on('change', function () {
		const formId = $(this).val();
		if (!formId) {
			return;
		}

		clearAllCurrentData();
		clearErrors();
		fetchFields(formId);
		handleFormConflict();
	});

	$selectFormType.on('change', function () {
		const type = $(this).val();
		const oldType = $(this).data('old_type');
		$(this).data('old_type', type);

		$(
			'.gofrm-topic-only-field, .gofrm-topic-reply-field, .gofrm-login-field, .gofrm-register-field'
		).hide();

		if (oldType && oldType !== type) {
			clearIrrelevantFields(type);
			clearErrors();
		}

		if (type === 'topic') {
			$('.gofrm-topic-only-field, .gofrm-topic-reply-field').show();
		} else if (type === 'reply') {
			$('.gofrm-topic-reply-field').show();
		} else if (type === 'login') {
			$('.gofrm-login-field').show();
		} else if (type === 'register') {
			$('.gofrm-register-field').show();
		}

		syncAssignmentContext();
		enforceConsistentMappings();
		syncAdditionalFields();
	});

	function handleFormConflict() {
		if (gofrmAdmin.isPremium) {
			return;
		}
		const formId = parseInt($selectFormId.val(), 10);
		if (!formId) {
			return;
		}
		const assignmentId = parseInt($assignmentId.val() || 0, 10);
		const assignments = gofrmAdmin.assignments || [];
		const existingType = assignments.find(
			(a) =>
				parseInt(a.form_id, 10) === formId &&
				parseInt(a.id, 10) !== assignmentId
		)?.form_type;

		$selectFormType.find('option').prop('disabled', false);
		if (existingType) {
			$selectFormType.find('option').each(function () {
				if ($(this).val() !== existingType) {
					$(this).prop('disabled', true);
				}
			});

			if ($selectFormType.val() !== existingType) {
				$selectFormType.val(existingType).trigger('change');
			}
		}
	}

	function clearIrrelevantFields(newType) {
		const config = gofrmConfig[newType];
		const relevantKeys = config ? Object.keys(config.mappings) : [];

		const allMappingMap = {
			title_field: $titleField,
			content_field: $contentField,
			tags_field: $tagsField,
			additional_fields: $additionalFields,
			login_username_field: $loginUsernameField,
			password_field: $passwordField,
			reg_username_field: $regUsernameField,
			reg_email_field: $regEmailField,
			reg_nickname_field: $regNicknameField,
			reg_display_name_field: $regDisplayNameField,
		};

		for (const key in allMappingMap) {
			if (!relevantKeys.includes(key)) {
				allMappingMap[key]
					.val('')
					.data('current', '')
					.trigger('change');
			}
		}
	}

	function enforceConsistentMappings() {
		if (gofrmAdmin.isPremium) {
			return;
		}
		const formId = parseInt($selectFormId.val(), 10);
		const formType = $selectFormType.val();
		if (!formId || !formType) {
			return;
		}
		const assignmentId = parseInt($assignmentId.val() || 0, 10);
		const assignments = gofrmAdmin.assignments || [];
		const existing = assignments.find(
			(a) =>
				parseInt(a.form_id, 10) === formId &&
				a.form_type === formType &&
				parseInt(a.id, 10) !== assignmentId
		);

		if (existing && existing.meta) {
			const meta = existing.meta;
			const config = gofrmConfig[formType];

			for (const key in config.mappings) {
				let $field;
				switch (key) {
					case 'title_field':
						$field = $titleField;
						break;
					case 'content_field':
						$field = $contentField;
						break;
					case 'tags_field':
						$field = $tagsField;
						break;
					case 'additional_fields':
						$field = $additionalFields;
						break;
					case 'login_username_field':
						$field = $loginUsernameField;
						break;
					case 'password_field':
						$field = $passwordField;
						break;
					case 'reg_username_field':
						$field = $regUsernameField;
						break;
					case 'reg_email_field':
						$field = $regEmailField;
						break;
					case 'reg_nickname_field':
						$field = $regNicknameField;
						break;
					case 'reg_display_name_field':
						$field = $regDisplayNameField;
						break;
					case 'reg_default_role':
						$field = $regDefaultRole;
						break;
				}

				if ($field && $field.length && meta[key] !== undefined) {
					$field
						.val(meta[key])
						.trigger('change')
						.prop('disabled', true);
				}
			}
			updateSelectAllState();
		} else {
			$mappingSelects.prop('disabled', false);
			$regDefaultRole.prop('disabled', false);
			updateSelectAllState();
		}
	}

	$mappingSelects.on('change', function () {
		$(this).removeClass('gofrm-field-error');
		$(this).next('.gofrm-error-message').remove();
		syncAdditionalFields();
	});

	$additionalFields.on('change', updateSelectAllState);

	function syncAdditionalFields() {
		const type = $selectFormType.val();
		const config = gofrmConfig[type];
		const hasAdditional = config && config.mappings.additional_fields;
		const activeFields = getActiveMappingFields(type);
		const activeSelectors = activeFields.map(
			(active) => `#${active.field.attr('id')}`
		);

		$mappingSelects.each(function () {
			const $select = $(this);
			const selector = `#${$select.attr('id')}`;
			const isActiveMapping = activeSelectors.includes(selector);

			if (
				!isActiveMapping ||
				selector === '#gofrm_additional_fields_id'
			) {
				$select.find('option').prop('disabled', false);
				return;
			}

			const currentValue = String($select.val() || '');
			const otherValues = activeFields
				.filter((active) => active.field[0] !== $select[0])
				.map((active) => String(active.field.val() || ''))
				.filter(Boolean);

			$select.find('option').each(function () {
				const $option = $(this);
				const value = String($option.val() || '');
				const shouldDisable =
					value &&
					value !== currentValue &&
					otherValues.includes(value);
				$option.prop('disabled', shouldDisable);
			});
		});

		const excludedFields = hasAdditional
			? activeFields
					.map((active) => String(active.field.val() || ''))
					.filter(Boolean)
			: [];

		$additionalFields.find('option').each(function () {
			const $option = $(this);
			const value = String($option.val() || '');
			const shouldDisable = value && excludedFields.includes(value);
			$option.prop('disabled', shouldDisable);
			if (shouldDisable) {
				$option.prop('selected', false);
			}
		});

		updateSelectAllState();
	}

	function updateSelectAllState() {
		const $options = $additionalFields.find('option:not(:disabled)');
		const allSelected =
			$options.length > 0 &&
			$options.filter(':not(:selected)').length === 0;
		const isDisabled = $additionalFields.prop('disabled');
		$selectAllFields
			.prop('checked', allSelected)
			.prop('disabled', isDisabled);
		$('label[for="gofrm_select_all_fields"]')
			.text(allSelected ? 'Deselect All' : 'Select All')
			.css('opacity', isDisabled ? 0.5 : 1);
	}

	function fetchFields(formId) {
		$.ajax({
			url: gofrmAdmin.ajaxUrl,
			data: {
				action: gofrmAdmin.action,
				form_id: formId,
				nonce: gofrmAdmin.nonce,
			},
			success(response) {
				if (response.success) {
					populateFieldSelects(response.data);
					handleFormConflict();
					enforceConsistentMappings();
				}
			},
		});
	}

	function populateFieldSelects(fields) {
		$mappingSelects.each(function () {
			const $select = $(this);
			const currentValue = $select.data('current');
			const isMulti = $select.attr('id') === 'gofrm_additional_fields_id';
			$select.empty();

			if (!isMulti) {
				$select.append(
					$('<option>', { value: '', text: '-- Select Field --' })
				);
			}

			fields.forEach(function (field) {
				const isSelected = isMulti
					? Array.isArray(currentValue) &&
						currentValue.map(String).includes(String(field.id))
					: String(field.id) === String(currentValue);

				$select.append(
					$('<option>', {
						value: field.id,
						text: field.label,
						selected: isSelected,
					})
				);
			});
		});

		syncAdditionalFields();
		syncAssignmentContext();
	}
});
