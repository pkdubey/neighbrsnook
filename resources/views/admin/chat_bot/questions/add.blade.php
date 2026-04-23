@extends('admin.layout.app')

@section('content')

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">

            <div class="card shadow-sm border-0 rounded-3">
                
                <!-- Card Header -->
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0 fw-bold text-dark">
                                <i data-feather="plus-circle" class="me-2" style="width: 24px; height: 24px;"></i>
                                Create New Question
                            </h4>
                            {{-- <p class="text-muted mt-2">Add a new question and answer to the chatbot flow</p> --}}
                        </div>
                        
                    </div>
                </div>

                <!-- Card Body -->
                <div class="card-body p-4">
                    
                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                            <strong>Error!</strong> Please check the form below.
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <!-- Main Question Form -->
                    <form method="POST" action="{{ route('question.store') }}" id="mainQuestionForm">
                        @csrf

                        <!-- Question -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                Question <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   name="question" 
                                   class="form-control form-control-lg @error('question') is-invalid @enderror" 
                                   placeholder="Enter the question"
                                   value="{{ old('question') }}"
                                   required>
                            @error('question')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        
                        <!-- Answer -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                Answer <span class="text-danger">*</span>
                            </label>
                            <textarea 
                                name="answer" 
                                class="form-control form-control-lg @error('answer') is-invalid @enderror" 
                                placeholder="Enter the answer"
                                rows="4"
                                required>{{ old('answer') }}</textarea>
                            @error('answer')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="d-flex justify-content-between gap-3 pt-2">
                            <a href="{{ route('question.index') }}" 
                               class="btn btn-outline-secondary px-4">
                                <i data-feather="arrow-left" class="me-1"></i>
                                Back
                            </a>

                            <button type="submit" class="btn btn-primary px-5">
                                <i data-feather="check" class="me-1"></i>
                                Save
                            </button>
                        </div>

                    </form>
                    <div class="mt-4">
                        <button type="button" class="btn btn-outline-primary" id="toggleFlowBtn">
                            <i data-feather="git-branch" class="me-1"></i>
                            Add Flow
                        </button>
                    </div>
                        
                    <!-- Flow Section (Hidden by default) -->
                    <div id="flowSection" style="display: none;" class="mt-5 pt-4 border-top">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0">
                                <i data-feather="git-branch" class="me-2"></i>
                                Add Question Flow
                            </h5>
                            <button type="button" class="btn-close" id="closeFlowBtn"></button>
                        </div>
                        
                        <p class="text-muted small mb-4">Configure next questions based on answers</p>

                        <!-- Dynamic Flow Forms Container -->
                        <div id="flowFormsContainer">
                            <!-- Flow Form 1 (will be duplicated) -->
                            <div class="flow-form card mb-4 p-3 bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <strong class="text-primary">Flow Configuration #<span class="flow-number">1</span></strong>
                                    <button type="button" class="btn btn-sm btn-danger remove-flow-btn" style="display: none;">
                                        <i data-feather="trash-2"></i> Remove
                                    </button>
                                </div>

                                {{-- <div class="mb-3">
                                    <label class="form-label fw-bold">Select Answer</label>
                                    <select name="flows[0][answer_id]" class="form-select answer-select" required>
                                        <option value="">Select an answer</option>
                                        <!-- Answers will be dynamically populated from the main form -->
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">Next Question</label>
                                    <select name="flows[0][next_question_id]" class="form-select next-question-select" required>
                                        <option value="">Select next question</option>
                                        <option value="new">+ Create New Question</option>
                                        <!-- Existing questions will be loaded here -->
                                    </select>
                                </div> --}}

                                <!-- New Question Fields (Hidden by default) -->
                                <div class="new-question-fields" >
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">New Question</label>
                                        <input type="text" 
                                               name="flows[0][new_question]" 
                                               class="form-control" 
                                               placeholder="Enter new question">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">New Answer</label>
                                        <textarea name="flows[0][new_answer]" 
                                                  class="form-control" 
                                                  rows="2" 
                                                  placeholder="Enter new answer"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Add More Flow Button -->
                        <div class="text-center mb-4">
                            <button type="button" class="btn btn-outline-secondary" id="addMoreFlowBtn">
                                <i data-feather="plus"></i> Add Another Flow
                            </button>
                        </div>

                        <!-- Save Flows Button -->
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-secondary" id="cancelFlowBtn">
                                Cancel
                            </button>
                            <button type="button" class="btn btn-primary" id="saveFlowsBtn">
                                <i data-feather="save"></i> Save Flows
                            </button>
                        </div>
                    </div>

                </div>

            </div>

        </div>
    </div>
