@extends('admin.layout.app')
<style>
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

/* Save Button Align */
.form-save-button {
    margin-top: 35px !important;
    text-align: left !important; /* LEFT ALIGN */
}

</style>

</style>
@section('content')
<div class="intro-y box mt-5 p-6" style="padding: 80px !important;">

    <h2 class="text-xl font-bold mb-6">➕ Create Directory</h2>

    <form action="{{ route('admin.directory.store') }}" method="POST">
        @csrf

        <div class="grid grid-cols-12 gap-6">

            {{-- Name --}}
            <div class="col-span-6">
                <label class="font-semibold mb-1 block">Name</label>
                <input type="text" name="name" class="input w-full" value="{{ old('name') }}">
            </div>

            {{-- Category --}}
            <div class="col-span-6">
                <label class="font-semibold mb-1 block">Category</label>
                <select name="category_id" class="input w-full">
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->title }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Contact 1 --}}
            <div class="col-span-6">
                <label class="font-semibold mb-1 block">Contact 1</label>
                <input type="text" name="contact_one" class="input w-full" value="{{ old('contact_one') }}">
            </div>

            {{-- Contact 2 --}}
            <div class="col-span-6">
                <label class="font-semibold mb-1 block">Contact 2</label>
                <input type="text" name="contact_two" class="input w-full" value="{{ old('contact_two') }}">
            </div>

            {{-- Latitude --}}
            <div class="col-span-6">
                <label class="font-semibold mb-1 block">Latitude</label>
                <input type="text" name="lat" class="input w-full" value="{{ old('lat') }}">
            </div>

            {{-- Longitude --}}
            <div class="col-span-6">
                <label class="font-semibold mb-1 block">Longitude</label>
                <input type="text" name="longt" class="input w-full" value="{{ old('longt') }}">
            </div>

            {{-- Country --}}
            <div class="col-span-6">
                <label class="font-semibold mb-1 block">Country</label>
                <select name="country" id="country" class="input w-full" required>
                    <option value="">Select Country</option>
                    @foreach ($countries as $country)
                        <option value="{{ $country->id }}"
                            {{ (string)$country->id === (string)old('country', 100) ? 'selected' : '' }}>
                            {{ $country->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- State --}}
            <div class="col-span-6">
                <label class="font-semibold mb-1 block">State</label>
                <select name="state" id="state" class="input w-full" required>
                    <option value="">{{ old('state') ? 'Loading...' : 'Select State' }}</option>
                </select>
            </div>

            {{-- City --}}
            <div class="col-span-6">
                <label class="font-semibold mb-1 block">City</label>
                <select name="city" id="city" class="input w-full" required>
                    <option value="">{{ old('city') ? 'Loading...' : 'Select City' }}</option>
                </select>
            </div>

            {{-- Pincode --}}
            <div class="col-span-6">
                <label class="font-semibold mb-1 block">Pincode</label>
                <input type="text" name="pincode" class="input w-full" value="{{ old('pincode') }}">
            </div>

            {{-- Address --}}
            <div class="col-span-12">
                <label class="font-semibold mb-1 block">Address</label>
                <input type="text" name="address" class="input w-full" value="{{ old('address') }}">
            </div>

            {{-- Website --}}
            <div class="col-span-6">
                <label class="font-semibold mb-1 block">Website Link</label>
                <input type="text" name="website_links" class="input w-full" value="{{ old('website_links') }}">
            </div>

            {{-- Neighborhoods --}}
            <div class="col-span-6">
                <label class="font-semibold mb-1 block">Select Neighborhoods</label>
                <select name="neighborhoods[]" id="neighborhoods" class="input w-full" multiple size="6">
                    <option value="">Select City First</option>
                </select>
            </div>

        </div>

        <div class="mt-8 text-right">
            <button type="submit" class="btn btn-primary px-8 py-2">💾 Save</button>
        </div>

    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

{{-- ---------------------- COUNTRY > STATE > CITY ---------------------- --}}
<script>
$(document).ready(function() {

    const oldCountry = "{{ old('country', 100) }}";
    const oldState   = "{{ old('state') }}";
    const oldCity    = "{{ old('city') }}";

    $('#country').on('change', function () {
        let countryId = $(this).val();
        $('#state').html('<option value="">Loading...</option>');
        $('#city').html('<option value="">Select State First</option>');

        $.get("{{ url('admin/get-states') }}/" + countryId, function(states){
            let html = '<option value="">Select State</option>';
            states.forEach(s => html += `<option value="${s.id}">${s.name}</option>`);
            $('#state').html(html);
        });
    });

    $('#state').on('change', function () {
        let stateId = $(this).val();
        $('#city').html('<option value="">Loading...</option>');

        $.get("{{ url('admin/get-cities') }}/" + stateId, function(cities){
            let html = '<option value="">Select City</option>';
            cities.forEach(c => html += `<option value="${c.id}">${c.name}</option>`);
            $('#city').html(html);
        });
    });

    // Restore if old values exist
    if (oldCountry) {
        $.get("{{ url('admin/get-states') }}/" + oldCountry, function(states) {

            let html = '<option value="">Select State</option>';
            states.forEach(s => html += `<option value="${s.id}">${s.name}</option>`);
            $('#state').html(html);

            if (oldState) {
                $('#state').val(oldState);

                $.get("{{ url('admin/get-cities') }}/" + oldState, function(cities) {

                    let html2 = '<option value="">Select City</option>';
                    cities.forEach(c => html2 += `<option value="${c.id}">${c.name}</option>`);
                    $('#city').html(html2);

                    if (oldCity) $('#city').val(oldCity);
                });
            }
        });
    }
});
</script>

{{-- ---------------------- LOAD NEIGHBORHOODS ---------------------- --}}
<script>
$(document).ready(function () {

    $('#city').on('change', function () {
        let cityId = $(this).val();
        $('#neighborhoods').html('<option>Loading...</option>');

        if(cityId) {
            $.ajax({
                url: "/admin/get-neighborhoods/" + cityId,
                type: "GET",
                success: function (response) {
                    $('#neighborhoods').empty();
                    $.each(response, function (index, n) {
                        $('#neighborhoods').append(
                            '<option value="' + n.id + '">' + n.name + '</option>'
                        );
                    });
                }
            });
        } else {
            $('#neighborhoods').html('<option>Select City First</option>');
        }
    });

});
</script>

@endsection
