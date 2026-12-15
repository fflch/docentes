<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Limpa o HTML do editor: as páginas são públicas e não podem carregar scripts nem cobrir a tela. */
class Html
{
    public static function limpar(?string $html): string
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowElement('font', ['color', 'face'])
            ->allowAttribute('style', '*')
            ->dropAttribute('class', '*')
            ->dropAttribute('id', '*')
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->withAttributeSanitizer(new EstiloSanitizer)
            ->withMaxInputLength(-1);

        return trim((new HtmlSanitizer($config))->sanitize((string) $html));
    }
}
