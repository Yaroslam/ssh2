<?php

use Yaroslam\SSH2\Helpers\ArrayHelper;

/**
 * @deprecated  используйте ArrayHelper::getPrevKey() напрямую
 * @param array<int, mixed> $array
 */
function getPrevArrayKey(array $array, mixed $needle): mixed
{
    return ArrayHelper::getPrevKey($array, $needle);
}
