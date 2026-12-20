<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Manager\Concerns\HandlesEntityMedia;
use App\Models\Page;
use Illuminate\Database\Eloquent\Model;

class PageMediaController extends Controller
{
    use HandlesEntityMedia;

    public function index(int $page)
    {
        return $this->indexMedia($page);
    }

    public function store(\Illuminate\Http\Request $request, int $page)
    {
        return $this->storeMedia($request, $page);
    }

    public function update(\Illuminate\Http\Request $request, int $page, int $media)
    {
        return $this->updateMedia($request, $page, $media);
    }

    public function destroy(int $page, int $media)
    {
        return $this->destroyMedia($page, $media);
    }

    public function reorder(\Illuminate\Http\Request $request, int $page)
    {
        return $this->reorderMedia($request, $page);
    }

    public function setMain(int $page, int $media)
    {
        return $this->setMainMedia($page, $media);
    }

    protected function resolveMediaEntity(int $id): Model
    {
        return Page::query()->findOrFail($id);
    }

    protected function mediaStorageDirectory(Model $entity): string
    {
        return 'pages/'.$entity->id;
    }

    protected function mediaAltFallback(Model $entity): string
    {
        return $entity->title;
    }
}
