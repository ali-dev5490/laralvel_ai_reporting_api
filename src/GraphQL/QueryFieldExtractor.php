<?php

declare(strict_types=1);

namespace AliDev\AiReports\GraphQL;

use GraphQL\Language\AST\FieldNode;
use GraphQL\Language\AST\FragmentDefinitionNode;
use GraphQL\Language\AST\FragmentSpreadNode;
use GraphQL\Language\AST\InlineFragmentNode;
use GraphQL\Language\AST\OperationDefinitionNode;
use GraphQL\Language\Parser;

final class QueryFieldExtractor
{
    /** @return list<string> */
    public function fieldNames(string $query): array
    {
        if (preg_match('/\b(__schema|__type)\b/', $query)) {
            return ['__schema'];
        }

        if (stripos($query, 'IntrospectionQuery') !== false) {
            return ['__schema'];
        }

        $ast = Parser::parse($query);
        /** @var array<string, FragmentDefinitionNode> $fragments */
        $fragments = [];
        foreach ($ast->definitions as $definition) {
            if ($definition instanceof FragmentDefinitionNode) {
                $fragments[$definition->name->value] = $definition;
            }
        }

        $fields = [];
        foreach ($ast->definitions as $definition) {
            if ($definition instanceof OperationDefinitionNode) {
                $fields = array_merge($fields, $this->collectFromSelectionSet($definition->selectionSet, $fragments));
            }
        }

        return array_values(array_unique($fields));
    }

    /**
     * @param  array<string, FragmentDefinitionNode>  $fragments
     * @return list<string>
     */
    private function collectFromSelectionSet($selectionSet, array $fragments): array
    {
        $fields = [];
        foreach ($selectionSet->selections as $selection) {
            if ($selection instanceof FieldNode) {
                $fields[] = $selection->name->value;
            }
            if ($selection instanceof FragmentSpreadNode) {
                $def = $fragments[$selection->name->value] ?? null;
                if ($def !== null) {
                    $fields = array_merge($fields, $this->collectFromSelectionSet($def->selectionSet, $fragments));
                }
            }
            if ($selection instanceof InlineFragmentNode) {
                $fields = array_merge($fields, $this->collectFromSelectionSet($selection->selectionSet, $fragments));
            }
        }

        return $fields;
    }

    public function isIntrospectionQuery(string $query): bool
    {
        $names = $this->fieldNames($query);

        return in_array('__schema', $names, true) || in_array('__type', $names, true);
    }
}
