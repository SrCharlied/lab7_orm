<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Medication;
use App\Models\Patient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class QueriesDemo extends Command
{
    protected $signature = 'queries:demo';
    protected $description = '5 consultas Eloquent que ejercen relaciones, filtros, ordenamiento y eager loading.';

    public function handle(): int
    {
        $this->info('=== Query 1: Top 10 medicos activos por numero de citas completadas ===');
        $this->info('   Usa relacion hasMany + withCount + filtro + ordenamiento descendente.');
        $top = Doctor::query()
            ->where('is_active', true)
            ->withCount(['appointments as completed_count' => function ($q) {
                $q->where('status', 'completed');
            }])
            ->orderByDesc('completed_count')
            ->limit(10)
            ->get(['id', 'first_name', 'last_name', 'department_id']);

        foreach ($top as $d) {
            $this->line(sprintf('  %3d. %-30s | citas completadas: %d',
                $d->id, $d->full_name, $d->completed_count));
        }

        $this->newLine();
        $this->info('=== Query 2: Pacientes con mas de 3 citas en estado scheduled, ordenados por apellido ===');
        $pacientes = Patient::query()
            ->whereHas('appointments', function ($q) {
                $q->where('status', 'scheduled');
            }, '>', 3)
            ->orderBy('last_name')
            ->limit(10)
            ->get(['id', 'first_name', 'last_name', 'affiliation_number']);

        foreach ($pacientes as $p) {
            $this->line(sprintf('  %-12s | %s', $p->affiliation_number, $p->full_name));
        }

        $this->newLine();
        $this->info('=== Query 3 (EAGER LOADING): Ultimas 5 citas con paciente, doctor y depto ===');
        // ----------------------------------------------------------------------
        // POR QUE EAGER LOADING AQUI:
        // Si recorremos $citas e imprimimos $cita->patient->full_name,
        // $cita->doctor->full_name y $cita->doctor->department->name SIN with(),
        // Eloquent dispara 1 query por la coleccion + 3 queries por cada cita
        // (patient, doctor, department) = 1 + 5*3 = 16 queries (N+1 clasico).
        // Con with(['patient','doctor.department']) Laravel hace 4 queries en total
        // (citas, IN patients, IN doctors, IN departments). Escalado a 4000 citas
        // la diferencia es 12,001 vs 4 queries.
        // ----------------------------------------------------------------------
        $citas = Appointment::query()
            ->with(['patient:id,first_name,last_name', 'doctor:id,first_name,last_name,department_id', 'doctor.department:id,name'])
            ->orderByDesc('scheduled_at')
            ->limit(5)
            ->get();

        foreach ($citas as $c) {
            $this->line(sprintf('  %s | Pac: %-25s | Dr: %-25s | Depto: %s',
                $c->scheduled_at->format('Y-m-d H:i'),
                $c->patient->full_name,
                $c->doctor->full_name,
                $c->doctor->department->name));
        }

        $this->newLine();
        $this->info('=== Query 4: Medicamentos mas recetados (belongsToMany + agregacion) ===');
        $meds = Medication::query()
            ->withCount('prescriptions')
            ->orderByDesc('prescriptions_count')
            ->limit(10)
            ->get(['id', 'name', 'form', 'unit_price']);

        foreach ($meds as $m) {
            $this->line(sprintf('  %-28s (%-10s Q%.2f) -> %d recetas',
                $m->name, $m->form, $m->unit_price, $m->prescriptions_count));
        }

        $this->newLine();
        $this->info('=== Query 5: Departamentos con conteo de doctores activos y cita promedio ===');
        $depts = Department::query()
            ->withCount(['doctors as active_doctors' => function ($q) {
                $q->where('is_active', true);
            }])
            ->withCount('doctors')
            ->orderByDesc('active_doctors')
            ->get(['id', 'code', 'name']);

        foreach ($depts as $d) {
            $avg = DB::table('appointments')
                ->join('doctors', 'doctors.id', '=', 'appointments.doctor_id')
                ->where('doctors.department_id', $d->id)
                ->avg('appointments.duration_minutes');
            $this->line(sprintf('  %-6s %-22s | activos: %3d / total: %3d | duracion prom cita: %5.1f min',
                $d->code, $d->name, $d->active_doctors, $d->doctors_count, $avg ?? 0));
        }

        $this->newLine();
        $this->info('Demo de queries completada.');
        return self::SUCCESS;
    }
}
