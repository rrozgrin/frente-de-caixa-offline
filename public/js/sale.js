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
    const paymentDialog = document.querySelector('[data-payment-dialog]');
    const openPayment = document.querySelector('[data-open-payment]');
    const closePayment = document.querySelector('[data-close-payment]');
    const method = document.querySelector('[data-payment-method]');
    const amountInput = document.querySelector('[data-payment-amount]');
    const cashField = document.querySelector('[data-cash-field]');
    const cashInput = document.querySelector('[data-cash-input]');
    const changePreview = document.querySelector('[data-change-preview]');
    const addPayment = document.querySelector('[data-add-payment]');
    const paymentList = document.querySelector('[data-payment-list]');
    const paymentEmpty = document.querySelector('[data-payment-empty]');
    const paymentError = document.querySelector('[data-payment-error]');
    const paymentSummary = document.querySelector('[data-payment-summary]');
    const paymentSum = document.querySelector('[data-payment-sum]');
    const paymentSaleTotal = document.querySelector('[data-payment-sale-total]');
    const saleDateDisplay = document.querySelector('[data-sale-date-display]');
    const saleDateEditor = document.querySelector('[data-sale-date-editor]');
    const saleDateInput = document.querySelector('[data-sale-date-input]');
    const saleDateText = document.querySelector('[data-sale-date-text]');
    saleDateDisplay.addEventListener('click', () => {
        saleDateDisplay.hidden = true;
        saleDateEditor.hidden = false;
        saleDateInput.focus();
        try { saleDateInput.showPicker?.(); } catch (_) { /* The date field remains usable. */ }
    });
    saleDateInput.addEventListener('change', () => {
        if (!saleDateInput.value || !saleDateInput.validity.valid) return;
        const [year, month, day] = saleDateInput.value.split('-');
        saleDateText.textContent = `${day}/${month}/${year}`;
        saleDateEditor.hidden = true;
        saleDateDisplay.hidden = false;
    });
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const formatMoney = (cents) => `R$ ${(cents / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    const inputMoney = (cents) => `${Math.floor(cents / 100)},${String(cents % 100).padStart(2, '0')}`;
    const parseMoney = (value) => {
        const match = value.trim().match(/^(\d{1,10})(?:[,.](\d{1,2}))?$/);
        return match ? Number(match[1]) * 100 + Number((match[2] || '').padEnd(2, '0')) : null;
    };
    let queue = Promise.resolve();
    let pending = 0;
    let uncertain = false;
    let submitting = false;
    let saleTotal = Number(total.dataset.cents);
    let payments = [];

    const paymentTotal = () => payments.reduce((sum, payment) => sum + payment.amount, 0);
    const updateDraft = () => {
        const isCash = method.value === 'cash';
        cashField.hidden = !isCash;
        const amount = parseMoney(amountInput.value);
        const received = parseMoney(cashInput.value);
        changePreview.textContent = !isCash || amount === null || received === null ? '' :
            (received < amount ? 'Valor recebido insuficiente.' : `Troco: ${formatMoney(received - amount)}`);
    };
    const updatePayments = () => {
        const sum = paymentTotal();
        const invalidCash = payments.some((payment) => payment.received !== null && payment.received < payment.amount);
        paymentSaleTotal.textContent = formatMoney(saleTotal);
        paymentSum.textContent = formatMoney(sum);
        paymentEmpty.hidden = payments.length > 0;
        paymentSummary.textContent = invalidCash ? 'Revise o valor recebido em dinheiro.' : sum === saleTotal && payments.length > 0 ? 'Pagamento completo.' :
            (sum > saleTotal ? `Valor excedente: ${formatMoney(sum - saleTotal)}` : `Falta pagar: ${formatMoney(saleTotal - sum)}`);
        finalizeButton.disabled = pending > 0 || uncertain || submitting || invalidCash || payments.length === 0 || sum !== saleTotal;
        updateDraft();
    };
    const renderPayments = () => {
        paymentList.replaceChildren(...payments.map((payment, index) => {
            const row = document.createElement('tr');
            const methodCell = document.createElement('td');
            const amountCell = document.createElement('td');
            const receivedCell = document.createElement('td');
            const changeCell = document.createElement('td');
            const actionCell = document.createElement('td');
            methodCell.textContent = payment.label;
            amountCell.textContent = formatMoney(payment.amount);
            receivedCell.textContent = payment.received === null ? '—' : formatMoney(payment.received);
            changeCell.textContent = payment.received === null ? '—' : payment.received < payment.amount ? 'Insuficiente' : formatMoney(payment.received - payment.amount);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'payment-drawer__remove';
            remove.textContent = 'Remover';
            remove.setAttribute('aria-label', `Remover pagamento ${payment.label} de ${formatMoney(payment.amount)}`);
            remove.addEventListener('click', () => {
                payments.splice(index, 1);
                renderPayments();
            });
            actionCell.append(remove);
            row.append(methodCell, amountCell, receivedCell, changeCell, actionCell);
            const values = { payment_method: payment.method, amount: inputMoney(payment.amount) };
            if (payment.received !== null) values.received_amount = inputMoney(payment.received);
            Object.entries(values).forEach(([key, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `payments[${index}][${key}]`;
                input.value = value;
                actionCell.append(input);
            });
            return row;
        }));
        updatePayments();
    };
    document.querySelectorAll('[data-restored-payment]').forEach((row, index, all) => {
        const option = Array.from(method.options).find((item) => item.value === row.dataset.method);
        const amount = row.dataset.amount === '' && all.length === 1 ? saleTotal : parseMoney(row.dataset.amount);
        const received = row.dataset.method === 'cash' ? parseMoney(row.dataset.received) : null;
        if (option && amount !== null && (row.dataset.method !== 'cash' || received !== null)) {
            payments.push({ method: option.value, label: option.textContent, amount, received });
        } else {
            paymentError.hidden = false;
            paymentError.textContent = 'Confira e adicione novamente os pagamentos com dados inválidos.';
        }
    });
    renderPayments();
    method.addEventListener('change', updateDraft);
    amountInput.addEventListener('input', updateDraft);
    cashInput.addEventListener('input', updateDraft);
    openPayment.addEventListener('click', () => {
        if (pending > 0 || uncertain || submitting) return;
        const remaining = saleTotal - paymentTotal();
        if (!amountInput.value && remaining >= 0) amountInput.value = inputMoney(remaining);
        updatePayments();
        paymentDialog.showModal();
        method.focus();
    });
    closePayment.addEventListener('click', () => paymentDialog.close());
    paymentDialog.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && (event.target === amountInput || event.target === cashInput || event.target === method)) {
            event.preventDefault();
            addPayment.click();
        }
    });
    addPayment.addEventListener('click', () => {
        const amount = parseMoney(amountInput.value);
        const received = method.value === 'cash' ? parseMoney(cashInput.value) : null;
        let message = '';
        if (amount === null) message = 'Informe um valor válido para esta parte.';
        else if (paymentTotal() + amount > saleTotal) message = 'O valor ultrapassa o total da venda.';
        else if (method.value === 'cash' && (received === null || received < amount)) message = 'Informe o valor recebido em dinheiro, igual ou maior que esta parte.';
        if (message) {
            paymentError.textContent = message;
            paymentError.hidden = false;
            return;
        }
        paymentError.hidden = true;
        payments.push({ method: method.value, label: method.selectedOptions[0].textContent, amount, received });
        amountInput.value = '';
        cashInput.value = '';
        renderPayments();
        const remaining = saleTotal - paymentTotal();
        if (remaining > 0) amountInput.value = inputMoney(remaining);
        updateDraft();
    });
    if (paymentDialog.dataset.reopen === '1') paymentDialog.showModal();
    finalizeForm.addEventListener('submit', (event) => {
        if (pending > 0 || uncertain || submitting || payments.length === 0 || paymentTotal() !== saleTotal || payments.some((payment) => payment.received !== null && payment.received < payment.amount)) {
            event.preventDefault();
            return;
        }
        submitting = true;
        finalizeButton.disabled = true;
        openPayment.disabled = true;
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
        openPayment.disabled = true;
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
        openPayment.disabled = true;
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
        }).finally(() => { pending--; saving.hidden = pending === 0; cancel.disabled = pending > 0 || uncertain; clearButton.disabled = pending > 0 || uncertain; openPayment.disabled = pending > 0 || uncertain; updatePayments(); });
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
