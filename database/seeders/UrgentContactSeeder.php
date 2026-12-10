<?php

namespace Database\Seeders;

use App\Models\UrgentContact;
use Illuminate\Database\Seeder;

class UrgentContactSeeder extends Seeder
{
    public function run(): void
    {
        if (UrgentContact::exists()) {
            return;
        }

        $contacts = [
            [
                'title' => 'BiT Campus Security & Emergency Desk',
                'office' => 'Campus Security Directorate',
                'phone' => '+251 58 220 0111',
                'email' => 'security@bit.edu.et',
                'location' => 'Main Gate Security Post, BiT Campus',
                'hours' => '24/7 Immediate Response',
                'description' => 'Call immediately for physical safety threats, campus emergencies, or urgent security assistance.',
                'pathway_type' => UrgentContact::PATHWAY_URGENT,
                'sort_order' => 1,
            ],
            [
                'title' => 'BiT Student Health Clinic',
                'office' => 'Campus Health & Medical Services',
                'phone' => '+251 58 220 0222',
                'email' => 'clinic@bit.edu.et',
                'location' => 'Near Student Dormitory Block B',
                'hours' => '24/7 Medical Triage',
                'description' => 'Urgent medical care, first aid, and emergency health referrals for BiT students.',
                'pathway_type' => UrgentContact::PATHWAY_URGENT,
                'sort_order' => 2,
            ],
            [
                'title' => 'Counseling, Gender & Anti-Harassment Office',
                'office' => 'Student Support & Wellbeing Center',
                'phone' => '+251 58 220 0333',
                'email' => 'wellbeing@bit.edu.et',
                'location' => 'Administration Building, Ground Floor Room 12',
                'hours' => 'Mon–Fri, 8:00 AM – 5:30 PM',
                'description' => 'Confidential support for emotional distress, harassment, or gender-based safety concerns.',
                'pathway_type' => UrgentContact::PATHWAY_URGENT,
                'sort_order' => 3,
            ],
            [
                'title' => 'Office of the Dean of Students (Independent Review)',
                'office' => 'BiT Dean of Students',
                'phone' => '+251 58 220 0444',
                'email' => 'dean.students@bit.edu.et',
                'location' => 'Administration Building, 2nd Floor Room 204',
                'hours' => 'Mon–Fri, 8:30 AM – 5:00 PM',
                'description' => 'Direct university escalation outside the Students’ Union for complaints involving Union conduct, governance, or unresolved retaliation.',
                'pathway_type' => UrgentContact::PATHWAY_INDEPENDENT,
                'sort_order' => 4,
            ],
            [
                'title' => 'Institutional Ethics & Ombuds Desk',
                'office' => 'Bahir Dar University Ethics Directorate (BiT Desk)',
                'phone' => '+251 58 220 0555',
                'email' => 'ethics.ombuds@bit.edu.et',
                'location' => 'Academic Senate Wing, Room 108',
                'hours' => 'Mon–Fri, 8:30 AM – 5:00 PM',
                'description' => 'Independent oversight channel for impartiality, misconduct, or Students’ Union accountability complaints.',
                'pathway_type' => UrgentContact::PATHWAY_INDEPENDENT,
                'sort_order' => 5,
            ],
        ];

        foreach ($contacts as $contact) {
            UrgentContact::create(array_merge($contact, ['is_active' => true]));
        }
    }
}
