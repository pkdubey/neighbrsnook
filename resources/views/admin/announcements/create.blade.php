@extends('admin.layout.app')

@section('content')
    <div class="intro-y box mt-3">
        <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
            <h2 class="font-bold text-2xl text-gray-800">Create Announcement</h2>
        </div>
        <div class="modal-body grid grid-cols-12 gap-4 gap-y-3">
            <div class="col-span-12">
                <form action="{{ route('admin.announcements.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-4 flex gap-4">
						<div class="flex-1">
							<label class="form-label w-full flex flex-col sm:flex-row">Title<span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span></label>
							<input type="text" name="title" class="form-control" placeholder="Enter announcement title" required>
						</div>

						<div class="flex-1">
							<label class="form-label w-full flex flex-col sm:flex-row">Links (optional)</label>
							<input type="text" name="links" class="form-control" placeholder="Enter related link (if any)">
						</div>
					</div>

					<div class="mb-3">
						<label class="form-label w-full flex flex-col sm:flex-row">Message<span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span></label>
						<textarea name="message" class="form-control" rows="2" placeholder="Enter announcement message" required></textarea>
					</div>

					<div class="mb-4 flex gap-4">
						<div class="flex-1">
							<label class="form-label w-full flex flex-col sm:flex-row">Cover Image (optional)</label>
							<input type="file" name="cover_img" class="form-control w-full border rounded px-2 py-1">
						</div>

						<div class="flex-1">
							<label class="form-label w-full flex flex-col sm:flex-row">Status <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span></label>
							<select name="status" class="form-control">
								<option value="1">Active</option>
								<option value="0">Inactive</option>
							</select>
						</div>
					</div>

					<div class="mb-4 flex gap-4">
						<div class="flex-1">
							<label class="form-label w-full flex flex-col sm:flex-row">Start Date <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span></label>
							<input type="date" name="start_date" class="form-control">
						</div>

						<div class="flex-1">
							<label class="form-label w-full flex flex-col sm:flex-row">End Date <span class="sm:ml-auto mt-1 sm:mt-0 text-xs text-gray-600">Required</span></label>
							<input type="date" name="end_date" class="form-control">
						</div>
					</div>
					
					<div class="mb-4 flex gap-4">
						<div class="flex-1">
							<!-- Countries -->
							<label class="form-label w-full flex flex-col sm:flex-row">Countries</label>
							<select name="countries[]" class="form-control countries" multiple id="country_ids">
							  @foreach ($countries as $country)
								<option value="{{ $country->id }}" {{ $country->id == 100 ? 'selected' : '' }}>{{ $country->name }}</option>
							  @endforeach
							</select>
						</div>
						<div class="flex-1">
							<!-- States -->
							<label class="form-label w-full flex flex-col sm:flex-row">States</label>
							<select name="states[]" class="form-control states" multiple id="state_ids"></select>
						</div>
					</div>
					
					<div class="mb-4 flex gap-4">
						<div class="flex-1">
							<!-- Cities -->
							<label class="form-label w-full flex flex-col sm:flex-row">Cities</label>
							<select name="cities[]" class="form-control cities" multiple id="city_ids"></select>
						</div>
						<div class="flex-1">
							<!-- Existing Neighbourhoods -->
							<label class="form-label w-full flex flex-col sm:flex-row">Neighbourhoods</label>
							<select name="neighborhoods[]" class="form-control neighborhoods" multiple id="neighborhood_ids">
							  @foreach ($neighborhoods as $neighborhood)
								<option value="{{ $neighborhood->id }}">{{ $neighborhood->name }}</option>
							  @endforeach
							</select>
						</div>
					</div>
					
                    <button type="submit" class="btn btn-primary">Create Announcement</button>
                </form>
            </div>
			<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
			<script>
			$(document).ready(function () {
				function populateOptions(selectClass, data) {
					let select = $(selectClass);
					select.empty();
					$.each(data, function (id, name) {
						select.append(`<option value="${id}">${name}</option>`);
					});
				}

				function loadStates(country_ids) {
					$.ajax({
						url: '{{ route("admin.getStates") }}',
						data: { country_ids },
						success: function (states) {
							populateOptions('.states', states);
							$('.cities, .neighborhoods').empty();
							// Load neighborhoods for country selection
							loadNeighborhoods({ country_ids });
						}
					});
				}

				function loadCities(state_ids) {
					$.ajax({
						url: '{{ route("admin.getCities") }}',
						data: { state_ids },
						success: function (cities) {
							populateOptions('.cities', cities);
							$('.neighborhoods').empty();
							// Load neighborhoods for state selection
							loadNeighborhoods({ state_ids });
						}
					});
				}

				function loadNeighborhoods(params) {
					$.ajax({
						url: '{{ route("admin.getNeighborhoods") }}',
						data: params,
						success: function (neighborhoods) {
							populateOptions('.neighborhoods', neighborhoods);
						}
					});
				}

				$('.countries').on('change', function () {
					let country_ids = $(this).val();
					if (country_ids.length > 0) {
						loadStates(country_ids);
					} else {
						$('.states, .cities, .neighborhoods').empty();
					}
				});

				$('.states').on('change', function () {
					let state_ids = $(this).val();
					if (state_ids.length > 0) {
						loadCities(state_ids);
					} else {
						$('.cities').empty();
						// Load neighborhoods only for selected countries if states unselected
						let country_ids = $('.countries').val();
						if (country_ids.length > 0) {
							loadNeighborhoods({ country_ids });
						} else {
							$('.neighborhoods').empty();
						}
					}
				});

				$('.cities').on('change', function () {
					let city_ids = $(this).val();
					if (city_ids.length > 0) {
						loadNeighborhoods({ city_ids });
					} else {
						let state_ids = $('.states').val();
						if (state_ids.length > 0) {
							loadNeighborhoods({ state_ids });
						} else {
							let country_ids = $('.countries').val();
							if (country_ids.length > 0) {
								loadNeighborhoods({ country_ids });
							} else {
								$('.neighborhoods').empty();
							}
						}
					}
				});

				// On page load if India is pre-selected
				let defaultCountryIds = $('.countries').val();
				if (defaultCountryIds.length > 0) {
					loadStates(defaultCountryIds);
				}
			});
		</script>
        </div>
    </div>
@endsection
