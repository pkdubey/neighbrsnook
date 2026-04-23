@extends('admin.layout.app')

@section('content')
    <div class="intro-y box mt-3">
        <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
            <h2 class="font-bold text-2xl text-gray-800">Members Request</h2>
            <div class="ml-4 flex items-center sm:ml-auto mt-3 sm:mt-0">
                <div class="mb-4 flex gap-2 mt-3 ml-4">
                    <a href="{{ route('admin.export_members_request_pdf') }}"
                        class="ml-3 btn box flex items-center text-gray-700 dark:text-gray-300">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/8/87/PDF_file_icon.svg" alt="PDF Icon"
                            class="w-4 h-4 mr-2">PDF
                    </a>
                    <a href="{{ route('admin.export_members_request', ['page' => $users->currentPage()]) }}"
                        class="ml-3 btn box flex items-center text-gray-700 dark:text-gray-300">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/archive/7/73/20221202081051%21Microsoft_Excel_2013-2019_logo.svg"
                            alt="Excel Icon" class="w-4 h-4 mr-2">Excel
                    </a>
                </div>
                <div class="ml-3 w-56 relative text-gray-700 dark:text-gray-300">
                    <input id="searchInput" type="text" class="form-control w-56 box pr-10 placeholder-theme-13"
                        placeholder="Search..." value="{{ request('search') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                        class="feather feather-search w-4 h-4 absolute my-auto inset-y-0 mr-3 right-0">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </div>
            </div>
        </div>

        <div id="responsive-table" class="p-2">
            @include('admin.partials.members-request-list-table', ['users' => $users])
        </div>
    </div>

    <!-- Conversation History Modal -->
    <div id="conversationModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog"
        aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>

            <div
                class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900" id="modal-title">
                            Conversation History - <span id="userName"></span>
                        </h3>
                        <button onclick="closeConversationModal()" class="text-gray-400 hover:text-gray-500">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Tabs -->
                    <div class="border-b border-gray-200 mb-4">
                        <nav class="-mb-px flex space-x-8">
                            <button onclick="switchTab('add')" id="tab-add"
                                class="tab-active whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                                Add New Note
                            </button>
                            <button onclick="switchTab('history')" id="tab-history"
                                class="tab-inactive whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                                Conversation History
                            </button>
                        </nav>
                    </div>

                    <!-- History Tab -->
                    <div id="history-tab" class="tab-content">
                        <div id="conversationHistory" class="space-y-4 max-h-96 overflow-y-auto p-2">
                            <!-- Conversations will be loaded here -->
                        </div>
                    </div>

                    <!-- Add Note Tab -->
                    <div id="add-tab" class="tab-content hidden">
                        <form id="addConversationForm" onsubmit="saveConversation(event)">
                            @csrf
                            <input type="hidden" id="conversationUserId" name="user_id">

                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Message Type</label>
                                <select name="type" id="messageType"
                                    class="form-control w-full border rounded-lg px-3 py-2">
                                    <option value="text">Text Message</option>
                                    <option value="note">Internal Note</option>
                                    <option value="call" selected>Phone Call</option>
                                    <option value="email">Email</option>
                                    <option value="whatsapp">WhatsApp</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Message</label>
                                <textarea name="message" id="messageText" rows="4" class="form-control w-full border rounded-lg px-3 py-2"
                                    placeholder="Enter your message or note..." required></textarea>
                            </div>

                            <div class="flex justify-end">
                                <button type="button" onclick="closeConversationModal()"
                                    class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-medium py-2 px-4 rounded-lg mr-2">
                                    Cancel
                                </button>
                                <button type="submit" id="saveConversationBtn"
                                    class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg">
                                    Save Conversation
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Make functions globally available
        window.currentUserId = null;

        // Debounce function to prevent too many API calls
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }

        window.openConversationModal = function(userId, userName) {
            console.log('Opening modal for user:', userId, userName);

            // Store current user ID
            window.currentUserId = userId;

            // Set values
            const userIdInput = document.getElementById('conversationUserId');
            const userNameSpan = document.getElementById('userName');
            const modal = document.getElementById('conversationModal');

            if (userIdInput) userIdInput.value = userId;
            if (userNameSpan) userNameSpan.textContent = userName;

            // Show modal
            if (modal) {
                // First, remove ALL inline styles
                modal.removeAttribute('style');

                // Remove hidden class
                modal.classList.remove('hidden');

                // Ensure it's not hidden by any other means
                modal.style.display = 'flex';

                // Add overflow-y-auto class if needed
                modal.classList.add('overflow-y-auto');

                // Prevent body scrolling
                document.body.classList.add('modal-open');
                document.body.style.overflow = 'hidden';
            }

            // Load conversation history
            loadConversationHistory(userId);

            // Reset to add note tab (default)
            switchTab('add');

            // Re-initialize any icons if needed
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
        };

        window.closeConversationModal = function() {
            console.log('closeConversationModal called');
            const modal = document.getElementById('conversationModal');
            if (modal) {
                // Remove ALL inline styles
                modal.removeAttribute('style');

                // Add hidden class back
                modal.classList.add('hidden');

                // Restore body scrolling
                document.body.classList.remove('modal-open');
                document.body.style.overflow = '';

                // Reset form
                const form = document.getElementById('addConversationForm');
                if (form) form.reset();
            }
            window.currentUserId = null;
        };

        window.switchTab = function(tab) {
            const tabHistory = document.getElementById('tab-history');
            const tabAdd = document.getElementById('tab-add');
            const historyTab = document.getElementById('history-tab');
            const addTab = document.getElementById('add-tab');

            if (!tabHistory || !tabAdd || !historyTab || !addTab) return;

            // Update tab buttons with clear active/inactive classes
            if (tab === 'history') {
                // History active, Add inactive
                tabHistory.className = 'tab-active whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm';
                tabAdd.className = 'tab-inactive whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm';
            } else {
                // Add active, History inactive
                tabAdd.className = 'tab-active whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm';
                tabHistory.className = 'tab-inactive whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm';
            }

            // Show/hide tabs
            if (historyTab) historyTab.classList.toggle('hidden', tab !== 'history');
            if (addTab) addTab.classList.toggle('hidden', tab !== 'add');
        };

        window.loadConversationHistory = function(userId) {
            const historyDiv = document.getElementById('conversationHistory');
            if (!historyDiv) {
                console.error('Conversation history div not found');
                return;
            }

            historyDiv.innerHTML =
                '<div class="text-center py-4"><svg class="animate-spin h-8 w-8 text-blue-600 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><div class="mt-2">Loading conversations...</div></div>';

            fetch(`/admin/member-conversations/${userId}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.conversations && data.conversations.length > 0) {
                        let html = '';
                        data.conversations.forEach(conv => {
                            html += `
                    <div class="border rounded-lg p-4 mb-3 ${conv.type === 'note' ? 'bg-yellow-50' : 'bg-white'}">
                        <div class="flex justify-between items-start mb-2">
                            <div class="flex items-center">
                                <span class="font-medium text-gray-900">${escapeHtml(conv.admin_name)}</span>
                                <span class="ml-2 px-2 py-1 bg-gray-100 rounded-full text-xs">
                                    ${conv.type.charAt(0).toUpperCase() + conv.type.slice(1)}
                                </span>
                            </div>
                            <span class="text-xs text-gray-500">${conv.created_at}</span>
                        </div>
                        <p class="text-gray-700">${conv.message}</p>
                    </div>
                `;
                        });
                        historyDiv.innerHTML = html;
                    } else {
                        historyDiv.innerHTML =
                            '<div class="text-center py-4 text-gray-500">No conversations yet</div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    historyDiv.innerHTML =
                        '<div class="text-center py-4 text-red-500">Error loading conversations. Please try again.</div>';
                });
        };

        // Save conversation function
        window.saveConversation = function(event) {
            event.preventDefault();

            const form = document.getElementById('addConversationForm');
            const formData = new FormData(form);
            const submitBtn = document.getElementById('saveConversationBtn');
            const originalText = submitBtn.innerHTML;

            // Disable button and show loading
            submitBtn.disabled = true;
            submitBtn.innerHTML =
                '<svg class="animate-spin h-5 w-5 text-white mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

            fetch('/admin/member-conversations', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Show success message
                        if (typeof toastr !== 'undefined') {
                            toastr.success('Conversation added successfully');
                        } else {
                            alert('Conversation added successfully');
                        }

                        // Redirect after short delay
                        setTimeout(() => {
                            window.location.href = '{{ route('admin.members_request') }}';
                        }, 500);
                    } else {
                        throw new Error(data.message || 'Error adding conversation');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    if (typeof toastr !== 'undefined') {
                        toastr.error('Error adding conversation');
                    } else {
                        alert('Error adding conversation');
                    }
                })
                .finally(() => {
                    // Re-enable button
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                });
        };

        // Helper function to escape HTML
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Initialize when document is ready
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded, initializing...');

            // Search on input - with debounce to prevent too many API calls
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                const debouncedSearch = debounce(function(e) {
                    let searchQuery = e.target.value.trim();

                    let urlParams = new URLSearchParams(window.location.search);

                    if (searchQuery) {
                        urlParams.set('search', searchQuery);
                    } else {
                        urlParams.delete('search');
                    }

                    urlParams.delete('page');

                    let url = `{{ route('admin.members_request') }}?${urlParams.toString()}`;
                    loadTableContent(url);
                }, 500); // Wait 500ms after user stops typing

                searchInput.addEventListener('input', debouncedSearch);
            }

            // Close modal when clicking outside
            window.addEventListener('click', function(e) {
                const modal = document.getElementById('conversationModal');
                const modalContent = modal?.querySelector('.bg-white');

                // Check if the click was on a view all button
                const viewAllButton = e.target.closest('button[onclick*="openConversationModal"]');

                // Don't close if we're clicking the button that opens the modal
                if (viewAllButton) {
                    return;
                }

                // Also don't close if we're clicking inside the modal
                if (modalContent && modalContent.contains(e.target)) {
                    return;
                }

                if (modal && !modal.classList.contains('hidden')) {
                    console.log('Click outside detected, closing modal');
                    closeConversationModal();
                }
            });

            // Handle ESC key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    const modal = document.getElementById('conversationModal');
                    if (modal && !modal.classList.contains('hidden')) {
                        closeConversationModal();
                    }
                }
            });
        });

        // Pagination click - use event delegation
        document.addEventListener('click', function(e) {
            const paginationLink = e.target.closest('.pagination a');
            if (paginationLink) {
                e.preventDefault();
                let url = paginationLink.getAttribute('href');
                loadTableContent(url);
            }
        });

        // Handle browser back/forward buttons
        window.addEventListener('popstate', function() {
            let url = window.location.href;
            loadTableContent(url);
        });

        function loadTableContent(url) {
            const tableDiv = document.getElementById('responsive-table');
            if (!tableDiv) return;

            // Show loading spinner
            tableDiv.innerHTML =
                '<div class="text-center py-4"><svg class="animate-spin h-8 w-8 text-blue-600 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><div class="mt-2">Loading...</div></div>';

            fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.text();
                })
                .then(data => {
                    tableDiv.innerHTML = data;
                    history.pushState(null, '', url);

                    // Re-initialize feather icons
                    if (typeof feather !== 'undefined') {
                        feather.replace();
                    }

                    // Update search input value
                    let urlParams = new URLSearchParams(window.location.search);
                    let searchValue = urlParams.get('search') || '';
                    const searchInput = document.getElementById('searchInput');
                    if (searchInput) searchInput.value = searchValue;
                })
                .catch(error => {
                    console.error('Error:', error);
                    tableDiv.innerHTML =
                        '<div class="text-center py-4 text-red-500">Error loading data. Please refresh the page.</div>';
                });
        }
    </script>
@endpush
