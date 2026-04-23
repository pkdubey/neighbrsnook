<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
@if($questions->isEmpty())
    <div class="alert alert-warning text-center py-4">
        <i class="bi bi-exclamation-triangle-fill fs-1"></i>
        <h5 class="mt-2">No active questions found.</h5>
        <p class="mb-0">Click the "Add Question" button to create your first question.</p>
    </div>
@else
    <!-- Table -->
    <div class="table-responsive shadow-sm rounded">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th width="8%" class="text-center">#ID</th>
                    <th width="67%">Question</th>
                    <th width="25%" class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($questions as $question)
                    <tr>
                        <td class="text-center fw-bold">
                            <span class="badge bg-secondary">{{ $question->id }}</span>
                        </td>
                        <td>
                            <span class="fw-bold">{{ $question->question }}</span>
                            <br>
                            <small class="text-muted">
                                <i class="bi bi-chat-dots"></i> 
                                {{ $question->answers_count ?? $question->answers->count() ?? 0 }} answers
                            </small>
                        </td>
                        <td class="text-center">
                            <div class="btn-group" role="group">
                                <!-- View Button -->
                                <a href="{{ route('admin.question', $question->id) }}" 
                                   class="btn btn-sm btn-info text-white" 
                                   data-bs-toggle="tooltip" 
                                   title="View Question Details">
                                    <i class="bi bi-eye"></i> View
                                </a>
                                
                                <!-- Edit Button -->
                                <a href="{{ route('question.edit', $question->id) }}" 
                                   class="btn btn-sm btn-warning text-dark"
                                   data-bs-toggle="tooltip" 
                                   title="Edit Question">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                
                                <!-- Delete Button -->
                                <form action="{{ route('question.destroy', $question->id) }}" 
                                      method="POST" 
                                      style="display: inline-block;" 
                                      onsubmit="return confirmDelete('{{ addslashes($question->question) }}');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Delete Question">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    
    <!-- Pagination with Info -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mt-4">
        <div class="text-muted mb-2 mb-md-0">
            <small>
                Showing {{ $questions->firstItem() ?? 0 }} to {{ $questions->lastItem() ?? 0 }} 
                of {{ $questions->total() ?? 0 }} entries
            </small>
        </div>
        <div>
            {{ $questions->links() }}
        </div>
    </div>
@endif

@push('scripts')
<script>
function confirmDelete(questionText) {
    return confirm(`Are you sure you want to delete this question?\n\nQuestion: ${questionText}\n\nThis action cannot be undone!`);
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>
@endpush

<style>
/* Custom table styles */
.table-responsive {
    border-radius: 8px;
    overflow: hidden;
}

.table th {
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.85rem;
    letter-spacing: 0.5px;
}

.table td {
    vertical-align: middle;
}

.table tbody tr:hover {
    background-color: rgba(13, 110, 253, 0.05);
    transition: background-color 0.2s ease;
}

.btn-group {
    gap: 5px;
}

.btn-group .btn {
    border-radius: 4px !important;
}

.text-wrap {
    word-wrap: break-word;
    max-width: 300px;
}

/* Pagination styling */
.pagination {
    margin-bottom: 0;
}

.pagination .page-link {
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
}

/* Badge styling */
.badge {
    font-size: 0.8rem;
    padding: 0.35rem 0.65rem;
}
</style>