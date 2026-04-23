    @extends('admin.layout.app')

    @section('content')

    <div class="intro-y box mt-5">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center p-4 bg-light border rounded shadow-sm">
            <div class="font-bold text-2xl text-gray-800 m-0">
                📋 Question Flow
            </div>
        </div>

        <!-- Content -->
        <div id="questionsFlowSection">
            <div class="p-5">

                @php
                   $allQuestions = App\Models\Question::with([
    'answers.flows.nextQuestion'
])->get();
                @endphp

                @if($allQuestions->isEmpty())
                    <div class="alert alert-warning">No questions found</div>
                @else
                    <div id="currentQuestionDisplay">
                        @foreach($allQuestions as $index => $question)
                            <div id="question-{{ $question->id }}" 
                                class="mb-4 p-4 border rounded bg-white shadow-sm question-container"
                                style="{{ $index == 0 ? 'display: block;' : 'display: none;' }}">
                                
                                <!-- Question Header -->
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="flex-grow-1">
                                        <h5 class="font-bold text-lg mb-2">
                                            Q{{ $question->id }}: {{ $question->question }}
                                        </h5>
                                    </div>
                                    <div>
                                        <button 
                                            type="button" 
                                            class="btn btn-primary editBtn"
                                            data-id="{{ $question->id }}"
                                        >
                                            Edit
                                        </button>
                                    </div>
                                </div>

                                <!-- Inline Edit Form (Hidden by default) -->
                                <div class="edit-form-container" id="edit-form-{{ $question->id }}" style="display: none;">
                                    <form method="POST" action="{{ route('questions.update', $question->id) }}" class="edit-question-form" data-question-id="{{ $question->id }}">
                                        @csrf
                                        @method('PUT')
                                        
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-bold">Question Text</label>
                                            <input type="text" name="question" value="{{ htmlspecialchars($question->question) }}" class="form-control" required>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-bold">Answers</label>
                                            <div class="answers-container" id="answers-container-{{ $question->id }}">
                                                @foreach($question->answers as $answerIndex => $answer)
                                                    <div class="answer-item mb-2">
                                                        <div class="input-group">
                                                            <input type="text" 
                                                                name="answers[{{ $answerIndex }}]" 
                                                                value="{{ htmlspecialchars($answer->answer) }}" 
                                                                class="form-control" 
                                                                placeholder="Enter answer text"
                                                                required>
                                                            <input type="hidden" name="answer_ids[{{ $answerIndex }}]" value="{{ $answer->id }}">
                                                            <button type="button" class="btn btn-danger remove-answer-btn">Remove</button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                            <button type="button" class="btn btn-sm btn-secondary mt-2 add-answer-btn" data-question-id="{{ $question->id }}">
                                                + Add Answer
                                            </button>
                                        </div>

                                        <div class="form-actions mt-3">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fas fa-save"></i> Update Changes
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm cancel-edit-btn" data-id="{{ $question->id }}">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                        </div>
                                    </form>
                                    
                                    <!-- Message container -->
                                    <div class="mt-2" id="message-container-{{ $question->id }}"></div>
                                </div>

                                <!-- Display Answers (Hidden when editing) -->
                                <div class="answers-display" id="answers-display-{{ $question->id }}">
                                    @php
                                        $answers = $question->answers;
                                    @endphp

                                    @if($answers && $answers->count() > 0)
                                        <div class="mt-3">
                                            <label class="font-semibold text-gray-700 mb-2 d-block">📝 Available Answers:</label>
                                            <div class="bg-light p-3 rounded">
    @foreach($answers as $answer)
        <div class="mb-2 pb-2 border-bottom">
            
            <!-- Answer -->
            <div>
                <span class="me-2">•</span>
                {{ $answer->answer }}
            </div>

            <!-- Next Questions -->
            @if($answer->flows->count())
                <div class="mt-1 ms-3">
                    @php
                        $nextQuestions = $answer->flows->pluck('nextQuestion')->filter()->unique('id');
                    @endphp

                    @foreach($nextQuestions as $next)
                        <div class="text-success small">
                            👉 
                            <a href="javascript:void(0)" 
                               onclick="showQuestion({{ $next->id }})">
                                {{ $next->question }}
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif

        </div>
    @endforeach
