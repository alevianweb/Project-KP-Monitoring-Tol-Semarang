@extends('layouts.app')

@section('title', 'Analisis Statistik Kendaraan')

@section('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
    .filter-section {
        margin-bottom: 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .page-header h1 {
        font-size: 1.75rem;
        font-weight: 800;
        background: linear-gradient(135deg, #fff, #9ca3af);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    [data-theme="light"] .page-header h1 {
        background: linear-gradient(135deg, var(--text-primary), var(--text-secondary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .form-select {
        background-color: var(--input-bg);
        color: var(--text-primary);
        border: 1px solid var(--card-border);
        border-radius: 10px;
        padding: 0.6rem 2.5rem 0.6rem 1.25rem;
        font-size: 0.95rem;
        font-family: var(--font-family);
        font-weight: 500;
        cursor: pointer;
        outline: none;
        transition: border-color 0.2s ease;
        appearance: none;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%239ca3af' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 0.75rem center;
        background-size: 1.25rem auto;
    }

    .form-select:focus {
        border-color: var(--accent);
        box-shadow: 0 0 0 2px var(--accent-glow);
    }

    /* Cards grid */
    .summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1.25rem;
        margin-bottom: 2rem;
    }

    /* Header Data Kendaraan dengan Toggle Pilihan */
    .data-kendaraan-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        margin-bottom: 1.25rem;
    }

    .data-kendaraan-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text-primary);
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin: 0;
    }

    .data-kendaraan-subtitle {
        font-size: 0.8rem;
        color: var(--text-secondary);
        margin-top: 0.25rem;
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }

    /* Segmented Control / Pill Switcher */
    .period-toggle-group {
        display: inline-flex;
        background: var(--card-bg);
        border: 1px solid var(--card-border);
        padding: 4px;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        gap: 4px;
    }

    .period-toggle-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.45rem 1.1rem;
        border-radius: 8px;
        border: none;
        background: transparent;
        color: var(--text-secondary);
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        font-family: inherit;
    }

    .period-toggle-btn:hover {
        color: var(--text-primary);
        background: rgba(125, 125, 125, 0.08);
    }

    .period-toggle-btn.active {
        background: var(--accent);
        color: #ffffff;
        box-shadow: 0 2px 8px var(--accent-glow);
    }

    .summary-grid.fade-in-tab {
        animation: tabFadeIn 0.3s ease-out;
    }

    @keyframes tabFadeIn {
        from {
            opacity: 0;
            transform: translateY(6px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .stat-card {
        background: var(--card-bg);
        border: 1px solid var(--card-border);
        border-radius: 16px;
        padding: 1.25rem 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px) scale(1.02);
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
        z-index: 2;
    }

    /* Shine effect */
    .stat-card::after {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 50%;
        height: 100%;
        background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,0.05) 50%, rgba(255,255,255,0) 100%);
        transform: skewX(-20deg);
        transition: left 0.6s ease;
    }
    
    [data-theme="light"] .stat-card::after {
        background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,0.4) 50%, rgba(255,255,255,0) 100%);
    }

    .stat-card:hover::after {
        left: 150%;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        width: 150px;
        height: 150px;
        border-radius: 50%;
        top: -75px;
        right: -75px;
        opacity: 0.03;
    }

    .stat-card-total::before { background-color: var(--accent); }
    .stat-card-car::before { background-color: var(--accent-green); }
    .stat-card-moto::before { background-color: var(--accent-yellow); }
    .stat-card-bus::before { background-color: #8b5cf6; }
    .stat-card-truck::before { background-color: var(--accent-red); }

    .stat-info {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .stat-label {
        font-size: 0.85rem;
        font-weight: 500;
        color: var(--text-secondary);
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .stat-value {
        font-size: 1.75rem;
        font-weight: 800;
        color: var(--text-primary);
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
    }

    .icon-total { background: rgba(59, 130, 246, 0.1); color: var(--accent); }
    .icon-car { background: rgba(16, 185, 129, 0.1); color: var(--accent-green); }
    .icon-moto { background: rgba(245, 158, 11, 0.1); color: var(--accent-yellow); }
    .icon-bus { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
    .icon-truck { background: rgba(239, 68, 68, 0.1); color: var(--accent-red); }

    /* Auto Trends Section */
    .trends-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.25rem;
        margin-bottom: 2rem;
    }

    .trend-card {
        background: var(--card-bg);
        border: 1px solid var(--card-border);
        border-radius: 16px;
        padding: 1.25rem;
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .trend-period {
        font-size: 0.8rem;
        color: var(--text-secondary);
        font-weight: 600;
        text-transform: uppercase;
    }

    .trend-comparison {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .trend-figures {
        display: flex;
        flex-direction: column;
    }

    .trend-current {
        font-size: 1.35rem;
        font-weight: 700;
        color: var(--text-primary);
    }

    .trend-prev {
        font-size: 0.75rem;
        color: var(--text-secondary);
    }

    .trend-percentage {
        font-size: 0.95rem;
        font-weight: 700;
        padding: 0.35rem 0.65rem;
        border-radius: 8px;
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }

    .percentage-up {
        background: rgba(16, 185, 129, 0.12);
        color: var(--accent-green);
    }

    .percentage-down {
        background: rgba(239, 68, 68, 0.12);
        color: var(--accent-red);
    }

    .percentage-neutral {
        background: rgba(156, 163, 175, 0.12);
        color: var(--text-secondary);
    }

    /* Chart section */
    .chart-container-2 {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }

    @media (max-width: 900px) {
        .chart-container-2 {
            grid-template-columns: 1fr;
        }
    }

    .chart-box {
        position: relative;
        height: 300px;
        width: 100%;
    }

    /* Single Calendar Range Picker for Daily Trend */
    .daily-header-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.75rem;
        font-size: 0.75rem;
        color: var(--text-secondary);
        margin-bottom: 1rem;
        margin-left: 1.75rem;
        margin-right: 0.5rem;
    }

    .date-range-form {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }

    .single-calendar-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background-color: var(--input-bg);
        border: 1px solid var(--card-border);
        border-radius: 10px;
        padding: 0.35rem 0.7rem;
        cursor: pointer;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .single-calendar-pill:hover,
    .single-calendar-pill:focus-within {
        border-color: var(--accent);
        box-shadow: 0 0 0 2px var(--accent-glow);
    }

    .single-calendar-input {
        background: transparent;
        border: none;
        color: var(--text-primary);
        font-size: 0.78rem;
        font-weight: 600;
        font-family: var(--font-family);
        cursor: pointer;
        outline: none;
        width: 158px;
        padding: 0;
    }

    .date-range-badge {
        padding: 0.16rem 0.48rem;
        border-radius: 6px;
        background: rgba(59, 130, 246, 0.14);
        color: var(--accent);
        font-weight: 600;
        font-size: 0.7rem;
        white-space: nowrap;
    }

    .date-reset-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border: 1px solid var(--card-border);
        border-radius: 8px;
        color: var(--text-secondary);
        text-decoration: none;
        font-size: 0.75rem;
        transition: all 0.2s ease;
    }

    .date-reset-icon:hover {
        color: var(--text-primary);
        border-color: var(--accent);
        background: rgba(59, 130, 246, 0.08);
    }

    /* Flatpickr Theme Integration */
    .flatpickr-calendar {
        background: var(--popup-bg) !important;
        border: 1px solid var(--card-border) !important;
        border-radius: 14px !important;
        box-shadow: 0 14px 36px rgba(0, 0, 0, 0.28) !important;
        font-family: var(--font-family) !important;
        padding: 6px !important;
    }

    .flatpickr-months .flatpickr-month,
    .flatpickr-current-month .flatpickr-monthDropdown-months,
    .flatpickr-weekdays,
    span.flatpickr-weekday {
        background: transparent !important;
        color: var(--text-primary) !important;
    }

    span.flatpickr-weekday {
        color: var(--text-secondary) !important;
        font-weight: 600 !important;
    }

    .flatpickr-months .flatpickr-prev-month,
    .flatpickr-months .flatpickr-next-month {
        color: var(--text-primary) !important;
        fill: var(--text-primary) !important;
    }

    .flatpickr-day {
        color: var(--text-primary) !important;
        border-radius: 8px !important;
        font-weight: 500 !important;
    }

    .flatpickr-day:hover:not(.flatpickr-disabled) {
        background: rgba(59, 130, 246, 0.16) !important;
        border-color: transparent !important;
    }

    .flatpickr-day.selected,
    .flatpickr-day.startRange,
    .flatpickr-day.endRange {
        background: var(--accent) !important;
        border-color: var(--accent) !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    .flatpickr-day.inRange {
        background: rgba(59, 130, 246, 0.18) !important;
        border-color: transparent !important;
        box-shadow: -5px 0 0 rgba(59, 130, 246, 0.18), 5px 0 0 rgba(59, 130, 246, 0.18) !important;
    }

    .flatpickr-day.flatpickr-disabled,
    .flatpickr-day.flatpickr-disabled:hover {
        color: var(--text-secondary) !important;
        opacity: 0.24 !important;
        cursor: not-allowed !important;
        background: transparent !important;
        text-decoration: line-through;
    }

    .fp-range-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.5rem 0.6rem 0.35rem;
        margin-top: 0.25rem;
        border-top: 1px solid var(--card-border);
        font-size: 0.72rem;
        color: var(--text-secondary);
    }

    .fp-reselect-btn {
        background: none;
        border: 1px solid var(--card-border);
        color: var(--accent);
        border-radius: 6px;
        padding: 0.15rem 0.5rem;
        font-size: 0.7rem;
        font-weight: 600;
        cursor: pointer;
        font-family: inherit;
    }

    .fp-reselect-btn:hover {
        background: rgba(59, 130, 246, 0.1);
    }

    .filter-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .export-csv-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: rgba(16, 185, 129, 0.12);
        color: var(--accent-green);
        border: 1px solid rgba(16, 185, 129, 0.3);
        border-radius: 10px;
        padding: 0.6rem 1.05rem;
        font-size: 0.9rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .export-csv-btn:hover {
        background: var(--accent-green);
        color: #ffffff;
        border-color: var(--accent-green);
        transform: translateY(-1px);
    }

    @media (max-width: 768px) {
        .daily-header-bar {
            margin-left: 0;
            margin-right: 0;
        }
        .filter-actions {
            width: 100%;
        }
        .filter-actions form,
        .filter-actions .form-select {
            flex: 1;
            min-width: 200px;
        }
    }
</style>
@endsection

@section('content')
<div class="filter-section">
    <div class="page-header">
        <h1>Dashboard Analisis Kendaraan</h1>
        <p style="color: var(--text-secondary); font-size: 0.85rem; margin-top: 0.35rem;">
            Waktu Sekarang: <span class="live-clock">{{ \Carbon\Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s') }}</span> WIB | Terakhir diupdate: {{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i') }} WIB
        </p>
    </div>
    
    <!-- Filter & Export actions -->
    <div class="filter-actions">
        <form action="{{ route('analytics') }}" method="GET" id="filter-form">
            <input type="hidden" name="start_date" value="{{ $startDateStr }}">
            <input type="hidden" name="end_date" value="{{ $endDateStr }}">
            <select name="camera_id" class="form-select" onchange="document.getElementById('filter-form').submit();">
                <option value="">Semua Gerbang Tol (Agregat)</option>
                @foreach($cameras as $camera)
                    <option value="{{ $camera->id }}" {{ $cameraId == $camera->id ? 'selected' : '' }}>
                        Gerbang Tol {{ $camera->name }}
                    </option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('analytics.export', array_filter(['camera_id' => $cameraId, 'start_date' => $startDateStr, 'end_date' => $endDateStr])) }}"
           class="export-csv-btn" title="Unduh rekap statistik harian dan bulanan dalam format CSV">
            <i class="fa-solid fa-file-csv"></i>
            <span>Ekspor CSV</span>
        </a>
    </div>
