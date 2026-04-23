@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5">
    <div class="p-4">

        <a href="{{ route('question.create' )}}" class="mb-4 btn btn-primary btn-sm" id="show-add-form-btn">
            + Add Question
        </a>

        <!-- Add Question Form -->

        @if($questions->isEmpty())
            <div class="alert alert-warning text-center">
                No active questions found.
            </div>
        @else
            <!-- Table -->
            <div class="table-responsive shadow-sm rounded">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th width="10%" class="text-center">#ID</th>
                            <th class="text-center">Question</th>
                            <th width="25%" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($questions as $index => $question)
                            <tr>
                                <td class="text-center fw-bold">
                                    {{ ($questions->currentPage() - 1) * $questions->perPage() + $loop->iteration }}
                                </td>
                                <td>
                                    {{ $question->question }}
                                </td>
                                <td class="text-center">
                                    <!-- View -->
                                    <a href="{{ route('question.show', $question->id) }}" 
                                       class="btn btn-sm btn-warning text-dark">
                                        👁 View
                                    </a>
                                    <!-- Delete -->
                                    <form action="{{ route('question.destroy', $question->id) }}" 
                                          method="POST" 
                                          style="display: inline-block; margin-left: 5px;" 
                                          onsubmit="return confirm('Are you sure you want to delete this question?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            <!-- Improved Pagination Design -->
            <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="text-muted small">
                    Showing {{ $questions->firstItem() ?? 0 }} to {{ $questions->lastItem() ?? 0 }} of {{ $questions->total() }} results
                </div>
                <div>
                    @if ($questions->hasPages())
                        <nav aria-label="Page navigation">
                            <ul class="pagination pagination-md mb-0">
                                {{-- Previous Page Link --}}
                                @if ($questions->onFirstPage())
                                    <li class="page-item disabled">
                                        <span class="page-link"><i class="bi bi-chevron-left"></i> Previous</span>
                                    </li>
                                @else
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $questions->previousPageUrl() }}" rel="prev">
                                            <i class="bi bi-chevron-left"></i> Previous
                                        </a>
                                    </li>
                                @endif

                                {{-- Pagination Elements --}}
                                @foreach ($questions->getUrlRange(1, $questions->lastPage()) as $page => $url)
                                    @if ($page == $questions->currentPage())
                                        <li class="page-item active" aria-current="page">
                                            <span class="page-link">{{ $page }}</span>
                                        </li>
                                    @elseif ($page == 1 || $page == $questions->lastPage() || ($page >= $questions->currentPage() - 2 && $page <= $questions->currentPage() + 2))
                                        <li class="page-item">
                                            <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                                        </li>
                                    @elseif ($page == $questions->currentPage() - 3 || $page == $questions->currentPage() + 3)
                                        <li class="page-item disabled">
                                            <span class="page-link">...</span>
                                        </li>
                                    @endif
                                @endforeach

                                {{-- Next Page Link --}}
                                @if ($questions->hasMorePages())
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $questions->nextPageUrl() }}" rel="next">
                                            Next <i class="bi bi-chevron-right"></i>
                                        </a>
                                    </li>
                                @else
                                    <li class="page-item disabled">
                                        <span class="page-link">Next <i class="bi bi-chevron-right"></i></span>
                                    </li>
                                @endif
                            </ul>
                        </nav>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('show-add-form-btn');
    const form = document.getElementById('add-question-form');

    if (btn && form) {
        btn.addEventListener('click', function () {
            if (form.style.display === 'none' || form.style.display === '') {
                form.style.display = 'block';
                btn.innerHTML = '− Hide Form';
            } else {
                form.style.display = 'none';
                btn.innerHTML = '+ Add Question';
            }
        });
    }

    // Add answer button functionality
    let answerCounter = 1;
    // const addAnswerBtn = document.getElementById('add-answer-btn');
    // const answersContainer = document.getElementById('answers-container');

    if (addAnswerBtn && answersContainer) {
        addAnswerBtn.addEventListener('click', function () {
            const newAnswerDiv = document.createElement('div');
            newAnswerDiv.className = 'answer-item mb-2';
            newAnswerDiv.innerHTML = `
                <div class="input-group">
                    <input type="text" 
                           name="answers[${answerCounter}]" 
                           class="form-control" 
                           placeholder="Enter answer text"
                           required>
                    // <button type="button" class="btn btn-danger remove-answer-btn">Remove</button>
                </div>
            `;
            answersContainer.appendChild(newAnswerDiv);
            answerCounter++;
        });
    }

    // Remove answer functionality (event delegation)
    if (answersContainer) {
        answersContainer.addEventListener('click', function (e) {
            // if (e.target.classList.contains('remove-answer-btn')) {
                const answerItem = e.target.closest('.answer-item');
                if (answerItem && answersContainer.children.length > 1) {
                    answerItem.remove();
                } else if (answersContainer.children.length === 1) {
                    alert('You must have at least one answer!');
                }
            // }
        });
    }
});
</script>
@endpush

<style>
.table-bordered {
    border: 2px solid #dee2e6;
}

.table-bordered th,
.table-bordered td {
    border: 1px solid #dee2e6;
}

.table thead th {
    border-bottom: 2px solid #000;
}

.in-block {
    display: inline-block;
}

/* Enhanced Pagination Styling */
.pagination {
    margin-bottom: 0;
    gap: 5px;
}

.pagination .page-item {
    margin: 0 2px;
}

.pagination .page-link {
    border-radius: 8px;
    padding: 8px 16px;
    color: #0d6efd;
    background-color: #fff;
    border: 1px solid #dee2e6;
    transition: all 0.3s ease;
    font-weight: 500;
}

.pagination .page-link:hover {
    background-color: #e9ecef;
    border-color: #dee2e6;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.pagination .page-item.active .page-link {
    background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
    border-color: #0d6efd;
    color: white;
    box-shadow: 0 2px 8px rgba(13,110,253,0.3);
}

.pagination .page-item.disabled .page-link {
    color: #6c757d;
    background-color: #f8f9fa;
    cursor: not-allowed;
    transform: none;
}

.pagination .page-link i {
    font-size: 0.9em;
    vertical-align: middle;
}

/* If you don't have Bootstrap Icons, use these fallback arrows */
.pagination .page-link .bi-chevron-left::before {
    content: "←";
    margin-right: 4px;
}

.pagination .page-link .bi-chevron-right::before {
    content: "→";
    margin-left: 4px;
}

/* Responsive pagination */
@media (max-width: 768px) {
    .pagination .page-link {
        padding: 6px 12px;
        font-size: 14px;
    }
    
    .pagination .page-item:first-child .page-link,
    .pagination .page-item:last-child .page-link {
        padding: 6px 10px;
    }
}

/* Results counter styling */
.text-muted.small {
    font-size: 0.875rem;
    color: #6c757d;
    background: #f8f9fa;
    padding: 6px 12px;
    border-radius: 6px;
}
</style>