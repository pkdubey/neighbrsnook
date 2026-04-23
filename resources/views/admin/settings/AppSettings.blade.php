@extends('admin.layout.app')
@section('content')

<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">App Settings</h2>
    </div>

    <div class="modal-body p-5">
        @if (session('success'))
        <div class="alert alert-success mb-4">
            {{ session('success') }}
        </div>
        @endif

        <form action="{{ route('App.Settings.update') }}" method="POST" enctype="multipart/form-data">
            @csrf

            {{-- App: App Settings --}}
            <div class="mb-8">
                <h3 class="text-lg font-semibold mb-4 border-b pb-1">📷 App Settings</h3>
                <div class="grid grid-cols-2 gap-4">
                    @include('admin.settings.partials.input', ['label' => 'max_file_upload_count'])
                    @include('admin.settings.partials.input', ['label' => 'max_direct_messages'])
                    @include('admin.settings.partials.input', ['label' => 'image_size_limit_mb'])
                    @include('admin.settings.partials.input', ['label' => 'video_size_limit_mb'])
                    @include('admin.settings.partials.input', ['label' => 'pdf_size_limit_mb'])
                    @include('admin.settings.partials.input_text', ['label' => 'contact_email'])
                </div>
            </div>

            {{-- Social: Social Settings --}}
            <div class="mb-8">
                <h3 class="text-lg font-semibold mb-4 border-b pb-1">🎫 Social Settings</h3>
                <div class="grid grid-cols-2 gap-4">
                    @include('admin.settings.partials.input_text', ['label' => 'facebook_url'])
                    @include('admin.settings.partials.input_text', ['label' => 'twitter_url'])
                    @include('admin.settings.partials.input_text', ['label' => 'instagram_url'])
                    @include('admin.settings.partials.input_text', ['label' => 'website_url'])
                </div>
            </div>

            {{-- Cover Images Settings --}}
            <div class="mb-8">
                <h3 class="text-lg font-semibold mb-4 border-b pb-1">🏢 Cover Images Settings</h3>
                <div class="grid grid-cols-2 gap-6">
                    {{-- Cover Image --}}
                    <div class="input-form">
                        <label for="cover_image_path" class="form-label">Cover Image</label>
                        @if($data->cover_image_path)
                        <div class="mb-2">
                            <img src="{{ asset('storage/' . $data->cover_image_path) }}" alt="Cover Image" class="w-48 h-28 object-cover rounded">
                        </div>
                        @endif
                        <input type="file" name="cover_image_path" id="cover_image_path" class="form-control">
                    </div>

                    {{-- Android Image --}}
                    <div class="input-form">
                        <label for="android_image_path" class="form-label">Android Cover Image</label>
                        @if($data->android_image_path)
                        <div class="mb-2">
                            <img src="{{ asset('storage/' . $data->android_image_path) }}" alt="Android Image" class="w-48 h-28 object-cover rounded">
                        </div>
                        @endif
                        <input type="file" name="android_image_path" id="android_image_path" class="form-control">
                    </div>

                    {{-- iOS Image --}}
                    <div class="input-form">
                        <label for="ios_image_path" class="form-label">iOS Cover Image</label>
                        @if($data->ios_image_path)
                        <div class="mb-2">
                            <img src="{{ asset('storage/' . $data->ios_image_path) }}" alt="iOS Image" class="w-48 h-28 object-cover rounded">
                        </div>
                        @endif
                        <input type="file" name="ios_image_path" id="ios_image_path" class="form-control">
                    </div>
                </div>
            </div>




            <div class="mt-5">
                <button type="submit" class="btn btn-primary w-32">Submit</button>
            </div>
        </form>
    </div>
</div>

@endsection