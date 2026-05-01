<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class GeminiQuestionController extends Controller
{
    public function generate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'room_id' => 'required|exists:rooms,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        $room = Room::findOrFail($request->input('room_id'));
        
        // Optionally, you can allow passing custom source_text and game_mode
        if ($request->has('source_text')) {
            $room->source_text = $request->input('source_text');
        }
        if ($request->has('game_mode')) {
            $room->game_mode = $request->input('game_mode');
        }

        $service = new GeminiService();
        $service->generateQuestions($room);

        return response()->json(['message' => 'Questions generated successfully.']);
    }
}
