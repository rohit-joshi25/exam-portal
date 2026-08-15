<?php

namespace App\Services\Support;

use App\Services\Media\MediaServiceClient;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class SupportAttachmentService
{
    public function __construct(
        private readonly MediaServiceClient $media,
    ) {}

    /**
     * @return list<array{media_uuid:string,original_name:string,mime:string,size_bytes:int}>
     */
    public function uploadFromRequest(Request $request, ?int $schoolId): array
    {
        $files = $request->file('files', []);
        if ($files instanceof UploadedFile) {
            $files = [$files];
        }
        if (! is_array($files) || $files === []) {
            return [];
        }

        $request->validate([
            'files' => ['array', 'max:3'],
            'files.*' => ['file', 'max:4096', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        $out = [];
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $result = $this->media->upload($file, array_filter([
                'school_id' => $schoolId,
                'purpose' => 'support_attachment',
                'kind' => 'attachment',
                'created_by_service' => 'frontend',
            ], fn ($value) => $value !== null && $value !== ''));

            $uuid = is_array($result) ? (string) ($result['body']['asset_id'] ?? '') : '';
            if ($uuid === '') {
                throw ValidationException::withMessages([
                    'files' => 'Could not upload attachment. Try a smaller JPG, PNG, WEBP, or PDF (max 4 MB).',
                ]);
            }

            $out[] = [
                'media_uuid' => $uuid,
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => (int) $file->getSize(),
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $ticket
     * @return array<string, mixed>
     */
    public function withDownloadUrls(array $ticket): array
    {
        $attachments = $ticket['attachments'] ?? [];
        if (! is_array($attachments)) {
            return $ticket;
        }

        foreach ($attachments as $i => $attachment) {
            $uuid = (string) ($attachment['media_uuid'] ?? '');
            $ticket['attachments'][$i]['download_url'] = null;
            if ($uuid === '') {
                continue;
            }
            $result = $this->media->internalDownloadUrl($uuid);
            $ticket['attachments'][$i]['download_url'] = is_array($result)
                ? ($result['body']['download_url'] ?? null)
                : null;
        }

        return $ticket;
    }
}
