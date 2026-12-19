<x-filament-panels::page>
    {{-- Dokumen dimuat dari rute cetak yang sama, jadi tampilan dan PDF tetap identik. --}}
    <iframe
        id="dokumen-penawaran"
        src="{{ route('decora.print.quotation', $this->getRecord()) }}"
        title="Penawaran {{ $this->getRecord()->number }}"
        style="width: 100%; height: 85vh; border: 1px solid #e5e7eb; border-radius: 12px; background: #fff;"
    ></iframe>
</x-filament-panels::page>
