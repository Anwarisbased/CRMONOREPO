<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\RulesEngineService;

class RulesEngineTest extends TestCase
{
    private RulesEngineService $rulesEngine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rulesEngine = new RulesEngineService();
    }

    public function test_it_evaluates_a_simple_is_condition_correctly(): void
    {
        $conditions = [
            ['field' => 'product.strain_type', 'operator' => 'is', 'value' => 'Sativa']
        ];
        $context = [
            'product' => [
                'strain_type' => 'Sativa'
            ]
        ];

        $result = $this->rulesEngine->evaluate($conditions, $context);

        $this->assertTrue($result);
    }

    public function test_it_evaluates_a_greater_than_condition_correctly(): void
    {
        $conditions = [
            ['field' => 'points_awarded', 'operator' => '>', 'value' => 100]
        ];
        $context = [
            'points_awarded' => 150
        ];

        $result = $this->rulesEngine->evaluate($conditions, $context);

        $this->assertTrue($result);
    }

    public function test_it_returns_false_if_any_condition_fails(): void
    {
        $conditions = [
            ['field' => 'product.strain_type', 'operator' => 'is', 'value' => 'Sativa'],
            ['field' => 'points_awarded', 'operator' => '>', 'value' => 50]
        ];
        $context = [
            'product' => [
                'strain_type' => 'Indica' // This will fail
            ],
            'points_awarded' => 100
        ];

        $result = $this->rulesEngine->evaluate($conditions, $context);

        $this->assertFalse($result);
    }

    public function test_it_returns_true_for_an_empty_set_of_conditions(): void
    {
        $conditions = [];
        $context = [
            'product' => [
                'strain_type' => 'Sativa'
            ]
        ];

        $result = $this->rulesEngine->evaluate($conditions, $context);

        $this->assertTrue($result);
    }

    public function test_it_safely_handles_a_missing_key_in_the_context_array(): void
    {
        $conditions = [
            ['field' => 'product.missing_field', 'operator' => 'is', 'value' => 'test']
        ];
        $context = [
            'product' => [
                'strain_type' => 'Sativa'
            ]
        ];

        $result = $this->rulesEngine->evaluate($conditions, $context);

        $this->assertFalse($result); // Should return false when field doesn't exist and condition can't be met
    }
}