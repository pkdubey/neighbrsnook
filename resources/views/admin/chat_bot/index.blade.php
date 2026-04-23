@extends('admin.layout.app')

@section('content')

<div class="intro-y box mt-5">
    <div class="p-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="text-2xl font-bold">🤖 Chat Bot Questions</h2>
            {{-- <button onclick="toggleChat()" class="btn btn-primary">
                Open Chat Assistant
            </button> --}}
        </div>
        
        @if($questions->isEmpty())
            <div class="alert alert-warning">No active questions found.</div>
        @else
            <!-- Table Format for Questions -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th width="5%">#ID</th>
                            <th width="60%">Question</th>
                            
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($questions as $question)
                            <tr>
                                <td class="text-center">{{ $question->id }}</td>
                                <td>{{ $question->question }}</td>
                                {{-- <td class="text-center">
                                    @if(!$question->is_end)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-danger">Ended</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($question->is_start)
                                        <span class="badge bg-success">✓ Started</span>
                                    @else
                                        <span class="badge bg-secondary">✗ Not Started</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($question->is_end)
                                        <span class="badge bg-danger">✓ Ended</span>
                                    @else
                                        <span class="badge bg-success">✗ Active</span>
                                    @endif
                                </td> --}}
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<!-- Chat Section -->


@endsection