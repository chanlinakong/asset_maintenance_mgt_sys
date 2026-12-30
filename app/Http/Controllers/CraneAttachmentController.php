<?php

namespace App\Http\Controllers;

use App\Models\Crane;
use App\Models\CraneAttachment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CraneAttachmentController extends Controller
{
    /**
     * Upload one or multiple Crane attachments.
     */
    public function store(Request $request, Crane $crane): JsonResponse
    {
        $validated = $request->validate([
    'files' => ['required', 'array', 'min:1', 'max:10'],

    'files.*' => [
        'required',
        'file',
        'mimes:pdf,doc,docx,jpg,jpeg,png,webp',
        'max:10240',
    ],
], [
    'files.required' => 'Please select at least one file.',
    'files.max' => 'You can upload a maximum of 10 files at a time.',
    'files.*.mimes' => 'Only PDF, DOC, DOCX, JPG, JPEG, PNG and WEBP files are allowed.',
    'files.*.max' => 'Each file must not exceed 10 MB.',
]);

// Enforce the smaller image limit on the server too.
foreach ($validated['files'] as $index => $file) {
    $extension = strtolower($file->getClientOriginalExtension());

    $isImage = in_array($extension, [
        'jpg', 'jpeg', 'png', 'webp',
    ]);

    if ($isImage && $file->getSize() > 5 * 1024 * 1024) {
        throw ValidationException::withMessages([
            "files.{$index}" => "Image {$file->getClientOriginalName()} must not exceed 5 MB.",
        ]);
    }
}

        $disk = Storage::disk('public');
        $attachments = [];
        $storedPaths = [];

        try {
            DB::transaction(function () use (
                $validated,
                $crane,
                $disk,
                &$attachments,
                &$storedPaths
            ) {
                foreach ($validated['files'] as $file) {
                    $path = $file->store('crane', 'public');

                    if (!is_string($path) || $path === '' || !$disk->exists($path)) {
                        throw new \RuntimeException(
                            "Failed to store uploaded file: {$file->getClientOriginalName()}"
                        );
                    }

                    $storedPaths[] = $path;

                    $attachment = $crane->attachments()->create([
                        'original_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);

                    $attachments[] = [
                        'id' => $attachment->id,
                        'name' => $attachment->original_name,
                        'size' => $attachment->file_size,
                        'mime' => $attachment->mime_type,
                        'extension' => strtolower(
                            $file->getClientOriginalExtension()
                        ),
                        'url' => \Illuminate\Support\Facades\Storage::url($attachment->file_path),
                    ];
                }
            });
        } catch (\Throwable $exception) {
            // Remove uploaded files if the database operation fails.
            if (!empty($storedPaths)) {
                $disk->delete($storedPaths);
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Files uploaded successfully.',
            'attachments' => $attachments,
        ], 201);
    }

    /**
     * Delete a Crane attachment.
     */
    public function destroy(
        Crane $crane,
        CraneAttachment $attachment
    ): JsonResponse {
        // Ensure the attachment belongs to this Crane.
        if ($attachment->crane_id !== $crane->id) {
            abort(404);
        }

        $disk = Storage::disk('public');

        // Delete the database record first. If this fails, keep the file.
        DB::transaction(function () use ($attachment) {
            $attachment->delete();
        });

        // Remove the physical file after the database transaction succeeds.
        $disk->delete($attachment->file_path);

        return response()->json([
            'message' => 'Attachment deleted successfully.',
        ]);
    }
}