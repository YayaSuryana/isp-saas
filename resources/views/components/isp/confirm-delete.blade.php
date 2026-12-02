{{--
    Delete button with a confirmation modal. One modal per button keeps it
    working without extra JavaScript; Bootstrap moves focus into it.
--}}
@props(['action', 'name', 'id', 'label' => 'Hapus', 'title' => 'Hapus data?', 'text' => null])
<button type="button" class="btn btn-link text-danger p-0 isp-table__action" data-toggle="modal" data-target="#{{ $id }}">
    {{ $label }}<span class="sr-only"> {{ $name }}</span>
</button>
<x-isp.modal :id="$id" :title="$title" :subtitle="$name" icon="warning">
    <p class="mb-0">{{ $text ?? 'Data ini disembunyikan dari daftar dan tidak bisa dipakai lagi. Kodenya tetap tersimpan, jadi tidak bisa dipakai ulang.' }}</p>
    <x-slot:footer>
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
        <form method="POST" action="{{ $action }}" class="m-0">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">{{ $label }}</button>
        </form>
    </x-slot:footer>
</x-isp.modal>
