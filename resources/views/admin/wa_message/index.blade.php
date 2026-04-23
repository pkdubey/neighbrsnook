@extends('admin.layout.app')
@section('content')
<div class="intro-y box mt-3" style="width: 100% !important;">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Auto Whats App Messaging</h2>
       
    </div>

<!-- 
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
    </div> -->

    <div class="container mt-5">
        <div class="card shadow-sm p-4">
            <h2 class="mb-4">Auto Whats App Messaging Using Excel File</h2>
            <form action="{{ route('message.operation') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="excel_file" class="form-label">Upload Excel File For Whats App Messaging</label>
                    <input type="file" class="form-control" id="excel_file" name="excel_file" accept=".xlsx, .xls, .csv" required>
                </div>
                <button type="submit" class="btn btn-primary">Upload & Process</button>
            </form>
        </div>
    </div>
</div>

@endsection