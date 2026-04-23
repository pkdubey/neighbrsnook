@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3">

    <div class="flex flex-wrap items-center justify-between p-5 border-b border-gray-200 bg-gray-100 gap-3">
        <h4 class="font-bold text-2xl text-gray-800">Notification Status</h4>
    </div>

    @if (session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
    @endif


    <div class="card">
        <!-- Horizontal Scroll Indicator -->
        <div class="table-responsive" id="notificationTable">
            <table class="table table-bordered table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 50px;">ID</th>
                        <th style="min-width: 180px;">User Name</th>
                        <th style="min-width: 180px;">Neighbourhood</th>
                        <th style="min-width: 180px;">status</th>
                        <th style="min-width: 100px;">Module</th>
                        <th style="min-width: 100px;">type</th>
                        <th style="min-width: 100px;">Snet_at</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($noti as $notification)
                    <tr>
                          <td>{{ $loop->iteration + ($noti->currentPage() - 1) * $noti->perPage() }}</td>
                        <td>
                            <div class="fw-semibold">
                                {{ $notification->user->name ?? '-' }}
                            </div>
                            <small class="text-muted">
                                {{ $notification->user->email ?? '-' }}
                            </small>
                        </td>
                        <td>
                             {{ $notification->user->Neighborhood->name ?? '-' }}
                        </td>

                        <td>{{ $notification->status }}</td>
                      
                        <td>{{ $notification->type }}</td>
                          <td>{{ $notification->module ?? '-'}}</td>
                        <td>{{ $notification->created_at->format('d-m-y h:i') }}</td>
                    </tr>
                    @endforeach


                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $noti->links() }}</div>
    </div>
</div>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<!-- JavaScript for Actions -->


<style>
    /* Force ALL elements to stay in one line */
    .card-body form {
        display: flex !important;
        flex-wrap: nowrap !important;
        overflow-x: auto !important;
        white-space: nowrap !important;
        gap: 8px !important;
        padding-bottom: 5px !important;
        scrollbar-width: thin !important;
    }

    /* Ensure child elements don't wrap */
    .card-body form>* {
        flex-shrink: 0 !important;
        white-space: nowrap !important;
    }

    /* Horizontal Scroll Indicator */
    .horizontal-scroll-indicator {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: linear-gradient(90deg, #f8f9fa, #e9ecef, #f8f9fa);
        padding: 8px 12px;
        border-bottom: 1px solid #dee2e6;
        font-size: 0.85rem;
        color: #6c757d;
        transition: opacity 0.3s;
    }

    .scroll-arrow {
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
    }

    .scroll-arrow:hover {
        background: #f8f9fa;
        border-color: #adb5bd;
    }

    .scroll-arrow i {
        font-size: 1rem;
    }

    .scroll-text {
        flex-grow: 1;
        text-align: center;
        font-weight: 500;
    }

    /* Table responsive with horizontal scroll */
    #notificationTable {
        overflow-x: auto;
        max-height: 80vh;
        position: relative;
        scroll-behavior: smooth;
    }

    #notificationTable::-webkit-scrollbar {
        height: 8px;
    }

    #notificationTable::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 4px;
    }

    #notificationTable::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 4px;
    }

    #notificationTable::-webkit-scrollbar-thumb:hover {
        background: #555;
    }


    /* Strong table borders */
    #notificationTable table {
        border-collapse: collapse;
    }

    #notificationTable th,
    #notificationTable td {
        border: 1px solid #cbd5e1 !important;
        /* soft gray border */
    }

    #notificationTable thead th {
        background: linear-gradient(90deg, #2563eb, #1e40af);
        color: #fff !important;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Alternate column background */
    #notificationTable td:nth-child(odd),
    #notificationTable th:nth-child(odd) {
        background-color: #f8fafc;
    }

    #notificationTable td:nth-child(even),
    #notificationTable th:nth-child(even) {
        background-color: #e2e8f0;
    }

    #notificationTable td:first-child,
    #notificationTable th:first-child {
        background-color: #f1f5f9 !important;
    }

    #notificationTable td:nth-child(2),
    #notificationTable th:nth-child(2) {
        background-color: #e2e8f0 !important;
    }

    /* Remove any responsive breakpoints that cause wrapping */
    @media (max-width: 768px) {
        .card-body form {
            min-width: 100% !important;
        }

        .card-body form>div {
            width: auto !important;
            min-width: 120px !important;
        }

        /* Make buttons more compact on mobile */
        .card-body form .btn {
            padding-left: 10px !important;
            padding-right: 10px !important;
            font-size: 0.85rem !important;
        }

        /* Adjust horizontal scroll indicator for mobile */
        .horizontal-scroll-indicator {
            padding: 6px 8px;
            font-size: 0.75rem;
        }

        .scroll-text {
            padding: 0 5px;
        }

        .scroll-arrow {
            width: 25px;
            height: 25px;
        }

        .scroll-arrow i {
            font-size: 0.85rem;
        }
    }

    /* Extra small devices */
    @media (max-width: 480px) {
        .card-body form>div {
            min-width: 110px !important;
        }

        /* Hide icons on very small screens */
        .card-body form .btn i {
            margin-right: 0 !important;
        }

        .card-body form .btn span:not(.bi) {
            display: none !important;
        }

        .card-body form .btn {
            padding: 5px 8px !important;
            min-width: 50px !important;
        }

        /* Adjust table for mobile */
        .table-responsive {
            font-size: 0.85rem;
        }

        .btn-group .btn {
            padding: 2px 5px;
            font-size: 0.8rem;
        }

        /* Make horizontal scroll indicator even more compact */
        .horizontal-scroll-indicator {
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
        }

        .scroll-text {
            order: -1;
            width: 100%;
            text-align: center;
            margin-bottom: 5px;
        }
    }

    /* Loading spinner */
    .spinner-border {
        display: inline-block;
        width: 1rem;
        height: 1rem;
        vertical-align: text-bottom;
        border: 0.15em solid currentColor;
        border-right-color: transparent;
        border-radius: 50%;
        animation: spinner-border .75s linear infinite;
    }

    @keyframes spinner-border {
        to {
            transform: rotate(360deg);
        }
    }

    /* Alert positioning */
    .alert.position-fixed {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
</style>
@endsection