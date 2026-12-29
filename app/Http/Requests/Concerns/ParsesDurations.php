<?php

namespace App\Http\Requests\Concerns;

trait ParsesDurations
{
    protected function mergeDurations(string ...$fields): void
    {
        foreach ($fields as $field) {
            $value = $this->input($field);

            if (is_string($value) && preg_match('/^(?:(\d{1,2}):)?([0-5]?\d):([0-5]\d)$/', trim($value), $parts)) {
                $this->merge([$field => (int) $parts[1] * 3600 + (int) $parts[2] * 60 + (int) $parts[3]]);
            }
        }
    }
}
