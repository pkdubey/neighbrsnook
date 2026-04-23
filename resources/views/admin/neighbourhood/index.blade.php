@extends('admin.layout.app')
@section('content')
@if(session('failed_data'))
<div id="failed_message">
    <h4>Failed Insertions</h4>
    <ul>
        @foreach(session('failed_data') as $key => $item)
        <li>{{ $key }} - {{ json_encode($item) }}</li>
        @endforeach
    </ul>
</div>
@endif

@if(session('inserted_data'))
<div id="inserted_message">
    <h4>Inserted Neighborhoods</h4>
    <ul>
        @foreach(session('inserted_data') as $neighborhood)
        @foreach($neighborhood as $name => $link)
        <li><a href="{{ $link }}">{{ $name }}</a></li>
        @endforeach
        @endforeach
    </ul>
</div>
@endif

<style>
    .sticky-column {
        position: -webkit-sticky;
        position: sticky;
        left: 0;
        background: white;
        z-index: 2;		
    }

    .sticky-header {
        position: -webkit-sticky;
        position: sticky;
        top: 0;
        background: white;
        z-index: 3;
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

    /* BULLETPROOF Modal Styles */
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

    /* Make delete buttons more visible */
    .delete-btn {
        cursor: pointer !important;
        color: #dc3545 !important;
        background: none !important;
        border: none !important;
        padding: 5px !important;
    }
    
    .delete-btn:hover {
        background-color: rgba(220, 53, 69, 0.1) !important;
        color: #c82333 !important;
    }
</style>

<!-- Delete Confirmation Modal -->
<div id="deleteModal">
    <div class="modal-content">
        <div class="modal-header">
            🗑️ Confirm Delete
        </div>
        <div class="modal-body">
            <p id="deleteMessage">Are you sure you want to delete this neighbourhood?</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeModal()">❌ Cancel</button>
            <button type="button" class="btn-delete" onclick="confirmDelete()">🗑️ Delete</button>
        </div>
    </div>
</div>

<div class="intro-y box mt-3">
    <div class="flex flex-wrap items-center justify-between p-5 border-b border-gray-200 bg-gray-100 gap-3">
        <h2 class="font-bold text-2xl text-gray-800">Neighbourhood List</h2>

        <div class="flex items-center sm:ml-auto mt-3 sm:mt-0">
            <button class="btn box flex items-center text-gray-700 dark:text-gray-300">
                <a href="{{ route('neighborhood.create') }}">
                    <i data-feather="plus-circle" class="w-4 h-4 mr-1"></i> Create
                </a>
            </button>
            <a href="{{ route('neighborhood.export.pdf') }}" 
                class="ml-3 btn box flex items-center text-gray-700 dark:text-gray-300">
                <img src="https://upload.wikimedia.org/wikipedia/commons/8/87/PDF_file_icon.svg" alt="PDF Icon"
                    class="w-4 h-4 mr-2">PDF
            </a>
            <a href="{{ route('neighborhood.export.excel') }}" 
               class="ml-3 btn box flex items-center text-gray-700 dark:text-gray-300">
                <img src="https://mailmeteor.com/logos/assets/PNG/Microsoft_Office_Excel_Logo_256px.png"
                alt="Excel Icon" class="w-4 h-4 mr-2">Excel
            </a>            
            <div class="ml-3 w-56 relative text-gray-700 dark:text-gray-300">
                <input id="searchInput" name="search"
                       class="form-control w-56 box pr-10 placeholder-theme-13 rounded-lg" 
                       placeholder="Search...">
                <svg xmlns="http://www.w3.org/2000/svg" 
                     width="20" height="20" 
                     viewBox="0 0 24 24" 
                     fill="none"
                     stroke="currentColor" 
                     stroke-width="1.5" 
                     stroke-linecap="round" 
                     stroke-linejoin="round"
                     class="feather feather-search w-4 h-4 absolute my-auto inset-y-0 mr-3 right-0 text-gray-500">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
            </div>            
        </div>
    </div>

    <div class="p-2" id="responsive-table">
        <div class="preview">
            <div class="overflow-x-auto">
                @include('admin.partials.neighbourhood-table', ['neighborhoods' => $neighborhoods])
            </div>
        </div>
    </div>
</div>

<script>
// BULLETPROOF MODAL IMPLEMENTATION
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
    } else {
        alert('Error: No delete URL found!');
    }
}

