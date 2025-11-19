<?php

namespace Tests\Integration;

use App\Events\ProductScanned;
use App\Models\Product;
use App\Models\Rule;
use App\Models\RuleCondition;
use App\Models\RuleAction;
use App\Models\User;
use App\Services\EconomyService;
use App\Services\RulesEngineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use App\Jobs\UnlockAchievement;
use Tests\TestCase;

class RulesEngineWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_product_scanned_event_triggers_the_correct_rule(): void
    {
        Queue::fake();
        
        // Create a user
        $user = User::factory()->create(['points_balance' => 0]);
        
        // Create a product with a specific SKU
        $product = Product::factory()->create(['sku' => 'DIME-OG']);
        
        // Create a rule that triggers on ProductScanned event with specific conditions
        $rule = Rule::create([
            'name' => 'Dime OG Bonus',
            'description' => 'Bonus for scanning Dime OG product',
            'trigger_event' => ProductScanned::class,
            'conditions_logic' => 'AND',
            'is_active' => true,
        ]);
        
        // Add a condition that checks if product SKU is DIME-OG
        RuleCondition::create([
            'rule_id' => $rule->id,
            'field' => 'product.sku',
            'operator' => 'is',
            'value' => 'DIME-OG',
        ]);
        
        // Add an action to grant 100 bonus points
        RuleAction::create([
            'rule_id' => $rule->id,
            'action' => 'grant_points',
            'parameters' => [
                'amount' => 100,
                'description' => 'Dime OG Scan Bonus'
            ],
        ]);
        
        // Create the rules engine service and trigger the event
        $rulesEngine = app(RulesEngineService::class);
        $economyService = app(EconomyService::class);
        
        // Trigger the ProductScanned event
        event(new ProductScanned($user, $product));
        
        // Process the event through the rules engine
        $rulesEngine->processEvent(ProductScanned::class, [
            'user' => $user,
            'product' => $product,
        ]);
        
        // Refresh user from database to get updated points
        $user->refresh();
        
        // Assert that the bonus points were granted
        $this->assertEquals(100, $user->points_balance);
    }

    public function test_a_rule_is_ignored_if_it_is_inactive(): void
    {
        Queue::fake();
        
        // Create a user
        $user = User::factory()->create(['points_balance' => 0]);
        
        // Create a product with a specific SKU
        $product = Product::factory()->create(['sku' => 'DIME-OG']);
        
        // Create an INACTIVE rule that would grant points for scanning DIME-OG
        $rule = Rule::create([
            'name' => 'Inactive Dime OG Bonus',
            'description' => 'Bonus for scanning Dime OG product - INACTIVE',
            'trigger_event' => ProductScanned::class,
            'conditions_logic' => 'AND',
            'is_active' => false, // This is the important part
        ]);
        
        // Add a condition that checks if product SKU is DIME-OG
        RuleCondition::create([
            'rule_id' => $rule->id,
            'field' => 'product.sku',
            'operator' => 'is',
            'value' => 'DIME-OG',
        ]);
        
        // Add an action to grant 100 bonus points
        RuleAction::create([
            'rule_id' => $rule->id,
            'action' => 'grant_points',
            'parameters' => [
                'amount' => 100,
                'description' => 'Dime OG Scan Bonus'
            ],
        ]);
        
        // Create the rules engine service and trigger the event
        $rulesEngine = app(RulesEngineService::class);
        
        // Trigger the ProductScanned event
        event(new ProductScanned($user, $product));
        
        // Process the event through the rules engine
        $rulesEngine->processEvent(ProductScanned::class, [
            'user' => $user,
            'product' => $product,
        ]);
        
        // Refresh user from database to get updated points
        $user->refresh();
        
        // Assert that NO bonus points were granted since the rule is inactive
        $this->assertEquals(0, $user->points_balance);
    }
    
    public function test_a_time_limited_rule_only_fires_within_its_date_range(): void
    {
        Queue::fake();
        
        // Create a user
        $user = User::factory()->create(['points_balance' => 0]);
        
        // Create a product with a specific SKU
        $product = Product::factory()->create(['sku' => 'DIME-OG']);
        
        // Create a rule with a date range that includes today
        $rule = Rule::create([
            'name' => 'Time Limited Bonus',
            'description' => 'Time-limited bonus for scanning DIME-OG',
            'trigger_event' => ProductScanned::class,
            'conditions_logic' => 'AND',
            'is_active' => true,
            'start_date' => now()->subDay(), // Started yesterday
            'end_date' => now()->addDay(),   // Ends tomorrow
        ]);
        
        // Add a condition that checks if product SKU is DIME-OG
        RuleCondition::create([
            'rule_id' => $rule->id,
            'field' => 'product.sku',
            'operator' => 'is',
            'value' => 'DIME-OG',
        ]);
        
        // Add an action to grant 50 bonus points
        RuleAction::create([
            'rule_id' => $rule->id,
            'action' => 'grant_points',
            'parameters' => [
                'amount' => 50,
                'description' => 'Time Limited Scan Bonus'
            ],
        ]);
        
        // Create the rules engine service and trigger the event
        $rulesEngine = app(RulesEngineService::class);
        
        // Trigger the ProductScanned event
        event(new ProductScanned($user, $product));
        
        // Process the event through the rules engine
        $rulesEngine->processEvent(ProductScanned::class, [
            'user' => $user,
            'product' => $product,
        ]);
        
        // Refresh user from database to get updated points
        $user->refresh();
        
        // Assert that the bonus points were granted since we're within the date range
        $this->assertEquals(50, $user->points_balance);
    }
}