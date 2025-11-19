<?php

namespace Tests\Unit\Services;

use App\Models\Rule;
use App\Models\RuleCondition;
use App\Models\RuleAction;
use App\Services\RulesEngineService;
use App\Services\RuleActionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RulesEngineServiceTest extends TestCase
{
    use RefreshDatabase;

    private RulesEngineService $rulesEngine;
    private RuleActionService $actionService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->actionService = $this->createMock(RuleActionService::class);
        $this->rulesEngine = new RulesEngineService($this->actionService);
    }

    public function test_it_evaluates_simple_equality_condition_as_true(): void
    {
        // Create a mock condition and test context
        $context = ['user' => ['name' => 'Anwar']];
        $condition = new RuleCondition([
            'field' => 'user.name',
            'operator' => 'is',
            'value' => 'Anwar'
        ]);
        
        $reflection = new \ReflectionClass($this->rulesEngine);
        $method = $reflection->getMethod('evaluateCondition');
        $method->setAccessible(true);
        
        $result = $method->invokeArgs($this->rulesEngine, [$condition, $context]);
        
        $this->assertTrue($result);
    }

    public function test_it_evaluates_simple_equality_condition_as_false(): void
    {
        // Create a mock condition and test context
        $context = ['user' => ['name' => 'Anwar']];
        $condition = new RuleCondition([
            'field' => 'user.name',
            'operator' => 'is',
            'value' => 'John'
        ]);
        
        $reflection = new \ReflectionClass($this->rulesEngine);
        $method = $reflection->getMethod('evaluateCondition');
        $method->setAccessible(true);
        
        $result = $method->invokeArgs($this->rulesEngine, [$condition, $context]);
        
        $this->assertFalse($result);
    }

    public function test_it_evaluates_greater_than_condition(): void
    {
        // Create a mock condition and test context
        $context = ['user' => ['points_balance' => 150]];
        $condition = new RuleCondition([
            'field' => 'user.points_balance',
            'operator' => '>',
            'value' => '100'
        ]);
        
        $reflection = new \ReflectionClass($this->rulesEngine);
        $method = $reflection->getMethod('evaluateCondition');
        $method->setAccessible(true);
        
        $result = $method->invokeArgs($this->rulesEngine, [$condition, $context]);
        
        $this->assertTrue($result);
    }

    public function test_it_handles_nested_dot_notation_fields_correctly(): void
    {
        // Create a mock condition and test context with nested data
        $context = ['user' => ['profile' => ['rank' => ['key' => 'gold']]]];
        $condition = new RuleCondition([
            'field' => 'user.profile.rank.key',
            'operator' => 'is',
            'value' => 'gold'
        ]);
        
        $reflection = new \ReflectionClass($this->rulesEngine);
        $method = $reflection->getMethod('evaluateCondition');
        $method->setAccessible(true);
        
        $result = $method->invokeArgs($this->rulesEngine, [$condition, $context]);
        
        $this->assertTrue($result);
    }

    public function test_a_rule_with_and_logic_passes_only_if_all_conditions_are_true(): void
    {
        // Create a rule with AND logic
        $rule = new Rule([
            'conditions_logic' => 'AND'
        ]);
        
        // Create two true conditions
        $condition1 = new RuleCondition([
            'field' => 'user.points_balance',
            'operator' => '>',
            'value' => '100'
        ]);
        
        $condition2 = new RuleCondition([
            'field' => 'user.name',
            'operator' => 'is',
            'value' => 'Anwar'
        ]);
        
        $rule->setRelation('conditions', collect([$condition1, $condition2]));
        
        $context = [
            'user' => [
                'points_balance' => 150,
                'name' => 'Anwar'
            ]
        ];
        
        $reflection = new \ReflectionClass($this->rulesEngine);
        $method = $reflection->getMethod('evaluateRule');
        $method->setAccessible(true);
        
        $result = $method->invokeArgs($this->rulesEngine, [$rule, $context]);
        
        $this->assertTrue($result);
    }

    public function test_a_rule_with_or_logic_passes_if_any_condition_is_true(): void
    {
        // Create a rule with OR logic
        $rule = new Rule([
            'conditions_logic' => 'OR'
        ]);
        
        // Create one true and one false condition
        $condition1 = new RuleCondition([
            'field' => 'user.points_balance',
            'operator' => '>',
            'value' => '1000'  // False condition
        ]);
        
        $condition2 = new RuleCondition([
            'field' => 'user.name',
            'operator' => 'is',
            'value' => 'Anwar'  // True condition
        ]);
        
        $rule->setRelation('conditions', collect([$condition1, $condition2]));
        
        $context = [
            'user' => [
                'points_balance' => 150,
                'name' => 'Anwar'
            ]
        ];
        
        $reflection = new \ReflectionClass($this->rulesEngine);
        $method = $reflection->getMethod('evaluateRule');
        $method->setAccessible(true);
        
        $result = $method->invokeArgs($this->rulesEngine, [$rule, $context]);
        
        $this->assertTrue($result);
    }

    public function test_it_does_not_execute_actions_if_conditions_fail(): void
    {
        // Create a failing rule
        $rule = new Rule([
            'conditions_logic' => 'AND'
        ]);
        
        // Create a false condition
        $condition = new RuleCondition([
            'field' => 'user.points_balance',
            'operator' => '>',
            'value' => '1000'  // This will be false since user has 150 points
        ]);
        
        $rule->setRelation('conditions', collect([$condition]));
        
        $action = new RuleAction(['action' => 'grant_points']);
        $rule->setRelation('actions', collect([$action]));
        
        $context = [
            'user' => [
                'points_balance' => 150
            ]
        ];
        
        // Mock the action service to expect no calls
        $this->actionService->expects($this->never())
            ->method('execute');
        
        $reflection = new \ReflectionClass($this->rulesEngine);
        $method = $reflection->getMethod('evaluateRule');
        $method->setAccessible(true);
        
        // First confirm the rule evaluates to false
        $result = $method->invokeArgs($this->rulesEngine, [$rule, $context]);
        $this->assertFalse($result);
        
        // Now test processEvent which should not execute actions
        $this->rulesEngine->processEvent('TestEvent', $context);
    }
}