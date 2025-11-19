<?php

namespace Tests\Refactoring;

use Tests\TestCase;
use App\Services\RankService;
use App\Models\User;
use ReflectionClass;

class ArchitectureTest extends TestCase
{
    /**
     * Test that RankService operates on Eloquent models, not UserId value objects
     */
    public function test_rank_service_operates_on_eloquent_models(): void
    {
        $reflection = new ReflectionClass(RankService::class);
        $methods = $reflection->getMethods();
        
        foreach ($methods as $method) {
            if ($method->getDeclaringClass()->getName() === RankService::class) {
                // Check method parameters to ensure they don't use UserId (except for specific legacy methods)
                $parameters = $method->getParameters();
                foreach ($parameters as $parameter) {
                    $type = $parameter->getType();
                    if ($type) {
                        $typeName = $type->getName();
                        // Ensure public methods don't type-hint UserId except for specific methods we allow
                        // The getUserLifetimePoints and getUserRank methods are kept for backward compatibility but new methods should not use UserId
                        if ($method->isPublic() && $method->getName() !== 'getUserLifetimePoints' && $method->getName() !== 'getUserRank' && $typeName && strpos($typeName, 'UserId') !== false) {
                            $this->fail("Public method {$method->getName()} in RankService should not type-hint UserId. It should operate on Eloquent models.");
                        }
                    }
                }
            }
        }
        
        // Specifically check that new methods exist and operate on Eloquent models
        $this->assertTrue($reflection->hasMethod('determineRankForUser'));
        $this->assertTrue($reflection->hasMethod('recalculateAndApplyRank'));
        
        $determineRankMethod = $reflection->getMethod('determineRankForUser');
        $recalculateMethod = $reflection->getMethod('recalculateAndApplyRank');
        
        // Verify the determineRankForUser method accepts a User model
        $params = $determineRankMethod->getParameters();
        $this->assertCount(1, $params);
        $this->assertEquals(User::class, $params[0]->getType()->getName());
        
        // Verify the recalculateAndApplyRank method accepts a User model
        $params = $recalculateMethod->getParameters();
        $this->assertCount(1, $params);
        $this->assertEquals(User::class, $params[0]->getType()->getName());
        
        $this->assertTrue(true); // Test passes if all assertions pass
    }
}