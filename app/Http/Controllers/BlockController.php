<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
class BlockController extends Controller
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
    public function block(Request $request)
    {
        $request->validate([
            'blocked_id' => 'required|exists:users,id',
        ]);

        $blockerId = Auth::id();
        $blockedId = $request->blocked_id;

        if ($blockerId == $blockedId) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => 'You cannot block yourself.'
            ], 400);
        }

        $exists = UserBlock::where('blocker_id', $blockerId)->where('blocked_id', $blockedId)->exists();
        if ($exists) {
            return response()->json(['message' => 'User already blocked.'], 409);
        }

        UserBlock::create([
            'blocker_id' => $blockerId,
            'blocked_id' => $blockedId,
        ]);

        return response()->json([
            'status' => True,
            'code' => 200,
            'message' => 'User blocked successfully.'
        ], 200);
    }

    public function unblock(Request $request)
    {
        $request->validate([
            'blocked_id' => 'required|exists:users,id',
        ]);

        $block = UserBlock::where('blocker_id', Auth::id())
            ->where('blocked_id', $request->blocked_id)
            ->first();

        if (!$block) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Block not found.'
            ], 404);
        }

        $block->delete();

        return response()->json([
            'status' => True,
            'code' => 200,
            'message' => 'User unblocked successfully.'
        ], 200);
    }

    public function blockedList()
    {
        $blocked = UserBlock::where('blocker_id', Auth::id())
            ->with('blocked:id,first_name,last_name,email,name')
            ->get();

        if ($blocked->isNotEmpty()) {
            $datares = [];

            foreach ($blocked as $block) {
                $datares[] = [
                    'id' => $block->blocked->id,
                    'name' => $block->blocked->name ?: $block->blocked->first_name . ' ' . $block->blocked->last_name,
                    'email' => $block->blocked->email,
                    'blocked_at' => $block->created_at->toDateTimeString(),
                ];
            }

            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'Blocked Data Fetchd Succesfully',
                'data' => self::encryptdata($datares),
            ];

            return response()->json($data);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'No blocked users found',
                'data' => self::encryptdata([]),
            ]);
        }
    }
}
