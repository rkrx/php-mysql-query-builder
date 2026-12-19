<?php

namespace Kir\MySQL\Builder;

use InvalidArgumentException;
use Kir\MySQL\Builder\Expr\AndExpr;
use Kir\MySQL\Builder\Expr\DBCondition;
use Kir\MySQL\Builder\Expr\DBExprFilter;
use Kir\MySQL\Builder\Expr\OrExpr;
use Kir\MySQL\Databases\Mock\MockDatabase;
use Kir\MySQL\Databases\MySQL;
use Kir\MySQL\Databases\RustMySQL;
use PDO;
use PHPUnit\Framework\TestCase;

class ConditionListTest extends TestCase {
	public function testTrackingListIsEquivalentToExplicitAndGroup(): void {
		$db = new MockDatabase();
		$db->getAliasRegistry()->add('vlog', 'log.');
		$on = [
			'opt.id IS NULL',
			'vtd.ireference = so.order_id',
			new DBCondition('vtd.carrier REGEXP ?', '\\S'),
			new DBCondition('vtd.tracking_id REGEXP ?', '\\S'),
		];
		$list = $db->select()
			->joinLeft('vtd', 'vlog#tracking_data', $on);
		$group = $db->select()
			->joinLeft('vtd', 'vlog#tracking_data', new AndExpr(...$on));

		self::assertSame((string) $list, (string) $group);
	}

	public function testDirectOrGroupCanContainAConditionList(): void {
		$db = new MockDatabase();
		$sql = (string) $db->select()
			->from('a', 'items')
			->joinLeft('b', 'prices', new OrExpr(['a.id=b.id', new DBCondition('b.qty>?', 1)], 'b.default_price'));

		self::assertStringEndsWith("prices b ON ((a.id=b.id) AND (b.qty>1)) OR (b.default_price)\n", $sql);
	}

	public function testListsWithGroupsAndOptionalConditions(): void {
		$db = new MockDatabase();
		$missing = new DBExprFilter('x=?', [], 'x');
		$sql = (string) $db->select()
			->from('a', 'items')
			->joinInner('b', 'prices', ['a.id=b.id', new OrExpr('b.active', 'b.pending')])
			->joinRight('c', 'tags', ['a.id=c.id', $missing, new DBCondition('c.tag=?', 'why?')])
			->where([
				'a.active OR a.pending',
				new OrExpr(new AndExpr('a.x', 'a.y'), new DBCondition('a.id=?', 3)),
				$missing,
			])
			->where(['a.hidden' => null])
			->having(['COUNT(*)>0', new DBCondition('SUM(b.price)<?', 5)]);

		self::assertSame(
			"SELECT\n\t*\nFROM\n\titems a\n"
			. "INNER JOIN\n\tprices b ON (a.id=b.id) AND ((b.active) OR (b.pending))\n"
			. "RIGHT JOIN\n\ttags c ON (a.id=c.id) AND (c.tag='why?')\n"
			. "WHERE\n\t(a.active OR a.pending)\n\tAND\n\t(((a.x) AND (a.y)) OR (a.id=3))\n\tAND\n\t(ISNULL(`a`.`hidden`))\n"
			. "HAVING\n\t(COUNT(*)>0)\n\tAND\n\t(SUM(b.price)<5)\n",
			$sql,
		);
	}

	public function testJoinAcceptsFieldMapsAndDirectConditions(): void {
		$db = new MockDatabase();
		$sql = (string) $db->select()
			->from('a', 'items')
			->joinLeft('b', 'prices', ['b.active' => true, 'b.deleted' => null])
			->joinInner('c', 'tags', new DBCondition('c.id=a.id AND c.name=?', 'sale'))
			->joinRight('d', 'stock', new AndExpr('d.id=a.id', 'd.qty>0'));

		self::assertStringContainsString("prices b ON (`b`.`active`=1) AND (ISNULL(`b`.`deleted`))", $sql);
		self::assertStringContainsString("tags c ON c.id=a.id AND c.name='sale'", $sql);
		self::assertStringContainsString('stock d ON (d.id=a.id) AND (d.qty>0)', $sql);
	}

	public function testUpdateAndDeleteUseTheSameConditions(): void {
		$db = new MockDatabase();
		$on = ['a.id=b.id', new DBCondition('b.qty>?', 3)];
		$where = [1 => 'a.active', 4 => new DBCondition('a.id=?', 4)];
		$update = (string) $db->update()
			->table('a', 'items')
			->joinLeft('b', 'stock', new AndExpr(...$on))
			->set('a.active', false)
			->where($where);
		$delete = (string) $db->delete()
			->from('a', 'items')
			->joinInner('b', 'stock', $on)
			->where($where);

		foreach([$update, $delete] as $sql) {
			self::assertStringContainsString("JOIN\n\tstock b ON (a.id=b.id) AND (b.qty>3)\n", $sql);
			self::assertStringEndsWith("WHERE\n\t(a.active)\n\tAND\n\t(a.id=4)\n", $sql);
		}
	}

	public function testEmptyFiltersAreOmitted(): void {
		$db = new MockDatabase();
		$sql = (string) $db->select()
			->from('a', 'items')
			->joinInner('b', 'prices')
			->where([new DBExprFilter('b.price>?', [], 'minimum')])
			->having([]);

		self::assertSame("SELECT\n\t*\nFROM\n\titems a\nINNER JOIN\n\tprices b\n", $sql);
	}

	public function testEmptyJoinIsRejected(): void {
		$db = new MockDatabase();
		$this->expectException(InvalidArgumentException::class);
		$db->select()
			->from('a', 'items')
			->joinLeft('b', 'prices', [])
			->__toString();
	}

	public function testAllSkippedJoinIsRejected(): void {
		$db = new MockDatabase();
		$this->expectException(InvalidArgumentException::class);
		$db->select()
			->from('a', 'items')
			->joinInner('b', 'prices', [new DBExprFilter('b.price>?', [], 'minimum')])
			->__toString();
	}

	public function testBlankListEntryIsRejected(): void {
		$db = new MockDatabase();
		$this->expectException(InvalidArgumentException::class);
		$db->select()
			->where(['a.enabled', ' '])
			->__toString();
	}

	public function testListArgumentsCannotBeSilentlyLost(): void {
		$db = new MockDatabase();
		$this->expectException(InvalidArgumentException::class);
		$db->select()
			->where(['x=?'], 1)
			->__toString();
	}

	public function testNativeRenderingMatchesPhp(): void {
		if(!class_exists('Kir\\MySQL\\Rust\\NativeSelect', false) || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
			self::markTestSkipped('Requires the Rust extension and pdo_sqlite');
		}

		$pdo = new PDO('sqlite::memory:');
		self::assertSame($this->renderStatements(new MySQL($pdo)), $this->renderStatements(new RustMySQL($pdo)));
	}

	/** @return list<string> */
	private function renderStatements(MySQL $db): array {
		$on = ['a.id=b.id', new DBCondition('b.qty>?', 3)];
		$where = ['a.active', new OrExpr('a.x', 'a.y')];

		return [
			(string) $db->select()
				->from('a', 'items')
				->joinLeft('b', 'stock', new AndExpr(...$on))
				->where($where)
				->having(['COUNT(*)>0', new DBCondition('SUM(b.qty)>?', 7)]),
			(string) $db->update()
				->table('a', 'items')
				->joinInner('b', 'stock', $on)
				->set('a.active', 0)
				->where($where),
			(string) $db->delete()
				->from('a', 'items')
				->joinRight('b', 'stock', $on)
				->where($where),
		];
	}
}
