@extends('admin.layout.app')
@section('content')
<div class="intro-y box mt-3" style="width: 100% !important;">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Auto Whats App Marketing</h2>
       
    </div>



    <div class="container mt-5">
        <div class="card shadow-sm p-4">
            <h2 class="mb-4">Auto Whats App Festive Using Excel File</h2>
            <form action="{{ route('festive.operation') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="excel_file" class="form-label">Upload Excel File For Whats App Festive Wishes</label>
                    <input type="file" class="form-control" id="excel_file" name="excel_file" accept=".xlsx, .xls, .csv" required>
                </div>
                <button type="submit" class="btn btn-primary">Upload & Process</button>
            </form>
        </div>
    </div>
</div>
<!-- 
<form action="{{ url('/whatsapp-webhook') }}" method="POST">
        @csrf

        <div class="form-group">
            <label for="webhookData">Webhook JSON Data:</label>
         
        </div>

        <button type="submit" class="btn btn-primary mt-3">Send Webhook</button>
    </form> -->
@endsection