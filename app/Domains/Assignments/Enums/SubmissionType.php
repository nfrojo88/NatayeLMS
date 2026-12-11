<?php

namespace App\Domains\Assignments\Enums;

enum SubmissionType: string
{
    case Text = 'text';
    case File = 'file';
    case TextAndFile = 'text_and_file';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }

    public function allowsText(): bool
    {
        return $this !== self::File;
    }

    public function allowsFiles(): bool
    {
        return $this !== self::Text;
    }
}
