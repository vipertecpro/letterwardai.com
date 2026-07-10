<?php

namespace App\Services\Mvp;

use App\Models\Channel;
use App\Models\Project;
use Illuminate\Support\Arr;

class ProjectChannelService
{
    /**
     * @param  array<int, string>  $channelNames
     */
    public function sync(Project $project, array $channelNames, ?string $fallbackChannel = null): void
    {
        $names = collect($channelNames)
            ->push($fallbackChannel)
            ->filter(fn (?string $name): bool => $name !== null && trim($name) !== '')
            ->map(fn (string $name): string => trim($name))
            ->unique(fn (string $name): string => mb_strtolower($name))
            ->values();

        if ($names->isEmpty()) {
            return;
        }

        $slugs = $names->map(fn (string $name): string => str($name)->slug()->toString());
        $channels = Channel::query()
            ->where('status', Channel::STATUS_ACTIVE)
            ->where(function ($query) use ($names, $slugs): void {
                $query->whereIn('name', $names)->orWhereIn('slug', $slugs);
            })
            ->get();

        if ($channels->isEmpty()) {
            return;
        }

        $pivot = $channels->mapWithKeys(fn (Channel $channel): array => [
            $channel->id => [
                'status' => 'active',
                'settings_snapshot' => $this->snapshot($channel),
            ],
        ])->all();

        $project->channels()->sync($pivot);
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Channel $channel): array
    {
        return Arr::only($channel->toArray(), [
            'character_limit',
            'caption_limit',
            'recommended_hashtags',
            'recommended_image_count',
            'recommended_video_duration_seconds',
            'recommended_tone',
            'aspect_ratio',
            'description_limit',
        ]);
    }
}
