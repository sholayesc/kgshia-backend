<?php

namespace Database\Seeders;

use App\Models\{Plan, Hospital, Admin};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PlansSeeder::class,
            HospitalsSeeder::class,
            AdminSeeder::class,
        ]);
    }
}

// ═══════════════════════════════════════════════════════════════
// database/seeders/PlansSeeder.php
// ═══════════════════════════════════════════════════════════════
class PlansSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug'          => 'civil-servant',
                'name'          => 'Civil Servant Plan',
                'target'        => 'State & Local Government employees',
                'description'   => 'Comprehensive healthcare for Kogi State civil servants.',
                'price_monthly' => 250_000,   // ₦2,500 in kobo
                'price_annual'  => 3_000_000, // ₦30,000 in kobo
                'features'      => [
                    'Outpatient & inpatient care',
                    'Surgical procedures covered',
                    'Maternal & child healthcare',
                    'Essential medicines (NEML)',
                    'Lab tests & diagnostics',
                    'Specialist referrals',
                    'Emergency care 24/7',
                ],
            ],
            [
                'slug'            => 'tiship',
                'name'            => 'TISHIP Student Plan',
                'target'          => 'Tertiary institution students',
                'description'     => 'Affordable coverage for students at Kogi institutions.',
                'price_semester'  => 50_000,   // ₦500 in kobo
                'price_annual'    => 100_000,  // ₦1,000 in kobo
                'features'        => [
                    'Full student health package',
                    'Campus clinic & referrals',
                    'Emergency care nationwide',
                    'Mental health support',
                    'Preventive care & immunizations',
                    'Eye tests & glasses subsidy',
                    'Dental basic care',
                ],
            ],
            [
                'slug'          => 'informal-sector',
                'name'          => 'Informal Sector Plan',
                'target'        => 'Traders, farmers & artisans',
                'description'   => 'Family-friendly coverage for informal sector workers.',
                'price_monthly' => 150_000,   // ₦1,500 in kobo
                'price_annual'  => 1_800_000, // ₦18,000 in kobo
                'features'      => [
                    'Family coverage (up to 4 members)',
                    'Primary healthcare access',
                    'Maternal & child healthcare',
                    'Essential medicines',
                    'USSD enrollment option',
                    'Lab tests & diagnostics',
                    'Community health worker support',
                ],
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }

        $this->command->info('✅ Plans seeded (3 plans)');
    }
}