</div>
                                        </div>
                                    @else
                                        <div class="alert alert-warning mt-2">
                                            ⚠️ No answers available for this question.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- <div>
                        @foreach ($questions as $question)
                            {{$question}}
                        @endforeach
                    </div> --}}

                    <!-- Navigation Buttons -->
                    <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center">
                        {{-- <button class="btn btn-secondary" onclick="previousQuestion()" id="prevButton">
                            ← Previous Question
                        </button>
                        <div class="text-muted">
                            Question <span id="currentQuestionNumber">1</span> of <span id="totalQuestions">{{ $allQuestions->count() }}</span>
                        </div> --}}
                        <button class="btn btn-primary" onclick="nextQuestion()" id="nextButton">
                            Next Question →
                        </button>
                    </div>
                @endif

            </div>
        </div>
    </div>

    <script>
    let currentQuestionId = null;

    // PAGE LOAD
    document.addEventListener('DOMContentLoaded', function () {
        // Feather icons
        if (typeof feather !== 'undefined') {
            feather.replace();
        }

        // Get first visible question
        const firstVisibleQuestion = document.querySelector('.question-container[style*="display: block"]');
        if (firstVisibleQuestion) {
            const idMatch = firstVisibleQuestion.id.match(/\d+/);
            if (idMatch) {
                currentQuestionId = parseInt(idMatch[0]);
                updateNavigationButtons();
                updateQuestionCounter();
            }
        }
    });

    // EDIT BUTTON HANDLER - Show inline form
    document.addEventListener('click', function (e) {
        
        let button = e.target.closest('.editBtn');
        if (!button) return;

        let id = button.getAttribute('data-id');
        
        // Hide any other open edit forms
        document.querySelectorAll('.edit-form-container').forEach(form => {
            if (form.id !== `edit-form-${id}`) {
                form.style.display = 'none';
            }
        });
        
        // Show answers display for other questions
        document.querySelectorAll('.answers-display').forEach(display => {
            if (display.id !== `answers-display-${id}`) {
                display.style.display = 'block';
            }
        });
        
        // Toggle current edit form and answers display
        const editForm = document.getElementById(`edit-form-${id}`);
        const answersDisplay = document.getElementById(`answers-display-${id}`);
        
        if (editForm.style.display === 'none' || editForm.style.display === '') {
            editForm.style.display = 'block';
            if (answersDisplay) answersDisplay.style.display = 'none';
            
            // Set the form's data attribute
            const form = editForm.querySelector('form');
            if (form) {
                form.setAttribute('data-question-id', id);
            }
            
            // Scroll to edit form
            editForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
            editForm.style.display = 'none';
            if (answersDisplay) answersDisplay.style.display = 'block';
        }
    });

    // CANCEL EDIT BUTTON HANDLER
    document.addEventListener('click', function (e) {
        let button = e.target.closest('.cancel-edit-btn');
        if (!button) return;
        
        let id = button.getAttribute('data-id');
        const editForm = document.getElementById(`edit-form-${id}`);
        const answersDisplay = document.getElementById(`answers-display-${id}`);
        
        if (editForm) editForm.style.display = 'none';
        if (answersDisplay) answersDisplay.style.display = 'block';
    });

    // ADD ANSWER FIELD
    document.addEventListener('click', function (e) {
        let button = e.target.closest('.add-answer-btn');
        if (!button) return;
        
        const questionId = button.getAttribute('data-question-id');
        const answersContainer = document.getElementById(`answers-container-${questionId}`);
        const answerCount = answersContainer.children.length;
        
        const answerDiv = document.createElement('div');
        answerDiv.className = 'answer-item mb-2';
        answerDiv.innerHTML = `
            <div class="input-group">
                <input type="text" 
                    name="answers[]" 
                    class="form-control" 
                    placeholder="Enter answer text">
                <input type="hidden" name="answer_ids[]" value="">
                <button type="button" class="btn btn-danger remove-answer-btn">Remove</button>
            </div>
        `;
        
        answersContainer.appendChild(answerDiv);
        
        // Add remove functionality to new button
        const removeBtn = answerDiv.querySelector('.remove-answer-btn');
        removeBtn.addEventListener('click', function() {
            answerDiv.remove();
        });
    });

    // REMOVE ANSWER FIELD (Dynamic)
    document.addEventListener('click', function (e) {
        let button = e.target.closest('.remove-answer-btn');
        if (!button) return;
        
        const answerItem = button.closest('.answer-item');
        if (answerItem) {
            answerItem.remove();
        }
    });

    // FORM SUBMISSION HANDLER - Improved version
    document.addEventListener('submit', function (e) {
    let form = e.target.closest('.edit-question-form');
    if (!form) return;

    e.preventDefault();

    let formData = new FormData(form);
    let actionUrl = form.getAttribute('action');
    let questionId = form.getAttribute('data-question-id');

    // ✅ IMPORTANT
    formData.append('_method', 'PUT');

    fetch(actionUrl, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        console.log(data);
    })
    .catch(err => console.error(err));
});

    // NEXT QUESTION
    function nextQuestion() {
        if (!currentQuestionId) return;

        const questions = document.querySelectorAll('.question-container');
        let foundCurrent = false;

        for (let question of questions) {
            let idMatch = question.id.match(/\d+/);
            if (!idMatch) continue;

            let qId = parseInt(idMatch[0]);

            if (foundCurrent) {
                // Hide all edit forms and show answers display for previous question
                const prevEditForm = document.getElementById(`edit-form-${currentQuestionId}`);
                const prevAnswersDisplay = document.getElementById(`answers-display-${currentQuestionId}`);
                if (prevEditForm) prevEditForm.style.display = 'none';
                if (prevAnswersDisplay) prevAnswersDisplay.style.display = 'block';
                
                // Show next question
                document.getElementById(`question-${currentQuestionId}`);
                question.style.display = 'block';
                currentQuestionId = qId;
                updateNavigationButtons();
                updateQuestionCounter();
                question.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }

            if (qId === currentQuestionId) {
                foundCurrent = true;
            }
        }
        
        showMessage("This is the last question!", "info");
    }

    // PREVIOUS QUESTION - FIXED
    // function previousQuestion() {
    //     if (!currentQuestionId) return;

    //     const questions = [...document.querySelectorAll('.question-container')];
    //     let currentIndex = questions.findIndex(q => {
    //         let idMatch = q.id.match(/\d+/);
    //         return idMatch && parseInt(idMatch[0]) === currentQuestionId;
    //     });

    //     if (currentIndex > 0) {
    //         // Hide edit form for current question
    //         const currentEditForm = document.getElementById(`edit-form-${currentQuestionId}`);
    //         const currentAnswersDisplay = document.getElementById(`answers-display-${currentQuestionId}`);
    //         if (currentEditForm) currentEditForm.style.display = 'none';
    //         if (currentAnswersDisplay) currentAnswersDisplay.style.display = 'block';
            
    //         // Get previous question
    //         let prevQuestion = questions[currentIndex - 1];
    //         let prevIdMatch = prevQuestion.id.match(/\d+/);
            
    //         if (prevIdMatch) {
    //             let prevId = parseInt(prevIdMatch[0]);
                
    //             // Hide current question
    //             document.getElementById(`question-${currentQuestionId}`).style.display = 'none';
                
    //             // Show previous question
    //             prevQuestion.style.display = 'block';
    //             currentQuestionId = prevId;
                
    //             updateNavigationButtons();
    //             updateQuestionCounter();
    //             prevQuestion.scrollIntoView({ behavior: 'smooth', block: 'start' });
    //         }
    //     } else {
    //         showMessage("This is the first question!", "info");
    //     }
    // }

    // BUTTON STATE
    function updateNavigationButtons() {
        const prevButton = document.getElementById('prevButton');
        const nextButton = document.getElementById('nextButton');

        const questions = document.querySelectorAll('.question-container');
        
        if (questions.length === 0) return;

        let firstId = null;
        let lastId = null;
        
        for (let i = 0; i < questions.length; i++) {
            let idMatch = questions[i].id.match(/\d+/);
            if (idMatch) {
                if (firstId === null) firstId = parseInt(idMatch[0]);
                lastId = parseInt(idMatch[0]);
            }
        }

        if (prevButton) prevButton.disabled = (currentQuestionId === firstId);
        if (nextButton) nextButton.disabled = (currentQuestionId === lastId);
    }

    // COUNTER
    function updateQuestionCounter() {
        const questions = document.querySelectorAll('.question-container');
        let currentIndex = -1;
        
        for (let i = 0; i < questions.length; i++) {
            let idMatch = questions[i].id.match(/\d+/);
            if (idMatch && parseInt(idMatch[0]) === currentQuestionId) {
                currentIndex = i + 1;
                break;
            }
        }
        
        const counter = document.getElementById('currentQuestionNumber');
        if (counter && currentIndex > 0) {
            counter.textContent = currentIndex;
        }
    }

    // ALERT MESSAGE
    function showMessage(message, type = 'info') {
        const alertClass = type === 'error' ? 'alert-danger' : (type === 'success' ? 'alert-success' : 'alert-info');
        const div = document.createElement('div');
        div.className = `alert ${alertClass} position-fixed top-0 start-50 translate-middle-x mt-3 shadow`;
        div.style.zIndex = '9999';
        div.style.minWidth = '300px';
        div.style.textAlign = 'center';
        div.innerText = message;

        document.body.appendChild(div);
        setTimeout(() => div.remove(), 3000);
    }

    // KEYBOARD NAVIGATION
    document.addEventListener('keydown', function (event) {
        let tag = event.target.tagName.toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'button') return;

        // if (event.key === 'ArrowLeft') {
        //     event.preventDefault();
        //     previousQuestion();
        // }
        if (event.key === 'ArrowRight') {
            event.preventDefault();
            nextQuestion();
        }
    });

    // Add CSS styles
    const style = document.createElement('style');
    style.textContent = `
        .question-container {
            transition: all 0.3s ease;
            animation: fadeIn 0.5s ease;
        }
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .btn {
            transition: all 0.3s ease;
            padding: 8px 20px;
            font-weight: 500;
        }
        .btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover:not(:disabled) {
            background: linear-gradient(135deg, #5a67d8 0%, #6b46a0 100%);
        }
        .edit-form-container {
            margin-top: 20px;
            padding: 20px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            background-color: #f8f9fa;
            animation: slideDown 0.3s ease;
        }
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .form-actions {
            display: flex;
            gap: 10px;
        }
        .input-group {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .input-group .form-control {
            flex: 1;
        }
        .badge {
            font-size: 12px;
            font-weight: 500;
            padding: 4px 8px;
        }
        .bg-light {
            background-color: #f8f9fa;
        }
        .border-bottom {
            border-bottom: 1px solid #e5e7eb;
        }
        .cursor-pointer {
            cursor: pointer;
        }
        @media (max-width: 768px) {
            .mt-4.pt-3.border-top {
                flex-direction: column;
                gap: 10px;
            }
            .btn {
                width: 100%;
            }
            .text-muted {
                order: -1;
                margin-bottom: 10px;
            }
            .form-actions {
                flex-direction: column;
            }
            .input-group {
                flex-direction: column;
            }
        }
    `;
    document.head.appendChild(style);
    </script>

    @endsection