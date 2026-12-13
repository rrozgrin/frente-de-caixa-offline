(() => {
    const container = document.querySelector('[data-sale-products]');
    const error = document.querySelector('[data-sale-error]');
    const total = document.querySelector('[data-sale-total]');
    const list = document.querySelector('[data-sale-items]');
    const emptySale = document.querySelector('[data-sale-empty]');
    const itemCount = document.querySelector('[data-sale-count]');
    const saving = document.querySelector('[data-sale-saving]');
    const cancel = document.querySelector('form[action$="/cancel"] button');
    const clearForm = document.querySelector('[data-clear-sale-form]');
    const clearButton = document.querySelector('[data-clear-sale-button]');
    const finalizeForm = document.querySelector('[data-finalize-form]');
    const finalizeButton = document.querySelector('[data-finalize-button]');
    const paymentRows = document.querySelector('[data-payment-rows]');
    const paymentTemplate = document.querySelector('[data-payment-template]');
    const addPayment = document.querySelector('[data-add-payment]');
    const paymentSummary = document.querySelector('[data-payment-summary]');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const formatMoney = (cents) => `R$ ${(cents / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    let queue = Promise.resolve();
    let pending = 0;
    let uncertain = false;
    let saleTotal = Number(total.dataset.cents);

    let nextPaymentIndex = paymentRows.querySelectorAll('[data-payment-row]').length;
    const parseMoney = (value) => {
        const match = value.trim().match(/^(\d{1,10})(?:[,.](\d{1,2}))?$/);
        return match ? Number(match[1]) * 100 + Number((match[2] || '').padEnd(2, '0')) : null;
    };
    const updatePayments = () => {
        const rows = Array.from(paymentRows.querySelectorAll('[data-payment-row]'));
        let sum = 0;
        let complete = true;
        rows.forEach((row) => {
            const cash = row.querySelector('[data-payment-method]').value === 'cash';
            const field = row.querySelector('[data-cash-field]');
            const input = row.querySelector('[data-cash-input]');
            const amountInput = row.querySelector('[data-payment-amount]');
            const preview = row.querySelector('[data-change-preview]');
            const amount = rows.length === 1 && !amountInput.value.trim() ? saleTotal : parseMoney(amountInput.value);
            const received = parseMoney(input.value);
            field.hidden = !cash;
            input.disabled = !cash;
            input.required = cash;
            amountInput.required = rows.length > 1;
            row.querySelector('[data-remove-payment]').hidden = rows.length === 1;
            preview.textContent = !cash || amount === null || received === null ? '' :
                (received < amount ? 'Valor recebido insuficiente.' : `Troco: ${formatMoney(received - amount)}`);
            if (amount === null) complete = false;
            else sum += amount;
        });
        if (rows.length === 1 || !complete) paymentSummary.textContent = '';
        else if (sum === saleTotal) paymentSummary.textContent = 'Valores dos pagamentos conferem com o total.';
        else if (sum < saleTotal) paymentSummary.textContent = `Falta informar: ${formatMoney(saleTotal - sum)}`;
        else paymentSummary.textContent = `Valor excedente: ${formatMoney(sum - saleTotal)}`;
    };
    paymentRows.addEventListener('input', updatePayments);
    paymentRows.addEventListener('change', updatePayments);
    paymentRows.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-payment]');
        if (!button || paymentRows.querySelectorAll('[data-payment-row]').length <= 1) return;
        button.closest('[data-payment-row]').remove();
        updatePayments();
    });
    addPayment.addEventListener('click', () => {
        const fragment = paymentTemplate.content.cloneNode(true);
        fragment.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replace('__INDEX__', String(nextPaymentIndex));
        });
        nextPaymentIndex++;
        paymentRows.append(fragment);
        updatePayments();
    });
    updatePayments();
    finalizeForm.addEventListener('submit', (event) => {
        if (pending > 0 || uncertain) {
            event.preventDefault();
            return;
        }
        finalizeButton.disabled = true;
        cancel.disabled = true;
        clearButton.disabled = true;
        container.querySelectorAll('button, input').forEach((control) => { control.disabled = true; });
    });
    clearForm.addEventListener('submit', (event) => {
        if (pending > 0 || uncertain || !window.confirm('Limpar todos os itens e recomeçar esta venda?')) {
            event.preventDefault();
            return;
        }
        clearButton.disabled = true;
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
        saving.hidden = false;
        cancel.disabled = true;
        clearButton.disabled = true;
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
                updatePayments();
                const units = data.items.reduce((sum, item) => sum + Number(item.quantity), 0);
                itemCount.textContent = `${units} ${units === 1 ? 'item' : 'itens'}`;
                emptySale.hidden = data.items.length > 0;
                list.replaceChildren(...data.items.map((item) => {
                    const element = document.createElement('li');
                    const details = document.createElement('div');
                    const name = document.createElement('strong');
                    const quantity = document.createElement('span');
                    const subtotal = document.createElement('strong');
                    element.className = 'checkout-item';
                    name.className = 'checkout-item__name';
                    name.textContent = item.product_name;
                    quantity.className = 'checkout-item__detail';
                    quantity.textContent = `${item.quantity} × ${formatMoney(item.unit_price_cents)}`;
                    subtotal.className = 'checkout-item__subtotal';
                    subtotal.textContent = formatMoney(item.quantity * item.unit_price_cents);
                    details.append(name, quantity);
                    element.append(details, subtotal);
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
        }).finally(() => { pending--; saving.hidden = pending === 0; cancel.disabled = pending > 0 || uncertain; clearButton.disabled = pending > 0 || uncertain; finalizeButton.disabled = pending > 0 || uncertain; });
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
