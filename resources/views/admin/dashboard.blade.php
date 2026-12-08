@extends('layouts.admin')

@section('page_title', 'Dashboard')

@section('admin_content')
            <!-- Stats Utama -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-5">
                <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm p-5 border border-ws-border dark:border-ws-dark-border">
                    <p class="text-xs font-medium text-stone-500 dark:text-stone-400 mb-1">Total Transaksi Hari Ini</p>
                    <h3 class="font-display text-3xl font-extrabold tracking-tight text-[#111111] dark:text-[#F8EEE8]">{{ $todayTransactionsCount }}</h3>
                    <p class="text-xs text-stone-400 dark:text-stone-500 mt-1">Nominal: Rp {{ number_format($todayTotalNominal, 0, ',', '.') }}</p>
                </div>
                <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm p-5 border border-ws-border dark:border-ws-dark-border">
                    <p class="text-xs font-medium text-stone-500 dark:text-stone-400 mb-1">Pendapatan Bersih Hari Ini</p>
                    <h3 class="font-display text-3xl font-extrabold tracking-tight text-emerald-600 dark:text-emerald-400">Rp {{ number_format($todayNetProfit ?? 0, 0, ',', '.') }}</h3>
                    <p class="text-xs text-stone-400 dark:text-stone-500 mt-1">
                        Fee Agen: Rp {{ number_format($todayAgentFee ?? 0, 0, ',', '.') }} • Materai: Rp {{ number_format($todayMateraiProfit ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm p-5 border border-ws-border dark:border-ws-dark-border">
                    <p class="text-xs font-medium text-stone-500 dark:text-stone-400 mb-1">Sisa Saldo BNI &amp; Stok Materai</p>
                    <h3 class="font-display text-3xl font-extrabold tracking-tight text-[#FF5400] dark:text-orange-400">Rp {{ number_format($latestBniBalance, 0, ',', '.') }}</h3>
                    <p class="text-xs text-stone-400 dark:text-stone-500 mt-1">
                        Stok Materai: <strong class="{{ ($currentStampStock ?? 0) <= 5 ? 'text-red-500 dark:text-red-400' : 'text-stone-700 dark:text-stone-300' }}">{{ $currentStampStock ?? 0 }} pcs</strong>
                    </p>
                </div>
                <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm p-5 border border-ws-border dark:border-ws-dark-border">
                    <p class="text-xs font-medium text-stone-500 dark:text-stone-400 mb-1">Kasir Hadir &amp; Status Loket</p>
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-display text-3xl font-extrabold tracking-tight text-[#005e6a] dark:text-teal-400">{{ $presentCashiersCount }} / {{ $maxCashiersCount ?? 3 }} Siswa</h3>
                    </div>
                    <p class="text-xs mt-1">
                        @if($todayRecap?->verified_by)
                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">EOD Terverifikasi</span>
                        @elseif($todayRecap?->is_closed)
                            <span class="text-amber-600 dark:text-amber-400 font-medium">Menunggu Verifikasi EOD</span>
                        @elseif($todayRecap?->opening_bni_balance !== null)
                            <span class="text-[#005e6a] dark:text-teal-400 font-medium">Loket Sedang Aktif</span>
                        @else
                            <span class="text-stone-400 dark:text-stone-500">Loket Belum Dibuka</span>
                        @endif
                    </p>
                </div>
            </div>

            <!-- Tren 14 Hari & Layanan Teratas -->
            @php
                $maxTrendProfit = max(1, (float) collect($trendDays ?? [])->max('net_profit'));
                $maxTrendCount = max(1, (int) collect($trendDays ?? [])->max('transactions_count'));
                $trendTotalProfit = (float) collect($trendDays ?? [])->sum('net_profit');
                $trendTotalCount = (int) collect($trendDays ?? [])->sum('transactions_count');
            @endphp
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                <div class="lg:col-span-2 bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div>
                            <h3 class="font-semibold text-[#111111] dark:text-[#F8EEE8]">Tren Pendapatan &amp; Transaksi (14 Hari Terakhir)</h3>
                            <p class="text-xs text-stone-500 dark:text-stone-400">
                                Total 14 hari: <strong>{{ $trendTotalCount }}</strong> transaksi • Laba bersih <strong class="text-[#005e6a] dark:text-teal-400">Rp {{ number_format($trendTotalProfit, 0, ',', '.') }}</strong>
                            </p>
                        </div>
                        <a href="{{ route('admin.finance') }}" class="text-xs font-semibold text-[#005e6a] dark:text-teal-400 hover:underline">Buka Laporan Keuangan &rarr;</a>
                    </div>

                    <div class="overflow-x-auto">
                        <svg viewBox="0 0 700 190" class="w-full min-w-[540px] h-48" role="img" aria-label="Grafik tren pendapatan 14 hari terakhir">
                            <line x1="20" y1="25" x2="685" y2="25" class="stroke-ws-border dark:stroke-ws-dark-border" stroke-width="1" />
                            <line x1="20" y1="85" x2="685" y2="85" class="stroke-ws-border dark:stroke-ws-dark-border" stroke-width="1" />
                            <line x1="20" y1="145" x2="685" y2="145" class="stroke-stone-300 dark:stroke-ws-dark-border" stroke-width="1.5" />

                            @foreach(($trendDays ?? []) as $idx => $day)
                                @php
                                    $barX = 28 + ($idx * 47);
                                    $barWidth = 28;
                                    $ratio = $trendTotalProfit > 0
                                        ? ($day['net_profit'] / $maxTrendProfit)
                                        : ($day['transactions_count'] / $maxTrendCount);
                                    $barHeight = max($day['transactions_count'] > 0 ? 8 : 2, round($ratio * 112));
                                    $barY = 145 - $barHeight;
                                @endphp
                                <g>
                                    <title>{{ $day['label'] }}: {{ $day['transactions_count'] }} transaksi, Laba Rp {{ number_format($day['net_profit'], 0, ',', '.') }}</title>
                                    <rect x="{{ $barX }}" y="{{ $barY }}" width="{{ $barWidth }}" height="{{ $barHeight }}" rx="5"
                                        class="{{ $day['transactions_count'] > 0 ? 'fill-[#005e6a] dark:fill-teal-400' : 'fill-ws-muted dark:fill-ws-dark-muted' }}" />
                                    @if($day['transactions_count'] > 0)
                                        <text x="{{ $barX + ($barWidth / 2) }}" y="{{ max(14, $barY - 5) }}" text-anchor="middle"
                                            class="fill-stone-700 dark:fill-stone-200 text-[10px] font-semibold">{{ $day['transactions_count'] }}</text>
                                    @endif
                                    <text x="{{ $barX + ($barWidth / 2) }}" y="168" text-anchor="middle"
                                        class="fill-stone-400 dark:fill-stone-500 text-[10px]">{{ $day['label'] }}</text>
                                </g>
                            @endforeach
                        </svg>
                    </div>
                </div>

                <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border p-6">
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <h3 class="font-semibold text-[#111111] dark:text-[#F8EEE8]">Layanan Terlaris (30 Hari)</h3>
                        <a href="{{ route('admin.services') }}" class="text-xs font-semibold text-[#005e6a] dark:text-teal-400 hover:underline">Kelola</a>
                    </div>
                    <div class="space-y-3.5">
                        @forelse(($topServices ?? collect()) as $service)
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1 gap-2">
                                    <span class="font-medium text-[#111111] dark:text-[#F8EEE8] truncate">{{ $service['name'] }}</span>
                                    <span class="font-semibold text-[#005e6a] dark:text-teal-400 shrink-0">{{ $service['transactions_count'] }} trx ({{ $service['share_pct'] }}%)</span>
                                </div>
                                <div class="w-full h-2 bg-ws-muted dark:bg-ws-dark-muted rounded-full overflow-hidden">
                                    <div class="h-full bg-[#005e6a] dark:bg-teal-400 rounded-full" style="width: {{ min(100, max(4, $service['share_pct'])) }}%"></div>
                                </div>
                                <p class="text-[11px] text-stone-400 dark:text-stone-500 mt-0.5">
                                    Laba: Rp {{ number_format($service['profit'], 0, ',', '.') }}
                                </p>
                            </div>
                        @empty
                            <p class="text-center text-sm text-stone-400 dark:text-stone-500 py-8">Belum ada data transaksi 30 hari terakhir.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Transactions -->
                <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
                    <div class="px-6 py-4 border-b border-ws-border dark:border-ws-dark-border flex justify-between items-center">
                        <h3 class="font-semibold text-[#111111] dark:text-[#F8EEE8]">Transaksi Terbaru</h3>
                        <a href="{{ route('admin.transactions') }}" class="text-sm font-medium text-[#005e6a] dark:text-teal-400 hover:underline">Lihat Semua</a>
                    </div>
                    <div class="p-6">
                        <table id="dashboardRecentTable" class="w-full text-sm text-left">
                            <thead class="text-xs text-stone-500 dark:text-stone-400 uppercase bg-ws-muted dark:bg-ws-dark-muted">
                                <tr>
                                    <th class="px-4 py-2 rounded-l-lg">Nasabah</th>
                                    <th class="px-4 py-2">Jenis</th>
                                    <th class="px-4 py-2">Nominal</th>
                                    <th class="px-4 py-2 rounded-r-lg">Status</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                <!-- Presensi Kasir -->
                <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
                    <div class="px-6 py-4 border-b border-ws-border dark:border-ws-dark-border flex justify-between items-center">
                        <h3 class="font-semibold text-[#111111] dark:text-[#F8EEE8]">Presensi Kasir Hari Ini</h3>
                        <a href="{{ route('admin.attendance') }}" class="text-sm font-medium text-[#005e6a] dark:text-teal-400 hover:underline">Lihat Semua</a>
                    </div>
                    <div class="p-6 space-y-4">
                        @forelse($todayAttendances as $att)
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center min-w-0">
                                    <div class="h-10 w-10 rounded-full bg-[#005e6a]/15 dark:bg-teal-500/20 flex items-center justify-center text-[#005e6a] dark:text-teal-300 font-bold shrink-0">
                                        {{ strtoupper(substr($att->user?->full_name ?? 'K', 0, 2)) }}
                                    </div>
                                    <div class="ml-3 min-w-0">
                                        <p class="text-sm font-medium text-[#111111] dark:text-[#F8EEE8] truncate">{{ $att->user?->full_name }}</p>
                                        <p class="text-xs text-stone-500 dark:text-stone-400">
                                            Masuk: <span class="font-medium text-stone-700 dark:text-stone-300">{{ $att->formattedCheckInTime() }}</span>
                                            @if($att->hasCheckedOut())
                                                • Pulang: <span class="font-medium text-stone-700 dark:text-stone-300">{{ $att->formattedCheckOutTime() }}</span> ({{ $att->formattedShiftDuration() }})
                                            @endif
                                        </p>
                                        @if(filled($att->student_note))
                                            <p class="text-[11px] text-stone-400 dark:text-stone-500 truncate">{{ $att->student_note }}</p>
                                        @endif
                                    </div>
                                </div>
                                @if($att->hasCheckedOut())
                                    <span class="inline-flex items-center bg-ws-muted dark:bg-ws-dark-muted text-stone-700 dark:text-stone-300 text-xs font-medium px-2.5 py-0.5 rounded-full shrink-0">
                                        <span class="w-2 h-2 mr-1 bg-stone-500 rounded-full"></span>
                                        Selesai
                                    </span>
                                @else
                                    <span class="inline-flex items-center bg-green-100 dark:bg-emerald-500/15 text-green-800 dark:text-emerald-300 text-xs font-medium px-2.5 py-0.5 rounded-full shrink-0">
                                        <span class="w-2 h-2 mr-1 bg-green-500 rounded-full"></span>
                                        Bertugas
                                    </span>
                                @endif
                            </div>
                        @empty
                            <p class="text-center text-sm text-stone-400 dark:text-stone-500 py-4">Belum ada kasir yang presensi hari ini</p>
                        @endforelse
                    </div>
                </div>
            </div>
@endsection

@push('scripts')
<script>
    $(function () {
        window.initAdminDataTable('#dashboardRecentTable', {
            processing: true,
            serverSide: true,
            paging: false,
            searching: false,
            info: false,
            ordering: false,
            ajax: '{{ route('admin.dashboard') }}',
            columns: [
                { data: 'customer_name', name: 'customer_name', className: 'px-4 py-3 font-medium text-[#111111] dark:text-[#F8EEE8]' },
                { data: 'type_badge', name: 'type_badge', className: 'px-4 py-3' },
                { data: 'formatted_amount', name: 'amount', className: 'px-4 py-3 text-[#111111] dark:text-[#F8EEE8] font-medium' },
                { data: 'status_label', name: 'status_label', className: 'px-4 py-3' }
            ],
            createdRow: function (row) {
                $(row).addClass('border-b border-ws-border dark:border-ws-dark-border last:border-b-0 hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors');
            }
        });
    });
</script>
@endpush
