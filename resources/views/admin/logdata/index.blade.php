@extends('admin.layout.app')
@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">User Flows</h2>
       <div class="ml-4">
        <a href="{{ route('admin.members_request') }}" 
           class="btn btn-warning flex items-center gap-1" 
           title="Member Requests">
            <i class="fas fa-user-slash"></i> 
            Back to Member Requests
        </a>
    </div>
    </div>

    <div class="p-2" id="responsive-table">
        <div class="preview">
            <div class="overflow-x-auto">


                <div class="intro-y box mt-3">



                    <!-- Flow Container -->
                    <div class="p-5">
                        <div class="flex items-center flex-wrap gap-4">
                            @if($datas)
                            @foreach($datas as $index => $data)

                            <!-- Step Box -->
                            <div class="bg-white shadow rounded-lg p-4 min-w-[220px] relative">

                                <!-- API -->
                                <div class="font-bold text-sm text-gray-800">

                                    @if(
                                    $data->api_name == 'Current_Location_Manual_1' ||
                                    $data->api_name == 'Current_Location_Manual_2' ||
                                    $data->api_name == 'Current_Location_Manual_3' ||
                                    $data->api_name == 'Current_Location_Manual_4' ||
                                    $data->api_name == 'Current_Location_Manual_5' ||
                                    $data->api_name == 'Current_Location_Manual_6'
                                    )
                                    Manual Search
                                    @else
                                    {{ $data->api_name }}
                                    @endif
                                </div>

                                <!-- Time -->
                                <div class="text-xs text-gray-500">
                                    {{ $data->created_at }}
                                </div>

                                <!-- Status -->
                                <div class="mt-2">
                                    <span class="px-2 py-1 text-xs rounded 
                                     {{ $data->response_status == 1 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                        {{ $data->response_status == 200 ? 'Success' : 'Failed' }}
                                    </span>
                                </div>

                                <!-- User -->
                                <div class="text-xs mt-1">
                                    {{ $data->user->name ?? 'N/A' }}
                                </div>

                                <!-- Toggle -->
                                <div class="mt-2 text-xs">
                                    <button onclick="toggleReq({{ $data->id }})" class="text-blue-600">
                                        Req
                                    </button> |
                                    <button onclick="toggleRes({{ $data->id }})" class="text-green-600">
                                        Res
                                    </button>
                                </div>


                                <div id="req-{{ $data->id }}" class="hidden mt-3">
                                    <div class="border rounded-lg bg-gray-50 p-3">

                                        <div class="text-xs font-semibold text-blue-600 mb-2">
                                            Request Data
                                        </div>

                                        @if(!empty($data->request_data))
                                        <div class="grid grid-cols-2 gap-2 text-xs">
                                            @foreach($data->request_data as $key => $value)
                                            <div class="bg-white p-2 rounded border">
                                                <span class="text-gray-500">{{ $key }}</span><br>
                                                <span class="font-medium text-gray-800">
                                                    {{ is_array($value) ? json_encode($value) : $value }}
                                                </span>
                                            </div>
                                            @endforeach
                                        </div>
                                        @else
                                        <div class="text-xs text-gray-400">No Request Data</div>
                                        @endif

                                    </div>
                                </div>

                                <div id="res-{{ $data->id }}" class="hidden mt-3">
                                    <div class="border rounded-lg bg-gray-50 p-3">

                                        <div class="text-xs font-semibold text-green-600 mb-2">
                                            Response Data
                                        </div>

                                        @if($data->step == 2 || $data->step == 4)

                                        @if(!empty($data->response_data['data']))
                                        <div class="flex flex-wrap gap-2">
                                            @foreach($data->response_data['data'] as $item)
                                            <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded">
                                               Nieghbourhood :  {{ $item['neighbourhood_name'] ?? 'Not Found' }}
                                            </span>
                                            @endforeach
                                        </div>
                                        @else
                                       <div class="grid grid-cols-2 gap-2 text-xs">
                                            <div class="bg-white p-2 rounded border">
                                                <span class="text-gray-500">Status</span><br>
                                                <span class="font-medium text-green-600">
                                                    "status": true
                                                </span>
                                            </div>

                                            <div class="bg-white p-2 rounded border">
                                                <span class="text-gray-500">Code</span><br>
                                                <span class="font-medium text-gray-800">
                                                    "code": 200
                                                </span>
                                            </div>
                                        </div>
                                        @endif

                                        @else

                                        <div class="grid grid-cols-2 gap-2 text-xs">
                                            <div class="bg-white p-2 rounded border">
                                                <span class="text-gray-500">Status</span><br>
                                                <span class="font-medium text-green-600">
                                                    "status": true
                                                </span>
                                            </div>

                                            <div class="bg-white p-2 rounded border">
                                                <span class="text-gray-500">Code</span><br>
                                                <span class="font-medium text-gray-800">
                                                    "code": 200
                                                </span>
                                            </div>
                                        </div>

                                        @endif

                                    </div>
                                </div>
                            </div>

                            <!-- Arrow -->
                            @if(!$loop->last)
                            <div class="text-2xl text-gray-400">
                                → {{$index + 1 }}
                            </div>
                            @endif

                            @endforeach
                            @else
                            "No Log Data for users"
                            @endif
                        </div>
                    </div>

                </div>


            </div>
        </div>
    </div>


</div>
<script>
    function toggleReq(id) {
        let el = document.getElementById('req-' + id);
        el.classList.toggle('hidden');
    }

    function toggleRes(id) {
        let el = document.getElementById('res-' + id);
        el.classList.toggle('hidden');
    }
</script>
@endsection