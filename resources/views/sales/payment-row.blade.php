<fieldset class="payment-row" data-payment-row>
    <legend>Pagamento</legend>
    <label class="product-form__field">Forma de pagamento
        <select name="payments[{{ $index }}][payment_method]" data-payment-method>
            @foreach ($paymentMethods as $method)
                <option value="{{ $method->code }}" @selected(($payment['payment_method'] ?? 'cash') === $method->code)>{{ $method->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="product-form__field">Valor desta parte
        <input name="payments[{{ $index }}][amount]" inputmode="decimal" placeholder="Total da venda" value="{{ $payment['amount'] ?? '' }}" data-payment-amount>
    </label>
    <label class="product-form__field" data-cash-field>Valor recebido em dinheiro
        <input name="payments[{{ $index }}][received_amount]" inputmode="decimal" placeholder="0,00" value="{{ $payment['received_amount'] ?? '' }}" data-cash-input>
        <span data-change-preview></span>
    </label>
    <button type="button" data-remove-payment>Remover forma de pagamento</button>
</fieldset>
