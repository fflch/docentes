<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/** Do atributo style só passam as propriedades que o editor usa (nada de position, url() etc.). */
class EstiloSanitizer implements AttributeSanitizerInterface
{
    const PROPRIEDADES = [
        'background-color', 'color', 'float', 'font-family', 'font-size', 'font-style', 'font-weight',
        'height', 'line-height', 'margin-left', 'text-align', 'text-decoration', 'text-decoration-line', 'width',
    ];

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        $permitidas = [];
        foreach (explode(';', $value) as $declaracao) {
            [$propriedade, $valor] = array_map('trim', explode(':', $declaracao, 2)) + [1 => ''];
            $propriedade = strtolower($propriedade);
            if (! in_array($propriedade, self::PROPRIEDADES, true) || ! preg_match('/^[\w\s#%.,"\'()-]+$/u', $valor)) {
                continue;
            }
            // única função aceita: rgb()/rgba()
            if (str_contains(preg_replace('/\brgba?\(/i', '', $valor), '(')) {
                continue;
            }
            $permitidas[] = "{$propriedade}: {$valor}";
        }

        return $permitidas ? implode('; ', $permitidas) : null;
    }
}
