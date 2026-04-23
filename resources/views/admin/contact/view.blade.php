@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5 p-6 m-4" style="padding: 20px;">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="text-xl font-bold mb-4">➕ Process of Contact Forms</h2>
        <div class="flex items-center sm:ml-auto mt-3 sm:mt-0 gap-2">
            <a href="{{ route('admin.index') }}" class="btn btn-primary">
                ← Back to Contact List
            </a>
        </div>
    </div>

    <table class="w-full text-sm border border-gray-300">
        <tbody>
            <tr>
                <td class="p-2 border w-1/4 font-medium">Username</td>
                <td class="p-2 border">
                    {{ $data->user->name ?? 'N/A' }}
                </td>
            </tr>

            <tr>
                <td class="p-2 border w-1/4 font-medium">Neighborhood</td>
                <td class="p-2 border">
                    {{ optional($data->user)->neighborhood->name ?? 'N/A' }}
                </td>
            </tr>

            <tr>
                <td class="p-2 border w-1/4 font-medium">Email ID</td>
                <td class="p-2 border">
                    {{ $data->email ?? 'N/A' }}
                </td>
            </tr>

            <tr>
                <td class="p-2 border w-1/4 font-medium">Phone Number</td>
                <td class="p-2 border">
                    {{ $data->phone_no ?? 'N/A' }}
                </td>
            </tr>

            <tr>
                <td class="p-2 border w-1/4 font-medium">City</td>
                <td class="p-2 border">
                    {{ optional(optional($data->user)->city)->name ?? 'N/A' }}
                </td>
            </tr>

            <tr>
                <td class="p-2 border w-1/4 font-medium">Message</td>
                <td class="p-2 border">
                    {{ $data->message ?? 'N/A' }}
                </td>
            </tr>

            <tr>
                <td class="p-2 border w-1/4 font-medium">Processed Status</td>
                <td class="p-2 border">
                    @if(isset($data->status) && $data->status == 1)
                    <span class="btn btn-primary">Processed</span>
                    @else
                    <span class="btn btn-danger">Not Processed</span>
                    @endif
                </td>
            </tr>

            <tr>
                <td class="p-2 border w-1/4 font-medium">Processed On</td>
                <td class="p-2 border">
                    {{ $data->processed_on ? $data->processed_on->format('d-m-y') : 'N/A' }}
                </td>
            </tr>

            <tr>
                <td class="p-2 border w-1/4 font-medium">Processed Remarks</td>
                <td class="p-2 border">
                    <textarea>{{ $data->remarks ?? 'N/A' }}</textarea>
                </td>
            </tr>

            <tr>
                <td class="p-2 border font-medium">Update Status</td>
                <td class="p-2 border">
                    <form action="{{ route('contact.process.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="id" value="{{ $data->id }}">
                        <div class="mb-4">
                            <label for="remarks" class="block mb-2 font-medium">Remarks:</label>
                            <textarea name="remarks" rows="4"
                                class="p-2 border rounded w-full"
                                placeholder="Enter remarks here...">{{ old('remarks', $data->remarks ?? '') }}</textarea>
                        </div>

                        @if(isset($data->status) && $data->status == 1)
                        <input type="hidden" name="status" value="0">
                        <button type="submit" class="btn btn-danger mt-2">Mark as Not Processed</button>
                        @else
                        <input type="hidden" name="status" value="1">
                        <button type="submit" class="btn btn-primary mt-2">Mark as Processed</button>
                        @endif
                    </form>
                </td>
            </tr>
        </tbody>
    </table>
</div>
@endsection