</div>

<!-- DATA KENDARAAN (DENGAN PILIHAN HARIAN / BULANAN) -->
<div class="data-kendaraan-header">
    <div>
        <h3 class="data-kendaraan-title">
            <i class="fa-solid fa-road" style="color: var(--accent);"></i>
            Data Kendaraan
        </h3>
        <div id="data-kendaraan-subtitle" class="data-kendaraan-subtitle">
            <i class="fa-solid fa-calendar-day" style="color: var(--accent);"></i>
            <span>Data Hari Ini (kend./hari) | Diupdate: {{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i') }} WIB</span>
        </div>
    </div>
    
    <!-- Pilihan Tampilan Periode: Harian vs Bulanan -->
    <div class="period-toggle-group" role="tablist">
        <button type="button" class="period-toggle-btn active" id="btn-period-daily" onclick="switchVehiclePeriod('daily')">
            <i class="fa-solid fa-calendar-day"></i> Harian (Hari Ini)
        </button>
        <button type="button" class="period-toggle-btn" id="btn-period-monthly" onclick="switchVehiclePeriod('monthly')">
            <i class="fa-solid fa-calendar-days"></i> Bulanan (Bulan Ini)
        </button>
    </div>
</div>

<!-- 1. GRID DATA HARI INI -->
<div id="grid-period-daily" class="summary-grid fade-in-tab">
    <div class="stat-card stat-card-total">
        <div class="stat-info">
            <span class="stat-label">Total Kendaraan</span>
            <span class="stat-value count-up" data-target="{{ $todayTotal }}">0</span>
        </div>
        <div class="stat-icon icon-total">
            <i class="fa-solid fa-gauge-high"></i>
        </div>
    </div>
    <div class="stat-card stat-card-car">
        <div class="stat-info">
            <span class="stat-label">Mobil Pribadi</span>
            <span class="stat-value count-up" data-target="{{ $todayCarCount }}">0</span>
        </div>
        <div class="stat-icon icon-car">
            <i class="fa-solid fa-car"></i>
        </div>
    </div>
    <div class="stat-card stat-card-moto">
        <div class="stat-info">
            <span class="stat-label">Sepeda Motor</span>
            <span class="stat-value count-up" data-target="{{ $todayMotorcycleCount }}">0</span>
        </div>
        <div class="stat-icon icon-moto">
            <i class="fa-solid fa-motorcycle"></i>
        </div>
    </div>
    <div class="stat-card stat-card-bus">
        <div class="stat-info">
            <span class="stat-label">Bus</span>
            <span class="stat-value count-up" data-target="{{ $todayBusCount }}">0</span>
        </div>
        <div class="stat-icon icon-bus">
            <i class="fa-solid fa-bus"></i>
        </div>
    </div>
    <div class="stat-card stat-card-truck">
        <div class="stat-info">
            <span class="stat-label">Truk</span>
            <span class="stat-value count-up" data-target="{{ $todayTruckCount }}">0</span>
        </div>
        <div class="stat-icon icon-truck">
            <i class="fa-solid fa-truck"></i>
        </div>
    </div>
</div>

<!-- 2. GRID DATA BULAN INI -->
<div id="grid-period-monthly" class="summary-grid fade-in-tab" style="display: none;">
    <div class="stat-card stat-card-total">
        <div class="stat-info">
            <span class="stat-label">Total Kendaraan</span>
            <span class="stat-value count-up" data-target="{{ $totalCount }}">0</span>
        </div>
        <div class="stat-icon icon-total">
            <i class="fa-solid fa-gauge-high"></i>
        </div>
    </div>
    <div class="stat-card stat-card-car">
        <div class="stat-info">
            <span class="stat-label">Mobil Pribadi</span>
            <span class="stat-value count-up" data-target="{{ $carCount }}">0</span>
        </div>
        <div class="stat-icon icon-car">
            <i class="fa-solid fa-car"></i>
        </div>
    </div>
    <div class="stat-card stat-card-moto">
        <div class="stat-info">
            <span class="stat-label">Sepeda Motor</span>
            <span class="stat-value count-up" data-target="{{ $motorcycleCount }}">0</span>
        </div>
        <div class="stat-icon icon-moto">
            <i class="fa-solid fa-motorcycle"></i>
        </div>
    </div>
    <div class="stat-card stat-card-bus">
        <div class="stat-info">
            <span class="stat-label">Bus</span>
            <span class="stat-value count-up" data-target="{{ $busCount }}">0</span>
        </div>
        <div class="stat-icon icon-bus">
            <i class="fa-solid fa-bus"></i>
        </div>
    </div>
    <div class="stat-card stat-card-truck">
        <div class="stat-info">
            <span class="stat-label">Truk</span>
            <span class="stat-value count-up" data-target="{{ $truckCount }}">0</span>
        </div>
        <div class="stat-icon icon-truck">
            <i class="fa-solid fa-truck"></i>
        </div>
    </div>
</div>

<!-- 2. AUTOMATIC STATISTICAL TRENDS -->
<div style="margin-bottom: 1rem;">
    <h3 style="font-size: 1.15rem; font-weight: 600; margin-bottom: 0.25rem; color: var(--text-primary);">
        <i class="fa-solid fa-chart-line" style="color: var(--accent); margin-right: 0.5rem;"></i>
        Ringkasan Pertumbuhan Lalu Lintas (Traffic Growth)
    </h3>
    <div style="font-size: 0.8rem; color: var(--text-secondary); margin-left: 1.75rem;">
        Diupdate: {{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i') }} WIB
    </div>
</div>
<div class="trends-grid">
    <!-- Today vs Yesterday -->
    <div class="trend-card">
        <span class="trend-period">Harian (Hari Ini vs Kemarin)</span>
        <div class="trend-comparison">
            <div class="trend-figures">
                <span class="trend-current"><span class="count-up" data-target="{{ $todayTotal }}">0</span> <span style="font-size:0.75rem; font-weight:normal; color:var(--text-secondary);">kendaraan</span></span>
                <span class="trend-prev">Kemarin: <span class="count-up" data-target="{{ $yesterdayTotal }}">0</span></span>
            </div>
            
            @if($dailyGrowth > 0)
                <span class="trend-percentage percentage-up">
                    <i class="fa-solid fa-arrow-trend-up"></i> +{{ number_format($dailyGrowth, 1) }}%
                </span>
            @elseif($dailyGrowth < 0)
                <span class="trend-percentage percentage-down">
                    <i class="fa-solid fa-arrow-trend-down"></i> {{ number_format($dailyGrowth, 1) }}%
                </span>
            @else
                <span class="trend-percentage percentage-neutral">
                    <i class="fa-solid fa-minus"></i> 0%
                </span>
            @endif
        </div>
    </div>

    <!-- This Week vs Last Week -->
    <div class="trend-card">
        <span class="trend-period">Mingguan (Minggu Ini vs Minggu Lalu)</span>
        <div class="trend-comparison">
            <div class="trend-figures">
                <span class="trend-current"><span class="count-up" data-target="{{ $thisWeekTotal }}">0</span> <span style="font-size:0.75rem; font-weight:normal; color:var(--text-secondary);">kendaraan</span></span>
                <span class="trend-prev">Minggu Lalu: <span class="count-up" data-target="{{ $lastWeekTotal }}">0</span></span>
            </div>
            
            @if($weeklyGrowth > 0)
                <span class="trend-percentage percentage-up">
                    <i class="fa-solid fa-arrow-trend-up"></i> +{{ number_format($weeklyGrowth, 1) }}%
                </span>
            @elseif($weeklyGrowth < 0)
                <span class="trend-percentage percentage-down">
                    <i class="fa-solid fa-arrow-trend-down"></i> {{ number_format($weeklyGrowth, 1) }}%
                </span>
            @else
                <span class="trend-percentage percentage-neutral">
                    <i class="fa-solid fa-minus"></i> 0%
                </span>
            @endif
        </div>
    </div>

    <!-- This Month vs Last Month -->
    <div class="trend-card">
        <span class="trend-period">Bulanan (Bulan Ini vs Bulan Lalu)</span>
        <div class="trend-comparison">
            <div class="trend-figures">
                <span class="trend-current"><span class="count-up" data-target="{{ $thisMonthTotal }}">0</span> <span style="font-size:0.75rem; font-weight:normal; color:var(--text-secondary);">kendaraan</span></span>
                <span class="trend-prev">Bulan Lalu: <span class="count-up" data-target="{{ $lastMonthTotal }}">0</span></span>
            </div>
            
            @if($monthlyGrowth > 0)
                <span class="trend-percentage percentage-up">
                    <i class="fa-solid fa-arrow-trend-up"></i> +{{ number_format($monthlyGrowth, 1) }}%
                </span>
            @elseif($monthlyGrowth < 0)
                <span class="trend-percentage percentage-down">
                    <i class="fa-solid fa-arrow-trend-down"></i> {{ number_format($monthlyGrowth, 1) }}%
                </span>
            @else
                <span class="trend-percentage percentage-neutral">
                    <i class="fa-solid fa-minus"></i> 0%
                </span>
            @endif
        </div>
    </div>
</div>

<!-- 3. CHARTS SECTIONS -->
<div class="chart-container-2">
    <!-- Daily Trend Chart (Left, larger) -->
    <div class="card">
        <div class="card-title" style="margin-bottom: 0.5rem;">
            <i class="fa-solid fa-chart-area"></i>
            <span>Tren Lalu Lintas Harian (kend./hari)</span>
        </div>
        <div class="daily-header-bar">
            <span>
                {{ \Carbon\Carbon::parse($startDateStr)->locale('id')->isoFormat('D MMM YYYY') }} – {{ \Carbon\Carbon::parse($endDateStr)->locale('id')->isoFormat('D MMM YYYY') }}
                | Diupdate: {{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i') }} WIB
            </span>
            <form action="{{ route('analytics') }}" method="GET" class="date-range-form" id="date-range-form">
                @if($cameraId)
                    <input type="hidden" name="camera_id" value="{{ $cameraId }}">
                @endif
                <input type="hidden" name="start_date" id="start_date" value="{{ $startDateStr }}">
                <input type="hidden" name="end_date" id="end_date" value="{{ $endDateStr }}">

                <div class="single-calendar-pill" id="calendar-pill" title="Pilih rentang tanggal (2–15 hari)">
                    <i class="fa-regular fa-calendar-days" style="color: var(--accent); font-size: 0.85rem;"></i>
                    <input type="text" id="date-range-picker" class="single-calendar-input"
                           value="{{ \Carbon\Carbon::parse($startDateStr)->locale('id')->isoFormat('D MMM') }} – {{ \Carbon\Carbon::parse($endDateStr)->locale('id')->isoFormat('D MMM YYYY') }}"
                           readonly aria-label="Pilih rentang tanggal">
                    <span class="date-range-badge" id="date-range-days">{{ $daysCount }} Hari</span>
                    <i class="fa-solid fa-chevron-down" style="font-size: 0.65rem; color: var(--text-secondary);"></i>
                </div>
                <a href="{{ route('analytics', $cameraId ? ['camera_id' => $cameraId] : []) }}" class="date-reset-icon" title="Reset ke 15 hari terakhir">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            </form>
        </div>
        <div class="chart-box">
            <canvas id="dailyChart"></canvas>
        </div>
    </div>
    
    <!-- Monthly Trend Chart (Right, smaller) -->
    <div class="card">
        <div class="card-title" style="margin-bottom: 0.5rem;">
            <i class="fa-solid fa-calendar-days"></i>
            <span>Tren Bulanan (kend./bulan)</span>
        </div>
        <div style="font-size: 0.75rem; color: var(--text-secondary); margin-bottom: 1rem; margin-left: 1.75rem;">
            3 Bulan Terakhir | Diupdate: {{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i') }} WIB
        </div>
        <div class="chart-box">
            <canvas id="monthlyChart"></canvas>
        </div>
    </div>
</div>

<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-title" style="margin-bottom: 0.5rem;">
        <i class="fa-solid fa-chart-column"></i>
        <span>Tren Lalu Lintas Mingguan (kend./minggu)</span>
    </div>
    <div style="font-size: 0.75rem; color: var(--text-secondary); margin-bottom: 1rem; margin-left: 1.75rem;">
        8 Minggu Terakhir | Diupdate: {{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i') }} WIB
    </div>
    <div class="chart-box" style="height: 350px;">
        <canvas id="weeklyChart"></canvas>
    </div>
</div>

@if(!$cameraId)
<div class="card">
    <div class="card-title" style="margin-bottom: 0.5rem;">
        <i class="fa-solid fa-code-compare"></i>
        <span>Perbandingan Volume Antar Gerbang Tol (Bulan Ini)</span>
    </div>
    <div style="font-size: 0.75rem; color: var(--text-secondary); margin-bottom: 1rem; margin-left: 1.75rem;">
        Kontribusi 5 Gerbang Tol Berdasarkan Kategori Kendaraan | Diupdate: {{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i') }} WIB
    </div>
    <div class="chart-box" style="height: 320px;">
        <canvas id="gateComparisonChart"></canvas>
    </div>
</div>
@endif
@endsection

@section('scripts')
<!-- Chart.js & Flatpickr Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>

<script>
    // Global Chart.js defaults configuration
    function updateChartDefaults() {
        const style = getComputedStyle(document.documentElement);
        const textColor = style.getPropertyValue('--text-secondary').trim() || '#9ca3af';
        const gridColor = style.getPropertyValue('--chart-grid').trim() || 'rgba(255, 255, 255, 0.08)';
        
        Chart.defaults.color = textColor;
        Chart.defaults.borderColor = gridColor;
        Chart.defaults.font.family = "'Outfit', sans-serif";
    }
    updateChartDefaults();

    // --- SWITCH VEHICLE DATA PERIOD (HARIAN / BULANAN) ---
    function switchVehiclePeriod(period) {
        const dailyGrid = document.getElementById('grid-period-daily');
        const monthlyGrid = document.getElementById('grid-period-monthly');
        const btnDaily = document.getElementById('btn-period-daily');
        const btnMonthly = document.getElementById('btn-period-monthly');
        const subtitle = document.getElementById('data-kendaraan-subtitle');
        const timeStr = "{{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i') }} WIB";

        if (period === 'daily') {
            dailyGrid.style.display = 'grid';
            monthlyGrid.style.display = 'none';
            btnDaily.classList.add('active');
            btnMonthly.classList.remove('active');
            subtitle.innerHTML = `<i class="fa-solid fa-calendar-day" style="color: var(--accent);"></i> <span>Data Hari Ini (kend./hari) | Diupdate: ${timeStr}</span>`;
            animateCountersInGrid(dailyGrid);
        } else {
            dailyGrid.style.display = 'none';
            monthlyGrid.style.display = 'grid';
            btnDaily.classList.remove('active');
            btnMonthly.classList.add('active');
            subtitle.innerHTML = `<i class="fa-solid fa-calendar-check" style="color: var(--accent);"></i> <span>Data Bulan Ini (kend./bulan) | Diupdate: ${timeStr}</span>`;
            animateCountersInGrid(monthlyGrid);
        }
    }

    function animateCountersInGrid(gridElement) {
        if (!gridElement) return;
        const counters = gridElement.querySelectorAll('.count-up');
        const formatter = new Intl.NumberFormat('en-US');
        counters.forEach(counter => {
            const target = +counter.getAttribute('data-target') || 0;
            if (target === 0) {
                counter.innerText = "0";
                return;
            }
            let start = 0;
            const increment = target > 100 ? Math.ceil(target / 45) : 1;
            const timer = setInterval(() => {
                start += increment;
                if (start >= target) {
                    counter.innerText = formatter.format(target);
                    clearInterval(timer);
                } else {
                    counter.innerText = formatter.format(start);
                }
            }, 25);
        });
    }

    // --- COUNT UP ANIMATION HELPER ---
    document.addEventListener("DOMContentLoaded", () => {
        const counters = document.querySelectorAll('.count-up');
        
        counters.forEach(counter => {
            const target = +counter.getAttribute('data-target');
            const duration = 1200; // ms
            const stepTime = Math.abs(Math.floor(duration / (target || 1))); // prevent div by zero
            
            let start = 0;
            // Use requestAnimationFrame for smoother performance on larger numbers
            const formatter = new Intl.NumberFormat('en-US'); // Will format with commas (e.g. 15,200)
            
            // If target is small, slow down animation step
            const increment = target > 100 ? Math.ceil(target / 45) : 1; 

            const timer = setInterval(() => {
                start += increment;
                if (start >= target) {
                    counter.innerText = formatter.format(target);
                    clearInterval(timer);
                } else {
                    counter.innerText = formatter.format(start);
                }
            }, 25);
        });
    });

    // --- SINGLE CALENDAR RANGE PICKER (MIN 2 HARI, MAX 15 HARI) ---
    (function () {
        const form = document.getElementById('date-range-form');
        const pill = document.getElementById('calendar-pill');
        const pickerInput = document.getElementById('date-range-picker');
        const startHidden = document.getElementById('start_date');
        const endHidden = document.getElementById('end_date');

        if (!form || !pickerInput || !startHidden || !endHidden || typeof flatpickr === 'undefined') return;

        const initialStart = startHidden.value;
        const initialEnd = endHidden.value;
        const maxDateStr = @json($maxDateStr);
        const msPerDay = 86400000;

        function dayKey(d) {
            return new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();
        }

        function formatYMD(d) {
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${y}-${m}-${day}`;
        }

        let footerHintEl = null;
        let reselectBtnEl = null;

        const fp = flatpickr(pickerInput, {
            mode: 'range',
            locale: 'id',
            dateFormat: 'Y-m-d',
            maxDate: maxDateStr,
            defaultDate: [initialStart, initialEnd],
            disableMobile: true,
            positionElement: pill,
            onReady: function (selectedDates, dateStr, instance) {
                const footer = document.createElement('div');
                footer.className = 'fp-range-footer';

                footerHintEl = document.createElement('span');
                footerHintEl.textContent = 'Pilih tanggal awal (2–15 hari)';

                reselectBtnEl = document.createElement('button');
                reselectBtnEl.type = 'button';
                reselectBtnEl.className = 'fp-reselect-btn';
                reselectBtnEl.textContent = 'Pilih Ulang';
                reselectBtnEl.style.display = 'none';
                reselectBtnEl.addEventListener('click', function (e) {
                    e.stopPropagation();
                    instance.set('disable', []);
                    instance.clear();
                    footerHintEl.textContent = 'Pilih tanggal awal (2–15 hari)';
                    reselectBtnEl.style.display = 'none';
                });

                footer.appendChild(footerHintEl);
                footer.appendChild(reselectBtnEl);
                instance.calendarContainer.appendChild(footer);

                // Tampilkan format ringkas yang rapi di pill
                pickerInput.value = @json(\Carbon\Carbon::parse($startDateStr)->locale('id')->isoFormat('D MMM') . ' – ' . \Carbon\Carbon::parse($endDateStr)->locale('id')->isoFormat('D MMM YYYY'));
            },
            onOpen: function (selectedDates, dateStr, instance) {
                instance.set('disable', []);
                if (footerHintEl) footerHintEl.textContent = 'Pilih tanggal awal (2–15 hari)';
                if (reselectBtnEl) reselectBtnEl.style.display = 'none';
            },
            onChange: function (selectedDates, dateStr, instance) {
                if (selectedDates.length === 1) {
                    const anchorMs = dayKey(selectedDates[0]);
                    instance.set('disable', [
                        function (date) {
                            const diffDays = Math.round((dayKey(date) - anchorMs) / msPerDay);
                            // Hanya nyalakan 2 s/d 15 hari dari tanggal pertama
                            return Math.abs(diffDays) < 1 || Math.abs(diffDays) > 14;
                        }
                    ]);
                    if (footerHintEl) footerHintEl.textContent = 'Pilih tanggal akhir (maks. 15 hari)';
                    if (reselectBtnEl) reselectBtnEl.style.display = 'inline-block';
                } else if (selectedDates.length === 2) {
                    const s = formatYMD(selectedDates[0]);
                    const e = formatYMD(selectedDates[1]);
                    startHidden.value = s;
                    endHidden.value = e;
                    form.submit();
                }
            },
            onClose: function (selectedDates, dateStr, instance) {
                if (selectedDates.length !== 2) {
                    instance.set('disable', []);
                    instance.setDate([initialStart, initialEnd], false);
                    pickerInput.value = @json(\Carbon\Carbon::parse($startDateStr)->locale('id')->isoFormat('D MMM') . ' – ' . \Carbon\Carbon::parse($endDateStr)->locale('id')->isoFormat('D MMM YYYY'));
                }
            }
        });

        pill.addEventListener('click', function (e) {
            if (e.target !== pickerInput) {
                fp.open();
            }
        });
    })();

    // --- 1. DAILY CHART ---
    const dailyCtx = document.getElementById('dailyChart').getContext('2d');
    
    // Create gradients for lines
    const blueGradient = dailyCtx.createLinearGradient(0, 0, 0, 300);
    blueGradient.addColorStop(0, 'rgba(59, 130, 246, 0.4)');
    blueGradient.addColorStop(1, 'rgba(59, 130, 246, 0.0)');

    const dailyLabels = @json($dailyLabels);
    const dailyCars = @json($dailyCars);
    const dailyMotos = @json($dailyMotos);
    const dailyBuses = @json($dailyBuses);
    const dailyTrucks = @json($dailyTrucks);
    const dailyMeta = @json($dailyMeta);
    
    // Calculate total daily for visual line
    const dailyTotals = dailyCars.map((val, idx) => val + dailyMotos[idx] + dailyBuses[idx] + dailyTrucks[idx]);

    new Chart(dailyCtx, {
        type: 'line',
        data: {
            labels: dailyLabels.length ? dailyLabels : ['Belum Ada Data'],
            datasets: [
                {
                    label: 'Total Kendaraan',
                    data: dailyTotals.length ? dailyTotals : [0],
                    borderColor: '#3b82f6',
                    backgroundColor: blueGradient,
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2,
                    pointBackgroundColor: '#3b82f6',
                    pointRadius: 4,
                    pointHoverRadius: 6.5,
                    pointHitRadius: 12,
                },
                {
                    label: 'Mobil',
                    data: dailyCars.length ? dailyCars : [0],
                    borderColor: '#10b981',
                    fill: false,
                    tension: 0.3,
                    borderWidth: 1.5,
                    pointBackgroundColor: '#10b981',
                    pointRadius: 3,
                    pointHoverRadius: 5.5,
                    pointHitRadius: 12,
                },
                {
                    label: 'Motor',
                    data: dailyMotos.length ? dailyMotos : [0],
                    borderColor: '#f59e0b',
                    fill: false,
                    tension: 0.3,
                    borderWidth: 1.5,
                    pointBackgroundColor: '#f59e0b',
                    pointRadius: 3,
                    pointHoverRadius: 5.5,
                    pointHitRadius: 12,
                },
                {
                    label: 'Bus',
                    data: dailyBuses.length ? dailyBuses : [0],
                    borderColor: '#8b5cf6',
                    fill: false,
                    tension: 0.3,
                    borderWidth: 1.5,
                    pointBackgroundColor: '#8b5cf6',
                    pointRadius: 3,
                    pointHoverRadius: 5.5,
                    pointHitRadius: 12,
                },
                {
                    label: 'Truk',
                    data: dailyTrucks.length ? dailyTrucks : [0],
                    borderColor: '#ef4444',
                    fill: false,
                    tension: 0.3,
                    borderWidth: 1.5,
                    pointBackgroundColor: '#ef4444',
                    pointRadius: 3,
                    pointHoverRadius: 5.5,
                    pointHitRadius: 12,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'nearest',
                intersect: true
            },
            plugins: {
                legend: { position: 'top', labels: { boxWidth: 12, padding: 15 } },
                tooltip: {
                    callbacks: {
                        title: function(items) {
                            if (!items.length) return '';
                            const idx = items[0].dataIndex;
                            const lbl = dailyLabels[idx];
                            return Array.isArray(lbl) ? `${lbl[0]}, ${lbl[1]}` : lbl;
                        },
                        label: function(item) {
                            const dsLabel = item.dataset.label || '';
                            const metricLabel = dsLabel === 'Total Kendaraan' ? 'Total Kendaraan' : `Total ${dsLabel}`;
                            const formattedVal = new Intl.NumberFormat('id-ID').format(item.parsed.y);
                            return ` ${metricLabel}: ${formattedVal}`;
                        }
                    }
                }
            },
            scales: {
                y: { beginAtZero: true, grid: { drawBorder: false } },
                x: { grid: { display: false } }
            }
        }
    });

    // --- 2. MONTHLY CHART ---
    const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
    
    const monthlyLabels = @json($monthlyLabels);
    const monthlyCars = @json($monthlyCars);
    const monthlyMotos = @json($monthlyMotos);
    const monthlyBuses = @json($monthlyBuses);
    const monthlyTrucks = @json($monthlyTrucks);
    
    const monthlyTotals = monthlyCars.length ? monthlyCars.map((val, idx) => val + monthlyMotos[idx] + monthlyBuses[idx] + monthlyTrucks[idx]) : [0];

    new Chart(monthlyCtx, {
        type: 'bar',
        data: {
            labels: monthlyLabels.length ? monthlyLabels : ['Jan', 'Feb', 'Mar', 'Apr', 'Mei'],
            datasets: [
                {
                    label: 'Total Kendaraan',
                    data: monthlyTotals,
                    backgroundColor: '#3b82f6',
                    borderRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top', labels: { boxWidth: 12 } }
            },
            scales: {
                y: { beginAtZero: true },
                x: { grid: { display: false } }
            }
        }
    });

    // --- 3. WEEKLY CHART ---
    const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
    
    const weeklyLabels = @json($weeklyLabels);
    const weeklyCars = @json($weeklyCars);
    const weeklyMotos = @json($weeklyMotos);
    const weeklyBuses = @json($weeklyBuses);
    const weeklyTrucks = @json($weeklyTrucks);
    
    const weeklyTotals = weeklyCars.length ? weeklyCars.map((val, idx) => val + weeklyMotos[idx] + weeklyBuses[idx] + weeklyTrucks[idx]) : [0];

    new Chart(weeklyCtx, {
        type: 'line',
        data: {
            labels: weeklyLabels.length ? weeklyLabels : ['Minggu 1', 'Minggu 2', 'Minggu 3'],
            datasets: [
                {
                    label: 'Total Kendaraan',
                    data: weeklyTotals,
                    borderColor: '#3b82f6',
                    backgroundColor: blueGradient,
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2,
                    pointBackgroundColor: '#3b82f6',
                },
                {
                    label: 'Mobil',
                    data: weeklyCars.length ? weeklyCars : [0],
                    borderColor: '#10b981',
                    fill: false,
                    tension: 0.3,
                    borderWidth: 1.5,
                    pointRadius: 2,
                },
                {
                    label: 'Motor',
                    data: weeklyMotos.length ? weeklyMotos : [0],
                    borderColor: '#f59e0b',
                    fill: false,
                    tension: 0.3,
                    borderWidth: 1.5,
                    pointRadius: 2,
                },
                {
                    label: 'Bus',
                    data: weeklyBuses.length ? weeklyBuses : [0],
                    borderColor: '#8b5cf6',
                    fill: false,
                    tension: 0.3,
                    borderWidth: 1.5,
                    pointRadius: 2,
                },
                {
                    label: 'Truk',
                    data: weeklyTrucks.length ? weeklyTrucks : [0],
                    borderColor: '#ef4444',
                    fill: false,
                    tension: 0.3,
                    borderWidth: 1.5,
                    pointRadius: 2,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top', labels: { boxWidth: 12, padding: 15 } }
            },
            scales: {
                y: { beginAtZero: true },
                x: { grid: { display: false } }
            }
        }
    });

    // --- 4. GATE COMPARISON CHART (Aggregate mode only - Grouped Vertical Bars) ---
    const gateCompCanvas = document.getElementById('gateComparisonChart');
    if (gateCompCanvas) {
        const gateLabels = @json($gateComparisonLabels);
        const gateCars = @json($gateComparisonCars);
        const gateMotos = @json($gateComparisonMotos);
        const gateBuses = @json($gateComparisonBuses);
        const gateTrucks = @json($gateComparisonTrucks);
        const gateTotals = @json($gateComparisonTotals);

        new Chart(gateCompCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: gateLabels,
                datasets: [
                    { label: 'Total Kendaraan', data: gateTotals, backgroundColor: '#3b82f6', borderRadius: 4 },
                    { label: 'Mobil', data: gateCars, backgroundColor: '#10b981', borderRadius: 4 },
                    { label: 'Motor', data: gateMotos, backgroundColor: '#f59e0b', borderRadius: 4 },
                    { label: 'Bus', data: gateBuses, backgroundColor: '#8b5cf6', borderRadius: 4 },
                    { label: 'Truk', data: gateTrucks, backgroundColor: '#ef4444', borderRadius: 4 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 12, padding: 15 } }
                },
                scales: {
                    y: { beginAtZero: true },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // --- LIVE CLOCK UPDATER ---
    setInterval(() => {
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        
        const formattedTime = `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
        
        document.querySelectorAll('.live-clock').forEach(el => {
            el.textContent = formattedTime;
        });
    }, 1000);
    
    // --- THEME CHANGE LISTENER ---
    window.addEventListener('themeChanged', () => {
        updateChartDefaults();
        
        const style = getComputedStyle(document.documentElement);
        const textColor = style.getPropertyValue('--text-secondary').trim();
        const gridColor = style.getPropertyValue('--chart-grid').trim();
        
        for (let id in Chart.instances) {
            const chart = Chart.instances[id];
            if (chart.options.scales) {
                if (chart.options.scales.x) {
                    chart.options.scales.x.ticks.color = textColor;
                    if(chart.options.scales.x.grid) chart.options.scales.x.grid.color = gridColor;
                }
                if (chart.options.scales.y) {
                    chart.options.scales.y.ticks.color = textColor;
                    if(chart.options.scales.y.grid) chart.options.scales.y.grid.color = gridColor;
                }
            }
            if (chart.options.plugins && chart.options.plugins.legend) {
                chart.options.plugins.legend.labels.color = textColor;
            }
            chart.update();
        }
    });

    // --- AUTO REFRESH TEPAT PADA MENIT KE +3 (Di detik 00) ---
    const now = new Date();
    // Target = 3 menit dari sekarang, tepat di detik ke-0
    const target = new Date(now);
    target.setMinutes(target.getMinutes() + 3);
    target.setSeconds(0);
    target.setMilliseconds(0);

    const msUntilTarget = target.getTime() - now.getTime();

    setTimeout(() => {
        window.location.reload();
    }, msUntilTarget);
</script>
@endsection
