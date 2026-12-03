@php
    use App\Support\VisitCustomerFields;
    use App\Support\VisitMarketShares;
    use App\Support\VisitReportRow;

    $defaultVisitedAt = $visit?->visited_at
        ? $visit->visited_at->timezone(VisitReportRow::REPORT_TIMEZONE)->format('Y-m-d\TH:i')
        : '';

    $visit = $visit ?? null;
    $customerValues = old('customer', $prefillCustomer ? VisitCustomerFields::toFormArray($prefillCustomer) : []);
    $exhaustValues = old('exhaust_shares', $visit?->exhaust_shares ?? []);
    $catalystValues = old('catalyst_shares', $visit?->catalyst_shares ?? []);
@endphp

<div
    class="space-y-6"
    data-visit-customer-picker
    data-search-url="{{ route('visits.customers.search') }}"
    data-customer-json-url="{{ url('/visits/customers') }}"
    data-initial-customer-id="{{ old('customer_id', $selectedCustomerId) }}"
>
    <input type="hidden" name="customer_id" value="{{ old('customer_id', $selectedCustomerId) }}" data-customer-id-input>

    <section class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
        <h2 class="text-sm font-semibold text-slate-800">Cliente</h2>
        <div>
            <label class="mb-1 block text-sm font-medium">Buscar por código ou nome</label>
            <input
                type="search"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                placeholder="Digite para filtrar..."
                data-customer-search
                autocomplete="off"
            >
        </div>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Código do cliente</label>
                <select data-customer-code-select class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Selecione</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Nome (fantasia / razão)</label>
                <select data-customer-name-select class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Selecione</option>
                </select>
            </div>
        </div>
        @error('customer_id') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
    </section>

    <section class="space-y-3">
        <h2 class="text-sm font-semibold text-slate-800">Dados do cliente</h2>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ([
                'code' => 'Código do cliente',
                'legal_name' => 'Razão social',
                'trade_name' => 'Nome fantasia',
                'cnpj' => 'CNPJ',
                'contact_name' => 'Nome do contato',
                'phone' => 'Telefone',
                'whatsapp' => 'WhatsApp',
                'email' => 'E-mail',
                'zip_code' => 'CEP',
                'state' => 'Estado (UF)',
                'city' => 'Cidade',
                'neighborhood' => 'Bairro',
                'address' => 'Endereço',
                'number' => 'Número',
                'complement' => 'Complemento',
                'region' => 'Região',
                'seller_code' => 'Código do vendedor',
                'seller_name' => 'Vendedor',
            ] as $name => $label)
                <div>
                    <label class="mb-1 block text-sm font-medium">{{ $label }}</label>
                    <input
                        name="customer[{{ $name }}]"
                        value="{{ old("customer.{$name}", $customerValues[$name] ?? '') }}"
                        data-customer-field="{{ $name }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                    @error("customer.{$name}") <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>
    </section>

    <section class="space-y-3" data-visit-datetime-form>
        <h2 class="text-sm font-semibold text-slate-800">Visita</h2>
        <input type="hidden" name="client_timezone" value="" data-client-timezone>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Data e hora</label>
                <input
                    type="datetime-local"
                    name="visited_at"
                    value="{{ old('visited_at', $defaultVisitedAt) }}"
                    @if ($visit?->visited_at) data-utc-iso="{{ $visit->visited_at->toIso8601String() }}" @endif
                    data-visited-at-input
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                >
                @error('visited_at') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Situação</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($visitStatuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $selectedStatus ?? $visit?->status->value) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Quem atende</label>
            <input name="attended_by" data-attended-by-input value="{{ old('attended_by', $visit?->attended_by ?? $prefillCustomer?->seller_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <p class="mt-1 text-xs text-slate-500">No Excel e no PDF, &quot;Quem atende&quot; usa o <strong>vendedor</strong> do cadastro do cliente.</p>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Motivo (se não visitado)</label>
            <input name="skip_reason" value="{{ old('skip_reason', $visit?->skip_reason) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @error('skip_reason') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Observações</label>
            <textarea name="notes" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notes', $visit?->notes) }}</textarea>
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="text-sm font-semibold text-slate-800">Escapamentos (%)</h2>
        <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach (VisitMarketShares::EXHAUST_LABELS as $key => $label)
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">{{ $label }}</label>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        name="exhaust_shares[{{ $key }}]"
                        value="{{ old("exhaust_shares.{$key}", $exhaustValues[$key] ?? '') }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                </div>
            @endforeach
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="text-sm font-semibold text-slate-800">Catalisador (%)</h2>
        <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach (VisitMarketShares::CATALYST_LABELS as $key => $label)
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">{{ $label }}</label>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        name="catalyst_shares[{{ $key }}]"
                        value="{{ old("catalyst_shares.{$key}", $catalystValues[$key] ?? '') }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                </div>
            @endforeach
        </div>
    </section>
</div>