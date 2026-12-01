<?php

namespace App\Models\Concerns;

use App\Support\Audit;
use Spatie\Activitylog\Contracts\Activity;

trait LogsRequestContext
{
    public function tapActivity(Activity $activity, string $eventName): void
    {
        if (! request()->hasSession()) {
            return;
        }

        $activity->forceFill(Audit::context());
    }
}
