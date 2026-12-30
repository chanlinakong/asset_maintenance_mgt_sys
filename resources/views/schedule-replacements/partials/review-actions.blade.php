 @php
     $user = auth()->user();
     $isAdmin = $user?->role?->value === 'admin';
     $isPerformer = $scheduleReplacement->performed_by === $user?->id;
     $canSubmit = $scheduleReplacement->isEditable() && ($isPerformer || $isAdmin);
     $canReview = $isAdmin && $scheduleReplacement->status === 'submitted';
 @endphp

 <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
     <div class="mb-4">
         <h2 class="text-base font-semibold text-gray-900">Workflow</h2>
         <p class="mt-1 text-sm text-gray-500">
             Submit this record for administrative review or review a submitted record.
         </p>
     </div>

     @if ($canSubmit)
         <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
             <h3 class="text-sm font-semibold text-blue-900">
                 Ready for submission?
             </h3>
             <p class="mt-1 text-xs text-blue-800">
                 Review the replacement details and parts before submitting.
                 Submitted records cannot be edited unless returned.
             </p>

             <form action="{{ route('schedule-replacements.submit', $scheduleReplacement) }}" method="POST" class="mt-3"
                 onsubmit="return confirm('Submit this schedule replacement for review?')">
                 @csrf

                 <button type="submit"
                     class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                     Submit for Review
                 </button>
             </form>
         </div>
     @endif

     @if ($canReview)
         <div class="space-y-4">
             <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                 <p class="text-sm font-medium text-amber-900">
                     This record is awaiting review.
                 </p>
                 <p class="mt-1 text-xs text-amber-800">
                     Approve the replacement or return it with correction notes.
                 </p>
             </div>

             <form action="{{ route('schedule-replacements.review', $scheduleReplacement) }}" method="POST"
                 class="space-y-4">
                 @csrf

                 <div>
                     <label for="review_notes" class="mb-1.5 block text-sm font-medium text-gray-700">
                         Review Notes
                     </label>

                     <textarea id="review_notes" name="review_notes" rows="3"
                         placeholder="Explain any required corrections when returning the record..."
                         class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('review_notes') }}</textarea>

                     @error('review_notes')
                         <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                     @enderror
                 </div>

                 <div class="flex flex-wrap gap-2">
                     <button type="submit" name="decision" value="approve"
                         class="rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700"
                         onclick="return confirm('Approve this schedule replacement?')">
                         Approve
                     </button>

                     <button type="submit" name="decision" value="return"
                         class="rounded-lg border border-amber-300 bg-white px-4 py-2 text-sm font-medium text-amber-700 hover:bg-amber-50"
                         onclick="return confirm('Return this schedule replacement for correction?')">
                         Return for Correction
                     </button>
                 </div>
             </form>
         </div>
     @endif

     @if ($scheduleReplacement->status === 'approved')
         <div class="rounded-lg border border-green-200 bg-green-50 p-4">
             <p class="text-sm font-medium text-green-900">
                 This schedule replacement has been approved.
             </p>

             @if ($scheduleReplacement->reviewer)
                 <p class="mt-1 text-xs text-green-800">
                     Reviewed by {{ $scheduleReplacement->reviewer->name }}
                     @if ($scheduleReplacement->reviewed_at)
                         · {{ $scheduleReplacement->reviewed_at->format('d M Y, h:i A') }}
                     @endif
                 </p>
             @endif
         </div>
     @endif

     @if ($scheduleReplacement->status === 'returned')
         <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
             <p class="text-sm font-semibold text-amber-900">
                 This record was returned for correction.
             </p>

             @if ($scheduleReplacement->review_notes)
                 <p class="mt-2 whitespace-pre-line text-sm text-amber-800">
                     {{ $scheduleReplacement->review_notes }}
                 </p>
             @endif
         </div>
     @endif
 </section>
