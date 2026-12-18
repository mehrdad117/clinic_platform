(function () {
	'use strict';

	var serviceSelect = document.getElementById('cp-appt-service');
	var professionalSelect = document.getElementById('cp-appt-professional');
	var feedback = document.getElementById('cp-appt-professional-feedback');

	if (!serviceSelect || !professionalSelect || !feedback) {
		return;
	}

	var initialProfessional = professionalSelect.value;

	function parseIds(value) {
		try {
			var parsed = JSON.parse(value || '[]');
			return Array.isArray(parsed) ? parsed.map(String) : null;
		} catch (error) {
			return null;
		}
	}

	function isCompatible(option, requiredIds, serviceHasError) {
		if (serviceHasError || option.dataset.specialtyError === '1') {
			return false;
		}

		// An unclassified service has no specialty restriction.
		if (requiredIds.length === 0) {
			return true;
		}

		var professionalIds = parseIds(option.dataset.specialties);
		if (!professionalIds || professionalIds.length === 0) {
			return false;
		}

		return requiredIds.some(function (id) {
			return professionalIds.indexOf(id) !== -1;
		});
	}

	function updateProfessionals(serviceChanged) {
		var selectedService = serviceSelect.options[serviceSelect.selectedIndex];
		var requiredIds = selectedService ? parseIds(selectedService.dataset.specialties) : [];
		var serviceHasError = !!(selectedService && selectedService.dataset.specialtyError === '1');
		var selectedOption = professionalSelect.options[professionalSelect.selectedIndex];
		var selectedIsIncompatible = selectedOption && selectedOption.value &&
			!isCompatible(selectedOption, requiredIds || [], serviceHasError);

		Array.prototype.forEach.call(professionalSelect.options, function (option) {
			if (!option.value) {
				option.hidden = false;
				option.disabled = false;
				return;
			}

			var compatible = !!requiredIds && isCompatible(option, requiredIds, serviceHasError);
			var preserveCurrent = !serviceChanged && option.value === initialProfessional && selectedIsIncompatible;
			option.hidden = !compatible && !preserveCurrent;
			option.disabled = !compatible && !preserveCurrent;
		});

		if (serviceChanged && selectedIsIncompatible) {
			professionalSelect.value = '';
		}

		var current = professionalSelect.options[professionalSelect.selectedIndex];
		var currentInvalid = current && current.value && !isCompatible(current, requiredIds || [], serviceHasError);
		var hasSelectedService = !!(selectedService && selectedService.value);
		if (!hasSelectedService) {
			feedback.textContent = feedback.dataset.selectServiceMessage;
			feedback.hidden = false;
		} else if (!requiredIds || serviceHasError) {
			feedback.textContent = serviceHasError
				? feedback.dataset.errorMessage
				: feedback.dataset.selectServiceMessage;
			feedback.hidden = false;
		} else if (currentInvalid) {
			feedback.textContent = feedback.dataset.incompatibleMessage;
			feedback.hidden = false;
		} else if (requiredIds.length > 0 && !Array.prototype.some.call(professionalSelect.options, function (option) {
			return option.value && !option.disabled;
		})) {
			feedback.textContent = feedback.dataset.noMatchMessage;
			feedback.hidden = false;
		} else {
			feedback.textContent = '';
			feedback.hidden = true;
		}
	}

	serviceSelect.addEventListener('change', function () {
		updateProfessionals(true);
	});
	professionalSelect.addEventListener('change', function () {
		updateProfessionals(false);
	});

	updateProfessionals(false);
}());
