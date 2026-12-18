@once
    @push('scripts')
        <script>
            (() => {
                const baseLabel = @json(ui_phrase('Cancellation Fee'));
                const syncCancellationField = (select) => {
                    const itemId = select?.dataset?.itemId;
                    if (!itemId) return;
                    const form = select.closest('form');
                    const badge = form?.querySelector('[data-money-badge="1"]');
                    const label = document.getElementById(`cancel-fee-label-${itemId}`);
                    const currency = select.dataset.currencyBadge || 'IDR';
                    const isPercent = String(select.value || '').toLowerCase() === 'percent';
                    if (badge) {
                        badge.textContent = isPercent ? '%' : currency;
                        badge.dataset.moneyBadgeDefault = currency;
                    }
                    if (label) label.textContent = isPercent ? `${baseLabel} (%)` : baseLabel;
                };

                const syncCancellationFeeBadges = () => {
                    document.querySelectorAll('select[data-cancel-fee-type]').forEach((select) => {
                        syncCancellationField(select);
                    });
                };

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', syncCancellationFeeBadges);
                } else {
                    syncCancellationFeeBadges();
                }

                document.addEventListener('open-modal', () => {
                    setTimeout(syncCancellationFeeBadges, 0);
                });

                document.addEventListener('change', (event) => {
                    const target = event.target;
                    if (target && target.matches('select[data-cancel-fee-type]')) {
                        syncCancellationField(target);
                    }
                });

                document.addEventListener('input', (event) => {
                    const target = event.target;
                    if (target && target.matches('select[data-cancel-fee-type]')) {
                        syncCancellationField(target);
                    }
                });

                document.querySelectorAll('[data-extra-edit-form]').forEach((form) => {
                    const category = form.querySelector('[data-edit-category]');
                    const selector = form.querySelector('[data-edit-selector]');
                    const source = form.querySelector('[data-edit-source]');
                    const entry = form.querySelector('[data-edit-entry]');
                    const catalogId = form.querySelector('[data-edit-catalog-id]');
                    const vendorId = form.querySelector('[data-edit-vendor-id]');
                    const options = form.querySelector('[data-edit-options]');
                    const description = form.querySelector('[data-edit-description]');
                    const provider = form.querySelector('[data-edit-provider]');
                    const feedback = form.querySelector('[data-edit-feedback]');
                    const day = form.querySelector('[data-edit-day]');
                    const price = form.querySelector('[name="unit_price"]');
                    let catalogItems = [];
                    let request;
                    let debounce;
                    let initialLoad = true;
                    let loaded = false;

                    const updateSelection = (preservePrice = false) => {
                        const parts = selector.value.split(',').map((part) => part.trim()).filter(Boolean);
                        const normalized = parts.map((part) => part.toLocaleLowerCase());
                        const option = Array.from(options.options).find((candidate) => {
                            const candidateParts = candidate.value.split(',').map((part) => part.trim().toLocaleLowerCase());
                            return normalized.length > 0 && normalized[0] === candidateParts[0]
                                && (!normalized[1] || normalized[1] === candidateParts[1])
                                && (!normalized[2] || candidateParts.slice(2).join(', ') === normalized.slice(2).join(', '));
                        });
                        const selected = option ? catalogItems.find((item) => String(item.id) === option.dataset.serviceId) : null;
                        source.value = selected ? 'catalog' : 'manual';
                        entry.value = selector.value.trim();
                        catalogId.value = selected?.id || '';
                        vendorId.value = selected?.vendor_id || '';
                        description.readOnly = Boolean(selected);
                        if (selected) {
                            description.value = selected.label;
                            provider.value = selected.vendor_name || '';
                            if (!preservePrice && Number(selected.default_price) > 0 && price) price.value = selected.default_price;
                        } else if (parts.length) {
                            description.value = parts[0];
                            provider.value = parts[1] || '';
                        }
                    };

                    const loadCatalog = async () => {
                        if (!category.value) return;
                        request?.abort();
                        request = new AbortController();
                        const firstPart = selector.value.split(',')[0]?.trim() || '';
                        const params = new URLSearchParams({ category: category.value, q: firstPart });
                        const serviceDate = day.selectedOptions[0]?.dataset.serviceDate;
                        if (serviceDate) params.set('service_date', serviceDate);
                        feedback.textContent = @json(ui_phrase('Loading services...'));
                        try {
                            const response = await fetch(`${form.dataset.serviceCatalogUrl}?${params.toString()}`, {
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                signal: request.signal,
                            });
                            if (!response.ok) throw new Error('catalog');
                            const payload = await response.json();
                            catalogItems = Array.isArray(payload.items) ? payload.items : [];
                            loaded = true;
                            options.innerHTML = '';
                            catalogItems.forEach((item) => {
                                const label = [item.label, item.vendor_name, item.location].filter(Boolean).join(', ');
                                const option = new Option(label);
                                option.dataset.serviceId = String(item.id);
                                options.append(option);
                            });
                            feedback.textContent = catalogItems.length
                                ? @json(ui_phrase('Matching active services are shown as references. If none match, enter the new service details.'))
                                : @json(ui_phrase('No matching active service. The entered service details will be saved.'));
                            updateSelection(initialLoad);
                            initialLoad = false;
                        } catch (error) {
                            if (error.name !== 'AbortError') feedback.textContent = @json(ui_phrase('Unable to load services. Try again.'));
                        }
                    };

                    selector.addEventListener('input', () => {
                        updateSelection();
                        clearTimeout(debounce);
                        debounce = setTimeout(loadCatalog, 250);
                    });
                    category.addEventListener('change', () => {
                        selector.value = '';
                        description.value = '';
                        description.readOnly = false;
                        provider.value = '';
                        catalogId.value = '';
                        vendorId.value = '';
                        source.value = 'manual';
                        initialLoad = false;
                        loaded = false;
                        loadCatalog();
                    });
                    day.addEventListener('change', () => {
                        if (category.value === 'hotels') loadCatalog();
                    });
                    form.addEventListener('submit', (event) => {
                        if (!description.value.trim()) {
                            event.preventDefault();
                            feedback.textContent = @json(ui_phrase('Enter a service name before saving.'));
                            selector.focus();
                        }
                    });
                    selector.addEventListener('focus', () => {
                        if (!loaded) loadCatalog();
                    });
                });
            })();
        </script>
    @endpush
@endonce
