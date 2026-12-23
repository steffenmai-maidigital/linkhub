<?php

namespace App\Support;

use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * Fehler direkt am Feld (Standard 03), auch für Vorlesehilfen verknüpft. In den
 * Ansichten über die Blade-Anweisungen @invalid('url') im Eingabefeld und
 * @fieldError('url') darunter. Stehen zwei Formulare mit gleichen Feldnamen auf
 * einer Seite, unterscheidet sie das zweite Argument (Vorsatz der ids); das
 * dritte sagt, ob dieses Formular den Fehler überhaupt ausgelöst hat.
 *
 * Errors right at the field (standard 03), linked for screen readers as well.
 * In the views via the Blade directives @invalid('url') inside the input and
 * @fieldError('url') below it. If two forms with equal field names are on one
 * page, the second argument (prefix of the ids) keeps them apart; the third
 * says whether this form caused the error at all.
 */
class FieldError
{
    public static function attributes(ViewErrorBag|MessageBag $errors, string $field, string $prefix = '', bool $mine = true): string
    {
        return $mine && $errors->has($field) ? 'aria-invalid="true" aria-describedby="' . e($prefix . $field) . '-error"' : '';
    }

    public static function message(ViewErrorBag|MessageBag $errors, string $field, string $prefix = '', bool $mine = true): string
    {
        return $mine && $errors->has($field) ? '<p class="field-error" id="' . e($prefix . $field) . '-error">' . e($errors->first($field)) . '</p>' : '';
    }
}
