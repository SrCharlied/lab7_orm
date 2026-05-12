<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Faker\Factory as Faker;

class DatabaseSeeder extends Seeder
{
    private const DEPARTMENTS  = 15;
    private const SPECIALTIES  = 30;
    private const DOCTORS      = 200;
    private const PATIENTS     = 3000;
    private const MEDICATIONS  = 250;
    private const APPOINTMENTS = 4000;

    public function run(): void
    {
        $faker = Faker::create('es_ES');
        $faker->seed(2026);

        $this->command->info('Limpiando tablas...');
        DB::statement('TRUNCATE TABLE
            prescription_medication, prescriptions, diagnoses, medical_records,
            appointments, doctor_specialty, doctors, patients, specialties,
            departments, medications
            RESTART IDENTITY CASCADE');

        $now = now();

        // ---- 1. Departments ----------------------------------------------------
        $this->command->info('Departments...');
        $deptNames = [
            'Cardiologia', 'Pediatria', 'Ginecologia', 'Traumatologia', 'Oncologia',
            'Neurologia', 'Dermatologia', 'Oftalmologia', 'Psiquiatria', 'Urologia',
            'Endocrinologia', 'Gastroenterologia', 'Neumologia', 'Reumatologia', 'Otorrinolaringologia',
        ];
        $departments = [];
        foreach ($deptNames as $i => $name) {
            $departments[] = [
                'code'       => 'DEP' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                'name'       => $name,
                'location'   => 'Edificio ' . chr(65 + ($i % 5)) . ' - Piso ' . (($i % 4) + 1),
                'phone'      => '2' . $faker->numerify('#######'),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('departments')->insert($departments);
        $deptIds = DB::table('departments')->pluck('id')->all();

        // ---- 2. Specialties ----------------------------------------------------
        $this->command->info('Specialties...');
        $specNames = [
            'Cardiologia Intervencionista', 'Cardiologia Pediatrica', 'Neonatologia',
            'Pediatria General', 'Obstetricia', 'Ginecologia Oncologica',
            'Cirugia Ortopedica', 'Medicina Deportiva', 'Oncologia Medica',
            'Radioterapia', 'Neurocirugia', 'Neurologia Pediatrica',
            'Dermatologia Estetica', 'Dermatologia Clinica', 'Oftalmologia Pediatrica',
            'Retina y Vitreo', 'Psiquiatria Infantil', 'Psiquiatria Adultos',
            'Urologia Oncologica', 'Andrologia', 'Diabetologia', 'Tiroides',
            'Hepatologia', 'Endoscopia', 'Neumologia Pediatrica',
            'Medicina del Sueno', 'Artritis Reumatoide', 'Lupus',
            'Audiologia', 'Rinologia',
        ];
        $specialties = [];
        foreach (array_slice($specNames, 0, self::SPECIALTIES) as $name) {
            $specialties[] = [
                'name'        => $name,
                'description' => 'Subespecialidad enfocada en ' . Str::lower($name),
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        }
        DB::table('specialties')->insert($specialties);
        $specIds = DB::table('specialties')->pluck('id')->all();

        // ---- 3. Doctors --------------------------------------------------------
        $this->command->info('Doctors (' . self::DOCTORS . ')...');
        $doctors = [];
        for ($i = 1; $i <= self::DOCTORS; $i++) {
            $first = $faker->firstName();
            $last  = $faker->lastName();
            $doctors[] = [
                'department_id'  => $faker->randomElement($deptIds),
                'license_number' => 'COL-' . str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'first_name'     => $first,
                'last_name'      => $last,
                'email'          => Str::lower("{$first}.{$last}.{$i}@clinica.gt"),
                'phone'          => '5' . $faker->numerify('#######'),
                'hired_at'       => $faker->dateTimeBetween('-15 years', '-1 month')->format('Y-m-d'),
                'is_active'      => $faker->boolean(92),
                'created_at'     => $now,
                'updated_at'     => $now,
            ];
        }
        DB::table('doctors')->insert($doctors);
        $doctorIds = DB::table('doctors')->pluck('id')->all();

        // ---- 4. Doctor-Specialty (pivote) --------------------------------------
        $this->command->info('Doctor-Specialty pivote...');
        $pairs = [];
        foreach ($doctorIds as $docId) {
            $count = $faker->numberBetween(1, 3);
            $picked = $faker->randomElements($specIds, $count);
            foreach ($picked as $sId) {
                $pairs[] = [
                    'doctor_id'    => $docId,
                    'specialty_id' => $sId,
                    'certified_at' => $faker->dateTimeBetween('-10 years', '-1 month')->format('Y-m-d'),
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ];
            }
        }
        foreach (array_chunk($pairs, 1000) as $chunk) {
            DB::table('doctor_specialty')->insert($chunk);
        }

        // ---- 5. Patients -------------------------------------------------------
        $this->command->info('Patients (' . self::PATIENTS . ')...');
        $bloodTypes = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
        $genders = ['M','F','O'];
        $patientRows = [];
        for ($i = 1; $i <= self::PATIENTS; $i++) {
            $first = $faker->firstName();
            $last  = $faker->lastName();
            $patientRows[] = [
                'affiliation_number' => 'AF' . str_pad((string) $i, 8, '0', STR_PAD_LEFT),
                'dpi'                => $faker->numerify('#############'),
                'first_name'         => $first,
                'last_name'          => $last,
                'birth_date'         => $faker->dateTimeBetween('-90 years', '-1 year')->format('Y-m-d'),
                'gender'             => $faker->randomElement($genders),
                'blood_type'         => $faker->randomElement($bloodTypes),
                'phone'              => '5' . $faker->numerify('#######'),
                'email'              => Str::lower("{$first}.{$last}{$i}@correo.gt"),
                'address'            => $faker->address(),
                'created_at'         => $now,
                'updated_at'         => $now,
            ];
            if (count($patientRows) === 500) {
                DB::table('patients')->insert($patientRows);
                $patientRows = [];
            }
        }
        if ($patientRows) DB::table('patients')->insert($patientRows);
        $patientIds = DB::table('patients')->pluck('id')->all();

        // ---- 6. Medications ----------------------------------------------------
        $this->command->info('Medications (' . self::MEDICATIONS . ')...');
        $forms = ['tableta', 'capsula', 'jarabe', 'inyectable', 'crema', 'gotas'];
        $medRows = [];
        for ($i = 1; $i <= self::MEDICATIONS; $i++) {
            $medRows[] = [
                'name'                  => 'Med-' . Str::upper(Str::random(4)) . '-' . $i,
                'generic_name'          => ucfirst($faker->word()),
                'manufacturer'          => $faker->company(),
                'form'                  => $faker->randomElement($forms),
                'strength'              => $faker->randomElement(['250mg', '500mg', '1g', '10mg/ml', '5%']),
                'unit_price'            => $faker->randomFloat(2, 1, 350),
                'requires_prescription' => $faker->boolean(85),
                'created_at'            => $now,
                'updated_at'            => $now,
            ];
        }
        DB::table('medications')->insert($medRows);
        $medIds = DB::table('medications')->pluck('id')->all();

        // ---- 7. Appointments ---------------------------------------------------
        $this->command->info('Appointments (' . self::APPOINTMENTS . ')...');
        $weights = ['scheduled' => 20, 'completed' => 65, 'cancelled' => 10, 'no_show' => 5];
        $appts = [];
        for ($i = 1; $i <= self::APPOINTMENTS; $i++) {
            $appts[] = [
                'patient_id'       => $faker->randomElement($patientIds),
                'doctor_id'        => $faker->randomElement($doctorIds),
                'scheduled_at'     => $faker->dateTimeBetween('-1 year', '+2 months')->format('Y-m-d H:i:s'),
                'status'           => $this->weighted($faker, $weights),
                'reason'           => $faker->randomElement([
                    'Consulta general', 'Control de presion', 'Dolor abdominal',
                    'Cefalea', 'Revision postoperatoria', 'Chequeo anual',
                    'Sintomas respiratorios', 'Dolor lumbar',
                ]),
                'duration_minutes' => $faker->randomElement([15, 20, 30, 45, 60]),
                'created_at'       => $now,
                'updated_at'       => $now,
            ];
            if (count($appts) === 500) {
                DB::table('appointments')->insert($appts);
                $appts = [];
            }
        }
        if ($appts) DB::table('appointments')->insert($appts);

        $completedApptIds = DB::table('appointments')->where('status', 'completed')->pluck('id')->all();
        $this->command->info('Completed appointments: ' . count($completedApptIds));

        // ---- 8. Medical Records (1:1 con appointments completados) -------------
        $this->command->info('Medical Records...');
        $recRows = [];
        foreach ($completedApptIds as $apptId) {
            $recRows[] = [
                'appointment_id'  => $apptId,
                'chief_complaint' => $faker->sentence(8),
                'physical_exam'   => $faker->paragraph(2),
                'notes'           => $faker->boolean(70) ? $faker->paragraph(1) : null,
                'weight_kg'       => $faker->randomFloat(2, 3, 150),
                'height_cm'       => $faker->randomFloat(2, 45, 200),
                'heart_rate'      => $faker->numberBetween(55, 110),
                'blood_pressure'  => $faker->numberBetween(90, 150) . '/' . $faker->numberBetween(60, 95),
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
            if (count($recRows) === 500) {
                DB::table('medical_records')->insert($recRows);
                $recRows = [];
            }
        }
        if ($recRows) DB::table('medical_records')->insert($recRows);
        $recordIds = DB::table('medical_records')->pluck('id')->all();

        // ---- 9. Diagnoses ------------------------------------------------------
        $this->command->info('Diagnoses...');
        $icd10 = [
            ['I10','Hipertension esencial'], ['E11','Diabetes mellitus tipo 2'],
            ['J45','Asma'], ['K21','Reflujo gastroesofagico'],
            ['M54','Dorsalgia'], ['F41','Trastornos de ansiedad'],
            ['N39','Infeccion urinaria'], ['J06','Infeccion respiratoria aguda'],
            ['R51','Cefalea'], ['L20','Dermatitis atopica'],
            ['E78','Dislipidemia'], ['M17','Gonartrosis'],
        ];
        $severities = ['leve', 'moderado', 'severo', 'critico'];
        $diagRows = [];
        foreach ($recordIds as $rid) {
            $n = $faker->numberBetween(1, 3);
            for ($k = 0; $k < $n; $k++) {
                $code = $faker->randomElement($icd10);
                $diagRows[] = [
                    'medical_record_id' => $rid,
                    'icd10_code'        => $code[0],
                    'description'       => $code[1],
                    'severity'          => $faker->randomElement($severities),
                    'is_chronic'        => $faker->boolean(35),
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
                if (count($diagRows) === 1000) {
                    DB::table('diagnoses')->insert($diagRows);
                    $diagRows = [];
                }
            }
        }
        if ($diagRows) DB::table('diagnoses')->insert($diagRows);

        // ---- 10. Prescriptions (1:1 con ~80% de records) ----------------------
        $this->command->info('Prescriptions...');
        $prescRows = [];
        foreach ($recordIds as $rid) {
            if (!$faker->boolean(80)) continue;
            $issued = $faker->dateTimeBetween('-1 year', 'now');
            $prescRows[] = [
                'medical_record_id'    => $rid,
                'issued_at'            => $issued->format('Y-m-d'),
                'valid_until'          => Carbon::parse($issued)->addMonths(3)->format('Y-m-d'),
                'general_instructions' => $faker->sentence(6),
                'created_at'           => $now,
                'updated_at'           => $now,
            ];
            if (count($prescRows) === 500) {
                DB::table('prescriptions')->insert($prescRows);
                $prescRows = [];
            }
        }
        if ($prescRows) DB::table('prescriptions')->insert($prescRows);
        $prescIds = DB::table('prescriptions')->pluck('id')->all();

        // ---- 11. Prescription-Medication (pivote) -----------------------------
        $this->command->info('Prescription-Medication pivote...');
        $frequencies = ['cada 8 horas', 'cada 12 horas', 'cada 24 horas', 'cada 6 horas', 'antes de dormir'];
        $pmRows = [];
        $seen = [];
        foreach ($prescIds as $pid) {
            $n = $faker->numberBetween(1, 4);
            $picked = $faker->randomElements($medIds, $n);
            foreach ($picked as $mid) {
                $key = "$pid-$mid";
                if (isset($seen[$key])) continue;
                $seen[$key] = true;
                $pmRows[] = [
                    'prescription_id' => $pid,
                    'medication_id'   => $mid,
                    'dosage'          => $faker->randomElement(['1 tableta', '5 ml', '10 ml', '2 capsulas', '1 inyeccion']),
                    'frequency'       => $faker->randomElement($frequencies),
                    'duration_days'   => $faker->randomElement([3, 5, 7, 10, 14, 30, 60, 90]),
                    'quantity'        => $faker->numberBetween(10, 90),
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
                if (count($pmRows) === 1000) {
                    DB::table('prescription_medication')->insert($pmRows);
                    $pmRows = [];
                }
            }
        }
        if ($pmRows) DB::table('prescription_medication')->insert($pmRows);

        $this->command->info('Listo. Conteos:');
        $total = 0;
        foreach ([
            'departments','specialties','doctors','doctor_specialty','patients',
            'appointments','medical_records','diagnoses','prescriptions','medications',
            'prescription_medication',
        ] as $t) {
            $c = DB::table($t)->count();
            $total += $c;
            $this->command->line("  {$t}: {$c}");
        }
        $this->command->info("TOTAL filas: {$total}");
    }

    private function weighted($faker, array $weights): string
    {
        $total = array_sum($weights);
        $r = $faker->numberBetween(1, $total);
        $acc = 0;
        foreach ($weights as $k => $w) {
            $acc += $w;
            if ($r <= $acc) return $k;
        }
        return array_key_first($weights);
    }
}
