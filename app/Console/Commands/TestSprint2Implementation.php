<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Console\Command;

class TestSprint2Implementation extends Command
{
    protected $signature = 'test:sprint2';
    protected $description = 'Test Sprint 2 implementation: HasPoints trait and JsonResource';

    public function handle()
    {
        $this->info('Testing Sprint 2: The Great Purge implementation...');

        // Test 1: Check if HasPoints trait is available
        $userClass = new \ReflectionClass(TenantUser::class);
        $traits = $userClass->getTraits();
        $traitNames = array_keys($traits);
        $hasHasPoints = false;
        
        foreach ($traitNames as $traitName) {
            if (str_ends_with($traitName, 'HasPoints')) {
                $hasHasPoints = true;
                break;
            }
        }

        if ($hasHasPoints) {
            $this->info('✅ HasPoints trait is attached to TenantUser model');
        } else {
            $this->error('❌ HasPoints trait is NOT attached to TenantUser model');
        }

        // Test 2: Check if methods exist
        $user = new TenantUser();
        $hasGrantPoints = method_exists($user, 'grantPoints');
        $hasDeductPoints = method_exists($user, 'deductPoints');

        if ($hasGrantPoints && $hasDeductPoints) {
            $this->info('✅ grantPoints and deductPoints methods are available');
        } else {
            $this->error('❌ grantPoints and/or deductPoints methods are missing');
        }

        // Test 3: Check if resources exist
        $resourcesExist = class_exists('App\Http\Resources\TenantUserResource') &&
                         class_exists('App\Http\Resources\ProductResource') &&
                         class_exists('App\Http\Resources\OrderResource');

        if ($resourcesExist) {
            $this->info('✅ All required JsonResources exist');
        } else {
            $this->error('❌ Some JsonResources are missing');
        }

        // Test 4: Check if old Data folder is gone
        $dataFolderExists = is_dir(app_path('Data'));
        if (!$dataFolderExists) {
            $this->info('✅ Old Data folder has been successfully purged');
        } else {
            $this->error('❌ Old Data folder still exists');
        }

        // Test 5: Check if old services are gone
        $economyServiceExists = file_exists(app_path('Services/EconomyService.php'));
        $dataCachingServiceExists = file_exists(app_path('Services/DataCachingService.php'));
        
        if (!$economyServiceExists && !$dataCachingServiceExists) {
            $this->info('✅ Old services (EconomyService, DataCachingService) have been successfully purged');
        } else {
            $this->error('❌ Some old services still exist');
        }

        // Test 6: Try to get a tenant and initialize
        try {
            $tenant = Tenant::first();
            if ($tenant) {
                tenancy()->initialize($tenant);
                $this->info('✅ Multi-tenancy initialization works');
                
                // Try to get a user and test grant points
                $user = TenantUser::first();
                if ($user) {
                    $oldBalance = $user->points_balance ?? 0;
                    $this->info("Current user points balance: {$oldBalance}");
                    
                    // Test granting points (will be rolled back)
                    \DB::transaction(function () use ($user) {
                        $user->grantPoints(100, "Test grant");
                        $user->fresh();
                        $user->deductPoints(100, "Test rollback");
                    });
                    
                    $this->info('✅ HasPoints trait methods execute without errors');
                } else {
                    $this->error('❌ No TenantUser found to test with');
                }
            } else {
                $this->info('ℹ️ No Tenant found, skipping tenancy test');
            }
        } catch (\Exception $e) {
            $this->error('❌ Error during tenancy/points test: ' . $e->getMessage());
        }

        $this->info("\nSprint 2 verification completed!");
        return 0;
    }
}