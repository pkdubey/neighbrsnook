@extends('admin.layout.app')


@section('content')





<div class="intro-y box mt-3" style="width: 100% !important;">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Auto Neighbourhood Creation</h2>
       
    </div>

    @if(session('error'))
    <div class="alert alert-danger m-3">
        <strong>Error:</strong> {{ session('error') }}
    </div>
    @endif
    
    @if($errors->any())
    <div class="alert alert-danger m-3">
        <strong>Validation Errors:</strong>
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @if(session('success'))
    <div class="alert alert-success m-3">
        {{ session('success') }}
    </div>
    @endif
    
    @if(session('inserted_data') && count(session('inserted_data')) > 0)
    <div class="alert alert-success m-3">
        <h5>Successfully Created Neighborhoods:</h5>
        <ul>
            @foreach(session('inserted_data') as $item)
                @foreach($item as $name => $url)
                    <li><a href="{{ $url }}" target="_blank">{{ $name }}</a></li>
                @endforeach
            @endforeach
        </ul>
    </div>
    @endif
    
    @if(session('failed_data') && count(session('failed_data')) > 0)
    <div class="alert alert-warning m-3">
        <h5>Failed to Create ({{ count(session('failed_data')) }} items):</h5>
        <ul>
            @foreach(session('failed_data') as $item)
                <li>
                    <strong>{{ $item['neighborhood_name'] ?? 'Unknown' }}</strong> - 
                    <em>{{ $item['reason'] ?? 'Unknown error' }}</em>
                </li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="container mt-5">
        <div class="card shadow-sm p-4">
            <h2 class="mb-4">Auto Neighbourhood Creation</h2>
            <form action="{{ route('auto_creation') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="neighbourhood_name" class="form-label">Neighbourhood Name</label>
                    <input type="text" class="form-control" id="neighbourhood_name" name="neighbourhood_name" required>
                </div>
                <button type="submit" class="btn btn-primary">Submit</button>
            </form>
        </div>
    </div>

    <div class="container mt-5">
        <div class="card shadow-sm p-4">
            <h2 class="mb-4">Auto Neighbourhood Creation Using Excel File</h2>
            
            @if(session('excel_columns'))
            <div class="alert alert-info mb-4">
                <h5>Excel File Column Information:</h5>
                <table class="table table-bordered table-sm">
                    <thead>
                        <tr>
                            <th>Column Letter</th>
                            <th>Column Index</th>
                            <th>Column Name</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(session('excel_columns') as $col)
                        <tr>
                            <td>{{ $col['column_letter'] }}</td>
                            <td>{{ $col['column_index'] }}</td>
                            <td><strong>{{ $col['column_name'] }}</strong></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="mb-0"><small><strong>Note:</strong> Currently reading from Column A (Index 0) - "{{ session('excel_columns')[0]['column_name'] ?? 'N/A' }}"</small></p>
            </div>
            @endif
            
            <form action="{{ route('auto.creation.excel') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="excel_file" class="form-label">Upload Excel File For Neighborhood Creation</label>
                    <input type="file" class="form-control" id="excel_file" name="excel_file" accept=".xlsx, .xls, .csv" required>
                    
                    <div class="mt-3">
                        <small class="text-muted d-block mb-2"><strong>Expected Excel Format:</strong></small>
                        <div class="table-responsive" style="max-height: 300px; overflow-x: auto; overflow-y: auto;">
                            <table class="table table-sm table-bordered" style="font-size: 0.75rem; min-width: 100%;">
                                <thead class="table-light" style="position: sticky; top: 0; z-index: 1;">
                                    <tr>
                                        <th style="min-width: 100px;">A<br>name*</th>
                                        <th style="min-width: 120px;">B<br>description</th>
                                        <th style="min-width: 80px;">C<br>latitude</th>
                                        <th style="min-width: 80px;">D<br>longitude</th>
                                        <th style="min-width: 150px;">E<br>geo_address</th>
                                        <th style="min-width: 100px;">F<br>area</th>
                                        <th style="min-width: 70px;">G<br>city_id</th>
                                        <th style="min-width: 70px;">H<br>state_id</th>
                                        <th style="min-width: 80px;">I<br>country_id</th>
                                        <th style="min-width: 70px;">J<br>pincode</th>
                                        <th style="min-width: 100px;">K<br>primary_radius</th>
                                        <th style="min-width: 110px;">L<br>secondary_radius</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr style="color: #666;">
                                        <td>Sector 12</td>
                                        <td>Noida Sector</td>
                                        <td>28.5921</td>
                                        <td>77.3467</td>
                                        <td>Sector 12, Noida</td>
                                        <td>Sector 12</td>
                                        <td>123</td>
                                        <td>45</td>
                                        <td>1</td>
                                        <td>201301</td>
                                        <td>1</td>
                                        <td>0</td>
                                    </tr>
                                    <tr style="color: #666;">
                                        <td>Sector 10</td>
                                        <td>Commercial</td>
                                        <td>28.5850</td>
                                        <td>77.3400</td>
                                        <td>Sector 10, Noida</td>
                                        <td>Sector 10</td>
                                        <td>123</td>
                                        <td>45</td>
                                        <td>1</td>
                                        <td>201301</td>
                                        <td>1.5</td>
                                        <td>0</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <small class="text-muted d-block mt-2">
                            <strong>Note:</strong> 
                            <span class="badge bg-danger">*</span> = Required field. 
                            First row must be headers. Scroll horizontally to see all columns.
                        </small>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Upload & Process</button>
            </form>
        </div>
    </div>
</div>

@endsection
