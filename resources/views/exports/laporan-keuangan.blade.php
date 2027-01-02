
<table>
    <thead>
        {{-- HEADER LAPORAN --}}
        <tr>
            <th colspan="8" style="font-size: 16px; font-weight: bold; text-align: center;">
                CV MAHESA KARYA PERDANA
            </th>
        </tr>
        <tr>
            <th colspan="8" style="font-size: 13px; font-weight: bold; text-align: center;">
                LAPORAN KEUANGAN PROYEK
            </th>
        </tr>
        <tr>
            <th colspan="8" style="font-size: 10px; text-align: center;">
                Dicetak pada: {{ now()->translatedFormat('d F Y') }}
            </th>
        </tr>
        <tr>
            <th colspan="8"></th>
        </tr>

        {{-- INFORMASI PROYEK --}}
        <tr>
            <th colspan="8" style="font-weight: bold; font-size: 11px;">
                INFORMASI PROYEK
            </th>
        </tr>
        <tr>
            <th style="font-weight: bold;">Nama Proyek</th>
            <td colspan="3">{{ $proyek->nama_proyek }}</td>
            <th style="font-weight: bold;">Lokasi</th>
            <td colspan="3">{{ $proyek->lokasi ?? '-' }}</td>
        </tr>
        <tr>
            <th style="font-weight: bold;">Periode Proyek</th>
            <td colspan="3">
                {{ $proyek->tanggal_mulai?->format('d/m/Y') ?? '-' }}
                s.d.
                {{ $proyek->estimasi_selesai?->format('d/m/Y') ?? '-' }}
            </td>
            <th style="font-weight: bold;">Status Proyek</th>
            <td colspan="3">{{ ucfirst($proyek->status ?? '-') }}</td>
        </tr>
        <tr>
            <th style="font-weight: bold;">Total Anggaran</th>
            <td colspan="3">{{ $totalAnggaran }}</td>
            <th style="font-weight: bold;">Dana Dicairkan</th>
            <td colspan="3">{{ $totalPemasukan }}</td>
        </tr>
        <tr>
            <th style="font-weight: bold;">Total Pengeluaran</th>
            <td colspan="3">{{ $totalPengeluaran }}</td>
            <th style="font-weight: bold;">Sisa Dana Tersedia</th>
            <td colspan="3">{{ $sisaDana }}</td>
        </tr>
        <tr>
            <th colspan="8"></th>
        </tr>

        {{-- RINCIAN TRANSAKSI --}}
        <tr>
            <th colspan="8" style="font-weight: bold; font-size: 11px;">
                RINCIAN TRANSAKSI KEUANGAN
            </th>
        </tr>
        <tr>
            <th style="font-weight: bold; background-color: #222222; color: #FFFFFF; text-align: center;">
                No.
            </th>
            <th style="font-weight: bold; background-color: #222222; color: #FFFFFF; text-align: center;">
                Tanggal
            </th>
            <th style="font-weight: bold; background-color: #222222; color: #FFFFFF; text-align: center;">
                Jenis
            </th>
            <th style="font-weight: bold; background-color: #222222; color: #FFFFFF; text-align: center;">
                Jenis Pembayaran
            </th>
            <th style="font-weight: bold; background-color: #222222; color: #FFFFFF; text-align: center;">
                Kategori
            </th>
            <th style="font-weight: bold; background-color: #222222; color: #FFFFFF; text-align: center;">
                Keterangan
            </th>
            <th style="font-weight: bold; background-color: #222222; color: #FFFFFF; text-align: center;">
                Pemasukan (Rp)
            </th>
            <th style="font-weight: bold; background-color: #222222; color: #FFFFFF; text-align: center;">
                Pengeluaran (Rp)
            </th>
        </tr>
    </thead>

    <tbody>
        @forelse ($keuangans as $index => $transaksi)
            @php
                $isPemasukan = $transaksi->tipe === 'Pemasukan';

                $metodePembayaran = match (strtolower((string) $transaksi->metode_pembayaran)) {
                    'cash' => 'Tunai',
                    'transfer' => 'Transfer',
                    default => '-',
                };
            @endphp

            <tr>
                <td style="text-align: center;">
                    {{ $index + 1 }}
                </td>

                <td style="text-align: center;">
                    {{ $transaksi->tanggal?->format('d/m/Y') ?? '-' }}
                </td>

                <td style="text-align: center;">
                    {{ $transaksi->tipe }}
                </td>

                <td style="text-align: center;">
                    {{ $metodePembayaran }}
                </td>

                <td>
                    {{ $transaksi->kategori ?? '-' }}
                </td>

                <td>
                    {{ $transaksi->keterangan ?? '-' }}
                </td>

                <td style="text-align: right; color: #166534;">
                    {{ $isPemasukan ? (float) $transaksi->nominal : null }}
                </td>

                <td style="text-align: right; color: #991B1B;">
                    {{ !$isPemasukan ? (float) $transaksi->nominal : null }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" style="text-align: center;">
                    Belum ada transaksi keuangan.
                </td>
            </tr>
        @endforelse

        {{-- TOTAL --}}
        <tr>
            <td colspan="6" style="font-weight: bold; text-align: right;">
                TOTAL
            </td>
            <td style="font-weight: bold; text-align: right; color: #166534;">
                {{ $totalPemasukan }}
            </td>
            <td style="font-weight: bold; text-align: right; color: #991B1B;">
                {{ $totalPengeluaran }}
            </td>
        </tr>
    </tbody>
</table>
