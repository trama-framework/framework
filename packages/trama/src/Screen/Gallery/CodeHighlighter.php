<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Illuminate\Support\HtmlString;
use PhpToken;

/**
 * Colours a piece of PHP for the gallery, with the tokenizer of PHP itself.
 *
 * Each kind of token gets a class (trama-code-variable, trama-code-string and
 * so on), and the styles of the panel give the class its colour.
 *
 * @internal
 */
final readonly class CodeHighlighter
{
    public function highlight(string $code): HtmlString
    {
        $tokens = PhpToken::tokenize('<?php '.$code);
        array_shift($tokens);

        $html = '';
        $afterArrow = false;

        foreach ($tokens as $token) {
            $kind = $this->kind($token, $afterArrow);
            $text = e($token->text);

            $html .= $kind === null ? $text : '<span class="trama-code-'.$kind.'">'.$text.'</span>';

            if (! $token->is(T_WHITESPACE)) {
                $afterArrow = $token->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON]);
            }
        }

        return new HtmlString($html);
    }

    private function kind(PhpToken $token, bool $afterArrow): ?string
    {
        return match (true) {
            $token->is(T_VARIABLE) => 'variable',
            $token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE]) => 'string',
            $token->is([T_LNUMBER, T_DNUMBER]) => 'number',
            $token->is(T_COMMENT) => 'comment',
            $token->is(T_STRING) && $afterArrow => 'method',
            $token->is(T_STRING) && in_array(strtolower($token->text), ['true', 'false', 'null'], true) => 'number',
            $token->is([T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED]) => 'name',
            $token->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_ARROW, T_DOUBLE_COLON]) => 'operator',
            $token->is([T_NEW, T_FN, T_FUNCTION, T_RETURN, T_ARRAY, T_STATIC]) => 'keyword',
            $token->id < 256 => 'punctuation',
            default => null,
        };
    }
}
