@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5 p-6">
    <h2 class="text-xl font-bold mb-4">
        {{ $category ? '✏️ Edit Category' : '➕ Add Category' }}
    </h2>

    <form method="POST" action="{{ route('admin.directory.categories.save') }}" enctype="multipart/form-data">
        @csrf
        @if($category)
            <input type="hidden" name="id" value="{{ $category->id }}">
        @endif

        <table class="w-full text-sm border border-gray-300">
            <tbody>
                <tr>
                    <td class="p-2 border w-1/4 font-medium">Title</td>
                    <td class="p-2 border">
                        <input type="text" name="title" value="{{ old('title', $category->title ?? '') }}"
                            class="input w-full">
                        @error('title')
                            <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
                        @enderror
                    </td>
                </tr>

                <tr>
                    <td class="p-2 border font-medium">Status</td>
                    <td class="p-2 border">
                        <select name="status" class="input w-full">
                            <option value="1" {{ old('status', $category->status ?? 1) == 1 ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ old('status', $category->status ?? 1) == 0 ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </td>
                </tr>

                <tr>
                    <td class="p-2 border font-medium">Type Image</td>
                    <td class="p-2 border">
                        <input type="file" name="typeimage" class="input w-full">
                        @if(!empty($category->typeimage))
                            <div class="mt-2">
                                <img src="{{ asset('storage/'.$category->typeimage) }}" class="h-12 w-12 rounded" alt="Preview">
                            </div>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="mt-4 text-right">
            <button type="submit" class="btn btn-primary">
                💾 {{ $category ? 'Update' : 'Save' }}
            </button>
            <a href="{{ route('admin.directory.categories.index') }}" class="btn btn-secondary ml-2">↩️ Back</a>
        </div>
    </form>
</div>
@endsection
