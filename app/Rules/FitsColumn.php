<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * The text must fit in a database column of the given length. SQL Server
 * counts an emoji as two characters where Laravel's max rule counts one, so
 * max alone would let through text that the database then refuses.
 */
class FitsColumn implements ValidationRule
{
    public function __construct(private int $length) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        // Only a request made by hand can send this, and SQL Server fails on it.
        if (! mb_check_encoding($value, 'UTF-8')) {
            $fail("The :attribute contains characters that can't be saved.")->translate();

            return;
        }

        if (strlen(mb_convert_encoding($value, 'UTF-16LE', 'UTF-8')) / 2 > $this->length) {
            $fail('The :attribute cannot be longer than :max characters.')->translate(['max' => $this->length]);
        }
    }
}
