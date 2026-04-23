@extends('admin.layout.app')

@section('content')
<div class="intro-y flex flex-col sm:flex-row items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">Registration Messages</h2>
    <button onclick="openModal()" class="btn btn-primary shadow-md">
        <i data-feather="plus-circle" class="w-4 h-4 mr-2"></i> Add New Message
    </button>
</div>

<div class="intro-y box p-5 mt-5">
    <div class="flex flex-col sm:flex-row sm:items-end xl:items-start mb-5">
        <div class="xl:flex sm:mr-auto">
            <div class="sm:flex items-center sm:mr-4">
                <label class="w-12 flex-none xl:w-auto xl:flex-initial mr-2">Search</label>
                <input type="text" id="search" class="form-control sm:w-40 2xl:w-full mt-2 sm:mt-0" placeholder="Search...">
            </div>
            <div class="sm:flex items-center sm:mr-4 mt-2 xl:mt-0">
                <label class="w-12 flex-none xl:w-auto xl:flex-initial mr-2">Status</label>
                <select id="status" class="form-select w-full mt-2 sm:mt-0 sm:w-32 2xl:w-full">
                    <option value="">All</option>
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
            </div>
            <div class="mt-2 xl:mt-0">
                <button onclick="filterData()" class="btn btn-primary w-full sm:w-16">Filter</button>
                <button onclick="resetFilter()" class="btn btn-secondary w-full sm:w-16 mt-2 sm:mt-0 sm:ml-2">Reset</button>
            </div>
        </div>
    </div>
    
    <div class="overflow-x-auto">
        <table class="table table-report -mt-2">
            <thead>
                <tr>
                    <th class="whitespace-nowrap">ID</th>
                    <th class="whitespace-nowrap">Title</th>
                    <th class="whitespace-nowrap">Message</th>
                    <th class="whitespace-nowrap">Status</th>
                    <th class="whitespace-nowrap">Created By</th>
                    <th class="whitespace-nowrap">Updated By</th>
                    <th class="text-center whitespace-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody id="messages-table">
                @forelse($messages as $msg)
                <tr>
                    <td>{{ $msg->id }}</td>
                    <td>{{ $msg->title }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($msg->message, 50) }}</td>
                    <td>
                        <span class="text-{{ $msg->status ? 'theme-9' : 'theme-6' }}">
                            {{ $msg->status ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td>{{ $msg->created_by_name ?? 'N/A' }}</td>
                    <td>{{ $msg->updated_by_name ?? 'N/A' }}</td>
                    <td class="table-report__action w-56">
                        <div class="flex justify-center items-center">
                            <a href="javascript:;" onclick="editMessage({{ $msg->id }}, '{{ str_replace("'", "\\'" , $msg->title) }}', '{{ str_replace("'", "\\'" , $msg->message) }}', {{ $msg->status }})" class="flex items-center mr-3">
                                <i data-feather="edit" class="w-4 h-4 mr-1"></i> Edit
                            </a>
                            <a href="javascript:;" onclick="deleteMessage({{ $msg->id }})" class="flex items-center text-theme-6">
                                <i data-feather="trash-2" class="w-4 h-4 mr-1"></i> Delete
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center">No messages found</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div id="messageModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div class="modal-dialog" style="position:relative; max-width:800px; width:90%; margin:auto;">
        <div class="modal-content" style="background:#fff; border-radius:8px; box-shadow:0 5px 15px rgba(0,0,0,0.5); max-height:90vh; overflow-y:auto;">
            <div class="modal-header" style="padding:1rem; border-bottom:1px solid #e5e7eb; display:flex; align-items:center; justify-content:space-between;">
                <h2 class="font-medium text-base mr-auto" id="modalTitle">Add Message</h2>
                <button type="button" class="btn-close" onclick="closeModal()" style="background:none; border:none; cursor:pointer; font-size:1.5rem; line-height:1;">
                    ×
                </button>
            </div>
            <form id="messageForm">
                @csrf
                <input type="hidden" id="messageId" name="id">
                <div class="modal-body grid grid-cols-12 gap-4 gap-y-3" style="padding:1.5rem;">
                    <div class="col-span-12">
                        <label class="form-label">Title</label>
                        <input type="text" id="title" name="title" class="form-control" required>
                    </div>
                    <div class="col-span-12">
                        <label class="form-label">Message</label>
                        <textarea id="message" name="message" class="form-control" rows="5" required></textarea>
                    </div>
                    <div class="col-span-12">
                        <label class="form-label">Status</label>
                        <div class="form-check form-switch">
                            <input id="status_toggle" name="status" class="form-check-input" type="checkbox" checked>
                            <label class="form-check-label" for="status_toggle">Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer text-right" style="padding:1rem; border-top:1px solid #e5e7eb;">
                    <button type="button" onclick="closeModal()" class="btn btn-outline-secondary w-24 mr-1">Cancel</button>
                    <button type="submit" class="btn btn-primary w-24">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    if(typeof feather !== 'undefined') {
        feather.replace();
    }
});

