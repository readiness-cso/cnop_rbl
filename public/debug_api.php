<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

use App\Http\Controllers\DashboardController;
use Illuminate\Http\Request;

$controller = new DashboardController();
$request = Request::create('/api/dashboard/data', 'GET', ['sheet' => 'NL']);

try {
    $response = $controller->getData($request);
    $content = $response->getContent();
    $data = json_decode($content, true);
    
    echo "Response Status: " . $response->getStatusCode() . "\n";
    echo "Data Count: " . count($data) . "\n";
    if (count($data) > 0) {
        echo "First Item Keys: " . implode(', ', array_keys($data[0])) . "\n";
    } else {
        echo "Data is empty.\n";
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
