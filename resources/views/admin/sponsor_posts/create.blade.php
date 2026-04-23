@extends('admin.layout.app')

@section('content')
    <div class="intro-y box mt-3">
        <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
            <h2 class="font-bold text-2xl text-gray-800">Create Sponsor Post</h2>
        </div>
        <div class="modal-body grid grid-cols-12 gap-4 gap-y-3">
            <d class="col-span-12">

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.sponsor-posts.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Caption:<span
                                    class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span></label>
                            <input type="text" name="caption" class="form-control" placeholder="Enter caption" required>
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Company Name:<span
                                    class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span></label>
                            <input type="text" name="company_name" class="form-control" placeholder="Enter company name"
                                required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label>Description:</label>
                        <textarea name="description" class="form-control" placeholder="Enter description"></textarea>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">
                                Start Date:
                                <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                            </label>
                            <input type="date" name="start_date" class="w-full border rounded px-2 py-1" required>
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">
                                End Date:
                                <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span>
                            </label>
                            <input type="date" name="end_date" class="w-full border rounded px-2 py-1" required>
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Website URL:</label>
                            <input type="url" name="url" class="form-control" placeholder="https://example.com">
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">External Link:</label>
                            <input type="url" name="external_link" class="form-control"
                                placeholder="https://external-link.com">
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Playstore URL:</label>
                            <input type="url" name="playstore_url" class="form-control"
                                placeholder="https://play.google.com/store/apps/details?id=example">
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Service Type:</label>
                            <input type="text" name="service_type" class="form-control" placeholder="Service type">
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label">Budget (INR):</label>
                            <input type="number" step="0.01" min="0" id="budget_inr"
                                class="w-full border rounded px-2 py-1" placeholder="Enter budget (INR)">
                        </div>
                        <div class="flex-1">
                            <label class="form-label">Cost Per Click (INR):</label>
                            <input type="number" step="0.01" min="0.01" id="cost_per_click"
                                class="w-full border rounded px-2 py-1" value="0.20" placeholder="Cost per click">
                        </div>
                    </div>
                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label">Click Limit:</label>
                            <input type="number" name="click_limit" id="click_limit"
                                class="w-full border rounded px-2 py-1 bg-gray-100" readonly placeholder="0">
                        </div>
                        <div class="flex-1">
                            <label class="form-label">Estimated Cost:</label>
                            <input type="text" id="estimated_cost" class="w-full border rounded px-2 py-1 bg-gray-100"
                                readonly placeholder="₹0.00">
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Countries:</label>
                            <select name="country_ids[]" multiple class="w-full border rounded px-2 py-1"
                                id="country_ids">
                                @foreach ($countries as $country)
                                    <option value="{{ $country->id }}" {{ $country->id == 100 ? 'selected' : '' }}>
                                        {{ $country->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">States:</label>
                            <select name="state_ids[]" multiple class="w-full border rounded px-2 py-1"
                                id="state_ids"></select>
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Cities:</label>
                            <select name="city_ids[]" multiple class="w-full border rounded px-2 py-1"
                                id="city_ids"></select>
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Neighborhoods:</label>
                            <select name="neighborhood_ids[]" multiple class="w-full border rounded px-2 py-1"
                                id="neighborhood_ids"></select>
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Location:</label>
                            <input type="text" name="location" class="form-control" placeholder="Enter location">
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Pincode:</label>
                            <input type="text" name="pincode" class="form-control" placeholder="Enter pincode">
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Logo Image:</label>
                            <input type="file" name="logo_image" class="w-full border rounded px-2 py-1">
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Cover Image:</label>
                            <input type="file" name="cover_image" class="w-full border rounded px-2 py-1">
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Email:</label>
                            <input type="email" name="email" class="form-control" placeholder="Enter email">
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Phone:</label>
                            <input type="text" name="phone" class="form-control" placeholder="Enter phone number">
                        </div>
                    </div>

                    <div class="mb-4 flex gap-4">
                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Sales Team:</label>
                            <input type="text" name="sales_team" class="form-control" placeholder="Sales team name">
                        </div>

                        <div class="flex-1">
                            <label class="form-label w-full flex flex-col sm:flex-row">Prof Positions:</label>
                            <input type="text" name="prof_positions" class="form-control"
                                placeholder="Professional positions">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Create Sponsor Post</button>
                </form>
        </div>

        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script>
            $(document).ready(function() {
                // Populate options utility
                function populateOptions(selectId, data) {
                    let select = $(selectId);
                    select.empty();
                    $.each(data, function(id, name) {
                        select.append(`<option value="${id}">${name}</option>`);
                    });
                }

                // Country -> State, City, Neighborhood
                $('#country_ids').on('change', function() {
                    let countryIds = $(this).val();

                    $.get('{{ route('admin.location.states') }}', {
                        country_ids: countryIds
                    }, function(data) {
                        populateOptions('#state_ids', data);
                        populateOptions('#city_ids', {}); // reset
                        populateOptions('#neighborhood_ids', {}); // reset
                    });

                    $.get('{{ route('admin.location.neighborhoods') }}', {
                        country_ids: countryIds
                    }, function(data) {
                        populateOptions('#neighborhood_ids', data);
                    });
                });

                // State -> City, Neighborhood
                $('#state_ids').on('change', function() {
                    let stateIds = $(this).val();

                    $.get('{{ route('admin.location.cities') }}', {
                        state_ids: stateIds
                    }, function(data) {
                        populateOptions('#city_ids', data);
                        populateOptions('#neighborhood_ids', {}); // reset
                    });

                    $.get('{{ route('admin.location.neighborhoods') }}', {
                        state_ids: stateIds
                    }, function(data) {
                        populateOptions('#neighborhood_ids', data);
                    });
                });

                // City -> Neighborhood
                $('#city_ids').on('change', function() {
                    let cityIds = $(this).val();

                    $.get('{{ route('admin.location.neighborhoods') }}', {
                        city_ids: cityIds
                    }, function(data) {
                        populateOptions('#neighborhood_ids', data);
                    });
                });

                // Trigger change on country select to load states on page load
                $('#country_ids').trigger('change');

                // Budget/Cost/Click Limit calculation logic
                function recalculateClickLimit() {
                    let budget = parseFloat($('#budget_inr').val()) || 0;
                    let costPerClick = parseFloat($('#cost_per_click').val()) || 0.20;
                    let clickLimit = 0;
                    if (costPerClick > 0) {
                        clickLimit = Math.floor(budget / costPerClick);
                    }
                    $('#click_limit').val(clickLimit);
                    $('#estimated_cost').val('₹' + (clickLimit * costPerClick).toFixed(2));
                }

                $('#budget_inr, #cost_per_click').on('input', recalculateClickLimit);
            });
        </script>
    </div>
    </div>
@endsection
