<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'dc_name' => 'Deputy Commissioner, Dhanbad',
            'dc_name_hi' => 'उपायुक्त, धनबाद',
            'dc_designation' => 'Deputy Commissioner & District Magistrate, Dhanbad',
            'dc_designation_hi' => 'उपायुक्त एवं जिला दण्डाधिकारी, धनबाद',
            'dc_photo' => null,
            'intro_hi' => 'धनबाद जिले के नागरिक अपनी समस्या, भूमि संबंधी विषय या अन्य आवश्यक कार्य के लिए उपायुक्त महोदय से प्रत्यक्ष अथवा वीडियो कॉल के माध्यम से मिलने का समय ऑनलाइन बुक कर सकते हैं।',
            'intro_en' => 'Citizens of Dhanbad district can request an in-person or video call appointment with the Deputy Commissioner online for grievances, land matters, or official assistance.',
            'office_address' => 'Collectorate Building, Dhanbad, Jharkhand - 826001',
            'office_address_hi' => 'समाहरणालय भवन, धनबाद, झारखंड - 826001',
            'office_email' => 'dc-dhn@nic.in',
            'office_phone' => '0326-2311200',
            'official_website' => 'https://dhanbad.nic.in',
        ];

        foreach ($defaults as $key => $value) {
            SiteSetting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }
    }
}
