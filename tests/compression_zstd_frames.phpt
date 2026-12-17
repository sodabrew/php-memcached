--TEST--
Zstd concatenated frames use their combined uncompressed length
--SKIPIF--
<?php
include "skipif.inc";
if (!Memcached::HAVE_ZSTD) die("skip zstd support not enabled\n");
?>
--INI--
memory_limit=128M
--FILE--
<?php
include dirname(__FILE__) . '/config.inc';
include dirname(__FILE__) . '/compression_length.inc';

$abc = hex2bin('28b52ffd2003190000616263');
$empty = hex2bin('28b52ffd2000010000');
$skip = hex2bin('502a4d1800000000');
$unknown = hex2bin('28b52ffd0000190000616263');
$cases = array(
	'single' => array(3, $abc),
	'double' => array(6, $abc . $abc),
	'empty first' => array(3, $empty . $abc),
	'empty last' => array(3, $abc . $empty),
	'skippable first' => array(6, $skip . $abc . $abc),
	'skippable last' => array(6, $abc . $abc . $skip),
	'too small' => array(5, $abc . $abc),
	'too large' => array(7, $abc . $abc),
	'1 GiB' => array(1 << 30, $abc . $abc),
	'truncated second' => array(6, $abc . substr($abc, 0, -1)),
	'unknown second' => array(6, $abc . $unknown),
);

foreach (array(false, true) as $binary) {
	$m = memc_get_instance(array(
		Memcached::OPT_BINARY_PROTOCOL => $binary,
		Memcached::OPT_COMPRESSION_TYPE => Memcached::COMPRESSION_ZSTD,
	));
	$m->set('frame_seed', str_repeat('abcdefgh', 500));
	list($flags) = memc_raw_get('frame_seed');
	echo $binary ? "binary\n" : "ascii\n";

	foreach ($cases as $name => $case) {
		memc_raw_set('frame_test', $flags, pack('L', $case[0]) . $case[1]);
		error_clear_last();
		$value = @$m->get('frame_test');
		$error = error_get_last();
		echo $name, ': ', var_export($value, true);
		if ($error) {
			echo ' (', preg_replace('/^Memcached::get\(\): /', '', $error['message']), ')';
		}
		echo "\n";
		if ($name === 'double') {
			var_dump($m->getMulti(array('frame_test')));
		}
	}
}
?>
--EXPECT--
ascii
single: 'abc'
double: 'abcabc'
array(1) {
  ["frame_test"]=>
  string(6) "abcabc"
}
empty first: 'abc'
empty last: 'abc'
skippable first: 'abcabc'
skippable last: 'abcabc'
too small: false (could not decompress value: stored length does not match the compressed data)
too large: false (could not decompress value: stored length does not match the compressed data)
1 GiB: false (could not decompress value: stored length does not match the compressed data)
truncated second: false (could not decompress value)
unknown second: false (zstd streaming decompression not supported)
binary
single: 'abc'
double: 'abcabc'
array(1) {
  ["frame_test"]=>
  string(6) "abcabc"
}
empty first: 'abc'
empty last: 'abc'
skippable first: 'abcabc'
skippable last: 'abcabc'
too small: false (could not decompress value: stored length does not match the compressed data)
too large: false (could not decompress value: stored length does not match the compressed data)
1 GiB: false (could not decompress value: stored length does not match the compressed data)
truncated second: false (could not decompress value)
unknown second: false (zstd streaming decompression not supported)
