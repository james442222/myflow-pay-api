<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Models\Client::where('email', 'admin@myflowpay.app')->first();
$token = $user->createToken('test-token')->plainTextToken;

$request = \Illuminate\Http\Request::create('/api/admin/overview', 'GET');
$request->headers->set('Authorization', 'Bearer '.$token);
$request->headers->set('Accept', 'application/json');

$response = $app->handle($request);
file_put_contents('last_test_output.json', json_encode(json_decode($response->getContent()), JSON_PRETTY_PRINT));
echo "Saved to last_test_output.json\n";
