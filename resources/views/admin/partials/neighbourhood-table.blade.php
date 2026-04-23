<!-- Clean Modal Implementation - Production Ready -->
<style>
    .sticky-column {
        position: -webkit-sticky;
        position: sticky;
        left: 0;
        background: white;
        z-index: 2;		
        /* Ensure the sticky column is above other content */
    }

    .sticky-header {
        position: -webkit-sticky;
        position: sticky;
        top: 0;
        background: white;
        z-index: 3;
        /* Ensure the sticky header is above other content */
    }
	
	.table-container {
        max-height: 600px;
        overflow: auto;
    }

    table {
        border-collapse: collapse;
        width: 100%;
    }

    th, td {
        padding: 8px 16px;
        border: 1px solid #ddd;
        white-space: nowrap;
    }

    /* Modal Styles */
    #deleteModal {
        display: none;
        position: fixed;
        z-index: 999999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
    }

    #deleteModal.show {
        display: block !important;
    }

    .modal-content {
        background-color: white;
        margin: 10% auto;
        padding: 30px;
        border-radius: 8px;
        width: 90%;
        max-width: 500px;
        text-align: center;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        position: relative;
    }

    .modal-header {
        font-size: 20px;
        font-weight: bold;
        margin-bottom: 20px;
        color: #333;
    }

    .modal-body {
        font-size: 16px;
        margin-bottom: 30px;
        color: #666;
        line-height: 1.5;
    }

    .modal-footer {
        display: flex;
        justify-content: center;
        gap: 15px;
    }

    .btn-cancel, .btn-delete {
        border: none;
        padding: 12px 25px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 14px;
        font-weight: bold;
        transition: all 0.3s;
        min-width: 100px;
    }

    .btn-cancel {
        background-color: #6c757d;
        color: white;
    }

    .btn-cancel:hover {
        background-color: #545b62;
    }

    .btn-delete {
        background-color: #dc3545;
        color: white;
    }

    .btn-delete:hover {
        background-color: #c82333;
    }

    .delete-btn {
        cursor: pointer !important;
        color: #dc3545 !important;
    }
    
    .delete-btn:hover {
        background-color: rgba(220, 53, 69, 0.1) !important;
        color: #c82333 !important;
    }
	.members-count-link {
		display: inline-block;
		padding: 6px 12px;
		background-color: #E3F2FD;
		color: #0066CC;
		border: 2px solid #0066CC;
		border-radius: 20px;
		font-weight: 700;
		font-size: 14px;
		text-decoration: none;
		cursor: pointer;
		transition: all 0.3s ease;
		min-width: 45px;
		text-align: center;
	}

	.members-count-link:hover {
		background-color: #BBDEFB;
		color: #0052a3;
		border-color: #0052a3;
		box-shadow: 0 4px 12px rgba(0, 102, 204, 0.4);
		transform: scale(1.08);
	}

	.members-count-link:active {
		background-color: #90CAF9;
		transform: scale(0.97);
		box-shadow: 0 2px 6px rgba(0, 102, 204, 0.3);
	}

</style>

