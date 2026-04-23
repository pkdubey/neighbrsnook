@extends('admin.layout.app')
@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Admin Members List</h2>
    </div>
    <div class="p-2" id="responsive-table">
        <div class="preview">
            <div class="overflow-x-auto">
                <table id="userTable" class="table">
                    <thead class="sticky-header">
                        <tr class="bg-gray-200">
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header sticky-column">#</th>
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">UserName</th>
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Admin Email</th>
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Date</th>
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Status</th>
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Update</th>
                            <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Delete</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach( $admins as $key => $admin)
                        <tr class="bg-white border-b">
                            <td class="border border-gray-300 px-4 py-2 sticky-column">{{ $key + 1 }}</td>
                            <td class="border-b text-center whitespace-nowrap">{{ $admin->username }}</td>
                            <td class="border-b text-center whitespace-nowrap">{{ $admin->email }}</td>
                            <td class="border-b text-center whitespace-nowrap">{{ $admin->created_at->format('Y-m-d') }}</td>
                            <td class="border-b text-center whitespace-nowrap">
                                @if($admin->status == 1)
                                <span class="flex items-center justify-center text-theme-9">
                                    <i data-feather="check-square" class="w-4 h-4 mr-2"></i> Active
                                </span>
                                @else
                                <span class="flex items-center justify-center text-theme-6">
                                    <i data-feather="x-circle" class="w-4 h-4 mr-2"></i> Inactive
                                </span>
                                @endif
                            </td>
                            <td class="border-b text-center whitespace-nowrap">
                                <a class="flex items-center text-theme-1 mr-3" href="{{ route('admin.update.form', $admin->id) }}">
                                    <i data-feather="eye" class="w-4 h-4 mr-1"></i> View/Edit
                                </a>
                            </td>
                            <td class="border-b text-center whitespace-nowrap">  
                                <a class="flex items-center text-theme-1 mr-3" href="">
                                    <i data-feather="trash" class="w-4 h-4 mr-1"></i> Delete
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>


@endsection