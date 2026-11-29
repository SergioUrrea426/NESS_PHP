<?php

namespace App\Exports\Concerns;

trait ProtectsSpreadsheetText
{
    protected function protectFormula(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return preg_match('/^[=+\-@\t\r]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
