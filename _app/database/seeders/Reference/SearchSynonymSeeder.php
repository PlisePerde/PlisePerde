<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Models\SearchSynonymGroup;
use App\Services\Search\SynonymGroups;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Search synonyms the shop's words need in each language (ARA-24), among them the ones the glossary fixes: "pleated shades"
 * finds pleated blinds although the interface never uses the term (Q-101, ADR-0095) and the German "ae" spelling of "ä". A
 * group is added only while none of its language holds its marker term, so an editor's changes survive a re-run.
 */
final class SearchSynonymSeeder extends Seeder
{
    /** @var list<array{locale: string, marker: string, terms: list<string>}> */
    private const array GROUPS = [
        ['locale' => 'tr', 'marker' => 'blackout', 'terms' => ['blackout', 'karartma', 'karartmalı', 'ışık geçirmez', 'ışık geçirmeyen']],
        ['locale' => 'tr', 'marker' => 'honeycomb', 'terms' => ['honeycomb', 'petekli', 'balpeteği', 'bal peteği']],
        ['locale' => 'tr', 'marker' => 'zebra perde', 'terms' => ['zebra perde', 'gece gündüz perde']],
        ['locale' => 'tr', 'marker' => 'stor perde', 'terms' => ['stor perde', 'rulo perde']],
        ['locale' => 'tr', 'marker' => 'kordonsuz', 'terms' => ['kordonsuz', 'ipsiz']],
        ['locale' => 'tr', 'marker' => 'motorlu', 'terms' => ['motorlu', 'elektrikli']],
        ['locale' => 'en', 'marker' => 'pleated shade', 'terms' => ['pleated blind', 'pleated shade', 'pleated shades']],
        ['locale' => 'en', 'marker' => 'blackout', 'terms' => ['blackout', 'room darkening']],
        ['locale' => 'en', 'marker' => 'honeycomb', 'terms' => ['honeycomb', 'cellular']],
        ['locale' => 'en', 'marker' => 'duo blind', 'terms' => ['duo blind', 'zebra blind', 'day and night blind']],
        ['locale' => 'en', 'marker' => 'motorised', 'terms' => ['motorised', 'motorized', 'electric']],
        // Folding keeps one output per letter (ä gives a), so the "ae" spelling people type without an umlaut key is a group (S1-043).
        ['locale' => 'de', 'marker' => 'Vorhänge', 'terms' => ['Vorhänge', 'Vorhaenge']],
        ['locale' => 'de', 'marker' => 'Verdunkelung', 'terms' => ['Verdunkelung', 'verdunkelnd', 'Blackout']],
        ['locale' => 'de', 'marker' => 'Wabenplissee', 'terms' => ['Wabenplissee', 'Waben', 'Honeycomb']],
        ['locale' => 'de', 'marker' => 'Plissee', 'terms' => ['Plissee', 'Faltstore']],
        ['locale' => 'de', 'marker' => 'Doppelrollo', 'terms' => ['Doppelrollo', 'Duorollo', 'Duo Rollo']],
        ['locale' => 'de', 'marker' => 'motorisiert', 'terms' => ['motorisiert', 'elektrisch']],
        ['locale' => 'fr', 'marker' => 'occultant', 'terms' => ['occultant', 'occultation', 'blackout']],
        ['locale' => 'fr', 'marker' => 'alvéolaire', 'terms' => ['alvéolaire', 'nid d’abeille', 'honeycomb']],
        ['locale' => 'fr', 'marker' => 'store jour nuit', 'terms' => ['store jour nuit', 'store zèbre']],
        ['locale' => 'fr', 'marker' => 'motorisé', 'terms' => ['motorisé', 'électrique']],
        ['locale' => 'nl', 'marker' => 'verduisterend', 'terms' => ['verduisterend', 'verduisterende', 'blackout']],
        ['locale' => 'nl', 'marker' => 'honingraat', 'terms' => ['honingraat', 'honeycomb']],
        ['locale' => 'nl', 'marker' => 'duo rolgordijn', 'terms' => ['duo rolgordijn', 'dag en nacht rolgordijn']],
        ['locale' => 'nl', 'marker' => 'elektrisch', 'terms' => ['elektrisch', 'gemotoriseerd']],
    ];

    public function run(): void
    {
        $writer = app(SynonymGroups::class);

        foreach (self::GROUPS as $group) {
            $folded = $writer->foldedTerms([$group['marker']], $group['locale'])[0] ?? '';
            $exists = DB::table('search_synonym_terms as t')->join('search_synonym_groups as g', 'g.id', '=', 't.search_synonym_group_id')
                ->where('g.locale', $group['locale'])->where('t.term_folded', $folded)->exists();

            if (! $exists) {
                $writer->save(SearchSynonymGroup::query()->create(['locale' => $group['locale'], 'is_active' => true]), $group['terms']);
            }
        }
    }
}
