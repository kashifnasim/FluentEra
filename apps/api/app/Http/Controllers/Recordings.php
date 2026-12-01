<?php

namespace App\Http\Controllers;

use App\Models\Recording;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

final class Recordings
{
    public function link(Request $r, string $id)
    {
        Recording::available($r->user()->id, $id);

        return ['url' => URL::temporarySignedRoute('playback', now()->addMinutes(2), ['id' => $id], absolute: false)];
    }

    public function playback(string $id)
    {
        $rec = Recording::whereNotNull('audio')->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->findOrFail($id);

        return response(base64_decode($rec->audio), 200, ['Content-Type' => 'audio/mp4', 'Cache-Control' => 'private, no-store']);
    }

    public function delete(Request $r, string $id)
    {
        Recording::where('user_id', $r->user()->id)->findOrFail($id)->delete();

        return response()->noContent();
    }
}
