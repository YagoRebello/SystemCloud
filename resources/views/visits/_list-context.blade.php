@foreach ($listFilters ?? [] as $key => $value)
    <input type="hidden" name="list[{{ $key }}]" value="{{ $value }}">
@endforeach