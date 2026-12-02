<?php

namespace Database\Seeders;

use App\Features\Media\Services\MediaService;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Cover images for the seeded blog articles, from content/stagy/blog-covers/
 * (one JPG per article slug). Each goes through the media library like a CMS
 * upload. An article that already has a cover keeps it. Skipped when no user
 * exists yet to own the uploads.
 */
class StagyBlogCoversSeeder extends Seeder
{
    public function run(MediaService $media): void
    {
        $uploader = User::query()->where('email', 'admin@example.com')->first() ?? User::query()->oldest()->first();

        if ($uploader === null) {
            return;
        }

        foreach (glob(__DIR__.'/content/stagy/blog-covers/*.jpg') ?: [] as $path) {
            $post = Post::query()->where('locale', 'id')->where('slug', basename($path, '.jpg'))->whereNull('cover_image_id')->first();

            if ($post === null) {
                continue;
            }

            $cover = $media->upload($uploader, new UploadedFile($path, basename($path), 'image/jpeg', null, true), ['folder' => 'blog', 'alt_text' => $post->title]);

            $post->update(['cover_image_id' => $cover->getKey()]);
        }
    }
}
