@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">📅 Event Detail</h2>
        <a href="{{ route('admin.events.index') }}" class="text-sm text-blue-600 hover:underline">← Back to List</a>
    </div>

    <div class="p-5">
        <div class="grid grid-cols-12 gap-4">

            <!-- Title -->
            <div class="col-span-12">
                <label class="block font-medium text-sm text-gray-700 mb-1">Title</label>
                <div class="form-control w-full">{{ $event->title }}</div>
            </div>

            <!-- Neighborhood -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Neighborhood</label>
                <div class="form-control w-full">{{ $event->neighborhood->name ?? 'N/A' }}</div>
            </div>

            <!-- Created By -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Created By</label>
                <div class="form-control w-full">
                    {{ $event->user->name ?? 'N/A' }} 
                </div>
            </div>

            <!-- Event Date -->
            <div class="col-span-12 md:col-span-4">
                <label class="block font-medium text-sm text-gray-700 mb-1">Event Date</label>
                <div class="form-control w-full">{{ \Carbon\Carbon::parse($event->event_date)->format('d M, Y') }}</div>
            </div>

            <!-- Start Time -->
            <div class="col-span-12 md:col-span-4">
                <label class="block font-medium text-sm text-gray-700 mb-1">Start Time</label>
                <div class="form-control w-full">{{ $event->event_start_time }}</div>
            </div>

            <!-- End Time -->
            <div class="col-span-12 md:col-span-4">
                <label class="block font-medium text-sm text-gray-700 mb-1">End Time</label>
                <div class="form-control w-full">{{ $event->event_end_time }}</div>
            </div>

            <!-- Status -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Status</label>
                <div class="form-control w-full">
                    @if($event->status)
                    <span class="badge bg-success">Active</span>
                    @else
                    <span class="badge bg-danger">Inactive</span>
                    @endif
                </div>
            </div>

            <!-- Created At -->
            <div class="col-span-12 md:col-span-6">
                <label class="block font-medium text-sm text-gray-700 mb-1">Created At</label>
                <div class="form-control w-full">{{ $event->created_at->format('d M, Y h:i A') }}</div>
            </div>

            <!-- Address -->
            <div class="col-span-12">
                <label class="block font-medium text-sm text-gray-700 mb-1">Address</label>
                <div class="form-control w-full">
                    {{ $event->address_line_one }}<br>
                    {{ $event->address_line_two }}
                </div>
            </div>

            <!-- Cover Image -->
            @if($event->cover_image)
            <div class="col-span-12 mt-4">
                <label class="block font-medium text-sm text-gray-700 mb-1">Cover Image</label>
                <div>
                    <img src="{{ asset('storage/' . $event->cover_image) }}" class="w-40 h-40 object-cover rounded shadow">
                </div>
            </div>
            @endif

            <!-- Detail -->
            <div class="col-span-12 mt-4">
                <label class="block font-medium text-sm text-gray-700 mb-1">Event Details</label>
                <textarea disabled rows="6" class="form-control w-full bg-gray-100 border border-gray-300 rounded p-3 text-sm resize-none">
                {{ $event->event_detail }}
                </textarea>
            </div>

            <!-- Participants -->
            @if($event->Joins->count())
            <div class="col-span-12 mt-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-2">👥 Participants ({{ $event->Joins->count() }})</h3>
                <table class="table w-full text-sm border">
                    <thead>
                        <tr>
                            <th class="border px-2 py-1">User ID</th>
                            <th class="border px-2 py-1">Name</th>
                            <th class="border px-2 py-1">Neighborhood</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($event->Joins as $join)
                        <tr>
                            <td class="border px-2 py-1">{{ $join->user->id ?? 'N/A' }}</td>
                            <td class="border px-2 py-1">{{ $join->user->name ?? '' }}</td>
                            <td class="border px-2 py-1">{{ $join->user->neighborhood->name ?? 'N/A' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

            <!-- Likes -->
            <!-- Likes -->
            @if($event->Likes->count())
            <div class="col-span-12 mt-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-2">❤️ Likes ({{ $event->Likes->count() }})</h3>
                <div class="overflow-x-auto">
                    <table class="table-auto w-full border text-sm">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border px-3 py-2 text-left">#</th>
                                <th class="border px-3 py-2 text-left">User ID</th>
                                <th class="border px-3 py-2 text-left">Name</th>
                                <th class="border px-3 py-2 text-left">Neighborhood</th>
                                <th class="border px-3 py-2 text-left">Liked At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($event->Likes as $index => $like)
                            <tr>
                                <td class="border px-3 py-2">{{ $index + 1 }}</td>
                                <td class="border px-3 py-2">{{ $like->user->id ?? 'N/A' }}</td>
                                <td class="border px-3 py-2">{{ $like->user->first_name ?? '' }} {{ $like->user->last_name ?? '' }}</td>
                                <td class="border px-3 py-2">{{ $like->user->neighborhood->name ?? 'N/A' }}</td>
                                <td class="border px-3 py-2">{{ $like->created_at->format('d M, Y h:i A') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif


            <!-- Comments -->
            @if($event->Comments->count())
            <div class="col-span-12 mt-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-2">💬 Comments ({{ $event->Comments->count() }})</h3>
                <div class="overflow-x-auto">
                    <table class="table-auto w-full border text-sm">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border px-3 py-2">#</th>
                                <th class="border px-3 py-2">User ID</th>
                                <th class="border px-3 py-2">Name</th>
                                <th class="border px-3 py-2">Neighborhood</th>
                                <th class="border px-3 py-2">Comment</th>
                                <th class="border px-3 py-2">Commented At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($event->Comments as $index => $comment)
                            <tr>
                                <td class="border px-3 py-2">{{ $index + 1 }}</td>
                                <td class="border px-3 py-2">{{ $comment->user->id ?? 'N/A' }}</td>
                                <td class="border px-3 py-2">{{ $comment->user->first_name ?? '' }} {{ $comment->user->last_name ?? '' }}</td>
                                <td class="border px-3 py-2">{{ $comment->user->neighborhood->name ?? 'N/A' }}</td>
                                <td class="border px-3 py-2">{{ $comment->comment }}</td>
                                <td class="border px-3 py-2">{{ $comment->created_at->format('d M, Y h:i A') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            <!-- Favourites -->
            @if($event->favourites->count())
            <div class="col-span-12 mt-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-2">⭐ Favourites ({{ $event->favourites->count() }})</h3>
                <div class="overflow-x-auto">
                    <table class="table-auto w-full border text-sm">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border px-3 py-2 text-left">#</th>
                                <th class="border px-3 py-2 text-left">User ID</th>
                                <th class="border px-3 py-2 text-left">Name</th>
                                <th class="border px-3 py-2 text-left">Neighborhood</th>
                                <th class="border px-3 py-2 text-left">Added At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($event->favourites as $index => $fav)
                            <tr>
                                <td class="border px-3 py-2">{{ $index + 1 }}</td>
                                <td class="border px-3 py-2">{{ $fav->user->id ?? 'N/A' }}</td>
                                <td class="border px-3 py-2">{{ $fav->user->first_name ?? '' }} {{ $fav->user->last_name ?? '' }}</td>
                                <td class="border px-3 py-2">{{ $fav->user->neighborhood->name ?? 'N/A' }}</td>
                                <td class="border px-3 py-2">{{ $fav->created_at->format('d M, Y h:i A') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif


            @if($event->Images->count())
            <div class="col-span-12 mt-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">🖼 Uploaded Images ({{ $event->Images->count() }})</h3>

                <div class="row">
                    @foreach($event->Images as $img)
                    <div class="col-md-4 mb-4">
                        <div class="card shadow-sm text-center">
<a href="#" class="image-click"
    data-img="{{ asset('/storage/' . $img->image_path) }}"
    data-name="{{ $img->user->first_name ?? '' }} {{ $img->user->last_name ?? '' }}"
    data-id="{{ $img->user->id ?? 'N/A' }}"
    data-toggle="modal"
    data-target="#image-preview-modal">
    <img src="{{ asset('/storage/' . $img->image_path) }}"
        alt="Event Image"
        class="card-img-top img-thumbnail"
        style="object-fit: cover; height: 180px; cursor: pointer;">
</a>
                            <div class="card-body py-2">
                                <h6 class="mb-1">{{ $img->user->first_name ?? '' }} {{ $img->user->last_name ?? '' }}</h6>
                                <small class="text-muted">ID: {{ $img->user->id ?? 'N/A' }}</small>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- BEGIN: Image Preview Modal -->
            <div id="image-preview-modal" class="modal fade" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content p-3">
                        <div class="modal-header">
                            <h5 class="modal-title" id="preview-title">Image Preview</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"
                                style="position: absolute; top: 10px; right: 15px; color: #ff0000; font-size: 1.5rem;">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body text-center">
                            <img id="preview-image" src="" style="max-height: 500px; width: auto;" class="img-fluid rounded shadow mb-3" alt="Zoom Image">
                            <div class="text-sm text-gray-800 font-semibold" id="preview-user-name"></div>
                            <div class="text-xs text-gray-500" id="preview-user-id"></div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- END: Image Preview Modal -->
<script>
    $(document).ready(function() {
        $('.image-click').on('click', function(event) {
            event.preventDefault();
            const imgSrc = $(this).data('img');
            const userName = $(this).data('name');
            const userId = $(this).data('id');

            $('#preview-image').attr('src', imgSrc);
            $('#preview-user-name').text(userName);
            $('#preview-user-id').text('User ID: ' + userId);
        });
    });
</script>



            @endif




        </div>

        <!-- Delete Button -->
        <div class="mt-6 text-right">
            <form action="{{ route('admin.events.destroy', $event->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this event?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">
                    🗑 Delete Event
                </button>
            </form>
        </div>
    </div>
</div>
@endsection