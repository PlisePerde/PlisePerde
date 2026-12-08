<?php

declare(strict_types=1);

/*
| Working values used while a services.* setting is still empty (open question Q-39). A value saved in the settings screen wins.
*/
return [
    'kinds' => ['measurement', 'survey', 'installation', 'showroom_visit', 'service_visit'],

    /** Visits that can end in a sale: only these make up the overall conversion rate (HZM-30). */
    'sales_kinds' => ['measurement', 'survey', 'showroom_visit'],

    /** What anyone can ask for on the public form without an order: an installation or a service visit belongs to an order and is planned from it (TD-221). */
    'public_kinds' => ['measurement', 'survey', 'showroom_visit'],

    // Kinds that need the address inside the service area; a showroom visit happens at the shop.
    'area_kinds' => ['measurement', 'survey', 'installation', 'service_visit'],

    'default_slot_minutes' => ['measurement' => 60, 'survey' => 60, 'installation' => 120, 'showroom_visit' => 30, 'service_visit' => 90],
    /** Slot length in minutes for a kind that has neither a saved value nor an entry above. */
    'fallback_slot_minutes' => 60,
    'default_lead_days' => 1,
    'default_cancel_cutoff_hours' => 24,
    'default_reminder_hours' => [24],

    // Kinds whose request form also asks how many people come.
    'party_size_kinds' => ['showroom_visit'],

    // Hours the preferred slot covers, for the scheduled start proposed to the admin (local shop time).
    'slot_start_hour' => ['morning' => 9, 'afternoon' => 13, 'evening' => 17],

    // The local times each day part covers; a part is offered on a day only when it shares time with an opening range (HZM-34).
    'slot_ranges' => ['morning' => ['09:00', '13:00'], 'afternoon' => ['13:00', '17:00'], 'evening' => ['17:00', '20:00']],

    // When a half holiday of the holiday calendar ends the working day.
    'half_holiday_ends_at' => '13:00',

    // How far ahead a visit may be asked for.
    'request_horizon_days' => 90,

    // Kinds whose form asks which products interest the visitor (HZM-27, HZM-34) and kinds that take a photo (HZM-27).
    'interest_kinds' => ['measurement', 'survey', 'showroom_visit'],
    'photo_kinds' => ['measurement', 'survey', 'service_visit'],

    // Longest visit an admin may set (HZM-19).
    'max_duration_minutes' => 600,

    // Photos a request may carry (HZM-27).
    'max_request_photos' => 3,

    // Statuses that hold a team's time.
    'busy_statuses' => ['confirmed', 'rescheduled', 'in_progress'],

    // What finishing a visit asks of the team, per kind (HZM-40, AO-01, ADR 0321): the photo phases that need the minimum number
    // of photos (services.installation_min_photos), whether the customer confirms (SMS code or signature) and whether a written
    // result is required. A survey changes nothing at the customer's home, so no customer confirmation is asked and no order is
    // delivered by it.
    'completion' => [
        'installation' => ['photo_phases' => ['before', 'after'], 'customer_confirmation' => true, 'result_note' => false],
        'service_visit' => ['photo_phases' => ['before', 'after'], 'customer_confirmation' => true, 'result_note' => true],
        'survey' => ['photo_phases' => ['before'], 'customer_confirmation' => false, 'result_note' => true],
        // A measurement visit that belongs to no order has no sizes to record (those need an order's lines): it closes like a survey.
        'measurement' => ['photo_phases' => ['before'], 'customer_confirmation' => false, 'result_note' => true],
    ],

    'actor_types' => ['customer', 'admin', 'team', 'system'],

    'transitions' => [
        'requested' => ['confirmed', 'cancelled'],
        'confirmed' => ['rescheduled', 'in_progress', 'no_show', 'cancelled'],
        'rescheduled' => ['confirmed', 'in_progress', 'cancelled'],
        'in_progress' => ['completed', 'disputed'],
        'disputed' => ['in_progress'],
        'completed' => [],
        'no_show' => [],
        'cancelled' => [],
    ],

    'reason_required_for' => ['cancelled', 'no_show', 'disputed'],

    'max_note_length' => 1000,

    // Opens the way to a visit in the device's map application; the address leaves the panel only when this is tapped.
    'directions_url' => 'https://www.google.com/maps/dir/?api=1&destination={address}',

    // How often staff may send one visit's confirmation again within an hour.
    'resend_limit_per_hour' => 3,

    // Hours (shop time) the team calendar shows, first and last hour inclusive.
    'calendar_hours' => [8, 19],

    // The map opens in a frame only after a click (HZM-33); this host is the only one the showroom page may frame.
    'map_embed_url' => 'https://maps.google.com/maps?q={lat},{lng}&z=16&output=embed',
    'map_embed_place_url' => 'https://maps.google.com/maps?q=place_id:{place}&z=16&output=embed',
    'map_embed_host' => 'https://maps.google.com',
];
