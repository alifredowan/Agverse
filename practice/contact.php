<?php
// Local Postman lesson only. Each request gets a fresh, in-memory database.
if (PHP_SAPI !== 'cli-server' || $_SERVER['SERVER_NAME'] !== '127.0.0.1'
    || $_SERVER['REMOTE_ADDR'] !== '127.0.0.1'
    || parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) !== '/api/contact') {
    http_response_code(404);
    exit;
}
chdir(dirname(__DIR__).'/backend');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();
config([
    'app.debug' => false,
    'database.default' => 'sqlite',
    'database.leads_connection' => 'sqlite',
    'database.connections.sqlite.url' => null,
    'database.connections.sqlite.database' => ':memory:',
    'cache.default' => 'array',
    'session.driver' => 'array',
]);
Illuminate\Support\Facades\DB::purge('sqlite');
(require 'database/migrations/2026_11_26_000001_create_contact_submissions_table.php')->up();
$request = Illuminate\Http\Request::capture();
$response = $kernel->handle($request);
$response->headers->set('X-Practice-Rows', (string) App\Models\ContactSubmission::count());
$response->send();
$kernel->terminate($request, $response);
