<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$request = \Illuminate\Http\Request::create('/api/admin/overview', 'GET');
$user = \App\Models\Client::where('email', 'admin@myflowpay.app')->first();
$request->setUserResolver(function () use ($user) {
    return $user;
});

$controller = new \App\Http\Controllers\AdminController();
$response = $controller->overview($request);
echo "Response:\n";
echo $response->getContent() . "\n";
