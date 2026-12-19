<?php

namespace App\Support;

/**
 * Idiomas em que o docente pode ter o site, além do português, que é sempre o principal.
 * A chave é o código que vai no endereço (/fulano/en/...) e no <html lang>.
 * Cada idioma tem as próprias páginas, menu, blocos e página inicial; foto, endereço e cores são os mesmos.
 * As páginas automáticas existem só em português: o Lattes e os sistemas da USP não têm tradução completa.
 */
class Idiomas
{
    /** O idioma principal: as páginas e o menu que já existiam são dele */
    const PADRAO = 'pt';

    // os idiomas com curso de Letras na FFLCH (Modernas e Orientais), nessa ordem; latim e grego ficam de fora.
    // Para acrescentar um, basta pôr aqui e desenhar a bandeira (ou deixar a sigla) em partials/bandeira.blade.php
    const TODOS = [
        // Letras Modernas
        'en' => ['nome' => 'English', 'pt' => 'inglês',
            'sugestoes' => ['Research', 'Teaching', 'Publications', 'Supervision', 'Projects', 'Contact']],
        'es' => ['nome' => 'Español', 'pt' => 'espanhol',
            'sugestoes' => ['Investigación', 'Docencia', 'Publicaciones', 'Orientaciones', 'Proyectos', 'Contacto']],
        'fr' => ['nome' => 'Français', 'pt' => 'francês',
            'sugestoes' => ['Recherche', 'Enseignement', 'Publications', 'Encadrement', 'Projets', 'Contact']],
        'de' => ['nome' => 'Deutsch', 'pt' => 'alemão',
            'sugestoes' => ['Forschung', 'Lehre', 'Publikationen', 'Betreuung', 'Projekte', 'Kontakt']],
        'it' => ['nome' => 'Italiano', 'pt' => 'italiano',
            'sugestoes' => ['Ricerca', 'Didattica', 'Pubblicazioni', 'Supervisione', 'Progetti', 'Contatti']],
        // Letras Orientais
        'ru' => ['nome' => 'Русский', 'pt' => 'russo',
            'sugestoes' => ['Исследования', 'Преподавание', 'Публикации', 'Научное руководство', 'Проекты', 'Контакты']],
        'zh' => ['nome' => '中文', 'pt' => 'chinês',
            'sugestoes' => ['研究', '教学', '出版物', '指导', '项目', '联系方式']],
        'ja' => ['nome' => '日本語', 'pt' => 'japonês',
            'sugestoes' => ['研究', '教育', '業績', '指導', 'プロジェクト', '連絡先']],
        'ko' => ['nome' => '한국어', 'pt' => 'coreano',
            'sugestoes' => ['연구', '교육', '출판물', '지도', '프로젝트', '연락처']],
        'ar' => ['nome' => 'العربية', 'pt' => 'árabe',
            'sugestoes' => ['البحث', 'التدريس', 'المنشورات', 'الإشراف', 'المشاريع', 'اتصل بنا']],
        'hy' => ['nome' => 'Հայերեն', 'pt' => 'armênio',
            'sugestoes' => ['Հետազոտություն', 'Դասավանդում', 'Հրապարակումներ', 'Ղեկավարում', 'Նախագծեր', 'Կապ']],
        'he' => ['nome' => 'עברית', 'pt' => 'hebraico',
            'sugestoes' => ['מחקר', 'הוראה', 'פרסומים', 'הנחיה', 'פרויקטים', 'יצירת קשר']],
    ];

    /** Escritas sem letras latinas: o endereço da página não sai do título e precisa ser escrito */
    const SEM_LATINAS = ['ru', 'zh', 'ja', 'ko', 'ar', 'hy', 'he'];

    /** Escritos da direita para a esquerda: o texto das páginas e dos blocos vira para esse lado */
    const DIREITA_PARA_ESQUERDA = ['ar', 'he'];

    /** Nome do idioma nele mesmo, como o visitante o reconhece */
    public static function nome(string $codigo): string
    {
        return $codigo === self::PADRAO ? 'Português' : self::TODOS[$codigo]['nome'];
    }
}
