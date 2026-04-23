@extends('admin.layout.app')

@section('content')

<div class="intro-y box mt-5">
    <div class="p-5">
        <h2 class="text-2xl font-bold mb-4">🤖 Chat Bot Questions</h2>
        
        @if($questions->isEmpty())
            <div class="alert alert-warning">No active questions found.</div>
        @else
            <div class="row">
                @foreach($questions as $question)
                    <div class="col-md-6 mb-3">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Question #{{ $question->id }}</h5>
                                <p class="card-text">{{ $question->question }}</p>
                                <div class="d-flex justify-content-between">
                                    <span class="badge {{ $question->is_start ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $question->is_start ? 'Started' : 'Not Started' }}
                                    </span>
                                    <span class="badge {{ $question->is_end ? 'bg-danger' : 'bg-success' }}">
                                        {{ $question->is_end ? 'Ended' : 'Active' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<script>
function toggleChat() {
    let chat = document.getElementById('chatSection');
    let arrow = document.getElementById('arrowIcon');

    if (chat.style.display === "none" || chat.style.display === "") {
        chat.style.display = "block";
        if (arrow) {
            arrow.style.transform = "rotate(180deg)";
        }
        
        // Load questions only once
        if (document.getElementById('chatBox').innerHTML === "") {
            loadStartQuestions();
        }
    } else {
        chat.style.display = "none";
        if (arrow) {
            arrow.style.transform = "rotate(0deg)";
        }
    }
}

// ✅ Load first questions
function loadStartQuestions() {
    let chatBox = document.getElementById('chatBox');
    chatBox.innerHTML = '<div class="text-center text-muted">Loading questions...</div>';
    
    fetch('/chatbot/start')
    .then(res => res.json())
    .then(res => {
        chatBox.innerHTML = '';
        
        let questionsData = res.data;
        
        if (questionsData && questionsData.data && questionsData.data.length > 0) {
            questionsData.data.forEach(q => {
                chatBox.innerHTML += `
                    <div class="mb-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="selectQuestion(${q.id}, '${escapeHtml(q.question)}')">
                            ${escapeHtml(q.question)}
                        </button>
                    </div>
                `;
            });
        } else if (Array.isArray(questionsData)) {
            questionsData.forEach(q => {
                chatBox.innerHTML += `
                    <div class="mb-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="selectQuestion(${q.id}, '${escapeHtml(q.question)}')">
                            ${escapeHtml(q.question)}
                        </button>
                    </div>
                `;
            });
        } else {
            chatBox.innerHTML = '<div class="text-center text-danger">No questions available</div>';
        }
        
        chatBox.scrollTop = chatBox.scrollHeight;
    })
    .catch(error => {
        console.error('Error:', error);
        chatBox.innerHTML = '<div class="text-center text-danger">Error loading questions. Please try again.</div>';
    });
}

// ✅ When user clicks question
function selectQuestion(id, text) {
    let chatBox = document.getElementById('chatBox');

    // User question
    chatBox.innerHTML += `
        <div class="text-end mb-2">
            <span class="bg-primary text-white px-3 py-2 rounded d-inline-block">${escapeHtml(text)}</span>
        </div>
    `;

    // Show typing indicator
    chatBox.innerHTML += `
        <div class="mb-2" id="typingIndicator">
            <span class="bg-light px-3 py-2 rounded text-muted">Typing...</span>
        </div>
    `;
    chatBox.scrollTop = chatBox.scrollHeight;

    fetch('/chatbot/flow', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ ques_id: id })
    })
    .then(res => res.json())
    .then(res => {
        // Remove typing indicator
        document.getElementById('typingIndicator')?.remove();

        // Bot answer
        chatBox.innerHTML += `
            <div class="mb-2">
                <span class="bg-light px-3 py-2 rounded d-inline-block">${escapeHtml(res.answer)}</span>
            </div>
        `;

        // Next questions
        if (res.next_questions && res.next_questions.length > 0) {
            res.next_questions.forEach(q => {
                chatBox.innerHTML += `
                    <div class="mb-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="selectQuestion(${q.id}, '${escapeHtml(q.question)}')">
                            ${escapeHtml(q.question)}
                        </button>
                    </div>
                `;
            });
        } else if (res.next_questions && res.next_questions.data && res.next_questions.data.length > 0) {
            res.next_questions.data.forEach(q => {
                chatBox.innerHTML += `
                    <div class="mb-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="selectQuestion(${q.id}, '${escapeHtml(q.question)}')">
                            ${escapeHtml(q.question)}
                        </button>
                    </div>
                `;
            });
        } else {
            chatBox.innerHTML += `
                <div class="mb-2">
                    <span class="text-muted">No more questions available.</span>
                </div>
            `;
        }

        chatBox.scrollTop = chatBox.scrollHeight;
    })
    .catch(error => {
        console.error('Error:', error);
        document.getElementById('typingIndicator')?.remove();
        chatBox.innerHTML += `
            <div class="mb-2">
                <span class="bg-danger text-white px-3 py-2 rounded d-inline-block">Sorry, an error occurred. Please try again.</span>
            </div>
        `;
        chatBox.scrollTop = chatBox.scrollHeight;
    });
}

// Helper function to escape HTML to prevent XSS attacks
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Initialize Feather Icons if you're using them
document.addEventListener('DOMContentLoaded', function() {
    if (typeof feather !== 'undefined') {
        feather.replace();
    }
});
</script>

<style>
.transition-all {
    transition: all 0.3s ease;
}

.cursor-pointer {
    cursor: pointer;
}

#chatBox {
    scroll-behavior: smooth;
}

.btn-outline-primary {
    margin: 2px;
    text-align: left;
    white-space: normal;
    word-wrap: break-word;
}

.d-inline-block {
    display: inline-block;
    max-width: 80%;
    word-wrap: break-word;
}

.flex-grow-1 {
    flex-grow: 1;
}
</style>

@endsection