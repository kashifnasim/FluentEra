<?php

// Only for an ephemeral simulator run, outside the API document root.
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('testing') || config('database.default') !== 'sqlite' || basename(config('database.connections.sqlite.database')) !== 'simulator.sqlite') {
    exit(2);
}
$user = User::create(['email' => 'simulator@example.test', 'password' => getenv('SIMULATOR_PASSPHRASE')]);
$user->forceFill(['email_verified_at' => now(), 'profile' => ['goal' => 'Improve my writing at work', 'adult' => true, 'ai' => true, 'microphone' => false, 'consent_version' => 'privacy-1']])->save();
