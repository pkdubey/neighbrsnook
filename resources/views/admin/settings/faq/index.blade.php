@extends('admin.layout.app')
@section('content')

<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">📚 FAQ Management</h2>
		<div class="ml-4 flex items-center sm:ml-auto mt-3 sm:mt-0">
        <button class="btn btn-primary"><a href="{{ route('admin.faq.form') }}">+ Add FAQ</a></button>
		</div>
    </div>

    <div class="p-5 overflow-x-auto">
        <table class="w-full border border-gray-300 text-sm">
            <thead class="bg-gray-100 font-semibold">
                <tr>
                    <th class="border p-2 w-1/12">Sort Order</th>
                    <th class="border p-2 w-5/12">Question</th>
                    <th class="border p-2 w-5/12">Answer</th>
					<th class="border p-2 w-5/12">Status</th>
                    <th class="border p-2 w-1/12 text-center">Actions</th>
					<th class="border p-2 w-5/12">Created_at</th>
					<th class="border p-2 w-5/12">Updated_at</th>
                </tr>
            </thead>
            <tbody>
                @foreach($faq as $index => $item)
                <tr>
                    <td class="border p-2 text-center">{{ $index + 1 }}</td>
                    <td class="border p-2">{{ $item->question }}</td>
                    <td class="border p-2">{{ Str::limit(strip_tags($item->answer), 100) }}</td>
					<td class="border p-2">
						 @if($item->status == 1 && $item->is_deleted == 0)
							<span class="flex items-center justify-center text-theme-9">
							  <i data-feather="check-square" class="w-4 h-4 mr-2"></i> Active
							</span>
						  @elseif($item->status == 0 && $item->is_deleted == 0)
							<span class="flex items-center justify-center text-theme-6">
							  <i data-feather="minus-circle" class="w-4 h-4 mr-2"></i> Inactive
							</span>
						  @elseif($item->is_deleted == 1)
							<span class="flex items-center justify-center text-theme-9">
							  <i data-feather="pause-circle" class="w-4 h-4 mr-2"></i> Deleted
							</span>
						  @endif
						</td>
                    <td class="border p-2 text-center">
                        <a href="{{ route('admin.faq.form', $item->id) }}" class="btn btn-sm btn-secondary">
                            ✏️ Edit
                        </a>
                    </td>
					<td class="border text-center whitespace-nowrap">
						{{ $item->created_at ? $item->created_at->format('d-m-Y H:i') : '' }}
					</td>

					<td class="border text-center whitespace-nowrap">
						{{ $item->updated_at ? $item->updated_at->format('d-m-Y H:i') : '' }}
					</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>


@endsection