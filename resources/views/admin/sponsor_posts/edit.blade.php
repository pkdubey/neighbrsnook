@extends('admin.layout.app')

@section('content')
    <div class="intro-y box mt-3">
        <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
            <h2 class="font-bold text-2xl text-gray-800">Edit Sponsor Post</h2>
        </div>
        <div class="modal-body grid grid-cols-12 gap-4 gap-y-3">
            <div class="col-span-12">

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.sponsor-posts.update', $sponsorPost->id) }}" method="POST"
                    enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Caption:<span
                                    class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span></label>
                            <input type="text" name="caption" class="form-control"
                                value="{{ old('caption', $sponsorPost->caption) }}" required>
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Company Name:<span
                                    class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span></label>
                            <input type="text" name="company_name" class="form-control"
                                value="{{ old('company_name', $sponsorPost->company_name) }}" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label>Description:</label>
                        <textarea name="description" class="form-control">{{ old('description', $sponsorPost->description) }}</textarea>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">
                                Start Date:
                                <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                            </label>
                            <input type="date" name="start_date" class="w-full border rounded px-2 py-1"
                                value="{{ old('start_date', $sponsorPost->start_date) }}" required>
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">
                                End Date:
                                <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                            </label>
                            <input type="date" name="end_date" class="w-full border rounded px-2 py-1"
                                value="{{ old('end_date', $sponsorPost->end_date) }}" required>
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Website URL:</label>
                            <input type="url" name="url" class="form-control"
                                value="{{ old('url', $sponsorPost->url) }}" placeholder="https://example.com">
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">External Link:</label>
                            <input type="url" name="external_link" class="form-control"
                                value="{{ old('external_link', $sponsorPost->external_link) }}"
                                placeholder="https://external-link.com">
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Playstore URL:</label>
                            <input type="url" name="playstore_url" class="form-control"
                                value="{{ old('playstore_url', $sponsorPost->playstore_url) }}"
                                placeholder="https://play.google.com/store/apps/details?id=example">
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Service Type:</label>
                            <input type="text" name="service_type" class="form-control"
                                value="{{ old('service_type', $sponsorPost->service_type) }}" placeholder="Service type">
                        </div>
                    </div>

                    <div class="mb-3">
                        <!-- Labels line -->
                        <div class="grid grid-cols-2 gap-4 mb-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">
                                Click Limit:
                                <span class="text-xs text-gray-600 ml-2">(₹0.20 will be charged per click)</span>
                            </label>
                            <label class="form-label w-full flex flex-col sm:flex-row">Estimated Cost:</label>
                        </div>

                        <!-- Inputs line -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <input type="number" name="click_limit" id="click_limit"
                                    class="w-full border rounded px-2 py-1" min="0"
                                    value="{{ old('click_limit', $sponsorPost->click_limit) }}"
                                    placeholder="Enter click limit">
                            </div>
                            <div>
                                <input type="text" id="estimated_cost"
                                    class="w-full border rounded px-2 py-1 bg-gray-100" readonly placeholder="₹0.00">
                            </div>
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Countries:</label>
                            <select name="country_ids[]" multiple id="country_ids" class="form-control">
                                @foreach ($countries as $country)
                                    <option value="{{ $country->id }}"
                                        {{ in_array($country->id, old('country_ids', $sponsorPost->countries->pluck('id')->toArray())) ? 'selected' : '' }}>
                                        {{ $country->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">States:</label>
                            <select name="state_ids[]" multiple class="w-full border rounded px-2 py-1 form-control"
                                id="state_ids">
                                @foreach ($states as $state)
                                    <option value="{{ $state->id }}"
                                        {{ in_array($state->id, old('state_ids', $sponsorPost->states->pluck('id')->toArray())) ? 'selected' : '' }}>
                                        {{ $state->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Cities:</label>
                            <select name="city_ids[]" multiple class="w-full border rounded px-2 py-1 form-control"
                                id="city_ids">
                                @foreach ($cities as $city)
                                    <option value="{{ $city->id }}"
                                        {{ in_array($city->id, old('city_ids', $sponsorPost->cities->pluck('id')->toArray())) ? 'selected' : '' }}>
                                        {{ $city->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Neighborhoods:</label>
                            <select name="neighborhood_ids[]" multiple
                                class="w-full border rounded px-2 py-1 form-control" id="neighborhood_ids">
                                @foreach ($neighborhoods as $neighborhood)
                                    <option value="{{ $neighborhood->id }}"
                                        {{ in_array($neighborhood->id, old('neighborhood_ids', $sponsorPost->neighborhoods->pluck('id')->toArray())) ? 'selected' : '' }}>
                                        {{ $neighborhood->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Location:</label>
                            <input type="text" name="location" class="form-control"
                                value="{{ old('location', $sponsorPost->location) }}" placeholder="Enter location">
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Pincode:</label>
                            <input type="text" name="pincode" class="form-control"
                                value="{{ old('pincode', $sponsorPost->pincode) }}" placeholder="Enter pincode">
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Logo Image:</label>
                            <input type="file" name="logo_image" class="w-full border rounded px-2 py-1">
                            @if ($sponsorPost->logo_image)
                                <img src="{{ asset('storage/' . $sponsorPost->logo_image) }}" alt="Logo"
                                    class="h-16 mt-2">
                            @endif
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Cover Image:</label>
                            <input type="file" name="cover_image" class="w-full border rounded px-2 py-1">
                            @if ($sponsorPost->cover_image)
                                <img src="{{ asset('storage/' . $sponsorPost->cover_image) }}" alt="Cover"
                                    class="h-16 mt-2">
                            @endif
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Email:</label>
                            <input type="email" name="email" class="form-control"
                                value="{{ old('email', $sponsorPost->email) }}" placeholder="Enter email">
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Phone:</label>
                            <input type="text" name="phone" class="form-control"
                                value="{{ old('phone', $sponsorPost->phone) }}" placeholder="Enter phone number">
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Sales Team:</label>
                            <input type="text" name="sales_team" class="form-control"
                                value="{{ old('sales_team', $sponsorPost->sales_team) }}" placeholder="Sales team name">
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Prof Positions:</label>
                            <input type="text" name="prof_positions" class="form-control"
                                value="{{ old('prof_positions', $sponsorPost->prof_positions) }}"
                                placeholder="Professional positions">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Update Sponsor Post</button>
                </form>
            </div>

            <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
            <script>
                $(document).ready(function() {
                    // Calculate estimated cost
                    $('#click_limit').on('input', function() {
                        let clicks = $(this).val();
                        let costPerClick = 0.20;
                        let estimatedCost = (clicks * costPerClick).toFixed(2);
                        $('#estimated_cost').val('₹' + estimatedCost);
                    });
                    // Set estimated cost on load
                    let initialClicks = $('#click_limit').val();
                    if (initialClicks) {
                        let costPerClick = 0.20;
                        let estimatedCost = (initialClicks * costPerClick).toFixed(2);
                        $('#estimated_cost').val('₹' + estimatedCost);
                    }
                });
            </script>
        </div>
    </div>
@endsection
