<?php

declare(strict_types=1);

/*
| AI content screen.
*/

return [
    'title' => 'Contenu IA',
    'fields' => [
        'type' => 'Type de contenu',
        'locale' => 'Langue',
        'target' => 'Enregistrement cible',
        'topic' => 'Sujet (devient le titre)',
        'instruction' => 'Consigne',
        'instruction_help' => 'N’écrivez ni nom de client, ni e-mail, ni téléphone, ni détail de commande : rien n’est envoyé et la demande est refusée.',
    ],
    'types' => [
        'product_description' => 'Description de produit',
        'category_text' => 'Texte de catégorie',
        'faq' => 'FAQ (page brouillon)',
        'guide' => 'Guide (page brouillon)',
        'blog_draft' => 'Article de blog (brouillon)',
        'legal_draft' => 'Texte juridique (version brouillon)',
        'alt_text' => 'Texte alternatif d’image',
    ],
    'generate' => 'Générer',
    'apply' => 'Appliquer',
    'apply_confirm' => 'Le texte est toujours enregistré comme brouillon ; il n’apparaît dans la boutique qu’après relecture et validation.',
    'preview' => 'Aperçu',
    'preview_help' => 'Vous pouvez modifier le texte. Rien ne change avant d’appuyer sur Appliquer.',
    'facts_heading' => 'Valeurs du catalogue',
    'conflicts_heading' => 'Énoncés contredisant le catalogue (Appliquer reste désactivé tant que ce n’est pas corrigé)',
    'notes_heading' => 'Valeurs non vérifiables dans le catalogue',
    'kinds' => [
        'price' => 'Un prix ne doit pas figurer',
        'max_size' => 'La dimension maximale ne correspond pas au catalogue',
        'min_size' => 'La dimension minimale ne correspond pas au catalogue',
        'size' => 'Valeur de dimension',
        'duration' => 'Durée absente du catalogue',
        'writing' => 'Contrôle rédactionnel',
        'truncated' => 'Réponse coupée à la limite de longueur',
    ],
    'legal_warning' => 'Ne peut pas être publié sans validation juridique.',
    'not_configured' => 'Le fournisseur d’IA n’est pas configuré. Saisissez le fournisseur, le modèle et la clé dans les réglages d’intégration.',
    'generated' => 'Texte généré. Vérifiez l’aperçu.',
    'applied_in_place' => 'Brouillon enregistré. Il remplace la description après validation dans l’onglet de langue du formulaire produit ou catégorie.',
    'applied_draft' => 'Brouillon créé. Relisez-le avant de publier.',
    'errors' => [
        'limit_reached' => 'Vous avez atteint votre limite de générations ; réessayez plus tard.',
        'already_running' => 'Une de vos générations est encore en cours ; attendez qu’elle se termine.',
        'not_configured' => 'Le fournisseur d’IA n’est pas configuré.',
        'personal_data' => 'La consigne contient des données personnelles ; rien n’a été envoyé.',
        'provider_failed' => 'Le fournisseur d’IA est injoignable.',
        'empty_answer' => 'Le fournisseur a renvoyé une réponse vide.',
        'target_missing' => 'L’enregistrement cible est introuvable.',
        'translation_missing' => 'Aucun enregistrement dans cette langue ; saisissez d’abord le nom.',
        'conflict' => 'Le texte contredit le catalogue ; corrigez-le.',
        'already_applied' => 'Cette génération a déjà été appliquée.',
        'topic_required' => 'Un sujet est obligatoire.',
        'forbidden' => 'Vous ne pouvez pas écrire dans cette cible.',
    ],
];
