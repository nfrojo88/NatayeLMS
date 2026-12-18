@php($source = old('video', $lesson?->video_provider?->value ?? 'none'))
<x-field :label="__('Title')" name="title" :value="old('title', $lesson?->title)" required maxlength="150" />
<fieldset class="space-y-2 text-sm">
    <legend class="mb-1.5 font-medium text-slate-700">{{ __('Video') }}</legend>
    <label class="flex items-center gap-2"><input type="radio" name="video" value="none" @checked($source === 'none')> {{ __('No video') }}</label>
    <label class="flex items-center gap-2"><input type="radio" name="video" value="youtube" @checked($source === 'youtube')> YouTube</label>
    <label class="flex items-center gap-2"><input type="radio" name="video" value="upload" @checked($source === 'upload')> {{ __('Upload a video file (MP4 or WebM)') }}</label>
</fieldset>
<x-field :label="__('YouTube address')" name="youtube_url" :value="old('youtube_url', $lesson?->video_provider === \App\Domains\Video\Enums\VideoProvider::YouTube ? 'https://www.youtube.com/watch?v='.$lesson->provider_video_id : '')" maxlength="255" :hint="__('Only when the video is on YouTube.')" />
<x-field :label="__('Video file')" name="file" type="file" accept="video/mp4,video/webm" :hint="$lesson?->original_filename ? __('Now: :file. Choose a file only to replace it.', ['file' => $lesson->original_filename]) : __('Only when uploading. Up to 500 MB.')" />
<x-textarea :label="__('Notes (optional)')" name="body" rows="8" maxlength="20000" :value="$lesson?->body" :hint="__('Shown under the video. You can use Markdown: # heading, **bold**, - list.')" />
@if ($lesson)
    <x-field :label="__('Order')" name="sequence" type="number" min="1" max="999" :value="old('sequence', $lesson->sequence)" />
@endif
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_free" value="1" @checked(old('is_free', $lesson?->is_free))>
    {{ __('Free sample: anyone can watch this lesson') }}
</label>
