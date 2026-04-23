<?php

namespace App\Traits;

trait ConvertsNullToEmpty
{
    public function toArray()
    {
        $array = parent::toArray();

        array_walk_recursive($array, function (&$value) {
            if (is_null($value)) {
                $value = "";
            }
        });

        return $array;
    }
}
