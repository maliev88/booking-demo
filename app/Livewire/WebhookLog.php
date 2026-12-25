<?php

namespace App\Livewire;

use App\Models\WebhookEvent;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Внешняя система')]
class WebhookLog extends Component
{
    public function render()
    {
        $scheduleId = Auth::user()->schedule()->value('id');

        return view('livewire.webhook-log', [
            'events' => $scheduleId
                ? WebhookEvent::query()->where('payload->schedule->id', $scheduleId)->latest('id')->limit(50)->get()
                : collect(),
        ]);
    }
}
