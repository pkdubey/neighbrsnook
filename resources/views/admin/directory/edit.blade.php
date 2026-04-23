@extends('admin.layout.app')

<style>

/* Full Form Outer Box */
.intro-y.box {
    padding: 35px !important;
    border-radius: 12px !important;
    background: #ffffff !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.07) !important;
}

/* Headings */
.intro-y.box h2 {
    padding-bottom: 10px !important;
    margin-bottom: 25px !important;
    border-bottom: 1px solid #e5e7eb !important;
    font-size: 22px !important;
}

/* Grid spacing */
.grid-cols-12 > div {
    padding: 5px 0 !important;
}

/* Labels */
label {
    font-size: 14px !important;
    font-weight: 600 !important;
    margin-bottom: 6px !important;
    display: block !important;
}

/* Inputs & Selects */
.input, select.input {
    width: 100% !important;
    padding: 10px 14px !important;
    border-radius: 8px !important;
    border: 1px solid #d1d5db !important;
    background: #f9fafb !important;
    font-size: 14px !important;
}

/* Multi Select */
#neighborhoods {
    height: 160px !important;
    background: #f9fafb !important;
}

/* Save Button */
.btn-primary {
    background: #3b82f6 !important;
    border: none !important;
    padding: 12px 28px !important;
    border-radius: 8px !important;
    font-size: 16px !important;
    font-weight: 600 !important;
    box-shadow: 0 4px 8px rgba(59,130,246,0.3) !important;
    transition: 0.2s ease !important;
}

.btn-primary:hover {
    background: #2563eb !important;
    transform: translateY(-1px) !important;
}

</style>
@section('content')
<div class="intro-y box mt-5 p-6" style="padding: 80px !important;">

    <h2 class="text-xl font-bold mb-6">✏️ Edit Directory</h2>

    <form action="{{ route('admin.directory.update', $directory->id) }}" method="POST">
        @csrf
        <div class="grid grid-cols-12 gap-6">

            {{-- Name --}}
            <div class="col-span-6">
                <label>Name</label>
                <input type="text" name="name" class="input" value="{{ $directory->name }}">
            </div>

            {{-- Category --}}
            <div class="col-span-6">
                <label>Category</label>
                <select name="category_id" class="input">
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $directory->category_id == $cat->id ? 'selected' : '' }}>
                            {{ $cat->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Contact 1 --}}
            <div class="col-span-6">
                <label>Contact 1</label>
                <input type="text" name="contact_one" class="input" value="{{ $directory->contact_one }}">
            </div>

            {{-- Contact 2 --}}
            <div class="col-span-6">
                <label>Contact 2</label>
                <input type="text" name="contact_two" class="input" value="{{ $directory->contact_two }}">
            </div>

            {{-- Latitude --}}
            <div class="col-span-6">
                <label>Latitude</label>
                <input type="text" name="lat" class="input" value="{{ $directory->lat }}">
            </div>

            {{-- Longitude --}}
            <div class="col-span-6">
                <label>Longitude</label>
                <input type="text" name="longt" class="input" value="{{ $directory->longt }}">
            </div>

            {{-- Country (Fixed 100) --}}
            <div class="col-span-6">
                <label>Country</label>
                <select name="country" id="country" class="input" disabled>
                    @foreach ($countries as $country)
                        <option value="{{ $country->id }}" {{ $country->id == 100 ? 'selected' : '' }}>
                            {{ $country->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- State --}}
            <div class="col-span-6">
                <label>State</label>
                <select name="state" id="state" class="input">
                    <option value="">Loading...</option>
                </select>
            </div>

            {{-- City --}}
            <div class="col-span-6">
                <label>City</label>
                <select name="city" id="city" class="input">
                    <option value="">Loading...</option>
                </select>
            </div>

            {{-- Pincode --}}
            <div class="col-span-6">
                <label>Pincode</label>
                <input type="text" name="pincode" class="input" value="{{ $directory->pincode }}">
            </div>

            {{-- Address --}}
            <div class="col-span-12">
                <label>Address</label>
                <input type="text" name="address" class="input" value="{{ $directory->address }}">
            </div>

            {{-- Website --}}
            <div class="col-span-6">
                <label>Website Link</label>
                <input type="text" name="website_links" class="input" value="{{ $directory->website_links }}">
            </div>

            {{-- Neighborhoods --}}
            <div class="col-span-6">
                <label>Select Neighborhoods</label>
                <select name="neighborhoods[]" id="neighborhoods" class="input" multiple size="6">
                    <option value="">Select City First</option>
                </select>
            </div>

        </div>

        <div class="mt-8 text-right">
            <button type="submit" class="btn btn-primary px-8 py-2">💾 Update</button>
        </div>

    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$(document).ready(function() {

    let oldState = "{{ $directory->cities?->state_id }}";
    let oldCity  = "{{ $directory->city }}";
    let selectedNeighborhoods = @json($directory->neighborhoods->pluck('id'));

    // Load initial states for country 100
    loadStates(100, oldState, oldCity);

    // When state changes -> load cities
    $('#state').on('change', function() {
        let stateId = $(this).val();
        loadCities(stateId);
    });

    // When city changes -> load neighborhoods
    $('#city').on('change', function() {
        let cityId = $(this).val();
        loadNeighborhoods(cityId);
    });

    function loadStates(countryId, selectedState = null, selectedCity = null) {
        $.get("/admin/get-states/" + countryId, function(states) {
            let html = '<option value="">Select State</option>';
            states.forEach(s => {
                html += `<option value="${s.id}" ${s.id == selectedState ? 'selected' : ''}>${s.name}</option>`;
            });
            $('#state').html(html);

            if(selectedState) {
                loadCities(selectedState, selectedCity);
            }
        });
    }

    function loadCities(stateId, selectedCity = null) {
        if(!stateId) {
            $('#city').html('<option value="">Select City</option>');
            $('#neighborhoods').html('<option>Select City First</option>');
            return;
        }

        $.get("/admin/get-cities/" + stateId, function(cities) {
            let html = '<option value="">Select City</option>';
            cities.forEach(c => {
                html += `<option value="${c.id}" ${c.id == selectedCity ? 'selected' : ''}>${c.name}</option>`;
            });
            $('#city').html(html);

            if(selectedCity) {
                loadNeighborhoods(selectedCity);
            } else {
                $('#neighborhoods').html('<option>Select City First</option>');
            }
        });
    }

    function loadNeighborhoods(cityId) {
        if(!cityId) {
            $('#neighborhoods').html('<option>Select City First</option>');
            return;
        }

        $('#neighborhoods').html('<option>Loading...</option>');

        $.get("/admin/get-neighborhoods/" + cityId, function(res) {
            $('#neighborhoods').empty();
            res.forEach(n => {
                $('#neighborhoods').append(
                    `<option value="${n.id}" ${selectedNeighborhoods.includes(n.id) ? 'selected' : ''}>${n.name}</option>`
                );
            });
        });
    }

});

</script>
@endsection
