@extends('errors.layout')

@section('code', '419')
@section('icon', 'fa-regular fa-clock')
@section('title', 'انتهت صلاحية جلسة العمل')
@section('message', 'لأسباب أمنية، انتهت صلاحية الصفحة بسبب عدم النشاط لفترة طويلة. يرجى تحديث الصفحة والمحاولة مجدداً.')

@section('actions')
    <button type="button" onclick="window.location.reload()" class="err-btn err-btn-primary">
        <i class="fa-solid fa-rotate-right"></i>
        <span>تحديث الصفحة</span>
    </button>
@endsection
