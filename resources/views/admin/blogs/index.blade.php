@extends('admin.layout.appblog')

@section('content')
<div class="intro-y box mt-5 p-6 m-4" style="padding: 20px;">
    <h2 class="text-xl font-bold mb-4">🚨 Blog Creation</h2>
    <a href="" class="btn btn-primary mb-4">Creat Blog</a>
    <table class="w-full text-sm border border-gray-300">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 border">#</th>

                <th class="p-2 border">Title</th>
                <th class="p-2 border">Status</th>
                <th class="p-2 border">Image</th>
                <th class="p-2 border">Created At</th>
                <th class="p-2 border">Edit</th>
                <th class="p-2 border">Delete</th>
            </tr>
        </thead>
        <tbody>
            @forelse($blogs as $index => $blog)
            <tr>
                <td class="p-2 border text-center">{{ $index + 1 }}</td>
                <td class="p-2 border">{{ $blog->title }}</td>
                <td class="p-2 border">
                    @if($blog->status == 1)
                    <span class="flex items-center justify-center text-theme-9">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="feather feather-check-square w-4 h-4 mr-2">
                            <polyline points="9 11 12 14 22 4"></polyline>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                        </svg> Published
                    </span>
                    @else
                    <span class="flex items-center justify-center text-theme-6">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="feather feather-x-circle w-4 h-4 mr-2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="15" y1="9" x2="9" y2="15"></line>
                            <line x1="9" y1="9" x2="15" y2="15"></line>
                        </svg> Unpublished
                    </span>
                    @endif
                </td>

                <td class="p-2 border text-center">
                    @if(isset($blog->images[0]))
                    <img src="{{ asset('storage/blog/'.$blog->images->first()->image_url) }}" width="60">
                    @else
                    <span class="text-gray-400">No Image</span>
                    @endif
                </td>
                <td class="p-2 border text-center">
                    {{ $blog->created_at->format('d-m-Y') }}

                </td>
                <td class="p-2 border text-center">
                    <a href="{{ route('blog.panel.edit', $blog->id) }}" class="btn btn-warning">Edit</a>
                </td>
                <td class="p-2 border text-center">
                    <form action="{{ route('blog.panel.destroy', $blog->id) }}" method="POST" style="display:inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger" onclick="return confirm('Delete this blog?')">
                            Delete
                        </button>
                    </form>

                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="p-4 border text-center text-gray-500">No Blog found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    {{ $blogs->links() }}
</div>
@endsection