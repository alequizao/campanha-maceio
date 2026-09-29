<?php

namespace App\Events;

use App\Models\ResultUpdate;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ResultsUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public ResultUpdate $update;

    public function __construct(ResultUpdate $update)
    {
        $this->update = $update;
    }

    public function broadcastOn(): array
    {
        $channels = [new Channel('results')];
        $channels[] = new Channel('results.election.' . $this->update->election_id);
        $channels[] = new Channel('results.office.'   . $this->update->office_id);
        if ($this->update->state_id) {
            $channels[] = new Channel('results.state.' . $this->update->state_id);
        }
        if ($this->update->city_id) {
            $channels[] = new Channel('results.city.' . $this->update->city_id);
        }
        return $channels;
    }

    public function broadcastAs(): string { return 'ResultsUpdated'; }

    public function broadcastWith(): array
    {
        return [
            'id'                => $this->update->id,
            'election_id'       => $this->update->election_id,
            'office_id'         => $this->update->office_id,
            'scope'             => $this->update->scope,
            'state_id'          => $this->update->state_id,
            'city_id'           => $this->update->city_id,
            'percent_processed' => $this->update->percent_processed,
            'summary'           => $this->update->summary,
            'snapshot_at'       => optional($this->update->snapshot_at)->toIso8601String(),
        ];
    }
}
