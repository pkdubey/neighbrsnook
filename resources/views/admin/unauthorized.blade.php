@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-10">
    <div class="p-5 text-center">
        <div class="text-5xl text-red-600 mb-4">403</div>
        <div class="text-xl font-bold text-gray-800">Access Denied</div>
        <p class="text-gray-600 mt-2">
            You are not authorized to access this page.
        </p>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary mt-5">Go to Dashboard</a>
    </div>
</div>
@endsection
