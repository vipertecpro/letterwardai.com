<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreChannelRequest;
use App\Http\Requests\SuperAdmin\UpdateChannelRequest;
use App\Models\Channel;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChannelController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/channels/index', [
            'channels' => Channel::query()
                ->with('settings')
                ->when($request->filled('search'), function ($query) use ($request): void {
                    $search = '%'.$request->string('search')->toString().'%';
                    $query->where('name', 'like', $search)->orWhere('slug', 'like', $search);
                })
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
                ->orderBy('display_order')
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Channel $channel): array => $this->serializeChannel($channel)),
            'filters' => $request->only(['search', 'status']),
            'statuses' => [
                Channel::STATUS_ACTIVE => 'Active',
                Channel::STATUS_INACTIVE => 'Inactive',
            ],
        ]);
    }

    public function store(StoreChannelRequest $request, AuditLogService $audit): RedirectResponse
    {
        $channel = Channel::create($request->validated());
        $this->syncSettings($channel);

        $audit->record('channel.created', user: $request->user(), entity: $channel, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Channel created.']);
    }

    public function update(UpdateChannelRequest $request, Channel $channel, AuditLogService $audit): RedirectResponse
    {
        $channel->update($request->validated());
        $this->syncSettings($channel);

        $audit->record('channel.updated', user: $request->user(), entity: $channel, request: $request);

        return back()->with('toast', ['type' => 'success', 'message' => 'Channel updated.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeChannel(Channel $channel): array
    {
        return [
            'id' => $channel->id,
            'name' => $channel->name,
            'slug' => $channel->slug,
            'logo_path' => $channel->logo_path,
            'color' => $channel->color,
            'character_limit' => $channel->character_limit,
            'caption_limit' => $channel->caption_limit,
            'recommended_hashtags' => $channel->recommended_hashtags ?? [],
            'recommended_image_count' => $channel->recommended_image_count,
            'recommended_video_duration_seconds' => $channel->recommended_video_duration_seconds,
            'recommended_tone' => $channel->recommended_tone,
            'aspect_ratio' => $channel->aspect_ratio,
            'description_limit' => $channel->description_limit,
            'display_order' => $channel->display_order,
            'status' => $channel->status,
            'future_api_credentials_enabled' => $channel->future_api_credentials_enabled,
            'future_oauth_enabled' => $channel->future_oauth_enabled,
            'future_auto_publishing_enabled' => $channel->future_auto_publishing_enabled,
            'settings_count' => $channel->settings->count(),
        ];
    }

    private function syncSettings(Channel $channel): void
    {
        foreach ($this->settingsPayload($channel) as $index => $payload) {
            $channel->settings()->updateOrCreate(
                ['key' => $payload['key']],
                [
                    'value' => ['value' => $payload['value']],
                    'value_type' => $payload['value_type'],
                    'is_public' => true,
                    'display_order' => $index,
                    'description' => $payload['description'],
                ],
            );
        }
    }

    /**
     * @return array<int, array{key: string, value: mixed, value_type: string, description: string}>
     */
    private function settingsPayload(Channel $channel): array
    {
        return [
            ['key' => 'character_limit', 'value' => $channel->character_limit, 'value_type' => 'integer', 'description' => 'Maximum post character count.'],
            ['key' => 'caption_limit', 'value' => $channel->caption_limit, 'value_type' => 'integer', 'description' => 'Maximum caption character count.'],
            ['key' => 'recommended_hashtags', 'value' => $channel->recommended_hashtags ?? [], 'value_type' => 'array', 'description' => 'Default hashtag recommendations.'],
            ['key' => 'recommended_image_count', 'value' => $channel->recommended_image_count, 'value_type' => 'integer', 'description' => 'Recommended image count for this channel.'],
            ['key' => 'recommended_video_duration_seconds', 'value' => $channel->recommended_video_duration_seconds, 'value_type' => 'integer', 'description' => 'Recommended video duration in seconds.'],
            ['key' => 'recommended_tone', 'value' => $channel->recommended_tone, 'value_type' => 'string', 'description' => 'Preferred tone guidance.'],
            ['key' => 'aspect_ratio', 'value' => $channel->aspect_ratio, 'value_type' => 'string', 'description' => 'Recommended creative aspect ratio.'],
            ['key' => 'description_limit', 'value' => $channel->description_limit, 'value_type' => 'integer', 'description' => 'Maximum description character count.'],
        ];
    }
}
