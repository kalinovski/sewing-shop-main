<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Manager\Concerns\HandlesEntityMedia;
use App\Models\BlogPost;
use Illuminate\Database\Eloquent\Model;

class BlogPostMediaController extends Controller
{
    use HandlesEntityMedia;

    public function index(int $blogPost)
    {
        return $this->indexMedia($blogPost);
    }

    public function store(\Illuminate\Http\Request $request, int $blogPost)
    {
        return $this->storeMedia($request, $blogPost);
    }

    public function update(\Illuminate\Http\Request $request, int $blogPost, int $media)
    {
        return $this->updateMedia($request, $blogPost, $media);
    }

    public function destroy(int $blogPost, int $media)
    {
        return $this->destroyMedia($blogPost, $media);
    }

    public function reorder(\Illuminate\Http\Request $request, int $blogPost)
    {
        return $this->reorderMedia($request, $blogPost);
    }

    public function setMain(int $blogPost, int $media)
    {
        return $this->setMainMedia($blogPost, $media);
    }

    protected function resolveMediaEntity(int $id): Model
    {
        return BlogPost::query()->findOrFail($id);
    }

    protected function mediaStorageDirectory(Model $entity): string
    {
        return 'blog-posts/'.$entity->id;
    }

    protected function mediaAltFallback(Model $entity): string
    {
        return $entity->title;
    }
}
