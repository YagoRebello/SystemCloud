@push('scripts')
<script>
(function () {
    var form = document.querySelector('form');
    var method = document.querySelector('[name="payment_method"]');
    var account = document.querySelector('[name="account_id"]');
    var card = document.querySelector('[name="card_id"]');

    function syncRequiredFields() {
        var credit = method && method.value === 'credit_card';
        if (account) {
            account.required = !credit;
            account.setCustomValidity(!credit && account.value === '' ? 'Selecione a conta.' : '');
        }
        if (card) {
            card.required = credit;
            card.setCustomValidity(credit && card.value === '' ? 'Selecione o cartão.' : '');
        }
    }

    method?.addEventListener('change', syncRequiredFields);
    account?.addEventListener('change', syncRequiredFields);
    card?.addEventListener('change', syncRequiredFields);
    form?.addEventListener('submit', syncRequiredFields, true);
    syncRequiredFields();
})();
</script>
@endpush