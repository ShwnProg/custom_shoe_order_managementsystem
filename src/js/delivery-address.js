(() => {
    const form = document.querySelector('[data-address-form]');
    if (!form) return;
    const area = form.querySelector('[data-address-area]');
    const city = form.querySelector('[data-address-city]');
    const barangay = form.querySelector('[data-address-barangay]');
    const feedback = form.querySelector('[data-address-feedback]');
    const status = form.querySelector('[data-address-status]');
    const retry = form.querySelector('[data-address-retry]');
    const save = form.querySelector('[data-address-save]');
    const api = new URL(form.dataset.localitiesUrl, location.href);
    const sort = new Intl.Collator('en-PH', { numeric: true, sensitivity: 'base' });
    let cityRequest = 0;
    let barangayRequest = 0;
    let retryLookup;

    function populate(field, placeholder, items = [], selected = '') {
        field.replaceChildren(new Option(placeholder, ''));
        items.sort((a, b) => sort.compare(a.name, b.name));
        for (const { code, name } of items) field.add(new Option(name, code));
        field.value = items.some(item => item.code === selected) ? selected : '';
    }

    async function lookup(url) {
        const response = await fetch(url, { signal: AbortSignal.timeout(8000), headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Location lookup failed');
        return response.json();
    }

    function showError(message, reload) {
        status.textContent = message;
        retryLookup = reload;
        feedback.hidden = false;
    }

    async function loadBarangays(selected = '') {
        const version = ++barangayRequest;
        feedback.hidden = true;
        save.disabled = true;
        barangay.disabled = true;
        if (!city.value) {
            populate(barangay, 'Choose a city or municipality first');
            return;
        }
        const url = new URL(api);
        url.searchParams.set('city', city.value);
        populate(barangay, 'Loading barangays…');
        try {
            const items = await lookup(url);
            if (version !== barangayRequest) return;
            populate(barangay, 'Choose a barangay', items, selected);
            barangay.disabled = false;
            save.disabled = !barangay.value;
        } catch {
            if (version !== barangayRequest) return;
            populate(barangay, 'Barangays unavailable');
            showError('Barangays could not be loaded. Try again.', () => loadBarangays(selected));
        }
    }

    async function loadCities(selectedCity = '', selectedBarangay = '') {
        const version = ++cityRequest;
        city.disabled = true;
        populate(city, 'Choose a province or area first');
        loadBarangays();
        if (!area.value) return;

        const url = new URL(api);
        url.searchParams.set('area', area.value);
        populate(city, 'Loading cities and municipalities…');
        try {
            const items = await lookup(url);
            if (version !== cityRequest) return;
            populate(city, 'Choose a city or municipality', items, selectedCity);
            city.disabled = false;
            await loadBarangays(selectedBarangay);
        } catch {
            if (version !== cityRequest) return;
            populate(city, 'Cities and municipalities unavailable');
            showError('Cities and municipalities could not be loaded. Try again.', () => loadCities(selectedCity, selectedBarangay));
        }
    }

    area.addEventListener('change', () => loadCities());
    city.addEventListener('change', () => loadBarangays());
    barangay.addEventListener('change', () => { save.disabled = !barangay.value; });
    retry.addEventListener('click', () => retryLookup?.());
    loadCities(city.dataset.selected, barangay.dataset.selected);
})();