<div class="preview">
	<!-- Only show messages if they exist -->
    @if(session()->has('success') || session()->has('error'))
        <div class="mb-4">
            @if(session('success'))
                <p class="text-green-600">{{ session('success') }}</p>
            @endif
            @if(session('error'))
                <p class="text-red-600">{{ session('error') }}</p>
            @endif
        </div>
    @endif
    <div class="overflow-x-auto">
        <table id="neighborhoodTable" class="table">
            <thead class="sticky-header bg-gray-100 font-semibold">
                <tr class="text-gray-800">
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header sticky-column">#</th>
                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap sticky-header">N'hood_Name</th>
					<th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Mbrs#</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Radius</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Nearby_Radius</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Status</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Views</th>
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Delete</th>                    
                    <th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Nearby#</th>
                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap sticky-header">Nearby_Name</th>
                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap sticky-header">City</th>
                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap sticky-header">State</th>
                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap sticky-header">Pin Code</th>
					<th class="border-b-2 dark:border-dark-5 whitespace-nowrap sticky-header">Created_by</th>
					<th class="border-b-2 dark:border-dark-5 whitespace-nowrap sticky-header">Updated_by</th>
					<th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Created_at</th>
					<th class="border-b-2 dark:border-dark-5 text-center whitespace-nowrap sticky-header">Updated_at</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($neighborhoods as $key => $neighborhood)
                <tr class="bg-white border-b">
                    <td class="border border-gray-300 px-4 py-2 sticky-column">{{ $key + 1 }}</td>
                    <td class="border-b whitespace-nowrap">{{ $neighborhood->name }}</td>
					<td class="border-b text-center whitespace-nowrap">
						<a class="members-count-link" 
						   href="{{ route('members.info.index') }}?query={{ urlencode($neighborhood->name) }}" 
						   title="Click to view members in {{ $neighborhood->name }}">
							{{ $neighborhood->verifiedUsers->count() }}
						</a>
					</td>
                    <td class="border-b text-center whitespace-nowrap">{{ $neighborhood->primary_radius }}</td>
                    <td class="border-b text-center whitespace-nowrap">{{ $neighborhood->secondary_radius }}</td>
                    <td class="border-b text-center whitespace-nowrap">
                        @if($neighborhood->status == 1)
                        <span class="flex items-center justify-center text-theme-9">
                            <i data-feather="check-square" class="w-4 h-4 mr-2"></i> Active
                        </span>
                        @else
                        <span class="flex items-center justify-center text-theme-6">
                            <i data-feather="x-circle" class="w-4 h-4 mr-2"></i> Inactive
                        </span>
                        @endif
                    </td>
                    <td class="border-b text-center whitespace-nowrap">
                        <a class="flex items-center text-theme-1 mr-3" href="{{ route('neighborhood.edit', $neighborhood->id) }}"> <i data-feather="eye" class="w-4 h-4 mr-1"></i> View</a>
                    </td>
                    <td class="border-b text-center whitespace-nowrap">
                        <button class="flex items-center text-theme-6 delete-btn" 
                           onclick="showDeleteModal('{{ route('neighborhood.delete', $neighborhood->id) }}', '{{ str_replace("'", "\'", $neighborhood->name) }}')">
                           <i data-feather="trash" class="w-4 h-4 mr-1"></i> Delete
                        </button>
                    </td>                    
                    <td class="border-b text-center whitespace-nowrap">
						{{ $neighborhood->defaultNearbyNeighborhoods->count() }}
					</td>
					<td class="border-b whitespace-nowrap">
						@foreach ($neighborhood->defaultNearbyNeighborhoods as $nearby)
							{{ $nearby->defaultNearby->name ?? '' }}@if(!$loop->last), @endif
						@endforeach
					</td>                    
                    <td class="border-b whitespace-nowrap">{{ $neighborhood->city->name ?? null}}</td>
                    <td class="border-b whitespace-nowrap">{{ $neighborhood->state->name ?? null}}</td>
                    <td class="border-b whitespace-nowrap">{{ $neighborhood->pincode ?? null}}</td>
					<td class="border-b text-center whitespace-nowrap">{{ $neighborhood->creator->name ?? null }}</td>
                    <td class="border-b text-center whitespace-nowrap">{{ $neighborhood->updater->name ?? null }}</td>
					<td class="border-b text-center whitespace-nowrap">{{ $neighborhood->created_at?->format('d-m-Y H:i:s') ?? null}}</td>
					<td class="border-b text-center whitespace-nowrap">{{ $neighborhood->updated_at?->format('d-m-Y H:i:s') ?? null}}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">
    {{ $neighborhoods->links() }}
</div>

<script>
    let currentDeleteUrl = '';

    function showDeleteModal(url, name) {
        currentDeleteUrl = url;
        
        const messageEl = document.getElementById('deleteMessage');
        messageEl.innerHTML = `Are you sure you want to delete <strong>"${name}"</strong>?<br><small style="color: #999;">This action cannot be undone.</small>`;
        
        const modalEl = document.getElementById('deleteModal');
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
    }

    function closeModal() {
        const modalEl = document.getElementById('deleteModal');
        modalEl.classList.remove('show');
        modalEl.style.display = 'none';
        
        currentDeleteUrl = '';
    }

    function confirmDelete() {
        if (currentDeleteUrl) {
            window.location.href = currentDeleteUrl;
        }
    }

    document.addEventListener('click', function(e) {
        const modal = document.getElementById('deleteModal');
        if (e.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeModal();
        }
    });
</script>