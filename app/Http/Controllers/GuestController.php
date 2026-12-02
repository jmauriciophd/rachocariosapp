<?php

namespace App\Http\Controllers;

use App\Models\HotelLocation;
use App\Models\RequestType;
use App\Models\Ticket;
use App\Services\TicketOpening;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GuestController
{
    public function show(HotelLocation $location)
    {
        abort_unless($location->area === 'suites', 404);
        $types = RequestType::query()->whereNotNull('guest_priority')->orderBy('name')->get();
        $submissionKey = (string) Str::uuid();
        $formUrl = URL::temporarySignedRoute('guest.store', now()->addHours(2), [
            'location' => $location, 'submission' => $submissionKey,
        ]);

        return view('guest', compact('location', 'types', 'formUrl'));
    }

    public function store(Request $request, HotelLocation $location, string $submission, TicketOpening $opening)
    {
        abort_unless($location->area === 'suites' && Str::isUuid($submission), 404);
        $returnUrl = URL::signedRoute('guest.show', ['location' => $location]);
        $validator = Validator::make($request->all(), [
            'guest_name' => 'required|string|max:100',
            'description' => 'required|string|max:2000',
            'request_type_id' => ['required', 'integer', Rule::exists('request_types', 'id')->whereNotNull('guest_priority')],
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        if ($validator->fails()) {
            throw (new ValidationException($validator))->redirectTo($returnUrl);
        }
        $data = $validator->validated();
        $type = RequestType::query()->whereNotNull('guest_priority')->findOrFail($data['request_type_id']);
        $ticket = new Ticket([
            'area' => $location->area, 'location' => $location->name,
            'category' => 'outros', 'title' => $type->name, 'description' => $data['description'],
            'occupancy' => 'ocupado', 'priority' => 'alta',
        ]);
        $ticket->hotel_location_id = $location->id;
        $ticket->submission_key = $submission;
        $ticket->origin = 'hospede';
        $ticket->triage_required = true;
        $ticket->guest_name = $data['guest_name'];
        $saved = $opening->create($ticket, $type, $request->file('photo'));

        if ($request->expectsJson()) {
            return response()->json(['protocol' => $saved->id], 201);
        }

        return redirect($returnUrl)->with('guest_protocol', ['id' => $saved->id, 'location_id' => $location->id]);
    }
}
