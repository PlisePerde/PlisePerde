<?php

declare(strict_types=1);

return [
    'action' => 'Exporter',
    'hint' => 'Les entrées les plus récentes correspondant aux filtres de la liste (:max au plus) sont téléchargées au format CSV. Le fichier peut contenir des données personnelles. Votre export est inscrit au journal d’audit.',
    'columns' => ['id' => 'Entrée', 'at' => 'Heure', 'log' => 'Groupe', 'event' => 'Événement', 'description' => 'Description', 'actor' => 'Auteur', 'subject' => 'Enregistrement', 'changes' => 'Modifications', 'properties' => 'Détails'],
];
