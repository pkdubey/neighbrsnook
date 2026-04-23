@extends('admin.layout.app')

@section('content')

<!-- Questions, Answers, and Flows Display Section -->
<div class="intro-y box mt-5">
    <!-- Header with dropdown toggle for Questions Flow -->
    <div class="d-flex justify-content-between align-items-center p-4 bg-light border rounded shadow-sm mb-0">
        <div class="font-bold text-2xl text-gray-800 m-0">
            📋 Questions & Answers Flow
        </div>
        
        <button onclick="toggleEditForm()" class="btn btn-warning" id="editToggleBtn">
            <i data-feather="edit" class="me-2"></i>
            Edit Question
        </button>
    </div>

    <!-- Questions Flow Content -->
    <div id="questionsFlowSection">
        <div class="p-4">
            <!-- View Section -->
            <div id="viewSection">
                <!-- Question Title -->
                <h4 class="mb-4">
                    <strong>Q{{ $question->id }}:</strong> {{ $question->question }}
                </h4>

                <!-- Answers Section -->
                <div class="mb-4">
                    <h5>Answers:</h5>
                    
                    @if($question->answers->isEmpty())
                        <p class="text-muted">No answers available.</p>
                    @else
                        @foreach($question->answers as $answer)
                            <div class="p-3 mb-2 bg-light rounded border">
                                <p class="mb-0">{{ $answer->answer }}</p>
                            </div>
                        @endforeach
                    @endif
                </div>

                <!-- Flow Section -->
                <div>
                    @php
                        $shownQuestions = [];
                    @endphp

                    @if($question->flows->isEmpty())
                        <p class="text-muted">No next questions configured.</p>
                    @else
                        <h5>Next Questions:</h5>
                        @foreach($question->flows as $flow)
                            @if($flow->nextQuestion && !in_array($flow->nextQuestion->id, $shownQuestions))
                                @php
                                    $shownQuestions[] = $flow->nextQuestion->id;
                                @endphp

                                <div class="p-2 border-start border-4 border-primary bg-light rounded mb-2">
                                    <a href="{{ route('question.show', $flow->nextQuestion->id) }}" 
                                        class="d-inline-block px-3 py-2 bg-primary text-white rounded fw-semibold text-decoration-none hover-primary">
                                        {{ $flow->nextQuestion->question }}
                                    </a>
                                </div>
                            @endif
                        @endforeach
                    @endif
                </div>
            </div>

            <!-- Edit Form Section -->
            <div id="editFormSection" style="display: none;">
                <div class="card shadow">
                    <div class="card-body">
                        <form method="POST" action="{{ route('question.update', $question->id) }}" id="editForm">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label class="fw-bold">Question</label>
                                <input type="text" name="question"
                                       value="{{ $question->question }}"
                                       class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="fw-bold">Answer</label>
                                <input type="text" name="answer"
                                       value="{{ $question->answers->first()->answer ?? '' }}"
                                       class="form-control" required>
                            </div>

                            {{-- <div class="mb-3">
                                <div class="form-check">
                                    <input type="checkbox" name="is_start" 
                                           class="form-check-input" 
                                           id="is_start" 
                                           value="1"
                                           {{ $question->is_start ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_start">
                                        Is Start Question
                                    </label>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input type="checkbox" name="is_end" 
                                           class="form-check-input" 
                                           id="is_end" 
                                           value="1"
                                           {{ $question->is_end ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_end">
                                        Is End Question
                                    </label>
                                </div>
                            </div> --}}

                            <button type="submit" class="btn btn-success">Update</button>
                            <button type="button" onclick="toggleEditForm()" class="btn btn-secondary">Cancel</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Success/Error Message Display -->
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<script>
// Toggle Edit Form
function toggleEditForm() {
    let form = document.getElementById('editFormSection');
    let view = document.getElementById('viewSection');
    let btn = document.getElementById('editToggleBtn');

    if (form.style.display === "none" || form.style.display === "") {
        form.style.display = "block";
        view.style.display = "none";
        btn.innerHTML = '<i data-feather="x" class="me-2"></i> Close';
    } else {
        form.style.display = "none";
        view.style.display = "block";
        btn.innerHTML = '<i data-feather="edit" class="me-2"></i> Edit Question';
    }

    // Re-initialize Feather icons if available
    if (typeof feather !== "undefined") {
        feather.replace();
    }
}

// Handle form submission
document.addEventListener('DOMContentLoaded', function() {
    const editForm = document.getElementById('editForm');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = 'Updating...';
            submitBtn.disabled = true;
            
            // Get the action URL
            const actionUrl = this.action;
            
            fetch(actionUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success message
                    showNotification('success', data.message || 'Question updated successfully!');
                    
                    // Redirect to the show page
                    if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                    } else {
                        // If no redirect URL, reload the page after 1 second
                        setTimeout(function() {
                            window.location.reload();
                        }, 1000);
                    }
                } else {
                    // Show error message
                    showNotification('error', data.message || 'Error updating question');
                    submitBtn.innerHTML = originalBtnText;
                    submitBtn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('error', 'An error occurred while updating');
                submitBtn.innerHTML = originalBtnText;
                submitBtn.disabled = false;
            });
        });
    }
});

