<!-- resources/views/profile.blade.php -->
<!DOCTYPE html>
<html>
<head>
    <title>Profile - DigiLocker Integration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .document-card {
            border-left: 4px solid #0d6efd;
        }
        .document-icon {
            font-size: 2rem;
            color: #0d6efd;
        }
        pre {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            max-height: 300px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <h1 class="mb-4">User Profile</h1>
        
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        
        @if(session('info'))
            <div class="alert alert-info alert-dismissible fade show">
                {{ session('info') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        
        <!-- User Verification Status -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Verification Status</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <strong>DigiLocker Verified:</strong>
                        @if($user->digilocker_verified)
                            <span class="badge bg-success">Yes</span>
                            <small class="text-muted">(Verified on: {{ $user->digilocker_verified_at->format('d M Y, h:i A') }})</small>
                        @else
                            <span class="badge bg-danger">No</span>
                        @endif
                    </div>
                    
                   <!-- <div class="col-md-6 mb-3">
                        <strong>Manual Verification:</strong>
                        @if($user->verified)
                            <span class="badge bg-success">Yes</span>
                        @else
                            <span class="badge bg-danger">No</span>
                        @endif
                    </div>
                    
                    <div class="col-12 mb-3">
                        <strong>Referral Eligibility:</strong>
                        @if($referralEligibility['can_refer'])
                            <span class="badge bg-success">Eligible</span>
                        @else
                            <span class="badge bg-danger">Not Eligible</span>
                            <p class="text-muted mt-1">{{ $referralEligibility['message'] }}</p>
                        @endif
                    </div>-->
                    
                    @if(!$user->digilocker_verified)
                        <div class="col-12">
                            <a href="{{ route('digilocker.initiate') }}" class="btn btn-primary">
                                <i class="fas fa-id-card"></i> Verify with DigiLocker
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        
        <!-- DigiLocker Data Section -->
        @if($user->digilocker_verified && !empty($digilockerData))
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">DigiLocker Information</h5>
                </div>
                <div class="card-body">
                    
                    <!-- KYC Information -->
                    @if(!empty($digilockerData['kyc_data']))
                        <div class="mb-4">
                            <h6 class="border-bottom pb-2">KYC Information</h6>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <tbody>
                                        @foreach($digilockerData['kyc_data'] as $key => $value)
                                            @if(!empty($value))
                                                <tr>
                                                    <th style="width: 30%">{{ ucfirst(str_replace('_', ' ', $key)) }}</th>
                                                    <td>{{ is_array($value) ? json_encode($value) : $value }}</td>
                                                </tr>
                                            @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                    
                    <!-- Available Documents -->
                    @if(!empty($digilockerData['documents']) && isset($digilockerData['documents']['items']) && count($digilockerData['documents']['items']) > 0)
                        <div class="mb-4">
                            <h6 class="border-bottom pb-2">
                                Available Documents ({{ count($digilockerData['documents']['items']) }})
                            </h6>
                            <div class="row">
                                @foreach($digilockerData['documents']['items'] as $doc)
                                    <div class="col-md-6 mb-3">
                                        <div class="card document-card">
                                            <div class="card-body">
                                                <div class="d-flex align-items-center mb-2">
                                                    <div class="document-icon me-3">
                                                        <i class="fas fa-file-pdf"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-0">{{ $doc['name'] ?? 'Unknown Document' }}</h6>
                                                        <small class="text-muted">{{ $doc['doctype'] ?? 'N/A' }}</small>
                                                    </div>
                                                </div>
                                                <div class="mt-2">
                                                    <small><strong>Issued by:</strong> {{ $doc['issuer'] ?? 'N/A' }}</small><br>
                                                    <small><strong>Date:</strong> {{ $doc['date'] ?? 'N/A' }}</small><br>
                                                    <small><strong>Type:</strong> {{ $doc['type'] ?? 'file' }}</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    
                    <!-- Downloaded Documents -->
                    @if(!empty($digilockerData['downloaded_documents']) && count($digilockerData['downloaded_documents']) > 0)
                        <div>
                            <h6 class="border-bottom pb-2">
                                Downloaded Documents ({{ count($digilockerData['downloaded_documents']) }})
                            </h6>
                            <div class="row">
                                @foreach($digilockerData['downloaded_documents'] as $doc)
                                    <div class="col-md-6 mb-3">
                                        <div class="card document-card" style="border-left-color: #28a745;">
                                            <div class="card-body">
                                                <div class="d-flex align-items-center mb-2">
                                                    <div class="document-icon me-3" style="color: #28a745;">
                                                        <i class="fas fa-file-download"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-0">{{ $doc['name'] ?? 'Downloaded Document' }}</h6>
                                                        <small class="text-muted">{{ $doc['type'] ?? 'N/A' }}</small>
                                                    </div>
                                                </div>
                                                <div class="mt-2">
                                                    <small><strong>Filename:</strong> {{ $doc['filename'] ?? 'N/A' }}</small><br>
                                                    <small><strong>Downloaded:</strong> {{ $doc['downloaded_at'] ?? 'N/A' }}</small>
                                                </div>
                                                <div class="mt-3">
                                                    <a href="{{ $doc['url'] ?? '#' }}" target="_blank" class="btn btn-sm btn-success">
                                                        <i class="fas fa-eye"></i> View Document
                                                    </a>
                                                    <a href="{{ $doc['url'] ?? '#' }}" download class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-download"></i> Download
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @elseif($user->digilocker_verified && empty($digilockerData['downloaded_documents']))
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Documents are verified but not downloaded yet. 
                            They will be downloaded automatically on next verification.
                        </div>
                    @endif
                    
                    <!-- Raw Data (for debugging) -->
                    <div class="mt-4">
                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#rawData">
                            <i class="fas fa-code"></i> View Raw Data
                        </button>
                        <div class="collapse mt-2" id="rawData">
                            <pre>{{ json_encode($digilockerData, JSON_PRETTY_PRINT) }}</pre>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        
        <!-- Manually Uploaded Documents -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">Manually Uploaded Documents</h5>
            </div>
            <div class="card-body">
                @if($hasDocuments)
                    <div class="row">
                        @foreach($userDocuments as $type => $doc)
                            @if(!empty($doc) && $doc !== '[]')
                                <div class="col-md-4 mb-3">
                                    <div class="card">
                                        <div class="card-body text-center">
                                            <div class="mb-2">
                                                <i class="fas fa-file-alt fa-2x text-primary"></i>
                                            </div>
                                            <h6>{{ ucfirst(str_replace('_', ' ', $type)) }}</h6>
                                            <span class="badge bg-success">Uploaded</span>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-4">
                        <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No documents uploaded yet.</p>
                    </div>
                @endif
            </div>
        </div>
        
        <!-- User Information -->
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0">User Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Name:</strong> {{ $user->name }}</p>
                        <p><strong>Email:</strong> {{ $user->email }}</p>
                        <p><strong>Phone:</strong> {{ $user->phone_no ?? 'N/A' }}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>User ID:</strong> {{ $user->id }}</p>
                        <p><strong>Registration Date:</strong> {{ $user->created_at->format('d M Y, h:i A') }}</p>
                        <p><strong>Last Updated:</strong> {{ $user->updated_at->format('d M Y, h:i A') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS and Font Awesome -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
    <script>
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>