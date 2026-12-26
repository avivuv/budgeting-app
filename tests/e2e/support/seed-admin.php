<?php

use App\DTOs\Family\FamilyData;
use App\Models\User;
use App\Services\Family\FamilyService;
use Illuminate\Contracts\Console\Kernel;

// Only invoked by the E2E global setup, with its isolated database environment.
require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (config('database.connections.mysql.database') !== 'budgeting_app_e2e') {
    throw new RuntimeException('Admin fixtures require the isolated E2E database.');
}

$admin = User::factory()->create([
    'email' => 'admin-e2e@budgeting.test',
    'password' => 'password',
    'is_super_admin' => true,
]);
$app->make(FamilyService::class)->create(
    new FamilyData('Administrasi E2E'),
    $admin,
);