</div>

<script>
let flowCounter = 1;

document.addEventListener('DOMContentLoaded', function() {
    // Initialize Feather icons
    if (typeof feather !== 'undefined') {
        feather.replace();
    }

    // Toggle Flow Section
    const toggleFlowBtn = document.getElementById('toggleFlowBtn');
    const flowSection = document.getElementById('flowSection');
    const closeFlowBtn = document.getElementById('closeFlowBtn');
    const cancelFlowBtn = document.getElementById('cancelFlowBtn');

    function openFlowSection() {
        flowSection.style.display = 'block';
        loadAnswersIntoFlows();
        loadExistingQuestions();
        toggleFlowBtn.style.display = 'none';
    }

    function closeFlowSection() {
        flowSection.style.display = 'none';
        toggleFlowBtn.style.display = 'block';
        // Reset all flow forms
        resetAllFlows();
    }

    toggleFlowBtn.addEventListener('click', openFlowSection);
    closeFlowBtn.addEventListener('click', closeFlowSection);
    cancelFlowBtn.addEventListener('click', closeFlowSection);

    // Add More Flow
    const addMoreFlowBtn = document.getElementById('addMoreFlowBtn');
    addMoreFlowBtn.addEventListener('click', function() {
        flowCounter++;
        addNewFlowForm(flowCounter);
    });

    // Function to add new flow form
    function addNewFlowForm(counter) {
        const container = document.getElementById('flowFormsContainer');
        const newFlowForm = document.createElement('div');
        newFlowForm.className = 'flow-form card mb-4 p-3 bg-light';
        newFlowForm.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3">
                <strong class="text-primary">Flow Configuration #<span class="flow-number">${counter}</span></strong>
                <button type="button" class="btn btn-sm btn-danger remove-flow-btn">
                    <i data-feather="trash-2"></i> Remove
                </button>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Select Answer</label>
                <select name="flows[${counter-1}][answer_id]" class="form-select answer-select" required>
                    <option value="">Select an answer</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Next Question</label>
                <select name="flows[${counter-1}][next_question_id]" class="form-select next-question-select" required>
                    <option value="">Select next question</option>
                    <option value="new">+ Create New Question</option>
                </select>
            </div>

            <div class="new-question-fields">
                <div class="mb-3">
                    <label class="form-label fw-bold">New Question</label>
                    <input type="text" name="flows[${counter-1}][new_question]" class="form-control" placeholder="Enter new question">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">New Answer</label>
                    <textarea name="flows[${counter-1}][new_answer]" class="form-control" rows="2" placeholder="Enter new answer"></textarea>
                </div>
            </div>
        `;
        
        container.appendChild(newFlowForm);
        
        // Load answers into the new select
        loadAnswersIntoSelect(newFlowForm.querySelector('.answer-select'));
        loadExistingQuestionsIntoSelect(newFlowForm.querySelector('.next-question-select'));
        
        // Add remove functionality
        const removeBtn = newFlowForm.querySelector('.remove-flow-btn');
        removeBtn.addEventListener('click', function() {
            newFlowForm.remove();
            renumberFlows();
        });
        
        // Add toggle for new question fields
        const nextQuestionSelect = newFlowForm.querySelector('.next-question-select');
        const newQuestionFields = newFlowForm.querySelector('.new-question-fields');
        
        nextQuestionSelect.addEventListener('change', function() {
            if (this.value === 'new') {
                newQuestionFields.style.display = 'block';
                // Make new question fields required
                newQuestionFields.querySelector('input').required = true;
                newQuestionFields.querySelector('textarea').required = true;
            } else {
                newQuestionFields.style.display = 'none';
                newQuestionFields.querySelector('input').required = false;
                newQuestionFields.querySelector('textarea').required = false;
            }
        });
        
        // Reinitialize feather icons
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    }

    // Function to load answers from main form into flow selects
    function loadAnswersIntoFlows() {
        const answerTextarea = document.querySelector('textarea[name="answer"]');
        const answerSelects = document.querySelectorAll('.answer-select');
        
        answerSelects.forEach(select => {
            loadAnswersIntoSelect(select);
        });
        
        // Listen for answer changes in main form
        answerTextarea.addEventListener('input', function() {
            loadAnswersIntoSelects();
        });
    }

    function loadAnswersIntoSelect(selectElement) {
        const answerTextarea = document.querySelector('textarea[name="answer"]');
        const answerValue = answerTextarea.value.trim();
        
        // Clear existing options except first
        while (selectElement.options.length > 1) {
            selectElement.remove(1);
        }
        
        if (answerValue) {
            // Split answers by new line or comma
            const answers = answerValue.split(/\n|,/).filter(a => a.trim());
            
            answers.forEach((answer, index) => {
                const option = document.createElement('option');
                option.value = `temp_${index}`;
                option.textContent = answer.trim();
                selectElement.appendChild(option);
            });
        }
    }

    function loadAnswersIntoSelects() {
        const answerSelects = document.querySelectorAll('.answer-select');
        answerSelects.forEach(select => {
            loadAnswersIntoSelect(select);
        });
    }

    // Load existing questions from database
    function loadExistingQuestions() {
        fetch('{{ route("question.list") }}')
            .then(response => response.json())
            .then(questions => {
                const nextQuestionSelects = document.querySelectorAll('.next-question-select');
                nextQuestionSelects.forEach(select => {
                    loadExistingQuestionsIntoSelect(select, questions);
                });
            })
            .catch(error => console.error('Error loading questions:', error));
    }

    function loadExistingQuestionsIntoSelect(selectElement, questions = null) {
        // Preserve the "new" option
        const newOption = selectElement.querySelector('option[value="new"]');
        
        // Clear existing options except first and new
        while (selectElement.options.length > 2) {
            selectElement.remove(2);
        }
        
        if (questions) {
            questions.forEach(question => {
                const option = document.createElement('option');
                option.value = question.id;
                option.textContent = question.question;
                selectElement.appendChild(option);
            });
        } else {
            // Fetch if not provided
            fetch('{{ route("question.list") }}')
                .then(response => response.json())
                .then(questionsData => {
                    questionsData.forEach(question => {
                        const option = document.createElement('option');
                        option.value = question.id;
                        option.textContent = question.question;
                        selectElement.appendChild(option);
                    });
                })
                .catch(error => console.error('Error loading questions:', error));
        }
    }

    // Add event listeners to next question selects in existing forms
    function addNextQuestionListeners() {
        const nextQuestionSelects = document.querySelectorAll('.next-question-select');
        nextQuestionSelects.forEach(select => {
            select.removeEventListener('change', handleNextQuestionChange);
            select.addEventListener('change', handleNextQuestionChange);
        });
    }

    function handleNextQuestionChange(event) {
        const select = event.target;
        const flowForm = select.closest('.flow-form');
        const newQuestionFields = flowForm.querySelector('.new-question-fields');
        
        if (select.value === 'new') {
            newQuestionFields.style.display = 'block';
            // Make new question fields required
            newQuestionFields.querySelector('input').required = true;
            newQuestionFields.querySelector('textarea').required = true;
        } else {
            newQuestionFields.style.display = 'none';
            newQuestionFields.querySelector('input').required = false;
            newQuestionFields.querySelector('textarea').required = false;
        }
    }

    // Renumber flows after removal
    function renumberFlows() {
        const flowForms = document.querySelectorAll('.flow-form');
        flowForms.forEach((form, index) => {
            const numberSpan = form.querySelector('.flow-number');
            if (numberSpan) {
                numberSpan.textContent = index + 1;
            }
            
            // Update all input names
            const inputs = form.querySelectorAll('select, input, textarea');
            inputs.forEach(input => {
                if (input.name) {
                    input.name = input.name.replace(/flows\[\d+\]/, `flows[${index}]`);
                }
            });
        });
        flowCounter = flowForms.length;
    }

    // Reset all flows
    function resetAllFlows() {
        const container = document.getElementById('flowFormsContainer');
        container.innerHTML = '';
        flowCounter = 1;
        addNewFlowForm(1);
    }

    // Save Flows
    const saveFlowsBtn = document.getElementById('saveFlowsBtn');
    saveFlowsBtn.addEventListener('click', function() {
        const flows = [];
        const flowForms = document.querySelectorAll('.flow-form');
        
        flowForms.forEach((form, index) => {
            const answerSelect = form.querySelector('.answer-select');
            const nextQuestionSelect = form.querySelector('.next-question-select');
            const newQuestionFields = form.querySelector('.new-question-fields');
            
            const flowData = {
                answer_id: answerSelect.value,
                next_question_id: nextQuestionSelect.value
            };
            
            if (nextQuestionSelect.value === 'new') {
                flowData.new_question = newQuestionFields.querySelector('input').value;
                flowData.new_answer = newQuestionFields.querySelector('textarea').value;
            }
            
            flows.push(flowData);
        });
        
        // Here you can send the flows data to your backend
        console.log('Flows to save:', flows);
        
        // You can make an AJAX request to save flows
        fetch('{{ route("question.flows.store") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                question_id: document.querySelector('input[name="question"]').value ? 'new' : null,
                flows: flows
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Flows saved successfully!');
                closeFlowSection();
            } else {
                alert('Error saving flows: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error saving flows');
        });
    });

    // Initialize listeners
    function initializeFlowListeners() {
        addNextQuestionListeners();
        
        // Add remove button listeners to existing remove buttons
        document.querySelectorAll('.remove-flow-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                btn.closest('.flow-form').remove();
                renumberFlows();
            });
        });
    }

    // Watch for answer changes in main form
    const answerTextarea = document.querySelector('textarea[name="answer"]');
    if (answerTextarea) {
        answerTextarea.addEventListener('input', loadAnswersIntoSelects);
    }

    initializeFlowListeners();
});

// Function to add flow data to main form submission
document.getElementById('mainQuestionForm').addEventListener('submit', function(e) {
    const flowSection = document.getElementById('flowSection');
    if (flowSection.style.display === 'block') {
        // If flow section is open, collect flow data
        const flows = [];
        const flowForms = document.querySelectorAll('.flow-form');
        
        flowForms.forEach((form, index) => {
            const answerSelect = form.querySelector('.answer-select');
            const nextQuestionSelect = form.querySelector('.next-question-select');
            const newQuestionFields = form.querySelector('.new-question-fields');
            
            const flowData = {
                answer_text: answerSelect.options[answerSelect.selectedIndex]?.text,
                next_question_id: nextQuestionSelect.value
            };
            
            if (nextQuestionSelect.value === 'new') {
                flowData.new_question = newQuestionFields.querySelector('input').value;
                flowData.new_answer = newQuestionFields.querySelector('textarea').value;
            }
            
            flows.push(flowData);
        });
        
        // Add flows to form data
        const flowsInput = document.createElement('input');
        flowsInput.type = 'hidden';
        flowsInput.name = 'flows';
        flowsInput.value = JSON.stringify(flows);
        this.appendChild(flowsInput);
    }
});
</script>

<style>
.card {
    transition: box-shadow 0.3s ease;
}

.card:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
}

.form-control:focus, .form-select:focus {
    border-color: #86b7fe;
    box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.15);
}

.btn-primary {
    padding: 0.5rem 1.5rem;
}

#flowSection {
    animation: slideDown 0.3s ease-out;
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

.flow-form {
    transition: all 0.3s ease;
    border-left: 4px solid #0d6efd;
}

.flow-form:hover {
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.remove-flow-btn {
    transition: all 0.2s ease;
}

.remove-flow-btn:hover {
    transform: scale(1.05);
}

.bg-light {
    background-color: #f8f9fa !important;
}
</style>

@endsection