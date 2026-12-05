<?php

namespace App\Models;

use App\Support\YouTube;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/** @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 */
class HomepageBanner extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'version' => 'integer', 'position' => 'integer',
            'youtube_autoplay' => 'boolean', 'youtube_sound' => 'boolean'];
    }

    /** @return list<array<string, mixed>> */
    public static function visible(): array
    {
        $now = now();

        return array_values(self::where('status', 'published')
            ->where(fn ($query) => $query->where(fn ($images) => $images->where('media_type', 'image')->whereNotNull('image_path'))
                ->orWhere(fn ($videos) => $videos->where('media_type', 'youtube')->whereNotNull('youtube_url')))
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $now))
            ->orderBy('position')->orderBy('id')->limit(6)->get()
            ->map(fn ($banner) => [
                ...$banner->only(['id', 'title', 'subtitle', 'image_alt', 'link_label', 'link_path', 'background_theme', 'gradient_start', 'gradient_end']),
                'media_type' => $banner->media_type,
                'youtube_embed_url' => $banner->media_type === 'youtube' && ($id = YouTube::videoId($banner->youtube_url))
                    ? 'https://www.youtube-nocookie.com/embed/'.$id.'?autoplay='.(int) $banner->youtube_autoplay.'&mute='.(int) (! $banner->youtube_sound).'&playsinline=1' : null,
                'image_url' => $banner->image_path ? Storage::disk('public')->url($banner->image_path) : null,
            ])->all());
    }
}
