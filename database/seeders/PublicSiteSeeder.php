<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PublicSiteSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::current();
        if (! $school) {
            return;
        }

        $pages = [
            'about' => ['About Koreng', 'A community school built so children can learn closer to home.', [['Our story', 'Koreng Secondary School was founded in 2017 as a community initiative to spare children long daily journeys to schools in neighbouring sub-counties. Rev. Michael Okwakol championed the effort, with support from Embrace Uganda, ACEM and the three sister parishes of Koreng, Kamailuk and Kadacar.'], ['Our vision and mission', 'Our vision and mission statements are being confirmed by the school leadership. This space is ready for the approved wording.'], ['Our values', 'Community, care, learning and service guide our work. The school is confirming its formal values.']]],
            'history' => ['Our History', 'The story of a community school growing with its families.', [['2017 · A community beginning', 'Koreng Secondary School was founded to bring secondary education closer to children in the area. Koreng Primary School lent rooms for the first S.1 and S.2 classes.'], ['2020 · A pause', 'The March 2020 COVID-19 lockdown halted school activities.'], ['2024 · Learning resumes', 'The school resumed learning and welcomed a second UCE cohort.'], ['Today · Growing together', 'The school teaches up to S.4 and has two blocks of two classrooms, offices and latrines.']]],
            'academics' => ['Academics', 'Learning at Koreng Secondary School.', [['O-Level learning', 'The school currently teaches S.1 to S.4. Subject choices and availability are reviewed by the school.'], ['Subjects', 'English, Mathematics, Sciences, Humanities and practical subjects form a broad foundation. Please contact the school for the current subject list.']]],
            'admissions' => ['Admissions', 'Find out how to ask about a place at Koreng Secondary School.', [['How to enquire', 'Contact the school office to ask about available places, entry requirements and the documents to bring. Dates and requirements are confirmed by the school each year.'], ['Visit the school', 'The school is in Koreng Village, Bukedea District. Please call ahead to arrange a visit.']]],
            'fees' => ['Fees information', 'Ask the school office for current fees and payment guidance.', [['Fees and payments', 'Fee amounts and due dates can change. Contact the school office for the current fee schedule. Never send money to a personal number unless the school has confirmed it.']]],
            'student-life' => ['Student life', 'A welcoming place to learn, contribute and grow.', [['Houses and clubs', 'House and club activities are being organised. Ask the school for the latest opportunities.'], ['Community', 'Koreng has grown through the work of families, local leaders and partners.']]],
            'results' => ['Results', 'School results information.', [['Results checker', 'The secure results checker will be available when the school publishes results online. Contact the school office for help with results.']]],
            'friends-and-partners' => ['Friends and Partners', 'Koreng has grown through the support of its community and partners.', [['Partners', 'ACEM and Embrace Uganda supported the school. Local leaders and the three sister parishes of Koreng, Kamailuk and Kadacar contributed to its growth.'], ['A gift of land', 'The Ojilong family generously gave land for the school.']]],
            'support-koreng' => ['Support Koreng', 'Join the community helping young people learn closer to home.', [['Give or sponsor', 'For donation, sponsorship and bursary enquiries, please contact the school office. Approved payment details and impact reports will be shared directly by the school.']]],
            'privacy' => ['Privacy', 'How Koreng Secondary School handles information shared through this website.', [['Website enquiries', 'We use the details you send to respond to your enquiry and keep a record for the school office. Please do not include sensitive personal information in a general enquiry. Contact the school to ask about your information.'], ['Cookies', 'This website uses essential technologies to display pages and remember pages you have visited for offline access.']]],
        ];
        foreach ($pages as $slug => [$title, $description, $blocks]) {
            $pageId = DB::table('cms_pages')->where('slug', $slug)->value('id') ?? (string) Str::ulid();
            DB::table('cms_pages')->updateOrInsert(['slug' => $slug], [
                'id' => $pageId, 'school_id' => $school->id, 'title' => $title,
                'meta_description' => $description, 'status' => 'published', 'updated_at' => now(), 'created_at' => now(),
            ]);
            foreach ($blocks as $index => [$heading, $body]) {
                $needsConfirmation = in_array($slug, ['history', 'academics', 'admissions', 'fees', 'student-life', 'results', 'support-koreng', 'privacy'], true)
                    || in_array(mb_strtolower($heading), ['our vision and mission', 'our values'], true);
                $existingData = DB::table('cms_page_blocks')->where('page_id', $pageId)->where('sort_order', $index)->value('data');
                DB::table('cms_page_blocks')->updateOrInsert(['page_id' => $pageId, 'sort_order' => $index], [
                    'id' => DB::table('cms_page_blocks')->where('page_id', $pageId)->where('sort_order', $index)->value('id') ?? (string) Str::ulid(),
                    'school_id' => $school->id,
                    'type' => 'text', 'heading' => $heading, 'body' => $body, 'data' => $existingData ?? json_encode(['needs_school_confirmation' => $needsConfirmation]), 'updated_at' => now(), 'created_at' => now(),
                ]);
            }
        }
        foreach ([['acem', 'ACEM', 'Community and education partner'], ['embrace-uganda', 'Embrace Uganda', 'Partner supporting local education'], ['community', 'Koreng, Kamailuk and Kadacar', 'Three sister parishes whose contributions helped build the school'], ['ojilong-family', 'The Ojilong family', 'Kindly gave land for the school']] as [$slug, $title, $description]) {
            DB::table('cms_partners')->updateOrInsert(['slug' => $slug], [
                'id' => DB::table('cms_partners')->where('slug', $slug)->value('id') ?? (string) Str::ulid(),
                'school_id' => $school->id, 'title' => $title, 'description' => $description,
                'is_public' => true, 'updated_at' => now(), 'created_at' => now(),
            ]);
        }
    }
}
