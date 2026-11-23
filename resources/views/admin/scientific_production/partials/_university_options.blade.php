@php
    $valueField = $valueField ?? 'id';
    $selectedValue = (string) ($selectedValue ?? '');
@endphp
@foreach($universitiesGrouped as $groupLabel => $groupItems)
    <optgroup label="{{ $groupLabel }}">
        @foreach($groupItems as $uni)
            @php
                $optVal = $valueField === 'name' ? (string) $uni->name : (string) $uni->id;
                $optLabel = $uni->official_label ?? $uni->name;
            @endphp
            <option value="{{ $optVal }}" {{ $selectedValue !== '' && $selectedValue === $optVal ? 'selected' : '' }}>
                {{ $optLabel }}
            </option>
        @endforeach
    </optgroup>
@endforeach
