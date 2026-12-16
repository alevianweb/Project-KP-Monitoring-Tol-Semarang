<?php

namespace App\Http\Controllers;

use App\Models\Camera;
use App\Models\VehicleStatisticsDaily;
use App\Models\VehicleStatisticsWeekly;
use App\Models\VehicleStatisticsMonthly;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $cameraId = $request->input('camera_id');
        $cameras = Camera::all();

        // Date range untuk grafik Tren Lalu Lintas Harian (min 2 hari, max 15 hari)
        [$startDate, $endDate, $daysCount, $maxDate] = $this->resolveDateRange($request);
        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();
        $maxDateStr = $maxDate->toDateString();

        // Base query scopes
        $dailyQuery = VehicleStatisticsDaily::query();
        $weeklyQuery = VehicleStatisticsWeekly::query();
        $monthlyQuery = VehicleStatisticsMonthly::query();

        if ($cameraId) {
            $dailyQuery->where('camera_id', $cameraId);
            $weeklyQuery->where('camera_id', $cameraId);
            $monthlyQuery->where('camera_id', $cameraId);
        }

        // --- 1. OVERALL TOTALS (Current Month) ---
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        $statsSummary = (clone $dailyQuery)
            ->whereMonth('statistic_date', $currentMonth)
            ->whereYear('statistic_date', $currentYear)
            ->select(
                DB::raw('SUM(motorcycle) as motorcycle'),
                DB::raw('SUM(car) as car'),
                DB::raw('SUM(bus) as bus'),
                DB::raw('SUM(truck) as truck'),
                DB::raw('SUM(total) as total')
            )->first();

        // Fallbacks if null
        $motorcycleCount = $statsSummary->motorcycle ?? 0;
        $carCount = $statsSummary->car ?? 0;
        $busCount = $statsSummary->bus ?? 0;
        $truckCount = $statsSummary->truck ?? 0;
        $totalCount = $statsSummary->total ?? 0;

        // --- 1.1 OVERALL TOTALS (Today) ---
        $todayDate = Carbon::today();
        $todayStatsSummary = (clone $dailyQuery)
            ->where('statistic_date', $todayDate)
            ->select(
                DB::raw('SUM(motorcycle) as motorcycle'),
                DB::raw('SUM(car) as car'),
                DB::raw('SUM(bus) as bus'),
                DB::raw('SUM(truck) as truck')
            )->first();
            
        $todayMotorcycleCount = $todayStatsSummary->motorcycle ?? 0;
        $todayCarCount = $todayStatsSummary->car ?? 0;
        $todayBusCount = $todayStatsSummary->bus ?? 0;
        $todayTruckCount = $todayStatsSummary->truck ?? 0;

        // --- 2. AUTOMATIC TREND INDICATORS ---
        // Today vs Yesterday
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        $todayTotal = (clone $dailyQuery)->where('statistic_date', $today)->sum('total');
        $yesterdayTotal = (clone $dailyQuery)->where('statistic_date', $yesterday)->sum('total');
        $dailyGrowth = $yesterdayTotal > 0 ? (($todayTotal - $yesterdayTotal) / $yesterdayTotal) * 100 : 0;

        // This Week vs Last Week
        $thisWeekNum = Carbon::now()->weekOfYear;
        $thisWeekYear = Carbon::now()->year;
        $lastWeekCarbon = Carbon::now()->subWeek();
        $lastWeekNum = $lastWeekCarbon->weekOfYear;
        $lastWeekYear = $lastWeekCarbon->year;

        $thisWeekTotal = (clone $weeklyQuery)->where('week', $thisWeekNum)->where('year', $thisWeekYear)->sum('total');
        $lastWeekTotal = (clone $weeklyQuery)->where('week', $lastWeekNum)->where('year', $lastWeekYear)->sum('total');
        $weeklyGrowth = $lastWeekTotal > 0 ? (($thisWeekTotal - $lastWeekTotal) / $lastWeekTotal) * 100 : 0;

        // This Month vs Last Month
        $thisMonthNum = Carbon::now()->month;
        $thisMonthYear = Carbon::now()->year;
        $lastMonthCarbon = Carbon::now()->subMonth();
        $lastMonthNum = $lastMonthCarbon->month;
        $lastMonthYear = $lastMonthCarbon->year;

        $thisMonthTotal = (clone $monthlyQuery)->where('month', $thisMonthNum)->where('year', $thisMonthYear)->sum('total');
        $lastMonthTotal = (clone $monthlyQuery)->where('month', $lastMonthNum)->where('year', $lastMonthYear)->sum('total');
        $monthlyGrowth = $lastMonthTotal > 0 ? (($thisMonthTotal - $lastMonthTotal) / $lastMonthTotal) * 100 : 0;

        // --- 3. CHART DATA ---
        // Daily Chart (Custom Date Range 2 - 15 Hari, dengan dummy kalender untuk tanggal kosong)
        [
            'labels' => $dailyLabels,
            'cars' => $dailyCars,
            'motos' => $dailyMotos,
            'buses' => $dailyBuses,
            'trucks' => $dailyTrucks,
            'meta' => $dailyMeta,
        ] = $this->buildDailySeries($cameras, $cameraId ? (int) $cameraId : null, $startDate, $endDate, $dailyQuery);

        // Weekly Chart (Last 8 Weeks)
        $weeklyChartData = (clone $weeklyQuery)
            ->select('year', 'week',
                DB::raw('SUM(car) as car'),
                DB::raw('SUM(motorcycle) as motorcycle'),
                DB::raw('SUM(bus) as bus'),
                DB::raw('SUM(truck) as truck')
            )
            ->groupBy('year', 'week')
            ->orderBy('year', 'desc')
            ->orderBy('week', 'desc')
            ->limit(8)
            ->get()
            ->reverse();

        $weeklyLabels = [];
        $weeklyCars = [];
        $weeklyMotos = [];
        $weeklyBuses = [];
        $weeklyTrucks = [];
        foreach ($weeklyChartData as $row) {
            $weekStart = Carbon::now()->setISODate($row->year, $row->week)->startOfWeek();
            $weekEnd = Carbon::now()->setISODate($row->year, $row->week)->endOfWeek();

            if ($weekStart->month == $weekEnd->month) {
                $dateRange = $weekStart->format('j') . ' - ' . $weekEnd->locale('id')->format('j M');
            } else {
                $dateRange = $weekStart->locale('id')->format('j M') . ' - ' . $weekEnd->locale('id')->format('j M');
            }

            $weeklyLabels[] = ["Minggu " . $row->week, $dateRange];
            $weeklyCars[] = $row->car;
            $weeklyMotos[] = $row->motorcycle;
            $weeklyBuses[] = $row->bus;
            $weeklyTrucks[] = $row->truck;
        }

        // Monthly Chart (Latest 3 Months)
        $monthlyChartData = (clone $monthlyQuery)
            ->select('year', 'month',
                DB::raw('SUM(car) as car'),
                DB::raw('SUM(motorcycle) as motorcycle'),
                DB::raw('SUM(bus) as bus'),
                DB::raw('SUM(truck) as truck')
            )
            ->groupBy('year', 'month')
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->limit(3)
            ->get()
            ->reverse();

        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        $monthlyLabels = [];
        $monthlyCars = [];
        $monthlyMotos = [];
        $monthlyBuses = [];
        $monthlyTrucks = [];
        foreach ($monthlyChartData as $row) {
            $monthlyLabels[] = $monthNames[$row->month] ?? "Bulan " . $row->month;
            $monthlyCars[] = $row->car;
            $monthlyMotos[] = $row->motorcycle;
            $monthlyBuses[] = $row->bus;
            $monthlyTrucks[] = $row->truck;
        }

        // Gate Comparison Chart (Current Month across all 5 Toll Gates when viewing aggregate)
        $gateComparisonLabels = [];
        $gateComparisonCars = [];
        $gateComparisonMotos = [];
        $gateComparisonBuses = [];
        $gateComparisonTrucks = [];
        $gateComparisonTotals = [];
        if (!$cameraId) {
            $gateRows = VehicleStatisticsDaily::whereMonth('statistic_date', $currentMonth)
                ->whereYear('statistic_date', $currentYear)
                ->select(
                    'camera_id',
                    DB::raw('SUM(car) as car'),
                    DB::raw('SUM(motorcycle) as motorcycle'),
                    DB::raw('SUM(bus) as bus'),
                    DB::raw('SUM(truck) as truck'),
                    DB::raw('SUM(total) as total')
                )
                ->groupBy('camera_id')
                ->get()
                ->keyBy('camera_id');

            foreach ($cameras as $cam) {
                $row = $gateRows->get($cam->id);
                $gateComparisonLabels[] = 'GT ' . $cam->name;
                $gateComparisonCars[] = (int) ($row->car ?? 0);
                $gateComparisonMotos[] = (int) ($row->motorcycle ?? 0);
                $gateComparisonBuses[] = (int) ($row->bus ?? 0);
                $gateComparisonTrucks[] = (int) ($row->truck ?? 0);
                $gateComparisonTotals[] = (int) ($row->total ?? 0);
            }
        }

        return view('analytics', compact(
            'cameras',
            'cameraId',
            'startDateStr',
            'endDateStr',
            'maxDateStr',
            'daysCount',
            'motorcycleCount',
            'carCount',
            'busCount',
            'truckCount',
            'totalCount',
            'todayMotorcycleCount',
            'todayCarCount',
            'todayBusCount',
            'todayTruckCount',
            'todayTotal',
            'yesterdayTotal',
            'dailyGrowth',
            'thisWeekTotal',
            'lastWeekTotal',
            'weeklyGrowth',
            'thisMonthTotal',
            'lastMonthTotal',
            'monthlyGrowth',
            'dailyLabels',
            'dailyCars',
            'dailyMotos',
            'dailyBuses',
            'dailyTrucks',
            'dailyMeta',
            'weeklyLabels',
            'weeklyCars',
            'weeklyMotos',
            'weeklyBuses',
            'weeklyTrucks',
            'monthlyLabels',
            'monthlyCars',
            'monthlyMotos',
            'monthlyBuses',
            'monthlyTrucks',
            'gateComparisonLabels',
            'gateComparisonCars',
            'gateComparisonMotos',
            'gateComparisonBuses',
            'gateComparisonTrucks',
            'gateComparisonTotals'
        ));
    }

    /**
     * Export daily and monthly vehicle statistics summary to CSV (Excel-friendly UTF-8 BOM).
     */
    public function exportCsv(Request $request)
    {
        $cameraId = $request->input('camera_id');
        $cameras = Camera::all();
        $selectedCamera = $cameraId ? $cameras->firstWhere('id', (int) $cameraId) : null;
        $gateTitle = $selectedCamera ? 'Gerbang Tol ' . $selectedCamera->name : 'Semua Gerbang Tol (Agregat)';

        [$startDate, $endDate] = $this->resolveDateRange($request);

        $dailyQuery = VehicleStatisticsDaily::query();
        $monthlyQuery = VehicleStatisticsMonthly::query();
        if ($cameraId) {
            $dailyQuery->where('camera_id', $cameraId);
            $monthlyQuery->where('camera_id', $cameraId);
        }

        $dailySeries = $this->buildDailySeries($cameras, $cameraId ? (int) $cameraId : null, $startDate, $endDate, $dailyQuery, false);

        $monthlyRows = (clone $monthlyQuery)
            ->select(
                'year',
                'month',
                DB::raw('SUM(car) as car'),
                DB::raw('SUM(motorcycle) as motorcycle'),
                DB::raw('SUM(bus) as bus'),
                DB::raw('SUM(truck) as truck'),
                DB::raw('SUM(total) as total')
            )
            ->groupBy('year', 'month')
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->limit(6)
            ->get()
            ->reverse();

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $filename = 'laporan-statistik-kendaraan-' . $startDate->format('Ymd') . '-' . $endDate->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($gateTitle, $startDate, $endDate, $dailySeries, $monthlyRows, $monthNames) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM supaya Excel membaca kolom dan karakter dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Laporan Statistik Kendaraan - Semarang Toll Eye']);
            fputcsv($handle, ['Lokasi', $gateTitle]);
            fputcsv($handle, ['Rentang Harian', $startDate->format('Y-m-d') . ' s/d ' . $endDate->format('Y-m-d')]);
            fputcsv($handle, ['Diekspor Pada', Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB']);
            fputcsv($handle, []);

            fputcsv($handle, ['REKAP DATA HARIAN']);
            fputcsv($handle, ['Tanggal', 'Hari', 'Mobil', 'Sepeda Motor', 'Bus', 'Truk', 'Total Kendaraan', 'Keterangan']);

            $cursor = $startDate->copy();
            $idx = 0;
            while ($cursor->lte($endDate)) {
                $car = $dailySeries['cars'][$idx] ?? 0;
                $moto = $dailySeries['motos'][$idx] ?? 0;
                $bus = $dailySeries['buses'][$idx] ?? 0;
                $truck = $dailySeries['trucks'][$idx] ?? 0;
                $total = $car + $moto + $bus + $truck;
                $dayName = $dailySeries['labels'][$idx][0] ?? $cursor->locale('id')->isoFormat('dddd');
                $note = $dailySeries['meta'][$idx] ?? '';

                fputcsv($handle, [
                    $cursor->format('Y-m-d'),
                    $dayName,
                    $car,
                    $moto,
                    $bus,
                    $truck,
                    $total,
                    $note,
                ]);
                $cursor->addDay();
                $idx++;
            }

            fputcsv($handle, []);
            fputcsv($handle, ['REKAP DATA BULANAN']);
            fputcsv($handle, ['Tahun', 'Bulan', 'Mobil', 'Sepeda Motor', 'Bus', 'Truk', 'Total Kendaraan']);

            foreach ($monthlyRows as $row) {
                fputcsv($handle, [
                    $row->year,
                    $monthNames[$row->month] ?? $row->month,
                    (int) $row->car,
                    (int) $row->motorcycle,
                    (int) $row->bus,
                    (int) $row->truck,
                    (int) $row->total,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Resolve and clamp daily chart date range (minimum 2 days, maximum 15 days).
     */
    private function resolveDateRange(Request $request): array
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        try {
            $endDate = $request->filled('end_date')
                ? Carbon::parse($request->input('end_date'), 'Asia/Jakarta')->startOfDay()
                : $today->copy();
        } catch (\Exception $e) {
            $endDate = $today->copy();
        }

        if ($endDate->gt($today)) {
            $endDate = $today->copy();
        }

        try {
            $startDate = $request->filled('start_date')
                ? Carbon::parse($request->input('start_date'), 'Asia/Jakarta')->startOfDay()
                : $endDate->copy()->subDays(14);
        } catch (\Exception $e) {
            $startDate = $endDate->copy()->subDays(14);
        }

        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $daysCount = $startDate->diffInDays($endDate) + 1;
        if ($daysCount < 2) {
            $startDate = $endDate->copy()->subDay();
        } elseif ($daysCount > 15) {
            $startDate = $endDate->copy()->subDays(14);
        }

        return [$startDate, $endDate, $startDate->diffInDays($endDate) + 1, $today];
    }

    /**
     * Build continuous daily series over the selected range. When $fillMissingWithEstimates is true,
     * empty past dates are filled with deterministic calendar-aware estimates; otherwise they default to 0.
     */
    private function buildDailySeries($cameras, ?int $cameraId, Carbon $startDate, Carbon $endDate, $dailyQuery, bool $fillMissingWithEstimates = true): array
    {
        $existingRows = (clone $dailyQuery)
            ->whereBetween('statistic_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->select(
                'statistic_date',
                DB::raw('SUM(car) as car'),
                DB::raw('SUM(motorcycle) as motorcycle'),
                DB::raw('SUM(bus) as bus'),
                DB::raw('SUM(truck) as truck')
            )
            ->groupBy('statistic_date')
            ->get()
            ->keyBy(fn ($row) => Carbon::parse($row->statistic_date)->toDateString());

        $holidays = $this->getIndonesianHolidays();
        $targetCamIds = $cameraId ? [$cameraId] : $cameras->pluck('id')->all();
        if (empty($targetCamIds)) {
            $targetCamIds = [1];
        }

        $labels = [];
        $cars = [];
        $motos = [];
        $buses = [];
        $trucks = [];
        $meta = [];

        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        $cursor = $startDate->copy();
        while ($cursor->lte($endDate)) {
            $dateKey = $cursor->toDateString();
            $idDate = $cursor->copy()->locale('id');
            $labels[] = [$idDate->isoFormat('dddd'), $idDate->isoFormat('DD MMM')];

            [$dayType, $dayDesc] = $this->classifyCalendarDay($cursor, $holidays);

            if (isset($existingRows[$dateKey])) {
                $row = $existingRows[$dateKey];
                $cars[] = (int) $row->car;
                $motos[] = (int) $row->motorcycle;
                $buses[] = (int) $row->bus;
                $trucks[] = (int) $row->truck;
                $meta[] = $dayDesc;
            } elseif (!$fillMissingWithEstimates || $cursor->gte($today)) {
                // Tanggal kosong pada ekspor aktual atau hari berjalan diisi 0 tanpa estimasi dummy
                $cars[] = 0;
                $motos[] = 0;
                $buses[] = 0;
                $trucks[] = 0;
                $meta[] = $dayDesc;
            } else {
                $sumCar = 0;
                $sumMoto = 0;
                $sumBus = 0;
                $sumTruck = 0;
                foreach ($targetCamIds as $cid) {
                    $est = $this->generateDummyForCameraDate((int) $cid, $cursor, $dayType);
                    $sumCar += $est['car'];
                    $sumMoto += $est['motorcycle'];
                    $sumBus += $est['bus'];
                    $sumTruck += $est['truck'];
                }
                $cars[] = $sumCar;
                $motos[] = $sumMoto;
                $buses[] = $sumBus;
                $trucks[] = $sumTruck;
                $meta[] = $dayDesc;
            }

            $cursor->addDay();
        }

        return compact('labels', 'cars', 'motos', 'buses', 'trucks', 'meta');
    }

    private function classifyCalendarDay(Carbon $date, array $holidays): array
    {
        $dateKey = $date->toDateString();
        if (isset($holidays[$dateKey])) {
            return ['holiday', "Tanggal Merah ({$holidays[$dateKey]})"];
        }
        if ($date->isWeekend()) {
            return ['weekend', 'Akhir Pekan'];
        }
        if ($date->isMonday() || $date->isFriday()) {
            return ['peak_weekday', 'Hari Kerja'];
        }
        return ['weekday', 'Hari Kerja'];
    }

    private function generateDummyForCameraDate(int $camId, Carbon $date, string $dayType): array
    {
        $gateWeights = [
            1 => 0.95, // Kaligawe
            2 => 1.15, // Krapyak
            3 => 1.00, // Jatingaleh
            4 => 1.10, // Banyumanik
            5 => 0.92, // Tembalang
        ];
        $gateFactor = $gateWeights[$camId] ?? 1.00;

        $ratio = function (string $salt, float $min, float $max) use ($date, $camId): float {
            $seed = (int) sprintf('%u', crc32($date->toDateString() . '|' . $camId . '|' . $salt));
            $unit = ($seed % 10000) / 10000.0;
            return $min + ($unit * ($max - $min));
        };

        $multipliers = match ($dayType) {
            'holiday' => [
                'car' => $ratio('car', 1.95, 2.35),
                'moto' => $ratio('moto', 1.85, 2.25),
                'bus' => $ratio('bus', 1.75, 2.25),
                'truck' => $ratio('truck', 0.65, 0.85),
            ],
            'weekend' => [
                'car' => $ratio('car', 1.60, 1.95),
                'moto' => $ratio('moto', 1.55, 1.90),
                'bus' => $ratio('bus', 1.40, 1.80),
                'truck' => $date->isSunday()
                    ? $ratio('truck', 0.70, 0.90)
                    : $ratio('truck', 0.90, 1.10),
            ],
            'peak_weekday' => [
                'car' => $ratio('car', 1.15, 1.35),
                'moto' => $ratio('moto', 1.15, 1.35),
                'bus' => $ratio('bus', 1.10, 1.30),
                'truck' => $ratio('truck', 1.05, 1.25),
            ],
            default => [
                'car' => $ratio('car', 0.90, 1.15),
                'moto' => $ratio('moto', 0.90, 1.15),
                'bus' => $ratio('bus', 0.85, 1.15),
                'truck' => $ratio('truck', 0.95, 1.20),
            ],
        };

        return [
            'car' => (int) round(135 * $gateFactor * $multipliers['car']),
            'motorcycle' => (int) round(130 * $gateFactor * $multipliers['moto']),
            'bus' => (int) round(12 * $gateFactor * $multipliers['bus']),
            'truck' => (int) round(55 * $gateFactor * $multipliers['truck']),
        ];
    }

    private function getIndonesianHolidays(): array
    {
        return [
            // 2025
            '2025-01-01' => 'Tahun Baru Masehi',
            '2025-01-27' => 'Isra Mikraj',
            '2025-01-29' => 'Tahun Baru Imlek',
            '2025-03-29' => 'Hari Suci Nyepi',
            '2025-03-31' => 'Idul Fitri 1446 H',
            '2025-04-01' => 'Idul Fitri 1446 H',
            '2025-04-18' => 'Wafat Yesus Kristus',
            '2025-04-20' => 'Hari Paskah',
            '2025-05-01' => 'Hari Buruh Internasional',
            '2025-05-12' => 'Hari Raya Waisak',
            '2025-05-29' => 'Kenaikan Yesus Kristus',
            '2025-06-01' => 'Hari Lahir Pancasila',
            '2025-06-06' => 'Idul Adha 1446 H',
            '2025-06-27' => 'Tahun Baru Islam',
            '2025-08-17' => 'Hari Kemerdekaan RI',
            '2025-09-05' => 'Maulid Nabi Muhammad SAW',
            '2025-12-25' => 'Hari Raya Natal',
            // 2026
            '2026-01-01' => 'Tahun Baru Masehi',
            '2026-01-16' => 'Isra Mikraj Nabi Muhammad SAW',
            '2026-02-17' => 'Tahun Baru Imlek 2577',
            '2026-03-19' => 'Hari Suci Nyepi',
            '2026-03-20' => 'Cuti Bersama Idul Fitri',
            '2026-03-21' => 'Idul Fitri 1447 H',
            '2026-03-22' => 'Idul Fitri 1447 H',
            '2026-03-23' => 'Cuti Bersama Idul Fitri',
            '2026-03-24' => 'Cuti Bersama Idul Fitri',
            '2026-04-03' => 'Wafat Yesus Kristus',
            '2026-04-05' => 'Hari Paskah',
            '2026-05-01' => 'Hari Buruh Internasional',
            '2026-05-14' => 'Kenaikan Yesus Kristus',
            '2026-05-27' => 'Idul Adha 1447 H',
            '2026-05-31' => 'Hari Raya Waisak 2570',
            '2026-06-01' => 'Hari Lahir Pancasila',
            '2026-06-16' => 'Tahun Baru Islam 1448 H',
            '2026-08-17' => 'Hari Kemerdekaan RI',
            '2026-08-25' => 'Maulid Nabi Muhammad SAW',
            '2026-12-24' => 'Cuti Bersama Natal',
            '2026-12-25' => 'Hari Raya Natal',
        ];
    }
}
