@php $customer = $customer ?? new \App\Models\Customer(); @endphp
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
            <input name="{{ $name }}" value="{{ old($name, $customer->{$name}) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @error($name) <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
    @endforeach
    <div>
        <label class="mb-1 block text-sm font-medium">Status do cliente</label>
        <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status', $customer->status?->value) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Status da visita</label>
        <select name="visit_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @foreach ($visitStatuses as $status)
                <option value="{{ $status->value }}" @selected(old('visit_status', $customer->visit_status?->value) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Latitude</label>
        <input name="latitude" value="{{ old('latitude', $customer->latitude) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Somente se conhecida">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Longitude</label>
        <input name="longitude" value="{{ old('longitude', $customer->longitude) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Somente se conhecida">
    </div>
    <div class="md:col-span-2">
        <label class="mb-1 block text-sm font-medium">Observações</label>
        <textarea name="notes" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notes', $customer->notes) }}</textarea>
    </div>
</div>
