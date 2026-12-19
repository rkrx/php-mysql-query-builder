<?php

namespace Kir\MySQL\Builder;

use Kir\MySQL\Builder\Expr\ConditionExpression;
use Kir\MySQL\Builder\Expr\OrderBySpecification;
use Kir\MySQL\Builder\Internal\Types;
use Kir\MySQL\Builder\Value\OptionalValue;

/**
 * @phpstan-import-type DBJoinExpressionType from Types
 * @phpstan-import-type DBParameterValueType from Types
 * @phpstan-import-type DBTableNameType from Types
 * @phpstan-import-type DBWhereExpressionType from Types
 */
interface Select {
	/**
	 * @param bool $preserveTypes
	 * @return $this
	 */
	public function setPreserveTypes(bool $preserveTypes = true): self;

	/**
	 * @param bool $enabled
	 * @return $this
	 */
	public function forUpdate(bool $enabled = true);

	/**
	 * @param bool $distinct
	 * @return $this
	 */
	public function distinct(bool $distinct = true);

	/**
	 * @return array<int|string, string>
	 */
	public function getFields(): array;

	/**
	 * @param string|Select $expression
	 * @param string|null $alias
	 * @return $this
	 */
	public function field($expression, $alias = null);

	/**
	 * @param array<string, string>|array<int, string> $fields
	 * @return $this
	 */
	public function fields(array $fields);

	/**
	 * @param string $name
	 * @param string|Select $select
	 * @param array<int, string> $columns
	 * @return $this
	 */
	public function with(string $name, $select, array $columns = []);

	/**
	 * @param string $name
	 * @param string|Select $select
	 * @param array<int, string> $columns
	 * @return $this
	 */
	public function withRecursive(string $name, $select, array $columns = []);

	/**
	 * @param ($table is null ? DBTableNameType : string) $alias
	 * @param null|DBTableNameType $table
	 * @return $this
	 */
	public function from($alias, $table = null);

	/**
	 * @param string $alias
	 * @param DBTableNameType $table
	 * @param DBJoinExpressionType|null $expression
	 * @param DBParameterValueType ...$args
	 * @return $this
	 */
	public function joinInner(string $alias, $table, string|array|ConditionExpression|null $expression = null, ...$args);

	/**
	 * @param string $alias
	 * @param DBTableNameType $table
	 * @param DBJoinExpressionType $expression
	 * @param DBParameterValueType ...$args
	 * @return $this
	 */
	public function joinLeft(string $alias, $table, string|array|ConditionExpression $expression, ...$args);

	/**
	 * @param string $alias
	 * @param DBTableNameType $table
	 * @param DBJoinExpressionType $expression
	 * @param DBParameterValueType ...$args
	 * @return $this
	 */
	public function joinRight(string $alias, $table, string|array|ConditionExpression $expression, ...$args);

	/**
	 * @param string|Select ...$queries
	 * @return $this
	 */
	public function union(...$queries);

	/**
	 * @param string|Select ...$queries
	 * @return $this
	 */
	public function unionAll(...$queries);

	/**
	 * @param DBWhereExpressionType $expression
	 * @param DBParameterValueType ...$args
	 * @return $this
	 */
	public function where($expression, ...$args);

	/**
	 * @param DBWhereExpressionType $expression
	 * @param DBParameterValueType ...$args
	 * @return $this
	 */
	public function having($expression, ...$args);

	/**
	 * @param mixed ...$args
	 * @return $this
	 */
	public function groupBy(...$args);

	/**
	 * @param string|OrderBySpecification $expression
	 * @param string&('ASC'|'DESC') $direction
	 * @return $this
	 */
	public function orderBy($expression, string $direction = 'ASC');

	/**
	 * @param string $fieldName
	 * @param array<int, int|float|string> $values
	 * @return $this
	 */
	public function orderByValues(string $fieldName, array $values);

	/**
	 * @param int|null|OptionalValue $limit
	 * @return $this
	 */
	public function limit($limit);

	/**
	 * @param int|null|OptionalValue $offset
	 * @return $this
	 */
	public function offset($offset = 0);

	/**
	 * @return bool
	 */
	public function getCalcFoundRows(): bool;

	/**
	 * @param bool $calcFoundRows
	 * @return $this
	 */
	public function setCalcFoundRows($calcFoundRows = true);

	/**
	 * @param array<int|string, string> $schema
	 * @param array<string, mixed> $options
	 * @return RunnableTemporaryTable
	 */
	public function temporary(array $schema, array $options = []): RunnableTemporaryTable;

	/**
	 * @return string
	 */
	public function __toString(): string;
}
