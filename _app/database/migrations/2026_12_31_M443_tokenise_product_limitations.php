<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The "What you need to know" text of the white pleated blind named its size limits and tolerance in typed numbers (30–240 × 30–260 cm,
 * ±5 mm) that disagreed with the specifications tab (30–200 cm). The numbers become words the page fills from the product's own
 * settings (`:width_range`, `:height_range`, `:min_area`, `:tolerance`). Only the unchanged stock text is replaced.
 */
return new class extends Migration
{
    /** @var array<string, array{string, string}> locale => [typed text, text with words] */
    private const array TEXTS = [
        'tr' => ['<p>Ölçüye özel üretildiği için cayma hakkı yoktur. En 30–240 cm, boy 30–260 cm aralığında üretilir; 1 m² altındaki perdeler 1 m² üzerinden fiyatlandırılır. Üretim toleransı ±5 mm’dir.</p>', '<p>Ölçüye özel üretildiği için cayma hakkı yoktur. En :width_range, boy :height_range aralığında üretilir; :min_area altındaki perdeler :min_area üzerinden fiyatlandırılır. Üretim toleransı :tolerance’dir.</p>'],
        'en' => ['<p>Made to measure, so the right of withdrawal does not apply. Made from 30–240 cm wide and 30–260 cm high; blinds under 1 m² are priced as 1 m². The production tolerance is ±5 mm.</p>', '<p>Made to measure, so the right of withdrawal does not apply. Made from :width_range wide and :height_range high; blinds under :min_area are priced as :min_area. The production tolerance is :tolerance.</p>'],
        'de' => ['<p>Maßanfertigung, daher gibt es kein Widerrufsrecht. Herstellbar von 30–240 cm Breite und 30–260 cm Höhe; Plissees unter 1 m² werden mit 1 m² berechnet. Die Fertigungstoleranz beträgt ±5 mm.</p>', '<p>Maßanfertigung, daher gibt es kein Widerrufsrecht. Herstellbar in einer Breite von :width_range und einer Höhe von :height_range; Plissees unter :min_area werden mit :min_area berechnet. Die Fertigungstoleranz beträgt :tolerance.</p>'],
        'fr' => ['<p>Fabriqué sur mesure, il n’ouvre donc pas droit à rétractation. Fabrication de 30 à 240 cm de large et de 30 à 260 cm de haut ; les stores de moins de 1 m² sont facturés 1 m². La tolérance de fabrication est de ±5 mm.</p>', '<p>Fabriqué sur mesure, il n’ouvre donc pas droit à rétractation. Fabrication en largeur de :width_range et en hauteur de :height_range ; les stores de moins de :min_area sont facturés :min_area. La tolérance de fabrication est de :tolerance.</p>'],
        'nl' => ['<p>Op maat gemaakt, dus het herroepingsrecht geldt niet. Te maken van 30–240 cm breed en 30–260 cm hoog; plissés onder 1 m² worden als 1 m² berekend. De productietolerantie is ±5 mm.</p>', '<p>Op maat gemaakt, dus het herroepingsrecht geldt niet. Te maken met een breedte van :width_range en een hoogte van :height_range; plissés onder :min_area worden als :min_area berekend. De productietolerantie is :tolerance.</p>'],
    ];

    public function up(): void
    {
        foreach (self::TEXTS as $locale => [$typed, $words]) {
            DB::table('product_translations')->where('locale', $locale)->where('limitations', $typed)->update(['limitations' => $words]);
        }
    }

    public function down(): void
    {
        // The typed numbers were wrong for the product; nothing is restored.
    }
};
