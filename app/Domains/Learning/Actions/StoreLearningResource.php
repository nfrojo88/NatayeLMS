<?php

namespace App\Domains\Learning\Actions;

use App\Domains\Learning\Models\LearningResource;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Store an upload on the private disk under the school's folder.
 * File names are random; the original name is kept for downloads.
 */
class StoreLearningResource
{
    /** Allowed extensions; the content type is checked as well (Blueprint §7 security). */
    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'jpg', 'jpeg', 'png', 'gif', 'mp3', 'mp4'];

    public const MAX_KILOBYTES = 20 * 1024;

    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function handle(UploadedFile $file, ?string $title = null): LearningResource
    {
        $school = $this->currentSchool->require();
        $path = Storage::disk(LearningResource::DISK)->putFile("schools/{$school->id}/resources", $file);

        return LearningResource::create([
            'uploaded_by_user_id' => Auth::id(),
            'title' => filled($title) ? $title : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'resource_type' => 'file',
            'storage_key' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'file_size' => $file->getSize(),
        ]);
    }
}