// Show notification function
function showNotification(type, message) {
    // Remove existing alerts
    const existingAlerts = document.querySelectorAll('.alert-dismissible');
    existingAlerts.forEach(alert => alert.remove());
    
    // Create new alert
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show mt-3`;
    alertDiv.role = 'alert';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;
    
    // Insert after the main box
    const mainBox = document.querySelector('.intro-y.box');
    if (mainBox && mainBox.parentNode) {
        mainBox.parentNode.insertBefore(alertDiv, mainBox.nextSibling);
    }
    
    // Auto hide after 3 seconds
    setTimeout(() => {
        if (alertDiv && alertDiv.remove) {
            alertDiv.remove();
        }
    }, 3000);
}

// Load Start Questions
function loadStartQuestions() {
    let chatBox = document.getElementById('chatBox');
    if (!chatBox) return;
    
    chatBox.innerHTML = '<div class="text-center text-muted">Loading questions...</div>';
    
    fetch('{{ route("admin.start") }}')
        .then(res => res.json())
        .then(response => {
            chatBox.innerHTML = '';
            
            if (response.status && response.data && response.data.length > 0) {
                chatBox.innerHTML += `
                    <div class="mb-3 p-2 bg-info bg-opacity-10 rounded">
                        <span class="text-info">👋 Welcome! Please select a question:</span>
                    </div>
                `;
                
                response.data.forEach(q => {
                    chatBox.innerHTML += `
                        <div class="mb-2">
                            <button class="btn btn-outline-primary btn-sm w-100 text-start"
                                onclick="selectQuestion(${q.id}, '${escapeHtml(q.question)}')">
                                ${escapeHtml(q.question)}
                            </button>
                        </div>
                    `;
                });
            } else {
                chatBox.innerHTML = '<div class="text-danger text-center">No questions found</div>';
            }
            
            scrollBottom();
        })
        .catch(error => {
            console.error('Error:', error);
            if (chatBox) {
                chatBox.innerHTML = '<div class="text-danger text-center">Error loading questions</div>';
            }
        });
}

// When Question Click
function selectQuestion(id, text) {
    let chatBox = document.getElementById('chatBox');
    if (!chatBox) return;

    // User question
    chatBox.innerHTML += `
        <div class="text-end mb-2">
            <div class="bg-primary text-white px-3 py-2 rounded d-inline-block">
                ${escapeHtml(text)}
            </div>
        </div>
    `;

    // Typing indicator
    const typingId = 'typing_' + Date.now();
    chatBox.innerHTML += `
        <div id="${typingId}" class="mb-2">
            <div class="bg-light px-3 py-2 rounded">
                Bot is thinking...
            </div>
        </div>
    `;

    scrollBottom();

    fetch('{{ route("admin.flow") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ ques_id: id })
    })
    .then(res => res.json())
    .then(response => {
        const typingElement = document.getElementById(typingId);
        if (typingElement) typingElement.remove();

        if (response.status) {
            // Multiple answers
            if (response.has_multiple_answers && response.answers && response.answers.length > 0) {
                chatBox.innerHTML += `
                    <div class="mb-2">
                        <div class="bg-light px-3 py-2 rounded">
                            Please select an option:
                        </div>
                    </div>
                `;

                response.answers.forEach(ans => {
                    chatBox.innerHTML += `
                        <div class="mb-2">
                            <button class="btn btn-outline-secondary w-100 text-start"
                                onclick="selectAnswer(${ans.answer_id}, '${escapeHtml(ans.answer)}')">
                                ${escapeHtml(ans.answer)}
                            </button>
                        </div>
                    `;
                });
            } 
            // Single answer
            else if (response.answer) {
                chatBox.innerHTML += `
                    <div class="mb-3">
                        <div class="bg-light px-3 py-2 rounded">
                            ${escapeHtml(response.answer)}
                        </div>
                    </div>
                `;

                showNextQuestions(response.next_questions, response.is_end);
            }
        } else {
            chatBox.innerHTML += `
                <div class="text-danger">❌ ${response.message || 'Something went wrong'}</div>
            `;
        }

        scrollBottom();
    })
    .catch(error => {
        console.error('Error:', error);
        const typingElement = document.getElementById(typingId);
        if (typingElement) typingElement.remove();
        
        if (chatBox) {
            chatBox.innerHTML += `
                <div class="text-danger">❌ Error processing your request</div>
            `;
            scrollBottom();
        }
    });
}

// Answer Click
function selectAnswer(answerId, answerText) {
    let chatBox = document.getElementById('chatBox');
    if (!chatBox) return;

    // Show selected answer
    chatBox.innerHTML += `
        <div class="text-end mb-2">
            <div class="bg-success text-white px-3 py-2 rounded d-inline-block">
                ${escapeHtml(answerText)}
            </div>
        </div>
    `;

    // Typing indicator
    const typingId = 'typing_' + Date.now();
    chatBox.innerHTML += `
        <div id="${typingId}" class="mb-2">
            <div class="bg-light px-3 py-2 rounded">
                Bot is thinking...
            </div>
        </div>
    `;

    scrollBottom();

    fetch('{{ route("admin.next-question") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ answer_id: answerId })
    })
    .then(res => res.json())
    .then(response => {
        const typingElement = document.getElementById(typingId);
        if (typingElement) typingElement.remove();

        if (response.success) {
            // Show next question
            if (response.next_question_text) {
                chatBox.innerHTML += `
                    <div class="mb-2">
                        <div class="bg-light px-3 py-2 rounded">
                            ${escapeHtml(response.next_question_text)}
                        </div>
                    </div>
                `;
            }

            // Show answers for next question
            if (response.next_question_answers && response.next_question_answers.length > 0) {
                response.next_question_answers.forEach(ans => {
                    chatBox.innerHTML += `
                        <div class="mb-2">
                            <button class="btn btn-outline-primary w-100 text-start"
                                onclick="selectAnswer(${ans.id}, '${escapeHtml(ans.answer)}')">
                                ${escapeHtml(ans.answer)}
                            </button>
                        </div>
                    `;
                });
            }

            if (response.is_end) {
                chatBox.innerHTML += `<div class="text-success mt-2">✅ Conversation End</div>`;
            }
        } else {
            chatBox.innerHTML += `
                <div class="text-danger">❌ ${response.message || 'Error processing answer'}</div>
            `;
        }

        scrollBottom();
    })
    .catch(error => {
        console.error('Error:', error);
        const typingElement = document.getElementById(typingId);
        if (typingElement) typingElement.remove();
        
        if (chatBox) {
            chatBox.innerHTML += `
                <div class="text-danger">❌ Error processing your answer</div>
            `;
            scrollBottom();
        }
    });
}

// Show Next Questions
function showNextQuestions(nextQuestions, isEnd) {
    let chatBox = document.getElementById('chatBox');
    if (!chatBox) return;

    if (nextQuestions && nextQuestions.length > 0) {
        chatBox.innerHTML += `<div class="mt-2 text-muted mb-2">Next Questions:</div>`;

        nextQuestions.forEach(q => {
            chatBox.innerHTML += `
                <div class="mb-2">
                    <button class="btn btn-outline-dark w-100 text-start"
                        onclick="selectQuestion(${q.id}, '${escapeHtml(q.question)}')">
                        ${escapeHtml(q.question)}
                    </button>
                </div>
            `;
        });
    } else if (isEnd) {
        chatBox.innerHTML += `<div class="text-success mt-2">✅ Conversation End</div>`;
    }
}

// Helper Functions
function scrollBottom() {
    let chatBox = document.getElementById('chatBox');
    if (chatBox) {
        chatBox.scrollTop = chatBox.scrollHeight;
    }
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Feather icons
    if (typeof feather !== "undefined") {
        feather.replace();
    }
});
</script>

<style>
.transition-all {
    transition: all 0.3s ease;
}

#chatBox {
    scroll-behavior: smooth;
    height: 400px;
    overflow-y: auto;
    background: #f9fafb;
}

.btn-outline-primary, .btn-outline-secondary, .btn-outline-dark {
    margin: 2px;
    text-align: left;
    white-space: normal;
    word-wrap: break-word;
    transition: all 0.2s ease;
}

.btn-outline-primary:hover, 
.btn-outline-secondary:hover,
.btn-outline-dark:hover {
    transform: translateX(5px);
}

.d-inline-block {
    display: inline-block;
    word-wrap: break-word;
    max-width: 80%;
}

.flex-grow-1 {
    flex-grow: 1;
}

.bg-opacity-10 {
    --bs-bg-opacity: 0.1;
}

.hover-primary {
    transition: all 0.3s ease;
}

.hover-primary {
    background-color: #0b5ed7;
    color: #fff;
    transform: translateX(5px);
}

.card {
    border-radius: 8px;
}

.card-shadow {
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.alert {
    margin-bottom: 1rem;
}
</style>

@endsection