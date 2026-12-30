<?php

namespace App\Http\Controllers;

use App\Models\AfterInspection;
use App\Models\AfterInspectionAttachment;
use App\Models\AfterInspectionResult;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AfterInspectionAttachmentController extends Controller
{
    /**
     * Upload an attachment before the After Inspection is saved.
     */
    public function storeTemporary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,webp,pdf',
            ],
            'upload_token' => [
                'required',
                'uuid',
            ],
            'attachment_type' => [
                'required',
                Rule::in(AfterInspectionAttachment::TYPES),
            ],
        ]);

        $user = $request->user();

        $file = $request->file('file');

        $path = $file->store(
            'after-inspection-attachments/temporary',
            'public'
        );

        $attachment = AfterInspectionAttachment::create([
            'uploaded_by' => $user->id,
            'upload_token' => $validated['upload_token'],
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize(),
            'attachment_type' => $validated['attachment_type'],
            'expires_at' => now()->addDay(),
        ]);

        return response()->json([
            'message' => 'Attachment uploaded successfully.',
            'attachment' => $this->formatAttachment($attachment),
        ], 201);
    }

    /**
     * Delete a temporary attachment.
     */
    public function destroyTemporary(
        Request $request,
        AfterInspectionAttachment $attachment
    ): JsonResponse {
        abort_unless(
            $attachment->isTemporary() &&
                $attachment->uploaded_by === $request->user()->id,
            404
        );

        Storage::disk('public')->delete($attachment->file_path);

        $attachment->delete();

        return response()->json([
            'message' => 'Temporary attachment deleted successfully.',
        ]);
    }

    /**
     * Delete an attachment belonging to a saved checklist result.
     */
    public function destroy(
        Request $request,
        AfterInspection $afterInspection,
        AfterInspectionResult $result,
        AfterInspectionAttachment $attachment
    ): JsonResponse {
        abort_unless(
            $result->after_inspection_id === $afterInspection->id,
            404
        );

        abort_unless(
            $attachment->after_inspection_result_id === $result->id,
            404
        );

        abort_unless($afterInspection->isEditable(), 403);

        abort_unless(
            $this->canManage($request),
            403
        );

        Storage::disk('public')->delete($attachment->file_path);

        $attachment->delete();

        return response()->json([
            'message' => 'Attachment deleted successfully.',
        ]);
    }

    /**
     * Format an attachment for the Alpine.js interface.
     */
    private function formatAttachment(
        AfterInspectionAttachment $attachment
    ): array {
        return [
            'id' => $attachment->id,
            'file_name' => $attachment->file_name,
            'url' => asset('storage/' . $attachment->file_path),
            'is_image' => str_starts_with(
                $attachment->file_type,
                'image/'
            ),
            'file_size' => $attachment->file_size,
            'attachment_type' => $attachment->attachment_type,
            'created_at' => $attachment->created_at?->format('d M Y, h:i A'),
            'uploader' => $attachment->uploader?->name,
            'delete_url' => null,
        ];
    }

    /**
     * Replace this with your existing role/permission policy if applicable.
     */
    private function canManage(Request $request): bool
    {
        return in_array(
            $request->user()->role->value,
            ['admin', 'staff'],
            true
        );
    }
}
