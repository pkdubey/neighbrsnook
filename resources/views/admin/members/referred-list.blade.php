@extends('admin.layout.app')

@section('content')
<style>
    /* Your existing CSS styles remain the same */
    .sticky-header {
        position: -webkit-sticky;
        position: sticky;
        top: 0;
        background-color: #f3f4f6;
        z-index: 5;
    }

    .sticky-column {
        position: -webkit-sticky;
        position: sticky;
        left: 0;
        background-color: #f3f4f6;
        z-index: 5;
    }

    .table th,
    .table td {
        font-size: 0.90rem;
    }

    div#responsive-table {
        overflow: auto !important;
        white-space: nowrap !important;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10px;
    }

    th,
    td {
        padding: 5px;
        border: 1px solid #ddd;
        text-align: left;
        word-wrap: break-word;
    }

    /* ============================================
       FIXED MODAL STYLES - Properly Responsive
       ============================================ */
    
    #referralModal {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(4px);
    }

    #referralModal.hidden {
        display: none !important;
    }

    #referralModalBox {
        display: flex;
        flex-direction: column;
        background: white;
        border-radius: 12px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        overflow: hidden;
        width: 100%;
        height: auto;
        max-height: 90vh;
        transform: scale(0.95);
        opacity: 0;
        transition: all 0.3s ease-out;
    }

    #referralModalBox.scale-100 {
        transform: scale(1);
        opacity: 1;
    }

    /* ============================================
       MOBILE FIRST - Small screens (320px - 640px)
       ============================================ */
    
    @media (max-width: 640px) {
        #referralModal {
            padding: 12px;
            align-items: flex-end;
        }

        #referralModalBox {
            width: 100%;
            max-width: 100%;
            height: 90vh;
            max-height: 90vh;
            border-radius: 16px 16px 0 0;
            margin-bottom: 0;
        }

        .modal-header {
            padding: 16px 20px;
            flex-shrink: 0;
        }

        .modal-header h2 {
            font-size: 18px !important;
            line-height: 1.3;
        }

        .modal-footer {
            padding: 16px 20px;
            flex-shrink: 0;
        }

        .modal-table {
            font-size: 12px !important;
        }
        
        .modal-table th,
        .modal-table td {
            padding: 8px 6px !important;
            white-space: nowrap;
        }

        .modal-table th:nth-child(4), /* Email */
        .modal-table td:nth-child(4),
        .modal-table th:nth-child(8), /* Completed On */
        .modal-table td:nth-child(8) {
            display: none;
        }

        .status-badge {
            font-size: 10px !important;
            padding: 4px 8px !important;
        }

        .modal-scrollable-content {
            padding: 8px;
        }
    }
    
    /* ============================================
       TABLET - Medium screens (641px - 1024px)
       ============================================ */
    
    @media (min-width: 641px) and (max-width: 1024px) {
        #referralModalBox {
            width: 90vw;
            max-width: 90vw;
            height: 85vh;
            max-height: 85vh;
        }

        .modal-header {
            padding: 20px 24px;
        }

        .modal-header h2 {
            font-size: 20px !important;
        }

        .modal-footer {
            padding: 20px 24px;
        }

        .modal-table {
            font-size: 13px !important;
        }
        
        .modal-table th,
        .modal-table td {
            padding: 10px 8px !important;
        }

        .modal-table th:nth-child(8), /* Completed On */
        .modal-table td:nth-child(8) {
            display: none;
        }
    }
    
    /* ============================================
       DESKTOP - Large screens (1025px+)
       ============================================ */
    
    @media (min-width: 1025px) {
        #referralModalBox {
            width: 85vw;
            max-width: 1200px;
            height: 80vh;
            max-height: 80vh;
        }

        .modal-header {
            padding: 24px 32px;
        }

        .modal-header h2 {
            font-size: 24px !important;
        }

        .modal-footer {
            padding: 24px 32px;
        }

        .modal-table {
            font-size: 14px !important;
        }
        
        .modal-table th,
        .modal-table td {
            padding: 12px 10px !important;
        }
    }

    /* ============================================
       MODAL LAYOUT COMPONENTS
       ============================================ */
    
    .modal-header {
        flex-shrink: 0;
        background: white;
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-header h2 {
        margin: 0;
        color: #1f2937;
        font-weight: 600;
        flex: 1;
    }

    .modal-header button {
        background: none;
        border: none;
        color: #6b7280;
        font-size: 28px;
        cursor: pointer;
        padding: 4px;
        line-height: 1;
        transition: all 0.2s;
        border-radius: 4px;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-header button:hover {
        background-color: #f3f4f6;
        color: #374151;
    }

    .modal-content {
        flex: 1;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        min-height: 0;
    }

    .modal-scrollable-content {
        flex: 1;
        overflow-y: auto;
        overflow-x: auto;
        padding: 16px;
        min-height: 0;
    }

    .modal-footer {
        flex-shrink: 0;
        background: white;
        border-top: 1px solid #e5e7eb;
        text-align: right;
    }

    /* ============================================
       TABLE STYLING
       ============================================ */
    
    .modal-table {
        width: 100%;
        border-collapse: collapse;
        background-color: white;
        min-width: 600px; /* Ensure table doesn't get too narrow */
    }

    .modal-table thead {
        background-color: #f8fafc;
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .modal-table th {
        text-align: left;
        font-weight: 600;
        color: #374151;
        border-bottom: 2px solid #e5e7eb;
        white-space: nowrap;
        position: relative;
    }

    .modal-table td {
        border-bottom: 1px solid #f1f5f9;
        color: #374151;
        vertical-align: top;
    }

    .modal-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .modal-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* ============================================
       SCROLLBAR STYLING
       ============================================ */
    
    .modal-scrollable-content::-webkit-scrollbar {
        width: 6px;
        height: 6px;
    }

    .modal-scrollable-content::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 3px;
    }

    .modal-scrollable-content::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 3px;
    }

    .modal-scrollable-content::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }

    .modal-scrollable-content {
        scrollbar-color: #cbd5e1 #f1f5f9;
        scrollbar-width: thin;
    }

    /* ============================================
       STATUS BADGE STYLING
       ============================================ */
    
    .status-badge {
        display: inline-block;
        border-radius: 6px;
        font-weight: 600;
        white-space: nowrap;
        padding: 6px 12px;
        font-size: 12px;
    }

    .status-completed {
        background-color: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }

    .status-pending {
        background-color: #fef9c3;
        color: #854d0e;
        border: 1px solid #fde68a;
    }

    .status-rejected {
        background-color: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    .status-expired {
        background-color: #f3f4f6;
        color: #374151;
        border: 1px solid #e5e7eb;
    }

    /* ============================================
       BUTTON STYLING
       ============================================ */
    
    .modal-close-btn {
        padding: 12px 24px;
        background-color: #3b82f6;
        border: none;
        border-radius: 8px;
        color: white;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        font-size: 14px;
    }

    .modal-close-btn:hover {
        background-color: #2563eb;
        transform: translateY(-1px);
    }

    .modal-close-btn:active {
        transform: translateY(0);
    }

    /* ============================================
       LOADING ANIMATION
       ============================================ */
    
    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    .loading-spinner {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        padding: 40px;
        color: #6b7280;
    }

    .spinner {
        width: 24px;
        height: 24px;
        border: 3px solid #e5e7eb;
        border-top-color: #3b82f6;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }

    /* ============================================
       UTILITY CLASSES
       ============================================ */
    
    .text-center {
        text-align: center;
    }

    .text-red-500 {
        color: #ef4444;
    }    
</style>

<!-- BEGIN: Responsive Table -->
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">
            Referred List
        </h2>
        <div class="flex items-center sm:ml-auto mt-3 sm:mt-0">
            <div class="ml-3 w-56 relative text-gray-700 dark:text-gray-300">
                <input id="searchInput" type="text" class="form-control w-56 box pr-10 placeholder-theme-13"
                    placeholder="Search..." value="{{ request('query') }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                    class="feather feather-search w-4 h-4 absolute my-auto inset-y-0 mr-3 right-0">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
            </div>
        </div>
    </div>
    <div class="p-2" id="responsive-table">
        <div class="preview">
            <div class="overflow-x-auto">
                @include('admin.partials.user-referred-list', ['referrals' => $referrals])
            </div>
        </div>
    </div>
</div>

<!-- MODAL POPUP SECTION -->
<div id="referralModal" class="hidden">
    <div id="referralModalBox" class="scale-95 opacity-0">
         
        <!-- Modal Header -->
        <div class="modal-header">
            <h2 id="referralModalHeader">Referral By</h2>
            <button type="button" onclick="closeModal()" class="text-gray-500 hover:text-gray-700" title="Close">
                ✕
            </button>
        </div>

        <!-- Modal Content with Scrollable Table -->
        <div class="modal-content">
            <div class="modal-scrollable-content">
                <table class="modal-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Neighbourhood</th>
                            <th>Status</th>
                            <th>Referred On</th>
                            <th>Completed On</th>
                        </tr>
                    </thead>
                    <tbody id="referralModalBody">
                        <tr>
                            <td colspan="8" class="text-center py-6">
                                <div class="loading-spinner">
                                    <div class="spinner"></div>
                                    Loading…
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="modal-footer">
            <button type="button" onclick="closeModal()" class="modal-close-btn">
                Close
            </button>
        </div>
    </div>
</div>

<!-- JAVASCRIPT SECTION -->
<script>
    // ============================================
    // MODAL FUNCTIONS - Vanilla JavaScript
    // ============================================
    
    function showReferrals(userId, referrerName = 'N/A') {
        const modal  = document.getElementById('referralModal');
        const box    = document.getElementById('referralModalBox');
        const body   = document.getElementById('referralModalBody');
        const header = document.getElementById('referralModalHeader');

        // Update header
        header.textContent = `Referrals By - ${referrerName}`;
        
        // Show loading state
        body.innerHTML = `<tr><td colspan="8" class="text-center py-6">
                            <div class="loading-spinner">
                                <div class="spinner"></div>
                                Loading…
                            </div>
                          </td></tr>`;
        
        // Show modal with animation
        modal.classList.remove('hidden');
        setTimeout(() => {
            box.classList.remove('scale-95', 'opacity-0');
            box.classList.add('scale-100', 'opacity-100');
        }, 50);

        // Generate URL
        const baseUrl = window.location.origin;
        const ajaxUrl = `${baseUrl}/admin/referrals/user/${userId}`;
        
        console.log('🔍 Fetching referrals from:', ajaxUrl);

        // AJAX call using Fetch API (vanilla JavaScript)
        fetch(ajaxUrl, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(response => {
            console.log('✅ Response received:', response);

            if (!response.success) {
                body.innerHTML = `<tr><td colspan="8" class="text-center py-4" style="color: #dc2626;">${response.message || 'Error loading referrals'}</td></tr>`;
                return;
            }

            const rows = response.data?.referred_list || [];

            if (!Array.isArray(rows) || rows.length === 0) {
                body.innerHTML = '<tr><td colspan="8" class="text-center py-4" style="color: #6b7280;">No referrals found.</td></tr>';
                return;
            }

            // Helper function to format dates
            function formatDate(dateString) {
                if (!dateString) return 'N/A';
                try {
                    const d = new Date(dateString);
                    if (isNaN(d.getTime())) return 'N/A';
                    const pad = n => n.toString().padStart(2, '0');
                    return `${pad(d.getDate())}-${pad(d.getMonth() + 1)}-${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
                } catch (e) {
                    return 'N/A';
                }
            }

            // Helper function to get status badge class
            function getStatusClass(status) {
                const statusMap = {
                    'completed': 'status-completed',
                    'pending': 'status-pending',
                    'rejected': 'status-rejected',
                    'expired': 'status-expired'
                };
                return statusMap[status?.toLowerCase()] || 'status-pending';
            }

            // Build table rows
            body.innerHTML = rows.map((r, idx) => `
                <tr>
                    <td style="font-weight: 600; color: #4b5563;">${idx + 1}</td>
                    <td>${r.referred_name || 'N/A'}</td>
                    <td>${r.referred_phone || 'N/A'}</td>
                    <td>${r.referred_email || 'N/A'}</td>
                    <td>${r.neighbourhood_name || 'N/A'}</td>
                    <td><span class="status-badge ${getStatusClass(r.status)}">${(r.status || 'N/A').toUpperCase()}</span></td>
                    <td>${formatDate(r.referred_at)}</td>
                    <td>${formatDate(r.completed_at)}</td>
                </tr>
            `).join('');
        })
        .catch(error => {
            console.error('❌ Fetch Error:', error);
            
            let errorMsg = 'Error loading referrals';
            if (error.message.includes('404')) errorMsg = 'Route not found (404) - Check route definition';
            else if (error.message.includes('403')) errorMsg = 'Access forbidden (403) - Permission denied';
            else if (error.message.includes('401')) errorMsg = 'Unauthorized (401) - Please login';
            else if (error.message.includes('500')) errorMsg = 'Server error (500) - Check logs';
            else if (error.message.includes('Network')) errorMsg = 'Network error - Check connection';
            
            body.innerHTML = `<tr><td colspan="8" class="text-center py-4" style="color: #dc2626;">${errorMsg}</td></tr>`;
        });
    }

    function closeModal() {
        const modal = document.getElementById('referralModal');
        const box   = document.getElementById('referralModalBox');

        // Animate out
        box.classList.add('scale-95', 'opacity-0');
        box.classList.remove('scale-100', 'opacity-100');

        // Hide modal after animation
        setTimeout(() => { 
            modal.classList.add('hidden'); 
        }, 300);
    }

    // Close modal when clicking outside
    document.getElementById('referralModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });

    // Close modal on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('referralModal');
            if (!modal.classList.contains('hidden')) {
                closeModal();
            }
        }
    });

    // ============================================
    // SEARCH AND PAGINATION FUNCTIONS - Vanilla JavaScript
    // ============================================

    document.addEventListener('DOMContentLoaded', function() {
        let debounceTimer;
        let currentRequest = null;

        const searchInput = document.getElementById('searchInput');
        const responsiveTable = document.getElementById('responsive-table');

        function getMembersListUrl(query) {
            let baseUrl = `{{ route('admin.referrals.referred-list') }}`;
            if (query) {
                return baseUrl + '?query=' + encodeURIComponent(query);
            }
            return baseUrl;
        }

        function setSearchInputFromQuery() {
            const urlParams = new URLSearchParams(window.location.search);
            const query = urlParams.get('query') || '';
            if (searchInput.value !== query) {
                searchInput.value = query;
            }
        }
        setSearchInputFromQuery();

        // Search input handling with debounce
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            const searchQuery = this.value;

            debounceTimer = setTimeout(function() {
                let url = getMembersListUrl(searchQuery);
                responsiveTable.innerHTML = '<div class="text-center">Loading...</div>';

                if (currentRequest) {
                    currentRequest.abort();
                }

                // Use Fetch API instead of jQuery AJAX
                const controller = new AbortController();
                currentRequest = controller;

                fetch(url, {
                    method: 'GET',
                    signal: controller.signal,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.text())
                .then(data => {
                    responsiveTable.innerHTML = data;
                    history.pushState(null, '', url);
                })
                .catch(error => {
                    if (error.name !== 'AbortError') {
                        responsiveTable.innerHTML = '<div class="text-center text-red-500">Error loading data.</div>';
                    }
                });
            }, 300);
        });

        // Pagination click handler
        document.addEventListener('click', function(e) {
            if (e.target.closest('.pagination a')) {
                e.preventDefault();
                const link = e.target.closest('.pagination a');
                let url = new URL(link.href, window.location.origin);
                let searchQuery = searchInput.value;
                if (searchQuery) {
                    url.searchParams.set('query', searchQuery);
                }

                responsiveTable.innerHTML = '<div class="text-center">Loading...</div>';

                if (currentRequest) {
                    currentRequest.abort();
                }

                const controller = new AbortController();
                currentRequest = controller;

                fetch(url.href, {
                    method: 'GET',
                    signal: controller.signal,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.text())
                .then(data => {
                    responsiveTable.innerHTML = data;
                    history.pushState(null, '', url.href);
                    setSearchInputFromQuery();
                })
                .catch(error => {
                    if (error.name !== 'AbortError') {
                        responsiveTable.innerHTML = '<div class="text-center text-red-500">Error loading data.</div>';
                    }
                });
            }
        });
    });
</script>

@endsection