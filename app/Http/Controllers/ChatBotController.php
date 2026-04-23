<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Answer;
use App\Models\Faq;
use App\Models\Question;
use App\Models\QuestionFlow;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\Paginator;

class ChatBotController extends Controller
{
    public static function encryptdata($data)
    {
        try {
            $encryptedData = Crypt::encrypt(json_encode($data));
            return $encryptedData;
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Encryption failed!'
            ], 500);
        }
    }

    /**
     * Get answers for a specific question (AJAX)
     */
    public function getAnswers($questionId)
    {
        try {
            $answers = Answer::where('question_id', $questionId)->get();

            return response()->json([
                'success' => true,
                'answers' => $answers
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching answers: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
 * Update question and answer via AJAX
 */
public function updateQuestion(Request $request, $id)
{
    try {
        $validator = Validator::make($request->all(), [
            'question' => 'required|string',
            'answer' => 'required|string',
            'is_start' => 'boolean',
            'is_end' => 'boolean'
        ]);

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 422);
            }
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Find the question
        $question = Question::findOrFail($id);
        
        // Update question
        $question->update([
            'question' => $request->question,
            'is_start' => $request->is_start ?? 0,
            'is_end' => $request->is_end ?? 0
        ]);

        // Update or create answer
        $answer = Answer::where('question_id', $id)->first();
        
        if ($answer) {
            $answer->update([
                'answer' => $request->answer
            ]);
        } else {
            Answer::create([
                'question_id' => $id,
                'answer' => $request->answer
            ]);
        }

        // Check if it's an AJAX request
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Question updated successfully',
                'redirect_url' => route('question.show', $question->id)
            ]);
        }

        // For non-AJAX requests - redirect to show page
        return redirect()->route('question.show', $question->id)
            ->with('success', 'Question updated successfully!');

    } catch (\Exception $e) {
        if ($request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating question: ' . $e->getMessage()
            ], 500);
        }
        
        return redirect()->back()
            ->with('error', 'Error updating question: ' . $e->getMessage())
            ->withInput();
    }
}
// Get questions list for dropdown
public function getQuestionsList()
{
    $questions = Question::select('id', 'question')->get();
    return response()->json($questions);
}

