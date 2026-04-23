@extends('admin.layout.app')
@section('content')

<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">
        </h2>
    </div>
    <div class="modal-body grid grid-cols-12 gap-4 gap-y-3">
        <div class="col-span-12">
            <!-- Check if there is a success message in the session -->
            @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
            @endif

            <form action="{{ route('admin.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    {{-- Username --}}
                    <div class="input-form">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" name="username" id="username" class="form-control" required>
                    </div>

                    {{-- Email --}}
                    <div class="input-form">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" id="email" class="form-control" required>
                    </div>

                    {{-- Password --}}
                    <div class="input-form">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" name="password" id="password" class="form-control" required>
                    </div>

                    {{-- Name --}}
                    <div class="input-form">
                        <label for="name" class="form-label">First Name</label>
                        <input type="text" name="name" id="name" class="form-control" required>
                    </div>

                    {{-- Last Name --}}
                    <div class="input-form">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" name="last_name" id="last_name" class="form-control" required>
                    </div>

                    {{-- Phone No --}}
                    <div class="input-form">
                        <label for="phone_no" class="form-label">Phone Number</label>
                        <input type="text" name="phone_no" id="phone_no" class="form-control" required>
                    </div>

                    {{-- City Name --}}
                    <div class="input-form">
                        <label for="city" class="form-label">City</label>
                        <input type="text" name="city_name" id="city_name" class="form-control" required>
                    </div>

                    {{-- Country --}}
                    <div class="input-form">
                        <label for="Country" class="form-label">Country</label>
                        <input type="text" name="country" id="country" class="form-control" required>
                    </div>

                    {{-- Address --}}
                    <div class="input-form col-span-2">
                        <label for="address" class="form-label">Address</label>
                        <textarea name="address" id="address" class="form-control h-24"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="role_id">Select Role</label>
                        <select name="role_id" class="form-control" required>
                            <option value="">-- Select Role --</option>
                            @foreach ($roles as $role)
                            <option value="{{ $role->id }}" {{ (isset($admin) && $admin->role_id == $role->id) ? 'selected' : '' }}>
                                {{ $role->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                </div>

                <div class="input-form mt-5">
                    <button type="submit" class="btn btn-primary w-32">Submit</button>
                </div>
            </form>

        </div>
    </div>

</div>

@endsection