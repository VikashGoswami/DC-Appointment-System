<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RefCounter extends Model
{
    protected $primaryKey = 'year';

    public $incrementing = false;

    protected $keyType = 'int';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'year',
        'last_number',
    ];
}
