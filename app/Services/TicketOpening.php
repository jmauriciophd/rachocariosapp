<?php

namespace App\Services;

use App\Models\RequestType;
use App\Models\Ticket;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class TicketOpening
{
    public function create(Ticket $ticket, ?RequestType $type, ?UploadedFile $photo, ?string $offlineDevice = null): Ticket
    {
        $path = null;
        try {
            return DB::transaction(function () use ($ticket, $type, $photo, $offlineDevice, &$path) {
                if ($type) {
                    $ticket->sector_id = $type->sector_id;
                    $ticket->request_type_id = $type->id;
                }
                $ticket->status = 'aguardando';
                if ($photo) {
                    $path = $photo->store('chamados', 'local');
                    if (!$path) {
                        throw new RuntimeException('Falha ao armazenar a foto.');
                    }
                    $ticket->photo_path = $path;
                }
                $ticket->save();
                if ($ticket->triage_required) {
                    Operations::notifyTriage($ticket);
                }
                $event = $ticket->events()->make(['user_id' => $ticket->user_id, 'action' => 'Chamado aberto']);
                $event->offline_device = $offlineDevice;
                $event->save();

                return $ticket;
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            if ($exception instanceof UniqueConstraintViolationException && $ticket->submission_key) {
                $saved = Ticket::query()->where('submission_key', $ticket->submission_key)
                    ->where('hotel_location_id', $ticket->hotel_location_id)
                    ->where('origin', $ticket->origin ?? 'funcionario')
                    ->where('user_id', $ticket->user_id)->first();
                if ($saved) {
                    return $saved;
                }
            }

            throw $exception;
        }
    }
}
