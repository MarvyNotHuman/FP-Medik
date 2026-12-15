<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CdsCase;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CbrCaseController extends Controller
{
    public function index(Request $request): View
    {
        $cases = CdsCase::query()
            ->with('validator:id,name')
            ->whereIn('status', ['pending_review', 'approved', 'rejected'])
            ->orderByRaw("CASE WHEN status = 'pending_review' THEN 0 WHEN status = 'approved' THEN 1 ELSE 2 END")
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('doctor.cbr-cases', ['cases' => $cases]);
    }

    public function approve(Request $request, CdsCase $case): RedirectResponse
    {
        if ($case->status !== 'pending_review') {
            return back()->with('error', 'Kasus ini sudah ditinjau.');
        }

        $validated = $request->validate([
            'outcome' => ['required', 'in:NORMAL,PERHATIAN_MANDIRI,PERLU_PERHATIAN'],
            'expert_label' => ['nullable', 'string', 'max:80'],
        ]);

        $case->update([
            'status' => 'approved',
            'outcome' => $validated['outcome'],
            'expert_label' => $validated['expert_label'] ?? 'Disetujui dokter',
            'validated_by' => $request->user()->id,
        ]);

        $this->audit($request, $case, 'CBR_CASE_APPROVED');

        return back()->with('success', 'Kasus disetujui dan dapat digunakan oleh CBR.');
    }

    public function reject(Request $request, CdsCase $case): RedirectResponse
    {
        if ($case->status !== 'pending_review') {
            return back()->with('error', 'Kasus ini sudah ditinjau.');
        }

        $case->update([
            'status' => 'rejected',
            'expert_label' => 'Ditolak dokter',
            'validated_by' => $request->user()->id,
        ]);

        $this->audit($request, $case, 'CBR_CASE_REJECTED');

        return back()->with('success', 'Kasus ditolak dan tidak digunakan oleh CBR.');
    }

    private function audit(Request $request, CdsCase $case, string $action): void
    {
        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => $action,
            'object_type' => 'cds_cases',
            'object_id' => $case->id,
            'details' => [
                'case_id' => $case->case_id,
                'status' => $case->status,
                'outcome' => $case->outcome,
                'rules_version' => $case->rules_version,
            ],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
