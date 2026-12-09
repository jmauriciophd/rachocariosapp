<?php

namespace App\Services;

use App\Models\RequestType;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class TicketOpening
{
    public function create(Ticket $ticket, ?RequestType $type, ?UploadedFile $photo, ?string $offlineDevice = null, array $additionalPhotos = [], ?User $actor = null): Ticket
    {
        $paths = [];
        try {
            return DB::transaction(function () use ($ticket, $type, $photo, $offlineDevice, $additionalPhotos, $actor, &$paths) {
                if ($type) {
                    $ticket->sector_id = $type->sector_id;
                    $ticket->request_type_id = $type->id;
                }
                $before = TicketPriority::state($ticket);
                $guest = $ticket->origin === 'hospede';
                if ($guest) {
                    $ticket->important = true;
                    $ticket->priority = TicketPriority::elevated($ticket->priority);
                } elseif ($ticket->important || $ticket->priority !== 'media') {
                    abort_unless($actor && TicketPriority::canManage($actor, $ticket), 403,
                        'Somente a gestão do setor pode definir a prioridade do chamado.');
                    if ($ticket->important) {
                        $before['important'] = false;
                        $ticket->priority = TicketPriority::elevated($ticket->priority);
                    }
                }
                $ticket->status = 'aguardando';
                $photos = $photo ? [$photo, ...$additionalPhotos] : $additionalPhotos;
                foreach ($photos as $attachment) {
                    $path = $attachment->store('chamados', 'local');
                    if (!$path) {
                        throw new RuntimeException('Falha ao armazenar a foto.');
                    }
                    $paths[] = $path;
                }
                if ($paths) {
                    $ticket->photo_path = $paths[0];
                    if (count($paths) > 1) {
                        $ticket->additional_photo_paths = array_slice($paths, 1);
                    }
                }
                $ticket->save();
                if ($ticket->triage_required) {
                    Operations::notifyTriage($ticket);
                }
                $event = $ticket->events()->make([
                    'user_id' => $ticket->user_id, 'action' => 'Chamado aberto',
                    'note' => $guest ? 'Prioridade automática para pedido de hóspede.' : null,
                ]);
                $event->offline_device = $offlineDevice;
                $event->save();
                if (!$guest && $ticket->important && $actor) {
                    TicketPriority::record($actor, $ticket, $before);
                }

                return $ticket;
            });
        } catch (Throwable $exception) {
            if ($paths) {
                Storage::disk('local')->delete($paths);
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
