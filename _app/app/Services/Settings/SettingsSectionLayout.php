<?php

declare(strict_types=1);

namespace App\Services\Settings;

/**
 * Which settings of a group belong together on its page (blueprint admin-settings §1). A property that no section lists
 * still shows, in the closing "other values" section, so a new setting can never disappear from the panel.
 */
final class SettingsSectionLayout
{
    /** @var array<string, array<string, list<string>>> group => section key => property names */
    public const array SECTIONS = [
        'general' => [
            'brand' => ['brand_name', 'brand_slogan', 'footer_description', 'app_short_name', 'site_url', 'timezone', 'founding_year'],
            'images' => ['logo', 'logo_mail', 'footer_logo', 'favicon', 'pwa_icon', 'pwa_screenshots'],
            'app' => ['app_store_link', 'google_play_link'],
            'owner' => ['owner_name', 'owner_url', 'owner_legal_name', 'owner_logo', 'owner_logo_dark'],
            'developer' => ['developer_name', 'developer_url'],
            'panel' => ['admin_table_page_size'],
            'dealer' => ['dealer_code_prefix', 'dealer_code_previous_prefixes', 'dealer_code_min_digits', 'dealer_number_start'],
            'dealer_network' => ['dealer_extra_countries', 'dealer_featured_countries'],
        ],
        'messaging' => [
            'channels' => ['mail_enabled', 'sms_enabled', 'whatsapp_enabled', 'push_enabled'],
            'email' => ['mail_from_address', 'mail_from_name', 'smtp_credentials', 'email_webhook_secret', 'email_webhook_secret_previous'],
            'mail_health' => ['mail_dkim_selector', 'mail_spf_status', 'mail_dkim_status', 'mail_dmarc_status', 'mail_health_window_days', 'mail_bounce_alert_permille', 'mail_complaint_alert_permille'],
            'sms' => ['sms_provider', 'netgsm_mode', 'netgsm_username', 'netgsm_password', 'netgsm_webhook_secret', 'sms_sender_header', 'sms_otp_enabled', 'sms_balance_alert_threshold'],
            'sms_notices' => ['sms_return_status_enabled', 'sms_payment_failed_enabled', 'sms_in_production_enabled', 'sms_delivery_date_changed_enabled'],
            'whatsapp' => ['whatsapp_business_account_id', 'whatsapp_phone_number_id', 'whatsapp_access_token', 'whatsapp_app_secret', 'whatsapp_app_secret_previous', 'whatsapp_webhook_verify_token'],
            'push' => ['apns_team_id', 'apns_key_id', 'apns_bundle_id', 'apns_private_key'],
            'iys' => ['iys_enabled', 'iys_provider', 'iys_brand_code', 'iys_credentials'],
            'delivery' => ['quiet_hours_start', 'quiet_hours_end', 'daily_automated_message_cap', 'channel_fallback'],
        ],
        'payments' => [
            'iyzico' => ['iyzico_enabled', 'iyzico_mode', 'iyzico_panel_url', 'iyzico_api_key', 'iyzico_secret_key'],
            'paytr' => ['paytr_enabled', 'paytr_mode', 'paytr_panel_url', 'paytr_merchant_id', 'paytr_merchant_key', 'paytr_merchant_salt'],
            'bank_transfer' => ['bank_transfer_enabled', 'bank_transfer_accounts', 'bank_transfer_timeout_hours', 'bank_transfer_deposit_percent', 'bank_transfer_extension_enabled', 'bank_transfer_max_extension_hours', 'receipt_max_kilobytes', 'receipt_review_hours', 'declaration_grace_hours'],
            'card' => ['card_reservation_minutes', 'reconcile_unknown_minutes', 'unknown_max_attempts', 'installment_display_enabled', 'installment_cache_minutes'],
            'cash_on_delivery' => ['cash_on_delivery_enabled', 'cash_on_delivery_fee_minor', 'cash_on_delivery_product_types', 'cash_on_delivery_confirmation_hours', 'cash_on_delivery_block_after_refusals'],
            'whatsapp' => ['whatsapp_order_enabled'],
        ],
        'shipping' => [
            'carriers' => ['enabled_carriers', 'carrier_credentials', 'tracking_poll_minutes', 'tracking_max_days'],
            'fees' => ['free_shipping_thresholds', 'rates_include_tax', 'oversize_fee_minor', 'desi_divisor', 'package_allowance_mm', 'max_package_length_mm', 'quote_ttl_minutes'],
            'samples' => ['sample_shipping_free', 'sample_envelope_carrier', 'sample_envelope_fees'],
        ],
        'services' => [
            'area' => ['service_provinces', 'excluded_districts'],
            'services' => ['installation_enabled', 'installation_product_id', 'measurement_enabled', 'measurement_product_id', 'installation_min_photos', 'hold_production_until_measured'],
            'appointments' => ['appointment_slot_minutes', 'appointment_lead_days', 'booking_horizon_days', 'travel_buffer_minutes', 'customer_cancel_cutoff_hours'],
            'samples' => ['sample_enabled', 'sample_fee_minor', 'sample_max_per_order', 'sample_dispatch_text'],
        ],
        'seo' => [
            'titles' => ['title_template', 'page_type_title_templates', 'default_meta_description', 'default_og_image', 'previous_brand_names'],
            'indexing' => ['indexable_locales', 'x_default_locale', 'indexnow_enabled', 'google_site_verification', 'bing_site_verification', 'ahrefs_site_verification'],
            'content' => ['local_business_type', 'html_budget_kilobytes', 'min_content_words', 'price_valid_days'],
            'ai' => ['markdown_mirrors_enabled', 'llms_txt_enabled'],
            'merchant' => ['merchant_center_enabled', 'merchant_feed_interval_hours', 'merchant_custom_labels'],
        ],
        'legal' => [
            'company' => ['company_title', 'tax_office', 'tax_number', 'mersis_number', 'trade_registry_number', 'chamber_name', 'kep_address'],
            'etbis' => ['etbis_code', 'etbis_verification_url', 'etbis_badge_image', 'show_tax_id_in_schema'],
            'eu' => ['eu_representative_name', 'eu_representative_address', 'eu_representative_email'],
            'product_safety' => ['product_manufacturer', 'product_manufacturer_email', 'product_safety_operator_name', 'product_safety_operator_address', 'product_safety_operator_email'],
            'guarantee' => ['guarantee_notice_media_ids'],
            'cookies' => ['additional_cookies'],
            'privacy' => ['verbis_number', 'cookie_consent_version', 'cookie_consent_ttl_days', 'export_link_ttl_hours', 'max_performance_days', 'import_charges_payer'],
            'transfers' => ['data_transfers'],
        ],
        'backup' => [
            'schedule' => ['daily_type', 'retention_count', 'health_max_age_hours', 'notification_email'],
            'destinations' => ['destinations', 'destination_credentials', 'archive_password'],
            'drive' => ['drive_enabled', 'drive_interval_days', 'drive_retention_count', 'drive_folder_id', 'drive_credentials'],
        ],
        'ai_bots' => [
            'signals' => ['rules', 'content_signal_enabled', 'content_signal_search', 'content_signal_ai_input', 'content_signal_ai_train', 'llms_full_max_kilobytes'],
        ],
        'appearance' => [
            'announcement' => ['announcement_enabled', 'announcement_text', 'announcement_starts_at', 'announcement_ends_at', 'announcement_link'],
            'product_page' => ['product_share_enabled', 'similar_products_count', 'recently_viewed_count', 'low_stock_threshold', 'new_badge_days', 'made_to_measure_badge_text', 'new_badge_text', 'product_sections_folded', 'recently_viewed_everywhere'],
            'shell' => ['menu_products_enabled', 'menu_products_limit', 'header_highlight_text', 'header_highlight_link', 'announcement_dismissible', 'footer_hours_enabled', 'footer_newsletter_enabled', 'payment_mark_media_ids'],
            'cards' => ['card_swatches_enabled', 'card_second_image_enabled'],
            'listing' => ['products_per_page', 'listing_columns', 'listing_filters', 'product_card_options', 'show_low_stock_badge', 'best_seller_period_days', 'back_in_stock_visibility'],
            'app' => ['brand_colour', 'install_prompt_dismiss_days', 'app_badge_enabled', 'tv_mode_enabled'],
        ],
        'automations' => [
            'abandoned_cart' => ['abandoned_cart_enabled', 'abandoned_cart_offsets_hours', 'abandoned_cart_link_ttl_days', 'abandoned_cart_attribution_days', 'abandoned_cart_channel_order'],
            'abandoned_code' => ['abandoned_cart_code_enabled', 'abandoned_cart_code_type', 'abandoned_cart_code_percent_basis_points', 'abandoned_cart_code_fixed_minor', 'abandoned_cart_code_valid_hours', 'abandoned_cart_code_from_step'],
            'reviews' => ['review_invite_enabled', 'review_invite_delay_days', 'review_link_ttl_days', 'low_rating_alert_threshold'],
            'reminders' => ['bank_transfer_reminder_enabled', 'bank_transfer_reminder_offsets_hours', 'appointment_reminder_hours', 'retry_backoff_minutes', 'back_in_stock_enabled'],
            'low_stock' => ['low_stock_enabled', 'low_stock_threshold', 'low_stock_critical_percent', 'low_stock_mail_enabled'],
            'staff_mail' => ['staff_mail_new_order_enabled', 'staff_mail_new_contact_enabled', 'staff_mail_new_dealer_application_enabled', 'staff_mail_new_return_enabled', 'staff_mail_pending_transfer_enabled', 'staff_mail_low_rating_enabled'],
        ],
        'cart' => [
            'lifetime' => ['guest_ttl_days', 'member_ttl_days'],
            'lines' => ['room_names_enabled', 'room_suggestions', 'coupon_in_cart_enabled', 'saved_list_enabled', 'share_enabled'],
            'confirmation' => ['measure_confirmation_enabled', 'measure_confirmation_text'],
        ],
        'catalog' => [
            'catalog' => ['price_history_days', 'dimension_input_decimals', 'wizard_price_debounce_ms', 'size_units', 'wizard_preview_enabled', 'listing_sorts'],
            'pictures' => ['default_product_media_id', 'default_category_media_id'],
        ],
        'checkout' => [
            'checkout' => ['guest_checkout_enabled', 'order_note_max_length'],
        ],
        'contact' => [
            'channels' => ['phone_display', 'phone_e164', 'whatsapp_e164', 'email', 'live_chat_url', 'telegram_url'],
            'address' => ['address_neighbourhood', 'address_street', 'address_postal_code', 'address_district', 'address_city', 'address_country'],
            'map' => ['latitude', 'longitude', 'maps_share_url', 'maps_url', 'google_place_id'],
            'google' => ['google_rating', 'google_review_count', 'google_reviews_url'],
            'hours' => ['opening_hours', 'special_hours'],
            'notices' => ['holiday_notice', 'showroom_info'],
            'form' => ['form_enabled', 'callback_enabled', 'form_topics'],
        ],
        'documents' => [
            'documents' => ['internal_locale', 'qr_link_ttl_days'],
        ],
        'integrations' => [
            'measurement' => ['ga4_measurement_id', 'gtm_container_id', 'ahrefs_analytics_key', 'adsense_publisher_id', 'adsense_without_consent', 'meta_pixel_id', 'meta_capi_access_token'],
            'social' => ['instagram_user_id', 'instagram_access_token', 'instagram_cache_minutes', 'instagram_profile_url', 'social_profiles', 'social_order'],
            'merchant' => ['merchant_center_id', 'merchant_api_credentials', 'merchant_feed_basic_auth', 'ads_txt_lines'],
            'providers' => ['tcmb_evds_api_key', 'ai_provider', 'ai_model', 'ai_api_key', 'public_api_enabled'],
        ],
        'inventory' => [
            'inventory' => ['availability_cache_seconds', 'allow_backorder', 'backorder_fallback_lead_days', 'count_variance_threshold_basis_points'],
        ],
        'maintenance' => [
            'maintenance' => ['enabled', 'message', 'expected_return_at'],
        ],
        'orders' => [
            'orders' => ['complete_after_days', 'guest_link_ttl_days', 'number_prefix'],
        ],
        'pricing' => [
            'size' => ['max_quantity', 'size_step_mm', 'flat_price_area_mm2', 'atlas_sizes', 'receipt_size', 'receipt_mounting', 'grid_widths_cm', 'grid_heights_cm', 'calculator_examples'],
        ],
        'production' => [
            'production' => ['daily_cutoff_time', 'packing_days', 'measurement_wait_days', 'align_to_requested_date', 'qc_photo_required', 'cut_tolerance_mm', 'block_start_without_recipe'],
        ],
        'purchasing' => [
            'purchasing' => ['po_number_format', 'over_receipt_tolerance_basis_points', 'suggestion_run_time', 'consumption_window_days', 'reorder_multiplier', 'margin_alert_basis_points', 'margin_alert_window_days', 'labor_cost_per_line_minor'],
        ],
        'regions' => [
            'defaults' => ['base_currency', 'default_country', 'default_phone_country', 'detection_order', 'locale_countries', 'region_estimation_enabled'],
            'fx' => ['fx_provider', 'fx_rate_type', 'fx_margin_basis_points', 'fx_update_time', 'fx_stale_after_hours'],
        ],
        'retention' => [
            'requests' => ['privacy_request_response_days', 'purge_schedule', 'lawyer_confirmed_on'],
            'periods' => ['consent_proof_retention_years', 'cookie_consent_retention_years', 'order_personal_data_retention_years', 'service_record_retention_years', 'request_retention_years', 'installation_photo_retention_months', 'dealer_application_retention_years', 'buyer_key_retention_months', 'cod_refusal_retention_months'],
        ],
        'returns' => [
            'periods' => ['withdrawal_days', 'return_fees', 'defect_report_days', 'shipment_wait_days', 'min_warranty_months'],
            'destination' => ['return_address', 'return_carrier'],
            'form' => ['min_description_chars', 'max_photos', 'max_video_kilobytes'],
            'withdrawal' => ['online_withdrawal_enabled'],
            'guarantee' => ['measure_guarantee_enabled', 'measure_guarantee_days', 'measure_guarantee_max_units', 'measure_guarantee_terms'],
        ],
        'reviews' => [
            'reviews' => ['title_max_chars', 'body_min_chars', 'body_max_chars', 'max_photos', 'question_max_chars'],
        ],
        'search' => [
            'search' => ['suggest_min_chars', 'suggest_debounce_ms', 'suggest_limit_per_group', 'typo_trigger_max_results', 'typo_max_distance', 'max_query_length'],
            'content' => ['content_types'],
            'popular' => ['popular_pinned', 'popular_hidden', 'popular_cache_seconds'],
            'idle' => ['recent_max_items', 'idle_product_count', 'idle_category_count'],
        ],
        'security' => [
            'access' => ['admin_path', 'mfa_required_roles', 'session_lifetime_minutes', 'security_contact'],
            'limits' => ['rate_limits'],
            'verification' => ['otp_ttl_minutes', 'otp_max_attempts', 'otp_max_sends', 'otp_send_window_minutes', 'email_verification_required', 'honeypot_min_seconds', 'turnstile_enabled', 'turnstile_site_key', 'turnstile_secret_key'],
            'uploads' => ['upload_max_kilobytes', 'allowed_upload_mimes', 'svg_upload_enabled'],
        ],
        'tax' => [
            'display' => ['prices_include_tax', 'show_vat_notice', 'show_vat_notice_in_catalog', 'show_gross_beside_net'],
        ],
    ];

    /** The section that closes the page for every property the group's layout does not list. */
    public const string REST = 'other';
}
