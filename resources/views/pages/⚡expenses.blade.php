<?php

use App\Models\Expense;
use Carbon\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public $amount = '';
    public $category = 'Makan';
    public $spent_at = '';
    public $note = '';

    public function mount()
    {
        $this->spent_at = now()->toDateString();
    }

    public function save()
    {
        $data = $this->validate([
            'amount' => 'required|integer|min:1',
            'category' => 'required|in:Makan,Transportasi,Kuliah,Kos,Hiburan,Lainnya',
            'spent_at' => 'required|date',
            'note' => 'nullable|string|max:255',
        ]);

        Expense::create($data + ['user_id' => auth()->id()]);

        $this->reset('amount', 'note');
    }
        public function delete($id)
    {
        Expense::where('user_id', auth()->id())->findOrFail($id)->delete();
    }
    private function total($from, $to)
    {
        return Expense::where('user_id', auth()->id())
            ->whereBetween('spent_at', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');
    }

    #[Computed]
    public function weekTotal()
    {
        return $this->total(now()->startOfWeek(), now()->endOfWeek());
    }

    #[Computed]
    public function monthTotal()
    {
        return $this->total(now()->startOfMonth(), now()->endOfMonth());
    }

    #[Computed]
    public function expenses()
    {
        return Expense::where('user_id', auth()->id())
            ->latest('spent_at')->latest('id')->take(10)->get();
    }
}; ?>

@php
    $colors = [
        'Makan' => 'bg-orange-100 text-orange-700',
        'Transportasi' => 'bg-sky-100 text-sky-700',
        'Kuliah' => 'bg-violet-100 text-violet-700',
        'Kos' => 'bg-amber-100 text-amber-800',
        'Hiburan' => 'bg-pink-100 text-pink-700',
        'Lainnya' => 'bg-gray-100 text-gray-700',
    ];
    $field = 'w-full rounded-xl border border-gray-200 bg-gray-50 p-3 text-gray-900 focus:outline-emerald-600';
@endphp

<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="rounded-3xl bg-emerald-800 p-6 text-white">
        <p class="text-emerald-100">Pengeluaran bulan ini</p>
        <p class="text-4xl font-bold">Rp {{ number_format($this->monthTotal, 0, ',', '.') }}</p>
        <div class="mt-4 inline-block rounded-xl bg-lime-300 px-4 py-2 text-emerald-950">
            Minggu ini <b>Rp {{ number_format($this->weekTotal, 0, ',', '.') }}</b>
        </div>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-2">
        <form wire:submit="save" class="space-y-3 rounded-2xl border border-gray-200 bg-white p-5 text-gray-900">
            <h2 class="text-lg font-bold">Catat pengeluaran</h2>
            <input type="number" wire:model="amount" placeholder="Jumlah (Rp)" class="{{ $field }}">
            @error('amount') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            <select wire:model="category" class="{{ $field }}">
                @foreach (array_keys($colors) as $item)
                    <option>{{ $item }}</option>
                @endforeach
            </select>

            <input type="date" wire:model="spent_at" class="{{ $field }}">
            <input type="text" wire:model="note" placeholder="Keterangan (opsional)" class="{{ $field }}">

            <button type="submit" class="w-full rounded-xl bg-emerald-700 p-3 font-semibold text-white hover:bg-emerald-800">
                Simpan pengeluaran
            </button>
        </form>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 text-gray-900">
            <h2 class="text-lg font-bold">Riwayat terbaru</h2>
            <ul class="divide-y divide-gray-100">
                @forelse ($this->expenses as $expense)
                    <li class="flex items-center justify-between gap-3 py-3">
                        <div>
                            <span class="rounded-full px-3 py-1 text-sm {{ $colors[$expense->category] ?? '' }}">
                                {{ $expense->category }}
                            </span>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ Carbon::parse($expense->spent_at)->format('d/m/Y') }} {{ $expense->note }}
                            </p>
                        </div>
                        <div class="text-right">
    <b class="whitespace-nowrap">Rp {{ number_format($expense->amount, 0, ',', '.') }}</b>
    <button type="button" wire:click="delete({{ $expense->id }})" wire:confirm="Hapus pengeluaran ini?" class="block w-full text-right text-sm text-red-600 hover:underline">
        Hapus
    </button>
</div>
                    </li>
                @empty
                    <li class="py-3 text-gray-500">Belum ada pengeluaran. Isi form untuk mulai mencatat.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>