<?php

namespace App\Http\Controllers;

use App\Enums\VisitStatus;
use App\Http\Requests\VisitRequest;
use App\Models\Customer;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VisitController extends Controller
{
    public function index(Request $request): View
    {
        $visits = Visit::query()
            ->with('customer')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('visited_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('visited_at', '<=', $request->date('to')))
            ->when($request->filled('customer_id'), fn ($query) => $query->where('customer_id', $request->integer('customer_id')))
            ->latest('visited_at')
            ->paginate(20)
            ->withQueryString();

        return view('visits.index', [
            'visits' => $visits,
            'visitStatuses' => VisitStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('visits.create', [
            'customers' => Customer::query()->orderByRaw('COALESCE(trade_name, legal_name, code)')->get(),
            'visitStatuses' => VisitStatus::cases(),
            'selectedCustomerId' => $request->integer('customer_id') ?: null,
            'selectedStatus' => $request->string('status')->toString() ?: VisitStatus::Visited->value,
        ]);
    }

    public function store(VisitRequest $request): RedirectResponse
    {
        $visit = Visit::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        $visit->customer->update([
            'visit_status' => $visit->status,
        ]);

        return redirect()->route('customers.show', $visit->customer)->with('status', 'Visita registrada.');
    }

    public function edit(Visit $visit): View
    {
        return view('visits.edit', [
            'visit' => $visit->load('customer'),
            'visitStatuses' => VisitStatus::cases(),
        ]);
    }

    public function update(Request $request, Visit $visit): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string'],
            'attended_by' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:'.implode(',', array_column(VisitStatus::cases(), 'value'))],
            'skip_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $visit->update($data);
        $visit->customer->update(['visit_status' => $visit->status]);

        return redirect()->route('visits.index')->with('status', 'Visita atualizada.');
    }
}
