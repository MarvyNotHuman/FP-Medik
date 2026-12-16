<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CdsEvaluation;
use App\Models\ConsultTicket;
use App\Models\HabitLog;
use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        return $this->renderPatientView($request, null);
    }

    public function show(Request $request, User $student): View
    {
        abort_unless($student->isStudent(), 404);

        return $this->renderPatientView($request, $student);
    }

    private function renderPatientView(Request $request, ?User $selectedStudent): View
    {
        $doctorUser = $request->user();
        $search = trim((string) $request->query('q', ''));

        // RBAC: hanya mahasiswa yang pernah memiliki tiket konsultasi dengan dokter ini
        $studentIds = ConsultTicket::query()
            ->where('doctor_id', $doctorUser->id)
            ->distinct()
            ->pluck('student_id');

        $patients = User::query()
            ->whereIn('id', $studentIds)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%");
                });
            })
            ->withCount([
                'studentTickets as consult_count' => fn ($q) => $q->where('doctor_id', $doctorUser->id),
            ])
            ->orderBy('name')
            ->get();

        // Pilih pasien pertama secara otomatis jika belum ada parameter {student}
        if (! $selectedStudent && $patients->isNotEmpty()) {
            $selectedStudent = $patients->first();
        }

        if ($selectedStudent) {
            abort_unless($studentIds->contains($selectedStudent->id), 403);
        }

        $patientTickets = collect();
        $medicalRecords = collect();
        $habitLogs = collect();
        $alertHistory = collect();
        $profileSummary = null;
        $hasDataConsent = false;
        $hasProfileConsent = false;

        if ($selectedStudent) {
            $patientTickets = ConsultTicket::query()
                ->with(['evaluation:id,final_level,fatigue_score,gastric_score', 'medicalRecord'])
                ->where('doctor_id', $doctorUser->id)
                ->where('student_id', $selectedStudent->id)
                ->orderByDesc('requested_at')
                ->get();

            $latestTicket = $patientTickets->first();
            $hasDataConsent = (bool) ($latestTicket?->consent_share_data ?? false);
            $hasProfileConsent = (bool) ($latestTicket?->consent_share_profile ?? false);

            $medicalRecords = MedicalRecord::query()
                ->with('ticket:id,ticket_number,closed_at')
                ->where('doctor_id', $doctorUser->id)
                ->where('student_id', $selectedStudent->id)
                ->orderByDesc('created_at')
                ->get();

            if ($hasDataConsent) {
                $habitLogs = HabitLog::query()
                    ->where('user_id', $selectedStudent->id)
                    ->whereDate('date', '>=', now()->subDays(30))
                    ->orderBy('date')
                    ->get();

                $alertHistory = CdsEvaluation::query()
                    ->where('user_id', $selectedStudent->id)
                    ->whereIn('final_level', ['PERHATIAN_MANDIRI', 'PERLU_PERHATIAN'])
                    ->orderByDesc('date')
                    ->limit(15)
                    ->get();
            }

            if ($hasProfileConsent) {
                $selectedStudent->loadMissing('profile');
                if ($selectedStudent->profile) {
                    $profileSummary = $this->formatProfile($selectedStudent->profile);
                }
            }

            AuditLog::create([
                'actor_id' => $doctorUser->id,
                'action' => 'MEDICAL_RECORD_VIEWED_BY_DOCTOR',
                'object_type' => 'users',
                'object_id' => $selectedStudent->id,
                'details' => [
                    'student_nim' => $selectedStudent->nim,
                    'data_consent' => $hasDataConsent,
                    'profile_consent' => $hasProfileConsent,
                ],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        }

        return view('doctor.patients', [
            'patients' => $patients,
            'selectedStudent' => $selectedStudent,
            'search' => $search,
            'patientTickets' => $patientTickets,
            'medicalRecords' => $medicalRecords,
            'habitLogs' => $habitLogs,
            'alertHistory' => $alertHistory,
            'profileSummary' => $profileSummary,
            'hasDataConsent' => $hasDataConsent,
            'hasProfileConsent' => $hasProfileConsent,
        ]);
    }

    private function formatProfile($profile): array
    {
        $map = fn ($val) => match (true) {
            is_null($val) || $val === '' || $val === [] => null,
            is_bool($val) => $val ? 'Ya' : 'Tidak',
            is_array($val) => implode(', ', array_filter(array_map('strval', Arr::flatten($val)))),
            default => ucfirst(str_replace('_', ' ', (string) $val)),
        };

        return array_filter([
            'Riwayat Maag/GERD (P1)' => $map($profile->p1_gastric_history),
            'Merokok (P2)' => $map($profile->p2_smoking),
            'Pemakaian NSAID (P3)' => $map($profile->p3_nsaid_usage),
            'Riwayat Tukak/Endoskopi (P5)' => $map($profile->p5_ulcer_history),
            'Kortikosteroid (P6)' => $map($profile->p6_corticosteroid_usage),
            'Alkohol (P7)' => $map($profile->p7_alcohol_usage),
            'Riwayat H. pylori (C2)' => $profile->consent_clinical_at ? $map($profile->c2_h_pylori_history) : null,
            'Penyakit Penyerta (C4)' => $profile->consent_clinical_at ? $map($profile->c4_comorbidities) : null,
            'Alergi Obat (C6)' => $profile->consent_clinical_at ? $map($profile->c6_medication_allergies) : null,
        ]);
    }
}
