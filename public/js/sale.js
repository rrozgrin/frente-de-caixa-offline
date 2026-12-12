(() => {
    const container = document.querySelector('[data-sale-products]');
    const error = document.querySelector('[data-sale-error]');
    const total = document.querySelector('[data-sale-total]');
    const list = document.querySelector('[data-sale-items]');
    const cancel = document.querySelector('form[action$="/cancel"] button');
    const finalizeForm = document.querySelector('[data-finalize-form]');
    const finalizeButton = document.querySelector('[data-finalize-button]');
    const paymentMethod = document.querySelector('[data-payment-method]');
    const cashField = document.querySelector('[data-cash-field]');
    const cashInput = document.querySelector('[data-cash-input]');
    const changePreview = document.querySelector('[data-change-preview]');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const formatMoney = (cents) => `R$ ${(cents / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    let queue = Promise.resolve();
    let pending = 0;
    let uncertain = false;
    let saleTotal = Number(total.dataset.cents);

    const updateChange = () => {
        const match = cashInput.value.trim().match(/^(\d{1,10})(?:[,.](\d{1,2}))?$/);
        if (!match) {
            changePreview.textContent = '';
            return;
        }
        const received = Number(match[1]) * 100 + Number((match[2] || '').padEnd(2, '0'));
        changePreview.textContent = received < saleTotal ? 'Valor recebido insuficiente.' : `Troco: ${formatMoney(received - saleTotal)}`;
    };
    cashInput.addEventListener('input', updateChange);
    updateChange();

    const updateCashField = () => {
        cashField.hidden = paymentMethod.value !== 'cash';
        cashInput.required = paymentMethod.value === 'cash';
    };
    paymentMethod.addEventListener('change', updateCashField);
    updateCashField();
    finalizeForm.addEventListener('submit', (event) => {
        if (pending > 0 || uncertain) {
            event.preventDefault();
            return;
        }
        finalizeButton.disabled = true;
        cancel.disabled = true;
        container.querySelectorAll('button, input').forEach((control) => { control.disabled = true; });
    });

    const search = document.querySelector('[data-sale-search]');
    const emptySearch = document.querySelector('[data-search-empty]');
    const normalize = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('pt-BR');
    search.addEventListener('input', () => {
        const query = normalize(search.value.trim());
        let visible = 0;
        container.querySelectorAll('[data-product-id]').forEach((card) => {
            const matches = normalize(card.dataset.search).includes(query);
            card.hidden = !matches;
            if (matches) visible++;
        });
        emptySearch.hidden = !query || visible > 0;
    });

    function enqueue(card, getQuantity) {
        pending++;
        cancel.disabled = true;
        finalizeButton.disabled = true;
        queue = queue.then(async () => {
            if (uncertain) return;
            const input = card.querySelector('[data-quantity]');
            const previous = Number(input.dataset.confirmed ?? input.defaultValue);
            const quantity = getQuantity(previous);
            let receivedResponse = false;
            try {
                const response = await fetch(card.dataset.url, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ quantity }),
                });
                receivedResponse = true;
                const data = await response.json();
                if (!response.ok) throw new Error(data.message || 'Não foi possível atualizar o item.');
                input.value = data.quantity;
                input.dataset.confirmed = data.quantity;
                total.textContent = formatMoney(data.total_cents);
                saleTotal = data.total_cents;
                updateChange();
                list.replaceChildren(...data.items.map((item) => {
                    const element = document.createElement('li');
                    element.textContent = `${item.product_name} — ${item.quantity} × ${formatMoney(item.unit_price_cents)} — subtotal ${formatMoney(item.quantity * item.unit_price_cents)}`;
                    return element;
                }));
                error.textContent = '';
            } catch (failure) {
                input.value = previous;
                if (!receivedResponse) {
                    uncertain = true;
                    container.querySelectorAll('button, input').forEach((control) => { control.disabled = true; });
                    error.textContent = 'Não foi possível confirmar a operação. Atualize a página para recuperar a venda.';
                } else {
                    error.textContent = `${failure.message} Confira a venda antes de continuar.`;
                }
            }
        }).finally(() => { pending--; cancel.disabled = pending > 0 || uncertain; finalizeButton.disabled = pending > 0 || uncertain; });
    }

    search.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || event.isComposing) return;
        event.preventDefault();
        const code = search.value.trim();
        if (!code || uncertain) return;

        const cards = Array.from(container.querySelectorAll('[data-product-id][data-available="1"]'));
        const card = cards.find((item) => item.dataset.barcode === code)
            || cards.find((item) => item.dataset.internalCode === code);
        if (!card) {
            error.textContent = 'Nenhum produto disponível com esse código.';
            return;
        }
        enqueue(card, (previous) => previous + 1);
        search.value = '';
        search.dispatchEvent(new Event('input'));
    });

    container.addEventListener('click', (event) => {
        const button = event.target.closest('[data-change]');
        if (!button) return;
        enqueue(button.closest('[data-product-id]'), (previous) => previous + Number(button.dataset.change));
    });
    container.addEventListener('change', (event) => {
        if (!event.target.matches('[data-quantity]')) return;
        const value = event.target.value;
        enqueue(event.target.closest('[data-product-id]'), () => value === '' ? null : Number(value));
    });
})();