// ═══════════════════════════════════════════════════════════════
// database/seeders/HospitalsSeeder.php
// ═══════════════════════════════════════════════════════════════
class HospitalsSeeder extends Seeder
{
    public function run(): void
    {
        $hospitals = [
            [
                'code'     => 'KGS-H-001',
                'name'     => 'Kogi State Specialist Hospital',
                'lga'      => 'Lokoja',
                'address'  => 'Ganaja Road, Lokoja, Kogi State',
                'phone'    => '08100000001',
                'email'    => 'kssh@kogistategov.ng',
                'type'     => ['general', 'specialist', 'tertiary'],
                'services' => ['Outpatient', 'Inpatient', 'Surgery', 'ICU', 'Maternity', 'Laboratory'],
                'hours'    => '24/7',
                'lat'      => 7.803, 'lng' => 6.733,
            ],
            [
                'code'     => 'KGS-H-002',
                'name'     => 'Federal Medical Centre Lokoja',
                'lga'      => 'Lokoja',
                'address'  => 'PMB 1157, Adankolo, Lokoja',
                'phone'    => '08100000002',
                'email'    => 'fmclokoja@fmcng.gov.ng',
                'type'     => ['general', 'tertiary', 'specialist'],
                'services' => ['Outpatient', 'Inpatient', 'Surgery', 'Emergency', 'Oncology'],
                'hours'    => '24/7',
                'lat'      => 7.799, 'lng' => 6.740,
            ],
            [
                'code'     => 'KGS-H-003',
                'name'     => 'ECWA Evangel Hospital Okene',
                'lga'      => 'Okene',
                'address'  => 'Hospital Road, Okene, Kogi State',
                'phone'    => '08100000003',
                'type'     => ['general', 'maternity'],
                'services' => ['Outpatient', 'Inpatient', 'Maternity', 'Paediatrics', 'Laboratory'],
                'hours'    => '7am–10pm',
                'lat'      => 7.558, 'lng' => 6.237,
            ],
            [
                'code'     => 'KGS-H-004',
                'name'     => 'Ankpa General Hospital',
                'lga'      => 'Ankpa',
                'address'  => 'Main Street, Ankpa, Kogi State',
                'phone'    => '08100000004',
                'type'     => ['general', 'primary'],
                'services' => ['Outpatient', 'Inpatient', 'Emergency', 'Laboratory'],
                'hours'    => '8am–6pm',
                'lat'      => 7.384, 'lng' => 7.668,
            ],
            [
                'code'     => 'KGS-H-005',
                'name'     => 'Dekina District Hospital',
                'lga'      => 'Dekina',
                'address'  => 'Dekina Town Centre, Dekina LGA',
                'phone'    => '08100000005',
                'type'     => ['general', 'primary'],
                'services' => ['Outpatient', 'Inpatient', 'Maternity', 'Laboratory'],
                'hours'    => '8am–6pm',
                'lat'      => 7.697, 'lng' => 7.010,
            ],
            [
                'code'     => 'KGS-H-006',
                'name'     => 'Lokoja Eye Clinic',
                'lga'      => 'Lokoja',
                'address'  => 'Adankolo GRA, Lokoja',
                'phone'    => '08100000006',
                'type'     => ['specialist', 'eye'],
                'services' => ['Eye Examination', 'Optical Services', 'Glaucoma Screening', 'Cataract Surgery'],
                'hours'    => '8am–4pm (Mon–Fri)',
                'lat'      => 7.811, 'lng' => 6.741,
            ],
            [
                'code'     => 'KGS-H-007',
                'name'     => 'Idah Dental Centre',
                'lga'      => 'Idah',
                'address'  => 'Idah Town Centre, Idah LGA',
                'phone'    => '08100000007',
                'type'     => ['specialist', 'dental'],
                'services' => ['General Dentistry', 'Extraction', 'Orthodontics'],
                'hours'    => '8am–4pm (Mon–Fri)',
                'lat'      => 7.097, 'lng' => 6.733,
            ],
            [
                'code'     => 'KGS-H-008',
                'name'     => 'Kabba General Hospital',
                'lga'      => 'Kabba/Bunu',
                'address'  => 'Hospital Rd, Kabba, Kogi State',
                'phone'    => '08100000008',
                'type'     => ['general', 'primary'],
                'services' => ['Outpatient', 'Inpatient', 'Surgery', 'Maternity'],
                'hours'    => '8am–6pm',
                'lat'      => 7.836, 'lng' => 6.069,
            ],
            [
                'code'     => 'KGS-H-009',
                'name'     => 'Ajaokuta Township Hospital',
                'lga'      => 'Ajaokuta',
                'address'  => 'Ajaokuta Steel Complex, Ajaokuta',
                'phone'    => '08100000009',
                'type'     => ['general', 'primary'],
                'services' => ['Outpatient', 'Inpatient', 'Emergency', 'Laboratory', 'Pharmacy'],
                'hours'    => '24/7',
                'lat'      => 7.553, 'lng' => 6.657,
            ],
            [
                'code'     => 'KGS-H-010',
                'name'     => 'Omu-Aran General Hospital',
                'lga'      => 'Irepodun/Ifelodun',
                'address'  => 'Hospital Road, Omu-Aran',
                'phone'    => '08100000010',
                'type'     => ['general', 'maternity'],
                'services' => ['Outpatient', 'Inpatient', 'Maternity', 'Immunization'],
                'hours'    => '8am–6pm',
                'lat'      => 8.138, 'lng' => 5.094,
            ],
        ];

        foreach ($hospitals as $hospital) {
            Hospital::updateOrCreate(
                ['code' => $hospital['code']],
                array_merge($hospital, ['is_accredited' => true, 'accredited_at' => now()])
            );
        }

        $this->command->info('✅ Hospitals seeded (10 facilities)');
    }
}

// ═══════════════════════════════════════════════════════════════
// database/seeders/AdminSeeder.php
// ═══════════════════════════════════════════════════════════════
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admins = [
            [
                'name'     => 'KGSHIA Super Admin',
                'email'    => 'admin@kgshia.ng',
                'password' => Hash::make('KGSHIAAdmin2026!'),
                'role'     => 'super_admin',
                'is_active'=> true,
            ],
            [
                'name'     => 'Claims Officer',
                'email'    => 'claims@kgshia.ng',
                'password' => Hash::make('ClaimsOfficer2026!'),
                'role'     => 'claims_officer',
                'is_active'=> true,
            ],
            [
                'name'     => 'Enrollment Officer',
                'email'    => 'enrollment@kgshia.ng',
                'password' => Hash::make('EnrollmentOfficer2026!'),
                'role'     => 'enrollment_officer',
                'is_active'=> true,
            ],
        ];

        foreach ($admins as $admin) {
            Admin::updateOrCreate(['email' => $admin['email']], $admin);
        }

        $this->command->info('✅ Admin accounts seeded');
        $this->command->warn('⚠️  Change all admin passwords immediately in production!');
        $this->command->table(
            ['Name', 'Email', 'Role'],
            collect($admins)->map(fn($a) => [$a['name'], $a['email'], $a['role']])->toArray()
        );
    }
}