// CLOSE MODAL HANDLERS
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

// SIMPLE SEARCH AND PAGINATION - ONE EVENT LISTENER
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const tableContainer = document.getElementById('responsive-table');
    
    if (!searchInput || !tableContainer) return;
    
    // Set initial value from URL
    const urlParams = new URLSearchParams(window.location.search);
    const searchParam = urlParams.get('search');
    if (searchParam) {
        searchInput.value = decodeURIComponent(searchParam);
    }
    
    // SIMPLE SEARCH HANDLER
    let searchTimeout;
    searchInput.addEventListener('input', function(e) {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            const searchQuery = e.target.value.trim();
            
            // Build URL with search parameter
            const url = new URL('{{ route("neighborhood.index") }}', window.location.origin);
            if (searchQuery) {
                url.searchParams.set('search', searchQuery);
            } else {
                url.searchParams.delete('search');
            }
            
            // Load page via AJAX
            loadPage(url.toString());
        }, 300);
    });
    
    // SIMPLE PAGINATION HANDLER (delegated)
    document.addEventListener('click', function(e) {
        const paginationLink = e.target.closest('.pagination a');
        if (paginationLink) {
            e.preventDefault();
            
            // Get the page URL
            const href = paginationLink.getAttribute('href');
            const url = new URL(href, window.location.origin);
            
            // Preserve search parameter
            const searchQuery = searchInput.value.trim();
            if (searchQuery) {
                url.searchParams.set('search', searchQuery);
            } else {
                url.searchParams.delete('search');
            }
            
            // Load the page
            loadPage(url.toString());
        }
    });
    
    // SIMPLE FUNCTION TO LOAD PAGE
    function loadPage(url) {
        tableContainer.innerHTML = '<div class="text-center p-4">Loading...</div>';
        
        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) throw new Error('Network error');
            return response.text();
        })
        .then(html => {
            tableContainer.innerHTML = html;
            history.pushState(null, '', url);
        })
        .catch(error => {
            console.error('Error:', error);
            tableContainer.innerHTML = '<div class="text-center p-4 text-red-500">Error loading data.</div>';
        });
    }
    
    // Handle browser back/forward
    window.addEventListener('popstate', function() {
        loadPage(window.location.href);
    });
});

// Auto-remove messages
setTimeout(() => {
    const failedMsg = document.getElementById("failed_message");
    const insertedMsg = document.getElementById("inserted_message");
    
    if (failedMsg) failedMsg.remove();
    if (insertedMsg) insertedMsg.remove();
}, 10000);
</script>

<script>
    setTimeout(() => {
        document.getElementById("failed_message")?.remove();
        document.getElementById("inserted_message")?.remove();
    }, 10000);
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const input = document.getElementById('searchInput');
  if (!input) return; // nothing to do if input missing

  input.addEventListener('input', function(e) {
    const searchQuery = e.target.value.trim();
    const url = `{{ route('neighborhood.index') }}?search=${encodeURIComponent(searchQuery)}`;

    document.getElementById('responsive-table').innerHTML = '<div class="text-center">Loading...</div>';

    fetch(url, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.text())
    .then(html => {
      document.getElementById('responsive-table').innerHTML = html;
      history.pushState(null, '', url);
    })
    .catch(() => {
      document.getElementById('responsive-table').innerHTML =
        '<div class="text-center text-danger">Error loading data.</div>';
    });
  });
});
</script>

@endsection