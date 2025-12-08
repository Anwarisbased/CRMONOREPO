<?php

namespace App\Services;

use App\Models\Rule;
use App\Models\RuleCondition;
use Illuminate\Support\Facades\Cache;

class RulesEngineService
{
    public function __construct(private RuleActionService $actionService) {}

    /**
     * Process an event by checking all active rules that match the event name
     */
    public function processEvent(string $eventName, array $context): void
    {
        // Fetch all active rules for the given event with conditions and actions
        $cacheKey = "active_rules_for_event_{$eventName}";
        $rules = Cache::remember($cacheKey, 300, function () use ($eventName) { // Cache for 5 minutes
            return Rule::where('trigger_event', $eventName)
                ->where('is_active', true)
                ->where(function ($query) {
                    $query->whereNull('start_date')
                        ->orWhere('start_date', '<=', now());
                })
                ->where(function ($query) {
                    $query->whereNull('end_date')
                        ->orWhere('end_date', '>=', now());
                })
                ->with(['conditions', 'actions'])
                ->get();
        });

        // For each rule, evaluate if conditions are met
        foreach ($rules as $rule) {
            if ($this->evaluateRule($rule, $context)) {
                // If conditions are met, execute all actions for this rule
                foreach ($rule->actions as $action) {
                    $this->actionService->execute($action, $context);
                }
            }
        }
    }

    /**
     * Evaluate if a rule's conditions are met based on the context
     */
    private function evaluateRule(Rule $rule, array $context): bool
    {
        $conditions = $rule->conditions;

        // If no conditions, return true
        if ($conditions->isEmpty()) {
            return true;
        }

        $results = [];
        foreach ($conditions as $condition) {
            $results[] = $this->evaluateCondition($condition, $context);
        }

        // Combine results based on the rule's conditions logic
        if ($rule->conditions_logic === 'AND') {
            return ! in_array(false, $results);
        } elseif ($rule->conditions_logic === 'OR') {
            return in_array(true, $results);
        }

        // Default to AND logic if not specified correctly
        return ! in_array(false, $results);
    }

    /**
     * Evaluate a single condition against the context
     */
    private function evaluateCondition(RuleCondition $condition, array $context): bool
    {
        // Extract the value from the context using dot notation
        $actualValue = data_get($context, $condition->field);

        // Perform comparison based on the operator
        switch ($condition->operator) {
            case 'is':
            case '=':
            case '==':
                return $actualValue == $condition->value;
            case 'is_not':
            case '!=':
                return $actualValue != $condition->value;
            case '>':
                return $actualValue > $condition->value;
            case '<':
                return $actualValue < $condition->value;
            case '>=':
                return $actualValue >= $condition->value;
            case '<=':
                return $actualValue <= $condition->value;
            case 'contains':
                if (is_array($actualValue)) {
                    return in_array($condition->value, $actualValue);
                }

                return is_string($actualValue) && str_contains($actualValue, $condition->value);
            case 'not_contains':
                if (is_array($actualValue)) {
                    return ! in_array($condition->value, $actualValue);
                }

                return is_string($actualValue) && ! str_contains($actualValue, $condition->value);
            case 'starts_with':
                return is_string($actualValue) && str_starts_with($actualValue, $condition->value);
            case 'ends_with':
                return is_string($actualValue) && str_ends_with($actualValue, $condition->value);
            case 'in':
                $values = explode(',', $condition->value);

                return in_array($actualValue, $values);
            case 'not_in':
                $values = explode(',', $condition->value);

                return ! in_array($actualValue, $values);
            case 'is_empty':
                return empty($actualValue);
            case 'is_not_empty':
                return ! empty($actualValue);
            case 'is_null':
                return is_null($actualValue);
            case 'is_not_null':
                return ! is_null($actualValue);
            default:
                // Default to equality check if operator is unknown
                return $actualValue === $condition->value;
        }
    }

    /**
     * Evaluate a conditions array (for backward compatibility)
     */
    public function evaluate(array $conditions, array $context): bool
    {
        if (empty($conditions)) {
            return true;
        }

        // This is for backward compatibility with the old system
        // In the new system, we work with Rule, RuleCondition, and RuleAction models
        $results = [];

        foreach ($conditions as $condition) {
            // Extract condition properties
            $field = $condition['field'] ?? '';
            $operator = $condition['operator'] ?? '==';
            $value = $condition['value'] ?? '';

            // Create a temporary RuleCondition-like object for evaluation
            $tempCondition = (object) [
                'field' => $field,
                'operator' => $operator,
                'value' => $value,
            ];

            $results[] = $this->evaluateLegacyCondition($tempCondition, $context);
        }

        // Default to AND logic if not specified
        return ! in_array(false, $results);
    }

    /**
     * Evaluate a legacy condition (for backward compatibility)
     */
    private function evaluateLegacyCondition($condition, array $context): bool
    {
        // Extract the value from the context using dot notation
        $actualValue = data_get($context, $condition->field);

        // Perform comparison based on the operator
        switch ($condition->operator) {
            case 'is':
            case '=':
            case '==':
                return $actualValue == $condition->value;
            case 'is_not':
            case '!=':
                return $actualValue != $condition->value;
            case '>':
                return $actualValue > $condition->value;
            case '<':
                return $actualValue < $condition->value;
            case '>=':
                return $actualValue >= $condition->value;
            case '<=':
                return $actualValue <= $condition->value;
            case 'contains':
                if (is_array($actualValue)) {
                    return in_array($condition->value, $actualValue);
                }

                return is_string($actualValue) && str_contains($actualValue, $condition->value);
            case 'not_contains':
                if (is_array($actualValue)) {
                    return ! in_array($condition->value, $actualValue);
                }

                return is_string($actualValue) && ! str_contains($actualValue, $condition->value);
            case 'starts_with':
                return is_string($actualValue) && str_starts_with($actualValue, $condition->value);
            case 'ends_with':
                return is_string($actualValue) && str_ends_with($actualValue, $condition->value);
            case 'in':
                $values = explode(',', $condition->value);

                return in_array($actualValue, $values);
            case 'not_in':
                $values = explode(',', $condition->value);

                return ! in_array($actualValue, $values);
            case 'is_empty':
                return empty($actualValue);
            case 'is_not_empty':
                return ! empty($actualValue);
            case 'is_null':
                return is_null($actualValue);
            case 'is_not_null':
                return ! is_null($actualValue);
            default:
                // Default to equality check if operator is unknown
                return $actualValue === $condition->value;
        }
    }
}
