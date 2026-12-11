<?php

namespace App\Domains\Learning\Enums;

/**
 * "video" is reserved for the EduTube integration (Phase 6).
 */
enum LessonContentType: string
{
    case Text = 'text';
    case File = 'file';
    case Link = 'link';
    case Mixed = 'mixed';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::File => 'File',
            self::Link => 'Link',
            self::Mixed => 'Text, files and links',
        };
    }
}
