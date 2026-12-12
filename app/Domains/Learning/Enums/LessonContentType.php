<?php

namespace App\Domains\Learning\Enums;

/**
 * "video" lessons play a video from the school video library.
 */
enum LessonContentType: string
{
    case Text = 'text';
    case File = 'file';
    case Link = 'link';
    case Mixed = 'mixed';
    case Video = 'video';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::File => 'File',
            self::Link => 'Link',
            self::Mixed => 'Text, files and links',
            self::Video => 'Video',
        };
    }
}
