@extends('admin.layout.app')

@section('content')



<div class="container my-4 p-4" style="max-width: 90%;  background: white !important; ">
    <div class="card border">
        <!-- Card Header -->
        <div class="card-header bg-light d-flex justify-content-between align-items-center p-4 bg-primary">
            <h1 class="text-primary">Member Details</h1>

            <form method="post">
                @csrf
                <input type="hidden" name="user_id" value="{{ $user->id }}" />
                <button type="submit" class="btn btn-danger">Delete</button>

            </form>
        </div>
        <!-- Card Body -->
        <div class="card-body">
            <!-- Row 1: Basic Information and Contact Information -->
            <div class="row mb-4">
                <div class="col-md-6 border p-3">
                    <h3 class="text-info">Basic Information</h3>
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th>ID</th>
                            <td>{{ $user->id }}</td>
                        </tr>
                        <tr>
                            <th>Name</th>
                            <td>{{ $user->first_name }} {{ $user->last_name }}</td>
                        </tr>
                        <tr>
                            <th>Date of Birth</th>
                            <td>{{ $user->dob ? \Carbon\Carbon::parse($user->dob)->format('Y-m-d') : 'N/A' }}</td>
                        </tr>
                        <tr>
                            <th>Gender</th>
                            <td>{{ $user->gender ? ucfirst($user->gender) : 'N/A' }}</td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6 border p-3">
                    <h3 class="text-info">Contact Information</h3>
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th>Email</th>
                            <td>{{ $user->email }}</td>
                        </tr>
                        <tr>
                            <th>Phone</th>
                            <td>{{ $user->phone_no }}</td>
                        </tr>
                        <tr>
                            <th>Emergency Phone</th>
                            <td>{{ $user->emer_phone ?? 'N/A' }}</td>
                        </tr>
                    </table>
                </div>
            </div>
            <!-- Row 2: Address Information and Account Details -->
            <div class="row mb-4">


                <div class="col-md-6 border p-3">
                    <h3 class="text-info">Address Information</h3>
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th>Neighborhood</th>
                            <td>{{ $user->Neighborhood->name ?? 'No Neighbourhood Found' }}</td>
                        </tr>
                        <tr>
                            <th>City</th>
                            <td>{{ $user->city->name ?? 'No City Found' }}</td>
                        </tr>
                        <tr>
                            <th>State</th>
                            <td>{{ $user->state->name ?? 'No State Found' }}</td>
                        </tr>
                        <tr>
                            <th>Country</th>
                            <td>{{ $user->country->name ?? 'No Country Found' }}</td>
                        </tr>
                        <tr>
                            <th>Address Line 1</th>
                            <td>{{ $user->address_line_one ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <th>Address Line 2</th>
                            <td>{{ $user->address_line_two ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <th>Pincode</th>
                            <td>{{ $user->pincode ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <th>Latitude</th>
                            <td>{{ $user->latitude ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <th>Longitude</th>
                            <td>{{ $user->longitude ?? 'N/A' }}</td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6 border p-3">
                    <h3 class="text-info">Account Details</h3>
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th>Status</th>
                            <td>
                                @if($user->approval)
                                <span class="text-success">Active</span>
                                @else
                                <span class="text-danger">Inactive</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Terms</th>
                            <td>{{ $user->terms == 1 ? 'Accepted' : 'Not Accepted' }}</td>
                        </tr>
                        <tr>
                            <th>Verified</th>
                            <td>{{ $user->verified == 1 ? 'Yes' : 'No' }}</td>
                        </tr>
                        <tr>
                            <th>Popup Verified</th>
                            <td>{{ $user->popup_verified_status == 1 ? 'Yes' : 'No' }}</td>
                        </tr>
                        <tr>
                            <th>Remarks</th>
                            <td>{{ $user->remarks ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <th>Joined On</th>
                            <td>{{ $user->created_at->format('Y-m-d') }}</td>
                        </tr>
                    </table>
                </div>
            </div>
            <!-- Row 3: Process Steps and Documents -->
            <div class="row mb-4">
                <div class="col-md-6 border p-3">
                    <h3 class="text-info">Process Steps</h3>
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th>First Step</th>
                            <td>
                                @if($user->first_step == 1)
                                <span class="text-success">Completed</span>
                                @else
                                <span class="text-warning">Waiting</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Second Step</th>
                            <td>
                                @if($user->second_step == 1)
                                <span class="text-success">Completed</span>
                                @else
                                <span class="text-warning">Waiting</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6 border p-3">
                    <h3 class="text-info">Documents</h3>
                    <div class="row">
                        @if($user->passport)
                        <div class="col-6 col-md-4 mb-3">
                            <strong>Passport</strong>
                            <div class="mt-2">
                                @php
                                $passportMedia = json_decode($user->passport, true);
                                @endphp
                                @if(is_array($passportMedia))
                                @foreach($passportMedia as $item)
                                <div class="mb-2">
                                    <a href="{{ route('admin.image', ['path' => 'storage/' . $item]) }}" class="popup-link">
                                        <img src="{{ route('admin.image', ['path' => 'storage/' . $item]) }}" alt="Passport" class="img-fluid rounded doc-img">
                                    </a>
                                </div>
                                @endforeach
                                @else
                                <p>{{ $user->passport }}</p>
                                @endif
                            </div>
                        </div>
                        @endif

                        @if($user->aadhar)
                        <div class="col-6 col-md-4 mb-3">
                            <strong>Aadhar</strong>
                            <div class="mt-2">
                                @php $aadharMedia = json_decode($user->aadhar, true); @endphp
                                @if(is_array($aadharMedia))
                                @foreach($aadharMedia as $item)
                                <div class="mb-2">
                                    <a href="{{ route('admin.image', ['path' => 'storage/' . $item]) }}" class="popup-link">
                                        <img src="{{ route('admin.image', ['path' => 'storage/' . $item]) }}" alt="Aadhar" class="img-fluid rounded doc-img">
                                    </a>
                                </div>
                                @endforeach
                                @else
                                <p>{{ $user->aadhar }}</p>
                                @endif
                            </div>
                        </div>
                        @endif

                        @if($user->voter_id)
                        <div class="col-6 col-md-4 mb-3">
                            <strong>Voter ID</strong>
                            <div class="mt-2">
                                @php $voterMedia = json_decode($user->voter_id, true); @endphp
                                @if(is_array($voterMedia))
                                @foreach($voterMedia as $item)
                                <div class="mb-2">
                                    <a href="{{ route('admin.image', ['path' => 'storage/' . $item]) }}" class="popup-link">
                                        <img src="{{ route('admin.image', ['path' => 'storage/' . $item]) }}" alt="Voter ID" class="img-fluid rounded doc-img">
                                    </a>
                                </div>
                                @endforeach
                                @else
                                <p>{{ $user->voter_id }}</p>
                                @endif
                            </div>
                        </div>
                        @endif

                        @if($user->driving_license)
                        <div class="col-6 col-md-4 mb-3">
                            <strong>Driving License</strong>
                            <div class="mt-2">
                                @php $licenseMedia = json_decode($user->driving_license, true); @endphp
                                @if(is_array($licenseMedia))
                                @foreach($licenseMedia as $item)
                                <div class="mb-2">
                                    <a href="{{ route('admin.image', ['path' => 'storage/' . $item]) }}" class="popup-link">
                                        <img src="{{ route('admin.image', ['path' => 'storage/' . $item]) }}" alt="Driving License" class="img-fluid rounded doc-img">
                                    </a>
                                </div>
                                @endforeach
                                @else
                                <p>{{ $user->driving_license }}</p>
                                @endif
                            </div>
                        </div>
                        @endif

                        @if($user->rent_docs)
                        <div class="col-6 col-md-4 mb-3">
                            <strong>Rent Docs</strong>
                            <div class="mt-2">
                                @php $rentDocs = json_decode($user->rent_docs, true); @endphp
                                @if(is_array($rentDocs))
                                @foreach($rentDocs as $item)
                                <div class="mb-2">
                                    <a href="{{ route('admin.image', ['path' => 'storage/' . $item]) }}" class="popup-link">
                                        <img src="{{ route('admin.image', ['path' => 'storage/' . $item]) }}" alt="Rent Docs" class="img-fluid rounded doc-img">
                                    </a>
                                </div>
                                @endforeach
                                @else
                                <p>{{ $user->rent_docs }}</p>
                                @endif
                            </div>
                        </div>
                        @endif
                    </div><!-- end inner row -->
                    @if($user->verified != 1)
                    <div class="col-md-6 border p-3">
                        <h3 class="text-info">Neighborhood Information</h3>

                        <!-- Combined Form for Managing Neighborhoods & User Approval -->
                        <form action="{{ route('admin.approve.user', $user->id) }}" method="POST">
                            @csrf

                            <table class="table table-bordered table-striped">
                                <thead class="bg-primary ">
                                    <tr>
                                        <th colspan="2" class="text-center">User Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th class="bg-light">Neighborhood</th>
                                        <td>
                                            <strong>{{ $user->Neighborhood->name ?? 'No Neighborhood Found' }}</strong>
                                        </td>
                                    </tr>

                                    @if($user->Neighborhood && $user->Neighborhood->defaultNearbyNeighborhoods->count())
                                    <tr>
                                        <th class="bg-light">Default Nearby Neighborhoods</th>
                                        <td>
                                            <div class="p-2">
                                                @foreach($user->Neighborhood->defaultNearbyNeighborhoods as $default)
                                                <div class="form-check">
                                                    <input type="checkbox" class="form-check-input"
                                                        name="nearby_neighborhoods[]"
                                                        id="neighborhood-{{ $default->id }}"
                                                        value="{{ (int) $default->default_nearby_neighborhood_id }}" {{-- Cast value to integer --}}
                                                        checked>
                                                    <label class="form-check-label text-primary fw-bold" for="neighborhood-{{ $default->id }}">
                                                        {{ $default->defaultNearby->name }}
                                                    </label>
                                                </div>

                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                    @endif
                                </tbody>
                            </table>

                            <!-- User Approval Section -->
                            <h4 class="text-info mt-3">Approve User</h4>
                            <div class="row d-flex align-items-center">
                                <div class="col-md-4 col-12">
                                    <div class="form-group">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="name" id="name" checked>
                                            <label class="form-check-label text-primary fw-bold" for="name">
                                                Name
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4 col-12">
                                    <div class="form-group">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="dob" id="dob" checked>
                                            <label class="form-check-label text-primary fw-bold" for="dob">
                                                DOB
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4 col-12">
                                    <div class="form-group">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="address" id="address" checked>
                                            <label class="form-check-label text-primary fw-bold" for="address">
                                                Address
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4 mt-3">
                                <button type="submit" name="action" value="approve" class="btn btn-success fw-bold">
                                    ✅ Approve User
                                </button>

                                <button type="submit" name="action" value="await" class="btn btn-danger fw-bold">
                                    ❌ Await User
                                </button>
                            </div>

                            <p>Note : if all three checkbox is clicked then only user will aprroved else it is awaited</p>
                        </form>
                    </div>
                    @else
                    {{-- Show Deactivate Button and Nearby Neighborhoods --}}
                    <div class="col-md-6 border p-3">
                        <h3 class="text-danger">User Approved</h3>

                        {{-- Deactivate User Form --}}
                        <form action="{{ route('admin.deactivate.user', $user->id) }}" method="POST">
                            @csrf
                            @method('POST')
                            <button type="submit" class="btn btn-warning w-100 fw-bold">
                                ❌ Deactivate User
                            </button>
                        </form>

                        {{-- Manage Nearby Neighborhoods --}}
                        <h4 class="text-info mt-4">Manage Nearby Neighborhoods</h4>
                        <form action="{{ route ('admin.update.neighborhoods', $user->id) }}" method="POST">
                            @csrf
                            @method('POST')

                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Neighborhood</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>


                                <tbody>
                                    @foreach($user->nearbyNeighborhoods as $neighborhood)
                                    <tr>
                                        <td>{{ $neighborhood->neighborhood->name ?? 'Unknown Neighborhood' }}</td> {{-- Print Neighborhood Name --}}
                                        <td>
                                            <select name="neighborhood_status[{{ $neighborhood->id }}]" class="form-select">
                                                <option value="1" {{ $neighborhood->status == 1 ? 'selected' : '' }}>Active</option>
                                                <option value="0" {{ $neighborhood->status == 0 ? 'selected' : '' }}>Inactive</option>
                                            </select>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>


                            </table>

                            <button type="submit" class="btn btn-primary w-100 fw-bold mt-3">
                                💾 Update Neighborhood Status
                            </button>
                        </form>
                    </div>

                    <form action="{{ route('admin.approve.user', $user->id) }}" method="POST">
                            @csrf

                            <table class="table table-bordered table-striped">
                                <thead class="bg-primary text-white">
                                    <tr>
                                        <th colspan="2" class="text-center">User Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th class="bg-light">Neighborhood</th>
                                        <td>
                                            <strong>{{ $user->Neighborhood->name ?? 'No Neighborhood Found' }}</strong>
                                        </td>
                                    </tr>

                                    @if($user->Neighborhood && $user->Neighborhood->defaultNearbyNeighborhoods->count())
                                    <tr>
                                        <th class="bg-light">Default Nearby Neighborhoods</th>
                                        <td>
                                            <div class="p-2">
                                                @foreach($user->Neighborhood->defaultNearbyNeighborhoods as $default)
                                                <div class="form-check">
                                                    <input type="checkbox" class="form-check-input"
                                                        name="nearby_neighborhoods[]"
                                                        id="neighborhood-{{ $default->id }}"
                                                        value="{{ (int) $default->default_nearby_neighborhood_id }}" {{-- Cast value to integer --}}
                                                        checked>
                                                    <label class="form-check-label text-primary fw-bold" for="neighborhood-{{ $default->id }}">
                                                        {{ $default->defaultNearby->name }}
                                                    </label>
                                                </div>

                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                    @endif
                                </tbody>
                            </table>

                            <!-- User Approval Section -->
                            <h4 class="text-info mt-3">Await User</h4>
                            <div class="row d-flex align-items-center">
                                <div class="col-md-4 col-12">
                                    <div class="form-group">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="name" id="name" checked>
                                            <label class="form-check-label text-primary fw-bold" for="name">
                                                Name
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4 col-12">
                                    <div class="form-group">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="dob" id="dob" checked>
                                            <label class="form-check-label text-primary fw-bold" for="dob">
                                                DOB
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4 col-12">
                                    <div class="form-group">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="address" id="address" checked>
                                            <label class="form-check-label text-primary fw-bold" for="address">
                                                Address
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4 mt-3">
                             

                                <button type="submit" name="action" value="await" class="btn btn-danger fw-bold">
                                    ❌ Await User
                                </button>
                            </div>

                            <p>Note : if all three checkbox is clicked then only user will aprroved else it is awaited</p>
                        </form>
                    @endif
                </div>

            </div>
        </div><!-- end card-body -->
    </div><!-- end card -->
</div><!-- end container -->

<script>
    $(document).ready(function() {
        $('.popup-link').magnificPopup({
            type: 'image',
            closeOnContentClick: true,
            gallery: {
                enabled: true
            },
            image: {
                titleSrc: 'title'
            }
        });
    });
</script>
<style>
    /* Adjust the size as needed */
    .doc-img {
        max-width: 100px;
        max-height: 100px;
        object-fit: cover;
    }
</style>

@endsection