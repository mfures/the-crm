<?php

namespace Modules\Tickets\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Tickets\Models\Event;

class EventController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $events = Event::query()
            ->orderBy('starts_at')
            ->orderBy('id') // Events can start at the same time. Without this, one could show up on two pages.
            ->paginate();

        return EventResource::collection($events);
    }

    public function show(Event $event): EventResource
    {
        return new EventResource($event);
    }
}
