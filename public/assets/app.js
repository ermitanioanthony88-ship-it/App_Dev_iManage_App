document.addEventListener('DOMContentLoaded', () => {
  const fieldForError = (form, name) => {
    const fields = Array.from(form.querySelectorAll('input,select,textarea,[data-error-control]'));
    return fields.find(field => field.dataset.errorControl && field.dataset.errorField === name)
      || fields.find(field => (field.dataset.errorField || field.name) === name);
  };
  const addDescribedBy = (field, id) => {
    const ids = new Set((field.dataset.originalDescribedBy || field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
    field.dataset.originalDescribedBy = Array.from(ids).join(' ');
    ids.add(id);
    field.setAttribute('aria-describedby', Array.from(ids).join(' '));
    field.setAttribute('aria-invalid', 'true');
  };
  const showFieldError = (field, message) => {
    const form = field.form;
    const name = field.dataset.errorField || field.name || field.id;
    if (!form || !name) return;
    let error = Array.from(form.querySelectorAll('[data-field-error]')).find(item => item.dataset.fieldError === name);
    if (!error) {
      error = document.createElement('small');
      error.className = 'field-error';
      error.id = `field-error-${name.replace(/[^a-zA-Z0-9_-]/g, '-')}-${Math.random().toString(36).slice(2, 7)}`;
      error.dataset.fieldError = name;
      error.setAttribute('role', 'alert');
      const locationPicker = field.closest('[data-location-picker]');
      if (locationPicker) {
        locationPicker.insertAdjacentElement('afterend', error);
      } else {
        const label = field.closest('label');
        const group = field.closest('.phone-field-group, .country-field, .location-field');
        (group || label || field).append(error);
      }
    }
    error.textContent = message;
    error.hidden = false;
    const locationTrigger = field.closest('[data-location-picker]')?.querySelector('[data-location-trigger]');
    addDescribedBy(locationTrigger || field, error.id);
  };
  const clearFieldError = field => {
    const form = field.form;
    const name = field.dataset.errorField || field.name || field.id;
    if (!form || !name) return;
    const error = Array.from(form.querySelectorAll('[data-field-error]')).find(item => item.dataset.fieldError === name);
    if (error) error.remove();
    const locationTrigger = field.closest('[data-location-picker]')?.querySelector('[data-location-trigger]');
    const control = locationTrigger || field;
    const original = (control.dataset.originalDescribedBy || '').split(/\s+/).filter(Boolean);
    if (original.length) control.setAttribute('aria-describedby', original.join(' '));
    else control.removeAttribute('aria-describedby');
    delete control.dataset.originalDescribedBy;
    control.removeAttribute('aria-invalid');
  };
  document.querySelectorAll('form').forEach(form => {
    form.querySelectorAll('[data-field-error]').forEach(error => {
      const field = fieldForError(form, error.dataset.fieldError);
      if (field) addDescribedBy(field, error.id);
    });
    form.addEventListener('invalid', event => {
      const field = event.target;
      if (!(field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement)) return;
      event.preventDefault();
      showFieldError(field, field.validationMessage || 'Check this field and try again.');
    }, true);
    form.addEventListener('input', event => {
      const field = event.target;
      if ((field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement) && field.checkValidity()) {
        clearFieldError(field);
      }
    });
    form.addEventListener('change', event => {
      const field = event.target;
      if ((field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement) && field.checkValidity()) {
        clearFieldError(field);
      }
    });
  });
  document.querySelectorAll('[data-password-toggle]').forEach(button => {
    button.addEventListener('click', () => {
      const field = button.closest('.password-field');
      const input = field && field.querySelector('[data-password-input], [data-password-confirmation]');
      if (!input) return;
      const showing = input.type === 'password';
      input.type = showing ? 'text' : 'password';
      button.setAttribute('aria-pressed', showing ? 'true' : 'false');
      button.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
    });
  });
  const sidebar = document.querySelector('[data-sidebar]');
  const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
  const setSidebarExpanded = expanded => {
    if (!sidebar || !sidebarToggle) return;
    sidebar.dataset.expanded = expanded ? 'true' : 'false';
    sidebarToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    sidebarToggle.setAttribute('aria-label', expanded ? 'Close navigation' : 'Open navigation');
  };
  sidebarToggle?.addEventListener('click', () => {
    setSidebarExpanded(sidebar.dataset.expanded !== 'true');
  });
  sidebar?.querySelectorAll('nav a').forEach(link => {
    link.addEventListener('click', () => setSidebarExpanded(false));
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && sidebar && sidebar.dataset.expanded === 'true') {
      setSidebarExpanded(false);
      sidebarToggle.focus();
    }
  });
  const registrationForm = document.querySelector('[data-registration-form]');
  if (registrationForm) {
    const countryInput = registrationForm.querySelector('[data-location-country]');
    const countryChoice = registrationForm.querySelector('[data-country-choice]');
    const otherCountry = registrationForm.querySelector('[data-other-country]');
    const phoneInput = registrationForm.querySelector('[data-property-phone-input]');
    const phoneValue = registrationForm.querySelector('[data-property-phone-value]');
    const phonePrefix = registrationForm.querySelector('[data-phone-prefix]');
    const otherDialCode = registrationForm.querySelector('[data-other-dial-code]');
    const locationStatus = registrationForm.querySelector('[data-location-status]');
    const manualToggle = registrationForm.querySelector('[data-location-manual-toggle]');
    const locationDatabaseUrl = registrationForm.dataset.locationDatabase;
    const locationSelects = ['province', 'city', 'barangay'].map(level =>
      registrationForm.querySelector(`[data-location-select="${level}"]`)
    );
    const oldProvince = registrationForm.dataset.oldProvince || '';
    const oldCity = registrationForm.dataset.oldCity || '';
    const oldBarangay = registrationForm.dataset.oldBarangay || '';
    const manualInputs = ['province', 'city', 'barangay'].map(level =>
      registrationForm.querySelector(`[data-location-manual="${level}"]`)
    );
    const locationPickers = locationSelects.map(select => {
      if (!select) return null;
      const wrapper = select.closest('[data-location-picker]');
      if (!wrapper) return null;
      return {
        wrapper,
        trigger: wrapper.querySelector('[data-location-trigger]'),
        value: wrapper.querySelector('[data-location-value]'),
        popover: wrapper.querySelector('[data-location-popover]'),
        search: wrapper.querySelector('input[type="search"]'),
        options: wrapper.querySelector('[data-location-options]'),
        empty: wrapper.querySelector('[data-location-empty]')
      };
    });
    let manualLocation = false;
    const callingCodes = {
      Philippines: '63',
      'United States': '1',
      Canada: '1',
      Australia: '61',
      'United Kingdom': '44',
      Singapore: '65',
      Japan: '81'
    };
    const formatPhoneNumber = digits => {
      if (!countryChoice || countryChoice.value !== 'Philippines') return digits;
      return [digits.slice(0, 3), digits.slice(3, 6), digits.slice(6, 10)].filter(Boolean).join(' ');
    };
    const updatePhoneValue = () => {
      if (!phoneInput || !phoneValue) return;
      const isPhilippines = !countryChoice || countryChoice.value === 'Philippines';
      const maxDigits = isPhilippines ? 10 : 15;
      const caret = phoneInput.selectionStart;
      const digitsBeforeCaret = phoneInput.value.slice(0, caret === null ? phoneInput.value.length : caret).replace(/\D/g, '').length;
      const localNumber = phoneInput.value.replace(/\D/g, '').slice(0, maxDigits);
      const formattedNumber = formatPhoneNumber(localNumber);
      if (phoneInput.value !== formattedNumber) {
        phoneInput.value = formattedNumber;
        if (caret !== null) {
          let nextCaret = 0;
          let digitCount = 0;
          while (nextCaret < formattedNumber.length && digitCount < digitsBeforeCaret) {
            if (/\d/.test(formattedNumber[nextCaret])) digitCount += 1;
            nextCaret += 1;
          }
          phoneInput.setSelectionRange(nextCaret, nextCaret);
        }
      }
      phoneInput.maxLength = isPhilippines ? 12 : 15;
      phoneInput.pattern = isPhilippines ? '9[0-9]{2} [0-9]{3} [0-9]{4}' : '[0-9]{7,15}';
      phoneInput.placeholder = isPhilippines ? '9xx xxx xxxx' : 'Enter phone number';
      const dialCode = countryChoice && countryChoice.value === 'OTHER'
        ? (otherDialCode ? otherDialCode.value.replace(/\D/g, '') : '')
        : (callingCodes[countryChoice ? countryChoice.value : 'Philippines'] || '63');
      if (phonePrefix) phonePrefix.textContent = `+${dialCode || ''}`;
      phoneValue.value = localNumber && dialCode ? `+${dialCode}${localNumber}` : '';
    };
    const updateCountry = () => {
      if (!countryInput || !countryChoice) return;
      const isOther = countryChoice.value === 'OTHER';
      if (otherCountry) {
        otherCountry.hidden = !isOther;
        otherCountry.disabled = !isOther;
        otherCountry.required = isOther;
      }
      if (otherDialCode) {
        otherDialCode.hidden = !isOther;
        otherDialCode.disabled = !isOther;
        otherDialCode.required = isOther;
      }
      countryInput.value = isOther ? (otherCountry ? otherCountry.value.trim() : '') : countryChoice.value;
      updatePhoneValue();
      countryInput.dispatchEvent(new Event('change', {bubbles: true}));
    };
    const oldCountry = registrationForm.dataset.oldCountry || '';
    const oldDialCode = registrationForm.dataset.oldDialCode || '';
    if (oldCountry && countryChoice) {
      const optionExists = Array.from(countryChoice.options).some(option => option.value === oldCountry);
      if (!optionExists) {
        countryChoice.value = 'OTHER';
        if (otherCountry) otherCountry.value = oldCountry;
      }
    }
    if (otherDialCode && oldDialCode) otherDialCode.value = oldDialCode;
    if (phoneInput && registrationForm.dataset.oldPhone) {
      phoneInput.value = registrationForm.dataset.oldPhone;
    }
    countryChoice?.addEventListener('change', updateCountry);
    otherCountry?.addEventListener('input', () => {
      countryInput.value = otherCountry.value.trim();
    });
    phoneInput?.addEventListener('input', updatePhoneValue);
    phoneInput?.addEventListener('paste', event => {
      event.preventDefault();
      const pasted = (event.clipboardData || window.clipboardData).getData('text');
      const start = phoneInput.selectionStart || 0;
      const end = phoneInput.selectionEnd || start;
      const before = phoneInput.value.slice(0, start).replace(/\D/g, '');
      const after = phoneInput.value.slice(end).replace(/\D/g, '');
      const incomingDigits = pasted.replace(/\D/g, '');
      const limit = countryChoice && countryChoice.value === 'Philippines' ? 10 : 15;
      const combined = `${before}${incomingDigits}${after}`.slice(0, limit);
      const formattedNumber = formatPhoneNumber(combined);
      const digitsToCursor = Math.min(before.length + incomingDigits.length, combined.length);
      phoneInput.value = formattedNumber;
      updateCountry();
      let cursor = 0;
      let digitCount = 0;
      while (cursor < formattedNumber.length && digitCount < digitsToCursor) {
        if (/\d/.test(formattedNumber[cursor])) digitCount += 1;
        cursor += 1;
      }
      phoneInput.setSelectionRange(cursor, cursor);
      phoneInput.dispatchEvent(new Event('input', {bubbles: true}));
    });
    otherDialCode?.addEventListener('input', updatePhoneValue);
    updatePhoneValue();
    const syncLocationFields = () => {
      locationSelects.forEach((select, index) => {
        if (!select) return;
        select.disabled = manualLocation || select.dataset.loaded !== 'true';
        const picker = locationPickers[index];
        if (picker && picker.trigger) picker.trigger.disabled = select.disabled;
      });
      manualInputs.forEach(input => {
        if (input) input.disabled = !manualLocation;
      });
    };
    const setLocationStatus = message => {
      if (locationStatus) locationStatus.textContent = message;
    };
    const closeLocationPicker = (picker, returnFocus) => {
      if (!picker) return;
      picker.popover.hidden = true;
      picker.trigger.setAttribute('aria-expanded', 'false');
      if (returnFocus) picker.trigger.focus();
    };
    const renderLocationOptions = (select, picker) => {
      if (!picker) return;
      const query = picker.search.value.trim().toLocaleLowerCase();
      const options = Array.from(select.options).slice(1);
      let visibleCount = 0;
      picker.options.replaceChildren();
      options.forEach(option => {
        if (query && !option.text.toLocaleLowerCase().includes(query)) return;
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'location-option';
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
        item.textContent = option.text;
        item.addEventListener('click', () => {
          select.value = option.value;
          select.dispatchEvent(new Event('change', {bubbles: true}));
          picker.search.value = '';
          closeLocationPicker(picker, true);
        });
        picker.options.append(item);
        visibleCount += 1;
      });
      picker.empty.hidden = visibleCount > 0;
    };
    const updateLocationPicker = select => {
      const index = locationSelects.indexOf(select);
      const picker = locationPickers[index];
      if (!picker) return;
      const selected = select.selectedOptions[0];
      const placeholder = select.options[0];
      picker.value.textContent = selected && selected.value ? selected.text : (placeholder ? placeholder.text : '');
      picker.trigger.disabled = select.disabled;
      renderLocationOptions(select, picker);
    };
    const openLocationPicker = (select, picker) => {
      if (!picker || select.disabled) return;
      locationPickers.forEach(other => {
        if (other && other !== picker) closeLocationPicker(other, false);
      });
      picker.popover.hidden = false;
      picker.trigger.setAttribute('aria-expanded', 'true');
      picker.search.value = '';
      renderLocationOptions(select, picker);
      picker.search.focus();
    };
    locationSelects.forEach((select, index) => {
      const picker = locationPickers[index];
      if (!select || !picker || !picker.trigger || !picker.popover || !picker.search || !picker.options) return;
      select.classList.add('is-enhanced');
      select.setAttribute('aria-hidden', 'true');
      select.tabIndex = -1;
      picker.trigger.addEventListener('click', () => {
        if (picker.popover.hidden) openLocationPicker(select, picker);
        else closeLocationPicker(picker, false);
      });
      picker.trigger.addEventListener('keydown', event => {
        if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
          event.preventDefault();
          openLocationPicker(select, picker);
        }
      });
      picker.search.addEventListener('input', () => renderLocationOptions(select, picker));
      picker.search.addEventListener('keydown', event => {
        const items = Array.from(picker.options.querySelectorAll('[role="option"]'));
        if (event.key === 'ArrowDown' && items.length) {
          event.preventDefault();
          items[0].focus();
        } else if (event.key === 'Enter' && items.length) {
          event.preventDefault();
          items[0].click();
        } else if (event.key === 'Escape') {
          event.preventDefault();
          closeLocationPicker(picker, true);
        }
      });
      picker.options.addEventListener('keydown', event => {
        const items = Array.from(picker.options.querySelectorAll('[role="option"]'));
        const currentIndex = items.indexOf(document.activeElement);
        let nextIndex = currentIndex;
        if (event.key === 'ArrowDown') nextIndex = Math.min(items.length - 1, currentIndex + 1);
        else if (event.key === 'ArrowUp') nextIndex = Math.max(0, currentIndex - 1);
        else if (event.key === 'Home') nextIndex = 0;
        else if (event.key === 'End') nextIndex = items.length - 1;
        else if (event.key === 'Escape') {
          event.preventDefault();
          closeLocationPicker(picker, true);
          return;
        } else {
          return;
        }
        event.preventDefault();
        items[nextIndex]?.focus();
      });
      select.addEventListener('invalid', event => {
        event.preventDefault();
        picker.trigger.focus();
        openLocationPicker(select, picker);
        setLocationStatus(`Choose a ${select.dataset.locationSelect} from the list.`);
      });
      select.addEventListener('change', () => updateLocationPicker(select));
      document.addEventListener('click', event => {
        if (!picker.wrapper.contains(event.target)) closeLocationPicker(picker, false);
      });
      updateLocationPicker(select);
    });
    const setManualLocation = (manual, message) => {
      manualLocation = manual;
      locationSelects.forEach((select, index) => {
        if (!select) return;
        const picker = locationPickers[index];
        if (picker) {
          picker.wrapper.hidden = manual;
          closeLocationPicker(picker, false);
        }
        if (manual) select.removeAttribute('name');
        else select.name = ['province', 'city', 'barangay'][index];
        const input = manualInputs[index];
        if (!input) return;
        input.hidden = !manual;
        if (manual) input.name = ['province', 'city', 'barangay'][index];
        else input.removeAttribute('name');
      });
      syncLocationFields();
      if (manualToggle) {
        manualToggle.hidden = countryInput.value.trim().toLowerCase() !== 'philippines' || !manual;
        manualToggle.textContent = 'Retry Philippine location lists';
        manualToggle.removeAttribute('aria-pressed');
      }
      if (message) setLocationStatus(message);
    };
    const setOptions = (select, placeholder, options) => {
      select.replaceChildren(new Option(placeholder, ''));
      options.forEach(item => {
        const option = new Option(item.name, item.name);
        if (item.code) option.dataset.code = item.code;
        select.add(option);
      });
      select.dataset.loaded = 'true';
      updateLocationPicker(select);
      syncLocationFields();
    };
    let locationDatabase = null;
    const loadLocationDatabase = async () => {
      if (locationDatabase) return locationDatabase;
      const response = await fetch(locationDatabaseUrl);
      if (!response.ok) throw new Error(`Local location database returned ${response.status}.`);
      const data = await response.json();
      if (!data || !Array.isArray(data.provinces) || !data.provinces.every(province =>
        province && typeof province.code === 'string' && typeof province.name === 'string' &&
        Array.isArray(province.cities) && province.cities.every(city =>
          city && typeof city.code === 'string' && typeof city.name === 'string' &&
          Array.isArray(city.barangays) && city.barangays.every(barangay =>
            barangay && typeof barangay.name === 'string'
          )
        )
      )) {
        throw new Error('Local location database has an invalid format.');
      }
      locationDatabase = data;
      return locationDatabase;
    };
    const [provinceSelect, citySelect, barangaySelect] = locationSelects;
    const resetLocationSelect = (select, placeholder) => {
      select.replaceChildren(new Option(placeholder, ''));
      select.dataset.loaded = 'false';
      updateLocationPicker(select);
      syncLocationFields();
    };
    const clearChildren = () => {
      resetLocationSelect(citySelect, 'Choose a province first');
      resetLocationSelect(barangaySelect, 'Choose a city first');
    };
    const enableManualLocation = message => {
      clearChildren();
      setManualLocation(true, message);
    };
    const loadProvinces = async () => {
      if (countryInput.value.trim().toLowerCase() !== 'philippines') {
        enableManualLocation('Enter the province or region, city, and local area for your country.');
        return;
      }
      setManualLocation(false, 'Loading Philippine provinces…');
      resetLocationSelect(provinceSelect, 'Loading provinces…');
      clearChildren();
      try {
        const data = await loadLocationDatabase();
        setOptions(provinceSelect, 'Choose a province', data.provinces);
        if (oldProvince) {
          provinceSelect.value = oldProvince;
          if (provinceSelect.value) {
            provinceSelect.dispatchEvent(new Event('change', {bubbles: true}));
            if (oldCity) {
              citySelect.value = oldCity;
              if (citySelect.value) {
                citySelect.dispatchEvent(new Event('change', {bubbles: true}));
                if (oldBarangay) barangaySelect.value = oldBarangay;
                updateLocationPicker(barangaySelect);
              }
            }
          }
        }
        setLocationStatus('Choose a province to load its cities and municipalities.');
      } catch (error) {
        enableManualLocation('The local Philippine location database could not be loaded. Enter the location details manually.');
        console.error('Unable to load the Philippine location database.', error);
      }
    };
    if (countryInput && provinceSelect && citySelect && barangaySelect && manualInputs.every(Boolean)) {
      locationSelects.forEach(select => {
        select.required = true;
        select.name = select.dataset.locationSelect;
      });
      manualInputs.forEach(input => { input.required = true; });
      loadProvinces();
      countryInput.addEventListener('change', loadProvinces);
      manualToggle?.addEventListener('click', loadProvinces);
      provinceSelect.addEventListener('change', async () => {
        clearChildren();
        if (!provinceSelect.value) return;
        const selectedProvinceCode = provinceSelect.selectedOptions[0]?.dataset.code;
        const province = locationDatabase && locationDatabase.provinces.find(item => item.code === selectedProvinceCode);
        if (!province) {
          enableManualLocation('The selected province is missing from the location database. Enter the location details manually.');
          return;
        }
        setOptions(citySelect, 'Choose a city or municipality', province.cities);
        setLocationStatus('Choose a city or municipality to load its barangays.');
      });
      citySelect.addEventListener('change', () => {
        resetLocationSelect(barangaySelect, 'Choose a city first');
        if (!citySelect.value) return;
        const selectedProvinceCode = provinceSelect.selectedOptions[0]?.dataset.code;
        const selectedCityCode = citySelect.selectedOptions[0]?.dataset.code;
        const province = locationDatabase && locationDatabase.provinces.find(item => item.code === selectedProvinceCode);
        const city = province && province.cities.find(item => item.code === selectedCityCode);
        if (!city) {
          enableManualLocation('The selected city is missing from the location database. Enter the location details manually.');
          return;
        }
        setOptions(barangaySelect, 'Choose a barangay', city.barangays);
        setLocationStatus('Choose a barangay to complete the property address.');
      });
    }
    const panels = Array.from(registrationForm.querySelectorAll('[data-registration-panel]'));
    const activateStep = step => {
      registrationForm.dataset.activeStep = String(step);
      panels.forEach(panel => {
        const panelStep = Number(panel.dataset.registrationPanel);
        const active = panelStep === step;
        panel.hidden = !active;
        panel.querySelectorAll('input,select,textarea').forEach(field => {
          if (field.matches('[data-location-select], [data-location-manual]')) return;
          field.disabled = panelStep > step;
        });
      });
      syncLocationFields();
      document.querySelectorAll('[data-progress-step]').forEach(indicator => {
        const number = Number(indicator.dataset.progressStep);
        indicator.classList.toggle('is-current', number === step);
        indicator.classList.toggle('is-complete', number < step);
      });
      const activePanel = panels.find(panel => panel.dataset.registrationPanel === String(step));
      const firstField = activePanel && (activePanel.querySelector('input,select,textarea') || activePanel.querySelector('h2'));
      if (firstField) firstField.focus({preventScroll: true});
      registrationForm.scrollTop = 0;
    };
    activateStep(Number(registrationForm.dataset.activeStep || 1));
    const propertyPanel = registrationForm.querySelector('[data-registration-panel="1"]');
    const accountPanel = registrationForm.querySelector('[data-registration-panel="2"]');
    const reviewPanel = registrationForm.querySelector('[data-registration-panel="3"]');
    const validatePanel = panel => {
      const invalid = Array.from(panel.querySelectorAll('input,select,textarea')).find(field => !field.checkValidity());
      if (invalid) {
        invalid.reportValidity();
        return false;
      }
      return true;
    };
    const fieldValue = name => {
      const field = registrationForm.elements.namedItem(name);
      return field && typeof field.value === 'string' ? field.value.trim() : '';
    };
    const updateReviewSummary = () => {
      const propertyType = registrationForm.elements.namedItem('property_type');
      const propertyTypeName = propertyType && propertyType.selectedOptions[0] ? propertyType.selectedOptions[0].textContent : '';
      const addressParts = [
        fieldValue('address'),
        [fieldValue('barangay'), fieldValue('city'), fieldValue('province')].filter(Boolean).join(', '),
        fieldValue('country')
      ].filter(Boolean);
      const values = {
        property_name: fieldValue('property_name'),
        property_type: propertyTypeName,
        property_contact: [fieldValue('property_email'), fieldValue('property_phone')].filter(Boolean).join(' · '),
        property_address: addressParts.join(', '),
        admin_name: [fieldValue('first_name'), fieldValue('last_name')].filter(Boolean).join(' '),
        username: fieldValue('username'),
        admin_email: fieldValue('email')
      };
      Object.entries(values).forEach(([key, value]) => {
        const output = reviewPanel && reviewPanel.querySelector(`[data-review-value="${key}"]`);
        if (output) output.textContent = value || 'Not provided';
      });
    };
    registrationForm.querySelector('[data-registration-next]')?.addEventListener('click', () => {
      if (!validatePanel(propertyPanel)) return;
      activateStep(2);
    });
    registrationForm.querySelector('[data-registration-back]')?.addEventListener('click', () => activateStep(1));
    registrationForm.querySelector('[data-registration-review]')?.addEventListener('click', () => {
      checkPasswordMatch();
      if (!validatePanel(accountPanel)) return;
      updateReviewSummary();
      activateStep(3);
    });
    registrationForm.querySelector('[data-review-back]')?.addEventListener('click', () => activateStep(2));
    registrationForm.querySelector('[data-review-edit-property]')?.addEventListener('click', () => activateStep(1));
    const password = accountPanel && accountPanel.querySelector('[name="password"]');
    const confirmation = accountPanel && accountPanel.querySelector('[name="password_confirmation"]');
    const checkPasswordMatch = () => {
      if (password && confirmation) confirmation.setCustomValidity(confirmation.value && confirmation.value !== password.value ? 'Passwords do not match.' : '');
      if (confirmation && confirmation.checkValidity()) clearFieldError(confirmation);
    };
    if (password && confirmation) {
      password.addEventListener('input', checkPasswordMatch);
      confirmation.addEventListener('input', checkPasswordMatch);
      registrationForm.addEventListener('submit', event => {
        checkPasswordMatch();
        if (!registrationForm.checkValidity()) {
          event.preventDefault();
          const invalid = Array.from(registrationForm.querySelectorAll('input,select,textarea')).find(field => !field.disabled && !field.checkValidity());
          if (invalid) invalid.reportValidity();
        }
      });
    }
  }
  document.querySelectorAll('[data-password-confirmation]').forEach(confirmation => {
    if (registrationForm && registrationForm.contains(confirmation)) return;
    const form = confirmation.form;
    const password = form && form.querySelector('[data-password-input]');
    if (!password) return;
    const checkMatch = () => {
      confirmation.setCustomValidity(confirmation.value && confirmation.value !== password.value ? 'Passwords do not match.' : '');
      if (confirmation.checkValidity()) clearFieldError(confirmation);
    };
    password.addEventListener('input', checkMatch);
    confirmation.addEventListener('input', checkMatch);
  });
  const resendForm = document.querySelector('[data-resend-form]');
  if (resendForm) {
    const button = resendForm.querySelector('[data-resend-button]');
    const countdown = resendForm.querySelector('[data-resend-countdown]');
    let remaining = Number(resendForm.dataset.resendAfter || 0);
    const updateCooldown = () => {
      if (remaining > 0) {
        button.disabled = true;
        countdown.textContent = `Available in ${remaining}s`;
        remaining -= 1;
      } else {
        button.disabled = false;
        countdown.textContent = '';
      }
    };
    updateCooldown();
    if (remaining > 0) window.setInterval(updateCooldown, 1000);
  }
  const otpInput = document.querySelector('.otp-input');
  if (otpInput) otpInput.addEventListener('input', () => {
    otpInput.value = otpInput.value.replace(/\D/g, '').slice(0, 6);
  });
  const themeSelect = document.querySelector('[data-theme-select]');
  const themeKey = 'imanage-theme-' + document.documentElement.dataset.userId;
  const savedTheme = localStorage.getItem(themeKey);
  if (['light', 'dark', 'system'].includes(savedTheme)) {
    document.documentElement.dataset.theme = savedTheme;
  }
  if (themeSelect) {
    themeSelect.value = ['light', 'dark', 'system'].includes(savedTheme) ? savedTheme : 'system';
    themeSelect.addEventListener('change', () => {
      localStorage.setItem(themeKey, themeSelect.value);
      document.documentElement.dataset.theme = themeSelect.value;
    });
  }
  const profilePhotoInput = document.getElementById('profilePhoto');
  if (profilePhotoInput) profilePhotoInput.addEventListener('change', () => {
    const file = profilePhotoInput.files && profilePhotoInput.files[0];
    if (!file || !file.type.startsWith('image/')) return;
    let preview = document.querySelector('.profile-photo-preview');
    if (!preview || preview.tagName !== 'IMG') {
      const image = document.createElement('img');
      image.className = 'profile-photo-preview';
      image.alt = 'Selected profile photo preview';
      if (preview) preview.replaceWith(image);
      preview = image;
    }
    if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
    preview.dataset.objectUrl = URL.createObjectURL(file);
    preview.src = preview.dataset.objectUrl;
  });
  const search = document.getElementById('tableSearch');
  if (search) search.addEventListener('input', () => {
    const q = search.value.toLowerCase();
    document.querySelectorAll('#dataTable tbody tr').forEach(row => {
      row.hidden = !row.innerText.toLowerCase().includes(q);
    });
  });
  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
      if (!confirm(form.dataset.confirm || 'Are you sure?')) event.preventDefault();
    });
  });
});
