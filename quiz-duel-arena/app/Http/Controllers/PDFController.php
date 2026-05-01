<?php

namespace App\Http\Controllers;

use App\Events\RoomUpdated;
use App\Models\Room;
use App\Services\GeminiService;
use App\Services\PDFService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PDFController extends Controller
{
    public function upload(Request $request, string $roomCode): RedirectResponse
    {
        if (empty($request->allFiles())) {
            return redirect()->route('room.show', $roomCode)
                ->withErrors(['pdf' => 'The file upload failed. Your PDF may exceed the server upload limit ('.ini_get('upload_max_filesize').'). Try a smaller file.']);
        }

        $request->validate([
            'pdf' => 'required|file|mimes:pdf|max:20480',
            'game_mode' => 'required|in:multiple_choice,identification',
        ]);

        $room = Room::where('code', $roomCode)->firstOrFail();
        $user = Auth::user();

        if ($room->host_id !== $user->id) {
            abort(403, 'Only the host can upload the PDF.');
        }

        $pdfPath = $request->file('pdf')->store('pdfs');
        $room->pdf_path = $pdfPath;
        $room->game_mode = $request->game_mode;
        $pdfText = app(PDFService::class)->extractText($pdfPath);
        $room->source_text = $pdfText;
        $room->player_one_ready = false;
        $room->player_two_ready = false;
        $room->status = 'waiting';
        $room->save();

        $room->questions()->delete();
        app(GeminiService::class)->generateQuestions($room);
        RoomUpdated::dispatch($room->fresh(), 'questions_generated');

        return redirect()->route('room.show', $room->code)->with('status', 'PDF uploaded and questions generated!');
    }
}
