<?php

namespace App\Livewire\Portal\Search;

use App\Domain\Archive\Models\Archive;
use App\Domain\Asset\Models\Asset;
use App\Domain\Correspondence\Models\IncomingLetter;
use App\Domain\Correspondence\Models\OutgoingLetter;
use App\Domain\Documentation\Models\Activity;
use App\Domain\Employee\Models\Employee;
use App\Domain\Helpdesk\Models\HelpdeskTicket;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $query = '';

    public array $results = [];

    public function mount(): void
    {
        $this->query = (string) request()->query('query', '');
        if ($this->query !== '') {
            $this->search();
        }
    }

    public function search(): void
    {
        abort_unless(auth()->user()->canAny(['pegawai.view', 'arsip.view', 'persuratan.view', 'dokumentasi.view', 'bmn.view', 'helpdesk.view']), 403);

        if (strlen($this->query) < 2) {
            $this->results = [];

            return;
        }

        $term = '%'.$this->query.'%';
        $results = [];

        if (auth()->user()->can('pegawai.view')) {
            $results[] = Employee::query()->where('full_name', 'like', $term)->limit(5)->get()->map(fn ($e) => ['type' => 'Pegawai', 'name' => $e->full_name, 'id' => $e->id])->all();
        }
        if (auth()->user()->can('arsip.view')) {
            $results[] = Archive::query()->where('title', 'like', $term)->limit(5)->get()->map(fn ($a) => ['type' => 'Arsip', 'name' => $a->title, 'id' => $a->id])->all();
        }
        if (auth()->user()->can('persuratan.view')) {
            $results[] = IncomingLetter::query()->where('subject', 'like', $term)->limit(5)->get()->map(fn ($l) => ['type' => 'Surat Masuk', 'name' => $l->subject, 'id' => $l->id])->all();
            $results[] = OutgoingLetter::query()->where('subject', 'like', $term)->limit(5)->get()->map(fn ($l) => ['type' => 'Surat Keluar', 'name' => $l->subject, 'id' => $l->id])->all();
        }
        if (auth()->user()->can('dokumentasi.view')) {
            $results[] = Activity::query()->where('name', 'like', $term)->limit(5)->get()->map(fn ($a) => ['type' => 'Kegiatan', 'name' => $a->name, 'id' => $a->id])->all();
        }
        if (auth()->user()->can('bmn.view')) {
            $results[] = Asset::query()->where('name', 'like', $term)->limit(5)->get()->map(fn ($a) => ['type' => 'BMN', 'name' => $a->name, 'id' => $a->id])->all();
        }
        if (auth()->user()->can('helpdesk.view')) {
            $results[] = HelpdeskTicket::query()->where('title', 'like', $term)->limit(5)->get()->map(fn ($t) => ['type' => 'Helpdesk', 'name' => $t->ticket_number.' - '.$t->title, 'id' => $t->id])->all();
        }

        $this->results = array_merge(...$results);
    }

    public function render()
    {
        return view('livewire.portal.search.global-search')->layout('components.layouts.portal', ['title' => 'Pencarian']);
    }
}
