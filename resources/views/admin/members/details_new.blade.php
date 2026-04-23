{{-- member_details.blade.php --}}
@extends('admin.layout.app')

@section('content')
    <!-- Magnific Popup CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/magnific-popup.min.css">
    <!-- Tailwind CSS Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- PDF.js for PDF viewing -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>

    <style>
        /* Modern color scheme */
        :root {
            --primary: #3b82f6;
            --primary-dark: #2563eb;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #06b6d4;
            --light: #f8fafc;
            --dark: #1e293b;
            --border: #e2e8f0;
        }

        /* Card styling */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            margin-bottom: 1.5rem;
        }

        .card:hover {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        .card-header {
            background: var(--light);
            border-bottom: 1px solid var(--border);
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-header h3 {
            margin: 0;
            font-size: 1.125rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .card-body {
            padding: 1.5rem;
        }

        /* Two-column responsive grid */
        .two-col-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }

        @media (min-width: 768px) {
            .two-col-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Info Grid Inside Cards */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.25rem;
        }

        @media (min-width: 768px) {
            .info-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Info Item */
        .info-item {
            padding: 0.75rem 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.25rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-value {
            color: #4b5563;
            font-size: 0.95rem;
            word-break: break-word;
        }

        .info-value.with-edit {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Edit Form Styles */
        .edit-form-container {
            display: none;
            margin-top: 0.75rem;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid var(--border);
        }

        .edit-form-container.active {
            display: block;
        }

        .edit-form {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .form-label {
            font-weight: 500;
            font-size: 0.875rem;
            color: var(--dark);
        }

        .form-input {
            padding: 0.625rem;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        /* Button styles */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
            gap: 0.5rem;
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.75rem;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-success:hover {
            background: #0da271;
            transform: translateY(-1px);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-1px);
        }

        .btn-info {
            background: var(--info);
            color: white;
        }

        .btn-info:hover {
            background: #0891b2;
            transform: translateY(-1px);
        }

        .btn-warning {
            background: var(--warning);
            color: white;
        }

        .btn-warning:hover {
            background: #d97706;
            transform: translateY(-1px);
        }

        .btn-outline {
            background: white;
            color: var(--dark);
            border: 1px solid var(--border);
        }

        .btn-outline:hover {
            background: var(--light);
            border-color: var(--primary);
        }

        /* Badge styles */
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-info {
            background: #cffafe;
            color: #155e75;
        }

        /* Document grid */
        .document-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }

        .document-card {
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 1rem;
            text-align: center;
            transition: all 0.2s ease;
        }

        .document-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .document-img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 6px;
            margin-bottom: 0.75rem;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .document-img:hover {
            transform: scale(1.03);
        }

        /* Enhanced Modal styling for documents */
        .document-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .document-modal.active {
            display: flex;
        }

        .document-modal-content {
            background: white;
            border-radius: 12px;
            width: 95%;
            height: 95vh;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }

        .document-modal-header {
            background: var(--dark);
            color: white;
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }

        .document-modal-title {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 600;
        }

        .document-modal-controls {
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }

        .document-modal-body {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            overflow: auto;
            background: #f5f5f5;
        }

        .modal-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--danger);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 1.5rem;
            cursor: pointer;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .modal-close:hover {
            background: #dc2626;
        }

        .modal-nav-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(0, 0, 0, 0.6);
            color: white;
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            font-size: 1.5rem;
            cursor: pointer;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .modal-nav-arrow:hover {
            background: rgba(0, 0, 0, 0.8);
        }

        .modal-nav-arrow.disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }

        .modal-nav-arrow.prev {
            left: 1rem;
        }

        .modal-nav-arrow.next {
            right: 1rem;
            transform: scale(1.1);
        }

        .modal-toolbar {
            position: absolute;
            bottom: 2rem;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(0, 0, 0, 0.7);
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            display: flex;
            gap: 1rem;
            align-items: center;
            z-index: 100;
        }

        .toolbar-btn {
            background: transparent;
            border: none;
            color: white;
            font-size: 1.25rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 4px;
            transition: all 0.2s ease;
        }

        .toolbar-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: scale(1.1);
        }

        .zoom-level {
            color: white;
            font-weight: 600;
            min-width: 60px;
            text-align: center;
        }

        .rotate-indicator {
            color: white;
            font-weight: 600;
            min-width: 60px;
            text-align: center;
        }

        /* PDF viewer styles */
        .pdf-viewer-container {
            width: 100%;
            height: 100%;
            overflow: auto;
            position: relative;
        }

        .pdf-page {
            margin: 1rem auto;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            background: white;
        }

        .image-viewer-container {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-image {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            transition: transform 0.3s ease;
        }

        /* User profile */
        .user-profile-img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            padding: 2px;
        }

        /* Status indicators */
        .status-active {
            color: var(--success);
            font-weight: 600;
        }

        .status-inactive {
            color: var(--danger);
            font-weight: 600;
        }

        /* Map container */
        .map-container {
            width: 100%;
            height: 300px;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--border);
        }

        /* Responsive utilities */
        @media (max-width: 640px) {
            .btn {
                width: 100%;
            }

            .document-grid {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }

            .modal-toolbar {
                flex-wrap: wrap;
                justify-content: center;
                width: 90%;
                padding: 0.5rem;
            }

            .document-modal-body {
                padding: 0.5rem;
            }
        }

        /* Fix for verification control text direction */
        .verification-text {
            direction: ltr;
            text-align: left;
            unicode-bidi: bidi-override;
        }

        .await-message-text {
            word-wrap: break-word;
        }

        /* Status badge improvements */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.375rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* Quick stats */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem;
            background: var(--light);
            border-radius: 8px;
            border: 1px solid var(--border);
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        .stat-label {
            font-size: 0.875rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }

        /* Neighborhood management */
        .neighborhood-management {
            margin-top: 1.5rem;
            padding: 1.25rem;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            position: relative;
        }

        .neighborhood-management::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #3b82f6, #8b5cf6);
            border-radius: 10px 10px 0 0;
        }

        /* Loading skeleton */
        .skeleton {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
            border-radius: 4px;
        }

        @keyframes loading {
            0% {
                background-position: 200% 0;
            }

            100% {
                background-position: -200% 0;
            }
        }

        /* Conditional display */
        .conditional-display {
            transition: all 0.3s ease;
        }

        /* Process and Devices Grid */
        .process-devices-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        @media (min-width: 768px) {
            .process-devices-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Card for process and devices */
        .process-card,
        .devices-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .process-card:hover,
        .devices-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .process-card h4,
        .devices-card h4 {
            color: #1e293b;
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .process-card h4 i {
            color: #3b82f6;
        }

        .devices-card h4 i {
            color: #10b981;
        }

        /* Process steps styling */
        .process-step {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            background: #f8fafc;
            border-radius: 6px;
            border-left: 3px solid #cbd5e1;
            transition: all 0.2s ease;
        }

        .process-step:hover {
            background: #f1f5f9;
            transform: translateX(2px);
        }

        .process-step.completed {
            border-left-color: #10b981;
            background: #f0fdf4;
        }

        .process-step.pending {
            border-left-color: #f59e0b;
            background: #fffbeb;
        }

        /* Devices list styling */
        .device-item {
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            background: #f8fafc;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }

        .device-item:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
        }

        .device-platform {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            background: #dbeafe;
            color: #1d4ed8;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-right: 0.5rem;
        }

        /* Add these styles to your existing CSS */

        /* Map Legend */
        .map-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 1rem;
            padding: 0.75rem;
            background: white;
            border-radius: 8px;
            border: 1px solid var(--border);
            font-size: 0.875rem;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .legend-color {
            width: 16px;
            height: 16px;
            border-radius: 50%;
        }

        .legend-color.circle {
            border: 2px solid #4285F4;
            background: transparent;
        }

        .legend-color.center {
            background: #4285F4;
        }

        .legend-color.current {
            background: #EA4335;
        }

        .legend-color.search {
            background: #FFEB3B;
        }

        .legend-color.secondary {
            border: 2px dashed #10B981;
            background: transparent;
        }

        /* Neighborhood Info Card */
        .neighborhood-info-card {
            background: linear-gradient(135deg, #f8fafc 0%, #e0f2fe 100%);
            border: 1px solid #bae6fd;
            border-radius: 10px;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .neighborhood-info-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #7dd3fc;
        }

        .neighborhood-info-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #0369a1;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .neighborhood-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }

        .neighborhood-stat {
            display: flex;
            flex-direction: column;
        }

        .stat-label {
            font-size: 0.75rem;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.25rem;
        }

        .stat-value {
            font-size: 1rem;
            font-weight: 600;
            color: #0c4a6e;
        }

        /* Map Controls */
        .map-controls {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .map-control-btn {
            padding: 0.5rem 1rem;
            background: white;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .map-control-btn:hover {
            background: var(--light);
            border-color: var(--primary);
            transform: translateY(-1px);
        }

        /* Location Status */
        .location-status {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-within {
            background: #d1fae5;
            color: #065f46;
        }

        .status-outside {
            background: #fef3c7;
            color: #92400e;
        }

        /* Map Container Enhancements */
        .map-container {
            position: relative;
            width: 100%;
            height: 400px;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid var(--border);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .map-container .loading-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        .map-container .error-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: #fef2f2;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 2rem;
            z-index: 1000;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .neighborhood-stats {
                grid-template-columns: 1fr;
            }

            .map-legend {
                flex-direction: column;
                gap: 0.5rem;
            }

            .map-container {
                height: 300px;
            }
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            pointer-events: none;
        }

        /* Inline message styling */
        .inline-message {
            animation: slideDown 0.3s ease-out;
            margin-top: 0.5rem;
            margin-bottom: 0.5rem;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Success message styling */
        .inline-message.success {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            border-left: 4px solid #10b981;
        }

        /* Error message styling */
        .inline-message.error {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border-left: 4px solid #ef4444;
        }

        /* Info message styling */
        .inline-message.info {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            border-left: 4px solid #3b82f6;
        }

        /* Add to your existing styles */

        /* Hidden class */
        .hidden {
            display: none !important;
        }

        /* Nearby neighborhoods loading spinner */
        .fa-spinner {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* Nearby legend positioning */
        .fixed {
            position: fixed;
        }

        .bottom-20 {
            bottom: 5rem;
        }

        .right-4 {
            right: 1rem;
        }

        .z-50 {
            z-index: 50;
        }

        .max-w-xs {
            max-width: 20rem;
        }

        /* Map control enhancements */
        .map-control-btn {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 0.375rem;
            font-size: 0.875rem;
            color: #1e293b;
            transition: all 0.2s;
        }

        .map-control-btn:hover {
            background: #f8fafc;
            border-color: #3b82f6;
        }

        /* Responsive adjustments for nearby section */
        @media (max-width: 768px) {
            .mt-6 .flex.items-center.justify-between {
                flex-direction: column;
                gap: 1rem;
            }

            .mt-6 .flex.items-center.justify-between button {
                width: 100%;
                justify-content: center;
            }
        }
    </style>

    <!-- jQuery + Magnific -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/jquery.magnific-popup.min.js"></script>

    <div class="container mx-auto px-4 py-6">

        <!-- Header Section -->
        <div class="card">
            <!-- In the Header Section, modify the card-header -->
            <div class="card-header">
                <h3>
                    <i class="fas fa-user-circle text-primary"></i>
                    Member Details - {{ $user->name }}
                    <span class="ml-2 badge {{ $user->restricted == 0 ? 'badge-success' : 'badge-danger' }}">
                        {{ $user->restricted == 0 ? 'Active' : 'Inactive' }}
                    </span>
                </h3>
                <div class="flex gap-2">

                    <form method="POST" action="{{ route('admin.toggle.user.status', $user->id) }}"
                        onsubmit="return confirmStatusChange('{{ $user->name }}', {{ $user->restricted }})">
                        @csrf
                        @method('POST')

                        @if ($user->restricted == 0)
                            <button type="submit" class="btn btn-warning" title="Deactivate User">
                                <i class="fas fa-user-slash mr-1"></i> Deactivate
                            </button>
                        @else
                            <button type="submit" class="btn btn-success" title="Activate User">
                                <i class="fas fa-user-check mr-1"></i> Activate
                            </button>
                        @endif
                    </form>

                    <form method="POST" action="{{ route('admin.DeleteMembers') }}">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $user->id }}">
                        <button type="submit" class="btn btn-danger" title="Permanently Delete User">
                            <i class="fas fa-trash mr-1"></i> Delete
                        </button>
                    </form>
                </div>
            </div>

            <script>
                function confirmStatusChange(userName, currentRestrictedStatus) {
                    // Note: restricted = 0 means Active, restricted = 1 means Inactive
                    // So if currentRestrictedStatus is 0 (active), we're about to deactivate
                    // If currentRestrictedStatus is 1 (inactive), we're about to activate

                    if (currentRestrictedStatus == 0) {
                        // Currently active, about to deactivate
                        return confirm(
                            `Deactivate ${userName}?\n\nThis will:\n• Set user status to inactive\n• User won't be able to login`
                        );
                    } else {
                        // Currently inactive, about to activate
                        return confirm(
                            `Activate ${userName}?\n\nThis will:\n• Set user status to active\n• User will be able to login again`
                        );
                    }
                }
            </script>
            <div class="card-body">
                <!-- User Profile & Quick Stats -->
                <div class="flex flex-col md:flex-row gap-6 mb-6">
                    <!-- Profile Picture -->
                    <div class="flex items-center gap-4 p-4 border rounded-lg bg-white flex-1">
                        @php
                            $imgPath = $user->userpic;
                            $fullPath = base_path('storage/app/public/' . $imgPath);
                            $fileExists = file_exists($fullPath);
                        @endphp

                        @if ($fileExists)
                            <img src="{{ asset('storage/' . $imgPath) }}" alt="Profile" class="user-profile-img"
                                style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover;">
                        @else
                            <span class="text-gray-500 font-semibold">No Pic</span>
                        @endif

                        <div class="flex-1">
                            <h4 class="font-bold text-lg">{{ $user->name }}</h4>
                            @if ($user->devices->count())
                                <span class="device-platform">{{ $user->devices->first()->device_platform }}</span>
                            @else
                                <p class="text-gray-600">No Device</p>
                            @endif
                            <div class="flex items-center gap-2 mt-1">
                                <span class="text-sm text-gray-500">ID: {{ $user->id }}</span>
                                <span
                                    class="text-xs px-2 py-1 rounded-full {{ $user->status == 1 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $user->status == 1 ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MERGED: Contact, Address & Neighborhood Information -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-user-tie text-primary"></i> Personal & Location Information</h3>
            </div>
            <div class="card-body">
                <div class="info-grid">
                    <!-- Left Column: Contact Information & Map -->
                    <div>
                        <div class="space-y-3">
                            <!-- Name -->
                            <div class="info-item">
                                <div class="info-label">
                                    <i class="fas fa-user text-gray-400"></i>
                                    Name
                                </div>
                                <div class="info-value with-edit">
                                    <span id="name-value">{{ $user->name }}</span>
                                    <button type="button" class="btn btn-info btn-sm edit-trigger" data-field="name">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                </div>
                                <div class="edit-form-container" id="name-edit-form">
                                    <form action="{{ route('admin.memberedit') }}" method="POST" class="edit-form">
                                        @csrf
                                        <input type="hidden" name="user_id" value="{{ $user->id }}">
                                        <div class="form-group">
                                            <label class="form-label">Full Name</label>
                                            <input type="text" name="name" value="{{ $user->name }}"
                                                class="form-input" placeholder="Enter full name">
                                        </div>
                                        <div class="form-actions">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fas fa-save"></i> Save
                                            </button>
                                            <button type="button" class="btn btn-outline btn-sm cancel-edit">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                        </div>
                                    </form>
                                    <!-- Message container for name -->
                                    <div class="mt-2" id="name-message-container"></div>
                                </div>
                            </div>


                            <!-- Phone -->
                            <div class="info-item">
                                <div class="info-label">
                                    <i class="fas fa-phone text-gray-400"></i>
                                    Phone
                                </div>
                                <div class="info-value with-edit">
                                    <span id="phone-value">{{ $user->phone_no ?? 'N/A' }}</span>
                                    <button type="button" class="btn btn-info btn-sm edit-trigger" data-field="phone">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                </div>
                                <div class="edit-form-container" id="phone-edit-form">
                                    <form action="{{ route('admin.memberedit') }}" method="POST" class="edit-form">
                                        @csrf
                                        <input type="hidden" name="user_id" value="{{ $user->id }}">
                                        <div class="form-group">
                                            <label class="form-label">Phone Number</label>
                                            <input type="text" name="phone_no" value="{{ $user->phone_no }}"
                                                class="form-input" placeholder="Enter phone number">
                                        </div>
                                        <div class="form-actions">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fas fa-save"></i> Save
                                            </button>
                                            <button type="button" class="btn btn-outline btn-sm cancel-edit">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                        </div>
                                    </form>
                                    <!-- Message container for phone -->
                                    <div class="mt-2" id="phone-message-container"></div>
                                </div>
                            </div>

                            <!-- Gender -->
                            <div class="info-item">
                                <div class="info-label">
                                    <i class="fas fa-venus-mars text-gray-400"></i>
                                    Gender
                                </div>
                                <div class="info-value">{{ $user->gender ? ucfirst($user->gender) : 'N/A' }}</div>
                            </div>
                        </div>

                        <!-- Location Map (if coordinates available) -->
                        <div class="mt-6">
                            <!-- Neighborhood Information Card -->
                            <div class="neighborhood-info-card">
                                <div class="neighborhood-info-header">
                                    <h3 class="neighborhood-info-title">
                                        <i class="fas fa-map-marker-alt mr-2"></i>
                                        Requested Neighborhood:
                                        {{ $mapData['name'] ?? ($user->Neighborhood->name ?? 'Unknown') }}
                                    </h3>
                                    <span class="badge badge-info">
                                        <i class="fas fa-expand-arrows-alt mr-1"></i>
                                        {{ $mapData['primary_radius'] ?? 5 }} km radius
                                    </span>
                                </div>

                                <!-- Neighborhood Request Location Data -->
                                @if (isset($requestLocationData) && $requestLocationData && is_array($requestLocationData))
                                    <div class="neighborhood-stats p-4">
                                        <!-- Location Service -->
                                        <div class="neighborhood-stat">
                                            <span class="neighborhood-stat-label">
                                                <i class="fas fa-search mr-2 text-gray-500"></i>
                                                Location Service
                                            </span>
                                            <span class="neighborhood-stat-value">
                                                <span
                                                    class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold
													{{ isset($user->currentLocation) && $user->currentLocation && $user->currentLocation->latitude && $user->currentLocation->longitude ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800' }}">

                                                    {{ isset($user->currentLocation) && $user->currentLocation && $user->currentLocation->latitude && $user->currentLocation->longitude ? 'ON' : 'OFF' }}
                                                </span>
                                            </span>
                                        </div>

                                        <!-- Reachout Status - Now after Location Service -->
                                        <div class="neighborhood-stat">
                                            <span class="neighborhood-stat-label">
                                                <i class="fas fa-handshake mr-2 text-gray-500"></i>
                                                Reachout Status
                                            </span>
                                            <span class="neighborhood-stat-value">
                                                @if ($requestLocationData['reachout'] ?? false)
                                                    <span class="badge badge-success">
                                                        <i class="fas fa-check-circle mr-1"></i> Yes
                                                    </span>
                                                @else
                                                    <span class="badge badge-info">
                                                        <i class="fas fa-times-circle mr-1"></i> No
                                                    </span>
                                                @endif
                                            </span>
                                        </div>

                                        <!-- From Location -->
                                        <div class="neighborhood-stat">
                                            <span class="neighborhood-stat-label">
                                                <i class="fas fa-map-pin mr-2 text-gray-500"></i>
                                                From Location
                                            </span>
                                            <span class="neighborhood-stat-value font-semibold">
                                                {{ optional($user->currentLocation)->address ?: '' }}
                                            </span>
                                        </div>

                                        <!-- From Coordinates -->
                                        <div class="neighborhood-stat">
                                            <span class="neighborhood-stat-label">
                                                <i class="fas fa-map-marker-alt mr-2 text-gray-500"></i>
                                                From Coordinates
                                            </span>
                                            <span class="neighborhood-stat-value font-semibold">
                                                @if (isset($user->currentLocation) &&
                                                        $user->currentLocation &&
                                                        $user->currentLocation->latitude &&
                                                        $user->currentLocation->longitude)
                                                    {{ $user->currentLocation->latitude }},
                                                    {{ $user->currentLocation->longitude }}
                                                @else
                                                @endif
                                            </span>
                                        </div>

                                        <!-- For Location -->
                                        <div class="neighborhood-stat">
                                            <span class="neighborhood-stat-label">
                                                <i class="fas fa-location-dot mr-2 text-gray-500"></i>
                                                For Location
                                            </span>
                                            <span class="neighborhood-stat-value font-semibold">
                                                @php
                                                    $showAddress = ($requestLocationData['autosearch'] ?? 1) == 0;
                                                @endphp

                                                @if ($showAddress)
                                                    @php
                                                        $addressParts = array_filter([
                                                            $requestLocationData['area'] ?? null,
                                                        ]);
                                                    @endphp
                                                    {{ count($addressParts) ? implode(', ', $addressParts) : '' }}
                                                @else
                                                @endif
                                            </span>
                                        </div>

                                        <!-- For Coordinates -->
                                        <div class="neighborhood-stat">
                                            <span class="neighborhood-stat-label">
                                                <i class="fas fa-map-marker-alt mr-2 text-gray-500"></i>
                                                For Coordinates
                                            </span>
                                            <span class="neighborhood-stat-value font-semibold">
                                                @if (!empty($user->latitude) && !empty($user->longitude) && $requestLocationData['autosearch'] == 0)
                                                    @php
                                                        $latitude = null;
                                                        $longitude = null;

                                                        // Priority 1: Check user's direct coordinates
                                                        if ($user->latitude && $user->longitude) {
                                                            $latitude = $user->latitude;
                                                            $longitude = $user->longitude;
                                                        }
                                                        // Priority 2: If user coordinates are null, check neighborhoodRequests
                                                        elseif (
                                                            $user->neighborhoodRequests &&
                                                            $user->neighborhoodRequests->latitude &&
                                                            $user->neighborhoodRequests->longitude
                                                        ) {
                                                            $latitude = $user->neighborhoodRequests->latitude;
                                                            $longitude = $user->neighborhoodRequests->longitude;
                                                        }
                                                    @endphp

                                                    @if ($latitude && $longitude)
                                                        {{ $latitude }}, {{ $longitude }}
                                                    @else
                                                    @endif
                                                @else
                                                @endif
                                            </span>
                                        </div>

                                        <!-- Full Address with City, State, Country merged -->
                                        <div class="neighborhood-stat">
                                            <span class="neighborhood-stat-label">
                                                <i class="fas fa-map-marked-alt mr-2 text-gray-500"></i>
                                                Full Address
                                            </span>
                                            <span class="neighborhood-stat-value font-semibold">
                                                @php
                                                    // Get address components
                                                    $streetAddress = $user->address ?? '';
                                                    $cityName = '';

                                                    // City priority
                                                    if ($user->city && $user->city->name) {
                                                        $cityName = $user->city->name;
                                                    } elseif (
                                                        $user->neighborhoodRequests &&
                                                        $user->neighborhoodRequests->city &&
                                                        $user->neighborhoodRequests->city->name
                                                    ) {
                                                        $cityName = $user->neighborhoodRequests->city->name;
                                                    } elseif (
                                                        $user->forlocation &&
                                                        $user->forlocation->city &&
                                                        $user->forlocation->city->name
                                                    ) {
                                                        $cityName = $user->forlocation->city->name;
                                                    } elseif (
                                                        $user->activeReachoutRequest &&
                                                        $user->activeReachoutRequest->city &&
                                                        $user->activeReachoutRequest->city->name
                                                    ) {
                                                        $cityName = $user->activeReachoutRequest->city->name;
                                                    }

                                                    $stateName = $user->state->name ?? '';
                                                    $countryName = $user->country->name ?? '';
                                                    $pincode = $user->pincode ?? '';

                                                    // Build full address
                                                    $fullAddress = [];
                                                    if (!empty($streetAddress)) {
                                                        $fullAddress[] = $streetAddress;
                                                    }

                                                    $locationParts = [];
                                                    if (!empty($cityName)) {
                                                        $locationParts[] = $cityName;
                                                    }
                                                    if (!empty($stateName)) {
                                                        $locationParts[] = $stateName;
                                                    }
                                                    if (!empty($countryName)) {
                                                        $locationParts[] = $countryName;
                                                    }

                                                    if (!empty($locationParts)) {
                                                        $fullAddress[] = implode(', ', $locationParts);
                                                    }

                                                    if (!empty($pincode)) {
                                                        if (!empty($fullAddress)) {
                                                            $fullAddress[count($fullAddress) - 1] .= ' - ' . $pincode;
                                                        } else {
                                                            $fullAddress[] = $pincode;
                                                        }
                                                    }
                                                @endphp

                                                @if (!empty($fullAddress))
                                                    {{ implode(', ', $fullAddress) }}
                                                @else
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <!-- Current Location (if available) -->
                            @if (isset($user->currentLocation) && $user->currentLocation && $user->currentLocation->address)
                                <div
                                    class="mt-4 mb-4 p-4 bg-gradient-to-r from-blue-50 to-cyan-50 rounded-lg border border-blue-200">
                                    <div class="info-label text-blue-700 flex items-center">
                                        <i class="fas fa-location-arrow text-blue-500 mr-2"></i>
                                        Current Location Address
                                    </div>
                                    <div class="info-value text-blue-600 mt-2 flex items-start justify-between">
                                        <div>
                                            <p class="font-medium">{{ $user->currentLocation->address }}</p>
                                            @if ($mapData)
                                                <p id="distance-info" class="text-sm text-gray-600 mt-1">
                                                    <i class="fas fa-ruler-combined mr-1"></i>
                                                    Distance from neighborhood center: <span
                                                        class="font-semibold">Calculating...</span>
                                                </p>
                                            @endif
                                        </div>
                                        <span id="location-status" class="location-status status-within">
                                            <i class="fas fa-check-circle"></i>
                                            Within Radius
                                        </span>
                                    </div>
                                </div>
                            @endif


                            <!-- Map Container -->
                            <div class="map-container" id="map">
                                <div class="loading-overlay">
                                    <div class="text-center">
                                        <i class="fas fa-spinner fa-spin text-3xl text-primary mb-3"></i>
                                        <p class="text-gray-600">Loading map...</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Map Legend -->
                            <div class="map-legend">
                                @if (isset($user->currentLocation) && $user->currentLocation->latitude && $user->currentLocation->longitude)
                                    <div class="legend-item">
                                        <div class="legend-color current"></div>
                                        <span>Current Location</span>
                                    </div>
                                @endif
                                @php
                                    $searchLocationLegend =
                                        $user->neighborhoodRequests && $user->neighborhoodRequests->autosearch == 0
                                            ? $user->neighborhoodRequests
                                            : null;
                                @endphp
                                @if (isset($searchLocationLegend) &&
                                        $searchLocationLegend &&
                                        $searchLocationLegend->latitude &&
                                        $searchLocationLegend->longitude)
                                    <div class="legend-item">
                                        <div class="legend-color" style="background-color: #FFEB3B;"></div>
                                        <span>Search Location (Manual)</span>
                                    </div>
                                @endif
                                <div class="legend-item document">
                                    <div class="legend-color" style="background-color: #269900;"></div>
                                    <span>User Address</span>
                                </div>
                                <div class="legend-item document">
                                    <div class="legend-color" style="background-color: purple;"></div>
                                    <span>Document Address</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-color center"></div>
                                    <span>Neighborhood Center</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-color circle"></div>
                                    <span>Primary Radius ({{ $mapData['primary_radius'] ?? 5 }}km)</span>
                                </div>
                                <!-- New: Nearby Neighborhoods Legend -->
                                <div class="legend-item nearby-requested" style="display: none;"
                                    id="nearbyRequestedLegend">
                                    <div class="legend-color" style="background-color: #FF8C00;"></div>
                                    <span>Near Requested Neighborhood</span>
                                </div>
                                <div class="legend-item nearby-document" style="display: none;"
                                    id="nearbyDocumentLegend">
                                    <div class="legend-color" style="background-color: #8B5CF6;"></div>
                                    <span>Near Document Address</span>
                                </div>
                                <!-- Outer Marker Legends -->
                                <div class="legend-item" style="display: none;" id="outerCurrentLocationLegend">
                                    <div class="legend-color" style="background-color: #FF6B6B;"></div>
                                    <span>Near Current Location (Outer)</span>
                                </div>
                                <div class="legend-item" style="display: none;" id="outerUserAddressLegend">
                                    <div class="legend-color" style="background-color: #4ECDC4;"></div>
                                    <span>Near User Address (Outer)</span>
                                </div>
                                <div class="legend-item" style="display: none;" id="outerDocumentAddressLegend">
                                    <div class="legend-color" style="background-color: #95E1D3;"></div>
                                    <span>Near Document Address (Outer)</span>
                                </div>
                                <div class="legend-item" style="display: none;" id="outerSearchLocationLegend">
                                    <div class="legend-color" style="background-color: #F38181;"></div>
                                    <span>Near Search Location (Outer)</span>
                                </div>
                            </div>

                            <!-- Map Controls -->
                            <div class="map-controls">
                                <button class="map-control-btn" onclick="toggleCircleVisibility()"
                                    id="toggle-circle-btn">
                                    <i class="fas fa-eye"></i>
                                    Show/Hide Circle
                                </button>
                                <button class="map-control-btn" onclick="zoomToCircle()">
                                    <i class="fas fa-search"></i>
                                    Zoom to Area
                                </button>
                                <button class="map-control-btn" onclick="toggleFullscreenMap()"
                                    id="fullscreen-toggle-btn">
                                    <i class="fas fa-expand"></i>
                                    Fullscreen
                                </button>
                                <button id="loadNearbyNeighborhoodsBtn" class="map-control-btn"
                                    onclick="toggleNearbyNeighborhoods({{ $user->neighborhood_id ?? 0 }});"
                                    {{ empty($user->neighborhood_id) ? 'disabled' : '' }} data-state="load">
                                    <i class="fas fa-map-marked-alt mr-2"></i>
                                    <span
                                        id="nearbyBtnText">{{ $user->neighborhood_id ? 'Load Nearby' : 'Assign Neighborhood First' }}</span>
                                </button>
                            </div>
                            <!-- Hidden loading indicator -->
                            <div id="nearby-loading" class="hidden text-center py-2">
                                <i class="fas fa-spinner fa-spin text-primary"></i> Loading nearby neighborhoods...
                            </div>

                            <!-- Nearby neighborhoods list container -->
                            <div id="nearby-neighborhoods-list"
                                class="mt-3 p-3 bg-gray-50 rounded-lg border text-sm min-h-[100px]">
                                <p class="text-gray-500 italic text-center">Click "Load Nearby" to show nearby
                                    neighborhoods on map</p>
                            </div>
                        </div>

                    </div>

                    <!-- Right Column: Address & Neighborhood Information -->
                    <div>
                        <div class="space-y-3">
                            <!-- Email -->
                            <div class="info-item">
                                <div class="info-label">
                                    <i class="fas fa-envelope text-gray-400"></i>
                                    Email
                                </div>
                                <div class="info-value with-edit">
                                    <span id="email-value">{{ $user->email }}</span>
                                    <button type="button" class="btn btn-info btn-sm edit-trigger" data-field="email">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                </div>
                                <div class="edit-form-container" id="email-edit-form">
                                    <form action="{{ route('admin.memberedit') }}" method="POST" class="edit-form">
                                        @csrf
                                        <input type="hidden" name="user_id" value="{{ $user->id }}">
                                        <div class="form-group">
                                            <label class="form-label">Email Address</label>
                                            <input type="email" name="email" value="{{ $user->email }}"
                                                class="form-input" placeholder="Enter email address">
                                        </div>
                                        <div class="form-actions">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fas fa-save"></i> Save
                                            </button>
                                            <button type="button" class="btn btn-outline btn-sm cancel-edit">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                        </div>
                                    </form>
                                    <!-- Message container for email -->
                                    <div class="mt-2" id="email-message-container"></div>
                                </div>
                            </div>

                            <!-- Date of Birth -->
                            <div class="info-item">
                                <div class="info-label">
                                    <i class="fas fa-birthday-cake text-gray-400"></i>
                                    Date of Birth
                                </div>
                                <div class="info-value with-edit">
                                    <span
                                        id="dob-value">{{ $user->dob ? \Carbon\Carbon::parse($user->dob)->format('d-m-Y') : 'N/A' }}</span>
                                    <button type="button" class="btn btn-info btn-sm edit-trigger" data-field="dob">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                </div>
                                <!-- In your blade file, update the DOB form section -->
                                <div class="edit-form-container" id="dob-edit-form">
                                    <form action="{{ route('admin.memberedit') }}" method="POST" class="edit-form">
                                        @csrf
                                        <input type="hidden" name="user_id" value="{{ $user->id }}">
                                        <div class="form-group">
                                            <label class="form-label">Date of Birth</label>
                                            <input type="date" name="dob"
                                                value="{{ $user->dob ? $user->dob->format('Y-m-d') : '' }}"
                                                class="form-input" max="{{ date('Y-m-d') }}">
                                        </div>
                                        <div class="form-actions">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fas fa-save"></i> Save
                                            </button>
                                            <button type="button" class="btn btn-outline btn-sm cancel-edit">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                        </div>
                                    </form>
                                    <!-- Message container for DOB -->
                                    <div class="mt-2" id="dob-message-container"></div>
                                </div>
                            </div>

                            <!-- Emergency Contact  -->
                            <div class="info-item conditional-display">
                                <div class="info-label">
                                    <i class="fas fa-phone-alt text-gray-400"></i>
                                    Emergency Contact
                                </div>
                                <div class="info-value">{{ $user->emer_phone ?? 'N/A' }}</div>
                            </div>
                        </div>

                        <!-- Updated Neighborhood Management Section -->
                        <div class="neighborhood-management">
                            <div class="flex justify-between items-center mb-3">
                                <h5 class="font-semibold text-gray-700 flex items-center">
                                    <i class="fas fa-map-marker-alt mr-2"></i>
                                    Neighborhood Management
                                </h5>

                                @if ($user->verified == 0)
                                    <!-- Edit Button - Only show for unverified users -->
                                    <button type="button" class="btn btn-info btn-sm ml-4" id="editNeighborhoodBtn">
                                        <i class="fas fa-edit"></i> Edit Neighborhood
                                    </button>
                                @endif
                            </div>

                            <!-- Display only section (default view) -->
                            <div id="neighborhoodDisplay" class="space-y-3">
                                <div class="info-item">
                                    @if ($user->verified == 0)
                                        <div class="info-label">
                                            Neighborhood Based on Current Location -@if ($user->neighborhoodRequests && $user->neighborhoodRequests->autosearch == 1)
                                                {{ $user->Neighborhood->name ?? 'Not Found' }}
                                            @endif

                                        </div>
                                        <div class="info-label">

                                            Neighborhood Based on Search Location - @if ($user->neighborhoodRequests && $user->neighborhoodRequests->autosearch == 0)
                                                {{ $user->Neighborhood->name ?? 'Not Found' }}
                                            @endif
                                        </div>
                                        <div class="info-label">

                                            Modified Neighbourhood - {{ $user->Neighborhood->name ?? 'Not Found' }}
                                        </div>
                                    @endif
                                    <div class="info-label">
                                        <i class="fas fa-map-pin text-gray-400"></i>
                                        Assigned Neighborhood
                                    </div>
                                    <div class="info-value">
                                        {{ $user->Neighborhood->name ?? 'Not Found' }}
                                    </div>
                                </div>

                                <div class="info-item">
                                    <div class="info-label">
                                        <i class="fas fa-map-marker-alt text-gray-400"></i>
                                        Nearby Neighborhoods
                                    </div>
                                    <div class="info-value">
                                        @if ($user->nearbyNeighborhoods->count())
                                            <ul class="space-y-1 mt-1">
                                                @foreach ($user->nearbyNeighborhoods as $nearby)
                                                    <li class="flex items-center py-1 px-2 bg-gray-50 rounded">
                                                        <i class="fas fa-chevron-right text-primary mr-2 text-xs"></i>
                                                        {{ $nearby->neighborhood->name ?? 'Unknown' }}
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <p class="text-gray-500 italic">No nearby neighborhoods</p>
                                        @endif
                                    </div>
                                </div>

                                <!-- Show status badge for verified users -->
                                @if ($user->verified == 1)
                                    <div class="info-item">
                                        <div class="info-label">
                                            <i class="fas fa-check-circle text-gray-400"></i>
                                            Verification Status
                                        </div>
                                        <div class="info-value">
                                            <span class="badge badge-success">
                                                <i class="fas fa-check"></i> Verified User
                                            </span>
                                            <p class="text-sm text-gray-500 mt-1">
                                                Neighborhood management is locked for verified users.
                                            </p>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <!-- Edit Form Section (hidden by default) -->
                            @if ($user->verified == 0)
                                <div id="neighborhoodEditForm" class="edit-form-container" style="display: none;">
                                    <form action="{{ route('admin.neighbouhood_ajax.store') }}" method="POST"
                                        class="space-y-4">
                                        @csrf
                                        <input type="hidden" name="user_id" value="{{ $user->id }}">

                                        <div class="form-group">
                                            <label class="form-label">
                                                <i class="fas fa-exchange-alt mr-1"></i>
                                                Change Neighborhood
                                            </label>
                                            <select name="neighborhood_id" class="form-input"
                                                onchange="loadNearbyNeighborhoodsForEdit(this.value)" {{-- Change this --}}
                                                required>
                                                <option value="{{ $user->neighborhood_id }}" selected>
                                                    {{ $user->Neighborhood->name ?? '-- Select Neighborhood --' }}
                                                </option>

                                                @foreach ($neighborhoods as $n)
                                                    <option value="{{ $n->id }}"
                                                        {{ $user->Neighborhood && $user->Neighborhood->id == $n->id ? 'selected' : '' }}>
                                                        {{ $n->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label class="form-label">
                                                <i class="fas fa-map-signs mr-1"></i>
                                                Nearby Neighborhoods
                                            </label>
                                            <div id="nearby-neighborhoods-edit-list"
                                                class="p-3 bg-gray-50 rounded border text-sm min-h-[100px]">
                                                @if ($user->nearbyNeighborhoods->count())
                                                    <p class="text-gray-600 mb-2">Current nearby neighborhoods:</p>
                                                    <ul class="space-y-1">
                                                        @foreach ($user->nearbyNeighborhoods as $nearby)
                                                            <li class="flex items-center py-1">
                                                                <i class="fas fa-map-marker-alt text-primary mr-2"></i>
                                                                {{ $nearby->neighborhood->name ?? 'Unknown' }}
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    <p class="text-gray-500 italic">No nearby neighborhoods. Select a
                                                        neighborhood above to load nearby areas.</p>
                                                @endif
                                            </div>
                                            <p class="text-xs text-gray-500 mt-1">
                                                Nearby neighborhoods will be loaded automatically when you select a new
                                                neighborhood.
                                            </p>
                                        </div>

                                        <div class="form-actions flex gap-2">
                                            <button type="submit" class="btn btn-primary flex-1">
                                                <i class="fas fa-save"></i> Update Neighborhood
                                            </button>
                                            <button type="button" id="cancelEditBtn" class="btn btn-outline">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endif

                        </div>

                        <div class="card mt-4">
                            <div class="card-header">
                                <h3><i class="fas fa-file-alt text-primary"></i> ID Details</h3>
                            </div>
                            <div class="card-body">

                                <!-- Address Match -->
                                <div class="flex w-full items-start">
                                    <div class="w-1/2 text-sm font-semibold text-gray-600 flex items-center gap-2">
                                        <i class="fas fa-map-marker-alt text-blue-500"></i>
                                        Address Match Status
                                    </div>

                                    <div class="w-1/2">
                                        @if ($user->match_ocr_status)
                                            <span
                                                class="px-3 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-700">
                                                Matched
                                            </span>
                                        @else
                                            <span
                                                class="px-3 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">
                                                Not Matched
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <!-- Name Match -->
                                <div class="flex w-full items-start">
                                    <div class="w-1/2 text-sm font-semibold text-gray-600 flex items-center gap-2">
                                        <i class="fas fa-user text-blue-500"></i>
                                        Name Match Status
                                    </div>

                                    <div class="w-1/2">
                                        @if ($user->name_ocr_status)
                                            <span
                                                class="px-3 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-700">
                                                Matched
                                            </span>
                                        @else
                                            <span
                                                class="px-3 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">
                                                Not Matched
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <!-- DOB Match -->
                                <div class="flex w-full items-start">
                                    <div class="w-1/2 text-sm font-semibold text-gray-600 flex items-center gap-2">
                                        <i class="fas fa-calendar text-blue-500"></i>
                                        DOB Match Status
                                    </div>

                                    <div class="w-1/2">
                                        @php
                                            // Step 1: Clean document DOB (replace / with -)
                                            $cleanDocDob = $user->text_dob
                                                ? str_replace('/', '-', $user->text_dob)
                                                : null;

                                            // Step 2: Convert both to standard Y-m-d format
                                            try {
                                                $docDob = $cleanDocDob
                                                    ? \Carbon\Carbon::createFromFormat('d-m-Y', $cleanDocDob)->format(
                                                        'Y-m-d',
                                                    )
                                                    : null;
                                            } catch (\Exception $e) {
                                                $docDob = null;
                                            }

                                            $dbDob = $user->dob
                                                ? \Carbon\Carbon::parse($user->dob)->format('Y-m-d')
                                                : null;
                                        @endphp

                                        <div class="w-1/2">
                                            @if ($docDob && $dbDob && $docDob === $dbDob)
                                                <span
                                                    class="px-3 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-700">
                                                    Matched
                                                </span>
                                            @else
                                                <span
                                                    class="px-3 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">
                                                    Not Matched
                                                </span>
                                            @endif
                                        </div>

                                    </div>
                                </div>

                                <div
                                    class="info-label flex items-center gap-2 mt-4 mb-2 text-sm font-semibold text-gray-600">
                                    <i class="fas fa-user text-blue-500"></i>
                                    Name As Per ID
                                </div>

                                <div class="info-value with-edit flex justify-between items-start gap-4">
                                    <div class="text-gray-800 text-sm leading-relaxed max-w-[85%]" id="name_text_view">
                                        {{ $user->text_name ?? '— Not Available —' }}
                                    </div>
                                </div>



                                <div class="info-label flex items-center gap-2 mb-2 text-sm font-semibold text-gray-600">
                                    <i class="fas fa-calendar text-blue-500"></i>
                                    DOB As Per ID
                                </div>

                                <div class="info-value with-edit flex justify-between items-start gap-4">
                                    <div class="text-gray-800 text-sm leading-relaxed max-w-[85%]" id="dob_text_view">
                                        {{ $user->text_dob ?? '— Not Available —' }}
                                    </div>
                                </div>

                                <!-- Label -->
                                <div class="info-label flex items-center gap-2 mb-2 text-sm font-semibold text-gray-600">
                                    <i class="fas fa-map-marker-alt text-blue-500"></i>
                                    Address As Per ID
                                </div>

                                <!-- View Mode -->
                                <div class="info-value with-edit flex justify-between items-start gap-4">
                                    <div class="text-gray-800 text-sm leading-relaxed max-w-[85%]" id="address_text_view">
                                        @if ($user->address_text)
                                            {!! nl2br(e($user->address_text)) !!}
                                        @else
                                            — Not Available —
                                        @endif
                                    </div>

                                    <button type="button" class="btn btn-info btn-sm edit-trigger" data-field="address"
                                        title="Edit Address">
                                        Enter Address as per Document<i class="fas fa-edit"></i>
                                    </button>
                                </div>

                                <!-- Edit Mode -->
                                <div class="edit-form-container hidden mt-4" id="address-edit-form">
                                    <form action="{{ route('admin.memberedit') }}" method="POST"
                                        class="edit-form space-y-3">
                                        @csrf
                                        <input type="hidden" name="user_id" value="{{ $user->id }}">

                                        <div class="form-group">
                                            <label class="form-label text-sm font-medium text-gray-700">
                                                Document Address
                                            </label>

                                            <textarea name="address_text" rows="4" class="form-input w-full resize-none"
                                                placeholder="Enter the complete document address (leave empty to remove)">{{ old('address_text', $user->address_text) }}</textarea>
                                        </div>

                                        <div class="form-actions">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fas fa-save"></i> Save
                                            </button>
                                            <button type="button" class="btn btn-outline btn-sm cancel-edit">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                        </div>
                                    </form>
                                    <div class="mt-2" id="address-message-container"></div>
                                </div>
                            </div>
                        </div>


                        <!-- Documents Section -->
                        <div class="card mt-4">
                            <div class="card-header">
                                <h3><i class="fas fa-file-alt text-primary"></i> Documents</h3>
                            </div>
                            <div class="card-body">
                                @php
                                    // Check for uploaded documents first
                                    $documents = [
                                        'Passport' => $user->passport,
                                        'Aadhar' => $user->aadhar,
                                        'Voter ID' => $user->voter_id,
                                        'Driving License' => $user->driving_license,
                                        'Rent Docs' => $user->rent_docs,
                                        'Electricity Bill' => $user->electricity_bill,
                                        'Phone Bill' => $user->phone_bill,
                                    ];

                                    $hasDocuments = false;
                                    $uploadedFiles = [];

                                    // Check if user has any uploaded documents
                                    foreach ($documents as $label => $value) {
                                        if (!empty($value)) {
                                            $decoded = is_string($value)
                                                ? json_decode($value, true)
                                                : (is_array($value)
                                                    ? $value
                                                    : []);
                                            $files = [];

                                            if (isset($decoded['front']) && isset($decoded['back'])) {
                                                $files = [$decoded['front'], $decoded['back']];
                                            } elseif (is_array($decoded)) {
                                                $files = $decoded;
                                            }

                                            $validFiles = array_filter($files, function ($file) {
                                                return Storage::exists($file);
                                            });

                                            if (!empty($validFiles)) {
                                                $hasDocuments = true;
                                                $uploadedFiles[$label] = $validFiles;
                                            }
                                        }
                                    }

                                    // Check DigiLocker data
                                    $digilockerData = null;
                                    $digilockerDocuments = [];
                                    $displayKycData = [];
                                    $hasDigilockerData = false;
                                    $digilockerProfilePicture = null;

                                    if ($user->digilocker_verified == 1 && !empty($user->digilocker_kyc_data)) {
                                        try {
                                            $digilockerData = is_string($user->digilocker_kyc_data)
                                                ? json_decode($user->digilocker_kyc_data, true)
                                                : (is_array($user->digilocker_kyc_data)
                                                    ? $user->digilocker_kyc_data
                                                    : []);

                                            // Debug: Uncomment to see the structure
                                            // \Log::info('DigiLocker Data for user ' . $user->id . ':', $digilockerData);

                                            // Extract KYC data - check if kyc_data exists at root
                                            if (isset($digilockerData['kyc_data'])) {
                                                $displayKycData = $digilockerData['kyc_data'];
                                                $hasDigilockerData = !empty($displayKycData);
                                            } else {
                                                // If no kyc_data key, assume the entire array is kyc_data
                                                $displayKycData = $digilockerData;
                                                $hasDigilockerData = !empty($displayKycData);
                                            }

                                            // Extract profile picture from KYC data
                                            if (
                                                isset($displayKycData['picture']) &&
                                                !empty($displayKycData['picture'])
                                            ) {
                                                $digilockerProfilePicture = $displayKycData['picture'];
                                            }

                                            // Extract DigiLocker document information
                                            // Check in documents->items array
                                            if (
                                                isset($digilockerData['documents']['items']) &&
                                                is_array($digilockerData['documents']['items'])
                                            ) {
                                                foreach ($digilockerData['documents']['items'] as $item) {
                                                    if (
                                                        !empty($item) &&
                                                        (isset($item['name']) || isset($item['doctype']))
                                                    ) {
                                                        $digilockerDocuments[] = [
                                                            'type' => $item['doctype'] ?? ($item['name'] ?? 'Unknown'),
                                                            'name' => $item['name'] ?? 'Unknown',
                                                            'issuer' => $item['issuer'] ?? 'Unknown',
                                                            'issued_date' =>
                                                                $item['date'] ?? ($item['issued_date'] ?? 'N/A'),
                                                            'description' => $item['description'] ?? '',
                                                            'status' => 'Verified via DigiLocker',
                                                            'verification_date' => $user->digilocker_verified_at,
                                                        ];
                                                    }
                                                }
                                            }

                                            // Also check downloaded_documents array
                                            if (
                                                isset($digilockerData['downloaded_documents']) &&
                                                is_array($digilockerData['downloaded_documents'])
                                            ) {
                                                foreach ($digilockerData['downloaded_documents'] as $doc) {
                                                    if (!empty($doc)) {
                                                        // Check if document was successfully downloaded
                                                        $hasFile =
                                                            isset($doc['path']) &&
                                                            !empty($doc['path']) &&
                                                            Storage::exists($doc['path']);
                                                        $downloadFailed =
                                                            isset($doc['filename']) &&
                                                            $doc['filename'] === 'not_downloaded';

                                                        if ($hasFile || !$downloadFailed) {
                                                            $digilockerDocuments[] = [
                                                                'type' =>
                                                                    $doc['type'] ?? ($doc['doctype'] ?? 'Unknown'),
                                                                'name' => $doc['name'] ?? 'Unknown',
                                                                'issuer' => $doc['issuer'] ?? 'Unknown',
                                                                'issued_date' =>
                                                                    $doc['issued_date'] ?? ($doc['date'] ?? 'N/A'),
                                                                'description' => isset($doc['path'])
                                                                    ? 'Downloaded and stored locally'
                                                                    : 'Available in DigiLocker',
                                                                'path' => $doc['path'] ?? null,
                                                                'filename' => $doc['filename'] ?? null,
                                                                'status' => isset($doc['error'])
                                                                    ? 'Download Failed'
                                                                    : 'Downloaded from DigiLocker',
                                                                'verification_date' =>
                                                                    $doc['downloaded_at'] ??
                                                                    $user->digilocker_verified_at,
                                                            ];
                                                        }
                                                    }
                                                }
                                            }
                                        } catch (\Exception $e) {
                                            // Log the error for debugging
                                            \Log::error(
                                                'Error parsing DigiLocker data for user ' .
                                                    $user->id .
                                                    ': ' .
                                                    $e->getMessage(),
                                            );
                                            \Log::error(
                                                'DigiLocker data sample: ' . substr($user->digilocker_kyc_data, 0, 200),
                                            );
                                        }
                                    }
                                @endphp

                                <!-- Regular Uploaded Documents Section -->
                                @if ($hasDocuments)
                                    <div class="mb-6">
                                        <h4 class="font-bold text-lg mb-3 flex items-center">
                                            <i class="fas fa-upload text-primary mr-2"></i>
                                            Uploaded Documents
                                        </h4>

                                        <div class="document-grid">
                                            @foreach ($uploadedFiles as $label => $files)
                                                <div class="document-card">
                                                    <h4 class="font-semibold mb-2 text-gray-700">{{ $label }}</h4>
                                                    <div class="space-y-2">
                                                        @foreach ($files as $index => $file)
                                                            <div class="relative">
                                                                <img src="{{ route('admin.image', ['path' => 'storage/' . $file]) }}"
                                                                    class="document-img"
                                                                    onclick="openDocumentViewerWithNav('{{ $label }}', {{ $loop->parent->index }}, {{ $loop->index }})"
                                                                    alt="{{ $label }}">
                                                                <span
                                                                    class="absolute bottom-2 right-2 bg-black bg-opacity-50 text-white text-xs px-2 py-1 rounded">
                                                                    {{ $loop->iteration }}/{{ count($files) }}
                                                                </span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <!-- DigiLocker Documents Section -->
                                @if ($hasDigilockerData || count($digilockerDocuments) > 0)
                                    <div class="mt-6">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-4">
                                            <h4 class="font-bold text-lg text-primary flex items-center mb-2 sm:mb-0">
                                                <i class="fas fa-shield-alt mr-2"></i>
                                                DigiLocker Verified
                                            </h4>
                                            <span class="badge badge-success text-sm">
                                                @if ($user->digilocker_verified_at)
                                                    Verified
                                                    {{ \Carbon\Carbon::parse($user->digilocker_verified_at)->format('d M Y') }}
                                                @else
                                                    Verified
                                                @endif
                                            </span>
                                        </div>

                                        <!-- DigiLocker KYC Data Summary -->
                                        @if (!empty($displayKycData))
                                            <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                                                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                                                    <!-- Profile Picture Section -->
                                                    @if ($digilockerProfilePicture)
                                                        <div class="lg:col-span-1 flex flex-col items-center">
                                                            <h5
                                                                class="font-semibold mb-3 text-blue-700 flex items-center self-start">
                                                                <i class="fas fa-id-card mr-2"></i> Profile Picture
                                                            </h5>
                                                            <div class="relative">
                                                                <img src="data:image/jpeg;base64,{{ $digilockerProfilePicture }}"
                                                                    alt="DigiLocker Profile Picture"
                                                                    class="w-48 h-48 object-cover rounded-lg border-4 border-white shadow-lg"
                                                                    onclick="openDocumentViewer('data:image/jpeg;base64,{{ $digilockerProfilePicture }}', 'DigiLocker Profile Picture', '')">
                                                                <div
                                                                    class="absolute -bottom-2 -right-2 bg-green-500 text-white rounded-full p-2 shadow-lg">
                                                                    <i class="fas fa-check-circle"></i>
                                                                </div>
                                                            </div>
                                                            <p class="mt-2 text-sm text-gray-500 text-center">Verified via
                                                                DigiLocker</p>
                                                        </div>
                                                    @endif

                                                    <!-- KYC Information Section -->
                                                    <div
                                                        class="{{ $digilockerProfilePicture ? 'lg:col-span-2' : 'lg:col-span-3' }}">
                                                        <h5 class="font-semibold mb-3 text-blue-700 flex items-center">
                                                            <i class="fas fa-user-check mr-2"></i> KYC Information from
                                                            DigiLocker
                                                        </h5>

                                                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                                            @if (isset($displayKycData['name']))
                                                                <div>
                                                                    <div
                                                                        class="text-xs text-gray-500 uppercase tracking-wider mb-1">
                                                                        Name</div>
                                                                    <div class="font-medium text-gray-900">
                                                                        {{ $displayKycData['name'] }}</div>
                                                                </div>
                                                            @endif

                                                            @if (isset($displayKycData['dob']))
                                                                <div>
                                                                    <div
                                                                        class="text-xs text-gray-500 uppercase tracking-wider mb-1">
                                                                        Date of Birth</div>
                                                                    <div class="font-medium text-gray-900">
                                                                        {{ $displayKycData['dob'] }}</div>
                                                                </div>
                                                            @endif

                                                            @if (isset($displayKycData['gender']))
                                                                <div>
                                                                    <div
                                                                        class="text-xs text-gray-500 uppercase tracking-wider mb-1">
                                                                        Gender</div>
                                                                    <div class="font-medium text-gray-900">
                                                                        {{ $displayKycData['gender'] }}</div>
                                                                </div>
                                                            @endif

                                                            @if (isset($displayKycData['mobile']))
                                                                <div>
                                                                    <div
                                                                        class="text-xs text-gray-500 uppercase tracking-wider mb-1">
                                                                        Mobile</div>
                                                                    <div class="font-medium text-gray-900">
                                                                        {{ $displayKycData['mobile'] }}</div>
                                                                </div>
                                                            @endif

                                                            @if (isset($displayKycData['email']))
                                                                <div>
                                                                    <div
                                                                        class="text-xs text-gray-500 uppercase tracking-wider mb-1">
                                                                        Email</div>
                                                                    <div class="font-medium text-gray-900">
                                                                        {{ $displayKycData['email'] }}</div>
                                                                </div>
                                                            @endif

                                                            @if (isset($displayKycData['digilockerid']))
                                                                <div>
                                                                    <div
                                                                        class="text-xs text-gray-500 uppercase tracking-wider mb-1">
                                                                        DigiLocker ID</div>
                                                                    <div
                                                                        class="font-medium text-gray-900 text-sm truncate">
                                                                        {{ $displayKycData['digilockerid'] }}</div>
                                                                </div>
                                                            @endif

                                                            @if (isset($displayKycData['eaadhaar']))
                                                                <div>
                                                                    <div
                                                                        class="text-xs text-gray-500 uppercase tracking-wider mb-1">
                                                                        e-Aadhaar</div>
                                                                    <div class="font-medium text-gray-900">
                                                                        @if ($displayKycData['eaadhaar'] == 'Y')
                                                                            <span class="text-green-600">Verified</span>
                                                                        @else
                                                                            <span class="text-gray-600">Not
                                                                                Available</span>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        <!-- DigiLocker Documents Table -->
                                        @if (count($digilockerDocuments) > 0)
                                            <div class="mt-6">
                                                <h5 class="font-semibold mb-3 text-gray-700 flex items-center">
                                                    <i class="fas fa-file-contract mr-2"></i> Documents from DigiLocker
                                                </h5>

                                                <div class="overflow-x-auto">
                                                    <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                                                        <thead class="bg-gray-50">
                                                            <tr>
                                                                <th
                                                                    class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                                    Document Type</th>
                                                                <th
                                                                    class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                                    Document Name</th>
                                                                <th
                                                                    class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">
                                                                    Issuer</th>
                                                                <th
                                                                    class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">
                                                                    Issued Date</th>
                                                                <th
                                                                    class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                                    Status</th>
                                                                <th
                                                                    class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">
                                                                    Description</th>
                                                                @if (count(array_filter($digilockerDocuments, fn($doc) => isset($doc['path']) && !empty($doc['path']))) > 0)
                                                                    <th
                                                                        class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                                        Actions</th>
                                                                @endif
                                                            </tr>
                                                        </thead>
                                                        <tbody class="divide-y divide-gray-200">
                                                            @foreach ($digilockerDocuments as $doc)
                                                                <tr
                                                                    class="hover:bg-gray-50 transition-colors duration-150">
                                                                    <td class="px-4 py-3 whitespace-nowrap">
                                                                        <div class="font-medium text-gray-900">
                                                                            {{ $doc['type'] }}</div>
                                                                    </td>
                                                                    <td class="px-4 py-3">
                                                                        <div class="text-sm text-gray-700">
                                                                            {{ $doc['name'] }}</div>
                                                                    </td>
                                                                    <td class="px-4 py-3 hidden md:table-cell">
                                                                        <div class="text-sm text-gray-700">
                                                                            {{ $doc['issuer'] }}</div>
                                                                    </td>
                                                                    <td class="px-4 py-3 hidden lg:table-cell">
                                                                        <div class="text-sm text-gray-700">
                                                                            {{ $doc['issued_date'] }}</div>
                                                                    </td>
                                                                    <td class="px-4 py-3">
                                                                        <div class="flex flex-col space-y-1">
                                                                            @if (isset($doc['status']) && strpos($doc['status'], 'Failed') !== false)
                                                                                <span
                                                                                    class="badge badge-danger text-xs">{{ $doc['status'] }}</span>
                                                                            @elseif(isset($doc['status']) && strpos($doc['status'], 'Verified') !== false)
                                                                                <span
                                                                                    class="badge badge-success text-xs">{{ $doc['status'] }}</span>
                                                                            @else
                                                                                <span
                                                                                    class="badge badge-info text-xs">{{ $doc['status'] ?? 'Available' }}</span>
                                                                            @endif
                                                                            @if (isset($doc['verification_date']))
                                                                                <small class="text-xs text-gray-500">
                                                                                    {{ \Carbon\Carbon::parse($doc['verification_date'])->format('d M Y H:i') }}
                                                                                </small>
                                                                            @endif
                                                                        </div>
                                                                    </td>
                                                                    <td class="px-4 py-3 hidden lg:table-cell">
                                                                        <div
                                                                            class="text-sm text-gray-600 max-w-xs truncate">
                                                                            {{ $doc['description'] }}</div>
                                                                    </td>
                                                                    @if (isset($doc['path']) && !empty($doc['path']))
                                                                        <td class="px-4 py-3">
                                                                            <div class="flex space-x-2">
                                                                                <a href="{{ route('admin.image', ['path' => 'storage/' . $doc['path']]) }}"
                                                                                    target="_blank"
                                                                                    class="btn btn-sm btn-outline-primary inline-flex items-center">
                                                                                    <i class="fas fa-eye mr-1"></i> View
                                                                                </a>
                                                                            </div>
                                                                        </td>
                                                                    @elseif(count(array_filter($digilockerDocuments, fn($d) => isset($d['path']) && !empty($d['path']))) > 0)
                                                                        <td class="px-4 py-3">
                                                                            <div
                                                                                class="flex items-center text-gray-500 text-sm">
                                                                                <i class="fas fa-info-circle mr-1"></i>
                                                                                <span class="hidden sm:inline">Available in
                                                                                    DigiLocker</span>
                                                                                <span class="sm:hidden">DigiLocker</span>
                                                                            </div>
                                                                        </td>
                                                                    @endif
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        @else
                                            <!-- No DigiLocker Documents Message -->
                                            <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg">
                                                <div class="flex items-center">
                                                    <i class="fas fa-info-circle text-gray-400 mr-3"></i>
                                                    <div>
                                                        <p class="text-gray-700 mb-1">No specific documents were found in
                                                            DigiLocker for this user.</p>
                                                        <p class="text-sm text-gray-500">Only KYC information was retrieved
                                                            during verification.</p>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                <!-- No Documents Found Message -->
                                @if (!$hasDocuments && !$hasDigilockerData && count($digilockerDocuments) === 0)
                                    <div class="text-center py-8">
                                        <div class="inline-block p-4 bg-gray-100 rounded-full mb-3">
                                            <i class="fas fa-file-excel text-gray-400 text-3xl"></i>
                                        </div>
                                        <h4 class="text-lg font-medium text-gray-600 mb-1">No Documents Found</h4>
                                        <p class="text-gray-500 text-sm">No documents have been uploaded or verified for
                                            this user.</p>
                                    </div>
                                @endif

                                <!-- DigiLocker Verification Status -->
                                @if ($user->digilocker_verified == 1)
                                    <div
                                        class="mt-6 p-4 bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-lg">
                                        <div class="flex flex-col md:flex-row justify-between items-center">
                                            <div class="mb-3 md:mb-0">
                                                <div class="flex items-center">
                                                    <i class="fas fa-shield-alt fa-lg mr-2"></i>
                                                    <div>
                                                        <div class="font-bold text-lg">DigiLocker Verified</div>
                                                        <div class="text-sm opacity-90">
                                                            @if ($user->digilocker_verified_at)
                                                                Verified on:
                                                                {{ \Carbon\Carbon::parse($user->digilocker_verified_at)->format('d M Y H:i:s') }}
                                                            @else
                                                                Verified (Date not available)
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="flex space-x-2">
                                                <span class="px-3 py-1 bg-white bg-opacity-20 rounded-full text-sm">KYC
                                                    Completed</span>
                                                <span class="px-3 py-1 bg-white bg-opacity-20 rounded-full text-sm">
                                                    @if (count($digilockerDocuments) > 0)
                                                        {{ count($digilockerDocuments) }} Document(s)
                                                    @else
                                                        KYC Only
                                                    @endif
                                                </span>
                                                @if ($digilockerProfilePicture)
                                                    <span
                                                        class="px-3 py-1 bg-white bg-opacity-20 rounded-full text-sm">Profile
                                                        Photo</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <style>
                            /* Enhanced responsive styles for documents section */
                            .document-grid {
                                display: grid;
                                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                                gap: 1.25rem;
                            }

                            @media (max-width: 768px) {
                                .document-grid {
                                    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                                    gap: 1rem;
                                }
                            }

                            @media (max-width: 640px) {
                                .document-grid {
                                    grid-template-columns: 1fr;
                                    gap: 0.75rem;
                                }
                            }

                            .document-card {
                                border: 1px solid #e2e8f0;
                                border-radius: 10px;
                                padding: 1.25rem;
                                background: white;
                                transition: all 0.2s ease;
                                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
                            }

                            .document-card:hover {
                                border-color: #3b82f6;
                                transform: translateY(-2px);
                                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
                            }

                            .document-img {
                                width: 100%;
                                height: 180px;
                                object-fit: cover;
                                border-radius: 6px;
                                margin-bottom: 0.75rem;
                                cursor: pointer;
                                transition: transform 0.3s ease;
                                border: 1px solid #e5e7eb;
                            }

                            .document-img:hover {
                                transform: scale(1.02);
                            }

                            /* Profile Picture Styles */
                            .profile-picture-container {
                                position: relative;
                                display: inline-block;
                            }

                            .profile-picture {
                                width: 192px;
                                height: 192px;
                                object-fit: cover;
                                border-radius: 12px;
                                border: 4px solid white;
                                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
                                cursor: pointer;
                                transition: transform 0.3s ease;
                            }

                            .profile-picture:hover {
                                transform: scale(1.05);
                            }

                            .verified-badge {
                                position: absolute;
                                bottom: -8px;
                                right: -8px;
                                background-color: #10b981;
                                color: white;
                                border-radius: 50%;
                                width: 40px;
                                height: 40px;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
                            }

                            /* Badge styles */
                            .badge {
                                display: inline-flex;
                                align-items: center;
                                padding: 0.25rem 0.75rem;
                                font-size: 0.75rem;
                                font-weight: 600;
                                border-radius: 9999px;
                                white-space: nowrap;
                            }

                            .badge-success {
                                background-color: #d1fae5;
                                color: #065f46;
                            }

                            .badge-danger {
                                background-color: #fee2e2;
                                color: #991b1b;
                            }

                            .badge-info {
                                background-color: #dbeafe;
                                color: #1e40af;
                            }

                            /* Responsive adjustments */
                            @media (max-width: 768px) {
                                .min-w-full {
                                    font-size: 0.875rem;
                                }

                                .px-4 {
                                    padding-left: 0.75rem;
                                    padding-right: 0.75rem;
                                }

                                .py-3 {
                                    padding-top: 0.5rem;
                                    padding-bottom: 0.5rem;
                                }

                                .profile-picture {
                                    width: 160px;
                                    height: 160px;
                                }
                            }

                            @media (max-width: 640px) {
                                .overflow-x-auto {
                                    margin-left: -0.75rem;
                                    margin-right: -0.75rem;
                                    width: calc(100% + 1.5rem);
                                }

                                table {
                                    font-size: 0.8125rem;
                                }

                                .profile-picture {
                                    width: 140px;
                                    height: 140px;
                                }
                            }

                            /* Text truncation */
                            .truncate {
                                overflow: hidden;
                                text-overflow: ellipsis;
                                white-space: nowrap;
                            }

                            @media (max-width: 640px) {
                                .text-lg {
                                    font-size: 1.125rem;
                                }

                                .text-sm {
                                    font-size: 0.8125rem;
                                }
                            }
                        </style>
                    </div>
                </div>
            </div>
        </div>

        <!-- Two Column Layout for Other Information -->
        <div class="two-col-grid">
            <!-- LEFT COLUMN -->
            <div class="space-y-6">
                <!-- Verification Control Panel -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user-cog text-primary"></i> Verification Control</h3>
                    </div>
                    <div class="card-body">
                        <!-- Approval Section -->
                        <div class="mb-6">
                            @if (($user->verified == 0 && $user->unverified == 0) || ($user->verified == 0 && $user->unverified == 1))
                                <form action="{{ route('admin.approve.user', $user->id) }}" method="POST"
                                    class="space-y-3">
                                    @csrf
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="name" value="on">
                                    <input type="hidden" name="dob" value="on">
                                    <input type="hidden" name="address" value="on">

                                    <div class="form-group mb-2">
                                        <label class="form-label">Approval Remarks</label>
                                        <textarea name="remarks" rows="2" class="form-input" placeholder="Add approval remarks..."></textarea>
                                    </div>

                                    <button type="submit" class="btn btn-success w-full">
                                        <i class="fas fa-check-circle"></i> Verify User
                                    </button>
                                </form>
                            @elseif($user->verified == 1)
                                <div class="space-y-3">
                                    <div class="p-3 bg-green-50 rounded-lg border border-green-200">
                                        <div class="flex items-center">
                                            <i class="fas fa-check-circle text-green-500 text-xl mr-2"></i>
                                            <div>
                                                <p class="font-bold text-green-700">User Already Approved</p>
                                                <p class="text-sm text-green-600">Verified on:
                                                    {{ optional($user->approval)->created_at?->format('d-m-Y H:i:s') ?? 'N/A' }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    <form action="{{ route('admin.approve.user', $user->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="action" value="disapprove">
                                        <button type="submit" class="btn btn-danger w-full">
                                            <i class="fas fa-times-circle"></i> Disapprove User
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user-cog text-primary"></i> Hold Control</h3>
                    </div>
                    <div class="card-body">
                        <!-- Approval Section -->
                        <div class="mb-6">
                            <div class="space-y-3">
                                @if ($user->hold_status == 1)
                                    <div class="p-3 bg-red-50 rounded-lg border border-red-200">
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="font-bold text-red-700">Status:</span>
                                            <span class="status-badge bg-red-100 text-red-800">
                                                <i class="fas fa-pause-circle"></i> On Hold
                                            </span>
                                        </div>
                                        <div class="text-sm">
                                            <div class="flex justify-between">
                                                <span class="text-gray-600">Hold On:</span>
                                                <span>{{ optional($user->latestHold)->created_at->format('Y-m-d H:i:s') ?? '-' }}</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-gray-600">Hold By:</span>
                                                <span>{{ $user->latestHold?->holdBy?->username ?? '-' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="p-3 bg-green-50 rounded-lg border border-green-200">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-green-700">Status:</span>
                                            <span class="status-badge bg-green-100 text-green-800">
                                                <i class="fas fa-play-circle"></i> Not on Hold
                                            </span>
                                        </div>
                                    </div>
                                @endif

                                <form action="{{ route('admin.hold') }}" method="POST" class="space-y-3">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $user->id }}">

                                    <div class="form-group">
                                        <label class="form-label">Hold Remarks</label>
                                        <textarea name="remarks" rows="2" class="mb-2 form-input">{{ $user->latestHold->remarks ?? '' }}</textarea>
                                    </div>

                                    @if ($user->hold_status == 0)
                                        <button type="submit" class="btn btn-danger w-full">
                                            <i class="fas fa-pause"></i> Place on Hold
                                        </button>
                                    @else
                                        <button type="submit" name="action" value="release"
                                            class="btn btn-success w-full">
                                            <i class="fas fa-play"></i> Release from Hold
                                        </button>
                                    @endif
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- RIGHT COLUMN -->
            <div class="space-y-6">
                <!-- Await Section Control Panel -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user-cog text-primary"></i> Await Control</h3>
                    </div>
                    <div class="card-body">
                        <!-- Await Section -->
                        @if ($user->verified == 0)
                            <div class="mb-6">
                                <h4 class="font-bold text-lg mb-3 flex items-center">
                                    <i class="fas fa-clock text-warning mr-2"></i>
                                    Await Request
                                </h4>

                                @if (
                                    ($user->verified == 0 && $user->unverified == 0) ||
                                        ($user->verified == 1 && $user->unverified == 0) ||
                                        $user->unverified == 1)
                                    <form action="{{ route('admin.approve.user', $user->id) }}" method="POST"
                                        class="space-y-3">
                                        @csrf
                                        <input type="hidden" name="action" value="await">

                                        <div class="space-y-2">
                                            <label class="flex items-center space-x-2">
                                                <input type="checkbox" name="name" class="rounded">
                                                <span> Name Verification Required</span>
                                            </label>
                                            <label class="flex items-center space-x-2">
                                                <input type="checkbox" name="dob" class="rounded">
                                                <span> Address Proof Required</span>
                                            </label>
                                            <label class="flex items-center space-x-2">
                                                <input type="checkbox" name="address" class="rounded">
                                                <span> Address Details Required</span>
                                            </label>
                                        </div>

                                        <div class="form-group">
                                            <label class="form-label">Message Template</label>
                                            <select name="await_message_select" id="await_message_select"
                                                class="form-input" onchange="updateAwaitMessage(this)">
                                                <option value="">-- Select message --</option>
                                                @foreach ($awaitMessages as $msg)
                                                    @php
                                                        // Replace placeholder with actual neighborhood name
                                                        $displayMsg = str_replace(
                                                            '[[neighbourhood]]',
                                                            $user->Neighborhood->name ?? 'Not Found',
                                                            $msg->await_msg,
                                                        );
                                                        // Clean HTML tags for display
                                                        $cleanDisplayMsg = strip_tags($displayMsg);
                                                        // Store original for value
                                                        $originalMsg = $msg->await_msg;
                                                    @endphp
                                                    <option value="{{ $cleanDisplayMsg }}"
                                                        data-original="{{ $originalMsg }}"
                                                        data-full="{{ $displayMsg }}"
                                                        {{ isset($user->awaiting) && isset($user->awaiting->awaitMsg) && $user->awaiting->awaitMsg->id == $msg->id ? 'selected' : '' }}>
                                                        {{ Str::limit($cleanDisplayMsg, 150) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <small class="text-gray-500 text-xs mt-1">
                                                Select a template or write your own custom message below
                                            </small>
                                        </div>

                                        <div class="form-group">
                                            <label class="form-label">Custom Message</label>
                                            <textarea id="custom_await_message" name="custom_await_message" rows="3"
                                                class="mb-2 form-input await-message-text verification-text" placeholder="Enter custom await message..."
                                                oninput="clearSelectedTemplate()">{{ $user->awaiting->custom_msg ?? '' }}</textarea>
                                        </div>

                                        <button type="submit" class="btn btn-warning w-full">
                                            <i class="fas fa-clock"></i> Awaiting
                                        </button>
                                    </form>
                                @elseif($user->unverified == 1)
                                    <div class="p-3 bg-yellow-50 rounded-lg border border-yellow-200">
                                        <div class="flex items-center">
                                            <i class="fas fa-exclamation-triangle text-yellow-500 text-xl mr-2"></i>
                                            <div>
                                                <p class="font-bold text-yellow-700">User Already in Await Status</p>
                                                <p class="text-sm text-yellow-600">Awaiting additional information</p>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Account Verification Details (Only show if Popup Verified == 1) -->
                @if ($user->verified == 1)
                    <div class="card conditional-display">
                        <div class="card-header">
                            <h3><i class="fas fa-info-circle text-info"></i> Verification Details</h3>
                        </div>
                        <div class="card-body">
                            <div class="space-y-3">
                                <div class="flex justify-between items-center p-2 hover:bg-gray-50 rounded">
                                    <span class="font-medium">Verified By:</span>
                                    <span>
                                        {{ $user->approval?->verifiedBy?->username ??
                                            ($user->referralUsedFor?->referrerUser?->name ? 'Referred by ' . $user->referralUsedFor->referrerUser->name : '-') }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center p-2 hover:bg-gray-50 rounded">
                                    <span class="font-medium">Verified On:</span>
                                    <span>{{ optional($user->approval)->created_at?->format('d-m-Y H:i:s') ?? '-' }}</span>
                                </div>
                                <div class="flex justify-between items-center p-2 hover:bg-gray-50 rounded">
                                    <span class="font-medium">Remarks:</span>
                                    <span class="text-right">{{ $user->approval->remarks ?? 'N/A' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if ($user->verified == 0)

            <!-- User Log Section -->
            <div class="card">
                <div class="card-header cursor-pointer" onclick="toggleMainAccordion()">
                    <h3><i class="fas fa-history text-purple-500"></i> User Logs</h3>
                    <span>
                        <i id="arrowIcon" class="fas fa-chevron-down transition-transform duration-300"></i>
                    </span>
                </div>

                <div id="mainAccordion" class="card-body hidden">
                    <div class="p-5">
                        <div class="flex items-center flex-wrap gap-4">
                            @if ($user->userLog)
                                @foreach ($user->userLog as $index => $data)
                                    @if ($data->step == 4)
                                        @continue
                                    @endif


                                    @if ($data->api_name == 'Reachout_Case')
                                        @continue
                                    @endif


                                    <!-- Step Box -->
                                    <div class="bg-white shadow rounded-lg p-4 min-w-[220px] relative">

                                        <!-- API -->
                                        <div class="font-bold text-sm text-gray-800">

                                            @if (
                                                $data->api_name == 'Current_Location_Manual_1' ||
                                                    $data->api_name == 'Current_Location_Manual_2' ||
                                                    $data->api_name == 'Current_Location_Manual_3' ||
                                                    $data->api_name == 'Current_Location_Manual_4' ||
                                                    $data->api_name == 'Current_Location_Manual_5' ||
                                                    $data->api_name == 'Current_Location_Manual_6')
                                                Manual Search
                                            @elseif(
                                                $data->api_name == 'Current_Location_Save_1' ||
                                                    $data->api_name == 'Current_Location_Save_2' ||
                                                    $data->api_name == 'Current_Location_Save_3' ||
                                                    $data->api_name == 'Current_Location_Save' ||
                                                    $data->api_name == 'Current_Location_Save_User_profile')
                                                Current Location on
                                            @elseif($data->api_name == 'register')
                                                Register Step 1
                                            @elseif($data->api_name == 'register_2')
                                                Register Step 2
                                            @elseif($data->api_name == 'register_3')
                                                Register Step 3
                                            @elseif($data->api_name == 'profile_view')
                                                profile
                                            @else
                                                {{ $data->api_name }}
                                            @endif
                                        </div>

                                        <!-- Time -->
                                        <div class="text-xs text-gray-500">
                                            {{ $data->created_at->format('d-m-y , h:i:s') }}
                                        </div>

                                        <!-- Status -->
                                        <div class="mt-2">
                                            <span
                                                class="px-2 py-1 text-xs rounded
                                     {{ $data->response_status == 1 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                                {{ $data->response_status == 200 ? 'Success' : 'Failed' }}
                                            </span>
                                        </div>

                                        <!-- User -->
                                        <div class="text-xs mt-1">
                                            {{ $data->user->name ?? 'N/A' }}
                                        </div>

                                        <!-- Toggle -->
                                        <div class="mt-2 text-xs">
                                            <button class="btn btn-info btn-sm" onclick="toggleReq({{ $data->id }})"
                                                class="text-blue-600">
                                                Reqquest
                                            </button> |
                                            <button class="btn btn-primary btn-sm"
                                                onclick="toggleRes({{ $data->id }})" class="text-green-600">
                                                Response
                                            </button>
                                        </div>


                                        <div id="req-{{ $data->id }}" class="hidden mt-3">
                                            <div class="border rounded-lg bg-gray-50 p-3">

                                                <div class="text-xs font-semibold text-blue-600 mb-2">
                                                    Request Data
                                                </div>

                                                @if (!empty($data->request_data))
                                                    <div class="grid grid-cols-2 gap-2 text-xs">
                                                        @foreach ($data->request_data as $key => $value)
                                                            <div class="bg-white p-2 rounded border">
                                                                <span
                                                                    class="text-gray-500">{{ $key }}</span><br>
                                                                <span class="font-medium text-gray-800">
                                                                    {{ is_array($value) ? json_encode($value) : $value }}
                                                                </span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <div class="text-xs text-gray-400">No Request Data</div>
                                                @endif

                                            </div>
                                        </div>

                                        @if ($data->step == 2 || $data->step == 4)
                                            @if (!empty($data->response_data['data']))
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($data->response_data['data'] as $item)
                                                        <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded">
                                                            Nieghbourhood :
                                                            {{ $item['neighbourhood_name'] ?? 'Not Found' }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        @endif

                                        <div id="res-{{ $data->id }}" class="hidden mt-3">
                                            <div class="border rounded-lg bg-gray-50 p-3">

                                                <div class="text-xs font-semibold text-green-600 mb-2">
                                                    Response Data
                                                </div>

                                                @if ($data->step == 2 || $data->step == 4)
                                                    @if (!empty($data->response_data['data']))
                                                        <div class="flex flex-wrap gap-2">
                                                            @foreach ($data->response_data['data'] as $item)
                                                                <span
                                                                    class="px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded">
                                                                    Nieghbourhood :
                                                                    {{ $item['neighbourhood_name'] ?? 'Not Found' }}
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <div class="grid grid-cols-2 gap-2 text-xs">
                                                            <div class="bg-white p-2 rounded border">
                                                                <span class="text-gray-500">Status</span><br>
                                                                <span class="font-medium text-green-600">
                                                                    "status": true
                                                                </span>
                                                            </div>

                                                            <div class="bg-white p-2 rounded border">
                                                                <span class="text-gray-500">Code</span><br>
                                                                <span class="font-medium text-gray-800">
                                                                    "code": 200
                                                                </span>
                                                            </div>
                                                        </div>
                                                    @endif
                                                @else
                                                    <div class="grid grid-cols-2 gap-2 text-xs">
                                                        <div class="bg-white p-2 rounded border">
                                                            <span class="text-gray-500">Status</span><br>
                                                            <span class="font-medium text-green-600">
                                                                "status": true
                                                            </span>
                                                        </div>

                                                        <div class="bg-white p-2 rounded border">
                                                            <span class="text-gray-500">Code</span><br>
                                                            <span class="font-medium text-gray-800">
                                                                "code": 200
                                                            </span>
                                                        </div>
                                                    </div>
                                                @endif

                                            </div>
                                        </div>
                                    </div>

                                    <!-- Arrow -->
                                    @if (!$loop->last)
                                        <div class="text-2xl text-gray-400">
                                            → {{ $index + 1 }}
                                        </div>
                                    @endif
                                @endforeach
                            @else
                                "No Log Data for users"
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <script>
                function toggleReq(id) {
                    let el = document.getElementById('req-' + id);
                    el.classList.toggle('hidden');
                }

                function toggleRes(id) {
                    let el = document.getElementById('res-' + id);
                    el.classList.toggle('hidden');
                }
            </script>
            <script>
                function toggleMainAccordion() {
                    let el = document.getElementById('mainAccordion');

                    if (el.classList.contains('hidden')) {
                        el.classList.remove('hidden');
                    } else {
                        el.classList.add('hidden');
                    }
                }
            </script>
        @endif



        <!-- Await History Section -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-history text-purple-500"></i> Await History</h3>
                <span class="badge badge-info">
                    {{ count($universalData['await_histories'] ?? []) }} Records
                </span>
            </div>
            <div class="card-body">
                @if (isset($universalData['await_histories']) && count($universalData['await_histories']) > 0)
                    <div class="mb-4 p-4 bg-gradient-to-r from-purple-50 to-indigo-50 rounded-lg border border-purple-200">
                        <div class="flex items-center">
                            <i class="fas fa-info-circle text-purple-500 text-xl mr-3"></i>
                            <div>
                                <h4 class="font-bold text-purple-700">Await History Summary</h4>
                                <p class="text-sm text-purple-600">
                                    This user has been placed in await status
                                    {{ count($universalData['await_histories']) }} times.
                                    @if ($user->awaiting)
                                        <span class="font-semibold">Currently in await status.</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        #
                                    </th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Admin
                                    </th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Message
                                    </th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Date & Time
                                    </th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($universalData['await_histories'] as $history)
                                    <tr class="hover:bg-gray-50 transition-colors duration-150">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div
                                                    class="flex-shrink-0 h-10 w-10 flex items-center justify-center bg-purple-100 rounded-full">
                                                    <span class="font-bold text-purple-600">{{ $loop->iteration }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div
                                                    class="flex-shrink-0 h-8 w-8 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                                                    <i class="fas fa-user-shield text-blue-600 text-sm"></i>
                                                </div>
                                                <div>
                                                    <div class="text-sm font-medium text-gray-900">
                                                        {{ $history['awaited_by'] }}</div>
                                                    <div class="text-xs text-gray-500">Admin</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="max-w-lg">
                                                @if ($history['custom_msg'])
                                                    <div class="bg-yellow-50 border-yellow-200 rounded-md">
                                                        <p class="text-sm text-gray-700 await-message-text">
                                                            {{ $history['custom_msg'] }}
                                                        </p>
                                                    </div>
                                                @else
                                                    <span class="text-gray-400 italic">No specific message provided</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center text-sm text-gray-900">
                                                <i class="far fa-clock text-gray-400 mr-2"></i>
                                                {{ $history['created'] }}
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                {{ \Carbon\Carbon::parse($history['created'])->diffForHumans() }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if ($loop->first && $user->awaiting)
                                                <span
                                                    class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                                                    <i class="fas fa-clock mr-1"></i>
                                                    Current
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                                    <i class="fas fa-check mr-1"></i>
                                                    Resolved
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-12">
                        <div class="mx-auto w-24 h-24 bg-purple-100 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-history text-purple-400 text-3xl"></i>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-700 mb-2">No Await History</h4>
                        <p class="text-gray-500 max-w-md mx-auto">
                            This user has never been placed in await status. All verifications have been processed without
                            requiring additional information.
                        </p>
                        @if ($user->awaiting)
                            <div class="mt-4 p-4 bg-yellow-50 border border-yellow-200 rounded-lg max-w-md mx-auto">
                                <div class="flex items-center">
                                    <i class="fas fa-exclamation-triangle text-yellow-500 mr-2"></i>
                                    <div>
                                        <p class="text-sm text-yellow-700 font-medium">Note: User is currently in await
                                            status</p>
                                        <p class="text-xs text-yellow-600">This will be recorded when the await is
                                            completed.</p>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <!-- Conversation History Card -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-comments text-info"></i> Conversation History</h3>
            </div>
            <div class="card-body">
                <div class="border-b border-gray-200 mb-4">
                    <nav class="flex space-x-8">
                        <button onclick="switchConvTab('history')" id="conv-tab-history"
                            class="border-blue-500 text-blue-600 py-2 px-1 border-b-2 font-medium text-sm">
                            History
                        </button>
                        <button onclick="switchConvTab('add')" id="conv-tab-add"
                            class="border-transparent text-gray-500 hover:text-gray-700 py-2 px-1 border-b-2 font-medium text-sm">
                            Add New Note
                        </button>
                    </nav>
                </div>

                <div id="conv-history-tab">
                    <div id="convHistory" class="space-y-3"></div>
                </div>

                <div id="conv-add-tab" style="display:none;">
                    <form id="convForm" onsubmit="saveConv(event)">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $user->id }}">
                        <div class="mb-3">
                            <label class="info-label">Message Type</label>
                            <select name="type" class="form-input w-full">
                                <option value="note">Internal Note</option>
                                <option value="call" selected>Phone Call</option>
                                <option value="email">Email</option>
                                <option value="whatsapp">WhatsApp</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="info-label">Message</label>
                            <textarea name="message" rows="3" class="form-input w-full" required></textarea>
                        </div>
                        <button type="submit" id="convSaveBtn" class="btn btn-primary">Save</button>
                    </form>
                </div>

                <div id="conv-history-tab">
                    <div id="convHistory" class="space-y-3"></div>
                </div>
            </div>
        </div>

        <!-- Additional Information (Single Row) -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-ellipsis-h text-gray-500"></i> Additional Information</h3>
            </div>
            <div class="card-body">
                <div class="info-grid">
                    <!-- User Preferences (Only show if Popup Verified == 1) -->
                    @if ($user->popup_verified_status == 1)
                        <div class="conditional-display">
                            <h4 class="font-bold text-lg mb-3 flex items-center">
                                <i class="fas fa-heart text-pink-500 mr-2"></i>
                                User Preferences
                            </h4>

                            <div class="space-y-3">
                                <div>
                                    <h5 class="font-medium text-gray-700 mb-2">Interests</h5>
                                    @if ($user->interests->count())
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($user->interests as $interest)
                                                <span class="badge badge-info">{{ $interest->interest_name }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-gray-500 text-sm">No interests selected</p>
                                    @endif
                                </div>

                                <div>
                                    <h5 class="font-medium text-gray-700 mb-2">Professions</h5>
                                    @if ($user->professions->count())
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($user->professions as $profession)
                                                <span class="badge badge-info">{{ $profession->profession_name }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-gray-500 text-sm">No professions selected</p>
                                    @endif
                                </div>

                                <div>
                                    <h5 class="font-medium text-gray-700 mb-2">Why Choose</h5>
                                    @if ($user->reasons->count())
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($user->reasons as $reason)
                                                <span class="badge badge-info">{{ $reason->reason_name }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-gray-500 text-sm">No reasons selected</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Process and Devices Grid -->
                    <div class="process-devices-grid">
                        <!-- Process Steps Card -->
                        <div class="process-card">
                            <h4>
                                <i class="fas fa-tasks"></i>
                                Registration Steps
                            </h4>

                            <div class="space-y-2">
                                @php
                                    $steps = [
                                        [
                                            'label' => '1st Step',
                                            'completed' => $user->first_step,
                                            'date' => $user->first_step_at,
                                        ],
                                        [
                                            'label' => 'Register',
                                            'completed' => $user->second_step,
                                            'date' => $user->second_step_at,
                                        ],
                                    ];
                                @endphp

                                @foreach ($steps as $step)
                                    <div class="process-step {{ $step['completed'] ? 'completed' : 'pending' }}">
                                        <div class="flex items-center justify-between">
                                            <span>{{ $step['label'] }}</span>

                                            @if ($step['completed'])
                                                <span class="badge badge-success">
                                                    <i class="fas fa-check"></i> Completed
                                                </span>
                                            @else
                                                <span class="badge badge-warning">
                                                    <i class="fas fa-clock"></i> Pending
                                                </span>
                                            @endif
                                        </div>

                                        @if ($step['completed'] && $step['date'])
                                            <small class="text-gray-500 block ml-6">
                                                <i class="far fa-calendar"></i>
                                                {{ \Carbon\Carbon::parse($step['date'])->format('d M Y, h:i A') }}
                                            </small>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Devices Card -->
                        <div class="devices-card">
                            <h4>
                                <i class="fas fa-mobile-alt"></i>
                                Registered Devices ({{ $user->devices->count() }})
                            </h4>

                            @if ($user->devices->count())
                                <div class="space-y-2">
                                    @foreach ($user->devices as $device)
                                        <div class="device-item">
                                            <div class="flex justify-between items-start">
                                                <div>
                                                    <div class="font-medium">{{ $device->device_model }}</div>
                                                    <div class="text-sm text-gray-600 mt-1">{{ $device->device_id }}
                                                    </div>
                                                    <div class="text-sm text-green-600 mt-1">
                                                        {{ ($device->updated_at ?? $device->created_at)->format('d-m-Y H:i:s') }}
                                                    </div>
                                                </div>
                                                <span class="device-platform">{{ $device->device_platform }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-6">
                                    <i class="fas fa-mobile-alt text-gray-300 text-3xl mb-2"></i>
                                    <p class="text-gray-500">No devices registered</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- User Activity (if verified) -->
        @if ($user->verified == 1)
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-bar text-green-500"></i> User Activity</h3>
                </div>
                <div class="card-body">
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
                        @php
                            $activities = [
                                'Posts' => [
                                    'count' => $user->posts->count(),
                                    'color' => 'primary',
                                    'icon' => 'fa-newspaper',
                                ],
                                'Groups' => [
                                    'count' => $user->groups->count(),
                                    'color' => 'info',
                                    'icon' => 'fa-users',
                                ],
                                'Polls' => [
                                    'count' => $user->polls->count(),
                                    'color' => 'warning',
                                    'icon' => 'fa-poll',
                                ],
                                'Events' => [
                                    'count' => $user->events->count(),
                                    'color' => 'success',
                                    'icon' => 'fa-calendar',
                                ],
                                'Businesses' => [
                                    'count' => $user->businesses->count(),
                                    'color' => 'danger',
                                    'icon' => 'fa-store',
                                ],
                                'Market' => [
                                    'count' => $user->markets->count(),
                                    'color' => 'purple',
                                    'icon' => 'fa-shopping-bag',
                                ],
                            ];
                        @endphp

                        @foreach ($activities as $name => $activity)
                            <div class="text-center p-4 border rounded-lg hover:shadow-md transition-shadow bg-white">
                                <div class="mb-2">
                                    <i class="fas {{ $activity['icon'] }} text-2xl text-{{ $activity['color'] }}"></i>
                                </div>
                                <div class="text-2xl font-bold text-gray-800">{{ $activity['count'] }}</div>
                                <div class="text-sm text-gray-600 mt-1">{{ $name }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <div class="card-header">
            <div class="flex items-center justify-between">

                <!-- Header Title -->
                <h5 class="card-title">
                    User Actions :
                </h5>

                <!-- Action Buttons -->
                <div class="flex gap-2 items-center justify-center" style="margin-left: 30px;">


                    <!-- Status Toggle Button -->
                    <form method="POST" action="{{ route('admin.toggle.user.status', $user->id) }}"
                        onsubmit="return confirmStatusChange('{{ $user->name }}', {{ $user->restricted }})">
                        @csrf

                        @if ($user->restricted == 0)
                            <button type="submit" class="btn btn-warning" title="Deactivate User">
                                <i class="fas fa-user-slash mr-1"></i> Deactivate
                            </button>
                        @else
                            <button type="submit" class="btn btn-success" title="Activate User">
                                <i class="fas fa-user-check mr-1"></i> Activate
                            </button>
                        @endif
                    </form>

                    <!-- Delete Button -->
                    <form method="POST" action="{{ route('admin.DeleteMembers') }}">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $user->id }}">
                        <button type="submit" class="btn btn-danger" title="Permanently Delete User">
                            <i class="fas fa-trash mr-1"></i> Delete
                        </button>
                    </form>
                </div>

            </div>
        </div>



    </div>

    <!-- Enhanced Document Viewer Modal -->
    <div class="document-modal" id="documentModal">
        <div class="document-modal-content">
            <div class="document-modal-header">
                <h3 class="document-modal-title" id="documentModalTitle"></h3>
                <div class="document-modal-controls">
                    <button class="toolbar-btn" onclick="rotateDocument(-90)" title="Rotate Left">
                        <i class="fas fa-undo"></i>
                    </button>
                    <button class="toolbar-btn" onclick="rotateDocument(90)" title="Rotate Right">
                        <i class="fas fa-redo"></i>
                    </button>
                    <span class="rotate-indicator" id="rotateIndicator">0°</span>
                    <button class="toolbar-btn" onclick="zoomDocumentOut()" title="Zoom Out">
                        <i class="fas fa-search-minus"></i>
                    </button>
                    <span class="zoom-level" id="zoomLevel">100%</span>
                    <button class="toolbar-btn" onclick="zoomDocumentIn()" title="Zoom In">
                        <i class="fas fa-search-plus"></i>
                    </button>
                    <button class="toolbar-btn" onclick="resetDocumentView()" title="Reset View">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                    <button class="toolbar-btn" onclick="downloadDocument()" title="Download">
                        <i class="fas fa-download"></i>
                    </button>
                </div>
            </div>
            <div class="document-modal-body" id="documentModalBody">
                <!-- Content will be loaded here -->
            </div>
            <button class="modal-close" onclick="closeDocumentModal()">&times;</button>
            <button class="modal-nav-arrow prev" onclick="navigateDocument(-1)" id="prevDocBtn">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button class="modal-nav-arrow next" onclick="navigateDocument(1)" id="nextDocBtn">
                <i class="fas fa-chevron-right"></i>
            </button>
            <div class="modal-toolbar">
                <button class="toolbar-btn" onclick="previousPage()" title="Previous Page">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <span id="pageIndicator">Page: <span id="currentPage">1</span> of <span
                        id="totalPages">1</span></span>
                <button class="toolbar-btn" onclick="nextPage()" title="Next Page">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Global variables for map features
        let neighborhoodCircle = null;
        let neighborhoodMarker = null;
        let currentLocationMarker = null;
        let map = null;
        let requestLocationMarker = null;
        let fullscreenMap = null;
        let documentAddressMarker = null;
        let nearbyCircleMarkers = [];
        let nearbyInfoWindows = [];

        // Store outer marker neighborhoods separately
        let outerMarkerNeighborhoods = {
            current_location: [],
            user_address: [],
            document_address: [],
            search_location: []
        };
        let outerMarkerCircles = [];
        let outerMarkerInfoWindows = [];

        /**
         * Check if a marker is within the primary radius
         */
        function isMarkerWithinRadius(markerLat, markerLng, centerLat, centerLng, radiusKm) {
            const distance = calculateHaversineDistance(markerLat, markerLng, centerLat, centerLng);
            return distance <= radiusKm;
        }

        /**
         * Load neighborhoods for markers that are outside the primary radius
         */
        function loadNeighborhoodsForOuterMarker(markerLat, markerLng, markerType, markerName = '') {
            console.log(`Loading neighborhoods for outer marker: ${markerType} at ${markerLat}, ${markerLng}`);

            showNotification(`Searching neighborhoods near ${markerName || markerType}...`, 'info');

            fetch("{{ route('admin.nearby.from.coordinates') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        latitude: markerLat,
                        longitude: markerLng,
                        radius: 10,
                        exclude_neighborhood_id: {{ $user->neighborhood_id ?? 0 }},
                        user_id: {{ $user->id }}
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.neighborhoods && data.neighborhoods.length > 0) {
                        console.log(`Found ${data.neighborhoods.length} neighborhoods near ${markerType}`);
                        outerMarkerNeighborhoods[markerType] = data.neighborhoods;
                        displayOuterMarkerNeighborhoods(data.neighborhoods, markerType);
                        showNotification(
                            `Found ${data.neighborhoods.length} neighborhood(s) near ${markerName || markerType}`,
                            'success');
                        updateOuterMarkerLegend(markerType);
                    } else {
                        console.log(`No neighborhoods found near ${markerType}`);
                        showNotification(`No neighborhoods found near ${markerName || markerType}`, 'info');
                    }
                })
                .catch(error => {
                    console.error('Error loading outer marker neighborhoods:', error);
                    showNotification('Error loading nearby neighborhoods', 'error');
                });
        }

        /**
         * Display neighborhoods on map for outer markers
         */
        /**
         * Display neighborhoods on map for outer markers - ONLY NEAREST ONE
         */
        function displayOuterMarkerNeighborhoods(neighborhoods, markerType) {
            if (!map || !neighborhoods || neighborhoods.length === 0) return;

            const colorMap = {
                'current_location': '#FF6B6B',
                'user_address': '#4ECDC4',
                'document_address': '#95E1D3',
                'search_location': '#F38181'
            };
            const color = colorMap[markerType] || '#FF6B6B';

            // Get the outer marker coordinates based on marker type
            let outerMarkerLat, outerMarkerLng;

            @if (isset($user->currentLocation) &&
                    $user->currentLocation &&
                    $user->currentLocation->latitude &&
                    $user->currentLocation->longitude)
                if (markerType === 'current_location') {
                    outerMarkerLat = {{ $user->currentLocation->latitude }};
                    outerMarkerLng = {{ $user->currentLocation->longitude }};
                }
            @endif

            @if (!empty($user->latitude) && !empty($user->longitude))
                if (markerType === 'user_address') {
                    outerMarkerLat = {{ $user->latitude }};
                    outerMarkerLng = {{ $user->longitude }};
                }
            @endif

            @if (!empty($documentAddressCoordinates['latitude']) && !empty($documentAddressCoordinates['longitude']))
                if (markerType === 'document_address') {
                    outerMarkerLat = {{ $documentAddressCoordinates['latitude'] }};
                    outerMarkerLng = {{ $documentAddressCoordinates['longitude'] }};
                }
            @endif

            @php
                $searchLocationLegend = $user->neighborhoodRequests && $user->neighborhoodRequests->autosearch == 0 ? $user->neighborhoodRequests : null;
            @endphp
            @if (isset($searchLocationLegend) &&
                    $searchLocationLegend &&
                    $searchLocationLegend->latitude &&
                    $searchLocationLegend->longitude)
                if (markerType === 'search_location') {
                    outerMarkerLat = {{ $searchLocationLegend->latitude }};
                    outerMarkerLng = {{ $searchLocationLegend->longitude }};
                }
            @endif

            // Find the NEAREST neighborhood (regardless of whether marker is inside or outside)
            let nearestNeighborhood = null;
            let minDistance = Infinity;

            neighborhoods.forEach((neighborhood) => {
                if (!neighborhood.latitude || !neighborhood.longitude) return;

                const neighborhoodLat = parseFloat(neighborhood.latitude);
                const neighborhoodLng = parseFloat(neighborhood.longitude);

                // Calculate distance from outer marker to this neighborhood center
                const distanceToNeighborhood = calculateHaversineDistance(
                    outerMarkerLat, outerMarkerLng,
                    neighborhoodLat, neighborhoodLng
                );

                // Track the nearest one
                if (distanceToNeighborhood < minDistance) {
                    minDistance = distanceToNeighborhood;
                    nearestNeighborhood = neighborhood;
                }
            });

            // Display ONLY the nearest neighborhood
            if (nearestNeighborhood) {
                const neighborhood = nearestNeighborhood;
                const neighborhoodLat = parseFloat(neighborhood.latitude);
                const neighborhoodLng = parseFloat(neighborhood.longitude);
                const neighborhoodRadius = neighborhood.primary_radius || 5;

                console.log(`Showing NEAREST neighborhood: ${neighborhood.name} - distance: ${minDistance.toFixed(2)}km`);

                const position = {
                    lat: neighborhoodLat,
                    lng: neighborhoodLng
                };
                const radiusInMeters = neighborhoodRadius * 1000;

                // Create circle for the nearest neighborhood
                const circle = new google.maps.Circle({
                    strokeColor: color,
                    strokeOpacity: 0.8,
                    strokeWeight: 2,
                    fillColor: color,
                    fillOpacity: 0.15,
                    map: map,
                    center: position,
                    radius: radiusInMeters,
                    clickable: true,
                    zIndex: 600
                });
                outerMarkerCircles.push(circle);

                // Create marker for the nearest neighborhood
                const marker = new google.maps.Marker({
                    position: position,
                    map: map,
                    title: `${neighborhood.name} (Near ${markerType.replace('_', ' ')})`,
                    icon: {
                        path: google.maps.SymbolPath.CIRCLE,
                        scale: 10,
                        fillColor: color,
                        fillOpacity: 1,
                        strokeColor: '#FFFFFF',
                        strokeWeight: 2
                    },
                    label: {
                        text: neighborhood.member_count.toString(),
                        color: '#FFFFFF',
                        fontSize: '11px',
                        fontWeight: 'bold'
                    },
                    zIndex: 650
                });
                outerMarkerCircles.push(marker);

                const infoContent = createOuterMarkerInfoWindowContent(neighborhood, markerType);
                const infoWindow = new google.maps.InfoWindow({
                    content: infoContent,
                    maxWidth: 350
                });
                outerMarkerInfoWindows.push(infoWindow);

                marker.addListener('click', () => {
                    closeAllOuterMarkerInfoWindows();
                    infoWindow.open(map, marker);
                });
                circle.addListener('click', () => {
                    closeAllOuterMarkerInfoWindows();
                    infoWindow.open(map, marker);
                });
            } else {
                console.log(`No neighborhood found for ${markerType}`);
            }
        }

        /**
         * Create info window content for outer marker neighborhoods
         */
        function createOuterMarkerInfoWindowContent(neighborhood, markerType) {
            const radius = neighborhood.primary_radius || 5;
            const distance = neighborhood.distance ? parseFloat(neighborhood.distance).toFixed(2) : 'N/A';
            const memberCount = neighborhood.member_count || 0;
            const verifiedCount = neighborhood.verified_count || 0;
            const markerTypeLabel = markerType.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
            const colorMap = {
                'current_location': '#FF6B6B',
                'user_address': '#4ECDC4',
                'document_address': '#95E1D3',
                'search_location': '#F38181'
            };
            const color = colorMap[markerType] || '#FF6B6B';

            return `
                <div style="padding: 16px; max-width: 320px;">
                    <div style="display: flex; align-items: center; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 2px solid ${color};">
                        <span style="font-size: 20px; margin-right: 8px;">📍</span>
                        <div>
                            <h4 style="font-weight: 700; color: #1a202c; font-size: 16px; margin: 0;">${escapeHtml(neighborhood.name)}</h4>
                            <span style="color: ${color}; font-size: 11px; font-weight: 600;">Near ${markerTypeLabel}</span>
                        </div>
                    </div>
                    <div style="background: #f7fafc; border-radius: 8px; padding: 12px; margin-bottom: 12px;">
                        <div style="display: flex; align-items: center; margin-bottom: 8px;">
                            <i class="fas fa-users" style="color: #4a5568; width: 18px; margin-right: 8px;"></i>
                            <div><span style="font-size: 13px; color: #4a5568;">Total Members</span>
                            <div style="font-weight: 700; color: #2d3748; font-size: 18px;">${memberCount}</div></div>
                        </div>
                        <div style="display: flex; align-items: center;">
                            <i class="fas fa-check-circle" style="color: #48bb78; width: 18px; margin-right: 8px;"></i>
                            <div><span style="font-size: 13px; color: #4a5568;">Verified Members</span>
                            <div style="font-weight: 600; color: #2d3748; font-size: 16px;">${verifiedCount}</div></div>
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px;">
                        <div style="background: #edf2f7; border-radius: 6px; padding: 6px;">
                            <span style="font-size: 11px; color: #718096;">Distance</span>
                            <div style="font-weight: 600; color: #2d3748; font-size: 13px;">${distance} km</div>
                        </div>
                        <div style="background: #edf2f7; border-radius: 6px; padding: 6px;">
                            <span style="font-size: 11px; color: #718096;">Radius</span>
                            <div style="font-weight: 600; color: #2d3748; font-size: 13px;">${radius} km</div>
                        </div>
                    </div>
                    <div style="display: flex; gap: 8px; margin-top: 12px;">
                        <button onclick="zoomToNearbyNeighborhood(${neighborhood.latitude}, ${neighborhood.longitude}, ${radius})"
                                style="flex: 1; background: ${color}; color: white; border: none; padding: 8px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-search" style="margin-right: 4px;"></i> Zoom to Area
                        </button>
                    </div>
                </div>
            `;
        }

        /**
         * Close all outer marker info windows
         */
        function closeAllOuterMarkerInfoWindows() {
            outerMarkerInfoWindows.forEach(infoWindow => {
                if (infoWindow) infoWindow.close();
            });
        }

        /**
         * Clear all outer marker neighborhoods from map
         */
        function clearOuterMarkerNeighborhoods() {
            outerMarkerCircles.forEach(item => {
                if (item && item.setMap) item.setMap(null);
            });
            closeAllOuterMarkerInfoWindows();
            outerMarkerCircles = [];
            outerMarkerInfoWindows = [];
            outerMarkerNeighborhoods = {
                current_location: [],
                user_address: [],
                document_address: [],
                search_location: []
            };
        }

        /**
         * Update legend for outer marker neighborhoods
         */
        function updateOuterMarkerLegend(markerType) {
            const legendMap = {
                'current_location': 'outerCurrentLocationLegend',
                'user_address': 'outerUserAddressLegend',
                'document_address': 'outerDocumentAddressLegend',
                'search_location': 'outerSearchLocationLegend'
            };
            const legendId = legendMap[markerType];
            if (legendId) {
                const legendElement = document.getElementById(legendId);
                if (legendElement) legendElement.style.display = 'flex';
            }
        }

        /**
         * Check all markers and load neighborhoods for those outside radius
         */
        function checkAllMarkersForOuterRadius() {
            if (!map || !neighborhoodCircle) return;

            const centerLat = {{ $mapData['latitude'] ?? 0 }};
            const centerLng = {{ $mapData['longitude'] ?? 0 }};
            const primaryRadius = {{ $mapData['primary_radius'] ?? 5 }};

            console.log('Checking all markers for outer radius...');
            clearOuterMarkerNeighborhoods();

            // Check current location marker
            @if (isset($user->currentLocation) &&
                    $user->currentLocation &&
                    $user->currentLocation->latitude &&
                    $user->currentLocation->longitude)
                const currentLat = {{ $user->currentLocation->latitude }};
                const currentLng = {{ $user->currentLocation->longitude }};

                if (!isMarkerWithinRadius(currentLat, currentLng, centerLat, centerLng, primaryRadius)) {
                    console.log('Current Location is outside radius');
                    loadNeighborhoodsForOuterMarker(currentLat, currentLng, 'current_location', 'Current Location');
                }
            @endif

            // Check user address marker
            @if (!empty($user->latitude) && !empty($user->longitude))
                const userLat = {{ $user->latitude }};
                const userLng = {{ $user->longitude }};

                if (!isMarkerWithinRadius(userLat, userLng, centerLat, centerLng, primaryRadius)) {
                    console.log('User Address is outside radius');
                    loadNeighborhoodsForOuterMarker(userLat, userLng, 'user_address', 'User Address');
                }
            @endif

            // Check document address marker
            @if (!empty($documentAddressCoordinates['latitude']) && !empty($documentAddressCoordinates['longitude']))
                const docLat = {{ $documentAddressCoordinates['latitude'] }};
                const docLng = {{ $documentAddressCoordinates['longitude'] }};

                if (!isMarkerWithinRadius(docLat, docLng, centerLat, centerLng, primaryRadius)) {
                    console.log('Document Address is outside radius');
                    loadNeighborhoodsForOuterMarker(docLat, docLng, 'document_address', 'Document Address');
                }
            @endif

            // Check search location (manual) marker
            @php
                $searchLocationLegend = $user->neighborhoodRequests && $user->neighborhoodRequests->autosearch == 0 ? $user->neighborhoodRequests : null;
            @endphp
            @if (isset($searchLocationLegend) &&
                    $searchLocationLegend &&
                    $searchLocationLegend->latitude &&
                    $searchLocationLegend->longitude)
                const searchLat = {{ $searchLocationLegend->latitude }};
                const searchLng = {{ $searchLocationLegend->longitude }};

                if (!isMarkerWithinRadius(searchLat, searchLng, centerLat, centerLng, primaryRadius)) {
                    console.log('Search Location is outside radius');
                    loadNeighborhoodsForOuterMarker(searchLat, searchLng, 'search_location', 'Search Location');
                }
            @endif
        }

        /**
         * Show notification to user
         */
        function showNotification(message, type = 'info') {
            const colors = {
                success: 'bg-green-100 text-green-800 border-green-300',
                error: 'bg-red-100 text-red-800 border-red-300',
                info: 'bg-blue-100 text-blue-800 border-blue-300',
                warning: 'bg-yellow-100 text-yellow-800 border-yellow-300'
            };

            const notification = document.createElement('div');
            notification.className =
                `fixed top-4 right-4 px-4 py-3 rounded-lg border-2 shadow-lg z-[9999] ${colors[type] || colors.info}`;
            notification.innerHTML = `
                <div class="flex items-center gap-2">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                    <span>${message}</span>
                </div>
            `;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.opacity = '0';
                notification.style.transition = 'opacity 0.3s';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        // Initialize on page load
        console.log(
            'Script loaded. User ID: {{ $user->id }}, Neighborhood ID: {{ $user->neighborhood_id ?? 'NULL' }}');

        // Document viewer state
        let documentViewerState = {
            currentSrc: '',
            currentTitle: '',
            zoomLevel: 1,
            rotation: 0,
            isPDF: false,
            pdfDocument: null,
            currentPage: 1,
            totalPages: 1,
            pdfPages: {},
            allDocuments: [],
            currentIndex: 0
        };

        /**
         * Check if document address matches any neighborhood
         */
        function checkDocumentAddressMatch() {
            const documentAddress = @json($user->address_text ?? '');

            if (!documentAddress || documentAddress === '— Not Available —') {
                console.log('No document address available to check');
                return;
            }

            console.log('Checking document address match for:', documentAddress);

            const matchStatusElement = document.querySelector('.flex.w-full.items-start:first-child .w-1\\/2:last-child');
            if (matchStatusElement) {
                matchStatusElement.innerHTML =
                    '<span class="text-gray-500"><i class="fas fa-spinner fa-spin"></i> Checking...</span>';
            }

            fetch("{{ route('admin.check.address.match') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        address: documentAddress,
                        user_id: {{ $user->id }},
                        neighborhood_id: {{ $user->neighborhood_id ?? 0 }}
                    })
                })
                .then(response => response.json())
                .then(data => {
                    console.log('Address match response:', data);

                    if (matchStatusElement) {
                        if (data.match) {
                            matchStatusElement.innerHTML =
                                '<span class="px-3 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-700">Matched</span>';

                            if (data.matched_neighborhoods && data.matched_neighborhoods.length > 0) {
                                showNotification(
                                    `Document address matches: ${data.matched_neighborhoods.map(n => n.name).join(', ')}`,
                                    'success');
                            }
                        } else {
                            matchStatusElement.innerHTML =
                                '<span class="px-3 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">Not Matched</span>';

                            if (data.potential_neighborhoods && data.potential_neighborhoods.length > 0) {
                                showNotification(`Nearby neighborhoods found: ${data.potential_neighborhoods.length}`,
                                    'info');
                            }
                        }
                    }
                })
                .catch(error => {
                    console.error('Error checking address match:', error);
                    if (matchStatusElement) {
                        matchStatusElement.innerHTML =
                            '<span class="px-3 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-700">Failed</span>';
                    }
                });
        }

        /**
         * Load circle neighborhoods (primary radius)
         */
        function loadCircleNeighborhoods() {
            console.log('Loading circle neighborhoods');

            fetch("{{ route('admin.circle.neighborhoods') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        user_id: {{ $user->id }},
                        latitude: {{ $user->latitude ?? 0 }},
                        longitude: {{ $user->longitude ?? 0 }},
                        radius: {{ $mapData['primary_radius'] ?? 5 }}
                    })
                })
                .then(response => response.json())
                .then(data => {
                    console.log('Circle neighborhoods:', data);

                    if (data.success && data.neighborhoods && data.neighborhoods.length > 0) {
                        displayCircleNeighborhoods(data.neighborhoods);
                        showNotification(`Found ${data.neighborhoods.length} neighborhoods within primary radius`,
                            'success');
                    } else {
                        console.log('No neighborhoods found within primary radius');
                        showNotification('No neighborhoods found within primary radius', 'info');
                    }
                })
                .catch(error => {
                    console.error('Error loading circle neighborhoods:', error);
                });
        }

        /**
         * Display circle neighborhoods on map
         */
        function displayCircleNeighborhoods(neighborhoods) {
            if (!map || !neighborhoods || neighborhoods.length === 0) return;

            const circleColor = '#FF8C00'; // Orange for nearby neighborhoods

            neighborhoods.forEach((neighborhood, index) => {
                if (!neighborhood.latitude || !neighborhood.longitude) return;

                const position = {
                    lat: parseFloat(neighborhood.latitude),
                    lng: parseFloat(neighborhood.longitude)
                };

                const circle = new google.maps.Circle({
                    strokeColor: circleColor,
                    strokeOpacity: 0.8,
                    strokeWeight: 3,
                    strokeDashArray: [5, 5],
                    fillColor: circleColor,
                    fillOpacity: 0.1,
                    map: map,
                    center: position,
                    radius: (neighborhood.primary_radius || 5) * 1000,
                    clickable: true,
                    zIndex: 700 + index
                });

                nearbyCircleMarkers.push(circle);

                const marker = new google.maps.Marker({
                    position: position,
                    map: map,
                    title: `${neighborhood.name} (Within Radius)`,
                    icon: {
                        path: google.maps.SymbolPath.CIRCLE,
                        scale: 8,
                        fillColor: circleColor,
                        fillOpacity: 1,
                        strokeColor: '#FFFFFF',
                        strokeWeight: 2
                    },
                    zIndex: 750 + index
                });

                nearbyCircleMarkers.push(marker);
            });
        }

        /**
         * Update document address marker
         */
        function updateDocumentAddressMarker(address) {
            if (!address || !map || typeof google === 'undefined') return;

            const geocoder = new google.maps.Geocoder();

            geocoder.geocode({
                address: address
            }, (results, status) => {
                if (status === 'OK' && results[0]) {
                    const location = results[0].geometry.location;

                    if (documentAddressMarker) {
                        documentAddressMarker.setMap(null);
                    }

                    documentAddressMarker = new google.maps.Marker({
                        position: location,
                        map: map,
                        title: 'Document Address',
                        draggable: true,
                        icon: {
                            url: "https://maps.google.com/mapfiles/ms/icons/purple-dot.png",
                            scaledSize: new google.maps.Size(42, 42)
                        },
                        animation: google.maps.Animation.DROP,
                        zIndex: 997
                    });

                    // Add drag event listener
                    documentAddressMarker.addListener('dragend', function(event) {
                        const newLat = event.latLng.lat();
                        const newLng = event.latLng.lng();
                        console.log('Document Address dragged to:', newLat, newLng);
                        showNotification(
                            `Document Address moved to: ${newLat.toFixed(6)}, ${newLng.toFixed(6)}`,
                            'info');
                    });

                    // Use the address as is - it's already cleaned
                    const docInfoWindow = new google.maps.InfoWindow({
                        content: `<div style="padding: 8px; max-width: 250px;"><strong>Document Address</strong><br>${address.replace(/\n/g, '<br>')}</div>`
                    });
                    documentAddressMarker.addListener('mouseover', () => docInfoWindow.open(map,
                        documentAddressMarker));
                    documentAddressMarker.addListener('mouseout', () => docInfoWindow.close());

                    // Removed map.panTo(location) to keep focus on neighborhood center
                    checkDocumentAddressMatch();
                } else {
                    console.warn('Document address geocoding failed:', status);
                }
            });
        }

        /**
         * Calculate Haversine distance between two coordinates
         */
        function calculateHaversineDistance(lat1, lon1, lat2, lon2) {
            const R = 6371;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                Math.sin(dLon / 2) * Math.sin(dLon / 2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            return R * c;
        }

        /**
         * Show map error
         */
        function showMapError(message) {
            const loadingOverlay = document.querySelector('.loading-overlay');
            if (loadingOverlay && loadingOverlay.style) {
                loadingOverlay.style.display = 'none';
            }
            const mapElement = document.getElementById('map');
            if (mapElement) {
                mapElement.innerHTML = `
                <div class="error-overlay">
                    <i class="fas fa-map-marked-alt text-5xl text-gray-400 mb-4"></i>
                    <h3 class="text-lg font-semibold text-gray-700 mb-2">Map Unavailable</h3>
                    <p class="text-gray-600 text-center">${message}</p>
                </div>
            `;
            }
        }

        /**
         * Initialize Google Maps
         */
        function initMap() {
            try {
                const lat = parseFloat("{{ $mapData['latitude'] ?? ($user->latitude ?? 0) }}") || 0;
                const lng = parseFloat("{{ $mapData['longitude'] ?? ($user->longitude ?? 0) }}") || 0;
                const primaryRadius = parseFloat("{{ $mapData['primary_radius'] ?? 5 }}") || 5;

                if (typeof google === 'undefined' || typeof google.maps === 'undefined') {
                    console.error('Google Maps API not loaded');
                    showMapError('Google Maps API not available. Please refresh the page.');
                    return;
                }

                if (!lat || !lng || lat === 0 || lng === 0) {
                    console.warn('Invalid coordinates:', lat, lng);
                    showMapError('Location coordinates not available for this user.');
                    return;
                }

                if (lat && lng && lat !== 0 && lng !== 0) {
                    const mapCenter = {
                        lat: lat,
                        lng: lng
                    };

                    try {
                        const mapElement = document.getElementById("map");
                        if (!mapElement) {
                            console.error('Map container element not found');
                            return;
                        }

                        map = new google.maps.Map(mapElement, {
                            center: mapCenter,
                            zoom: 14,
                            gestureHandling: 'greedy',
                            styles: [{
                                    featureType: "all",
                                    elementType: "labels.text.fill",
                                    stylers: [{
                                        color: "#7c8d9c"
                                    }]
                                },
                                {
                                    featureType: "poi",
                                    elementType: "labels",
                                    stylers: [{
                                        visibility: "off"
                                    }]
                                },
                                {
                                    featureType: "water",
                                    elementType: "geometry",
                                    stylers: [{
                                        color: "#e9e9e9"
                                    }]
                                }
                            ],
                            mapTypeControl: true,
                            streetViewControl: false,
                            fullscreenControl: false,
                            zoomControl: true,
                            rotateControl: true
                        });

                        const loadingOverlay = document.querySelector('.loading-overlay');
                        if (loadingOverlay) {
                            loadingOverlay.style.display = 'none';
                        }

                        let allMarkers = [];

                        @if (isset($mapData) && $mapData)
                            neighborhoodCircle = new google.maps.Circle({
                                strokeColor: "#2563eb",
                                strokeOpacity: 0.8,
                                strokeWeight: 2,
                                fillColor: "#2563eb",
                                fillOpacity: 0.15,
                                map: map,
                                center: mapCenter,
                                radius: primaryRadius * 1000,
                                clickable: true
                            });

                            neighborhoodMarker = new google.maps.Marker({
                                position: mapCenter,
                                map: map,
                                title: "Neighborhood Center: {{ $mapData['name'] ?? 'Unknown' }}",
                                draggable: true,
                                icon: {
                                    url: "https://maps.google.com/mapfiles/ms/icons/blue-dot.png",
                                    scaledSize: new google.maps.Size(45, 45)
                                },
                                animation: google.maps.Animation.DROP,
                                zIndex: 1000
                            });

                            // Add drag event listener
                            neighborhoodMarker.addListener('dragend', function(event) {
                                const newLat = event.latLng.lat();
                                const newLng = event.latLng.lng();
                                console.log('Neighborhood Center dragged to:', newLat, newLng);
                                showNotification(
                                    `Neighborhood Center moved to: ${newLat.toFixed(6)}, ${newLng.toFixed(6)}`,
                                    'info');
                            });

                            const neighborhoodInfoWindow = new google.maps.InfoWindow({
                                content: `<div style="padding: 8px;"><strong>{{ $mapData['name'] ?? 'Unknown' }}</strong><br>Neighborhood Center<br><small>Radius: {{ $mapData['primary_radius'] ?? 5 }} km</small></div>`
                            });
                            neighborhoodMarker.addListener('mouseover', () => neighborhoodInfoWindow.open(map,
                                neighborhoodMarker));
                            neighborhoodMarker.addListener('mouseout', () => neighborhoodInfoWindow.close());

                            allMarkers.push(neighborhoodMarker);
                        @endif

                        @php
                            $userFullAddress = [];
                            if ($user->address) {
                                $userFullAddress[] = $user->address;
                            }
                            if ($user->city && $user->city->name) {
                                $userFullAddress[] = $user->city->name;
                            }
                            if ($user->state && $user->state->name) {
                                $userFullAddress[] = $user->state->name;
                            }
                            if ($user->country && $user->country->name) {
                                $userFullAddress[] = $user->country->name;
                            }
                            if ($user->pincode) {
                                $userFullAddress[] = $user->pincode;
                            }
                            $userAddressString = !empty($userFullAddress) ? implode(', ', $userFullAddress) : 'Address not available';
                        @endphp

                        const userAddressMarker = new google.maps.Marker({
                            position: {
                                lat: mapCenter.lat + 0.0001,
                                lng: mapCenter.lng + 0.0001
                            },
                            map: map,
                            title: "User Address",
                            icon: {
                                url: "https://maps.google.com/mapfiles/ms/icons/green-dot.png",
                                scaledSize: new google.maps.Size(40, 40)
                            },
                            draggable: true,
                            optimized: false,
                            zIndex: 1001
                        });

                        userAddressMarker.addListener('drag', function(event) {
                            console.log('Dragging User Address...');
                        });

                        userAddressMarker.addListener('dragend', function(event) {
                            const newLat = event.latLng.lat();
                            const newLng = event.latLng.lng();
                            console.log('User Address dragged to:', newLat, newLng);
                            showNotification(`User Address moved to: ${newLat.toFixed(6)}, ${newLng.toFixed(6)}`,
                                'info');
                        });

                        const userAddressInfoWindow = new google.maps.InfoWindow({
                            content: `<div style="padding: 8px; max-width: 250px;"><strong>User Address</strong><br>{{ addslashes($userAddressString) }}</div>`
                        });
                        userAddressMarker.addListener('mouseover', () => userAddressInfoWindow.open(map,
                            userAddressMarker));
                        userAddressMarker.addListener('mouseout', () => userAddressInfoWindow.close());

                        allMarkers.push(userAddressMarker);

                        @if (isset($user->currentLocation) &&
                                $user->currentLocation &&
                                !empty($user->currentLocation->latitude) &&
                                !empty($user->currentLocation->longitude))
                            const currentLat = parseFloat("{{ $user->currentLocation->latitude }}");
                            const currentLng = parseFloat("{{ $user->currentLocation->longitude }}");

                            if (currentLat && currentLng && currentLat !== 0 && currentLng !== 0) {
                                const currentLocation = {
                                    lat: currentLat,
                                    lng: currentLng
                                };

                                currentLocationMarker = new google.maps.Marker({
                                    position: {
                                        lat: currentLocation.lat + 0.0002,
                                        lng: currentLocation.lng - 0.0001
                                    },
                                    map: map,
                                    title: "Current Location: {{ addslashes($user->currentLocation->address ?? 'Current Location') }}",
                                    icon: {
                                        url: "https://maps.google.com/mapfiles/ms/icons/red-dot.png",
                                        scaledSize: new google.maps.Size(42, 42)
                                    },
                                    animation: google.maps.Animation.DROP,
                                    draggable: true,
                                    optimized: false,
                                    zIndex: 1003
                                });

                                currentLocationMarker.addListener('drag', function(event) {
                                    console.log('Dragging Current Location...');
                                });

                                currentLocationMarker.addListener('dragend', function(event) {
                                    const newLat = event.latLng.lat();
                                    const newLng = event.latLng.lng();
                                    console.log('Current Location dragged to:', newLat, newLng);
                                    showNotification(
                                        `Current Location moved to: ${newLat.toFixed(6)}, ${newLng.toFixed(6)}`,
                                        'info');
                                });

                                const currentInfoWindow = new google.maps.InfoWindow({
                                    content: `<div style="padding: 8px;"><strong>Current Location</strong><br>{{ addslashes($user->currentLocation->address ?? 'Current Location') }}</div>`
                                });
                                currentLocationMarker.addListener('mouseover', () => currentInfoWindow.open(map,
                                    currentLocationMarker));
                                currentLocationMarker.addListener('mouseout', () => currentInfoWindow.close());

                                allMarkers.push(currentLocationMarker);

                                @if (isset($mapData) && $mapData)
                                    if (typeof google.maps.geometry !== 'undefined') {
                                        const neighborhoodCenter = new google.maps.LatLng(lat, lng);
                                        const distance = google.maps.geometry.spherical.computeDistanceBetween(
                                            new google.maps.LatLng(currentLocation.lat, currentLocation.lng),
                                            neighborhoodCenter
                                        );

                                        const distanceInKm = (distance / 1000).toFixed(2);
                                        const isWithinRadius = parseFloat(distanceInKm) <= primaryRadius;

                                        const distanceElement = document.getElementById('distance-info');
                                        const statusElement = document.getElementById('location-status');

                                        if (distanceElement && statusElement) {
                                            distanceElement.innerHTML = `
                                <i class="fas fa-ruler-combined mr-1"></i>
                                Distance from neighborhood center: <span class="font-semibold">${distanceInKm} km</span>
                            `;

                                            if (isWithinRadius) {
                                                statusElement.className = 'location-status status-within';
                                                statusElement.innerHTML =
                                                    '<i class="fas fa-check-circle"></i> Within Radius';
                                            } else {
                                                statusElement.className = 'location-status status-outside';
                                                statusElement.innerHTML =
                                                    '<i class="fas fa-exclamation-circle"></i> Outside Radius';
                                            }
                                        }
                                    }
                                @endif
                            }
                        @endif

                        @php
                            // Get search location from UserNeighborhoodRequest where autosearch = 0
                            $searchLocation = $user->neighborhoodRequests ? ($user->neighborhoodRequests->autosearch == 0 ? $user->neighborhoodRequests : null) : null;
                        @endphp

                        @if (isset($searchLocation) && $searchLocation && $searchLocation->latitude && $searchLocation->longitude)
                            const searchLat = parseFloat("{{ $searchLocation->latitude }}");
                            const searchLng = parseFloat("{{ $searchLocation->longitude }}");

                            if (searchLat && searchLng && searchLat !== 0 && searchLng !== 0) {
                                const searchLocationPos = {
                                    lat: searchLat,
                                    lng: searchLng
                                };

                                const searchLocationMarker = new google.maps.Marker({
                                    position: {
                                        lat: searchLocationPos.lat - 0.0001,
                                        lng: searchLocationPos.lng + 0.0002
                                    },
                                    map: map,
                                    title: "Search Location: {{ addslashes($searchLocation->area ?? ($searchLocation->address ?? 'Search Location')) }}",
                                    icon: {
                                        url: "https://maps.google.com/mapfiles/ms/icons/yellow-dot.png",
                                        scaledSize: new google.maps.Size(42, 42)
                                    },
                                    animation: google.maps.Animation.DROP,
                                    draggable: true,
                                    zIndex: 1004
                                });

                                const searchInfoWindow = new google.maps.InfoWindow({
                                    content: `<div style="padding: 8px;"><strong>Search Location (Manual)</strong><br>{{ addslashes($searchLocation->area ?? ($searchLocation->address ?? 'Search Location')) }}</div>`
                                });
                                searchLocationMarker.addListener('mouseover', () => searchInfoWindow.open(map,
                                    searchLocationMarker));
                                searchLocationMarker.addListener('mouseout', () => searchInfoWindow.close());
                                searchLocationMarker.addListener('dragend', (event) => {
                                    const newPos = event.latLng;
                                    console.log('Search Location Marker dragged to:', newPos.lat(), newPos.lng());
                                    showNotification(
                                        `Search Location moved to: ${newPos.lat().toFixed(6)}, ${newPos.lng().toFixed(6)}`
                                    );
                                });

                                allMarkers.push(searchLocationMarker);
                            }
                        @endif

                        @if (isset($user->address_text) && $user->address_text)
                            updateDocumentAddressMarker(@json($user->address_text));
                        @endif

                        fitMapToMarkers(allMarkers);

                        addMapControls();

                        // Automatically check for outer markers and load neighborhoods
                        setTimeout(() => {
                            console.log('Auto-checking outer markers on map load...');
                            checkAllMarkersForOuterRadius();
                        }, 1000);

                    } catch (error) {
                        console.error('Error initializing map:', error);
                        showMapError('Error loading map: ' + error.message);
                    }
                } else {
                    showMapError('Location coordinates are not available for this user.');
                }
            } catch (error) {
                console.error('Error initializing map:', error);
                showMapError('Failed to initialize map: ' + error.message);
            }
        }

        /**
         * Load nearby neighborhoods for edit form
         */
        function loadNearbyNeighborhoodsForEdit(neighborhoodId) {
            if (!neighborhoodId) return;

            const container = document.getElementById('nearby-neighborhoods-edit-list');
            if (container) {
                container.innerHTML =
                    '<p class="text-gray-500 text-center"><i class="fas fa-spinner fa-spin mr-2"></i>Loading nearby neighborhoods...</p>';
            }

            fetch("{{ route('admin.neighbouhood_ajax') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        n_id: neighborhoodId,
                        user_id: {{ $user->id }}
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (!container) return;

                    if (data.nearby && data.nearby.length > 0) {
                        let html =
                            '<p class="text-gray-600 mb-2">Nearby neighborhoods that will be assigned:</p><ul class="space-y-1">';
                        data.nearby.forEach(item => {
                            html += `<li class="flex items-center py-1">
                        <i class="fas fa-map-marker-alt text-primary mr-2"></i>
                        ${item.default_nearby?.name || 'Unknown'}
                    </li>`;
                        });
                        html += '</ul>';
                        container.innerHTML = html;
                    } else {
                        container.innerHTML =
                            '<p class="text-gray-500 italic">No nearby neighborhoods found for this area</p>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    if (container) {
                        container.innerHTML = '<p class="text-red-500 italic">Error loading nearby neighborhoods</p>';
                    }
                });
        }

        // ============ NEW FUNCTIONS FOR DUAL NEARBY LOADING ============

        /**
         * Toggle between loading and clearing nearby neighborhoods
         */
        function toggleNearbyNeighborhoods(neighborhoodId) {
            const btn = document.getElementById('loadNearbyNeighborhoodsBtn');
            const btnText = document.getElementById('nearbyBtnText');
            const icon = btn.querySelector('i');
            const currentState = btn.getAttribute('data-state');

            if (currentState === 'loaded') {
                clearAllNearbyMarkers();

                btn.setAttribute('data-state', 'load');
                btnText.textContent = 'Load Nearby';
                icon.className = 'fas fa-map-marked-alt mr-2';

                showNotification('Nearby neighborhoods cleared from map', 'info');
            } else {
                loadAllNearbyNeighborhoods(neighborhoodId);
            }
        }

        /**
         * Load neighborhoods near requested neighborhood AND document address
         */
        function loadAllNearbyNeighborhoods(neighborhoodId) {
            console.log('loadAllNearbyNeighborhoods called with ID:', neighborhoodId);

            if (!neighborhoodId) {
                console.error('Neighborhood ID not available');
                showNotification('Neighborhood ID not available', 'error');
                return;
            }

            loadCircleNeighborhoods();

            @if (isset($user->address_text) && $user->address_text)
                updateDocumentAddressMarker(@json($user->address_text));
            @endif

            const documentAddress = @json($user->address_text ?? '');

            window.combinedNearbyLists = {
                requested: [],
                document: []
            };

            showLoadingState(true);
            clearAllNearbyMarkers();

            // Load neighborhoods near requested neighborhood
            loadRequestedNeighborhoodNearby(neighborhoodId);

            // If document address exists and is valid, load neighborhoods near it
            if (documentAddress && documentAddress !== '— Not Available —') {
                console.log('Document address found:', documentAddress);

                // Add document address marker first
                geocodeAddress(documentAddress)
                    .then(documentCoords => {
                        if (documentCoords) {
                            console.log('Document address coordinates:', documentCoords);
                            addDocumentAddressMarker(documentCoords);

                            // Load neighborhoods near document address
                            loadDocumentNearbyNeighborhoods(documentCoords, neighborhoodId);
                        } else {
                            console.warn('Could not geocode document address');
                            checkButtonState();
                        }
                    })
                    .catch(error => {
                        console.error('Error geocoding document address:', error);
                        checkButtonState();
                    });
            } else {
                console.log('No document address available');
                checkButtonState();
            }
        }

        /**
         * Geocode address to get coordinates
         */
        function geocodeAddress(address) {
            return new Promise((resolve, reject) => {
                if (!address || typeof google === 'undefined' || !map) {
                    reject('Google Maps not available');
                    return;
                }

                const geocoder = new google.maps.Geocoder();

                geocoder.geocode({
                    address: address
                }, (results, status) => {
                    if (status === 'OK' && results[0]) {
                        const location = results[0].geometry.location;
                        resolve({
                            lat: location.lat(),
                            lng: location.lng(),
                            formatted_address: results[0].formatted_address
                        });
                    } else {
                        console.warn('Geocoding failed:', status);
                        reject(`Geocoding failed: ${status}`);
                    }
                });
            });
        }

        /**
         * Add document address marker to map
         */
        function addDocumentAddressMarker(coordinates) {
            if (!map) return;

            const documentLocation = new google.maps.LatLng(coordinates.lat, coordinates.lng);

            if (documentAddressMarker) {
                documentAddressMarker.setMap(null);
            }

            // Create a more visible marker for the document address
            documentAddressMarker = new google.maps.Marker({
                position: documentLocation,
                map: map,
                title: 'Document Address Location',
                draggable: true,
                icon: {
                    url: "https://maps.google.com/mapfiles/ms/icons/purple-dot.png",
                    scaledSize: new google.maps.Size(50, 50)
                },
                animation: google.maps.Animation.DROP,
                zIndex: 1002
            });

            // Add drag event listener
            documentAddressMarker.addListener('dragend', function(event) {
                const newLat = event.latLng.lat();
                const newLng = event.latLng.lng();
                console.log('Document Address dragged to:', newLat, newLng);
                showNotification(`Document Address moved to: ${newLat.toFixed(6)}, ${newLng.toFixed(6)}`, 'info');
            });

            // Add a pulsing effect to make it more noticeable
            let pulseCount = 0;
            const pulseInterval = setInterval(() => {
                if (pulseCount >= 6) {
                    clearInterval(pulseInterval);
                    return;
                }

                if (documentAddressMarker) {
                    documentAddressMarker.setAnimation(pulseCount % 2 === 0 ?
                        google.maps.Animation.BOUNCE : null);
                }
                pulseCount++;
            }, 500);

            const docInfoWindow = new google.maps.InfoWindow({
                content: `
            <div class="p-3">
                <h4 class="font-bold text-purple-700">Document Address</h4>
                <p class="text-sm">${escapeHtml(coordinates.formatted_address || 'Document Address')}</p>
                <p class="text-xs text-gray-600 mt-1">Source: Document/ID Proof</p>
                <p class="text-xs text-purple-600 mt-1">📍 This is the location from your document</p>
            </div>
        `
            });

            documentAddressMarker.addListener('click', () => {
                closeAllNearbyInfoWindows();
                docInfoWindow.open(map, documentAddressMarker);
            });

            // Auto-open info window for document address
            setTimeout(() => {
                if (documentAddressMarker) {
                    docInfoWindow.open(map, documentAddressMarker);
                }
            }, 1000);


        }

        /**
         * Load neighborhoods near requested neighborhood
         */
        function loadRequestedNeighborhoodNearby(neighborhoodId) {
            console.log('Loading neighborhoods near requested neighborhood:', neighborhoodId);

            fetch("{{ route('admin.neighbouhood_ajax') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        n_id: neighborhoodId,
                        user_id: {{ $user->id }}
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.nearby && data.nearby.length > 0) {
                        console.log('Found', data.nearby.length, 'neighborhoods near requested area');
                        window.combinedNearbyLists.requested = data.nearby;
                        displayNearbyNeighborhoodsWithSource(data.nearby, 'requested');
                    }
                    updateCombinedNearbyList();
                    checkButtonState();
                })
                .catch(error => {
                    console.error('Error loading requested neighborhood nearby:', error);
                    checkButtonState();
                });
        }

        /**
         * Load neighborhoods near document address
         */
        function loadDocumentNearbyNeighborhoods(coordinates, excludeNeighborhoodId) {
            console.log('Loading neighborhoods near document address:', coordinates);

            // For now, just show the document address marker without loading nearby neighborhoods
            // since the backend doesn't support coordinate-based nearby search
            console.log('Document address marker added. Nearby search from coordinates not yet implemented.');
            window.combinedNearbyLists.document = [];
            updateCombinedNearbyList();
            checkButtonState();
        }

        /**
         * Display nearby neighborhoods with source indicator and member counts
         */
        function displayNearbyNeighborhoodsWithSource(nearbyNeighborhoods, source = 'requested') {
            if (!map || !nearbyNeighborhoods || nearbyNeighborhoods.length === 0) return;

            const bounds = new google.maps.LatLngBounds();
            let hasValidCoordinates = false;

            // Show the appropriate legend items
            if (source === 'requested') {
                document.getElementById('nearbyRequestedLegend').style.display = 'flex';
            } else {
                document.getElementById('nearbyDocumentLegend').style.display = 'flex';
            }

            nearbyNeighborhoods.forEach((item, index) => {
                // Get the neighborhood object and its details
                let neighborhood = item;
                let neighborhoodName = 'Unknown Neighborhood';
                let memberCount = 0;
                let verifiedCount = 0;

                if (source === 'requested') {
                    // Handle requested neighborhood data structure
                    if (item.default_nearby) {
                        neighborhood = item.default_nearby;
                        neighborhoodName = neighborhood.name || 'Unknown';
                        memberCount = item.nearby_member_count || 0;
                        verifiedCount = item.nearby_verified_users_count || 0;
                    } else if (item.neighborhood) {
                        neighborhood = item.neighborhood;
                        neighborhoodName = neighborhood.name || 'Unknown';
                        memberCount = item.member_count || 0;
                        verifiedCount = item.verified_count || 0;
                    } else {
                        neighborhoodName = item.name || 'Unknown';
                        memberCount = item.member_count || 0;
                        verifiedCount = item.verified_count || 0;
                    }
                } else {
                    // Document address neighborhoods - direct structure
                    neighborhoodName = item.name || 'Unknown Neighborhood';
                    memberCount = item.member_count || 0;
                    verifiedCount = item.verified_count || 0;
                }

                // Get coordinates
                let lat = null,
                    lng = null;
                if (neighborhood.latitude && neighborhood.longitude) {
                    lat = parseFloat(neighborhood.latitude);
                    lng = parseFloat(neighborhood.longitude);
                } else if (item.latitude && item.longitude) {
                    lat = parseFloat(item.latitude);
                    lng = parseFloat(item.longitude);
                }

                if (!lat || !lng || isNaN(lat) || isNaN(lng)) {
                    console.log('Skipping neighborhood without valid coordinates:', neighborhoodName);
                    return;
                }

                hasValidCoordinates = true;
                const position = {
                    lat: lat,
                    lng: lng
                };
                bounds.extend(position);

                // Get radius
                let radius = 5;
                if (neighborhood.primary_radius) {
                    radius = parseFloat(neighborhood.primary_radius);
                } else if (item.primary_radius) {
                    radius = parseFloat(item.primary_radius);
                }

                // Different colors for requested vs document
                const circleColor = source === 'requested' ? '#FF8C00' : '#8B5CF6';
                const radiusInMeters = radius * 1000;

                // Create circle
                const circle = new google.maps.Circle({
                    strokeColor: circleColor,
                    strokeOpacity: 0.7,
                    strokeWeight: source === 'document' ? 3 : 2.5,
                    strokeDashArray: source === 'document' ? [3, 3] : null,
                    fillColor: circleColor,
                    fillOpacity: 0.15,
                    map: map,
                    center: position,
                    radius: radiusInMeters,
                    clickable: true,
                    zIndex: source === 'document' ? 750 + index : 800 + index
                });

                nearbyCircleMarkers.push(circle);

                // Create marker with appropriate icon and label
                let markerIcon;
                let markerLabel = null;

                if (source === 'document') {
                    markerIcon = {
                        path: google.maps.SymbolPath.CIRCLE,
                        scale: 11,
                        fillColor: '#8B5CF6',
                        fillOpacity: 1,
                        strokeColor: '#FFFFFF',
                        strokeWeight: 2,
                        labelOrigin: new google.maps.Point(0, -10)
                    };
                    markerLabel = {
                        text: memberCount.toString(),
                        color: '#FFFFFF',
                        fontSize: '11px',
                        fontWeight: 'bold'
                    };
                } else {
                    markerIcon = {
                        path: google.maps.SymbolPath.CIRCLE,
                        scale: 10,
                        fillColor: '#FF8C00',
                        fillOpacity: 1,
                        strokeColor: '#FFFFFF',
                        strokeWeight: 2,
                        labelOrigin: new google.maps.Point(0, -10)
                    };
                    markerLabel = {
                        text: memberCount.toString(),
                        color: '#FFFFFF',
                        fontSize: '11px',
                        fontWeight: 'bold'
                    };
                }

                const marker = new google.maps.Marker({
                    position: position,
                    map: map,
                    title: `${neighborhoodName} (${memberCount} members)`,
                    icon: markerIcon,
                    label: markerLabel,
                    zIndex: source === 'document' ? 780 + index : 850 + index
                });

                nearbyCircleMarkers.push(marker);

                // Get address from item if available
                const neighborhoodAddress = item.address || neighborhood.address || 'Address not available';

                // Create enhanced info window content with member count and address
                const infoContent = createEnhancedNearbyInfoWindowContent(
                    neighborhood,
                    item,
                    source,
                    memberCount,
                    verifiedCount,
                    neighborhoodAddress
                );

                const infoWindow = new google.maps.InfoWindow({
                    content: infoContent,
                    maxWidth: 350
                });

                nearbyInfoWindows.push(infoWindow);

                // Add click listeners
                marker.addListener('click', () => {
                    closeAllNearbyInfoWindows();
                    infoWindow.open(map, marker);
                });

                circle.addListener('click', () => {
                    closeAllNearbyInfoWindows();
                    infoWindow.open(map, marker);
                });
            });

            if (hasValidCoordinates && nearbyCircleMarkers.length > 0) {
                try {
                    map.fitBounds(bounds);
                    setTimeout(() => {
                        if (map.getZoom() > 14) map.setZoom(14);
                    }, 300);
                } catch (e) {
                    console.error('Error fitting bounds:', e);
                }
            }
        }
        /**
         * Get color for document-based neighborhoods
         */
        function getDocumentColor(index) {
            const colors = ['#8B5CF6', '#10B981', '#F59E0B'];
            return colors[index % colors.length];
        }

        /**
         * Create enhanced info window content with member count and address
         */
        function createEnhancedNearbyInfoWindowContent(neighborhood, item, source, memberCount, verifiedCount, address) {
            const radius = neighborhood.primary_radius || item.primary_radius || 5;
            const distance = item.distance ? parseFloat(item.distance).toFixed(2) : null;
            const neighborhoodName = neighborhood.name || item.name || 'Unknown';

            // Get the correct source label
            const sourceLabel = source === 'document' ? 'Document Address Area' : 'Near Requested Neighborhood';
            const sourceColor = source === 'document' ? '#8B5CF6' : '#FF8C00';
            const sourceIcon = source === 'document' ? '📄' : '📍';

            const distanceHtml = distance ? `
        <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #e2e8f0;">
            <div style="display: flex; align-items: center; margin-bottom: 4px;">
                <i class="fas fa-route" style="color: #718096; width: 18px; margin-right: 8px;"></i>
                <span style="color: #4a5568; font-size: 13px;">
                    <strong>Distance:</strong> ${distance} km from center
                </span>
            </div>
        </div>
    ` : '';

            return `
        <div style="padding: 16px; max-width: 320px;">
            <!-- Header with source indicator -->
            <div style="display: flex; align-items: center; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 2px solid ${sourceColor};">
                <span style="font-size: 20px; margin-right: 8px;">${sourceIcon}</span>
                <div>
                    <h4 style="font-weight: 700; color: #1a202c; font-size: 16px; margin: 0;">
                        ${escapeHtml(neighborhoodName)}
                    </h4>
                    <span style="color: ${sourceColor}; font-size: 11px; font-weight: 600;">
                        ${sourceLabel}
                    </span>
                </div>
            </div>

            <!-- Member Statistics -->
            <div style="background: #f7fafc; border-radius: 8px; padding: 12px; margin-bottom: 12px;">
                <div style="display: flex; align-items: center; margin-bottom: 8px;">
                    <i class="fas fa-users" style="color: #4a5568; width: 18px; margin-right: 8px;"></i>
                    <div>
                        <span style="font-size: 13px; color: #4a5568;">Total Members</span>
                        <div style="font-weight: 700; color: #2d3748; font-size: 18px;">${memberCount}</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center;">
                    <i class="fas fa-check-circle" style="color: #48bb78; width: 18px; margin-right: 8px;"></i>
                    <div>
                        <span style="font-size: 13px; color: #4a5568;">Verified Members</span>
                        <div style="font-weight: 600; color: #2d3748; font-size: 16px;">${verifiedCount}</div>
                    </div>
                </div>
            </div>

            <!-- Area and Radius Info -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px;">
                <div style="background: #edf2f7; border-radius: 6px; padding: 6px;">
                    <span style="font-size: 11px; color: #718096;">Area</span>
                    <div style="font-weight: 600; color: #2d3748; font-size: 13px;">
                        ${escapeHtml(neighborhood.area || item.area || 'N/A')}
                    </div>
                </div>
                <div style="background: #edf2f7; border-radius: 6px; padding: 6px;">
                    <span style="font-size: 11px; color: #718096;">Radius</span>
                    <div style="font-weight: 600; color: #2d3748; font-size: 13px;">${radius} km</div>
                </div>
            </div>

            ${distanceHtml}

            <!-- Action Buttons -->
            <div style="display: flex; gap: 8px; margin-top: 12px;">
                <button onclick="zoomToNearbyNeighborhood(${neighborhood.latitude || item.latitude}, ${neighborhood.longitude || item.longitude}, ${radius})"
                        style="flex: 1; background: ${sourceColor}; color: white; border: none; padding: 8px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-search" style="margin-right: 4px;"></i> Zoom to Area
                </button>
            </div>
        </div>
    `;
        }
        /**
         * Create info window content with source indicator
         */
        function createNearbyInfoWindowContent(neighborhood, item, source = 'requested') {
            // Get member count from multiple possible sources
            let memberCount = 0;
            let verifiedCount = 0;

            if (item.nearby_member_count !== undefined) {
                memberCount = item.nearby_member_count;
            } else if (neighborhood.member_count !== undefined) {
                memberCount = neighborhood.member_count;
            } else if (item.member_count !== undefined) {
                memberCount = item.member_count;
            }

            if (item.nearby_verified_users_count !== undefined) {
                verifiedCount = item.nearby_verified_users_count;
            } else if (neighborhood.verified_count !== undefined) {
                verifiedCount = neighborhood.verified_count;
            } else if (item.verified_count !== undefined) {
                verifiedCount = item.verified_count;
            }

            const radius = neighborhood.primary_radius || 5;
            const distance = neighborhood.distance ? neighborhood.distance.toFixed(2) : null;

            // Get the correct source label
            const sourceLabel = source === 'document' ? 'Document Address' : 'Requested Neighborhood';

            const distanceHtml = distance ? `
        <div class="flex items-center text-sm text-gray-600 mb-1">
            <i class="fas fa-route mr-2" style="width: 16px;"></i>
            Distance: ${distance} km
        </div>
    ` : '';

            return `
        <div class="p-3" style="min-width: 200px;">
            <div class="flex items-center mb-2">
                <i class="fas fa-map-marker-alt" style="color: ${source === 'document' ? '#8B5CF6' : '#FF8C00'}; margin-right: 8px;"></i>
                <h4 class="font-bold text-gray-800" style="font-size: 16px;">
                    ${escapeHtml(neighborhood.name || 'Unknown')}
                </h4>
            </div>

            <div class="text-xs text-${source === 'document' ? 'purple' : 'blue'}-600 font-semibold mb-2">
                📍 From ${sourceLabel}
            </div>

            ${neighborhood.area ? `
                                                                        <div class="flex items-center text-sm text-gray-600 mb-1">
                                                                            <i class="fas fa-location-dot mr-2" style="width: 16px;"></i>
                                                                            ${escapeHtml(neighborhood.area)}
                                                                        </div>
                                                                    ` : ''}

            <div class="flex items-center text-sm text-gray-600 mb-1">
                <i class="fas fa-expand-arrows-alt mr-2" style="width: 16px;"></i>
                Radius: ${radius} km
            </div>

            ${distanceHtml}

            <div class="flex items-center text-sm text-gray-600 mb-2">
                <i class="fas fa-users mr-2" style="width: 16px;"></i>
                Members: ${memberCount} ${verifiedCount ? `(${verifiedCount} verified)` : ''}
            </div>

            <div class="mt-2 pt-2 border-t border-gray-200 flex justify-end">
                <button
                    onclick="zoomToNearbyNeighborhood(${neighborhood.latitude}, ${neighborhood.longitude}, ${radius})"
                    class="text-xs ${source === 'document' ? 'bg-purple-100 text-purple-700 hover:bg-purple-200' : 'bg-blue-100 text-blue-700 hover:bg-blue-200'} px-2 py-1 rounded transition-colors"
                >
                    <i class="fas fa-search mr-1"></i>Zoom
                </button>
            </div>
        </div>
    `;
        }

        /**
         * Update the combined nearby list with member counts and addresses
         */
        function updateCombinedNearbyList() {
            const container = document.getElementById('nearby-neighborhoods-list');
            if (!container) return;

            if (!window.combinedNearbyLists) {
                window.combinedNearbyLists = {
                    requested: [],
                    document: []
                };
            }

            let html = '<div class="space-y-4">';
            let hasAny = false;

            // Display Document Address neighborhoods
            if (window.combinedNearbyLists.document && window.combinedNearbyLists.document.length > 0) {
                hasAny = true;
                html += `
            <div class="bg-purple-50 rounded-lg p-4 border border-purple-200">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="font-semibold text-purple-700 flex items-center">
                        <span class="text-lg mr-2">📄</span>
                        Near Document Address (${window.combinedNearbyLists.document.length})
                    </h4>
                    <span class="text-xs text-purple-600 bg-purple-100 px-2 py-1 rounded-full">
                        <i class="fas fa-users mr-1"></i> ${window.combinedNearbyLists.document.reduce((sum, item) => sum + (item.member_count || 0), 0)} total members
                    </span>
                </div>
                <div class="space-y-3 max-h-80 overflow-y-auto">
        `;

                window.combinedNearbyLists.document.forEach((item, index) => {
                    const color = getDocumentColor(index);
                    const distance = item.distance ? parseFloat(item.distance).toFixed(2) : '';
                    const memberCount = item.member_count || 0;
                    const verifiedCount = item.verified_count || 0;
                    const neighborhoodName = item.name || 'Unknown Neighborhood';
                    const address = item.address || 'Address not available';

                    html += `
                <div class="bg-white rounded-lg border border-purple-200 hover:border-purple-400 transition-all overflow-hidden">
                    <div class="p-3">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center">
                                    <div style="width: 12px; height: 12px; background-color: ${color}; border-radius: 50%; margin-right: 8px;"></div>
                                    <h5 class="font-semibold text-gray-800">${escapeHtml(neighborhoodName)}</h5>
                                </div>

                                <!-- Member Stats -->
                                <div class="mt-2 grid grid-cols-2 gap-2">
                                    <div class="bg-purple-50 rounded p-2">
                                        <span class="text-xs text-purple-600 block">Total Members</span>
                                        <span class="font-bold text-purple-700">${memberCount}</span>
                                    </div>
                                    <div class="bg-green-50 rounded p-2">
                                        <span class="text-xs text-green-600 block">Verified</span>
                                        <span class="font-bold text-green-700">${verifiedCount}</span>
                                    </div>
                                </div>

                                <!-- Address -->
                                <div class="mt-2 text-xs text-gray-600">
                                    <i class="fas fa-map-pin mr-1 text-gray-400"></i>
                                    ${escapeHtml(address.substring(0, 80))}${address.length > 80 ? '...' : ''}
                                </div>

                                <!-- Distance and Radius -->
                                <div class="mt-2 flex items-center text-xs text-gray-500">
                                    ${distance ? `<span class="mr-3"><i class="fas fa-route mr-1"></i>${distance} km</span>` : ''}
                                    <span><i class="fas fa-expand-arrows-alt mr-1"></i>${item.primary_radius || 5} km radius</span>
                                </div>
                            </div>

                            <button onclick="zoomToNearbyNeighborhood(${item.latitude}, ${item.longitude}, ${item.primary_radius || 5})"
                                    class="ml-2 text-purple-600 hover:text-purple-800 p-2 hover:bg-purple-100 rounded-lg transition-colors">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
                });

                html += '</div></div>';
            }

            // Display Requested Neighborhood nearby areas (REMOVED - only show on map)
            if (window.combinedNearbyLists.requested && window.combinedNearbyLists.requested.length > 0) {
                hasAny = true;
            }

            if (!hasAny) {
                html =
                    '<p class="text-gray-500 italic text-center py-4">No nearby neighborhoods found for either location</p>';
            }

            html += '</div>';
            container.innerHTML = html;
        }

        /**
         * Show neighborhood details (you can implement this based on your needs)
         */
        function showNeighborhoodDetails(neighborhoodId) {
            if (!neighborhoodId) return;

            // You can redirect to neighborhood details page or show a modal
            // Example: window.location.href = `/admin/neighborhood/${neighborhoodId}`;
            console.log('Show details for neighborhood:', neighborhoodId);
            showNotification('Neighborhood details feature coming soon', 'info');
        }

        /**
         * Check button state
         */
        function checkButtonState() {
            const btn = document.getElementById('loadNearbyNeighborhoodsBtn');
            const btnText = document.getElementById('nearbyBtnText');
            const icon = btn?.querySelector('i');
            const loadingEl = document.getElementById('nearby-loading');

            if (loadingEl) loadingEl.classList.add('hidden');

            const hasAny = window.combinedNearbyLists &&
                (window.combinedNearbyLists.document?.length > 0 ||
                    window.combinedNearbyLists.requested?.length > 0);

            if (btn) {
                btn.disabled = false;
                if (hasAny) {
                    btn.setAttribute('data-state', 'loaded');
                    if (btnText) btnText.textContent = 'Clear Nearby';
                    if (icon) icon.className = 'fas fa-trash-alt mr-2';
                } else {
                    btn.setAttribute('data-state', 'load');
                    if (btnText) btnText.textContent = 'Load Nearby';
                    if (icon) icon.className = 'fas fa-map-marked-alt mr-2';
                }
            }
        }

        /**
         * Show/hide loading state
         */
        function showLoadingState(show) {
            const loadingEl = document.getElementById('nearby-loading');
            const btn = document.getElementById('loadNearbyNeighborhoodsBtn');
            const btnText = document.getElementById('nearbyBtnText');
            const icon = btn?.querySelector('i');

            if (loadingEl) {
                if (show) {
                    loadingEl.classList.remove('hidden');
                } else {
                    loadingEl.classList.add('hidden');
                }
            }

            if (btn && show) {
                btn.disabled = true;
                btn.setAttribute('data-state', 'loading');
                if (btnText) btnText.textContent = 'Loading...';
                if (icon) icon.className = 'fas fa-spinner fa-spin mr-2';
            }
        }

        /**
         * Clear all nearby markers
         */
        function clearAllNearbyMarkers() {
            nearbyCircleMarkers.forEach(marker => {
                if (marker && marker.setMap) {
                    marker.setMap(null);
                }
            });

            closeAllNearbyInfoWindows();

            nearbyCircleMarkers = [];
            nearbyInfoWindows = [];

            // Hide legend items
            document.getElementById('nearbyRequestedLegend').style.display = 'none';
            document.getElementById('nearbyDocumentLegend').style.display = 'none';

            window.combinedNearbyLists = {
                requested: [],
                document: []
            };

            const container = document.getElementById('nearby-neighborhoods-list');
            if (container) {
                container.innerHTML =
                    '<p class="text-gray-500 italic text-center py-4">Nearby neighborhoods cleared from map. Click "Load Nearby" to show them again.</p>';
            }

            const legend = document.getElementById('nearby-legend');
            if (legend) legend.classList.add('hidden');
        }

        /**
         * Display nearby neighborhoods in list format (original - kept for backward compatibility)
         */
        function displayNearbyNeighborhoodsList(nearbyNeighborhoods) {
            updateCombinedNearbyList();
        }

        /**
         * Zoom to specific nearby neighborhood
         */
        function zoomToNearbyNeighborhood(lat, lng, radius) {
            if (!map) {
                showNotification('Map is not available', 'error');
                return;
            }

            if (lat === null || lng === null || isNaN(parseFloat(lat)) || isNaN(parseFloat(lng))) {
                showNotification('Coordinates not available for this neighborhood', 'error');
                return;
            }

            try {
                const position = new google.maps.LatLng(parseFloat(lat), parseFloat(lng));
                map.setCenter(position);

                if (radius <= 2) {
                    map.setZoom(14);
                } else if (radius <= 5) {
                    map.setZoom(13);
                } else if (radius <= 10) {
                    map.setZoom(12);
                } else {
                    map.setZoom(11);
                }

                const highlightCircle = new google.maps.Circle({
                    strokeColor: '#FF0000',
                    strokeOpacity: 0.8,
                    strokeWeight: 3,
                    fillColor: '#FF0000',
                    fillOpacity: 0.1,
                    map: map,
                    center: position,
                    radius: radius * 1000,
                    clickable: false,
                    zIndex: 1100
                });

                setTimeout(() => {
                    highlightCircle.setMap(null);
                }, 2000);
            } catch (e) {
                console.error('Error zooming to neighborhood:', e);
                showNotification('Error zooming to neighborhood', 'error');
            }
        }

        /**
         * Highlight a specific nearby marker
         */
        function highlightNearbyMarker(index) {
            if (!map || !nearbyCircleMarkers.length) return;

            const markers = nearbyCircleMarkers.filter(item => item instanceof google.maps.Marker);

            if (markers[index]) {
                const marker = markers[index];
                const position = marker.getPosition();

                map.panTo(position);
                map.setZoom(14);

                if (nearbyInfoWindows[index]) {
                    closeAllNearbyInfoWindows();
                    nearbyInfoWindows[index].open(map, marker);
                }

                let flashCount = 0;
                const flashInterval = setInterval(() => {
                    if (flashCount >= 6) {
                        clearInterval(flashInterval);
                        return;
                    }

                    marker.setIcon({
                        path: google.maps.SymbolPath.CIRCLE,
                        scale: flashCount % 2 === 0 ? 12 : 8,
                        fillColor: getColorForIndex(index),
                        fillOpacity: 1,
                        strokeColor: '#FFFFFF',
                        strokeWeight: 2
                    });

                    flashCount++;
                }, 200);
            }
        }

        /**
         * Fit map to show all nearby markers
         */
        function fitMapToNearbyMarkers() {
            if (!map || !nearbyCircleMarkers.length) return;

            const bounds = new google.maps.LatLngBounds();

            nearbyCircleMarkers.forEach(item => {
                try {
                    if (item instanceof google.maps.Marker) {
                        bounds.extend(item.getPosition());
                    } else if (item instanceof google.maps.Circle) {
                        bounds.union(item.getBounds());
                    }
                } catch (e) {
                    console.warn('Error extending bounds:', e);
                }
            });

            try {
                map.fitBounds(bounds);

                setTimeout(() => {
                    if (map.getZoom() > 12) {
                        map.setZoom(12);
                    }
                }, 300);
            } catch (e) {
                console.error('Error fitting bounds:', e);
            }
        }

        /**
         * Close all nearby info windows
         */
        function closeAllNearbyInfoWindows() {
            nearbyInfoWindows.forEach(infoWindow => {
                if (infoWindow) {
                    infoWindow.close();
                }
            });
        }

        /**
         * Update the nearby neighborhoods legend
         */
        function updateNearbyLegend() {
            const legendContainer = document.getElementById('nearby-legend-items');
            const legend = document.getElementById('nearby-legend');

            if (!legendContainer || !legend) {
                console.log('Legend elements not found, skipping legend update');
                return;
            }

            const hasDocument = window.combinedNearbyLists?.document?.length > 0;
            const hasRequested = window.combinedNearbyLists?.requested?.length > 0;

            if (!hasDocument && !hasRequested) {
                if (legend) legend.classList.add('hidden');
                return;
            }

            let html = '';

            if (hasRequested) {
                html += `
            <div class="flex items-center mb-2">
                <div style="width: 12px; height: 12px; background-color: #FF8C00; border-radius: 50%; margin-right: 8px;"></div>
                <span class="text-xs">From Requested Neighborhood</span>
            </div>
        `;
            }

            if (hasDocument) {
                html += `
            <div class="flex items-center mb-2">
                <div style="width: 12px; height: 12px; background-color: #8B5CF6; border-radius: 50%; margin-right: 8px;"></div>
                <span class="text-xs">From Document Address</span>
            </div>
        `;
            }

            legendContainer.innerHTML = html;
            if (legend) legend.classList.remove('hidden');
        }

        /**
         * Get color based on index for visual distinction (original)
         */
        function getColorForIndex(index) {
            const colors = [
                '#FF6B6B', '#4ECDC4', '#FFD93D', '#6BCB77', '#A8D5E5',
                '#FF9F1C', '#B983FF', '#FF99C8', '#A09BE7', '#FDFF95',
                '#A2D729', '#FF8A5C', '#6C5B7B', '#F67280', '#355C7D'
            ];
            return colors[index % colors.length];
        }

        /**
         * Escape HTML
         */
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        /**
         * Show notification
         */
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg max-w-sm`;

            switch (type) {
                case 'success':
                    notification.className += ' bg-green-100 border border-green-400 text-green-700';
                    break;
                case 'error':
                    notification.className += ' bg-red-100 border border-red-400 text-red-700';
                    break;
                case 'warning':
                    notification.className += ' bg-yellow-100 border border-yellow-400 text-yellow-700';
                    break;
                default:
                    notification.className += ' bg-blue-100 border border-blue-400 text-blue-700';
            }

            notification.innerHTML = `
            <div class="flex items-center">
                <span class="flex-1">${message}</span>
                <button onclick="this.parentElement.parentElement.remove()" class="ml-2 text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;

            document.body.appendChild(notification);

            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 5000);
        }

        /**
         * Fit map to markers
         */
        function fitMapToMarkers(markers) {
            if (!map || markers.length === 0) return;

            const bounds = new google.maps.LatLngBounds();

            markers.forEach(marker => {
                if (marker && marker.getPosition()) {
                    bounds.extend(marker.getPosition());
                }
            });

            if (neighborhoodCircle) {
                bounds.union(neighborhoodCircle.getBounds());
            }

            map.fitBounds(bounds);

            google.maps.event.addListenerOnce(map, 'bounds_changed', function() {
                if (this.getZoom() > 15) {
                    this.setZoom(15);
                }
            });
        }

        /**
         * Toggle circle visibility
         */
        function toggleCircleVisibility() {
            if (neighborhoodCircle) {
                const isVisible = neighborhoodCircle.getVisible();
                neighborhoodCircle.setVisible(!isVisible);
                const btn = document.getElementById('toggle-circle-btn');
                if (btn) {
                    btn.innerHTML = isVisible ?
                        '<i class="fas fa-eye-slash"></i> Hide Circle' :
                        '<i class="fas fa-eye"></i> Show Circle';
                }
            }
        }

        /**
         * Zoom to circle
         */
        function zoomToCircle() {
            if (neighborhoodCircle && map) {
                map.fitBounds(neighborhoodCircle.getBounds());
                setTimeout(() => {
                    if (map.getZoom() > 14) {
                        map.setZoom(14);
                    }
                }, 300);
            }
        }

        /**
         * Add map controls
         */
        function addMapControls() {
            const mapControls = document.createElement('div');
            mapControls.className = 'map-controls-overlay';
            mapControls.style.cssText = `
            position: absolute;
            top: 10px;
            right: 10px;
            background: white;
            padding: 8px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            gap: 5px;
            z-index: 1000;
        `;

            const controls = [{
                    icon: 'fa-plus',
                    action: () => map.setZoom(map.getZoom() + 1),
                    title: 'Zoom In'
                },
                {
                    icon: 'fa-minus',
                    action: () => map.setZoom(map.getZoom() - 1),
                    title: 'Zoom Out'
                },
                {
                    icon: 'fa-location-crosshairs',
                    action: () => {
                        if (currentLocationMarker) {
                            map.setCenter(currentLocationMarker.getPosition());
                            map.setZoom(15);
                        } else {
                            map.setCenter(map.getCenter());
                        }
                    },
                    title: 'Recenter'
                },
            ];

            controls.forEach(control => {
                const btn = document.createElement('button');
                btn.className = 'map-control-btn';
                btn.innerHTML = `<i class="fas ${control.icon}"></i>`;
                btn.title = control.title;
                btn.style.cssText = `
                width: 36px;
                height: 36px;
                border: none;
                background: white;
                border-radius: 6px;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: all 0.2s ease;
            `;
                btn.onmouseover = () => btn.style.background = '#f1f5f9';
                btn.onmouseout = () => btn.style.background = 'white';
                btn.onclick = control.action;
                mapControls.appendChild(btn);
            });

            document.getElementById('map').appendChild(mapControls);
        }

        /**
         * Show request on map
         */
        function showRequestOnMap() {
            @if (isset($requestLocationData) && $requestLocationData)
                const requestLat = parseFloat("{{ $requestLocationData['latitude'] ?? 0 }}") || 0;
                const requestLng = parseFloat("{{ $requestLocationData['longitude'] ?? 0 }}") || 0;

                if (!requestLat || !requestLng || requestLat === 0 || requestLng === 0) {
                    showNotification('Request location coordinates are not available', 'error');
                    return;
                }

                if (window.map) {
                    const requestLocation = {
                        lat: requestLat,
                        lng: requestLng
                    };

                    if (requestLocationMarker) {
                        requestLocationMarker.setMap(null);
                    }

                    requestLocationMarker = new google.maps.Marker({
                        position: requestLocation,
                        map: window.map,
                        title: 'Request Location: {{ addslashes($requestLocationData['address'] ?? 'No address') }}',
                        draggable: true,
                        icon: {
                            url: "https://maps.google.com/mapfiles/ms/icons/purple-dot.png",
                            scaledSize: new google.maps.Size(40, 40)
                        },
                        animation: google.maps.Animation.DROP,
                        zIndex: 1001
                    });

                    // Add drag event listener
                    requestLocationMarker.addListener('dragend', function(event) {
                        const newLat = event.latLng.lat();
                        const newLng = event.latLng.lng();
                        console.log('Request Location dragged to:', newLat, newLng);
                        showNotification(`Request Location moved to: ${newLat.toFixed(6)}, ${newLng.toFixed(6)}`,
                            'info');
                    });

                    window.map.setCenter(requestLocation);
                    window.map.setZoom(15);

                    const infoWindow = new google.maps.InfoWindow({
                        content: `
                    <div class="p-2">
                        <h4 class="font-bold text-purple-700">Request Location</h4>
                        <p class="text-sm">{{ addslashes($requestLocationData['address'] ?? 'No address') }}</p>
                        <p class="text-xs text-gray-600 mt-1">Type: {{ $requestLocationData['request_type'] ?? 'N/A' }}</p>
                        <p class="text-xs text-gray-600">Area: {{ $requestLocationData['area'] ?? 'N/A' }}</p>
                        <p class="text-xs text-gray-600">Submitted: {{ $requestLocationData['created_at'] ?? 'N/A' }}</p>
                    </div>
                `
                    });

                    infoWindow.open(window.map, requestLocationMarker);
                    addRequestLocationToLegend();
                    showNotification('Request location added to map', 'success');
                } else {
                    showNotification('Map is not available. Please refresh the page.', 'error');
                }
            @else
                showNotification('No request location data available', 'error');
            @endif
        }

        /**
         * Compare with current location
         */
        function compareWithCurrent() {
            @if (isset($requestLocationData) && $requestLocationData)
                const requestLat = parseFloat("{{ $requestLocationData['latitude'] ?? 0 }}") || 0;
                const requestLng = parseFloat("{{ $requestLocationData['longitude'] ?? 0 }}") || 0;
                const neighborhoodLat = parseFloat("{{ $mapData['latitude'] ?? ($user->latitude ?? 0) }}") || 0;
                const neighborhoodLng = parseFloat("{{ $mapData['longitude'] ?? ($user->longitude ?? 0) }}") || 0;

                if (!requestLat || !requestLng || requestLat === 0 || requestLng === 0 ||
                    !neighborhoodLat || !neighborhoodLng || neighborhoodLat === 0 || neighborhoodLng === 0) {
                    showNotification('Location coordinates are not available for comparison', 'error');
                    return;
                }

                if (typeof google.maps.geometry !== 'undefined') {
                    const requestLocation = new google.maps.LatLng(requestLat, requestLng);
                    const neighborhoodLocation = new google.maps.LatLng(neighborhoodLat, neighborhoodLng);

                    const distance = google.maps.geometry.spherical.computeDistanceBetween(
                        requestLocation,
                        neighborhoodLocation
                    );

                    const distanceInKm = (distance / 1000).toFixed(2);

                    const comparisonModal = document.createElement('div');
                    comparisonModal.className =
                        'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
                    comparisonModal.innerHTML = `
                <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
                    <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-balance-scale text-green-600 mr-2"></i>
                        Location Comparison
                    </h3>

                    <div class="space-y-4 mb-6">
                        <div class="p-3 bg-blue-50 rounded-lg border border-blue-200">
                            <div class="font-medium text-blue-700 mb-1">Request Location</div>
                            <div class="text-sm text-blue-600">{{ $requestLocationData['address'] ?? 'No address' }}</div>
                            <div class="text-xs text-gray-500 mt-1">
                                ${requestLat.toFixed(6)}, ${requestLng.toFixed(6)}
                            </div>
                        </div>

                        <div class="p-3 bg-green-50 rounded-lg border border-green-200">
                            <div class="font-medium text-green-700 mb-1">Neighborhood Center</div>
                            <div class="text-sm text-green-600">{{ $mapData['name'] ?? 'Neighborhood' }}</div>
                            <div class="text-xs text-gray-500 mt-1">
                                ${neighborhoodLat.toFixed(6)}, ${neighborhoodLng.toFixed(6)}
                            </div>
                        </div>

                        <div class="p-3 bg-purple-50 rounded-lg border border-purple-200">
                            <div class="font-medium text-purple-700 mb-1">Distance</div>
                            <div class="text-2xl font-bold text-purple-600 text-center">${distanceInKm} km</div>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button onclick="this.closest('.fixed').remove()"
                                class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition-colors">
                            Close
                        </button>
                        <button onclick="openFullscreenComparison()"
                                class="ml-2 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors">
                            <i class="fas fa-expand mr-1"></i> View on Full Map
                        </button>
                    </div>
                </div>
            `;

                    document.body.appendChild(comparisonModal);
                } else {
                    showNotification('Google Maps geometry library not available', 'error');
                }
            @else
                showNotification('No request location data available for comparison', 'error');
            @endif
        }

        /**
         * Add request location to legend
         */
        function addRequestLocationToLegend() {
            const legend = document.querySelector('.map-legend');
            if (!legend) return;

            const existingRequestLegend = legend.querySelector('.legend-item.request-location');
            if (existingRequestLegend) {
                existingRequestLegend.remove();
            }

            const requestLegendItem = document.createElement('div');
            requestLegendItem.className = 'legend-item request-location';
            requestLegendItem.id = 'request-legend-item';
            requestLegendItem.style.display = 'flex';
            requestLegendItem.innerHTML = `
            <div class="legend-color request"></div>
            <span>Request Location</span>
        `;

            legend.appendChild(requestLegendItem);
        }

        /**
         * Open fullscreen map for comparison
         */
        function openFullscreenComparison() {
            @if (isset($requestLocationData) && $requestLocationData)
                const requestLat = parseFloat("{{ $requestLocationData['latitude'] ?? 0 }}") || 0;
                const requestLng = parseFloat("{{ $requestLocationData['longitude'] ?? 0 }}") || 0;
                const neighborhoodLat = parseFloat("{{ $mapData['latitude'] ?? ($user->latitude ?? 0) }}") || 0;
                const neighborhoodLng = parseFloat("{{ $mapData['longitude'] ?? ($user->longitude ?? 0) }}") || 0;

                if (!requestLat || !requestLng || !neighborhoodLat || !neighborhoodLng) {
                    showNotification('Location coordinates are not available', 'error');
                    return;
                }

                const modal = document.getElementById('fullscreenMapModal');
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';

                setTimeout(() => {
                    initFullscreenMap();
                }, 100);
            @else
                showNotification('No location data available for fullscreen comparison', 'error');
            @endif
        }

        /**
         * Initialize fullscreen map
         */
        function initFullscreenMap() {
            @if (isset($requestLocationData) && $requestLocationData && isset($mapData) && $mapData)
                const requestLat = parseFloat("{{ $requestLocationData['latitude'] ?? 0 }}") || 0;
                const requestLng = parseFloat("{{ $requestLocationData['longitude'] ?? 0 }}") || 0;
                const neighborhoodLat = parseFloat("{{ $mapData['latitude'] ?? ($user->latitude ?? 0) }}") || 0;
                const neighborhoodLng = parseFloat("{{ $mapData['longitude'] ?? ($user->longitude ?? 0) }}") || 0;
                const primaryRadius = parseFloat("{{ $mapData['primary_radius'] ?? 5 }}") || 5;

                const centerLat = (requestLat + neighborhoodLat) / 2;
                const centerLng = (requestLng + neighborhoodLng) / 2;

                const mapOptions = {
                    center: {
                        lat: centerLat,
                        lng: centerLng
                    },
                    zoom: 12,
                    mapTypeControl: true,
                    streetViewControl: false,
                    fullscreenControl: false,
                    zoomControl: false,
                    styles: [{
                            featureType: "all",
                            elementType: "labels.text.fill",
                            stylers: [{
                                color: "#7c8d9c"
                            }]
                        },
                        {
                            featureType: "poi",
                            elementType: "labels",
                            stylers: [{
                                visibility: "off"
                            }]
                        }
                    ]
                };

                fullscreenMap = new google.maps.Map(document.getElementById('fullscreenMap'), mapOptions);

                addFullscreenZoomControls();

                const bounds = new google.maps.LatLngBounds();

                const neighborhoodMarker = new google.maps.Marker({
                    position: {
                        lat: neighborhoodLat,
                        lng: neighborhoodLng
                    },
                    map: fullscreenMap,
                    title: "Neighborhood Center: {{ $mapData['name'] ?? 'Neighborhood' }}",
                    icon: {
                        path: google.maps.SymbolPath.CIRCLE,
                        scale: 12,
                        fillColor: "#3b82f6",
                        fillOpacity: 1,
                        strokeColor: "#FFFFFF",
                        strokeWeight: 3
                    },
                    animation: google.maps.Animation.DROP
                });

                const requestMarker = new google.maps.Marker({
                    position: {
                        lat: requestLat,
                        lng: requestLng
                    },
                    map: fullscreenMap,
                    title: "Request Location: {{ addslashes($requestLocationData['address'] ?? 'No address') }}",
                    icon: {
                        url: "https://maps.google.com/mapfiles/ms/icons/purple-dot.png",
                        scaledSize: new google.maps.Size(40, 40)
                    },
                    animation: google.maps.Animation.DROP
                });

                const neighborhoodCircle = new google.maps.Circle({
                    strokeColor: "#3b82f6",
                    strokeOpacity: 0.8,
                    strokeWeight: 2,
                    fillColor: "#3b82f6",
                    fillOpacity: 0.15,
                    map: fullscreenMap,
                    center: {
                        lat: neighborhoodLat,
                        lng: neighborhoodLng
                    },
                    radius: primaryRadius * 1000,
                    clickable: false
                });

                const neighborhoodInfo = new google.maps.InfoWindow({
                    content: `
                <div class="p-2">
                    <h4 class="font-bold text-blue-700">Neighborhood Center</h4>
                    <p class="text-sm">{{ $mapData['name'] ?? 'Neighborhood' }}</p>
                    <p class="text-xs text-gray-600 mt-1">
                        ${neighborhoodLat.toFixed(6)}, ${neighborhoodLng.toFixed(6)}
                    </p>
                </div>
            `
                });

                const requestInfo = new google.maps.InfoWindow({
                    content: `
                <div class="p-2">
                    <h4 class="font-bold text-purple-700">Request Location</h4>
                    <p class="text-sm">{{ addslashes($requestLocationData['address'] ?? 'No address') }}</p>
                    <p class="text-xs text-gray-600 mt-1">
                        ${requestLat.toFixed(6)}, ${requestLng.toFixed(6)}
                    </p>
                    <p class="text-xs text-gray-600">Type: {{ $requestLocationData['request_type'] ?? 'N/A' }}</p>
                </div>
            `
                });

                neighborhoodMarker.addListener('click', () => {
                    requestInfo.close();
                    neighborhoodInfo.open(fullscreenMap, neighborhoodMarker);
                });

                requestMarker.addListener('click', () => {
                    neighborhoodInfo.close();
                    requestInfo.open(fullscreenMap, requestMarker);
                });

                if (typeof google.maps.geometry !== 'undefined') {
                    const distanceLine = new google.maps.Polyline({
                        path: [{
                                lat: neighborhoodLat,
                                lng: neighborhoodLng
                            },
                            {
                                lat: requestLat,
                                lng: requestLng
                            }
                        ],
                        geodesic: true,
                        strokeColor: "#FF0000",
                        strokeOpacity: 0.8,
                        strokeWeight: 2,
                        map: fullscreenMap
                    });

                    const requestLocation = new google.maps.LatLng(requestLat, requestLng);
                    const neighborhoodLocation = new google.maps.LatLng(neighborhoodLat, neighborhoodLng);
                    const distance = google.maps.geometry.spherical.computeDistanceBetween(requestLocation,
                        neighborhoodLocation);
                    const distanceInKm = (distance / 1000).toFixed(2);

                    const midLat = (neighborhoodLat + requestLat) / 2;
                    const midLng = (neighborhoodLng + requestLng) / 2;

                    const distanceMarker = new google.maps.Marker({
                        position: {
                            lat: midLat,
                            lng: midLng
                        },
                        map: fullscreenMap,
                        icon: {
                            path: google.maps.SymbolPath.CIRCLE,
                            scale: 6,
                            fillColor: "#FF0000",
                            fillOpacity: 1,
                            strokeColor: "#FFFFFF",
                            strokeWeight: 2
                        },
                        title: `Distance: ${distanceInKm} km`
                    });

                    const distanceInfo = new google.maps.InfoWindow({
                        content: `
                    <div class="p-2">
                        <h4 class="font-bold text-red-700">Distance</h4>
                        <p class="text-lg font-bold">${distanceInKm} km</p>
                        <p class="text-xs text-gray-600">Between request and neighborhood center</p>
                    </div>
                `
                    });

                    distanceMarker.addListener('click', () => {
                        distanceInfo.open(fullscreenMap, distanceMarker);
                    });
                }

                bounds.extend({
                    lat: neighborhoodLat,
                    lng: neighborhoodLng
                });
                bounds.extend({
                    lat: requestLat,
                    lng: requestLng
                });
                fullscreenMap.fitBounds(bounds);

                setTimeout(() => {
                    const currentBounds = fullscreenMap.getBounds();
                    if (currentBounds) {
                        fullscreenMap.fitBounds(currentBounds, {
                            top: 50,
                            right: 50,
                            bottom: 50,
                            left: 50
                        });
                    }
                }, 300);
            @endif
        }

        /**
         * Add fullscreen zoom controls
         */
        function addFullscreenZoomControls() {
            const controlsContainer = document.createElement('div');
            controlsContainer.className = 'zoom-controls';

            const zoomInBtn = document.createElement('button');
            zoomInBtn.className = 'zoom-control-btn';
            zoomInBtn.innerHTML = '<i class="fas fa-plus"></i>';
            zoomInBtn.title = 'Zoom In';
            zoomInBtn.onclick = zoomInFullscreen;

            const zoomOutBtn = document.createElement('button');
            zoomOutBtn.className = 'zoom-control-btn';
            zoomOutBtn.innerHTML = '<i class="fas fa-minus"></i>';
            zoomOutBtn.title = 'Zoom Out';
            zoomOutBtn.onclick = zoomOutFullscreen;

            const resetBtn = document.createElement('button');
            resetBtn.className = 'zoom-control-btn';
            resetBtn.innerHTML = '<i class="fas fa-sync-alt"></i>';
            resetBtn.title = 'Reset View';
            resetBtn.onclick = resetFullscreenView;

            controlsContainer.appendChild(zoomInBtn);
            controlsContainer.appendChild(zoomOutBtn);
            controlsContainer.appendChild(resetBtn);

            document.querySelector('.fullscreen-map-body').appendChild(controlsContainer);
        }

        function zoomInFullscreen() {
            if (fullscreenMap) {
                fullscreenMap.setZoom(fullscreenMap.getZoom() + 1);
            }
        }

        function zoomOutFullscreen() {
            if (fullscreenMap) {
                fullscreenMap.setZoom(fullscreenMap.getZoom() - 1);
            }
        }

        function resetFullscreenView() {
            @if (isset($requestLocationData) && $requestLocationData && isset($mapData) && $mapData)
                const requestLat = parseFloat("{{ $requestLocationData['latitude'] ?? 0 }}") || 0;
                const requestLng = parseFloat("{{ $requestLocationData['longitude'] ?? 0 }}") || 0;
                const neighborhoodLat = parseFloat("{{ $mapData['latitude'] ?? ($user->latitude ?? 0) }}") || 0;
                const neighborhoodLng = parseFloat("{{ $mapData['longitude'] ?? ($user->longitude ?? 0) }}") || 0;

                if (!requestLat || !requestLng || !neighborhoodLat || !neighborhoodLng) return;

                const bounds = new google.maps.LatLngBounds();
                bounds.extend({
                    lat: neighborhoodLat,
                    lng: neighborhoodLng
                });
                bounds.extend({
                    lat: requestLat,
                    lng: requestLng
                });

                if (fullscreenMap) {
                    fullscreenMap.fitBounds(bounds);
                    setTimeout(() => {
                        const currentBounds = fullscreenMap.getBounds();
                        if (currentBounds) {
                            fullscreenMap.fitBounds(currentBounds, {
                                top: 50,
                                right: 50,
                                bottom: 50,
                                left: 50
                            });
                        }
                    }, 100);
                }
            @endif
        }

        function closeFullscreenMap() {
            const modal = document.getElementById('fullscreenMapModal');
            if (modal) {
                modal.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
            fullscreenMap = null;
        }

        /**
         * Toggle fullscreen map
         */
        function toggleFullscreenMap() {
            const mapContainer = document.getElementById('map');
            if (!mapContainer) return;

            if (!document.fullscreenElement) {
                if (mapContainer.requestFullscreen) {
                    mapContainer.requestFullscreen();
                } else if (mapContainer.webkitRequestFullscreen) {
                    mapContainer.webkitRequestFullscreen();
                } else if (mapContainer.msRequestFullscreen) {
                    mapContainer.msRequestFullscreen();
                }

                mapContainer.classList.add('fullscreen-mode');

                const fullscreenBtn = document.getElementById('fullscreen-toggle-btn');
                if (fullscreenBtn) {
                    fullscreenBtn.innerHTML = '<i class="fas fa-compress"></i> Exit Fullscreen';
                }

                setTimeout(() => {
                    if (window.map) {
                        google.maps.event.trigger(window.map, 'resize');
                    }
                }, 300);

            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                } else if (document.webkitExitFullscreen) {
                    document.webkitExitFullscreen();
                } else if (document.msExitFullscreen) {
                    document.msExitFullscreen();
                }

                mapContainer.classList.remove('fullscreen-mode');

                const fullscreenBtn = document.getElementById('fullscreen-toggle-btn');
                if (fullscreenBtn) {
                    fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i> Fullscreen';
                }

                setTimeout(() => {
                    if (window.map) {
                        google.maps.event.trigger(window.map, 'resize');
                    }
                }, 300);
            }
        }

        // Handle fullscreen change events
        document.addEventListener('fullscreenchange', handleFullscreenChange);
        document.addEventListener('webkitfullscreenchange', handleFullscreenChange);
        document.addEventListener('msfullscreenchange', handleFullscreenChange);

        function handleFullscreenChange() {
            const mapContainer = document.getElementById('map');
            const fullscreenBtn = document.getElementById('fullscreen-toggle-btn');

            if (document.fullscreenElement ||
                document.webkitFullscreenElement ||
                document.msFullscreenElement) {
                mapContainer.classList.add('fullscreen-mode');
                if (fullscreenBtn) {
                    fullscreenBtn.innerHTML = '<i class="fas fa-compress"></i> Exit Fullscreen';
                }
            } else {
                mapContainer.classList.remove('fullscreen-mode');
                if (fullscreenBtn) {
                    fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i> Fullscreen';
                }
            }
        }

        // Document Viewer Functions
        function openDocumentViewer(src, title, filePath, allDocs = [], index = 0) {
            documentViewerState.currentSrc = src;
            documentViewerState.currentTitle = title;
            documentViewerState.zoomLevel = 1;
            documentViewerState.rotation = 0;
            documentViewerState.currentPage = 1;
            documentViewerState.allDocuments = allDocs;
            documentViewerState.currentIndex = index;

            document.getElementById('documentModalTitle').textContent = title;
            document.getElementById('rotateIndicator').textContent = '0°';
            document.getElementById('zoomLevel').textContent = '100%';

            updateNavigationButtons();

            const modalBody = document.getElementById('documentModalBody');
            modalBody.innerHTML =
                '<div class="flex items-center justify-center h-full"><div class="text-center"><i class="fas fa-spinner fa-spin text-3xl text-primary mb-2"></i><p>Loading document...</p></div></div>';

            const isPDF = filePath.toLowerCase().endsWith('.pdf');
            documentViewerState.isPDF = isPDF;

            if (isPDF) {
                loadPDF(src);
            } else {
                loadImage(src);
            }

            document.getElementById('documentModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function navigateDocument(direction) {
            const newIndex = documentViewerState.currentIndex + direction;
            if (newIndex >= 0 && newIndex < documentViewerState.allDocuments.length) {
                const doc = documentViewerState.allDocuments[newIndex];
                openDocumentViewer(doc.src, doc.title, doc.filePath, documentViewerState.allDocuments, newIndex);
            }
        }

        function updateNavigationButtons() {
            const prevBtn = document.getElementById('prevDocBtn');
            const nextBtn = document.getElementById('nextDocBtn');

            if (documentViewerState.allDocuments.length <= 1) {
                prevBtn.style.display = 'none';
                nextBtn.style.display = 'none';
                return;
            }

            prevBtn.style.display = 'flex';
            nextBtn.style.display = 'flex';

            if (documentViewerState.currentIndex === 0) {
                prevBtn.classList.add('disabled');
                prevBtn.disabled = true;
            } else {
                prevBtn.classList.remove('disabled');
                prevBtn.disabled = false;
            }

            if (documentViewerState.currentIndex === documentViewerState.allDocuments.length - 1) {
                nextBtn.classList.add('disabled');
                nextBtn.disabled = true;
            } else {
                nextBtn.classList.remove('disabled');
                nextBtn.disabled = false;
            }
        }

        const uploadedDocsData = @json($uploadedFiles ?? []);

        function openDocumentViewerWithNav(label, categoryIndex, fileIndex) {
            const allDocs = [];
            let currentIdx = 0;
            let targetIdx = 0;

            Object.entries(uploadedDocsData).forEach(([docLabel, files], catIdx) => {
                files.forEach((file, fIdx) => {
                    const route = '{{ route('admin.image', ['path' => 'storage/FILEPATH']) }}'.replace(
                        'FILEPATH', file);
                    allDocs.push({
                        src: route,
                        title: docLabel + ' - ' + (fIdx + 1),
                        filePath: file
                    });
                    if (catIdx === categoryIndex && fIdx === fileIndex) {
                        targetIdx = currentIdx;
                    }
                    currentIdx++;
                });
            });

            const doc = allDocs[targetIdx];
            openDocumentViewer(doc.src, doc.title, doc.filePath, allDocs, targetIdx);
        }

        function loadImage(src) {
            const modalBody = document.getElementById('documentModalBody');
            modalBody.innerHTML = `
            <div class="image-viewer-container">
                <img id="modalImage" src="${src}" alt="${documentViewerState.currentTitle}"
                     class="modal-image"
                     style="transform: rotate(${documentViewerState.rotation}deg) scale(${documentViewerState.zoomLevel});">
            </div>
        `;

            document.querySelector('.modal-toolbar').style.display = 'none';
        }

        async function loadPDF(src) {
            try {
                const loadingTask = pdfjsLib.getDocument(src);
                const pdf = await loadingTask.promise;

                documentViewerState.pdfDocument = pdf;
                documentViewerState.totalPages = pdf.numPages;

                document.querySelector('.modal-toolbar').style.display = 'flex';
                updatePageIndicator();

                await loadPDFPage(1);
            } catch (error) {
                console.error('Error loading PDF:', error);
                const modalBody = document.getElementById('documentModalBody');
                modalBody.innerHTML = `
                <div class="flex items-center justify-center h-full">
                    <div class="text-center">
                        <i class="fas fa-exclamation-triangle text-3xl text-red-500 mb-2"></i>
                        <p class="text-red-600">Failed to load PDF document</p>
                        <p class="text-sm text-gray-500">${error.message}</p>
                    </div>
                </div>
            `;
            }
        }

        async function loadPDFPage(pageNumber) {
            if (!documentViewerState.pdfDocument || pageNumber < 1 || pageNumber > documentViewerState.totalPages) {
                return;
            }

            try {
                const modalBody = document.getElementById('documentModalBody');

                if (documentViewerState.pdfPages[pageNumber]) {
                    modalBody.innerHTML = documentViewerState.pdfPages[pageNumber];
                    documentViewerState.currentPage = pageNumber;
                    updatePageIndicator();
                    return;
                }

                modalBody.innerHTML =
                    '<div class="flex items-center justify-center h-full"><div class="text-center"><i class="fas fa-spinner fa-spin text-3xl text-primary mb-2"></i><p>Loading page...</p></div></div>';

                const page = await documentViewerState.pdfDocument.getPage(pageNumber);
                const scale = documentViewerState.zoomLevel * 1.5;
                const viewport = page.getViewport({
                    scale
                });

                const canvas = document.createElement('canvas');
                const context = canvas.getContext('2d');
                canvas.height = viewport.height;
                canvas.width = viewport.width;

                const renderContext = {
                    canvasContext: context,
                    viewport: viewport
                };

                await page.render(renderContext).promise;

                const container = document.createElement('div');
                container.className = 'pdf-viewer-container';
                container.style.transform = `rotate(${documentViewerState.rotation}deg)`;

                const canvasContainer = document.createElement('div');
                canvasContainer.className = 'pdf-page';
                canvasContainer.style.width = viewport.width + 'px';
                canvasContainer.style.height = viewport.height + 'px';
                canvasContainer.appendChild(canvas);

                container.appendChild(canvasContainer);

                documentViewerState.pdfPages[pageNumber] = container.outerHTML;

                modalBody.innerHTML = '';
                modalBody.appendChild(container);

                documentViewerState.currentPage = pageNumber;
                updatePageIndicator();

            } catch (error) {
                console.error('Error loading PDF page:', error);
                modalBody.innerHTML = `
                <div class="flex items-center justify-center h-full">
                    <div class="text-center">
                        <i class="fas fa-exclamation-triangle text-3xl text-red-500 mb-2"></i>
                        <p class="text-red-600">Failed to load page ${pageNumber}</p>
                    </div>
                </div>
            `;
            }
        }

        function updatePageIndicator() {
            document.getElementById('currentPage').textContent = documentViewerState.currentPage;
            document.getElementById('totalPages').textContent = documentViewerState.totalPages;
        }

        function previousPage() {
            if (documentViewerState.isPDF && documentViewerState.currentPage > 1) {
                loadPDFPage(documentViewerState.currentPage - 1);
            }
        }

        function nextPage() {
            if (documentViewerState.isPDF && documentViewerState.currentPage < documentViewerState.totalPages) {
                loadPDFPage(documentViewerState.currentPage + 1);
            }
        }

        function rotateDocument(degrees) {
            documentViewerState.rotation += degrees;

            if (documentViewerState.rotation >= 360) {
                documentViewerState.rotation = 0;
            } else if (documentViewerState.rotation < 0) {
                documentViewerState.rotation = 270;
            }

            document.getElementById('rotateIndicator').textContent = documentViewerState.rotation + '°';

            if (documentViewerState.isPDF) {
                documentViewerState.pdfPages = {};
                loadPDFPage(documentViewerState.currentPage);
            } else {
                const image = document.getElementById('modalImage');
                if (image) {
                    image.style.transform =
                        `rotate(${documentViewerState.rotation}deg) scale(${documentViewerState.zoomLevel})`;
                }
            }
        }

        function zoomDocumentIn() {
            documentViewerState.zoomLevel = Math.min(documentViewerState.zoomLevel + 0.25, 3);
            updateZoom();

            if (documentViewerState.isPDF) {
                documentViewerState.pdfPages = {};
                loadPDFPage(documentViewerState.currentPage);
            } else {
                const image = document.getElementById('modalImage');
                if (image) {
                    image.style.transform =
                        `rotate(${documentViewerState.rotation}deg) scale(${documentViewerState.zoomLevel})`;
                }
            }
        }

        function zoomDocumentOut() {
            documentViewerState.zoomLevel = Math.max(documentViewerState.zoomLevel - 0.25, 0.25);
            updateZoom();

            if (documentViewerState.isPDF) {
                documentViewerState.pdfPages = {};
                loadPDFPage(documentViewerState.currentPage);
            } else {
                const image = document.getElementById('modalImage');
                if (image) {
                    image.style.transform =
                        `rotate(${documentViewerState.rotation}deg) scale(${documentViewerState.zoomLevel})`;
                }
            }
        }

        function updateZoom() {
            const zoomPercentage = Math.round(documentViewerState.zoomLevel * 100);
            document.getElementById('zoomLevel').textContent = zoomPercentage + '%';
        }

        function resetDocumentView() {
            documentViewerState.zoomLevel = 1;
            documentViewerState.rotation = 0;
            documentViewerState.currentPage = 1;

            document.getElementById('rotateIndicator').textContent = '0°';
            document.getElementById('zoomLevel').textContent = '100%';

            if (documentViewerState.isPDF) {
                documentViewerState.pdfPages = {};
                loadPDFPage(1);
            } else {
                const image = document.getElementById('modalImage');
                if (image) {
                    image.style.transform = 'rotate(0deg) scale(1)';
                }
            }
        }

        function downloadDocument() {
            const link = document.createElement('a');
            link.href = documentViewerState.currentSrc;
            link.download = documentViewerState.currentTitle;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        function closeDocumentModal() {
            document.getElementById('documentModal').classList.remove('active');
            document.body.style.overflow = 'auto';

            if (documentViewerState.pdfDocument) {
                documentViewerState.pdfDocument.destroy();
                documentViewerState.pdfDocument = null;
            }
            documentViewerState.pdfPages = {};
        }

        // Edit form functionality
        document.addEventListener('DOMContentLoaded', function() {
            checkDocumentAddressMatch();

            document.querySelectorAll('.edit-trigger').forEach(btn => {
                btn.addEventListener('click', function() {
                    const field = this.getAttribute('data-field');
                    const formContainer = document.getElementById(field + '-edit-form');

                    document.querySelectorAll('.edit-form-container').forEach(form => {
                        form.classList.remove('active');
                    });

                    formContainer.classList.add('active');
                    formContainer.scrollIntoView({
                        behavior: 'smooth',
                        block: 'nearest'
                    });
                });
            });

            document.querySelectorAll('.cancel-edit').forEach(btn => {
                btn.addEventListener('click', function() {
                    const formContainer = this.closest('.edit-form-container');
                    formContainer.classList.remove('active');
                });
            });

            document.querySelectorAll('.edit-form').forEach(form => {
                form.addEventListener('submit', async function(e) {
                    e.preventDefault();

                    console.log('Form submitted:', this.action);

                    const formData = new FormData(this);
                    const field = this.closest('.edit-form-container').id.replace('-edit-form',
                        '');
                    const submitBtn = this.querySelector('button[type="submit"]');
                    const originalBtnText = submitBtn.innerHTML;

                    const messageContainer = document.getElementById(field +
                        '-message-container');
                    if (messageContainer) {
                        messageContainer.innerHTML = '';
                    }

                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
                    submitBtn.disabled = true;

                    try {
                        const response = await fetch(this.action, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                    'meta[name="csrf-token"]')?.getAttribute(
                                    'content') || '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            }
                        });

                        console.log('Response status:', response.status);

                        let data;
                        try {
                            data = await response.json();
                            console.log('Response data:', data);
                        } catch (jsonError) {
                            console.error('JSON parse error:', jsonError);
                            showInlineMessage(field, 'Invalid response from server', 'error');
                            throw new Error('Invalid response from server');
                        }

                        if (data.success) {
                            const valueElement = document.getElementById(field + '-value');
                            if (valueElement) {
                                if (field === 'dob') {
                                    const dobInput = formData.get('dob');
                                    if (dobInput) {
                                        const date = new Date(dobInput);
                                        const formattedDate = date.toLocaleDateString('en-GB', {
                                            day: '2-digit',
                                            month: '2-digit',
                                            year: 'numeric'
                                        }).replace(/\//g, '-');
                                        valueElement.textContent = formattedDate;
                                    } else {
                                        valueElement.textContent = 'N/A';
                                    }
                                } else if (field === 'phone') {
                                    valueElement.textContent = data.value || formData.get(
                                        'phone_no') || 'N/A';
                                } else if (field === 'name') {
                                    valueElement.textContent = data.value || formData.get(
                                        'name') || 'N/A';
                                } else if (field === 'email') {
                                    valueElement.textContent = data.value || formData.get(
                                        'email') || 'N/A';
                                } else if (field === 'address') {
                                    const addressTextView = document.getElementById(
                                        'address_text_view');
                                    if (addressTextView) {
                                        addressTextView.textContent = data.value || formData
                                            .get('address_text') || '— Not Available —';
                                    }
                                } else {
                                    valueElement.textContent = data.value || formData.get(
                                        field) || 'N/A';
                                }
                            }

                            showInlineMessage(field, data.message || 'Successfully updated!',
                                'success');

                            setTimeout(() => {
                                this.closest('.edit-form-container').classList.remove(
                                    'active');
                            }, 1500);

                            if (field === 'address') {
                                checkDocumentAddressMatch();
                            }

                        } else {
                            const errorMsg = data.message || 'Update failed';

                            if (data.errors) {
                                const firstError = Object.values(data.errors)[0];
                                showInlineMessage(field, firstError || errorMsg, 'error');
                            } else {
                                showInlineMessage(field, errorMsg, 'error');
                            }
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        showInlineMessage(field, 'Network error occurred: ' + error.message,
                            'error');
                    } finally {
                        submitBtn.innerHTML = originalBtnText;
                        submitBtn.disabled = false;
                    }
                });
            });

            function showInlineMessage(field, message, type = 'info') {
                const containerId = field + '-message-container';
                const container = document.getElementById(containerId);

                if (!container) return;

                container.innerHTML = '';

                const messageElement = document.createElement('div');
                messageElement.className = `inline-message ${type} p-2 rounded text-sm`;

                let icon = 'fa-info-circle';
                if (type === 'success') {
                    icon = 'fa-check-circle';
                    messageElement.style.cssText =
                        'background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border-left: 4px solid #10b981; color: #065f46;';
                } else if (type === 'error') {
                    icon = 'fa-exclamation-circle';
                    messageElement.style.cssText =
                        'background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); border-left: 4px solid #ef4444; color: #991b1b;';
                } else {
                    messageElement.style.cssText =
                        'background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); border-left: 4px solid #3b82f6; color: #1e40af;';
                }

                messageElement.innerHTML = `
                <div class="flex items-center">
                    <i class="fas ${icon} mr-2"></i>
                    <span>${message}</span>
                </div>
            `;

                container.appendChild(messageElement);

                setTimeout(() => {
                    if (messageElement.parentElement) {
                        messageElement.style.opacity = '0';
                        messageElement.style.transition = 'opacity 0.3s ease';
                        setTimeout(() => {
                            if (messageElement.parentElement) {
                                messageElement.remove();
                            }
                        }, 300);
                    }
                }, 5000);
            }

            document.querySelectorAll('.cancel-edit').forEach(btn => {
                btn.addEventListener('click', function() {
                    const formContainer = this.closest('.edit-form-container');
                    const field = formContainer.id.replace('-edit-form', '');
                    const messageContainer = document.getElementById(field + '-message-container');

                    if (messageContainer) {
                        messageContainer.innerHTML = '';
                    }

                    formContainer.classList.remove('active');
                });
            });

            const editBtn = document.getElementById('editNeighborhoodBtn');
            const cancelBtn = document.getElementById('cancelEditBtn');
            const displaySection = document.getElementById('neighborhoodDisplay');
            const editForm = document.getElementById('neighborhoodEditForm');

            if (editBtn) {
                editBtn.addEventListener('click', function() {
                    displaySection.style.display = 'none';
                    editForm.style.display = 'block';
                    this.style.display = 'none';
                    editForm.scrollIntoView({
                        behavior: 'smooth',
                        block: 'nearest'
                    });
                });
            }

            if (cancelBtn) {
                cancelBtn.addEventListener('click', function() {
                    displaySection.style.display = 'block';
                    editForm.style.display = 'none';
                    if (editBtn) editBtn.style.display = 'inline-flex';
                });
            }

            if (editForm) {
                const form = editForm.querySelector('form');
                if (form) {
                    form.addEventListener('submit', function(e) {
                        const submitBtn = form.querySelector('button[type="submit"]');
                        if (submitBtn) {
                            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
                            submitBtn.disabled = true;
                        }
                    });
                }
            }

            const awaitSelect = document.querySelector('select[name="await_message_select"]');
            const customMessage = document.getElementById('custom_await_message');

            if (awaitSelect && customMessage) {
                customMessage.style.direction = 'ltr';
                customMessage.style.textAlign = 'left';

                awaitSelect.addEventListener('change', function() {
                    if (this.value) {
                        const plainText = this.value.replace(/<[^>]*>/g, '');
                        customMessage.value = plainText;
                        customMessage.style.direction = 'ltr';
                        customMessage.style.textAlign = 'left';
                    }
                });

                customMessage.addEventListener('input', function() {
                    if (this.value && awaitSelect.value) {
                        awaitSelect.value = '';
                    }
                    this.style.direction = 'ltr';
                    this.style.textAlign = 'left';
                });
            }

            console.log('Setting up loadNearbyNeighborhoods function');

            window.loadNearbyNeighborhoods = loadAllNearbyNeighborhoods;

            document.querySelectorAll('form').forEach(form => {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn && (submitBtn.textContent.includes('Delete') || submitBtn.textContent
                        .includes('Disapprove'))) {
                    form.addEventListener('submit', function(e) {
                        if (!confirm('Are you sure you want to perform this action?')) {
                            e.preventDefault();
                        }
                    });
                }
            });
        });

        function updateAwaitMessage(select) {
            const textarea = document.getElementById('custom_await_message');
            if (select.value && textarea) {
                const fullMessage = select.options[select.selectedIndex].getAttribute('data-full') || select.value;
                const plainText = fullMessage.replace(/<[^>]*>/g, '');
                textarea.value = plainText;
                textarea.style.direction = 'ltr';
                textarea.style.textAlign = 'left';

                const originalMsg = select.options[select.selectedIndex].getAttribute('data-original');
                if (originalMsg) {
                    let hiddenInput = document.getElementById('original_await_message');
                    if (!hiddenInput) {
                        hiddenInput = document.createElement('input');
                        hiddenInput.type = 'hidden';
                        hiddenInput.id = 'original_await_message';
                        hiddenInput.name = 'original_await_message';
                        select.parentNode.appendChild(hiddenInput);
                    }
                    hiddenInput.value = originalMsg;
                }
            }
        }

        function clearSelectedTemplate() {
            const select = document.getElementById('await_message_select');
            if (select) {
                select.value = '';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const awaitForm = document.querySelector('form[action*="await.user"]');
            if (awaitForm) {
                awaitForm.addEventListener('submit', function(e) {
                    const nameChecked = this.querySelector('input[name="name"]:checked');
                    const dobChecked = this.querySelector('input[name="dob"]:checked');
                    const addressChecked = this.querySelector('input[name="address"]:checked');

                    const checkedCount = [nameChecked, dobChecked, addressChecked].filter(Boolean).length;

                    if (checkedCount !== 1) {
                        e.preventDefault();
                        alert('Exactly one field must be checked to put user in Await status.');
                        return false;
                    }

                    const selectValue = this.querySelector('select[name="await_message_select"]').value;
                    const textareaValue = this.querySelector('textarea[name="custom_await_message"]').value
                        .trim();

                    if (!selectValue && !textareaValue) {
                        e.preventDefault();
                        alert(
                            'Please select a message template or write a custom message for awaiting reason.'
                        );
                        return false;
                    }

                    return true;
                });
            }
        });

        // Close modals on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeDocumentModal();
                closeFullscreenMap();
            }
        });

        // Close modals on outside click
        document.addEventListener('click', function(e) {
            const imageModal = document.getElementById('documentModal');
            const fullscreenModal = document.getElementById('fullscreenMapModal');

            if (imageModal.classList.contains('active') && e.target === imageModal) {
                closeDocumentModal();
            }

            if (fullscreenModal.classList.contains('active') && e.target === fullscreenModal) {
                closeFullscreenMap();
            }
        });
    </script>

    <!-- Load Google Maps API -->
    @if (
        ($mapData &&
            !empty($mapData['latitude']) &&
            !empty($mapData['longitude']) &&
            $mapData['latitude'] != 0 &&
            $mapData['longitude'] != 0) ||
            ($user->latitude && $user->longitude && $user->latitude != 0 && $user->longitude != 0))
        <script>
            // Global error handler for Google Maps
            window.gm_authFailure = function() {
                console.error('Google Maps authentication failed');
                showMapError('Google Maps authentication failed. Please check your API key.');
            };

            // Make sure initMap is available globally
            window.initMap = initMap;

            // Initialize the map when the page loads
            document.addEventListener('DOMContentLoaded', function() {
                // Check if Google Maps is already loaded
                if (typeof google === 'undefined') {
                    // Load Google Maps API
                    const script = document.createElement('script');
                    script.src =
                        'https://maps.googleapis.com/maps/api/js?key=AIzaSyAExRKvBdk1Fb2kocuBS-QlPt-dQC6uBQU&callback=initMap&libraries=geometry';
                    script.async = true;
                    script.defer = true;

                    // Handle script load
                    script.onload = function() {
                        console.log('Google Maps API loaded successfully');
                    };

                    // Handle script error
                    script.onerror = function() {
                        console.error('Failed to load Google Maps API');
                        const loadingOverlay = document.querySelector('.loading-overlay');
                        if (loadingOverlay) {
                            loadingOverlay.innerHTML = `
                        <div class="text-center">
                            <i class="fas fa-exclamation-triangle text-3xl text-red-500 mb-3"></i>
                            <p class="text-red-600">Failed to load Google Maps</p>
                            <p class="text-sm text-gray-500">Please check your internet connection and API key</p>
                        </div>
                    `;
                        }
                    };

                    document.head.appendChild(script);
                } else {
                    // Google Maps is already loaded, initialize map
                    console.log('Google Maps already loaded, initializing...');
                    if (typeof initMap === 'function') {
                        initMap();
                    }
                }
            });
        </script>
    @endif

    <!-- ADDRESS FORM SCRIPT - THIS MUST BE OUTSIDE THE MAP CONDITION -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Address form script initialized');

            // Load conversation history by default
            if (typeof loadConvHistory === 'function') {
                loadConvHistory();
            }

            /* ===============================
               OPEN EDIT MODE
            =============================== */
            document.querySelectorAll('.edit-trigger[data-field="address"]').forEach(btn => {
                btn.addEventListener('click', function() {
                    console.log('Address edit triggered');
                    document.getElementById('address-edit-form').classList.remove('hidden');
                });
            });

            /* ===============================
               CANCEL EDIT
            =============================== */
            document.querySelectorAll('#address-edit-form .cancel-edit').forEach(btn => {
                btn.addEventListener('click', function() {
                    const textarea = document.querySelector(
                        '#address-edit-form textarea[name="address_text"]');
                    // Use json_encode to safely escape the string
                    const originalValue = @json(old('address_text', $user->address_text));

                    textarea.value = originalValue || '';

                    document.getElementById('address-edit-form').classList.add('hidden');
                });
            });

            /**
             * Clean address text by removing special characters and normalizing format
             */
            function cleanAddressText(address) {
                if (!address) return '';

                // Convert to string
                let cleaned = String(address);

                // Basic trim
                cleaned = cleaned.trim();

                // Remove zero-width spaces and other invisible characters
                cleaned = cleaned.replace(/[\u200B-\u200D\uFEFF]/g, '');

                // Remove control characters (except line breaks)
                cleaned = cleaned.replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g, '');

                // Replace multiple line breaks with single line break
                cleaned = cleaned.replace(/\n\s*\n/g, '\n');

                // Replace multiple spaces with single space (but preserve intentional spaces)
                cleaned = cleaned.replace(/[ \t]+/g, ' ');

                // Remove spaces at the beginning of each line
                cleaned = cleaned.replace(/^[ \t]+/gm, '');

                // Remove spaces at the end of each line
                cleaned = cleaned.replace(/[ \t]+$/gm, '');

                return cleaned;
            }

            /* ===============================
               SAVE ADDRESS (AJAX)
            =============================== */
            const addressForm = document.querySelector('#address-edit-form form');

            if (addressForm) {
                addressForm.addEventListener('submit', function(e) {
                    e.preventDefault();

                    console.log('Address form submitted');

                    const formData = new FormData(this);
                    let addressValue = formData.get('address_text');

                    console.log('Original address value:', addressValue);

                    // Handle null/undefined
                    if (addressValue === null || addressValue === undefined) {
                        if (typeof showNotification === 'function') {
                            showNotification('Address cannot be empty', 'error');
                        } else {
                            alert('Address cannot be empty');
                        }
                        return;
                    }

                    // Clean the address
                    addressValue = cleanAddressText(addressValue);

                    console.log('Cleaned address value:', addressValue);

                    // Validate after cleaning
                    if (!addressValue || addressValue === '') {
                        if (typeof showNotification === 'function') {
                            showNotification('Address cannot be empty. Please enter a valid address.',
                                'error');
                        } else {
                            alert('Address cannot be empty. Please enter a valid address.');
                        }
                        return;
                    }

                    // Update form data with cleaned value
                    formData.set('address_text', addressValue);

                    const submitBtn = this.querySelector('button[type="submit"]');
                    const originalText = submitBtn.innerHTML;

                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
                    submitBtn.disabled = true;

                    fetch(this.action, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            }
                        })
                        .then(res => {
                            console.log('Response status:', res.status);
                            return res.json();
                        })
                        .then(data => {
                            console.log('Response data:', data);

                            if (data.success) {
                                /* 🔥 LIVE REFRESH */
                                const viewBox = document.getElementById('address_text_view');

                                // Clean the returned value
                                let returnedValue = data.value || '— Not Available —';
                                if (returnedValue && returnedValue !== '— Not Available —') {
                                    returnedValue = cleanAddressText(returnedValue);
                                }

                                viewBox.textContent = returnedValue;

                                // Update document address marker if function exists
                                if (typeof updateDocumentAddressMarker === 'function' &&
                                    returnedValue && returnedValue !== '— Not Available —') {
                                    updateDocumentAddressMarker(returnedValue);
                                }

                                // Check address match after update if function exists
                                if (typeof checkDocumentAddressMatch === 'function') {
                                    checkDocumentAddressMatch();
                                }

                                /* hide form */
                                document.getElementById('address-edit-form').classList.add('hidden');

                                if (typeof showNotification === 'function') {
                                    showNotification(data.message || 'Address updated successfully',
                                        'success');
                                } else {
                                    alert('Address updated successfully');
                                }
                            } else {
                                if (typeof showNotification === 'function') {
                                    showNotification(data.message || 'Update failed', 'error');
                                } else {
                                    alert(data.message || 'Update failed');
                                }
                            }
                        })
                        .catch(err => {
                            console.error('Error saving address:', err);
                            if (typeof showNotification === 'function') {
                                showNotification('Something went wrong while saving address: ' + err
                                    .message, 'error');
                            } else {
                                alert('Something went wrong while saving address');
                            }
                        })
                        .finally(() => {
                            submitBtn.innerHTML = originalText;
                            submitBtn.disabled = false;
                        });
                });
            } else {
                console.log('Address form not found');
            }

            console.log('Address form script initialization complete');
        });
    </script>

@endsection



<script>
    function switchConvTab(t) {
        const a = document.getElementById('conv-add-tab'),
            h = document.getElementById('conv-history-tab'),
            ab = document.getElementById('conv-tab-add'),
            hb = document.getElementById('conv-tab-history');
        if (t === 'history') {
            a.style.display = 'none';
            h.style.display = 'block';
            ab.className =
                'border-transparent text-gray-500 hover:text-gray-700 py-2 px-1 border-b-2 font-medium text-sm';
            hb.className = 'border-blue-500 text-blue-600 py-2 px-1 border-b-2 font-medium text-sm';
            loadConvHistory()
        } else {
            a.style.display = 'block';
            h.style.display = 'none';
            ab.className = 'border-blue-500 text-blue-600 py-2 px-1 border-b-2 font-medium text-sm';
            hb.className =
                'border-transparent text-gray-500 hover:text-gray-700 py-2 px-1 border-b-2 font-medium text-sm'
        }
    }

    function loadConvHistory() {
        const d = document.getElementById('convHistory');
        d.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
        fetch('/admin/member-conversations/{{ $user->id }}', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        }).then(r => r.json()).then(data => {
            if (data.conversations && data.conversations.length > 0) {
                let h = '';
                data.conversations.forEach(c => {
                    h += `<div class="border rounded p-3 ${c.type==='note'?'bg-yellow-50':'bg-white'}"><div class="flex justify-between mb-1"><span class="font-medium">${c.admin_name}</span><span class="text-xs text-gray-500">${c.created_at}</span></div><span class="badge badge-info text-xs">${c.type}</span><p class="mt-2 text-gray-700">${c.message}</p></div>`
                });
                d.innerHTML = h
            } else {
                d.innerHTML = '<div class="text-center py-4 text-gray-500">No conversations yet</div>'
            }
        }).catch(() => d.innerHTML = '<div class="text-center py-4 text-red-500">Error loading</div>')
    }

    function saveConv(e) {
        e.preventDefault();
        const f = document.getElementById('convForm'),
            b = document.getElementById('convSaveBtn');
        b.disabled = true;
        b.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        fetch('/admin/member-conversations', {
            method: 'POST',
            body: new FormData(f),
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        }).then(r => r.json()).then(data => {
            if (data.success) {
                showNotification('Conversation added, redirecting...', 'success');
                setTimeout(() => {
                    window.location.href = '{{ route('admin.members_request') }}';
                }, 500);
            }
        }).catch(() => showNotification('Error saving', 'error')).finally(() => {
            b.disabled = false;
            b.innerHTML = 'Save'
        })
    }
</script>
