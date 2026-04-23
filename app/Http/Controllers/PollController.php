<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Http\Request;
use App\Models\Poll;
use App\Models\PollOption;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\PollFavourite;
use App\Models\User;
use App\Models\PollVote;
use App\Models\PostReport;
use App\Traits\NotificationTrait;
use App\Exports\PollExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class PollController extends Controller
{
    use NotificationTrait;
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

    public function createPoll(Request $request)
    {
        $id = $request->input('id');
        // Fix: Handle ["A, asd, ds, asd"] input
        if ($request->has('options') && is_array($request->options)) {
            if (count($request->options) === 1 && is_string($request->options[0]) && str_contains($request->options[0], ',')) {
                $cleanedOptions = array_filter(array_map('trim', explode(',', $request->options[0])));
                $request->merge(['options' => $cleanedOptions]);
            }
        }

        // dd($request->input('options'));
        $validator = Validator::make($request->all(), [
            'id' => 'nullable|exists:polls,id',
            'title' => 'required|string|max:255',
            'question' => 'required|string|max:255',
            'options' => 'required|array|min:2',
            'options.*' => 'required|string',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'error' => $validator->errors()->first(),
            ], 422);
        }

        $user = Auth::user();

        $pollData = [
            'user_id' => $user->id,
            'title' => $request->title,
            'question' => $request->question,
            'neighborhood_id' => $user->neighborhood_id,
            'start_date' => Carbon::parse($request->start_date),
            'end_date' => Carbon::parse($request->end_date),
        ];

        if ($id) {
            $poll = Poll::find($id);

            if (!$poll) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => 'Poll not found',
                ], 404);
            }

            if ($poll->user_id !== $user->id) {
                return response()->json([
                    'status' => false,
                    'code' => 403,
                    'error' => 'Unauthorized access',
                ], 403);
            }

            $poll->update($pollData);
            PollOption::where('poll_id', $poll->id)->delete();
            $msg = 'Poll Updated Successfully';
        } else {
            $poll = Poll::create($pollData);
            $this->createAreaBasedNotifications($poll, 'Poll created in $neighborhood');
            $msg = 'Poll Created Successfully';
        }

        foreach ($request->options as $option) {
            PollOption::create([
                'poll_id' => $poll->id,
                'option_text' => $option,
            ]);
        }

        // 🛡️ SUCCESS: Encrypted data return
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => $msg

        ]);
    }

    public function updatePoll(Request $request, $id)
    {
        $user = Auth::user();

        $poll = Poll::with('options')->where('id', $id)->where('user_id', $user->id)->first();

        if (!$poll) {
            return response()->json([
                'success' => false,
                'code' => 404,
                'message' => 'Poll not found or unauthorized',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'nullable|string|max:255',
            'question' => 'nullable|string|max:255',
            'options' => 'nullable|array|min:2',
            'options.*' => 'required|string|max:255',
            'start_date' => 'nullable|date|after_or_equal:today',
            'end_date' => 'nullable|date|after:start_date',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        if ($request->has('title')) {
            $poll->title = $request->title;
        }

        if ($request->has('question')) {
            $poll->question = $request->question;
        }

        if ($request->has('start_date')) {
            $poll->start_date = Carbon::parse($request->start_date);
        }

        if ($request->has('end_date')) {
            $poll->end_date = Carbon::parse($request->end_date);
        }

        $poll->save();

        // Update options if provided
        if ($request->has('options')) {
            $poll->options()->delete();

            foreach ($request->options as $option) {
                PollOption::create([
                    'poll_id' => $poll->id,
                    'option_text' => $option,
                ]);
            }
        }
        return response()->json([
            'success' => true,
            'code' => 200,
            'message' => 'Poll updated successfully',
        ]);
    }

    public function deletePoll(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'poll_id' => 'required|integer|exists:polls,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation Error',
                'error' => $validator->errors()->first(),
            ], 422);
        }

        $user = Auth::user();

        $poll = Poll::where('id', $request->poll_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$poll) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Poll not found or you do not have permission to delete it',
            ], 404);
        }

        // Delete related data first
        $poll->options()->delete();
        $poll->votes()->delete();

        // Delete poll itself
        $poll->delete();

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Poll deleted successfully',
        ], 200);
    }


    public function PollFavouriteAdd(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'poll_id' => 'required|exists:polls,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();
        $poll_id = $request->input('poll_id');
        $user_id = $user->id;

        // Prevent duplicate favourite
        $exists = PollFavourite::where('poll_id', $poll_id)->where('user_id', $user_id)->first();
        if ($exists) {
            return response()->json([
                'status' => false,
                'code' => 409,
                'message' => 'Poll already added to favourites',
            ], 409);
        }

        $store = PollFavourite::create([
            'poll_id' => $poll_id,
            'user_id' => $user_id,
        ]);

        if ($store) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => "Poll Favourite Stored Successfully",
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => "Failed to store poll favourite due to server error",
            ], 500);
        }
    }

    public function PollFavouriteRemove(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'poll_id' => 'required|exists:polls,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();
        $poll_id = $request->input('poll_id');
        $user_id = $user->id;

        $pollfav = PollFavourite::where('poll_id', $poll_id)
            ->where('user_id', $user_id)
            ->first();

        if ($pollfav) {
            $pollfav->delete();
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => "Poll Favourite Removed Successfully",
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => "This poll is not in your favourites",
            ], 404);
        }
    }

    public function PollFavouriteToggele(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'poll_id' => 'required|exists:polls,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();
        $poll_id = $request->input('poll_id');
        $user_id = $user->id;

        // Prevent duplicate favourite
        $exists = PollFavourite::where('poll_id', $poll_id)->where('user_id', $user_id)->first();
        if ($exists) {

            $exists->delete();
            return response()->json([
                'status' => true,
                'code' => 200,
                'poll_auth_fav' => false,
                'message' => 'Poll removed from favourites',
            ], 200);
        } else {
            $store = PollFavourite::create([
                'poll_id' => $poll_id,
                'user_id' => $user_id,
            ]);
            return response()->json([
                'status' => true,
                'code' => 200,
                'poll_auth_fav' => true,
                'message' => "Poll Favourite Stored Successfully",
            ], 200);
        }
    }

    public function PollFavouriteFetch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'poll_id' => 'required|exists:polls,id',
        ]);

        $host = request()->getSchemeAndHttpHost();

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $poll_id = $request->input('poll_id');

        $favs = PollFavourite::where('poll_id', $poll_id)
            ->with('user') // assuming PollFavourite model has user() relation
            ->get();

        $datas = [];
        foreach ($favs as $fav) {
            $datas[] = [ // Use [] to collect multiple favourites, not overwrite
                'Favourite' => [
                    "id" => $fav->id,
                    "poll_id" => $fav->poll_id,
                    "user_id" => $fav->user_id,
                    'created_at' => datetime_to_elapsed($fav->created_at),
                    'updated_at' => datetime_to_elapsed($fav->updated_at),
                ],
                'user' => [
                    'user_id' => $fav->user->id,
                    'full_name' => $fav->user->name ?: $fav->user->first_name . ' ' . $fav->user->last_name,
                    'userpic' => $fav->user->userpic ? $host . '/storage/' . ltrim($fav->user->userpic, '/') : null,
                    'neighborhood_name' => optional($fav->user->neighborhood)->name,
                ],
            ];
        }

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $datas
        ];

        $enc_data = self::encryptdata($response);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $enc_data
        ], 200);
    }

    public function vote(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'poll_id' => 'required|exists:polls,id',
            'option_id' => 'required|exists:poll_options,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 422);
        }

        $user = Auth::user();

        $existingVote = PollVote::where('poll_id', $request->poll_id)
            ->where('user_id', $user->id)->first();

        if ($existingVote) {
            return response()->json([
                'status' => false,
                'code' => 409,
                'message' => 'You have already voted on this poll.',
            ], 409);
        }

        $vote = PollVote::create([
            'poll_id' => $request->poll_id,
            'option_id' => $request->option_id,
            'user_id' => $user->id,
        ]);
        $this->createAreaBasedNotifications($vote, 'Polls');

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Vote recorded successfully.',
        ], 200);
    }

    // 2. Fetch All Polls (List View)
    public function listPolls(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'type' => 'required|in:user,neighbourhood,other',
            'neighbr_id' => 'nullable',
            'other_user_id' => 'nullable'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Auth::user();
        $type = $request->input('type');
        $perPage = 20;
        $page = $request->get('page', 1);
        $other_user_id = $request->input('other_user_id');
        if ($type === 'user') {
            $query = Poll::where('user_id', $user->id);
        } elseif ($type === 'other') {
            $o_exists = User::find($other_user_id);
            if (!$o_exists) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => 'User Not Exist',
                ], 404);
            }
            $query = Poll::where('user_id', $other_user_id);
        } elseif ($type === 'neighbourhood') {
            $neighbrId = $request->input('neighbr_id');

            if (!empty($neighbrId)) {
                // Only the requested neighbourhood
                $n_ids = [$neighbrId];
            } else {
                // User's own and nearby neighbourhoods
                $n_ids = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();
                $n_ids[] = $user->neighborhood_id;
            }

            // Get reported poll IDs
            $reportedPollIds = PostReport::where('admin_status', 1)
                ->whereNotNull('poll_id')
                ->pluck('poll_id')
                ->toArray();

            // Build query
            $query = Poll::whereIn('neighborhood_id', $n_ids)
                ->whereNotIn('id', $reportedPollIds);
        }

        // Final result with pagination
        $polls = $query->orderBy('id', 'desc')->paginate($perPage, ['*'], 'page', $page);

        $polls = $query->with(['options', 'votes'])->latest()->paginate($perPage, ['*'], 'page', $page);

        $data = $polls->map(function ($poll) use ($user) {
            $creator = $poll->user;
            $host = request()->getSchemeAndHttpHost();
            $today = now()->toDateString();
            $start = Carbon::parse($poll->start_date)->toDateString();
            $end = Carbon::parse($poll->end_date)->toDateString();

            // Running conditions WITHOUT time
            if ($today < $start) {
                $pollStatus = 'upcoming';
                $isRunning = false;
            } elseif ($today > $end) {
                $pollStatus = 'ended';
                $isRunning = false;
            } else {
                // today == start or today == end or today between → RUNNING
                $pollStatus = 'running';
                $isRunning = true;
            }
            return [
                'id' => $poll->id,
                'question' => $poll->question,
                'has_voted' => $poll->votes()->where('user_id', $user->id)->exists(),
               'start_date' => Carbon::parse($poll->start_date)->format('d-m-Y'),
                'end_date' => Carbon::parse($poll->end_date)->format('d-m-Y'),
                // 'options' => $poll->options->map(function ($option) {
                //     return [
                //         'id' => $option->id,
                //         'option' => $option->option_text,
                //         'votes_count' => $option->votes()->count(),
                //     ];
                // }),

                'total_votes' => $poll->votes()->count(),

                'is_running' => $isRunning,
                'poll_status' => $pollStatus,
                'name' => $creator ? $creator->name ?: $creator->first_name . ' ' . $creator->last_name : null,
                'is_favourite' => $poll->favourites()->where('user_id', $user->id)->exists(),
                'neighborhood' => $poll->neighborhood->name ?? null,
                'created_at' => datetime_to_elapsed($poll->created_at),
                'user_id' => $creator->id ?? null,
                'userpic' => $creator && $creator->userpic ? $host . '/storage/' . ltrim($creator->userpic, '/') : null,

            ];
        });

        $data = [
            'status' => true,
            'code' => 200,
            'message' => 'Poll list fetched successfully.',

            'data' => [
                'poll_count' => $polls->total(),
                'current_page' => $polls->currentPage(),
                'last_page' => $polls->lastPage(),
                'per_page' => $polls->perPage(),
                'total' => $polls->total(),
                'verified_status' => $user->verified,
                'polls' => $data,
            ],
        ];

        $data =  self::encryptdata($data);
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Poll list fetched successfully.',
            'data' => $data,
        ]);
    }


    // 3. Fetch Single Poll Detail
    public function showPoll(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'poll_id' => 'required|exists:polls,id',
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 422);
        }

        $id = $request->input('poll_id');

        $user = Auth::user();
        $poll = Poll::with(['options.votes', 'user'])->find($id);

        if (!$poll) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Poll not found.',
            ], 404);
        }

        $host = request()->getSchemeAndHttpHost();

        $totalVotes = $poll->votes()->count();
        $userVote = $poll->votes()->where('user_id', $user->id)->first();

        $formattedOptions = $poll->options->map(function ($option) use ($totalVotes) {
            $votesCount = $option->votes->count();
            $percentage = $totalVotes > 0 ? round(($votesCount / $totalVotes) * 100) : 0;

            return [
                'id' => $option->id,
                'option' => $option->option_text,
                'percentage' => (string) $percentage,
                'user_count' => $votesCount,
            ];
        });

        // status 1 means active

        $otherVotesExist = $poll->votes()
            ->where('user_id', '!=', $user->id)
            ->exists();

        $today = now()->toDateString();
        $start = Carbon::parse($poll->start_date)->toDateString();
        $end = Carbon::parse($poll->end_date)->toDateString();

        // Running conditions WITHOUT time
        if ($today < $start) {
            $pollStatus = 'upcoming';
            $isRunning = false;
        } elseif ($today > $end) {
            $pollStatus = 'ended';
            $isRunning = false;
        } else {
            // today == start or today == end or today between → RUNNING
            $pollStatus = 'running';
            $isRunning = true;
        }


        //         $now = now();
        //  $poll_running_status = now()->between($poll->start_date, $poll->end_date) ? true : false;
        //         if ($now->lt($poll->start_date)) {
        //             $pollStatus = 'upcoming';
        //         } elseif ($now->gt($poll->end_date)) {
        //             $pollStatus = 'ended';
        //         } else {
        //             $pollStatus = 'running';
        //         }
        $data = [
            'p_id' => $poll->id,
            'title' => $poll->question,
            'neighborhood' => $poll->neighborhood->name ?? null,
            'poll_ques' => $poll->question,
            'start_date' => $poll->start_date ? $poll->start_date->format('d M, Y') : null,
            'end_date' => $poll->end_date ? $poll->end_date->format('d M, Y') : null,
            'created_by' => $poll->user ? $poll->user->name ?: $poll->user->first_name . ' ' . $poll->user->last_name : null,
            'created_date' => $poll->created_at ? $poll->created_at->format('d F h:i A') : null,

            // ✅ Updated: Only true if owner and no other votes
            'edit_poll_status' => ($poll->user_id == $user->id && !$otherVotesExist),

            'options' => $formattedOptions,
            'userid' => $poll->user_id,
            'total_vote' => $totalVotes,
            'owner_vote' => ($poll->user_id == $user->id && $userVote) ? true : false,

            // ✅ Updated: Boolean format
            'auth_voted' => $userVote ? true : false,

            // ✅ Updated: Boolean format
            'auth_favourite_status' => $poll->favourites()->where('user_id', $user->id)->exists(),

            'poll_running_status' => $isRunning,
            'poll_status' => $pollStatus,
            'userpic' => $poll->user && $poll->user->userpic ? $host . '/storage/' . ltrim($poll->user->userpic, '/') : null,
        ];


        $datas = self::encryptdata([
            'status' => true,
            'code' => 200,
            'message' => 'Poll details fetched successfully.',
            'verfied_msg' => 'User Verification is completed!',
            'data' => $data,
        ]);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Poll details fetched successfully.',
            'data' => $datas,
        ], 200);
    }

    // below are admin code
    public function adminPollList(Request $request)
    {
        $query = $request->input('query');


        $polls = Poll::with(['user', 'neighborhood', 'votes'])
            ->when($query, function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    // Question
                    $sub->where('question', 'LIKE', '%' . $query . '%')
                        // User Name
                        ->orWhereHas('user', function ($uq) use ($query) {
                            $uq->where('first_name', 'LIKE', '%' . $query . '%')
                                ->orWhere('last_name', 'LIKE', '%' . $query . '%');
                        })
                        // Neighborhood Name
                        ->orWhereHas('neighborhood', function ($nq) use ($query) {
                            $nq->where('name', 'LIKE', '%' . $query . '%');
                        });
                });

                // Status filter
                $q->orWhere(function ($sub) use ($query) {
                    if (stripos('upcoming', $query) !== false) {
                        $sub->where('start_date', '>', now());
                    } elseif (stripos('ended', $query) !== false) {
                        $sub->where('end_date', '<', now());
                    } elseif (stripos('running', $query) !== false) {
                        $sub->where('start_date', '<=', now())
                            ->where('end_date', '>=', now());
                    }
                });
            })
            ->orderBy('id', 'desc')
            ->paginate(20);

        if ($request->ajax()) {
            return view('admin.partials.poll-list-table', compact('polls'))->render();
        }

        return view('admin.poll.index', compact('polls'));
    }

    public function exportExcel()
    {
        $polls = Poll::with(['user', 'neighborhood', 'votes'])
            ->orderBy('id', 'desc')
            ->get();

        return Excel::download(new PollExport($polls), 'polls_list.xlsx');
    }

    public function exportPDF()
    {
        $polls = Poll::with(['user', 'neighborhood', 'votes'])
            ->orderBy('id', 'desc')
            ->get();

        $pdf = Pdf::loadView('admin.poll.pdf', compact('polls'))->setPaper('a4', 'landscape');
        return $pdf->download('poll_list.pdf');
    }


    public function adminPollView(Request $reuqest, $id)
    {
        $poll = Poll::with(['user', 'neighborhood', 'options', 'votes', 'favourites'])
            ->findOrFail($id);

        return view('admin.poll.view', compact('poll'));
    }

    public function adminPollDelete(Request $request, $id)
    {
        $poll = Poll::findOrFail($id);

        if (!$poll) {
            return redirect()->route('admin.poll.list')->with('error', 'Poll not found.');
        }

        // Delete related data first
        $poll->options()->delete();
        $poll->votes()->delete();
        $poll->favourites()->delete();

        // Delete poll itself
        $poll->delete();

        return redirect()->route('admin.poll.list')->with('success', 'Poll deleted successfully.');
    }
}
