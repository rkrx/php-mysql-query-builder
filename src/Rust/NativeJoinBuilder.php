<?php

namespace Kir\MySQL\Rust;

use Kir\MySQL\Builder\Expr\ConditionExpression;
use Kir\MySQL\Builder\Internal\ConditionBuilder;

trait NativeJoinBuilder {
	protected function addJoin(
		string $type,
		string $alias,
		$name,
		string|array|ConditionExpression|null $expression,
		array $arguments,
	) {
		$condition = $expression === null ? null : ConditionBuilder::buildJoinCondition($this->db(), $expression, $arguments);
		$this->native->addJoin($type, $this->buildNativeTableName($alias, $name), $condition);

		return $this;
	}
}
