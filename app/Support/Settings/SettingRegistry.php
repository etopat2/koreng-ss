<?php

declare(strict_types=1);

namespace App\Support\Settings;

final class SettingRegistry
{
    /** @var array<string, SettingDefinition> */
    private array $definitions = [];

    public function __construct()
    {
        $entries = [
            ['brand.logo.crest', 'brand', 'string', '/brand/koreng-crest.svg', 'School crest', 'Crest used on reports and the portal.', 'nullable|string|max:2048', true],
            ['brand.logo.horizontal', 'brand', 'string', '/brand/koreng-logo-horizontal.svg', 'Horizontal logo', 'Wide school logo.', 'nullable|string|max:2048', true],
            ['brand.logo.mark', 'brand', 'string', '/brand/koreng-mark.svg', 'Logo mark', 'Compact school mark.', 'nullable|string|max:2048', true],
            ['brand.tagline', 'brand', 'string', 'Unity Fosters Change', 'Tagline', 'Short public school message.', 'nullable|string|max:160', true],
            ['brand.strapline', 'brand', 'string', '', 'Strapline', 'Optional supporting message.', 'nullable|string|max:160', true],
            ['brand.colours', 'brand', 'array', config('kss.brand.colors', []), 'Brand colours', 'School colours from the approved palette.', 'array', true],
            ['brand.primary_colour', 'brand', 'string', '#C8203F', 'Primary colour', 'Approved brand colour.', 'regex:/^#[0-9A-Fa-f]{6}$/', true],
            ['brand.font', 'brand', 'string', 'source-sans-3', 'Font', 'Font from the approved school list.', 'in:poppins,source-sans-3,source-serif-4,system', true],
            ['brand.letterhead_lines', 'brand', 'array', [], 'Letterhead lines', 'Lines printed above school documents.', 'array|max:6', true],
            ['brand.signature_image', 'brand', 'string', '', 'Signature image', 'School head signature used on approved reports.', 'nullable|string|max:2048', false],
            ['brand.stamp_image', 'brand', 'string', '', 'Stamp image', 'School stamp used on approved documents.', 'nullable|string|max:2048', false],
            ['school.name', 'school', 'string', 'Koreng Secondary School', 'School name', 'Official school name.', 'required|string|max:255', true],
            ['school.short_name', 'school', 'string', 'Koreng SS', 'Short name', 'Short school name used in compact headers.', 'nullable|string|max:80', true],
            ['school.motto', 'school', 'string', 'Unity Fosters Change', 'School motto', 'Official school motto.', 'nullable|string|max:160', true],
            ['school.established_year', 'school', 'integer', 2017, 'Established year', 'Year the school opened.', 'nullable|integer|between:1900,2100', true],
            ['school.village', 'school', 'string', 'Koreng Village', 'Village', 'Village where the school is located.', 'nullable|string|max:120', true],
            ['school.parish', 'school', 'string', 'Koreng Parish', 'Parish', 'Parish where the school is located.', 'nullable|string|max:120', true],
            ['school.sub_county', 'school', 'string', 'Kangole Sub-county', 'Sub-county', 'Sub-county where the school is located.', 'nullable|string|max:120', true],
            ['school.district', 'school', 'string', 'Bukedea District', 'District', 'District where the school is located.', 'nullable|string|max:120', true],
            ['school.country', 'school', 'string', 'Uganda', 'Country', 'Country where the school is located.', 'nullable|string|max:120', true],
            ['school.address', 'school', 'string', 'Koreng Village, Koreng Parish, Kangole Sub-county, Bukedea District, Uganda', 'School address', 'School postal and physical address.', 'nullable|string|max:500', true],
            ['school.phone', 'school', 'string', '', 'School phone', 'Main school phone.', 'nullable|string|max:40', true],
            ['school.alternate_phone', 'school', 'string', '', 'Alternate school phone', 'Second school phone number.', 'nullable|string|max:40', true],
            ['school.email', 'school', 'string', '', 'School email', 'Main school email.', 'nullable|email|max:255', true],
            ['school.secretary_email', 'school', 'string', '', 'Secretary email', 'Address for public website enquiries.', 'nullable|email|max:255', false],
            ['school.map_pin', 'school', 'string', '', 'Map pin', 'Latitude,longitude for the school.', 'nullable|string|max:100', true],
            ['school.centre_number', 'school', 'string', '', 'Centre number', 'UNEB centre number.', 'nullable|string|max:40', false],
            ['school.emis_number', 'school', 'string', '', 'EMIS number', 'Ministry EMIS number.', 'nullable|string|max:40', false],
            ['school.hours', 'school', 'array', [], 'School hours', 'Usual school opening hours.', 'array', false],
            ['school.vision', 'school', 'string', '', 'Vision', 'School vision statement.', 'nullable|string|max:2000', true],
            ['school.mission', 'school', 'string', '', 'Mission', 'School mission statement.', 'nullable|string|max:2000', true],
            ['school.values', 'school', 'array', [], 'School values', 'Values shown on school materials.', 'array', true],
            ['school.history', 'school', 'string', '', 'School history', 'Short account of the school story.', 'nullable|string|max:4000', true],
            ['school.social_links', 'school', 'array', [], 'Social links', 'Public school social media links.', 'array', true],
            ['school.confirmation_items', 'school', 'array', ['Confirm official contacts', 'Confirm UNEB centre number', 'Confirm EMIS number', 'Confirm school vision and mission'], 'Needs school confirmation', 'Items an editor should confirm with school leadership before publishing.', 'array', false],
            ['school.website_domain', 'school', 'string', '', 'Website domain', 'School domain when registered.', 'nullable|string|max:255', true],
            ['website.hero_heading', 'website', 'string', 'Unity Fosters Change', 'Homepage headline', 'Main message shown on the public homepage.', 'required|string|max:160', true],
            ['website.hero_intro', 'website', 'string', 'A community school bringing secondary education closer to families in Bukedea.', 'Homepage introduction', 'Short introduction shown beside the school photo.', 'required|string|max:500', true],
            ['website.hero_photo_url', 'website', 'string', '', 'Homepage photo URL', 'Use an approved public school image URL.', 'nullable|string|max:2048', true],
            ['website.hero_photo_alt', 'website', 'string', 'Koreng Secondary School', 'Homepage photo description', 'Describe the approved school photo for screen readers.', 'nullable|string|max:255', true],
            ['website.hero_photo_caption', 'website', 'string', '', 'Homepage photo caption', 'Optional caption below the homepage photo.', 'nullable|string|max:255', true],
            ['website.hero_primary_label', 'website', 'string', 'Ask about admission', 'Main homepage button', 'Label for the admissions button.', 'required|string|max:60', true],
            ['website.hero_secondary_label', 'website', 'string', 'Meet the school', 'Second homepage button', 'Label for the school information button.', 'required|string|max:60', true],
            ['website.show_figures', 'website', 'boolean', true, 'Show school figures', 'Show the school-at-a-glance strip.', 'boolean', true],
            ['website.show_story', 'website', 'boolean', true, 'Show story teaser', 'Show the school story preview.', 'boolean', true],
            ['website.show_values', 'website', 'boolean', true, 'Show why Koreng', 'Show the school values cards.', 'boolean', true],
            ['website.show_events', 'website', 'boolean', true, 'Show upcoming events', 'Show upcoming school events.', 'boolean', true],
            ['website.show_news', 'website', 'boolean', true, 'Show latest news', 'Show recent published news.', 'boolean', true],
            ['website.show_vacancies', 'website', 'boolean', true, 'Show vacancies', 'Show open vacancies.', 'boolean', true],
            ['website.show_gallery', 'website', 'boolean', true, 'Show gallery teaser', 'Show the school gallery preview.', 'boolean', true],
            ['website.show_partners', 'website', 'boolean', true, 'Show partners', 'Show school partners.', 'boolean', true],
            ['website.show_cta', 'website', 'boolean', true, 'Show contact banner', 'Show the contact and support banner.', 'boolean', true],
            ['website.news_count', 'website', 'integer', 3, 'Homepage news count', 'Number of recent stories to show.', 'integer|between:1,6', true],
            ['website.vacancy_count', 'website', 'integer', 2, 'Homepage vacancy count', 'Number of open roles to show.', 'integer|between:1,4', true],
            ['calendar.academic_year_start_month', 'calendar', 'integer', 2, 'Academic year start month', 'Month that starts the school year.', 'integer|between:1,12', false],
            ['academics.stages', 'academics', 'array', ['O', 'A'], 'School stages', 'Stages offered by the school.', 'array', false],
            ['academics.active_levels', 'academics', 'array', ['S1', 'S2', 'S3', 'S4'], 'Active levels', 'Levels currently taking learners.', 'array', false],
            ['academics.class_colour_strict', 'academics', 'boolean', false, 'Require unique class colours', 'When on, a class cannot use a colour already assigned in the same academic year.', 'boolean', false],
            ['assessment.configuration', 'assessment', 'array', ['version' => 1, 'types' => [['code' => 'CA', 'name' => 'Coursework', 'weight' => 40], ['code' => 'EXAM', 'name' => 'End of term exam', 'weight' => 60]], 'scales' => ['percentage', 'competency_0_3'], 'aggregation' => 'weighted_average'], 'Assessment configuration', 'Assessment types, weights, scales and aggregation preview. The marks engine remains scheduled for Phase 3.', 'array', false],
            ['workflows.approvals', 'workflows', 'array', [], 'Approval chains', 'Ordered approval roles for school workflows.', 'array', false],
            ['workflows.student_application_form', 'workflows', 'array', [], 'Student application form', 'Editable student application fields and required documents.', 'array', false],
            ['workflows.admission_documents', 'workflows', 'array', ['Birth certificate or baptism card'], 'Required admission documents', 'Documents families should prepare for an application.', 'array', false],
            ['workflows.staff_application_form', 'workflows', 'array', [], 'Staff application form', 'Editable staff application fields and required documents.', 'array', false],
            ['workflows.interview_rubric', 'workflows', 'array', [['key' => 'academic_readiness', 'label' => 'Academic readiness', 'maximum' => 50], ['key' => 'communication', 'label' => 'Communication', 'maximum' => 25], ['key' => 'curiosity', 'label' => 'Curiosity and interest', 'maximum' => 25]], 'Interview rubric', 'Interview criteria and maximum marks for applicant scoring.', 'array', false],
            ['students.admission_format', 'students', 'string', 'KSS/{YY}/{SEQ:4}', 'Admission number format', 'Format used for new official student numbers. Supported placeholders: {YY}, {SEQ}, {SEQ:4}, {SEQ:5}.', 'required|string|max:80', false],
            ['students.promotion_undo_hours', 'students', 'integer', 24, 'Promotion undo window', 'Hours during which a promotion can be undone by authorised staff.', 'integer|between:1,72', false],
            ['localisation.labels', 'localisation', 'array', [], 'School label dictionary', 'Editable school terms used by the interface and public pages.', 'array', true],
            ['features.boarding.enabled', 'features', 'boolean', true, 'Boarding', 'Show boarding tools and fee items.', 'boolean', false],
            ['features.sms.enabled', 'features', 'boolean', false, 'SMS', 'Enable the SMS workspace.', 'boolean', false],
            ['features.sms.live_enabled', 'features', 'boolean', false, 'Live SMS', 'Allow messages to be sent to the provider.', 'boolean', false],
            ['features.alevel.enabled', 'features', 'boolean', false, 'A-Level', 'Enable S5 and S6 workflows.', 'boolean', false],
            ['features.library.enabled', 'features', 'boolean', false, 'Library', 'Enable library tools.', 'boolean', false],
            ['features.health.enabled', 'features', 'boolean', false, 'Health', 'Enable health tools.', 'boolean', false],
            ['features.inventory.enabled', 'features', 'boolean', false, 'Inventory', 'Enable inventory tools.', 'boolean', false],
            ['features.transport.enabled', 'features', 'boolean', false, 'Transport', 'Enable transport tools.', 'boolean', false],
            ['features.alumni.enabled', 'features', 'boolean', false, 'Alumni', 'Enable alumni tools.', 'boolean', false],
            ['features.donations.enabled', 'features', 'boolean', false, 'Donations', 'Enable donation tools.', 'boolean', false],
            ['boarding.enabled', 'boarding', 'boolean', true, 'Boarding', 'Show boarding tools and fee items.', 'boolean', false],
            ['sms.enabled', 'sms', 'boolean', false, 'SMS', 'Enable the SMS workspace.', 'boolean', false],
            ['sms.live_enabled', 'sms', 'boolean', false, 'Live SMS', 'Allow messages to be sent to the provider.', 'boolean', false],
            ['alevel.enabled', 'academics', 'boolean', false, 'A-Level', 'Enable S5 and S6 workflows.', 'boolean', false],
            ['sms.provider', 'sms', 'string', 'africas_talking', 'SMS provider', 'Provider adapter used when live SMS is enabled.', 'in:africas_talking', false],
            ['sms.sender_id', 'sms', 'string', 'KORENGSS', 'Sender ID', 'Sender name shown to families.', 'string|max:11', false],
            ['sms.environment', 'sms', 'string', 'sandbox', 'SMS environment', 'Use the provider sandbox or production account.', 'in:sandbox,production', false],
            ['sms.username', 'sms', 'string', '', 'Africa\'s Talking username', 'Provider username.', 'nullable|string|max:255', false, true],
            ['sms.api_key', 'sms', 'string', '', 'Africa\'s Talking API key', 'Provider API key.', 'nullable|string|max:4096', false, true],
            ['sms.delivery_report_secret', 'sms', 'string', '', 'Delivery report secret', 'Secret used to verify delivery callbacks.', 'nullable|string|max:4096', false, true],
            ['sms.price_per_sms_ugx', 'sms', 'integer', 0, 'Price per SMS', 'Estimated provider price for one message in UGX.', 'integer|min:0', false],
            ['sms.quiet_hours', 'sms', 'array', ['start' => '20:00', 'end' => '07:00'], 'Quiet hours', 'Times when messages should wait.', 'array', false],
            ['sms.daily_cap', 'sms', 'integer', 100, 'Daily message limit', 'Maximum SMS messages sent in one school day.', 'integer|between:1,10000', false],
            ['sms.opt_out_numbers', 'sms', 'array', [], 'SMS opt-out list', 'Uganda numbers that must not receive text messages.', 'array|max:20000', false],
            ['sms.templates', 'sms', 'array', [
                ['event' => 'fee_payment_received', 'name' => 'Fee payment received', 'text' => '{{school.name}}: We received your payment. Thank you.', 'enabled' => false],
                ['event' => 'balance_reminder', 'name' => 'Balance reminder', 'text' => '{{school.name}}: Please contact the office about your school account.', 'enabled' => false],
                ['event' => 'absence_alert', 'name' => 'Absence alert', 'text' => '{{school.name}}: Please contact the office about today’s attendance.', 'enabled' => false],
                ['event' => 'admission_outcome', 'name' => 'Admission outcome', 'text' => '{{school.name}}: Please contact the school office about your application.', 'enabled' => false],
                ['event' => 'results_ready', 'name' => 'Results ready', 'text' => '{{school.name}}: Results are ready at the school office.', 'enabled' => false],
                ['event' => 'vacancy_closing', 'name' => 'Vacancy closing', 'text' => '{{school.name}}: A vacancy you viewed is closing soon.', 'enabled' => false],
                ['event' => 'leave_decision', 'name' => 'Leave decision', 'text' => '{{school.name}}: There is an update to your leave request.', 'enabled' => false],
                ['event' => 'password_reset', 'name' => 'Password reset', 'text' => '{{school.name}}: Your account password was reset. Contact the office if this was not you.', 'enabled' => false],
                ['event' => 'general_notice', 'name' => 'General school notice', 'text' => '{{school.name}}: ', 'enabled' => true],
            ], 'SMS templates', 'Message patterns for school events; do not include marks or other sensitive details.', 'array|max:50', false],
            ['sms.callback_url', 'sms', 'string', '', 'Delivery report URL', 'Address to give the provider for delivery updates.', 'nullable|url|max:2048', false],
            ['sms.last_test_at', 'sms', 'string', '', 'Last successful test', 'Most recent successful provider test time.', 'nullable|date', false],
            ['schoolpay.live_enabled', 'schoolpay', 'boolean', false, 'Live SchoolPay sync', 'Allow the scheduled job to contact SchoolPay.', 'boolean', false],
            ['schoolpay.school_code', 'schoolpay', 'string', '', 'SchoolPay school code', 'Code provided by SchoolPay for this school.', 'nullable|regex:/^[0-9]{3,20}$/', false],
            ['schoolpay.api_password', 'schoolpay', 'string', '', 'SchoolPay API password', 'Encrypted provider password. It is never shown again.', 'nullable|string|max:4096', false, true],
            ['schoolpay.base_url', 'schoolpay', 'string', 'https://schoolpay.co.ug', 'SchoolPay base URL', 'Provider address; keep the documented default unless SchoolPay confirms another.', 'required|url|max:2048', false],
            ['schoolpay.sync_interval_minutes', 'schoolpay', 'integer', 15, 'Sync interval', 'Minutes between automatic checks.', 'integer|between:5,1440', false],
            ['schoolpay.look_back_days', 'schoolpay', 'integer', 7, 'Look-back days', 'Days to include in each provider check (maximum 31).', 'integer|between:1,31', false],
            ['schoolpay.last_test_at', 'schoolpay', 'string', '', 'Last successful test', 'Most recent successful provider connection test.', 'nullable|date', false],
            ['fees.currency', 'localisation', 'string', 'UGX', 'Currency', 'School currency.', 'in:UGX', false],
            ['fees.allow_partial_payments', 'fees', 'boolean', true, 'Allow part payments', 'Let families pay an invoice in parts.', 'boolean', false],
            ['fees.receipt_prefix', 'fees', 'string', 'KSS', 'Receipt prefix', 'Prefix for receipt numbers.', 'string|max:12', false],
            ['reports.grading_scheme', 'reports', 'string', 'G2', 'Default grading scheme', 'Default scheme for new levels.', 'in:G1,G2,G3', false],
            ['reports.report_format', 'reports', 'string', 'R1', 'Default report format', 'Default report layout.', 'in:R1,R2,R3,R4', false],
            ['reports.level_schemes', 'reports', 'array', [], 'Grading scheme by level', 'Selected scheme for each level and year.', 'array', false],
            ['reports.level_formats', 'reports', 'array', [], 'Report format by level', 'Selected report format for each level and year.', 'array', false],
            ['security.password_min_length', 'security', 'integer', 12, 'Minimum password length', 'Minimum number of characters.', 'integer|between:8,128', false],
            ['security.session_minutes', 'security', 'integer', 120, 'Session length', 'Minutes before a session expires.', 'integer|between:5,43200', false],
            ['security.pin_length', 'security', 'integer', 4, 'Offline PIN length', 'PIN length must be 4 to 6 digits.', 'integer|between:4,6', false],
            ['security.idle_lock_minutes', 'security', 'integer', 5, 'Idle lock', 'Minutes before the portal locks.', 'integer|between:1,120', false],
            ['security.two_step_options', 'security', 'array', ['email', 'authenticator'], 'Two-step options', 'Ways staff can confirm sign-in.', 'array', false],
            ['sync.metered_mode', 'sync', 'boolean', true, 'Save mobile data', 'Pause large uploads on metered connections.', 'boolean', false],
            ['sync.max_upload_mb', 'sync', 'integer', 5, 'Maximum upload size', 'Maximum size for a single upload.', 'integer|between:1,100', false],
            ['privacy.student_retention_years', 'privacy', 'integer', 7, 'Student record retention', 'Years to keep former student records.', 'integer|between:1,100', false],
            ['privacy.public_photo_default', 'privacy', 'boolean', false, 'Public photo default', 'Whether new learner photos can appear publicly.', 'boolean', false],
            ['privacy.cookie_notice', 'privacy', 'string', 'We use essential site storage and remember your privacy choice.', 'Cookie choice message', 'Text shown beside the privacy choice buttons.', 'required|string|max:500', true],
            ['privacy.policy_version', 'privacy', 'string', '1', 'Privacy notice version', 'Version recorded when a visitor chooses cookie settings.', 'required|string|max:40', false],
            ['localisation.date_format', 'localisation', 'string', 'd/m/Y', 'Date format', 'Format used for dates.', 'in:d/m/Y,Y-m-d', true],
            ['localisation.number_format', 'localisation', 'string', 'en-UG', 'Number format', 'Number formatting locale.', 'in:en-UG,en-US', true],
            ['localisation.timezone', 'localisation', 'string', 'Africa/Kampala', 'Time zone', 'School time zone.', 'timezone', true],
            ['setup.current_step', 'setup', 'integer', 0, 'Setup progress', 'Current first-run setup step.', 'integer|between:0,10', false],
            ['setup.completed', 'setup', 'boolean', false, 'Setup complete', 'Whether first-run setup has been completed.', 'boolean', false],
            ['setup.skipped_steps', 'setup', 'array', [], 'Skipped setup steps', 'Optional setup steps skipped by the administrator.', 'array', false],
        ];

        foreach ($entries as $entry) {
            [$key, $group, $type, $default, $label, $help, $rule, $public, $sensitive] = array_pad($entry, 9, false);
            $this->definitions[$key] = new SettingDefinition($key, $group, $type, $default, $label, $help, ['value' => $rule], 'settings.manage', $public, $sensitive);
        }

        foreach (config('kss.brand.colors', []) as $token => $default) {
            if ($token === 'white') {
                continue;
            }
            $key = 'brand.colors.'.$token;
            $this->definitions[$key] = new SettingDefinition($key, 'brand', 'string', $default, 'Brand colour: '.str_replace('-', ' ', $token), 'Colour token used across the school website and portal.', ['value' => 'regex:/^#[0-9A-Fa-f]{6}$/'], 'settings.manage', true, false);
        }
    }

    public function get(string $key): ?SettingDefinition
    {
        return $this->definitions[$key] ?? null;
    }

    public function canonicalKey(string $key): string
    {
        return [
            'boarding.enabled' => 'features.boarding.enabled',
            'sms.enabled' => 'features.sms.enabled',
            'sms.live_enabled' => 'features.sms.live_enabled',
            'alevel.enabled' => 'features.alevel.enabled',
        ][$key] ?? $key;
    }

    /** @return array<string, SettingDefinition> */
    public function group(string $group): array
    {
        return array_filter($this->definitions, fn (SettingDefinition $definition): bool => $definition->group === $group);
    }

    /** @return array<string, SettingDefinition> */
    public function all(): array
    {
        return $this->definitions;
    }
}
