<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('cms:admin {email} {--role=admin : admin or editor}', function () {
    $email = $this->argument('email');
    $password = $this->secret('Choose a password (at least 12 characters)');
    $validation = Validator::make(
        ['email' => $email, 'password' => $password, 'role' => $this->option('role')],
        ['email' => 'required|email|max:255|unique:users,email', 'password' => 'required|string|min:12|max:72', 'role' => 'required|in:'.implode(',', User::ROLES)],
    );

    if ($validation->fails()) {
        $this->error($validation->errors()->first());

        return 1;
    }

    $user = new User(['name' => 'CMS '.ucfirst($this->option('role')), 'email' => $email, 'password' => $password]);
    $user->role = $this->option('role');
    $user->save();
    $this->info(ucfirst($user->role).' account created.');

    return 0;
})->purpose('Create a CMS admin account');

Artisan::command('cms:password {email}', function () {
    $user = User::where('email', $this->argument('email'))->first();
    if (! $user) {
        $this->error('No admin account uses that email.');

        return 1;
    }
    $password = $this->secret('New password (at least 12 characters)');
    $validation = Validator::make(['password' => $password], ['password' => 'required|string|min:12|max:72']);
    if ($validation->fails()) {
        $this->error($validation->errors()->first());

        return 1;
    }

    $user->forceFill(['password' => $password, 'remember_token' => null])->save();
    // Sign the account out everywhere so a leaked session stops working.
    $user->endSessions();
    $this->info('Password changed and existing sessions signed out.');

    return 0;
})->purpose('Reset a CMS admin password');

Artisan::command('cms:admins', function () {
    $this->table(['Email', 'Name', 'Role', '2FA', 'Created'], User::orderBy('email')->get()->map(fn ($u) => [$u->email, $u->name, $u->role, $u->hasTwoFactor() ? 'on' : 'off', $u->created_at?->toDateString()]));
})->purpose('List CMS admin accounts');

Artisan::command('cms:remove-admin {email}', function () {
    $user = User::where('email', $this->argument('email'))->first();
    if (! $user) {
        $this->error('No admin account uses that email.');

        return 1;
    }
    if ($user->isAdmin() && User::where('role', 'admin')->count() === 1) {
        $this->error('This is the last admin account; create another one first.');

        return 1;
    }
    if (! $this->confirm("Remove {$user->email}?")) {
        return 1;
    }
    $user->endSessions();
    $user->delete();
    $this->info('Admin account removed.');

    return 0;
})->purpose('Remove a CMS admin account');

Artisan::command('cms:reset-2fa {email}', function () {
    $user = User::where('email', $this->argument('email'))->first();
    if (! $user) {
        $this->error('No account uses that email.');

        return 1;
    }
    \App\Support\TwoFactor::reset($user);
    $user->endSessions();
    $this->info('Two-step sign-in is off for this account. Set it up again under Account security.');

    return 0;
})->purpose('Turn off 2FA for someone who lost their phone and recovery codes');

Artisan::command('cms:backup', function () {
    $db = config('database.connections.'.config('database.default'));
    if (($db['driver'] ?? '') !== 'pgsql') {
        $this->error('cms:backup supports PostgreSQL only.');

        return 1;
    }
    $dir = storage_path('app/private/backups');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($dir);
    $file = $dir.'/agverse-'.now()->format('Y-m-d-His').'.dump';
    $result = \Illuminate\Support\Facades\Process::timeout(600)->env(['PGPASSWORD' => (string) $db['password']])->run([
        config('cms.pg_dump'), '--format=custom', '--host='.$db['host'], '--port='.$db['port'], '--username='.$db['username'], '--no-password', '--file='.$file, $db['database'],
    ]);
    if ($result->failed()) {
        @unlink($file);
        $this->error('Backup failed: '.trim($result->errorOutput()));

        return 1;
    }
    // Only this command's own files are pruned.
    collect(glob($dir.'/agverse-*.dump'))->sortDesc()->slice(max(1, config('cms.backup_keep')))->each(fn ($old) => unlink($old));
    $this->info('Saved '.$file.' ('.number_format(filesize($file) / 1024).' KB)');

    return 0;
})->purpose('Back up the PostgreSQL database');

\Illuminate\Support\Facades\Schedule::command('cms:backup')->dailyAt('02:00');
