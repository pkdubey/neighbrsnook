@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">Edit Announcement</h2>
    </div>

    <div class="modal-body grid grid-cols-12 gap-4 gap-y-3">
        <div class="col-span-12">
            <form action="{{ route('admin.announcements.update', $announcement->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                    <div class="mb-4 flex gap-4">
						<div class="flex-1">
							<label class="form-label">Title</label>
							<input type="text" name="title" class="form-control"
								value="{{ old('title', $announcement->title) }}" required>
						</div>
						<div class="flex-1">
							<label class="form-label">Links (optional)</label>
							<input type="text" name="links" class="form-control"
								value="{{ old('links', $announcement->links) }}">
						</div>
					</div>

					<div class="mb-3">
						<label class="form-label">Message</label>
						<textarea name="message" class="form-control" rows="2" required>{{ old('message', $announcement->message) }}</textarea>
					</div>

					<div class="mb-4 flex gap-4">
						<div class="flex-1">
							<label class="form-label">Cover Image</label>
							<input type="file" name="cover_img" class="form-control">

							@if ($announcement->cover_img)
								<div class="mt-2">
									<strong>Current Image:</strong><br>
									<img src="{{ asset('storage/' . $announcement->cover_img) }}" alt="Cover Image"
										style="max-width: 200px; height: auto; border:1px solid #ccc; padding: 4px;">
								</div>
							@endif
						</div>
						<div class="flex-1">
							<label class="form-label">Status</label>
							<select name="status" class="form-control">
								<option value="1" {{ $announcement->status ? 'selected' : '' }}>Active</option>
								<option value="0" {{ !$announcement->status ? 'selected' : '' }}>Inactive</option>
							</select>
						</div>
					</div>

					<div class="mb-4 flex gap-4">
						<div class="flex-1">
							<label class="form-label">Start Date</label>
							<input type="date" name="start_date" class="form-control"
								value="{{ old('start_date', $announcement->start_date) }}">
						</div>

						<div class="flex-1">
							<label class="form-label">End Date</label>
							<input type="date" name="end_date" class="form-control"
								value="{{ old('end_date', $announcement->end_date) }}">
						</div>
					</div>

					<!-- Countries -->
					<div class="mb-4 flex gap-4">
						<div class="flex-1">
							<label class="form-label">Countries</label>
							<select name="countries[]" class="form-control countries" multiple id="country_ids">
								@foreach ($countries as $country)
									<option value="{{ $country->id }}"
										{{ in_array($country->id, $selectedCountryIds) ? 'selected' : '' }}>
										{{ $country->name }}</option>
								@endforeach
							</select>
						</div>

						<div class="flex-1">
							<label class="form-label">States</label>
							<select name="states[]" class="form-control states" multiple id="state_ids">
								@foreach ($states as $state)
									<option value="{{ $state->id }}"
										{{ in_array($state->id, $selectedStateIds) ? 'selected' : '' }}>
										{{ $state->name }}
									</option>
								@endforeach
							</select>
						</div>
					</div>

					<div class="mb-4 flex gap-4">
						<div class="flex-1">
							<label class="form-label">Cities</label>
							<select name="cities[]" class="form-control cities" multiple id="city_ids">
								@foreach ($cities as $city)
									<option value="{{ $city->id }}"
										{{ in_array($city->id, $selectedCityIds) ? 'selected' : '' }}>
										{{ $city->name }}
									</option>
								@endforeach
							</select>
						</div>

						<div class="flex-1">
							<label class="form-label">Neighbourhoods</label>
							<select name="neighborhoods[]" class="form-control neighborhoods" multiple required>
								@foreach ($neighborhoods as $neighborhood)
									<option value="{{ $neighborhood->id }}"
										{{ in_array($neighborhood->id, $selectedNeighborhoodIds) ? 'selected' : '' }}>
										{{ $neighborhood->name }}</option>
								@endforeach
							</select>
						</div>
					</div>

					<button type="submit" class="btn btn-primary">Update Announcement</button>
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
						}
					});

					$('.cities').on('change', function () {
						let city_ids = $(this).val();
						if (city_ids.length > 0) {
							loadNeighborhoods({ city_ids });
						} else {
							$('.neighborhoods').empty();
						}
					});
				});			
		</script>
        </div>
    </div>
@endsection
