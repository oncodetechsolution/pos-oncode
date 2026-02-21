<?php

namespace App\Traits;

use Carbon\Carbon;

trait HandlesLocalDateFields
{
    public function setAttribute($key, $value)
    {
        if (in_array($key, $this->localDateFields ?? []) && $value) {
            $this->attributes[$key] = \Carbon\Carbon::parse($value)
                ->timezone(config('app.timezone'))
                ->toDateString();
            return;
        }

        parent::setAttribute($key, $value);
    }

    public function getAttribute($key)
    {
        $value = parent::getAttribute($key);
        if (in_array($key, $this->localDateFields ?? []) && $value) {
            return \Carbon\Carbon::parse($value)
                ->timezone(config('app.timezone'))
                ->toDateString();
        }

        return $value;
    }
}
