# Delete

You can use joins in delete-statements. But only the rows of tables specified in `from` will be modified (deleted).

```PHP
$mysql->delete()
	->from('t1', 'test1')
	->joinLeft('t2', 'test2', 't1.id=t2.test_id')
	->where('t1.field1=? AND t2.field2 > ?', 1, 10)
	->run();
```

## JOIN and WHERE conditions

All three JOIN methods and `where()` accept [condition lists and groups](select.md#condition-lists). This query removes expired tracking drafts only when no confirmed record exists for the same order and carrier. Only the alias `d` is a deletion target.

```php
use Kir\MySQL\Builder\Expr\DBCondition;

$query = $db->delete()
	->from('d', 'tracking_drafts')
	->joinLeft(
		't',
		'order_tracking',
		[
			't.order_id = d.order_id',
			't.carrier = d.carrier',
			new DBCondition('t.confirmed = ?', true),
		],
	)
	->where(['t.id IS NULL', new DBCondition('d.expires_at < ?', '2026-01-01')]);
```

```sql
DELETE d FROM tracking_drafts d
LEFT JOIN order_tracking t ON (t.order_id = d.order_id)
	AND (t.carrier = d.carrier) AND (t.confirmed = 1)
WHERE (t.id IS NULL) AND (d.expires_at < '2026-01-01')
```

[Back](../README.md)
