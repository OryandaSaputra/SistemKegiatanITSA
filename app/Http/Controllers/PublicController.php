<?php

namespace App\Http\Controllers;

use App\Models\Event;

class PublicController extends Controller
{
    public function home()
    {
        $events = Event::query()
            ->select(['id', 'applicant_id', 'event_name', 'event_description', 'event_date', 'event_location', 'stage'])
            ->whereIn('stage', Event::PUBLIC_STAGES)
            ->where('event_date', '>=', today()->toDateString())
            ->with([
                'applicant:id,name,avatar',
                'documents' => fn ($query) => $query->where('document_type', 'poster')->latest('id'),
            ])
            ->orderBy('event_date')
            ->limit(8)
            ->get();

        return view('public.home', compact('events'));
    }

    public function needLogin()
    {
        return view('public.need-login');
    }
}
