@extends('errors.layout')

@section('code', '500')
@section('icon', 'fa-solid fa-server')
@section('title', 'حدث خطأ تقني غير متوقع')
@section('message', 'تعذر إتمام طلبك في هذه اللحظة وتم تسجيل تفاصيل الخطأ تلقائياً في سجل النظام لمراجعته. يرجى المحاولة مجدداً بعد لحظات.')

@section('actions')
    <button type="button" onclick="window.location.reload()" class="err-btn err-btn-secondary">
        <i class="fa-solid fa-rotate-right"></i>
        <span>إعادة المحاولة</span>
    </button>
@endsection
