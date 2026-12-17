--TEST--
Memcached::setMulti() reports a failed item that is not the last one
--SKIPIF--
<?php include "skipif.inc";?>
--FILE--
<?php
include dirname(__FILE__) . '/config.inc';
$m = memc_get_instance();
$m->setOption(Memcached::OPT_ITEM_SIZE_LIMIT, 100);

$big = str_repeat('x', 200);
$orders = array(
	'big first' => array('setmulti_big' => $big, 'setmulti_small' => 'y'),
	'big last' => array('setmulti_small' => 'y', 'setmulti_big' => $big),
);

foreach ($orders as $name => $items) {
	foreach (array(false, true) as $by_key) {
		$m->deleteMulti(array_keys($items));
		$result = $by_key ? $m->setMultiByKey('server_key', $items) : $m->setMulti($items);
		$message = $m->getResultMessage();
		$stored = $by_key ? $m->getMultiByKey('server_key', array_keys($items)) : $m->getMulti(array_keys($items));
		printf("%s%s: %s %s, stored %s\n", $name, $by_key ? ' (by key)' : '',
			var_export($result, true), $message, implode(',', array_keys($stored)));
	}
}
--EXPECT--
big first: false ITEM TOO BIG, stored setmulti_small
big first (by key): false ITEM TOO BIG, stored setmulti_small
big last: false ITEM TOO BIG, stored setmulti_small
big last (by key): false ITEM TOO BIG, stored setmulti_small
