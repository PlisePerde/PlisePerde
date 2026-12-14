<?php

declare(strict_types=1);

/**
 * The writing rules the owner set on 12.12.2026 (docs/01-rules/content-writing.md, CNT-00..31): the source of the lists and numbers that
 * `App\Services\Content\WritingRules` and the editor hook check. This file is plain data; no helper is called here, so the hook can read it
 * without starting the application.
 */
return [
    // CNT-10: patterns that are never written. A word is matched from its start, so "kapsamlı" also catches "kapsamlıdır".
    'banned_patterns' => [
        'bu bağlamda', 'sonuç olarak', 'özetle', 'genel olarak', 'önemle belirtmek gerekir', 'şüphesiz ki', 'kuşkusuz', 'unutulmamalıdır ki',
        'göz ardı edilmemelidir', 'son derece', 'oldukça', 'profesyonel bir şekilde', 'hizmet vermekteyiz', 'memnuniyet odaklı', 'kapsamlı',
        'benzersiz', 'eşsiz', 'geniş yelpaze', 'her türlü ihtiyaç',
    ],

    // CNT-11: words and phrases that make the content worthless.
    'banned_words' => [
        'bu yazımızda', 'kapsamlı şekilde', 'önemli bir konu', 'günümüzde', 'son yıllarda', 'hepimizin bildiği gibi', 'bu noktada', 'bu bağlamda',
        'detaylı olarak ele alacağız', 'tüm yönleriyle inceleyeceğiz', 'kapsamlı bir rehber', 'adım adım anlatacağız', 'merak edilenleri yanıtlıyoruz',
        'uzmanlara göre', 'araştırmalar gösteriyor ki', 'genel kanı şudur', 'birçok kaynak', 'çoğu kişi', 'doğru tercih yapmak önemlidir',
        'kalite her zaman öncelik olmalıdır', 'bu süreç dikkat gerektirir', 'bütçenizi iyi planlayın',
    ],

    // CNT-07: first-person plural wording the owner does not want ("sizli, bizli, yapıyoruz, ediyoruz").
    'banned_voice' => ['yapıyoruz', 'ediyoruz', 'şöyleyiz', 'böyleyiz'],

    // CNT-09: each of these joins a text at most twice. "ve" is the glue of every sentence, so it is counted for each paragraph instead
    // of the whole text (the owner left the choice to the writer, 12.12.2026).
    'conjunctions' => ['ama', 'üstelik', 'dahası', 'nitekim', 'öte yandan', 'zira'],
    'conjunction_max' => 2,
    'conjunctions_per_paragraph' => ['ve'],

    // CNT-17 (the owner's criterion 4): a word of the text appears one to three times, not more. Short words and the function words
    // below are not counted; the words of the page title (its subject) are not counted either.
    'word_repeat_max' => 3,
    'word_repeat_min_length' => 4,
    'stopwords' => [
        'için', 'ile', 'gibi', 'kadar', 'daha', 'çok', 'bile', 'olan', 'olarak', 'olur', 'olmaz', 'değil', 'ancak', 'fakat', 'veya', 'yahut',
        'hem', 'her', 'bazı', 'tüm', 'bütün', 'şu', 'bu', 'bunu', 'bunun', 'buna', 'onu', 'onun', 'ona', 'ise', 'diye', 'sonra', 'önce',
        'çünkü', 'hangi', 'nasıl', 'neden', 'kendi', 'başka', 'aynı', 'yani', 'yalnız', 'sadece', 'artık', 'hâlâ', 'hala', 'yine',
    ],

    // CNT-03, CNT-05, CNT-15
    'paragraph_words' => ['min' => 75, 'max' => 120],
    'sentence_words_max' => 16,

    // CNT-23: emphasised words per article; the lower bound scales down for a text shorter than `scale_words`.
    'emphasis' => ['strong' => ['min' => 5, 'max' => 15], 'em' => ['min' => 3, 'max' => 8], 'u' => ['min' => 2, 'max' => 6]],
    'scale_words' => 600,

    // CNT-21, CNT-22: an article of at least this many words needs a bulleted list, a numbered list and a table.
    'structure_from_words' => 300,
];
