<?php

namespace Kir\MySQL\Builder\Helpers;

use Kir\MySQL\Builder\Expr\ConditionExpression;
use Kir\MySQL\Builder\Expr\OptionalExpression;
use Kir\MySQL\Builder\Internal\Types;

/**
 * @phpstan-import-type DBParameterValueType from Types
 * @phpstan-import-type DBWhereExpressionType from Types
 */
abstract class ConditionAddHelper {
	/**
	 * @param callable(DBWhereExpressionType, array<int, DBParameterValueType>): void $addFn
	 * @param DBWhereExpressionType $expression
	 * @param array<DBParameterValueType> $args
	 */
	public static function addCondition(callable $addFn, $expression, array $args): void {
		if($expression instanceof OptionalExpression) {
			if($expression->isValid()) {
				$addFn($expression->getExpression(), [$expression->getValue()]);
			}
			return;
		}
		if(is_object($expression) && !$expression instanceof ConditionExpression) {
			$expression = (array) $expression;
		}
		if($expression !== []) {
			$addFn($expression, $args);
		}
	}
}
