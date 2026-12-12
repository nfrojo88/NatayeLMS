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
            self::Text => __('Text'),
            self::File => __('File'),
            self::Link => __('Link'),
            self::Mixed => __('Text, files and links'),
            self::Video => __('Video'),
        };
    }
}
