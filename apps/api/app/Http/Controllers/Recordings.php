<?php

namespace App\Http\Controllers;

use App\Models\Recording;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Process\Process;

final class Recordings
{
    public function intent(Request $r)
    {
        $v = $r->validate(['request_id' => 'required|uuid']);

        return DB::transaction(function () use ($r, $v) {
            $user = User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->settings()['microphone'], 403, 'Recording permission is required.');
            $rows = Recording::where('user_id', $user->id);
            $rec = (clone $rows)->where('request_id', $v['request_id'])->first();
            if (! $rec) {
                abort_if((clone $rows)->count() >= 250 || (clone $rows)->where('created_at', '>', now()->subDay())->count() >= 40, 429, 'Recording allowance reached.');
                $rec = Recording::create(['user_id' => $user->id, 'request_id' => $v['request_id'], 'expires_at' => now()->addMinutes(10)]);
            }

            return ['id' => $rec->id, 'upload' => URL::temporarySignedRoute('upload', now()->addMinutes(5), ['id' => $rec->id], absolute: false)];
        });
    }

    public function upload(Request $r, string $id)
    {
        abort_unless($r->user()->settings()['microphone'], 403);
        Recording::where('user_id', $r->user()->id)->findOrFail($id, ['id']);
        $r->validate(['audio' => 'required|file|max:3072']);
        $file = $r->file('audio');
        $media = $file->getRealPath();
        $probe = new Process(['ffprobe', '-v', 'quiet', '-protocol_whitelist', 'file', '-format_whitelist', 'mov', '-show_entries', 'stream=codec_name,codec_type:format=duration', '-of', 'json', $media]);
        $probe->setTimeout(6);
        $probe->run();
        $info = json_decode($probe->getOutput(), true);
        $streams = $info['streams'] ?? [];
        $seconds = (float) ($info['format']['duration'] ?? 0);
        abort_unless($probe->isSuccessful() && count($streams) === 1 && $streams[0]['codec_name'] === 'aac' && $streams[0]['codec_type'] === 'audio' && $seconds > 0 && $seconds <= 91, 422, 'Use an AAC recording of up to 90 seconds.');

        return DB::transaction(function () use ($r, $id, $file, $seconds) {
            $user = User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->settings()['microphone'], 403);
            $rec = Recording::where('user_id', $user->id)->lockForUpdate()->findOrFail($id);
            abort_if($rec->expires_at?->isPast(), 410, 'Recording expired.');
            $bytes = $file->get();
            $hash = hash('sha256', $bytes);
            if ($rec->fingerprint) {
                abort_unless(hash_equals($rec->fingerprint, $hash), 409, 'The recording has already been uploaded.');
            } else {
                $rec->forceFill(['audio' => base64_encode($bytes), 'fingerprint' => $hash, 'seconds' => $seconds, 'expires_at' => $user->settings()['save_audio'] ? null : now()->addDays(30)])->save();
            }

            return ['id' => $rec->id, 'seconds' => $rec->seconds];
        });
    }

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
