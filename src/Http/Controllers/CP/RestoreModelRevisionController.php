<?php

namespace StatamicRadPack\Runway\Http\Controllers\CP;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Statamic\Http\Controllers\CP\CpController;
use StatamicRadPack\Runway\Resource;

class RestoreModelRevisionController extends CpController
{
    public function __invoke(Request $request, Resource $resource, Model $model)
    {
        $this->authorize('edit', [$resource, $model]);

        $target = $model->revision($request->revision);

        abort_unless($target, 404);

        if ($model->published()) {
            $target->toWorkingCopy()->date(now())->save();
        } else {
            $model->makeFromRevision($target)->published(false)->save();
        }

        session()->flash('success', __('Revision restored'));
    }
}
