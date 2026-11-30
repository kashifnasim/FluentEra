<?php

namespace App\Http\Controllers;

use App\Models\Recording;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

final class Account
{
    private function credentials(Request $r): array
    {
        $data = $r->validate(['email' => 'required|email|max:254', 'password' => 'required|string|min:12|max:72']);
        $data['email'] = strtolower($data['email']);
        abort_if(strlen($data['password']) > 72, 422, 'Use a passphrase up to 72 bytes.');

        return $data;
    }

    public function register(Request $r)
    {
        $data = $this->credentials($r);
        $r->validate(['adult' => 'accepted']);
        $code = DB::transaction(function () use ($data) {
            $pending = User::firstOrCreate(['email' => $data['email']], ['password' => $data['password']]);
            $user = User::whereKey($pending->id)->lockForUpdate()->firstOrFail();
            if ($user->email_verified_at) {
                return null;
            }
            if (! Hash::check($data['password'], $user->password)) {
                if ($user->verification_expires_at?->isFuture()) {
                    return null;
                }
                $user->password = $data['password'];
            }
            $code = (string) random_int(100000, 999999);
            $user->verification_hash = Hash::make($code);
            $user->verification_expires_at = now()->addMinutes(10);
            $user->save();

            return $code;
        }, 3);
        if ($code !== null) {
            Mail::raw("Your FluentEra verification code is $code. It expires in ten minutes.", fn ($m) => $m->to($data['email'])->subject('Verify your FluentEra email'));
        }

        return response()->json(['message' => 'Check your verification inbox, or sign in if already verified.'], 202);
    }

    public function login(Request $r)
    {
        $r->validate(['code' => 'nullable|digits:6']);
        $data = $this->credentials($r);

        return DB::transaction(function () use ($data, $r) {
            $user = User::where('email', $data['email'])->lockForUpdate()->first();
            abort_unless($user && Hash::check($data['password'], $user->password), 401, 'Check your email and passphrase.');
            if (! $user->email_verified_at) {
                abort_unless($user->verification_hash && $user->verification_expires_at?->isFuture() && Hash::check((string) $r->input('code'), $user->verification_hash), 403, 'Enter the current email verification code.');
                $user->forceFill(['email_verified_at' => now(), 'verification_hash' => null, 'verification_expires_at' => null])->save();
            }

            return ['token' => $user->createToken('ios', ['*'], now()->addDays(30))->plainTextToken, 'profile' => $user->settings()];
        });
    }

    public function profile(Request $r)
    {
        return $r->user()->settings();
    }

    public function update(Request $r)
    {
        $data = $r->validate(['goal' => 'required|string|max:160', 'interests' => 'nullable|string|max:160', 'timezone' => 'required|timezone:all', 'minutes' => ['required', 'integer', Rule::in([15, 20, 30])], 'target' => 'required|in:A1,A2,B1,B2,C1,C2', 'adult' => 'accepted', 'microphone' => 'required|boolean', 'ai' => 'required|boolean', 'save_audio' => 'required|boolean']);
        $r->validate(['external_ai' => 'sometimes|boolean']);
        $data['external_ai'] = config('learning.provider') === 'openai' && $data['ai'] && $r->boolean('external_ai');
        $data['consent_version'] = $data['external_ai'] ? 'openai-text-1' : 'privacy-1';
        $data['consented_at'] = now()->toISOString();
        DB::transaction(function () use ($r, $data) {
            $user = User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            if ($user->settings()['save_audio'] && ! $data['save_audio']) {
                foreach (Recording::where('user_id', $user->id)->whereNull('expires_at')->lazyById() as $rec) {
                    $rec->update(['expires_at' => $rec->created_at->copy()->addDays(30)]);
                }
            }
            $user->forceFill(['profile' => $data])->save();
        });
        $r->user()->refresh();

        return $r->user()->settings();
    }

    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
