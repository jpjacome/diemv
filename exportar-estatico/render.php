<?php
// php render.php <app dir> <path> <out file>: the page as the built site serves it (ignores a running `npm run dev`)
require $argv[1].'/vendor/autoload.php';
$app = require $argv[1].'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$request = Illuminate\Http\Request::create('http://diemv.test'.$argv[2], 'GET');
$app->instance('request', $request);
$kernel->bootstrap();
$app->make(Illuminate\Foundation\Vite::class)->useHotFile($argv[1].'/storage/framework/no-hot-file');
$response = $kernel->handle($request);
file_put_contents($argv[3], $response->getContent());
echo $response->getStatusCode()."\n";
