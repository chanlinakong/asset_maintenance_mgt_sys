<?php

namespace App\Http\Controllers;

use App\Models\Part;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PartAttachmentController extends Controller
{
    private const ALLOWED_EXTENSIONS = [
        'pdf',
        'doc',
        'docx',
        'jpg',
        'jpeg',
        'png',
        'webp',
    ];

    public function store(Request $request, Part $part): JsonResponse
    {
        $validated = $request->validate([
            'files' => [
                'required',
                'array',
                'min:1',
                'max:10',
            ],

            'files.*' => [
                'required',
                'file',
                'mimes:pdf,doc,docx,jpg,jpeg,png,webp',
                'max:10240',
            ],
        ]);

        // Apply the stricter 5 MB limit to images.
        foreach ($validated['files'] as $file) {
            $extension = strtolower($file->getClientOriginalExtension());

            if (
                in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)
                && $file->getSize() > 5 * 1024 * 1024
            ) {
                throw ValidationException::withMessages([
                    'files' => [
                        "{$file->getClientOriginalName()}: images cannot exceed 5 MB.",
                    ],
                ]);
            }

            if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
                throw ValidationException::withMessages([
                    'files' => [
                        "{$file->getClientOriginalName()}: unsupported file type.",
                    ],
                ]);
            }
        }

        $attachments = [];

        foreach ($validated['files'] as $file) {
            $extension = strtolower($file->getClientOriginalExtension());

            $directory = "parts/{$part->id}/attachments";

            $storedName = Str::uuid() . '.' . $extension;

            $path = $file->storeAs(
                $directory,
                $storedName,
                'public'
            );

            try {
                $attachment = DB::transaction(function () use (
                    $part,
                    $file,
                    $path,
                    $request
                ) {
                    return $part->attachments()->create([
                        'uploaded_by' => $request->user()?->id,
                        'original_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'file_type' => $file->getMimeType()
                            ?? 'application/octet-stream',
                        'file_size' => $file->getSize(),
                    ]);
                });
            } catch (Throwable $exception) {
                Storage::disk('public')->delete($path);

                throw $exception;
            }

            $attachments[] = [
                'id' => $attachment->id,
                'name' => $attachment->original_name,
                'size' => $attachment->file_size,
                'extension' => strtolower(
                    pathinfo(
                        $attachment->original_name,
                        PATHINFO_EXTENSION
                    )
                ),
                'url' => asset('storage/' . ltrim(
                    $attachment->file_path,
                    '/'
                )),
                'status' => 'complete',
                'progress' => 100,
                'isExisting' => true,
                'deleting' => false,
            ];
        }

        return response()->json([
            'message' => 'Attachments uploaded successfully.',
            'attachments' => $attachments,
        ], 201);
    }

    public function destroy(Part $part, int $attachment): JsonResponse
    {
        $file = $part->attachments()->findOrFail($attachment);

        $filePath = $file->file_path;

        $file->delete();

        $deleted = Storage::disk('public')->delete($filePath);

        if (! $deleted && Storage::disk('public')->exists($filePath)) {
            report(new RuntimeException(
                "Failed to delete part attachment: {$filePath}"
            ));
        }

        return response()->json([
            'message' => 'Attachment deleted successfully.',
        ]);
    }
}
