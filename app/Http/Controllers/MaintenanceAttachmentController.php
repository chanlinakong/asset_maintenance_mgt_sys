<?php

namespace App\Http\Controllers;

use App\Enums\MaintenanceStatus;
use App\Http\Controllers\Controller;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceRecordDefect;
use App\Models\MaintenanceVisit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class MaintenanceAttachmentController extends Controller
{
    private function verifyVisitOwnership(
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit
    ): void {
        Gate::authorize('update', $maintenance);

        abort_unless(
            $maintenance->status === MaintenanceStatus::InProgress,
            403
        );

        abort_unless(
            (int) $visit->maintenance_record_id === (int) $maintenance->id,
            404
        );

        abort_unless($visit->status === 'in_progress', 403);
    }

    private function verifyDefectOwnership(
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect
    ): void {
        // The defect must belong to this maintenance record.
        abort_unless(
            (int) $recordDefect->maintenance_record_id ===
            (int) $maintenance->id,
            404
        );

        // The defect must be assigned to this particular visit.
        abort_unless(
            $visit->recordDefects()
                ->whereKey($recordDefect->id)
                ->exists(),
            404
        );
    }

    public function store(
        Request $request,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect
    ): RedirectResponse {
        $this->verifyVisitOwnership($maintenance, $visit);

        $this->verifyDefectOwnership(
            $maintenance,
            $visit,
            $recordDefect
        );

        $data = $request->validate([
            'file' => [
                'required',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,webp,pdf',
            ],

            'attachment_type' => [
                'required',
                Rule::in([
                    'before',
                    'during',
                    'after',
                    'invoice',
                    'report',
                    'other',
                ]),
            ],
        ]);

        $file = $request->file('file');

        $path = $file->store(
            'maintenance/' . $maintenance->id .
            '/visits/' . $visit->id .
            '/defects/' . $recordDefect->id,
            'public'
        );

        try {
            $recordDefect->attachments()->create([
                'maintenance_record_id' => $maintenance->id,
                'maintenance_visit_id' => $visit->id,
                'uploaded_by' => $request->user()->id,
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'file_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'attachment_type' => $data['attachment_type'],
            ]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);

            throw $exception;
        }

        return back()->with(
            'success',
            'Defect attachment uploaded successfully.'
        );
    }

    public function destroy(
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect,
        MaintenanceAttachment $attachment
    ): RedirectResponse {
        $this->verifyVisitOwnership($maintenance, $visit);

        $this->verifyDefectOwnership(
            $maintenance,
            $visit,
            $recordDefect
        );

        abort_unless(
            (int) $attachment->maintenance_record_id ===
            (int) $maintenance->id
            && (int) $attachment->maintenance_visit_id ===
            (int) $visit->id
            && (int) $attachment->maintenance_record_defect_id ===
            (int) $recordDefect->id,
            404
        );

        Storage::disk('public')->delete($attachment->file_path);

        $attachment->delete();

        return back()->with(
            'success',
            'Defect attachment deleted successfully.'
        );
    }


    public function destroyGeneral(
        MaintenanceRecord $maintenance,
        MaintenanceAttachment $attachment
    ): RedirectResponse {
        Gate::authorize('update', $maintenance);

        abort_unless(
            $maintenance->status === MaintenanceStatus::InProgress,
            403
        );

        abort_unless(
            (int) $attachment->maintenance_record_id ===
            (int) $maintenance->id
            && $attachment->maintenance_visit_id === null,
            404
        );

        Storage::disk('public')->delete($attachment->file_path);

        $attachment->delete();

        return back()->with(
            'success',
            'General attachment deleted successfully.'
        );
    }

}
