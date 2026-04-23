@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5 p-6 m-4" style="padding: 20px;">
    <h2 class="text-xl font-bold mb-4">➕ Edit Categories Business Module</h2>

    <form action="{{ route('categories.business.update') }}" method="POST">
        @csrf
    <input type="hidden" name="id" value="{{ $data->id }}">
        <table class="w-full text-sm border border-gray-300">
            <tbody>
                <tr>
                    <td class="p-2 border w-1/4 font-medium">Title</td>
                    <td class="p-2 border">
                        <input type="text" name="title" class="input w-full" value="{{ $data->title }}">
                    </td>
                </tr>

                  <tr>
                    <td class="p-2 border font-medium">Status</td>
                    <td class="p-2 border">
                        <select name="status">
                            <option value="1" {{ $data->status == 1 ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ $data->status == 0 ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </td>
                </tr>
             
                
            </tbody>
        </table>

        <div class="mt-4 text-right">
            <button type="submit" class="btn btn-primary">💾 Update</button>
        </div>
    </form>
</div>
@endsection
