<?php
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (!preg_match('/^fluentera_(check|restore)_[0-9a-f]{16}$/D',config('database.connections.pgsql.database'))) exit(2);
if ($argv[1]==='seed') {
    $user=User::create(['email'=>'restore@example.test','password'=>bin2hex(random_bytes(24))]);
    $user->forceFill(['profile'=>['goal'=>'Explain the synthetic timetable']])->save();
} else {
    $user=User::where('email','restore@example.test')->sole();
    if ($user->settings()['goal']!=='Explain the synthetic timetable')exit(1);
    echo "PASS restored and decrypted synthetic learner profile\n";
}
