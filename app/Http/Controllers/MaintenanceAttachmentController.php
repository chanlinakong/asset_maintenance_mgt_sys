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
use Illuminate\Http\JsonResponse;
use App\Models\MaintenanceRepairWork;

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

        // Resolved defects are read-only.
        abort_unless(
            $recordDefect->repair_outcome !== 'resolved',
            403,
            'This defect has already been resolved. Its attachments can no longer be modified.'
        );
    }

    private function verifyRepairWorkOwnership(
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect,
        MaintenanceRepairWork $repairWork
    ): void {
        // Check maintenance authorization and active visit.
        $this->verifyVisitOwnership($maintenance, $visit);

        // Check that the defect belongs to this maintenance and visit.
        // This also prevents modifying attachments of resolved defects.
        $this->verifyDefectOwnership(
            $maintenance,
            $visit,
            $recordDefect
        );

        // Check that this repair activity belongs to this exact defect
        // and this exact visit.
        abort_unless(
            (int) $repairWork->maintenance_record_defect_id ===
            (int) $recordDefect->id
            && (int) $repairWork->maintenance_visit_id ===
            (int) $visit->id,
            404
        );
    }

    public function storeRepairWork(
        Request $request,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect,
        MaintenanceRepairWork $repairWork
    ): RedirectResponse|JsonResponse {

        $this->verifyRepairWorkOwnership(
            $maintenance,
            $visit,
            $recordDefect,
            $repairWork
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

        // Each repair activity has its own storage directory.
        $path = $file->store(
            'maintenance/' . $maintenance->id .
            '/visits/' . $visit->id .
            '/defects/' . $recordDefect->id .
            '/repair-works/' . $repairWork->id,
            'public'
        );

        try {
            $attachment = $recordDefect->attachments()->create([
                'maintenance_record_id' => $maintenance->id,
                'maintenance_visit_id' => $visit->id,
                'maintenance_record_defect_id' => $recordDefect->id,
                'repair_work_id' => $repairWork->id,

                'uploaded_by' => $request->user()->id,

                'file_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'file_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),

                'attachment_type' => $data['attachment_type'],
            ]);

        } catch (Throwable $exception) {

            // Remove the uploaded file if database insertion fails.
            Storage::disk('public')->delete($path);

            throw $exception;
        }

        // AJAX response: no full-page reload.
        if ($request->expectsJson()) {

            return response()->json([
                'message' => 'Repair activity attachment uploaded successfully.',

                'attachment' => [
                    'id' => $attachment->id,

                    'file_name' => $attachment->file_name,

                    'url' => asset(
                        'storage/' . $attachment->file_path
                    ),

                    'is_image' => str_starts_with(
                        (string) $attachment->file_type,
                        'image/'
                    ),

                    'file_size' => $attachment->file_size,

                    'attachment_type' => $attachment->attachment_type,

                    'created_at' => $attachment->created_at
                            ?->format('d M Y, h:i A'),

                    'uploader' => $request->user()->name,

                    'delete_url' => route(
                        'maintenance.repair-works.attachments.destroy',
                        [
                            'maintenance' => $maintenance->id,
                            'visit' => $visit->id,
                            'recordDefect' => $recordDefect->id,
                            'repairWork' => $repairWork->id,
                            'attachment' => $attachment->id,
                        ]
                    ),
                ],
            ], 201);
        }

        return back()->with(
            'success',
            'Repair activity attachment uploaded successfully.'
        );
    }


    public function destroyRepairWork(
        Request $request,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect,
        MaintenanceRepairWork $repairWork,
        MaintenanceAttachment $attachment
    ): RedirectResponse|JsonResponse {

        $this->verifyRepairWorkOwnership(
            $maintenance,
            $visit,
            $recordDefect,
            $repairWork
        );

        // Ensure the attachment belongs to this exact activity.
        abort_unless(
            (int) $attachment->maintenance_record_id ===
            (int) $maintenance->id

            && (int) $attachment->maintenance_visit_id ===
            (int) $visit->id

            && (int) $attachment->maintenance_record_defect_id ===
            (int) $recordDefect->id

            && (int) $attachment->repair_work_id ===
            (int) $repairWork->id,

            404
        );

        // Delete physical file.
        Storage::disk('public')->delete(
            $attachment->file_path
        );

        $attachmentId = $attachment->id;

        $attachment->delete();

        if ($request->expectsJson()) {

            return response()->json([
                'message' => 'Repair activity attachment deleted successfully.',
                'id' => $attachmentId,
            ]);
        }

        return back()->with(
            'success',
            'Repair activity attachment deleted successfully.'
        );
    }

    public function store(
        Request $request,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect
    ): RedirectResponse|JsonResponse {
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
            $attachment = $recordDefect->attachments()->create([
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

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Defect attachment uploaded successfully.',

                'attachment' => [
                    'id' => $attachment->id,
                    'file_name' => $attachment->file_name,
                    'url' => asset('storage/' . $attachment->file_path),
                    'is_image' => str_starts_with(
                        (string) $attachment->file_type,
                        'image/'
                    ),
                    'file_size' => $attachment->file_size,
                    'attachment_type' => $attachment->attachment_type,
                    'created_at' => $attachment->created_at?->format('d M Y, h:i A'),
                    'uploader' => $request->user()->name,

                    'delete_url' => route(
                        'maintenance.visits.defects.attachments.destroy',
                        [
                            'maintenance' => $maintenance->id,
                            'visit' => $visit->id,
                            'recordDefect' => $recordDefect->id,
                            'attachment' => $attachment->id,
                        ]
                    ),
                ],
            ], 201);
        }

        return back()->with(
            'success',
            'Defect attachment uploaded successfully.'
        );
    }
    public function destroy(
        Request $request,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect,
        MaintenanceAttachment $attachment
    ): RedirectResponse|JsonResponse {
        $this->verifyVisitOwnership($maintenance, $visit);

        $this->verifyDefectOwnership(
            $maintenance,
            $visit,
            $recordDefect
        );

        abort_unless(
            (int) $attachment->maintenance_record_id === (int) $maintenance->id
            && (int) $attachment->maintenance_visit_id === (int) $visit->id
            && (int) $attachment->maintenance_record_defect_id === (int) $recordDefect->id,
            404
        );

        Storage::disk('public')->delete($attachment->file_path);

        $attachment->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Defect attachment deleted successfully.',
                'id' => $attachment->id,
            ]);
        }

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
