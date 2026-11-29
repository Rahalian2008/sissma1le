<?php
$c = file_get_contents('resources/views/rapor_kurnas/homeroom/index.blade.php');
preg_match_all('/name="([^"]+)"/', $c, $m);
print_r(array_unique($m[1]));
