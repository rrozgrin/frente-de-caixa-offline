<dialog class="payment-drawer" aria-labelledby="payment-title" data-payment-dialog data-reopen="{{ old('payments') ? '1' : '0' }}">
    <div class="payment-drawer__header">
        <div><p class="payment-drawer__eyebrow">VENDA Nº {{ $sale->id }}</p><h2 id="payment-title">Pagamento</h2><p>Adicione as formas usadas para pagar esta venda.</p></div>
        <button class="payment-drawer__close" type="button" aria-label="Fechar pagamento" data-close-payment>×</button>
    </div>
    <div class="payment-drawer__body">
        @if ($errors->any()) <div role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
        <div class="payment-drawer__total"><span>Total da venda</span><strong data-payment-sale-total>R$ {{ number_format(intdiv($sale->total_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($sale->total_cents % 100), 2, '0', STR_PAD_LEFT) }}</strong></div>
        <div class="payment-drawer__entry">
            <h3>Adicionar pagamento</h3>
            <label class="product-form__field">Forma de pagamento
                <select data-payment-method>
                    @foreach ($paymentMethods as $method)<option value="{{ $method->code }}">{{ $method->name }}</option>@endforeach
                </select>
            </label>
            <label class="product-form__field">Valor desta parte
                <input type="text" inputmode="decimal" placeholder="0,00" autocomplete="off" data-payment-amount>
            </label>
            <label class="product-form__field" data-cash-field>Valor recebido em dinheiro
                <input type="text" inputmode="decimal" placeholder="0,00" autocomplete="off" data-cash-input>
                <span class="payment-drawer__hint" data-change-preview aria-live="polite"></span>
            </label>
            <p class="payment-drawer__error" role="alert" data-payment-error hidden></p>
            <button class="payment-drawer__add" type="button" data-add-payment>Adicionar à lista</button>
        </div>
        <form id="finalize-sale" method="post" action="{{ route('sales.finalize', $sale) }}" data-finalize-form>
            @csrf
            <h3>Pagamentos adicionados</h3>
            <div class="payment-drawer__table-wrap"><table class="payment-drawer__table">
                <thead><tr><th scope="col">Forma</th><th scope="col">Valor</th><th scope="col">Recebido</th><th scope="col">Troco</th><th scope="col">Ação</th></tr></thead>
                <tbody data-payment-list></tbody>
            </table></div>
            <p class="payment-drawer__empty" data-payment-empty>Nenhum pagamento adicionado.</p>
            <div class="payment-drawer__summary" aria-live="polite"><span>Valor adicionado <strong data-payment-sum>R$ 0,00</strong></span><span data-payment-summary></span></div>
            <button class="payment-drawer__finish" type="submit" data-finalize-button disabled>Finalizar venda</button>
        </form>
        @php($oldPayments = is_array(old('payments')) ? old('payments') : [])
        @foreach ($oldPayments as $payment)
            @if (is_array($payment))
                <span hidden data-restored-payment data-method="{{ is_scalar($payment['payment_method'] ?? null) ? $payment['payment_method'] : '' }}" data-amount="{{ is_scalar($payment['amount'] ?? null) ? $payment['amount'] : '' }}" data-received="{{ is_scalar($payment['received_amount'] ?? null) ? $payment['received_amount'] : '' }}"></span>
            @endif
        @endforeach
    </div>
</dialog>
