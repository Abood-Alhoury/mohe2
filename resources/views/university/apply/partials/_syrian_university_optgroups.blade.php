@php
    $publicOnly = !empty($publicOnly);
    $showOther = $showOther ?? true;
@endphp
<option value="">{{ $publicOnly ? '-- اختر الجامعة الحكومية السورية --' : '-- اختر الجامعة السورية --' }}</option>
<optgroup label="الجامعات الحكومية السورية">
    @foreach($publicUnis as $uni)
        <option value="{{ $uni->id }}" {{ (!$isOther && $selectedId == $uni->id) ? 'selected' : '' }}>{{ $uni->name }}</option>
    @endforeach
</optgroup>
@if(!$publicOnly && !empty($privateUnis) && $privateUnis->isNotEmpty())
<optgroup label="الجامعات الخاصة السورية">
    @foreach($privateUnis as $uni)
        <option value="{{ $uni->id }}" {{ (!$isOther && $selectedId == $uni->id) ? 'selected' : '' }}>{{ $uni->name }}</option>
    @endforeach
</optgroup>
@endif
@if(!empty($fallbackUni) && !$publicUnis->contains('id', $fallbackUni->id) && ($publicOnly || empty($privateUnis) || !$privateUnis->contains('id', $fallbackUni->id)))
    <option value="{{ $fallbackUni->id }}" {{ (!$isOther && $selectedId == $fallbackUni->id) ? 'selected' : '' }}>{{ $fallbackUni->name }}</option>
@endif
@if($showOther)
    <option value="other" {{ $isOther ? 'selected' : '' }}>أخرى (كتابة اسم الجامعة يدوياً)</option>
@endif
