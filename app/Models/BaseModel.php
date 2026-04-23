<?php 

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BaseModel extends Model
{
    public function toArray()
    {
        $array = parent::toArray();

        // Convert all null values to empty string recursively
        array_walk_recursive($array, function (&$value) {
            if (is_null($value)) {
                $value = "";
            }
        });

        return $array;
    }
}
