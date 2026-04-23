@extends('admin.layout.app')
@section('content')

<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">App Limits</h2>
    </div>

    <div class="modal-body p-5">
        @if (session('success'))
            <div class="alert alert-success mb-4">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('App.Limit.update') }}" method="POST" enctype="multipart/form-data">
            @csrf

            {{-- Group: Post Settings --}}
            <div class="mb-8">
                <h3 class="text-lg font-semibold mb-4 border-b pb-1">📷 Post Settings</h3>
                <div class="grid grid-cols-2 gap-4">
                    @include('admin.settings.partials.input', ['label' => 'post_image_limit'])
                    @include('admin.settings.partials.input', ['label' => 'post_image_size_mb'])
                    @include('admin.settings.partials.input', ['label' => 'post_video_limit'])
                    @include('admin.settings.partials.input', ['label' => 'post_video_size_mb'])
                </div>
            </div>

            {{-- Group: Event Settings --}}
            <div class="mb-8">
                <h3 class="text-lg font-semibold mb-4 border-b pb-1">🎫 Event Settings</h3>
                <div class="grid grid-cols-2 gap-4">
                    @include('admin.settings.partials.input', ['label' => 'event_image_limit'])
                    @include('admin.settings.partials.input', ['label' => 'event_image_size_mb'])
                </div>
            </div>

            {{-- Group: Business Settings --}}
            <div class="mb-8">
                <h3 class="text-lg font-semibold mb-4 border-b pb-1">🏢 Business Settings</h3>
                <div class="grid grid-cols-2 gap-4">
                    @include('admin.settings.partials.input', ['label' => 'business_image_limit'])
                    @include('admin.settings.partials.input', ['label' => 'business_image_size_mb'])
                    @include('admin.settings.partials.input', ['label' => 'business_doc_limit'])
                    @include('admin.settings.partials.input', ['label' => 'business_doc_size_mb'])
                    @include('admin.settings.partials.input', ['label' => 'business_video_limit'])
                    @include('admin.settings.partials.input', ['label' => 'business_video_size_mb', 'value' => $data->event_image_size_mb])
                </div>
            </div>

            {{-- Group: Notification Settings --}}
            <div class="mb-8">
                <h3 class="text-lg font-semibold mb-4 border-b pb-1">🔔 Notification Settings</h3>
                <div class="grid grid-cols-2 gap-4">
                    @include('admin.settings.partials.input', ['label' => 'auto_delete_notification_days'])
                </div>
            </div>

            {{-- Group: MPK Product Settings --}}
            <div class="mb-8">
                <h3 class="text-lg font-semibold mb-4 border-b pb-1">🛒 MPK Product Settings</h3>
                <div class="grid grid-cols-2 gap-4">
                    @include('admin.settings.partials.input', ['label' => 'mpk_product_image_limit'])
                    @include('admin.settings.partials.input', ['label' => 'mpk_product_image_size_mb'])
                    @include('admin.settings.partials.input', ['label' => 'mpk_product_video_limit'])
                    @include('admin.settings.partials.input', ['label' => 'mpk_product_video_size_mb'])
                </div>
            </div>

            {{-- Group: MPK Wall Limits --}}
            <div class="mb-8">
                <h3 class="text-lg font-semibold mb-4 border-b pb-1">📌 MPK Wall Limits</h3>
                <div class="grid grid-cols-2 gap-4">
                    @include('admin.settings.partials.input', ['label' => 'mpk_today_list_res_wall_limit'])
                    @include('admin.settings.partials.input', ['label' => 'mpk_today_list_days_wall_limit'])
                    @include('admin.settings.partials.input', ['label' => 'mpk_cat_list_res_wall_limit'])
                    @include('admin.settings.partials.input', ['label' => 'mpk_allproduct_list_res_wall_limit'])
                    @include('admin.settings.partials.input', ['label' => 'mpk_allproduct_list_days_wall_limit'])
                    @include('admin.settings.partials.input', ['label' => 'mpk_wishlist_list_res_wall_limit'])
                    @include('admin.settings.partials.input', ['label' => 'mpk_mylist_list_res_wall_limit'])
                </div>
            </div>

            <div class="mt-5">
                <button type="submit" class="btn btn-primary w-32">Submit</button>
            </div>
        </form>
    </div>
</div>

@endsection