// Store flows for a question
public function storeFlows(Request $request)
{
    try {
        $flows = $request->flows;
        
        foreach ($flows as $flow) {
            $nextQuestionId = $flow['next_question_id'];
            
            // If creating new question
            if ($nextQuestionId === 'new' && isset($flow['new_question'])) {
                $newQuestion = Question::create([
                    'question' => $flow['new_question'],
                    'is_start' => 0,
                    'is_end' => 0
                ]);
                
                // Create answer for new question
                Answer::create([
                    'question_id' => $newQuestion->id,
                    'answer' => $flow['new_answer']
                ]);
                
                $nextQuestionId = $newQuestion->id;
            }
            
            // Store the flow (you need to have a flows table)
            // Flow::create([
            //     'question_id' => $request->question_id,
            //     'answer_text' => $flow['answer_text'],
            //     'next_question_id' => $nextQuestionId
            // ]);
        }
        
        return response()->json([
            'success' => true,
            'message' => 'Flows saved successfully'
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}

    /**
     * Get all questions for the flow view
     */
    public function getQuestionsFlow()
    {
        $questions = Question::with('answers.flows.nextQuestion')->get();

        if ($questions->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No questions found'
            ]);
        }

        $processedQuestions = [];
        foreach ($questions as $question) {
            $answersList = [];
            foreach ($question->answers as $answer) {
                $flowsList = [];
                foreach ($answer->flows as $flow) {
                    $flowsList[] = [
                        'id' => $flow->id,
                        'next_question_id' => $flow->next_question_id,
                        'next_question_text' => $flow->nextQuestion ? $flow->nextQuestion->question : null
                    ];
                }

                $answersList[] = [
                    'id' => $answer->id,
                    'answer' => $answer->answer,
                    'flows' => $flowsList
                ];
            }

            $processedQuestions[] = [
                'id' => $question->id,
                'question' => $question->question,
                'is_start' => $question->is_start,
                'is_end' => $question->is_end,
                'answers' => $answersList
            ];
        }

        return response()->json([
            'success' => true,
            'questions' => $processedQuestions
        ]);
    }

    // API endpoint for chat flow - FIXED VERSION
    public function chatFlow(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ques_id' => 'required|exists:questions,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => $validator->errors()->first()
            ]);
        }

        $q_id = $request->input('ques_id');

        // Get the current question
        $currentQuestion = Question::find($q_id);

        // Check if this is an end question
        if ($currentQuestion && $currentQuestion->is_end == 1) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'answer' => 'Thank you for your response! The conversation has ended.',
                'next_questions' => [],
                'is_end' => true
            ]);
        }

        // Get all answers for this question
        $answers = Answer::where('question_id', $q_id)->get();

        if ($answers->isEmpty()) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'answer' => 'No answers configured for this question.',
                'next_questions' => [],
                'is_end' => true
            ]);
        }

        // FIXED: Get flows for this question
        $flows = QuestionFlow::where('question_id', $q_id)
            ->with('nextQuestion')
            ->get()
            ->groupBy('answer_id');

        $allAnswers = [];

        foreach ($answers as $answer) {
            $next_questions = collect($flows[$answer->id] ?? [])
                ->map(function ($flow) {
                    return $flow->nextQuestion ? [
                        'id' => $flow->nextQuestion->id,
                        'question' => $flow->nextQuestion->question,
                        'is_start' => $flow->nextQuestion->is_start,
                        'is_end' => $flow->nextQuestion->is_end,
                    ] : null;
                })
                ->filter()              // null remove
                ->unique('id')          // duplicate remove
                ->values();

            $allAnswers[] = [
                'answer_id' => $answer->id,
                'answer' => $answer->answer,
                'next_questions' => $next_questions
            ];
        }

        // If only one answer, return it directly
        if (count($allAnswers) == 1) {
            $answer = $allAnswers[0];
            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'answer' => $answer['answer'],
                'answer_id' => $answer['answer_id'],
                'next_questions' => $answer['next_questions'],
                'is_end' => empty($answer['next_questions'])
            ];
        } else {
            // Multiple answers - return as options
            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'has_multiple_answers' => true,
                'answers' => $allAnswers,
                'is_end' => false
            ];
        }

        return response()->json($data);
    }

    // Get next question based on answer selection
    public function getNextQuestion(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'answer_id' => 'required|exists:answers,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ]);
        }

        $answer_id = $request->input('answer_id');

        // Get flow for this answer
        $flow = QuestionFlow::where('answer_id', $answer_id)->first();

        if ($flow && $flow->next_question_id) {
            $nextQuestion = Question::find($flow->next_question_id);

            // Get answers for next question
            $nextAnswers = Answer::where('question_id', $flow->next_question_id)->get();
            $answersList = [];

            foreach ($nextAnswers as $answer) {
                $answersList[] = [
                    'id' => $answer->id,
                    'answer' => $answer->answer
                ];
            }

            return response()->json([
                'success' => true,
                'next_question_id' => $flow->next_question_id,
                'next_question_text' => $nextQuestion ? $nextQuestion->question : null,
                'next_question_answers' => $answersList,
                'is_end' => $nextQuestion && $nextQuestion->is_end == 1
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No next question found for this answer'
        ]);
    }

    // Get start questions for the chat
    public function getStartQuestions()
    {
        $questions = Question::where('is_start', 1)
            ->where('is_end', 0)
            ->get();

        $data = [];
        foreach ($questions as $que) {
            $data[] = [
                'id' => $que->id,
                'question' => $que->question,
                'is_start' => $que->is_start,
                'is_end' => $que->is_end,
            ];
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $data,
        ]);
    }

    // Admin Index - Fixed version
    public function AdminIndex()
    {
        // Get all questions with their relationships
        $questions = Question::with(['answers', 'flows.nextQuestion'])->get();

        // Process data for the view
        $processedQuestions = [];
        foreach ($questions as $question) {
            $answersList = [];
            foreach ($question->answers as $answer) {
                $answersList[] = [
                    'id' => $answer->id,
                    'answer' => $answer->answer
                ];
            }

            $flowsList = [];
            foreach ($question->flows as $flow) {
                $flowsList[] = [
                    'id' => $flow->id,
                    'answer_id' => $flow->answer_id,
                    'next_question_id' => $flow->next_question_id,
                    'next_question_text' => $flow->nextQuestion ? $flow->nextQuestion->question : null
                ];
            }

            $processedQuestions[] = [
                'id' => $question->id,
                'question' => $question->question,
                'is_start' => $question->is_start,
                'is_end' => $question->is_end,
                'answers' => $answersList,
                'flows' => $flowsList
            ];
        }

        // Pass to view
        return view('admin.chat_bot.questions.question', compact('processedQuestions', 'questions'));
    }

    // public function showQuestion($id)
    // {
    //     $questions = Question::with('answers', 'flows.nextQuestion')->get();
    //     foreach($questions as $question){
    //         foreach($question->answers as $answer){
    //             $answers[] = $answer->answer;
    //             foreach($question->flows as $flow){
    //                 $next_questions_ids[] = $flow->next_question_id;
    //             }

    //             foreach($next_questions_ids as $q_id){
    //                 $n_Q = Question::find($q_id);
    //                 $nQs[] = $n_Q->question;
    //             }
    //         }
    //     }
    //     $serial = Answer::where('id', '<=', $id)->count();

    //     return view('admin.chat_bot.questions.show', compact('question', 'serial'));
    // }

    public function showQuestion($id)
{
    // Get ONLY clicked question with proper relations
    $question = Question::with([
        'answers',
        'flows.nextQuestion'
    ])->findOrFail($id);

    // ✅ Remove duplicate next questions from flows (backend fix)
    // $question->flows = $question->flows->unique('next_question_id');
    // dd($question->flows);

    // ✅ If you want ONLY 1 answer
    $question->answers = $question->answers->take(1);

    // ✅ Better serial (based on created order)
    $serial = Question::orderBy('id')->pluck('id')->search($id) + 1;

    return view('admin.chat_bot.questions.show', compact('question', 'serial'));
}

    public function getQuestionAnswers($id)
    {
        $question = Question::with('answers')->find($id);

        if (!$question) {
            return response()->json([
                'success' => false,
                'error' => 'Question not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'question' => $question,
            'answers' => $question->answers
        ]);
    }

    public function getAllQuestion(Request $request)
    {
        $questions = Question::paginate(10);

        return view('admin.chat_bot.questions.index', compact('questions'));
    }

    public function create()
    {
        return view('admin.chat_bot.questions.add');
    }
    public function store(Request $request)
    {
        $request->validate([
            'question' => 'required|string',
            'answer' => 'required|string'
        ]);

        try{
            Question::create([
                'question' => $request->question,
                'answer' => $request->answer
            ]);

            return redirect()->route('question.index')
                ->with('success', 'Add successfully');

        } catch(\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function questionDelete($id)
    {
        $question = Question::where('id', $id)->first();
        $question->delete();
        return back()->with('success', 'Deleted Successfully');
    }
}