<style>
    .table-header-left th {
        text-align: left !important;
        vertical-align: top !important;
    }
    .disabled-button {
        opacity: 0.5;
        cursor: not-allowed;
        pointer-events: none;
    }
	.video-wrapper {
		position: relative;
		display: inline-block;
	}

	.video-thumb {
		width: 100%;
		height: 100%;
		object-fit: cover;
		pointer-events: none;
	}

	/* Hide browser video controls */
	.video-thumb::-webkit-media-controls,
	.video-thumb::-webkit-media-controls-enclosure {
		display: none !important;
	}

	.play-icon {
		position: absolute;
		top: 50%;
		left: 50%;
		transform: translate(-50%, -50%);
		z-index: 20;
		background: rgba(0,0,0,0.6);
		width: 50px;
		height: 50px;
		border-radius: 50%;
		color: white;
		font-size: 22px;
		display: flex;
		align-items: center;
		justify-content: center;
	}
</style>

<!-- GLightbox CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />

@extends('admin.layout.app')
@section('content')
<div class="intro-y box mt-3">
    <div class="flex flex-wrap items-center justify-between p-5 border-b border-gray-200 bg-gray-100 gap-3">
        <h2 class="font-bold text-2xl text-gray-800">BUSINESS DETAILS</h2>
	</div>

        <div class="p-5 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Basic Info -->
                <div class="border p-4 rounded">
                    <h3 class="font-bold text-xl text-info mb-3">Basic Information</h3>
                    <table class="w-full border border-gray-300 text-base">
                        <tbody class="table-header-left">
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">ID</th>
                                <td class="p-2 font-bold">{{ $business->id ?? '-' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Business Name</th>
                                <td class="p-2 font-bold">{{ $business->name ?? '-' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Owner</th>
                                <td class="p-2">{{ $business->user->name ?? '' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Category</th>
                                <td class="p-2">{{ $business->category->title ?? '-' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Tag Line</th>
                                <td class="p-2">{{ $business->tag_line ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Description</th>
                                <td class="p-2">{{ $business->description ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Status</th>
                                <td class="p-2">
                                    <span class="{{ $business->status == 1 ? 'text-success font-bold' : 'text-danger font-bold' }}">
                                        {{ $business->status == 1 ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Contact Info -->
                <div class="border p-4 rounded">
                    <h3 class="font-bold text-xl text-info mb-3">Contact Information</h3>
                    <table class="w-full border border-gray-300 text-base">
                        <tbody class="table-header-left">
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Mobile</th>
                                <td class="p-2">{{ $business->mobile ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Telephone</th>
                                <td class="p-2">{{ $business->telephone ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Email</th>
                                <td class="p-2">{{ $business->email ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Website</th>
                                <td class="p-2">{{ $business->website ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Document Type</th>
                                <td class="p-2">{{ $business->doc_type ?? 'N/A' }}</td>
                            </tr>
                            <tr>
								<th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Uploaded Document</th>
								<td class="p-2 flex flex-wrap gap-2">
									@if($business->documents->isNotEmpty())
										@foreach($business->documents as $doc)
											@php
												$path = asset('storage/'.$doc->doc);
												$extension = strtolower(pathinfo($doc->doc, PATHINFO_EXTENSION));
												$imageExtensions = ['jpg','jpeg','png','gif','webp'];
											@endphp

											@if(in_array($extension, $imageExtensions))
												<a href="{{ $path }}" class="glightbox" data-gallery="docs">
													<img src="{{ $path }}" class="h-32 w-auto border rounded cursor-pointer" />
												</a>
											@elseif($extension == 'pdf')
												<a href="{{ $path }}" target="_blank" class="glightbox-doc block border rounded p-3 text-sm bg-gray-100 cursor-pointer">
													📄 View PDF
												</a>
											@else
												<span class="text-gray-500">Unsupported file</span>
											@endif

										@endforeach
									@else
										N/A
									@endif
								</td>
							</tr>

							<tr>
								<th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Business Image</th>
								<td class="p-2 flex flex-wrap gap-2">
									@if($business->media->isNotEmpty())
										@foreach($business->media as $media)

											@php
												$file = $media->media_url;
												$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
												$isVideo = in_array($ext, ['mp4', 'mov', 'avi', 'mkv', 'webm']);
											@endphp

											@if($isVideo)
												<a href="{{ asset('storage/'.$file) }}" class="glightbox" data-gallery="media">
													<div class="video-wrapper" style="width:140px; height:110px;">
														
														<video class="video-thumb" preload="metadata" muted>
															<source src="{{ asset('storage/'.$file) }}#t=0.5">
														</video>

														<div class="play-icon">▶</div>
													</div>
												</a>
											@else
												<a href="{{ asset('storage/'.$file) }}" class="glightbox" data-gallery="media">
													<img src="{{ asset('storage/'.$file) }}" class="h-32 w-auto border rounded cursor-pointer">
												</a>
											@endif

										@endforeach
									@else
										N/A
									@endif
								</td>
							</tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Address & Timings -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="border p-4 rounded">
                    <h3 class="font-bold text-xl text-info mb-3">Address Information</h3>
                    <table class="w-full border border-gray-300 text-base">
                        <tbody class="table-header-left">
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Neighborhood</th>
                                <td class="p-2">{{ $business->neighborhood->name ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">City</th>
                                <td class="p-2">{{ $business->city->name ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">State</th>
                                <td class="p-2">{{ $business->state->name ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Country</th>
                                <td class="p-2">{{ $business->country->name ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Address Line 1</th>
                                <td class="p-2">{{ $business->address_line1 ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Address Line 2</th>
                                <td class="p-2">{{ $business->address_line2 ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Pincode</th>
                                <td class="p-2">{{ $business->pincode ?? 'N/A' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="border p-4 rounded">
                    <h3 class="font-bold text-xl text-info mb-3">Timings & Weekly Off</h3>
                    <table class="w-full border border-gray-300 text-base">
                        <tbody class="table-header-left">
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">From Time</th>
                                <td class="p-2">{{ $business->from_time ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">To Time</th>
                                <td class="p-2">{{ $business->to_time ?? 'N/A' }}</td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Weekly Off(s)</th>
                                <td class="p-2">
                                    @if($business->weeklyOffs->count())
                                    {{ $business->weeklyOffs->pluck('day_of_week')->implode(', ') }}
                                    @else
                                    N/A
                                    @endif
                                </td>
                            </tr>                            
                        </tbody>
                    </table>
                </div>

                <div class="border p-4 rounded">
                    <h3 class="font-bold text-xl text-info mb-3">Activation</h3>
                    <table class="w-full border border-gray-300 text-base">
                        <tbody class="table-header-left">
							<tr class="border-b border-gray-200">
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Approved On</th>
                                <td class="p-2">{{ $business->approved_on ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th class="text-left p-2 font-semibold bg-gray-100 w-1/4">Remark</th>
                                <td class="p-2"><textarea name="remark" id="remark" class="form-control" rows="2" required>{{ $business->remark ?? '' }}</textarea></td>
                            </tr>
                            <tr class="border-b border-gray-200">
                                <td colspan="2" class="text-center">
                                    <!-- Button to Activate: Disable if status = 1, Enable if status = 0 -->
                                    @if($business->status == 0)
                                        <form action="{{ route('business.activate') }}" method="POST" class="inline-block">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $business->id }}">
                                            <button type="submit" name="action" value="approve" class="btn btn-warning fw-bold">
                                              ⏳ Approve
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" class="btn btn-success fw-bold disabled-button" disabled>
                                            ✅ Approved
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="border p-4 rounded mt-4">
                    <h3 class="font-bold text-xl text-info mb-3">Deactivation</h3>
                    <table class="w-full border border-gray-300 text-base">
                        <tbody>
                            <tr class="border-b border-gray-200">
                                <td colspan="2" class="text-center">
                                    <!-- Button to Deactivate: Enable if active_status = 0, Disable if active_status = 1 -->
                                    @if($business->active_status == 1)
                                        <form action="{{ route('business.deactivate') }}" method="POST" class="inline-block">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $business->id }}">

                                            <!-- Remarks input field -->
                                            <div class="mb-3">
                                                <label for="remarks" class="form-label">Remarks</label>
                                                <textarea name="remarks" id="remarks" class="form-control" rows="3" required></textarea>
                                            </div>

                                            <button type="submit" name="action" value="await" class="btn btn-danger fw-bold">
                                                ❌ Deactivate
                                            </button>
                                        </form>
                                    @else
                                        <div class="mb-3">
                                            <label for="remarks_disabled" class="form-label">Remarks</label>
                                            <textarea name="remarks_disabled" id="remarks_disabled" class="form-control disabled-button" rows="3" disabled></textarea>
                                        </div>
                                        <button type="button" class="btn btn-danger fw-bold disabled-button" disabled>
                                            ❌ Deactivated
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="border p-4 rounded mt-4">
                    <h3 class="font-bold text-xl text-info mb-3">Reject</h3>
                    <table class="w-full border border-gray-300 text-base">
                        <tbody>
                            <tr class="border-b border-gray-200">
                                <td colspan="2" class="text-center">
                                    <!-- Button to Reject: Enable if rejected = 0, Disable if rejected = 1 -->
                                    @if($business->rejected == 0 && $business->status == 0)
                                        <form action="{{ route('business.reject') }}" method="POST" class="inline-block">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $business->id }}">

                                            <!-- Remarks input field -->
                                            <div class="mb-3">
                                                <label for="reject_remarks" class="form-label">Remarks</label>
                                                <textarea name="remarks" id="reject_remarks" class="form-control" rows="3" required></textarea>
                                            </div>

                                            <button type="submit" class="btn btn-warning w-100 fw-bold">🚫 Reject</button>
                                        </form>
                                    @else
                                        <div class="mb-3">
                                            <label for="reject_remarks_disabled" class="form-label">Remarks</label>
                                            <textarea name="reject_remarks_disabled" id="reject_remarks_disabled" class="form-control disabled-button" rows="3" disabled></textarea>
                                        </div>
                                        <button type="button" class="btn btn-warning w-100 fw-bold disabled-button" disabled>
                                            🚫 Rejected
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<!-- GLightbox JS -->
<script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
<script>
    const lightbox = GLightbox({
        selector: '.glightbox'
    });
</script>
@endpush
