@php
    $hasUploadedVideo = filled($lesson->video_file) || (bool) ($lesson->has_video_file ?? false);
    $hasPdf = filled($lesson->pdf_file) || (bool) ($lesson->has_pdf ?? false);
    $youtubeEmbed = youtube_embed_url($lesson->video_link ?? null);
    $externalUrl = filled($lesson->video_link)
        ? (Str::startsWith($lesson->video_link, ['http://', 'https://']) ? $lesson->video_link : 'https://'.$lesson->video_link)
        : null;
    $videoSrc = $hasUploadedVideo && $lesson->id
        ? route('student.elearning.file', ['id' => $lesson->id, 'kind' => 'video'])
        : public_storage_url($lesson->video_file);
    $pdfSrc = $hasPdf && $lesson->id
        ? route('student.elearning.file', ['id' => $lesson->id, 'kind' => 'pdf'])
        : public_storage_url($lesson->pdf_file);
@endphp

<div class="space-y-4">
    @if($youtubeEmbed)
        <div class="overflow-hidden rounded-2xl border border-red-100 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-red-50 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-800">
                <i class="bi bi-youtube text-lg text-red-600"></i>
                YouTube
            </div>
            <div class="aspect-video bg-black">
                <iframe
                    class="h-full w-full"
                    src="{{ $youtubeEmbed }}"
                    title="YouTube video"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen
                    loading="lazy"
                ></iframe>
            </div>
        </div>
    @elseif($externalUrl)
        <a href="{{ $externalUrl }}" target="_blank" rel="noopener noreferrer"
            class="flex items-center justify-between rounded-2xl border border-blue-100 bg-blue-50 px-4 py-4 text-blue-800 transition hover:bg-blue-100">
            <span class="flex items-center gap-2 font-semibold">
                <i class="bi bi-play-circle"></i>
                Watch video link
            </span>
            <i class="bi bi-box-arrow-up-right"></i>
        </a>
    @endif

    @if($hasUploadedVideo && $videoSrc)
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-gray-100 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-800">
                <i class="bi bi-camera-video text-indigo-600"></i>
                Lesson video
            </div>
            <video controls playsinline class="w-full bg-black" preload="metadata">
                <source src="{{ $videoSrc }}" type="video/mp4">
            </video>
        </div>
    @endif

    @if($hasPdf && $pdfSrc)
        <div class="rounded-2xl border border-orange-100 bg-orange-50 p-4">
            <div class="mb-3 flex items-center gap-2 font-semibold text-gray-900">
                <i class="bi bi-file-earmark-pdf text-orange-600"></i>
                Notes &amp; PDF
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <a href="{{ $pdfSrc }}" target="_blank" rel="noopener noreferrer"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">
                    <i class="bi bi-eye"></i> View
                </a>
                <a href="{{ $pdfSrc }}" download
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                    <i class="bi bi-download"></i> Download
                </a>
            </div>
        </div>
    @endif

    @if(! $youtubeEmbed && ! $externalUrl && ! ($hasUploadedVideo && $videoSrc) && ! ($hasPdf && $pdfSrc))
        <div class="rounded-2xl border border-dashed border-gray-200 bg-gray-50 px-4 py-6 text-center text-sm text-gray-500">
            No video or PDF attached to this lesson yet.
        </div>
    @endif
</div>
