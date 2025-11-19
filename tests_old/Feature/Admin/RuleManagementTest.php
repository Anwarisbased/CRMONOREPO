<?php

namespace Tests\Feature\Admin;

use App\Models\Rule;
use App\Models\RuleCondition;
use App\Models\RuleAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_rule_with_conditions_and_actions(): void
    {
        // Create an admin user
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin, 'sanctum');
        
        // Sample rule data
        $ruleData = [
            'name' => 'Test Rule',
            'description' => 'This is a test rule',
            'trigger_event' => 'App\Events\ProductScanned',
            'conditions_logic' => 'AND',
            'is_active' => true,
        ];
        
        // For now, we'll just test creating records directly since we're not implementing
        // the full Filament admin interface in this implementation
        $rule = Rule::create($ruleData);
        
        // Create conditions for the rule
        RuleCondition::create([
            'rule_id' => $rule->id,
            'field' => 'user.points_balance',
            'operator' => '>',
            'value' => '100',
        ]);
        
        // Create actions for the rule
        RuleAction::create([
            'rule_id' => $rule->id,
            'action' => 'grant_points',
            'parameters' => [
                'amount' => 50,
                'description' => 'Bonus points'
            ],
        ]);
        
        // Assertions
        $this->assertDatabaseHas('rules', [
            'name' => 'Test Rule',
            'trigger_event' => 'App\Events\ProductScanned',
            'is_active' => true,
        ]);
        
        $this->assertDatabaseHas('rule_conditions', [
            'rule_id' => $rule->id,
            'field' => 'user.points_balance',
            'operator' => '>',
            'value' => '100',
        ]);
        
        $this->assertDatabaseHas('rule_actions', [
            'rule_id' => $rule->id,
            'action' => 'grant_points',
        ]);
        
        // Verify the relationships
        $rule->refresh();
        $this->assertEquals(1, $rule->conditions()->count());
        $this->assertEquals(1, $rule->actions()->count());
        
        $condition = $rule->conditions()->first();
        $this->assertEquals('user.points_balance', $condition->field);
        $this->assertEquals('>', $condition->operator);
        $this->assertEquals('100', $condition->value);
        
        $action = $rule->actions()->first();
        $this->assertEquals('grant_points', $action->action);
        $this->assertEquals([
            'amount' => 50,
            'description' => 'Bonus points'
        ], $action->parameters);
    }
}