<?php

namespace Yaroslam\SSH2\Helpers;

class ArrayHelper
{
    /**
     * Возвращает ключ, предшествующий $needle в ассоциативном массиве,
     * или false, если $needle является первым ключом.
     */
    public static function getPrevKey(array $array, mixed $needle): mixed
    {
        $keys = array_keys($array);
        $index = array_search($needle, $keys);

        return $index ? $keys[$index - 1] : false;
    }
}