function openModal() {
    const modal = document.getElementById('messageModal');
    
    document.getElementById('messageId').value = '';
    document.getElementById('title').value = '';
    document.getElementById('message').value = '';
    document.getElementById('status_toggle').checked = true;
    document.getElementById('modalTitle').innerText = 'Add Message';
    
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    const modal = document.getElementById('messageModal');
    modal.style.display = 'none';
    document.body.style.overflow = '';
}

function editMessage(id, title, message, status) {
    const modal = document.getElementById('messageModal');
    
    document.getElementById('messageId').value = id;
    document.getElementById('title').value = title;
    document.getElementById('message').value = message;
    document.getElementById('status_toggle').checked = status == 1;
    document.getElementById('modalTitle').innerText = 'Edit Message';
    
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

$('#messageForm').on('submit', function(e) {
    e.preventDefault();
    
    let id = $('#messageId').val();
    let url = id ? '{{ route("admin.registration-messages.update", ":id") }}'.replace(':id', id) : '{{ route("admin.registration-messages.store") }}';
    let method = id ? 'PUT' : 'POST';
    
    $.ajax({
        url: url,
        type: method,
        data: {
            _token: '{{ csrf_token() }}',
            title: $('#title').val(),
            message: $('#message').val(),
            status: $('#status_toggle').is(':checked') ? 1 : 0
        },
        success: function(response) {
            if(response.success) {
                closeModal();
                alert(response.message);
                location.reload();
            }
        },
        error: function(xhr) {
            alert('Error: ' + (xhr.responseJSON?.message || 'Something went wrong'));
        }
    });
});

function deleteMessage(id) {
    if(confirm('Are you sure you want to delete this message?')) {
        $.ajax({
            url: '{{ route("admin.registration-messages.destroy", ":id") }}'.replace(':id', id),
            type: 'DELETE',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if(response.success) {
                    alert(response.message);
                    location.reload();
                }
            },
            error: function(xhr) {
                alert('Error deleting message');
            }
        });
    }
}

function filterData() {
    let search = $('#search').val();
    let status = $('#status').val();
    
    $.ajax({
        url: '{{ route("admin.registration-messages.index") }}',
        type: 'GET',
        data: { search: search, status: status },
        success: function(response) {
            updateTable(response.messages);
        }
    });
}

function resetFilter() {
    $('#search').val('');
    $('#status').val('');
    location.reload();
}

function updateTable(messages) {
    let html = '';
    messages.forEach(function(msg) {
        html += `<tr>
            <td>${msg.id}</td>
            <td>${msg.title}</td>
            <td>${msg.message.substring(0, 50)}...</td>
            <td><span class="text-${msg.status ? 'theme-9' : 'theme-6'}">${msg.status ? 'Active' : 'Inactive'}</span></td>
            <td>${msg.created_by_name || 'N/A'}</td>
            <td>${msg.updated_by_name || 'N/A'}</td>
            <td class="table-report__action w-56">
                <div class="flex justify-center items-center">
                    <a href="javascript:;" onclick="editMessage(${msg.id}, '${msg.title.replace(/'/g, "\\'")}', '${msg.message.replace(/'/g, "\\'")}', ${msg.status})" class="flex items-center mr-3">
                        <i data-feather="edit" class="w-4 h-4 mr-1"></i> Edit
                    </a>
                    <a href="javascript:;" onclick="deleteMessage(${msg.id})" class="flex items-center text-theme-6">
                        <i data-feather="trash-2" class="w-4 h-4 mr-1"></i> Delete
                    </a>
                </div>
            </td>
        </tr>`;
    });
    $('#messages-table').html(html);
    feather.replace();
}


</script>
@endpush
