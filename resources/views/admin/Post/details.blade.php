@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3">
    <div class="p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Post Details</h2>
    </div>

    <div class="p-5">
        <table class="w-full border-collapse border border-gray-300">
            <tbody>
                <tr>
                    <td class="border p-2 font-bold">Posted By:</td>
                    <td class="border p-2">
                        {{ $post->user->name ?? 'Unknown' }}
                    </td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Message:</td>
                    <td class="border p-2">{{ $post->message }}</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Neighbourhood:</td>
                    <td class="border p-2">
                        {{ $post->user->Neighborhood->name ?? 'Not Found' }}
                    </td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Created On:</td>
                    <td class="border p-2">{{ $post->created_at->format('d-m-Y') }}</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Total Likes:</td>
                    <td class="border p-2">{{ $post->interactions->where('like_status', 1)->count() }}</td>
                </tr>

                <tr>
                    <td class="border p-2 font-bold">Total Comments:</td>
                    <td class="border p-2">{{ $post->comments->count() }}</td>
                </tr>
                <tr>
                    <td class="border p-2 font-bold">Images:</td>
                    <td class="border p-2">
                        @if ($post->images->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            @foreach ($post->images as $image)


                            <img src="{{ Storage::url($image->image_url) }}" alt="Post Image"
                                class="border rounded" style="width: 100px; height: 100px; object-fit: cover;">


                            <!--                            
                            <video class="border rounded"
                                style="width: 100px; height: 100px; object-fit: cover;" controls>
                                <source src="{{ asset('storage/' . $image->path) }}" type="video/mp4">
                                Your browser does not support the video tag.
                            </video> -->

                            @endforeach
                        </div>
                        @else
                        <span class="text-gray-500">No images available</span>
                        @endif
                    </td>


                </tr>
                <tr>
                <td class="border p-2 font-bold">Videos:</td>
                    <td class="border p-2">
                        @if ($post->videos->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            @foreach ($post->videos as $video)
                            <video class="border rounded" style="width: 300px; height: 150px; object-fit: cover;" controls>
                                <source src="{{ Storage::url($video->video_url) }}" type="video/mp4">
                                Your browser does not support the video tag.
                            </video>
                            @endforeach
                        </div>
                        @else
                        <span class="text-gray-500">No Videos available</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Comments Section -->
        <h3 class="text-xl font-bold mt-5">Comments</h3>
        <div class="border p-3 mt-3">
            @if($post->comments->isEmpty())
            <p class="text-gray-600">No comments yet.</p>
            @else
            @foreach ($post->comments as $comment)
            <div class="p-2 border-b border-gray-200">
                <p class="font-semibold">
                    {{ $comment->user->name ?? 'Anonymous' }}:
                </p>
                <p class="text-gray-700">{{ $comment->message }}</p>
                <p class="text-xs text-gray-500">{{ $comment->created_at->format('d-m-Y H:i') }}</p>
            </div>
            @endforeach
            @endif
        </div>

        <!-- Likes Section -->
        <h3 class="text-xl font-bold mt-5">Likes</h3>
        <div class="border p-3 mt-3">
            @php
            $likes = $post->interactions->where('like_status', 1);
            @endphp

            @if($likes->isEmpty())
            <p class="text-gray-600">No likes yet.</p>
            @else
            @foreach ($likes as $like)
            <div class="p-2 border-b border-gray-200">
                <p class="font-semibold">
                    {{ $like->user->name ?? 'Anonymous' }} liked this post.
                </p>
            </div>
            @endforeach
            @endif
        </div>




        <!-- Back Button -->
        <a href="{{ route('posts.index') }}"
            class="mt-5 inline-block bg-gray-600 text-white px-4 py-2 rounded">
            Back to Posts
        </a>
    </div>
</div>
@endsection